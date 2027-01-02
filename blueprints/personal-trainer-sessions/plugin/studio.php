<?php
/**
 * Public template for the single training page.
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

/**
 * Render a decorative studio icon.
 *
 * @param string $name Icon key.
 */
function icon( string $name ) {
	static $icons = array(
		'arrow'  => 'M3 12h18m-7-7 7 7-7 7',
		'up'     => 'M5 19 19 5M6 5h13v13',
		'down'   => 'M12 3v18m-7-7 7 7 7-7',
		'menu'   => 'M2 6h20M2 12h20M2 18h20',
		'close'  => 'M5 5l14 14M5 19 19 5',
		'pin'    => 'M19 10c0 5-7 12-7 12S5 15 5 10a7 7 0 0 1 14 0ZM15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
		'phone'  => 'M5 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4q0 2-2 2C11 21 3 13 3 5q0-2 2-2Z',
		'mail'   => 'M2 5h20v14H2ZM2 5l10 8L22 5',
		'expand' => 'M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6',
		'clock'  => 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM12 7v5l3 2',
		'date'   => 'M4 5h16v16H4zm0 5h16M8 3v4m8-4v4M8 14h1m3 0h1m3 0h1m-9 3h1m3 0h1',
	);
	printf( '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="%s"/></svg>', esc_attr( $icons[ $name ] ) );
}

/**
 * Render the logo with a link to the top of the page.
 *
 * @param string $name Trainer name.
 */
function brand( string $name ) {
	?>
	<a class="brand" href="#top">
		<svg viewBox="0 0 60 41" fill="currentColor" aria-hidden="true">
			<path d="M1 38 18 3h11L12 38zm16 0L34 3h11L28 38zm16 0L48 7l10 31H46l-1-8-4 8z"/>
		</svg>
		<?php echo esc_html( $name ); ?>
	</a>
	<?php
}

// Keep the editor's Query Loop and use the post's own category to find its class.
add_filter(
	'query_loop_block_query_vars',
	static function ( $args, $block ) {
		if ( 1 === ( $block->context['queryId'] ?? null ) ) {
			$args['category__in'] = array_values( get_option( 'pt_categories' ) );
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only posts with featured images should count toward the six gallery slots.
			$args['meta_key'] = '_thumbnail_id';
		}
		return $args;
	},
	10,
	2
);

add_filter(
	'render_block_core/post-featured-image',
	static function ( $html, $attrs, $block ) {
		if ( 'pt-photo' !== ( $attrs['attrs']['className'] ?? '' ) || ! $html ) {
			return $html;
		}
		$post = $block->context['postId'];
		$ids  = array_intersect( get_option( 'pt_categories' ), wp_get_post_categories( $post ) );
		if ( ! $ids ) {
			return '';
		}
		$type    = array_key_first( $ids );
		$class   = types()[ $type ];
		$caption = get_the_title( $post );
		if ( ! $caption ) {
			$caption = get_the_excerpt( $post );
		}
		ob_start();
		?>
	<article class="session-card">
		<button class="photo" type="button" data-type="<?php echo esc_attr( $type ); ?>" aria-label="View <?php echo esc_attr( $class['name'] ); ?> photo">
			<?php
			echo get_the_post_thumbnail(
				$post,
				'full',
				array(
					'loading' => 'eager',
					'sizes'   => '(max-width: 700px) 90vw, 29vw',
				)
			);
			?>
			<span><?php icon( 'expand' ); ?></span>
		</button>
		<div class="between"><h3><?php echo esc_html( $class['name'] ); ?></h3><b>$<?php echo (int) $class['price']; ?></b></div>
		<p class="details"><?php echo esc_html( $class['level'] ); ?> · <span data-length="<?php echo esc_attr( $type ); ?>"><?php echo (int) $class['minutes']; ?> min</span></p>
		<p class="caption"><?php echo esc_html( $caption ); ?></p>
		<button type="button" class="text-link" data-join="<?php echo esc_attr( $type ); ?>"><span>Join a Class Like This</span><?php icon( 'up' ); ?></button>
	</article>
		<?php
		return ob_get_clean();
	},
	10,
	3
);

the_post();
$profile = get_option( 'pt_profile' );
$phone   = phone_uri( $profile['phone'] );
$pt_map  = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $profile['address'] );
$zone    = 'America/Chicago' === wp_timezone_string() ? 'Central time' : str_replace( '_', ' ', wp_timezone_string() );
$past    = sessions( true );
$reviews = public_reviews();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body id="top" class="trainer">
<?php wp_body_open(); ?>
<a href="#schedule" class="skip">Skip to class schedule</a>
<header class="wrap mast">
	<?php brand( $profile['name'] ); ?>
	<a href="#contact" class="location"><?php icon( 'pin' ); ?><?php echo esc_html( $profile['city'] ); ?></a>
	<nav aria-label="Main" id="nav">
		<a href="#gallery">Classes</a>
		<a href="#schedule">Schedule</a>
		<a href="#reviews">Reviews</a>
		<a href="#contact">Contact</a>
	</nav>
	<a class="pill dark" href="#schedule">Book a Session <?php icon( 'up' ); ?></a>
	<button type="button" id="menu" aria-label="Menu" aria-controls="nav" aria-expanded="false"><?php icon( 'menu' ); ?></button>
</header>
<main>
	<section class="hero" aria-labelledby="headline">
		<div class="intro">
			<h1 id="headline">See a session.<br>Join the <em>next one.</em></h1>
			<p><?php echo esc_html( $profile['intro'] ); ?></p>
			<div class="actions">
				<a class="pill" href="#schedule">Book a Session <?php icon( 'up' ); ?></a>
				<a class="secondary" href="#gallery">Explore classes <?php icon( 'down' ); ?></a>
			</div>
		</div>
		<div class="portrait">
			<?php
			the_post_thumbnail(
				'full',
				array(
					'fetchpriority' => 'high',
					'loading'       => 'eager',
				)
			);
			?>
		</div>
		<button class="upcoming" id="upcoming" type="button" hidden>
			<span class="next-label"><?php icon( 'date' ); ?> Up next</span>
			<strong></strong>
			<span class="when"></span>
			<span class="terms"></span>
			<span class="availability"></span>
			<span class="round"><?php icon( 'up' ); ?></span>
		</button>
	</section>
	<section class="wrap section" id="gallery">
		<div class="heading">
			<h2>Inside the <em>studio</em></h2>
			<a class="text-link" href="#schedule">View schedule <?php icon( 'down' ); ?></a>
		</div>
		<?php the_content(); ?>
	</section>
	<section class="section tinted" id="schedule">
		<div class="wrap">
			<div class="heading">
				<h2>Class <em>schedule</em></h2>
				<span class="timezone"><?php icon( 'clock' ); ?><?php echo esc_html( $zone ); ?></span>
			</div>
			<div class="week">
				<button type="button" class="round prev" aria-label="Previous dates"><?php icon( 'arrow' ); ?></button>
				<div id="dates" role="group" aria-label="Class dates"></div>
				<button type="button" class="round next" aria-label="More dates"><?php icon( 'arrow' ); ?></button>
			</div>
			<p id="schedule-status" role="status"></p>
			<div id="classes" aria-live="polite"></div>
			<template id="row">
				<div class="class-row">
					<div><strong class="time"></strong><small class="duration"></small></div>
					<div><h3></h3><small class="level"></small></div>
					<b class="price"></b>
					<span class="spots"></span>
					<button type="button" class="pill"></button>
				</div>
			</template>
			<a class="text-link" href="#contact">Ask the Trainer <?php icon( 'down' ); ?></a>
			<noscript>Enable JavaScript to see the schedule and submit forms.</noscript>
		</div>
	</section>
	<section id="reviews" class="wrap section">
		<div class="heading">
			<h2>Student <em>reviews</em></h2>
			<?php if ( $past ) : ?>
				<button class="text-link" type="button" id="write-review">Write a review <?php icon( 'up' ); ?></button>
			<?php endif; ?>
		</div>
		<div class="reviews">
			<?php if ( ! $reviews ) : ?>
				<p>No student reviews have been published yet.</p>
			<?php endif; ?>
			<?php foreach ( $reviews as $review ) : ?>
				<figure>
					<div class="stars" role="img" aria-label="<?php echo (int) $review['rating']; ?> out of 5 stars">
						<?php for ( $i = 0; $i < $review['rating']; $i++ ) : ?>
							<svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor"><path d="m10 0 3 6.4 7 1-5.1 4.9 1.2 7-6.1-3.4-6.1 3.4 1.2-7L0 7.4l7-1z"/></svg>
						<?php endfor; ?>
					</div>
					<blockquote>“<?php echo esc_html( $review['comment'] ); ?>”</blockquote>
					<figcaption>
						<strong><?php echo esc_html( $review['name'] ); ?></strong>
						<?php echo esc_html( types()[ $review['type'] ]['name'] ); ?>
						<?php if ( $review['sample'] ) : ?>
							<small>Sample review</small>
						<?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</section>
	<?php require __DIR__ . '/forms.php'; ?>
</main>
<footer class="wrap">
	<?php brand( $profile['name'] ); ?>
	<span>Playground demo · Fictional trainer and studio</span>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=pt-sessions' ) ); ?>">Manage training</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=pt-profile' ) ); ?>">Trainer Profile</a>
	<?php endif; ?>
	<a href="#top">Back to top <?php icon( 'up' ); ?></a>
</footer>
<?php wp_footer(); ?>
</body>
</html>
