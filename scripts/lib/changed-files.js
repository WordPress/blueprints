import fs from 'node:fs';

// Reads a newline-separated list from $NAME, or from the file at $NAME_PATH.
function readFileList(name) {
	const inline = process.env[name];
	const listPath = process.env[`${name}_PATH`];

	if (!inline && !listPath) {
		return null;
	}

	return (inline || fs.readFileSync(listPath, 'utf8'))
		.split(/\r?\n/)
		.filter(Boolean);
}

export function getChangedFiles() {
	const changedFiles = readFileList('CHANGED_FILES');
	if (!changedFiles) {
		throw new Error(
			'CHANGED_FILES_PATH or CHANGED_FILES must be provided.',
		);
	}

	return changedFiles;
}

// Files the pull request creates. Renamed files are not included.
export function getAddedFiles() {
	return readFileList('ADDED_FILES') ?? [];
}

export function getTouchedBlueprintDirectories(changedFiles = getChangedFiles()) {
	const blueprintDirs = new Set();

	for (const changedFile of changedFiles) {
		const match = changedFile.match(/^(blueprints\/[^/]+)(?:\/|$)/);
		// A directory that was deleted or renamed away has nothing left to validate.
		if (match && fs.existsSync(match[1])) {
			blueprintDirs.add(match[1]);
		}
	}

	return [...blueprintDirs].sort();
}
