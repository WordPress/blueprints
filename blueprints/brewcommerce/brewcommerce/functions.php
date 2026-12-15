<?php
/**
 * Load the same storefront styles on the front end and in the block editor.
 */
add_action(
	'enqueue_block_assets',
	static function () {
		wp_enqueue_style( 'brewcommerce', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);

// Keep the imported form editable if the demo is extended with Jetpack.
add_filter(
	'render_block_jetpack/contact-form',
	static function ( $content ) {
		if ( ! function_exists( 'wc_get_page_permalink' ) || WP_Block_Type_Registry::get_instance()->is_registered( 'jetpack/contact-form' ) ) {
			return $content;
		}

		return sprintf(
			'<p>This demo shop can’t receive messages. You can still <a href="%s">view your orders</a> or <a href="%s">browse the shop</a>.</p>',
			esc_url( wc_get_account_endpoint_url( 'orders' ) ),
			esc_url( wc_get_page_permalink( 'shop' ) )
		);
	}
);

// The parent product template still points to the original store's contact page.
add_filter(
	'render_block_core/paragraph',
	static function ( $content ) {
		return str_replace( 'https://brewcommerce.blog/?page_id=164', esc_url( home_url( '/contact/' ) ), $content );
	}
);
