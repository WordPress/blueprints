<?php
/**
 * Quote calculator and first-visit booking page.
 *
 * @package Playground\Cleaning
 */

namespace Playground\Cleaning;

defined( 'ABSPATH' ) || exit;

/**
 * Render a decorative SVG icon.
 *
 * @param string $name Icon identifier.
 */
function icon( string $name ) {
	static $icons = array(
		'pin'      => 'M19 10C19 15 12 22 12 22S5 15 5 10a7 7 0 1 1 14 0ZM15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
		'arrow'    => 'M3 12h18m-7-7 7 7-7 7',
		'up'       => 'M5 19 19 5M6 5h13v13',
		'down'     => 'M5 9l7 7 7-7',
		'plus'     => 'M5 12h14M12 5v14',
		'minus'    => 'M5 12h14',
		'bed'      => 'M2 19v-5q0-2 2-2h16q2 0 2 2v5M2 17h20M4 12V7q0-2 2-2h12q2 0 2 2v5m-13 0V9h4v3m2 0V9h4v3',
		'bath'     => 'M2 11h20m-1 0-1 5q-.5 3-4 3H8q-3 0-4-3l-1-5m2 0V5a2 2 0 0 1 4 0M7 7a2 2 0 0 1 4 0H7Zm0 12-1 2m11-2 1 2',
		'clock'    => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM12 6v6l4 2',
		'check'    => 'M4 12l5 5L20 6',
		'calendar' => 'M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2ZM3 10h18M8 3v4m8-4v4M8 15h1m3 0h1',
		'standard' => 'M10 3c0 6 3 9 8 9-5 0-8 3-8 9 0-6-3-9-8-9 5 0 8-3 8-9ZM19 2v6m-3-3h6m-2 11v4m-2-2h4',
		'deep'     => 'M6 21h10l-1-8-4-3V7H8v3l-2 3Zm2-14V3h9v3l-6 1m3 0 3 3M6 15h9m4-11h2m-2 3 2 1',
		'move-out' => 'M3 7l9-5 9 5v10l-9 5-9-5Zm0 0 9 5 9-5m-9 5v10M7.5 4.5l9 5v4',
		'menu'     => 'M3 6h18M3 12h18M3 18h18',
	);
	printf( '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="%s"/></svg>', esc_attr( $icons[ $name ] ) );
}

/**
 * Render the Sundrop wordmark.
 */
function logo() {
	?>
	<a class="brand" href="#top" aria-label="Sundrop House Cleaning home">
		<svg aria-hidden="true" viewBox="0 0 56 56">
			<g stroke="#ffb608" stroke-width="5.5" stroke-linecap="round">
				<path d="M28 4v7m0 34v7M4 28h7m34 0h7M16 7l3.5 6m17 30 3.5 6M7 16l6 3.5m30 17 6 3.5M7 40l6-3.5m30-17 6-3.5M16 49l3.5-6m17-30L40 7"/>
				<circle cx="28" cy="28" r="13" fill="#ffb608"/>
			</g>
			<path d="M23 23v3m10-3v3m-12 5q7 9 14 0" fill="none" stroke="#132f64" stroke-width="2.7" stroke-linecap="round"/>
		</svg>
		<span>Sundrop<small>House Cleaning</small></span>
	</a>
	<?php
}

$rates    = settings();
$services = array(
	'standard' => array( 'Standard', 'We dust furniture, vacuum and mop floors, wipe kitchen surfaces, and clean the sinks, toilets and showers.' ),
	'deep'     => array( 'Deep', 'Everything in a standard clean, plus baseboards, door frames, cabinet fronts and extra attention to bathroom tile.' ),
	'move-out' => array( 'Move-out', 'A deep clean for an empty home, including the insides of closets, drawers and cabinets. Available as a one-time visit.' ),
);
$rooms    = array(
	'bedroom' => array( 'Bedroom', 'Dust furniture and vacuum floors.', 'Wipe baseboards and door frames.', 'Clean inside empty closets.' ),
	'bath'    => array( 'Bathroom', 'Clean the tub, toilet, sink and mirror.', 'Scrub the tile and wipe baseboards.', 'Wipe inside vanity drawers.' ),
	'kitchen' => array( 'Kitchen', 'Wipe counters, sink and stovetop.', 'Wash cabinet fronts and trim.', 'Clean inside empty cabinets.' ),
	'living'  => array( 'Living room', 'Dust surfaces and clean floors.', 'Wipe switches, trim and baseboards.', 'Wipe inside empty built-ins.' ),
);
the_post();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body id="top">
<?php wp_body_open(); ?>
<a class="skip" href="#estimate">Skip to calculator</a>
<header class="wrap mast">
	<?php logo(); ?>
	<nav aria-label="Main" id="nav">
		<a href="#estimate">Get a quote</a>
		<a href="#services">Services &amp; pricing</a>
		<a href="#area">Service area</a>
	</nav>
	<a class="location" href="#area"><?php icon( 'pin' ); ?> Austin, TX</a>
	<button class="btn" type="button" id="book">Book a clean <?php icon( 'up' ); ?></button>
	<button type="button" id="menu" aria-label="Menu" aria-expanded="false" aria-controls="nav"><?php icon( 'menu' ); ?></button>
</header>
<main>
	<noscript>Turn on JavaScript to calculate a price and request a visit.</noscript>
	<form id="quote" method="post">
		<section class="hero" aria-labelledby="heading">
			<div class="wrap layout">
				<div class="calculator" id="estimate">
					<h1 id="heading">Price your clean.</h1>
					<p class="intro">Get an instant estimate for your Austin home.</p>
					<fieldset class="choices types">
						<legend>Type of cleaning</legend>
						<div class="options">
							<?php foreach ( $services as $key => $service ) : ?>
								<label>
									<input type="radio" name="service" value="<?php echo esc_attr( $key ); ?>" <?php checked( 'standard', $key ); ?>>
									<span><?php icon( $key ); ?><?php echo esc_html( $service[0] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
					<div class="rooms">
						<?php
						foreach ( array(
							'bedrooms'  => array( 'Bedrooms', 'bed', 5 ),
							'bathrooms' => array( 'Bathrooms', 'bath', 4 ),
						) as $key => $room ) :
							?>
							<div>
								<label for="<?php echo esc_attr( $key ); ?>"><?php icon( $room[1] ); ?><?php echo esc_html( $room[0] ); ?></label>
								<div class="stepper">
									<button type="button" aria-label="Remove one <?php echo esc_attr( rtrim( $key, 's' ) ); ?>" data-adjust="<?php echo esc_attr( $key ); ?>" data-step="-1" disabled><?php icon( 'minus' ); ?></button>
									<input type="number" readonly name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" min="1" max="<?php echo (int) $room[2]; ?>" value="1">
									<button type="button" aria-label="Add one <?php echo esc_attr( rtrim( $key, 's' ) ); ?>" data-adjust="<?php echo esc_attr( $key ); ?>" data-step="1"><?php icon( 'plus' ); ?></button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<fieldset class="choices frequency">
						<legend>How often?</legend>
						<div class="options">
							<?php foreach ( FREQUENCIES as $key => $label ) : ?>
								<label>
									<input type="radio" name="frequency" value="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $label ); ?>" <?php checked( 'once', $key ); ?>>
									<span><?php echo esc_html( $label ); ?>
										<?php if ( $rates['discounts'][ $key ] ) : ?>
											<small>Save <?php echo (int) $rates['discounts'][ $key ]; ?>%</small>
										<?php endif; ?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
						<p id="once-note" hidden>Move-out cleaning is a one-time visit.</p>
					</fieldset>
					<details id="extras">
						<summary><?php icon( 'plus' ); ?><span>Add extras</span><span id="extra-count"></span></summary>
						<div class="addons">
							<?php foreach ( $rates['extras'] as $key => $extra ) : ?>
								<label>
									<input type="checkbox" name="extras[]" value="<?php echo esc_attr( $key ); ?>">
									<?php echo esc_html( $extra['name'] ); ?>
									<b>+$<?php echo (int) $extra['price']; ?></b>
								</label>
							<?php endforeach; ?>
							<p>Each extra adds 30 minutes.</p>
						</div>
					</details>
				</div>
				<figure class="model">
					<div class="miniature">
						<img src="<?php echo esc_url( plugins_url( 'images/home.webp', __FILE__ ) ); ?>" alt="Cutaway of a home with a bedroom, bathroom, kitchen and living room" width="1254" height="1254" fetchpriority="high">
						<?php foreach ( $rooms as $key => $room ) : ?>
							<button type="button" class="spot <?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $room[0] . ' cleaning' ); ?>" aria-expanded="false" aria-controls="room-<?php echo esc_attr( $key ); ?>"><?php icon( 'plus' ); ?></button>
						<?php endforeach; ?>
					</div>
					<figcaption>
						<span id="hint">Select a room to see what’s included.</span>
						<?php foreach ( $rooms as $key => $room ) : ?>
							<span class="task" id="room-<?php echo esc_attr( $key ); ?>" hidden>
								<strong><?php echo esc_html( $room[0] ); ?></strong>
								<?php foreach ( array_slice( $room, 1 ) as $index => $task ) : ?>
									<span data-level="<?php echo (int) $index; ?>"><?php echo esc_html( $task ); ?></span>
								<?php endforeach; ?>
							</span>
						<?php endforeach; ?>
					</figcaption>
				</figure>
			</div>
		</section>
		<section class="summary" aria-label="Estimate">
			<div class="wrap result">
				<div class="money" aria-live="polite" aria-atomic="true">
					<span>Estimated price</span>
					<strong id="total">$<?php echo (int) $rates['services']['standard']['price']; ?></strong>
					<span>per visit</span>
				</div>
				<div class="length"><?php icon( 'clock' ); ?><span id="duration">2 hours</span></div>
				<button type="button" id="details" aria-expanded="false" aria-controls="lines">Price breakdown <?php icon( 'down' ); ?></button>
				<button type="button" class="btn yellow" id="choose" aria-controls="booking" aria-expanded="false">Choose a time <?php icon( 'arrow' ); ?></button>
			</div>
			<div class="wrap" id="lines" hidden><dl></dl><p>Recurring savings apply to the base rate only. We round to the nearest dollar.</p></div>
		</section>
		<section class="booking" id="booking" aria-labelledby="schedule" hidden>
			<div class="wrap">
				<h2 id="schedule" tabindex="-1">Reserve your visit</h2>
				<p id="selection"></p>
				<a href="#estimate">Edit your estimate</a>
				<fieldset id="fields" disabled>
					<legend class="sr">Visit and contact information</legend>
					<div class="columns">
						<div>
							<label>Austin ZIP code
								<select name="zip" required>
									<option value="">Choose your ZIP</option>
									<?php foreach ( $rates['zips'] as $zip ) : ?>
										<option><?php echo esc_html( $zip ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label>Visit date<select name="day" required></select></label>
							<label>Start time (Austin time)<select name="time" required></select></label>
							<p id="openings" role="status"></p>
							<button type="button" class="link" id="retry" hidden>Refresh availability</button>
						</div>
						<div>
							<label>Street address and unit<input name="address" autocomplete="street-address" maxlength="200" required></label>
							<label>Full name<input name="name" autocomplete="name" maxlength="120" required></label>
							<label>Email address<input name="email" type="email" autocomplete="email" maxlength="254" required></label>
						</div>
					</div>
					<p id="terms">We’ll hold this time for our team to confirm. No payment is due today.</p>
					<p class="demo">Demo only. Use sample contact details. No email will be sent.</p>
					<p id="error" role="alert"></p>
					<button class="btn" id="request" type="submit">Request this clean <?php icon( 'arrow' ); ?></button>
				</fieldset>
			</div>
		</section>
	</form>
	<section class="wrap receipt" id="receipt" aria-labelledby="held" hidden>
		<h2 id="held" tabindex="-1">Your time is on hold.</h2>
		<p id="confirmation"></p>
		<p id="record"></p>
		<p>The cleaning team still needs to confirm this visit. This demo sends no email.</p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=sd-bookings' ) ); ?>">Review requests in WordPress</a>
		<?php endif; ?>
		<a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Start a new quote <?php icon( 'arrow' ); ?></a>
	</section>
	<section class="wrap services" id="services" aria-labelledby="pricing">
		<img src="<?php echo esc_url( plugins_url( 'images/sundrop.webp', __FILE__ ) ); ?>" alt="A cleaner in yellow gloves wipes a kitchen counter with a blue cloth." loading="lazy" width="1448" height="1086">
		<div>
			<h2 id="pricing">Services &amp; pricing</h2>
			<p>Base prices cover one bedroom and one bathroom. Each additional bedroom costs $<?php echo (int) $rates['bedroom']; ?> and each additional bathroom costs $<?php echo (int) $rates['bathroom']; ?>. Allow 30 minutes for each extra room.</p>
			<?php foreach ( $rates['services'] as $key => $service ) : ?>
				<details <?php echo 'standard' === $key ? 'open' : ''; ?>>
					<summary><?php echo esc_html( $service['name'] ); ?><span>From $<?php echo (int) $service['price']; ?></span><?php icon( 'plus' ); ?></summary>
					<p><?php echo esc_html( $services[ $key ][1] ); ?></p>
					<button type="button" class="link" data-service="<?php echo esc_attr( $key ); ?>">Select <?php echo esc_html( strtolower( $service['name'] ) ); ?> <?php icon( 'arrow' ); ?></button>
				</details>
			<?php endforeach; ?>
		</div>
	</section>
</main>
<footer id="area">
	<div class="wrap">
		<?php logo(); ?>
		<div><h3>Serving Austin, TX</h3><p>Monday–Saturday, 8 AM to 6 PM</p><p>ZIP codes served: <?php echo esc_html( implode( ', ', $rates['zips'] ) ); ?></p></div>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=sd-bookings' ) ); ?>">Manage cleanings <?php icon( 'up' ); ?></a>
		<?php else : ?>
			<a href="#estimate">Get a quote <?php icon( 'up' ); ?></a>
		<?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
