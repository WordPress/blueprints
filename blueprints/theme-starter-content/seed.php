<?php
/**
 * Seeds starter content showcasing WordPress 7.2's default Ipsum block theme.
 *
 * Uses Ipsum's own bundled WebP imagery and native block patterns so the site
 * boots cleanly with zero external network dependencies.
 *
 * @package WordPressBlueprints
 */

require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

wp_set_current_user( 1 );

/**
 * Copies a bundled WebP image from the active Ipsum theme into Media Library.
 *
 * @param string $filename Image filename under ipsum/assets/images/.
 * @param string $title    Attachment title.
 * @param string $alt      Image alt text.
 * @return int Attachment ID or 0 on failure.
 */
function ipsum_starter_import_theme_image( $filename, $title, $alt ) {
	$source_path = get_parent_theme_file_path( 'assets/images/' . $filename );
	if ( ! is_readable( $source_path ) ) {
		return 0;
	}

	$upload_dir = wp_upload_dir();
	if ( ! empty( $upload_dir['error'] ) ) {
		return 0;
	}

	wp_mkdir_p( $upload_dir['path'] );
	$dest_filename = wp_unique_filename( $upload_dir['path'], $filename );
	$dest_path     = trailingslashit( $upload_dir['path'] ) . $dest_filename;

	if ( ! copy( $source_path, $dest_path ) ) {
		return 0;
	}

	$filetype      = wp_check_filetype( $dest_filename, null );
	$attachment_id = wp_insert_attachment(
		array(
			'guid'           => trailingslashit( $upload_dir['url'] ) . $dest_filename,
			'post_mime_type' => ! empty( $filetype['type'] ) ? $filetype['type'] : 'image/webp',
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$dest_path
	);

	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		return 0;
	}

	$metadata = wp_generate_attachment_metadata( $attachment_id, $dest_path );
	if ( ! is_wp_error( $metadata ) && is_array( $metadata ) ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}

	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );

	return (int) $attachment_id;
}

// Import editorial photography already bundled with Ipsum.
$media = array(
	'essays'    => ipsum_starter_import_theme_image(
		'ipsum-cover-essays.webp',
		'Open notebook on a sunlit wooden desk',
		'An open notebook resting on a wooden desk in soft daylight.'
	),
	'facade'    => ipsum_starter_import_theme_image(
		'ipsum-facade.webp',
		'Minimalist architectural facade in morning light',
		'Sunlit concrete and plaster facade casting crisp architectural shadows.'
	),
	'letter'    => ipsum_starter_import_theme_image(
		'ipsum-lead-letter.webp',
		'Metal letterpress type blocks',
		'Close-up of traditional metal letterpress type blocks arranged in rows.'
	),
	'studio'    => ipsum_starter_import_theme_image(
		'ipsum-studio-closeup.webp',
		'Quiet studio workspace detail',
		'A quiet design studio desk with paper and everyday tools.'
	),
);

// Create editorial categories.
$category_ids = array();
$categories   = array(
	'essays'   => array( 'Essays', 'Longer reflections on writing, publishing, and quiet design.' ),
	'pictures' => array( 'Pictures', 'Short visual notes on light, architecture, and everyday objects.' ),
	'notes'    => array( 'Notes', 'Brief studio dispatches and working ideas.' ),
);

foreach ( $categories as $slug => $details ) {
	$existing = get_term_by( 'slug', $slug, 'category' );
	if ( $existing ) {
		$category_ids[ $slug ] = (int) $existing->term_id;
		continue;
	}

	$created = wp_insert_term(
		$details[0],
		'category',
		array(
			'slug'        => $slug,
			'description' => $details[1],
		)
	);
	if ( ! is_wp_error( $created ) ) {
		$category_ids[ $slug ] = (int) $created['term_id'];
	}
}

// Seed 4 starter blog posts.
$starter_posts = array(
	array(
		'post_title'    => 'Write the sentence first, let the page follow',
		'post_name'     => 'write-the-sentence-first',
		'post_date'     => '2026-12-12 09:30:00',
		'post_category' => array( $category_ids['essays'] ),
		'thumbnail'     => $media['essays'],
		'post_excerpt'  => 'Why Ipsum starts from a single 640-pixel reading column, quiet dotted links, and palettes that re-ink the whole site in one click.',
		'post_content'  => <<<'HTML'
<!-- wp:paragraph -->
<p>Most themes arrive dressed for a press release: hero banners stacked over feature grids, waiting for copy you have not written yet. Ipsum takes the opposite premise. Open a fresh post, write one honest paragraph, and the page already feels finished.</p>
<!-- /wp:paragraph -->

<!-- wp:quote -->
<blockquote class="wp-block-quote"><!-- wp:paragraph -->
<p>A good default theme stays quiet until your own words arrive—and still stays quiet once they do.</p>
<!-- /wp:paragraph --><cite>Notes on Ipsum, WordPress 7.2</cite></blockquote>
<!-- /wp:quote -->

<!-- wp:heading -->
<h2 class="wp-block-heading">One column, seven variable voices</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Try opening <strong>Appearance → Editor → Styles</strong> in the top toolbar to switch between Ipsum's built-in color and typography variations—from the crisp default Inter layout to <em>Blue Hour</em>, <em>Golden Hour</em>, and <em>Evening</em>. Because every pattern uses theme palette slugs rather than literal colors, the entire site re-inks cleanly together.</p>
<!-- /wp:paragraph -->

<!-- wp:code {"className":"is-style-evening"} -->
<pre class="wp-block-code is-style-evening"><code>/* Ipsum keeps its measure narrow and legible */
:root {
	--wp--style--global--content-size: 640px;
	--wp--style--global--wide-size: 1280px;
}</code></pre>
<!-- /wp:code -->
HTML
	),
	array(
		'post_title'    => 'Morning light across concrete and plaster',
		'post_name'     => 'morning-light-concrete-plaster',
		'post_date'     => '2026-12-09 08:15:00',
		'post_category' => array( $category_ids['pictures'] ),
		'thumbnail'     => $media['facade'],
		'post_excerpt'  => 'Three minutes after sunrise the corner facade turns from flat slate into a crisp geometric grid.',
		'post_content'  => <<<'HTML'
<!-- wp:paragraph -->
<p>Three minutes after sunrise the corner facade turns from flat slate into a crisp geometric grid. Walking the same street every morning is mostly an exercise in noticing how shadow edges migrate by half a centimeter each week.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Browse the <a href="/gallery/">Gallery page</a> for Ipsum's offset three-column photo layout, built directly from the theme's native <code>ipsum/gallery-offset</code> block pattern.</p>
<!-- /wp:paragraph -->
HTML
	),
	array(
		'post_title'    => 'Lead type, margins, and why 640 pixels still reads best',
		'post_name'     => 'lead-type-margins-640-pixels',
		'post_date'     => '2026-12-05 14:40:00',
		'post_category' => array( $category_ids['essays'] ),
		'thumbnail'     => $media['letter'],
		'post_excerpt'  => 'Screens grew wider over the last twenty years, but human eye-tracking across a line of prose barely changed at all.',
		'post_content'  => <<<'HTML'
<!-- wp:paragraph -->
<p>Screens grew wider over the last twenty years, yet the comfortable measure for running prose barely budged: roughly 60 to 72 characters per line. Keep the body column narrow, let photographs and tables step out to the wide rail, and reading stops feeling like work.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><strong>Constrained body text:</strong> 640px keeps eye travel effortless on large displays.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Fluid display headings:</strong> <code>x-large</code> and <code>xx-large</code> scale smoothly down on phones.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Meta voice:</strong> Dates, categories, and pagination share one crisp Manrope scale.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
HTML
	),
	array(
		'post_title'    => 'Notes from a quiet desk',
		'post_name'     => 'notes-from-a-quiet-desk',
		'post_date'     => '2026-12-01 17:05:00',
		'post_category' => array( $category_ids['notes'] ),
		'thumbnail'     => $media['studio'],
		'post_excerpt'  => 'Small things worth keeping in view this week: an events schedule, an About card, and a clean place to draft.',
		'post_content'  => <<<'HTML'
<!-- wp:paragraph -->
<p>This starter site wires together several of Ipsum's built-in patterns so you can explore and edit them immediately in WordPress Playground:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><a href="/">Home</a> — uses <code>ipsum/page-blog-home</code> with the opening statement, full post stream, and inverted subscribe card.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="/about/">About</a> — uses <code>ipsum/page-bio</code> for an editorial author profile card.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="/gallery/">Gallery</a> — uses <code>ipsum/gallery-offset</code> for mixed-ratio photography.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="/events/">Events</a> — uses <code>ipsum/events-list</code> with dotted dividers.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="/contact/">Contact</a> — uses <code>ipsum/contact-say-hi</code>.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
HTML
	),
);

$first_post_id = 0;
foreach ( $starter_posts as $index => $item ) {
	$post_id = wp_insert_post(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'post_author'    => 1,
			'post_title'     => $item['post_title'],
			'post_name'      => $item['post_name'],
			'post_date'      => $item['post_date'],
			'post_excerpt'   => $item['post_excerpt'],
			'post_content'   => $item['post_content'],
			'post_category'  => $item['post_category'],
			'comment_status' => 'open',
		)
	);

	if ( ! is_wp_error( $post_id ) && $post_id ) {
		if ( ! empty( $item['thumbnail'] ) ) {
			set_post_thumbnail( $post_id, $item['thumbnail'] );
		}
		if ( 0 === $index ) {
			$first_post_id = (int) $post_id;
		}
	}
}

// Seed one reader comment on the lead post so Ipsum's comment count & CTA binding show in action.
if ( $first_post_id ) {
	wp_insert_comment(
		array(
			'comment_post_ID'      => $first_post_id,
			'comment_author'       => 'Elena',
			'comment_author_email' => 'elena@example.org',
			'comment_content'      => 'Switching between Blue Hour and Evening in Global Styles without a single color clashing is such a clean detail.',
			'comment_approved'     => 1,
			'comment_date'         => '2026-12-12 11:20:00',
		)
	);
}

// Create starter pages built from Ipsum's native block patterns.
$home_id = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_author'  => 1,
		'post_title'   => 'Home',
		'post_name'    => 'home',
		'post_content' => '<!-- wp:pattern {"slug":"ipsum/page-blog-home"} /-->',
		'meta_input'   => array(
			'_wp_page_template' => 'page-no-title',
		),
	)
);

$nav_pages = array(
	array(
		'title'    => 'About',
		'slug'     => 'about',
		'template' => 'page-no-title',
		'content'  => '<!-- wp:pattern {"slug":"ipsum/page-bio"} /-->',
	),
	array(
		'title'    => 'Gallery',
		'slug'     => 'gallery',
		'template' => '',
		'content'  => '<!-- wp:pattern {"slug":"ipsum/gallery-offset"} /-->',
	),
	array(
		'title'    => 'Events',
		'slug'     => 'events',
		'template' => '',
		'content'  => '<!-- wp:pattern {"slug":"ipsum/events-list"} /-->',
	),
	array(
		'title'    => 'Contact',
		'slug'     => 'contact',
		'template' => 'page-no-title',
		'content'  => '<!-- wp:pattern {"slug":"ipsum/contact-say-hi"} /-->',
	),
);

$nav_blocks = array();
foreach ( $nav_pages as $page_def ) {
	$args = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_author'  => 1,
		'post_title'   => $page_def['title'],
		'post_name'    => $page_def['slug'],
		'post_content' => $page_def['content'],
	);
	if ( '' !== $page_def['template'] ) {
		$args['meta_input'] = array( '_wp_page_template' => $page_def['template'] );
	}
	$page_id = wp_insert_post( $args );
	if ( ! is_wp_error( $page_id ) && $page_id ) {
		$url          = '/' . $page_def['slug'] . '/';
		$nav_blocks[] = sprintf(
			'<!-- wp:navigation-link {"label":"%1$s","type":"page","id":%2$d,"url":"%3$s","kind":"post-type"} /-->',
			esc_attr( $page_def['title'] ),
			(int) $page_id,
			esc_url_raw( $url )
		);
	}
}

// Create primary navigation menu picked up automatically by Ipsum's header.
if ( ! empty( $nav_blocks ) ) {
	wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_title'   => 'Primary Navigation',
			'post_content' => implode( "\n", $nav_blocks ),
		)
	);
}

// Configure the static front page to show Ipsum's Page Blog Home pattern.
if ( ! is_wp_error( $home_id ) && $home_id ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', (int) $home_id );
}

flush_rewrite_rules();
