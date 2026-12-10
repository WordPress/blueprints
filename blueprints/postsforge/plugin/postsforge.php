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
		$start_dow  = (int) $first->format( 'w' ); // 0 = Sunday.
		$prev       = $first->modify( '-1 month' )->format( 'Y-m' );
		$next       = $first->modify( '+1 month' )->format( 'Y-m' );
		$by_day     = self::month_posts( $year, $month, $truncated );
		$nonce      = wp_create_nonce( self::NONCE );
		$app_url    = self::app_url();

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
<title><?php esc_html_e( 'PostsForge', 'postsforge' ); ?></title>
<style>
:root {
	--bg: #f6f7f9; --card: #ffffff; --text: #1a202c; --muted: #64748b;
	--line: #e2e8f0; --accent: #0ea5e9;
	--publish: #22c55e; --future: #3b82f6; --draft: #f59e0b; --pending: #a855f7;
}
@media (prefers-color-scheme: dark) {
	:root { --bg: #0d1521; --card: #172131; --text: #e7edf5; --muted: #8da2ba; --line: #263448; }
}
* { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--text); font: 15px/1.45 -apple-system, "Segoe UI", Roboto, sans-serif; }
.pf-wrap { max-width: 1060px; margin: 0 auto; padding: 22px 16px 60px; }
.pf-top { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
.pf-top h1 { font-size: 24px; margin: 0; }
.pf-back { display: inline-block; margin-bottom: 4px; color: var(--muted); font-size: 12.5px; text-decoration: none; }
.pf-back:hover, .pf-back:focus-visible { color: var(--accent); text-decoration: underline; }
.pf-top h1 span { color: var(--accent); }
.pf-nav { display: flex; align-items: center; gap: 10px; }
.pf-nav a { text-decoration: none; color: var(--text); background: var(--card); border: 1px solid var(--line); border-radius: 9px; padding: 6px 13px; font-weight: 600; }
.pf-nav a:hover { border-color: var(--accent); color: var(--accent); }
.pf-month { font-size: 18px; font-weight: 700; min-width: 170px; text-align: center; }
.pf-legend { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 14px; font-size: 12.5px; color: var(--muted); }
.pf-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; }
.pf-legend b { color: var(--text); }
.pf-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; }
.pf-dow { text-align: center; font-size: 12px; color: var(--muted); font-weight: 600; padding: 4px 0; }
.pf-day { background: var(--card); border: 1px solid var(--line); border-radius: 10px; min-height: 104px; padding: 6px; position: relative; display: flex; flex-direction: column; gap: 4px; }
.pf-day.pf-off { opacity: .35; background: transparent; }
.pf-day.pf-today { border-color: var(--accent); box-shadow: 0 0 0 1px var(--accent); }
.pf-num { font-size: 12px; color: var(--muted); font-weight: 600; }
.pf-today .pf-num { color: var(--accent); }
.pf-day.pf-over { outline: 2px dashed var(--accent); }
.pf-chip { border-radius: 7px; padding: 3px 7px; font-size: 12px; line-height: 1.3; cursor: grab; color: #fff; display: flex; align-items: center; gap: 5px; overflow: hidden; }
.pf-chip span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; }
.pf-chip a { color: #fff; opacity: .75; text-decoration: none; flex: none; font-size: 11px; }
.pf-chip a:hover { opacity: 1; }
.pf-chip.s-publish { background: var(--publish); }
.pf-chip.s-future { background: var(--future); }
.pf-chip.s-draft { background: var(--draft); }
.pf-chip.s-pending { background: var(--pending); }
.pf-addbtn { position: absolute; top: 4px; right: 5px; border: 0; background: none; color: var(--muted); font-size: 15px; cursor: pointer; opacity: 0; padding: 0 3px; }
.pf-day:hover .pf-addbtn, .pf-addbtn:focus-visible { opacity: .8; }
.pf-addbtn:focus-visible, .pf-nav a:focus-visible, .pf-chip a:focus-visible, .pf-back:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; border-radius: 4px; }
@media (hover: none) { .pf-addbtn { opacity: .8; } }
.pf-addbtn:hover { color: var(--accent); }
.pf-quick { width: 100%; border: 1px solid var(--accent); border-radius: 7px; padding: 3px 6px; font-size: 12px; background: var(--bg); color: var(--text); }
.pf-notice { margin: 0 0 12px; padding: 8px 12px; border: 1px solid var(--draft); border-radius: 9px; background: var(--card); font-size: 13px; }
.pf-hint { margin-top: 14px; color: var(--muted); font-size: 12.5px; }
@media (max-width: 700px) {
	.pf-grid { grid-template-columns: repeat(7, minmax(44px, 1fr)); gap: 4px; }
	.pf-day { min-height: 64px; padding: 4px 3px; }
	.pf-chip { padding: 2px 3px; gap: 2px; font-size: 10px; align-items: flex-start; }
	.pf-chip span { white-space: normal; overflow-wrap: anywhere; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; }
	.pf-chip a { font-size: 10px; }
}
</style>
</head>
<body>
<div class="pf-wrap">
	<div class="pf-top">
		<div class="pf-brand">
			<a class="pf-back" href="<?php echo esc_url( $back_url ); ?>">&larr; <?php echo esc_html( $back_label ); ?></a>
			<h1>🗓️ Posts<span>Forge</span></h1>
		</div>
		<div class="pf-nav">
			<a href="<?php echo esc_url( add_query_arg( 'postsforge_month', $prev, $app_url ) ); ?>" aria-label="<?php esc_attr_e( 'Previous month', 'postsforge' ); ?>">←</a>
			<span class="pf-month" aria-live="polite"><?php echo esc_html( wp_date( 'F Y', $first->getTimestamp(), $tz ) ); ?></span>
			<a href="<?php echo esc_url( add_query_arg( 'postsforge_month', $next, $app_url ) ); ?>" aria-label="<?php esc_attr_e( 'Next month', 'postsforge' ); ?>">→</a>
		</div>
	</div>

		<?php if ( $truncated ) : ?>
	<p class="pf-notice" role="status">
			<?php
			/* translators: %d: maximum number of posts shown */
			echo esc_html( sprintf( __( 'This month has more than %1$d posts, so only the first %2$d are shown. Use Posts → All Posts to see the rest.', 'postsforge' ), self::MAX_POSTS, self::MAX_POSTS ) );
			?>
	</p>
	<?php endif; ?>

	<div class="pf-legend">
		<?php foreach ( $labels as $status => $label ) : ?>
		<span><i style="background:var(--<?php echo esc_attr( $status ); ?>)"></i><?php echo esc_html( $label ); ?>: <b><?php echo (int) $counts[ $status ]; ?></b></span>
		<?php endforeach; ?>
	</div>

	<div class="pf-grid">
		<?php
		$dow_names = array( __( 'Sun', 'postsforge' ), __( 'Mon', 'postsforge' ), __( 'Tue', 'postsforge' ), __( 'Wed', 'postsforge' ), __( 'Thu', 'postsforge' ), __( 'Fri', 'postsforge' ), __( 'Sat', 'postsforge' ) );
		foreach ( $dow_names as $dow ) {
			echo '<div class="pf-dow">' . esc_html( $dow ) . '</div>';
		}
		$cells = (int) ceil( ( $start_dow + $days_total ) / 7 ) * 7;
		for ( $i = 0; $i < $cells; $i++ ) {
			$day_num = $i - $start_dow + 1;
			if ( $day_num < 1 || $day_num > $days_total ) {
				echo '<div class="pf-day pf-off"></div>';
				continue;
			}
			$date = sprintf( '%04d-%02d-%02d', $year, $month, $day_num );
			printf(
				'<div class="pf-day%s" data-date="%s"><span class="pf-num">%d</span><button type="button" class="pf-addbtn" title="%s" aria-label="%s">＋</button>',
				$date === $today ? ' pf-today' : '',
				esc_attr( $date ),
				(int) $day_num,
				esc_attr__( 'Quick-add a draft on this day', 'postsforge' ),
				/* translators: %s: date */
				esc_attr( sprintf( __( 'Quick-add a draft on %s', 'postsforge' ), wp_date( get_option( 'date_format' ), $first->setDate( $year, $month, $day_num )->getTimestamp(), $tz ) ) )
			);
			foreach ( $by_day[ $date ] ?? array() as $p ) {
				printf(
					'<div class="pf-chip s-%s" draggable="true" data-post="%d" title="%s · %s"><span>%s</span><a href="%s" target="_blank" draggable="false" title="%s" aria-label="%s">✎</a></div>',
					esc_attr( $p->post_status ),
					(int) $p->ID,
					esc_attr( $labels[ $p->post_status ] ?? $p->post_status ),
					esc_attr( substr( $p->post_date, 11, 5 ) ),
					esc_html( $p->post_title ? $p->post_title : __( '(no title)', 'postsforge' ) ),
					esc_url( get_edit_post_link( $p->ID, 'raw' ) ),
					esc_attr__( 'Edit post', 'postsforge' ),
					/* translators: %s: post title */
					esc_attr( sprintf( __( 'Edit “%s” (opens in a new tab)', 'postsforge' ), $p->post_title ? $p->post_title : __( '(no title)', 'postsforge' ) ) )
				);
			}
			echo '</div>';
		}
		?>
	</div>

	<p class="pf-hint"><?php esc_html_e( 'Hover a day and click ＋ to quick-add a draft · drag a post to another day to move it · ✎ opens the editor, where you can also change the date.', 'postsforge' ); ?></p>
</div>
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

	// Reload only when the request succeeded; otherwise explain why.
	function reloadOrWarn(res) {
		if (res && res.success) {
			location.reload();
		} else {
			window.alert((res && res.data && res.data.message) || genericError);
		}
	}

	// Quick-add: ＋ swaps to an inline input; Enter saves, Esc cancels.
	document.addEventListener('click', function (e) {
		if (!e.target.classList.contains('pf-addbtn')) return;
		var button = e.target;
		var day = button.closest('.pf-day');
		if (day.querySelector('.pf-quick')) return;
		var saving = false;
		var input = document.createElement('input');
		input.type = 'text';
		input.className = 'pf-quick';
		input.placeholder = <?php echo wp_json_encode( __( 'Post title…', 'postsforge' ) ); ?>;
		input.setAttribute('aria-label', button.getAttribute('aria-label'));
		day.appendChild(input);
		input.focus();
		function close() { input.remove(); button.focus(); }
		input.addEventListener('keydown', function (ev) {
			if (ev.key === 'Escape') { close(); }
			if (ev.key === 'Enter' && input.value.trim() && !saving) {
				saving = true;
				input.disabled = true;
				post('add', { title: input.value.trim(), date: day.dataset.date }).then(function (res) {
					if (!res.success) { saving = false; input.disabled = false; input.focus(); }
					reloadOrWarn(res);
				});
			}
		});
		input.addEventListener('blur', function () {
			// Disabling the input during a save also blurs it, so only remove it
			// if it is still idle and not focused (a failed save refocuses it).
			setTimeout(function () { if (!saving && document.activeElement !== input) input.remove(); }, 150);
		});
	});

	// Drag posts between days to reschedule.
	var dragged = null;
	document.addEventListener('dragstart', function (e) {
		var chip = e.target.closest && e.target.closest('.pf-chip');
		if (chip) { dragged = chip; e.dataTransfer.effectAllowed = 'move'; }
	});
	document.addEventListener('dragend', function () {
		dragged = null;
		document.querySelectorAll('.pf-over').forEach(function (el) { el.classList.remove('pf-over'); });
	});
	document.addEventListener('dragover', function (e) {
		var day = e.target.closest && e.target.closest('.pf-day:not(.pf-off)');
		if (day && dragged) { e.preventDefault(); day.classList.add('pf-over'); }
	});
	document.addEventListener('dragleave', function (e) {
		var day = e.target.closest && e.target.closest('.pf-day');
		if (day) day.classList.remove('pf-over');
	});
	document.addEventListener('drop', function (e) {
		var day = e.target.closest && e.target.closest('.pf-day:not(.pf-off)');
		if (!day || !dragged) return;
		e.preventDefault();
		day.classList.remove('pf-over');
		var chip = dragged;
		dragged = null;
		// Dropped back on its own day: nothing to save.
		if (chip.closest('.pf-day') === day) return;
		if (chip.classList.contains('s-publish') &&
			!confirm(<?php echo wp_json_encode( __( 'This post is already published — moving it changes its publish date. Continue?', 'postsforge' ) ); ?>)) {
			return;
		}
		post('move', { post: chip.dataset.post, date: day.dataset.date }).then(reloadOrWarn);
	});
})();
</script>
</body>
</html>
		<?php
	}
}

PostsForge::init();
