<?php
/**
 * Public barbershop and booking dialogs.
 *
 * @package Playground\Barbershop
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;

the_post();
$shop         = shop();
$service_menu = $shop['services'];
$beard        = $service_menu['beard'];
$phone        = phone_uri( $shop['phone'] );
$directions   = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $shop['address'] );
$location     = explode( ',', $shop['address'] );
$city         = count( $location ) > 1 ? trim( $location[1] ) : $shop['address'];

/**
 * Render a decorative SVG icon.
 *
 * @param string $name Icon key.
 */
function icon( string $name ) {
	static $icons = array(
		'arrow'  => 'M3 12h18m-7-7 7 7-7 7',
		'up'     => 'M5 19 19 5M6 5h13v13',
		'top'    => 'M12 21V3M5 10l7-7 7 7',
		'down'   => 'M12 3v18m-7-7 7 7 7-7',
		'close'  => 'M5 5l14 14M5 19 19 5',
		'menu'   => 'M2 6h20M2 12h20M2 18h20',
		'expand' => 'M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6',
		'phone'  => 'M5 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4q0 2-2 2C11 21 3 13 3 5q0-2 2-2Z',
		'clock'  => 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM12 7v5l3 2',
		'pin'    => 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
		'check'  => 'M4 13l5 5L20 6',
	);
	printf( '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="%s"/></svg>', esc_attr( $icons[ $name ] ) );
}

/**
 * Render the shop logo and link to the top of the page.
 *
 * @param string $name Shop name.
 */
function brand( string $name ) {
	?>
	<a class="brand" href="#top">
		<svg viewBox="0 0 32 52" aria-hidden="true" fill="currentColor">
			<path d="M7 8a9 9 0 0 1 18 0ZM7 44h18a9 9 0 0 1-18 0ZM4 10h24v3H4zm0 29h24v3H4z"/>
			<path d="M7 15h18v22H7z" fill="#fcf5e6"/>
			<path d="m7 22 8-7h9L7 30zm0 12 18-15v8L13 37H7zm11 3 7-6v6z" fill="#ff613b"/>
		</svg>
		<span><?php echo esc_html( $name ); ?><small>Barbershop</small></span>
	</a>
	<?php
}

/**
 * Find the first time any barber can fit the service.
 *
 * @param int $minutes Required service duration.
 * @return string Local date and time label or a notice when no slots are open.
 */
function next_opening( int $minutes ): string {
	foreach ( calendar() as $day ) {
		$first = '';
		foreach ( $day['slots'] as $slots ) {
			foreach ( $slots as $start => $free ) {
				if ( $free >= $minutes && ( ! $first || $start < $first ) ) {
					$first = $start;
					break;
				}
			}
		}
		if ( $first ) {
			return $day['label'] . ' · ' . ( new \DateTimeImmutable( $first, wp_timezone() ) )->format( 'g:i A' );
		}
	}
	return 'No openings in the next 14 days';
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body id="top" class="barbershop">
<?php wp_body_open(); ?>
<a class="skip" href="#cuts">Skip to cuts and prices</a>
<header class="mast">
	<?php brand( $shop['name'] ); ?>
	<nav aria-label="Main" id="navigation">
		<a href="#cuts">Cuts &amp; prices</a>
		<a href="#barbers">Our barbers</a>
		<a href="#reviews">Reviews</a>
		<a href="#visit">Visit us</a>
	</nav>
	<?php if ( $phone ) : ?>
		<a class="phone" href="<?php echo esc_attr( $phone ); ?>"><?php icon( 'phone' ); ?><?php echo esc_html( $shop['phone'] ); ?></a>
	<?php endif; ?>
	<button type="button" class="toggle" aria-expanded="false" aria-controls="navigation" aria-label="Menu"><?php icon( 'menu' ); ?></button>
</header>
<main>
	<section class="hero" aria-labelledby="headline">
		<?php
		echo wp_get_attachment_image(
			$shop['hero'],
			'full',
			false,
			array(
				'class'         => 'hero-image',
				'fetchpriority' => 'high',
				'loading'       => 'eager',
			)
		);
		?>
		<div class="intro">
			<h1 id="headline">Find your <span>cut.</span><br>Pick your <span>barber.</span></h1>
			<div class="actions">
				<button class="cta" type="button" data-book>Book a Cut <?php icon( 'arrow' ); ?></button>
				<a href="#cuts">View prices <?php icon( 'down' ); ?></a>
			</div>
		</div>
		<a href="#visit" class="stamp" aria-label="Walk-ins welcome. See hours and directions">
			<svg aria-hidden="true" viewBox="0 0 120 120">
				<defs>
					<path id="top-arc" d="M21 60a39 39 0 0 1 78 0"/>
					<path id="bottom-arc" d="M11 60a49 49 0 0 0 98 0"/>
				</defs>
				<circle cx="60" cy="60" r="57" fill="currentColor"/>
				<circle cx="60" cy="60" r="53" fill="none" stroke="#181813" stroke-width="1.3"/>
				<text><textPath href="#top-arc" startOffset="50%">WALK-INS</textPath></text>
				<text><textPath href="#bottom-arc" startOffset="50%">WELCOME</textPath></text>
				<path d="m15 50 2 6 6 1-5 4 1 6-5-3-5 3 1-6-4-4 6-1zm91 0 2 6 6 1-5 4 1 6-5-3-5 3 1-6-4-4 6-1z" fill="#181813"/>
				<g stroke="#181813" stroke-width="3" fill="none">
					<circle cx="46" cy="77" r="7"/><circle cx="74" cy="77" r="7"/>
					<path d="m51 72 22-27m-4 27L47 45"/>
				</g>
				<path d="M55 56 39 34q-3 12 14 25l11 9 2-3zM65 56 81 34q3 12-14 25L56 68l-2-3z" fill="#181813"/>
				<circle cx="60" cy="61" r="1.8" fill="currentColor"/>
			</svg>
		</a>
	</section>
	<div class="shop-strip">
		<a href="#visit" class="location">
			<?php icon( 'pin' ); ?>
			<span><?php echo esc_html( $city ); ?></span>
			<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="m12 0 3 8 9 1-7 6 2 9-7-5-7 5 2-9-7-6 9-1z"/></svg>
			<span>Established 2012</span>
		</a>
		<button class="opening" type="button" data-book>
			<span>Next <?php echo esc_html( $service_menu['classic']['name'] ); ?></span>
			<span id="next-slot"><?php echo esc_html( next_opening( $service_menu['classic']['minutes'] ) ); ?></span>
			<?php icon( 'up' ); ?>
		</button>
	</div>
	<section id="cuts" class="section">
		<div class="heading"><h2>Cuts &amp; prices</h2></div>
		<div class="cuts">
			<?php
			foreach ( $service_menu as $service_id => $service ) :
				if ( ! isset( $service['photo'] ) ) {
					continue;
				}
				$credit = $shop['barbers'][ $service['barber'] ]['name'];
				?>
				<article>
					<button class="cut-photo" type="button" data-preview="<?php echo esc_attr( $service_id ); ?>" aria-label="Enlarge <?php echo esc_attr( $service['name'] ); ?> photo">
						<?php
						echo wp_get_attachment_image(
							$service['photo'],
							'full',
							false,
							array(
								'loading' => 'eager',
								'sizes'   => '(max-width: 820px) 45vw, 22vw',
							)
						);
						?>
						<?php icon( 'expand' ); ?>
					</button>
					<div class="price-row"><h3><?php echo esc_html( $service['name'] ); ?></h3><span class="price">$<?php echo (int) $service['price']; ?></span></div>
					<div class="row">
						<span class="byline"><?php echo (int) $service['minutes']; ?> min · <?php echo esc_html( $credit ); ?></span>
						<button class="book-link" type="button" data-book data-service="<?php echo esc_attr( $service_id ); ?>" data-barber="<?php echo esc_attr( $service['barber'] ); ?>" aria-label="Book <?php echo esc_attr( $service['name'] . ' with ' . $credit ); ?>">Book <?php icon( 'up' ); ?></button>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<div class="beard-row">
			<h3><?php echo esc_html( $beard['name'] ); ?></h3>
			<span>Book on its own or add to any cut.</span>
			<strong><?php echo (int) $beard['minutes']; ?> min · $<?php echo (int) $beard['price']; ?></strong>
			<button class="book-link" type="button" data-book data-service="beard" aria-label="Book <?php echo esc_attr( $beard['name'] ); ?>">Book <?php icon( 'up' ); ?></button>
		</div>
	</section>

	<section id="barbers" class="section dark">
		<div class="heading"><h2>Our barbers</h2><button class="link" data-book type="button">First available <?php icon( 'up' ); ?></button></div>
		<div class="crew">
			<?php foreach ( $shop['barbers'] as $barber_id => $person ) : ?>
				<article>
					<?php echo wp_get_attachment_image( $person['photo'], 'full' ); ?>
					<div>
						<h3><?php echo esc_html( $person['name'] ); ?></h3>
						<p><?php echo esc_html( $person['bio'] ); ?></p>
						<button class="book-link" type="button" data-book data-barber="<?php echo esc_attr( $barber_id ); ?>">Book with <?php echo esc_html( explode( ' ', $person['name'] )[0] ); ?> <?php icon( 'up' ); ?></button>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="section" id="reviews">
		<h2>From the chair</h2>
		<div class="quotes"><?php the_content(); ?></div>
	</section>
	<section id="visit" class="dark section">
		<h2>Visit us</h2>
		<div><h3 class="micro">Walk-in hours</h3><p><?php echo esc_html( $shop['walkins'] ); ?></p><button class="link" type="button" data-book>Book ahead <?php icon( 'up' ); ?></button></div>
		<div><h3 class="micro">Find the shop</h3><p><?php echo esc_html( $shop['address'] ); ?></p><a class="link" href="<?php echo esc_url( $directions ); ?>" target="_blank" rel="noopener noreferrer">Get directions <?php icon( 'up' ); ?></a></div>
		<?php if ( $phone ) : ?>
			<div><h3 class="micro">Call us</h3><a href="<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $shop['phone'] ); ?></a></div>
		<?php endif; ?>
	</section>
</main>
<footer class="dark">
	<span>WordPress Playground demo · Fictional shop, staff and reviews</span>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=ba-settings' ) ); ?>">Shop Settings</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=ba-appointments' ) ); ?>">Appointments</a>
	<?php endif; ?>
	<a href="#top">Back to top <?php icon( 'top' ); ?></a>
</footer>

<dialog id="gallery" aria-label="Cut gallery">
	<button class="close" type="button" aria-label="Close gallery"><?php icon( 'close' ); ?></button>
	<img alt="">
	<div class="slide-controls">
		<button class="prev" type="button" aria-label="Previous cut"><?php icon( 'arrow' ); ?></button>
		<div aria-live="polite"><h3></h3><p></p></div>
		<button class="next" type="button" aria-label="Next cut"><?php icon( 'arrow' ); ?></button>
	</div>
	<button class="cta" type="button" data-book>Book this cut <?php icon( 'arrow' ); ?></button>
</dialog>
<?php require __DIR__ . '/booking.php'; ?>
<?php wp_footer(); ?>
</body>
</html>
