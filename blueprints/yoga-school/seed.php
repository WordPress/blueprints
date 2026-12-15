<?php
/**
 * One-time starter content seeder for Soraia Yoga School Landing Page.
 *
 * Seeds the static front page from the theme's modular landing page pattern,
 * registers the Nano Banana editorial photographs in the Media Library for
 * one-click swapping in the Block Editor, and adds starter Studio Journal posts.
 *
 * @package soraia-yoga
 */

require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$pattern_file = get_theme_file_path( 'patterns/landing-starter.php' );
if ( ! is_readable( $pattern_file ) ) {
	throw new RuntimeException( 'Cannot read patterns/landing-starter.php in the active theme.' );
}

ob_start();
require $pattern_file;
$landing_markup = trim( ob_get_clean() );
if ( '' === $landing_markup ) {
	throw new RuntimeException( 'The yoga landing starter pattern produced no content.' );
}

// Import bundled Nano Banana photographs into the WordPress Media Library
// so editors can browse, reuse, or swap them natively in the Block Editor.
$media_catalog = array(
	'hero-sanctuary.webp'       => 'Sunlit Yoga Sanctuary Hero',
	'courtyard-shala.webp'      => 'Open-Air Courtyard Shala',
	'practice-vinyasa.webp'     => 'Morning Vinyasa Flow Practice',
	'practice-restorative.webp' => 'Yin & Restorative Yoga Props',
	'teacher-portrait.webp'     => 'Founder Soraia Mendes Portrait',
);

$upload_dir = wp_upload_dir();
if ( empty( $upload_dir['error'] ) && ! empty( $upload_dir['path'] ) ) {
	wp_mkdir_p( $upload_dir['path'] );
	foreach ( $media_catalog as $filename => $title ) {
		$source_path = get_theme_file_path( 'assets/images/' . $filename );
		if ( ! is_readable( $source_path ) ) {
			continue;
		}
		$target_path = trailingslashit( $upload_dir['path'] ) . $filename;
		if ( ! file_exists( $target_path ) && ! copy( $source_path, $target_path ) ) {
			continue;
		}
		$attachment_id = wp_insert_attachment(
			array(
				'guid'           => trailingslashit( $upload_dir['url'] ) . $filename,
				'post_mime_type' => 'image/webp',
				'post_title'     => $title,
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$target_path
		);
		if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
			$meta = wp_generate_attachment_metadata( $attachment_id, $target_path );
			if ( is_array( $meta ) ) {
				wp_update_attachment_metadata( $attachment_id, $meta );
			}
		}
	}
}

$home_page_id = wp_insert_post(
	array(
		'post_title'   => 'Soraia Yoga — Sanctuary',
		'post_name'    => 'home',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => wp_slash( $landing_markup ),
	),
	true
);
if ( is_wp_error( $home_page_id ) ) {
	throw new RuntimeException( $home_page_id->get_error_message() );
}

$journal_page_id = wp_insert_post(
	array(
		'post_title'   => 'Studio Journal',
		'post_name'    => 'journal',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	),
	true
);
if ( is_wp_error( $journal_page_id ) ) {
	throw new RuntimeException( $journal_page_id->get_error_message() );
}

$practice_term = term_exists( 'Practice Notes', 'category' );
if ( ! $practice_term ) {
	$practice_term = wp_insert_term( 'Practice Notes', 'category' );
}
if ( is_wp_error( $practice_term ) ) {
	throw new RuntimeException( $practice_term->get_error_message() );
}
$practice_cat = (int) $practice_term['term_id'];

$starter_posts = array(
	array(
		'post_title'   => 'Why We Teach Without Mirrors',
		'post_name'    => 'why-we-teach-without-mirrors',
		'post_date'    => '2026-04-08 09:00:00',
		'post_excerpt' => 'Removing studio mirrors shifts attention from how a posture looks in glass to how breath moves through joints and ribs.',
		'post_content' => '<!-- wp:paragraph --><p>When we renovated our courtyard shala, the first thing we removed was the wall-to-wall mirror left by the previous tenant. Without a reflection to correct, new students notice within five minutes how much quieter their neck and jaw become.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Instead of performing a shape from the outside, interoceptive cues—feeling the tripod of the foot, lengthening an exhale, softening the gaze—build a steadier, safer practice over years.</p><!-- /wp:paragraph -->',
	),
	array(
		'post_title'   => 'Preparing for Your First Morning Mysore Room',
		'post_name'    => 'first-morning-mysore-room',
		'post_date'    => '2026-03-19 08:30:00',
		'post_excerpt' => 'What to expect when you step into a quiet, self-paced Ashtanga morning room for the very first time.',
		'post_content' => '<!-- wp:paragraph --><p>Many students assume Mysore-style Ashtanga requires memorizing an entire ninety-minute sequence before walking through the door. In reality, Mysore is the most beginner-friendly room in the school.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>On your first morning, we spend twenty-five unhurried minutes teaching sun salutations and a short closing sequence tailored to your breath and mobility—adding one posture at a time as the rhythm settles into memory.</p><!-- /wp:paragraph -->',
	),
);

foreach ( $starter_posts as $post_args ) {
	$post_id = wp_insert_post(
		array_merge(
			$post_args,
			array(
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_category' => array( $practice_cat ),
			)
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		throw new RuntimeException( $post_id->get_error_message() );
	}
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_page_id );
update_option( 'page_for_posts', $journal_page_id );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();
