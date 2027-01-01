'use strict';

(() => {
	const $ = id => document.getElementById(id);
	const slug = 'first-contribution-lab';
	const storageKey = slug + '/v1/' + location.pathname;
	const cardLimits = {team: 60, title: 110, start: 480, done: 480, url: 400, contact: 90};
	const levels = ['First contribution', 'Some experience', 'Advanced'];
	const maxCards = 100;
	const maxAnswer = 1500;
	const steps = [...document.querySelectorAll('[data-step]')];
	const cardForm = $('card-form');
	const blank = mission => ({answers: mission.fields.map(() => ''), checked: false, step: 0});
	const text = (value, limit) => typeof value === 'string' && value.length <= limit;
	const complete = work => work.answers.every(answer => answer.trim());
	let lab = {cards: [], work: missions.map(blank), active: 0};
	let stored = null;
	let memoryOnly = false;
	let timer;

	function announce(message) {
		clearTimeout(timer);
		$('status').textContent = message;
		timer = setTimeout(() => { $('status').textContent = ''; }, 5000);
	}

	function node(tag, value) {
		const el = document.createElement(tag);
		el.textContent = value;
		return el;
	}

	function download(name, contents, type = 'text/plain;charset=utf-8') {
		const link = document.createElement('a');
		link.href = URL.createObjectURL(new Blob([contents], {type}));
		link.download = name;
		link.click();
		setTimeout(() => URL.revokeObjectURL(link.href), 30000);
	}

	function confirmAction(title, details, action, callback) {
		const dialog = $('confirm');
		$('question').textContent = title;
		$('details').textContent = details;
		$('proceed').textContent = action;
		dialog.returnValue = '';
		dialog.onclose = () => { if (dialog.returnValue === 'ok') callback(); };
		dialog.showModal();
	}

	// Task card files contain plain text, never HTML or executable lesson definitions.
	function readCard(input) {
		if (!input || !levels.includes(input.level) || !Number.isInteger(input.minutes) ||
			input.minutes < 1 || input.minutes > 480) throw new Error();
		const card = {level: input.level, minutes: input.minutes};
		for (const [key, limit] of Object.entries(cardLimits)) {
			if (!text(input[key], limit)) throw new Error();
			card[key] = input[key].trim();
		}
		if (!card.title || !card.team || !card.start || !card.done) throw new Error();
		if (card.url) {
			const link = new URL(card.url);
			if (link.protocol !== 'https:' || link.username || link.password) throw new Error();
			card.url = link.href;
			if (card.url.length > cardLimits.url) throw new Error();
		}
		return card;
	}

	function readLab(input) {
		const {cards, work, active} = input;
		if (!Array.isArray(cards) || cards.length > maxCards || !Array.isArray(work) ||
			work.length !== missions.length + cards.length || !Number.isInteger(active) ||
			active < 0 || active >= work.length) throw new Error();
		return {
			cards: cards.map(readCard), active,
			work: work.map(({answers, checked, step}, i) => {
				if (!Array.isArray(answers) || answers.length !== (missions[i]?.fields.length ?? 3) ||
					!answers.every(a => text(a, maxAnswer)) || typeof checked !== 'boolean' ||
					![0, 1, 2].includes(step) || ((step === 2 || checked) && !complete({answers}))) throw new Error();
				return {answers, checked, step};
			}),
		};
	}

	function useMemory(message) {
		memoryOnly = true;
		$('storage').textContent = message + ' Save progress to a file before reloading.';
		$('storage').hidden = false;
	}

	function save() {
		if (memoryOnly) return;
		try {
			if (sessionStorage.getItem(storageKey) !== stored) {
				useMemory('Another copy changed this lab. Your edits are in memory only.');
				return;
			}
			const next = JSON.stringify(lab);
			sessionStorage.setItem(storageKey, next);
			stored = next;
		} catch {
			useMemory('Browser storage is unavailable.');
		}
	}

	const all = () => [...missions, ...lab.cards.map(mentorMission)];
	const current = () => missions[lab.active] ?? mentorMission(lab.cards[lab.active - missions.length]);
	const progress = () => lab.work[lab.active];

	function showMissions() {
		const limit = Number($('time').value);
		const deck = all();
		const visible = deck.map((m, i) => i).filter(i => !limit || deck[i].minutes <= limit);
		if (!visible.includes(lab.active)) lab.active = visible[0];
		$('missions').replaceChildren();
		$('mobile').replaceChildren();
		for (const i of visible) {
			const mission = deck[i];
			const work = lab.work[i];
			const button = $('mission').content.firstElementChild.cloneNode(true);
			button.dataset.art = mission.art;
			button.setAttribute('aria-pressed', String(i === lab.active));
			button.querySelector('.topic use').setAttribute('href', '#i-' + mission.art);
			button.querySelector('strong').textContent = mission.title;
			const status = work.checked ? 'Reviewed' : work.answers.some(a => a.trim()) ? 'Draft' : '';
			const label = [mission.team, mission.minutes + ' min', status].filter(Boolean).join(' · ');
			button.querySelector('small').textContent = label;
			button.querySelector('.state use').setAttribute('href', work.checked ? '#i-check' : '#i-next');
			button.onclick = () => {
				lab.active = i;
				refresh();
				$('missions').querySelector('[aria-pressed=true]').focus({preventScroll: true});
			};
			$('missions').append(button);
			$('mobile').add(new Option(mission.title + ' · ' + mission.minutes + ' min' + (status ? ' · ' + status : ''), i));
		}
		$('mobile').value = lab.active;
	}

	function showStep(focus = false) {
		const mission = current();
		const work = progress();
		const step = work.step;
		steps.forEach((button, i) => {
			if (step === i) button.setAttribute('aria-current', 'step');
			else button.removeAttribute('aria-current');
		});
		$('title').textContent = mission.title;
		$('explore').hidden = step !== 0;
		$('draft').hidden = step !== 1;
		$('review').hidden = step !== 2;
		if (step === 0) {
			$('start').textContent = mission.start;
			$('help').hidden = mission.art !== 'mentor';
			$('help').textContent = [mission.level, mission.contact && 'Ask ' + mission.contact].filter(Boolean).join(' · ');
			$('example').hidden = !mission.example;
			$('comparison').replaceChildren();
			if (mission.example) {
				$('art').setAttribute('href', '#art-' + mission.art);
				for (const [label, line] of mission.example) {
					$('comparison').append(node('strong', label), node('p', line));
				}
			}
			$('goal').textContent = mission.done;
			$('practice').hidden = !location.pathname.endsWith('/wp-content/plugins/' + slug + '/index.html') || mission.art === 'mentor';
			$('source').hidden = !mission.url;
			$('source').href = mission.url;
			$('source').querySelector('span').textContent = mission.source;
			$('write').querySelector('span').textContent = work.answers.some(a => a.trim()) ? 'Continue draft' : mission.write;
		} else if (step === 1) {
			$('prompt').textContent = mission.done;
			$('fields').replaceChildren(...mission.fields.map(([label, hint], i) => {
				const field = node('label', label);
				const input = document.createElement('textarea');
				input.rows = i === 1 ? 3 : 2;
				input.maxLength = maxAnswer;
				input.required = true;
				input.placeholder = hint;
				input.value = work.answers[i];
				input.oninput = () => {
					input.setCustomValidity(input.value.trim() ? '' : 'Write your response before continuing.');
					const hadDraft = work.answers.some(a => a.trim());
					work.answers[i] = input.value;
					const update = work.checked || hadDraft !== work.answers.some(a => a.trim());
					work.checked = false;
					if (update) showMissions();
					save();
				};
				field.append(input);
				return field;
			}));
		} else {
			$('preview').replaceChildren();
			mission.fields.forEach(([label], i) => {
				$('preview').append(node('strong', label), node('p', work.answers[i]));
			});
			$('next').textContent = [mission.next, mission.contact && 'Reviewer · ' + mission.contact].filter(Boolean).join(' ');
			$('guide').hidden = !mission.guide;
			if (mission.guide) {
				$('guide').href = mission.guide;
				$('guide').textContent = mission.link;
			}
			$('check').nextElementSibling.textContent = mission.check;
			$('check').checked = work.checked;
		}
		if (focus) $('title').focus();
	}

	function refresh() {
		showMissions();
		showStep();
		save();
	}

	function go(step) {
		if (step === 2 && !complete(progress())) {
			if (progress().step !== 1) go(1);
			for (const input of $('fields').querySelectorAll('textarea')) {
				if (!input.value.trim()) input.setCustomValidity('Write your response before continuing.');
			}
			$('draft').reportValidity();
			return;
		}
		progress().step = step;
		showStep(true);
		save();
	}

	$('time').onchange = refresh;
	$('mobile').onchange = () => { lab.active = Number($('mobile').value); refresh(); };
	steps.forEach((button, i) => { button.onclick = () => go(i); });
	$('write').onclick = $('revise').onclick = () => go(1);
	$('draft').onsubmit = e => { e.preventDefault(); go(2); };
	$('check').onchange = e => {
		progress().checked = e.target.checked;
		showMissions();
		save();
	};
	$('practice').onclick = () => {
		const frame = $('editor').querySelector('iframe');
		if (!frame.hasAttribute('src')) frame.src = '../../../wp-admin/admin-post.php?action=first_contribution_lab_practice';
		$('reminder').textContent = current().done;
		$('editor').showModal();
	};
	$('return').onclick = () => $('editor').close();

	function draftText() {
		const mission = current();
		return ['First Contribution Lab · Practice draft', mission.team + ' · ' + mission.title,
			...mission.fields.map(([label], i) => label + '\n' + progress().answers[i].trim()),
			mission.url].filter(Boolean).join('\n\n');
	}
	$('download').onclick = () => download('contribution-draft.txt', draftText());
	$('copy').onclick = async () => {
		try {
			await navigator.clipboard.writeText(draftText());
			announce('Draft copied.');
		} catch {
			announce('Clipboard unavailable. Download your draft instead.');
		}
	};
	$('backup').onclick = () => {
		download(slug + '.json', JSON.stringify({tool: slug, version: 1, data: lab}, null, 2), 'application/json');
		announce('Progress saved. Keep this file private. It contains all your drafts.');
	};
	$('restore').onclick = () => $('file').click();
	$('file').onchange = async e => {
		const file = e.target.files[0];
		e.target.value = '';
		if (!file) return;
		try {
			if (file.size > 5000000) throw new Error();
			const copy = JSON.parse(await file.text());
			if (copy.version !== 1) throw new Error();
			if (copy.tool === slug) {
				const next = readLab(copy.data);
				confirmAction('Replace your progress?', 'This replaces all missions and drafts in this tab with the saved copy.', 'Open', () => {
					lab = next;
					$('time').value = '0';
					refresh();
					announce('Saved lab opened.');
				});
			} else if (copy.tool === 'contributor-task-cards') {
				const tasks = copy.data.tasks;
				if (!Array.isArray(tasks) || !tasks.length || tasks.length > maxCards) throw new Error();
				const cards = tasks.map(readCard);
				if (lab.cards.length + cards.length > maxCards) return announce('This lab can hold up to 100 mentor cards.');
				confirmAction('Add mentor cards?', 'Add ' + cards.length + ' missions to your lab and keep your current drafts. Check shared links before opening them.', 'Add cards', () => {
					lab.active = lab.work.length;
					lab.cards.push(...cards);
					lab.work.push(...cards.map(card => blank(mentorMission(card))));
					$('time').value = '0';
					refresh();
					announce('Mentor cards added.');
				});
			} else throw new Error();
		} catch {
			announce('Choose a valid lab or Contributor Task Cards JSON file up to 5 MB.');
		}
	};

	let editing;
	function editCard(index) {
		editing = index;
		cardForm.reset();
		$('form-title').textContent = index === undefined ? 'Add a mission' : 'Edit mission';
		if (index !== undefined) {
			for (const [name, value] of Object.entries(lab.cards[index])) cardForm.elements[name].value = value;
		}
		$('card-error').textContent = '';
		$('deck').hidden = true;
		cardForm.hidden = false;
		cardForm.elements.title.focus();
	}

	function filteredCards(cards = all()) {
		return cards.filter(m => !$('team').value || m.team === $('team').value);
	}

	function summary(m) {
		return [m.team, m.level, m.minutes + ' min'].join(' · ');
	}

	function showDeck(team = '') {
		cardForm.hidden = true;
		$('deck').hidden = false;
		const deck = all();
		const teams = new Set(deck.map(m => m.team));
		$('team').replaceChildren(new Option('All teams', ''), ...Array.from(teams, name => new Option(name, name)));
		$('team').value = teams.has(team) ? team : '';
		$('share').disabled = !filteredCards(lab.cards).length;
		$('cards').replaceChildren();
		deck.forEach((m, i) => {
			if ($('team').value && m.team !== $('team').value) return;
			const card = document.createElement('article');
			card.append(node('strong', m.title), node('p', summary(m)));
			function action(label, callback) {
				const button = node('button', label);
				button.setAttribute('aria-label', label + ' ' + m.title);
				button.onclick = callback;
				card.append(button);
			}
			action('Open', () => {
				lab.active = i;
				$('time').value = '0';
				refresh();
				$('mentors').close();
				$('title').focus();
			});
			if (i >= missions.length) {
				const index = i - missions.length;
				action('Edit', () => editCard(index));
				action('Remove', () => confirmAction('Remove mission?', 'Remove “' + m.title + '” and its draft from this lab?', 'Remove', () => {
					lab.work.splice(i, 1);
					lab.cards.splice(index, 1);
					if (lab.active === i) lab.active = 0;
					else if (lab.active > i) lab.active--;
					refresh();
					showDeck(team);
					$('create').focus();
				}));
			}
			$('cards').append(card);
		});
	}

	$('mentor').onclick = () => { showDeck(); $('mentors').showModal(); };
	$('team').onchange = () => showDeck($('team').value);
	$('leave').onclick = () => $('mentors').close();
	$('create').onclick = () => editCard();
	$('cancel').onclick = () => { showDeck($('team').value); $('create').focus(); };
	cardForm.onsubmit = e => {
		e.preventDefault();
		const fields = Object.fromEntries(new FormData(cardForm));
		let card;
		try {
			card = readCard({...fields, minutes: Number(fields.minutes)});
		} catch {
			$('card-error').textContent = 'Complete the required fields. Use an HTTPS link without login details or leave it empty.';
			return;
		}
		if (editing === undefined) {
			if (lab.cards.length >= maxCards) {
				$('card-error').textContent = 'This lab can hold up to 100 mentor cards.';
				return;
			}
			lab.cards.push(card);
			lab.work.push(blank(mentorMission(card)));
		} else {
			lab.cards[editing] = card;
			lab.work[editing + missions.length].checked = false;
		}
		refresh();
		showDeck(card.team);
		$('team').focus();
	};
	$('share').onclick = () => {
		const tasks = filteredCards(lab.cards);
		download('mentor-cards.json', JSON.stringify({tool: 'contributor-task-cards', version: 1, data: {tasks}}, null, 2), 'application/json');
	};
	$('text').onclick = () => download('mentor-cards.txt', filteredCards().map(m =>
		[m.title, summary(m), m.start, m.done, m.url, m.contact].filter(Boolean).join('\n')).join('\n\n'));
	$('print').onclick = () => window.print();
	window.addEventListener('beforeprint', () => {
		if (!$('mentors').open) return;
		$('paper').replaceChildren(...filteredCards().map(m => {
			const card = document.createElement('article');
			card.append(node('h3', m.title), node('p', summary(m)), node('p', m.start),
				node('p', m.done), node('p', m.url), node('p', m.contact));
			return card;
		}));
	});
	window.addEventListener('afterprint', () => $('paper').replaceChildren());

	try {
		stored = sessionStorage.getItem(storageKey);
		if (stored) lab = readLab(JSON.parse(stored));
	} catch {
		useMemory('Previous progress could not be opened.');
	}
	showMissions();
	showStep();
})();
