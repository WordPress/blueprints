<?php
/**
 * Public contact, booking and review forms.
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

/**
 * Render the shared name and email fields.
 *
 * @param bool $public_name Whether the name may appear in a public review.
 */
function identity( bool $public_name = false ) {
	?>
	<div class="pair">
		<label><?php echo $public_name ? 'Display name' : 'Your name'; ?><input type="text" name="name" autocomplete="name" required maxlength="100"></label>
		<label>Email<input type="email" name="email" autocomplete="email" required maxlength="254"></label>
	</div>
	<?php
}

/**
 * Render the dialog close button.
 */
function close_button() {
	?>
	<button type="button" class="close round" aria-label="Close"><?php icon( 'close' ); ?></button>
	<?php
}
?>
<section id="contact" class="section">
	<div class="wrap">
		<div>
			<h2>Ask the Trainer</h2>
			<p>Unsure which class to pick? Tell me what you’d like to work on.</p>
			<address>
				<a href="mailto:<?php echo esc_attr( $profile['email'] ); ?>"><?php icon( 'mail' ); ?><?php echo esc_html( $profile['email'] ); ?></a>
				<?php if ( $phone ) : ?>
					<a href="<?php echo esc_url( $phone ); ?>"><?php icon( 'phone' ); ?><?php echo esc_html( $profile['phone'] ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( $pt_map ); ?>" target="_blank" rel="noopener noreferrer"><?php icon( 'pin' ); ?><?php echo esc_html( $profile['address'] ); ?></a>
			</address>
		</div>
		<form id="contact-form" method="post">
			<?php identity(); ?>
			<label>Message<textarea rows="4" name="message" maxlength="1500" required></textarea></label>
			<small>Use fictional details. Messages stay in this Playground.</small>
			<button class="pill" type="submit">Send message <?php icon( 'up' ); ?></button>
			<p class="response" role="status"></p>
		</form>
	</div>
</section>
<dialog id="lightbox" aria-label="Session photos">
	<?php close_button(); ?>
	<img alt="">
	<div class="photo-controls">
		<button class="round prev" type="button" aria-label="Previous photo"><?php icon( 'arrow' ); ?></button>
		<div aria-live="polite">
			<h3></h3>
			<p></p>
		</div>
		<button class="round next" type="button" aria-label="Next photo"><?php icon( 'arrow' ); ?></button>
	</div>
	<button type="button" class="pill"><span></span><?php icon( 'up' ); ?></button>
</dialog>
<dialog id="booking" aria-labelledby="book-title">
	<?php close_button(); ?>
	<h2 id="book-title">Book a Session</h2>
	<div class="summary">
		<h3></h3>
		<p class="timing"></p>
		<p class="terms"></p>
		<p><?php echo esc_html( $profile['address'] ); ?></p>
	</div>
	<form id="booking-form" method="post">
		<input type="hidden" name="session_id">
		<input type="hidden" name="waitlist">
		<?php identity(); ?>
		<small id="policy"></small>
		<small>Playground demo. Use fictional details. No email will be sent.</small>
		<button type="submit" class="pill"><span></span><?php icon( 'arrow' ); ?></button>
		<p class="response" role="alert"></p>
	</form>
	<div id="booking-result" hidden tabindex="-1">
		<p role="status"></p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pt-bookings' ) ); ?>">Review bookings in WordPress <?php icon( 'up' ); ?></a>
		<?php endif; ?>
		<button type="button" class="pill close">Done</button>
	</div>
	<a href="#schedule" class="secondary" id="other-times">View all sessions</a>
</dialog>
<?php if ( $past ) : ?>
	<dialog id="review-dialog" aria-labelledby="review-title">
		<?php close_button(); ?>
		<h2 id="review-title">Write a review</h2>
		<form id="review-form" method="post">
			<label>Completed class (<?php echo esc_html( $zone ); ?>)
				<select name="session_id" required>
					<option value="">Choose your class</option>
					<?php foreach ( $past as $session ) : ?>
						<option value="<?php echo (int) $session['id']; ?>"><?php echo esc_html( types()[ $session['type'] ]['name'] . ' · ' . ( new \DateTimeImmutable( $session['start'], wp_timezone() ) )->format( 'M j, Y, g:i A' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php identity( true ); ?>
			<label>Rating
				<select name="rating" required>
					<option value="">Rate your experience</option>
					<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
						<option value="<?php echo (int) $i; ?>"><?php echo 1 === $i ? '1 star' : (int) $i . ' stars'; ?></option>
					<?php endfor; ?>
				</select>
			</label>
			<label>Your review<textarea name="comment" rows="3" maxlength="500" required></textarea></label>
			<label class="consent"><input type="checkbox" name="consent" value="1" required>I agree to publish my display name, class, rating and comment if approved.</label>
			<small>Use sample details. Your email stays private.</small>
			<button type="submit" class="pill">Submit review <?php icon( 'arrow' ); ?></button>
			<p class="response" role="status"></p>
		</form>
	</dialog>
<?php endif; ?>
