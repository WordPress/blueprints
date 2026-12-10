import assert from 'node:assert/strict';
import test from 'node:test';

import { reportError, reportWarning } from './json-validation.js';

test('escapes workflow command properties and messages', (t) => {
	const previous = process.env.GITHUB_ACTIONS;
	process.env.GITHUB_ACTIONS = 'true';
	t.after(() => {
		if (previous === undefined) {
			delete process.env.GITHUB_ACTIONS;
		} else {
			process.env.GITHUB_ACTIONS = previous;
		}
	});
	const log = t.mock.method(console, 'log', () => {});

	reportError('blueprints/a,line=1::b%/blueprint.json', 'one: 1, 100%\ntwo');
	reportWarning('blueprints/a:b/blueprint.json', 'careful');

	assert.deepEqual(
		log.mock.calls.map((call) => call.arguments[0]),
		[
			'::error file=blueprints/a%2Cline=1%3A%3Ab%25/blueprint.json::one: 1, 100%25%0Atwo',
			'::warning file=blueprints/a%3Ab/blueprint.json::careful',
		],
	);
});
