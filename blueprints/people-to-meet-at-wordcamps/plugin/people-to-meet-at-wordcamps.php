<?php
/**
 * Plugin Name: People to Meet at WordCamps
 * Description: Choose conversation starters, add names and keep track of introductions and follow-ups. Embed with [wp_event_people_to_meet_at_wordcamps].
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'wp_event_people_to_meet_at_wordcamps', static function () {
	return sprintf(
		'<iframe src="%s" title="%s" width="100%%" height="960" loading="lazy" style="border:0"></iframe>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_attr( 'People to Meet at WordCamps' )
	);
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( $links ) {
	array_unshift( $links, sprintf(
		'<a href="%s">%s</a>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_html__( 'Open tool', 'people-to-meet-at-wordcamps' )
	) );
	return $links;
} );
