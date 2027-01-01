// Use a fresh, disposable local Playground. This leaves one cancelled booking.
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { chromium } from 'playwright';

const site = new URL(process.argv[2] || 'http://127.0.0.1:9400');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(site.hostname), 'Use a local Playground.');
const browser = await chromium.launch(existsSync(chromium.executablePath()) ? {} : { channel: 'chrome' });
try {
	const owner = await browser.newPage({ baseURL: site.href });
	const guest = await browser.newPage({ baseURL: site.href, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
	const inbox = '/wp-admin/admin.php?page=sd-bookings';
	const sample = { name: 'Jamie Sample', email: 'jamie@example.org', address: '123 Sample Lane' };
	const form = guest.locator('#quote');
	const field = name => form.locator('[name="' + name + '"]');
	const choose = (name, value) => form.locator('label').filter({
		has: guest.locator('input[name="' + name + '"][value="' + value + '"]'),
	}).click();
	const total = async price => assert.equal((await guest.locator('#total').innerText()).trim(), '$' + price);
	async function result(response, status) {
		const body = await response.text();
		assert.equal(response.status(), status, body.slice(0, 400));
		const payload = JSON.parse(body);
		assert.equal(payload.success, status === 200);
		return payload.data;
	}
	async function setRate(price) {
		await owner.goto('/wp-admin/admin.php?page=sd-settings');
		await owner.locator('#sd-rates [name=standard]').fill(String(price));
		await owner.getByRole('button', { name: 'Save changes' }).click();
		await owner.getByText('Settings saved.').waitFor();
	}

	// Reserve the CLI login for the owner and use a separate signed-out homeowner.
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
	assert.ok(!(await guest.context().cookies()).some(cookie => cookie.name.startsWith('wordpress_logged_in_')));
	assert.ok(await guest.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
	await total(120);
	await choose('service', 'deep');
	await total(180);
	await choose('service', 'move-out');
	await total(240);
	await choose('service', 'standard');
	await choose('frequency', 'biweekly');
	await total(108);
	await form.locator('[data-adjust=bedrooms][data-step="1"]').click();
	await total(128);
	await form.locator('[data-adjust=bedrooms][data-step="-1"]').click();
	await form.locator('#extras summary').click();
	await choose('extras[]', 'oven');
	await total(138);
	await choose('extras[]', 'oven');
	await total(108);
	await choose('extras[]', 'oven');

	await guest.locator('#choose').click();
	await field('zip').selectOption('78704');
	await field('time').selectOption('10:00');
	assert.equal(await field('time').locator('option[value="16:00"]:enabled').count(), 0);
	for (const [name, value] of Object.entries(sample)) await field(name).fill(value);
	const pending = guest.waitForResponse(response =>
		response.url().includes('admin-ajax.php') && response.request().postData()?.includes('sd_book')
	);
	await guest.locator('#request').click();
	const response = await pending;
	const saved = await result(response, 200);
	assert.equal(saved.price, 138);
	assert.equal(saved.minutes, 150);
	await guest.locator('#receipt').filter({ hasText: saved.reference }).waitFor();

	// Replay the browser's real request as a stale tab. Only one extra was selected.
	const request = response.request();
	const body = new Response(request.postDataBuffer(), { headers: { 'Content-Type': request.headers()['content-type'] } });
	const fields = Object.fromEntries(await body.formData());
	assert.equal(new URL(response.url()).origin, site.origin);
	const post = async (data, status) => result(await guest.request.post(response.url(), { form: data }), status);
	const reject = async (changes, status, code) => assert.equal((await post({ ...fields, ...changes }, status)).code, code);
	const slots = async () => (await post({ action: 'sd_availability', nonce: fields.nonce }, 200))[fields.day].slots;
	await reject({}, 409, 'slot');
	await reject({ time: '08:00' }, 409, 'slot');
	await reject({ time: '12:00' }, 409, 'slot');
	await reject({ zip: '99999' }, 422, 'zip');
	await reject({ time: '12:30', price: '1' }, 409, 'rates');
	await reject({ time: '12:30', minutes: '120' }, 409, 'rates');
	const open = await slots();
	assert.equal(open['08:00'], 120);
	assert.ok(!open['10:00'] && !open['12:00'] && open['12:30'] >= 150);

	try {
		await setRate(140);
		await reject({ time: '12:30' }, 409, 'rates');
		await guest.goto('/');
		await total(140);
		const html = await guest.content();
		for (const value of [...Object.values(sample), saved.reference]) assert.ok(!html.includes(value));
		await owner.goto(inbox);
		const row = owner.locator('.widefat tbody tr');
		assert.equal(await row.count(), 1);
		const text = await row.innerText();
		for (const value of [saved.reference, '10:00 AM', '12:30 PM', 'Standard cleaning', 'Every two weeks', '150 min',
			'Base rate $120', '10%', '$12', 'Inside oven $30', 'Total $138', ...Object.values(sample), '78704', 'Pending']) {
			assert.ok(text.includes(value), 'Missing booking detail ' + value);
		}
		await row.getByRole('button', { name: 'Confirm' }).click();
		await row.getByText('Confirmed', { exact: true }).waitFor();
		assert.ok(!(await slots())['10:00']);
		await row.getByRole('button', { name: 'Cancel' }).click();
		await row.getByText('Cancelled', { exact: true }).waitFor();
		assert.ok((await slots())['10:00'] >= 150);
	} finally {
		await setRate(120);
	}
	console.log('PASS: prices, duration, conflicts, coverage, stale rates, saved breakdown, privacy, confirmation and cancellation.');
} finally {
	await browser.close();
}
