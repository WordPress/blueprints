import assert from 'node:assert/strict';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const base = 'https://gallery.test/blueprints/';

test('both galleries work with only repository files', async t => {
	const browser = await chromium.launch({ channel: process.env.PLAYWRIGHT_CHANNEL });
	t.after(() => browser.close());
	const page = await browser.newPage();
	page.setDefaultTimeout(5000);

	// Mirror the GitHub Pages subdirectory without starting a server or using a CDN.
	const external = [];
	await page.route('**/*', route => {
		const url = new URL(route.request().url());
		if (!url.href.startsWith(base)) {
			external.push(url.href);
			return route.abort();
		}
		const path = url.pathname.slice('/blueprints/'.length);
		return route.fulfill({ path: fileURLToPath(new URL('../' + path, import.meta.url)) });
	});

	const titles = () => page.locator('article h2').allTextContents();
	const button = name => page.getByRole('button', { name });
	const search = page.getByRole('searchbox');
	for (const file of ['gallery.html', 'plugins.html']) {
		await page.goto(base + file);
		await page.locator('article h2').first().waitFor();
		const firstPage = await titles();
		assert.equal(firstPage.length, 24);
		await button('Next').click();
		const secondPage = await titles();
		assert.notDeepEqual(secondPage, firstPage);
		assert.equal(new URL(page.url()).searchParams.get('page'), '2');
		await page.goBack();
		assert.deepEqual(await titles(), firstPage);
		await page.goForward();
		assert.deepEqual(await titles(), secondPage);
	}

	await search.fill('wp-mail-smtp');
	await page.waitForURL(/search=wp-mail-smtp/);
	assert.equal((await titles()).length, 1);
	await button(/^All/).click();
	const sources = await page.locator('article .view').evaluateAll(links => links.map(link => link.href));
	assert.equal(new Set(sources).size, 2);
	await page.goBack();
	assert.equal((await titles()).length, 1);
	assert.equal(await search.inputValue(), 'wp-mail-smtp');

	await page.goto(base + 'gallery.html?categories=Website,Store&featured=true');
	const category = page.getByLabel('Category', { exact: true });
	assert.equal(await category.inputValue(), 'Website,Store');
	await category.selectOption('');
	await page.goBack();
	assert.equal(await category.inputValue(), 'Website,Store');
	assert.equal(await button(/^Featured/).getAttribute('aria-pressed'), 'true');
	assert.deepEqual(external, []);
});
