'use strict';

// The first three entries follow the original Contributor Task Cards teams and time estimates.
const missions = [
	{
		team: 'Documentation', title: 'Improve a help article', minutes: 20, level: 'First contribution',
		art: 'docs', contact: 'Docs table lead',
		start: 'Rewrite a vague instruction so a new WordPress user can follow it without guessing.',
		example: [
			['Before', '“Open the list.”'],
			['After', '“Select Document Overview at the top left of the editor, then choose List View.”'],
		],
		done: 'Use List View to move the second paragraph to the top. Write the steps you took and name each control.',
		url: 'https://wordpress.org/documentation/article/list-view/', source: 'List View guide',
		write: 'Write your suggestion',
		fields: [
			['Instruction to improve', 'Move the second paragraph to the top.'],
			['Your clearer version', 'Name the control, where to find it and what to do next.'],
			['Why this helps', 'What could a beginner miss in the original?'],
		],
		check: 'A partner can follow my steps without extra help.',
		next: 'These sample lines are fictional. For a real issue, include the article URL and section, check for an existing report and ask a Docs contributor to review your change.',
		guide: 'https://make.wordpress.org/docs/handbook/workflows/reporting-an-issue/', link: 'How to report a docs issue',
	},
	{
		team: 'Polyglots', title: 'Translate a label', minutes: 15, level: 'First contribution',
		art: 'translate', contact: 'Translation editor for your locale',
		start: 'Translate an editor control into a language you know. Make its purpose clear in very little space.',
		example: [
			['English action', '“Save draft”'],
			['Brazilian Portuguese', '“Salvar rascunho” describes an action. “Salvo” tells you it already happened.'],
		],
		done: 'Find “List View” in Document Overview. Draft a label in your language. Compare it with the terms in your locale’s glossary on WordPress.org.',
		url: 'https://translate.wordpress.org/', source: 'Find your locale',
		write: 'Draft your translation',
		fields: [
			['Language and locale', 'For example, Portuguese (Brazil) · pt_BR'],
			['Source label and context', 'Where does List View appear? What does it show?'],
			['Suggested translation', 'Keep the label short.'],
			['Reason for your choice', 'Which glossary term or local convention did you follow?'],
		],
		check: 'I checked the context, spelling and locale glossary.',
		next: 'Ask a speaker of your language to try the label. For a real project, look for a string that still needs a suggestion. Keep placeholders intact and ask a locale editor for review.',
		guide: 'https://make.wordpress.org/polyglots/handbook/translating/how-to-translate/', link: 'How to suggest a translation',
	},
	{
		team: 'Test', title: 'Test the block editor', minutes: 35, level: 'Some experience',
		art: 'test', contact: 'Test table lead',
		start: 'Run a repeatable check in the block editor. A result that matches expectations is useful too.',
		example: [
			['Action', 'Move a paragraph up in List View.'],
			['Observation', 'The second paragraph moved above the first. Its text stayed the same.'],
		],
		done: 'In List View, open the first paragraph’s menu and choose Duplicate. Check the copy’s position and text. Choose Undo and compare the result with your starting point.',
		url: 'https://wordpress.org/documentation/article/list-view/', source: 'Explore List View controls',
		write: 'Write your test report',
		fields: [
			['Test environment', 'WordPress version, browser and operating system'],
			['Steps to reproduce', 'Start with the contents of the post. Use one step per line.'],
			['Expected result', 'What should Duplicate and Undo do?'],
			['Actual result', 'What happened? Did it happen again on a second attempt?'],
		],
		check: 'A partner has enough detail to repeat my test.',
		next: 'Ask a tester to repeat the steps. To help on an actual Gutenberg ticket, use its requested version and instructions. Share only relevant results in that ticket.',
		guide: 'https://make.wordpress.org/test/handbook/get-setup-for-testing/test-gutenberg-with-playground/', link: 'How to test a Gutenberg ticket',
	},
];

function mentorMission(card) {
	return {
		...card, art: 'mentor', source: card.url ? new URL(card.url).hostname : '', write: 'Write your draft',
		fields: [
			['What you tried', 'What did you work on? Include the steps someone else can repeat.'],
			['Your contribution', 'Write your proposed change or your observations.'],
			['Question for your reviewer', 'What would you like feedback on?'],
		],
		check: 'I compared my work with the goal on the task card.',
		next: 'Review your draft with the person who shared this task before sending anything to a public project.',
	};
}
