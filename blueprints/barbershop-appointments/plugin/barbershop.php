<?php
/**
 * Plugin Name: Barbershop Appointments
 * Description: A service gallery, barber schedules and appointment requests for WordPress Playground.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * @package Playground\Barbershop
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/appointments.php';
register_activation_hook( __FILE__, __NAMESPACE__ . '\install' );

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}

/**
 * Read the current shop configuration.
 *
 * @return array Shop details, services and barber schedules.
 */
function shop(): array {
	return get_option( 'ba_shop', array() );
}

/**
 * Build a telephone link from the displayed shop number.
 *
 * @param string $phone Formatted phone number.
 * @return string Telephone URI, or an empty string for an invalid number.
 */
function phone_uri( string $phone ): string {
	if ( ! preg_match( '/^\+?[0-9() .-]+$/D', $phone ) ) {
		return '';
	}
	$number = str_replace( array( ' ', '(', ')', '.', '-' ), '', $phone );
	return preg_match( '/^(?:[0-9]{7,15}|\+[1-9][0-9]{6,14})$/D', $number ) ? 'tel:' . $number : '';
}

add_action(
	'wp',
	static function () {
		if ( ! is_page() || get_queried_object_id() !== (int) get_option( 'ba_page' ) || post_password_required() ) {
			return;
		}
		show_admin_bar( false );
		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_dequeue_style( 'global-styles' );
				wp_enqueue_style( 'ba-shop', plugins_url( 'shop.css', __FILE__ ), array(), '1.0' );
				wp_enqueue_script( 'ba-shop', plugins_url( 'shop.js', __FILE__ ), array(), '1.0', true );
			},
			100
		);
		add_filter(
			'template_include',
			static function () {
				return __DIR__ . '/shop.php';
			},
			99
		);
	}
);
