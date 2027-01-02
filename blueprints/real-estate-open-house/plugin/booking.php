<?php
/**
 * Tour request form for a property listing.
 *
 * @package RealEstateOpenHouse
 */

namespace Playground\OpenHouse;

defined( 'ABSPATH' ) || exit;

$schedule = array();
foreach ( $times as $tour_type => $starts ) {
	foreach ( $starts as $start ) {
		$date = new \DateTimeImmutable( $start, wp_timezone() );
		$schedule[ $tour_type ][ $date->format( 'l, F j, Y' ) ][ $start ] = $date->format( 'g:i A' );
	}
}
?>
<dialog id="booking" aria-labelledby="book-title">
	<button type="button" class="round close" aria-label="Close tour form"><?php icon( 'close' ); ?></button>
	<h2 id="book-title">Request a Tour</h2>
	<p class="label"><?php the_title(); ?> · <?php echo esc_html( $home['ref'] ); ?></p>
	<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" data-schedule="<?php echo esc_attr( wp_json_encode( $schedule ) ); ?>">
		<input type="hidden" name="action" value="oh_tour">
		<input type="hidden" name="page_id" value="<?php echo (int) $page_id; ?>">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'oh_tour_' . $page_id ) ); ?>">
		<fieldset class="types">
			<legend>Visit type</legend>
			<?php
			foreach ( array(
				'open'    => 'Open house',
				'private' => 'Private showing',
			) as $tour_type => $label ) :
				?>
				<label>
					<input type="radio" name="type" value="<?php echo esc_attr( $tour_type ); ?>" <?php checked( array_key_first( $schedule ), $tour_type ); ?> <?php disabled( empty( $times[ $tour_type ] ) ); ?>>
					<span><?php echo esc_html( $label ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<label>Date<select name="date" required></select></label>
		<fieldset class="hours">
			<legend>Time <small>(<?php echo esc_html( wp_timezone_string() ); ?>)</small></legend>
			<div></div>
		</fieldset>
		<div class="pair">
			<label>Full name<input autocomplete="name" name="name" maxlength="120" required></label>
			<label>Email<input type="email" autocomplete="email" name="email" maxlength="254" required></label>
		</div>
		<details>
			<summary>Add a phone number or message</summary>
			<label>Phone <small>(optional)</small><input type="tel" autocomplete="tel" name="phone" maxlength="40"></label>
			<label>Message <small>(optional)</small><textarea name="message" rows="2" maxlength="2000"></textarea></label>
		</details>
		<p class="demo">Playground demo. Use fictional details. Requests stay in this WordPress site and no emails are sent.</p>
		<p class="error" role="alert"></p>
		<button class="primary" type="submit">Send request <?php icon( 'arrow' ); ?></button>
	</form>
	<div class="receipt" tabindex="-1" hidden>
		<p class="chosen"></p>
		<p class="response"></p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=oh-tours' ) ); ?>">Review tour requests in WordPress <?php icon( 'diagonal' ); ?></a></p>
		<?php endif; ?>
		<button class="primary close" type="button">Done</button>
	</div>
</dialog>
