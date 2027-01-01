'use strict';

(() => {
	const slug = 'wordcamp-planner';
	const $ = id => document.getElementById(id);
	const examples = [
		{ id: 'europe', name: 'WordCamp Europe 2027', city: 'Málaga', date: '2027-05-27', end: '2027-05-29' },
		{ id: 'asia', name: 'WordCamp Asia 2027', city: 'Penang', date: '2027-04-09', end: '2027-04-11' },
	];
	const groups = Object.keys(curriculum.groups);
	const template = groups.flatMap(group => curriculum.groups[group].map(
		([id, offset, title, hint, prerequisite, reading]) =>
			({ id, group, offset, title, hint, prerequisite, lesson: curriculum.lessons[reading] })
	));
	const pick = $('pick');
	const eventDialog = $('event-form');
	const eventForm = eventDialog.querySelector('form');
	const fields = eventForm.elements;
	const taskForm = $('extra').querySelector('form');
	const sponsorFields = [...document.querySelectorAll('[data-brief]')];
	const list = $('tasks');
	const nav = $('plan-groups');
	const mobile = $('plan-select');
	const pending = $('pending');
	const format = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
	const dateFormat = new Intl.DateTimeFormat('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
	const shortDate = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' });
	const prefix = 'community-tools/v1/' + location.pathname + '/' + slug + '/';
	const unsaved = new Map();
	let current, data, group, notice, loadedSnapshot, editSnapshot;

	function announce(message) {
		clearTimeout(notice);
		$('status').textContent = message;
		notice = setTimeout(() => { $('status').textContent = ''; }, 4500);
	}

	function read(key, fallback = null) {
		if (unsaved.has(key)) return unsaved.get(key);
		try {
			return sessionStorage.getItem(prefix + key);
		} catch {
			$('storage-warning').hidden = false;
			unsaved.set(key, fallback);
			return fallback;
		}
	}

	function parse(raw) {
		try {
			return JSON.parse(raw);
		} catch {
			return null;
		}
	}

	function put(key, raw) {
		// After a failed write, keep this copy local so a retry cannot displace another embed's changes.
		if (!unsaved.has(key)) {
			try {
				sessionStorage.setItem(prefix + key, raw);
				return;
			} catch {
				$('storage-warning').hidden = false;
			}
		}
		unsaved.set(key, raw);
	}

	function savedCustom(raw = read('data/custom')) {
		// Earlier versions stored the custom event separately from its tasks.
		return customEvent(parse(raw)?.event ?? parse(read('custom')));
	}

	function snapshot(id) {
		return id === current.id ? loadedSnapshot : read('data/' + id);
	}

	function save(event = current, plan = data, expected = loadedSnapshot) {
		// Same-origin shortcode embeds share sessionStorage within a tab.
		const key = 'data/' + event.id;
		if (read(key, expected) !== expected) {
			openEvent(event.id);
			announce('Another planner changed this plan. The latest copy is open. Please repeat your edit.');
			return false;
		}
		loadedSnapshot = JSON.stringify({event, data: plan});
		put(key, loadedSnapshot);
		return true;
	}

	function replacePlan(event, plan, expected, message) {
		if (!save(event, plan, expected)) return;
		openEvent(event.id);
		announce(unsaved.has('data/' + event.id) ? 'Changes are in memory only. Save a file before reloading.' : message);
	}

	function download(filename, contents, type = 'text/plain;charset=utf-8') {
		const link = document.createElement('a');
		link.href = URL.createObjectURL(new Blob([contents], {type}));
		link.download = filename;
		link.click();
		setTimeout(() => URL.revokeObjectURL(link.href), 30000);
	}

	function validDate(value) {
		return typeof value === 'string' && /^\d{4}-\d\d-\d\d$/.test(value) &&
			value >= '1901-01-01' && value <= '2099-12-31' && Number.isFinite(Date.parse(value)) &&
			new Date(value).toISOString().slice(0, 10) === value;
	}

	const text = (value, max) => typeof value === 'string' && value.length <= max;

	function customEvent(value) {
		if (value?.id !== 'custom') return null;
		const {name, city, date, end} = value;
		if (!text(name, 70) || !name.trim() || !text(city, 50) || !city.trim() ||
			!validDate(date) || !validDate(end) || date > end) return null;
		return {id: 'custom', name, city, date, end};
	}

	const empty = () => ({ done: false, due: '', owner: '', note: '' });

	function newPlan() {
		return {
			tasks: template.map(task => ({id: task.id, ...empty()})),
			extra: [],
			brief: sponsorFields.map(() => ''),
		};
	}

	// Only import editable fields. Task titles, links and offsets come from the curriculum.
	function readPlan(value) {
		if (!Array.isArray(value?.tasks) || value.tasks.length !== template.length ||
			!Array.isArray(value.extra) || value.extra.length > 100 ||
			!Array.isArray(value.brief) || value.brief.length !== sponsorFields.length ||
			!value.brief.every(s => text(s, 350))) return null;
		const valid = task => task && typeof task.done === 'boolean' &&
			text(task.owner, 80) && text(task.note, 500);
		if (!value.tasks.every((t, i) => valid(t) && t.id === template[i].id && (t.due === '' || validDate(t.due))) ||
			!value.extra.every(t => valid(t) && groups.includes(t.group) && text(t.title, 120) &&
				t.title.trim() && validDate(t.due))) return null;
		return {
			tasks: value.tasks.map(({id, done, due, owner, note}) => ({id, done, due, owner, note})),
			extra: value.extra.map(({title, group, done, due, owner, note}) => ({title, group, done, due, owner, note})),
			brief: value.brief.slice(),
		};
	}

	function confirmAction(title, message, action, callback) {
		const dialog = $('confirm');
		$('confirm-title').textContent = title;
		$('confirm-message').textContent = message;
		$('proceed').textContent = action;
		dialog.returnValue = '';
		dialog.onclose = () => { if (dialog.returnValue === 'ok') callback(); };
		dialog.showModal();
	}

	function openEvent(id) {
		const customRaw = read('data/custom');
		const custom = savedCustom(customRaw);
		const choices = custom ? [...examples, custom] : examples;
		current = choices.find(e => e.id === id) || examples[0];
		loadedSnapshot = current.id === 'custom' ? customRaw : read('data/' + current.id);
		const saved = parse(loadedSnapshot);
		data = readPlan(saved?.data ?? saved) ?? newPlan();
		put('selected', JSON.stringify(current.id));
		pick.replaceChildren(...choices.map(e => new Option(e.name, e.id)));
		if (!custom) pick.add(new Option('My own event…', 'custom'));
		pick.value = current.id;
		$('edit-event').textContent = current.id === 'custom' ? 'Edit event' : custom ? 'Open my plan' : 'Plan my event';
		$('when').textContent = current.city + ' · ' + format.formatRange(new Date(current.date), new Date(current.end));
		$('hint').textContent = current.id === 'custom'
			? 'Edit suggested dates, assign owners and add private notes.'
			: 'Sample plan with suggested deadlines.';
		$('status').textContent = '';
		for (const panel of document.querySelectorAll('main details')) panel.open = false;
		taskForm.reset();
		taskForm.elements.date.value = current.date;
		sponsorFields.forEach((field, i) => { field.value = data.brief[i]; });
		pending.checked = false;
		selectGroup('');
	}

	function editEvent() {
		editSnapshot = snapshot('custom');
		const custom = current.id === 'custom' ? current : null;
		fields.title.value = custom?.name || '';
		fields.city.value = custom?.city || '';
		fields.start.value = custom?.date || '';
		fields.end.value = custom && custom.end !== custom.date ? custom.end : '';
		fields.end.min = fields.start.value;
		$('event-hint').textContent = custom
			? 'Changing dates moves suggested deadlines. Fixed dates and notes stay in place.'
			: 'Your plan is separate from the examples. The first day sets preparation dates and the last day sets follow-up dates.';
		eventDialog.showModal();
	}

	pick.onchange = () => {
		if (pick.value === 'custom' && !savedCustom()) {
			pick.value = current.id;
			editEvent();
		} else openEvent(pick.value);
	};
	$('edit-event').onclick = () => {
		if (current.id !== 'custom' && savedCustom()) openEvent('custom');
		else editEvent();
	};
	fields.start.onchange = () => { fields.end.min = fields.start.value; };
	$('cancel').onclick = () => eventDialog.close();
	eventForm.onsubmit = e => {
		e.preventDefault();
		const item = customEvent({
			id: 'custom', name: fields.title.value.trim(), city: fields.city.value.trim(),
			date: fields.start.value, end: fields.end.value || fields.start.value,
		});
		if (!item) {
			$('event-hint').textContent = 'Enter a name, a city and a valid date range.';
			return;
		}
		eventDialog.close();
		replacePlan(item, current.id === 'custom' ? data : newPlan(), editSnapshot, 'Event updated.');
	};
	$('clear').onclick = () => confirmAction('Reset this plan?', 'Reset all tasks, notes and sponsor preparation for ' +
		current.name + '? Files you saved are unaffected.', 'Reset', () => {
		replacePlan(current, newPlan(), loadedSnapshot, 'Plan reset.');
	});
	$('backup').onclick = () => {
		const copy = {version: 1, tool: slug, event: current, data};
		download(slug + '-' + current.date + '.json', JSON.stringify(copy, null, 2), 'application/json');
		announce('Keep this file private. It includes your notes and sponsor preparation.');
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
			const plan = readPlan(copy.data);
			if (copy.tool !== slug || copy.version !== 1 || !plan || !target) throw new Error();
			const label = target.id === 'custom' ? 'your custom event and plan' : 'the plan for ' + target.name;
			const expected = snapshot(target.id);
			confirmAction('Open saved file?', 'Replace ' + label + ' with the saved copy for ' +
				target.name + ' (' + target.date + ')?', 'Open', () => {
				replacePlan(target, plan, expected, 'Opened your saved copy.');
			});
		} catch {
			announce('Choose a valid JSON file saved by this tool, up to 5 MB.');
		}
	};

	function suggested(offset) {
		const day = new Date(offset > 0 ? current.end : current.date);
		day.setUTCDate(day.getUTCDate() + offset);
		return day.toISOString().slice(0, 10);
	}

	function items() {
		const base = template.map((item, index) => ({...item, state: data.tasks[index]}));
		const extra = data.extra.map((state, index) => ({title: state.title, group: state.group, state, index}));
		return [...base, ...extra].map(t => ({...t, due: t.state.due || suggested(t.offset)}))
			.sort((a, b) => a.due.localeCompare(b.due));
	}

	function selectGroup(name) {
		group = name;
		taskForm.elements.group.value = group || groups[0];
		render();
	}

	const names = ['', ...groups];
	const icons = [
		'M9 6h12M9 12h12M9 18h12M3 5l1 1 2-2m-3 7 1 1 2-2m-3 7 1 1 2-2',
		'M5 22V3h8l2 3h6v10h-8l-2-3H5',
		'M3 8h6l12-5v16L9 14H3ZM6 14l2 7h4l-2-7m0-6v6',
		'M12 21 3 12C-1 6 6 0 12 7c6-7 13-1 9 5Z',
		'M3 4h18v16H3zM3 10h18M8 2v4m8-4v4M8 15l2 2 5-5',
		'M21 11a9 8 0 0 1-9 8l-8 2 1-5a9 8 0 1 1 16-5ZM8 11l3 3 5-6',
	];
	names.forEach((name, i) => {
		const button = document.createElement('button');
		button.innerHTML = '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path/></svg>';
		button.querySelector('path').setAttribute('d', icons[i]);
		button.append(name || 'All tasks', document.createElement('span'));
		button.onclick = () => selectGroup(name);
		nav.append(button);
		mobile.add(new Option(name || 'All tasks', name));
		if (name) taskForm.elements.group.add(new Option(name, name));
	});
	mobile.onchange = () => selectGroup(mobile.value);
	pending.onchange = () => render();

	function goToTask(task) {
		if (group && group !== task.group) {
			group = '';
			taskForm.elements.group.value = groups[0];
		}
		if (task.state.done) pending.checked = false;
		render(task.state, true);
	}

	const calls = {organizers: 'Co-organizers', speakers: 'Speakers', sponsors: 'Sponsors', volunteers: 'Volunteers'};
	const callList = $('calls').querySelector('div');
	for (const [id, label] of Object.entries(calls)) {
		const button = document.createElement('button');
		button.append(label, document.createElement('time'));
		button.onclick = () => goToTask(items().find(t => t.id === id));
		callList.append(button);
	}

	function counts(all) {
		Object.keys(calls).forEach((id, i) => {
			const task = all.find(t => t.id === id);
			const time = callList.children[i].querySelector('time');
			time.dateTime = task.due;
			time.textContent = format.format(new Date(task.due));
		});
		const completed = all.filter(t => t.state.done).length;
		$('completion').textContent = completed + ' of ' + all.length + ' done';
		const progress = $('plan-progress').querySelector('progress');
		progress.max = all.length;
		progress.value = completed;
		const next = all.find(t => !t.state.done);
		$('calendar').disabled = !next;
		const upcoming = $('upcoming');
		upcoming.hidden = !next;
		if (next) {
			const time = upcoming.querySelector('time');
			time.dateTime = next.due;
			time.textContent = 'Next · ' + dateFormat.format(new Date(next.due));
			upcoming.querySelector('span').textContent = next.title;
			upcoming.onclick = () => goToTask(next);
		}
		names.forEach((name, i) => {
			const tasks = all.filter(t => !name || t.group === name);
			const button = nav.children[i];
			button.setAttribute('aria-pressed', String(group === name));
			button.querySelector('span').textContent = tasks.filter(t => t.state.done).length + ' / ' + tasks.length;
			mobile.options[i].textContent = (name || 'All tasks') + ' · ' + button.querySelector('span').textContent;
		});
	}

	function render(focusTask, showGuide = false) {
		const all = items();
		counts(all);
		mobile.value = group;
		$('group-label').textContent = group || 'All tasks';
		const visible = all.filter(t => (!group || t.group === group) && !(pending.checked && t.state.done));
		list.replaceChildren(...visible.map(taskRow));
		if (!visible.length) {
			const message = document.createElement('li');
			message.textContent = 'All done here. Turn off the filter to review completed tasks.';
			list.append(message);
		}
		if (focusTask) {
			const row = list.children[visible.findIndex(t => t.state === focusTask)];
			if (!row) return;
			const guide = row.querySelector('.task-guide');
			if (showGuide && guide) guide.open = true;
			row.scrollIntoView({block: 'nearest'});
			row.querySelector(showGuide ? '[type=checkbox]' : '.edit').focus();
		}
	}

	function taskRow(item) {
		const {state, title, hint, prerequisite, due, lesson} = item;
		const li = $('task-template').content.firstElementChild.cloneNode(true);
		const find = selector => li.querySelector(selector);
		const edit = find('.edit');
		const box = find('[type=checkbox]');
		const details = find('.task-edit');
		const date = find('[type=date]');
		const time = find('time');
		const guide = find('.task-guide');
		function showDate(value) {
			const day = new Date(value);
			time.dateTime = value;
			time.title = dateFormat.format(day);
			find('.stamp').textContent = shortDate.format(day);
			find('.year').textContent = day.getUTCFullYear();
			find('.fixed').hidden = !state.due;
		}
		showDate(due);
		date.value = due;
		box.checked = state.done;
		find('label span').textContent = title;
		edit.setAttribute('aria-label', 'Edit ' + title);
		find('.group').textContent = item.group;
		find('.assigned').textContent = state.owner;
		find('.owner').value = state.owner;
		find('textarea').value = state.note;
		if (lesson) {
			const pre = template.find(t => t.id === prerequisite);
			if (pre) find('strong').textContent = 'Prerequisite · ' + pre.title;
			else find('strong').remove();
			find('.sr-only').textContent = ' for ' + title;
			find('p').textContent = hint;
			find('a').textContent = 'Organizer handbook · ' + lesson[0];
			find('a').href = lesson[1];
		} else guide.remove();

		box.onchange = () => {
			state.done = box.checked;
			if (!save()) return;
			if (pending.checked) {
				const next = li.nextElementSibling || li.previousElementSibling;
				if (next) {
					li.remove();
					next.querySelector('input').focus();
				} else {
					render();
					pending.focus();
					return;
				}
			}
			counts(items());
		};
		edit.onclick = () => {
			if (!details.hidden) {
				render(state);
				return;
			}
			details.hidden = false;
			edit.textContent = 'Close';
			edit.setAttribute('aria-label', 'Close editor for ' + title);
			edit.setAttribute('aria-expanded', 'true');
			date.focus();
		};
		find('.close').onclick = () => edit.click();
		find('.owner').oninput = e => {
			state.owner = e.target.value;
			find('.assigned').textContent = state.owner;
			save();
		};
		find('textarea').oninput = e => { state.note = e.target.value; save(); };
		date.onchange = () => {
			if (validDate(date.value)) {
				state.due = date.value;
				showDate(state.due);
				if (!save()) return;
				counts(items());
			} else date.value = state.due || due;
		};
		if (item.id) {
			find('.remove').remove();
			find('.revert').onclick = () => {
				state.due = '';
				if (!save()) return;
				render(state);
			};
		} else {
			find('.revert').remove();
			find('.remove').onclick = () => confirmAction('Remove task?', title, 'Remove', () => {
				data.extra.splice(item.index, 1);
				if (!save()) return;
				render();
				$('extra').querySelector('summary').focus();
			});
		}
		return li;
	}

	taskForm.onsubmit = e => {
		e.preventDefault();
		if (data.extra.length >= 100) return announce('You can add up to 100 tasks per event.');
		const {task, date} = taskForm.elements;
		if (!task.value.trim() || !validDate(date.value)) return;
		const chosen = taskForm.elements.group.value;
		const entry = {...empty(), title: task.value.trim(), group: chosen, due: date.value};
		data.extra.push(entry);
		if (!save()) return;
		if (group) group = chosen;
		task.value = '';
		$('extra').open = false;
		render(entry, true);
		announce('Task added to ' + chosen + '.');
	};

	$('orientation').href = curriculum.source;
	$('guide').href = curriculum.guide;
	$('sponsor-hint').textContent = curriculum.sponsor + ' Keep attendee data and speaking slots out of the offer.';
	sponsorFields.forEach((field, index) => {
		field.oninput = () => {
			data.brief[index] = field.value;
			save();
		};
	});

	const planName = () => (current.id === 'custom' ? '' : 'Sample plan · ') + current.name;
	$('export-brief').onclick = () => download('sponsor-preparation.txt',
		[planName(), curriculum.sponsor, ...sponsorFields.map((field, i) =>
			field.labels[0].textContent + '\n' + data.brief[i])].join('\n\n'));
	$('export-list').onclick = () => download('checklist.txt', planName() + ' · ' + current.date +
		'\nSuggested dates only. Confirm all approvals and deadlines with your team.\n\n' +
		items().map(t => (t.state.done ? '[x] ' : '[ ] ') + t.due + ' · ' + t.title +
			(t.state.owner ? ' — ' + t.state.owner : '')).join('\n'));

	// Keep all-day dates independent of the importer's timezone. Fold at 75 UTF-8 bytes.
	function calendarText(value) {
		const summary = value.replace(/[\\,;]/g, '\\$&').replace(/\r\n?|\n/g, '\\n');
		const bytes = new TextEncoder();
		let line = 'SUMMARY:', output = '';
		for (const character of summary) {
			if (bytes.encode(line + character).length > 75) {
				output += line + '\r\n';
				line = ' ';
			}
			line += character;
		}
		return output + line;
	}
	$('calendar').onclick = () => {
		const stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z');
		const lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Community tools//Organizer checklist//EN'];
		for (const task of items().filter(t => !t.state.done)) {
			// WordPress embeds can run over HTTP, where randomUUID() is unavailable.
			const uid = crypto.getRandomValues(new Uint32Array(4)).join('-');
			lines.push('BEGIN:VEVENT', 'UID:' + uid + '@community-tools.local',
				'DTSTAMP:' + stamp, 'DTSTART;VALUE=DATE:' + task.due.replaceAll('-', ''), 'TRANSP:TRANSPARENT',
				calendarText(planName() + ' · ' + task.title), 'END:VEVENT');
		}
		lines.push('END:VCALENDAR', '');
		download('open-tasks.ics', lines.join('\r\n'), 'text/calendar;charset=utf-8');
	};

	openEvent(parse(read('selected')));
})();
