// Use a fresh, disposable local Playground. This test creates bookings, a review and a message.
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { chromium } from 'playwright';

const site = new URL(process.argv[2] || 'http://127.0.0.1:9400');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(site.hostname), 'Use a local Playground.');
const browser = await chromium.launch(existsSync(chromium.executablePath()) ? {} : { channel: 'chrome' });
try {
	const owner = await browser.newPage({ baseURL: site.href });
	const guest = await browser.newPage({ baseURL: site.href, viewport: { width: 390, height: 844 } });
	const admin = slug => owner.goto('/wp-admin/admin.php?page=pt-' + slug);
	const row = email => owner.getByRole('row').filter({ hasText: email });
	const button = (entry, name) => entry.getByRole('button', { name, exact: true });
	const status = (entry, label) => entry.getByText(label, { exact: true }).waitFor();
	async function change(entry, action, result) {
		await button(entry, action).click();
		await status(entry, result);
	}

	// Let the CLI sign in the trainer first, then opt out in a separate guest context.
	await owner.route('https://*.gravatar.com/**', route => route.abort());
	await admin('bookings');
	if (await owner.locator('#user_login').count()) {
		await owner.fill('#user_login', 'admin');
		await owner.fill('#user_pass', 'password');
		await owner.click('#wp-submit');
		await admin('bookings');
	}
	await owner.locator('.wrap h1').filter({ hasText: 'Bookings' }).waitFor();
	await guest.context().addCookies([{ name: 'playground_auto_login_already_happened', value: '1', url: site.href }]);
	await guest.goto('/');
	assert.ok(!(await guest.context().cookies()).some(cookie => cookie.name.startsWith('wordpress_logged_in_')));
	assert.ok(await guest.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
	const { ajax, nonce, sessions, types } = await guest.evaluate(() => window.training);
	assert.equal(new URL(ajax, site).origin, site.origin);
	const strength = sessions.find(item => item.type === 'strength');
	const solo = sessions.find(item => item.type === 'private');
	assert.equal(strength.remaining, 1, 'Run this test against a fresh Playground.');
	assert.equal(solo.capacity, 1);
	const first = { name: 'Jamie Sample', email: 'jamie@example.org' };
	const second = { name: 'Robin Sample', email: 'robin@example.org' };

	async function result(response, expected) {
		const text = await response.text();
		assert.equal(response.status(), expected, text.slice(0, 400));
		const payload = JSON.parse(text);
		assert.equal(payload.success, expected === 200, text.slice(0, 400));
		return payload.data;
	}
	async function post(action, fields = {}, expected = 200) {
		if (action === 'pt_book') {
			const item = sessions.find(s => s.id === fields.session_id);
			fields = { type: item.type, start: item.start, minutes: item.minutes, price: types[item.type].price, ...fields };
		}
		return result(await guest.request.post(ajax, { form: { action, nonce, ...fields } }), expected);
	}
	async function submit(form, action) {
		const response = guest.waitForResponse(item =>
			item.url().includes('admin-ajax.php') && item.request().postData()?.includes(action)
		);
		await form.locator('button[type=submit]').click();
		return result(await response, 200);
	}
	async function checkSpots(session, expected) {
		const available = await post('pt_availability');
		assert.equal(available.find(item => item.id === session.id).remaining, expected);
		for (const person of [first, second]) {
			assert.ok(!JSON.stringify(available).includes(person.email));
			assert.ok(!JSON.stringify(available).includes(person.name));
		}
	}

	await guest.locator('#gallery [data-join="strength"]').first().click();
	const booking = guest.locator('#booking-form');
	await guest.locator('#booking').waitFor();
	await booking.locator('[name=name]').fill(first.name);
	await booking.locator('[name=email]').fill(first.email);
	const held = await submit(booking, 'pt_book');
	assert.equal(held.status, 'pending');
	await guest.locator('#booking-result').waitFor();
	assert.equal(held.sessions.find(item => item.id === strength.id).remaining, 0);

	// A second student submits from a tab which still shows one spot.
	const stale = await post('pt_book', { ...second, session_id: strength.id });
	assert.equal(stale.status, 'waitlisted');
	await post('pt_book', { ...first, session_id: strength.id, email: first.email.toUpperCase() }, 409);
	await checkSpots(strength, 0);
	await admin('bookings');
	const jamie = row(first.email);
	const robin = row(second.email);
	await status(jamie, 'Pending');
	await status(robin, 'Waitlisted');
	assert.match(await jamie.innerText(), /Strength Basics/);
	await change(jamie, 'Confirm', 'Confirmed');
	assert.ok(await button(robin, 'Confirm').isDisabled());
	// A stale admin form cannot promote the waitlisted student while the class is full.
	const promotion = await robin.locator('form').evaluate(form => Object.fromEntries(new FormData(form)));
	const full = await owner.request.post('/wp-admin/admin-post.php', { form: { ...promotion, status: 'confirmed' } });
	assert.equal(full.status(), 409);
	await change(jamie, 'Cancel', 'Cancelled');
	await checkSpots(strength, 1);
	await change(robin, 'Confirm', 'Confirmed');
	await checkSpots(strength, 0);

	await post('pt_book', { ...first, session_id: solo.id, minutes: 15 }, 409);
	await post('pt_book', { ...first, session_id: solo.id, price: 1 }, 409);
	assert.equal((await post('pt_book', { ...first, session_id: solo.id })).status, 'pending');
	await checkSpots(solo, 0);
	await post('pt_book', { ...second, session_id: solo.id }, 409);
	await post('pt_book', { ...second, session_id: solo.id, waitlist: '1' }, 409);

	await admin('profile');
	const profile = await owner.locator('form:has([name=phone])').evaluate(form => Object.fromEntries(new FormData(form)));
	const savePhone = phone => owner.request.post('/wp-admin/admin-post.php', {
		form: { ...profile, phone }, maxRedirects: 0,
	});
	assert.equal((await savePhone('512+5550146')).status(), 400);
	await guest.reload();
	const call = guest.locator('#contact a[href^="tel:"]');
	assert.equal(await call.getAttribute('href'), 'tel:5125550146');
	try {
		assert.equal((await savePhone('+1 (512) 555-0146')).status(), 302);
		await guest.reload();
		assert.equal(await call.getAttribute('href'), 'tel:+15125550146');
	} finally {
		assert.equal((await savePhone(profile.phone)).status(), 302);
	}
	const contact = guest.locator('#contact-form');
	const message = 'Could I bring my own resistance bands on Thursday?';
	await contact.locator('[name=name]').fill(first.name);
	await contact.locator('[name=email]').fill(first.email);
	await contact.locator('[name=message]').fill(message);
	const saved = await submit(contact, 'pt_message');
	await guest.locator('.response').filter({ hasText: saved.message }).waitFor();
	await admin('messages');
	assert.ok((await row(first.email).innerText()).includes(message));
	await change(row(first.email), 'Mark as read', 'Read');

	await guest.locator('#write-review').click();
	const review = guest.locator('#review-form');
	const past = await review.locator('select[name=session_id] option').evaluateAll(options =>
		options.find(option => Number(option.value) > 0)?.value
	);
	assert.ok(past, 'The sample schedule should contain completed sessions.');
	const comment = 'I can finally keep a steady pace through the last round.';
	const details = { ...second, rating: '4', comment, session_id: past, consent: '1' };
	await post('pt_review', { ...details, session_id: strength.id }, 400);
	await post('pt_review', { ...details, consent: '0' }, 400);
	await review.locator('[name=name]').fill(second.name);
	await review.locator('[name=email]').fill(second.email);
	await review.locator('select[name=session_id]').selectOption(past);
	await review.locator('select[name=rating]').selectOption('4');
	await review.locator('[name=comment]').fill(comment);
	await review.locator('[name=consent]').check();
	const submitted = await submit(review, 'pt_review');
	await guest.locator('.response').filter({ hasText: submitted.message }).waitFor();
	await guest.reload();
	assert.ok(!(await guest.content()).includes(comment));
	await admin('reviews');
	await status(robin, 'Pending');
	assert.match(await robin.innerText(), /4\/5/);
	await change(robin, 'Approve', 'Approved');
	await guest.reload();
	await guest.locator('#reviews').getByText(comment, { exact: false }).waitFor();
	const html = await guest.content();
	for (const privateText of [first.email, second.email, message]) assert.ok(!html.includes(privateText));

	// Create a new slot as the trainer and send two requests for its only seat together.
	await admin('sessions');
	const input = name => owner.locator('#pt-session [name=' + name + ']');
	await input('time').fill('10:05');
	await input('minutes').fill('35');
	await input('capacity').fill('1');
	await button(owner, 'Add session').click();
	await owner.getByRole('row').filter({ hasText: '10:05 AM' }).first().waitFor();
	const extra = (await post('pt_availability')).find(item => item.start.endsWith('10:05'));
	assert.equal(extra.minutes, 35);
	assert.equal(extra.remaining, 1);
	sessions.push(extra);
	const pair = await Promise.all([first, second].map(person => post('pt_book', { ...person, session_id: extra.id })));
	assert.deepEqual(pair.map(item => item.status).sort(), ['pending', 'waitlisted']);
	await checkSpots(extra, 0);

	// Match the gallery screenshot workflow's desktop viewport and page zoom.
	await guest.setViewportSize({ width: 1920, height: 1080 });
	const headline = await guest.locator('h1').evaluate(async node => {
		document.body.style.zoom = '150%';
		await document.fonts.ready;
		const range = document.createRange();
		range.selectNodeContents(node);
		const photo = document.querySelector('.portrait').getBoundingClientRect();
		return {
			lines: Math.round(node.offsetHeight / parseFloat(getComputedStyle(node).lineHeight)),
			overlapsPhoto: [...range.getClientRects()].some(rect => rect.right > photo.left),
		};
	});
	assert.deepEqual(headline, { lines: 2, overlapsPhoto: false });
	console.log('PASS: gallery zoom, gallery booking, last spot, waitlist, simultaneous requests, duplicates, cancellation, changed terms, private capacity, phone links, message privacy and review moderation.');
} finally {
	await browser.close();
}
