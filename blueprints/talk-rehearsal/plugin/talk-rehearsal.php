<?php
/**
 * Plugin Name: Talk Rehearsal
 * Description: Draft your pitch, time each section and practice audience questions before your talk. Embed with [wp_event_talk_rehearsal].
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'wp_event_talk_rehearsal', static function () {
	return sprintf(
		'<iframe src="%s" title="%s" width="100%%" height="960" loading="lazy" style="border:0"></iframe>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_attr( 'Talk Rehearsal' )
	);
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( $links ) {
	array_unshift( $links, sprintf(
		'<a href="%s">%s</a>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_html__( 'Open tool', 'talk-rehearsal' )
	) );
	return $links;
} );
