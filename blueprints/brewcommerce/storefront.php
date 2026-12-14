<?php
/**
 * Seed the editable storefront with the IDs and URLs from this Playground.
 */

function brewcommerce_setup_storefront( $media ) {
	$categories = array();
	foreach ( array( 'beans' => 'Coffee beans', 'product-bundle' => 'Bundles' ) as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			$created = wp_insert_term( $label, 'product_cat', array( 'slug' => $slug ) );
			if ( is_wp_error( $created ) ) {
				throw new RuntimeException( $created->get_error_message() );
			}
			$term = get_term( $created['term_id'], 'product_cat' );
		}
		$categories[ $slug ] = $term;
	}

	brewcommerce_setup_products( $media, $categories );

	$shop_url = wc_get_page_permalink( 'shop' );
	$page_id  = brewcommerce_save_post(
		'page',
		'home',
		'Home',
		brewcommerce_homepage( $media['BrewCommerce_Hero'], $shop_url, $categories )
	);
	update_post_meta( $page_id, '_wp_page_template', 'page-no-title' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page_id );

	// Reuse the published menu the Navigation block picks up from the import.
	$menu = brewcommerce_menu_link( 'Shop all', $shop_url );
	foreach ( $categories as $category ) {
		$url = get_term_link( $category );
		if ( is_wp_error( $url ) ) {
			throw new RuntimeException( $url->get_error_message() );
		}
		$menu .= brewcommerce_menu_link( $category->name, $url );
	}
	$menu .= brewcommerce_menu_link( 'Reviews', home_url( '/#reviews' ) );
	$menu .= brewcommerce_menu_link( 'My account', wc_get_page_permalink( 'myaccount' ), 'brew-mobile-account' );
	brewcommerce_save_post( 'wp_navigation', 'navigation', 'Navigation', $menu );
}

function brewcommerce_menu_link( $label, $url, $class = '' ) {
	$attributes = array( 'label' => $label, 'url' => $url, 'kind' => 'custom' );
	if ( $class ) {
		$attributes['className'] = $class;
	}
	return get_comment_delimited_block_content( 'core/navigation-link', $attributes, '' );
}

function brewcommerce_save_post( $type, $slug, $title, $content ) {
	$existing = get_page_by_path( $slug, OBJECT, array( $type ) );
	$post_id  = wp_insert_post(
		wp_slash(
			array(
				'ID'           => $existing ? $existing->ID : 0,
				'post_type'    => $type,
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_status'  => 'publish',
				'post_content' => $content,
			)
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		throw new RuntimeException( $post_id->get_error_message() );
	}
	return $post_id;
}

function brewcommerce_setup_products( $media, $categories ) {
	$products = array(
		'joburg-gold'            => array( 'image' => 'Joburg Gold', 'group' => 'beans', 'price' => '10' ),
		'kiwi-black'             => array( 'image' => 'Gemini_Generated_Image_ee8fukee8fukee8f', 'group' => 'beans', 'price' => '10' ),
		'london-fog'             => array( 'image' => 'Gemini_Generated_Image_12p0db12p0db12p0', 'group' => 'beans', 'price' => '10' ),
		'product-bundle'         => array( 'image' => 'Gemini_Generated_Image_2bk9lm2bk9lm2bk9', 'group' => 'product-bundle', 'price' => '20' ),
		'bundle-1kg'             => array( 'image' => 'BrewCommerce_1kg_Bundle', 'group' => 'product-bundle', 'price' => '50' ),
		'composite'              => array( 'image' => 'Gemini_Generated_Image_2bk9lm2bk9lm2bk9' ),
		'weight'                 => array( 'image' => 'Brew_Cog' ),
		'rich-bait'              => array( 'image' => 'gotta-go-fast' ),
		'group-switcher'         => array( 'image' => 'Brew_Cog' ),
		'single-brew-collection' => array( 'image' => 'Gemini_Generated_Image_q1vqd1q1vqd1q1vq' ),
		'complex-combos'         => array( 'image' => 'Gemini_Generated_Image_ltl1y0ltl1y0ltl1' ),
		'triple-pack'            => array( 'image' => 'Gemini_Generated_Image_q1vqd1q1vqd1q1vq' ),
	);

	foreach ( $products as $slug => $data ) {
		$post    = get_page_by_path( $slug, OBJECT, array( 'product' ) );
		$product = $post ? wc_get_product( $post->ID ) : false;
		if ( ! $product ) {
			echo "Missing imported product: {$slug}\n";
			continue;
		}

		if ( ! empty( $media[ $data['image'] ] ) ) {
			$product->set_image_id( $media[ $data['image'] ] );
		}
		if ( isset( $data['price'] ) ) {
			$product->set_regular_price( $data['price'] );
			$product->set_price( $data['price'] );
			$product->set_stock_status( 'instock' );
			$product->set_category_ids( array( $categories[ $data['group'] ]->term_id ) );
		} else {
			// Keep extension demos accessible after the purchasable coffee.
			$product->set_menu_order( 1 );
		}
		$product->save();
	}

	// Variation slugs in the export do not reliably identify the parent coffee.
	foreach ( array( 'Joburg Gold', 'Kiwi Black', 'London Fog' ) as $name ) {
		foreach ( array( '250g' => '10', '1kg' => '25' ) as $weight => $price ) {
			$posts = get_posts(
				array(
					'post_type' => 'product_variation',
					'title'     => "$name - $weight",
					'fields'    => 'ids',
				)
			);
			if ( $posts ) {
				update_post_meta( $posts[0], '_regular_price', $price );
				update_post_meta( $posts[0], '_price', $price );
			}
		}
	}
}

/** Use the same WooCommerce blocks for both shelves, including native cart feedback. */
function brewcommerce_collection( $category, $columns, $query_id ) {
	$attributes = array(
		'queryId'       => $query_id,
		'query'         => array(
			'postType'                 => 'product',
			'isProductCollectionBlock' => true,
			'inherit'                  => false,
			'perPage'                  => $columns,
			'order'                    => 'asc',
			'orderBy'                  => 'date',
			'taxQuery'                 => array( 'product_cat' => array( $category->term_id ) ),
			'woocommerceStockStatus'   => array( 'instock', 'outofstock', 'onbackorder' ),
		),
		'displayLayout' => array( 'type' => 'flex', 'columns' => $columns, 'shrinkColumns' => true ),
		'align'         => 'wide',
	);
	$blocks = <<<'HTML'
<div class="wp-block-woocommerce-product-collection alignwide">
	<!-- wp:woocommerce/product-template -->
		<!-- wp:woocommerce/product-image {"isDescendentOfQueryLoop":true,"aspectRatio":"1"} /-->
		<!-- wp:post-title {"level":3,"isLink":true,"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
		<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true} /-->
		<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true} /-->
	<!-- /wp:woocommerce/product-template -->
</div>
HTML;
	return get_comment_delimited_block_content( 'woocommerce/product-collection', $attributes, $blocks );
}

function brewcommerce_homepage( $hero_id, $shop_url, $categories ) {
	$shop_url = esc_url( $shop_url );
	$hero_url = wp_get_attachment_image_url( $hero_id, 'full' );
	$image    = '';
	if ( $hero_url ) {
		$image = get_comment_delimited_block_content(
			'core/image',
			array( 'id' => (int) $hero_id, 'sizeSlug' => 'full', 'linkDestination' => 'none' ),
			sprintf(
				'<figure class="wp-block-image size-full"><img src="%s" alt="BrewCommerce barista pouring milk into a cup of coffee" class="wp-image-%d"/></figure>',
				esc_url( $hero_url ),
				$hero_id
			)
		);
	}

	$coffee  = brewcommerce_collection( $categories['beans'], 3, 0 );
	$bundles = brewcommerce_collection( $categories['product-bundle'], 2, 1 );
	return <<<HTML
<!-- wp:group {"align":"full","className":"brew-hero","backgroundColor":"accent-2","textColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull brew-hero has-base-color has-accent-2-background-color has-text-color has-background">
	<!-- wp:group {"className":"brew-intro","layout":{"type":"default"}} -->
	<div class="wp-block-group brew-intro">
		<!-- wp:heading {"level":1} -->
		<h1 class="wp-block-heading">Find your <em>brew.</em></h1>
		<!-- /wp:heading -->
		<!-- wp:paragraph -->
		<p>Explore our exclusive range of coffee, roasted in a mythical kitchen that doesn’t exist.</p>
		<!-- /wp:paragraph -->
		<!-- wp:buttons -->
		<div class="wp-block-buttons">
			<!-- wp:button {"backgroundColor":"accent-1","textColor":"contrast"} -->
			<div class="wp-block-button"><a class="wp-block-button__link has-contrast-color has-accent-1-background-color has-text-color has-background wp-element-button" href="{$shop_url}">Shop coffee</a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
	{$image}
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","className":"brew-shelf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide brew-shelf">
	<!-- wp:group {"className":"brew-heading","layout":{"type":"flex","justifyContent":"space-between"}} -->
	<div class="wp-block-group brew-heading">
		<!-- wp:heading -->
		<h2 class="wp-block-heading">Bestsellers</h2>
		<!-- /wp:heading -->
		<!-- wp:paragraph -->
		<p><a href="{$shop_url}">Shop all</a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
	{$coffee}
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","className":"brew-shelf brew-bundles","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide brew-shelf brew-bundles">
	<!-- wp:heading -->
	<h2 class="wp-block-heading">Coffee bundles</h2>
	<!-- /wp:heading -->
	{$bundles}
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"brew-reviews","backgroundColor":"accent-3","layout":{"type":"constrained"}} -->
<div id="reviews" class="wp-block-group alignfull brew-reviews has-accent-3-background-color has-background">
	<!-- wp:heading {"align":"wide"} -->
	<h2 class="wp-block-heading alignwide">Reviews</h2>
	<!-- /wp:heading -->
	<!-- wp:columns {"align":"wide"} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:quote -->
			<blockquote class="wp-block-quote">
				<!-- wp:paragraph -->
				<p>“I was told I’d get a free coffee for writing this review.”</p>
				<!-- /wp:paragraph -->
				<cite>Jane Script</cite>
			</blockquote>
			<!-- /wp:quote -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:quote -->
			<blockquote class="wp-block-quote">
				<!-- wp:paragraph -->
				<p>“I recently purchased coffee from <a href="https://www.terbodore.com/">Terbodore</a> in the Midlands of KZN in South Africa. As in, real coffee. It’s amazing.”</p>
				<!-- /wp:paragraph -->
				<cite>Sven Addict</cite>
			</blockquote>
			<!-- /wp:quote -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
HTML;
}
