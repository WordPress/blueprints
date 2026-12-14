<?php
/**
 * Title: Follow the journal
 * Slug: piel/subscribe
 */
?>
<!-- wp:group {"className":"follow"} -->
<div class="wp-block-group follow">
	<!-- wp:image {"className":"footer-photo","sizeSlug":"full","linkDestination":"none"} -->
	<figure class="wp-block-image size-full footer-photo"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/portrait.webp' ) ); ?>" alt=""/></figure>
	<!-- /wp:image -->
	<!-- wp:group -->
	<div class="wp-block-group">
		<!-- wp:heading -->
		<h2 class="wp-block-heading">Follow <em>goodskin</em></h2>
		<!-- /wp:heading -->
		<!-- wp:paragraph -->
		<p>Get new stories and product reviews in your feed reader.</p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph -->
		<p><a href="<?php echo esc_url( get_feed_link() ); ?>">Subscribe via RSS</a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
	<!-- wp:image {"className":"footer-photo","sizeSlug":"full","linkDestination":"none"} -->
	<figure class="wp-block-image size-full footer-photo"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/soap.webp' ) ); ?>" alt=""/></figure>
	<!-- /wp:image -->
</div>
<!-- /wp:group -->
