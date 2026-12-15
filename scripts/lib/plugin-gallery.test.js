import assert from 'node:assert/strict';
import test from 'node:test';
import { buildCatalog, filterCatalog, readQuery, writeQuery } from './plugin-gallery.js';

const community = {
	'plugins-user-contributed/example-mail.json': {
		title: 'Example Mail',
		author: 'José Silva',
		screenshot_url: 'community.jpg',
	},
};
const official = {
	'example-mail': {
		name: 'Example Mail &#8211; Email &amp; more',
		active_installs: 500,
		screenshot_url: 'official.jpg',
	},
	editor: { name: 'Another Editor', active_installs: 100 },
	forms: { name: 'Forms', active_installs: 500 },
};
const catalog = buildCatalog(community, official);

test('both previews of a plugin stay runnable with their own URLs and images', () => {
	const matches = filterCatalog(catalog.popular, '  EXAMPLE-MAIL  ');
	assert.equal(matches.all.length, 2);
	assert.equal(matches.wporg.length, 1);
	assert.equal(matches['user-contributed'].length, 1);
	const [author] = matches.wporg;
	const [contributor] = matches['user-contributed'];
	assert.equal(author.path, 'https://wordpress.org/plugins/wp-json/plugins/v1/plugin/example-mail/blueprint.json');
	assert.equal(contributor.path, 'plugins-user-contributed/example-mail.json');
	assert.equal(author.screenshot, 'official.jpg');
	assert.equal(contributor.screenshot, 'community.jpg');
	assert.equal(contributor.installs, 500);
});

test('counts and results reflect decoded titles, slugs and contributor names', () => {
	const byAuthor = filterCatalog(catalog.name, 'JOSE   mail');
	assert.equal(byAuthor.all.length, 1);
	assert.equal(byAuthor.wporg.length, 0);
	assert.equal(byAuthor['user-contributed'][0].author, 'José Silva');
	const byTitle = filterCatalog(catalog.name, '– Email & more');
	assert.equal(byTitle.wporg[0].title, 'Example Mail – Email & more');
	assert.equal(filterCatalog(catalog.name, 'missing').all.length, 0);
});

test('results keep the chosen order, breaking install ties by name', () => {
	const sorted = entries => filterCatalog(entries, ' ').all.map(entry => entry.slug);
	assert.deepEqual(sorted(catalog.popular), ['example-mail', 'example-mail', 'forms', 'editor']);
	assert.deepEqual(sorted(catalog.name), ['editor', 'example-mail', 'example-mail', 'forms']);
});

test('new visits default to community while old unscoped searches cover all sources', () => {
	assert.equal(readQuery(new URLSearchParams()).filter, 'user-contributed');
	assert.equal(readQuery(new URLSearchParams('search=editor')).filter, 'all');
	assert.deepEqual(readQuery(new URLSearchParams('filter=constructor&page=-1&sort=bad')), {
		filter: 'user-contributed', page: 1, sort: 'popular', search: '',
	});
});

test('shareable queries round trip without dropping unrelated parameters', () => {
	const params = new URLSearchParams('utm_source=docs');
	for (const filter of ['all', 'wporg', 'user-contributed']) {
		const query = { search: 'mail & forms', filter, sort: 'name', page: 2 };
		writeQuery(params, query);
		assert.deepEqual(readQuery(params), query);
	}
	writeQuery(params, readQuery(new URLSearchParams()));
	assert.equal(params.toString(), 'utm_source=docs');
});
