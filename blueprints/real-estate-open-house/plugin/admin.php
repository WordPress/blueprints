<?php
/**
 * Per-page property details. The page editor owns the name and description.
 *
 * @package RealEstateOpenHouse
 */

namespace Playground\OpenHouse;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the property settings link.
 *
 * @param int $page_id Property page ID.
 * @return string Settings URL.
 */
function listing_admin_url( int $page_id ): string {
	return add_query_arg( 'listing_id', $page_id, admin_url( 'admin.php?page=oh-listing' ) );
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Property Settings', 'Property Settings', 'manage_options', 'oh-listing', __NAMESPACE__ . '\listing_admin', 'dashicons-admin-home' );
	}
);

add_filter(
	'page_row_actions',
	function ( $actions, $page ) {
		if ( current_user_can( 'manage_options' ) && 'trash' !== $page->post_status && listing( $page->ID ) ) {
			$actions['oh_settings'] = '<a href="' . esc_url( listing_admin_url( $page->ID ) ) . '">Property settings</a>';
		}
		return $actions;
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_oh-listing' === $hook ) {
			wp_enqueue_media();
			wp_enqueue_script( 'oh-listing-admin', plugins_url( 'admin.js', __FILE__ ), array( 'media-editor' ), '1.0', true );
		}
	}
);

/**
 * Defines the property settings form.
 *
 * @return array Field labels keyed by section and field name.
 */
function listing_fields(): array {
	return array(
		'Property details' => array(
			'status'   => 'Status',
			'ref'      => 'Listing reference',
			'address'  => 'Street address',
			'location' => 'Area and city',
			'price'    => 'Asking price (include currency)',
			'energy'   => 'Energy rating',
			'beds'     => 'Bedrooms',
			'baths'    => 'Bathrooms',
			'built'    => 'Built area (m²)',
			'plot'     => 'Plot area (m²)',
		),
		'About the home'   => array(
			'features'      => 'Features (one per line)',
			'neighbourhood' => 'Neighbourhood',
		),
		'Tour times'       => array(
			'open'    => 'Open house',
			'private' => 'Private showings',
		),
		'Listing agent'    => array(
			'agent' => 'Agent name',
			'email' => 'Email address',
			'phone' => 'Phone number',
			'bio'   => 'Agent introduction',
		),
	);
}

/**
 * Checks edit permissions and loads an existing property.
 *
 * @param int $id Property page ID.
 * @return array Editable listing metadata.
 */
function listing_for_edit( int $id ): array {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'You cannot edit this property.', '', 403 );
	}
	$home = listing( $id );
	if ( ! $home || 'page' !== get_post_type( $id ) || 'trash' === get_post_status( $id ) ) {
		wp_die( 'Property not found. Open Pages and select a listing.', '', 404 );
	}
	return $home;
}

/**
 * Stops the save and shows a validation error.
 *
 * @param string $message Explanation for the agent.
 */
function listing_error( string $message ) {
	wp_die(
		esc_html( $message ),
		'Check property settings',
		array(
			'response'  => 400,
			'back_link' => true,
		)
	);
}

/**
 * Validates and sorts local tour times.
 *
 * @param string $value Submitted dates and times, one per line.
 * @return string Unique starts, one per line.
 */
function listing_times( string $value ): string {
	$times = array();
	foreach ( preg_split( '/\R/', $value ) as $line ) {
		$time = trim( $line );
		if ( '' === $time ) {
			continue;
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $time, wp_timezone() );
		if ( ! $date || $date->format( 'Y-m-d H:i' ) !== $time ) {
			listing_error( 'Enter one valid local date and time per line in YYYY-MM-DD HH:MM format.' );
		}
		$times[ $time ] = $time;
	}
	sort( $times );
	return implode( "\n", $times );
}

/**
 * Checks that the selection is an existing Media Library image.
 *
 * @param string $value Submitted attachment ID.
 * @return int Validated image ID.
 */
function listing_image_id( string $value ): int {
	$id = absint( $value );
	if ( ! $id || (string) $id !== $value || ! wp_attachment_is_image( $id ) || 'trash' === get_post_status( $id ) ) {
		listing_error( 'Choose a valid image from the Media Library.' );
	}
	return $id;
}

add_action(
	'admin_post_oh_listing',
	function () {
		$id = isset( $_POST['listing_id'] ) && is_string( $_POST['listing_id'] ) ? intval( wp_unslash( $_POST['listing_id'] ) ) : 0;
		check_admin_referer( 'oh_listing_' . $id );
		$home = listing_for_edit( $id );
		if ( isset( $_POST['duplicate'] ) ) {
			if ( ! current_user_can( 'edit_pages' ) ) {
				wp_die( 'You cannot create pages.', '', 403 );
			}
			$page = get_post( $id );
			$copy = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'page',
						'post_status'  => 'draft',
						'post_title'   => $page->post_title . ' (copy)',
						'post_content' => $page->post_content,
						'meta_input'   => array( '_oh_listing' => $home ),
					)
				),
				true
			);
			if ( is_wp_error( $copy ) ) {
				listing_error( $copy->get_error_message() );
			}
			set_post_thumbnail( $copy, $home['photos'][0] );
			wp_safe_redirect( add_query_arg( 'copied', '1', listing_admin_url( $copy ) ) );
			exit;
		}

		foreach ( listing_fields() as $fields ) {
			foreach ( $fields as $key => $label ) {
				if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
					continue;
				}
				if ( in_array( $key, array( 'open', 'private' ), true ) ) {
					$home[ $key ] = listing_times( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
				} elseif ( in_array( $key, array( 'features', 'neighbourhood', 'bio' ), true ) ) {
					$home[ $key ] = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
				} else {
					$home[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
					if ( '' === $home[ $key ] ) {
						listing_error( $label . ' is required.' );
					}
					if ( in_array( $key, array( 'built', 'plot', 'beds', 'baths' ), true ) && ! preg_match( '/^\d+(?:\.\d+)?$/', $home[ $key ] ) ) {
						listing_error( $label . ' must be a number without units.' );
					}
				}
			}
		}
		if ( ! in_array( $home['status'], array( 'available', 'sold' ), true ) || ! is_email( $home['email'] ) ) {
			listing_error( 'Check the listing status and agent email address.' );
		}
		if ( ! phone_uri( $home['phone'] ) ) {
			listing_error( 'Enter a valid agent phone number with 7 to 15 digits. Use + only at the start of an international number.' );
		}
		$open    = array_filter( explode( "\n", $home['open'] ) );
		$private = array_filter( explode( "\n", $home['private'] ) );
		if ( array_intersect( $open, $private ) ) {
			listing_error( 'An open house and a private showing cannot start at the same time.' );
		}
		foreach ( active_tour_times( $id ) as $visit ) {
			$starts = 'open' === $visit->tour_type ? $open : $private;
			if ( ! in_array( $visit->start_local, $starts, true ) ) {
				listing_error( 'Cancel the active requests for ' . $visit->start_local . ' in Tour Requests before removing that time.' );
			}
		}
		if ( isset( $_POST['photos'] ) && is_string( $_POST['photos'] ) ) {
			$ids            = explode( ',', sanitize_text_field( wp_unslash( $_POST['photos'] ) ) );
			$home['photos'] = array_values( array_unique( array_map( __NAMESPACE__ . '\listing_image_id', $ids ) ) );
		}
		foreach ( array( 'portrait', 'plan' ) as $key ) {
			if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
				$value        = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				$home[ $key ] = 'plan' === $key && '0' === $value ? 0 : listing_image_id( $value );
			}
		}
		update_post_meta( $id, '_oh_listing', wp_slash( $home ) );
		set_post_thumbnail( $id, $home['photos'][0] );
		wp_safe_redirect( add_query_arg( 'saved', '1', listing_admin_url( $id ) ) );
		exit;
	}
);

/**
 * Renders the property settings screen.
 */
function listing_admin() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selection. listing_for_edit() checks permissions.
	$id   = isset( $_GET['listing_id'] ) && is_string( $_GET['listing_id'] ) ? intval( wp_unslash( $_GET['listing_id'] ) ) : (int) get_option( 'page_on_front' );
	$home = listing_for_edit( $id );
	$view = 'publish' === get_post_status( $id ) ? get_permalink( $id ) : get_preview_post_link( $id );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- These flags only select the confirmation notice.
	list( $saved, $copied ) = array( isset( $_GET['saved'] ), isset( $_GET['copied'] ) );
	?>
	<div class="wrap oh-editor">
		<h1>Property Settings</h1>
		<?php if ( $saved || $copied ) : ?>
			<div class="notice notice-success"><p><?php echo $copied ? 'Draft created. Edit the page to rename and publish it.' : 'Property settings saved.'; ?></p></div>
		<?php endif; ?>
		<h2><?php echo esc_html( get_the_title( $id ) ); ?></h2>
		<p>
			<a href="<?php echo esc_url( $view ); ?>">View property</a> ·
			<a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Edit name and description</a> ·
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=oh-tours' ) ); ?>">Tour Requests</a>
		</p>
		<style>
			.oh-editor{max-width:980px}
			.oh-editor fieldset{margin-top:22px;border:1px solid #c3c4c7;padding:18px;background:white}
			.oh-editor legend{font-weight:600;font-size:15px;background:white;padding:5px 8px}
			.oh-editor .oh-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(345px,100%),1fr));gap:16px}
			.oh-editor label{display:grid;gap:6px}
			.oh-editor select{max-width:none}
			.oh-editor .oh-images{display:flex;flex-wrap:wrap;gap:12px;margin:12px 0}
			.oh-editor figure{margin:0;width:98px;overflow-wrap:anywhere}
			.oh-editor figure img{width:98px;height:76px;object-fit:cover}
		</style>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php wp_nonce_field( 'oh_listing_' . $id ); ?>
			<input type="hidden" name="action" value="oh_listing">
			<input type="hidden" name="listing_id" value="<?php echo (int) $id; ?>">
			<?php foreach ( listing_fields() as $section => $fields ) : ?>
				<fieldset>
					<legend><?php echo esc_html( $section ); ?></legend>
					<?php if ( isset( $fields['open'] ) ) : ?>
						<p class="description">Use one start per line in YYYY-MM-DD HH:MM format (<?php echo esc_html( wp_timezone_string() ); ?>, 24-hour clock). Each private time accepts one guest. Only future times appear on the property page.</p>
					<?php elseif ( isset( $fields['status'] ) ) : ?>
						<p class="description">Sold properties stop accepting tour requests.</p>
					<?php endif; ?>
					<div class="oh-fields">
						<?php foreach ( $fields as $key => $label ) : ?>
							<label>
								<?php echo esc_html( $label ); ?>
								<?php if ( 'status' === $key ) : ?>
									<select name="status">
										<option value="available" <?php selected( 'available', $home['status'] ); ?>>Available</option>
										<option value="sold" <?php selected( 'sold', $home['status'] ); ?>>Sold</option>
									</select>
								<?php elseif ( in_array( $key, array( 'open', 'private', 'features', 'neighbourhood', 'bio' ), true ) ) : ?>
									<textarea name="<?php echo esc_attr( $key ); ?>" rows="5"><?php echo esc_textarea( $home[ $key ] ); ?></textarea>
								<?php else : ?>
									<input type="<?php echo 'email' === $key ? 'email' : 'text'; ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $home[ $key ] ); ?>" required>
								<?php endif; ?>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<fieldset>
				<legend>Property images</legend>
				<p class="description">Drag photos in the gallery editor to reorder them. The first is the cover. Edit image titles and alternative text in the <a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>">Media Library</a>. Each title becomes a room label.</p>
				<?php
				foreach ( array(
					'photos'   => 'Edit gallery',
					'portrait' => 'Choose agent portrait',
					'plan'     => 'Choose floor plan',
				) as $key => $label ) :
					$ids = (array) $home[ $key ];
					?>
					<div class="oh-media">
						<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
						<div class="oh-images" aria-live="polite">
						<?php foreach ( array_filter( $ids ) as $image ) : ?>
								<figure>
								<?php echo wp_get_attachment_image( $image, 'thumbnail' ); ?>
									<figcaption><?php echo esc_html( get_the_title( $image ) ); ?></figcaption>
								</figure>
							<?php endforeach; ?>
						</div>
						<button type="button" class="button oh-choose"><?php echo esc_html( $label ); ?></button>
						<?php if ( 'plan' === $key ) : ?>
							<button type="button" class="button-link oh-reset">Use original floor plan</button>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</fieldset>
			<p class="submit">
				<button class="button button-primary">Save changes</button>
				<button class="button" name="duplicate" value="1" formnovalidate>Duplicate as draft</button>
			</p>
			<p class="description">Duplication copies the saved listing and images. Each property has its own tour requests.</p>
		</form>
	</div>
	<?php
}
