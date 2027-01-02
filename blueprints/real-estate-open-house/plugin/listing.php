<?php
/**
 * The public listing. Only property data and available slots are sent to visitors.
 *
 * @package RealEstateOpenHouse
 */

namespace Playground\OpenHouse;

defined( 'ABSPATH' ) || exit;

the_post();
$page_id   = get_the_ID();
$home      = listing( $page_id );
$phone     = phone_uri( $home['phone'] );
$times     = slots( $page_id );
$sold      = 'sold' === $home['status'];
$can_visit = $times['open'] || $times['private'];
$plan      = wp_get_attachment_image_url( $home['plan'], 'full' );
if ( ! $plan ) {
	$plan = plugins_url( 'images/plan.svg', __FILE__ );
}

$photos = array();
foreach ( $home['photos'] as $image_id ) {
	$src = wp_get_attachment_image_url( $image_id, 'full' );
	if ( $src ) {
		$alt      = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		$photos[] = array(
			'src'   => $src,
			'thumb' => wp_get_attachment_image_url( $image_id, 'medium' ),
			'room'  => get_the_title( $image_id ),
			'alt'   => $alt ? $alt : get_the_title( $image_id ),
		);
	}
}

/**
 * Renders a decorative icon.
 *
 * @param string $name Icon name.
 */
function icon( string $name ) {
	static $paths = array(
		'pin'      => 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
		'arrow'    => 'M3 12h18m-7-7 7 7-7 7',
		'chevron'  => 'm9 5 7 7-7 7',
		'diagonal' => 'M5 19 19 5M6 5h13v13',
		'expand'   => 'M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6',
		'grid'     => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
		'close'    => 'M5 5l14 14M5 19 19 5',
		'menu'     => 'M2 8h20M2 16h20',
		'calendar' => 'M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2ZM7 3v4m10-4v4M3 10h18M8 14h2m4 0h2m-8 3h2',
		'beds'     => 'M2 20v-6q0-2 2-2h16q2 0 2 2v6m-20-3h20M4 12V6q0-2 2-2h12q2 0 2 2v6M7 12V9h10v3m-5-3v3',
		'baths'    => 'M2 12h20m-19 0 1 4q.6 3 4 3h8q3.4 0 4-3l1-4M5 12V6a3 3 0 0 1 5.7-1.3M9 6l3-2m-5 15-1 2m11-2 1 2',
		'built'    => 'M3 3h18v18H3zM3 11h7V3m5 18v-8h6M10 11h2',
		'plot'     => 'M2 12 12 5l10 7-10 7zM2 7l10-6 10 6M2 17l10 6 10-6',
		'check'    => 'm4 12 5 5L20 6',
	);
	printf( '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="%s"/></svg>', esc_attr( $paths[ $name ] ) );
}

/**
 * Renders the gallery navigation buttons.
 */
function arrows() {
	?>
	<button type="button" class="round previous" aria-label="Previous photo"><?php icon( 'chevron' ); ?></button>
	<button type="button" class="round next" aria-label="Next photo"><?php icon( 'chevron' ); ?></button>
	<?php
}

/**
 * Renders the button that opens the tour request form.
 */
function tour_button() {
	?>
	<button type="button" class="primary" data-book>Request a Tour <?php icon( 'arrow' ); ?></button>
	<?php
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body class="open-house" id="top">
<?php wp_body_open(); ?>
<a class="skip" href="#overview">Skip to property</a>
<header class="mast">
	<a href="#top" class="brand" aria-label="Maralto Real Estate">
		<svg viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7">
			<path d="M4 40V24a20 20 0 0 1 40 0v16M10 34V24a14 14 0 0 1 28 0v4M16 30v-6a8 8 0 0 1 16 0v4"/>
			<path d="M4 40q9-10 20-6t20-3M11 43q6-6 15-3t18-3"/>
		</svg>
		<span>Maralto<small>Real Estate</small></span>
	</a>
	<nav id="navigation" aria-label="Property">
		<a href="#overview">Overview</a>
		<?php if ( $photos ) : ?>
			<a href="#gallery" data-gallery>Gallery</a>
		<?php endif; ?>
		<a href="#floor-plan">Floor plan</a>
		<a href="#location">Location</a>
	</nav>
	<a class="contact-link" href="#agent">Contact agent <?php icon( 'diagonal' ); ?></a>
	<button type="button" class="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="navigation"><?php icon( 'menu' ); ?></button>
</header>
<main>
	<section class="hero" aria-labelledby="property-name">
		<div id="gallery" <?php echo $photos ? 'aria-label="Property photos" role="region"' : ''; ?>>
			<?php if ( $photos ) : ?>
				<button type="button" class="hero-photo" data-gallery aria-label="Enlarge property photo">
					<img src="<?php echo esc_url( $photos[0]['src'] ); ?>" alt="<?php echo esc_attr( $photos[0]['alt'] ); ?>" fetchpriority="high">
				</button>
			<?php endif; ?>
			<div class="title">
				<h1 id="property-name"><?php the_title(); ?></h1>
				<a href="#location" class="place"><?php icon( 'pin' ); ?><?php echo esc_html( $home['location'] ); ?></a>
			</div>
			<?php if ( $photos ) : ?>
				<div class="image-controls">
					<button type="button" class="view-all" data-gallery><?php icon( 'grid' ); ?> View gallery</button>
					<?php if ( count( $photos ) > 1 ) : ?>
						<span class="count" aria-live="polite">01 / <?php echo esc_html( sprintf( '%02d', count( $photos ) ) ); ?></span>
						<?php arrows(); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="summary">
			<div class="sale">
				<div class="price"><?php echo esc_html( $home['price'] ); ?></div>
				<div class="status"><span><?php echo $sold ? 'Sold' : 'For sale'; ?></span> Ref. <?php echo esc_html( $home['ref'] ); ?></div>
			</div>
			<dl class="facts">
				<?php
				foreach ( array(
					'beds'  => 'Bedrooms',
					'baths' => 'Bathrooms',
					'built' => 'Built area',
					'plot'  => 'Plot size',
				) as $key => $label ) :
					?>
					<div>
						<dt><?php icon( $key ); ?><?php echo esc_html( $label ); ?></dt>
						<dd><?php echo esc_html( $home[ $key ] ); ?><?php echo in_array( $key, array( 'built', 'plot' ), true ) ? ' m²' : ''; ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<?php
			if ( $times['open'] ) :
				$first = new \DateTimeImmutable( $times['open'][0], wp_timezone() );
				?>
				<div class="next-date">
					<?php icon( 'calendar' ); ?>
					<div><strong>Open house</strong><span><?php echo esc_html( $first->format( 'l, F j' ) . ' · From ' . $first->format( 'g:i A' ) ); ?></span></div>
				</div>
			<?php elseif ( $can_visit ) : ?>
				<p>Private showings available by appointment.</p>
			<?php endif; ?>
			<?php if ( $can_visit ) : ?>
				<?php tour_button(); ?>
			<?php else : ?>
				<p><?php echo $sold ? 'This home has sold. Tours are closed.' : 'No tours are scheduled. Contact the agent for new dates.'; ?></p>
				<a class="primary" href="#agent">Contact agent <?php icon( 'arrow' ); ?></a>
			<?php endif; ?>
		</div>
	</section>
	<?php if ( $photos ) : ?>
		<div class="filmstrip" aria-label="Choose a room" role="group">
			<?php foreach ( $photos as $i => $photo ) : ?>
				<button type="button" data-index="<?php echo (int) $i; ?>" data-src="<?php echo esc_url( $photo['src'] ); ?>" data-alt="<?php echo esc_attr( $photo['alt'] ); ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>">
					<img src="<?php echo esc_url( $photo['thumb'] ); ?>" alt="">
					<span><?php echo esc_html( $photo['room'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<section id="overview" class="details">
		<div class="story">
			<h2>Inside <?php the_title(); ?></h2>
			<?php the_content(); ?>
		</div>
		<?php
		if ( count( $photos ) > 1 ) :
			$detail = end( $photos );
			?>
			<button type="button" class="arch" data-gallery data-room="<?php echo count( $photos ) - 1; ?>" aria-label="Enlarge <?php echo esc_attr( $detail['room'] ); ?> photo">
				<img src="<?php echo esc_url( $detail['src'] ); ?>" alt="<?php echo esc_attr( $detail['alt'] ); ?>" loading="lazy">
				<?php icon( 'expand' ); ?>
			</button>
		<?php endif; ?>
		<div class="features">
			<h3>Key features</h3>
			<ul>
				<?php foreach ( preg_split( '/\R/', $home['features'], -1, PREG_SPLIT_NO_EMPTY ) as $feature ) : ?>
					<li><?php icon( 'check' ); ?><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p>Energy rating <b><?php echo esc_html( $home['energy'] ); ?></b></p>
		</div>
	</section>
	<section id="floor-plan" class="plan">
		<div>
			<h2>Floor plan</h2>
			<p><?php echo esc_html( $home['built'] . ' m² built area · ' . $home['beds'] . ' bedrooms · ' . $home['baths'] . ' bathrooms' ); ?></p>
			<button class="underlined" type="button" data-plan>Enlarge floor plan <?php icon( 'expand' ); ?></button>
		</div>
		<button type="button" class="plan-preview" aria-label="Open floor plan" data-plan><img loading="lazy" src="<?php echo esc_url( $plan ); ?>" alt="<?php echo esc_attr( get_the_title() . ' floor plan' ); ?>"></button>
	</section>
	<section class="details" id="location">
		<div class="story">
			<h2><?php echo esc_html( $home['location'] ); ?></h2>
			<p><?php echo esc_html( $home['neighbourhood'] ); ?></p>
			<p class="place"><?php icon( 'pin' ); ?><?php echo esc_html( $home['address'] ); ?></p>
		</div>
		<div id="agent">
			<div class="person">
				<?php echo wp_get_attachment_image( $home['portrait'], 'medium' ); ?>
				<div><h3><?php echo esc_html( $home['agent'] ); ?></h3><p class="label">Listing agent</p></div>
			</div>
			<p><?php echo esc_html( $home['bio'] ); ?></p>
			<div class="contacts">
				<a href="mailto:<?php echo esc_attr( $home['email'] ); ?>"><?php echo esc_html( $home['email'] ); ?></a>
				<?php if ( $phone ) : ?>
					<a href="<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $home['phone'] ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $can_visit ) : ?>
				<?php tour_button(); ?>
			<?php endif; ?>
		</div>
	</section>
</main>
<footer>
	<span>Maralto Real Estate · Fictional listing for WordPress Playground</span>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=oh-listing&listing_id=' . $page_id ) ); ?>">Property Settings</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=oh-tours' ) ); ?>">Tour Requests</a>
	<?php endif; ?>
	<a href="#top">Back to top <?php icon( 'arrow' ); ?></a>
</footer>

<dialog id="viewer" aria-label="Property gallery">
	<button class="round close" type="button" aria-label="Close viewer"><?php icon( 'close' ); ?></button>
	<img alt="" class="enlarged">
	<div class="viewer-nav">
		<?php arrows(); ?>
		<span aria-live="polite"></span>
	</div>
</dialog>

<?php
if ( $can_visit ) {
	require __DIR__ . '/booking.php';
}
wp_footer();
?>
</body>
</html>
