// Gallery rules that the Blueprint JSON schema cannot express.

import fs from 'node:fs';
import path from 'node:path';

import { readJson } from './json-validation.js';

const REQUIRED_META_FIELDS = ['title', 'author'];

function isObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value);
}

function isFilledString(value) {
	return typeof value === 'string' && value.trim() !== '';
}

export function findMetadataErrors(blueprint) {
	if (!isObject(blueprint?.meta)) {
		return [
			'Blueprints in this gallery need a top-level "meta" object with a "title" and an "author". See CONTRIBUTING.md.',
		];
	}

	return REQUIRED_META_FIELDS.filter(
		(field) => !isFilledString(blueprint.meta[field]),
	).map(
		(field) =>
			`"meta.${field}" is required and must be a non-empty string.`,
	);
}

function sortKeys(value) {
	if (Array.isArray(value)) {
		return value.map(sortKeys);
	}

	if (!isObject(value)) {
		return value;
	}

	return Object.fromEntries(
		Object.keys(value)
			.sort()
			.map((key) => [key, sortKeys(value[key])]),
	);
}

// What a Blueprint does, regardless of how it is described or formatted.
function contentFingerprint(blueprint) {
	if (!isObject(blueprint)) {
		return null;
	}

	const { $schema, meta, ...content } = blueprint;
	return JSON.stringify(sortKeys(content));
}

function titleFingerprint(blueprint) {
	const title = blueprint?.meta?.title;
	return isFilledString(title)
		? title.trim().replace(/\s+/g, ' ').toLowerCase()
		: null;
}

// What duplicate detection compares, computed once per Blueprint.
export function fingerprintBlueprint(blueprintPath, blueprint) {
	return {
		path: blueprintPath,
		content: contentFingerprint(blueprint),
		title: titleFingerprint(blueprint),
	};
}

export function findDuplicateErrors(blueprintPath, blueprint, gallery) {
	const { content, title } = fingerprintBlueprint(blueprintPath, blueprint);
	const errors = [];

	for (const other of gallery) {
		if (other.path === blueprintPath) {
			continue;
		}

		if (content && other.content === content) {
			errors.push(
				`This Blueprint is a copy of ${other.path}: everything except "meta" is identical.`,
			);
		}

		if (title && other.title === title) {
			errors.push(
				`"meta.title" is already used by ${other.path}. Choose a unique title so the gallery entries can be told apart.`,
			);
		}
	}

	return errors;
}

export function findAuthorMismatch(blueprint, pullRequestAuthor) {
	const author = blueprint?.meta?.author;

	// A missing author is already reported by findMetadataErrors().
	if (
		!isFilledString(author) ||
		!isFilledString(pullRequestAuthor) ||
		author.toLowerCase() === pullRequestAuthor.toLowerCase()
	) {
		return null;
	}

	return `"meta.author" is "${author}", but this pull request was opened by "${pullRequestAuthor}". Set it to your GitHub username, unless you are submitting on behalf of someone else.`;
}

export function readGalleryBlueprints(rootDir = 'blueprints') {
	if (!fs.existsSync(rootDir)) {
		return [];
	}

	const blueprints = [];

	for (const entry of fs.readdirSync(rootDir, { withFileTypes: true })) {
		const blueprintPath = path.posix.join(
			rootDir,
			entry.name,
			'blueprint.json',
		);
		if (!entry.isDirectory() || !fs.existsSync(blueprintPath)) {
			continue;
		}

		try {
			blueprints.push(
				fingerprintBlueprint(blueprintPath, readJson(blueprintPath)),
			);
		} catch {
			// Invalid JSON is reported when its own directory is validated.
		}
	}

	return blueprints;
}
