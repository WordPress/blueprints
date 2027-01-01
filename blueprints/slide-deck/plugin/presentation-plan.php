<?php
namespace Playground\Slides;

defined( 'ABSPATH' ) || exit;

function parse_presentation_plan( $raw ) {
	$error = new \WP_Error( 'invalid_plan', __( 'Invalid or unsupported presentation plan. Export a JSON file from Talk Rehearsal (up to 32 KB).', 'slide-deck' ) );
	if ( ! is_string( $raw ) || strlen( $raw ) > 32768 ) {
		return $error;
	}
	$plan = json_decode( $raw, false, 16 );
	$int  = static function ( $value, $min, $max ) {
		return is_int( $value ) && $value >= $min && $value <= $max;
	};
	$text = static function ( $value, $max, $required = false ) {
		return is_string( $value ) && preg_match( '/^.{0,' . $max . '}$/usD', $value ) &&
			! preg_match( '/[\x00-\x1f\x7f]/', $value ) && ( ! $required || '' !== trim( $value ) );
	};
	if ( ! is_object( $plan ) || ( $plan->type ?? null ) !== 'wordcamp-presentation-plan' ||
		( $plan->schemaVersion ?? null ) !== 1 || ! $text( $plan->title ?? null, 120, true ) ||
		! $text( $plan->audience ?? null, 140 ) || ! is_array( $plan->objectives ?? null ) ||
		count( $plan->objectives ) > 5 || ! $int( $plan->durationSeconds ?? null, 60, 14400 ) ||
		! $int( $plan->questionsSeconds ?? 0, 0, 3600 ) || ! is_array( $plan->sections ?? null ) ||
		count( $plan->sections ) < 1 || count( $plan->sections ) > 60 ) {
		return $error;
	}
	foreach ( $plan->objectives as $objective ) {
		if ( ! $text( $objective, 240, true ) ) {
			return $error;
		}
	}
	$ids   = array();
	$total = 0;
	foreach ( $plan->sections as $section ) {
		if ( ! is_object( $section ) || ! is_string( $section->id ?? null ) ||
			! preg_match( '/^[a-z0-9-]{1,64}$/D', $section->id ) || isset( $ids[ $section->id ] ) ||
			! $text( $section->title ?? null, 1000, true ) || ! $int( $section->durationSeconds ?? null, 1, 14400 ) ) {
			return $error;
		}
		$ids[ $section->id ] = true;
		$total += $section->durationSeconds;
	}
	if ( $total !== $plan->durationSeconds ) {
		return $error;
	}
	// Project the public fields only, never retain unknown/private backup fields.
	return array(
		'schemaVersion'    => 1,
		'type'             => 'wordcamp-presentation-plan',
		'title'            => $plan->title,
		'audience'         => $plan->audience,
		'objectives'       => $plan->objectives,
		'durationSeconds'  => $plan->durationSeconds,
		'questionsSeconds' => $plan->questionsSeconds ?? 0,
		'sections'         => array_map( static function ( $section ) {
			return array_intersect_key( (array) $section, array_flip( array( 'id', 'title', 'durationSeconds' ) ) );
		}, $plan->sections ),
	);
}

function presentation_plan_content( $plan ) {
	$slides = array( slide( 'title', array( __( 'WordCamp talk', 'slide-deck' ), $plan['title'], $plan['audience'] ) ) );
	if ( $plan['objectives'] ) {
		$slides[] = slide( 'bullets', array_merge( array( '', __( 'What you will learn', 'slide-deck' ) ), $plan['objectives'] ) );
	}
	foreach ( $plan['sections'] as $index => $section ) {
		$slides[] = slide( 'content', array(
			sprintf( __( 'Section %d', 'slide-deck' ), $index + 1 ),
			$section['title'],
			__( 'Add your example or key point here.', 'slide-deck' )
		) );
	}
	return implode( "\n\n", $slides );
}
