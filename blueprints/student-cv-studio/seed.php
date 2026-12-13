<?php
/**
 * One-time starter content seeder for Student CV — Dark Studio.
 *
 * @package studio-cv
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

$log_page_id = wp_insert_post(
	array(
		'post_title'   => 'Lab Log',
		'post_name'    => 'lab-log',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	),
	true
);
if ( is_wp_error( $log_page_id ) ) {
	throw new RuntimeException( $log_page_id->get_error_message() );
}

$ml_term = term_exists( 'Machine Learning', 'category' );
if ( ! $ml_term ) {
	$ml_term = wp_insert_term( 'Machine Learning', 'category' );
}
if ( is_wp_error( $ml_term ) ) {
	throw new RuntimeException( $ml_term->get_error_message() );
}
$ml_cat = (int) $ml_term['term_id'];

$webgpu_post_id = wp_insert_post(
	array(
		'post_title'    => 'Running Attention Visualizers Locally in the Browser With WebGPU',
		'post_name'     => 'attention-visualizers-webgpu',
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_date'     => '2026-03-11 11:15:00',
		'post_category' => array( $ml_cat ),
		'post_excerpt'  => 'Lessons from moving small transformer diagnostics out of shared lab notebooks into a zero-install WebGPU page.',
		'post_content'  => '<!-- wp:paragraph --><p>In undergraduate ML seminars, half of every lab session used to vanish into Python environment mismatches. Moving our small-model attention inspector onto WebGPU meant every student could inspect real token-by-token activations from a single browser link.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Quantizing weights to 4-bit kept initial downloads under 90 MB while preserving the layer patterns we needed to compare in class.</p><!-- /wp:paragraph -->',
	),
	true
);
if ( is_wp_error( $webgpu_post_id ) ) {
	throw new RuntimeException( $webgpu_post_id->get_error_message() );
}

$telemetry_post_id = wp_insert_post(
	array(
		'post_title'    => 'Querying 30 Years of Lake Buoy Telemetry Without a Backend Server',
		'post_name'     => 'querying-lake-buoy-telemetry',
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_date'     => '2026-01-29 15:40:00',
		'post_category' => array( $ml_cat ),
		'post_excerpt'  => 'Why partitioning environmental CSV archives into Parquet files made static hosting viable for student data essays.',
		'post_content'  => '<!-- wp:paragraph --><p>Static sites usually struggle once an environmental dataset grows past a few megabytes. Partitioning buoy readings by decade into column-compressed Parquet files let DuckDB-Wasm fetch only the columns a reader actually filters.</p><!-- /wp:paragraph -->',
	),
	true
);
if ( is_wp_error( $telemetry_post_id ) ) {
	throw new RuntimeException( $telemetry_post_id->get_error_message() );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $cv_page_id );
update_option( 'page_for_posts', $log_page_id );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();
