<?php
/**
 * One instructor, one local calendar. Pending and confirmed bookings hold seats.
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

function install_schedule() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( "CREATE TABLE {$wpdb->prefix}pt_sessions (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		session_type varchar(32) NOT NULL,
		start_local char(16) NOT NULL,
		end_local char(16) NOT NULL,
		minutes int NOT NULL,
		capacity int NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY start_local (start_local)
	) {$wpdb->get_charset_collate()};" );
	dbDelta( "CREATE TABLE {$wpdb->prefix}pt_bookings (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		session_id bigint(20) unsigned NOT NULL,
		student_name varchar(120) NOT NULL,
		email varchar(254) NOT NULL,
		status varchar(12) NOT NULL,
		PRIMARY KEY  (id),
		KEY roster (session_id,status)
	) {$wpdb->get_charset_collate()};" );
}

function seed_schedule() {
	global $wpdb;
	if ( $wpdb->get_var( "SELECT id FROM {$wpdb->prefix}pt_sessions LIMIT 1" ) ) {
		return;
	}
	$today = current_datetime();
	$types = types();
	$week  = array(
		array( '08:00' => 'strength', '12:00' => 'private', '17:30' => 'conditioning' ),
		array( '07:30' => 'conditioning', '16:00' => 'private' ),
		array( '08:30' => 'private', '12:00' => 'strength', '17:30' => 'conditioning' ),
		array( '07:00' => 'strength', '11:00' => 'private' ),
		array( '09:30' => 'conditioning', '15:30' => 'private' ),
		array( '08:00' => 'conditioning', '10:00' => 'strength', '13:00' => 'private' ),
		array( '09:00' => 'strength', '11:00' => 'private' ),
	);
	$students = array( 'Alex Kim', 'Drew Lee', 'Avery Lake', 'Taylor Gray', 'Jules Cole', 'Charlie Lane' );
	// Yesterday's classes supply examples for the post-session review form.
	for ( $offset = -1; $offset <= 14; $offset++ ) {
		if ( 0 === $offset ) {
			continue;
		}
		$day = $today->modify( "$offset days" );
		foreach ( $week[ ( abs( $offset ) - 1 ) % 7 ] as $time => $type ) {
			$start    = new \DateTimeImmutable( $day->format( 'Y-m-d' ) . ' ' . $time, wp_timezone() );
			$minutes  = $types[ $type ]['minutes'];
			$capacity = array( 'strength' => 4, 'conditioning' => 6, 'private' => 1 )[ $type ];
			$created  = $wpdb->insert( $wpdb->prefix . 'pt_sessions', array(
				'session_type' => $type,
				'start_local'  => $start->format( 'Y-m-d H:i' ),
				'end_local'    => $start->modify( "+$minutes minutes" )->format( 'Y-m-d H:i' ),
				'minutes'      => $minutes,
				'capacity'     => $capacity,
			) );
			if ( ! $created ) {
				throw new \RuntimeException( 'Could not create the class schedule.' );
			}
			$id = $wpdb->insert_id;
			if ( 1 !== $offset || 'private' === $type ) {
				continue;
			}
			$held = 'strength' === $type ? $capacity - 1 : $capacity;
			foreach ( array_slice( $students, 0, $held ) as $index => $name ) {
				$saved = $wpdb->insert( $wpdb->prefix . 'pt_bookings', array(
					'session_id'   => $id,
					'student_name' => $name,
					'email'        => 'student' . ( $index + 1 ) . '@example.org',
					'status'       => 'confirmed',
				) );
				if ( ! $saved ) {
					throw new \RuntimeException( 'Could not create the sample class roster.' );
				}
			}
		}
	}
}

/** Public data only. Reviews can target completed sessions, never a class in progress. */
function sessions( bool $past = false ): array {
	global $wpdb;
	$when  = $past ? 'end_local <= %s' : 'start_local > %s';
	$order = $past ? 'DESC' : 'ASC';
	$rows  = $wpdb->get_results( $wpdb->prepare(
		"SELECT s.id, s.session_type, s.start_local, s.minutes, s.capacity,
			(SELECT COUNT(*) FROM {$wpdb->prefix}pt_bookings b
			 WHERE b.session_id = s.id AND b.status IN ('pending', 'confirmed')) AS held
		 FROM {$wpdb->prefix}pt_sessions s WHERE $when ORDER BY s.start_local $order",
		current_datetime()->format( 'Y-m-d H:i' )
	) );
	$result = array();
	foreach ( $rows as $row ) {
		$result[] = array(
			'id'        => (int) $row->id,
			'type'      => $row->session_type,
			'start'     => $row->start_local,
			'minutes'   => (int) $row->minutes,
			'capacity'  => (int) $row->capacity,
			'remaining' => max( 0, (int) $row->capacity - (int) $row->held ),
		);
	}
	return $result;
}

function availability() {
	check_request();
	wp_send_json_success( sessions() );
}

function book_session() {
	global $wpdb;
	check_request();
	$id       = field( 'session_id' );
	$type     = field( 'type' );
	$name     = sanitize_text_field( field( 'name' ) );
	$email    = strtolower( field( 'email' ) );
	$waitlist = field( 'waitlist' );
	if ( ! preg_match( '/^[1-9][0-9]*$/', $id ) || ! in_array( $waitlist, array( '', '0', '1' ), true ) ) {
		failure( 'Choose a session from the schedule.' );
	}
	if ( '' === $name || mb_strlen( $name ) > 120 || ! is_email( $email ) || strlen( $email ) > 254 ) {
		failure( 'Enter your name and a valid email address.' );
	}
	if ( ! isset( types()[ $type ] ) || (string) types()[ $type ]['price'] !== field( 'price' ) ) {
		failure( 'The session details have changed. Refresh this page to see current prices.', 409 );
	}

	// SQLite serializes writes. Count seats and guard against duplicates in the
	// INSERT itself, even if two browsers both saw the last seat a moment ago.
	$classes  = $wpdb->prefix . 'pt_sessions';
	$bookings = $wpdb->prefix . 'pt_bookings';
	$held     = "(SELECT COUNT(*) FROM $bookings b
		WHERE b.session_id = s.id AND b.status IN ('pending', 'confirmed'))";
	$inserted = $wpdb->query( $wpdb->prepare(
		"INSERT INTO $bookings (session_id, student_name, email, status)
		 SELECT s.id, %s, %s,
			CASE WHEN %d = 1 OR $held >= s.capacity THEN 'waitlisted' ELSE 'pending' END
		 FROM $classes s
		 WHERE s.id = %d AND s.start_local > %s
		 AND s.session_type = %s AND s.start_local = %s AND s.minutes = %d
		 AND (s.session_type <> 'private' OR (%d = 0 AND $held < s.capacity))
		 AND NOT EXISTS (SELECT 1 FROM $bookings d
			WHERE d.session_id = s.id AND d.email = %s AND d.status <> 'cancelled')",
		$name, $email, $waitlist, $id, current_datetime()->format( 'Y-m-d H:i' ),
		$type, field( 'start' ), field( 'minutes' ), $waitlist, $email
	) );
	if ( false === $inserted ) {
		failure( 'Could not save your request. Please try again.', 500 );
	}
	if ( 0 === $inserted ) {
		failure( 'This session is unavailable or you already have a request for it. Check the schedule and choose another time.', 409 );
	}
	$status = $wpdb->get_var( $wpdb->prepare(
		"SELECT status FROM $bookings WHERE session_id = %d AND email = %s ORDER BY id DESC LIMIT 1",
		$id, $email
	) );
	wp_send_json_success( array(
		'status'   => $status,
		'message'  => 'waitlisted' === $status
			? 'You’re on the waitlist. You don’t have a reserved spot yet.'
			: 'Your spot is held until the trainer reviews your request.',
		'sessions' => sessions(),
	) );
}

foreach ( array( 'pt_availability' => 'availability', 'pt_book' => 'book_session' ) as $action => $handler ) {
	add_action( 'wp_ajax_' . $action, __NAMESPACE__ . '\\' . $handler );
	add_action( 'wp_ajax_nopriv_' . $action, __NAMESPACE__ . '\\' . $handler );
}

if ( is_admin() ) {
	require_once __DIR__ . '/schedule-admin.php';
}
