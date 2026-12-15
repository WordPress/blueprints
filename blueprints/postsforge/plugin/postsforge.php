<?php
/**
 * Plugin Name: PostsForge
 * Plugin URI: https://github.com/WordPress/blueprints/tree/trunk/blueprints/postsforge
 * Description: An editorial calendar for your posts. See your publishing month at a glance, quick-add draft ideas on any day, and drag posts to reschedule.
 * Version: 1.1.0
 * Author: Muryam Sultana
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: postsforge
 *
 * @package PostsForge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editorial calendar app: a standalone month view of posts at /calendar/.
 */
class PostsForge {

	const PAGE_SLUG   = 'calendar';
	const PAGE_OPTION = 'postsforge_page_id';
	const NONCE       = 'postsforge_action';
	const MAX_POSTS   = 500;

	/**
	 * Post statuses shown on the calendar.
	 *
	 * @var string[]
	 */
	private static $statuses = array( 'publish', 'future', 'draft', 'pending' );

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_app' ) );
		add_action( 'wp_ajax_postsforge_add', array( __CLASS__, 'ajax_add' ) );
		add_action( 'wp_ajax_postsforge_move', array( __CLASS__, 'ajax_move' ) );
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
	 * Creates the app's own page on activation and remembers its ID.
	 *
	 * An existing page that happens to use the `calendar` slug is never taken
	 * over; WordPress gives the new page a unique slug (e.g. calendar-2) instead.
	 */
	public static function activate() {
		if ( ! self::page_id() ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Calendar', 'postsforge' ),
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
	 * URL of the calendar page; works with Plain permalinks too.
	 *
	 * @return string
	 */
	private static function app_url() {
		$id = self::page_id();
		return $id ? get_permalink( $id ) : home_url( '/' );
	}

	/**
	 * Adds the PostsForge launcher tile to My Apps (matches app-meta.json).
	 *
	 * @param array $apps Registered My Apps entries.
	 * @return array
	 */
	private static function register_my_app( $apps ) {
		$apps['postsforge'] = array(
			'name'            => __( 'PostsForge', 'postsforge' ),
			'description'     => __( 'An editorial calendar for planning and rescheduling your posts.', 'postsforge' ),
			'url'             => self::app_url(),
			'dashicon'        => 'dashicons-calendar-alt',
			'icon_background' => 'linear-gradient(135deg, #0284c7, #38bdf8)',
			'icon_color'      => '#fff',
			'icon_shadow'     => true,
		);
		return $apps;
	}

	/**
	 * Adds a Calendar admin menu item that opens the app.
	 */
	public static function admin_menu() {
		$hook = add_menu_page(
			__( 'Calendar', 'postsforge' ),
			__( 'Calendar', 'postsforge' ),
			'edit_posts',
			'postsforge',
			'__return_empty_string',
			'dashicons-calendar-alt',
			32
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
		if ( ! current_user_can( 'edit_posts' ) || ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			self::fail( __( 'You are not allowed to do that.', 'postsforge' ), 403 );
		}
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
	 * Quick-adds a draft post on a given day at 09:00 site time.
	 */
	public static function ajax_add() {
		self::check_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$date  = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		// phpcs:enable
		if ( '' === $title || ! self::parse_day( $date ) ) {
			self::fail( __( 'Please enter a title and a valid date.', 'postsforge' ) );
		}
		$local = $date . ' 09:00:00';
		$id    = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'draft',
				// wp_insert_post() unslashes its input, so re-slash to keep backslashes.
				'post_title'    => wp_slash( $title ),
				'post_date'     => $local,
				'post_date_gmt' => get_gmt_from_date( $local ),
			),
			true
		);
		if ( ! $id || is_wp_error( $id ) ) {
			self::fail( __( 'The draft could not be saved.', 'postsforge' ), 500 );
		}
		wp_send_json_success( array( 'id' => (int) $id ) );
	}

	/**
	 * Moves a post to another day, keeping its time of day.
	 */
	public static function ajax_move() {
		self::check_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$post_id = isset( $_POST['post'] ) ? absint( wp_unslash( $_POST['post'] ) ) : 0;
		$date    = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		// phpcs:enable
		$post = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || 'post' !== $post->post_type || ! self::parse_day( $date ) ) {
			self::fail( __( 'Post or date not found.', 'postsforge' ) );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			self::fail( __( 'You are not allowed to move this post.', 'postsforge' ), 403 );
		}

		// post_date is already in site time, so keep its time portion as-is.
		$local = $date . ' ' . substr( $post->post_date, 11, 8 );
		if ( $local === $post->post_date ) {
			wp_send_json_success( array( 'status' => $post->post_status ) );
		}
		$result = wp_update_post(
			array(
				'ID'            => $post_id,
				'post_date'     => $local,
				'post_date_gmt' => get_gmt_from_date( $local ),
				'edit_date'     => true,
			),
			true
		);
		if ( ! $result || is_wp_error( $result ) ) {
			self::fail( __( 'The post could not be moved.', 'postsforge' ), 500 );
		}
		wp_send_json_success( array( 'status' => get_post_status( $post_id ) ) );
	}

	// -------------------------------------------------------------- render --

	/**
	 * Renders the app on the Calendar page for users who can edit posts.
	 */
	public static function maybe_render_app() {
		$page_id = self::page_id();
		if ( ! $page_id || ! is_page( $page_id ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to view the editorial calendar.', 'postsforge' ),
				esc_html__( 'PostsForge', 'postsforge' ),
				array( 'response' => 403 )
			);
		}
		self::render_app();
		exit;
	}

	/**
	 * Gets the month's posts grouped by local day (Y-m-d).
	 *
	 * @param int  $year      Year.
	 * @param int  $month     Month (1-12).
	 * @param bool $truncated Set to true when the month has more than MAX_POSTS posts.
	 * @return array<string, WP_Post[]>
	 */
	private static function month_posts( $year, $month, &$truncated = false ) {
		$query = array(
			'post_type'      => 'post',
			'post_status'    => self::$statuses,
			// One extra row tells us whether the month went over the limit.
			'posts_per_page' => self::MAX_POSTS + 1,
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'date_query'     => array(
				array(
					'year'  => $year,
					'month' => $month,
				),
			),
		);
		// Users who can't edit others' posts only see their own, so every chip they see can be moved.
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$query['author'] = get_current_user_id();
		}
		$posts     = get_posts( $query );
		$truncated = count( $posts ) > self::MAX_POSTS;
		if ( $truncated ) {
			array_pop( $posts );
		}
		$by_day = array();
		foreach ( $posts as $post ) {
			// post_date is stored in site time; its first 10 characters are the local day.
			$by_day[ substr( $post->post_date, 0, 10 ) ][] = $post;
		}
		return $by_day;
	}

	/**
	 * Outputs the standalone calendar page.
	 */
	private static function render_app() {
		$tz    = wp_timezone();
		$today = wp_date( 'Y-m-d' );
		// WP reserves the `m` query var for date archives, so use `postsforge_month`.
		$requested = isset( $_GET['postsforge_month'] ) ? sanitize_text_field( wp_unslash( $_GET['postsforge_month'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$m         = preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $requested ) ? $requested : substr( $today, 0, 7 );

		$first      = DateTimeImmutable::createFromFormat( '!Y-m-d', $m . '-01', $tz );
		$year       = (int) $first->format( 'Y' );
		$month      = (int) $first->format( 'n' );
		$days_total = (int) $first->format( 't' );
		$week_start = (int) get_option( 'start_of_week' );
		$start_dow  = ( (int) $first->format( 'w' ) - $week_start + 7 ) % 7;
		$prev       = $first->modify( '-1 month' )->format( 'Y-m' );
		$next       = $first->modify( '+1 month' )->format( 'Y-m' );
		$by_day     = self::month_posts( $year, $month, $truncated );
		$nonce      = wp_create_nonce( self::NONCE );
		$app_url    = self::app_url();
		$month_name = wp_date( 'F Y', $first->getTimestamp(), $tz );
		$draft_date = substr( $today, 0, 7 ) === $m ? $today : $first->format( 'Y-m-d' );

		if ( defined( 'MY_APPS_VERSION' ) ) {
			// /my-apps/ is a rewrite rule, so Plain permalinks need the query var instead.
			$back_url   = get_option( 'permalink_structure' ) ? home_url( '/my-apps/' ) : add_query_arg( 'my_apps', '1', home_url( '/' ) );
			$back_label = __( 'My Apps', 'postsforge' );
		} else {
			$back_url   = admin_url();
			$back_label = __( 'Dashboard', 'postsforge' );
		}

		$counts = array(
			'publish' => 0,
			'future'  => 0,
			'draft'   => 0,
			'pending' => 0,
		);
		foreach ( $by_day as $day_posts ) {
			foreach ( $day_posts as $p ) {
				if ( isset( $counts[ $p->post_status ] ) ) {
					++$counts[ $p->post_status ];
				}
			}
		}

		$labels = array(
			'publish' => __( 'Published', 'postsforge' ),
			'future'  => __( 'Scheduled', 'postsforge' ),
			'draft'   => __( 'Draft', 'postsforge' ),
			'pending' => __( 'Pending', 'postsforge' ),
		);

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $month_name ); ?> &ndash; <?php esc_html_e( 'PostsForge', 'postsforge' ); ?></title>
<style>
:root {
	color-scheme: light dark;
	--bg: #f7f9fc; --paper: #fff; --ink: #172338; --muted: #596980; --line: #dce3ed;
	--blue: #175cd3; --focus: #175cd3; --wash: #edf4ff; --danger: #ac302c;
}
.s-publish { --tone: #096851; --dot: #109572; --tint: #e1f6ee; }
.s-future { --tone: #194bab; --dot: #3978e7; --tint: #e5efff; }
.s-draft { --tone: #864907; --dot: #dc850d; --tint: #fff2d6; }
.s-pending { --tone: #7035ae; --dot: #9655dc; --tint: #f2eaff; }
@media (prefers-color-scheme: dark) {
	:root {
		--bg: #101725; --paper: #192334; --ink: #f4f7ff; --muted: #b1bfd4; --line: #334154;
		--wash: #203559; --focus: #89baff; --danger: #ffa6a3;
	}
	.s-publish { --tone: #90e9c9; --tint: #143e39; }
	.s-future { --tone: #aeccff; --tint: #203a63; }
	.s-draft { --tone: #ffd28b; --tint: #49351f; }
	.s-pending { --tone: #dbbfff; --tint: #402c5e; }
}
* { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--ink); font: 14px/1.45 system-ui, sans-serif; }
a, button { color: inherit; text-decoration: none; cursor: pointer; }
button, input { font: inherit; }
button { padding: 0; border: 0; background: transparent; }
h1, h2, p { margin: 0; }
:focus-visible { outline: 3px solid var(--focus); outline-offset: 2px; }
svg:not([width]) { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
.pf-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
.pf-wrap { width: min(94%, 1350px); margin: auto; }
header { background: var(--paper); border-bottom: 1px solid var(--line); }
.pf-bar, .pf-brand, .pf-back, .pf-toolbar, nav, nav a, .pf-summary, .pf-hint, .pf-legend, .pf-legend span, .pf-actions, .pf-primary {
	display: flex; align-items: center; gap: 8px;
}
.pf-bar, .pf-summary { justify-content: space-between; }
.pf-bar { min-height: 70px; }
.pf-brand { gap: 11px; font-size: 21px; font-weight: 720; letter-spacing: -.04em; }
.pf-brand span { margin-inline-start: 6px; border-inline-start: 1px solid var(--line); padding-inline-start: 17px; font-size: 14px; letter-spacing: 0; color: var(--muted); font-weight: 500; }
.pf-back { min-height: 42px; color: var(--muted); font-weight: 550; }
.pf-back:hover { color: var(--focus); }
main { padding-block: 30px 42px; }
.pf-toolbar { flex-wrap: wrap; gap: 18px; }
h1 { font-size: clamp(26px, 2.4vw, 36px); letter-spacing: -.045em; line-height: 1.2; }
nav { gap: 0; }
nav a, .pf-actions button, .pf-primary {
	min-height: 38px; min-width: 38px; justify-content: center; padding-inline: 15px; border-radius: 8px;
	font-weight: 600; background: var(--paper); border: 1px solid var(--line);
}
nav a:not(:last-child) { padding: 0; }
nav a:first-child { border-start-end-radius: 0; border-end-end-radius: 0; }
nav a:nth-child(2) { border-start-start-radius: 0; border-end-start-radius: 0; border-inline-start: none; }
nav a:last-child { margin-inline-start: 10px; }
:dir(rtl) nav svg, :dir(rtl) .pf-back svg { transform: scaleX(-1); }
nav a:hover, .pf-actions button:hover { color: var(--focus); background: var(--wash); }
button.pf-primary { background: var(--blue); border-color: transparent; color: white; min-height: 41px; box-shadow: 0 2px 3px #162b5014; }
button.pf-primary:hover { color: white; background: #1049b2; }
.pf-new { margin-inline-start: auto; }
.pf-summary { margin: 21px 0 16px; font-size: 13px; color: var(--muted); }
.pf-legend { gap: 22px; }
.pf-legend span { gap: 7px; }
.pf-legend b { color: var(--ink); }
i { display: block; width: 9px; height: 9px; border-radius: 50%; background: var(--dot); }
.pf-hint svg { width: 15px; }
.pf-grid {
	display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 1px; border-radius: 14px;
	border: 1px solid var(--line); background: var(--line); overflow: hidden; box-shadow: 0 3px 8px #162b5006;
}
.pf-dow, .pf-off { background: var(--bg); color: var(--muted); }
.pf-dow, .pf-posts time { text-transform: uppercase; font-weight: 650; letter-spacing: .07em; font-size: 11px; text-align: center; }
.pf-dow { padding: 13px 0; }
.pf-day { position: relative; background: var(--paper); min-height: clamp(104px, 13.5vh, 156px); padding: 8px; }
.pf-off { padding: 8px; text-align: start; color: color-mix(in srgb, var(--muted) 65%, transparent); }
.pf-num, .pf-off { font-size: 13px; font-weight: 600; line-height: 26px; }
.pf-off { padding-inline-start: 16px; }
.pf-addbtn { display: flex; align-items: center; justify-content: space-between; width: 100%; }
.pf-addbtn:focus-visible { outline-offset: -2px; }
.pf-addbtn::before { content: ''; position: absolute; inset: 0; }
.pf-addbtn::after { content: '+'; color: var(--focus); font-size: 21px; line-height: 1; width: 26px; visibility: hidden; }
.pf-num { width: 26px; border-radius: 50%; }
.pf-today, .pf-day:has(.pf-addbtn:hover), .pf-over { background: var(--wash); }
.pf-today .pf-num { background: var(--blue); color: white; }
.pf-addbtn:is(:hover, :focus-visible)::after { visibility: visible; }
.pf-over { box-shadow: inset 0 0 0 2px var(--focus); }
.pf-dots, .pf-posts time, .pf-agenda { display: none; }
.pf-chip {
	position: relative; margin-top: 6px; padding: 7px 8px; border-radius: 6px; border-inline-start: 3px solid var(--dot);
	background: var(--tint); font-size: 13px; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere;
}
.pf-chip[draggable=true] { cursor: grab; }
.pf-chip a { display: block; }
.pf-chip a:hover { text-decoration: underline; }
.pf-meta { font-size: 11px; margin-bottom: 3px; font-weight: 550; color: var(--tone); }
.pf-meta span { white-space: nowrap; }
.pf-move { position: absolute; inset-inline-end: 2px; top: 1px; width: 25px; height: 25px; border-radius: 6px; background: var(--tint); color: var(--tone); display: grid; place-items: center; }
.pf-move:hover { background: var(--paper); }
@media (hover: none) and (min-width: 801px) {
	.pf-chip { padding-bottom: 32px; }
	.pf-move { top: auto; bottom: 1px; }
}
@media (hover: hover) and (min-width: 801px) {
	.pf-chip:not(:hover, :focus-within) .pf-move { opacity: 0; }
	.pf-chip:is(:hover, :focus-within) .pf-move { box-shadow: 0 0 0 1px var(--dot); background: var(--paper); }
}
.pf-empty, .pf-notice { border-radius: 10px; margin-top: 12px; background: var(--paper); padding: 14px; color: var(--muted); text-align: center; }
.pf-notice { border-inline-start: 3px solid var(--danger); }
dialog { width: min(420px, 94%); background: var(--paper); color: var(--ink); border: 0; border-radius: 16px; padding: 24px; box-shadow: 0 16px 70px #10192d33; }
dialog::backdrop { background: #0c193e60; }
form { display: grid; gap: 16px; }
label { font-weight: 600; }
input { display: block; width: 100%; min-width: 0; padding: 10px; margin-top: 6px; font-size: 16px; font-weight: 400; background: var(--bg); color: inherit; border: 1px solid var(--line); border-radius: 7px; }
.pf-post-title { overflow-wrap: anywhere; }
.pf-error, .pf-warning { color: var(--danger); }
.pf-error:empty { display: none; }
.pf-actions { justify-content: flex-end; margin-top: 6px; }
:disabled { opacity: .65; cursor: wait; }
@media (max-width: 800px) {
	.pf-wrap { width: calc(100% - 32px); }
	.pf-brand span, .pf-hint, .pf-addbtn::after { display: none; }
	.pf-bar { min-height: 60px; }
	.pf-brand { font-size: 19px; gap: 8px; }
	.pf-brand svg { width: 30px; }
	main { padding-block: 21px; }
	.pf-toolbar { gap: 12px; }
	h1 { font-size: 24px; }
	nav a { min-height: 40px; min-width: 44px; }
	.pf-new { font-size: 13px; gap: 5px; padding-inline: 11px; }
	.pf-summary { margin-block: 15px; font-size: 12px; }
	.pf-legend { width: 100%; gap: 6px; flex-wrap: wrap; justify-content: space-between; }
	.pf-legend span { gap: 4px; }
	i { width: 7px; height: 7px; }
	.pf-grid { border: 0; box-shadow: none; gap: 0; }
	.pf-day { display: contents; }
	.pf-dow, .pf-addbtn, .pf-off { background: var(--paper); }
	.pf-dow { padding: 10px 0 6px; }
	.pf-addbtn, .pf-off { height: 45px; text-align: center; padding: 4px 0; }
	.pf-addbtn { position: relative; flex-direction: column; justify-content: start; gap: 3px; }
	.pf-addbtn:hover { background: var(--wash); }
	.pf-over .pf-addbtn { background: var(--wash); box-shadow: inherit; }
	.pf-dots { display: flex; gap: 3px; }
	.pf-dots i { width: 5px; height: 5px; }
	.pf-agenda { display: block; }
	.pf-agenda h2 { font-size: 18px; margin: 21px 0 12px; letter-spacing: -.03em; }
	.pf-posts { display: grid; grid-template-columns: 45px 1fr; gap: 6px; margin-bottom: 11px; }
	.pf-posts time { display: block; padding-block: 7px; color: var(--muted); }
	.pf-posts b { display: block; font-size: 18px; color: var(--ink); }
	.pf-today time, .pf-today b { color: var(--focus); }
	.pf-chip { margin: 0; grid-column: 2; padding: 10px 12px; padding-inline-end: 46px; font-size: 14px; }
	.pf-meta { font-size: 12px; }
	.pf-move { width: 42px; height: 42px; top: calc(50% - 21px); }
}
@media (max-width: 620px) {
	h1 { width: 100%; }
}
@media (max-width: 364px) {
	nav a { min-width: 38px; }
	nav a:last-child { padding-inline: 9px; margin-inline-start: 5px; }
	.pf-new { padding-inline: 9px; }
	.pf-legend { display: grid; grid-template-columns: 1fr 1fr; }
}
</style>
</head>
<body>
<header>
	<div class="pf-wrap pf-bar">
		<div class="pf-brand">
			<svg width="34" height="34" viewBox="0 0 34 34" fill="none" aria-hidden="true">
				<rect width="34" height="34" rx="9" fill="var(--blue)"/>
				<path d="M10 9h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H10a2 2 0 0 1-2-2V11a2 2 0 0 1 2-2Zm3-2v4m8-4v4M8 15h18m-14 4h2m2 0h2m2 0h2m-10 4h2m2 0h2" stroke="white" stroke-width="1.8"/>
			</svg>
			<?php esc_html_e( 'PostsForge', 'postsforge' ); ?>
			<span><?php esc_html_e( 'Editorial calendar', 'postsforge' ); ?></span>
		</div>
		<a class="pf-back" href="<?php echo esc_url( $back_url ); ?>">
			<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M17 10H3m6-6-6 6 6 6"/></svg>
			<?php echo esc_html( $back_label ); ?>
		</a>
	</div>
</header>
<main class="pf-wrap">
	<div class="pf-toolbar">
		<h1><?php echo esc_html( $month_name ); ?></h1>
		<nav aria-label="<?php esc_attr_e( 'Calendar navigation', 'postsforge' ); ?>">
			<a href="<?php echo esc_url( add_query_arg( 'postsforge_month', $prev, $app_url ) ); ?>" aria-label="<?php esc_attr_e( 'Previous month', 'postsforge' ); ?>">
				<svg viewBox="0 0 20 20" aria-hidden="true"><path d="m12 5-5 5 5 5"/></svg>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'postsforge_month', $next, $app_url ) ); ?>" aria-label="<?php esc_attr_e( 'Next month', 'postsforge' ); ?>">
				<svg viewBox="0 0 20 20" aria-hidden="true"><path d="m8 5 5 5-5 5"/></svg>
			</a>
			<a href="<?php echo esc_url( $app_url ); ?>"><?php esc_html_e( 'Today', 'postsforge' ); ?></a>
		</nav>
		<button class="pf-primary pf-new" type="button" data-date="<?php echo esc_attr( $draft_date ); ?>">
			<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 10h14M10 3v14"/></svg>
			<?php esc_html_e( 'New draft', 'postsforge' ); ?>
		</button>
	</div>
		<?php if ( $truncated ) : ?>
	<p class="pf-notice" role="status">
			<?php
			/* translators: %d: maximum number of posts shown */
			echo esc_html( sprintf( __( 'This month has more than %1$d posts, so only the first %2$d are shown. Use Posts → All Posts to see the rest.', 'postsforge' ), self::MAX_POSTS, self::MAX_POSTS ) );
			?>
	</p>
	<?php endif; ?>

	<div class="pf-summary">
		<div class="pf-legend">
			<?php foreach ( $labels as $status => $label ) : ?>
			<span class="s-<?php echo esc_attr( $status ); ?>"><i></i><?php echo esc_html( $label ); ?> <b><?php echo (int) $counts[ $status ]; ?></b></span>
			<?php endforeach; ?>
		</div>
		<?php if ( $by_day ) : ?>
		<span class="pf-hint">
			<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 2v16M2 10h16M7 5l3-3 3 3M5 7l-3 3 3 3m10-6 3 3-3 3m-8 2 3 3 3-3"/></svg>
			<?php esc_html_e( 'Drag posts to reschedule', 'postsforge' ); ?>
		</span>
		<?php endif; ?>
	</div>

	<div class="pf-grid">
		<?php
		global $wp_locale;
		for ( $i = 0; $i < 7; $i++ ) {
			$weekday = $wp_locale->get_weekday( ( $week_start + $i ) % 7 );
			echo '<div class="pf-dow">' . esc_html( $wp_locale->get_weekday_abbrev( $weekday ) ) . '</div>';
		}
		$cells = (int) ceil( ( $start_dow + $days_total ) / 7 ) * 7;
		for ( $i = 0; $i < $cells; $i++ ) :
			$day_num = $i - $start_dow + 1;
			$day     = $first->setDate( $year, $month, $day_num );
			if ( $day_num < 1 || $day_num > $days_total ) {
				echo '<div class="pf-off" aria-hidden="true">' . (int) $day->format( 'j' ) . '</div>';
				continue;
			}
			$date      = $day->format( 'Y-m-d' );
			$day_posts = $by_day[ $date ] ?? array();
			$date_text = wp_date( get_option( 'date_format' ), $day->getTimestamp(), $tz );
			/* translators: %s: date */
			$add_label = sprintf( __( 'Add a draft on %s', 'postsforge' ), $date_text );
			?>
		<div class="pf-day<?php echo $date === $today ? ' pf-today' : ''; ?>" data-date="<?php echo esc_attr( $date ); ?>">
			<button class="pf-addbtn" type="button" title="<?php echo esc_attr( $add_label ); ?>" aria-label="<?php echo esc_attr( $add_label ); ?>" <?php echo $date === $today ? 'aria-current="date"' : ''; ?>>
				<span class="pf-num"><?php echo (int) $day_num; ?></span>
				<span class="pf-dots" aria-hidden="true">
					<?php foreach ( array_unique( wp_list_pluck( $day_posts, 'post_status' ) ) as $status ) : ?>
					<i class="s-<?php echo esc_attr( $status ); ?>"></i>
					<?php endforeach; ?>
				</span>
			</button>
			<?php if ( $day_posts ) : ?>
			<div class="pf-posts">
				<time datetime="<?php echo esc_attr( $date ); ?>"><?php echo esc_html( wp_date( 'D', $day->getTimestamp(), $tz ) ); ?><b><?php echo (int) $day_num; ?></b></time>
				<?php
				foreach ( $day_posts as $p ) :
					$title    = '' !== $p->post_title ? $p->post_title : __( '(no title)', 'postsforge' );
					$edit_url = get_edit_post_link( $p->ID, 'raw' );
					/* translators: %s: post title */
					$move_label = sprintf( __( 'Change date for “%s”', 'postsforge' ), $title );
					?>
				<div class="pf-chip s-<?php echo esc_attr( $p->post_status ); ?>" draggable="<?php echo $edit_url ? 'true' : 'false'; ?>" data-post="<?php echo (int) $p->ID; ?>">
					<div class="pf-meta">
						<?php echo esc_html( $labels[ $p->post_status ] ); ?> · <span><?php echo esc_html( get_post_time( get_option( 'time_format' ), false, $p, true ) ); ?></span>
					</div>
					<?php if ( $edit_url ) : ?>
					<a href="<?php echo esc_url( $edit_url ); ?>" target="_blank" rel="noopener" draggable="false" title="<?php echo esc_attr( $title ); ?>">
						<span class="pf-sr"><?php esc_html_e( 'Edit in a new tab', 'postsforge' ); ?></span><?php echo esc_html( $title ); ?>
					</a>
					<button type="button" class="pf-move" title="<?php echo esc_attr( $move_label ); ?>" aria-label="<?php echo esc_attr( $move_label ); ?>">
						<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 4h12a1 1 0 0 1 1 1v11H3V5a1 1 0 0 1 1-1ZM6 2v4m8-4v4M3 8h14m-9 4h4"/></svg>
					</button>
					<?php else : ?>
					<span><?php echo esc_html( $title ); ?></span>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php endfor; ?>
	</div>
		<?php if ( $by_day ) : ?>
	<section class="pf-agenda">
		<h2><?php esc_html_e( 'Monthly agenda', 'postsforge' ); ?></h2>
	</section>
	<?php else : ?>
	<p class="pf-empty"><?php esc_html_e( 'No posts this month. Select a date to start a draft.', 'postsforge' ); ?></p>
	<?php endif; ?>
</main>
<dialog aria-labelledby="pf-heading">
	<form>
		<h2 id="pf-heading"></h2>
		<p class="pf-post-title"></p>
		<label><?php esc_html_e( 'Post title', 'postsforge' ); ?><input type="text" name="title" required pattern=".*\S.*"></label>
		<label><?php esc_html_e( 'Date', 'postsforge' ); ?><input type="date" name="date" required min="1000-01-01" max="9999-12-31"></label>
		<p class="pf-warning"></p>
		<p class="pf-error" role="alert"></p>
		<div class="pf-actions">
			<button type="button"><?php esc_html_e( 'Cancel', 'postsforge' ); ?></button>
			<button class="pf-primary" type="submit"></button>
		</div>
	</form>
</dialog>
<script>
(function () {
	var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var nonce = <?php echo wp_json_encode( $nonce ); ?>;
	var genericError = <?php echo wp_json_encode( __( 'Something went wrong. Please try again.', 'postsforge' ) ); ?>;

	function post(action, data) {
		var body = new URLSearchParams(data);
		body.set('action', 'postsforge_' + action);
		body.set('nonce', nonce);
		return fetch(ajax, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.catch(function () { return { success: false }; });
	}

	const dialog = document.querySelector('dialog');
	const form = dialog.querySelector('form');
	const title = form.elements.title;
	const date = form.elements.date;
	const submit = form.querySelector('[type=submit]');
	const error = form.querySelector('.pf-error');
	const cancel = form.querySelector('[type=button]');
	const main = document.querySelector('main');
	const grid = main.querySelector('.pf-grid');
	let moving = null;

	// Keep keyboard and screen reader order aligned with the narrow layout.
	const agenda = document.querySelector('.pf-agenda');
	const compact = matchMedia('(max-width: 800px)');
	const groups = Array.from(grid.querySelectorAll('.pf-posts'), posts => [posts, posts.parentElement]);
	function layoutPosts() {
		for (const [posts, day] of groups) {
			(compact.matches ? agenda : day).append(posts);
		}
	}
	compact.addEventListener('change', layoutPosts);
	layoutPosts();

	function openForm(day, chip = null) {
		if (submit.disabled) return;
		moving = chip;
		form.reset();
		error.textContent = '';
		title.disabled = !!chip;
		title.parentElement.hidden = !!chip;
		date.value = day;
		form.querySelector('.pf-post-title').hidden = !chip;
		form.querySelector('.pf-post-title').textContent = chip ? chip.querySelector('a').title : '';
		const warning = form.querySelector('.pf-warning');
		warning.hidden = !chip || !chip.matches('.s-publish, .s-future');
		warning.textContent = chip?.matches('.s-publish')
			? <?php echo wp_json_encode( __( 'This post is published. Moving it to a future date will take it offline until then.', 'postsforge' ) ); ?>
			: <?php echo wp_json_encode( __( 'Moving this scheduled post to a past date will publish it immediately.', 'postsforge' ) ); ?>;
		form.querySelector('h2').textContent = chip
			? <?php echo wp_json_encode( __( 'Change post date', 'postsforge' ) ); ?>
			: <?php echo wp_json_encode( __( 'New draft', 'postsforge' ) ); ?>;
		submit.textContent = chip
			? <?php echo wp_json_encode( __( 'Change date', 'postsforge' ) ); ?>
			: <?php echo wp_json_encode( __( 'Save draft', 'postsforge' ) ); ?>;
		dialog.showModal();
		(chip ? date : title).focus();
	}

	function postDate(chip) {
		return chip.closest('.pf-posts').querySelector('time').dateTime;
	}

	document.querySelector('.pf-new').addEventListener('click', e => openForm(e.currentTarget.dataset.date));
	main.addEventListener('click', e => {
		const button = e.target.closest('.pf-addbtn, .pf-move');
		if (!button) return;
		const chip = button.closest('.pf-chip');
		const day = chip ? postDate(chip) : button.parentElement.dataset.date;
		openForm(day, chip);
	});
	cancel.addEventListener('click', () => dialog.close());
	dialog.addEventListener('cancel', e => {
		if (submit.disabled) e.preventDefault();
	});

	async function save(day, chip) {
		if (submit.disabled) return;
		submit.disabled = cancel.disabled = date.disabled = true;
		title.readOnly = true;
		error.textContent = '';
		const label = submit.textContent;
		submit.textContent = <?php echo wp_json_encode( __( 'Saving…', 'postsforge' ) ); ?>;
		const result = chip
			? await post('move', { post: chip.dataset.post, date: day })
			: await post('add', { title: title.value.trim(), date: day });
		if (result && result.success) {
			const destination = new URL(location.href);
			if (day.slice(0, 7) === <?php echo wp_json_encode( $m ); ?>) {
				location.reload();
			} else {
				destination.searchParams.set('postsforge_month', day.slice(0, 7));
				location.assign(destination);
			}
			return;
		}
		submit.disabled = cancel.disabled = date.disabled = false;
		title.readOnly = false;
		submit.textContent = label;
		if (!dialog.open) openForm(day, chip);
		error.textContent = result?.data?.message || genericError;
		(chip ? date : title).focus();
	}
	form.addEventListener('submit', e => {
		e.preventDefault();
		save(date.value, moving);
	});

	// Dragging a live or scheduled post requires explicit confirmation.
	let dragged = null;
	main.addEventListener('dragstart', e => {
		dragged = e.target.closest('.pf-chip[draggable=true]');
		if (!dragged) return;
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData('text/plain', dragged.dataset.post);
	});
	main.addEventListener('dragend', () => {
		dragged = null;
		grid.querySelectorAll('.pf-over').forEach(day => day.classList.remove('pf-over'));
	});
	grid.addEventListener('dragover', e => {
		const day = e.target.closest('.pf-day');
		if (!day || !dragged || day.dataset.date === postDate(dragged)) return;
		e.preventDefault();
		day.classList.add('pf-over');
	});
	grid.addEventListener('dragleave', e => {
		const day = e.target.closest('.pf-day');
		if (day && !day.contains(e.relatedTarget)) day.classList.remove('pf-over');
	});
	grid.addEventListener('drop', e => {
		const day = e.target.closest('.pf-day');
		if (!day || !dragged || day.dataset.date === postDate(dragged)) return;
		e.preventDefault();
		if (dragged.matches('.s-publish, .s-future')) {
			openForm(day.dataset.date, dragged);
		} else {
			save(day.dataset.date, dragged);
		}
	});
})();
</script>
</body>
</html>
		<?php
	}
}

PostsForge::init();
