<?php
/**
 * Plugin Name: Slide Deck Studio
 * Description: Block-based presentations and reusable slide layouts for Playground.
 * Version: 1.7.0
 * License: GPL-2.0-or-later
 * Text Domain: slide-deck
 */

namespace Playground\Slides;

defined( 'ABSPATH' ) || exit;
const VERSION = '1.7.0';
require_once __DIR__ . '/patterns.php';
require_once __DIR__ . '/presentation-plan.php';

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
				'className' => 'pg-slide pg-title',
				'metadata'  => array( 'name' => __( 'Title', 'slide-deck' ) ),
			), array( array( 'core/heading', array( 'placeholder' => __( 'Your title', 'slide-deck' ) ) ) ) ),
		),
		'rewrite'      => false,
		'supports'     => array( 'title', 'editor', 'author', 'revisions', 'custom-fields' ),
	) );

	foreach ( array( 'pg_design' => designs(), 'pg_transition' => transitions() ) as $key => $options ) {
		$default = 'pg_design' === $key ? '' : 'none';
		$values  = array_keys( $options + array( $default => '' ) );
		register_post_meta( 'pg_deck', $key, array(
			'type'              => 'string',
			'single'            => true,
			'default'           => $default,
			'revisions_enabled' => true,
			'show_in_rest'      => array( 'schema' => array( 'enum' => $values ) ),
			'sanitize_callback' => static function ( $value ) use ( $values, $default ) {
				return in_array( $value, $values, true ) ? $value : $default;
			},
		) );
	}

	register_block_pattern_category( 'pg-slides', array( 'label' => __( 'Slides', 'slide-deck' ) ) );
	$settings = array(
		'categories'    => array( 'pg-slides' ),
		'postTypes'     => array( 'pg_deck' ),
		'viewportWidth' => 800,
	);
	$patterns = array();
	foreach ( layouts() as $slug => $layout ) {
		$patterns[ $slug ] = slide( $slug );
		register_block_pattern( 'slide-deck/' . $slug, $settings + array(
			'title'   => $layout[0],
			'content' => $patterns[ $slug ],
		) );
	}
	$outline = array( 'title', 'portrait', 'content', 'question', 'closing' );
	register_block_pattern( 'slide-deck/talk', $settings + array(
		'title'   => __( 'Five-slide talk', 'slide-deck' ),
		'content' => implode( "\n\n", array_map( static fn( $slug ) => $patterns[ $slug ], $outline ) ),
	) );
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
	$key    = sanitize_key( wp_unslash( $_POST['template'] ?? '' ) );
	check_admin_referer( 'pg_create_deck', 'presentation-plan' === $key ? 'pg_plan_nonce' : '_wpnonce' );
	$design = sanitize_key( wp_unslash( $_POST['design'] ?? '' ) );
	if ( ! isset( designs()[ $design ] ) ) {
		wp_die( esc_html__( 'Choose a deck style and try again.', 'slide-deck' ), '', 400 );
	}
	if ( 'starter' === $key ) {
		$starter = sanitize_key( wp_unslash( $_POST['starter'] ?? '' ) );
		$deck    = starters()[ $starter ] ?? null;
		if ( $deck ) {
			$name    = $deck['name'];
			$content = implode( "\n\n", array_map( __NAMESPACE__ . '\starter_slide', $deck['slides'] ) );
		}
	} elseif ( 'presentation-plan' === $key ) {
		$raw  = $_POST['presentation_plan'] ?? '';
		$plan = parse_presentation_plan( is_string( $raw ) ? wp_unslash( $raw ) : '' );
		if ( is_wp_error( $plan ) ) {
			wp_die( esc_html( $plan->get_error_message() ), '', 400 );
		}
		$name    = wp_strip_all_tags( $plan['title'] );
		if ( '' === $name ) {
			$name = __( 'Untitled presentation', 'slide-deck' );
		}
		$content = presentation_plan_content( $plan );
	} elseif ( 'blank' === $key ) {
		$name    = __( 'Untitled presentation', 'slide-deck' );
		$content = slide( 'title', array( '', __( 'Your title', 'slide-deck' ), __( 'Your name', 'slide-deck' ) ) );
	} elseif ( preg_match( '/^pattern-([1-9][0-9]*)$/', $key, $matches ) ) {
		$deck    = my_templates( (int) $matches[1] )[ $key ] ?? null;
		$name    = $deck['name'] ?? '';
		$content = $deck['content'] ?? null;
	}
	if ( ! isset( $content ) ) {
		wp_die( esc_html__( 'Template unavailable. Return to the gallery and try again.', 'slide-deck' ), '', 400 );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'pg_deck',
		'post_status'  => 'draft',
		'post_title'   => $name,
		'post_content' => $content,
		'meta_input'   => array( 'pg_design' => $design ) + ( isset( $plan ) ? array( '_pg_presentation_plan' => $plan ) : array() ),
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
	wp_enqueue_style( 'pg-studio', plugins_url( 'studio.css', __FILE__ ), array(), VERSION );
	wp_enqueue_script( 'pg-studio', plugins_url( 'studio.js', __FILE__ ), array(), VERSION, true );
	return __DIR__ . '/view.php';
} );

// Apply the design at render time. A copied Group keeps only its layout.
add_filter( 'render_block_core/group', function ( $html, $block ) {
	if ( ! is_singular( 'pg_deck' ) || ! str_contains( $block['attrs']['className'] ?? '', 'pg-slide' ) ) {
		return $html;
	}
	$design = get_post_meta( get_queried_object_id(), 'pg_design', true );
	$tags   = new \WP_HTML_Tag_Processor( $html );
	if ( $design && $tags->next_tag( array( 'class_name' => 'pg-slide' ) ) ) {
		$tags->set_attribute( 'data-design', $design );
		return $tags->get_updated_html();
	}
	return $html;
}, 10, 2 );

function deck_editor() {
	return is_admin() && get_current_screen() && 'pg_deck' === get_current_screen()->post_type;
}

add_action( 'enqueue_block_assets', function () {
	if ( deck_editor() || ( ! is_admin() && ( is_gallery() || is_singular( 'pg_deck' ) ) ) ) {
		wp_enqueue_style( 'pg-slides', plugins_url( 'slides.css', __FILE__ ), array(), VERSION );
	}
} );

add_action( 'enqueue_block_editor_assets', function () {
	if ( ! deck_editor() ) {
		return;
	}
	wp_enqueue_script( 'pg-editor', plugins_url( 'editor.js', __FILE__ ), array( 'wp-hooks', 'wp-plugins', 'wp-element', 'wp-editor', 'wp-components', 'wp-data', 'wp-i18n' ), VERSION, true );
	wp_set_script_translations( 'pg-editor', 'slide-deck' );
	wp_localize_script( 'pg-editor', 'pgStudio', array(
		'gallery'     => home_url( '/' ),
		'designs'     => array( '' => __( 'Original slide styles', 'slide-deck' ) ) + designs(),
		'transitions' => transitions(),
	) );
} );
