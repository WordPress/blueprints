// Run against a fresh, disposable Playground. This leaves sample requests and a draft.
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { chromium } from 'playwright';

const site = new URL(process.argv[2] || 'http://127.0.0.1:9400');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(site.hostname), 'Use a disposable local Playground.');
const browser = await chromium.launch(existsSync(chromium.executablePath()) ? {} : { channel: 'chrome' });
try {
	const visitor = await browser.newPage({ baseURL: site.href, viewport: { width: 390, height: 844 } });
	const agent = await browser.newPage({ baseURL: site.href });
	// WordPress admin avatars should not make this local test depend on Gravatar.
	await agent.route('https://*.gravatar.com/**', route => route.abort());
	const inbox = '/wp-admin/admin.php?page=oh-tours';
	const settings = '/wp-admin/admin.php?page=oh-listing';
	const booking = visitor.locator('#booking');
	const viewer = visitor.locator('#viewer');
	const button = (scope, name) => scope.getByRole('button', { name, exact: true });

	// Give the CLI's initial sign-in to the agent before opening a separate visitor session.
	await agent.goto(inbox);
	if (await agent.locator('#user_login').count()) {
		await agent.fill('#user_login', 'admin');
		await agent.fill('#user_pass', 'password');
		await agent.click('#wp-submit');
		await agent.goto(inbox);
	}
	await visitor.context().addCookies([{ name: 'playground_auto_login_already_happened', value: '1', url: site.href }]);
	await visitor.goto('/');
	assert.equal(await visitor.locator('#agent a[href^="tel:"]').getAttribute('href'), 'tel:+351000000018');
	assert.equal(await visitor.locator('footer a[href*="oh-tours"]').count(), 0, 'Visitor must be signed out.');
	assert.ok(await visitor.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
	await button(visitor, 'View gallery').click();
	const photo = viewer.locator('img');
	const exterior = await photo.getAttribute('src');
	await button(viewer, 'Next photo').click();
	await photo.evaluate(img => img.decode());
	assert.notEqual(await photo.getAttribute('src'), exterior);
	assert.match(await viewer.innerText(), /Living room/i);
	await visitor.keyboard.press('Escape');
	await button(visitor, 'Enlarge floor plan').click();
	await photo.evaluate(img => img.decode());
	assert.match(await photo.getAttribute('alt'), /floor plan/i);
	await button(viewer, 'Close viewer').click();

	async function openTour(type) {
		await visitor.goto('/');
		await button(visitor.locator('.summary'), 'Request a Tour').click();
		await booking.getByRole('radio', { name: type, exact: true }).check();
	}

	async function fillTour(time, email) {
		await booking.getByRole('radio', { name: time, exact: true }).check();
		await booking.getByLabel('Full name').fill('Alex Sample');
		await booking.getByLabel('Email').fill(email);
	}

	async function submit(status = 200) {
		const result = visitor.waitForResponse(response => response.url().endsWith('/admin-ajax.php'));
		await button(booking, 'Send request').click();
		const response = await result;
		assert.equal(response.status(), status, await response.text());
		if (status === 200) {
			await booking.getByText('Request received').waitFor();
			assert.match(await booking.innerText(), /pending confirmation/i);
		} else {
			await booking.getByRole('alert').filter({ hasText: /no longer available/i }).waitFor();
		}
	}

	await openTour('Open house');
	assert.match(await booking.locator('select').inputValue(), /^Saturday,/);
	await fillTour('11:00 AM', 'open@example.org');
	await submit();

	await agent.goto(inbox);
	const row = email => agent.getByRole('row').filter({ hasText: email });
	const open = row('open@example.org');
	await open.getByText('Pending').waitFor();
	assert.match(await open.innerText(), /18 Rua das Oliveiras/);
	assert.match(await open.innerText(), /11:00 AM/);
	await button(open, 'Confirm').click();
	await open.getByText('Confirmed').waitFor();
	console.log('PASS: gallery, floor plan, public request and agent confirmation.');

	await agent.goto(settings);
	await agent.fill('input[name=phone]', '351+000000018');
	await button(agent, 'Save changes').click();
	await agent.getByText(/Enter a valid agent phone number/).waitFor();
	await agent.goto(settings);
	assert.equal(await agent.inputValue('input[name=phone]'), '+351 000 000 018');
	const groupTimes = await agent.inputValue('textarea[name=open]');
	const privateTimes = await agent.inputValue('textarea[name=private]');
	await agent.fill('textarea[name=private]', privateTimes + '\n' + groupTimes.split('\n')[0]);
	await button(agent, 'Save changes').click();
	await agent.getByText(/cannot start at the same time/).waitFor();
	await agent.goto(settings);
	assert.equal(await agent.inputValue('textarea[name=private]'), privateTimes);
	await agent.fill('textarea[name=open]', '');
	await button(agent, 'Save changes').click();
	await agent.getByText(/Cancel the active requests/).waitFor();
	console.log('PASS: overlapping visits and removing a booked time are rejected.');

	await openTour('Private showing');
	await fillTour('10:30 AM', 'private@example.org');
	await submit();
	await openTour('Private showing');
	assert.equal(await booking.getByText('10:30 AM', { exact: true }).count(), 0);
	await agent.goto(inbox);
	const privateTour = row('private@example.org');
	await button(privateTour, 'Cancel').click();
	await privateTour.getByText('Cancelled').waitFor();
	console.log('PASS: private slot held and cancelled.');

	// Leave the newly released time selected while the agent marks the house sold.
	await openTour('Private showing');
	await fillTour('10:30 AM', 'stale@example.org');
	async function setStatus(status) {
		await agent.goto(settings);
		await agent.selectOption('select[name=status]', status);
		await button(agent, 'Save changes').click();
		await agent.getByText('Property settings saved.').waitFor();
		assert.equal(await agent.inputValue('select[name=status]'), status);
	}

	try {
		await setStatus('sold');
		await submit(409);
		await visitor.goto('/');
		await visitor.getByText(/This home has sold/).waitFor();
		assert.equal(await visitor.locator('[data-book], #booking').count(), 0);
		await agent.goto(inbox);
		assert.equal(await row('stale@example.org').count(), 0);
	} finally {
		await setStatus('available');
	}
	await openTour('Open house');
	const original = new URL(agent.url()).searchParams.get('listing_id');
	const gallery = await agent.inputValue('input[name=photos]');
	await button(agent, 'Duplicate as draft').click();
	await agent.getByText(/Draft created/).waitFor();
	assert.notEqual(new URL(agent.url()).searchParams.get('listing_id'), original);
	assert.equal(await agent.inputValue('input[name=photos]'), gallery);
	console.log('PASS: mobile gallery, floor plan, public requests, agent confirmation, private slot release, sold status, stale form and duplicate draft.');
} finally {
	await browser.close();
}
