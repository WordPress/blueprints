<?php
/**
 * Register bundled media and restore the catalog after the WXR import.
 * The export omits the original attachment IDs, product terms and prices.
 */
require '/wordpress/wp-load.php';
require __DIR__ . '/storefront.php';

// Attachment title => uploads path, original date, optional parent product slug.
$attachments = array(
	'woocommerce-placeholder'                     => array( 'woocommerce-placeholder.png', '2024-11-07 06:51:51' ),
	'Gemini_Generated_Image_eefvayeefvayeefv'     => array( '2024/11/Gemini_Generated_Image_eefvayeefvayeefv.jpeg', '2024-11-07 06:56:52' ),
	'davies-designs-studio-dufGTlUAGJ0-unsplash'  => array( '2024/11/davies-designs-studio-dufGTlUAGJ0-unsplash.jpg', '2024-11-07 08:05:56' ),
	'alexandra-gorn-9rmnzkmydSY-unsplash'         => array( '2024/11/alexandra-gorn-9rmnzkmydSY-unsplash-scaled.jpg', '2024-11-07 08:07:52' ),
	'jon-tyson-fIVD9x3JvDo-unsplash'              => array( '2024/11/jon-tyson-fIVD9x3JvDo-unsplash.jpg', '2024-11-07 08:08:33' ),
	'pariwat-pannium-S8daAB_nJSg-unsplash'        => array( '2024/11/pariwat-pannium-S8daAB_nJSg-unsplash-scaled.jpg', '2024-11-07 08:10:13' ),
	'Joburg Gold'                                 => array( '2024/11/Joburg-Gold.jpeg', '2024-11-07 08:17:33', 'joburg-gold' ),
	'Gemini_Generated_Image_x69a3kx69a3kx69a'     => array( '2024/11/Gemini_Generated_Image_x69a3kx69a3kx69a.jpeg', '2024-11-07 08:23:10' ),
	'Gemini_Generated_Image_oqcrsooqcrsooqcr'     => array( '2024/11/Gemini_Generated_Image_oqcrsooqcrsooqcr.jpeg', '2024-11-07 08:25:26', 'kiwi-black' ),
	'Gemini_Generated_Image_sn9i0xsn9i0xsn9i'     => array( '2024/11/Gemini_Generated_Image_sn9i0xsn9i0xsn9i.jpeg', '2024-11-07 08:26:00' ),
	'Gemini_Generated_Image_12p0db12p0db12p0'     => array( '2024/11/Gemini_Generated_Image_12p0db12p0db12p0.jpeg', '2024-11-07 08:28:03', 'london-fog' ),
	'Gemini_Generated_Image_adbrbladbrbladbr'     => array( '2024/11/Gemini_Generated_Image_adbrbladbrbladbr.jpeg', '2024-11-07 08:29:11' ),
	'Gemini_Generated_Image_ee8fukee8fukee8f'     => array( '2024/11/Gemini_Generated_Image_ee8fukee8fukee8f.jpeg', '2024-11-07 08:36:17', 'kiwi-black' ),
	'Gemini_Generated_Image_ycs91bycs91bycs9'     => array( '2024/11/Gemini_Generated_Image_ycs91bycs91bycs9.jpeg', '2024-11-07 08:38:15' ),
	'Gemini_Generated_Image_2bk9lm2bk9lm2bk9'     => array( '2024/11/Gemini_Generated_Image_2bk9lm2bk9lm2bk9.jpeg', '2024-11-07 09:17:27', 'composite' ),
	'Gemini_Generated_Image_ltl1y0ltl1y0ltl1'     => array( '2024/11/Gemini_Generated_Image_ltl1y0ltl1y0ltl1.jpeg', '2024-11-07 09:28:34' ),
	'Gemini_Generated_Image_bt4wbpbt4wbpbt4w'     => array( '2024/11/Gemini_Generated_Image_bt4wbpbt4wbpbt4w.jpeg', '2024-11-07 09:31:16' ),
	'Gemini_Generated_Image_wvkhqjwvkhqjwvkh'     => array( '2024/11/Gemini_Generated_Image_wvkhqjwvkhqjwvkh.jpeg', '2024-11-07 09:38:47' ),
	'Gemini_Generated_Image_q1vqd1q1vqd1q1vq'     => array( '2024/11/Gemini_Generated_Image_q1vqd1q1vqd1q1vq.jpeg', '2024-11-07 09:40:57' ),
	'gotta-go-fast'                               => array( '2024/11/gotta-go-fast.gif', '2024-11-20 12:41:17', 'rich-bait' ),
	'BrewCommerce_Hero'                           => array( '2024/11/BrewCommerce_Hero-1024x1024.jpeg', '2025-02-14 12:43:50' ),
	'Brew_Cog'                                    => array( '2025/03/Brew_Cog.jpeg', '2025-03-28 12:47:03', 'group-switcher' ),
	'coffee-bean-solid'                           => array( '2025/03/coffee-bean-solid.png', '2025-03-28 12:53:20' ),
	'cropped-coffee-bean-solid.png'               => array( '2025/03/cropped-coffee-bean-solid.png', '2025-03-28 12:53:29' ),
	'simple_bundle'                               => array( '2025/03/simple_bundle.png', '2025-03-31 19:02:39' ),
	'Gemini_Generated_Image_1zhc831zhc831zhc'     => array( '2025/04/Gemini_Generated_Image_1zhc831zhc831zhc.jpeg', '2025-04-09 13:29:49' ),
	'BrewCommerce_1kg_Bundle'                     => array( '2025/04/BrewCommerce_1kg_Bundle.jpeg', '2025-04-09 13:35:37' ),
	'BrewCommerceLogo_v2'                         => array( '2025/07/BrewCommerceLogo_v2.png', '2025-07-17 17:32:52' ),
	'BrewCommerceLogo_v2-w'                       => array( '2025/07/BrewCommerceLogo_v2-w.png', '2025-07-17 17:35:10' ),
	'BC_single'                                   => array( '2025/11/BC_single.webp', '2025-11-14 06:29:48' ),
	'BC_Bundles'                                  => array( '2024/11/BC_Bundles.webp', '2025-11-14 06:30:17' ),
	'BC_Subs'                                     => array( '2024/11/BC_Subs.webp', '2025-11-14 06:33:45' ),
);

/** Register the full-size file without generating intermediate images in WASM. */
function brewcommerce_register_attachment( $title, $file, $date, $product_slug = '' ) {
	$uploads  = wp_get_upload_dir();
	$path     = $uploads['basedir'] . '/' . $file;
	$url      = $uploads['baseurl'] . '/' . $file;
	$existing = attachment_url_to_postid( $url );
	if ( $existing ) {
		return $existing;
	}

	$size = wp_getimagesize( $path );
	if ( ! $size ) {
		throw new RuntimeException( "Missing or invalid bundled image: {$file}" );
	}

	$parent = $product_slug ? get_page_by_path( $product_slug, OBJECT, 'product' ) : null;
	$id     = wp_insert_attachment(
		array(
			'post_title'     => $title,
			'post_date'      => $date,
			'post_date_gmt'  => $date,
			'post_status'    => 'inherit',
			'post_mime_type' => $size['mime'],
			'guid'           => $url,
		),
		$path,
		$parent ? $parent->ID : 0,
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	wp_update_attachment_metadata(
		$id,
		array(
			'file'     => $file,
			'width'    => $size[0],
			'height'   => $size[1],
			'filesize' => wp_filesize( $path ),
			'sizes'    => array(),
		)
	);
	return $id;
}

$media = array();
foreach ( $attachments as $title => $attachment ) {
	$media[ $title ] = brewcommerce_register_attachment( $title, ...$attachment );
}

update_option( 'site_logo', $media['BrewCommerceLogo_v2'] );
set_theme_mod( 'custom_logo', $media['BrewCommerceLogo_v2'] );
update_option( 'woocommerce_placeholder_image', $media['woocommerce-placeholder'] );

// After WXR import, page IDs change. Update WooCommerce to use the correct pages.
$wc_pages = array(
	'woocommerce_shop_page_id'     => 'shop',
	'woocommerce_cart_page_id'     => 'cart',
	'woocommerce_checkout_page_id' => 'checkout',
	'woocommerce_myaccount_page_id' => 'my-account',
);

foreach ( $wc_pages as $option_name => $page_slug ) {
	$page = get_page_by_path( $page_slug );
	if ( ! $page ) {
		throw new RuntimeException( "Missing WooCommerce page: {$page_slug}" );
	}
	update_option( $option_name, $page->ID );
}

brewcommerce_setup_storefront( $media );
