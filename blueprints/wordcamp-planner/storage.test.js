import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { after, before, test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

let browser;
before(async () => { browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH }); });
after(async () => { await browser?.close(); });

async function openPlanner(t) {
	const page = await browser.newPage();
	t.after(() => page.close());
	// Load the bundled UI twice under one origin, as two shortcode blocks would.
	await page.route('https://planner.test/**', route => {
		const path = new URL(route.request().url()).pathname;
		if (path === '/') {
			return route.fulfill({
				contentType: 'text/html',
				body: '<iframe src="index.html"></iframe><iframe src="index.html"></iframe>',
			});
		}
		return route.fulfill({ path: fileURLToPath(new URL('./plugin' + path, import.meta.url)) });
	});
	await page.goto('https://planner.test/');
	return page;
}

async function backup(page, frame) {
	const [file] = await Promise.all([page.waitForEvent('download'), frame.locator('#backup').click()]);
	return JSON.parse(await readFile(await file.path(), 'utf8'));
}

test('a stale embed cannot undo a reset or restore deleted private notes', async t => {
	const page = await openPlanner(t);
	const first = page.frameLocator('iframe').first();
	const second = page.frameLocator('iframe').last();
	await first.locator('.edit').first().click();
	await first.locator('#tasks textarea').first().fill('Private note');
	await page.reload();
	assert.equal((await backup(page, second)).data.tasks[0].note, 'Private note');

	await first.locator('#clear').click();
	await first.locator('#proceed').click();
	await first.locator('#status').getByText('Plan reset.').waitFor();
	const task = second.locator('#tasks input[type=checkbox]').first();
	await task.click();
	await second.locator('#status').getByText(/another planner/i).waitFor();
	assert.equal((await backup(page, second)).data.tasks[0].note, '');
	await task.check();
	await page.reload();
	const saved = await backup(page, first);
	assert.equal(saved.data.tasks[0].note, '');
	assert.equal(saved.data.tasks[0].done, true);
});

test('a rejected restore keeps the last saved event and its tasks together', async t => {
	const page = await openPlanner(t);
	const frame = page.frameLocator('iframe').first();
	await frame.locator('#edit-event').click();
	await frame.locator('[name=title]').fill('Original');
	await frame.locator('[name=city]').fill('Madrid');
	await frame.locator('[name=start]').fill('2028-07-01');
	await frame.locator('#event-form .primary').click();
	await frame.locator('.edit').first().click();
	await frame.locator('#tasks textarea').first().fill('Original note');
	const original = await backup(page, frame);
	const replacement = structuredClone(original);
	replacement.event.name = 'Replacement';
	replacement.data.tasks[0].note = 'Imported note';

	// Small metadata writes would still succeed. Only the incoming task payload fails.
	await frame.locator('body').evaluate(() => {
		const write = Storage.prototype.setItem;
		Storage.prototype.setItem = function (key, value) {
			if (value.includes('Imported note')) throw new DOMException('Storage full', 'QuotaExceededError');
			return write.call(this, key, value);
		};
	});
	await frame.locator('#import-file').setInputFiles({
		name: 'plan.json', mimeType: 'application/json', buffer: Buffer.from(JSON.stringify(replacement)),
	});
	await frame.locator('#proceed').click();
	await frame.locator('#storage-warning').waitFor();
	assert.deepEqual(await backup(page, frame), replacement);
	await page.reload();
	assert.deepEqual(await backup(page, frame), original);
});
