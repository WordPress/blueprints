<?php
/**
 * One-time starter content seeder invoked by blueprint.json.
 *
 * @package editorial-cv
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

$writing_page_id = wp_insert_post(
	array(
		'post_title'   => 'Writing',
		'post_name'    => 'writing',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	),
	true
);
if ( is_wp_error( $writing_page_id ) ) {
	throw new RuntimeException( $writing_page_id->get_error_message() );
}

$research_term = term_exists( 'Research Notes', 'category' );
if ( ! $research_term ) {
	$research_term = wp_insert_term( 'Research Notes', 'category' );
}
if ( is_wp_error( $research_term ) ) {
	throw new RuntimeException( $research_term->get_error_message() );
}
$research_cat = (int) $research_term['term_id'];

$design_term = term_exists( 'Web & Design', 'category' );
if ( ! $design_term ) {
	$design_term = wp_insert_term( 'Web & Design', 'category' );
}
if ( is_wp_error( $design_term ) ) {
	throw new RuntimeException( $design_term->get_error_message() );
}
$design_cat = (int) $design_term['term_id'];

$transit_post_id = wp_insert_post(
	array(
		'post_title'    => 'Designing Campus Transit Live for Keyboard-First Commuters',
		'post_name'     => 'designing-campus-transit-live',
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_date'     => '2026-03-14 10:00:00',
		'post_category' => array( $design_cat ),
		'post_excerpt'  => 'Notes from rebuilding our university shuttle map around predictable focus order, legible timetables, and zero-latency offline schedules.',
		'post_content'  => '<!-- wp:paragraph --><p>Most campus shuttle trackers assume ideal lighting, fast LTE, and a mouse pointer. When we watched students use the existing map while walking between evening labs, three friction points stood out immediately: tiny touch targets, low-contrast route badges, and a blank white screen whenever the subway tunnel dropped connectivity.</p><!-- /wp:paragraph --><!-- wp:heading --><h2>What Changed</h2><!-- /wp:heading --><!-- wp:paragraph --><p>We replaced the map-first landing view with a scannable next-departures table using tabular numerals and semantic landmarks. The interactive map remains one click away, while the primary timetable loads from cached schedule data in under 150ms.</p><!-- /wp:paragraph -->',
	),
	true
);
if ( is_wp_error( $transit_post_id ) ) {
	throw new RuntimeException( $transit_post_id->get_error_message() );
}

$bibliography_post_id = wp_insert_post(
	array(
		'post_title'    => 'What I Learned Building a Research Bibliography Block in WordPress',
		'post_name'     => 'research-bibliography-block-notes',
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_date'     => '2026-02-04 14:30:00',
		'post_category' => array( $research_cat ),
		'post_excerpt'  => 'How turning seminar reading notes into structured WordPress posts made literature reviews easier to search, cite, and share.',
		'post_content'  => '<!-- wp:paragraph --><p>During my junior-year HCI seminar, half my reading notes lived in scattered PDFs and the other half in browser bookmarks. Moving each paper into a short, consistent WordPress post with DOI metadata turned a semester of loose notes into a searchable reference archive.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Because everything lives in standard HTML blocks, exporting the final bibliography to BibTeX or Markdown takes a single button click—and the public version doubles as a writing sample for research applications.</p><!-- /wp:paragraph -->',
	),
	true
);
if ( is_wp_error( $bibliography_post_id ) ) {
	throw new RuntimeException( $bibliography_post_id->get_error_message() );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $cv_page_id );
update_option( 'page_for_posts', $writing_page_id );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();
