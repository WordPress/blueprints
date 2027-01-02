<?php
/**
 * All times are local to the shop. An appointment occupies [start, end).
 *
 * @package Playground\Barbershop
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;

/**
 * Create the shop's appointment table on activation.
 */
function install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$wpdb->prefix}ba_appointments (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		barber varchar(32) NOT NULL,
		barber_name text NOT NULL,
		services text NOT NULL,
		start_local char(16) NOT NULL,
		end_local char(16) NOT NULL,
		minutes int NOT NULL,
		price int NOT NULL,
		visitor_name varchar(120) NOT NULL,
		email varchar(254) NOT NULL,
		phone varchar(40) NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'pending',
		PRIMARY KEY  (id),
		KEY barber_time (barber,start_local)
	) {$wpdb->get_charset_collate()};"
	);
}

/**
 * Read a single posted value for validation by the caller.
 *
 * @param string $key Form field name.
 * @return string Trimmed value, or an empty string for missing or non-string input.
 */
function field( string $key ): string {
	// Each action verifies its nonce. Validate exact values (including prices and times)
	// or sanitize free text at the call site so malformed values cannot become valid.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- See field-specific checks in the handlers.
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
}

/**
 * Read all requests in appointment order for the inbox and schedule checks.
 *
 * @return array Appointment records, including cancelled visits.
 */
function appointments(): array {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schedule changes must check the latest requests in the custom table.
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT id, barber, barber_name, services, start_local AS start, minutes, price, visitor_name AS name, email, phone, status
			 FROM %i ORDER BY start_local, id',
			$wpdb->prefix . 'ba_appointments'
		),
		ARRAY_A
	);
}

/**
 * Confirm a pending request or cancel a pending or confirmed visit.
 *
 * @param int    $id     Appointment ID.
 * @param string $status Requested status.
 * @return bool Whether the appointment changed status.
 */
function update_appointment( int $id, string $status ): bool {
	global $wpdb;
	if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Apply the status transition atomically in the custom table.
	return 1 === $wpdb->query(
		$wpdb->prepare(
			"UPDATE %i SET status = %s WHERE id = %d
			 AND ( status = 'pending' OR ( status = 'confirmed' AND %s = 'cancelled' ) )",
			$wpdb->prefix . 'ba_appointments',
			$status,
			$id,
			$status
		)
	);
}

/**
 * Convert a local clock time to minutes since midnight.
 *
 * @param string $time Time in HH:MM format.
 * @return int Minutes since midnight.
 */
function minutes_from_midnight( string $time ): int {
	return (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
}

/**
 * Format a local time for the calendar.
 *
 * @param int $minutes Minutes since midnight.
 * @return string Time in HH:MM format.
 */
function clock_time( int $minutes ): string {
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
}

/**
 * Map each quarter-hour start to its uninterrupted free minutes.
 *
 * @param string $hours    Comma-separated shifts in HH:MM-HH:MM format.
 * @param array  $busy     Occupied intervals as pairs of minutes since midnight.
 * @param int    $earliest First eligible minute of the day.
 * @return array Available minutes keyed by local start time.
 */
function openings( string $hours, array $busy, int $earliest ): array {
	$slots = array();
	if ( '' === $hours ) {
		return $slots;
	}
	foreach ( explode( ',', $hours ) as $shift ) {
		list( $start, $end ) = array_map( __NAMESPACE__ . '\minutes_from_midnight', explode( '-', trim( $shift ) ) );
		for ( $minute = $start; $minute < $end; $minute += 15 ) {
			if ( $minute < $earliest ) {
				continue;
			}
			$until = $end;
			foreach ( $busy as $visit ) {
				if ( $visit[1] > $minute ) {
					$until = min( $until, $visit[0] );
				}
			}
			if ( $until > $minute ) {
				$slots[ clock_time( $minute ) ] = $until - $minute;
			}
		}
	}
	return $slots;
}

/**
 * Build the next 14 days of availability in the shop's time zone.
 *
 * @return array Day labels and slots per barber, keyed by date.
 */
function calendar(): array {
	global $wpdb;
	$now   = current_datetime();
	$day   = $now->setTime( 0, 0 );
	$limit = $day->modify( '+14 days' );
	$staff = shop()['barbers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Availability must reflect new holds and cancellations immediately.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT barber, start_local, end_local FROM %i
			 WHERE status <> 'cancelled' AND start_local >= %s AND start_local < %s",
			$wpdb->prefix . 'ba_appointments',
			$day->format( 'Y-m-d H:i' ),
			$limit->format( 'Y-m-d H:i' )
		)
	);
	$busy = array();
	foreach ( $rows as $row ) {
		$busy[ substr( $row->start_local, 0, 10 ) ][ $row->barber ][] = array(
			minutes_from_midnight( substr( $row->start_local, 11 ) ),
			minutes_from_midnight( substr( $row->end_local, 11 ) ),
		);
	}
	$days = array();
	while ( $day < $limit ) {
		$date     = $day->format( 'Y-m-d' );
		$earliest = $date === $now->format( 'Y-m-d' ) ? minutes_from_midnight( $now->format( 'H:i' ) ) + 1 : 0;
		$slots    = array();
		foreach ( $staff as $id => $person ) {
			$slots[ $id ] = openings( $person['hours'][ $day->format( 'N' ) ], $busy[ $date ][ $id ] ?? array(), $earliest );
		}
		$days[ $date ] = array(
			'label' => $day->format( 'D, M j' ),
			'slots' => $slots,
		);
		$day           = $day->modify( '+1 day' );
	}
	return $days;
}

/**
 * End a booking request with a JSON error.
 *
 * @param string $message Explanation for the visitor.
 * @param int    $code    HTTP status code.
 */
function failure( string $message, int $code = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $code );
}

/**
 * Verify the booking nonce and ensure the shop page is still public.
 */
function check_booking() {
	if ( ! check_ajax_referer( 'ba_book', 'nonce', false ) ) {
		failure( 'Please refresh this page and try again.', 403 );
	}
	$page = get_post( (int) get_option( 'ba_page' ) );
	if ( ! $page || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		failure( 'This shop is no longer taking appointments.', 403 );
	}
}

/**
 * Send open slots to the booking dialog without exposing visitor details.
 */
function availability() {
	check_booking();
	wp_send_json_success( calendar() );
}

/**
 * Validate the service and hold the requested time if it is still free.
 */
function book() {
	global $wpdb;
	check_booking();
	$shop    = shop();
	$barber  = field( 'barber' );
	$service = field( 'service' );
	$beard   = field( 'beard' );
	$day     = field( 'day' );
	$time    = field( 'time' );
	if ( ! isset( $shop['services'][ $service ], $shop['barbers'][ $barber ] )
		|| ! in_array( $beard, array( '', '1' ), true ) || ( $beard && 'beard' === $service ) ) {
		failure( 'Choose a service and a barber from the menu.' );
	}

	$item = $shop['services'][ $service ];
	if ( $beard ) {
		$extra            = $shop['services']['beard'];
		$item['name']    .= ' + ' . $extra['name'];
		$item['minutes'] += $extra['minutes'];
		$item['price']   += $extra['price'];
	}
	if ( field( 'minutes' ) !== (string) $item['minutes'] || field( 'price' ) !== (string) $item['price'] ) {
		failure( 'The menu has changed. Refresh this page to see current prices and durations.', 409 );
	}
	$name  = sanitize_text_field( field( 'name' ) );
	$email = field( 'email' );
	$phone = sanitize_text_field( field( 'phone' ) );
	if ( '' === $name || mb_strlen( $name ) > 120 || ! is_email( $email ) || strlen( $email ) > 254 || mb_strlen( $phone ) > 40 ) {
		failure( 'Enter your name, a valid email address and an optional phone number.' );
	}

	$conflict = 'That time is no longer available. Please choose another opening.';
	if ( ( calendar()[ $day ]['slots'][ $barber ][ $time ] ?? 0 ) < $item['minutes'] ) {
		failure( $conflict, 409 );
	}
	$start = $day . ' ' . $time;
	$end   = $day . ' ' . clock_time( minutes_from_midnight( $time ) + $item['minutes'] );

	// Check overlap again in the INSERT itself. SQLite serializes writes, so
	// concurrent tabs cannot both reserve overlapping times for one barber.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A conditional insert requires a single live query.
	$inserted = $wpdb->query(
		$wpdb->prepare(
			"INSERT INTO %i
		 (barber, barber_name, services, start_local, end_local, minutes, price, visitor_name, email, phone, status)
		 SELECT %s, %s, %s, %s, %s, %d, %d, %s, %s, %s, 'pending'
		 WHERE NOT EXISTS (
			SELECT 1 FROM %i
			WHERE barber = %s AND status <> 'cancelled' AND start_local < %s AND end_local > %s
		 )",
			$wpdb->prefix . 'ba_appointments',
			$barber,
			$shop['barbers'][ $barber ]['name'],
			$item['name'],
			$start,
			$end,
			$item['minutes'],
			$item['price'],
			$name,
			$email,
			$phone,
			$wpdb->prefix . 'ba_appointments',
			$barber,
			$end,
			$start
		)
	);
	if ( false === $inserted ) {
		failure( 'The request could not be saved. Please try again.', 500 );
	}
	if ( 0 === $inserted ) {
		failure( $conflict, 409 );
	}
	wp_send_json_success( array( 'message' => 'Your time is held pending confirmation by the shop.' ) );
}

foreach ( array(
	'ba_availability' => 'availability',
	'ba_book'         => 'book',
) as $ajax_action => $handler ) {
	add_action( 'wp_ajax_' . $ajax_action, __NAMESPACE__ . '\\' . $handler );
	add_action( 'wp_ajax_nopriv_' . $ajax_action, __NAMESPACE__ . '\\' . $handler );
}
