import { normalize, readPage, writeParams } from './gallery.js';

const byName = new Intl.Collator('en', { sensitivity: 'base' });
const rawPrefix = 'https://raw.githubusercontent.com/wordpress/blueprints/';

export function buildCatalog(index) {
	const categoryNames = new Map();
	const gallery = Object.entries(index).map(([path, meta]) => {
		const title = meta.title || 'Untitled Blueprint';
		const { author = '', description = '', featured = false } = meta;
		const slug = path.split('/').at(-2);
		const categories = (meta.categories || []).map(category => {
			const key = category.toLowerCase();
			if (!categoryNames.has(key)) categoryNames.set(key, category);
			return key;
		});
		// Serve repository screenshots alongside the page, including on localhost.
		const screenshot = meta.screenshot_url || path.replace(/blueprint\.json$/, 'screenshot.jpg');
		return {
			path, slug, title, description, author, categories, featured,
			screenshot: screenshot.startsWith(rawPrefix)
				? screenshot.slice(rawPrefix.length).split('/').slice(1).join('/')
				: screenshot,
			searchText: normalize([title, slug, description, author, ...categories].join(' ')),
		};
	});

	const alphabetical = [...gallery].sort((a, b) => byName.compare(a.title, b.title));
	return {
		categories: [...categoryNames.values()].sort(byName.compare),
		gallery,
		alphabetical,
		author: [...alphabetical].sort((a, b) => byName.compare(a.author, b.author)),
		// Preserve the original descending path order for links with sort=newest.
		newest: [...gallery].sort((a, b) => b.path.localeCompare(a.path)),
	};
}

export function filterCatalog(catalog, { search, categories, featured, sort }) {
	const terms = search.trim().split(/\s+/).map(normalize).filter(Boolean);
	const selected = categories.map(category => category.toLowerCase());
	const all = catalog[sort].filter(entry =>
		(!selected.length || entry.categories.some(category => selected.includes(category))) &&
		terms.every(term => entry.searchText.includes(term))
	);
	const highlights = all.filter(entry => entry.featured);
	return { entries: featured ? highlights : all, all: all.length, featured: highlights.length };
}

export function readQuery(params) {
	const filter = params.get('filter');
	const categories = (params.get('categories') || '').split(',').filter(Boolean);
	if (!categories.length && filter && !['all', 'curated', 'featured'].includes(filter)) {
		categories.push(filter);
	}
	const sort = params.get('sort');
	return {
		search: params.get('search') || '',
		categories,
		featured: params.get('featured') === 'true' || filter === 'featured',
		sort: ['alphabetical', 'author', 'newest'].includes(sort) ? sort : 'gallery',
		page: readPage(params),
	};
}

export function writeQuery(params, { search, categories, featured, sort, page }) {
	writeParams(params, {
		search,
		categories: categories.join(','),
		featured: featured ? 'true' : '',
		filter: featured ? 'featured' : categories[0],
		sort: sort === 'gallery' ? '' : sort,
		page: page === 1 ? '' : page,
	});
}

export function blueprintLinks(path) {
	const file = path.split('/').map(encodeURIComponent).join('/');
	const url = encodeURIComponent(rawPrefix + 'trunk/' + file);
	return {
		sourceUrl: 'https://github.com/wordpress/blueprints/blob/trunk/' + file,
		editUrl: 'https://playground.wordpress.net/builder/builder.html?blueprint-url=' + url,
		runUrl: 'https://playground.wordpress.net/?blueprint-url=' + url,
	};
}
