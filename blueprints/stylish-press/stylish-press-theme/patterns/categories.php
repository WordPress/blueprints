<?php
/**
 * Title: Shop categories
 * Slug: stylish-press/categories
 * Inserter: no
 */

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:navigation {"overlayMenu":"never","ariaLabel":"Shop categories","className":"sp-categories","layout":{"type":"flex"}} -->
<!-- wp:navigation-link {"label":"Shop all","url":<?php echo wp_json_encode( wc_get_page_permalink( 'shop' ) ); ?>,"kind":"custom"} /-->
<?php
foreach ( array( 'hoodies' => 'Hoodies', 'tshirts' => 'Tees', 'accessories' => 'Accessories', 'music' => 'Music' ) as $slug => $label ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		echo get_comment_delimited_block_content( 'core/navigation-link', array(
			'label' => $label,
			'type'  => 'product_cat',
			'kind'  => 'taxonomy',
			'id'    => $term->term_id,
			'url'   => get_term_link( $term ),
		), '' );
	}
}
?>
<!-- /wp:navigation -->
