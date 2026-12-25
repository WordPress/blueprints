<?php
namespace Menu_Studio;

defined( 'ABSPATH' ) || exit;

function menus() {
	return array(
		'pub'     => array(
			'label'    => 'Pub',
			'name'     => 'The Stag',
			'tagline'  => 'Public house · Est. 1892',
			'sections' => array(
				'Pub favourites' => array(
					array( 'Steak & ale pie', '£16', 'Puff pastry, mash, stout gravy' ),
					array( 'Beer-battered cod', '£15', 'Chips, minted peas, tartare' ),
					array( 'Ploughman’s board', '£12', 'Cheddar, apple, house pickles' ),
				),
				'On tap'         => array(
					array( 'Amber bitter', '£5' ),
					array( 'Dry cider', '£5.50' ),
					array( 'Oat stout', '£6' ),
				),
			),
			'footer'   => 'Kitchen open noon to 10 pm',
		),
		'brunch'  => array(
			'label'    => 'Brunch',
			'name'     => 'Sunny Side',
			'tagline'  => 'All day breakfast club',
			'sections' => array(
				'The good stuff' => array(
					array( 'Ricotta hotcakes', '$14', 'Lemon curd & blueberries' ),
					array( 'Chilli eggs', '$13', 'Crispy potatoes, feta & herbs' ),
					array( 'Peach toast', '$11', 'Sourdough, honey & thyme' ),
				),
				'Freshly poured' => array(
					array( 'Blood orange juice', '$6' ),
					array( 'Cold brew', '$5' ),
					array( 'Peach bellini', '$9' ),
				),
			),
			'footer'   => 'Weekends · 8 am to 3 pm',
		),
		'coffee'  => array(
			'label'    => 'Coffee house',
			'name'     => 'Daybreak',
			'tagline'  => 'Coffee & bakehouse',
			'sections' => array(
				'Espresso bar' => array(
					array( 'Double espresso', '€2.50' ),
					array( 'Flat white', '€3.50' ),
					array( 'Cortado', '€3' ),
					array( 'Iced oat latte', '€4.50' ),
				),
				'Bakery'       => array(
					array( 'Almond croissant', '€4' ),
					array( 'Cardamom bun', '€3.50' ),
					array( 'Banana bread', '€3' ),
				),
			),
			'footer'   => 'Beans roasted here every Friday',
		),
		'vegan'   => array(
			'label'    => 'Vegan',
			'name'     => 'Wildleaf',
			'tagline'  => 'Plant kitchen & juice bar',
			'sections' => array(
				'From the garden' => array(
					array( 'Green goddess', '€13', 'Peas, farro, tahini & dill' ),
					array( 'Charred aubergine', '€15', 'Miso, black rice & sesame' ),
					array( 'Oyster mushroom bun', '€12', 'Pickled cabbage & chilli jam' ),
				),
				'Cold pressed'    => array(
					array( 'Beet & ginger', '€5' ),
					array( 'Pear & fennel', '€6' ),
				),
			),
			'footer'   => 'Lunch served 11 am to 4 pm',
		),
		'classic' => array(
			'label'    => 'Classic',
			'name'     => 'Bellini',
			'tagline'  => 'Trattoria italiana',
			'sections' => array(
				'Antipasti' => array(
					array( 'Burrata', '€12', 'Heirloom tomatoes, basil oil' ),
					array( 'Vitello tonnato', '€15', 'Veal, capers, tuna sauce' ),
				),
				'Primi'     => array(
					array( 'Tagliatelle al ragù', '€21', 'Slow-braised beef, Parmigiano' ),
					array( 'Risotto al limone', '€19', 'Lemon, butter, thyme' ),
				),
				'Dolci'     => array( array( 'Tiramisù', '€8' ) ),
			),
			'footer'   => 'Buon appetito',
		),
		'modern'  => array(
			'label'    => 'Modern',
			'name'     => 'Forma',
			'tagline'  => 'Seasonal plates · Dinner',
			'sections' => array(
				'Small plates' => array(
					array( 'Scallop', '$18', 'Yuzu, cucumber, shiso' ),
					array( 'Tomato', '$14', 'Plum, smoked oil, rye' ),
				),
				'Large plates' => array(
					array( 'Sea bass', '$32', 'Fennel, mussels, saffron' ),
					array( 'Duck', '$36', 'Cherry, chicory, black garlic' ),
				),
				'To finish'    => array( array( 'Dark chocolate', '$12', 'Olive oil, sea salt' ) ),
			),
			'footer'   => 'Tuesday to Saturday · 6 pm to 11 pm',
		),
	);
}

function group( $class, $label, $children ) {
	return get_comment_delimited_block_content(
		'core/group',
		array( 'className' => $class, 'metadata' => array( 'name' => $label ) ),
		'<div class="wp-block-group ' . esc_attr( $class ) . '">' . implode( "\n\n", $children ) . '</div>'
	);
}

function paragraph( $class, $text ) {
	return get_comment_delimited_block_content(
		'core/paragraph',
		array( 'className' => $class ),
		'<p class="' . esc_attr( $class ) . '">' . esc_html( $text ) . '</p>'
	);
}

function menu_blocks( $style, $menu ) {
	$header = group(
		'ms-head',
		'Restaurant',
		array(
			get_comment_delimited_block_content( 'core/heading', array( 'level' => 1 ), '<h1 class="wp-block-heading">' . esc_html( $menu['name'] ) . '</h1>' ),
			paragraph( 'ms-tagline', $menu['tagline'] ),
		)
	);
	$sections = array();
	foreach ( $menu['sections'] as $name => $dishes ) {
		$rows = array( get_comment_delimited_block_content( 'core/heading', array(), '<h2 class="wp-block-heading">' . esc_html( $name ) . '</h2>' ) );
		foreach ( $dishes as $dish ) {
			$fields = array( paragraph( 'ms-dish', $dish[0] ), paragraph( 'ms-price', $dish[1] ) );
			if ( isset( $dish[2] ) ) {
				$fields[] = paragraph( 'ms-note', $dish[2] );
			}
			$rows[] = group( 'ms-row', 'Menu item', $fields );
		}
		$sections[] = group( 'ms-section', $name, $rows );
	}
	return group(
		'ms-menu ms-' . $style,
		$menu['label'] . ' menu',
		array( $header, group( 'ms-list', 'Menu sections', $sections ), paragraph( 'ms-footer', $menu['footer'] ) )
	);
}

function seed() {
	$pages = get_option( 'menu_studio_pages', array() );
	if ( ! $pages ) {
		$preferences = get_user_option( 'persisted_preferences', 1 ) ?: array();
		$preferences['core/edit-post']['welcomeGuide'] = false;
		update_user_option( 1, 'persisted_preferences', $preferences );
	}
	foreach ( menus() as $style => $menu ) {
		if ( isset( $pages[ $style ] ) && 'page' === get_post_type( $pages[ $style ] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_author'  => 1,
				'post_title'   => $menu['label'] . ' menu',
				'post_name'    => $style . '-menu',
				'post_content' => wp_slash( menu_blocks( $style, $menu ) ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new \RuntimeException( $id->get_error_message() );
		}
		$pages[ $style ] = $id;
		update_option( 'menu_studio_pages', $pages );
	}
}

add_action( 'init', static function () {
	register_block_pattern_category( 'restaurant-menus', array( 'label' => 'Restaurant menus' ) );
	foreach ( menus() as $style => $menu ) {
		register_block_pattern(
			'menu-studio/' . $style,
			array(
				'title'         => $menu['label'] . ' menu',
				'categories'    => array( 'restaurant-menus' ),
				'postTypes'     => array( 'page' ),
				'viewportWidth' => 720,
				'content'       => menu_blocks( $style, $menu ),
			)
		);
	}
} );
