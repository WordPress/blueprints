<?php
/**
 * Seed a fresh Playground. This file runs once, outside the document root.
 *
 * @package Flipside
 */

defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';

/**
 * Fail the Blueprint with the original WordPress error.
 *
 * @param mixed $result WordPress API return value.
 * @return mixed
 * @throws RuntimeException For a WordPress error.
 */
function flipside_check( $result ) {
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( esc_html( $result->get_error_message() ) );
	}
	return $result;
}

/**
 * Import bundled artwork or audio into the media library.
 *
 * @param string $name Media filename.
 * @param string $alt Alternative text for images.
 * @return int Attachment ID.
 */
function flipside_media( $name, $alt = '' ) {
	$file = array(
		'name'     => $name,
		'tmp_name' => __DIR__ . '/' . $name,
	);
	$id   = flipside_check( media_handle_sideload( $file, 0 ) );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return $id;
}

/**
 * Build a simple product for the caller to customize and save.
 *
 * @param string $sku Product code.
 * @param string $name Release title.
 * @param string $description Short product description.
 * @param string $price Regular price in decimal notation.
 * @param int    $image Attachment ID.
 * @return WC_Product_Simple
 */
function flipside_product( $sku, $name, $description, $price, $image ) {
	$product = new WC_Product_Simple();
	$product->set_sku( $sku );
	$product->set_name( $name );
	$product->set_short_description( $description );
	$product->set_regular_price( $price );
	$product->set_image_id( $image );
	$product->set_status( 'publish' );
	return $product;
}

/**
 * Create an Elementor widget definition.
 *
 * @param string $type Widget type.
 * @param array  $settings Widget controls.
 * @return array
 */
function flipside_widget( $type, $settings ) {
	return array(
		'id'         => Elementor\Utils::generate_random_string(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

/**
 * Group widgets in a full-width Elementor container.
 *
 * @param string $css_class Storefront class.
 * @param array  $children Nested elements.
 * @param array  $settings Elementor layout and style controls.
 * @return array
 */
function flipside_container( $css_class, $children, $settings ) {
	return array(
		'id'       => Elementor\Utils::generate_random_string(),
		'elType'   => 'container',
		'settings' => $settings + array(
			'content_width' => 'full',
			'css_classes'   => $css_class,
		),
		'elements' => $children,
	);
}

$admin = get_user_by( 'login', 'admin' );
if ( ! $admin || ! user_can( $admin, 'manage_options' ) ) {
	throw new RuntimeException( 'The Playground administrator cannot configure this store.' );
}
wp_set_current_user( $admin->ID );
delete_transient( 'elementor_activation_redirect' );
WC_Install::create_pages();

// A worldwide shipping method and the offline payment option allow test orders.
$zone = new WC_Shipping_Zone( 0 );
$zone->add_shipping_method( 'free_shipping' );

$vinyl   = flipside_check( wp_insert_term( 'Vinyl', 'product_cat' ) );
$digital = flipside_check( wp_insert_term( 'Downloads', 'product_cat' ) );

$lp = flipside_product(
	'FLIP-001',
	'Phase Shift',
	'Mira Vale blends deep house and dub on her debut LP. Six tracks on 12-inch black vinyl, cut at 33⅓ RPM.',
	'24.99',
	flipside_media( 'phase-shift.webp', 'Blue Phase Shift sleeve with overlapping ivory rings' )
);
$lp->set_manage_stock( true );
$lp->set_stock_quantity( 50 );
$lp->set_category_ids( array( $vinyl['term_id'] ) );
$lp->save();

$single = flipside_product(
	'FLIP-002',
	'After Hours',
	'A two-track 7-inch single by Leni. A warm disco cut on side A and a stripped-back dub on the flip.',
	'12.50',
	flipside_media( 'after-hours.webp', 'Pink After Hours sleeve with a red pinwheel' )
);
$single->set_sale_price( '9.99' );
$single->set_manage_stock( true );
$single->set_stock_quantity( 25 );
$single->set_category_ids( array( $vinyl['term_id'] ) );
$single->save();

$uploads = wp_get_upload_dir();
$folder  = $uploads['basedir'] . '/woocommerce_uploads';
wp_mkdir_p( $folder );
if ( ! copy( __DIR__ . '/loop-form.wav', $folder . '/loop-form.wav' ) ) {
	throw new RuntimeException( 'Could not copy the sample loop.' );
}

$download = new WC_Product_Download();
$download->set_id( wp_generate_uuid4() );
$download->set_name( 'Loop Form (WAV)' );
$download->set_file( $uploads['baseurl'] . '/woocommerce_uploads/loop-form.wav' );

$loop = flipside_product(
	'FLIP-003',
	'Loop Form',
	'A one-bar drum and bass loop from the Flipside studio. Download the mono WAV and drop it into a session at 120 BPM.',
	'7.00',
	flipside_media( 'loop-form.webp', 'Acid green Loop Form artwork with a black spiral' )
);
$loop->set_virtual( true );
$loop->set_downloadable( true );
$loop->set_downloads( array( $download ) );
$loop->set_category_ids( array( $digital['term_id'] ) );
$loop->save();

// Use standard Elementor widgets so the homepage remains editable without Pro.
$pressing = flipside_media( 'pressing.webp', 'Phase Shift by Mira Vale on black vinyl' );
$intro    = flipside_container(
	'flip-intro',
	array(
		flipside_widget(
			'heading',
			array(
				'_title'      => 'Release title',
				'title'       => $lp->get_name(),
				'header_size' => 'h1',
			)
		),
		flipside_widget(
			'text-editor',
			array(
				'_title' => 'Artist and pressing',
				'editor' => '<p>Mira Vale’s debut LP.<br>Six deep house cuts on 12-inch vinyl.</p>',
			)
		),
		flipside_widget(
			'shortcode',
			array(
				'_title'    => 'Live price and cart button',
				'shortcode' => '[add_to_cart id="' . $lp->get_id() . '" style=""]',
			)
		),
	),
	array(
		'_title'                  => 'Record details',
		'width'                   => array(
			'unit' => '%',
			'size' => 39,
		),
		'width_mobile'            => array(
			'unit' => '%',
			'size' => 100,
		),
		'flex_align_items_mobile' => 'center',
	)
);
$hero     = flipside_container(
	'flip-feature',
	array(
		$intro,
		flipside_widget(
			'image',
			array(
				'_title'     => 'Sleeve and product link',
				'image'      => array(
					'id'  => $pressing,
					'url' => wp_get_attachment_url( $pressing ),
				),
				'image_size' => 'full',
				'link_to'    => 'custom',
				'link'       => array( 'url' => $lp->get_permalink() ),
			)
		),
	),
	array(
		'_title'                => 'Featured record',
		'background_background' => 'classic',
		'background_color'      => '#ff622f',
		'flex_direction'        => 'row',
		'flex_direction_mobile' => 'column-reverse',
		'flex_align_items'      => 'center',
	)
);

// The public preview is separate from the WAV delivered with an order.
$audio_preview = flipside_media( 'loop-form-preview.mp3' );
$player        = flipside_container(
	'flip-listen',
	array(
		flipside_widget(
			'image',
			array(
				'_title'     => 'Loop artwork',
				'image'      => array(
					'id'  => $loop->get_image_id(),
					'url' => wp_get_attachment_url( $loop->get_image_id() ),
				),
				'image_size' => 'thumbnail',
			)
		),
		flipside_widget(
			'heading',
			array(
				'title'       => $loop->get_name(),
				'header_size' => 'h2',
				'title_color' => '#faf8ee',
			)
		),
		flipside_widget(
			'shortcode',
			array(
				'_title'    => 'Audio preview',
				'shortcode' => '[audio mp3="' . esc_url_raw( wp_get_attachment_url( $audio_preview ) ) . '" preload="metadata"]',
			)
		),
		flipside_widget(
			'button',
			array(
				'text'                          => 'Get the WAV',
				'link'                          => array( 'url' => $loop->get_permalink() ),
				'background_color'              => '#faf8ee',
				'button_text_color'             => '#171611',
				'hover_color'                   => '#171611',
				'button_background_hover_color' => '#ff622f',
			)
		),
	),
	array(
		'_title'                => 'Listening station',
		'background_background' => 'classic',
		'background_color'      => '#171611',
	)
);

$catalog = flipside_container(
	'flip-catalog',
	array(
		flipside_widget(
			'heading',
			array(
				'title'       => 'In the crates',
				'header_size' => 'h2',
			)
		),
		flipside_widget(
			'shortcode',
			array(
				'_title'    => 'WooCommerce catalog',
				'shortcode' => '[products limit="3" columns="3" orderby="id" order="ASC"]',
			)
		),
	),
	array( '_title' => 'Record catalog' )
);

$home  = flipside_check(
	Elementor\Plugin::$instance->documents->create(
		'wp-page',
		array(
			'post_title'  => 'Home',
			'post_status' => 'publish',
		)
	)
);
$saved = $home->save(
	array(
		'elements' => array( $hero, $player, $catalog ),
		'settings' => array( 'template' => 'elementor_header_footer' ),
	)
);
if ( ! $saved ) {
	throw new RuntimeException( 'Elementor could not save the storefront.' );
}
$home->set_is_built_with_elementor( true );
update_option( 'page_on_front', $home->get_main_id() );
update_option( 'show_on_front', 'page' );

// Save a reusable copy, independent of edits to the live homepage.
flipside_check(
	Elementor\Plugin::$instance->templates_manager->get_source( 'local' )->save_item(
		array(
			'type'    => 'container',
			'title'   => 'Flipside listening station',
			'content' => array( $player ),
		)
	)
);

$store_menu = flipside_check( wp_create_nav_menu( 'Store' ) );
foreach ( array( 'shop', 'myaccount', 'cart' ) as $store_page ) {
	flipside_check(
		wp_update_nav_menu_item(
			$store_menu,
			0,
			array(
				'menu-item-object'    => 'page',
				'menu-item-object-id' => wc_get_page_id( $store_page ),
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			)
		)
	);
}
$locations = get_registered_nav_menus();
if ( $locations ) {
	set_theme_mod( 'nav_menu_locations', array( array_key_first( $locations ) => $store_menu ) );
}

if ( ! copy( __DIR__ . '/anton.woff2', $uploads['basedir'] . '/anton.woff2' ) ) {
	throw new RuntimeException( 'Could not copy the display font.' );
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled stylesheet.
$css = file_get_contents( __DIR__ . '/store.css' );
flipside_check( wp_update_custom_css_post( str_replace( 'ANTON_URL', esc_url_raw( $uploads['baseurl'] . '/anton.woff2' ), $css ) ) );
flush_rewrite_rules( false );
