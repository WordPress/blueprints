<?php
/**
 * Title: Journal navigation
 * Slug: piel/navigation
 * Inserter: no
 */
$ingredients = get_category_by_slug( 'ingredients' );
$about       = get_page_by_path( 'about' );
?>
<!-- wp:navigation {"ariaLabel":"Main","overlayMenu":"mobile","overlayBackgroundColor":"base","overlayTextColor":"contrast","layout":{"type":"flex","justifyContent":"right"}} -->
	<!-- wp:home-link {"label":"Journal"} /-->
	<?php if ( $ingredients ) : ?>
		<!-- wp:navigation-link <?php echo wp_json_encode( array( 'label' => $ingredients->name, 'type' => 'category', 'kind' => 'taxonomy', 'id' => $ingredients->term_id, 'url' => get_category_link( $ingredients ) ) ); ?> /-->
	<?php endif; ?>
	<!-- wp:navigation-link {"label":"Reviews","kind":"custom","url":"<?php echo esc_url( home_url( '/#reviews' ) ); ?>"} /-->
	<?php if ( $about ) : ?>
		<!-- wp:navigation-link <?php echo wp_json_encode( array( 'label' => 'About', 'type' => 'page', 'kind' => 'post-type', 'id' => $about->ID, 'url' => get_permalink( $about ) ) ); ?> /-->
	<?php endif; ?>
<!-- /wp:navigation -->
