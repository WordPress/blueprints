<?php
/**
 * Trainer profile, prices and publishing instructions.
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

const PROFILE_FIELDS = array(
	'name'    => 'Trainer name',
	'city'    => 'City and state',
	'intro'   => 'Introduction',
	'email'   => 'Public email address',
	'phone'   => 'Phone number',
	'address' => 'Training location',
);

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'pt-sessions', 'Trainer Profile', 'Trainer Profile', 'manage_options', 'pt-profile', __NAMESPACE__ . '\profile_page' );
	},
	30
);

add_action(
	'admin_post_pt_profile',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You cannot edit this profile.', '', 403 );
		}
		check_admin_referer( 'pt_profile' );
		$profile = array();
		foreach ( PROFILE_FIELDS as $key => $label ) {
			$value = sanitize_text_field( field( $key ) );
			if ( 'phone' === $key && '' === phone_uri( $value ) ) {
				wp_die(
					'Enter a phone number with 7 to 15 digits. For international numbers, start with + and a country code.',
					'',
					array(
						'response'  => 400,
						'back_link' => true,
					)
				);
			}
			if ( '' === $value || ( 'email' === $key && ! is_email( $value ) ) ) {
				wp_die(
					esc_html( "Check the field “$label”." ),
					'',
					array(
						'response'  => 400,
						'back_link' => true,
					)
				);
			}
			$profile[ $key ] = $value;
		}
		$classes = types();
		foreach ( $classes as $id => $class ) {
			$price = field( 'price_' . $id );
			$level = sanitize_text_field( field( 'level_' . $id ) );
			if ( ! preg_match( '/^\d{1,4}$/', $price ) || '' === $level ) {
				wp_die( 'Enter a whole-dollar price and an experience level for each class.', '', 400 );
			}
			$classes[ $id ]['price'] = (int) $price;
			$classes[ $id ]['level'] = $level;
		}
		update_option( 'pt_types', $classes );
		update_option( 'pt_profile', $profile );
		wp_safe_redirect( admin_url( 'admin.php?page=pt-profile&saved=1' ) );
		exit;
	}
);

/**
 * Render the trainer profile and pricing form.
 */
function profile_page() {
	$profile = get_option( 'pt_profile' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. The profile update verifies its own nonce.
	$saved = isset( $_GET['saved'] );
	?>
	<div class="wrap">
		<h1>Trainer Profile</h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success"><p>Profile saved.</p></div>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Visit the studio</a></p>
		<h2>Photos</h2>
		<p><a href="<?php echo esc_url( get_edit_post_link( get_option( 'pt_page' ) ) ); ?>">Edit the home page</a> and replace its featured image to change the portrait.</p>
		<p><a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">Post a class photo</a>. Use the post title as a caption. Add a featured image with alt text, then pick a class category and publish.</p>
		<p>Use photos only with permission. The gallery shows the six most recent class photos. Each photo leads to the next available session of that type.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pt_profile">
			<?php wp_nonce_field( 'pt_profile' ); ?>
			<h2>About the trainer</h2>
			<?php foreach ( PROFILE_FIELDS as $key => $label ) : ?>
				<p><label><?php echo esc_html( $label ); ?><br>
				<?php if ( 'intro' === $key ) : ?>
					<textarea name="intro" rows="3" class="regular-text" required><?php echo esc_textarea( $profile[ $key ] ); ?></textarea>
				<?php else : ?>
					<input type="<?php echo 'email' === $key ? 'email' : 'text'; ?>" class="regular-text" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $profile[ $key ] ); ?>" required>
				<?php endif; ?>
				</label></p>
			<?php endforeach; ?>
			<h2>Class prices and levels</h2>
			<?php foreach ( types() as $id => $type ) : ?>
				<p><strong><?php echo esc_html( $type['name'] ); ?></strong><br>
					<label>Price ($) <input type="number" min="0" max="9999" class="small-text" name="price_<?php echo esc_attr( $id ); ?>" value="<?php echo (int) $type['price']; ?>" required></label>
					<label>Experience <input name="level_<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $type['level'] ); ?>" required></label>
				</p>
			<?php endforeach; ?>
			<?php submit_button( 'Save profile' ); ?>
		</form>
	</div>
	<?php
}
