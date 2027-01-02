<?php
/**
 * Install the fictional Union Cut shop in a fresh Playground.
 *
 * @package Playground\Barbershop
 */

namespace Playground\Barbershop;

defined( 'ABSPATH' ) || exit;

/**
 * Import a bundled WebP image into the Media Library.
 *
 * @param int    $page  Parent page ID.
 * @param string $file  Image filename without the extension.
 * @param string $title Attachment title.
 * @param string $alt   Image alternative text.
 * @return int Attachment ID.
 * @throws \RuntimeException If the image cannot be imported.
 */
function photo( int $page, string $file, string $title, string $alt ): int {
	$name = $file . '.webp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled image, not a remote URL.
	$bytes = file_get_contents( __DIR__ . '/images/' . $name );
	if ( false === $bytes ) {
		throw new \RuntimeException( 'Could not read the bundled shop photo.' );
	}
	$copy = wp_upload_bits( $name, null, $bytes );
	if ( $copy['error'] ) {
		throw new \RuntimeException( esc_html( $copy['error'] ) );
	}
	$id = wp_insert_attachment(
		array(
			'post_title'     => $title,
			'post_status'    => 'inherit',
			'post_mime_type' => 'image/webp',
		),
		$copy['file'],
		$page,
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new \RuntimeException( esc_html( $id->get_error_message() ) );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $copy['file'] ) );
	return $id;
}

/**
 * Build editable quote blocks for the sample reviews.
 *
 * @return string Serialized block markup.
 */
function reviews(): string {
	$quotes = array(
		'Elias M.'  => 'I showed Leo a photo and he asked how much time I spend styling my hair. The cut still looks right when I just towel it dry.',
		'Jordan T.' => 'James gets the fade exactly where I like it. Even two weeks later the sides still blend in.',
		'Casey R.'  => 'Sam took the weight out of my curls without losing the shape. I booked my next cut before I left.',
	);
	$blocks = array();
	foreach ( $quotes as $name => $quote ) {
		$text     = get_comment_delimited_block_content( 'core/paragraph', array(), '<p>' . esc_html( $quote ) . '</p>' );
		$blocks[] = get_comment_delimited_block_content(
			'core/quote',
			array(),
			'<blockquote class="wp-block-quote">' . $text . '<cite>' . esc_html( $name ) . '</cite></blockquote>'
		);
	}
	return implode( "\n\n", $blocks );
}

/**
 * Set up the sample shop once per Playground site.
 *
 * @throws \RuntimeException If the page or a photo cannot be created.
 */
function seed() {
	if ( get_option( 'ba_page' ) && shop() ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$page = wp_insert_post(
		array(
			'post_title'   => 'Union Cut Barbershop',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_content' => reviews(),
		),
		true
	);
	if ( is_wp_error( $page ) ) {
		throw new \RuntimeException( esc_html( $page->get_error_message() ) );
	}

	$services = array();
	$cuts     = array(
		'classic' => array( 'Classic Cut', 35, 30, 'leo', 'Chestnut hair swept into a classic side part with neatly tapered temples.' ),
		'fade'    => array( 'Skin Fade', 45, 45, 'james', 'Tight curls and a sharp line-up blending into a low skin fade.' ),
		'crop'    => array( 'Textured Crop', 40, 45, 'sam', 'Textured French crop with a choppy fringe and tapered sides.' ),
		'buzz'    => array( 'Buzz Cut', 25, 15, 'leo', 'Close, even buzz cut with a squared temple and neatly edged short beard.' ),
	);
	foreach ( $cuts as $id => list( $name, $price, $minutes, $barber, $alt ) ) {
		$services[ $id ] = array(
			'name'    => $name,
			'price'   => $price,
			'minutes' => $minutes,
			'barber'  => $barber,
			'photo'   => photo( $page, $id, $name, $alt ),
		);
	}
	$services['beard'] = array(
		'name'    => 'Beard Trim',
		'price'   => 15,
		'minutes' => 15,
	);

	$early = '09:00-12:00,13:00-18:00';
	$late  = '10:00-13:00,14:00-19:00';
	$short = '09:00-12:00,12:30-16:00';
	$staff = array(
		'leo'   => array(
			'name'  => 'Leo Cruz',
			'bio'   => 'Classic side parts, clean tapers and a soft, natural finish.',
			'photo' => photo( $page, 'leo', 'Leo Cruz', 'Leo Cruz in a black apron with his tattooed arms crossed.' ),
			'hours' => array(
				1 => '',
				$early,
				$early,
				$early,
				$early,
				$short,
				'',
			),
		),
		'james' => array(
			'name'  => 'James Reed',
			'bio'   => 'Skin fades, sharp line-ups and carefully shaped beards.',
			'photo' => photo( $page, 'james', 'James Reed', 'James Reed smiling in front of the shop mirrors.' ),
			'hours' => array(
				1 => '',
				$late,
				$late,
				$late,
				$late,
				$short,
				'',
			),
		),
		'sam'   => array(
			'name'  => 'Sam Ellis',
			'bio'   => 'Textured crops, curls and scissor work with plenty of movement.',
			'photo' => photo( $page, 'sam', 'Sam Ellis', 'Sam Ellis with a short, wavy pixie cut and hoop earrings.' ),
			'hours' => array(
				1 => $early,
				$early,
				'',
				$late,
				$early,
				$short,
				'',
			),
		),
	);
	$hero  = photo( $page, 'hero', 'Union Cut', 'A barber blends a tapered haircut with metal clippers by the shop window.' );
	update_option(
		'ba_shop',
		array(
			'name'     => 'Union Cut',
			'phone'    => '(503) 555-0148',
			'address'  => '1428 SE Division St, Portland, OR 97202',
			'walkins'  => 'Tuesday to Saturday, 10 AM to 3 PM',
			'hero'     => $hero,
			'services' => $services,
			'barbers'  => $staff,
		)
	);
	update_option( 'ba_page', $page );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page );
}

seed();
