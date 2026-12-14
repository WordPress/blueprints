<?php
/**
 * Plugin Name: Slide Deck Studio
 * Description: Block-based presentations and reusable slide layouts for Playground.
 * Version: 1.5.0
 * License: GPL-2.0-or-later
 * Text Domain: slide-deck
 */

namespace Playground\Slides;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/patterns.php';

// Called once by the Blueprint, never by ordinary plugin activation.
function setup_gallery() {
	$id = (int) get_option( 'pg_studio_gallery' );
	if ( ! $id || ! get_post( $id ) ) {
		$id = wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => __( 'Slide Deck Studio', 'slide-deck' ),
		), true );
		if ( is_wp_error( $id ) ) {
			throw new \RuntimeException( $id->get_error_message() );
		}
		update_option( 'pg_studio_gallery', $id );
	}
	update_option( 'page_on_front', $id );
	update_option( 'show_on_front', 'page' );
}

function transitions() {
	return array(
		'none'  => __( 'None', 'slide-deck' ),
		'fade'  => __( 'Fade', 'slide-deck' ),
		'slide' => __( 'Slide', 'slide-deck' ),
		'zoom'  => __( 'Zoom', 'slide-deck' ),
	);
}

add_action( 'init', function () {
	register_post_type( 'pg_deck', array(
		'labels'       => array(
			'name'          => __( 'Presentations', 'slide-deck' ),
			'singular_name' => __( 'Presentation', 'slide-deck' ),
			'add_new_item'  => __( 'Add presentation', 'slide-deck' ),
			'view_item'     => __( 'View presentation', 'slide-deck' ),
			'edit_item'     => __( 'Edit presentation', 'slide-deck' ),
		),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-slides',
		'template'     => array(
			array( 'core/group', array(
				'className' => 'pg-slide pg-title pg-plain',
				'metadata'  => array( 'name' => __( 'Title', 'slide-deck' ) ),
			), array( array( 'core/heading', array( 'placeholder' => __( 'Your title', 'slide-deck' ) ) ) ) ),
		),
		'rewrite'      => false,
		'supports'     => array( 'title', 'editor', 'author', 'revisions', 'custom-fields' ),
	) );

	register_post_meta( 'pg_deck', 'pg_transition', array(
		'type'              => 'string',
		'single'            => true,
		'default'           => 'none',
		'revisions_enabled' => true,
		'show_in_rest'      => array( 'schema' => array( 'enum' => array_keys( transitions() ) ) ),
		'sanitize_callback' => static function ( $value ) {
			return is_string( $value ) && isset( transitions()[ $value ] ) ? $value : 'none';
		},
	) );

	register_block_pattern_category( 'pg-slides', array( 'label' => __( 'Slides', 'slide-deck' ) ) );
	foreach ( layouts() as $slug => $layout ) {
		register_block_pattern( 'slide-deck/' . $slug, array(
			'title'         => $layout[0],
			'content'       => slide( $slug ),
			'categories'    => array( 'pg-slides' ),
			'postTypes'     => array( 'pg_deck' ),
			'viewportWidth' => 800,
		) );
	}
} );

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=pg_deck',
		__( 'Slide Deck Studio', 'slide-deck' ),
		__( 'Template gallery', 'slide-deck' ),
		'edit_posts',
		home_url( '/' )
	);
} );

// Only independent, multi-slide patterns are whole-deck templates.
function my_templates( $id = 0 ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	$templates = array();
	$patterns  = get_posts( array(
		'post_type'      => 'wp_block',
		'post__in'       => $id ? array( $id ) : array(),
		'posts_per_page' => -1,
		'meta_key'       => 'wp_pattern_sync_status',
		'meta_value'     => 'unsynced',
		'author'         => get_current_user_id(),
	) );
	foreach ( $patterns as $pattern ) {
		if ( ! str_contains( $pattern->post_content, 'pg-slide' ) ) {
			continue;
		}
		$slide_count = 0;
		foreach ( parse_blocks( $pattern->post_content ) as $block ) {
			if ( null === $block['blockName'] && '' === trim( $block['innerHTML'] ) ) {
				continue;
			}
			if ( 'core/group' !== $block['blockName'] || ! preg_match( '/(?:^|\s)pg-slide(?:\s|$)/', $block['attrs']['className'] ?? '' ) ) {
				continue 2;
			}
			++$slide_count;
		}
		if ( $slide_count >= 2 ) {
			$templates[ 'pattern-' . $pattern->ID ] = array(
				'name'        => $pattern->post_title,
				'slide_count' => $slide_count,
				'content'     => $pattern->post_content,
			);
		}
	}
	return $templates;
}

add_action( 'admin_post_pg_create_deck', function () {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You cannot create presentations.', 'slide-deck' ), '', 403 );
	}
	check_admin_referer( 'pg_create_deck' );
	$key = sanitize_key( wp_unslash( $_POST['template'] ?? '' ) );
	if ( 'starter' === $key ) {
		$key = sanitize_key( wp_unslash( $_POST['starter'] ?? '' ) );
	}
	$decks = array();
	if ( preg_match( '/^pattern-([1-9][0-9]*)$/', $key, $matches ) ) {
		$decks = my_templates( (int) $matches[1] );
	} elseif ( 'blank' !== $key ) {
		$decks = starters();
	}
	$decks['blank'] = array(
		'name'   => __( 'Untitled presentation', 'slide-deck' ),
		'slides' => array( slide( 'title', array( '', __( 'Your title', 'slide-deck' ), __( 'Your name', 'slide-deck' ) ) ) ),
	);
	if ( ! isset( $decks[ $key ] ) ) {
		wp_die( esc_html__( 'Template unavailable. Return to the gallery and try again.', 'slide-deck' ), '', 400 );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'pg_deck',
		'post_status'  => 'draft',
		'post_title'   => $decks[ $key ]['name'],
		'post_content' => $decks[ $key ]['content'] ?? implode( "\n\n", $decks[ $key ]['slides'] ),
	) ), true );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
	exit;
} );

function is_gallery() {
	return is_page() && get_queried_object_id() === (int) get_option( 'pg_studio_gallery' );
}

// Hide the toolbar before WordPress queues its icons, CSS and scripts.
add_action( 'wp', function () {
	if ( is_gallery() || is_singular( 'pg_deck' ) ) {
		show_admin_bar( false );
	}
} );

add_filter( 'template_include', function ( $template ) {
	if ( ! is_gallery() && ! is_singular( 'pg_deck' ) ) {
		return $template;
	}
	if ( is_gallery() ) {
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Sign in as an editor to use the studio.', 'slide-deck' ), '', 403 );
		}
	}
	wp_enqueue_style( 'pg-studio', plugins_url( 'studio.css', __FILE__ ), array(), '1.5' );
	wp_enqueue_script( 'pg-studio', plugins_url( 'studio.js', __FILE__ ), array(), '1.4', true );
	return __DIR__ . '/view.php';
} );

function deck_editor() {
	return is_admin() && get_current_screen() && 'pg_deck' === get_current_screen()->post_type;
}

add_action( 'enqueue_block_assets', function () {
	if ( deck_editor() || ( ! is_admin() && ( is_gallery() || is_singular( 'pg_deck' ) ) ) ) {
		wp_enqueue_style( 'pg-slides', plugins_url( 'slides.css', __FILE__ ), array(), '1.3' );
	}
} );

add_action( 'enqueue_block_editor_assets', function () {
	if ( ! deck_editor() ) {
		return;
	}
	wp_enqueue_script( 'pg-editor', plugins_url( 'editor.js', __FILE__ ), array( 'wp-plugins', 'wp-element', 'wp-editor', 'wp-components', 'wp-data', 'wp-i18n' ), '1.4', true );
	wp_set_script_translations( 'pg-editor', 'slide-deck' );
	wp_localize_script( 'pg-editor', 'pgStudio', array(
		'gallery'     => home_url( '/' ),
		'transitions' => transitions(),
	) );
} );
