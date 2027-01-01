// Use a fresh, disposable Playground. This leaves one cancelled appointment and changes the menu.
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { chromium } from 'playwright';

const site = new URL(process.argv[2] || 'http://127.0.0.1:9400');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(site.hostname), 'Use a local Playground.');
const browser = await chromium.launch(existsSync(chromium.executablePath()) ? {} : { channel: 'chrome' });
try {
	const visitor = await browser.newPage({ baseURL: site.href, viewport: { width: 390, height: 844 } });
	const owner = await browser.newPage({ baseURL: site.href });
	await owner.route('https://*.gravatar.com/**', route => route.abort());
	// Give the CLI's initial sign-in to the owner before opening a separate visitor session.
	const inbox = '/wp-admin/admin.php?page=ba-appointments';
	await owner.goto(inbox);
	if (await owner.locator('#user_login').count()) {
		await owner.fill('#user_login', 'admin');
		await owner.fill('#user_pass', 'password');
		await owner.click('#wp-submit');
		await owner.goto(inbox);
	}
	await visitor.context().addCookies([{ name: 'playground_auto_login_already_happened', value: '1', url: site.href }]);
	const form = visitor.locator('#appointment');
	const day = form.locator('select[name=day]');
	const barber = form.locator('select[name=barber]');
	const slot = time => form.locator(`#times button[data-time="${time}"]`);
	const email = 'alex@example.org';
	const ajax = '/wp-admin/admin-ajax.php';

	async function openClassicCut() {
		await visitor.goto('/');
		assert.ok(await visitor.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
		const refresh = visitor.waitForResponse(response => response.url().includes(ajax));
		await visitor.locator('button[data-service="classic"][data-barber="leo"]').first().click();
		assert.equal((await refresh).status(), 200);
		await form.locator('#times button').first().waitFor();
		assert.equal(await form.locator('select[name=service]').inputValue(), 'classic');
		assert.equal(await barber.inputValue(), 'leo');
	}

	await openClassicCut();
	assert.ok(!(await visitor.context().cookies()).some(cookie => cookie.name.startsWith('wordpress_logged_in_')));
	assert.equal(await visitor.locator('a[href="tel:5035550148"]').count(), 2);
	// The second Tuesday in a two-week window is always a full future workday.
	const tuesday = await day.locator('option').filter({ hasText: /Tue,/ }).last().getAttribute('value');
	await day.selectOption(tuesday);
	await slot('17:30').waitFor();
	await slot('11:30').click();
	assert.match(await form.locator('#selection').innerText(), /11:30 AM.*12:00 PM/);
	await form.locator('input[name=beard]').check();
	await slot('11:30').waitFor({ state: 'detached' });
	assert.equal(await slot('17:30').count(), 0);
	assert.match(await form.locator('#selection').innerText(), /1:00 PM.*1:45 PM/);
	assert.equal(await form.locator('#duration').innerText(), '45 min');
	assert.equal(await form.locator('#cost').innerText(), '$50');
	await slot('11:15').click();
	await form.locator('#continue').click();
	await form.locator('input[name=name]').fill('Alex Sample');
	await form.locator('input[name=email]').fill(email);
	await form.locator('input[name=phone]').fill('5035550123');
	const nonce = await form.locator('input[name=nonce]').inputValue();
	const savedRequest = visitor.waitForResponse(response => response.url().includes(ajax));
	await form.getByRole('button', { name: /Send request/i }).click();
	const response = await savedRequest;
	assert.equal(response.status(), 200, (await response.text()).slice(0, 400));
	await visitor.locator('#receipt').waitFor();
	await visitor.locator('#receipt .close').click();

	// A tab opened before the hold might still offer 11:00–11:30.
	const stale = await visitor.request.post(ajax, {
		form: {
			action: 'ba_book', nonce, day: tuesday, time: '11:00', barber: 'leo',
			service: 'classic', minutes: '30', price: '35', name: 'Taylor Sample', email: 'taylor@example.org',
		},
	});
	assert.equal(stale.status(), 409);
	assert.match((await stale.json()).data.message, /no longer available/i);
	const pending = await visitor.request.post(ajax, { form: { action: 'ba_availability', nonce } });
	const calendar = (await pending.json()).data;
	assert.equal(calendar[tuesday].slots.leo['11:15'], undefined);
	assert.equal(calendar[tuesday].slots.leo['10:45'], 30);
	assert.ok(!JSON.stringify(calendar).includes(email));

	await owner.goto(inbox);
	const row = owner.getByRole('row').filter({ hasText: email });
	await row.getByText('Pending').waitFor();
	const details = await row.innerText();
	assert.match(details, /11:15 AM.*12:00 PM/);
	assert.match(details, /Leo/);
	assert.match(details, /45 min · \$50/);
	await row.getByRole('button', { name: 'Confirm' }).click();
	await row.getByText('Confirmed').waitFor();

	await openClassicCut();
	await day.selectOption(tuesday);
	await slot('10:45').waitFor();
	await slot('13:00').waitFor();
	for (const time of ['11:00', '11:15', '11:30', '11:45']) {
		assert.equal(await slot(time).count(), 0, 'Unexpected opening at ' + time);
	}
	await barber.selectOption('james');
	await day.selectOption(tuesday);
	await slot('11:15').waitFor();
	await barber.selectOption('any');
	await slot('11:15').click();
	assert.match(await form.locator('#selection').innerText(), /James Reed/);

	const settings = '/wp-admin/admin.php?page=ba-settings';
	const hours = owner.locator('input[name=barber_leo_hours_2]');
	const save = owner.getByRole('button', { name: 'Save changes' });
	await owner.goto(settings);
	await owner.fill('input[name=phone]', '503+5550148');
	await save.click();
	await owner.getByText(/Enter a valid shop phone number/).waitFor();
	await owner.goto(settings);
	assert.equal(await owner.inputValue('input[name=phone]'), '(503) 555-0148');
	const saved = await hours.inputValue();
	await hours.fill('09:00-11:45,13:00-18:00');
	await save.click();
	await owner.getByText(/conflict with an appointment/).waitFor();
	await owner.goto(inbox);
	await row.getByRole('button', { name: 'Cancel' }).click();
	await row.getByText('Cancelled').waitFor();
	await openClassicCut();
	await day.selectOption(tuesday);
	await slot('11:30').waitFor();

	await owner.goto(settings);
	await hours.fill('09:00-12:00,11:30-18:00');
	await save.click();
	await owner.getByText(/non-overlapping ranges/).waitFor();
	await owner.goto(settings);
	assert.equal(await hours.inputValue(), saved);
	await hours.fill('09:00-11:45,13:00-18:00');
	await owner.locator('input[name=service_classic_minutes]').fill('60');
	await owner.locator('input[name=service_classic_price]').fill('55');
	await save.click();
	await owner.getByText('Shop settings saved.').waitFor();
	await openClassicCut();
	await day.selectOption(tuesday);
	assert.equal(await form.locator('#duration').innerText(), '60 min');
	assert.equal(await form.locator('#cost').innerText(), '$55');
	await slot('10:45').waitFor();
	assert.equal(await slot('11:00').count(), 0);
	console.log('PASS: pricing, lunch and closing boundaries, stale request, pending hold, confirmation, first available, barber isolation, cancellation, shift conflicts and editable menu.');
} finally {
	await browser.close();
}
