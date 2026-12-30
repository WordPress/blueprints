'use strict';

(() => {
	const starters = {
		asia: [
			['A Penang meetup host', 'Which topic sparked the best conversation at a recent local meetup?'],
			['A Polyglots contributor', 'How did you decide which words to translate and which to keep in English?'],
			['A Campus Connect volunteer', 'What helped students make their first WordPress site?'],
			['A first-time speaker', 'What made you decide to share your story at WordCamp Asia?'],
		],
		europe: [
			['A Málaga meetup organizer', 'How do you welcome someone who comes to their first meetup alone?'],
			['An accessibility tester', 'Which keyboard test would you recommend I try on my site today?'],
			['A WordPress.tv contributor', 'What makes a talk easier to caption in another language?'],
			['A block theme designer', 'Which detail from Málaga would you turn into a block pattern?'],
		],
		custom: [
			['A local meetup host', 'How do you find new speakers in your community?'],
			['A first-time attendee', 'What would you love to learn or try today?'],
			['A documentation contributor', 'Which guide could use an example from a real project?'],
			['A plugin author', 'What surprised you about the way people use your plugin?'],
		],
	};
	const icons = {
		europe: ['chat', 'access', 'play', 'blocks'],
		asia: ['chat', 'globe', 'book', 'mic'],
		custom: ['chat', 'globe', 'book', 'blocks'],
	};
	const examples = [
		{ id: 'europe', name: 'WordCamp Europe 2027', city: 'Málaga', date: '2027-05-27', end: '2027-05-29' },
		{ id: 'asia', name: 'WordCamp Asia 2027', city: 'Penang', date: '2027-04-09', end: '2027-04-11' },
	];
	const $ = id => document.getElementById(id);
	const get = id => $('meet-' + id);
	const slug = 'people-to-meet-at-wordcamps';
	const prefix = 'community-tools/v1/' + location.pathname + '/' + slug + '/';
	const memory = new Map();
	const maxPeople = 300;
	const dateFormat = new Intl.DateTimeFormat('en-GB', {
		day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC',
	});
	const filters = {
		'All': () => true,
		'To meet': p => !p.met,
		'Met': p => p.met,
		'Follow up': p => p.next.trim() && !p.done,
	};
	const pick = $('pick');
	const name = get('name');
	const dialog = get('edit');
	const edit = dialog.querySelector('form');
	const modal = $('event-form');
	const form = modal.querySelector('form');
	const fields = form.elements;
	let current, people, filter, editing, removed, notice;

	function announce(message) {
		clearTimeout(notice);
		$('status').textContent = message;
		notice = setTimeout(() => { $('status').textContent = ''; }, 4500);
	}

	function read(key) {
		if (memory.has(key)) return memory.get(key);
		try {
			return JSON.parse(sessionStorage.getItem(prefix + key));
		} catch {
			return null;
		}
	}

	function put(key, value) {
		memory.set(key, value);
		try {
			sessionStorage.setItem(prefix + key, JSON.stringify(value));
		} catch {
			$('storage-warning').hidden = false;
		}
	}

	function validDate(value) {
		return typeof value === 'string' && /^\d{4}-\d\d-\d\d$/.test(value) &&
			value >= '1901-01-01' && value <= '2099-12-31' && Number.isFinite(Date.parse(value)) &&
			new Date(value).toISOString().slice(0, 10) === value;
	}

	function customEvent(value) {
		if (!value || value.id !== 'custom') return null;
		const { name, city, date, end } = value;
		if (typeof name !== 'string' || name.length > 70 || !name.trim() ||
			typeof city !== 'string' || city.length > 50 || !city.trim() ||
			!validDate(date) || !validDate(end) || date > end) return null;
		return {id: 'custom', name, city, date, end};
	}

	function readPeople(data) {
		if (!Array.isArray(data?.people) || data.people.length > maxPeople) return null;
		const list = [];
		for (const person of data.people) {
			if (!person) return null;
			const { name, topic, note, next, met, done } = person;
			if (typeof name !== 'string' || !name.trim() || name.length > 100 ||
				typeof topic !== 'string' || topic.length > 240 ||
				typeof note !== 'string' || note.length > 2000 ||
				typeof next !== 'string' || next.length > 240 ||
				typeof met !== 'boolean' || typeof done !== 'boolean') return null;
			list.push({ name, topic, note, next, met, done });
		}
		return list;
	}

	function openEvent(id, replacement) {
		const custom = customEvent(read('custom'));
		const choices = custom ? [...examples, custom] : examples;
		current = choices.find(e => e.id === id) || examples[0];
		put('selected', current.id);
		pick.replaceChildren(...choices.map(e => new Option(e.name, e.id)));
		if (!custom) pick.add(new Option('My own event…', 'custom'));
		pick.value = current.id;
		$('edit-event').hidden = current.id !== 'custom';
		$('when').textContent = current.city + ' · ' + dateFormat.formatRange(new Date(current.date), new Date(current.end));
		const key = 'data/' + current.id;
		if (replacement !== undefined) put(key, {people: replacement});
		people = replacement ?? readPeople(read(key)) ?? [];
		filter = 'All';
		removed = null;
		name.value = '';
		$('status').textContent = '';
		render();
	}

	function entry(p, index) {
		const row = $('person').content.firstElementChild.cloneNode(true);
		const check = row.querySelector('input');
		check.dataset.met = index;
		check.checked = p.met;
		row.querySelector('.name').textContent = p.name;
		const button = row.querySelector('button');
		button.dataset.edit = index;
		button.setAttribute('aria-label', 'Edit ' + p.name);
		row.querySelector('.topic').textContent = p.topic;
		row.querySelector('.private').hidden = !p.note;
		const next = row.querySelector('.next');
		next.hidden = !p.next;
		if (p.next) {
			next.querySelector('span').textContent = 'Next · ' + p.next;
			const done = next.querySelector('input');
			done.dataset.done = index;
			done.checked = p.done;
		}
		return row;
	}

	function suggestion([role, question], index) {
		const article = $('idea').content.firstElementChild.cloneNode(true);
		article.querySelector('use').setAttribute('href', '#' + icons[current.id][index]);
		article.querySelector('h3').textContent = role;
		article.querySelector('p').textContent = '“' + question + '”';
		const button = article.querySelector('button');
		button.hidden = people.some(p => p.name === role && p.topic === question);
		article.querySelector('.added').hidden = !button.hidden;
		button.dataset.add = index;
		button.setAttribute('aria-label', 'Add ' + role + ' to list');
		return article;
	}

	function render() {
		const count = people.filter(filters.Met).length;
		get('count').textContent = count + ' of ' + people.length + ' met';
		get('progress').max = people.length || 1;
		get('progress').value = count;
		get('undo').hidden = !removed;
		for (const button of get('filters').children) {
			const key = button.dataset.filter;
			button.setAttribute('aria-pressed', String(key === filter));
			button.querySelector('span').textContent = people.filter(filters[key]).length;
		}
		const rows = document.createDocumentFragment();
		people.forEach((p, index) => {
			if (filters[filter](p)) rows.append(entry(p, index));
		});
		get('rows').replaceChildren(rows);
		get('empty').hidden = !!people.length;
		document.querySelector('.jump').hidden = !people.length;
		$('no-results').hidden = !people.length || !!get('rows').childElementCount;
		$('no-results').textContent = filter === 'Follow up'
			? 'No pending follow-ups. Edit a person to add a next step.'
			: filter === 'To meet' ? 'You’ve met everyone on your list.' : 'Check someone off when you meet them.';
		get('options').replaceChildren(...starters[current.id].map(suggestion));
	}

	function update(message, focus) {
		put('data/' + current.id, {people});
		render();
		(document.querySelector(focus) || get('filters').querySelector('[aria-pressed=true]')).focus();
		announce(message);
	}

	function add(person, topic = '') {
		if (people.length >= maxPeople) {
			announce('Your list is full. Remove someone before adding another person.');
			return;
		}
		removed = null;
		people.unshift({ name: person, topic, note: '', next: '', met: false, done: false });
		filter = 'All';
		if (!topic) name.value = '';
		update('Added ' + person + ' to your list.', topic ? '[data-met="0"]' : '#meet-name');
	}

	get('add').onsubmit = e => {
		e.preventDefault();
		if (name.value.trim()) add(name.value.trim());
		else { name.focus(); announce('Enter a name or community role.'); }
	};
	get('options').onclick = e => {
		const button = e.target.closest('[data-add]');
		if (button) add(...starters[current.id][button.dataset.add]);
	};
	get('filters').onclick = e => {
		const button = e.target.closest('[data-filter]');
		if (!button) return;
		filter = button.dataset.filter;
		render();
		button.focus();
	};
	get('rows').onchange = e => {
		const key = e.target.hasAttribute('data-met') ? 'met' : 'done';
		const i = +e.target.dataset[key];
		const p = people[i];
		p[key] = e.target.checked;
		const message = key === 'met' ? (p.met ? 'Marked as met.' : 'Moved back to your list to meet.')
			: (p.done ? 'Follow-up complete.' : 'Follow-up reopened.');
		update(message, '[data-' + key + '="' + i + '"]');
	};
	get('rows').onclick = e => {
		if (!e.target.hasAttribute('data-edit')) return;
		editing = +e.target.dataset.edit;
		const p = people[editing];
		edit.elements.person.value = p.name;
		for (const key of ['topic', 'note', 'next']) edit.elements[key].value = p[key];
		dialog.showModal();
	};
	get('cancel').onclick = () => dialog.close();
	edit.onsubmit = e => {
		e.preventDefault();
		const p = people[editing];
		const person = edit.elements.person.value.trim();
		if (!person) {
			edit.elements.person.value = '';
			edit.reportValidity();
			return;
		}
		p.name = person;
		if (p.next !== edit.elements.next.value.trim()) p.done = false;
		for (const key of ['topic', 'note', 'next']) p[key] = edit.elements[key].value.trim();
		dialog.close();
		update('Changes saved.', '[data-edit="' + editing + '"]');
	};
	get('remove').onclick = () => {
		removed = { index: editing, person: people.splice(editing, 1)[0] };
		dialog.close();
		update('Removed from your list. You can undo this.', '#meet-undo button');
	};
	get('undo').querySelector('button').onclick = () => {
		const index = removed.index;
		people.splice(index, 0, removed.person);
		removed = null;
		filter = 'All';
		update('Restored to your list.', '[data-edit="' + index + '"]');
	};

	function confirmAction(title, message, action, callback) {
		const confirmation = $('confirm');
		$('confirm-title').textContent = title;
		$('confirm-message').textContent = message;
		$('proceed').textContent = action;
		confirmation.returnValue = '';
		confirmation.onclose = () => { if (confirmation.returnValue === 'ok') callback(); };
		confirmation.showModal();
	}

	function editEvent() {
		const custom = customEvent(read('custom'));
		fields.title.value = custom?.name || '';
		fields.city.value = custom?.city || '';
		fields.start.value = custom?.date || '';
		fields.end.value = custom && custom.end !== custom.date ? custom.end : '';
		fields.end.min = fields.start.value;
		$('event-hint').textContent = custom
			? 'Editing this event keeps its entries. Save a file first if you need the earlier version.'
			: 'Your event has a separate workspace. Switch back to a sample at any time.';
		modal.showModal();
	}
	pick.onchange = () => {
		if (pick.value === 'custom' && !customEvent(read('custom'))) {
			pick.value = current.id;
			editEvent();
		} else openEvent(pick.value);
	};
	$('edit-event').onclick = editEvent;
	fields.start.onchange = () => { fields.end.min = fields.start.value; };
	$('cancel').onclick = () => modal.close();
	form.onsubmit = e => {
		e.preventDefault();
		const item = {id: 'custom', name: fields.title.value.trim(), city: fields.city.value.trim(),
			date: fields.start.value, end: fields.end.value || fields.start.value};
		if (!customEvent(item)) {
			$('event-hint').textContent = 'Enter a name, a city and a valid date range.';
			return;
		}
		modal.close();
		put('custom', item);
		openEvent('custom');
	};

	$('clear').onclick = () => confirmAction('Reset this checklist?',
		'Remove everyone from ' + current.name + ' in this tab? Files you saved are unaffected.',
		'Reset', () => {
			openEvent(current.id, []);
			announce('Checklist cleared.');
		});

	$('backup').onclick = () => {
		const copy = {version: 1, tool: slug, event: current, data: {people}};
		const file = new Blob([JSON.stringify(copy, null, 2)], {type: 'application/json'});
		const link = document.createElement('a');
		link.href = URL.createObjectURL(file);
		link.download = slug + '-' + current.date + '.json';
		link.click();
		setTimeout(() => URL.revokeObjectURL(link.href), 30000);
		announce('Keep this file private. It includes your notes.');
	};

	$('restore').onclick = () => $('import-file').click();
	$('import-file').onchange = async e => {
		const file = e.target.files[0];
		e.target.value = '';
		if (!file) return;
		try {
			if (file.size > 5000000) throw new Error();
			const copy = JSON.parse(await file.text());
			const target = examples.find(item => item.id === copy.event?.id) || customEvent(copy.event);
			const list = readPeople(copy.data);
			if (copy.tool !== slug || copy.version !== 1 || !target || !list) throw new Error();
			const label = target.id === 'custom' ? 'your custom event and its checklist' : 'the checklist for ' + target.name;
			confirmAction('Open saved file?', 'Replace ' + label + ' with the saved copy for ' +
				target.name + ' (' + target.date + ')?', 'Open', () => {
				if (target.id === 'custom') put('custom', target);
				openEvent(target.id, list);
				announce('Opened your saved copy.');
			});
		} catch {
			announce('Choose a valid JSON file saved by this tool, up to 5 MB.');
		}
	};

	openEvent(read('selected'));
})();
