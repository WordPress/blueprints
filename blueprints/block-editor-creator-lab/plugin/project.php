<?php
/**
 * Create the private starting point for the lab on a fresh Playground.
 */
defined( 'ABSPATH' ) || exit;

function block_editor_creator_lab_setup() {
	if ( block_editor_creator_lab_page() ) {
		return;
	}

	$authors = get_users( array( 'role' => 'administrator', 'fields' => 'ID', 'number' => 1 ) );
	if ( ! $authors ) {
		throw new RuntimeException( 'The lab needs a site administrator to own the draft.' );
	}

	$image = esc_url( plugins_url( 'coast.svg', __FILE__ ) );
	$intro = esc_html( BLOCK_EDITOR_CREATOR_LAB_INTRO );
	$content = <<<BLOCKS
<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="{$image}" alt="A sailboat passes a striped lighthouse and a hillside village at sunset."/></figure>
<!-- /wp:image -->

<!-- wp:paragraph -->
<p>{$intro}</p>
<!-- /wp:paragraph -->

<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading">What to bring</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>A sketchbook</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->
BLOCKS;

	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_author'  => $authors[0],
			'post_title'   => BLOCK_EDITOR_CREATOR_LAB_TITLE,
			'post_content' => wp_slash( $content ),
			'meta_input'   => array( '_block_editor_creator_lab' => '1' ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	update_option( 'block_editor_creator_lab_id', $id, false );
	if ( ! $id || block_editor_creator_lab_page() !== $id ) {
		throw new RuntimeException( 'Could not create the lab draft.' );
	}
}
