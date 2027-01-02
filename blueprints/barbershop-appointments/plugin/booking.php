<?php
/**
 * Public appointment booking dialog.
 *
 * @package Playground\Barbershop
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;
?>
<dialog id="booking" aria-labelledby="book-title">
	<button class="close" type="button" aria-label="Close booking"><?php icon( 'close' ); ?></button>
	<h2 id="book-title">Book a Cut</h2>
	<p class="micro"><?php echo esc_html( $shop['name'] ); ?> · <?php echo esc_html( $city ); ?></p>
	<form id="appointment" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'ba_book' ) ); ?>">
		<div id="choose">
			<div class="pair">
				<label>Service
					<select name="service">
						<?php foreach ( $service_menu as $key => $service ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" data-minutes="<?php echo (int) $service['minutes']; ?>" data-price="<?php echo (int) $service['price']; ?>"><?php echo esc_html( $service['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Barber
					<select name="barber">
						<option value="any">First available</option>
						<?php foreach ( $shop['barbers'] as $key => $person ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $person['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<label class="addon">
				<input type="checkbox" name="beard" value="1">
				Add <?php echo esc_html( $beard['name'] ); ?>
				<span>+<?php echo (int) $beard['minutes']; ?> min · +$<?php echo (int) $beard['price']; ?></span>
			</label>
			<div class="total" aria-live="polite">
				<span><?php icon( 'clock' ); ?> <b id="duration"></b></span>
				<strong id="cost"></strong>
			</div>
			<div class="date-row">
				<label>Date <select name="day"></select></label>
				<small>Shop time<br><?php echo esc_html( 'America/Los_Angeles' === wp_timezone_string() ? 'Pacific time' : str_replace( '_', ' ', wp_timezone_string() ) ); ?></small>
			</div>
			<fieldset>
				<legend>Start time</legend>
				<div id="times"></div>
			</fieldset>
			<p id="selection" aria-live="polite"></p>
			<button class="cta" id="continue" type="button" disabled>Continue <?php icon( 'arrow' ); ?></button>
		</div>
		<fieldset id="contact" hidden disabled>
			<p class="summary"></p>
			<label>Full name<input name="name" autocomplete="name" maxlength="120" required></label>
			<label>Email<input name="email" type="email" autocomplete="email" maxlength="254" required></label>
			<label>Phone (optional)<input name="phone" type="tel" autocomplete="tel" maxlength="40"></label>
			<p class="notice">Playground demo. Use fictional details. Requests stay in this WordPress site. No emails or texts are sent.</p>
			<div class="actions">
				<button type="button" id="back">Back</button>
				<button type="submit" class="cta">Send request <?php icon( 'arrow' ); ?></button>
			</div>
		</fieldset>
		<p class="error" role="alert"></p>
	</form>
	<div id="receipt" tabindex="-1" hidden>
		<p class="summary"></p>
		<p class="message"></p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=ba-appointments' ) ); ?>">Review appointments in WordPress <?php icon( 'up' ); ?></a></p>
		<?php endif; ?>
		<button class="close cta" type="button">Done <?php icon( 'check' ); ?></button>
	</div>
</dialog>
