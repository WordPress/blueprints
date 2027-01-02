<?php
/**
 * Oakline home page.
 *
 * @package Playground\Contractor
 */

namespace Playground\Contractor;

defined( 'ABSPATH' ) || exit;

/**
 * Render a decorative SVG icon.
 *
 * @param string $name Icon identifier.
 */
function icon( string $name ) {
	static $icons = array(
		'arrow' => 'M2 12h20m-7-7 7 7-7 7',
		'up'    => 'M5 19 19 5M6 5h13v13',
		'down'  => 'M12 3v18m-7-7 7 7 7-7',
		'menu'  => 'M2 6h20M2 12h20M2 18h20',
		'drag'  => 'M8 7l-5 5 5 5m8-10 5 5-5 5',
		'phone' => 'M5 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4q0 2-2 2C11 21 3 13 3 5q0-2 2-2Z',
		'pin'   => 'M19 10c0 5-7 12-7 12S5 15 5 10a7 7 0 0 1 14 0ZM15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
		'check' => 'M4 13l5 5L20 6',
	);
	printf( '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="%s"/></svg>', esc_attr( $icons[ $name ] ) );
}

/**
 * Draw the service illustration.
 *
 * @param string $key Service slug.
 */
function service_icon( string $key ) {
	static $icons = array(
		'kitchen'  => 'M4 51h48M6 51V30h44v21M3 30h50M6 24V5h13v19H6Zm31 0V5h13v19H37ZM24 16l2-5V5h4v6l2 5m-10 3h12M6 37h44M20 30v21m16-21v21M24 41h8v6h-8zM15 14v4m26-4v4',
		'bathroom' => 'M5 31h46v4H5zm2 4 3 8q1 4 6 4h24q5 0 6-4l3-8M14 47l-2 5m30-5 2 5M9 31V11a6 6 0 1 1 12 0v2m-6 5a6 5 0 1 1 12 0H15zm2 4v2m8-2v2m-4-1v3m14 5v-6h10q4 0 4 6m-8-6v10',
		'roofing'  => 'M3 28 28 5l25 23-4 4L28 13 7 32zM10 30v20h36V30m-24 20V35h12v15M37 13V6h7v14M6 50h44M24 26h8v4h-8z',
	);
	printf( '<svg aria-hidden="true" class="drawing" viewBox="0 0 56 56"><path d="%s"/></svg>', esc_attr( $icons[ $key ] ) );
}

/**
 * Render the company wordmark.
 *
 * @param string $name Company name.
 */
function brand( $name ) {
	?>
	<a class="brand" href="#top">
		<svg viewBox="0 0 62 56" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true">
			<path d="M3 53V26L30 4l29 23v26M12 53V30L30 15l20 16v22M21 53V35l9-8 11 9v17M31 53V40"/>
		</svg>
		<span><?php echo esc_html( $name ); ?><small>Construction</small></span>
	</a>
	<?php
}

the_post();
$company  = get_option( 'oak_company' );
$work     = projects();
$first    = array_key_first( $work );
$reviews  = published( 'oak_review' );
$tel      = phone_uri( $company['phone'] );
$first_id = reset( $work )['service'] ?? 'kitchen';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body class="oak" id="top">
<?php wp_body_open(); ?>
<a class="skip" href="#estimate">Skip to estimate form</a>
<header class="mast">
	<?php brand( $company['name'] ); ?>
	<nav aria-label="Main" id="nav">
		<a href="#services">Services</a>
		<?php if ( $work ) : ?>
			<a href="#projects">Projects</a>
		<?php endif; ?>
		<?php if ( $reviews ) : ?>
			<a href="#reviews">Reviews</a>
		<?php endif; ?>
		<a href="#estimate">Service area</a>
	</nav>
	<?php if ( $tel ) : ?>
		<a href="<?php echo esc_url( $tel ); ?>" class="call"><?php icon( 'phone' ); ?><?php echo esc_html( $company['phone'] ); ?></a>
	<?php endif; ?>
	<button id="menu" type="button" aria-controls="nav" aria-expanded="false" aria-label="Menu"><?php icon( 'menu' ); ?></button>
</header>
<main>
	<section class="hero<?php echo $work ? '' : ' empty'; ?>" aria-labelledby="headline">
		<div class="intro">
			<h1 id="headline"><?php the_title(); ?></h1>
			<div class="about"><?php the_content(); ?></div>
			<a href="#estimate" class="cta" id="start" data-service="<?php echo esc_attr( $first_id ); ?>" data-project="<?php echo (int) $first; ?>">Request an Estimate <?php icon( 'up' ); ?></a>
			<a class="location" href="#estimate"><?php icon( 'pin' ); ?><?php echo esc_html( $company['area'] ); ?></a>
		</div>
		<?php if ( $work ) : ?>
		<div class="showcase" id="compare" role="region" aria-label="Project photo comparison" tabindex="-1">
			<?php foreach ( $work as $project_id => $project ) : ?>
				<figure class="pair" data-id="<?php echo (int) $project_id; ?>" <?php echo $project_id === $first ? '' : 'hidden'; ?>>
					<?php foreach ( array( 'after', 'before' ) as $stage ) : ?>
						<?php
						echo wp_get_attachment_image(
							$project[ $stage ],
							'full',
							false,
							array(
								'class'   => $stage,
								'loading' => $project_id === $first ? 'eager' : 'lazy',
								'sizes'   => '(min-width: 861px) 60vw, 100vw',
							)
						);
						?>
					<?php endforeach; ?>
				</figure>
			<?php endforeach; ?>
			<span class="tag left">Before</span><span class="tag right">After</span>
			<div class="divider"><?php icon( 'drag' ); ?></div>
			<input id="split" type="range" min="0" max="100" value="36" aria-label="Reveal the before photo" aria-describedby="hint">
			<span class="reader" id="hint">Drag or use the arrow keys to compare the original space and the renovation.</span>
			<div class="controls">
				<div aria-live="polite">
					<span id="counter"></span>
					<a id="current-project" href="#project-<?php echo (int) $first; ?>"><?php echo esc_html( $work[ $first ]['title'] ); ?></a>
				</div>
				<?php if ( count( $work ) > 1 ) : ?>
					<button class="round prev" type="button" aria-label="Previous project"><?php icon( 'arrow' ); ?></button>
					<button class="round next" type="button" aria-label="Next project"><?php icon( 'arrow' ); ?></button>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>
	</section>
	<section class="services" aria-label="Services" id="services">
		<?php foreach ( SERVICES as $key => $label ) : ?>
			<a href="#estimate" data-service="<?php echo esc_attr( $key ); ?>">
				<?php service_icon( $key ); ?>
				<div><h2><?php echo esc_html( $label ); ?> <?php icon( 'up' ); ?></h2>
				<p><?php echo esc_html( $company[ $key ] ); ?></p></div>
			</a>
		<?php endforeach; ?>
	</section>

	<?php if ( $work ) : ?>
	<section id="projects" class="section">
		<div class="heading"><h2>Our projects</h2><a class="link" href="#estimate">Request an Estimate <?php icon( 'down' ); ?></a></div>
		<div class="gallery">
			<?php foreach ( $work as $project_id => $project ) : ?>
				<article id="project-<?php echo (int) $project_id; ?>" data-id="<?php echo (int) $project_id; ?>" data-kind="<?php echo esc_attr( $project['service'] ); ?>">
					<a href="#compare" class="preview" aria-label="Compare photos of <?php echo esc_attr( $project['title'] ); ?>">
						<?php echo wp_get_attachment_image( $project['after'], 'full', false, array( 'sizes' => '(max-width: 760px) 90vw, 31vw' ) ); ?>
						<span><?php icon( 'drag' ); ?> Before &amp; after</span>
					</a>
					<h3><?php echo esc_html( $project['title'] ); ?></h3>
					<div class="story"><?php echo wp_kses_post( wpautop( $project['story'] ) ); ?></div>
					<a href="#estimate" class="link" data-service="<?php echo esc_attr( $project['service'] ); ?>" data-project="<?php echo (int) $project_id; ?>">Plan a similar project <?php icon( 'up' ); ?></a>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $reviews ) : ?>
	<section id="reviews" class="section" aria-label="Client reviews">
		<div>
			<h2>Client reviews</h2>
			<?php if ( count( $reviews ) > 1 ) : ?>
				<div class="review-controls">
					<button class="round prev" type="button" aria-label="Previous review"><?php icon( 'arrow' ); ?></button>
					<button class="round next" type="button" aria-label="Next review"><?php icon( 'arrow' ); ?></button>
				</div>
			<?php endif; ?>
		</div>
		<div aria-live="polite">
			<?php foreach ( $reviews as $i => $review ) : ?>
				<figure <?php echo $i ? 'hidden' : ''; ?>>
					<blockquote>“<?php echo esc_html( wp_strip_all_tags( $review->post_content ) ); ?>”</blockquote>
					<figcaption><?php echo esc_html( $review->post_title ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
	<?php require __DIR__ . '/form.php'; ?>
</main>
<footer>
	<?php brand( $company['name'] ); ?>
	<span>Playground demo · Fictional company, projects and client reviews</span>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=oak-estimates' ) ); ?>">Estimates</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=oak-company' ) ); ?>">Company Settings</a>
	<?php endif; ?>
	<a href="#top">Back to top <?php icon( 'up' ); ?></a>
</footer>
<?php wp_footer(); ?>
</body>
</html>
