<?php
/**
 * Estimate request form and service area.
 *
 * @package Playground\Contractor
 */

namespace Playground\Contractor;

defined( 'ABSPATH' ) || exit;
?>
<section id="estimate" class="section">
	<div class="coverage">
		<h2>Request an Estimate</h2>
		<p>Tell us what you have in mind. We’ll review your brief and arrange a site visit before we quote a price.</p>
		<h3>Service area</h3>
		<p><?php echo esc_html( $company['area'] ); ?></p>
		<details id="zip-list">
			<summary>ZIP codes we serve</summary>
			<p><?php echo esc_html( implode( ', ', $company['zips'] ) ); ?></p>
		</details>
		<a href="mailto:<?php echo esc_attr( $company['email'] ); ?>"><?php echo esc_html( $company['email'] ); ?></a>
		<?php if ( $tel ) : ?>
			<a href="<?php echo esc_url( $tel ); ?>"><?php echo esc_html( $company['phone'] ); ?></a>
		<?php endif; ?>
	</div>
	<form id="estimate-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'oak_estimate' ) ); ?>">
		<input type="hidden" name="ticket">
		<input type="hidden" name="project">
		<div id="match" hidden>
			<img width="104" height="76" alt="">
			<div><span>Similar project</span><strong></strong><a href="#projects">View project</a></div>
		</div>
		<fieldset id="location">
			<legend>What are you planning?</legend>
			<label>Service
				<select name="service" required>
					<?php foreach ( SERVICES as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $first_id ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label id="roof" hidden>Roof work
				<select name="roof_job" disabled required>
					<option value="">Choose repair or replacement</option>
					<?php foreach ( ROOF as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>Project ZIP code
				<input name="zip" autocomplete="postal-code" type="text" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" placeholder="e.g. <?php echo esc_attr( $company['zips'][0] ); ?>" required>
			</label>
			<button class="cta" id="check-area" type="submit">Check ZIP code <?php icon( 'arrow' ); ?></button>
		</fieldset>
		<fieldset id="details" disabled hidden>
			<legend>Project details</legend>
			<div class="summary"><strong></strong><button type="button" class="link" id="edit">Change</button></div>
			<label>What would you like done?
				<textarea name="scope" rows="4" maxlength="1500" placeholder="What needs work? Describe the space and what you want to change." required></textarea>
			</label>
			<label>When would you like to start?
				<select name="timing" required>
					<option value="">Choose a timeline</option>
					<?php foreach ( TIMING as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>Your name<input name="name" autocomplete="name" maxlength="100" required></label>
			<label>Preferred contact
				<select name="method"><option value="email">Email</option><option value="phone">Phone call</option></select>
			</label>
			<label><span id="contact-label">Email address</span><input type="email" name="contact" maxlength="254" autocomplete="email" required></label>
			<small>Playground demo. Use fictional details. Requests stay in WordPress. No messages are sent.</small>
			<button class="cta" id="send" type="submit">Send request <?php icon( 'up' ); ?></button>
		</fieldset>
		<p id="estimate-error" role="alert"></p>
		<button class="link" id="restart" type="button" hidden>Use these details for a new request <?php icon( 'arrow' ); ?></button>
	</form>
	<div id="receipt" tabindex="-1" hidden>
		<?php icon( 'check' ); ?>
		<h3>Request received</h3>
		<p id="reference"></p>
		<p>Your brief is in the contractor’s inbox for review. Pricing follows a site visit.</p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<p><a class="link" href="<?php echo esc_url( admin_url( 'admin.php?page=oak-estimates' ) ); ?>">View requests in WordPress <?php icon( 'up' ); ?></a></p>
		<?php endif; ?>
		<button class="link" id="again" type="button">Start another request <?php icon( 'arrow' ); ?></button>
	</div>
</section>
