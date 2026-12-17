<?php
/**
 * Plugin Name: ReadForge
 * Plugin URI: https://github.com/WordPress/blueprints/tree/trunk/blueprints/readforge
 * Description: A private reading tracker. Shelves for want-to-read, reading, and finished — with progress, star ratings, and a yearly goal. Your books, your data.
 * Version: 1.0.0
 * Author: Muryam Sultana
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: readforge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReadForge {

	const CPT       = 'readforge_book';
	const PAGE_SLUG = 'books';
	const NONCE     = 'readforge_action';
	const GOAL      = 'readforge_goal';
	const MAX_BOOKS = 500;
	// Users must be able to publish, since books are saved as published posts.
	const CAP = 'publish_posts';

	private static function shelves() {
		return array(
			'want'     => array(
				'label' => __( 'Want to Read', 'readforge' ),
				'color' => '#3b82f6',
			),
			'reading'  => array(
				'label' => __( 'Reading', 'readforge' ),
				'color' => '#f59e0b',
			),
			'finished' => array(
				'label' => __( 'Finished', 'readforge' ),
				'color' => '#22c55e',
			),
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_app' ) );
		add_action( 'wp_ajax_readforge_add', array( __CLASS__, 'ajax_add' ) );
		add_action( 'wp_ajax_readforge_move', array( __CLASS__, 'ajax_move' ) );
		add_action( 'wp_ajax_readforge_progress', array( __CLASS__, 'ajax_progress' ) );
		add_action( 'wp_ajax_readforge_rate', array( __CLASS__, 'ajax_rate' ) );
		add_action( 'wp_ajax_readforge_goal', array( __CLASS__, 'ajax_goal' ) );
		add_action( 'wp_ajax_readforge_delete', array( __CLASS__, 'ajax_delete' ) );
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

	public static function register_cpt() {
		register_post_type(
			self::CPT,
			array(
				'labels'   => array(
					'name'          => __( 'Books', 'readforge' ),
					'singular_name' => __( 'Book', 'readforge' ),
				),
				'public'   => false,
				'show_ui'  => false,
				'supports' => array( 'title', 'author' ),
			)
		);
	}

	public static function activate() {
		self::register_cpt();
		if ( ! get_page_by_path( self::PAGE_SLUG ) ) {
			wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Books', 'readforge' ),
					'post_name'    => self::PAGE_SLUG,
					'post_content' => '',
				)
			);
		}
		if ( ! get_option( self::GOAL ) ) {
			update_option( self::GOAL, 12 );
		}
		// Starter books so the shelves aren't empty on first run.
		$existing = get_posts(
			array(
				'post_type'      => self::CPT,
				'posts_per_page' => 1,
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! $existing ) {
			self::create_book( __( 'The Pragmatic Programmer', 'readforge' ), __( 'Hunt & Thomas', 'readforge' ), 'want', 0, 0 );
			self::create_book( __( 'Atomic Habits', 'readforge' ), __( 'James Clear', 'readforge' ), 'reading', 40, 0 );
			self::create_book( __( 'The Hobbit', 'readforge' ), __( 'J.R.R. Tolkien', 'readforge' ), 'finished', 100, 5 );
		}
		flush_rewrite_rules();
	}

	/**
	 * Creates a book. Returns the new post ID, or 0 on failure.
	 */
	private static function create_book( $title, $author, $shelf, $progress, $rating ) {
		$shelf = array_key_exists( $shelf, self::shelves() ) ? $shelf : 'want';
		$id    = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => sanitize_text_field( $title ),
			),
			true
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		$today = wp_date( 'Y-m-d' );
		if ( 'finished' === $shelf ) {
			$progress = 100;
		}
		update_post_meta( $id, '_readforge_author', sanitize_text_field( $author ) );
		update_post_meta( $id, '_readforge_shelf', $shelf );
		update_post_meta( $id, '_readforge_progress', max( 0, min( 100, (int) $progress ) ) );
		update_post_meta( $id, '_readforge_rating', max( 0, min( 5, (int) $rating ) ) );
		if ( 'reading' === $shelf ) {
			update_post_meta( $id, '_readforge_started', $today );
		}
		if ( 'finished' === $shelf ) {
			update_post_meta( $id, '_readforge_finished', $today );
		}
		return (int) $id;
	}

	/**
	 * Parses a stored Y-m-d date in the site timezone. Returns null when empty or invalid.
	 */
	private static function parse_date( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return null;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
		return $date ? $date : null;
	}

	private static function app_url() {
		$page = get_page_by_path( self::PAGE_SLUG );
		return $page ? get_permalink( $page ) : home_url( '/' . self::PAGE_SLUG . '/' );
	}

	/**
	 * Adds the ReadForge launcher tile to My Apps (matches app-meta.json).
	 */
	private static function register_my_app( $apps ) {
		$apps['readforge'] = array(
			'name'            => __( 'ReadForge', 'readforge' ),
			'description'     => __( 'A private reading tracker with shelves, progress, ratings and a yearly goal.', 'readforge' ),
			'url'             => self::app_url(),
			'dashicon'        => 'dashicons-book',
			'icon_background' => 'linear-gradient(135deg, #7c3aed, #c084fc)',
			'icon_color'      => '#fff',
			'icon_shadow'     => true,
		);
		return $apps;
	}

	public static function admin_menu() {
		$hook = add_menu_page(
			__( 'Books', 'readforge' ),
			__( 'Books', 'readforge' ),
			self::CAP,
			'readforge',
			'__return_empty_string',
			'dashicons-book',
			34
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

	private static function fail( $message, $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}

	private static function check_request() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			self::fail( __( 'You are not allowed to do that.', 'readforge' ), 403 );
		}
	}

	/**
	 * Validates the posted book ID and the current user's capability on that book.
	 */
	private static function get_book_or_fail( $cap = 'edit_post' ) {
		$id = isset( $_POST['book'] ) ? absint( wp_unslash( $_POST['book'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
		if ( ! $id || get_post_type( $id ) !== self::CPT ) {
			self::fail( __( 'Book not found.', 'readforge' ) );
		}
		if ( ! current_user_can( $cap, $id ) ) {
			self::fail( __( 'You are not allowed to change this book.', 'readforge' ), 403 );
		}
		return $id;
	}

	private static function posted_shelf( $fallback = '' ) {
		return isset( $_POST['shelf'] ) ? sanitize_key( wp_unslash( $_POST['shelf'] ) ) : $fallback; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
	}

	public static function ajax_add() {
		self::check_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$title  = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$author = isset( $_POST['author'] ) ? sanitize_text_field( wp_unslash( $_POST['author'] ) ) : '';
		// phpcs:enable
		$shelf = self::posted_shelf( 'want' );
		if ( '' === $title ) {
			self::fail( __( 'Please enter a title.', 'readforge' ) );
		}
		if ( ! array_key_exists( $shelf, self::shelves() ) ) {
			self::fail( __( 'Unknown shelf.', 'readforge' ) );
		}
		$id = self::create_book( $title, $author, $shelf, 'finished' === $shelf ? 100 : 0, 0 );
		if ( ! $id ) {
			self::fail( __( 'The book could not be saved.', 'readforge' ), 500 );
		}
		wp_send_json_success( array( 'id' => $id ) );
	}

	public static function ajax_move() {
		self::check_request();
		$id    = self::get_book_or_fail();
		$shelf = self::posted_shelf();
		if ( ! array_key_exists( $shelf, self::shelves() ) ) {
			self::fail( __( 'Unknown shelf.', 'readforge' ) );
		}
		$current = get_post_meta( $id, '_readforge_shelf', true );
		if ( $current === $shelf ) {
			// Nothing to do; keeps the original finished date intact.
			wp_send_json_success( array( 'unchanged' => true ) );
		}
		$today = wp_date( 'Y-m-d' );
		update_post_meta( $id, '_readforge_shelf', $shelf );
		if ( 'reading' === $shelf && ! get_post_meta( $id, '_readforge_started', true ) ) {
			update_post_meta( $id, '_readforge_started', $today );
		}
		if ( 'finished' === $shelf ) {
			update_post_meta( $id, '_readforge_progress', 100 );
			update_post_meta( $id, '_readforge_finished', $today );
		} else {
			delete_post_meta( $id, '_readforge_finished' );
		}
		wp_send_json_success();
	}

	public static function ajax_progress() {
		self::check_request();
		$id       = self::get_book_or_fail();
		$progress = isset( $_POST['progress'] ) ? (int) wp_unslash( $_POST['progress'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$progress = max( 0, min( 100, $progress ) );
		update_post_meta( $id, '_readforge_progress', $progress );
		wp_send_json_success( array( 'progress' => $progress ) );
	}

	public static function ajax_rate() {
		self::check_request();
		$id     = self::get_book_or_fail();
		$rating = isset( $_POST['rating'] ) ? (int) wp_unslash( $_POST['rating'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$rating = max( 0, min( 5, $rating ) );
		update_post_meta( $id, '_readforge_rating', $rating );
		wp_send_json_success( array( 'rating' => $rating ) );
	}

	public static function ajax_goal() {
		self::check_request();
		if ( ! current_user_can( 'manage_options' ) ) {
			self::fail( __( 'Only administrators can change the reading goal.', 'readforge' ), 403 );
		}
		$goal = isset( $_POST['goal'] ) ? (int) wp_unslash( $_POST['goal'] ) : 12; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_request().
		$goal = max( 1, min( 999, $goal ) );
		update_option( self::GOAL, $goal );
		wp_send_json_success( array( 'goal' => $goal ) );
	}

	public static function ajax_delete() {
		self::check_request();
		$id = self::get_book_or_fail( 'delete_post' );
		if ( ! wp_trash_post( $id ) ) {
			self::fail( __( 'The book could not be deleted.', 'readforge' ), 500 );
		}
		wp_send_json_success();
	}

	// -------------------------------------------------------------- render --

	public static function maybe_render_app() {
		if ( ! is_page( self::PAGE_SLUG ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! current_user_can( self::CAP ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to view this reading list.', 'readforge' ),
				esc_html__( 'ReadForge', 'readforge' ),
				array( 'response' => 403 )
			);
		}
		self::render_app();
		exit;
	}

	private static function render_app() {
		$shelves = self::shelves();
		$query   = array(
			'post_type'      => self::CPT,
			'posts_per_page' => self::MAX_BOOKS,
			'no_found_rows'  => true,
			'post_status'    => 'publish',
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);
		// Users who can't edit others' posts only see (and can only change) their own books.
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$query['author'] = get_current_user_id();
		}
		$books    = get_posts( $query );
		$by_shelf = array_fill_keys( array_keys( $shelves ), array() );
		$year     = (int) wp_date( 'Y' );
		$done     = 0;
		foreach ( $books as $book ) {
			$shelf = get_post_meta( $book->ID, '_readforge_shelf', true );
			if ( ! isset( $by_shelf[ $shelf ] ) ) {
				$shelf = 'want';
			}
			$by_shelf[ $shelf ][] = $book;
			if ( 'finished' === $shelf ) {
				$finished = self::parse_date( get_post_meta( $book->ID, '_readforge_finished', true ) );
				if ( $finished && (int) $finished->format( 'Y' ) === $year ) {
					++$done;
				}
			}
		}
		$goal     = max( 1, (int) get_option( self::GOAL, 12 ) );
		$nonce    = wp_create_nonce( self::NONCE );
		$can_goal = current_user_can( 'manage_options' );
		if ( defined( 'MY_APPS_VERSION' ) ) {
			// /my-apps/ is a rewrite rule, so Plain permalinks need the query var instead.
			$back_url   = get_option( 'permalink_structure' ) ? home_url( '/my-apps/' ) : add_query_arg( 'my_apps', '1', home_url( '/' ) );
			$back_label = __( 'My Apps', 'readforge' );
		} else {
			$back_url   = admin_url();
			$back_label = __( 'Dashboard', 'readforge' );
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php esc_html_e( 'ReadForge', 'readforge' ); ?></title>
<style>
:root {
	--bg: #f6f7f9; --card: #ffffff; --text: #1a202c; --muted: #64748b;
	--line: #e2e8f0; --accent: #7c3aed; --star: #f59e0b; --star-off: #7c8799;
}
@media (prefers-color-scheme: dark) {
	:root { --bg: #141020; --card: #1f1a30; --text: #ece8f8; --muted: #9a92b8; --line: #2e2749; --star-off: #7a72a0; }
}
* { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--text); font: 15px/1.5 -apple-system, "Segoe UI", Roboto, sans-serif; }
.rf-wrap { max-width: 1020px; margin: 0 auto; padding: 22px 16px 60px; }
.rf-top { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
.rf-top h1 { font-size: 24px; margin: 0; }
.rf-back { display: inline-block; margin-bottom: 4px; color: var(--muted); font-size: 12.5px; text-decoration: none; }
.rf-back:hover, .rf-back:focus-visible { color: var(--accent); text-decoration: underline; }
.rf-top h1 span { color: var(--accent); }
.rf-goal { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 10px 16px; display: flex; align-items: center; gap: 12px; }
.rf-goal b { font-size: 18px; white-space: nowrap; }
.rf-goal input:disabled { opacity: .6; }
.rf-goal input { width: 58px; padding: 5px 8px; border: 1px solid var(--line); border-radius: 8px; background: var(--bg); color: var(--text); font-size: 15px; text-align: center; }
.rf-goalbar { width: 130px; height: 8px; border-radius: 999px; background: var(--bg); overflow: hidden; }
.rf-goalbar i { display: block; height: 100%; background: var(--accent); }
.rf-addcard { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 13px 16px; margin: 16px 0 20px; }
.rf-add { display: flex; gap: 8px; flex-wrap: wrap; }
.rf-add input, .rf-add select { padding: 9px 12px; border: 1px solid var(--line); border-radius: 9px; background: var(--bg); color: var(--text); font-size: 14.5px; }
.rf-add input[name=title] { flex: 2 1 200px; }
.rf-add input[name=author] { flex: 1 1 140px; }
.rf-add button { padding: 9px 18px; border: 0; border-radius: 9px; background: var(--accent); color: #fff; font-weight: 600; font-size: 14.5px; cursor: pointer; }
.rf-board { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.rf-shelf { background: color-mix(in srgb, var(--card) 55%, var(--bg)); border: 1px solid var(--line); border-radius: 12px; padding: 10px; min-height: 240px; }
.rf-shelf.rf-over { outline: 2px dashed var(--accent); }
.rf-shelfhead { display: flex; align-items: center; gap: 7px; font-weight: 700; font-size: 13.5px; margin: 2px 2px 10px; }
.rf-shelfhead i { width: 9px; height: 9px; border-radius: 50%; }
.rf-shelfhead small { color: var(--muted); font-weight: 600; margin-left: auto; }
.rf-book { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px; margin-bottom: 8px; cursor: grab; }
.rf-book b { display: block; font-size: 14px; }
.rf-au { color: var(--muted); font-size: 12.5px; }
.rf-range { -webkit-appearance: none; appearance: none; display: block; width: 100%; height: 9px; margin: 10px 0 0; border-radius: 999px; background: linear-gradient(to right, #f59e0b var(--p, 0%), var(--bg) var(--p, 0%)); cursor: pointer; }
.rf-range::-webkit-slider-thumb { -webkit-appearance: none; width: 15px; height: 15px; border-radius: 50%; background: #f59e0b; border: 2px solid var(--card); box-shadow: 0 0 0 1px #f59e0b; }
.rf-range::-moz-range-thumb { width: 11px; height: 11px; border-radius: 50%; background: #f59e0b; border: 2px solid var(--card); box-shadow: 0 0 0 1px #f59e0b; }
.rf-range::-moz-range-track { background: transparent; }
.rf-pct { font-size: 11px; color: var(--muted); margin-top: 3px; }
.rf-stars { display: flex; gap: 2px; margin-top: 6px; }
.rf-star { padding: 0 1px; border: 0; background: none; font-size: 15px; line-height: 1; cursor: pointer; color: var(--star-off); }
.rf-star.on { color: var(--star); }
.rf-range:focus-visible, .rf-star:focus-visible, .rf-move:focus-visible, .rf-del:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; border-radius: 4px; }
.rf-foot { display: flex; align-items: center; margin-top: 6px; }
.rf-date { font-size: 11px; color: var(--muted); }
.rf-move { margin-left: auto; padding: 2px 4px; border: 1px solid var(--line); border-radius: 6px; background: var(--bg); color: var(--muted); font-size: 11.5px; }
.rf-del { margin-left: 4px; border: 0; background: none; color: var(--muted); cursor: pointer; font-size: 13px; opacity: .5; }
.rf-del:hover, .rf-del:focus-visible { opacity: 1; color: #ef4444; }
.rf-add button:disabled { opacity: .6; cursor: progress; }
.rf-hint { margin-top: 14px; color: var(--muted); font-size: 12.5px; }
@media (max-width: 760px) { .rf-board { grid-template-columns: 1fr; } .rf-shelf { min-height: 0; } }
</style>
</head>
<body>
<div class="rf-wrap">
	<div class="rf-top">
		<div class="rf-brand">
			<a class="rf-back" href="<?php echo esc_url( $back_url ); ?>">&larr; <?php echo esc_html( $back_label ); ?></a>
			<h1>📚 Read<span>Forge</span></h1>
		</div>
		<div class="rf-goal">
			<b><?php echo (int) $done; ?> / <span id="rf-goalnum"><?php echo (int) $goal; ?></span></b>
			<span class="rf-goalbar"><i id="rf-goalfill" style="width:<?php echo esc_attr( min( 100, round( $done / $goal * 100 ) ) ); ?>%"></i></span>
			<span style="color:var(--muted);font-size:12.5px"><?php echo esc_html( sprintf( /* translators: %d: year */ __( 'books in %d — goal:', 'readforge' ), $year ) ); ?></span>
			<input type="number" id="rf-goal" min="1" max="999" value="<?php echo (int) $goal; ?>" data-saved="<?php echo (int) $goal; ?>" aria-label="<?php esc_attr_e( 'Yearly goal', 'readforge' ); ?>"<?php disabled( ! $can_goal ); ?>>
		</div>
	</div>

	<div class="rf-addcard">
		<form class="rf-add" id="rf-add">
			<input type="text" name="title" placeholder="<?php esc_attr_e( 'Book title', 'readforge' ); ?>" aria-label="<?php esc_attr_e( 'Book title', 'readforge' ); ?>" required>
			<input type="text" name="author" placeholder="<?php esc_attr_e( 'Author', 'readforge' ); ?>" aria-label="<?php esc_attr_e( 'Author', 'readforge' ); ?>">
			<select name="shelf" aria-label="<?php esc_attr_e( 'Shelf for the new book', 'readforge' ); ?>">
				<?php foreach ( $shelves as $key => $shelf ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $shelf['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit"><?php esc_html_e( 'Add book', 'readforge' ); ?></button>
		</form>
	</div>

	<div class="rf-board">
		<?php foreach ( $shelves as $key => $shelf ) : ?>
		<div class="rf-shelf" data-shelf="<?php echo esc_attr( $key ); ?>">
			<div class="rf-shelfhead">
				<i style="background:<?php echo esc_attr( $shelf['color'] ); ?>"></i>
				<?php echo esc_html( $shelf['label'] ); ?>
				<small><?php echo (int) count( $by_shelf[ $key ] ); ?></small>
			</div>
			<?php
			foreach ( $by_shelf[ $key ] as $book ) :
				$author   = get_post_meta( $book->ID, '_readforge_author', true );
				$progress = (int) get_post_meta( $book->ID, '_readforge_progress', true );
				$rating   = (int) get_post_meta( $book->ID, '_readforge_rating', true );
				$finished = self::parse_date( get_post_meta( $book->ID, '_readforge_finished', true ) );
				?>
			<div class="rf-book" draggable="true" data-book="<?php echo (int) $book->ID; ?>">
				<b><?php echo esc_html( $book->post_title ); ?></b>
				<?php if ( $author ) : ?>
				<span class="rf-au"><?php echo esc_html( $author ); ?></span>
				<?php endif; ?>
				<?php if ( 'reading' === $key ) : ?>
				<input type="range" class="rf-range" min="0" max="100" step="5" style="--p:<?php echo (int) $progress; ?>%" value="<?php echo (int) $progress; ?>" data-saved="<?php echo (int) $progress; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: book title */ __( 'Reading progress for “%s”', 'readforge' ), $book->post_title ) ); ?>" aria-valuetext="<?php echo esc_attr( $progress . '%' ); ?>">
				<span class="rf-pct" aria-hidden="true"><?php echo (int) $progress; ?>%</span>
				<?php endif; ?>
				<?php if ( 'finished' === $key ) : ?>
				<div class="rf-stars" role="group" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: book title */ __( 'Rating for “%s”', 'readforge' ), $book->post_title ) ); ?>">
					<?php for ( $s = 1; $s <= 5; $s++ ) : ?>
					<button type="button" class="rf-star<?php echo $s <= $rating ? ' on' : ''; ?>" data-star="<?php echo (int) $s; ?>" aria-pressed="<?php echo $s === $rating ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of stars */ _n( '%d star', '%d stars', $s, 'readforge' ), $s ) ); ?>">★</button>
					<?php endfor; ?>
				</div>
				<?php endif; ?>
				<div class="rf-foot">
					<?php if ( 'finished' === $key && $finished ) : ?>
					<span class="rf-date"><?php echo esc_html( wp_date( get_option( 'date_format' ), $finished->getTimestamp() ) ); ?></span>
					<?php endif; ?>
					<select class="rf-move" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: book title */ __( 'Move “%s” to shelf', 'readforge' ), $book->post_title ) ); ?>">
						<?php foreach ( $shelves as $move_key => $move_shelf ) : ?>
						<option value="<?php echo esc_attr( $move_key ); ?>"<?php selected( $move_key, $key ); ?>><?php echo esc_html( $move_shelf['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="rf-del" title="<?php esc_attr_e( 'Delete book', 'readforge' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: book title */ __( 'Delete “%s”', 'readforge' ), $book->post_title ) ); ?>">✕</button>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<?php endforeach; ?>
	</div>

	<p class="rf-hint"><?php esc_html_e( 'Drag a book between shelves (or use its shelf menu) · slide the progress bar to log where you are · click the stars to rate a finished book · dropping a book on Finished counts it toward this year\'s goal.', 'readforge' ); ?></p>
</div>
<script>
(function () {
	var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var nonce = <?php echo wp_json_encode( $nonce ); ?>;
	var genericError = <?php echo wp_json_encode( __( 'Something went wrong. Please try again.', 'readforge' ) ); ?>;

	function post(action, data) {
		var body = new URLSearchParams(data);
		body.set('action', 'readforge_' + action);
		body.set('nonce', nonce);
		return fetch(ajax, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.catch(function () { return { success: false }; });
	}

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

	function moveBook(book, shelf) {
		post('move', { book: book.dataset.book, shelf: shelf }).then(function (res) {
			if (!res.success) {
				// Put the shelf menu back so it matches where the book still is.
				book.querySelector('.rf-move').value = book.closest('.rf-shelf').dataset.shelf;
			}
			reloadOrWarn(res);
		});
	}

	function setPct(range, value) {
		range.closest('.rf-book').querySelector('.rf-pct').textContent = value + '%';
		range.setAttribute('aria-valuetext', value + '%');
		range.style.setProperty('--p', value + '%');
	}

	document.addEventListener('click', function (e) {
		var book = e.target.closest && e.target.closest('.rf-book');

		if (e.target.classList.contains('rf-del')) {
			if (!confirm(<?php echo wp_json_encode( __( 'Delete this book?', 'readforge' ) ); ?>)) return;
			post('delete', { book: book.dataset.book }).then(reloadOrWarn);
			return;
		}

		if (e.target.classList.contains('rf-star')) {
			var stars = e.target.closest('.rf-stars');
			var val = parseInt(e.target.dataset.star, 10);
			post('rate', { book: book.dataset.book, rating: val }).then(function (res) {
				if (!res.success) { showError(res); return; }
				stars.querySelectorAll('.rf-star').forEach(function (s, i) {
					s.classList.toggle('on', i < res.data.rating);
					s.setAttribute('aria-pressed', i + 1 === res.data.rating ? 'true' : 'false');
				});
			});
		}
	});

	// Progress: live label while sliding, save when the value is committed
	// (mouse release, touch end, or each arrow/Home/End/Page key press).
	document.addEventListener('input', function (e) {
		if (e.target.classList.contains('rf-range')) setPct(e.target, e.target.value);
	});
	document.addEventListener('change', function (e) {
		var range = e.target;
		if (!range.classList.contains('rf-range')) return;
		var book = range.closest('.rf-book');
		post('progress', { book: book.dataset.book, progress: range.value }).then(function (res) {
			var value = res.success ? res.data.progress : range.dataset.saved;
			if (!res.success) showError(res);
			range.value = value;
			range.dataset.saved = value;
			setPct(range, value);
		});
	});

	// Sliding the range must not start dragging the whole card.
	document.addEventListener('pointerdown', function (e) {
		if (e.target.classList.contains('rf-range')) e.target.closest('.rf-book').draggable = false;
	});
	function restoreDraggable() {
		document.querySelectorAll('.rf-book').forEach(function (b) { b.draggable = true; });
	}
	document.addEventListener('pointerup', restoreDraggable);
	document.addEventListener('pointercancel', restoreDraggable);

	// Keyboard / touch friendly shelf switcher.
	document.addEventListener('change', function (e) {
		if (!e.target.classList.contains('rf-move')) return;
		moveBook(e.target.closest('.rf-book'), e.target.value);
	});

	document.getElementById('rf-goal').addEventListener('change', function () {
		var input = this;
		post('goal', { goal: input.value }).then(function (res) {
			// On failure, put the last saved goal back.
			if (!res.success) input.value = input.dataset.saved;
			reloadOrWarn(res);
		});
	});

	// Drag between shelves.
	var dragged = null;
	document.addEventListener('dragstart', function (e) {
		var book = e.target.closest && e.target.closest('.rf-book');
		if (book) { dragged = book; e.dataTransfer.effectAllowed = 'move'; }
	});
	document.addEventListener('dragend', function () {
		dragged = null;
		document.querySelectorAll('.rf-over').forEach(function (el) { el.classList.remove('rf-over'); });
	});
	document.addEventListener('dragover', function (e) {
		var shelf = e.target.closest && e.target.closest('.rf-shelf');
		if (shelf && dragged) { e.preventDefault(); shelf.classList.add('rf-over'); }
	});
	document.addEventListener('dragleave', function (e) {
		var shelf = e.target.closest && e.target.closest('.rf-shelf');
		if (shelf) shelf.classList.remove('rf-over');
	});
	document.addEventListener('drop', function (e) {
		var shelf = e.target.closest && e.target.closest('.rf-shelf');
		if (!shelf || !dragged) return;
		e.preventDefault();
		shelf.classList.remove('rf-over');
		var book = dragged;
		dragged = null;
		// Dropped back on its own shelf: nothing to save.
		if (book.closest('.rf-shelf') === shelf) return;
		moveBook(book, shelf.dataset.shelf);
	});

	document.getElementById('rf-add').addEventListener('submit', function (e) {
		e.preventDefault();
		var f = e.target;
		var button = f.querySelector('button[type=submit]');
		if (button.disabled) return;
		button.disabled = true;
		post('add', { title: f.title.value, author: f.author.value, shelf: f.shelf.value })
			.then(function (res) {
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

ReadForge::init();
