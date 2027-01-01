(() => {
	'use strict';

	const { settings, ajax, nonce } = window.sundrop;
	let calendar = window.sundrop.calendar;
	const get = id => document.getElementById(id);
	const form = get('quote');
	const fields = form.elements;
	const day = fields.day;
	const time = fields.time;
	const schedule = get('booking');
	const formatTime = start => {
		const [hour, minute] = start.split(':').map(Number);
		return (hour % 12 || 12) + ':' + String(minute).padStart(2, '0') + (hour < 12 ? ' AM' : ' PM');
	};
	const duration = minutes => {
		const hours = Math.floor(minutes / 60);
		return hours + (hours === 1 ? ' hour' : ' hours') + (minutes % 60 ? ' 30 min' : '');
	};
	let price, minutes, saving = false;

	function renderPrice() {
		const type = fields.service.value;
		const service = settings.services[type];
		const moving = type === 'move-out';
		if (moving) fields.frequency.value = 'once';
		for (const radio of fields.frequency) radio.disabled = moving && radio.value !== 'once';
		get('once-note').hidden = !moving;
		document.querySelectorAll('[data-level]').forEach(task => {
			task.hidden = Number(task.dataset.level) > ['standard', 'deep', 'move-out'].indexOf(type);
		});

		price = 0;
		minutes = 0;
		const list = get('lines').querySelector('dl');
		list.replaceChildren();
		function item(title, amount, length) {
			const label = document.createElement('dt');
			const value = document.createElement('dd');
			label.textContent = title;
			value.textContent = (amount < 0 ? '−' : '') + '$' + Math.abs(amount);
			list.append(label, value);
			price += amount;
			minutes += length;
		}
		item(service.name + ' · 1 bed, 1 bath', service.price, service.minutes);
		const discount = settings.discounts[fields.frequency.value];
		if (discount) item('Recurring discount (' + discount + '%)', -Math.round(service.price * discount / 100), 0);
		for (const room of ['bedroom', 'bathroom']) {
			const input = fields[room + 's'];
			const added = Number(input.value) - 1;
			if (added) item('Additional ' + room + ' × ' + added, settings[room] * added, 30 * added);
			input.previousElementSibling.disabled = input.value === input.min;
			input.nextElementSibling.disabled = input.value === input.max;
		}
		const extras = form.querySelectorAll('.addons input:checked');
		for (const input of extras) {
			const extra = settings.extras[input.value];
			item(extra.name, extra.price, extra.minutes);
		}
		get('extra-count').textContent = extras.length ? '(' + extras.length + ')' : '';
		get('total').textContent = '$' + price;
		get('duration').textContent = duration(minutes);
		const frequency = form.querySelector('[name=frequency]:checked').dataset.label;
		get('selection').textContent = [service.name, frequency, fields.bedrooms.value + ' bed, ' + fields.bathrooms.value + ' bath',
			...[...extras].map(input => settings.extras[input.value].name), duration(minutes), '$' + price + ' per visit'].join(' · ');
		get('terms').textContent = fields.frequency.value === 'once'
			? 'We’ll hold this time for our team to confirm. No payment is due today.'
			: 'This holds the first visit only. Our team will confirm this time and arrange future visits with you.';
		if (!schedule.hidden) renderDays();
	}

	function openings(date) {
		const slots = calendar[date]?.slots || {};
		return Object.keys(slots).filter(start => slots[start] >= minutes);
	}

	function renderTimes(previous = '') {
		const slots = openings(day.value);
		time.replaceChildren(new Option('Choose a start time', ''));
		for (const start of slots) time.add(new Option(formatTime(start), start));
		if (slots.includes(previous)) time.value = previous;
		time.disabled = !slots.length;
		get('request').disabled = saving || !slots.length;
		get('openings').textContent = slots.length ? '' : 'No openings for this visit in the next two weeks. Try fewer extras or check back later.';
		get('retry').hidden = !!slots.length;
	}

	function renderDays() {
		const previous = day.value;
		day.replaceChildren();
		for (const [date, info] of Object.entries(calendar)) {
			const available = openings(date).length > 0;
			const option = new Option(info.label + (available ? '' : ' · Full'), date);
			option.disabled = !available;
			day.add(option);
		}
		day.disabled = !day.querySelector('option:enabled');
		if (openings(previous).length) day.value = previous;
		renderTimes(day.value === previous ? time.value : '');
	}

	async function send(action, body = new FormData()) {
		body.set('action', action);
		body.set('nonce', nonce);
		const response = await fetch(ajax, { method: 'POST', body });
		const result = await response.json();
		if (!result.success) throw result.data;
		return result.data;
	}

	async function refresh() {
		get('retry').hidden = true;
		get('openings').textContent = 'Checking availability…';
		try {
			calendar = await send('sd_availability');
			renderDays();
		} catch {
			get('openings').textContent = 'We couldn’t refresh the calendar. Try again before booking.';
			get('retry').hidden = false;
		}
	}

	function showSchedule() {
		if (saving) return;
		get('receipt').hidden = true;
		get('choose').setAttribute('aria-expanded', 'true');
		schedule.hidden = false;
		get('fields').disabled = false;
		renderDays();
		get('schedule').focus({ preventScroll: true });
		schedule.scrollIntoView();
		refresh();
	}

	const menu = get('menu');
	function setMenu(open) {
		menu.setAttribute('aria-expanded', String(open));
		get('nav').classList.toggle('open', open);
	}
	menu.onclick = () => setMenu(menu.getAttribute('aria-expanded') === 'false');
	get('nav').onclick = () => setMenu(false);
	document.addEventListener('keydown', event => {
		if (event.key === 'Escape' && get('nav').classList.contains('open')) {
			setMenu(false);
			menu.focus();
		}
	});

	form.addEventListener('change', event => {
		if (event.target.closest('.calculator')) renderPrice();
		if (event.target === day) renderTimes();
	});
	for (const button of form.querySelectorAll('[data-adjust]')) {
		button.onclick = () => {
			const input = fields[button.dataset.adjust];
			input.value = Number(input.value) + Number(button.dataset.step);
			renderPrice();
		};
	}
	for (const spot of form.querySelectorAll('.spot')) {
		spot.onclick = () => {
			const open = spot.getAttribute('aria-expanded') === 'false';
			for (const button of form.querySelectorAll('.spot')) {
				const active = open && spot === button;
				button.setAttribute('aria-expanded', String(active));
				get(button.getAttribute('aria-controls')).hidden = !active;
			}
			get('hint').hidden = open;
		};
	}
	for (const button of document.querySelectorAll('[data-service]')) {
		button.onclick = () => {
			if (saving) return;
			fields.service.value = button.dataset.service;
			renderPrice();
			form.querySelector('[name=service]:checked').focus({ preventScroll: true });
			get('estimate').scrollIntoView();
		};
	}
	get('details').onclick = () => {
		get('lines').hidden = !get('lines').hidden;
		get('details').setAttribute('aria-expanded', String(!get('lines').hidden));
		if (!get('lines').hidden) get('lines').scrollIntoView({ block: 'nearest' });
	};
	get('choose').onclick = showSchedule;
	get('book').onclick = () => {
		setMenu(false);
		showSchedule();
	};
	get('retry').onclick = refresh;

	form.onsubmit = async event => {
		event.preventDefault();
		if (saving || schedule.hidden || !time.value) return;
		const body = new FormData(form);
		body.set('price', price);
		body.set('minutes', minutes);
		const visit = calendar[day.value].label + ' at ' + formatTime(time.value);
		get('error').textContent = '';
		saving = true;
		get('fields').disabled = true;
		const submitLabel = [...get('request').childNodes];
		get('request').textContent = 'Reserving…';
		get('estimate').inert = true;
		try {
			const data = await send('sd_book', body);
			get('confirmation').textContent = visit + ' · Austin time · ' + duration(data.minutes) + ' · $' + data.price;
			get('record').textContent = 'Request ' + data.reference;
			schedule.hidden = true;
			for (const name of ['name', 'address', 'email', 'zip', 'time']) fields.namedItem(name).value = '';
			get('choose').setAttribute('aria-expanded', 'false');
			get('receipt').hidden = false;
			get('held').focus({ preventScroll: true });
			get('receipt').scrollIntoView();
		} catch (error) {
			get('error').textContent = error?.code && error.message ? error.message : 'We couldn’t verify your booking. Check your connection and refresh availability.';
			if (error?.code === 'slot') {
				time.value = '';
				await refresh();
			}
			get('retry').hidden = false;
		} finally {
			saving = false;
			get('estimate').inert = false;
			get('fields').disabled = schedule.hidden;
			get('request').disabled = time.disabled;
			get('request').replaceChildren(...submitLabel);
		}
	};
	renderPrice();
})();
