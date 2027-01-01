<?php
defined( 'ABSPATH' ) || exit;
$assets = plugin_dir_url( __FILE__ );
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="referrer" content="same-origin">
	<title>Block Editor Creator Lab</title>
	<link rel="icon" href="data:,">
	<link rel="stylesheet" href="<?php echo esc_url( $assets . 'lab.css' ); ?>">
	<script src="<?php echo esc_url( $assets . 'lab.js' ); ?>" defer></script>
</head>
<body>
	<a class="skip" href="#editor">Skip to editor</a>
	<header>
		<h1>Block Editor <span>Creator Lab</span></h1>
		<svg class="tiles" preserveAspectRatio="xMinYMid slice" viewBox="0 0 600 100" aria-hidden="true">
			<defs>
				<g id="flower" fill="var(--pop)">
					<ellipse cx="50" cy="50" rx="13" ry="49"/>
					<ellipse cx="50" cy="50" rx="49" ry="13"/>
					<ellipse cx="50" cy="50" rx="13" ry="49" transform="rotate(45 50 50)"/>
					<ellipse cx="50" cy="50" rx="13" ry="49" transform="rotate(-45 50 50)"/>
					<circle cx="50" cy="50" r="15" fill="var(--ink)"/>
				</g>
				<g id="arch">
					<path fill="white" d="M0 0h100A100 100 0 0 1 0 100Z"/>
					<path fill="var(--ink)" d="M0 0h65A65 65 0 0 1 0 65Z"/>
					<path fill="var(--pop)" d="M0 0h30A30 30 0 0 1 0 30Z"/>
				</g>
			</defs>
			<use href="#flower"/>
			<use href="#arch" x="100"/>
			<path fill="var(--pop)" d="M200 0h100L200 100Zm100 36v64h-64Z"/>
			<circle cx="232" cy="32" r="17" fill="var(--ink)"/>
			<path fill="var(--ink)" d="M300 0h100v100H300z"/>
			<path fill="var(--pop)" d="M300 0a50 50 0 0 0 50 50A50 50 0 0 0 300 0m50 50a50 50 0 0 0 50 50A50 50 0 0 0 350 50"/>
			<path fill="white" d="M300 100a50 50 0 0 1 50-50A50 50 0 0 1 300 100m50-50a50 50 0 0 1 50-50A50 50 0 0 1 350 50"/>
			<use href="#flower" x="400"/>
			<use href="#arch" x="500"/>
		</svg>
		<div class="tools">
			<button id="preview" title="Save draft and preview" disabled>
				<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12Q12-4 23 12 12 28 1 12Z"/><circle cx="12" cy="12" r="3.5"/></svg>Preview
			</button>
			<button id="save" class="primary" disabled>
				<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h14l4 4v14H3ZM7 3v6h9V3M7 21v-8h10v8"/></svg>Save draft
			</button>
		</div>
	</header>
	<noscript>Enable JavaScript to edit your page and check the missions.</noscript>
	<main>
		<aside aria-label="Guided missions">
			<div class="heading">
				<h2>Missions</h2><span id="progress-count">0 of 5</span>
				<button id="collapse" aria-expanded="true" aria-controls="guide">Hide guide</button>
			</div>
			<div id="progress" aria-hidden="true"></div>
			<p id="notice" role="alert" hidden></p>
			<button id="resume" hidden>Return to project</button>
			<div id="guide">
				<select id="choose" aria-label="Choose mission"></select>
				<div id="missions"></div>
				<div id="finish" hidden>
					<h3>Page complete!</h3>
					<p>Preview your page, try the button and check the layout on a small screen.</p>
				</div>
				<button id="download" disabled>
					<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v13m-5-5 5 5 5-5M4 16v5h16v-5"/></svg>Download blocks
				</button>
				<p class="hint">Use Save draft to keep editing here. The text file contains the blocks only.</p>
			</div>
		</aside>
		<section id="workspace" aria-label="Page editor">
			<div id="opening">
				<p role="status">Opening the WordPress editor…</p>
				<h2><?php echo esc_html( get_the_title( $page_id ) ); ?></h2>
				<img src="<?php echo esc_url( $assets . 'coast.svg' ); ?>" alt="">
			</div>
			<iframe id="editor" title="WordPress page editor"
				data-id="<?php echo (int) $page_id; ?>"
				data-title="<?php echo esc_attr( BLOCK_EDITOR_CREATOR_LAB_TITLE ); ?>"
				data-intro="<?php echo esc_attr( BLOCK_EDITOR_CREATOR_LAB_INTRO ); ?>"
				data-preview="<?php echo esc_url( get_preview_post_link( $page_id ) ); ?>"
				src="<?php echo esc_url( get_edit_post_link( $page_id, 'raw' ) ); ?>"></iframe>
		</section>
	</main>
	<template id="mission">
		<section class="mission">
			<h3>
				<button class="mission-toggle" aria-expanded="false">
					<span class="number"></span><span class="label"></span>
					<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
				</button>
			</h3>
			<div class="task" hidden>
				<p></p>
				<ul></ul>
				<div class="actions"></div>
				<details><summary>Hint &amp; guide</summary><p></p><a target="_blank" rel="noopener noreferrer">Read the guide</a></details>
				<button class="next primary" hidden>Next mission <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18m-7-7 7 7-7 7"/></svg></button>
			</div>
		</section>
	</template>
	<dialog aria-labelledby="preview-title" id="viewer">
		<div>
			<h2 id="preview-title">Page preview</h2>
			<button id="phone" aria-pressed="false">Phone view</button>
			<button id="close" class="primary">Back to editor</button>
		</div>
		<iframe title="Page preview"></iframe>
	</dialog>
	<p id="message" role="status"></p>
</body>
</html>
