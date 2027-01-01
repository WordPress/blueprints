<?php
/**
 * Plugin Name: Personal Trainer Sessions
 * Description: Class photos, small group bookings, private training and student reviews for WordPress Playground.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

function types(): array {
	return get_option( 'pt_types', array(
		'strength'     => array( 'name' => 'Strength Basics', 'price' => 25, 'minutes' => 50, 'level' => 'Beginner friendly' ),
		'private'      => array( 'name' => 'One-on-One Training', 'price' => 85, 'minutes' => 60, 'level' => 'All levels' ),
		'conditioning' => array( 'name' => 'Conditioning Club', 'price' => 30, 'minutes' => 45, 'level' => 'Intermediate' ),
	) );
}

function field( string $key ): string {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
}

function phone_uri( string $phone ): string {
	if ( ! preg_match( '/^\+?[0-9() .-]+$/D', $phone ) ) {
		return '';
	}
	$number = preg_replace( '/[() .-]/', '', $phone );
	return preg_match( '/^(?:\+[1-9][0-9]{6,14}|[0-9]{7,15})$/D', $number ) ? 'tel:' . $number : '';
}

function failure( string $message, int $code = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $code );
}

function check_request() {
	if ( ! check_ajax_referer( 'pt_request', 'nonce', false ) ) {
		failure( 'Please refresh this page and try again.', 403 );
	}
	$page = get_post( (int) get_option( 'pt_page' ) );
	if ( ! $page || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		failure( 'This trainer is no longer accepting requests.', 403 );
	}
}

require_once __DIR__ . '/schedule.php';
require_once __DIR__ . '/feedback.php';
if ( is_admin() ) {
	require_once __DIR__ . '/profile.php';
}

register_activation_hook( __FILE__, static function () {
	install_schedule();
	install_feedback();
} );

add_action( 'wp', static function () {
	if ( ! is_page() || get_queried_object_id() !== (int) get_option( 'pt_page' ) || post_password_required() ) {
		return;
	}
	show_admin_bar( false );
	add_action( 'wp_enqueue_scripts', static function () {
		wp_dequeue_style( 'global-styles' );
		wp_enqueue_style( 'pt-studio', plugins_url( 'studio.css', __FILE__ ), array(), '1.0' );
		wp_enqueue_script( 'pt-studio', plugins_url( 'studio.js', __FILE__ ), array(), '1.0', true );
		$data = array(
			'ajax'     => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'pt_request' ),
			'sessions' => sessions(),
			'types'    => types(),
			'zone'     => wp_timezone_string(),
		);
		wp_add_inline_script( 'pt-studio', 'window.training = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}, 100 );
	add_filter( 'template_include', static function () {
		return __DIR__ . '/studio.php';
	}, 99 );
} );
