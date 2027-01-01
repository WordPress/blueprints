<?php
/**
 * Plugin Name: Block Editor Creator Lab
 * Description: Practice building a page in the WordPress block editor with five guided missions.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

const BLOCK_EDITOR_CREATOR_LAB_TITLE = 'Coastal Sketch Club';
const BLOCK_EDITOR_CREATOR_LAB_INTRO = 'Join us on Saturday for a sketch walk along the coast. Bring a friend and draw the lighthouse with us. Beginners are welcome!';

function block_editor_creator_lab_page() {
	$id = absint( get_option( 'block_editor_creator_lab_id' ) );
	if ( ! $id || 'page' !== get_post_type( $id ) || 'draft' !== get_post_status( $id ) ) {
		return 0;
	}
	return '1' === get_post_meta( $id, '_block_editor_creator_lab', true ) ? $id : 0;
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( $links ) {
	array_unshift( $links, sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin-post.php?action=block_editor_creator_lab' ) ),
		esc_html__( 'Open lab', 'block-editor-creator-lab' )
	) );
	return $links;
} );

add_action( 'admin_post_nopriv_block_editor_creator_lab', 'auth_redirect' );
add_action( 'admin_post_block_editor_creator_lab', static function () {
	$page_id = block_editor_creator_lab_page();
	if ( ! $page_id ) {
		wp_die( esc_html__( 'The project is no longer a draft. Run the Blueprint again to create another project.', 'block-editor-creator-lab' ), '', array( 'response' => 404 ) );
	}
	if ( ! current_user_can( 'edit_post', $page_id ) ) {
		wp_die( esc_html__( 'Your account cannot edit this project.', 'block-editor-creator-lab' ), '', array( 'response' => 403 ) );
	}
	wp_safe_redirect( get_edit_post_link( $page_id, 'raw' ) );
	exit;
} );

// The client-side upload pipeline can halve the editor viewport on high-density
// phones in Playground. Use WordPress's server-side processing for this draft only.
add_filter( 'wp_client_side_media_processing_enabled', static function ( $enabled ) {
	global $pagenow;
	if ( ! $enabled || 'post.php' !== $pagenow || ! isset( $_GET['post'] ) || ! is_string( $_GET['post'] ) ) {
		return $enabled;
	}
	$id = block_editor_creator_lab_page();
	return ! $id || absint( $_GET['post'] ) !== $id;
} );

// Mount the guide in Gutenberg itself so it can observe this document even in a sandboxed Playground.
add_action( 'enqueue_block_editor_assets', static function () {
	$page_id = block_editor_creator_lab_page();
	if ( ! $page_id || (int) get_the_ID() !== $page_id || ! current_user_can( 'edit_post', $page_id ) ) {
		return;
	}

	// Keep room for the guide while respecting explicit editor preferences.
	wp_add_inline_script( 'wp-edit-post', 'wp.data.dispatch("core/preferences").setDefaults("core", { isComplementaryAreaVisible: false });', 'before' );
	wp_enqueue_script( 'block-editor-creator-lab', plugins_url( 'lab.js', __FILE__ ), array( 'wp-edit-post', 'wp-dom-ready', 'wp-rich-text' ), '1.0.0', true );
	add_action( 'admin_footer', static function () use ( $page_id ) {
		require __DIR__ . '/lab.php';
	} );
} );

// Share the project typography between the editor canvas and the theme preview.
add_action( 'enqueue_block_assets', static function () {
	$id = block_editor_creator_lab_page();
	if ( ! $id || ( is_admin() ? (int) get_the_ID() : get_queried_object_id() ) !== $id ) {
		return;
	}
	wp_enqueue_style( 'block-editor-creator-lab', plugins_url( 'canvas.css', __FILE__ ), array(), '1.0.0' );
} );
