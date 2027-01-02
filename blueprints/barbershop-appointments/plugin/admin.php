<?php
/**
 * Private appointment inbox and shop settings.
 *
 * @package Playground\Barbershop
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Appointments', 'Appointments', 'manage_options', 'ba-appointments', __NAMESPACE__ . '\appointment_inbox', 'dashicons-calendar-alt' );
		$hook = add_submenu_page( 'ba-appointments', 'Shop Settings', 'Shop Settings', 'manage_options', 'ba-settings', __NAMESPACE__ . '\shop_settings' );
		add_action(
			'load-' . $hook,
			function () {
				wp_enqueue_media();
				wp_enqueue_script( 'ba-media', plugins_url( 'admin.js', __FILE__ ), array( 'media-editor' ), '1.0', true );
			}
		);
	}
);

/**
 * Restrict appointment and settings screens to shop managers.
 */
function require_manager() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage this shop.', '', 403 );
	}
}

add_action(
	'admin_post_ba_change_appointment',
	function () {
		require_manager();
		$id = (int) field( 'appointment_id' );
		check_admin_referer( 'ba_change_' . $id );
		$status = field( 'status' );
		if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) || ! update_appointment( $id, $status ) ) {
			wp_die(
				'This appointment could not be updated. Reload the list and try again.',
				'',
				array(
					'response'  => 409,
					'back_link' => true,
				)
			);
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ba-appointments' ) );
		exit;
	}
);

/**
 * Display requests and the actions available for each appointment.
 */
function appointment_inbox() {
	require_manager();
	$rows = appointments();
	?>
	<div class="wrap">
		<h1>Appointments</h1>
		<p>Times are local to <?php echo esc_html( wp_timezone_string() ); ?>. Pending and confirmed appointments hold the barber’s time. Cancel to reopen a slot. This demo does not send emails.</p>
		<p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit shop</a> ·
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ba-settings' ) ); ?>">Shop Settings</a>
		</p>
		<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr><th>Appointment</th><th>Barber</th><th>Services</th><th>Customer</th><th>Status</th><th>Actions</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6">No appointments yet. Visit the shop to book a cut.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<?php
					$start = new \DateTimeImmutable( $row['start'], wp_timezone() );
					$end   = $start->modify( '+' . (int) $row['minutes'] . ' minutes' );
					?>
					<tr>
						<td><strong><?php echo esc_html( $start->format( 'D, M j, Y' ) ); ?></strong><br>
							<?php echo esc_html( $start->format( 'g:i A' ) . ' – ' . $end->format( 'g:i A' ) ); ?></td>
						<td><?php echo esc_html( $row['barber_name'] ); ?></td>
						<td><?php echo esc_html( $row['services'] ); ?><br>
							<?php echo (int) $row['minutes']; ?> min · $<?php echo (int) $row['price']; ?></td>
						<td><?php echo esc_html( $row['name'] ); ?><br>
							<a href="mailto:<?php echo esc_attr( $row['email'] ); ?>"><?php echo esc_html( $row['email'] ); ?></a><br>
							<?php echo esc_html( $row['phone'] ); ?></td>
						<td><?php echo esc_html( ucfirst( $row['status'] ) ); ?></td>
						<td>
							<?php if ( 'cancelled' !== $row['status'] ) : ?>
								<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
									<?php wp_nonce_field( 'ba_change_' . $row['id'], '_wpnonce', false ); ?>
									<input type="hidden" name="action" value="ba_change_appointment">
									<input type="hidden" name="appointment_id" value="<?php echo (int) $row['id']; ?>">
									<?php if ( 'pending' === $row['status'] ) : ?>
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

const WEEKDAYS    = array(
	1 => 'Monday',
	'Tuesday',
	'Wednesday',
	'Thursday',
	'Friday',
	'Saturday',
	'Sunday',
);
const SHOP_FIELDS = array(
	'name'    => 'Shop name',
	'address' => 'Street address',
	'phone'   => 'Phone number',
	'walkins' => 'Walk-in hours',
);

/**
 * Stop a settings update and offer a link back to the form.
 *
 * @param string $message Explanation for the manager.
 */
function settings_error( string $message ) {
	wp_die(
		esc_html( $message ),
		'Check shop settings',
		array(
			'response'  => 400,
			'back_link' => true,
		)
	);
}

/**
 * Require a nonempty shop setting.
 *
 * @param string $key Form field name.
 * @return string Sanitized text.
 */
function shop_text( string $key ): string {
	$value = sanitize_text_field( field( $key ) );
	if ( '' === $value ) {
		settings_error( 'Fill in all shop and team details.' );
	}
	return $value;
}

/**
 * Check that a selected photo is available in the Media Library.
 *
 * @param string $key Form field name.
 * @return int Image attachment ID.
 */
function shop_image_id( string $key ): int {
	$id = absint( field( $key ) );
	if ( ! $id || ! wp_attachment_is_image( $id ) || 'trash' === get_post_status( $id ) ) {
		settings_error( 'Select a valid image from the Media Library.' );
	}
	return $id;
}

/**
 * Validate ordered, non-overlapping shifts on quarter-hour boundaries.
 *
 * @param string $raw   Submitted shifts for one day.
 * @param string $label Barber and weekday for validation errors.
 * @return string Comma-separated shifts, or an empty string for a day off.
 */
function shop_hours( string $raw, string $label ): string {
	$value = preg_replace( '/\s+/', '', $raw );
	if ( '' === $value ) {
		return '';
	}
	$clock    = '((?:[01]\d|2[0-3]):(?:00|15|30|45))';
	$previous = '00:00';
	foreach ( explode( ',', $value ) as $period ) {
		if ( ! preg_match( "/^$clock-$clock$/", $period, $match ) || $match[1] < $previous || $match[2] <= $match[1] ) {
			settings_error( "Check $label. Use non-overlapping ranges in time order, such as 09:00-12:00,13:00-18:00. Times must fall on a quarter hour." );
		}
		$previous = $match[2];
	}
	return $value;
}

/**
 * Reject hours that would leave a future appointment outside a shift.
 *
 * @param array $staff Proposed barber settings keyed by barber slug.
 */
function check_existing_visits( array $staff ) {
	$now = current_datetime();
	foreach ( appointments() as $visit ) {
		if ( 'cancelled' === $visit['status'] ) {
			continue;
		}
		$start = new \DateTimeImmutable( $visit['start'], wp_timezone() );
		if ( $start <= $now ) {
			continue;
		}
		$hours = $staff[ $visit['barber'] ]['hours'][ $start->format( 'N' ) ];
		$free  = openings( $hours, array(), 0 );
		if ( ( $free[ $start->format( 'H:i' ) ] ?? 0 ) < (int) $visit['minutes'] ) {
			settings_error(
				sprintf(
					'These hours conflict with an appointment for %1$s on %2$s. Keep the full %3$d minutes or cancel the appointment before changing hours.',
					$visit['barber_name'],
					$start->format( 'D, M j \a\t g:i A' ),
					$visit['minutes']
				)
			);
		}
	}
}

add_action(
	'admin_post_ba_save_shop',
	function () {
		require_manager();
		check_admin_referer( 'ba_save_shop' );
		$shop = shop();
		foreach ( SHOP_FIELDS as $key => $label ) {
			$shop[ $key ] = shop_text( $key );
		}
		if ( ! phone_uri( $shop['phone'] ) ) {
			settings_error( 'Enter a valid shop phone number with 7 to 15 digits. Use + only at the start of an international number.' );
		}
		$shop['hero'] = shop_image_id( 'hero' );
		foreach ( $shop['services'] as $id => $service ) {
			$key     = 'service_' . $id . '_';
			$price   = field( $key . 'price' );
			$minutes = field( $key . 'minutes' );
			if ( ! preg_match( '/^[0-9]{1,3}$/', $price ) || ! preg_match( '/^[0-9]{1,3}$/', $minutes )
				|| (int) $minutes < 15 || (int) $minutes > 180 || (int) $minutes % 15 ) {
				settings_error( 'Enter a whole-dollar price up to $999 and a duration of 15 to 180 minutes in 15-minute steps.' );
			}
			$service['name']    = shop_text( $key . 'name' );
			$service['minutes'] = (int) $minutes;
			$service['price']   = (int) $price;
			if ( isset( $service['photo'] ) ) {
				$service['photo']  = shop_image_id( $key . 'photo' );
				$service['barber'] = field( $key . 'barber' );
				if ( ! isset( $shop['barbers'][ $service['barber'] ] ) ) {
					settings_error( 'Select a barber for each gallery photo.' );
				}
			}
			$shop['services'][ $id ] = $service;
		}
		foreach ( $shop['barbers'] as $id => $barber ) {
			$key             = 'barber_' . $id . '_';
			$barber['name']  = shop_text( $key . 'name' );
			$barber['bio']   = shop_text( $key . 'bio' );
			$barber['photo'] = shop_image_id( $key . 'photo' );
			foreach ( WEEKDAYS as $day => $name ) {
				$hours = $key . 'hours_' . $day;
				if ( ! isset( $_POST[ $hours ] ) || ! is_string( $_POST[ $hours ] ) ) {
					settings_error( 'Some hours are missing. Reload the settings and try again.' );
				}
				$barber['hours'][ $day ] = shop_hours( field( $hours ), $barber['name'] . ' on ' . $name );
			}
			$shop['barbers'][ $id ] = $barber;
		}
		check_existing_visits( $shop['barbers'] );
		update_option( 'ba_shop', $shop );
		wp_safe_redirect( admin_url( 'admin.php?page=ba-settings&saved=1' ) );
		exit;
	}
);

/**
 * Render an image preview and Media Library button.
 *
 * @param string $key   Form field name.
 * @param int    $id    Selected image attachment ID.
 * @param string $label Button label.
 */
function photo_picker( string $key, int $id, string $label ) {
	?>
	<div class="ba-photo">
		<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo (int) $id; ?>">
		<img width="64" height="64" alt="" src="<?php echo esc_url( wp_get_attachment_image_url( $id, 'thumbnail' ) ); ?>">
		<button class="button" type="button"><?php echo esc_html( $label ); ?></button>
	</div>
	<?php
}

/**
 * Render the shop details, services and weekly schedules.
 */
function shop_settings() {
	require_manager();
	$shop = shop();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag for a static success notice.
	$saved = isset( $_GET['saved'] );
	?>
	<div class="wrap">
		<h1>Shop Settings</h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success"><p>Shop settings saved.</p></div>
		<?php endif; ?>
		<p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit shop</a> ·
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ba-appointments' ) ); ?>">Appointments</a>
		</p>
		<style>
			#ba-settings{max-width:1000px}
			#ba-settings fieldset{background:white;border:1px solid #c3c4c7;padding:16px;margin:12px 0}
			#ba-settings legend{font-size:15px;font-weight:600;background:white;padding:5px}
			#ba-settings .ba-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(215px,100%),1fr));gap:14px}
			#ba-settings label{display:grid;align-content:start;gap:6px}
			#ba-settings input,#ba-settings select{min-width:0;margin:0}
			#ba-settings .ba-photo{display:flex;align-items:center;gap:10px;margin-top:12px}
			#ba-settings .ba-photo img{object-fit:cover}
		</style>
		<form id="ba-settings" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php wp_nonce_field( 'ba_save_shop' ); ?>
			<input type="hidden" name="action" value="ba_save_shop">
			<fieldset>
				<legend>Shop details</legend>
				<div class="ba-grid">
					<?php foreach ( SHOP_FIELDS as $key => $label ) : ?>
						<label><?php echo esc_html( $label ); ?><input name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $shop[ $key ] ); ?>" required></label>
					<?php endforeach; ?>
				</div>
				<?php photo_picker( 'hero', $shop['hero'], 'Change cover photo' ); ?>
			</fieldset>
			<h2>Service menu</h2>
			<p>Every barber offers all services. The gallery credit sets the suggested barber for that cut. Existing appointments keep their original price and duration.</p>
			<?php foreach ( $shop['services'] as $id => $service ) : ?>
				<?php $key = 'service_' . $id . '_'; ?>
				<fieldset>
					<legend><?php echo esc_html( $service['name'] ); ?></legend>
					<div class="ba-grid">
						<label>Service name<input name="<?php echo esc_attr( $key ); ?>name" value="<?php echo esc_attr( $service['name'] ); ?>" required></label>
						<label>Price ($)<input type="number" min="0" max="999" name="<?php echo esc_attr( $key ); ?>price" value="<?php echo (int) $service['price']; ?>" required></label>
						<label>Minutes<input type="number" min="15" max="180" step="15" name="<?php echo esc_attr( $key ); ?>minutes" value="<?php echo (int) $service['minutes']; ?>" required></label>
						<?php if ( isset( $service['photo'] ) ) : ?>
							<label>Gallery credit
								<select name="<?php echo esc_attr( $key ); ?>barber">
									<?php foreach ( $shop['barbers'] as $slug => $person ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $service['barber'], $slug ); ?>><?php echo esc_html( $person['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						<?php endif; ?>
					</div>
					<?php
					if ( isset( $service['photo'] ) ) {
						photo_picker( $key . 'photo', $service['photo'], 'Change cut photo' );
					}
					?>
				</fieldset>
			<?php endforeach; ?>
			<h2>Barbers and weekly hours</h2>
			<p>Use local time (<?php echo esc_html( wp_timezone_string() ); ?>) in 15-minute steps. Enter <code>09:00-12:00,13:00-18:00</code> for a lunch break or leave a day blank for a day off. Check existing appointments before changing hours.</p>
			<?php foreach ( $shop['barbers'] as $id => $barber ) : ?>
				<?php $key = 'barber_' . $id . '_'; ?>
				<fieldset>
					<legend><?php echo esc_html( $barber['name'] ); ?></legend>
					<div class="ba-grid">
						<label>Barber name<input name="<?php echo esc_attr( $key ); ?>name" value="<?php echo esc_attr( $barber['name'] ); ?>" required></label>
						<label>Introduction<input name="<?php echo esc_attr( $key ); ?>bio" value="<?php echo esc_attr( $barber['bio'] ); ?>" required></label>
						<?php foreach ( WEEKDAYS as $day => $name ) : ?>
							<label><?php echo esc_html( $name ); ?><input name="<?php echo esc_attr( $key . 'hours_' . $day ); ?>" value="<?php echo esc_attr( $barber['hours'][ $day ] ); ?>" placeholder="Day off"></label>
						<?php endforeach; ?>
					</div>
					<?php photo_picker( $key . 'photo', $barber['photo'], 'Change portrait' ); ?>
				</fieldset>
			<?php endforeach; ?>
			<?php submit_button( 'Save changes' ); ?>
		</form>
	</div>
	<?php
}
