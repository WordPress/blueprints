import { paginate } from './gallery.js';

const format = new Intl.NumberFormat('en-US').format;
const app = document.getElementById('app');
const allowMotion = matchMedia('(prefers-reduced-motion: no-preference)');

// Only static markup goes into the templates. Catalog and query text use DOM properties.
const cardTemplate = document.createElement('template');
cardTemplate.innerHTML = `
	<article class="card">
		<div class="preview" aria-hidden="true"></div>
		<div class="details">
			<h2></h2>
			<p class="source">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M15 20v-2a6 6 0 0 0-12 0v2m10-14a4 4 0 1 1-8 0 4 4 0 1 1 8 0m4-3a4 4 0 0 1 0 7m1 3a5 5 0 0 1 3 5v2"/>
				</svg>
			</p>
		</div>
		<div class="actions">
			<a class="view" target="_blank" rel="noreferrer noopener">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="m7 7-5 5 5 5m10-10 5 5-5 5m-3-14-4 18"/>
				</svg>
				View Blueprint
			</a>
			<a class="view edit" target="_blank" rel="noreferrer noopener">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="m3 17 13-13a3 3 0 0 1 4 4L7 21H3Zm11-11 4 4"/>
				</svg>
				Edit
			</a>
			<a class="action" target="_blank" rel="noreferrer noopener">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
					<path d="M6 4v16l13-8Z"/>
				</svg>
				Run
			</a>
		</div>
	</article>`;

export function link(text, href) {
	const anchor = document.createElement('a');
	anchor.href = href;
	anchor.textContent = text;
	anchor.target = '_blank';
	anchor.rel = 'noreferrer noopener';
	return anchor;
}

export function createCard(entry, index, { sourceUrl, editUrl, runUrl, context = entry.title, showPencil = false }) {
	const card = cardTemplate.content.firstElementChild.cloneNode(true);
	const preview = card.querySelector('.preview');
	const deferred = index >= 6;
	card.classList.toggle('deferred', deferred);

	function showInitials() {
		preview.textContent = entry.slug.split('-').slice(0, 2).map(word => word.charAt(0)).join('').toUpperCase();
	}
	if (entry.screenshot) {
		const image = document.createElement('img');
		image.alt = '';
		image.width = 1920;
		image.height = 1080;
		image.loading = deferred ? 'lazy' : 'eager';
		image.decoding = 'async';
		if (index < 2) image.fetchPriority = 'high';
		image.addEventListener('error', showInitials, { once: true });
		preview.append(image);
		image.src = entry.screenshot;
	} else {
		showInitials();
	}

	const view = card.querySelector('.view');
	const edit = card.querySelector('.edit');
	const run = card.querySelector('.action');
	view.href = sourceUrl;
	view.ariaLabel = 'View Blueprint for ' + context;
	run.href = runUrl;
	run.ariaLabel = 'Run ' + context + ' in Playground';
	if (showPencil) card.querySelector('.source').replaceChildren(edit.querySelector('svg'));
	if (editUrl) {
		edit.href = editUrl;
		edit.ariaLabel = 'Edit ' + context + ' in Playground';
	} else {
		edit.remove();
	}

	return card;
}

function createLayout() {
	app.innerHTML = `
		<search>
			<div class="wrap toolbar">
				<label class="field">
					<span class="sr-only"></span>
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
						<path d="M20 20l-5-5m2-5a7 7 0 1 1-14 0 7 7 0 1 1 14 0Z"/>
					</svg>
					<input type="search" enterkeyhint="search" autocomplete="off">
				</label>
				<div class="filters" role="group"></div>
			</div>
		</search>
		<main class="wrap" tabindex="-1">
			<div class="summary">
				<p role="status" aria-atomic="true"><strong>Loading blueprints…</strong><span class="sr-only"></span></p>
				<label><span>Sort by </span><select aria-label="Sort by"></select></label>
			</div>
			<div id="results" aria-busy="true">
				<div class="card" aria-hidden="true"><div class="preview"></div><div class="details"></div></div>
			</div>
			<div class="notice" hidden>
				<h2>No matching blueprints</h2>
				<p></p>
				<button type="button" class="action"></button>
			</div>
			<nav class="pager" aria-label="Results pages" hidden>
				<button type="button" class="action">Previous</button>
				<span></span>
				<button type="button" class="action">Next</button>
			</nav>
		</main>`;

	const results = app.querySelector('#results');
	for (let i = 1; i < 6; i++) results.append(results.firstElementChild.cloneNode(true));
}

function showLoadError(retry) {
	const message = document.getElementById('load-error').content.firstElementChild.cloneNode(true);
	const button = message.querySelector('button');
	if (button) {
		button.onclick = () => {
			message.remove();
			app.hidden = false;
			retry();
		};
	}
	app.hidden = true;
	app.after(message);
}

function transitionType(currentPage, nextPage) {
	if (!nextPage || currentPage === nextPage) return 'filter';
	return nextPage > currentPage ? 'next-page' : 'previous-page';
}

function transitionResults(type, paint) {
	if (!type || !allowMotion.matches || !document.startViewTransition) {
		paint();
		return;
	}

	const transition = document.startViewTransition(paint);
	transition.types?.add(type);
	// A new search or click can supersede an animation before it starts.
	transition.ready.catch(error => {
		if (error.name !== 'AbortError') throw error;
	});
}

export function mountGallery({
	readQuery, writeQuery, loadCatalog, filterCatalog, renderCard,
	filters, sorts, searchLabel, filterLabel, listFilters = [],
}) {
	createLayout();
	const input = app.querySelector('input');
	const group = app.querySelector('.filters');
	const sort = app.querySelector('select');
	const main = app.querySelector('main');
	const results = app.querySelector('#results');
	const notice = app.querySelector('.notice');
	const pager = app.querySelector('.pager');
	const [previous, pageLabel, next] = pager.children;
	const readLocation = () => readQuery(new URLSearchParams(location.search));
	let query = readLocation();
	let catalog;
	let timer;

	app.querySelector('.field span').textContent = searchLabel;
	input.placeholder = searchLabel;
	input.value = query.search;
	group.ariaLabel = filterLabel;
	for (const [value, label] of Object.entries(filters)) {
		const button = document.createElement('button');
		button.className = 'filter';
		button.value = value;
		const count = document.createElement('span');
		count.className = 'count';
		count.textContent = '…';
		button.append(label, count);
		button.addEventListener('click', () => update({ filter: value }));
		group.append(button);
	}
	for (const [value, label] of Object.entries(sorts)) sort.add(new Option(label, value));

	const category = document.createElement('select');
	category.className = 'category';
	category.ariaLabel = 'Category';
	category.addEventListener('change', () => update({ categories: category.value.split(',').filter(Boolean) }));
	sort.addEventListener('change', () => update({ sort: sort.value }));
	input.addEventListener('input', event => {
		clearTimeout(timer);
		if (!event.isComposing) timer = setTimeout(() => update({}, true), 120);
	});
	previous.addEventListener('click', () => changePage(query.page - 1));
	next.addEventListener('click', () => changePage(query.page + 1));
	window.addEventListener('popstate', () => {
		clearTimeout(timer);
		const previousPage = query.page;
		query = readLocation();
		input.value = query.search;
		render({ type: transitionType(previousPage, query.page) });
	});

	function update(changes, replace = false) {
		clearTimeout(timer);
		const previousPage = query.page;
		query = { ...query, search: input.value, page: 1, ...changes };
		render({ replace, type: transitionType(previousPage, changes.page) });
	}

	function changePage(page) {
		update({ page });
		main.focus({ preventScroll: true });
		main.scrollIntoView();
	}

	function renderControls(matches) {
		sort.value = query.sort;
		if (catalog?.categories) {
			const selected = query.categories.join(',');
			category.value = selected;
			// Preserve legacy links with multiple categories.
			if (selected && !category.value) {
				category.add(new Option(query.categories.join(', '), selected, false, true));
			}
		}

		for (const button of group.querySelectorAll('button')) {
			button.ariaPressed = String(query.filter === button.value);
			if (matches) button.lastElementChild.textContent = format(matches[button.value].length);
		}
		results.className = listFilters.includes(query.filter) ? 'list' : 'gallery-grid';
		results.classList.toggle('loading', !matches);
	}

	function showEmptyState(hasOtherMatches) {
		const reset = notice.querySelector('button');
		const hint = notice.querySelector('p');
		if (hasOtherMatches) {
			hint.textContent = 'Other blueprints match your search.';
			reset.textContent = catalog.categories ? 'Show all matches' : 'Search all sources';
		} else {
			hint.textContent = 'Try a different search or change your filters.';
			reset.textContent = 'Clear search and filters';
		}
		reset.onclick = () => {
			if (!hasOtherMatches) input.value = '';
			update(hasOtherMatches ? { filter: 'all' } : { filter: 'all', categories: [] });
			input.focus();
		};
	}

	function render({ replace = true, type } = {}) {
		if (!catalog) {
			renderControls();
			return;
		}

		const matches = filterCatalog(catalog, query);
		const entries = matches[query.filter];
		const { page, pages, visible } = paginate(entries, query.page);
		query.page = page;
		const url = new URL(location.href);
		writeQuery(url.searchParams, query);
		if (url.href !== location.href) {
			if (replace) history.replaceState(history.state, '', url);
			else history.pushState(null, '', url);
		}

		const state = query;
		results.setAttribute('aria-busy', 'true');
		transitionResults(type, () => {
			// Only the latest query should paint after the browser takes its snapshot.
			if (state !== query) return;
			renderControls(matches);
			const total = format(entries.length) + (entries.length === 1 ? ' blueprint' : ' blueprints');
			const position = 'Page ' + page + ' of ' + pages;
			main.querySelector('strong').textContent = total;
			main.querySelector('.sr-only').textContent = pages > 1 ? ' – ' + position : '';
			results.replaceChildren(...visible.map(renderCard));
			results.setAttribute('aria-busy', 'false');
			pager.hidden = pages <= 1;
			previous.hidden = page === 1;
			next.hidden = page >= pages;
			pageLabel.textContent = position;
			notice.hidden = entries.length > 0;
			if (!entries.length) showEmptyState(matches.all.length > 0);
		});
	}

	async function load() {
		render();
		try {
			catalog = await loadCatalog();
		} catch (error) {
			console.error(error);
			showLoadError(() => {
				input.focus();
				load();
			});
			return;
		}
		if (catalog.categories) {
			category.add(new Option('All categories', ''));
			for (const name of catalog.categories) category.add(new Option(name, name));
			group.append(category);
		}
		render();
	}
	load();
}
