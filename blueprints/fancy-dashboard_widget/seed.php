<?php
// Run once during Blueprint setup, independently of plugin activation.
require_once '/wordpress/wp-load.php';

$authors = array();
foreach ( array( 'Maya Chen', 'Jon Bell', 'Ana Costa' ) as $name ) {
	$login = sanitize_title( $name );
	$id    = username_exists( $login );
	if ( ! $id ) {
		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password(),
				'display_name' => $name,
				'role'         => 'author',
			)
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
	}
	$authors[] = $id;
}

$stories = array(
	array(
		'How to join our first neighborhood photo walk',
		'Meet us by the clock tower at 10 on Saturday. Bring a camera or a phone and a favorite street to share. We will finish at the riverside market.',
		'Can we bring a friend along on Saturday?',
	),
	array(
		'Inside the print studio',
		'We spent an afternoon with the printers on Maple Street. Their oldest press still turns out the posters for our summer concerts.',
		'I still have last year’s concert poster on my wall.',
	),
	array(
		'A field guide to the river trail',
		'Start at the footbridge and follow the blue signs downstream. The path past the old mill is the best place to spot kingfishers in the morning.',
		'We saw two kingfishers just past the bridge!',
	),
	array(
		'Meet the market gardeners',
		'Three families share the greenhouse behind the station. This spring they are growing extra tomato seedlings for the community garden.',
		'Will there be seedlings at the next market?',
	),
	array(
		'The library after hours',
		'On the last Thursday of each month the reading room stays open until nine for a quiet hour of writing and a round of readings.',
		'The reading room is a wonderful spot for writing.',
	),
);

foreach ( $stories as $index => list( $title, $content, $comment ) ) {
	$slug = sanitize_title( $title );
	if ( get_page_by_path( $slug, OBJECT, 'post' ) ) {
		continue;
	}

	$date    = current_datetime()->modify( '-' . ( 3 * $index + 1 ) . ' days' );
	$post_id = wp_insert_post(
		array(
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_status'  => 'publish',
			'post_author'  => $authors[ $index % count( $authors ) ],
			'post_date'    => $date->format( 'Y-m-d H:i:s' ),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		throw new RuntimeException( $post_id->get_error_message() );
	}

	if ( ! wp_insert_comment(
		array(
			'comment_post_ID'  => $post_id,
			'comment_author'   => 'Sam Rivera',
			'comment_content'  => $comment,
			'comment_approved' => 1,
			'comment_date'     => $date->modify( '+2 hours' )->format( 'Y-m-d H:i:s' ),
		)
	) ) {
		throw new RuntimeException( 'Could not add a comment to ' . $title );
	}
}
