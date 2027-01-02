<?php
/**
 * Plugin Name: Real Estate Open House
 * Description: A single-property page with a photo gallery and a private tour request inbox for WordPress Playground.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * @package RealEstateOpenHouse
 */

namespace Playground\OpenHouse;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/tours.php';
register_activation_hook( __FILE__, __NAMESPACE__ . '\setup_tours' );

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}

/**
 * Retrieves property details for a page.
 *
 * @param int $page_id Property page ID.
 * @return array Listing metadata, or an empty array for a regular page.
 */
function listing( int $page_id ): array {
	$home = get_post_meta( $page_id, '_oh_listing', true );
	return is_array( $home ) ? $home : array();
}

/**
 * Converts a display number to a telephone link.
 *
 * @param string $phone Agent's phone number.
 * @return string Telephone URI, or an empty string for invalid numbers.
 */
function phone_uri( string $phone ): string {
	if ( ! preg_match( '/^\+?[0-9() .-]+$/D', $phone ) ) {
		return '';
	}
	$number = str_replace( array( ' ', '(', ')', '.', '-' ), '', $phone );
	return preg_match( '/^(?:[0-9]{7,15}|\+[1-9][0-9]{6,14})$/D', $number ) ? 'tel:' . $number : '';
}

// Use the property layout only for pages with listing data. The normal page
// editor still controls the title and description.
add_action(
	'wp',
	function () {
		$id = get_queried_object_id();
		if ( ! is_page() || ! listing( $id ) || post_password_required( $id ) ) {
			return;
		}
		show_admin_bar( false );
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_dequeue_style( 'global-styles' );
				wp_enqueue_style( 'open-house', plugins_url( 'listing.css', __FILE__ ), array(), '1.0' );
				wp_enqueue_script( 'open-house', plugins_url( 'listing.js', __FILE__ ), array(), '1.0', true );
			},
			100
		);

		add_filter(
			'template_include',
			static function () {
				return __DIR__ . '/listing.php';
			},
			99
		);
	}
);
