<?php
/**
 * Load the child theme styles on the storefront and in the block editor.
 */
add_action( 'after_setup_theme', function () {
	add_editor_style( 'style.css' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'stylish-press', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );
