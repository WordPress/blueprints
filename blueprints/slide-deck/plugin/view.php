<?php
namespace Playground\Slides;

defined( 'ABSPATH' ) || exit;

function icon( $name ) {
	$paths = array(
		'plus'     => 'M5 12h14M12 5v14',
		'download' => 'M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5',
		'help'     => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M9 9a3 3 0 1 1 5 2.25c-1 .75-2 1-2 2.75m0 3v.1',
		'play'     => 'M6 4v16l13-8Z',
		'print'    => 'M6 8V3h12v5M6 17H3V8h18v9h-3M6 14h12v7H6zM17 11h1',
		'edit'     => 'm4 16 12-12 4 4L8 20H4zM13 7l4 4',
		'exit'     => 'M6 6l12 12M6 18 18 6',
		'full'     => 'M4 10V4h6m4 0h6v6m0 4v6h-6m-4 0H4v-6',
		'previous' => 'M15 5l-7 7 7 7',
		'next'     => 'M9 5l7 7-7 7',
		'arrow'    => 'M3 12h17m-7-7 7 7-7 7',
		'check'    => 'M5 12l5 5L20 6',
		'upload'   => 'M12 16V3m-5 5 5-5 5 5M4 15v5h16v-5',
		'deck'     => 'M3 4h18v13H3zM12 17v4m-5 0h10',
	);
	printf( '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="%s"/></svg>', esc_attr( $paths[ $name ] ) );
}

function starter_picker( $decks ) {
	?>
	<div class="pg-picker">
		<div class="pg-canvas">
			<div class="pg-preview">
				<?php foreach ( $decks as $key => $deck ) : ?>
					<template id="pg-example-<?php echo esc_attr( $key ); ?>">
						<?php foreach ( $deck['slides'] as $fields ) : ?>
							<?php echo starter_slide( $fields, true ); // Only the built-in starter blocks. ?>
						<?php endforeach; ?>
					</template>
				<?php endforeach; ?>
				<div class="pg-toolbar">
					<h2 id="pg-preview-title"><?php esc_html_e( 'Preview', 'slide-deck' ); ?></h2>
					<div class="pg-pager">
						<button type="button" aria-label="<?php esc_attr_e( 'Previous slide', 'slide-deck' ); ?>"><?php icon( 'previous' ); ?></button>
						<output aria-live="polite" aria-atomic="true"></output>
						<button type="button" aria-label="<?php esc_attr_e( 'Next slide', 'slide-deck' ); ?>"><?php icon( 'next' ); ?></button>
					</div>
					<button type="button" id="pg-expand" aria-haspopup="dialog" aria-controls="pg-lightbox">
						<span><?php icon( 'full' ); ?><?php esc_html_e( 'Expand', 'slide-deck' ); ?></span>
						<span hidden><?php icon( 'exit' ); ?><?php esc_html_e( 'Close', 'slide-deck' ); ?></span>
					</button>
				</div>
				<div class="pg-stage" role="group" aria-label="<?php esc_attr_e( 'Template preview', 'slide-deck' ); ?>"></div>
				<div class="pg-strip" role="group" aria-label="<?php esc_attr_e( 'Jump to slide', 'slide-deck' ); ?>"></div>
			</div>
		</div>
		<div class="pg-settings">
			<h1><?php esc_html_e( 'Design your deck', 'slide-deck' ); ?></h1>
			<label for="pg-starter"><?php esc_html_e( 'Example deck', 'slide-deck' ); ?></label>
			<select id="pg-starter" name="starter">
				<?php foreach ( $decks as $key => $deck ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $deck['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<fieldset class="pg-choices">
				<legend><?php esc_html_e( 'Deck style', 'slide-deck' ); ?><span class="pg-style-name" aria-hidden="true"></span></legend>
				<?php foreach ( designs() as $key => $name ) : ?>
					<label class="pg-choice" title="<?php echo esc_attr( $name ); ?>">
						<input type="radio" name="design" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, 'community' ); ?>>
						<span class="pg-swatch pg-<?php echo esc_attr( $key ); ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $name ); ?></strong>
						<?php icon( 'check' ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<button name="template" value="starter" class="pg-primary"><?php esc_html_e( 'Use template', 'slide-deck' ); ?><?php icon( 'arrow' ); ?></button>
			<div class="pg-alternatives">
				<button type="submit" name="template" value="blank" class="pg-border"><?php icon( 'plus' ); ?><?php esc_html_e( 'New blank deck', 'slide-deck' ); ?></button>
				<a href="#pg-plan-heading" class="pg-border"><?php icon( 'upload' ); ?><?php esc_html_e( 'Import plan', 'slide-deck' ); ?></a>
			</div>
		</div>
	</div>
	<?php
}

$gallery = is_gallery();
$author  = $gallery || current_user_can( 'edit_post', get_queried_object_id() );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'pg-studio' ); ?>>
<?php wp_body_open(); ?>
<header class="pg-bar<?php echo $gallery ? ' pg-masthead' : ''; ?>">
	<div class="pg-wrap">
		<?php if ( $author ) : ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="pg-brand"><?php
				/* translators: %s is the highlighted last word in the product name. */
				printf( esc_html__( 'Slide Deck %s', 'slide-deck' ), '<span>' . esc_html__( 'Studio', 'slide-deck' ) . '</span>' );
			?></a>
		<?php else : ?>
			<strong><?php echo esc_html( get_the_title() ); ?></strong>
		<?php endif; ?>
		<?php if ( $gallery ) : ?>
			<svg class="pg-art" aria-hidden="true" preserveAspectRatio="xMinYMid slice" viewBox="0 0 400 100" fill="#141931">
				<path fill="#dffc6b" d="M50 0l9 23 20-16-5 25 25-2-18 17 19 14-24 2 10 23-22-12-3 25-13-21-16 20 1-25-24 9 14-21L0 55l21-12L4 25l24 5-4-25 19 17Z"/>
				<circle cx="50" cy="50" r="13"/>
				<path d="M100 0h100v100H100z"/>
				<path fill="#ffad8b" d="M100 100V0h100a100 100 0 0 1-100 100"/>
				<path d="M100 52V0h52a52 52 0 0 1-52 52"/>
				<path fill="#fffbed" d="M200 0h100v100H200z"/>
				<path fill="#234adc" d="M200 0l50 50-50 50zm50 0 50 50-50 50z"/>
				<path fill="#dffc6b" d="M300 0h100v100H300z"/>
				<path d="M300 0h100a50 50 0 0 1-100 0m0 100a50 50 0 0 1 100 0z"/>
				<circle cx="350" cy="50" r="20" fill="#ffad8b"/>
			</svg>
		<?php endif; ?>
		<nav aria-label="<?php esc_attr_e( 'Presentation tools', 'slide-deck' ); ?>">
			<?php if ( $gallery ) : ?>
				<a href="#pg-library"><?php icon( 'deck' ); ?><?php esc_html_e( 'My presentations', 'slide-deck' ); ?></a>
				<a href="#pg-guide"><?php icon( 'help' ); ?><?php esc_html_e( 'Quick guide', 'slide-deck' ); ?></a>
			<?php elseif ( $author ) : ?>
				<a href="<?php echo esc_url( get_edit_post_link() ); ?>"><?php icon( 'edit' ); ?><?php esc_html_e( 'Edit', 'slide-deck' ); ?></a>
			<?php endif; ?>
			<?php if ( $author ) : ?>
				<button aria-haspopup="dialog" data-help="pg-save" class="pg-border"><?php icon( 'download' ); ?><?php esc_html_e( 'Save locally', 'slide-deck' ); ?></button>
			<?php endif; ?>
			<?php if ( ! $gallery ) : ?>
				<button id="pg-print"><?php icon( 'print' ); ?><?php esc_html_e( 'Save as PDF', 'slide-deck' ); ?></button>
				<div class="pg-present-tools">
					<label class="pg-transition" hidden>
						<?php esc_html_e( 'Transition', 'slide-deck' ); ?>
						<select id="pg-transition">
							<?php $effect = get_post_meta( get_queried_object_id(), 'pg_transition', true ); ?>
							<?php foreach ( transitions() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $effect ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<button id="pg-present" class="pg-primary"><?php icon( 'play' ); ?><?php esc_html_e( 'Present', 'slide-deck' ); ?></button>
				</div>
			<?php endif; ?>
		</nav>
	</div>
</header>
<?php if ( $gallery ) : ?>
	<main class="pg-wrap pg-gallery">
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="pg_create_deck">
			<?php wp_nonce_field( 'pg_create_deck' ); ?>
			<?php starter_picker( starters() ); ?>
			<?php $custom = my_templates(); ?>
			<?php if ( $custom ) : ?>
				<h2><?php esc_html_e( 'My templates', 'slide-deck' ); ?></h2>
				<p><?php esc_html_e( 'Create a copy with the deck style selected above.', 'slide-deck' ); ?></p>
				<div class="pg-custom">
					<?php foreach ( $custom as $key => $item ) : ?>
						<button class="pg-border" name="template" value="<?php echo esc_attr( $key ); ?>">
							<?php icon( 'plus' ); ?>
							<?php echo esc_html( $item['name'] ); ?>
							<small><?php printf( esc_html__( '%d slides', 'slide-deck' ), $item['slide_count'] ); ?></small>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</form>
		<dialog id="pg-lightbox" aria-label="<?php esc_attr_e( 'Expanded slide preview', 'slide-deck' ); ?>"></dialog>
		<section class="pg-plan-import" aria-labelledby="pg-plan-heading">
			<h2 id="pg-plan-heading" tabindex="-1"><?php esc_html_e( 'Import a presentation plan', 'slide-deck' ); ?></h2>
			<p><?php esc_html_e( 'In Talk Rehearsal, choose Timing → Export plan (.json). Select that file here and review the outline before creating a new draft.', 'slide-deck' ); ?></p>
			<form id="pg-plan-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="pg_create_deck">
				<input type="hidden" name="template" value="presentation-plan">
				<input type="hidden" name="presentation_plan" id="pg-plan-data">
				<?php wp_nonce_field( 'pg_create_deck', 'pg_plan_nonce', false ); ?>
				<label for="pg-plan-file"><?php esc_html_e( 'Presentation plan (.json)', 'slide-deck' ); ?></label>
				<input id="pg-plan-file" type="file" required accept=".json,application/json">
				<label for="pg-plan-design"><?php esc_html_e( 'Deck style', 'slide-deck' ); ?></label>
				<select id="pg-plan-design" name="design">
					<?php foreach ( designs() as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p id="pg-plan-status" role="status" aria-live="polite"></p>
				<ol id="pg-plan-preview"></ol>
				<button id="pg-plan-create" class="pg-primary" disabled><?php esc_html_e( 'Create draft from plan', 'slide-deck' ); ?><?php icon( 'arrow' ); ?></button>
			</form>
		</section>
		<section class="pg-library" id="pg-library" tabindex="-1">
			<h2><?php esc_html_e( 'My presentations', 'slide-deck' ); ?></h2>
			<?php
			$presentations = get_posts( array(
				'post_type'      => 'pg_deck',
				'post_status'    => array( 'draft', 'pending', 'publish', 'private', 'future' ),
				'author'         => get_current_user_id(),
				'posts_per_page' => 11,
				'orderby'        => 'modified',
			) );
			?>
			<?php if ( ! $presentations ) : ?>
				<div class="pg-empty">
					<span aria-hidden="true"><?php icon( 'deck' ); ?></span>
					<p><?php esc_html_e( 'Design your deck or start a blank deck. Your drafts will appear here.', 'slide-deck' ); ?></p>
				</div>
			<?php endif; ?>
			<?php foreach ( array_slice( $presentations, 0, 10 ) as $deck ) : ?>
				<article>
					<div>
						<strong><?php echo esc_html( $deck->post_title ?: __( 'Untitled presentation', 'slide-deck' ) ); ?></strong>
						<small><?php echo esc_html( get_post_status_object( $deck->post_status )->label . ' · ' . get_the_modified_date( '', $deck ) ); ?></small>
					</div>
					<a href="<?php echo esc_url( get_edit_post_link( $deck, 'raw' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Edit %s', 'slide-deck' ), $deck->post_title ) ); ?>"><?php icon( 'edit' ); ?><?php esc_html_e( 'Edit', 'slide-deck' ); ?></a>
					<a class="pg-border" href="<?php echo esc_url( get_preview_post_link( $deck ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Preview %s', 'slide-deck' ), $deck->post_title ) ); ?>"><?php icon( 'play' ); ?><?php esc_html_e( 'Preview', 'slide-deck' ); ?></a>
				</article>
			<?php endforeach; ?>
			<?php if ( count( $presentations ) > 10 ) : ?>
				<a class="pg-border" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pg_deck&author=' . get_current_user_id() ) ); ?>">
					<?php esc_html_e( 'View all presentations', 'slide-deck' ); ?><?php icon( 'arrow' ); ?>
				</a>
			<?php endif; ?>
		</section>
		<section class="pg-guide" aria-labelledby="pg-guide">
			<h2 id="pg-guide" tabindex="-1"><?php esc_html_e( 'Quick guide', 'slide-deck' ); ?></h2>
			<ol role="list">
				<li>
					<h3><?php esc_html_e( 'Edit your slides', 'slide-deck' ); ?></h3>
					<p><?php esc_html_e( 'Choose “Use template” to edit a copy. Replace the speaker photo, update its alternative text and edit the contact links.', 'slide-deck' ); ?></p>
				</li>
				<li>
					<h3><?php esc_html_e( 'Arrange your deck', 'slide-deck' ); ?></h3>
					<p><?php esc_html_e( 'In List View, each top-level Group is a slide. Drag or duplicate groups. Open Patterns → Slides to add one layout or the entire Five-slide talk.', 'slide-deck' ); ?></p>
				</li>
				<li>
					<h3><?php esc_html_e( 'Present or print', 'slide-deck' ); ?></h3>
					<p><?php esc_html_e( 'Save your draft and open Preview. Choose “Present” to navigate with arrow keys or swipes. Press Escape to return, or choose “Save as PDF” in Preview.', 'slide-deck' ); ?></p>
				</li>
				<li>
					<h3><?php esc_html_e( 'Keep your work', 'slide-deck' ); ?></h3>
					<p><?php esc_html_e( 'Before closing Playground, save the site in your browser or a local folder, or download a ZIP backup.', 'slide-deck' ); ?></p>
					<button type="button" aria-haspopup="dialog" data-help="pg-save"><?php esc_html_e( 'How to save locally', 'slide-deck' ); ?><?php icon( 'arrow' ); ?></button>
				</li>
			</ol>
			<details id="pg-practice">
				<summary><?php esc_html_e( 'How do I rehearse my first lightning talk?', 'slide-deck' ); ?></summary>
				<p><?php esc_html_e( 'Choose “First Lightning Talk” under Example deck. Replace the meetup story with a problem you solved. Show one example, then give listeners something they can try.', 'slide-deck' ); ?></p>
				<p><?php esc_html_e( 'Present from across the room. Can you read the smallest text? Trim long code samples and explain images aloud. Try the opening without reading the slide, then ask a listener what they would do next.', 'slide-deck' ); ?></p>
				<a href="https://learn.wordpress.org/lesson-plan/treinamento-de-palestrantes/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Speaker training on Learn WordPress (Portuguese)', 'slide-deck' ); ?></a>
			</details>
			<details>
				<summary><?php esc_html_e( 'How do I change the style or transition?', 'slide-deck' ); ?></summary>
				<p><?php esc_html_e( 'Open the editor’s presentation settings and expand Slide Deck Studio. Choose a deck style and transition, then save. In Preview, try Fade, Slide or Zoom beside “Present”. The preview picker is hidden for single slides, reduced motion and browsers without View Transitions support.', 'slide-deck' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'How do I reuse my own slides as a template?', 'slide-deck' ); ?></summary>
				<p><?php esc_html_e( 'In List View, select one or more slide groups. Open the three-dot menu, choose “Create pattern”, give it a name and turn off “Synced”. A single slide stays in Patterns. Save two or more slides together to see them under My templates on this page.', 'slide-deck' ); ?></p>
			</details>
		</section>
	</main>
<?php else : ?>
	<main class="pg-deck" aria-labelledby="pg-title">
		<h1 class="screen-reader-text" id="pg-title"><?php echo esc_html( get_the_title() ); ?></h1>
		<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
	</main>
	<nav class="pg-controls" hidden aria-label="<?php esc_attr_e( 'Slide controls', 'slide-deck' ); ?>">
		<button id="pg-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'slide-deck' ); ?>"><?php icon( 'previous' ); ?></button>
		<div class="pg-jump">
			<output aria-live="polite" aria-atomic="true"></output>
			<select id="pg-jump" aria-label="<?php esc_attr_e( 'Jump to slide', 'slide-deck' ); ?>"></select>
		</div>
		<button id="pg-next" aria-label="<?php esc_attr_e( 'Next slide', 'slide-deck' ); ?>"><?php icon( 'next' ); ?></button>
		<button id="pg-full" aria-label="<?php esc_attr_e( 'Toggle fullscreen', 'slide-deck' ); ?>"><?php icon( 'full' ); ?></button>
		<button id="pg-exit"><?php icon( 'exit' ); ?><?php esc_html_e( 'Exit', 'slide-deck' ); ?></button>
	</nav>
<?php endif; ?>
<?php if ( $author ) : ?>
	<dialog id="pg-save" aria-labelledby="pg-save-title">
		<h2 tabindex="-1" id="pg-save-title"><?php esc_html_e( 'Save locally', 'slide-deck' ); ?></h2>
		<p><?php esc_html_e( 'First save your edits in WordPress. To keep all decks and templates beyond recent autosaves, click Autosaved or Unsaved in the Playground Dock.', 'slide-deck' ); ?></p>
		<h3><?php esc_html_e( 'In this browser', 'slide-deck' ); ?></h3>
		<p><?php esc_html_e( 'Choose Save in browser storage, then Save. Reopen from Your Playgrounds in the same browser profile. Launching the Blueprint again creates a fresh site. Clearing site data can remove saved sites.', 'slide-deck' ); ?></p>
		<h3><?php esc_html_e( 'In a local folder', 'slide-deck' ); ?></h3>
		<p><?php esc_html_e( 'If available, choose Save in a local directory. Select an empty folder and grant access. Matching files can be overwritten.', 'slide-deck' ); ?></p>
		<h3><?php esc_html_e( 'As a portable backup', 'slide-deck' ); ?></h3>
		<p><?php esc_html_e( 'Use Export → Download as .zip in the Dock. Restore with New Playground → Import zip and sign in if prompted. For a read-only copy of one deck, open Preview → Save as PDF.', 'slide-deck' ); ?></p>
		<form method="dialog"><button class="pg-primary"><?php esc_html_e( 'Done', 'slide-deck' ); ?></button></form>
	</dialog>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
