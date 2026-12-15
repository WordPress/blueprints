export const sources = {
	'user-contributed': 'By Community',
	wporg: 'By Author',
	all: 'All',
};

export const pageSize = 24;

function decodeTitle(title) {
	const entities = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'" };
	return title.replace(/&(amp|lt|gt|quot|apos|#\d+);/g, (match, code) => {
		if (code[0] !== '#') return entities[code];
		const value = Number(code.slice(1));
		return value <= 0x10ffff ? String.fromCodePoint(value) : match;
	});
}

function normalize(text) {
	return text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '')
		.replace(/[-_\s]+/g, ' ').trim();
}

export function buildCatalog(community, official) {
	const entries = [];

	function add(slug, source, meta, path) {
		const title = decodeTitle(meta.title || meta.name || slug);
		const author = meta.author || '';
		entries.push({
			slug, source, title, author, path,
			screenshot: meta.screenshot_url,
			installs: official[slug]?.active_installs || 0,
			searchText: normalize([title, slug, author].join(' ')),
		});
	}

	// A slug can have two different runnable blueprints. Only install counts are shared.
	for (const [path, meta] of Object.entries(community)) {
		const slug = path.replace(/^plugins-user-contributed\//, '').replace(/\.json$/, '');
		add(slug, 'user-contributed', meta, path);
	}
	for (const [slug, meta] of Object.entries(official)) {
		add(slug, 'wporg', meta, 'https://wordpress.org/plugins/wp-json/plugins/v1/plugin/' + slug + '/blueprint.json');
	}

	const byName = new Intl.Collator('en', { sensitivity: 'base' });
	const name = entries.sort((a, b) => byName.compare(a.title, b.title));
	// Stable sorting retains alphabetical order within each install tier.
	const popular = [...name].sort((a, b) => b.installs - a.installs);
	return { popular, name };
}

export function filterCatalog(entries, search) {
	const terms = search.trim().split(/\s+/).map(normalize).filter(Boolean);
	const matches = { all: [], 'user-contributed': [], wporg: [] };
	for (const entry of entries) {
		if (terms.every(term => entry.searchText.includes(term))) {
			matches.all.push(entry);
			matches[entry.source].push(entry);
		}
	}
	return matches;
}

export function readQuery(params) {
	const filter = params.get('filter');
	const search = params.get('search') || '';
	const page = Number(params.get('page'));
	return {
		search,
		// Old shared searches omitted the filter when searching all plugins.
		filter: Object.hasOwn(sources, filter) ? filter : search ? 'all' : 'user-contributed',
		sort: params.get('sort') === 'name' ? 'name' : 'popular',
		page: Number.isSafeInteger(page) && page > 0 ? page : 1,
	};
}

export function writeQuery(params, { search, filter, sort, page }) {
	const values = {
		search,
		filter: filter === 'user-contributed' && !search ? '' : filter,
		sort: sort === 'popular' ? '' : sort,
		page: page === 1 ? '' : page,
	};
	for (const [key, value] of Object.entries(values)) {
		if (value) params.set(key, value);
		else params.delete(key);
	}
}
