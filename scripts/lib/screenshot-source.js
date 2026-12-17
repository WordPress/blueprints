import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { isDeepStrictEqual } from 'node:util';

export function screenshotSource(env = process.env) {
	let head;
	if (env.GITHUB_EVENT_PATH) {
		try {
			const event = JSON.parse(readFileSync(env.GITHUB_EVENT_PATH, 'utf8'));
			head = event?.pull_request?.head;
		} catch {
			// A local run may not have a readable GitHub Actions event.
		}
	}

	const fromPullRequest = typeof head?.repo?.full_name === 'string' && typeof head?.sha === 'string';
	return {
		repo: env.BLUEPRINTS_RAW_REPO || (fromPullRequest && head.repo.full_name) || 'WordPress/blueprints',
		ref: env.BLUEPRINTS_RAW_REF || (fromPullRequest && head.sha) || 'trunk',
	};
}

// Changing gallery labels doesn't change the site rendered in Playground.
export function onlyCategoriesChanged(file, baseRef) {
	if (!baseRef) return false;
	try {
		const before = JSON.parse(execFileSync('git', ['show', `origin/${baseRef}:${file}`], {
			encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'],
		}));
		const after = JSON.parse(readFileSync(file, 'utf8'));
		delete before.meta?.categories;
		delete after.meta?.categories;
		return isDeepStrictEqual(before, after);
	} catch {
		// New files or an unavailable base revision still need a preview.
		return false;
	}
}
