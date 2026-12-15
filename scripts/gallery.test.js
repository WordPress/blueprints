import assert from 'node:assert/strict';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const base = 'https://gallery.test/blueprints/';

test('both galleries work with only repository files', async t => {
	const browser = await chromium.launch({ channel: process.env.PLAYWRIGHT_CHANNEL });
	t.after(() => browser.close());
	const page = await browser.newPage({ reducedMotion: 'no-preference' });
	const errors = [];
	page.on('pageerror', error => errors.push(error.message));
	page.setDefaultTimeout(5000);
	await page.addInitScript(() => {
		window.resultTransitions = [];
		window.addEventListener('pagereveal', event => {
			window.galleryTransition = !!event.viewTransition;
		});
		document.addEventListener('animationstart', event => {
			if (event.animationName === 'results-in') {
				window.resultTransitions.push(...(document.activeViewTransition?.types || []));
			}
		});
	});
	const expectTransition = type => page.waitForFunction(value => window.resultTransitions.includes(value), type);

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

	const resultsReady = () => page.locator('#results[aria-busy="false"]').waitFor({ state: 'attached' });
	const titles = async () => {
		await resultsReady();
		return page.locator('article h2').allTextContents();
	};
	const button = name => page.getByRole('button', { name });
	const search = page.getByRole('searchbox');
	for (const file of ['gallery.html', 'plugins.html']) {
		await page.goto(base + file);
		await page.locator('article h2').first().waitFor();
		const firstPage = await titles();
		assert.equal(firstPage.length, 24);
		await button('Next').click();
		await expectTransition('next-page');
		const secondPage = await titles();
		assert.notDeepEqual(secondPage, firstPage);
		assert.equal(new URL(page.url()).searchParams.get('page'), '2');
		await page.goBack();
		await expectTransition('previous-page');
		assert.deepEqual(await titles(), firstPage);
		await page.goForward();
		assert.deepEqual(await titles(), secondPage);
	}

	await search.fill('wp-mail-smtp');
	await page.waitForURL(/search=wp-mail-smtp/);
	await expectTransition('filter');
	assert.equal((await titles()).length, 1);
	await button(/^All/).click();
	await resultsReady();
	const sources = await page.locator('article .view').evaluateAll(links => links.map(link => link.href));
	assert.equal(new Set(sources).size, 2);
	await page.goBack();
	assert.equal((await titles()).length, 1);
	assert.equal(await search.inputValue(), 'wp-mail-smtp');

	await page.goto(base + 'gallery.html?categories=Website,Store&featured=true');
	const category = page.getByLabel('Category', { exact: true });
	assert.equal(await category.inputValue(), 'Website,Store');
	await category.selectOption('');
	await resultsReady();
	await page.goBack();
	await resultsReady();
	assert.equal(await category.inputValue(), 'Website,Store');
	assert.equal(await button(/^Featured/).getAttribute('aria-pressed'), 'true');

	// Rapid filter changes must leave the latest selection on screen and controls clickable.
	const blockedControls = await page.evaluate(async () => {
		const [all, featured] = document.querySelectorAll('.filter');
		all.click();
		featured.click();
		all.click();
		await document.activeViewTransition.ready;
		return [...document.querySelectorAll('input, select')].filter(control => {
			const { x, y, width, height } = control.getBoundingClientRect();
			return document.elementFromPoint(x + width / 2, y + height / 2) !== control;
		}).map(control => control.ariaLabel || control.type);
	});
	assert.deepEqual(blockedControls, []);
	await resultsReady();
	assert.equal(await button(/^All/).getAttribute('aria-pressed'), 'true');

	await page.evaluate(() => document.activeViewTransition?.finished);
	await page.getByRole('link', { name: 'Plugin Blueprints', exact: true }).click();
	await page.waitForFunction(() => window.galleryTransition);
	await page.evaluate(() => document.activeViewTransition?.finished);

	await page.emulateMedia({ reducedMotion: 'reduce' });
	await page.getByRole('link', { name: 'All Blueprints', exact: true }).click();
	await page.waitForFunction(() => window.galleryTransition === false);
	await resultsReady();
	await button(/^Featured/).click();
	assert.equal(await page.evaluate(() => !!document.activeViewTransition), false);
	assert.equal(await button(/^Featured/).getAttribute('aria-pressed'), 'true');
	await page.emulateMedia({ reducedMotion: 'no-preference' });
	await page.evaluate(() => { document.startViewTransition = undefined; });
	await button(/^All/).click();
	assert.equal((await titles()).length, 24);
	assert.deepEqual(errors, []);
	assert.deepEqual(external, []);
});
