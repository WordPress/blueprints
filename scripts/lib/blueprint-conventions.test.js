import assert from 'node:assert/strict';
import test from 'node:test';

import {
	findAuthorMismatch,
	findDuplicateErrors,
	findMetadataErrors,
	fingerprintBlueprint,
	readGalleryBlueprints,
} from './blueprint-conventions.js';

const original = {
	path: 'blueprints/original/blueprint.json',
	blueprint: {
		meta: { title: 'Coffee Shop', author: 'octocat' },
		landingPage: '/shop/',
		steps: [{ step: 'login', username: 'admin' }],
	},
};

const gallery = [fingerprintBlueprint(original.path, original.blueprint)];

function findDuplicates(blueprint) {
	return findDuplicateErrors(
		'blueprints/new/blueprint.json',
		blueprint,
		gallery,
	);
}

test('accepts a Blueprint with a title and an author', () => {
	assert.deepEqual(findMetadataErrors(original.blueprint), []);
});

test('rejects a missing or malformed meta object', () => {
	for (const blueprint of [{}, { meta: null }, { meta: [] }, null]) {
		assert.equal(findMetadataErrors(blueprint).length, 1);
	}
});

test('rejects empty or missing required meta fields', () => {
	assert.equal(findMetadataErrors({ meta: {} }).length, 2);
	assert.equal(
		findMetadataErrors({ meta: { title: ' ', author: 'octocat' } }).length,
		1,
	);
});

test('detects a copy that only changes meta, $schema and key order', () => {
	const errors = findDuplicates({
		$schema: 'https://playground.wordpress.net/blueprint-schema.json',
		steps: [{ username: 'admin', step: 'login' }],
		landingPage: '/shop/',
		meta: { title: 'Tea Shop', author: 'hubot' },
	});

	assert.equal(errors.length, 1);
	assert.match(errors[0], /copy of blueprints\/original\/blueprint\.json/);
});

test('detects copies that contain nothing but meta', () => {
	const errors = findDuplicateErrors(
		'blueprints/new/blueprint.json',
		{ meta: { title: 'B', author: 'octocat' } },
		[
			fingerprintBlueprint('blueprints/empty/blueprint.json', {
				meta: { title: 'A', author: 'octocat' },
			}),
		],
	);

	assert.equal(errors.length, 1);
	assert.match(errors[0], /copy of blueprints\/empty\/blueprint\.json/);
});

test('detects a reused title regardless of case and spacing', () => {
	const errors = findDuplicates({
		meta: { title: '  coffee   SHOP ', author: 'hubot' },
		landingPage: '/tea/',
	});

	assert.equal(errors.length, 1);
	assert.match(errors[0], /meta\.title/);
});

test('accepts a Blueprint with its own title and content', () => {
	assert.deepEqual(
		findDuplicates({
			...original.blueprint,
			meta: { title: 'Tea Shop', author: 'hubot' },
			landingPage: '/tea/',
		}),
		[],
	);
});

test('does not compare a Blueprint with itself', () => {
	assert.deepEqual(
		findDuplicateErrors(original.path, original.blueprint, gallery),
		[],
	);
});

test('compares the author with the pull request opener, ignoring case', () => {
	assert.equal(findAuthorMismatch(original.blueprint, 'OctoCat'), null);
	assert.match(findAuthorMismatch(original.blueprint, 'hubot'), /hubot/);
});

test('rejects required meta fields that are not strings', () => {
	assert.equal(
		findMetadataErrors({ meta: { title: 42, author: ['octocat'] } }).length,
		2,
	);
});

test('reports a reused title and copied content together', () => {
	assert.equal(findDuplicates(original.blueprint).length, 2);
});

test('skips the author comparison without a pull request author', () => {
	for (const pullRequestAuthor of [undefined, '', '  ']) {
		assert.equal(
			findAuthorMismatch(original.blueprint, pullRequestAuthor),
			null,
		);
	}
});

test('reads an empty gallery from a missing directory', () => {
	assert.deepEqual(readGalleryBlueprints('does-not-exist'), []);
});
