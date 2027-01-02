<?php
/**
 * Plugin Name: House Cleaning Quote
 * Description: A residential cleaning estimate and one crew’s appointment calendar for WordPress Playground.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * @package Playground\Cleaning
 */

namespace Playground\Cleaning;

defined( 'ABSPATH' ) || exit;

const FREQUENCIES = array(
	'once'     => 'One time',
	'weekly'   => 'Weekly',
	'biweekly' => 'Every two weeks',
);

/**
 * Create or update the private bookings table.
 */
function install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$wpdb->prefix}sd_bookings (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		start_local char(16) NOT NULL,
		end_local char(16) NOT NULL,
		minutes int NOT NULL,
		visit text NOT NULL,
		breakdown text NOT NULL,
		price int NOT NULL,
		visitor_name varchar(120) NOT NULL,
		email varchar(254) NOT NULL,
		street varchar(200) NOT NULL,
		zip char(5) NOT NULL,
		status varchar(12) NOT NULL,
		PRIMARY KEY  (id),
		KEY start_local (start_local)
	) {$wpdb->get_charset_collate()};"
	);
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\install' );

/**
 * Set up the initial rates, service area and front page.
 *
 * @throws \RuntimeException If the front page cannot be created.
 */
function seed() {
	if ( get_option( 'sd_home' ) ) {
		return;
	}
	$page = wp_insert_post(
		array(
			'post_title'  => 'Sundrop House Cleaning',
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_author' => 1,
		),
		true
	);
	if ( is_wp_error( $page ) ) {
		throw new \RuntimeException( esc_html( $page->get_error_message() ) );
	}
	add_option(
		'sd_settings',
		array(
			'services'  => array(
				'standard' => array(
					'name'    => 'Standard cleaning',
					'price'   => 120,
					'minutes' => 120,
				),
				'deep'     => array(
					'name'    => 'Deep cleaning',
					'price'   => 180,
					'minutes' => 180,
				),
				'move-out' => array(
					'name'    => 'Move-out cleaning',
					'price'   => 240,
					'minutes' => 240,
				),
			),
			'bedroom'   => 20,
			'bathroom'  => 30,
			'discounts' => array(
				'once'     => 0,
				'weekly'   => 15,
				'biweekly' => 10,
			),
			'extras'    => array(
				'oven'    => array(
					'name'    => 'Inside oven',
					'price'   => 30,
					'minutes' => 30,
				),
				'fridge'  => array(
					'name'    => 'Inside fridge',
					'price'   => 25,
					'minutes' => 30,
				),
				'windows' => array(
					'name'    => 'Interior windows',
					'price'   => 40,
					'minutes' => 30,
				),
			),
			'zips'      => array( '78701', '78702', '78703', '78704', '78705', '78741', '78745' ),
		)
	);
	update_option( 'sd_home', $page );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page );
}

/**
 * Read the cleaning rates and coverage settings.
 *
 * @return array Service options, rates and ZIP codes.
 */
function settings(): array {
	return get_option( 'sd_settings', array() );
}

/**
 * Read a single text field from a form submission.
 *
 * @param string $name Form field name.
 * @return string Sanitized text, or an empty string if missing or not a string.
 */
function field( string $name ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each form handler verifies its own action nonce.
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
}

/**
 * Format a booking reference.
 *
 * @param int $id Booking ID.
 * @return string Reference shown to the customer and crew.
 */
function reference( int $id ): string {
	return sprintf( 'SD-%04d', $id );
}

/**
 * Next two weeks, starting tomorrow. Only return uninterrupted free minutes,
 * never the underlying appointment records. All times use the site timezone.
 *
 * @return array Available start times and free minutes grouped by date.
 */
function calendar(): array {
	global $wpdb;
	$day   = current_datetime()->modify( 'tomorrow' );
	$limit = $day->modify( '+14 days' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- New holds and cancellations must immediately affect availability.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT start_local, end_local FROM {$wpdb->prefix}sd_bookings
			 WHERE status <> 'cancelled' AND start_local >= %s AND start_local < %s",
			$day->format( 'Y-m-d H:i' ),
			$limit->format( 'Y-m-d H:i' )
		)
	);
	$busy = array();
	foreach ( $rows as $row ) {
		$start = new \DateTimeImmutable( $row->start_local, wp_timezone() );
		$end   = new \DateTimeImmutable( $row->end_local, wp_timezone() );
		for ( $slot = $start; $slot < $end; $slot = $slot->modify( '+30 minutes' ) ) {
			$busy[ $slot->format( 'Y-m-d H:i' ) ] = true;
		}
	}

	$days = array();
	for ( ; $day < $limit; $day = $day->modify( '+1 day' ) ) {
		if ( '7' === $day->format( 'N' ) ) {
			continue;
		}
		// Count backwards from closing. Any occupied half hour breaks the run.
		$slots = array();
		$free  = 0;
		$open  = $day->setTime( 8, 0 );
		for ( $slot = $day->setTime( 17, 30 ); $slot >= $open; $slot = $slot->modify( '-30 minutes' ) ) {
			$free = isset( $busy[ $slot->format( 'Y-m-d H:i' ) ] ) ? 0 : $free + 30;
			if ( $free >= 120 ) {
				$slots[ $slot->format( 'H:i' ) ] = $free;
			}
		}
		$days[ $day->format( 'Y-m-d' ) ] = array(
			'label' => $day->format( 'D, M j' ),
			'slots' => array_reverse( $slots ),
		);
	}
	return $days;
}

/**
 * Send an error response and stop the request.
 *
 * @param string $message Message to display in the form.
 * @param int    $status HTTP response status.
 * @param string $code Error identifier used by the booking form.
 */
function reject( string $message, int $status = 400, string $code = 'invalid' ) {
	wp_send_json_error(
		array(
			'message' => $message,
			'code'    => $code,
		),
		$status
	);
}

/**
 * Verify the booking nonce and check that the front page is public.
 */
function check_request() {
	if ( ! check_ajax_referer( 'sd_book', 'nonce', false ) ) {
		reject( 'This form has expired. Reload the page and try again.', 403 );
	}
	$page = get_post( (int) get_option( 'sd_home' ) );
	if ( ! $page || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		reject( 'This site is no longer accepting bookings.', 403 );
	}
}

/**
 * Return the latest openings for the cleaning crew.
 */
function availability() {
	check_request();
	wp_send_json_success( calendar() );
}

/**
 * Recalculate the estimate and preserve the line items at the current rates.
 *
 * @param array $rates Current service details, prices and discounts.
 * @return array Visit description, breakdown, price and duration in minutes.
 */
function estimate( array $rates ): array {
	$service   = $rates['services'][ field( 'service' ) ] ?? null;
	$frequency = field( 'frequency' );
	$bedrooms  = field( 'bedrooms' );
	$bathrooms = field( 'bathrooms' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- book() calls check_request() before calculating the estimate.
	$extras = isset( $_POST['extras'] ) ? map_deep( wp_unslash( $_POST['extras'] ), 'sanitize_text_field' ) : array();
	if ( ! $service || ! isset( $rates['discounts'][ $frequency ] ) || ! preg_match( '/^[1-5]$/', $bedrooms )
		|| ! preg_match( '/^[1-4]$/', $bathrooms ) || ! is_array( $extras ) ) {
		reject( 'Check the service, room counts and visit frequency.' );
	}
	if ( 'move-out' === field( 'service' ) && 'once' !== $frequency ) {
		reject( 'Move-out cleaning is a one-time service.' );
	}

	$price   = $service['price'];
	$minutes = $service['minutes'];
	$lines   = array( 'Base rate $' . $price );
	$percent = $rates['discounts'][ $frequency ];
	if ( $percent ) {
		$discount = (int) round( $price * $percent / 100 );
		$price   -= $discount;
		$lines[]  = sprintf( 'Recurring discount (%d%%) −$%d', $percent, $discount );
	}
	foreach ( array(
		'bedroom'  => $bedrooms - 1,
		'bathroom' => $bathrooms - 1,
	) as $room => $count ) {
		if ( $count ) {
			$charge   = $count * $rates[ $room ];
			$price   += $charge;
			$minutes += $count * 30;
			$lines[]  = sprintf( '%s add-on × %d $%d', ucfirst( $room ), $count, $charge );
		}
	}
	$chosen = array();
	foreach ( $extras as $key ) {
		if ( ! is_string( $key ) || ! isset( $rates['extras'][ $key ] ) || isset( $chosen[ $key ] ) ) {
			reject( 'Select each available extra at most once.' );
		}
		$chosen[ $key ] = true;
		$extra          = $rates['extras'][ $key ];
		$price         += $extra['price'];
		$minutes       += $extra['minutes'];
		$lines[]        = $extra['name'] . ' $' . $extra['price'];
	}
	if ( field( 'price' ) !== (string) $price || field( 'minutes' ) !== (string) $minutes ) {
		reject( 'Rates or cleaning times have changed. Reload the page to review your new estimate.', 409, 'rates' );
	}
	return array(
		'visit'     => sprintf( '%s · %s · %d bed, %d bath', $service['name'], FREQUENCIES[ $frequency ], $bedrooms, $bathrooms ),
		'breakdown' => implode( "\n", $lines ),
		'price'     => $price,
		'minutes'   => $minutes,
	);
}

/**
 * Validate the estimate and hold the full cleaning interval for confirmation.
 */
function book() {
	global $wpdb;
	check_request();
	$rates = settings();
	$zip   = field( 'zip' );
	if ( ! in_array( $zip, $rates['zips'], true ) ) {
		reject( 'Please choose a ZIP code in our service area.', 422, 'zip' );
	}
	$quote   = estimate( $rates );
	$name    = sanitize_text_field( field( 'name' ) );
	$address = sanitize_text_field( field( 'address' ) );
	$email   = field( 'email' );
	if ( '' === $name || mb_strlen( $name ) > 120 || '' === $address || mb_strlen( $address ) > 200
		|| ! is_email( $email ) || strlen( $email ) > 254 ) {
		reject( 'Enter your name, street address and a valid email address.' );
	}

	$day      = field( 'day' );
	$time     = field( 'time' );
	$conflict = 'That time is no longer available. Choose another opening.';
	if ( ( calendar()[ $day ]['slots'][ $time ] ?? 0 ) < $quote['minutes'] ) {
		reject( $conflict, 409, 'slot' );
	}
	$start = $day . ' ' . $time;
	$end   = ( new \DateTimeImmutable( $start, wp_timezone() ) )->modify( '+' . $quote['minutes'] . ' minutes' );

	// SQLite serializes writes. Recheck overlap inside the INSERT so competing
	// requests cannot both claim the crew, even with different start times.
	$table = $wpdb->prefix . 'sd_bookings';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reserve the interval in one conditional insert.
	$saved = $wpdb->query(
		$wpdb->prepare(
			"INSERT INTO %i (start_local, end_local, minutes, visit, breakdown, price, visitor_name, email, street, zip, status)
			 SELECT %s, %s, %d, %s, %s, %d, %s, %s, %s, %s, 'pending'
			 WHERE NOT EXISTS (
				SELECT 1 FROM %i WHERE status <> 'cancelled' AND start_local < %s AND end_local > %s
			 )",
			$table,
			$start,
			$end->format( 'Y-m-d H:i' ),
			$quote['minutes'],
			$quote['visit'],
			$quote['breakdown'],
			$quote['price'],
			$name,
			$email,
			$address,
			$zip,
			$table,
			$end->format( 'Y-m-d H:i' ),
			$start
		)
	);
	if ( false === $saved ) {
		reject( 'We couldn’t save your request. Please try again.', 500 );
	}
	if ( 0 === $saved ) {
		reject( $conflict, 409, 'slot' );
	}
	wp_send_json_success(
		array(
			'reference' => reference( $wpdb->insert_id ),
			'message'   => 'Your time is held pending confirmation by the cleaning team.',
			'price'     => $quote['price'],
			'minutes'   => $quote['minutes'],
		)
	);
}

foreach ( array(
	'sd_availability' => 'availability',
	'sd_book'         => 'book',
) as $ajax_action => $handler ) {
	add_action( 'wp_ajax_' . $ajax_action, __NAMESPACE__ . '\\' . $handler );
	add_action( 'wp_ajax_nopriv_' . $ajax_action, __NAMESPACE__ . '\\' . $handler );
}

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}

add_action(
	'wp',
	static function () {
		if ( ! is_page() || get_queried_object_id() !== (int) get_option( 'sd_home' ) || post_password_required() ) {
			return;
		}
		show_admin_bar( false );
		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_dequeue_style( 'global-styles' );
				wp_enqueue_style( 'sd-site', plugins_url( 'site.css', __FILE__ ), array(), '1.0' );
				wp_enqueue_script( 'sd-app', plugins_url( 'app.js', __FILE__ ), array(), '1.0', true );
				$data = array(
					'ajax'     => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'sd_book' ),
					'settings' => settings(),
					'calendar' => calendar(),
				);
				wp_add_inline_script( 'sd-app', 'window.sundrop = ' . wp_json_encode( $data, JSON_HEX_TAG ) . ';', 'before' );
			},
			100
		);
		add_filter(
			'template_include',
			static function () {
				return __DIR__ . '/view.php';
			},
			99
		);
	}
);
