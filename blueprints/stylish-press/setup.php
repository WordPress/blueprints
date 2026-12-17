<?php
/**
 * Finish the sample catalog after Playground imports the WXR files.
 */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$home = get_page_by_path( 'home' );
if ( $home ) {
	update_option( 'page_on_front', $home->ID );
	update_option( 'show_on_front', 'page' );
}

// WXR remaps individual thumbnail IDs, but not WooCommerce's lists of IDs.
foreach ( array( 'logo-collection', 'hoodie', 'v-neck-t-shirt' ) as $slug ) {
	$product = wc_get_product( get_page_by_path( $slug, OBJECT, 'product' ) );
	if ( $product instanceof WC_Product_Grouped ) {
		$product->set_children(
			get_posts(
				array(
					'post_type'     => 'product',
					'post_name__in' => array( 'hoodie-with-logo', 't-shirt-with-logo', 'beanie-with-logo' ),
					'orderby'       => 'post_name__in',
					'fields'        => 'ids',
				)
			)
		);
	}

	$images = array_map( 'get_post_thumbnail_id', $product->get_children() );
	$product->set_gallery_image_ids( array_diff( $images, array( $product->get_image_id() ) ) );
	$product->save();
}

// The WXR importer bypasses WooCommerce's price and stock index.
$store = WC_Data_Store::load( 'product' );
$ids   = get_posts(
	array(
		'post_type'   => array( 'product', 'product_variation' ),
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $ids as $id ) {
	$store->refresh_product_lookup_table( $id );
}

// Import the new illustrations directly from the bundle.
$accessories = get_term_by( 'slug', 'accessories', 'product_cat' );
$items       = array(
	'lilac-headphones' => array(
		'name'  => 'Lilac Headphones',
		'price' => '129',
		'order' => 3,
		'alt'   => 'Lilac over-ear headphones with charcoal cushions',
		'copy'  => 'The lilac band matches the outer shells. A small switch sits at the bottom of the right ear cup.',
	),
	'crescent-bag'     => array(
		'name'  => 'Crescent Bag',
		'price' => '65',
		'order' => 6,
		'alt'   => 'Pistachio green sling bag with an olive strap and a coral zip pull',
		'copy'  => 'Wear the bag across your chest or sling it over one shoulder. The zip follows the curve of the bag.',
	),
);

foreach ( $items as $slug => $item ) {
	$file  = array(
		'name'     => $slug . '.jpg',
		'tmp_name' => __DIR__ . '/' . $slug . '.jpg',
	);
	$image = media_handle_sideload( $file, 0, $item['name'] );
	if ( is_wp_error( $image ) ) {
		throw new RuntimeException( $image->get_error_message() );
	}
	update_post_meta( $image, '_wp_attachment_image_alt', $item['alt'] );

	$product = new WC_Product_Simple();
	$product->set_name( $item['name'] );
	$product->set_slug( $slug );
	$product->set_sku( 'sp-' . $slug );
	$product->set_regular_price( $item['price'] );
	$product->set_menu_order( $item['order'] );
	$product->set_short_description( $item['alt'] . '.' );
	$product->set_description( $item['copy'] );
	$product->set_image_id( $image );
	$product->set_category_ids( array( $accessories->term_id ) );
	$product->save();
}

flush_rewrite_rules();
