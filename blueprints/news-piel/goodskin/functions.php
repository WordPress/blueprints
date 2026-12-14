<?php
/**
 * Piel theme setup.
 */
add_action( 'after_setup_theme', function () {
	add_editor_style( 'style.css' );
	add_image_size( 'piel-story', 512 );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'piel', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );

// Give the lead photograph priority without preloading the rest of the grid.
add_filter( 'render_block_core/post-featured-image', function ( $html, $block ) {
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( 'img' ) ) {
		return $html;
	}
	if ( 'portrait' === ( $block['attrs']['className'] ?? '' ) ) {
		$tags->set_attribute( 'loading', 'eager' );
		$tags->set_attribute( 'fetchpriority', 'high' );
		$tags->set_attribute( 'sizes', '(max-width: 760px) 90vw, (max-width: 1726px) 46vw, 784px' );
	} elseif ( is_home() || is_archive() || is_search() ) {
		$tags->set_attribute( 'sizes', '(max-width: 560px) 90vw, (max-width: 900px) 44vw, (max-width: 1726px) 29vw, 496px' );
	}
	return $tags->get_updated_html();
}, 10, 2 );

// Core counts skipped posts when calculating the number of pages in an offset query.
add_filter( 'query_loop_block_query_vars', function ( $args, $block ) {
	if ( is_home() && ! empty( $block->context['query']['offset'] ) ) {
		$args['piel_skipped_posts'] = (int) $block->context['query']['offset'];
	}
	return $args;
}, 10, 2 );

add_filter( 'found_posts', function ( $count, $query ) {
	$skipped = (int) $query->get( 'piel_skipped_posts' );
	return $skipped ? max( 0, $count - $skipped ) : $count;
}, 10, 2 );

// The reviews and footer images sit below the fold on every screen.
add_filter( 'render_block_core/image', function ( $html, $block ) {
	if ( ! in_array( $block['attrs']['className'] ?? '', array( 'product-photo', 'footer-photo' ), true ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'img' ) ) {
		$tags->set_attribute( 'loading', 'lazy' );
		$tags->set_attribute( 'decoding', 'async' );
	}
	return $tags->get_updated_html();
}, 10, 2 );
