<?php
/**
 * One-time starter content seeder for Student CV — Swiss Grid.
 *
 * @package swiss-cv
 */

require_once '/wordpress/wp-load.php';

$pattern_file = get_theme_file_path( 'patterns/cv-starter.php' );
if ( ! is_readable( $pattern_file ) ) {
	throw new RuntimeException( 'Cannot read patterns/cv-starter.php in the active theme.' );
}

ob_start();
require $pattern_file;
$cv_markup = trim( ob_get_clean() );
if ( '' === $cv_markup ) {
	throw new RuntimeException( 'The CV starter pattern produced no content.' );
}

$cv_page_id = wp_insert_post(
	array(
		'post_title'   => 'Curriculum Vitae',
		'post_name'    => 'cv',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => wp_slash( $cv_markup ),
	),
	true
);
if ( is_wp_error( $cv_page_id ) ) {
	throw new RuntimeException( $cv_page_id->get_error_message() );
}

$notes_page_id = wp_insert_post(
	array(
		'post_title'   => 'Field Notes',
		'post_name'    => 'notes',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	),
	true
);
if ( is_wp_error( $notes_page_id ) ) {
	throw new RuntimeException( $notes_page_id->get_error_message() );
}

$urban_term = term_exists( 'Urban Systems', 'category' );
if ( ! $urban_term ) {
	$urban_term = wp_insert_term( 'Urban Systems', 'category' );
}
if ( is_wp_error( $urban_term ) ) {
	throw new RuntimeException( $urban_term->get_error_message() );
}
$urban_cat = (int) $urban_term['term_id'];

$shade_post_id = wp_insert_post(
	array(
		'post_title'    => 'Measuring Street-Level Shade With Open LiDAR Datasets',
		'post_name'     => 'measuring-street-level-shade',
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_date'     => '2026-03-08 09:30:00',
		'post_category' => array( $urban_cat ),
		'post_excerpt'  => 'A reproducible QGIS and Python workflow for turning municipal point clouds into walkable summer shade maps.',
		'post_content'  => '<!-- wp:paragraph --><p>Municipal tree inventories rarely tell you where pedestrians actually have shade at 15:00 in July. Combining open airborne LiDAR with building footprints lets students compute hourly shadow persistence across an entire district in under twenty minutes.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>We published the QGIS processing model alongside our transit-stop audit so neighboring municipalities can reuse the script without commercial GIS licenses.</p><!-- /wp:paragraph -->',
	),
	true
);
if ( is_wp_error( $shade_post_id ) ) {
	throw new RuntimeException( $shade_post_id->get_error_message() );
}

$timber_post_id = wp_insert_post(
	array(
		'post_title'    => 'Detailing Demountable Timber Connections for Narrow Urban Lots',
		'post_name'     => 'demountable-timber-connections',
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_date'     => '2026-01-22 16:00:00',
		'post_category' => array( $urban_cat ),
		'post_excerpt'  => 'Studio notes on dry-jointed CLT floor cassettes, transport widths, and keeping assembly cranes off residential side streets.',
		'post_content'  => '<!-- wp:paragraph --><p>Infill sites under seven meters wide penalize conventional formwork. Designing every timber cassette around standard delivery truck widths allowed dry-bolted assembly in four days with reversible fasteners for future reuse.</p><!-- /wp:paragraph -->',
	),
	true
);
if ( is_wp_error( $timber_post_id ) ) {
	throw new RuntimeException( $timber_post_id->get_error_message() );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $cv_page_id );
update_option( 'page_for_posts', $notes_page_id );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();
