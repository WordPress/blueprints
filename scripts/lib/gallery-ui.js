import { h } from 'https://esm.sh/preact@10.19.3';
import { useEffect, useRef, useState } from 'https://esm.sh/preact@10.19.3/hooks';

export const external = { target: '_blank', rel: 'noreferrer noopener' };
const format = new Intl.NumberFormat('en-US').format;
const icons = {
	search: 'M20 20l-5-5m2-5a7 7 0 1 1-14 0 7 7 0 1 1 14 0Z',
	code: 'm7 7-5 5 5 5m10-10 5 5-5 5m-3-14-4 18',
	run: 'M6 4v16l13-8Z',
	'user-contributed': 'M15 20v-2a6 6 0 0 0-12 0v2m10-14a4 4 0 1 1-8 0 4 4 0 1 1 8 0m4-3a4 4 0 0 1 0 7m1 3a5 5 0 0 1 3 5v2',
	wporg: 'm3 17 13-13a3 3 0 0 1 4 4L7 21H3Zm11-11 4 4',
};

export function icon(name, size = 18) {
	return h('svg', {
		width: size, height: size, viewBox: '0 0 24 24', 'aria-hidden': 'true',
		fill: name === 'run' ? 'currentColor' : 'none', stroke: 'currentColor',
		'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
	}, h('path', { d: icons[name] }));
}

export function GalleryCard({ entry, index, context, sourceUrl, editUrl, runUrl, children }) {
	const { screenshot, slug } = entry;
	const [failed, setFailed] = useState(false);
	const deferred = index >= 6;
	return h('article', { class: deferred ? 'card deferred' : 'card' },
		h('div', { class: 'preview', 'aria-hidden': 'true' },
			screenshot && !failed
				? h('img', {
					src: screenshot, alt: '', width: 1920, height: 1080,
					loading: deferred ? 'lazy' : 'eager',
					decoding: 'async', fetchpriority: index < 2 ? 'high' : 'auto',
					onError: () => setFailed(true),
				})
				: slug.split('-').slice(0, 2).map(word => word.charAt(0)).join('').toUpperCase()
		),
		h('div', { class: 'details' }, children),
		h('div', { class: 'actions' },
			h('a', { ...external, class: 'view', href: sourceUrl, 'aria-label': 'View Blueprint for ' + context },
				icon('code'), 'View Blueprint'),
			editUrl && h('a', { ...external, class: 'view edit', href: editUrl, 'aria-label': 'Edit ' + context + ' in Playground' },
				icon('wporg', 16), 'Edit'),
			h('a', { ...external, class: 'action', href: runUrl, 'aria-label': 'Run ' + context + ' in Playground' },
				icon('run'), 'Run')
		)
	);
}

export function useGalleryQuery(readQuery) {
	const [query, setQuery] = useState(() => readQuery(new URLSearchParams(location.search)));
	const input = useRef(null);
	const timer = useRef(null);
	useEffect(() => () => clearTimeout(timer.current), []);

	function update(changes) {
		clearTimeout(timer.current);
		const search = input.current?.value ?? query.search;
		setQuery({ ...query, search, page: 1, ...changes });
	}

	function reset(changes) {
		input.current.value = '';
		update(changes);
		input.current.focus();
	}

	const inputProps = {
		ref: input, defaultValue: query.search,
		onInput: () => {
			clearTimeout(timer.current);
			timer.current = setTimeout(() => update({}), 120);
		},
	};
	return { query, update, reset, inputProps };
}

export function Toolbar({ label, inputProps, children }) {
	return h('search', { 'aria-label': label },
		h('div', { class: 'wrap toolbar' },
			h('div', { class: 'field' },
				h('label', { class: 'sr-only', for: 'gallery-search' }, label),
				icon('search', 22),
				h('input', { ...inputProps, id: 'gallery-search', type: 'search', placeholder: label })
			),
			children
		)
	);
}

export function Filter({ label, count, active, onClick }) {
	return h('button', { type: 'button', class: 'filter', 'aria-pressed': active, onClick },
		label, h('span', { class: 'count' }, count == null ? '…' : format(count))
	);
}

const pageSize = 24;

export function Results({ entries, query, update, writeQuery, sorts, card: Card, layout = 'gallery-grid', children }) {
	const results = useRef(null);
	const total = entries?.length ?? 0;
	const pages = Math.ceil(total / pageSize);
	const page = Math.min(query.page, pages || 1);
	const start = (page - 1) * pageSize;

	useEffect(() => {
		if (!entries) return;
		const url = new URL(location.href);
		writeQuery(url.searchParams, { ...query, page });
		if (url.href !== location.href) history.replaceState(history.state, '', url);
	}, [entries, query, page, writeQuery]);

	function changePage(next) {
		update({ page: next });
		results.current.focus({ preventScroll: true });
		results.current.scrollIntoView();
	}

	const summary = h('div', { class: 'summary' },
		h('p', { role: 'status', 'aria-live': 'polite', 'aria-atomic': 'true' },
			entries
				? h('strong', null, format(total) + (total === 1 ? ' blueprint' : ' blueprints'))
				: 'Loading blueprints…',
			pages > 1 && h('span', { class: 'sr-only' }, ' – Page ' + page + ' of ' + pages)
		),
		h('label', null,
			h('span', null, 'Sort by '),
			h('select', {
				value: query.sort, 'aria-label': 'Sort by',
				onChange: event => update({ sort: event.target.value }),
			}, Object.entries(sorts).map(([value, label]) => h('option', { key: value, value }, label)))
		)
	);

	let gallery;
	if (!entries) {
		gallery = h('div', { class: layout + ' loading', 'aria-hidden': 'true' },
			Array.from({ length: 6 }, (_, index) =>
				h('div', { key: index, class: 'card' },
					h('div', { class: 'preview' }), h('div', { class: 'details' }))
			)
		);
	} else if (!total) {
		gallery = h('div', { class: 'notice' },
			h('h2', null, 'No matching blueprints'),
			children
		);
	} else {
		gallery = h('div', { class: layout },
			entries.slice(start, start + pageSize).map((entry, index) => h(Card, { key: entry.path, entry, index }))
		);
	}

	const pager = pages > 1 && h('nav', { class: 'pager', 'aria-label': 'Results pages' },
		page > 1 && h('button', { class: 'action', type: 'button', onClick: () => changePage(page - 1) }, 'Previous'),
		h('span', null, 'Page ' + page + ' of ' + pages),
		page < pages && h('button', { class: 'action', type: 'button', onClick: () => changePage(page + 1) }, 'Next')
	);

	return h('main', { class: 'wrap', ref: results, tabIndex: -1 }, summary, gallery, pager);
}
