<?php
/**
 * Private appointment inbox and rates for the cleaning crew.
 *
 * @package Playground\Cleaning
 */

namespace Playground\Cleaning;

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_menu_page( 'Cleanings', 'Cleanings', 'manage_options', 'sd-bookings', __NAMESPACE__ . '\inbox', 'dashicons-calendar-alt' );
		add_submenu_page( 'sd-bookings', 'Rates & Coverage', 'Rates & Coverage', 'manage_options', 'sd-settings', __NAMESPACE__ . '\rates_page' );
	}
);

/**
 * Require permission to manage cleanings and rates.
 */
function require_manager() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage cleanings.', '', 403 );
	}
}

add_action(
	'admin_post_sd_status',
	static function () {
		global $wpdb;
		require_manager();
		$id = (int) field( 'id' );
		check_admin_referer( 'sd_status_' . $id );
		$status = field( 'status' );
		// A cancelled time may have been booked again. Never reopen the old request.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Enforce valid status transitions atomically on the bookings table.
		if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) || 1 !== $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}sd_bookings SET status = %s WHERE id = %d
				AND (status = 'pending' OR (status = 'confirmed' AND %s = 'cancelled'))",
				$status,
				$id,
				$status
			)
		) ) {
			wp_die(
				'This request could not be updated. Reload the list and try again.',
				'',
				array(
					'response'  => 409,
					'back_link' => true,
				)
			);
		}
		wp_safe_redirect( admin_url( 'admin.php?page=sd-bookings' ) );
		exit;
	}
);

/**
 * Render the private appointment list and status controls.
 */
function inbox() {
	global $wpdb;
	require_manager();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Show current requests from the private table after status changes.
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}sd_bookings ORDER BY start_local, id" );
	?>
	<div class="wrap">
		<h1>Cleanings</h1>
		<p>Pending and confirmed requests hold the crew’s time. Cancel to reopen a slot. Each request reserves one visit. Arrange future visits separately.</p>
		<p>Times are local to <?php echo esc_html( wp_timezone_string() ); ?>. This demo stores requests in WordPress and sends no email.</p>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit site</a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=sd-settings' ) ); ?>">Rates &amp; Coverage</a></p>
		<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr><th>Appointment</th><th>Cleaning</th><th>Estimate</th><th>Customer</th><th>Status</th><th>Actions</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6">No requests yet. Try booking a cleaning on the home page.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<?php
					$start = new \DateTimeImmutable( $row->start_local, wp_timezone() );
					$end   = new \DateTimeImmutable( $row->end_local, wp_timezone() );
					?>
					<tr>
						<td><strong><?php echo esc_html( reference( $row->id ) ); ?></strong><br>
							<?php echo esc_html( $start->format( 'D, M j, Y' ) ); ?><br>
							<?php echo esc_html( $start->format( 'g:i A' ) . ' – ' . $end->format( 'g:i A' ) ); ?></td>
						<td><?php echo esc_html( $row->visit ); ?><br><?php echo (int) $row->minutes; ?> min</td>
						<td style="min-width:13em"><?php echo nl2br( esc_html( $row->breakdown ) ); ?><br><strong>Total $<?php echo (int) $row->price; ?></strong></td>
						<td style="overflow-wrap:anywhere;max-width:23em"><?php echo esc_html( $row->visitor_name ); ?><br>
							<a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a><br>
							<?php echo esc_html( $row->street . ', ' . $row->zip ); ?></td>
						<td><?php echo esc_html( ucfirst( $row->status ) ); ?></td>
						<td>
							<?php if ( 'cancelled' !== $row->status ) : ?>
								<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
									<?php wp_nonce_field( 'sd_status_' . $row->id, '_wpnonce', false ); ?>
									<input type="hidden" name="action" value="sd_status">
									<input type="hidden" name="id" value="<?php echo (int) $row->id; ?>">
									<?php if ( 'pending' === $row->status ) : ?>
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
	</div>
	<?php
}

/**
 * Stop a settings update and display the validation error.
 *
 * @param string $message Message describing the invalid setting.
 */
function rates_error( string $message ) {
	wp_die(
		esc_html( $message ),
		'Check rates and coverage',
		array(
			'response'  => 400,
			'back_link' => true,
		)
	);
}

/**
 * Validate a whole number from the rates form.
 *
 * @param string $field Field name.
 * @param int    $min Minimum allowed value.
 * @param int    $max Maximum allowed value.
 * @return int Submitted value within the permitted range.
 */
function rate( string $field, int $min = 0, int $max = 999 ): int {
	$value = field( $field );
	if ( ! preg_match( '/^[0-9]{1,3}$/', $value ) || (int) $value < $min || (int) $value > $max ) {
		rates_error( "Enter a whole number between $min and $max for $field." );
	}
	return (int) $value;
}

add_action(
	'admin_post_sd_rates',
	static function () {
		require_manager();
		check_admin_referer( 'sd_rates' );
		$rates = settings();
		foreach ( $rates['services'] as $key => $service ) {
			$rates['services'][ $key ]['price'] = rate( $key, 1 );
		}
		foreach ( array( 'bedroom', 'bathroom' ) as $room ) {
			$rates[ $room ] = rate( $room );
		}
		foreach ( array( 'weekly', 'biweekly' ) as $frequency ) {
			$rates['discounts'][ $frequency ] = rate( $frequency, 0, 90 );
		}
		foreach ( $rates['extras'] as $key => $extra ) {
			$name = sanitize_text_field( field( 'label_' . $key ) );
			if ( '' === $name || mb_strlen( $name ) > 40 ) {
				rates_error( 'Give each extra a name of up to 40 characters.' );
			}
			$rates['extras'][ $key ]['name']  = $name;
			$rates['extras'][ $key ]['price'] = rate( $key );
		}
		$codes = preg_split( '/[\s,]+/', field( 'zips' ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $codes || preg_grep( '/^[0-9]{5}$/', $codes, PREG_GREP_INVERT ) ) {
			rates_error( 'Enter one or more five-digit ZIP codes separated by commas or spaces.' );
		}
		$rates['zips'] = array_values( array_unique( $codes ) );
		update_option( 'sd_settings', $rates );
		wp_safe_redirect( admin_url( 'admin.php?page=sd-settings&saved=1' ) );
		exit;
	}
);

/**
 * Render a labeled number field for the rates form.
 *
 * @param string $label Field label.
 * @param string $key Field name.
 * @param int    $value Current value.
 * @param int    $min Minimum allowed value.
 * @param int    $max Maximum allowed value.
 */
function number_input( string $label, string $key, int $value, int $min = 0, int $max = 999 ) {
	?>
	<label><?php echo esc_html( $label ); ?>
		<input class="small-text" type="number" name="<?php echo esc_attr( $key ); ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" value="<?php echo (int) $value; ?>" required>
	</label>
	<?php
}

/**
 * Render the rates and coverage settings form.
 */
function rates_page() {
	require_manager();
	$rates = settings();
	?>
	<div class="wrap">
		<h1>Rates &amp; Coverage</h1>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display a static notice after saving settings.
		if ( isset( $_GET['saved'] ) ) :
			?>
			<div class="notice notice-success"><p>Settings saved.</p></div>
		<?php endif; ?>
		<p>Enter whole-dollar prices. Changes apply to new requests. Saved estimates keep their original prices.</p>
		<form id="sd-rates" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php wp_nonce_field( 'sd_rates' ); ?>
			<input type="hidden" name="action" value="sd_rates">
			<h2>Base rates</h2>
			<p>Each service includes one bedroom and one bathroom. Each additional room takes 30 minutes.</p>
			<?php foreach ( $rates['services'] as $key => $service ) : ?>
				<p><?php number_input( $service['name'] . ' ($)', $key, $service['price'], 1 ); ?> · <?php echo (int) $service['minutes']; ?> min</p>
			<?php endforeach; ?>
			<p><?php number_input( 'Additional bedroom ($)', 'bedroom', $rates['bedroom'] ); ?></p>
			<p><?php number_input( 'Additional bathroom ($)', 'bathroom', $rates['bathroom'] ); ?></p>
			<h2>Recurring discounts</h2>
			<p>Discounts apply only to the base rate for standard and deep cleaning. Savings round to the nearest dollar.</p>
			<?php foreach ( array( 'weekly', 'biweekly' ) as $key ) : ?>
				<p><?php number_input( FREQUENCIES[ $key ] . ' (%)', $key, $rates['discounts'][ $key ], 0, 90 ); ?></p>
			<?php endforeach; ?>
			<h2>Extras</h2>
			<p>Each extra adds 30 minutes to a visit.</p>
			<?php foreach ( $rates['extras'] as $key => $extra ) : ?>
				<p>
					<label>Name <input type="text" name="label_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $extra['name'] ); ?>" maxlength="40" required></label>
					<?php number_input( 'Price ($)', $key, $extra['price'] ); ?>
				</p>
			<?php endforeach; ?>
			<h2>Service area</h2>
			<label>ZIP codes served<br>
				<textarea name="zips" rows="3" class="large-text" style="max-width:44em" required><?php echo esc_textarea( implode( ', ', $rates['zips'] ) ); ?></textarea>
			</label>
			<p>Separate five-digit ZIP codes with commas or spaces.</p>
			<?php submit_button( 'Save changes' ); ?>
		</form>
	</div>
	<?php
}
