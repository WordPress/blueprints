<?php
/**
 * Title: Product reviews
 * Slug: piel/reviews
 */
$products = array(
	array( 'product-1', 'Sunsai SPF50+ Lightweight Sunscreen', 3 ),
	array( 'product-2', 'ULing Wonderberry Instant Facial', 5 ),
	array( 'product-3', 'Yiae Kize-Rouk Enlighten Illuminating Serum', 4 ),
	array( 'product-4', 'Anai Skin Perfecting Charcoal Mask', 4 ),
);
$uploads = wp_get_upload_dir();
?>
<!-- wp:group {"className":"reviews"} -->
<div id="reviews" class="wp-block-group reviews">
	<!-- wp:heading -->
	<h2 class="wp-block-heading">Product <em>reviews</em></h2>
	<!-- /wp:heading -->
	<!-- wp:group {"className":"products"} -->
	<div class="wp-block-group products">
		<?php foreach ( $products as list( $photo, $name, $score ) ) : ?>
			<!-- wp:group -->
			<div class="wp-block-group">
				<!-- wp:image {"className":"product-photo","sizeSlug":"full","linkDestination":"none"} -->
				<figure class="wp-block-image size-full product-photo"><img src="<?php echo esc_url( $uploads['baseurl'] . "/goodskin/$photo.webp" ); ?>" alt=""/></figure>
				<!-- /wp:image -->
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading"><?php echo esc_html( $name ); ?></h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p><?php echo (int) $score; ?> out of 5</p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		<?php endforeach; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
