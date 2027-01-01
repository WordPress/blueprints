<?php
/**
 * Plugin Name: First Contribution Lab
 * Description: Practice a first WordPress contribution with a guided activity and a draft in the block editor.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( $links ) {
	array_unshift( $links, sprintf(
		'<a href="%s">%s</a>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_html__( 'Open lab', 'first-contribution-lab' )
	) );
	return $links;
} );

function first_contribution_lab_draft_id() {
	$id = absint( get_option( 'first_contribution_lab_draft_id' ) );
	if ( ! $id || 'post' !== get_post_type( $id ) || 'draft' !== get_post_status( $id ) ) {
		return 0;
	}
	return '1' === get_post_meta( $id, '_first_contribution_lab_practice', true ) ? $id : 0;
}

add_action( 'admin_post_nopriv_first_contribution_lab_practice', 'auth_redirect' );
add_action( 'admin_post_first_contribution_lab_practice', static function () {
	$id = first_contribution_lab_draft_id();
	if ( ! $id ) {
		wp_die( esc_html__( 'The practice draft is missing. Run the First Contribution Lab Blueprint again to create a new draft.', 'first-contribution-lab' ), '', array( 'response' => 404 ) );
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'Your account cannot edit this practice draft. Ask the workshop organizer for access.', 'first-contribution-lab' ), '', array( 'response' => 403 ) );
	}
	wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' ) );
	exit;
} );
