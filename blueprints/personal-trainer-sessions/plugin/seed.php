<?php
/**
 * Set up an editable demo in a fresh Playground.
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

/**
 * Import a bundled photo and set it as the featured image.
 *
 * @param string $file      Filename without the WebP extension.
 * @param string $title     Attachment title.
 * @param string $alt       Image description.
 * @param int    $parent_id Post or page that owns the image.
 * @return int Attachment ID.
 * @throws \RuntimeException If upload or attachment creation fails.
 */
function import_photo( string $file, string $title, string $alt, int $parent_id ): int {
	$name = $file . '.webp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a bundled WebP from the local plugin directory.
	$copy = wp_upload_bits( $name, null, file_get_contents( __DIR__ . '/images/' . $name ) );
	if ( $copy['error'] ) {
		throw new \RuntimeException( esc_html( $copy['error'] ) );
	}
	$id = wp_insert_attachment(
		array(
			'post_title'     => $title,
			'post_status'    => 'inherit',
			'post_mime_type' => 'image/webp',
		),
		$copy['file'],
		$parent_id,
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new \RuntimeException( esc_html( $id->get_error_message() ) );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $copy['file'] ) );
	set_post_thumbnail( $parent_id, $id );
	return $id;
}

/**
 * Build the editable class gallery.
 *
 * @param int[] $categories Category IDs keyed by class type.
 * @return string Serialized Query Loop block.
 */
function gallery_blocks( array $categories ): string {
	$query = array(
		'queryId'   => 1,
		'query'     => array(
			'perPage'  => 6,
			'pages'    => 0,
			'offset'   => 0,
			'postType' => 'post',
			'order'    => 'desc',
			'orderBy'  => 'date',
			'author'   => '',
			'search'   => '',
			'exclude'  => array(),
			'sticky'   => 'ignore',
			'inherit'  => false,
			'taxQuery' => array( 'category' => array_values( $categories ) ),
		),
		'className' => 'pt-gallery',
	);
	$photo = get_comment_delimited_block_content( 'core/post-featured-image', array( 'className' => 'pt-photo' ), '' );
	$loop  = get_comment_delimited_block_content(
		'core/post-template',
		array(
			'layout' => array(
				'type'        => 'grid',
				'columnCount' => 3,
			),
		),
		$photo
	);
	return get_comment_delimited_block_content( 'core/query', $query, '<div class="wp-block-query pt-gallery">' . $loop . '</div>' );
}

/**
 * Set up the trainer page, photos, schedule and reviews once.
 *
 * @throws \RuntimeException If sample content cannot be created.
 */
function seed() {
	if ( get_option( 'pt_page' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$photos     = array(
		'strength'     => array(
			'Finding a comfortable depth in the goblet squat.',
			'Three students hold kettlebells at their chests during a group squat.',
		),
		'private'      => array(
			'Slowing down the row to work on shoulder control.',
			'Maya watches a student pull a dumbbell toward his ribs with one hand braced on a bench.',
		),
		'conditioning' => array(
			'Short bursts on the ropes between partner rounds.',
			'A student in a blue tank top sends alternating waves down two battle ropes.',
		),
	);
	$categories = array();
	foreach ( $photos as $type => list( $caption, $alt ) ) {
		$title = types()[ $type ]['name'];
		$term  = wp_insert_term( $title, 'category', array( 'slug' => 'session-' . $type ) );
		if ( is_wp_error( $term ) && 'term_exists' !== $term->get_error_code() ) {
			throw new \RuntimeException( esc_html( $term->get_error_message() ) );
		}
		$categories[ $type ] = (int) ( is_wp_error( $term ) ? $term->get_error_data() : $term['term_id'] );
		$post                = wp_insert_post(
			array(
				'post_title'     => $caption,
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post_author'    => 1,
				'post_date'      => current_datetime()->modify( '-' . count( $categories ) . ' days' )->format( 'Y-m-d H:i:s' ),
				'post_category'  => array( $categories[ $type ] ),
				'comment_status' => 'closed',
			),
			true
		);
		if ( is_wp_error( $post ) ) {
			throw new \RuntimeException( esc_html( $post->get_error_message() ) );
		}
		import_photo( $type, $title, $alt, $post );
	}
	update_option( 'pt_categories', $categories );
	$page = wp_insert_post(
		array(
			'post_title'   => 'Train with Maya Reed',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_content' => gallery_blocks( $categories ),
		),
		true
	);
	if ( is_wp_error( $page ) ) {
		throw new \RuntimeException( esc_html( $page->get_error_message() ) );
	}
	import_photo( 'maya', 'Maya Reed', 'Maya smiles from a bench in the sunlit strength studio.', $page );
	update_option(
		'pt_profile',
		array(
			'name'    => 'Maya Reed',
			'city'    => 'Austin, TX',
			'intro'   => 'I’m Maya Reed, a personal trainer in East Austin. Join a small group or work with me one-on-one to build strength at your own pace.',
			'email'   => 'maya@example.org',
			'phone'   => '(512) 555-0146',
			'address' => 'Eastside Studio, 1600 E 5th St, Austin, TX',
		)
	);
	seed_schedule();
	seed_reviews();
	update_option( 'pt_page', $page );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page );
}

seed();
