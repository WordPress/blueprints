<?php
/**
 * Plugin Name: Contractor Project Estimate
 * Description: Before and after project stories and local renovation inquiries for WordPress Playground.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * @package Playground\Contractor
 */

namespace Playground\Contractor;

defined( 'ABSPATH' ) || exit;

const SERVICES = array(
	'kitchen'  => 'Kitchen remodeling',
	'bathroom' => 'Bathroom remodeling',
	'roofing'  => 'Roofing',
);
const ROOF     = array(
	'repair'      => 'Roof repair',
	'replacement' => 'Roof replacement',
);
const TIMING   = array(
	'soon'     => 'As soon as possible',
	'month'    => 'Within a month',
	'quarter'  => 'In 1–3 months',
	'later'    => 'In 3–6 months',
	'planning' => 'Just planning',
);
const STATUS   = array(
	'new'       => 'New',
	'contacted' => 'Contacted',
	'visit'     => 'Visit scheduled',
	'closed'    => 'Closed',
);

/**
 * Read a single text field from a form submission.
 *
 * @param string $name Form field name.
 * @return string Sanitized text, or an empty string if missing or not a string.
 */
function field( string $name ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each form handler verifies its own action nonce.
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
}

/**
 * Build a telephone link for a valid number.
 *
 * @param string $phone Display number, including any dialing prefix.
 * @param bool   $us_only Whether to require a US phone number.
 * @return string Telephone URI or an empty string if invalid.
 */
function phone_uri( string $phone, bool $us_only = false ): string {
	if ( ! preg_match( '/^(?:\+[1-9])?[0-9() .-]+$/D', $phone ) ) {
		return '';
	}
	$number = preg_replace( '/[() .-]/', '', $phone );
	$format = $us_only ? '/^(?:\+?1)?[0-9]{10}$/' : '/^\+?[0-9]{7,15}$/';
	return preg_match( $format, $number ) ? 'tel:' . $number : '';
}

/**
 * Register projects and client reviews in the Estimates menu.
 */
function register_content() {
	foreach ( array(
		'oak_project' => 'Projects',
		'oak_review'  => 'Client Reviews',
	) as $post_type => $label ) {
		register_post_type(
			$post_type,
			array(
				'label'        => $label,
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'oak-estimates',
				'supports'     => array( 'title', 'editor', 'revisions' ),
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\register_content' );

/**
 * Find public entries to display on the home page.
 *
 * @param string $type Post type slug.
 * @return \WP_Post[] Published, unprotected posts, newest first.
 */
function published( string $type ): array {
	return get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => -1,
			'orderby'        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
		)
	);
}

/**
 * Collect projects with a supported service and a complete photo pair.
 *
 * @return array Project data keyed by post ID.
 */
function projects(): array {
	$items = array();
	foreach ( published( 'oak_project' ) as $post ) {
		$service = get_post_meta( $post->ID, '_oak_service', true );
		$before  = (int) get_post_meta( $post->ID, '_oak_before', true );
		$after   = (int) get_post_meta( $post->ID, '_oak_after', true );
		if ( isset( SERVICES[ $service ] ) && wp_get_attachment_image_url( $before, 'full' ) && wp_get_attachment_image_url( $after, 'full' ) ) {
			$items[ $post->ID ] = array(
				'title'   => $post->post_title,
				'story'   => $post->post_content,
				'service' => $service,
				'before'  => $before,
				'after'   => $after,
			);
		}
	}
	return $items;
}

require_once __DIR__ . '/estimates.php';
register_activation_hook( __FILE__, __NAMESPACE__ . '\install' );
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}

add_action(
	'wp',
	static function () {
		if ( ! is_page() || (int) get_option( 'oak_home' ) !== get_queried_object_id() || post_password_required() ) {
			return;
		}
		show_admin_bar( false );
		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_dequeue_style( 'global-styles' );
				wp_enqueue_style( 'oak-style', plugins_url( 'site.css', __FILE__ ), array(), '1.0' );
				wp_enqueue_script( 'oak-site', plugins_url( 'site.js', __FILE__ ), array(), '1.0', true );
			},
			100
		);
		add_filter(
			'template_include',
			static function () {
				return __DIR__ . '/site.php';
			},
			99
		);
	}
);
