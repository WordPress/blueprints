// Use a fresh, disposable Playground. This leaves two sample estimates.
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { chromium } from 'playwright';

const site = new URL(process.argv[2] || 'http://127.0.0.1:9400');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(site.hostname), 'Use a local Playground.');
const browser = await chromium.launch(existsSync(chromium.executablePath()) ? {} : { channel: 'chrome' });
try {
	const owner = await browser.newPage({ baseURL: site.href });
	const guest = await browser.newPage({ baseURL: site.href, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
	const inbox = '/wp-admin/admin.php?page=oak-estimates';
	const company = '/wp-admin/admin.php?page=oak-company';
	const form = guest.locator('#estimate-form');
	const field = name => form.locator('[name=' + name + ']');
	const details = form.locator('#details');
	const sample = {
		name: 'Jordan Sample',
		scope: 'Repair the missing shingles above the garage.',
		timing: 'month',
		method: 'phone',
		contact: '(303) 555-0137',
	};

	async function result(response, status) {
		const body = await response.text();
		assert.equal(response.status(), status, body.slice(0, 400));
		const payload = JSON.parse(body);
		assert.equal(payload.success, status === 200);
		return payload.data;
	}
	async function submit(button, action, status) {
		const pending = guest.waitForResponse(response =>
			response.url().includes('admin-ajax.php') && response.request().postData()?.includes(action)
		);
		await form.locator(button).click();
		const response = await pending;
		const request = response.request();
		const body = new Response(request.postDataBuffer(), { headers: { 'Content-Type': request.headers()['content-type'] } });
		const fields = Object.fromEntries(await body.formData());
		return { data: await result(response, status), fields, url: response.url() };
	}
	async function saveCoverage(codes) {
		await owner.goto(company);
		await owner.locator('[name=zips]').fill(codes);
		await owner.getByRole('button', { name: 'Save changes' }).click();
		await owner.getByText('Settings saved.').waitFor();
	}

	// Give the automatic CLI login to the contractor. The homeowner stays signed out.
	await owner.route('https://*.gravatar.com/**', route => route.abort());
	await owner.goto(inbox);
	if (await owner.locator('#user_login').count()) {
		await owner.fill('#user_login', 'admin');
		await owner.fill('#user_pass', 'password');
		await owner.click('#wp-submit');
		await owner.goto(inbox);
	}
	await owner.getByText(/No requests yet/).waitFor();
	await guest.context().addCookies([{ name: 'playground_auto_login_already_happened', value: '1', url: site.href }]);
	await guest.goto('/');
	assert.equal(await guest.locator('.call').getAttribute('href'), 'tel:7205550148');
	assert.ok(!(await guest.context().cookies()).some(cookie => cookie.name.startsWith('wordpress_logged_in_')));
	assert.ok(await guest.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

	const split = guest.locator('#split');
	const divider = guest.locator('#compare .divider');
	const start = await split.inputValue();
	const position = (await divider.boundingBox()).x;
	await split.press('ArrowRight');
	assert.ok(Number(await split.inputValue()) > Number(start));
	assert.ok((await divider.boundingBox()).x > position, 'The divider must follow the slider.');
	const title = guest.locator('#current-project');
	assert.equal(await title.textContent(), 'Highland kitchen');
	await guest.locator('#compare .next').click();
	assert.equal(await title.textContent(), 'Congress Park bath');
	await guest.locator('#compare .prev').click();
	assert.equal(await title.textContent(), 'Highland kitchen');
	const roof = guest.locator('#projects [data-kind=roofing]');
	await roof.locator('.preview').click();
	assert.equal(await title.textContent(), 'Berkeley bungalow');
	const review = guest.locator('#reviews figure:visible');
	const first = await review.innerText();
	await guest.locator('#reviews .next').click();
	assert.notEqual(await review.innerText(), first);
	await roof.locator('[data-project]').click();
	assert.equal(await field('service').inputValue(), 'roofing');
	assert.equal(await form.locator('#match strong').textContent(), 'Berkeley bungalow');
	await field('roof_job').selectOption('repair');
	await field('zip').fill('99999');
	const denied = await submit('#check-area', 'oak_area', 422);
	assert.ok(denied.data.location);
	await guest.locator('#estimate-error').filter({ hasText: /outside our service area/ }).waitFor();
	assert.ok(await details.isHidden());
	assert.ok(await field('contact').isDisabled());
	for (const key of ['name', 'contact', 'scope']) assert.ok(!(key in denied.fields));

	await field('zip').fill('80211');
	const checked = await submit('#check-area', 'oak_area', 200);
	await details.waitFor();
	const brief = {
		...checked.fields, ...sample, action: 'oak_estimate', ticket: checked.data.ticket,
		project: await roof.getAttribute('data-id'),
	};
	const post = async (fields, status) => result(await guest.request.post(checked.url, { form: fields }), status);
	// Coverage and project type are checked again at the point of saving.
	await post({ ...brief, zip: '99999' }, 422);
	await post({ ...brief, project: await guest.locator('[data-kind=kitchen]').first().getAttribute('data-id') }, 409);
	for (const contact of ['303+5550137', '+3035550137', '++1 (303) 555-0137', '+44 3035550137']) {
		assert.match((await post({ ...brief, contact }, 400)).message, /US phone number/);
	}
	await owner.goto(company);
	await owner.fill('[name=phone]', '720+5550148');
	await owner.getByRole('button', { name: 'Save changes' }).click();
	await owner.getByText(/Enter a phone number/).waitFor();
	await owner.goto(company);
	const original = await owner.locator('[name=zips]').inputValue();
	try {
		await saveCoverage('80205');
		await post(brief, 422);
	} finally {
		await saveCoverage(original);
	}
	await field('scope').fill(sample.scope);
	await field('timing').selectOption(sample.timing);
	await field('name').fill(sample.name);
	await field('method').selectOption(sample.method);
	await field('contact').fill(sample.contact);

	// Deliver the first request without giving its response to the open form.
	const saved = await post(brief, 200);
	assert.equal(saved.reference, 'EST-0001');
	assert.equal((await post({ ...brief, name: ' ' + sample.name + ' ' }, 200)).reference, saved.reference);
	assert.equal((await post({ ...brief, contact: '3035550123' }, 409)).reference, saved.reference);
	await form.locator('#edit').click();
	await submit('#check-area', 'oak_area', 200);
	await details.waitFor();
	assert.equal(await field('ticket').inputValue(), brief.ticket);
	const revision = 'Replace the roof over the garage.';
	await field('scope').fill(revision);
	const conflict = await submit('#send', 'oak_estimate', 409);
	assert.equal(conflict.data.reference, saved.reference);
	await guest.locator('#estimate-error').filter({ hasText: /EST-0001.*changes weren’t saved/ }).waitFor();
	assert.ok(await guest.locator('#receipt').isHidden());

	await owner.goto(inbox);
	const row = owner.locator('tbody tr');
	assert.equal(await row.count(), 1);
	assert.equal(await row.locator('a[href^="tel:"]').getAttribute('href'), 'tel:3035550137');
	const text = await row.innerText();
	for (const value of ['EST-0001', 'Roof repair', '80211', 'Berkeley bungalow', 'Within a month', sample.scope, sample.name, 'Phone', sample.contact]) {
		assert.ok(text.includes(value), 'Missing estimate detail ' + value);
	}
	const status = row.locator('[name=status]');
	assert.equal(await status.inputValue(), 'new');
	await status.selectOption('visit');
	const updated = owner.waitForResponse(response => response.url().includes('admin-post.php') && response.request().method() === 'POST');
	await row.getByRole('button', { name: 'Update' }).click();
	assert.equal((await updated).status(), 302);
	await owner.goto(inbox);
	assert.equal(await status.inputValue(), 'visit');

	// Starting over is explicit. Carry forward the edits, but get a fresh ticket.
	await form.locator('#restart').click();
	assert.equal(await field('ticket').inputValue(), '');
	await submit('#check-area', 'oak_area', 200);
	await details.waitFor();
	assert.notEqual(await field('ticket').inputValue(), brief.ticket);
	assert.equal(await field('scope').inputValue(), revision);
	await field('contact').fill('+1 (303) 555-0137');
	const next = await submit('#send', 'oak_estimate', 200);
	assert.equal(next.data.reference, 'EST-0002');
	await guest.locator('#receipt').filter({ hasText: next.data.reference }).waitFor();
	assert.equal((await post(next.fields, 200)).reference, next.data.reference);
	await owner.goto(inbox);
	assert.equal(await row.count(), 2);
	const revised = row.filter({ hasText: 'EST-0002' });
	assert.ok((await revised.innerText()).includes(revision));
	assert.equal(await revised.locator('a[href^="tel:"]').getAttribute('href'), 'tel:+13035550137');
	await guest.locator('#again').click();
	assert.equal(await field('ticket').inputValue(), '');
	assert.equal(await field('scope').inputValue(), '');
	await guest.reload();
	const html = await guest.content();
	for (const value of [sample.name, sample.contact, sample.scope, revision, 'EST-0001', 'EST-0002']) assert.ok(!html.includes(value));

	// Match the gallery screenshot workflow's desktop viewport and page zoom.
	await guest.setViewportSize({ width: 1920, height: 1080 });
	const headline = await guest.locator('h1').evaluate(async node => {
		document.body.style.zoom = '150%';
		await document.fonts.ready;
		const range = document.createRange();
		range.selectNodeContents(node);
		const photo = document.querySelector('.showcase').getBoundingClientRect();
		return {
			lines: Math.round(node.offsetHeight / parseFloat(getComputedStyle(node).lineHeight)),
			overlapsPhoto: [...range.getClientRects()].some(rect => rect.right > photo.left),
		};
	});
	assert.deepEqual(headline, { lines: 2, overlapsPhoto: false });
	console.log('PASS: gallery zoom, photo comparison, reviews, ZIP coverage, stale form, roof repair, phone links, lost responses, edited retries, new tickets, saved status and privacy.');
} finally {
	await browser.close();
}
