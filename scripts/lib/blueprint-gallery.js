import { normalize, readPage, writeParams } from './gallery.js';

const byName = new Intl.Collator('en', { sensitivity: 'base' });
const rawPrefix = 'https://raw.githubusercontent.com/wordpress/blueprints/';

const categoryGroups = [
	{ label: 'Try WordPress', names: ['Websites & Stores', 'Apps'] },
	{ label: 'Learn Blueprints', names: ['Getting Started', 'WordPress Setup', 'Developer Examples'] },
	{ names: ['Testing & Debugging'] },
];
const categoryNames = new Map(categoryGroups.flatMap(group =>
	group.names.map(name => [name.toLowerCase(), name])
));

export function buildCatalog(index) {
	const gallery = Object.entries(index).map(([path, meta]) => {
		const title = meta.title || 'Untitled Blueprint';
		const { author = '', description = '', featured = false } = meta;
		const slug = path.split('/').at(-2);
		// The first label places the card in one section. Topics still match legacy links.
		const labels = (meta.categories || []).map(label => label.toLowerCase());
		const category = categoryNames.get(labels[0]);
		const categories = labels.filter((label, i) => i === 0 || !categoryNames.has(label));
		// Serve repository screenshots alongside the page, including on localhost.
		const screenshot = meta.screenshot_url || path.replace(/blueprint\.json$/, 'screenshot.jpg');
		return {
			path, slug, title, description, author, category, categories, featured,
			screenshot: screenshot.startsWith(rawPrefix)
				? screenshot.slice(rawPrefix.length).split('/').slice(1).join('/')
				: screenshot,
			searchText: normalize([title, slug, description, '@' + author, ...labels].join(' ')),
		};
	});

	const alphabetical = [...gallery].sort((a, b) => byName.compare(a.title, b.title));
	return {
		categoryGroups,
		counts: { all: gallery.length, featured: gallery.filter(entry => entry.featured).length },
		gallery,
		alphabetical,
		author: [...alphabetical].sort((a, b) => byName.compare(a.author, b.author)),
		// Preserve the original descending path order for links with sort=newest.
		newest: [...gallery].sort((a, b) => b.path.localeCompare(a.path)),
	};
}

export function filterCatalog(catalog, { search, categories, sort }) {
	const terms = search.trim().split(/\s+/).map(normalize).filter(Boolean);
	const selected = categories.map(category => category.toLowerCase());
	const all = catalog[sort].filter(entry => terms.every(term => entry.searchText.includes(term)));
	return {
		all,
		featured: all.filter(entry => entry.featured),
		category: selected.length ? all.filter(entry => entry.categories.some(name => selected.includes(name))) : [],
	};
}

export function readQuery(params) {
	const filter = params.get('filter');
	const categories = (params.get('categories') || '').split(',').filter(Boolean);
	if (!categories.length && filter && !['all', 'curated', 'featured'].includes(filter)) {
		categories.push(filter);
	}
	const sort = params.get('sort');
	// Older links could combine a category with Featured. Prefer the selected category.
	const featured = params.get('featured') === 'true' || filter === 'featured';
	return {
		search: params.get('search') || '',
		categories,
		filter: categories.length ? 'category' : featured ? 'featured' : 'all',
		sort: ['alphabetical', 'author', 'newest'].includes(sort) ? sort : 'gallery',
		page: readPage(params),
	};
}

export function writeQuery(params, { search, categories, filter, sort, page }) {
	const featured = filter === 'featured';
	writeParams(params, {
		search,
		categories: filter === 'category' ? categories.join(',') : '',
		featured: featured ? 'true' : '',
		filter: featured ? 'featured' : '',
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
