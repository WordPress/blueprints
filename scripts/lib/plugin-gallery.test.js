import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import { buildCatalog, filterCatalog, pageSize, readQuery, writeQuery } from './plugin-gallery.js';
import { screenshotSource } from './screenshot-source.js';

test('cached plugin pages can still import the gallery page size', () => {
	assert.equal(pageSize, 24);
});

test('the generated author index contains valid plugin slugs, names and install counts', () => {
	const file = new URL('../../plugins-data/wporg-official.json', import.meta.url);
	const index = JSON.parse(readFileSync(file, 'utf8'));
	assert.ok(!Array.isArray(index) && Object.keys(index).length > 0);
	for (const [slug, entry] of Object.entries(index)) {
		assert.match(slug, /^[a-z0-9_-]+$/);
		assert.match(entry.name, /\S/, slug);
		assert.ok(Number.isSafeInteger(entry.active_installs) && entry.active_installs >= 0, slug);
	}
});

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

function tempDirectory(t) {
	const dir = mkdtempSync(join(tmpdir(), 'plugin-gallery-'));
	t.after(() => rmSync(dir, { recursive: true, force: true }));
	return dir;
}

test('the index no longer lists deleted community blueprints when the last one is removed', t => {
	const cwd = tempDirectory(t);
	mkdirSync(join(cwd, 'plugins-user-contributed'));
	mkdirSync(join(cwd, 'plugins-data'));
	const index = join(cwd, 'plugins-data', 'user-contributed.json');
	writeFileSync(index, JSON.stringify(community));

	const build = fileURLToPath(new URL('../build-plugins-gallery.ts', import.meta.url));
	execFileSync(process.execPath, ['--import', import.meta.resolve('tsx'), build], { cwd });
	assert.deepEqual(JSON.parse(readFileSync(index, 'utf8')), {});
});

test('PR validation checks changed community demos for schema and resource URL errors', t => {
	const cwd = tempDirectory(t);
	mkdirSync(join(cwd, 'plugins-user-contributed'));
	const file = 'plugins-user-contributed/demo.json';
	const script = fileURLToPath(new URL('../validate-pr-blueprints.js', import.meta.url));
	const env = {
		...process.env,
		CHANGED_FILES: [file, 'plugins-user-contributed/deleted.json', 'plugins-data/user-contributed.json'].join('\n'),
		PR_HEAD_REPOSITORY: 'example/blueprints',
		PR_HEAD_REF: 'demo',
		BLUEPRINT_SCHEMA_URL: 'data:application/json,' + encodeURIComponent(JSON.stringify({ required: ['steps'] })),
	};
	function validate(data) {
		writeFileSync(join(cwd, file), JSON.stringify({ meta: { title: 'Demo', author: 'example' }, ...data }));
		const { status, stdout, stderr } = spawnSync(process.execPath, [script], { cwd, env, encoding: 'utf8' });
		return { status, output: stdout + stderr };
	}
	const valid = validate({ steps: [] });
	assert.equal(valid.status, 0, valid.output);
	assert.match(valid.output, /Valid Blueprint: plugins-user-contributed\/demo.json/);
	const missing = validate({});
	assert.equal(missing.status, 1);
	assert.match(missing.output, /required property 'steps'/);
	const invalid = validate({ steps: [{ file: { resource: 'url', url: 'https://example.org/demo.zip' } }] });
	assert.equal(invalid.status, 1);
	assert.match(invalid.output, /URL is not allowed/);
});

test('screenshots use explicit overrides, then the pull request head, then trunk', t => {
	const event = join(tempDirectory(t), 'event.json');
	const defaults = { repo: 'WordPress/blueprints', ref: 'trunk' };
	assert.deepEqual(screenshotSource({}), defaults);
	const env = { GITHUB_EVENT_PATH: event };
	assert.deepEqual(screenshotSource(env), defaults);
	const head = { repo: { full_name: 'contributor/blueprints' }, sha: 'abc123' };
	writeFileSync(event, JSON.stringify({ pull_request: { head } }));
	assert.deepEqual(screenshotSource(env), { repo: head.repo.full_name, ref: head.sha });
	assert.deepEqual(screenshotSource({
		...env,
		BLUEPRINTS_RAW_REPO: 'example/gallery',
		BLUEPRINTS_RAW_REF: 'feature/demo',
	}), { repo: 'example/gallery', ref: 'feature/demo' });
});
