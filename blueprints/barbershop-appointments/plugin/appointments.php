<?php
/**
 * All times are local to the shop. An appointment occupies [start, end).
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;

function install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( "CREATE TABLE {$wpdb->prefix}ba_appointments (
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
	) {$wpdb->get_charset_collate()};" );
}

function field( string $key ): string {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
}

function appointments(): array {
	global $wpdb;
	return $wpdb->get_results(
		"SELECT id, barber, barber_name, services, start_local AS start, minutes, price, visitor_name AS name, email, phone, status
		 FROM {$wpdb->prefix}ba_appointments ORDER BY start_local, id",
		ARRAY_A
	);
}

function update_appointment( int $id, string $status ): bool {
	global $wpdb;
	if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) ) {
		return false;
	}
	$from = 'confirmed' === $status ? "status = 'pending'" : "status IN ('pending', 'confirmed')";
	return 1 === $wpdb->query( $wpdb->prepare(
		"UPDATE {$wpdb->prefix}ba_appointments SET status = %s WHERE id = %d AND $from",
		$status,
		$id
	) );
}

function minutes_from_midnight( string $time ): int {
	return (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
}

function clock_time( int $minutes ): string {
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
}

/**
 * Map every start on the 15-minute grid to its uninterrupted free minutes.
 * Jump over existing appointments. Never join separate shifts across a break.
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

function calendar(): array {
	global $wpdb;
	$now   = current_datetime();
	$day   = $now->setTime( 0, 0 );
	$limit = $day->modify( '+14 days' );
	$staff = shop()['barbers'];
	$rows  = $wpdb->get_results( $wpdb->prepare(
		"SELECT barber, start_local, end_local FROM {$wpdb->prefix}ba_appointments
		 WHERE status <> 'cancelled' AND start_local >= %s AND start_local < %s",
		$day->format( 'Y-m-d H:i' ),
		$limit->format( 'Y-m-d H:i' )
	) );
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
		$day = $day->modify( '+1 day' );
	}
	return $days;
}

function failure( string $message, int $code = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $code );
}

function check_booking() {
	if ( ! check_ajax_referer( 'ba_book', 'nonce', false ) ) {
		failure( 'Please refresh this page and try again.', 403 );
	}
	$page = get_post( (int) get_option( 'ba_page' ) );
	if ( ! $page || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		failure( 'This shop is no longer taking appointments.', 403 );
	}
}

function availability() {
	check_booking();
	wp_send_json_success( calendar() );
}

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
	if ( (string) $item['minutes'] !== field( 'minutes' ) || (string) $item['price'] !== field( 'price' ) ) {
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
	$inserted = $wpdb->query( $wpdb->prepare(
		"INSERT INTO {$wpdb->prefix}ba_appointments
		 (barber, barber_name, services, start_local, end_local, minutes, price, visitor_name, email, phone, status)
		 SELECT %s, %s, %s, %s, %s, %d, %d, %s, %s, %s, 'pending'
		 WHERE NOT EXISTS (
			SELECT 1 FROM {$wpdb->prefix}ba_appointments
			WHERE barber = %s AND status <> 'cancelled' AND start_local < %s AND end_local > %s
		 )",
		$barber, $shop['barbers'][ $barber ]['name'], $item['name'], $start, $end,
		$item['minutes'], $item['price'], $name, $email, $phone, $barber, $end, $start
	) );
	if ( false === $inserted ) {
		failure( 'The request could not be saved. Please try again.', 500 );
	}
	if ( 0 === $inserted ) {
		failure( $conflict, 409 );
	}
	wp_send_json_success( array( 'message' => 'Your time is held pending confirmation by the shop.' ) );
}

foreach ( array( 'ba_availability' => 'availability', 'ba_book' => 'book' ) as $action => $handler ) {
	add_action( 'wp_ajax_' . $action, __NAMESPACE__ . '\\' . $handler );
	add_action( 'wp_ajax_nopriv_' . $action, __NAMESPACE__ . '\\' . $handler );
}
