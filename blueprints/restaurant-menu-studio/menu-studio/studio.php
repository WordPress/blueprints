<?php
namespace Menu_Studio;

defined( 'ABSPATH' ) || exit;
$page = is_page() ? get_queried_object() : null;
$home = home_url( '/' );

function icon( $name ) {
	$paths = array(
		'back'  => 'M20 12H4m7-7-7 7 7 7',
		'edit'  => 'M4 16 16 4a2.83 2.83 0 0 1 4 4L8 20l-5 1zM14 6l4 4',
		'download' => 'M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4',
		'close' => 'M5 5l14 14M19 5 5 19',
		'open'  => 'M5 19 19 5M6 5h13v13',
		'help'  => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM9 9a3 3 0 1 1 5 2.2Q12 12 12 14m0 3h.1',
	);
	echo '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr( $paths[ $name ] ) . '"/></svg>';
}

function menu_tile( $post, $label ) {
	$preview = get_preview_post_link( $post );
	?>
	<article class="tile">
		<a class="poster" aria-label="<?php echo esc_attr( 'Preview ' . $label ); ?>" href="<?php echo esc_url( $preview ); ?>">
			<div inert aria-hidden="true"><?php echo static_menu( $post ); ?></div>
			<span class="expand"><?php icon( 'open' ); ?></span>
		</a>
		<div class="tile-bar">
			<h2><a href="<?php echo esc_url( $preview ); ?>"><?php echo esc_html( $label ); ?></a></h2>
			<a href="<?php echo esc_url( get_edit_post_link( $post, 'raw' ) ); ?>" aria-label="<?php echo esc_attr( 'Edit ' . $label ); ?>"><?php icon( 'edit' ); ?> Edit</a>
			<a href="<?php echo esc_url( export_url( $post ) ); ?>" download aria-label="<?php echo esc_attr( 'Download HTML for ' . $label ); ?>"><?php icon( 'download' ); ?><span>Download<span class="format"> HTML</span></span></a>
		</div>
	</article>
	<?php
}

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'studio' ); ?>>
<?php wp_body_open(); ?>
<header class="studio-top">
	<div class="wrap bar">
		<?php if ( $page ) : ?>
			<a class="action" href="<?php echo esc_url( $home ); ?>"><?php icon( 'back' ); ?> All menus</a>
			<a class="action" href="<?php echo esc_url( get_edit_post_link( $page, 'raw' ) ); ?>"><?php icon( 'edit' ); ?><span>Edit<span class="wide"> menu</span></span></a>
			<a class="action primary" href="<?php echo esc_url( export_url( $page ) ); ?>" download><?php icon( 'download' ); ?> Download HTML</a>
		<?php else : ?>
			<a class="brand" href="<?php echo esc_url( $home ); ?>">
				<svg width="35" height="35" aria-hidden="true" viewBox="0 0 36 36"><rect width="36" height="36" rx="9" fill="#ec4827"/><path d="M8 7v7q0 4 5 4t5-4V7m-5 0v22m14 0V7c-5 2-6 10-5 13h5" fill="none" stroke="#fff9ee" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/></svg>
				Menu Studio
			</a>
			<button class="action" onclick="document.getElementById('help').showModal()"><?php icon( 'help' ); ?> How it works</button>
		<?php endif; ?>
	</div>
</header>
<?php if ( $page ) : ?>
	<main id="menu-preview"><?php echo apply_filters( 'the_content', $page->post_content ); ?></main>
<?php else : ?>
	<main class="wrap">
		<div class="intro">
			<h1>Pick a menu<span>.</span></h1>
			<p>Edit your menu in WordPress, then download an HTML file that works offline.</p>
		</div>
		<div class="gallery">
			<?php
			$pages = get_option( 'menu_studio_pages', array() );
			foreach ( menus() as $key => $menu ) {
				$draft = isset( $pages[ $key ] ) ? get_post( $pages[ $key ] ) : null;
				if ( $draft && 'trash' !== $draft->post_status && current_user_can( 'edit_post', $draft->ID ) ) {
					menu_tile( $draft, $menu['label'] );
				}
			}
			// Include new pages created with one of the block patterns.
			$copies = get_posts(
				array(
					'post_type'      => 'page',
					'post_status'    => array( 'draft', 'pending', 'publish', 'private' ),
					'post__not_in'   => array_values( $pages ),
					'posts_per_page' => -1,
					's'              => 'ms-menu',
					'search_columns' => array( 'post_content' ),
				)
			);
			foreach ( $copies as $copy ) {
				if ( is_menu( $copy ) && current_user_can( 'edit_post', $copy->ID ) ) {
					menu_tile( $copy, $copy->post_title ?: 'Untitled menu' );
				}
			}
			?>
		</div>
		<footer>Each design is a separate WordPress page. <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>">Manage pages <?php icon( 'open' ); ?></a></footer>
	</main>
	<dialog id="help" aria-labelledby="help-title">
		<form method="dialog"><button class="close" aria-label="Close"><?php icon( 'close' ); ?></button></form>
		<h2 id="help-title">Make your menu</h2>
		<ol>
			<li>Preview a design or select <strong>Edit</strong>. Change the restaurant heading, dishes and prices. Duplicate a Menu item group in List View to add a dish.</li>
			<li>Save your changes, then choose <strong>Preview menu</strong> to check the layout. Save your Playground in the browser to keep editing later.</li>
			<li>Choose <strong>Download HTML</strong> to save a copy with the menu text, fonts and illustrations. Open it offline or upload it to your website.</li>
			<li>After you change a dish or price, save and download a new copy. Replace the old file wherever you shared it.</li>
		</ol>
		<a class="action" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>">New page from a pattern <?php icon( 'open' ); ?></a>
		<p>Look under Patterns → Restaurant menus in the block inserter.</p>
	</dialog>
<?php endif; ?>
<?php wp_footer(); ?>
</body></html>
