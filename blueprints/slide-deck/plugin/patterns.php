<?php
namespace Playground\Slides;

defined( 'ABSPATH' ) || exit;

// Layout name followed by the default fields for an individual slide.
function layouts() {
	return array(
		'title'      => array( __( 'Title', 'slide-deck' ), 'Community talk', 'Better together.', 'Alex Rivera' ),
		'portrait'   => array( __( 'Speaker introduction', 'slide-deck' ), 'Featured speaker', 'Maya Ellis', 'Community designer' ),
		'agenda'     => array( __( 'Agenda', 'slide-deck' ), 'Today', 'What we’ll cover', '01   The idea', '02   A small experiment', '03   What comes next' ),
		'section'    => array( __( 'Section divider', 'slide-deck' ), 'Part one', 'Start with a question.' ),
		'image'      => array( __( 'Text and image', 'slide-deck' ), 'Field notes', 'Show the process', 'Add a photo that shows how the work came together.' ),
		'columns'    => array( __( 'Two columns', 'slide-deck' ), 'In practice', 'A shared goal', 'Pair up and share one thing you want to learn.', 'Decide what you can teach each other today.' ),
		'quote'      => array( __( 'Quote', 'slide-deck' ), 'A reminder', '“One good question can change the whole conversation.”', 'Workshop notes' ),
		'stat'       => array( __( 'Statistic', 'slide-deck' ), 'By the numbers', '42%', 'of participants came to their first meetup this year.' ),
		'code'       => array( __( 'Code', 'slide-deck' ), 'A small example', 'Hello, blocks', "function greet( name ) {\n    return 'Hello, ' + name;\n}" ),
		'comparison' => array( __( 'Comparison', 'slide-deck' ), 'A change in focus', 'Before and after', 'Before', 'A long list of tasks.', 'After', 'One clear next step.' ),
		'closing'    => array( __( 'Closing', 'slide-deck' ), 'Questions?', 'Thank you.', 'hello@example.org' ),
	);
}

// Generate native block markup so every field remains independently editable.
function slide( $layout, $fields = null, $style = 'plain' ) {
	$defaults = layouts()[ $layout ];
	$name     = array_shift( $defaults );
	$fields ??= $defaults;
	$classes  = 'pg-slide pg-' . $layout . ' pg-' . $style;
	$attrs    = array( 'metadata' => array( 'name' => $name ), 'className' => $classes );
	$blocks   = array();
	foreach ( $fields as $index => $value ) {
		if ( '' === $value ) {
			continue;
		}
		$text = esc_html( $value );
		if ( 1 === $index ) {
			$blocks[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$text</h2>\n<!-- /wp:heading -->";
		} elseif ( 'code' === $layout && 2 === $index ) {
			$blocks[] = "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>$text</code></pre>\n<!-- /wp:code -->";
		} else {
			$class    = 'pg-field-' . $index;
			$blocks[] = "<!-- wp:paragraph {\"className\":\"$class\"} -->\n<p class=\"$class\">$text</p>\n<!-- /wp:paragraph -->";
		}
	}
	if ( 'portrait' === $layout ) {
		$src      = esc_url( plugins_url( 'speaker.webp', __FILE__ ) );
		$alt      = esc_attr__( 'Speaker wearing a red blazer and headset microphone', 'slide-deck' );
		$blocks[] = "<!-- wp:image -->\n<figure class=\"wp-block-image\"><img src=\"$src\" alt=\"$alt\"/></figure>\n<!-- /wp:image -->";
	}
	if ( 'image' === $layout ) {
		$blocks[] = '<!-- wp:image -->
<figure class="wp-block-image"><img alt=""/></figure>
<!-- /wp:image -->';
	}
	return '<!-- wp:group ' . serialize_block_attributes( $attrs ) . " -->\n" .
		'<div class="wp-block-group ' . $classes . '">' . implode( "\n\n", $blocks ) . "</div>\n<!-- /wp:group -->";
}

function starters() {
	$decks = array(
		'community' => array(
			'name'   => __( 'Community Talk', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'WordCamp', 'Better together.', 'Alex Rivera' ),
				array( 'portrait', 'Meet your speaker', 'Alex Rivera', 'WordPress meetup organizer' ),
				array( 'agenda', 'Meet your community', 'From visitor to volunteer', '01   Find a meetup', '02   Bring a question', '03   Share what you learn' ),
				array( 'section', '01  /  Getting started', 'Everyone has a first meetup.' ),
				array( 'columns', '02  /  Making connections', 'Break the ice', 'Ask someone what they’re building with WordPress.', 'Offer to test a feature or read a draft together.' ),
				array( 'quote', '03  /  Giving back', '“The question you ask today might be tomorrow’s tutorial.”', 'Meetup notes' ),
				array( 'closing', 'Join us', 'See you next month.', 'Find a group at events.wordpress.org' ),
			),
		),
		'speaker' => array(
			'name'   => __( 'Speaker Spotlight', 'slide-deck' ),
			'slides' => array(
				array( 'portrait', 'Featured speaker', 'Maya Ellis', 'Designing a warmer welcome' ),
				array( 'columns', 'About me', 'Community designer', 'I help local organizers make meetups easier to join.', 'My first job as a volunteer was greeting people at the door.' ),
				array( 'agenda', 'Today’s talk', 'The first five minutes', '01   Make the entrance easy to find', '02   Introduce one person', '03   Offer a small way to help' ),
				array( 'comparison', 'Try this', 'A personal invitation', 'Instead of', '“Let us know if you need anything.”', 'Try', '“Would you like to meet our speakers?”' ),
				array( 'closing', 'Questions?', 'Let’s talk.', 'maya@example.org' ),
			),
		),
		'workshop' => array(
			'name'   => __( 'Workshop', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'Hands-on workshop', 'Ideas into action', 'Morgan Lee' ),
				array( 'portrait', 'Your facilitator', 'Morgan Lee', 'Product designer and prototyping coach' ),
				array( 'agenda', '30 minutes', 'Make a paper prototype', '05 min   Pick a challenge', '15 min   Sketch the flow', '10 min   Test with a partner' ),
				array( 'section', 'Exercise 01', 'How could a visitor find your next event?' ),
				array( 'columns', 'Exercise 02', 'Draw three screens', 'Sketch a homepage, an event listing and a registration form.', 'Mark the one action you want someone to take on each screen.' ),
				array( 'comparison', 'Exercise 03', 'Test in pairs', 'Designer', 'Listen without giving hints.', 'Visitor', 'Say what you expect as you tap.' ),
				array( 'closing', 'Reflection', 'What surprised you?', 'Share one change you’ll make to your design.' ),
			),
		),
		'developer' => array(
			'name'   => __( 'Developer Talk', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'Developer notes', 'Ship it safely', 'Sam Chen' ),
				array( 'portrait', 'About me', 'Sam Chen', 'Developer and test automation lead' ),
				array( 'section', '01 / Scope', 'Make the smallest useful change.' ),
				array( 'code', '02 / Test', 'Describe the behavior', "test( 'adds a slide', () => {\n    const deck = addSlide( [] );\n    expect( deck ).toHaveLength( 1 );\n} );" ),
				array( 'comparison', '03 / Review', 'Check the edges', 'New deck', 'Can you add the first slide?', 'Existing deck', 'Do older slides keep their order?' ),
				array( 'closing', '04 / Release', 'Ready to deploy?', 'Pair on the release and verify the result together.' ),
			),
		),
		'minimal' => array(
			'name'   => __( 'Minimal', 'slide-deck' ),
			'slides' => array(
				array( 'title', 'Design studies', 'Less, but better.', 'Jamie Park' ),
				array( 'portrait', 'About the speaker', 'Jamie Park', 'Designer and editor' ),
				array( 'quote', 'Focus', '“What should the audience remember tomorrow?”', 'A useful editing question' ),
				array( 'stat', 'Constraint', '1', 'idea per slide. Give it space to breathe.' ),
				array( 'comparison', 'Editing', 'Make room', 'Remove', 'Anything you have to explain twice.', 'Keep', 'A single example that makes the point.' ),
				array( 'closing', 'Discussion', 'Over to you.', 'Which slide would you simplify first?' ),
			),
		),
	);
	foreach ( $decks as $style => $deck ) {
		foreach ( $deck['slides'] as $i => $fields ) {
			$layout = array_shift( $fields );
			$decks[ $style ]['slides'][ $i ] = slide( $layout, $fields, $style );
		}
	}
	return $decks;
}
