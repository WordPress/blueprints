<?php
/**
 * Plugin Name: HabitForge
 * Plugin URI: https://github.com/WordPress/blueprints/tree/trunk/blueprints/habitforge
 * Description: A private habit tracker. Daily check-ins, streaks, and heatmaps — all stored in your own WordPress.
 * Version: 1.1.0
 * Author: Muryam Sultana
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: habitforge
 *
 * @package HabitForge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Private habit tracker app served at /habits/.
 *
 * Each user only ever sees and changes their own habits.
 */
class HabitForge {

	const CPT         = 'habitforge_habit';
	const PAGE_SLUG   = 'habits';
	const PAGE_OPTION = 'habitforge_page_id';
	const SEEDED_META = 'habitforge_seeded';
	const NONCE       = 'habitforge_action';
	// Users must be able to publish, since habits are saved as published posts.
	const CAP        = 'publish_posts';
	const MAX_HABITS = 500;
	const WEEKS      = 22;

	/**
	 * Color palette for habits.
	 *
	 * @var array<string, string> Hex color => accessible name.
	 */
	private static $colors = array(
		'#22c55e' => 'Green',
		'#3b82f6' => 'Blue',
		'#f59e0b' => 'Amber',
		'#ef4444' => 'Red',
		'#a855f7' => 'Purple',
		'#14b8a6' => 'Teal',
		'#ec4899' => 'Pink',
		'#f97316' => 'Orange',
	);

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_app' ) );
		add_action( 'wp_ajax_habitforge_toggle', array( __CLASS__, 'ajax_toggle' ) );
		add_action( 'wp_ajax_habitforge_add', array( __CLASS__, 'ajax_add' ) );
		add_action( 'wp_ajax_habitforge_delete', array( __CLASS__, 'ajax_delete' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		// A closure, so My Apps can trace the registration back to this file.
		add_filter(
			'my_apps_plugins',
			function ( $apps ) {
				return self::register_my_app( $apps );
			}
		);
		register_activation_hook( __FILE__, array( __CLASS__, 'activate' ) );
	}

	/**
	 * Registers the private habit post type.
	 */
	public static function register_cpt() {
		register_post_type(
			self::CPT,
			array(
				'labels'   => array(
					'name'          => __( 'Habits', 'habitforge' ),
					'singular_name' => __( 'Habit', 'habitforge' ),
				),
				'public'   => false,
				'show_ui'  => false,
				'supports' => array( 'title', 'author' ),
			)
		);
	}

	/**
	 * Creates the app's own page on activation and remembers its ID.
	 *
	 * An existing page that happens to use the `habits` slug is never taken
	 * over; WordPress gives the new page a unique slug (e.g. habits-2) instead.
	 */
	public static function activate() {
		self::register_cpt();
		if ( ! self::page_id() ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Habits', 'habitforge' ),
					'post_name'    => self::PAGE_SLUG,
					'post_content' => '',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_option( self::PAGE_OPTION, (int) $id );
			}
		}
		flush_rewrite_rules();
	}

	/**
	 * ID of the page created by this plugin, or 0 if it is missing.
	 *
	 * @return int
	 */
	private static function page_id() {
		$id = (int) get_option( self::PAGE_OPTION, 0 );
		return ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) ? $id : 0;
	}

	/**
	 * URL of the habits page; works with Plain permalinks too.
	 *
	 * @return string
	 */
	private static function app_url() {
		$id = self::page_id();
		return $id ? get_permalink( $id ) : home_url( '/' );
	}

	/**
	 * Adds the HabitForge launcher tile to My Apps (matches app-meta.json).
	 *
	 * @param array $apps Registered My Apps entries.
	 * @return array
	 */
	private static function register_my_app( $apps ) {
		$apps['habitforge'] = array(
			'name'            => __( 'HabitForge', 'habitforge' ),
			'description'     => __( 'A private habit tracker with daily check-ins, streaks and heatmaps.', 'habitforge' ),
			'url'             => self::app_url(),
			'dashicon'        => 'dashicons-yes-alt',
			'icon_background' => 'linear-gradient(135deg, #16a34a, #4ade80)',
			'icon_color'      => '#fff',
			'icon_shadow'     => true,
		);
		return $apps;
	}

	/**
	 * Adds a Habits admin menu item that opens the app.
	 */
	public static function admin_menu() {
		$hook = add_menu_page(
			__( 'Habits', 'habitforge' ),
			__( 'Habits', 'habitforge' ),
			self::CAP,
			'habitforge',
			'__return_empty_string',
			'dashicons-yes-alt',
			30
		);
		// Redirect on load-{$hook}, before admin-header.php sends any output.
		add_action(
			"load-{$hook}",
			function () {
				wp_safe_redirect( self::app_url() );
				exit;
			}
		);
	}

	// ---------------------------------------------------------------- data --

	/**
	 * Creates a habit owned by the given user.
	 *
	 * @param string $name    Habit name (unslashed).
	 * @param string $emoji   Emoji.
	 * @param string $color   Hex color.
	 * @param int    $user_id Owner.
	 * @return int New habit ID, or 0 on failure.
	 */
	private static function create_habit( $name, $emoji, $color, $user_id ) {
		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				// wp_insert_post() unslashes its input, so re-slash to keep backslashes.
				'post_title'  => wp_slash( sanitize_text_field( $name ) ),
				'post_author' => (int) $user_id,
			),
			true
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_habitforge_emoji', sanitize_text_field( $emoji ) );
		update_post_meta( $id, '_habitforge_color', isset( self::$colors[ $color ] ) ? $color : array_key_first( self::$colors ) );
		update_post_meta( $id, '_habitforge_checkins', array() );
		return (int) $id;
	}

	/**
	 * Gives a user three starter habits the first time they open the app.
	 *
	 * @param int $user_id User ID.
	 */
	private static function maybe_seed( $user_id ) {
		if ( get_user_meta( $user_id, self::SEEDED_META, true ) ) {
			return;
		}
		update_user_meta( $user_id, self::SEEDED_META, 1 );
		if ( self::get_habits( $user_id ) ) {
			return;
		}
		self::create_habit( __( 'Drink water', 'habitforge' ), '💧', '#3b82f6', $user_id );
		self::create_habit( __( 'Read 20 minutes', 'habitforge' ), '📖', '#22c55e', $user_id );
		self::create_habit( __( 'Go for a walk', 'habitforge' ), '🚶', '#f59e0b', $user_id );
	}

	/**
	 * Gets a user's habits, oldest first.
	 *
	 * @param int  $user_id   User ID.
	 * @param bool $truncated Set to true when the user has more than MAX_HABITS habits.
	 * @return WP_Post[]
	 */
	private static function get_habits( $user_id, &$truncated = false ) {
		$habits    = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'author'         => (int) $user_id,
				// One extra row tells us whether the list went over the limit.
				'posts_per_page' => self::MAX_HABITS + 1,
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'ASC',
			)
		);
		$truncated = count( $habits ) > self::MAX_HABITS;
		if ( $truncated ) {
			array_pop( $habits );
		}
		return $habits;
	}

	/**
	 * Gets a habit's check-ins as a Y-m-d => 1 map.
	 *
	 * @param int $habit_id Habit ID.
	 * @return array<string, int>
	 */
	private static function get_checkins( $habit_id ) {
		$checkins = get_post_meta( $habit_id, '_habitforge_checkins', true );
		return is_array( $checkins ) ? $checkins : array();
	}

	/**
	 * Today's date in the site timezone.
	 *
	 * @return DateTimeImmutable
	 */
	private static function today() {
		return new DateTimeImmutable( 'today', wp_timezone() );
	}

	/**
	 * Parses a Y-m-d date in the site timezone.
	 *
	 * @param string $date Date string.
	 * @return DateTimeImmutable|null Null when the date is invalid.
	 */
	private static function parse_day( $date ) {
		if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return null;
		}
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		// Reject rollovers such as 2026-02-31.
		return ( $day && $day->format( 'Y-m-d' ) === $date ) ? $day : null;
	}

	/**
	 * Calculates current streak, best streak and total check-ins.
	 *
	 * @param array $checkins Y-m-d => 1 map.
	 * @return array{current:int, best:int, total:int}
	 */
	private static function streaks( array $checkins ) {
		$current = 0;
		$day     = self::today();
		if ( empty( $checkins[ $day->format( 'Y-m-d' ) ] ) ) {
			// A streak survives an unchecked "today"; start counting from yesterday.
			$day = $day->modify( '-1 day' );
		}
		while ( ! empty( $checkins[ $day->format( 'Y-m-d' ) ] ) ) {
			++$current;
			$day = $day->modify( '-1 day' );
		}

		$best  = 0;
		$run   = 0;
		$prev  = null;
		$dates = array_keys( $checkins );
		sort( $dates );
		foreach ( $dates as $date ) {
			$parsed = self::parse_day( $date );
			if ( ! $parsed ) {
				continue;
			}
			$run  = ( $prev && $prev->modify( '+1 day' )->format( 'Y-m-d' ) === $date ) ? $run + 1 : 1;
			$best = max( $best, $run );
			$prev = $parsed;
		}

		return array(
			'current' => $current,
			'best'    => $best,
			'total'   => count( $checkins ),
		);
	}

	// ---------------------------------------------------------------- ajax --

	/**
	 * Sends a JSON error and stops.
	 *
	 * @param string $message Translated error message.
	 * @param int    $status  HTTP status code.
	 */
	private static function fail( $message, $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}

	/**
	 * Verifies the capability and nonce for an AJAX request.
	 */
	private static function check_request() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			self::fail( __( 'You are not allowed to do that.', 'habitforge' ), 403 );
		}
	}

	/**
	 * Validates the posted habit ID and the current user's capability on it.
	 *
	 * @param string $cap Meta capability to check, e.g. edit_post or delete_post.
	 * @return int Habit ID.
	 */
	private static function get_habit_or_fail( $cap ) {
		$habit_id = isset( $_POST['habit'] ) ? absint( wp_unslash( $_POST['habit'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
		if ( ! $habit_id || get_post_type( $habit_id ) !== self::CPT || 'publish' !== get_post_status( $habit_id ) ) {
			self::fail( __( 'Habit not found.', 'habitforge' ) );
		}
		// Habits are private: only the owner may change them.
		if ( (int) get_post_field( 'post_author', $habit_id ) !== get_current_user_id() || ! current_user_can( $cap, $habit_id ) ) {
			self::fail( __( 'You are not allowed to change this habit.', 'habitforge' ), 403 );
		}
		return $habit_id;
	}

	/**
	 * Toggles a check-in for a habit on a given day (today or earlier).
	 */
	public static function ajax_toggle() {
		self::check_request();
		$habit_id = self::get_habit_or_fail( 'edit_post' );
		$date     = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$day      = self::parse_day( $date );
		if ( ! $day || $day > self::today() ) {
			self::fail( __( 'You can only check in for today or earlier.', 'habitforge' ) );
		}

		$checkins = self::get_checkins( $habit_id );
		$checked  = empty( $checkins[ $date ] );
		if ( $checked ) {
			$checkins[ $date ] = 1;
		} else {
			unset( $checkins[ $date ] );
		}
		update_post_meta( $habit_id, '_habitforge_checkins', $checkins );

		wp_send_json_success( array_merge( array( 'checked' => $checked ), self::streaks( $checkins ) ) );
	}

	/**
	 * Adds a habit for the current user.
	 */
	public static function ajax_add() {
		self::check_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$emoji = isset( $_POST['emoji'] ) ? sanitize_text_field( wp_unslash( $_POST['emoji'] ) ) : '';
		$color = isset( $_POST['color'] ) ? sanitize_hex_color( wp_unslash( $_POST['color'] ) ) : '';
		// phpcs:enable
		if ( '' === $name ) {
			self::fail( __( 'Please enter a habit name.', 'habitforge' ) );
		}
		if ( '' === $emoji ) {
			$emoji = '⭐';
		}
		if ( ! $color || ! isset( self::$colors[ $color ] ) ) {
			$color = array_rand( self::$colors );
		}
		$id = self::create_habit( $name, $emoji, $color, get_current_user_id() );
		if ( ! $id ) {
			self::fail( __( 'The habit could not be saved.', 'habitforge' ), 500 );
		}
		wp_send_json_success( array( 'id' => $id ) );
	}

	/**
	 * Moves a habit to the trash.
	 */
	public static function ajax_delete() {
		self::check_request();
		$habit_id = self::get_habit_or_fail( 'delete_post' );
		if ( ! wp_trash_post( $habit_id ) ) {
			self::fail( __( 'The habit could not be deleted.', 'habitforge' ), 500 );
		}
		wp_send_json_success();
	}

	// -------------------------------------------------------------- render --

	/**
	 * Renders the app on its page for users who can publish posts.
	 */
	public static function maybe_render_app() {
		$page_id = self::page_id();
		if ( ! $page_id || ! is_page( $page_id ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! current_user_can( self::CAP ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to use the habit tracker.', 'habitforge' ),
				esc_html__( 'HabitForge', 'habitforge' ),
				array( 'response' => 403 )
			);
		}
		self::render_app();
		exit;
	}

	/**
	 * Builds the heatmap grid for a habit.
	 *
	 * @param WP_Post $habit    Habit.
	 * @param array   $checkins Y-m-d => 1 map.
	 * @param string  $color    Hex color.
	 * @return string HTML.
	 */
	private static function heatmap( $habit, array $checkins, $color ) {
		$tz    = wp_timezone();
		$today = self::today();
		// End the grid on this week's Saturday so today is in the last column.
		$end   = $today->modify( '+' . ( 6 - (int) $today->format( 'w' ) ) . ' days' );
		$start = $end->modify( '-' . ( self::WEEKS * 7 - 1 ) . ' days' );

		$html = sprintf(
			'<div class="hf-heatmap" role="group" aria-label="%s">',
			/* translators: %s: habit name */
			esc_attr( sprintf( __( 'Check-in history for %s', 'habitforge' ), $habit->post_title ) )
		);
		$months     = '<div class="hf-months" aria-hidden="true">';
		$grid       = '<div class="hf-grid">';
		$prev_month = '';
		for ( $w = 0; $w < self::WEEKS; $w++ ) {
			$col        = '<div class="hf-col">';
			$week_start = $start->modify( '+' . ( $w * 7 ) . ' days' );
			$month      = wp_date( 'M', $week_start->getTimestamp(), $tz );
			$months    .= '<span>' . ( $month !== $prev_month ? esc_html( $month ) : '' ) . '</span>';
			$prev_month = $month;
			for ( $d = 0; $d < 7; $d++ ) {
				$day = $week_start->modify( '+' . $d . ' days' );
				if ( $day > $today ) {
					$col .= '<i class="hf-cell hf-future" aria-hidden="true"></i>';
					continue;
				}
				$date = $day->format( 'Y-m-d' );
				$on   = ! empty( $checkins[ $date ] );
				$col .= sprintf(
					'<button type="button" class="hf-cell%1$s" data-habit="%2$d" data-date="%3$s" title="%4$s" aria-label="%4$s" aria-pressed="%5$s"%6$s></button>',
					$on ? ' hf-on' : '',
					(int) $habit->ID,
					esc_attr( $date ),
					esc_attr( wp_date( get_option( 'date_format' ), $day->getTimestamp(), $tz ) ),
					$on ? 'true' : 'false',
					$on ? ' style="background:' . esc_attr( $color ) . '"' : ''
				);
			}
			$grid .= $col . '</div>';
		}
		return $html . $months . '</div>' . $grid . '</div></div>';
	}

	/**
	 * Outputs the standalone habits page.
	 */
	private static function render_app() {
		$user_id = get_current_user_id();
		self::maybe_seed( $user_id );
		$habits    = self::get_habits( $user_id, $truncated );
		$today     = self::today()->format( 'Y-m-d' );
		$nonce     = wp_create_nonce( self::NONCE );
		$colors    = self::$colors;
		$first_hex = array_key_first( $colors );

		if ( defined( 'MY_APPS_VERSION' ) ) {
			// /my-apps/ is a rewrite rule, so Plain permalinks need the query var instead.
			$back_url   = get_option( 'permalink_structure' ) ? home_url( '/my-apps/' ) : add_query_arg( 'my_apps', '1', home_url( '/' ) );
			$back_label = __( 'My Apps', 'habitforge' );
		} else {
			$back_url   = admin_url();
			$back_label = __( 'Dashboard', 'habitforge' );
		}

		$done_today = 0;
		$best_all   = 0;
		foreach ( $habits as $habit ) {
			$checkins = self::get_checkins( $habit->ID );
			if ( ! empty( $checkins[ $today ] ) ) {
				++$done_today;
			}
			$s        = self::streaks( $checkins );
			$best_all = max( $best_all, $s['best'] );
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php esc_html_e( 'HabitForge', 'habitforge' ); ?></title>
<style>
:root {
	--bg: #f6f7f9; --card: #ffffff; --text: #1a202c; --muted: #64748b;
	--line: #e2e8f0; --cell: #e8ecf1; --accent: #22c55e;
}
@media (prefers-color-scheme: dark) {
	:root { --bg: #0f1420; --card: #1a2130; --text: #e7ecf3; --muted: #8fa0b5; --line: #2a3446; --cell: #242e40; }
}
* { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.5 -apple-system, "Segoe UI", Roboto, sans-serif; }
.hf-wrap { max-width: 860px; margin: 0 auto; padding: 24px 16px 64px; }
.hf-top { display: flex; align-items: baseline; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
.hf-top h1 { font-size: 26px; margin: 0; }
.hf-top h1 span { color: var(--accent); }
.hf-back { display: inline-block; margin-bottom: 4px; color: var(--muted); font-size: 12.5px; text-decoration: none; }
.hf-back:hover, .hf-back:focus-visible { color: var(--accent); text-decoration: underline; }
.hf-notice { margin: 0 0 14px; padding: 8px 12px; border: 1px solid var(--line); border-radius: 9px; background: var(--card); font-size: 13px; }
.hf-hint { color: var(--muted); font-size: 12.5px; text-align: center; margin-top: 18px; }
.hf-date { color: var(--muted); font-size: 14px; }
.hf-stats { display: flex; gap: 12px; margin: 18px 0 22px; flex-wrap: wrap; }
.hf-stat { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 10px 16px; min-width: 120px; }
.hf-stat b { display: block; font-size: 22px; }
.hf-stat span { color: var(--muted); font-size: 12.5px; }
.hf-card { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 16px 18px; margin-bottom: 14px; }
.hf-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.hf-check { width: 30px; height: 30px; border-radius: 9px; border: 2px solid var(--line); background: transparent; cursor: pointer; font-size: 16px; line-height: 1; color: transparent; flex: none; transition: all .15s; }
.hf-check.hf-done { color: #fff; border-color: transparent; }
.hf-name { font-weight: 600; font-size: 17px; margin-right: auto; }
.hf-name small { display: block; font-weight: 400; color: var(--muted); font-size: 12.5px; }
.hf-badges { display: flex; gap: 14px; font-size: 13px; color: var(--muted); }
.hf-badges b { color: var(--text); }
.hf-del { border: 0; background: none; color: var(--muted); cursor: pointer; font-size: 15px; opacity: .5; }
.hf-del:hover, .hf-del:focus-visible { opacity: 1; color: #ef4444; }
.hf-check:focus-visible, .hf-del:focus-visible, .hf-cell:focus-visible, .hf-swatch:focus-visible, .hf-back:focus-visible, .hf-submit:focus-visible { outline: 2px solid var(--text); outline-offset: 2px; }
.hf-check[aria-busy=true], .hf-cell[aria-busy=true] { cursor: progress; opacity: .7; }
.hf-submit:disabled { opacity: .6; cursor: progress; }
.hf-heatmap { margin-top: 14px; overflow-x: auto; }
.hf-months { display: flex; gap: 3px; margin-bottom: 3px; }
.hf-months span { width: 13px; flex: none; font-size: 9.5px; color: var(--muted); overflow: visible; white-space: nowrap; }
.hf-grid { display: flex; gap: 3px; }
.hf-col { display: flex; flex-direction: column; gap: 3px; }
.hf-cell { display: block; width: 13px; height: 13px; padding: 0; border: 0; border-radius: 3px; background: var(--cell); cursor: pointer; }
.hf-cell.hf-future { visibility: hidden; cursor: default; }
.hf-cell:not(.hf-future):hover { outline: 2px solid var(--muted); }
.hf-add { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.hf-add input[type=text] { flex: 1 1 200px; padding: 9px 12px; border: 1px solid var(--line); border-radius: 9px; background: var(--bg); color: var(--text); font-size: 15px; }
.hf-add input.hf-emoji { flex: 0 0 58px; text-align: center; }
.hf-swatches { display: flex; gap: 6px; }
.hf-swatch { width: 24px; height: 24px; border-radius: 50%; border: 2px solid transparent; cursor: pointer; padding: 0; }
.hf-swatch.hf-sel { border-color: var(--text); }
.hf-add button.hf-submit { padding: 9px 18px; border: 0; border-radius: 9px; background: var(--accent); color: #fff; font-weight: 600; font-size: 15px; cursor: pointer; }
.hf-empty { text-align: center; color: var(--muted); padding: 30px 0; }
</style>
</head>
<body>
<div class="hf-wrap">
	<div class="hf-top">
		<div class="hf-brand">
			<a class="hf-back" href="<?php echo esc_url( $back_url ); ?>">&larr; <?php echo esc_html( $back_label ); ?></a>
			<h1>🔥 Habit<span>Forge</span></h1>
		</div>
		<div class="hf-date"><?php echo esc_html( wp_date( get_option( 'date_format' ) ) ); ?></div>
	</div>

	<div class="hf-stats">
		<div class="hf-stat"><b id="hf-done"><?php echo (int) $done_today; ?> / <?php echo (int) count( $habits ); ?></b><span><?php esc_html_e( 'done today', 'habitforge' ); ?></span></div>
		<div class="hf-stat"><b id="hf-best"><?php echo (int) $best_all; ?></b><span><?php esc_html_e( 'longest streak (days)', 'habitforge' ); ?></span></div>
		<div class="hf-stat"><b><?php echo (int) count( $habits ); ?></b><span><?php esc_html_e( 'habits tracked', 'habitforge' ); ?></span></div>
	</div>

		<?php if ( $truncated ) : ?>
	<p class="hf-notice" role="status">
			<?php
			/* translators: %d: maximum number of habits shown */
			echo esc_html( sprintf( __( 'Only your first %d habits are shown.', 'habitforge' ), self::MAX_HABITS ) );
			?>
	</p>
	<?php endif; ?>

		<?php if ( ! $habits ) : ?>
	<div class="hf-card hf-empty"><?php esc_html_e( 'No habits yet — add your first one below.', 'habitforge' ); ?></div>
	<?php endif; ?>

		<?php
		foreach ( $habits as $habit ) :
			$checkins = self::get_checkins( $habit->ID );
			$color    = get_post_meta( $habit->ID, '_habitforge_color', true );
			$color    = isset( $colors[ $color ] ) ? $color : $first_hex;
			$emoji    = get_post_meta( $habit->ID, '_habitforge_emoji', true );
			$s        = self::streaks( $checkins );
			$done     = ! empty( $checkins[ $today ] );
			?>
	<div class="hf-card" data-card="<?php echo (int) $habit->ID; ?>" data-color="<?php echo esc_attr( $color ); ?>">
		<div class="hf-row">
			<button type="button" class="hf-check<?php echo $done ? ' hf-done' : ''; ?>" data-habit="<?php echo (int) $habit->ID; ?>" data-date="<?php echo esc_attr( $today ); ?>" aria-pressed="<?php echo $done ? 'true' : 'false'; ?>" <?php echo $done ? 'style="background:' . esc_attr( $color ) . '"' : ''; ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: habit name */ __( 'Done today: %s', 'habitforge' ), $habit->post_title ) ); ?>">✓</button>
			<div class="hf-name"><?php echo esc_html( $emoji . ' ' . $habit->post_title ); ?>
				<small class="hf-streak-line" aria-live="polite">
					🔥 <b class="hf-cur"><?php echo (int) $s['current']; ?></b> <?php esc_html_e( 'day streak', 'habitforge' ); ?>
					&nbsp;·&nbsp; <?php esc_html_e( 'best', 'habitforge' ); ?> <b class="hf-bst"><?php echo (int) $s['best']; ?></b>
					&nbsp;·&nbsp; <b class="hf-tot"><?php echo (int) $s['total']; ?></b> <?php esc_html_e( 'total', 'habitforge' ); ?>
				</small>
			</div>
			<button type="button" class="hf-del" data-habit="<?php echo (int) $habit->ID; ?>" title="<?php esc_attr_e( 'Delete habit', 'habitforge' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: habit name */ __( 'Delete “%s”', 'habitforge' ), $habit->post_title ) ); ?>">✕</button>
		</div>
			<?php echo self::heatmap( $habit, $checkins, $color ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building. ?>
	</div>
		<?php endforeach; ?>

	<div class="hf-card">
		<form class="hf-add" id="hf-add">
			<input type="text" class="hf-emoji" name="emoji" value="⭐" maxlength="4" aria-label="<?php esc_attr_e( 'Emoji', 'habitforge' ); ?>">
			<input type="text" name="name" placeholder="<?php esc_attr_e( 'New habit, e.g. Meditate 10 minutes', 'habitforge' ); ?>" aria-label="<?php esc_attr_e( 'Habit name', 'habitforge' ); ?>" required>
			<div class="hf-swatches" role="radiogroup" aria-label="<?php esc_attr_e( 'Color', 'habitforge' ); ?>">
				<?php foreach ( $colors as $hex => $label ) : ?>
				<button type="button" role="radio" class="hf-swatch<?php echo $hex === $first_hex ? ' hf-sel' : ''; ?>" data-color="<?php echo esc_attr( $hex ); ?>" style="background:<?php echo esc_attr( $hex ); ?>" aria-checked="<?php echo $hex === $first_hex ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $label ); ?>"></button>
				<?php endforeach; ?>
			</div>
			<button type="submit" class="hf-submit"><?php esc_html_e( 'Add habit', 'habitforge' ); ?></button>
		</form>
	</div>
	<p class="hf-hint"><?php esc_html_e( 'Tick ✓ for today, or click (or press Enter on) any past day in the grid to fill it in.', 'habitforge' ); ?></p>
</div>
<script>
(function () {
	var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var nonce = <?php echo wp_json_encode( $nonce ); ?>;
	var genericError = <?php echo wp_json_encode( __( 'Something went wrong. Please try again.', 'habitforge' ) ); ?>;
	var defaultColor = <?php echo wp_json_encode( $first_hex ); ?>;

	function post(action, data) {
		var body = new URLSearchParams(data);
		body.set('action', 'habitforge_' + action);
		body.set('nonce', nonce);
		return fetch(ajax, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.catch(function () { return { success: false }; });
	}

	// On narrow screens, start each heatmap at the most recent weeks.
	document.querySelectorAll('.hf-heatmap').forEach(function (h) { h.scrollLeft = h.scrollWidth; });

	function showError(res) {
		window.alert((res && res.data && res.data.message) || genericError);
	}

	// Reload only when the request succeeded; otherwise explain why.
	function reloadOrWarn(res) {
		if (res && res.success) {
			location.reload();
		} else {
			showError(res);
		}
	}

	function updateCard(card, stats) {
		card.querySelector('.hf-cur').textContent = stats.current;
		card.querySelector('.hf-bst').textContent = stats.best;
		card.querySelector('.hf-tot').textContent = stats.total;
	}

	function refreshTotals() {
		var total = document.querySelectorAll('.hf-check').length;
		var done = document.querySelectorAll('.hf-check.hf-done').length;
		var best = 0;
		document.querySelectorAll('.hf-bst').forEach(function (b) { best = Math.max(best, parseInt(b.textContent, 10) || 0); });
		document.getElementById('hf-done').textContent = done + ' / ' + total;
		document.getElementById('hf-best').textContent = best;
	}

	document.addEventListener('click', function (e) {
		var el = e.target;

		if (el.classList.contains('hf-swatch')) {
			el.closest('.hf-swatches').querySelectorAll('.hf-swatch').forEach(function (s) {
				s.classList.remove('hf-sel');
				s.setAttribute('aria-checked', 'false');
			});
			el.classList.add('hf-sel');
			el.setAttribute('aria-checked', 'true');
			return;
		}

		if (el.classList.contains('hf-del')) {
			if (!confirm(<?php echo wp_json_encode( __( 'Delete this habit and its history?', 'habitforge' ) ); ?>)) return;
			post('delete', { habit: el.dataset.habit }).then(reloadOrWarn);
			return;
		}

		if (!el.classList.contains('hf-check') && !el.classList.contains('hf-cell')) return;
		// Use aria-busy rather than disabled, so keyboard focus stays on the button.
		if (el.getAttribute('aria-busy') === 'true') return;
		el.setAttribute('aria-busy', 'true');

		post('toggle', { habit: el.dataset.habit, date: el.dataset.date }).then(function (res) {
			el.removeAttribute('aria-busy');
			if (!res.success) { showError(res); return; }
			var card = el.closest('.hf-card');
			var color = card.dataset.color || defaultColor;
			var on = res.data.checked;
			updateCard(card, res.data);
			// Sync the today button and the matching heatmap cell.
			card.querySelectorAll('[data-date="' + el.dataset.date + '"]').forEach(function (p) {
				p.classList.toggle(p.classList.contains('hf-check') ? 'hf-done' : 'hf-on', on);
				p.style.background = on ? color : '';
				p.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			refreshTotals();
		});
	});

	document.getElementById('hf-add').addEventListener('submit', function (e) {
		e.preventDefault();
		var f = e.target;
		var button = f.querySelector('.hf-submit');
		if (button.disabled) return;
		button.disabled = true;
		post('add', {
			name: f.querySelector('[name=name]').value,
			emoji: f.querySelector('[name=emoji]').value,
			color: f.querySelector('.hf-swatch.hf-sel').dataset.color
		}).then(function (res) {
			if (!res.success) button.disabled = false;
			reloadOrWarn(res);
		});
	});
})();
</script>
</body>
</html>
		<?php
	}
}

HabitForge::init();
