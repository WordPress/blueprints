<?php
/**
 * Title: Shop navigation
 * Slug: stylish-press/navigation
 * Inserter: no
 */
?>
<!-- wp:paragraph {"className":"sp-monogram"} -->
<p class="sp-monogram"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Stylish Press">SP</a></p>
<!-- /wp:paragraph -->

<!-- wp:navigation {"overlayBackgroundColor":"base","overlayTextColor":"contrast","layout":{"type":"flex","justifyContent":"left"}} -->
<?php
foreach ( array(
	'shop'              => 'Shop',
	'home'              => 'Lookbook',
	'the-stylish-story' => 'Our story',
	'contact-us'        => 'Contact',
	'my-account'        => 'Account',
) as $path => $label ) {
	$page = get_page_by_path( $path );
	if ( $page ) {
		echo get_comment_delimited_block_content( 'core/navigation-link', array(
			'label' => $label,
			'type'  => 'page',
			'kind'  => 'post-type',
			'id'    => $page->ID,
			'url'   => get_permalink( $page ),
		), '' );
	}
}
?>
<!-- /wp:navigation -->
