<?php
/**
 * Seed the fictional Oakline construction company.
 *
 * @package Playground\Contractor
 */

namespace Playground\Contractor;

defined( 'ABSPATH' ) || exit;

/**
 * Publish a sample page, project or review.
 *
 * @param string $type Post type slug.
 * @param string $title Post title.
 * @param string $body Post content.
 * @param int    $days Number of days to backdate the post.
 * @return int New post ID.
 * @throws \RuntimeException If the post cannot be created.
 */
function entry( string $type, string $title, string $body, int $days = 0 ): int {
	$id = wp_insert_post(
		array(
			'post_type'    => $type,
			'post_title'   => $title,
			'post_content' => $body,
			'post_author'  => 1,
			'post_status'  => 'publish',
			'post_date'    => current_datetime()->modify( "-$days days" )->format( 'Y-m-d H:i:s' ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new \RuntimeException( esc_html( $id->get_error_message() ) );
	}
	return $id;
}

/**
 * Import a bundled project photo into the media library.
 *
 * @param string $key Image filename without the extension.
 * @param string $alt Alternative text.
 * @param int    $project_id Parent project ID.
 * @return int Attachment ID.
 * @throws \RuntimeException If the upload or attachment creation fails.
 */
function photo( string $key, string $alt, int $project_id ): int {
	$file = $key . '.webp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a bundled WebP from the local filesystem.
	$copy = wp_upload_bits( $file, null, file_get_contents( __DIR__ . '/images/' . $file ) );
	if ( $copy['error'] ) {
		throw new \RuntimeException( esc_html( $copy['error'] ) );
	}
	$id = wp_insert_attachment(
		array(
			'post_title'     => ucwords( str_replace( '-', ' ', $key ) ),
			'post_status'    => 'inherit',
			'post_mime_type' => 'image/webp',
		),
		$copy['file'],
		$project_id,
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new \RuntimeException( esc_html( $id->get_error_message() ) );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $copy['file'] ) );
	return $id;
}

/**
 * Create the sample company, projects, reviews and front page.
 */
function seed() {
	if ( get_option( 'oak_home' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$work = array(
		'kitchen'  => array(
			'Highland kitchen',
			'The owners wanted more space to cook together. We kept the sunny window, added a wider island with a prep sink and built walnut cabinets up to the ceiling.',
			'Cream laminate cabinets, a tiled backsplash and a speckled gray island.',
			'Walnut cabinets, brass fixtures and a stone-topped green island in the same kitchen.',
			'Jamie R. · Highland',
			'We both cook, and we used to bump into each other all evening. Now one of us can prep at the island while the other works at the stove.',
		),
		'bathroom' => array(
			'Congress Park bath',
			'We traded the sliding tub doors for a low-entry shower. Green tile catches the light from the original window, and a floating oak vanity opens up the floor.',
			'Honey oak vanity and beige tiled tub with sliding glass doors.',
			'Floating oak vanity, brass fixtures and a green tiled walk-in shower.',
			'Sam L. · Congress Park',
			'The crew showed us exactly where the shower bench would go before they laid the tile. That small adjustment made the room work for us.',
		),
		'roofing'  => array(
			'Berkeley bungalow',
			'After years of patch repairs, this bungalow needed a full roof replacement. We fitted new flashing around the dormer and laid charcoal shingles to match the trim.',
			'Weathered brown shingles with curled edges and patch repairs on a Craftsman bungalow.',
			'New charcoal shingles around the bungalow’s double-window dormer.',
			'Alex W. · Berkeley',
			'I was torn between a patch and a new roof. Seeing photos of the old repairs helped me decide what to do and when to do it.',
		),
	);
	$age  = 0;
	foreach ( $work as $service => list( $title, $story, $before, $after, $name, $review ) ) {
		$id = entry( 'oak_project', $title, $story, ++$age );
		update_post_meta( $id, '_oak_service', $service );
		update_post_meta( $id, '_oak_before', photo( $service . '-before', $before, $id ) );
		update_post_meta( $id, '_oak_after', photo( $service . '-after', $after, $id ) );
		entry( 'oak_review', $name, $review, $age );
	}
	update_option(
		'oak_company',
		array(
			'name'     => 'Oakline',
			'area'     => 'Denver, CO',
			'phone'    => '(720) 555-0148',
			'email'    => 'hello@oakline.example',
			'zips'     => array( '80205', '80206', '80207', '80209', '80210', '80211', '80212', '80218', '80220', '80223' ),
			'kitchen'  => 'Custom cabinets, stone counters and layouts that give you room to cook.',
			'bathroom' => 'Walk-in showers, tilework and storage built around your daily routine.',
			'roofing'  => 'Leak repairs, new flashing and complete shingle roof replacements.',
		)
	);
	$intro = get_comment_delimited_block_content( 'core/paragraph', array(), '<p>Show us the project. We remodel kitchens and bathrooms and repair or replace roofs across Denver.</p>' );
	$home  = entry( 'page', 'Planning a renovation?', $intro );
	update_option( 'oak_home', $home );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
}

seed();
