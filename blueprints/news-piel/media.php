<?php
/**
 * Register the bundled WebP images and resolve the imported posts' image references.
 */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$photos = array(
	'about'     => 'Ava Wells holding a jar of moisturizer',
	'post-1-2'  => 'A woman applying white moisturizer to her cheek',
	'post-6'    => 'An open jar of face cream in sunlight',
	'post-4'    => 'A fingertip lifting a dab of cream from a jar',
	'post-5'    => 'Yellow serum splashing from a tube',
	'post-3'    => 'OURI bottles and boxes on a pale blue surface',
	'post-2'    => 'A fingertip applying balm to the lower lip',
	'post-1'    => 'An orange sunscreen bottle on sand',
	'product-1' => 'Orange Sunsai sunscreen bottle',
	'product-2' => 'White ULing dropper bottle',
	'product-3' => 'A hand holding a blue pump bottle',
	'product-4' => 'A jar of charcoal mask with its box',
);

$uploads = wp_upload_dir();
$ids     = array();
foreach ( $photos as $name => $alt ) {
	$file = $uploads['basedir'] . "/goodskin/$name.webp";
	if ( ! is_file( $file ) ) {
		throw new RuntimeException( "Missing Goodskin photo: $file" );
	}
	$id = wp_insert_attachment(
		array(
			'post_title'     => $alt,
			'post_mime_type' => 'image/webp',
			'post_status'    => 'inherit',
		),
		$file,
		0,
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	$ids[ $name ] = $id;
}

$stories = get_posts(
	array(
		'post_type'   => array( 'post', 'page' ),
		'meta_key'    => '_goodskin_feature',
		'numberposts' => -1,
	)
);
foreach ( $stories as $story ) {
	$name = get_post_meta( $story->ID, '_goodskin_feature', true );
	set_post_thumbnail( $story, $ids[ $name ] );

	$content = preg_replace_callback(
		'/<!-- goodskin:image ([a-z0-9-]+) -->/',
		static function ( $match ) use ( $ids, $photos ) {
			$id = $ids[ $match[1] ];
			return sprintf(
				'<!-- wp:image {"id":%1$d,"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/></figure>
<!-- /wp:image -->',
				$id,
				esc_url( wp_get_attachment_url( $id ) ),
				esc_attr( $photos[ $match[1] ] )
			);
		},
		$story->post_content
	);
	if ( $content !== $story->post_content ) {
		$updated = wp_update_post(
			array(
				'ID'           => $story->ID,
				'post_content' => wp_slash( $content ),
			),
			true
		);
		if ( is_wp_error( $updated ) ) {
			throw new RuntimeException( $updated->get_error_message() );
		}
	}
	delete_post_meta( $story->ID, '_goodskin_feature' );
}
