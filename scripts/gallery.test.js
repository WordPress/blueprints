import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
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
			window.revealSnapshot = {
				appChildren: document.getElementById('app')?.children.length ?? 0,
				articles: document.querySelectorAll('article').length,
			};
		});
		const start = Document.prototype.startViewTransition;
		if (start) {
			Document.prototype.startViewTransition = function (...args) {
				const transition = start.apply(this, args);
				transition.ready.then(() => {
					window.resultTransitions.push(...(transition.types || []));
				}, () => {});
				return transition;
			};
		}
	});
	async function expectTransition(type, action) {
		const before = await page.evaluate(() => window.resultTransitions.length);
		await action();
		await page.waitForFunction(
			({ before, type }) => window.resultTransitions.slice(before).includes(type),
			{ before, type }
		);
	}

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
	const status = page.getByRole('status');
	const skipPages = button('Skip to pagination');
	for (const file of ['gallery.html', 'plugins.html']) {
		await page.goto(base + file);
		await page.locator('article h2').first().waitFor();
		const firstPage = await titles();
		assert.equal(firstPage.length, 24);
		assert.match(await status.innerText(), /Page 1 of /);
		await page.locator('#gallery-sort').focus();
		await page.keyboard.press('Tab');
		assert.ok(await skipPages.evaluate(element => element === document.activeElement));
		await page.keyboard.press('Enter');
		assert.ok(await button('Next').evaluate(element => element === document.activeElement));
		await expectTransition('next-page', () => page.keyboard.press('Enter'));
		const secondPage = await titles();
		assert.match(await status.innerText(), /Page 2 of /);
		assert.ok(await status.evaluate(element => element === document.activeElement));
		if (!await button('Next').isVisible()) {
			await skipPages.press('Enter');
			assert.ok(await button('Previous').evaluate(element => element === document.activeElement));
		}
		assert.notDeepEqual(secondPage, firstPage);
		assert.equal(new URL(page.url()).searchParams.get('page'), '2');
		await expectTransition('previous-page', () => page.goBack());
		assert.deepEqual(await titles(), firstPage);
		await expectTransition('next-page', () => page.goForward());
		assert.deepEqual(await titles(), secondPage);
	}

	await expectTransition('filter', () => search.fill('wp-mail-smtp'));
	await page.waitForURL(/search=wp-mail-smtp/);
	assert.equal((await titles()).length, 1);
	assert.equal(await status.innerText(), '1 match from the community');
	assert.equal(await skipPages.isVisible(), false);
	assert.deepEqual(await page.locator('.badge').allTextContents(), ['1 match', '1 match', '2 matches']);
	await button(/^All/).click();
	await resultsReady();
	assert.equal(await status.innerText(), '2 matches across all sources');
	const sources = await page.locator('article .view').evaluateAll(links => links.map(link => link.href));
	assert.equal(new Set(sources).size, 2);
	await page.goBack();
	assert.equal((await titles()).length, 1);
	assert.equal(await search.inputValue(), 'wp-mail-smtp');

	const index = JSON.parse(readFileSync(new URL('../index.json', import.meta.url), 'utf8'));
	const blueprints = Object.values(index);
	const category = page.getByLabel('Category', { exact: true });
	const totals = [String(blueprints.length), String(blueprints.filter(entry => entry.featured).length)];
	await page.goto(base + 'gallery.html?filter=featured');
	const picks = await titles();
	assert.ok(picks.length > 0);
	await category.selectOption('WordPress Setup');
	const setup = blueprints.filter(entry => entry.categories?.[0] === 'WordPress Setup');
	assert.deepEqual(await titles(), setup.map(entry => entry.title));
	assert.equal(await status.innerText(), setup.length + ' blueprints in WordPress Setup');
	assert.equal(await category.locator('option').first().textContent(), 'All categories');
	assert.deepEqual(await page.locator('.filter .count').allTextContents(), totals);
	assert.equal(await page.locator('.filter[aria-pressed=true]').count(), 0);
	const underlined = await category.evaluate(select => {
		const style = getComputedStyle(select);
		return style.borderBottomColor === style.color && style.borderBottomWidth !== '0px';
	});
	assert.ok(underlined);
	assert.equal(new URL(page.url()).search, '?categories=WordPress+Setup');
	await button(/^Featured/).click();
	assert.deepEqual(await titles(), picks);
	assert.equal(await category.inputValue(), '');
	await page.goBack();
	assert.deepEqual(await titles(), setup.map(entry => entry.title));
	assert.equal(await category.inputValue(), 'WordPress Setup');
	await button(/^All/).click();
	await resultsReady();
	assert.equal(await category.inputValue(), '');
	assert.equal(new URL(page.url()).search, '');
	assert.equal(await button(/^All/).getAttribute('aria-pressed'), 'true');

	await page.goto(base + 'gallery.html?categories=Featured');
	assert.deepEqual(await titles(), picks);

	await page.goto(base + 'gallery.html?categories=Website,Store&featured=true');
	assert.equal(await category.inputValue(), 'Website,Store');
	await category.selectOption('');
	await resultsReady();
	assert.equal(await category.locator('option[value="Website,Store"]').count(), 0);
	await page.goBack();
	await resultsReady();
	assert.equal(await category.inputValue(), 'Website,Store');
	assert.equal(await button(/^Featured/).getAttribute('aria-pressed'), 'false');

	await page.goto(base + 'gallery.html?categories=website');
	await resultsReady();
	assert.ok((await titles()).includes('Photography Portfolio'));
	await category.selectOption('');
	await resultsReady();
	const sections = ['Websites & Stores', 'Apps', 'Getting Started', 'WordPress Setup', 'Developer Examples', 'Testing & Debugging'];
	assert.deepEqual(await category.locator('option').allTextContents(), ['Choose category', ...sections]);
	for (const section of sections) {
		await category.selectOption(section);
		await resultsReady();
		assert.equal(new URL(page.url()).searchParams.get('categories'), section);
		const cards = [];
		while (true) {
			const visible = await titles();
			assert.ok(visible.length > 0);
			assert.deepEqual(await page.locator('.card-category').allTextContents(), visible.map(() => section));
			cards.push(...visible);
			if (!await button('Next').isVisible() || await button('Next').isDisabled()) break;
			await button('Next').click();
			await resultsReady();
		}
		const expected = blueprints.filter(entry => entry.categories?.[0]?.toLowerCase() === section.toLowerCase());
		assert.deepEqual(cards, expected.map(entry => entry.title));
		if (section === 'Developer Examples') {
			assert.ok(cards.includes('Popup field guide'));
			assert.ok(cards.includes('Markdown and Trac Syntax Editor'));
			assert.ok(cards.includes('Use wp-cli command to add posts'));
		}
		if (section === 'Testing & Debugging') assert.ok(cards.includes('Gutenberg Guidelines Experiment enabled'));
	}
	await category.selectOption('');
	await resultsReady();
	assert.equal(await page.locator('.filter[aria-pressed=true] .count').textContent(), String(blueprints.length));
	for (const [slug, title] of [['gutenberg', 'Latest Gutenberg plugin'], ['create-block-theme', 'Create Block Theme']]) {
		assert.ok(!blueprints.some(entry => entry.title === title));
		await page.goto(base + 'plugins.html?filter=user-contributed&search=' + slug);
		await resultsReady();
		const card = page.getByRole('article').filter({ hasText: title });
		const source = base + 'plugins-user-contributed/' + slug + '.json';
		assert.equal(await card.locator('.view').getAttribute('href'), source);
		assert.equal(new URL(await card.locator('.action').getAttribute('href')).searchParams.get('blueprint-url'), source);
	}

	await page.goto(base + 'gallery.html?categories=websites+%26+stores');
	await resultsReady();
	assert.equal(await category.inputValue(), 'Websites & Stores');

	await page.evaluate(() => {
		const field = document.getElementById('gallery-search');
		field.focus();
		field.dispatchEvent(new CompositionEvent('compositionstart', { data: '' }));
		field.value = 'photography';
		field.dispatchEvent(new InputEvent('input', { data: 'photography', isComposing: true, bubbles: true }));
		field.dispatchEvent(new CompositionEvent('compositionend', { data: 'photography' }));
	});
	await page.waitForURL(/search=photography/);
	await resultsReady();
	assert.ok((await titles()).some(title => /photography/i.test(title)));
	assert.deepEqual(await page.locator('.filter .count').allTextContents(), totals);
	assert.deepEqual(await page.locator('.badge').allTextContents(), totals.map(total => total + ' total'));
	await category.selectOption('Developer Examples');
	await resultsReady();
	assert.equal(await status.innerText(), '0 matches in Developer Examples');
	await button('Show all matches').click();
	assert.ok((await titles()).some(title => /photography/i.test(title)));
	assert.equal(await category.inputValue(), '');
	assert.equal(await search.inputValue(), 'photography');

	await page.goto(base + 'gallery.html');
	await resultsReady();

	const blockedControls = await page.evaluate(async () => {
		const [all, featured] = document.querySelectorAll('.filter');
		all.click();
		featured.click();
		all.click();
		await document.activeViewTransition.ready;
		return [...document.querySelectorAll('input, select')].filter(control => {
			const { x, y, width, height } = control.getBoundingClientRect();
			return document.elementFromPoint(x + width / 2, y + height / 2) !== control;
		}).map(control => control.ariaLabel || control.id || control.type);
	});
	assert.deepEqual(blockedControls, []);
	await resultsReady();
	assert.equal(await button(/^All/).getAttribute('aria-pressed'), 'true');

	await button('Next').focus();
	await page.keyboard.press('Enter');
	await resultsReady();
	assert.equal(await page.evaluate(() => document.activeElement?.classList.contains('status')), true);

	const skipReason = await page.evaluate(async () => {
		await document.activeViewTransition?.finished;
		const duplicate = document.createElement('div');
		duplicate.style.viewTransitionName = 'gallery-results';
		document.body.append(duplicate);
		document.querySelectorAll('.filter')[1].click();
		const transition = document.activeViewTransition;
		const reason = await transition.ready.then(() => null, error => error.name);
		duplicate.remove();
		return reason;
	});
	assert.equal(skipReason, 'InvalidStateError');
	assert.deepEqual(await titles(), picks);
	assert.equal(await button(/^Featured/).getAttribute('aria-pressed'), 'true');

	await page.evaluate(() => document.activeViewTransition?.finished);
	const communityLibrary = page.getByRole('link', { name: 'Community Plugin Library', exact: true });
	await communityLibrary.click();
	await page.waitForFunction(() => window.galleryTransition);
	assert.ok(await page.evaluate(() => window.revealSnapshot.appChildren > 0));
	await page.evaluate(() => document.activeViewTransition?.finished);
	await resultsReady();
	assert.equal(await button(/^Community/).getAttribute('aria-pressed'), 'true');
	await page.getByRole('link', { name: 'All Blueprints', exact: true }).click();
	await page.waitForFunction(() => window.galleryTransition);
	assert.equal(await page.evaluate(() => window.revealSnapshot.articles), 24);
	await page.evaluate(() => document.activeViewTransition?.finished);
	await resultsReady();

	await page.emulateMedia({ reducedMotion: 'reduce' });
	await communityLibrary.click();
	await page.waitForFunction(() => window.galleryTransition === false);
	await resultsReady();
	await button(/^All/).click();
	assert.equal(await page.evaluate(() => !!document.activeViewTransition), false);
	assert.equal(await button(/^All/).getAttribute('aria-pressed'), 'true');
	await page.emulateMedia({ reducedMotion: 'no-preference' });
	await page.evaluate(() => {
		window.originalSupports = CSS.supports;
		CSS.supports = (...args) => args.join(' ').includes('active-view-transition-type') ? false : window.originalSupports.call(CSS, ...args);
	});
	await button(/^Plugin authors/).click();
	assert.equal(await page.evaluate(() => !!document.activeViewTransition), false);
	await resultsReady();
	await page.evaluate(() => {
		CSS.supports = window.originalSupports;
		document.startViewTransition = undefined;
	});
	await button(/^All/).click();
	assert.equal(await button(/^All/).getAttribute('aria-pressed'), 'true');
	assert.equal((await titles()).length, 24);
	const communityIndex = base + 'plugins-data/user-contributed.json';
	await page.route(communityIndex, route => route.fulfill({ status: 503 }));
	await page.goto(base + 'plugins.html');
	const retry = button('Try again');
	await retry.waitFor();
	await page.unroute(communityIndex);
	await retry.press('Space');
	await resultsReady();
	assert.equal((await titles()).length, 24);
	assert.equal(await search.evaluate(input => input === document.activeElement), true);
	assert.deepEqual(errors, []);
	assert.deepEqual(external, []);
});

test('local Run works without the gallery modules and failures keep a reload link', async t => {
	const browser = await chromium.launch({ channel: process.env.PLAYWRIGHT_CHANNEL });
	t.after(() => browser.close());
	const page = await browser.newPage();
	page.setDefaultTimeout(5000);
	const local = 'http://localhost:8000/';
	const demo = 'plugins-user-contributed/gutenberg.json';
	await page.route('**/*', route => {
		const url = new URL(route.request().url());
		if (url.origin === 'https://playground.wordpress.net') return route.fulfill({ body: '' });
		if (url.pathname === '/plugins.html' || url.pathname === '/' + demo) {
			return route.fulfill({ path: fileURLToPath(new URL('..' + url.pathname, import.meta.url)) });
		}
		return route.abort();
	});
	for (const query of ['', '?run=missing']) {
		await page.goto(local + 'plugins.html' + query);
		const reload = page.getByRole('link', { name: 'Try again' });
		await reload.waitFor();
		assert.equal(await reload.evaluate(link => link.href), page.url());
	}
	await page.goto(local + 'plugins.html?run=gutenberg', { waitUntil: 'commit' });
	await page.waitForURL('https://playground.wordpress.net/**');
	const blueprint = JSON.parse(readFileSync(new URL('../' + demo, import.meta.url), 'utf8'));
	assert.deepEqual(JSON.parse(decodeURIComponent(new URL(page.url()).hash.slice(1))), blueprint);
});
