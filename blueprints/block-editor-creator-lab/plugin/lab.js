'use strict';

wp.domReady(() => {
	const template = document.getElementById('creator-lab-template');
	if (!template) return;
	const project = Number(template.dataset.id);
	const host = document.createElement('div');
	host.id = 'creator-lab';
	const root = host.attachShadow({mode: 'open'});
	const $ = id => root.getElementById(id);
	root.append(template.content.cloneNode(true));
	const style = root.querySelector('link');
	host.style.display = 'none';
	style.addEventListener('load', () => {
		host.style.display = '';
		document.documentElement.classList.add('creator-lab-open');
		// Track the actual guide size, including phone orientation and browser zoom.
		const resize = new ResizeObserver(() => {
			document.documentElement.style.setProperty('--lab-left', $('workspace').offsetLeft + 'px');
			document.documentElement.style.setProperty('--lab-top', $('workspace').offsetTop + 'px');
		});
		resize.observe($('workspace'));
	});
	document.body.append(host);
	const small = () => getComputedStyle($('collapse')).display !== 'none';
	const toText = value => wp.richText.getTextContent(wp.richText.create({html: String(value ?? '')})).trim().replace(/\s+/g, ' ');
	const content = block => toText(block?.attributes.content);
	const children = (block, name) => block.innerBlocks.filter(b => b.name === 'core/' + name);
	const flatten = blocks => blocks.flatMap(b => [b, ...flatten(b.innerBlocks)]);
	const hasList = block => block.innerBlocks.some(child => child.name === 'core/list' || hasList(child));
	function scheduleHeadings(row) {
		return children(row, 'column')
			.filter(col => children(col, 'paragraph').some(b => content(b)))
			.map(col => content(children(col, 'heading')[0]))
			.filter(Boolean);
	}

	function validLink(link, anchors) {
		const url = (link || '').trim();
		if (url.startsWith('#')) return url.length > 1 && anchors.has(url.slice(1));
		if (/^mailto:[^\s@]+@[^\s@]+$/i.test(url)) return true;
		if (!/^https?:\/\/\S+$/i.test(url)) return false;
		try {
			return Boolean(new URL(url).hostname);
		} catch {
			return false;
		}
	}

	let messageTimer, busy = false;
	const editor = () => wp.data.select('core/editor');
	const blocks = () => wp.data.select('core/block-editor');
	const edit = () => wp.data.dispatch('core/block-editor');

	function announce(text) {
		clearTimeout(messageTimer);
		$('message').textContent = text;
		messageTimer = setTimeout(() => { $('message').textContent = ''; }, 5000);
	}

	function focusBlock(block) {
		if (!block) return;
		if (small()) setGuide(false);
		edit().selectBlock(block.clientId);
	}

	function insert(block) {
		if (!blocks().canInsertBlockType(block.name)) {
			announce('Switch to the visual editor to insert blocks.');
			return;
		}
		edit().insertBlock(block, blocks().getBlockCount());
		if (small()) setGuide(false);
	}

	function insertSchedule() {
		const create = wp.blocks.createBlock;
		const column = (time, text) => create('core/column', {}, [
			create('core/heading', {level: 3, content: time}),
			create('core/paragraph', {content: text}),
		]);
		insert(create('core/columns', {anchor: 'schedule'}, [
			column('10 am', 'Meet at the harbor.'),
			column('Noon', 'Share your sketches.'),
		]));
	}

	const missions = [
		{
			title: 'Make it yours',
			intro: 'Give this sketch club a new identity. Edit the page directly on the canvas.',
			checks: ['Rename ' + template.dataset.title + '.', 'Rewrite the introduction below the image.'],
			test: ({title, intro}) => [title && title !== template.dataset.title,
				content(intro) && content(intro) !== template.dataset.intro],
			hint: 'Click the big page title and type a new name. In the first paragraph, invite a friend to a place you know.',
			guide: 'https://wordpress.org/documentation/article/wordpress-block-editor/',
		},
		{
			title: 'Build a packing list',
			intro: 'Help new members pack for the walk. Find the list under What to bring.',
			checks: ['Write at least three items in one list.'],
			test: ({lists}) => [lists.some(list => children(list, 'list-item').filter(item => content(item)).length >= 3)],
			action: 'Find list',
			run: ({lists}) => focusBlock(lists[0]),
			available: ({lists}) => lists.length,
			hint: 'Click after “A sketchbook” and press Enter to add an item. Repeat for the third item. To start over, type /list in an empty paragraph.',
			guide: 'https://wordpress.org/documentation/article/list-block/',
		},
		{
			title: 'Color a section',
			intro: 'Make the packing list stand out. Give its Group block a background color.',
			checks: ['Set a background on the group that contains a list.'],
			test: ({groups}) => [groups.some(({attributes: a}) => a.backgroundColor || a.style?.color?.background)],
			action: 'Select group',
			run: ({groups}) => focusBlock(groups[0]),
			available: ({groups}) => groups.length,
			hint: 'Select the group. Open Settings in the editor toolbar, then Block → Styles → Color → Background. Choose a color that keeps the text easy to read. If needed, use List View to group the list first.',
			guide: 'https://wordpress.org/documentation/article/group-block/',
		},
		{
			title: 'Plan the day',
			intro: 'Build a two-column schedule. Use the starter layout or create your own Columns block.',
			checks: ['Give each of two columns a heading and a paragraph.', 'Write two distinct headings of your own.'],
			test: ({columns}) => {
				const headings = columns.map(scheduleHeadings);
				return [headings.some(names => names.length >= 2),
					headings.some(names => new Set(names.filter(name => !['10 am', 'Noon'].includes(name))).size >= 2)];
			},
			action: 'Insert schedule',
			run: insertSchedule,
			available: ({columns}) => !columns.length,
			hint: 'Select Insert schedule, then change “10 am” and “Noon” to two different times. On a phone, the columns stack vertically.',
			guide: 'https://wordpress.org/documentation/article/columns-block/',
		},
		{
			title: 'Invite visitors',
			intro: 'End with a button that tells readers what to do next.',
			checks: ['Write a button label.', 'Link that button to a web address, email or section.'],
			test: ({buttons, anchors}) => [buttons.some(b => toText(b.attributes.text)), buttons.some(b =>
				toText(b.attributes.text) && validLink(b.attributes.url, anchors))],
			action: 'Insert button',
			run: () => insert(wp.blocks.createBlock('core/buttons', {}, [wp.blocks.createBlock('core/button')])),
			available: ({buttons}) => !buttons.length,
			hint: 'Type “See the schedule” in the button. Select Link in its toolbar, enter #schedule and press Enter. The starter schedule includes this anchor. For your own layout, set its HTML anchor to schedule under Advanced.',
			guide: 'https://wordpress.org/documentation/article/buttons-block/',
		},
	];

	function snapshot() {
		const top = blocks().getBlocks();
		const imageIndex = top.findIndex(b => b.name === 'core/image');
		const tree = flatten(top);
		const ofType = name => tree.filter(b => b.name === 'core/' + name);
		return {
			title: editor().getEditedPostAttribute('title')?.trim(),
			intro: top.find((b, i) => i > imageIndex && b.name === 'core/paragraph'),
			lists: ofType('list'), groups: ofType('group').filter(hasList),
			columns: ofType('columns'), buttons: ofType('button'),
			anchors: new Set(tree.map(block => block.attributes.anchor)),
		};
	}

	function setGuide(open) {
		$('collapse').setAttribute('aria-expanded', String(open));
		$('collapse').textContent = open ? 'Hide guide' : 'Show guide';
		root.querySelector('aside').classList.toggle('collapsed', !open);
	}
	$('collapse').onclick = () => setGuide($('collapse').getAttribute('aria-expanded') !== 'true');

	function selectMission(index) {
		$('choose').value = index;
		rows.forEach(({toggle, task}, i) => {
			const open = i === index;
			toggle.setAttribute('aria-expanded', String(open));
			toggle.setAttribute('aria-disabled', String(open));
			task.hidden = !open;
		});
		if (small()) root.querySelector('aside').scrollTop = 0;
		else rows[index].task.scrollIntoView({block: 'nearest'});
	}
	$('choose').onchange = () => selectMission(Number($('choose').value));

	const rows = missions.map((mission, i) => {
		const row = $('mission').content.firstElementChild.cloneNode(true);
		const find = selector => row.querySelector(selector);
		const toggle = find('.mission-toggle');
		const task = find('.task');
		task.id = 'task-' + i;
		toggle.setAttribute('aria-controls', task.id);
		find('.label').textContent = mission.title;
		find('.number').textContent = i + 1;
		$('choose').add(new Option((i + 1) + '. ' + mission.title, i));
		toggle.onclick = () => { if (task.hidden) selectMission(i); };
		find('p').textContent = mission.intro;
		const checks = mission.checks.map(text => {
			const check = document.createElement('li');
			check.textContent = text;
			find('ul').append(check);
			return check;
		});
		find('details p').textContent = mission.hint;
		find('a').href = mission.guide;
		let action;
		if (mission.action) {
			action = document.createElement('button');
			action.textContent = mission.action;
			action.disabled = true;
			action.onclick = () => mission.run(snapshot());
			find('.actions').append(action);
		}
		const next = find('.next');
		next.onclick = () => {
			const index = rows.findIndex(({row}, j) => j > i && !row.classList.contains('done'));
			const target = index < 0 ? rows.findIndex(({row}) => !row.classList.contains('done')) : index;
			if (target < 0) return $('preview').click();
			selectMission(target);
			(small() ? $('choose') : rows[target].toggle).focus();
		};
		const segment = document.createElement('span');
		$('progress').append(segment);
		$('missions').append(row);
		return {toggle, row, task, checks, action, next, segment};
	});
	selectMission(0);

	function controls(enabled) {
		$('preview').disabled = $('save').disabled = !enabled || busy;
		if (!enabled || busy) {
			previous = null;
			rows.forEach(({action}) => { if (action) action.disabled = true; });
		}
	}

	let previous;
	function update() {
		const post = editor();
		const valid = Number(post.getCurrentPostId()) === project && post.getCurrentPostType() === 'page';
		const draft = post.getCurrentPostAttribute('status') === 'draft';
		$('download').disabled = !valid;
		controls(valid && draft && !post.isSavingPost());
		$('resume').hidden = valid;
		$('notice').hidden = valid && draft;
		if (!valid) $('notice').textContent = 'Return to the project page to resume your missions.';
		else if (!draft) $('notice').textContent = 'This page is no longer a draft. Switch it back to draft in the editor or download the blocks.';
		if (!valid) {
			previous = null;
			return;
		}
		const documentState = [blocks().getBlocks(), post.getEditedPostAttribute('title'), $('save').disabled];
		if (previous && documentState.every((value, i) => value === previous[i])) return;
		previous = documentState;
		const data = snapshot();
		let count = 0;
		rows.forEach(({row, toggle, action, checks, next, segment}, i) => {
			const mission = missions[i];
			const result = mission.test(data).map(Boolean);
			checks.forEach((check, j) => {
				check.classList.toggle('passed', result[j]);
				check.setAttribute('aria-label', (result[j] ? 'Complete. ' : 'To do. ') + mission.checks[j]);
			});
			const done = result.every(Boolean);
			if (done) count++;
			if (action) action.disabled = $('save').disabled || !mission.available(data);
			row.classList.toggle('done', done);
			segment.classList.toggle('done', done);
			$('choose').options[i].textContent = (i + 1) + '. ' + mission.title + (done ? ' (complete)' : '');
			toggle.setAttribute('aria-label', mission.title + (done ? ', complete' : ''));
			next.hidden = !done;
		});
		const complete = count === rows.length;
		$('finish').hidden = !complete;
		const summary = count + ' of ' + rows.length;
		if ($('progress-count').textContent !== summary) {
			$('progress-count').textContent = summary;
			announce(complete ? 'All missions complete. Preview your page!' : summary + ' missions complete.');
		}
		rows.forEach(({next}) => { next.firstChild.nodeValue = complete ? 'Preview page ' : 'Next mission '; });
	}

	// Read Gutenberg's actual document, including undo/redo and changes made via List View.
	let tick;
	const projectURL = location.href;
	$('resume').onclick = () => { location.href = projectURL; };
	$('skip').onclick = () => {
		if (small()) setGuide(false);
		const first = blocks().getBlocks()[0];
		if (first) focusBlock(first);
	};

	function sync() {
		tick = 0;
		if (editor().getCurrentPostId() && blocks()) {
			update();
		}
	}
	wp.data.dispatch('core/preferences').setDefaults('core/edit-post', {welcomeGuide: false});
	wp.data.subscribe(() => {
		if (!tick) tick = requestAnimationFrame(sync);
	});
	sync();

	async function save() {
		if (busy || $('save').disabled) return false;
		const post = editor();
		if (Number(post.getCurrentPostId()) !== project || post.getEditedPostAttribute('status') !== 'draft' || post.isPostSavingLocked()) {
			announce('Save is unavailable. Check the draft in the editor.');
			return false;
		}
		busy = true;
		controls(false);
		try {
			if (post.isEditedPostDirty()) {
				await wp.data.dispatch('core/editor').savePost();
				if (!post.didPostSaveRequestSucceed() || post.isEditedPostDirty()) throw new Error();
			}
			announce('Draft saved in this Playground.');
			return true;
		} catch {
			announce('Could not save. Check the editor and try again.');
			return false;
		} finally {
			busy = false;
			update();
		}
	}
	$('save').onclick = save;
	const viewer = $('viewer');
	const preview = viewer.querySelector('iframe');
	$('preview').onclick = async () => {
		if (!await save()) return;
		preview.src = template.dataset.preview;
		viewer.showModal();
	};
	$('phone').onclick = () => {
		const mobile = viewer.classList.toggle('mobile');
		$('phone').setAttribute('aria-pressed', String(mobile));
	};
	$('close').onclick = () => viewer.close();
	viewer.onclose = () => preview.removeAttribute('src');
	$('download').onclick = () => {
		const url = URL.createObjectURL(new Blob([editor().getEditedPostContent()], {type: 'text/plain;charset=utf-8'}));
		const a = document.createElement('a');
		a.href = url;
		a.download = 'page-blocks.txt';
		a.click();
		setTimeout(() => URL.revokeObjectURL(url), 30000);
	};
});
