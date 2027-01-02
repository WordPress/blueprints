<?php
/**
 * Company settings, media and estimate inbox.
 *
 * @package Playground\Contractor
 */

namespace Playground\Contractor;

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_menu_page( 'Estimates', 'Estimates', 'manage_options', 'oak-estimates', __NAMESPACE__ . '\inbox', 'dashicons-hammer' );
		add_submenu_page( 'oak-estimates', 'Company Settings', 'Company Settings', 'manage_options', 'oak-company', __NAMESPACE__ . '\settings' );
	}
);

/**
 * Require permission to manage estimates and company settings.
 */
function manager() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot manage estimates.', '', 403 );
	}
}

add_action(
	'admin_post_oak_status',
	static function () {
		global $wpdb;
		manager();
		$id = (int) field( 'id' );
		check_admin_referer( 'oak_update_' . $id );
		$status = field( 'status' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Update the custom estimate table after checking manager access.
		if ( ! isset( STATUS[ $status ] ) || false === $wpdb->update( $wpdb->prefix . 'oak_estimates', array( 'status' => $status ), array( 'id' => $id ) ) ) {
			wp_die( 'Unable to update this estimate.', '', 400 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=oak-estimates' ) );
		exit;
	}
);

/**
 * Render the private estimate inbox.
 */
function inbox() {
	global $wpdb;
	manager();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Show current requests from the private table after status changes.
	$requests = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}oak_estimates ORDER BY id DESC" );
	?>
	<div class="wrap">
		<h1>Estimate requests</h1>
		<p>Contact the homeowner to arrange a visit before pricing the work. This demo stores requests locally and sends no messages.</p>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit site</a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=oak-company' ) ); ?>">Company Settings</a></p>
		<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr><th>Request</th><th>Project</th><th>Scope and timing</th><th>Preferred contact</th><th>Status</th></tr></thead>
				<tbody>
				<?php if ( ! $requests ) : ?>
					<tr><td colspan="5">No requests yet. Send a sample brief from the home page.</td></tr>
				<?php endif; ?>
				<?php foreach ( $requests as $row ) : ?>
					<?php $label = sprintf( 'EST-%04d', $row->id ); ?>
					<tr>
						<td><strong><?php echo esc_html( $label ); ?></strong><br><?php echo esc_html( mysql2date( 'M j, Y g:i A', $row->created_at ) ); ?></td>
						<td><strong><?php echo esc_html( ROOF[ $row->roof_job ] ?? SERVICES[ $row->service ] ); ?></strong><br>
							ZIP <?php echo esc_html( $row->zip ); ?>
							<?php if ( $row->project ) : ?>
								<br>Inspired by <?php echo esc_html( $row->project ); ?>
							<?php endif; ?>
						</td>
						<td style="min-width:16em;max-width:38em;overflow-wrap:anywhere">
							<strong><?php echo esc_html( TIMING[ $row->timing ] ); ?></strong><br><?php echo nl2br( esc_html( $row->scope ) ); ?>
						</td>
						<td><?php echo esc_html( $row->client_name ); ?><br>
							<?php $uri = 'email' === $row->method ? 'mailto:' . $row->contact : phone_uri( $row->contact, true ); ?>
							<?php echo esc_html( ucfirst( $row->method ) ); ?> ·
							<?php if ( $uri ) : ?>
								<a href="<?php echo esc_url( $uri ); ?>"><?php echo esc_html( $row->contact ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $row->contact ); ?>
							<?php endif; ?>
						</td>
						<td>
							<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
								<?php wp_nonce_field( 'oak_update_' . $row->id, '_wpnonce', false ); ?>
								<input type="hidden" name="action" value="oak_status">
								<input type="hidden" name="id" value="<?php echo (int) $row->id; ?>">
								<select name="status" aria-label="Status of <?php echo esc_attr( $label ); ?>">
								<?php foreach ( STATUS as $key => $status ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $row->status ); ?>><?php echo esc_html( $status ); ?></option>
								<?php endforeach; ?>
								</select>
								<button type="submit" class="button">Update</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}

const COMPANY = array(
	'name'  => 'Company name',
	'area'  => 'Service area',
	'phone' => 'Phone',
	'email' => 'Email',
);

add_action(
	'admin_post_oak_company',
	static function () {
		manager();
		check_admin_referer( 'oak_settings' );
		$data = array();
		foreach ( COMPANY + SERVICES as $key => $label ) {
			$data[ $key ] = sanitize_text_field( field( $key ) );
			if ( '' === $data[ $key ] || ( 'email' === $key && ! is_email( $data[ $key ] ) ) ) {
				wp_die(
					esc_html( "Check the field “$label”." ),
					'',
					array(
						'response'  => 400,
						'back_link' => true,
					)
				);
			}
		}
		if ( ! phone_uri( $data['phone'] ) ) {
			wp_die(
				'Enter a phone number with an optional leading country code.',
				'',
				array(
					'response'  => 400,
					'back_link' => true,
				)
			);
		}
		$codes = preg_split( '/[\s,]+/', field( 'zips' ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $codes || preg_grep( '/^[0-9]{5}$/', $codes, PREG_GREP_INVERT ) ) {
			wp_die(
				'Enter one or more five-digit ZIP codes separated by commas or spaces.',
				'',
				array(
					'response'  => 400,
					'back_link' => true,
				)
			);
		}
		$data['zips'] = array_values( array_unique( $codes ) );
		update_option( 'oak_company', $data );
		wp_safe_redirect( admin_url( 'admin.php?page=oak-company&saved=1' ) );
		exit;
	}
);

/**
 * Render the company settings form.
 */
function settings() {
	manager();
	$data = get_option( 'oak_company' );
	?>
	<div class="wrap">
		<h1>Company Settings</h1>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display a static notice after saving settings.
		if ( isset( $_GET['saved'] ) ) :
			?>
			<div class="notice notice-success"><p>Settings saved.</p></div>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( get_edit_post_link( get_option( 'oak_home' ) ) ); ?>">Edit the home page heading and introduction</a> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit site</a></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php wp_nonce_field( 'oak_settings' ); ?>
			<input type="hidden" name="action" value="oak_company">
			<?php foreach ( COMPANY as $key => $label ) : ?>
				<p><label><?php echo esc_html( $label ); ?><br>
				<input class="regular-text" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $data[ $key ] ); ?>" required></label></p>
			<?php endforeach; ?>
			<label>ZIP codes served<br><textarea name="zips" rows="3" class="large-text" style="max-width:44em" required><?php echo esc_textarea( implode( ', ', $data['zips'] ) ); ?></textarea></label>
			<p>Only requests from these ZIP codes are accepted. Separate codes with commas or spaces.</p>
			<h2>Service descriptions</h2>
			<?php foreach ( SERVICES as $key => $label ) : ?>
				<p><label><?php echo esc_html( $label ); ?><br>
					<textarea rows="2" name="<?php echo esc_attr( $key ); ?>" class="large-text" style="max-width:44em" required><?php echo esc_textarea( $data[ $key ] ); ?></textarea>
				</label></p>
			<?php endforeach; ?>
			<?php submit_button( 'Save changes' ); ?>
		</form>
	</div>
	<?php
}

add_filter(
	'enter_title_here',
	static function ( $title, $post ) {
		return 'oak_review' === $post->post_type ? 'Client name and neighborhood' : $title;
	},
	10,
	2
);

add_action(
	'add_meta_boxes_oak_project',
	static function () {
		wp_enqueue_media();
		wp_enqueue_script( 'oak-media', plugins_url( 'media.js', __FILE__ ), array( 'media-editor' ), '1.0', true );
		add_meta_box( 'oak-images', 'Project comparison', __NAMESPACE__ . '\editor', 'oak_project', 'normal', 'high' );
	}
);

/**
 * Render the service and photo controls for a project.
 *
 * @param \WP_Post $post Project being edited.
 */
function editor( $post ) {
	wp_nonce_field( 'oak_project', 'oak_nonce' );
	$service = get_post_meta( $post->ID, '_oak_service', true );
	?>
	<p>Write the project story in the editor above. A published project appears when both photos are set. The latest one opens the home page.</p>
	<label>Service <select name="oak_service">
		<?php foreach ( SERVICES as $key => $label ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $service, $key ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select></label>
	<p>Use two landscape photos from the same viewpoint and add alternative text in the Media Library.</p>
	<div style="display:flex;flex-wrap:wrap;gap:12px">
		<?php foreach ( array( 'before', 'after' ) as $stage ) : ?>
			<?php $id = (int) get_post_meta( $post->ID, '_oak_' . $stage, true ); ?>
			<div class="oak-media">
				<input type="hidden" name="oak_<?php echo esc_attr( $stage ); ?>" value="<?php echo (int) $id; ?>">
				<img style="display:block;width:220px;max-width:100%;margin-bottom:8px" alt=""
				<?php if ( $id ) : ?>
					src="<?php echo esc_url( wp_get_attachment_image_url( $id, 'medium' ) ); ?>"
				<?php endif; ?>
				>
				<button class="button" type="button">Choose <?php echo esc_html( $stage ); ?> photo</button>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

add_action(
	'save_post_oak_project',
	static function ( $id ) {
		if ( ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( field( 'oak_nonce' ), 'oak_project' ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		if ( isset( SERVICES[ field( 'oak_service' ) ] ) ) {
			update_post_meta( $id, '_oak_service', field( 'oak_service' ) );
		}
		foreach ( array( 'before', 'after' ) as $stage ) {
			$image = (int) field( 'oak_' . $stage );
			if ( wp_attachment_is_image( $image ) && 'trash' !== get_post_status( $image ) ) {
				update_post_meta( $id, '_oak_' . $stage, $image );
			}
		}
	}
);
