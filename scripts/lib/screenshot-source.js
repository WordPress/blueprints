import { readFileSync } from 'node:fs';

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
