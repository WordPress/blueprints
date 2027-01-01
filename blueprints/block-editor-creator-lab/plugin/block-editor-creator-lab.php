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
	require __DIR__ . '/lab.php';
	exit;
} );

// Leave room for the guide. Respect explicit editor preferences and other pages.
add_action( 'enqueue_block_editor_assets', static function () {
	$id = block_editor_creator_lab_page();
	if ( $id && (int) get_the_ID() === $id ) {
		wp_add_inline_script( 'wp-edit-post', 'wp.data.dispatch("core/preferences").setDefaults("core", { isComplementaryAreaVisible: false });', 'before' );
	}
} );

// Share the project typography between the editor canvas and the theme preview.
add_action( 'enqueue_block_assets', static function () {
	$id = block_editor_creator_lab_page();
	if ( ! $id || ( is_admin() ? (int) get_the_ID() : get_queried_object_id() ) !== $id ) {
		return;
	}
	wp_enqueue_style( 'block-editor-creator-lab', plugins_url( 'canvas.css', __FILE__ ), array(), '1.0.0' );
} );
