'use strict';

(() => {
	const slug = 'talk-rehearsal';
	const $ = id => document.getElementById(id);
	const examples = [
		{ id: 'asia', name: 'WordCamp Asia 2027', city: 'Penang', date: '2027-04-09', end: '2027-04-11' },
		{ id: 'europe', name: 'WordCamp Europe 2027', city: 'Málaga', date: '2027-05-27', end: '2027-05-29' },
	];
	const prefix = 'community-tools/v1/' + location.pathname + '/' + slug + '/';
	const memory = new Map();
	let notice;
	function announce(message) {
		clearTimeout(notice);
		$('status').textContent = message;
		notice = setTimeout(() => { $('status').textContent = ''; }, 6000);
	}
	function get(key) {
		if (memory.has(key)) return memory.get(key);
		try { return JSON.parse(sessionStorage.getItem(prefix + key)); }
		catch { return null; }
	}
	function put(key, value) {
		memory.set(key, value);
		try {
			sessionStorage.setItem(prefix + key, JSON.stringify(value));
		} catch {
			$('storage-warning').hidden = false;
		}
	}
	function download(filename, data, mime = 'text/plain') {
		const link = document.createElement('a');
		link.href = URL.createObjectURL(new Blob([data], {type: mime}));
		link.download = filename;
		document.body.append(link);
		link.click();
		link.remove();
		setTimeout(() => URL.revokeObjectURL(link.href), 30000);
	}
	const validDate = s => typeof s === 'string' && /^\d{4}-\d\d-\d\d$/.test(s) && s >= '1901-01-01' && s <= '2099-12-31'
		&& Number.isFinite(Date.parse(s)) && new Date(s).toISOString().slice(0, 10) === s;
	function validEvent(e) {
		return e && e.id === 'custom' && typeof e.name === 'string' && e.name.trim() && e.name.length <= 70
			&& typeof e.city === 'string' && e.city.trim() && e.city.length <= 50
			&& validDate(e.date) && validDate(e.end) && e.date <= e.end;
	}
	function events() {
		const custom = get('custom');
		return validEvent(custom) ? [...examples, custom] : examples;
	}
	function confirmAction(title, message, action, callback) {
		const modal = $('confirm');
		$('confirm-title').textContent = title;
		$('confirm-message').textContent = message;
		$('proceed').textContent = action;
		modal.returnValue = '';
		modal.onclose = () => { if (modal.returnValue === 'ok') callback(); };
		modal.showModal();
	}
	const pick = $('pick');
	const modal = $('event-form');
	const form = modal.querySelector('form');
	const fields = form.elements;
	let current, data, pause;
	const dateFormat = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });

	const range = (n, min, max) => Number.isInteger(n) && n >= min && n <= max;
	const sections = text => text.split('\n').map(s => s.trim()).filter(Boolean);
	const limits = {ideas: 600, audience: 140, outcome: 240, pitch: 1200, bio: 600, feedback: 600};
	const checks = ['opening', 'example', 'slides'];
	// Older backups only contain timing and outline fields.
	const validPrep = p => p === undefined || (p && typeof p === 'object' && !Array.isArray(p) &&
		Object.entries(limits).every(([key, max]) => typeof p[key] === 'string' && p[key].length <= max) &&
		checks.every(key => typeof p[key] === 'boolean'));
	const valid = s => typeof s?.title === 'string' && s.title.length <= 120 &&
		typeof s.outline === 'string' && s.outline.length <= 1000 && validPrep(s.prep) &&
		range(s.talk, 1, 240) && range(s.questions, 0, 60) && range(s.elapsed, 0, 86400000) &&
		Array.isArray(s.marks) && s.marks.length <= sections(s.outline).length &&
		s.marks.every((ms, i) => range(ms, s.marks[i - 1] || 0, s.elapsed));

	function openEvent(id, replacement) {
		// Commit the old timer before switching events or restoring a backup.
		pause?.();
		const available = events();
		current = available.find(item => item.id === id) || examples[0];
		put('selected', current.id);
		pick.replaceChildren(...available.map(item => new Option(item.name, item.id)));
		if (available.length === examples.length) pick.add(new Option('My own event…', 'custom'));
		pick.value = current.id;
		$('edit-event').hidden = current.id !== 'custom';
		$('when').textContent = current.city + ' · ' + dateFormat.formatRange(new Date(current.date), new Date(current.end));
		$('note').textContent = (current.id === 'custom' ? '' : 'Sample talk. ') +
			'Changes stay in this tab. Save a private file before closing.';
		$('status').textContent = '';
		$('mark-status').textContent = '';
		$('brainstorm').open = false;
		const key = 'data/' + current.id;
		const saved = replacement === undefined ? get(key) : replacement;
		pause = prepare(current, saved, state => {
			data = state;
			put(key, state);
		});
	}

	function editEvent() {
		const custom = get('custom');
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
		if (pick.value === 'custom' && !validEvent(get('custom'))) {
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
		if (!validEvent(item)) {
			$('event-hint').textContent = 'Enter a name, a city and a valid date range.';
			return;
		}
		modal.close();
		put('custom', item);
		openEvent('custom');
	};
	$('clear').onclick = () => confirmAction('Reset this workspace?', 'All changes to ' + current.name +
		' in this tab will be lost. Files you saved are unaffected.', 'Reset', () => {
		openEvent(current.id, null);
	});
	const invalidDuration = () => [$('talk'), $('questions')].find(field => !field.validity.valid);
	$('backup').onclick = () => {
		const copy = {version: 1, tool: slug, event: current, data};
		download(slug + '-' + current.date + '.json', JSON.stringify(copy, null, 2), 'application/json');
		announce(invalidDuration()
			? `Saved the last valid timing (${data.talk} min talk, ${data.questions} min Q&A). Keep this file private.`
			: 'Keep this file private. It includes your entries and notes.');
	};
	$('restore').onclick = () => $('import-file').click();
	$('import-file').onchange = async e => {
		const file = e.target.files[0];
		e.target.value = '';
		if (!file) return;
		try {
			if (file.size > 5_000_000) throw new Error();
			const copy = JSON.parse(await file.text());
			const target = examples.find(item => item.id === copy.event?.id) || copy.event;
			if (copy.tool !== slug || copy.version !== 1 || !valid(copy.data)
				|| (!examples.includes(target) && !validEvent(target))) throw new Error();
			confirmAction('Open saved file?', 'Replace the entries for ' +
				(target.id === 'custom' ? 'your custom event' : target.name) +
				' in this tab with the saved copy from ' + target.date + '?', 'Open', () => {
				if (target.id === 'custom') put('custom', target);
				openEvent(target.id, copy.data);
				announce('Opened your saved copy.');
			});
		} catch {
			announce('Choose a valid JSON file saved by this tool, up to 5 MB.');
		}
	};
	// Scroll only the cue list. The speaker needs to keep the timer in view.
	function revealSection() {
		const list = $('sections');
		const row = list.querySelector('[aria-current]') || list.lastElementChild;
		if (!row || list.scrollHeight <= list.clientHeight) return;
		const top = row.offsetTop;
		const bottom = top + row.offsetHeight;
		if (top < list.scrollTop || bottom > list.scrollTop + list.clientHeight) {
			list.scrollTop = top - Math.max(0, (list.clientHeight - row.offsetHeight) / 2);
		}
	}
	const focus = $('focus-mode');
	function setFocusMode(active) {
		document.body.classList.toggle('focused', active);
		focus.setAttribute('aria-pressed', String(active));
		focus.querySelector('span').textContent = active ? 'Exit focus' : 'Focus';
		focus.focus({preventScroll: true});
		revealSection();
		$('stage').scrollIntoView({block: 'start'});
	}
	focus.onclick = () => setFocusMode(!document.body.classList.contains('focused'));
	document.addEventListener('keydown', e => {
		if (e.key === 'Escape' && document.body.classList.contains('focused') && !$('confirm').open) {
			setFocusMode(false);
		}
	});
	window.addEventListener('pagehide', () => pause());
	window.addEventListener('resize', revealSection);

	function prepare(event, saved, save) {
		const formats = event.id === 'asia'
			? [['Lightning talk', 15, 0], ['Regular or joint talk', 30, 10], ['Workshop', 90, 0], ['Workshop', 150, 0]]
			: event.id === 'europe'
				? [['Lightning talk', 10, 0], ['Long talk', 30, 0], ['Spotlight recording', 20, 0], ['Workshop', 75, 0], ['Extended workshop', 180, 0]]
				: [['Lightning talk', 10, 0], ['Presentation', 25, 5], ['Workshop', 60, 0]];
		formats.push(['Practice your opening', 1, 0]);
		const sample = {
			title: 'From a blank page to a block pattern',
			talk: formats[0][1], questions: 0,
			outline: 'Introduce the problem\nBuild the pattern\nShow how to reuse it\nWrap up',
			elapsed: 0, marks: [],
		};
		const initial = event.id === 'custom' ? {...sample, title: '', outline: ''} : sample;
		const state = valid(saved) ? saved : initial;
		state.prep ??= Object.fromEntries([
			...Object.keys(limits).map(key => [key, '']),
			...checks.map(key => [key, false]),
		]);
		const prep = state.prep;
		const prompts = [
			['What if I tried this and it didn’t work?', 'Repeat the question. Ask what happened and where they got stuck.'],
			['Would this work with a setup you haven’t used?', 'Say what you tested. If you’re unsure, offer to check or invite someone with that experience to help.'],
			['Why would I change a process that already works?', 'Acknowledge the trade-off. Give one case where your approach helps and one where it might not.'],
			['Can you troubleshoot my site right now?', 'Offer to talk afterwards so there is time for other questions.'],
		];
		const talk = $('talk'), qa = $('questions'), outline = $('outline'), format = $('format');
		const run = $('run'), phase = $('phase');
		const subject = $('subject');
		format.replaceChildren(...formats.map(([name, minutes, questions], i) =>
			new Option(name + ' · ' + (minutes + questions) + ' min', i)
		), new Option('Custom timing', 'custom'));
		const tabs = [...document.querySelectorAll('[role=tab]')];
		function selectTab(active) {
			for (const tab of tabs) {
				tab.tabIndex = tab === active ? 0 : -1;
				tab.setAttribute('aria-selected', String(tab === active));
				$(tab.getAttribute('aria-controls')).hidden = tab !== active;
			}
		}
		tabs.forEach((tab, i) => {
			tab.onclick = () => selectTab(tab);
			tab.onkeydown = e => {
				const index = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
				if (index === undefined) return;
				e.preventDefault();
				const next = tabs[(index + tabs.length) % tabs.length];
				selectTab(next);
				next.focus();
			};
		});
		selectTab($(event.id === 'custom' && !state.title ? 'pitch-tab' : 'timing-tab'));

		function updateIdeas() {
			const ideas = [...new Set(sections(prep.ideas))];
			$('idea-list').replaceChildren(...ideas.map(idea => {
				const button = document.createElement('button');
				button.textContent = idea;
				button.disabled = idea.length > subject.maxLength;
				if (button.disabled) button.textContent += ' (too long)';
				button.onclick = () => {
					subject.value = state.title = idea;
					render();
					subject.focus();
				};
				return button;
			}));
		}
		const proposal = $('download-pitch');
		const buildOutline = $('start-outline');
		function updateProposal() {
			proposal.disabled = !state.title.trim() || !prep.pitch.trim();
			buildOutline.querySelector('span').textContent = prep.outcome.trim() || prep.audience.trim() ? 'Build outline from pitch' : 'Use a starter outline';
			const words = prep.pitch.match(/\S+/g)?.length || 0;
			$('pitch-count').textContent = words + (words === 1 ? ' word' : ' words');
		}
		for (const field of document.querySelectorAll('[data-prep]')) {
			const key = field.dataset.prep;
			const checkbox = field.type === 'checkbox';
			if (!checkbox) field.maxLength = limits[key];
			field[checkbox ? 'checked' : 'value'] = prep[key];
			field.oninput = () => {
				prep[key] = checkbox ? field.checked : field.value;
				if (key === 'ideas') updateIdeas();
				if (['pitch', 'audience', 'outcome'].includes(key)) updateProposal();
				save(state);
			};
		}
		updateIdeas();
		proposal.onclick = () => {
			const fields = [['Audience', prep.audience], ['Learning outcome', prep.outcome],
				['Session description', prep.pitch], ['Speaker bio', prep.bio]];
			const lines = fields.filter(([, value]) => value.trim()).map(([label, value]) => label + '\n' + value.trim());
			download('talk-proposal.txt', [state.title.trim(), ...lines].join('\n\n'));
		};
		function validateTiming() {
			const invalid = invalidDuration();
			if (!invalid) return true;
			if (document.body.classList.contains('focused')) setFocusMode(false);
			selectTab($('timing-tab'));
			invalid.focus();
			return invalid.reportValidity();
		}
		$('export-plan').onclick = () => {
			if (!validateTiming()) return;
			const cues = sections(outline.value);
			if (!subject.value.trim() || !cues.length || cues.length > 60) {
				announce('Enter a talk title and 1 to 60 outline sections before exporting.');
				return;
			}
			const durationSeconds = talk.valueAsNumber * 60;
			const base = Math.floor(durationSeconds / cues.length);
			const remainder = durationSeconds % cues.length;
			const compact = value => value.trim().replace(/\s+/g, ' ');
			const plan = {
				schemaVersion: 1, type: 'wordcamp-presentation-plan',
				title: compact(subject.value), audience: compact(prep.audience),
				objectives: prep.outcome.trim() ? [compact(prep.outcome)] : [],
				durationSeconds, questionsSeconds: qa.valueAsNumber * 60,
				sections: cues.map((title, i) => ({ id: 'section-' + (i + 1), title: compact(title), durationSeconds: base + (i < remainder ? 1 : 0) })),
			};
			download('presentation-plan.json', JSON.stringify(plan, null, 2), 'application/json');
			announce('Presentation plan saved. Private notes and rehearsal marks are excluded.');
		};
		buildOutline.onclick = () => {
			const apply = () => {
				const goal = prep.outcome.trim().replace(/\s+/g, ' ');
				const cues = [
					prep.audience.trim() ? 'Describe a problem faced by ' + prep.audience.trim() : 'Describe a problem you solved',
					goal ? 'Demonstrate the outcome — ' + goal : 'Demonstrate the solution with one example',
					'Show what changed and why',
					'Give listeners one thing to try next',
				];
				outline.value = state.outline = cues.join('\n');
				render();
				outline.focus();
			};
			if (state.outline.trim()) confirmAction('Replace your outline?', 'This replaces the current sections with an editable outline.', 'Replace outline', apply);
			else apply();
		};
		let questionIndex = 0;
		function showQuestion() {
			const [question, tip] = prompts[questionIndex];
			$('audience-question').textContent = question;
			$('response-tip').textContent = tip;
		}
		$('next-question').onclick = () => {
			questionIndex = (questionIndex + 1) % prompts.length;
			showQuestion();
		};
		showQuestion();
		let timer, origin;
		const clock = seconds => [Math.floor(seconds / 60), seconds % 60].map(n => String(n).padStart(2, '0')).join(':');
		const stamp = ms => clock(Math.floor(ms / 1000));
		function renderTime() {
			const talkEnd = state.talk * 60000, total = talkEnd + state.questions * 60000;
			const overtime = state.elapsed >= total;
			const label = overtime ? 'Over time' : state.elapsed >= talkEnd ? 'Q&A remaining' : 'Talk remaining';
			if (phase.textContent !== label) phase.textContent = label;
			const left = (state.elapsed < talkEnd ? talkEnd : total) - state.elapsed;
			const digits = $('digits');
			const remaining = overtime ? '+' + stamp(-left) : clock(Math.ceil(left / 1000));
			if (digits.textContent !== remaining) {
				digits.textContent = remaining;
				digits.classList.toggle('long', remaining.length > 6);
			}
			$('stage').classList.toggle('overtime', overtime);
			document.querySelector('#track i').style.width = Math.min(100, state.elapsed / total * 100) + '%';
			const totalLabel = stamp(state.elapsed) + ' elapsed · ' + stamp(total) + ' total';
			if ($('total').textContent !== totalLabel) $('total').textContent = totalLabel;
		}
		function render() {
			const index = formats.findIndex(([, m, q]) => m === state.talk && q === state.questions);
			format.value = index < 0 ? 'custom' : String(index);
			const running = timer !== undefined;
			talk.disabled = qa.disabled = format.disabled = running;
			outline.disabled = buildOutline.disabled = running || state.elapsed > 0 || state.marks.length > 0;
			$('timing-hint').textContent = state.talk === 1 && !state.questions
				? 'Introduce the problem and what listeners will learn. After one minute, select Reset timer, then restore your talk and Q&A minutes.'
				: 'Your slot includes the talk and Q&A. The clock keeps counting in overtime.';
			$('talk-title').textContent = state.title.trim() || 'Untitled talk';
			updateProposal();
			$('stage').classList.toggle('running', running);
			run.querySelector('span').textContent = running ? 'Pause' : state.elapsed ? 'Resume' : 'Start';
			run.disabled = state.elapsed >= 86400000;
			$('restart').disabled = !running && !state.elapsed && !state.marks.length;
			const cues = sections(state.outline);
			const list = $('sections');
			$('empty').hidden = cues.length > 0;
			list.replaceChildren(...cues.map((name, i) => {
				const row = document.createElement('li');
				const position = document.createElement('span');
				const title = document.createElement('span');
				position.className = 'number';
				position.textContent = String(i + 1).padStart(2, '0');
				title.textContent = name;
				row.append(position, title);
				if (i < state.marks.length) {
					const time = document.createElement('span');
					time.className = 'duration';
					time.textContent = stamp(state.marks[i] - (state.marks[i - 1] || 0));
					row.append(time);
				} else if (i === state.marks.length) {
					row.setAttribute('aria-current', 'step');
				}
				return row;
			}));
			revealSection();
			$('mark').disabled = !running || state.marks.length === cues.length;
			$('undo').disabled = !state.marks.length;
			renderTime();
			save(state);
		}
		function tick() {
			const before = stamp(state.elapsed);
			state.elapsed = Math.min(86400000, Math.round(performance.now() - origin));
			if (state.elapsed >= 86400000) {
				clearInterval(timer);
				timer = undefined;
				render();
				return;
			}
			if (before !== stamp(state.elapsed)) save(state);
			renderTime();
		}
		function pause() {
			if (timer === undefined) return;
			clearInterval(timer);
			timer = undefined;
			tick();
			render();
		}
		run.onclick = () => {
			if (timer !== undefined) return pause();
			if (!validateTiming()) return;
			origin = performance.now() - state.elapsed;
			timer = setInterval(tick, 200);
			render();
		};
		$('restart').onclick = () => {
			confirmAction('Reset the timer?', 'This clears the elapsed time and section marks. Your talk setup stays in place.', 'Reset timer', () => {
				pause();
				state.elapsed = 0;
				state.marks = [];
				$('mark-status').textContent = '';
				render();
				run.focus();
			});
		};
		$('mark').onclick = () => {
			tick();
			state.marks.push(state.elapsed);
			render();
			$('mark-status').textContent = 'Section ' + state.marks.length + ' finished.';
			if ($('mark').disabled) run.focus({preventScroll: true});
		};
		$('undo').onclick = () => {
			state.marks.pop();
			render();
			$('mark-status').textContent = 'Mark removed. Back to section ' + (state.marks.length + 1) + '.';
			if ($('undo').disabled) run.focus({preventScroll: true});
		};
		format.onchange = () => {
			if (format.value === 'custom') return talk.focus();
			const [, minutes, questions] = formats[Number(format.value)];
			talk.value = state.talk = minutes;
			qa.value = state.questions = questions;
			render();
		};
		for (const [field, key] of [[talk, 'talk'], [qa, 'questions'], [outline, 'outline'], [subject, 'title']]) {
			field.value = state[key];
			// Commit minutes as a whole so an invalid entry cannot save a valid prefix.
			field[field.type === 'number' ? 'onchange' : 'oninput'] = () => {
				if (!field.validity.valid) return;
				state[key] = field.type === 'number' ? field.valueAsNumber : field.value;
				render();
			};
		}
		$('report').onclick = () => {
			if (!validateTiming()) return;
			const report = [event.name, $('talk-title').textContent,
				`Talk ${state.talk} min · Q&A ${state.questions} min`, $('total').textContent, phase.textContent + ' ' + $('digits').textContent, ''];
			sections(state.outline).forEach((name, i) => {
				const span = i < state.marks.length ? stamp(state.marks[i - 1] || 0) + ' – ' + stamp(state.marks[i]) : 'Unmarked';
				report.push(span + ' · ' + name);
			});
			download('talk-rehearsal.txt', report.join('\n'));
		};
		render();
		return pause;
	}

	openEvent(get('selected'));
})();
