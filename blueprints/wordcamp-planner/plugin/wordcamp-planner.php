<?php
/**
 * Plugin Name: WordCamp Planner
 * Description: Plan a WordCamp with a dated checklist, calls for speakers and volunteers, sponsor preparation and calendar exports. Embed with [wp_event_wordcamp_planner].
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'wp_event_wordcamp_planner', static function () {
	return sprintf(
		'<iframe src="%s" title="%s" width="100%%" height="960" loading="lazy" style="border:0"></iframe>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_attr( 'WordCamp Planner' )
	);
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( $links ) {
	array_unshift( $links, sprintf(
		'<a href="%s">%s</a>',
		esc_url( plugins_url( 'index.html', __FILE__ ) ),
		esc_html__( 'Open tool', 'wordcamp-planner' )
	) );
	return $links;
} );
