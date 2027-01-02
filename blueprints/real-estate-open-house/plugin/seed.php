<?php
/**
 * Starter content for a fresh Playground.
 *
 * @package RealEstateOpenHouse
 */

namespace Playground\OpenHouse;

defined( 'ABSPATH' ) || exit;

/**
 * Imports a bundled photo into the Media Library.
 *
 * @param int    $page_id Property page ID.
 * @param string $file    Photo filename without the extension.
 * @param string $title   Room label.
 * @param string $alt     Alternative text.
 * @return int Attachment ID.
 * @throws \RuntimeException If the upload or attachment creation fails.
 */
function import_photo( $page_id, $file, $title, $alt ) {
	$name = $file . '.webp';
	$path = __DIR__ . '/images/' . $name;
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a bundled local image.
	$copy = wp_upload_bits( $name, null, file_get_contents( $path ) );
	if ( $copy['error'] ) {
		throw new \RuntimeException( esc_html( $copy['error'] ) );
	}
	$id = wp_insert_attachment(
		array(
			'post_title'     => $title,
			'post_mime_type' => 'image/webp',
			'post_status'    => 'inherit',
		),
		$copy['file'],
		$page_id,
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
 * Creates the sample property and future tour times once per site.
 *
 * @throws \RuntimeException If the page or a photo cannot be saved.
 */
function seed() {
	if ( get_option( 'oh_sample_page' ) && listing( (int) get_option( 'oh_sample_page' ) ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$description = array(
		'Three white arches frame the view from the living room to the pool. Slide back the glass doors and the shaded terrace becomes a second dining room, with the Atlantic just beyond the olive trees.',
		'The kitchen and living space share one side of the villa. A quieter wing holds the three bedrooms, all on the same level. Pale stone floors and oak cabinetry run through the house.',
	);
	$page        = wp_insert_post(
		array(
			'post_title'   => 'Casa Amália',
			'post_name'    => 'casa-amalia',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_content' => implode(
				"\n\n",
				array_map(
					static function ( $paragraph ) {
						return get_comment_delimited_block_content( 'core/paragraph', array(), '<p>' . esc_html( $paragraph ) . '</p>' );
					},
					$description
				)
			),
		),
		true
	);
	if ( is_wp_error( $page ) ) {
		throw new \RuntimeException( esc_html( $page->get_error_message() ) );
	}

	// Each fresh preview has future appointments, including Saturday at 11 AM.
	$saturday = current_datetime()->modify( 'next saturday' );
	$open     = array();
	$private  = array();
	foreach ( array( $saturday, $saturday->modify( '+1 week' ) ) as $day ) {
		foreach ( array( '10:00', '11:00', '12:00' ) as $time ) {
			$open[] = $day->format( 'Y-m-d' ) . ' ' . $time;
		}
		foreach ( array( '+2 days', '+4 days' ) as $offset ) {
			foreach ( array( '10:30', '14:00', '16:30' ) as $time ) {
				$private[] = $day->modify( $offset )->format( 'Y-m-d' ) . ' ' . $time;
			}
		}
	}

	$photos = array(
		import_photo( $page, 'villa', 'Pool & exterior', 'White arches and bougainvillea beside the pool at Casa Amália.' ),
		import_photo( $page, 'living', 'Living room', 'Linen sectional and woven lounge chair facing the pool through open glass doors.' ),
		import_photo( $page, 'kitchen', 'Kitchen', 'Oak kitchen with a travertine island, three stools and twin woven pendant lights.' ),
		import_photo( $page, 'bedroom', 'Main bedroom', 'Main bedroom with linen bedding and an arched terrace overlooking the Atlantic.' ),
		import_photo( $page, 'terrace', 'Dining terrace', 'An outdoor dining table under a shaded arch overlooking the pool and cliffs.' ),
	);
	update_post_meta(
		$page,
		'_oh_listing',
		array(
			'address'       => '18 Rua das Oliveiras, Lagos',
			'location'      => 'Porto de Mós, Lagos, Portugal',
			'ref'           => 'MA-018',
			'status'        => 'available',
			'price'         => '€1,850,000',
			'beds'          => '3',
			'baths'         => '3',
			'built'         => '218',
			'plot'          => '720',
			'energy'        => 'A',
			'features'      => "Ocean views\nPrivate pool\nCovered terrace\nLandscaped garden\nUnderfloor heating\nTwo parking spaces",
			'neighbourhood' => 'Porto de Mós sits on the western side of Lagos, above a broad stretch of sand. Walk down to the beach for lunch or follow the headland towards the coves of Ponta da Piedade.',
			'agent'         => 'Sofia Martins',
			'email'         => 'sofia@example.com',
			'phone'         => '+351 000 000 018',
			'bio'           => 'I’ll meet you at the villa, walk you through each room and answer your questions about life in Lagos.',
			'open'          => implode( "\n", $open ),
			'private'       => implode( "\n", $private ),
			'photos'        => $photos,
			'portrait'      => import_photo( $page, 'agent', 'Sofia Martins', 'Sofia Martins, listing agent.' ),
			'plan'          => 0,
		)
	);
	set_post_thumbnail( $page, $photos[0] );
	update_option( 'oh_sample_page', $page );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page );
}

seed();
