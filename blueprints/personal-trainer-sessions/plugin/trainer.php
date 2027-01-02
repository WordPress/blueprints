<?php
/**
 * Plugin Name: Personal Trainer Sessions
 * Description: Class photos, small group bookings, private training and student reviews for WordPress Playground.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

/**
 * Get the available classes.
 *
 * @return array[] Class details keyed by type.
 */
function types(): array {
	return get_option(
		'pt_types',
		array(
			'strength'     => array(
				'name'    => 'Strength Basics',
				'price'   => 25,
				'minutes' => 50,
				'level'   => 'Beginner friendly',
			),
			'private'      => array(
				'name'    => 'One-on-One Training',
				'price'   => 85,
				'minutes' => 60,
				'level'   => 'All levels',
			),
			'conditioning' => array(
				'name'    => 'Conditioning Club',
				'price'   => 30,
				'minutes' => 45,
				'level'   => 'Intermediate',
			),
		)
	);
}

/**
 * Read a text field for validation by the calling request handler.
 *
 * @param string $key Form field name.
 * @return string Unslashed value or an empty string for missing or non-string input.
 */
function field( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each handler verifies its action nonce and validates or sanitizes each field according to type.
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
}

/**
 * Build a dial link from a formatted phone number.
 *
 * @param string $phone Public phone number.
 * @return string Telephone URI or an empty string for an invalid number.
 */
function phone_uri( string $phone ): string {
	if ( ! preg_match( '/^\+?[0-9() .-]+$/D', $phone ) ) {
		return '';
	}
	$number = preg_replace( '/[() .-]/', '', $phone );
	return preg_match( '/^(?:\+[1-9][0-9]{6,14}|[0-9]{7,15})$/D', $number ) ? 'tel:' . $number : '';
}

/**
 * Send an error to the public form.
 *
 * @param string $message Error message.
 * @param int    $code    HTTP status code.
 */
function failure( string $message, int $code = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $code );
}

/**
 * Verify the request nonce and ensure the trainer page is still public.
 */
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

register_activation_hook(
	__FILE__,
	static function () {
		install_schedule();
		install_feedback();
	}
);

add_action(
	'wp',
	static function () {
		if ( ! is_page() || get_queried_object_id() !== (int) get_option( 'pt_page' ) || post_password_required() ) {
			return;
		}
		show_admin_bar( false );
		add_action(
			'wp_enqueue_scripts',
			static function () {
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
			},
			100
		);
		add_filter(
			'template_include',
			static function () {
				return __DIR__ . '/studio.php';
			},
			99
		);
	}
);
