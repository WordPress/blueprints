<?php
namespace Menu_Studio;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/menus.php';

add_action( 'after_setup_theme', static function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'menu.css' );
} );

function is_menu( $page ) {
	return $page instanceof \WP_Post && 'page' === $page->post_type &&
		( in_array( $page->ID, get_option( 'menu_studio_pages', array() ), true ) || false !== strpos( $page->post_content, 'ms-menu ' ) );
}

function is_studio() {
	return ( is_front_page() && current_user_can( 'edit_pages' ) ) ||
		( is_page() && is_menu( get_queried_object() ) && current_user_can( 'edit_post', get_queried_object_id() ) );
}

// The studio supplies its own navigation on the front end.
add_filter( 'show_admin_bar', '__return_false' );

add_filter( 'template_include', static function ( $template ) {
	if ( is_studio() ) {
		nocache_headers();
		return __DIR__ . '/studio.php';
	}
	return $template;
} );

add_action( 'wp_enqueue_scripts', static function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'ms-menu', $uri . '/menu.css', array(), '1.0' );
	if ( ! is_studio() ) {
		return;
	}
	wp_enqueue_style( 'ms-studio', $uri . '/studio.css', array( 'ms-menu' ), '1.0' );
} );

function export_url( $page ) {
	return add_query_arg(
		array(
			'action'   => 'menu_studio_export',
			'page'     => $page->ID,
			'_wpnonce' => wp_create_nonce( 'ms_export_' . $page->ID ),
		),
		admin_url( 'admin-post.php' )
	);
}

add_action( 'enqueue_block_editor_assets', static function () {
	global $post;
	if ( ! is_menu( $post ) || 'post' !== get_current_screen()->base ) {
		return;
	}
	$actions = array(
		array( 'label' => 'All menus', 'url' => home_url( '/' ) ),
		array( 'label' => 'Preview menu', 'url' => get_preview_post_link( $post ) ),
		array( 'label' => 'Download HTML', 'url' => export_url( $post ) ),
	);
	wp_add_inline_script(
		'wp-edit-post',
		'wp.domReady( function () {
			wp.data.dispatch( "core/notices" ).createInfoNotice(
				"Save your edits before downloading the menu.",
				{ id: "menu-studio", actions: ' . wp_json_encode( $actions ) . ' }
			);
		} );'
	);
} );

// Keep downloaded menus static. Only the text, layout and typography travel.
function static_menu( $post ) {
	$allowed = array_fill_keys( array( 'div', 'p', 'h1', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'br', 'span', 's', 'ul', 'ol', 'li', 'small', 'sup', 'sub' ), array( 'class' => true, 'dir' => true, 'lang' => true ) );
	return wp_kses( strip_tags( $post->post_content, array_keys( $allowed ) ), $allowed );
}

add_action( 'admin_post_menu_studio_export', static function () {
	$id = isset( $_GET['page'] ) ? absint( $_GET['page'] ) : 0;
	check_admin_referer( 'ms_export_' . $id );
	$page = get_post( $id );
	if ( ! $id || ! is_menu( $page ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'Menu unavailable.', '', array( 'response' => 403 ) );
	}

	$css = file_get_contents( __DIR__ . '/menu.css' );
	$css = preg_replace_callback(
		'~url\(((?:fonts/[a-z-]+\.woff2)|(?:art/[a-z-]+\.svg))\)~',
		static function ( $match ) {
			$file = __DIR__ . '/' . $match[1];
			$mime = 'svg' === pathinfo( $file, PATHINFO_EXTENSION ) ? 'image/svg+xml' : 'font/woff2';
			return 'url(data:' . $mime . ';base64,' . base64_encode( file_get_contents( $file ) ) . ')';
		},
		$css
	);
	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	$filename = sanitize_file_name( $page->post_name ?: 'menu-' . $id );
	header( 'Content-Disposition: attachment; filename="' . $filename . '.html"' );
	echo '<!doctype html><html ' . get_language_attributes() . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
	echo '<title>' . esc_html( $page->post_title ) . '</title><style>body{margin:0;background:#f7f5ef}main{max-width:760px;margin:auto}';
	echo $css; // Local theme stylesheet only.
	foreach ( glob( __DIR__ . '/fonts/*-OFL.txt' ) as $license ) {
		echo "\n/*\n" . file_get_contents( $license ) . "\n*/";
	}
	echo '</style></head><body><main>' . static_menu( $page ) . '</main></body></html>';
	exit;
} );
