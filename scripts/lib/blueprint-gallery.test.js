import assert from 'node:assert/strict';
import test from 'node:test';
import { paginate } from './gallery.js';
import { blueprintLinks, buildCatalog, filterCatalog, readQuery, writeQuery } from './blueprint-gallery.js';

const catalog = buildCatalog({
	'blueprints/shop/blueprint.json': {
		title: 'Coffee Shop', author: 'José', description: 'Try our custom menu.',
		categories: ['Websites & Stores', 'WooCommerce', 'Store'], featured: true,
		screenshot_url: 'https://raw.githubusercontent.com/wordpress/blueprints/abc/blueprints/shop/coffee.jpg',
	},
	'blueprints/fashion-store/blueprint.json': {
		title: 'Apparel', author: 'Ana', categories: ['WordPress Setup', 'woocommerce', 'Demo'],
		screenshot_url: 'https://example.org/store.jpg',
	},
	'blueprints/recipe/blueprint.json': { title: 'Cookbook', author: 'Ana' },
	'blueprints/blog/blueprint.json': { title: 'Blog', author: 'Zoe', categories: ['Getting Started', 'Apps', 'Demo'] },
});

function results(query = '') {
	const state = readQuery(new URLSearchParams(query));
	const matches = filterCatalog(catalog, state);
	return { ...matches, entries: matches[state.filter] };
}

test('search combines titles, slugs, descriptions, categories and authors', () => {
	assert.equal(results('search=JOSE+menu+coffee+store').entries[0].title, 'Coffee Shop');
	assert.equal(results('search=@jose').entries[0].title, 'Coffee Shop');
	assert.equal(results('search=fashion-store').entries[0].title, 'Apparel');
	assert.equal(results('search=missing').all.length, 0);
});

test('categories ignore case and take precedence over Featured in legacy links', () => {
	assert.equal(results('categories=websites+%26+stores').entries[0].title, 'Coffee Shop');
	assert.equal(results('categories=WordPress+Setup').entries[0].title, 'Apparel');
	const matches = results('categories=woocommerce&featured=true');
	assert.deepEqual(matches.entries.map(item => item.title), ['Coffee Shop', 'Apparel']);
	assert.equal(results('categories=Demo,Store').entries.length, 3);
	assert.equal(results('filter=Demo').entries.length, 2);
	assert.equal(results('categories=WordPress+Setup&filter=featured').entries[0].title, 'Apparel');
});

test('All and Featured are independent of category and respect the search', () => {
	const matches = results('categories=WordPress+Setup');
	assert.equal(matches.all.length, 4);
	assert.deepEqual(matches.featured.map(item => item.title), ['Coffee Shop']);
	assert.equal(results('filter=featured').entries.length, 1);
	assert.equal(results('filter=curated').entries.length, 4);
	assert.equal(results('filter=featured&search=apparel').entries.length, 0);
	assert.equal(results('categories=WordPress+Setup&search=coffee').entries.length, 0);
});

test('secondary topics stay searchable without assigning a second primary category', () => {
	assert.equal(results('categories=Getting+Started').entries[0].title, 'Blog');
	assert.equal(results('categories=Apps').entries.length, 0);
	assert.equal(results('search=apps').entries[0].title, 'Blog');
	assert.equal(results('search=cookbook').entries.length, 1);
});

test('default order follows the index, with name and author ordering available', () => {
	const titles = query => results(query).entries.map(item => item.title);
	assert.deepEqual(titles(), ['Coffee Shop', 'Apparel', 'Cookbook', 'Blog']);
	assert.deepEqual(titles('sort=alphabetical'), ['Apparel', 'Blog', 'Coffee Shop', 'Cookbook']);
	assert.deepEqual(titles('sort=author'), ['Apparel', 'Cookbook', 'Coffee Shop', 'Blog']);
	assert.deepEqual(titles('sort=newest'), ['Coffee Shop', 'Cookbook', 'Apparel', 'Blog']);
});

test('category links keep only the category active on reload, even for a topic named featured', () => {
	for (const link of ['categories=featured', 'filter=Store', 'categories=Store&featured=true&filter=featured']) {
		const params = new URLSearchParams(link);
		const query = readQuery(params);
		assert.equal(query.filter, 'category');
		writeQuery(params, query);
		assert.equal(params.has('filter'), false);
		assert.equal(params.has('featured'), false);
		assert.deepEqual(readQuery(params), query);
	}
});

test('legacy filters, sort and pagination round trip while preserving unrelated parameters', () => {
	const params = new URLSearchParams('utm_source=docs');
	const query = { search: 'A & B', sort: 'author', categories: [], filter: 'featured', page: 2 };
	writeQuery(params, query);
	assert.equal(params.get('filter'), 'featured');
	assert.deepEqual(readQuery(params), query);
	writeQuery(params, readQuery(new URLSearchParams('sort=constructor&page=-1')));
	assert.equal(params.toString(), 'utm_source=docs');
});

test('repository previews resolve locally and external screenshots keep their URL', () => {
	const [shop, apparel, cookbook] = catalog.gallery;
	assert.equal(shop.screenshot, 'blueprints/shop/coffee.jpg');
	assert.equal(apparel.screenshot, 'https://example.org/store.jpg');
	assert.equal(cookbook.screenshot, 'blueprints/recipe/screenshot.jpg');
});

test('View Blueprint, Edit and Run target the same file, including special characters', () => {
	const { sourceUrl, editUrl, runUrl } = blueprintLinks('blueprints/tea & coffee/blueprint.json');
	assert.equal(sourceUrl, 'https://github.com/wordpress/blueprints/blob/trunk/blueprints/tea%20%26%20coffee/blueprint.json');
	const raw = 'https://raw.githubusercontent.com/wordpress/blueprints/trunk/blueprints/tea%20%26%20coffee/blueprint.json';
	const playground = new URL('https://playground.wordpress.net/');
	playground.searchParams.set('blueprint-url', raw);
	assert.equal(runUrl, playground.href);
	playground.searchParams.set('overlay', 'blueprint');
	assert.equal(editUrl, playground.href);
});

test('pagination limits results and bounds shared page numbers after filtering', () => {
	const entries = Array.from({ length: 49 }, (_, index) => index);
	assert.deepEqual(paginate(entries, 2), { page: 2, pages: 3, visible: entries.slice(24, 48) });
	assert.deepEqual(paginate(entries, 99), { page: 3, pages: 3, visible: [48] });
	assert.deepEqual(paginate([], 2), { page: 1, pages: 0, visible: [] });
});
