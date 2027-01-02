<?php
/**
 * Private schedule and class rosters.
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Sessions', 'Training', 'manage_options', 'pt-sessions', __NAMESPACE__ . '\session_page', 'dashicons-calendar-alt' );
		add_submenu_page( 'pt-sessions', 'Sessions', 'Sessions', 'manage_options', 'pt-sessions', __NAMESPACE__ . '\session_page' );
		add_submenu_page( 'pt-sessions', 'Bookings', 'Bookings', 'manage_options', 'pt-bookings', __NAMESPACE__ . '\booking_page' );
	},
	9
);

/**
 * Restrict schedule management to site administrators.
 */
function require_trainer() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage training sessions.', '', 403 );
	}
}

/**
 * Stop a conflicting schedule change and link back to the form.
 *
 * @param string $message Explanation of the conflict.
 */
function session_error( string $message ) {
	wp_die(
		esc_html( $message ),
		'Check schedule',
		array(
			'response'  => 409,
			'back_link' => true,
		)
	);
}

add_action(
	'admin_post_pt_save_session',
	function () {
		global $wpdb;
		require_trainer();
		$id = (int) field( 'session_id' );
		check_admin_referer( 'pt_session_' . $id );
		$classes  = $wpdb->prefix . 'pt_sessions';
		$bookings = $wpdb->prefix . 'pt_bookings';
		$now      = current_datetime()->format( 'Y-m-d H:i' );
		$url      = admin_url( 'admin.php?page=pt-sessions' );

		if ( $id && 'remove' === field( 'operation' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check for active bookings in the same statement that deletes the class.
			$removed = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM %i WHERE id = %d AND start_local > %s
					 AND NOT EXISTS (SELECT 1 FROM %i WHERE session_id = %d AND status <> 'cancelled')",
					$classes,
					$id,
					$now,
					$bookings,
					$id
				)
			);
			if ( 1 !== $removed ) {
				session_error( 'Only upcoming sessions without active bookings or waitlist entries can be removed.' );
			}
			wp_safe_redirect( $url );
			exit;
		}

		$type     = field( 'type' );
		$start    = field( 'date' ) . ' ' . field( 'time' );
		$date     = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $start, wp_timezone() );
		$minutes  = filter_var( field( 'minutes' ), FILTER_VALIDATE_INT );
		$capacity = 'private' === $type ? 1 : filter_var( field( 'capacity' ), FILTER_VALIDATE_INT );
		if ( ! isset( types()[ $type ] ) || ! $date || $date->format( 'Y-m-d H:i' ) !== $start || $start <= $now ) {
			session_error( 'Choose a class type and a valid future start time.' );
		}
		if ( $minutes < 1 || $minutes > 1440 || $capacity < 1 || $capacity > 999 ) {
			session_error( 'Use a duration of 1 to 1,440 minutes and a capacity of 1 to 999 people.' );
		}
		$end = $date->modify( "+$minutes minutes" )->format( 'Y-m-d H:i' );
		// Protect the trainer's time and held seats in the write itself.
		if ( $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prevent overlaps and protect held seats within the update.
			$result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET session_type = %s, start_local = %s, end_local = %s, minutes = %d, capacity = %d
					 WHERE id = %d AND start_local > %s
					 AND NOT EXISTS (SELECT 1 FROM %i WHERE id <> %d AND start_local < %s AND end_local > %s)
					 AND (
						NOT EXISTS (SELECT 1 FROM %i WHERE session_id = %d AND status <> 'cancelled')
						OR (session_type = %s AND start_local = %s AND minutes = %d)
					 )
					 AND %d >= (SELECT COUNT(*) FROM %i WHERE session_id = %d AND status IN ('pending', 'confirmed'))",
					$classes,
					$type,
					$start,
					$end,
					$minutes,
					$capacity,
					$id,
					$now,
					$classes,
					$id,
					$end,
					$start,
					$bookings,
					$id,
					$type,
					$start,
					$minutes,
					$capacity,
					$bookings,
					$id
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the live schedule for overlaps within the insert.
			$result = $wpdb->query(
				$wpdb->prepare(
					'INSERT INTO %i (session_type, start_local, end_local, minutes, capacity)
					 SELECT %s, %s, %s, %d, %d
					 WHERE NOT EXISTS (SELECT 1 FROM %i WHERE id <> %d AND start_local < %s AND end_local > %s)',
					$classes,
					$type,
					$start,
					$end,
					$minutes,
					$capacity,
					$classes,
					0,
					$end,
					$start
				)
			);
		}
		if ( 1 !== $result ) {
			session_error( 'Could not save this session. Check for overlapping times or active bookings. Capacity must cover all held spots.' );
		}
		wp_safe_redirect( $url );
		exit;
	}
);

add_action(
	'admin_post_pt_change_booking',
	function () {
		global $wpdb;
		require_trainer();
		$id = (int) field( 'booking_id' );
		check_admin_referer( 'pt_booking_' . $id );
		$status   = field( 'status' );
		$bookings = $wpdb->prefix . 'pt_bookings';
		$classes  = $wpdb->prefix . 'pt_sessions';
		if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) ) {
			session_error( 'Choose a valid booking action.' );
		}
		// A pending request already holds its place. Only promoting someone from
		// the waitlist needs another capacity check, in the same statement.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check available seats atomically when promoting a waitlisted student.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status = %s WHERE id = %d
				 AND session_id IN (SELECT id FROM %i WHERE start_local > %s)
				 AND (
					(%s = 'cancelled' AND status IN ('pending', 'waitlisted', 'confirmed'))
					OR (%s = 'confirmed' AND (
						status = 'pending' OR (
							status = 'waitlisted' AND
							(SELECT COUNT(*) FROM %i b
							 WHERE b.session_id = %i.session_id AND b.status IN ('pending', 'confirmed')) <
							(SELECT s.capacity FROM %i s WHERE s.id = %i.session_id)
						)
					))
				 )",
				$bookings,
				$status,
				$id,
				$classes,
				current_datetime()->format( 'Y-m-d H:i' ),
				$status,
				$status,
				$bookings,
				$bookings,
				$classes,
				$bookings
			)
		);
		if ( 1 !== $updated ) {
			session_error( 'The session is full or the booking has changed. Reload the roster and try again.' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=pt-bookings' ) );
		exit;
	}
);

/**
 * Format a class time for the trainer.
 *
 * @param string $start Start time in the site timezone.
 * @return string Local date and time.
 */
function session_label( string $start ): string {
	return ( new \DateTimeImmutable( $start, wp_timezone() ) )->format( 'D, M j, Y · g:i A' );
}

/**
 * Render the class editor and upcoming schedule.
 */
function session_page() {
	require_trainer();
	$classes = sessions();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Select an editor only. Saving a class requires a session-specific nonce.
	$edit    = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
	$types   = types();
	$default = array_key_first( $types );
	$item    = array(
		'id'       => 0,
		'type'     => $default,
		'start'    => current_datetime()->modify( '+1 day' )->format( 'Y-m-d' ) . ' 10:00',
		'minutes'  => $types[ $default ]['minutes'],
		'capacity' => 4,
	);
	if ( $edit ) {
		$item = array_column( $classes, null, 'id' )[ $edit ] ?? null;
		if ( ! $item ) {
			session_error( 'Only upcoming sessions can be edited.' );
		}
	}
	$url = admin_url( 'admin.php?page=pt-sessions' );
	?>
	<div class="wrap">
		<h1>Sessions</h1>
		<p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit site</a> ·
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pt-bookings' ) ); ?>">Review bookings</a>
		</p>
		<h2><?php echo $edit ? 'Edit session' : 'Schedule a session'; ?></h2>
		<p>Times are local to <?php echo esc_html( wp_timezone_string() ); ?>. Private training always has one spot. For sessions with active bookings or waitlist entries, only capacity can change.</p>
		<form id="pt-session" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="pt_save_session">
			<input type="hidden" name="session_id" value="<?php echo (int) $item['id']; ?>">
			<?php wp_nonce_field( 'pt_session_' . $item['id'] ); ?>
			<div style="display:flex;flex-wrap:wrap;gap:14px">
				<label>Class type<br>
					<select name="type">
						<?php foreach ( $types as $key => $type ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" data-minutes="<?php echo (int) $type['minutes']; ?>" <?php selected( $item['type'], $key ); ?>><?php echo esc_html( $type['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Date<br><input type="date" name="date" value="<?php echo esc_attr( substr( $item['start'], 0, 10 ) ); ?>" required></label>
				<label>Start time<br><input type="time" name="time" value="<?php echo esc_attr( substr( $item['start'], 11 ) ); ?>" required></label>
				<label>Minutes<br><input type="number" min="1" max="1440" name="minutes" value="<?php echo (int) $item['minutes']; ?>" required></label>
				<label>Capacity<br><input type="number" min="1" max="999" name="capacity" value="<?php echo (int) $item['capacity']; ?>" <?php wp_readonly( $item['type'], 'private' ); ?> required></label>
			</div>
			<p>
				<button class="button button-primary" type="submit"><?php echo $edit ? 'Save changes' : 'Add session'; ?></button>
				<?php if ( $edit ) : ?>
					<a class="button" href="<?php echo esc_url( $url ); ?>">Back to schedule</a>
					<button class="button" type="submit" name="operation" value="remove" formnovalidate onclick="return confirm('Remove this session from the schedule?')">Remove session</button>
				<?php endif; ?>
			</p>
		</form>
		<script>
			(() => {
				const fields = document.getElementById('pt-session').elements;
				fields.type.addEventListener('change', () => {
					fields.minutes.value = fields.type.selectedOptions[0].dataset.minutes;
					if (fields.type.value === 'private') fields.capacity.value = 1;
					else if (fields.capacity.readOnly) fields.capacity.value = 4;
					fields.capacity.readOnly = fields.type.value === 'private';
				});
			})();
		</script>
		<h2>Upcoming sessions</h2>
		<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr><th>Class</th><th>Start</th><th>Duration</th><th>Spots left</th><th>Actions</th></tr></thead>
				<tbody>
					<?php if ( ! $classes ) : ?>
						<tr><td colspan="5">No sessions scheduled. Add a class above.</td></tr>
					<?php endif; ?>
					<?php foreach ( $classes as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $types[ $row['type'] ]['name'] ); ?></strong></td>
							<td><?php echo esc_html( session_label( $row['start'] ) ); ?></td>
							<td><?php echo (int) $row['minutes']; ?> min</td>
							<td><?php echo (int) $row['remaining']; ?> of <?php echo (int) $row['capacity']; ?></td>
							<td><a href="<?php echo esc_url( add_query_arg( 'edit', $row['id'], $url ) ); ?>">Edit</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}

/**
 * Render the private roster for upcoming sessions.
 */
function booking_page() {
	global $wpdb;
	require_trainer();
	$classes = array_column( sessions(), null, 'id' );
	$types   = types();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Show the current roster and waitlist to the trainer.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT b.*, s.session_type, s.start_local FROM {$wpdb->prefix}pt_bookings b
		 INNER JOIN {$wpdb->prefix}pt_sessions s ON b.session_id = s.id
		 WHERE s.start_local > %s ORDER BY s.start_local, b.id",
			current_datetime()->format( 'Y-m-d H:i' )
		)
	);
	?>
	<div class="wrap">
		<h1>Bookings</h1>
		<p>Pending and confirmed bookings hold a spot. Cancel to reopen a spot, then confirm a student on the waitlist. Waitlist entries appear in request order. This demo sends no messages.</p>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit site</a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=pt-sessions' ) ); ?>">Manage sessions</a></p>
		<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr><th>Upcoming class</th><th>Student</th><th>Status</th><th>Actions</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="4">No bookings for upcoming sessions.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $types[ $row->session_type ]['name'] ); ?></strong><br><?php echo esc_html( session_label( $row->start_local ) ); ?></td>
						<td><?php echo esc_html( $row->student_name ); ?><br><a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
						<td><?php echo esc_html( ucfirst( $row->status ) ); ?></td>
						<td>
							<?php if ( 'cancelled' !== $row->status ) : ?>
								<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
									<?php wp_nonce_field( 'pt_booking_' . $row->id, '_wpnonce', false ); ?>
									<input type="hidden" name="action" value="pt_change_booking">
									<input type="hidden" name="booking_id" value="<?php echo (int) $row->id; ?>">
									<?php if ( 'confirmed' !== $row->status ) : ?>
										<button class="button button-primary" name="status" value="confirmed" <?php disabled( 'waitlisted' === $row->status && ! $classes[ $row->session_id ]['remaining'] ); ?>>Confirm</button>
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
	</div>
	<?php
}
