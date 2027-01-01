<?php
namespace Playground\Slides;

defined( 'ABSPATH' ) || exit;

function designs() {
	return array(
		'community' => __( 'Community', 'slide-deck' ),
		'speaker'   => __( 'Spotlight', 'slide-deck' ),
		'workshop'  => __( 'Workshop', 'slide-deck' ),
		'developer' => __( 'Terminal', 'slide-deck' ),
		'minimal'   => __( 'Minimal', 'slide-deck' ),
	);
}

// Layout name followed by the default fields for an individual slide.
function layouts() {
	return array(
		'title'      => array( __( 'Opening slide', 'slide-deck' ), 'Community talk', 'Better together.', 'Alex Rivera' ),
		'portrait'   => array( __( 'Speaker introduction', 'slide-deck' ), 'Featured speaker', 'Alex Rivera', 'Community designer' ),
		'content'    => array( __( 'Title and text', 'slide-deck' ), 'In practice', 'Make the first move', 'Ask someone what they’re building with WordPress. Offer to test a feature or read a draft together.' ),
		'bullets'    => array( __( 'Bullet points', 'slide-deck' ), 'Final check', 'Before you present', 'Read the title from the back row.', 'Cut any text you plan to say aloud.', 'Check the contrast on the projector.' ),
		'agenda'     => array( __( 'Agenda', 'slide-deck' ), 'Today', 'What we’ll cover', '01   The idea', '02   A small experiment', '03   What comes next' ),
		'section'    => array( __( 'Section divider', 'slide-deck' ), 'Part one', 'Start with a question.' ),
		'image'      => array( __( 'Text and photo', 'slide-deck' ), 'Composition', 'Lead the eye', 'Follow the curve of the ramp. Notice where it takes you.' ),
		'columns'    => array( __( 'Two columns', 'slide-deck' ), 'In practice', 'A shared goal', 'Pair up and share one thing you want to learn.', 'Decide what you can teach each other today.' ),
		'quote'      => array( __( 'Quote', 'slide-deck' ), 'A reminder', '“One good question can change the whole conversation.”', 'Workshop notes' ),
		'stat'       => array( __( 'Statistic', 'slide-deck' ), 'By the numbers', '42%', 'of participants came to their first meetup this year.' ),
		'code'       => array( __( 'Code', 'slide-deck' ), 'A small example', 'Hello, blocks', "function greet( name ) {\n    return 'Hello, ' + name;\n}" ),
		'comparison' => array( __( 'Comparison', 'slide-deck' ), 'A change in focus', 'Before and after', 'Before', 'A long list of tasks.', 'After', 'One clear next step.' ),
		'question'   => array( __( 'Questions and discussion', 'slide-deck' ), 'Discussion', 'Questions?', 'What would you try first?' ),
		'closing'    => array( __( 'Closing and contact', 'slide-deck' ), 'Alex Rivera', 'Thank you.', 'alex@example.org', 'WordPress events', 'https://events.wordpress.org/' ),
	);
}

// The gallery needs only the static HTML. Patterns and drafts also need block delimiters.
function slide( $layout, $fields = null, $preview = false ) {
	$defaults = layouts()[ $layout ];
	$name     = array_shift( $defaults );
	$fields ??= $defaults;
	$classes  = 'pg-slide pg-' . $layout;
	$attrs    = array( 'metadata' => array( 'name' => $name ), 'className' => $classes );
	$blocks   = array();
	$block    = static function ( $type, $html, $attributes = array() ) use ( $preview ) {
		return $preview ? $html : get_comment_delimited_block_content( 'core/' . $type, $attributes, $html );
	};

	// The last two contact fields form one editable link.
	if ( 'closing' === $layout ) {
		$url = array_pop( $fields );
	}
	if ( 'bullets' === $layout ) {
		$items = array_splice( $fields, 2 );
	}
	foreach ( $fields as $index => $value ) {
		if ( '' === $value ) {
			continue;
		}
		$text = esc_html( $value );
		if ( 1 === $index ) {
			$blocks[] = $block( 'heading', "<h2 class=\"wp-block-heading\">$text</h2>" );
		} elseif ( 'code' === $layout && 2 === $index ) {
			$blocks[] = $block( 'code', "<pre class=\"wp-block-code\"><code>$text</code></pre>" );
		} else {
			if ( 'closing' === $layout && $index >= 2 ) {
				$href = esc_url( 2 === $index ? 'mailto:' . $value : $url );
				$text = '<a href="' . $href . '">' . $text . '</a>';
			}
			$class    = 'pg-field-' . $index;
			$blocks[] = $block( 'paragraph', "<p class=\"$class\">$text</p>", array( 'className' => $class ) );
		}
	}
	if ( 'bullets' === $layout ) {
		$list = '';
		foreach ( $items as $item ) {
			$list .= $block( 'list-item', '<li>' . esc_html( $item ) . '</li>' );
		}
		$blocks[] = $block( 'list', '<ul class="wp-block-list">' . $list . '</ul>' );
	}
	if ( 'portrait' === $layout || 'image' === $layout ) {
		if ( 'portrait' === $layout ) {
			$src = esc_url( plugins_url( 'speaker.webp', __FILE__ ) );
			$alt = esc_attr__( 'Speaker wearing a red blazer and headset microphone', 'slide-deck' );
		} else {
			$src = esc_url( wp_get_theme( 'twentytwentyfour' )->get_stylesheet_directory_uri() . '/assets/images/museum.webp' );
			$alt = esc_attr__( 'A curved ramp beneath a skylight at the Kiasma Museum in Helsinki', 'slide-deck' );
		}
		$blocks[] = $block( 'image', "<figure class=\"wp-block-image\"><img src=\"$src\" alt=\"$alt\"/></figure>" );
	}
	return $block( 'group', '<div class="wp-block-group ' . $classes . '">' . implode( "\n\n", $blocks ) . '</div>', $attrs );
}

// Keep the example data separate from the design and serialize only the chosen deck on creation.
function starters() {
	return array(
		'community' => array(
			'name'   => __( 'Community Talk', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'WordCamp', 'Better together.', 'Alex Rivera' ),
				array( 'portrait', 'Meet your speaker', 'Alex Rivera', 'WordPress meetup organizer' ),
				array( 'agenda', 'Meet your community', 'From visitor to volunteer', '01   Find a meetup', '02   Bring a question', '03   Share what you learn' ),
				array( 'section', '01  /  Getting started', 'Everyone has a first meetup.' ),
				array( 'content', '02  /  Making connections', 'Break the ice', 'Ask someone what they’re building with WordPress. Offer to test a feature or read a draft together.' ),
				array( 'quote', '03  /  Giving back', '“The question you ask today might be tomorrow’s tutorial.”', 'Meetup notes' ),
				array( 'question', 'Discussion', 'Questions?', 'Where will you volunteer first?' ),
				array( 'closing', 'Alex Rivera', 'Thank you.', 'alex@example.org', 'WordPress events', 'https://events.wordpress.org/' ),
			),
		),
		'lightning' => array(
			'name'   => __( 'First Lightning Talk', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'From a blank page', 'to a block pattern', 'Sam Rivera' ),
				array( 'portrait', 'My first meetup post', 'Sam Rivera', 'I write event listings for our local WordPress group.' ),
				array( 'comparison', 'The problem', 'Last month’s address', 'Copy a post', 'Old details can slip through.', 'Start with a pattern', 'Keep the layout. Fill in the blanks.' ),
				array( 'bullets', 'Live demo', 'Build a meetup pattern', 'Add a heading, date and venue.', 'Select the blocks and create a pattern.', 'Leave sync off for separate events.' ),
				array( 'content', 'Try it', 'Plan a second meetup', 'Insert the pattern into a new post. Change the venue and check that the first post still has its original address.' ),
				array( 'question', 'Your next post', 'What would you reuse?', 'Pick a layout you recreate every month. Which details change each time?' ),
			),
		),
		'speaker' => array(
			'name'   => __( 'Speaker Spotlight', 'slide-deck' ),
			'slides' => array(
				array( 'portrait', 'Featured speaker', 'Maya Ellis', 'Designing a warmer welcome' ),
				array( 'content', 'About me', 'Community designer', 'I help organizers make meetups easier to join. My first job was greeting people at the door.' ),
				array( 'agenda', 'Today’s talk', 'The first five minutes', '01   Make the entrance easy to find', '02   Introduce one person', '03   Offer a small way to help' ),
				array( 'comparison', 'Try this', 'A personal invitation', 'Instead of', '“Let us know if you need anything.”', 'Try', '“Would you like to meet our speakers?”' ),
				array( 'question', 'Discussion', 'Questions?', 'How do you welcome newcomers?' ),
				array( 'closing', 'Maya Ellis', 'Thank you.', 'maya@example.org', 'Community handbook', 'https://make.wordpress.org/community/handbook/' ),
			),
		),
		'workshop' => array(
			'name'   => __( 'Workshop', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'Hands-on workshop', 'Ideas into action', 'Morgan Lee' ),
				array( 'portrait', 'Your facilitator', 'Morgan Lee', 'Product designer and prototyping coach' ),
				array( 'agenda', '30 minutes', 'Make a paper prototype', '05 min   Pick a challenge', '15 min   Sketch the flow', '10 min   Test with a partner' ),
				array( 'content', 'Exercise 01', 'Pick a challenge', 'How could a visitor find your next event? Sketch the shortest route from the homepage.' ),
				array( 'columns', 'Exercise 02', 'Draw three screens', 'Sketch a homepage, an event listing and a registration form.', 'Mark the one action you want someone to take on each screen.' ),
				array( 'comparison', 'Exercise 03', 'Test in pairs', 'Designer', 'Listen without giving hints.', 'Visitor', 'Say what you expect as you tap.' ),
				array( 'question', 'Discussion', 'Questions?', 'What surprised you in testing?' ),
				array( 'closing', 'Morgan Lee', 'Thank you.', 'morgan@example.org', 'Learn WordPress', 'https://learn.wordpress.org/' ),
			),
		),
		'developer' => array(
			'name'   => __( 'Developer Talk', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'Developer notes', 'Ship it safely', 'Sam Chen' ),
				array( 'portrait', 'About me', 'Sam Chen', 'Developer and test automation lead' ),
				array( 'content', '01 / Scope', 'Start small', 'Pick a change you can describe in one sentence. Write down what a user should see.' ),
				array( 'code', '02 / Test', 'Describe the behavior', "test( 'adds a slide', () => {\n    const deck = addSlide( [] );\n    expect( deck ).toHaveLength( 1 );\n} );" ),
				array( 'comparison', '03 / Review', 'Check the edges', 'New deck', 'Can you add the first slide?', 'Existing deck', 'Do older slides keep their order?' ),
				array( 'question', 'Discussion', 'Questions?', 'Which edge case would you test?' ),
				array( 'closing', 'Sam Chen', 'Thank you.', 'sam@example.org', 'Developer resources', 'https://developer.wordpress.org/' ),
			),
		),
		'minimal' => array(
			'name'   => __( 'Minimal', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'Design studies', 'Less, but better.', 'Jamie Park' ),
				array( 'portrait', 'About the speaker', 'Jamie Park', 'Designer and editor' ),
				array( 'content', 'Focus', 'Choose one idea', 'What should the audience remember tomorrow? Write that sentence before you design the slide.' ),
				array( 'stat', 'Constraint', '1', 'idea per slide. Give it space to breathe.' ),
				array( 'image' ),
				array( 'comparison', 'Editing', 'Make room', 'Remove', 'Anything you have to explain twice.', 'Keep', 'A single example that makes the point.' ),
				array( 'bullets' ),
				array( 'question', 'Discussion', 'Questions?', 'Which slide would you simplify first?' ),
				array( 'closing', 'Jamie Park', 'Thank you.', 'jamie@example.org', 'WordPress design', 'https://make.wordpress.org/design/' ),
			),
		),
	);
}

function starter_slide( $fields, $preview = false ) {
	$layout = array_shift( $fields );
	return slide( $layout, $fields ?: null, $preview );
}
