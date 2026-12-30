'use strict';

const get = id => document.getElementById(id);
const events = {
	europe: { name: 'WordCamp Europe 2027', city: 'Málaga', date: '2027-05-27', end: '2027-05-29' },
	asia: { name: 'WordCamp Asia 2027', city: 'Penang', date: '2027-04-09', end: '2027-04-11' },
};
const colors = {
	europe: ['#102559', '#ffcf3f', '#2153bb', '#52cebe', '#fff6e6'],
	asia: ['#142e40', '#ffbc23', '#00746b', '#fc633e', '#ffefd4'],
	custom: ['#211a3a', '#b9ed62', '#6344c5', '#fc9373', '#fff8e9'],
};
const format = new Intl.DateTimeFormat('en-GB', {
	day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC',
});
const pick = get('pick');
const dialog = get('event-form');
const form = dialog.querySelector('form');
const fields = form.elements;
const canvas = get('avatar');
const ctx = canvas.getContext('2d');
const backdrop = document.createElement('canvas');
backdrop.width = backdrop.height = 1080;
const art = backdrop.getContext('2d');
const zoom = get('zoom');
const horizontal = get('horizontal');
const vertical = get('vertical');
let ink, pop, base, bright, cream;
let eventId, portrait, artwork, drag;
let noticeTimer, noticeOwner;
const pending = new Set();
const storageKey = 'avatar-maker:' + location.pathname;

function clearNotice() {
	clearTimeout(noticeTimer);
	noticeOwner = null;
	get('status').textContent = '';
}

function announce(message, owner = null) {
	clearTimeout(noticeTimer);
	noticeOwner = owner;
	get('status').textContent = message;
	noticeTimer = setTimeout(clearNotice, 6000);
}

function showEvent(id) {
	eventId = id;
	const current = events[id];
	pick.value = id;
	[ink, pop, base, bright, cream] = colors[id];
	get('edit-event').hidden = id !== 'custom';
	get('when').textContent = current.city + ' · ' + format.formatRange(new Date(current.date), new Date(current.end));
	if (events.custom) pick.querySelector('[value="custom"]').textContent = events.custom.name;
	// Keep the event selection in this tab. The images only live in memory.
	try {
		sessionStorage.setItem(storageKey, JSON.stringify({ id, custom: events.custom }));
	} catch { /* Storage is optional in embedded Playgrounds. */ }
	renderBackground();
	render();
}

function validDate(value) {
	return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
		&& value >= '1901-01-01' && value <= '2099-12-31'
		&& Number.isFinite(Date.parse(value)) && new Date(value).toISOString().slice(0, 10) === value;
}

function validEvent(item) {
	return item && typeof item.name === 'string' && item.name.trim() && item.name.length <= 70
		&& typeof item.city === 'string' && item.city.trim() && item.city.length <= 50
		&& validDate(item.date) && validDate(item.end) && item.end >= item.date;
}

function restoreEvent() {
	try {
		const saved = JSON.parse(sessionStorage.getItem(storageKey));
		if (validEvent(saved?.custom)) events.custom = saved.custom;
		if (typeof saved?.id === 'string' && Object.hasOwn(events, saved.id)) return saved.id;
	} catch { /* Start with the sample when storage is unavailable or invalid. */ }
	return 'europe';
}

function editEvent() {
	const custom = events.custom;
	fields.title.value = custom?.name || '';
	fields.city.value = custom?.city || '';
	fields.start.value = custom?.date || '';
	fields.end.value = custom && custom.end !== custom.date ? custom.end : '';
	fields.end.min = fields.start.value;
	get('event-hint').textContent = 'The event name will appear on your avatar.';
	dialog.showModal();
}

pick.onchange = () => {
	if (pick.value === 'custom' && !events.custom) {
		pick.value = eventId;
		editEvent();
		return;
	}
	showEvent(pick.value);
	if (artwork) announce('Your background is still in use. Choose “Use demo art” to see the event pattern.');
};
get('edit-event').onclick = editEvent;
fields.start.oninput = () => { fields.end.min = fields.start.value; };
get('cancel').onclick = () => dialog.close();
form.onsubmit = e => {
	e.preventDefault();
	const item = {
		name: fields.title.value.trim(), city: fields.city.value.trim(),
		date: fields.start.value, end: fields.end.value || fields.start.value,
	};
	if (!validEvent(item)) {
		get('event-hint').textContent = 'Enter a name, a city and a valid date range.';
		return;
	}
	events.custom = item;
	dialog.close();
	showEvent('custom');
};

function disk(context, x, y, radius, color) {
	context.fillStyle = color;
	context.beginPath();
	context.arc(x, y, radius, 0, Math.PI * 2);
	context.fill();
}

// Penang's floral tiles and Málaga's sunlit arches are original demo patterns.
function tile(row, column) {
	art.save();
	art.translate(90 + 180 * column, 90 + 180 * row);
	const alternate = (row + column) % 2;
	art.fillStyle = alternate ? base : ink;
	art.fillRect(-90, -90, 180, 180);
	if (eventId === 'asia') {
		art.rotate(alternate ? Math.PI / 4 : 0);
		art.fillStyle = alternate ? pop : bright;
		for (let i = 0; i < 4; i++) {
			art.rotate(Math.PI / 2);
			art.beginPath();
			art.ellipse(0, -40, 30, 48, 0, 0, 2 * Math.PI);
			art.fill();
		}
		disk(art, 0, 0, 27, cream);
		disk(art, 0, 0, 13, ink);
	} else if (eventId === 'europe') {
		art.rotate(alternate ? Math.PI : 0);
		disk(art, 0, 0, 90, alternate ? cream : bright);
		art.fillRect(-90, 0, 180, 90);
		disk(art, 0, 0, 60, base);
		art.fillRect(-60, 0, 120, 90);
		disk(art, 0, 12, 35, pop);
	} else {
		disk(art, 0, 0, 78, alternate ? pop : bright);
		art.rotate(alternate ? Math.PI / 4 : -Math.PI / 4);
		art.fillStyle = cream;
		art.fillRect(-12, -65, 24, 130);
		art.fillRect(-65, -12, 130, 24);
	}
	art.restore();
}

function renderBackground() {
	if (artwork) {
		art.clearRect(0, 0, 1080, 1080);
		const side = Math.min(artwork.width, artwork.height);
		art.drawImage(artwork, (artwork.width - side) / 2, (artwork.height - side) / 2, side, side, 0, 0, 1080, 1080);
	} else {
		for (let i = 0; i < 36; i++) tile(Math.floor(i / 6), i % 6);
	}
	thumbnail('artwork', backdrop);
}

function pill(x, y, width, height, color) {
	ctx.fillStyle = color;
	ctx.beginPath();
	ctx.roundRect(x, y, width, height, height / 2);
	ctx.fill();
}

function drawName() {
	// Keep complex scripts intact on a straight label.
	const name = events[eventId].name;
	ctx.textAlign = 'center';
	ctx.textBaseline = 'middle';
	if (name.length > 30 || /[^\u0020-\u00ff]/.test(name)) {
		pill(196, 86, 688, 124, ink);
		ctx.fillStyle = cream;
		ctx.font = 'bold 55px sans-serif';
		const breaks = Array.from(name.matchAll(/\s+/gu), match => match.index);
		if (breaks.length && ctx.measureText(name).width > 800) {
			const midpoint = name.length / 2;
			const split = breaks.reduce((a, b) => Math.abs(a - midpoint) < Math.abs(b - midpoint) ? a : b);
			ctx.font = 'bold 46px sans-serif';
			ctx.fillText(name.slice(0, split), 540, 126, 570);
			ctx.fillText(name.slice(split).trim(), 540, 176, 584);
		} else ctx.fillText(name, 540, 152, 590);
		return;
	}
	const letters = Array.from(name.toUpperCase());
	ctx.font = '900 64px sans-serif';
	const length = letters.reduce((sum, ch) => sum + ctx.measureText(ch).width + 2, 0);
	const size = Math.min(64, 64 * 966 / length);
	ctx.font = '900 ' + size + 'px sans-serif';
	const angles = letters.map(ch => (ctx.measureText(ch).width + 2) / 426);
	const half = angles.reduce((sum, angle) => sum + angle, 0) / 2;
	ctx.save();
	ctx.translate(540, 540);
	ctx.lineWidth = 115;
	ctx.lineCap = 'round';
	ctx.strokeStyle = ink;
	ctx.beginPath();
	ctx.arc(0, 0, 426, -Math.PI / 2 - half, -Math.PI / 2 + half);
	ctx.stroke();
	ctx.fillStyle = cream;
	ctx.rotate(-half);
	letters.forEach((letter, i) => {
		ctx.rotate(angles[i] / 2);
		ctx.fillText(letter, 0, -423);
		ctx.rotate(angles[i] / 2);
	});
	ctx.restore();
}

function render() {
	const role = document.querySelector('[name="role"]:checked').value;
	ctx.fillStyle = base;
	ctx.fillRect(0, 0, 1080, 1080);
	ctx.drawImage(backdrop, 0, 0);
	disk(ctx, 540, 540, 371, cream);
	disk(ctx, 540, 540, 354, ink);
	if (portrait) {
		const scale = 700 / Math.min(portrait.width, portrait.height) * zoom.value / 100;
		const width = portrait.width * scale;
		const height = portrait.height * scale;
		horizontal.disabled = width < 701;
		vertical.disabled = height < 701;
		canvas.classList.toggle('movable', !horizontal.disabled || !vertical.disabled);
		const x = 540 - width / 2 + (width - 700) * horizontal.value / 200;
		const y = 540 - height / 2 + (height - 700) * vertical.value / 200;
		ctx.save();
		ctx.beginPath();
		ctx.arc(540, 540, 350, 0, Math.PI * 2);
		ctx.clip();
		ctx.drawImage(portrait, x, y, width, height);
		ctx.restore();
	}
	get('zoom-value').textContent = zoom.value + '%';
	zoom.setAttribute('aria-valuetext', zoom.value + '%');
	drawName();
	pill(188, 779, 704, 164, ink);
	pill(199, 790, 682, 142, pop);
	ctx.fillStyle = ink;
	ctx.font = '104px Anton, sans-serif';
	const text = role.toUpperCase();
	const metrics = ctx.measureText(text);
	ctx.fillText(text, 540, 861 + (metrics.actualBoundingBoxAscent - metrics.actualBoundingBoxDescent) / 2, 598);
	canvas.setAttribute('aria-label', events[eventId].name + ' · ' + role + ' avatar');
	get('avatar-download').disabled = !portrait || pending.size > 0 || !typeReady;
	get('backdrop-download').disabled = pending.has('artwork');
}

function thumbnail(id, picture) {
	const preview = get(id + '-thumb');
	const context = preview.getContext('2d');
	const side = Math.min(picture.width, picture.height);
	context.clearRect(0, 0, preview.width, preview.height);
	context.drawImage(picture, (picture.width - side) / 2, (picture.height - side) / 2,
		side, side, 0, 0, preview.width, preview.height);
}

function setPicture(id, picture) {
	if (id === 'portrait') {
		portrait = picture;
		thumbnail(id, picture);
		horizontal.value = vertical.value = 0;
		zoom.value = 100;
	} else {
		artwork = picture;
		renderBackground();
	}
}

// The exported role uses the same display face as the controls.
let typeReady = false;
showEvent(restoreEvent());
document.fonts.load('104px Anton').catch(() => {
	announce('The display font could not load. The avatar will use a system font.');
}).finally(() => {
	typeReady = true;
	render();
});

for (const id of ['portrait', 'artwork']) {
	const input = get(id);
	const reset = get('reset-' + id);
	const label = get(id + '-label');
	const emptyLabel = label.textContent;
	const changeLabel = id === 'portrait' ? 'Change photo' : 'Change background';
	let version = 0;
	async function changePicture(file) {
		const request = ++version;
		pending.add(id);
		get('avatar-download').disabled = true;
		if (id === 'artwork') get('backdrop-download').disabled = true;
		label.textContent = 'Opening image…';
		let url;
		try {
			if (file && (!/^image\/(png|jpeg|webp)$/.test(file.type) || file.size > 12 * 1024 * 1024)) {
				throw new Error();
			}
			let image;
			if (file || id === 'portrait') {
				image = new Image();
				if (file) url = URL.createObjectURL(file);
				image.src = url || 'speaker.webp';
				await image.decode();
				if (image.width * image.height > 50000000) throw new Error();
			}
			if (version !== request) return;
			setPicture(id, image);
			if (noticeOwner === id) clearNotice();
			reset.hidden = !file;
		} catch {
			if (version !== request) return;
			input.value = '';
			const target = id === 'portrait' ? 'photo' : 'background';
			announce(`Could not open that ${target}. Try a PNG, JPEG or WebP up to 12 MB and 50 megapixels.`, id);
		} finally {
			if (url) URL.revokeObjectURL(url);
			if (version === request) {
				pending.delete(id);
				label.textContent = reset.hidden ? emptyLabel : changeLabel;
				render();
			}
		}
	}
	input.onchange = () => {
		if (input.files[0]) changePicture(input.files[0]);
	};
	reset.onclick = () => {
		input.value = '';
		input.focus();
		changePicture();
	};
	if (id === 'portrait') changePicture();
}

for (const input of document.querySelectorAll('input[type=range], input[type=radio]')) input.oninput = render;
get('round').onchange = e => canvas.classList.toggle('round', e.target.checked);
canvas.onpointerdown = e => {
	if (!portrait || !e.isPrimary || e.button !== 0 || !canvas.classList.contains('movable')) return;
	canvas.setPointerCapture(e.pointerId);
	drag = { x: e.clientX, y: e.clientY, left: +horizontal.value, top: +vertical.value };
};
canvas.onpointermove = e => {
	if (!drag || !canvas.hasPointerCapture(e.pointerId)) return;
	const ratio = 1080 / canvas.clientWidth;
	const scale = 700 / Math.min(portrait.width, portrait.height) * zoom.value / 100;
	if (!horizontal.disabled) horizontal.value = drag.left + (e.clientX - drag.x) * ratio * 200 / (portrait.width * scale - 700);
	if (!vertical.disabled) vertical.value = drag.top + (e.clientY - drag.y) * ratio * 200 / (portrait.height * scale - 700);
	render();
};
canvas.onlostpointercapture = () => { drag = null; };

function exportPng(source, suffix) {
	const filename = eventId + '-' + suffix + '.png';
	source.toBlob(blob => {
		if (!blob) {
			announce('Could not export the image. Please try again.');
			return;
		}
		const link = document.createElement('a');
		link.href = URL.createObjectURL(blob);
		link.download = filename;
		document.body.append(link);
		link.click();
		link.remove();
		setTimeout(() => URL.revokeObjectURL(link.href), 30000);
	}, 'image/png');
}

get('avatar-download').onclick = () => exportPng(canvas, document.querySelector('[name="role"]:checked').value.toLowerCase());
get('backdrop-download').onclick = () => exportPng(backdrop, 'background');
