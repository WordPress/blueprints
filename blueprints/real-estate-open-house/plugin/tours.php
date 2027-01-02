<?php
/**
 * Tour availability, visitor requests and the agent's private inbox.
 *
 * @package RealEstateOpenHouse
 */

namespace Playground\OpenHouse;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the tour request table.
 *
 * A unique key prevents simultaneous requests for the same private slot.
 * Cancellation clears the key while preserving the request history.
 */
function setup_tours() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$wpdb->prefix}oh_tours (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		page_id bigint(20) unsigned NOT NULL,
		address text NOT NULL,
		tour_type varchar(8) NOT NULL,
		start_local char(16) NOT NULL,
		booking_key char(64) DEFAULT NULL,
		visitor_name varchar(120) NOT NULL,
		email varchar(254) NOT NULL,
		phone varchar(40) NOT NULL,
		message text NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'pending',
		PRIMARY KEY  (id),
		UNIQUE KEY booking_key (booking_key),
		KEY page_id (page_id)
	) {$wpdb->get_charset_collate()};"
	);
}

/**
 * Finds future tours for a public, available property.
 *
 * @param int $page_id Property page ID.
 * @return array Local start times grouped by tour type.
 */
function tour_schedule( int $page_id ): array {
	$times = array(
		'open'    => array(),
		'private' => array(),
	);
	$page  = $page_id > 0 ? get_post( $page_id ) : null;
	if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		return $times;
	}

	$home = listing( $page_id );
	if ( 'available' !== ( $home['status'] ?? '' ) ) {
		return $times;
	}

	$now = current_datetime();
	foreach ( array_keys( $times ) as $type ) {
		foreach ( preg_split( '/\R/', $home[ $type ] ?? '' ) as $line ) {
			$time = trim( $line );
			$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $time, $now->getTimezone() );
			if ( $date && $date > $now && $time === $date->format( 'Y-m-d H:i' ) ) {
				$times[ $type ][ $time ] = $time;
			}
		}
		sort( $times[ $type ] );
	}
	return $times;
}

/**
 * Finds upcoming slots with pending or confirmed requests.
 *
 * @param int $page_id Property page ID.
 * @return object[] Tour types and local start times.
 */
function active_tour_times( int $page_id ): array {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read live reservations from the custom tours table.
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT DISTINCT tour_type, start_local FROM %i WHERE page_id = %d AND booking_key IS NOT NULL AND start_local > %s',
			$wpdb->prefix . 'oh_tours',
			$page_id,
			current_datetime()->format( 'Y-m-d H:i' )
		)
	);
}

/**
 * Excludes reserved private showings from the public schedule.
 *
 * @param int $page_id Property page ID.
 * @return array Available local start times grouped by tour type.
 */
function slots( int $page_id ): array {
	$times = tour_schedule( $page_id );
	if ( $times['private'] ) {
		$held             = wp_list_pluck( active_tour_times( $page_id ), 'start_local' );
		$times['private'] = array_values( array_diff( $times['private'], $held ) );
	}
	return $times;
}

/**
 * Records a visitor request for an available tour and sends the JSON response.
 */
function request_tour() {
	global $wpdb;
	$page_id = isset( $_POST['page_id'] ) && is_string( $_POST['page_id'] ) ? intval( wp_unslash( $_POST['page_id'] ) ) : 0;
	$nonce   = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'oh_tour_' . $page_id ) ) {
		wp_send_json_error( array( 'message' => 'Refresh the page and submit your request again.' ), 403 );
	}
	$type  = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '';
	$time  = isset( $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '';
	$times = slots( $page_id );
	if ( ! isset( $times[ $type ] ) || ! in_array( $time, $times[ $type ], true ) ) {
		wp_send_json_error( array( 'message' => 'This time is no longer available. Refresh the page to see current tour times.' ), 409 );
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? is_email( wp_unslash( $_POST['email'] ) ) : false;
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	if ( '' === $name || mb_strlen( $name ) > 120 || ! $email || strlen( $email ) > 254 ) {
		wp_send_json_error( array( 'message' => 'Enter your name and a valid email address.' ), 400 );
	}
	if ( mb_strlen( $phone ) > 40 || mb_strlen( $message ) > 2000 ) {
		wp_send_json_error( array( 'message' => 'Keep your phone number within 40 characters and your message within 2,000.' ), 400 );
	}

	// Each guest may join an open house once. A private showing has a single place.
	$key = hash( 'sha256', "$page_id|$type|$time|" . ( 'open' === $type ? strtolower( $email ) : '' ) );
	$row = array(
		'page_id'      => $page_id,
		'address'      => listing( $page_id )['address'],
		'tour_type'    => $type,
		'start_local'  => $time,
		'booking_key'  => $key,
		'visitor_name' => $name,
		'email'        => $email,
		'phone'        => $phone,
		'message'      => $message,
	);

	$previous = $wpdb->suppress_errors();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- The custom table enforces uniqueness at insert time.
	$inserted = $wpdb->insert( $wpdb->prefix . 'oh_tours', $row );
	$wpdb->suppress_errors( $previous );
	if ( ! $inserted ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the live booking key after a failed insert.
		if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE booking_key = %s', $wpdb->prefix . 'oh_tours', $key ) ) ) {
			wp_send_json_error( array( 'message' => 'This tour has already been requested. Choose another time.' ), 409 );
		}
		wp_send_json_error( array( 'message' => 'We could not save the request. Please try again.' ), 500 );
	}
	wp_send_json_success( array( 'message' => 'Your tour request is pending confirmation by the agent.' ) );
}

add_action( 'wp_ajax_oh_tour', __NAMESPACE__ . '\request_tour' );
add_action( 'wp_ajax_nopriv_oh_tour', __NAMESPACE__ . '\request_tour' );

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Tour Requests', 'Tour Requests', 'manage_options', 'oh-tours', __NAMESPACE__ . '\tour_inbox', 'dashicons-calendar-alt' );
	}
);

add_action(
	'admin_post_oh_update_tour',
	function () {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You cannot manage tour requests.', '', 403 );
		}
		$id = isset( $_POST['request_id'] ) && is_string( $_POST['request_id'] ) ? intval( wp_unslash( $_POST['request_id'] ) ) : 0;
		check_admin_referer( 'oh_update_tour_' . $id );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the current request status before updating it.
		$request = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $wpdb->prefix . 'oh_tours', $id ) );
		$status  = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';
		if ( ! $request || 'cancelled' === $request->status || ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) ) {
			wp_die( 'This request is no longer active.', '', 409 );
		}

		$changes = array( 'status' => $status );
		if ( 'cancelled' === $status ) {
			$changes['booking_key'] = null;
		} else {
			$schedule = tour_schedule( (int) $request->page_id );
			if ( ! in_array( $request->start_local, $schedule[ $request->tour_type ], true ) ) {
				wp_die(
					'The property or tour time is no longer available.',
					'',
					array(
						'response'  => 409,
						'back_link' => true,
					)
				);
			}
		}
		$where = array(
			'id'     => $id,
			'status' => $request->status,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Change the custom table row only if its status still matches.
		if ( ! $wpdb->update( $wpdb->prefix . 'oh_tours', $changes, $where ) ) {
			wp_die( 'Could not update this request. Reload the tour list and try again.', '', 409 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=oh-tours' ) );
		exit;
	}
);

/**
 * Renders tour requests and status controls for the agent.
 */
function tour_inbox() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot view tour requests.', '', 403 );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Show current requests from the private tours table.
	$requests = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC', $wpdb->prefix . 'oh_tours' ) );
	?>
	<div class="wrap">
		<h1>Tour Requests</h1>
		<p>All times are local to <?php echo esc_html( wp_timezone_string() ); ?>. This Playground demo saves requests here and does not send emails.</p>
		<table class="widefat striped">
			<thead>
				<tr><th>Property</th><th>Visit</th><th>Guest</th><th>Message</th><th>Status</th><th>Actions</th></tr>
			</thead>
			<tbody>
			<?php if ( ! $requests ) : ?>
				<tr><td colspan="6">No tour requests yet. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit the property page</a> to try a booking.</td></tr>
			<?php endif; ?>
			<?php foreach ( $requests as $request ) : ?>
				<?php $date = new \DateTimeImmutable( $request->start_local, wp_timezone() ); ?>
				<tr>
					<td><strong><?php echo esc_html( $request->address ); ?></strong></td>
					<td>
						<?php echo 'open' === $request->tour_type ? 'Open house' : 'Private showing'; ?><br>
						<?php echo esc_html( $date->format( 'D, M j, Y · g:i A' ) ); ?>
					</td>
					<td>
						<?php echo esc_html( $request->visitor_name ); ?><br>
						<a href="mailto:<?php echo esc_attr( $request->email ); ?>"><?php echo esc_html( $request->email ); ?></a><br>
						<?php echo esc_html( $request->phone ); ?>
					</td>
					<td><?php echo nl2br( esc_html( $request->message ) ); ?></td>
					<td><?php echo esc_html( ucfirst( $request->status ) ); ?></td>
					<td>
						<?php if ( 'cancelled' !== $request->status ) : ?>
							<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
								<?php wp_nonce_field( 'oh_update_tour_' . $request->id ); ?>
								<input type="hidden" name="action" value="oh_update_tour">
								<input type="hidden" name="request_id" value="<?php echo (int) $request->id; ?>">
								<?php if ( 'pending' === $request->status ) : ?>
									<button class="button button-primary" name="status" value="confirmed">Confirm</button>
								<?php endif; ?>
								<button class="button" name="status" value="cancelled">Cancel</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
