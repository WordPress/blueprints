<?php
/**
 * Estimate briefs live outside posts, public queries and feeds.
 *
 * @package Playground\Contractor
 */

namespace Playground\Contractor;

defined( 'ABSPATH' ) || exit;

/**
 * Create or update the table for private estimate requests.
 */
function install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$wpdb->prefix}oak_estimates (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ticket char(36) NOT NULL,
		created_at datetime NOT NULL,
		service varchar(32) NOT NULL,
		roof_job varchar(32) NOT NULL,
		project text NOT NULL,
		zip char(5) NOT NULL,
		scope text NOT NULL,
		timing varchar(32) NOT NULL,
		client_name varchar(100) NOT NULL,
		method varchar(10) NOT NULL,
		contact varchar(254) NOT NULL,
		status varchar(20) NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY ticket (ticket)
	) {$wpdb->get_charset_collate()};"
	);
}

/**
 * Send an error response and stop the request.
 *
 * @param string $message Message to display in the form.
 * @param int    $status HTTP response status.
 * @param bool   $location Whether to return to the service and ZIP code step.
 */
function reject( string $message, int $status = 400, bool $location = false ) {
	wp_send_json_error(
		array(
			'message'  => $message,
			'location' => $location,
		),
		$status
	);
}

/**
 * Verify the form nonce, page visibility, service and ZIP code.
 */
function check_area() {
	if ( ! check_ajax_referer( 'oak_estimate', 'nonce', false ) ) {
		reject( 'This form has expired. Reload the page and try again.', 403 );
	}
	$page = get_post( (int) get_option( 'oak_home' ) );
	if ( ! $page || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		reject( 'Estimate requests are closed.', 403 );
	}
	$service = field( 'service' );
	if ( ! isset( SERVICES[ $service ] ) || ( 'roofing' === $service && ! isset( ROOF[ field( 'roof_job' ) ] ) ) ) {
		reject( 'Choose a service and, for roofing, a repair or replacement.', 400, true );
	}
	$zip = field( 'zip' );
	if ( ! preg_match( '/^[0-9]{5}$/', $zip ) ) {
		reject( 'Enter a five-digit ZIP code.', 400, true );
	}
	if ( ! in_array( $zip, get_option( 'oak_company' )['zips'], true ) ) {
		reject( 'This ZIP code is outside our service area. Check the list of ZIP codes we serve. No contact details are needed.', 422, true );
	}
}

/**
 * Issue a submission ticket for a supported project and location.
 */
function coverage() {
	check_area();
	wp_send_json_success( array( 'ticket' => wp_generate_uuid4() ) );
}

/**
 * Save an estimate request and return the original reference on retries.
 */
function estimate() {
	global $wpdb;
	check_area();
	$name    = sanitize_text_field( field( 'name' ) );
	$scope   = field( 'scope' );
	$method  = field( 'method' );
	$contact = sanitize_text_field( field( 'contact' ) );
	$timing  = field( 'timing' );
	$service = field( 'service' );
	$ticket  = field( 'ticket' );
	if ( ! wp_is_uuid( $ticket, 4 ) ) {
		reject( 'Please check the ZIP code again.', 400, true );
	}
	if ( ! $name || mb_strlen( $name ) > 100 || '' === $scope || mb_strlen( $scope ) > 1500 || ! isset( TIMING[ $timing ] ) ) {
		reject( 'Enter your name, a project description and a timeline.' );
	}
	if ( 'email' === $method ) {
		if ( ! is_email( $contact ) || strlen( $contact ) > 254 ) {
			reject( 'Enter a valid email address.' );
		}
	} elseif ( 'phone' === $method ) {
		if ( strlen( $contact ) > 32 || ! phone_uri( $contact, true ) ) {
			reject( 'Enter a US phone number with area code.' );
		}
	} else {
		reject( 'Choose email or phone.' );
	}
	$project_id = (int) field( 'project' );
	$project    = $project_id ? ( projects()[ $project_id ] ?? null ) : null;
	if ( $project_id && ( ! $project || $project['service'] !== $service ) ) {
		reject( 'The selected project has changed. Reload the page and choose another project.', 409, true );
	}
	$brief = array(
		'service'     => $service,
		'roof_job'    => 'roofing' === $service ? field( 'roof_job' ) : '',
		'project'     => $project['title'] ?? '',
		'zip'         => field( 'zip' ),
		'scope'       => $scope,
		'timing'      => $timing,
		'client_name' => $name,
		'method'      => $method,
		'contact'     => $contact,
	);
	$table = $wpdb->prefix . 'oak_estimates';
	// Retrying a submission with the same ticket must not create another brief.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Insert once per ticket in the custom estimates table.
	$inserted = $wpdb->query(
		$wpdb->prepare(
			"INSERT INTO %i (ticket, created_at, service, roof_job, project, zip, scope, timing, client_name, method, contact, status)
			 SELECT %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, 'new'
			 WHERE NOT EXISTS (SELECT 1 FROM %i WHERE ticket = %s)",
			$table,
			$ticket,
			current_time( 'mysql' ),
			$brief['service'],
			$brief['roof_job'],
			$brief['project'],
			$brief['zip'],
			$brief['scope'],
			$brief['timing'],
			$brief['client_name'],
			$brief['method'],
			$brief['contact'],
			$table,
			$ticket
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare the just-submitted brief with the row for this ticket.
	$saved = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE ticket = %s', $table, $ticket ), ARRAY_A );
	if ( false === $inserted || ! $saved ) {
		reject( 'We couldn’t save your brief. Try again.', 500 );
	}
	$reference = sprintf( 'EST-%04d', $saved['id'] );
	// A lost response can leave the same form open for edits. Never acknowledge unsaved changes.
	if ( array_diff_assoc( $brief, $saved ) ) {
		wp_send_json_error(
			array(
				'reference' => $reference,
				'message'   => "We already received request $reference. Your changes weren’t saved.",
			),
			409
		);
	}
	wp_send_json_success( array( 'reference' => $reference ) );
}

foreach ( array(
	'oak_area'     => 'coverage',
	'oak_estimate' => 'estimate',
) as $ajax_action => $handler ) {
	add_action( 'wp_ajax_' . $ajax_action, __NAMESPACE__ . '\\' . $handler );
	add_action( 'wp_ajax_nopriv_' . $ajax_action, __NAMESPACE__ . '\\' . $handler );
}
