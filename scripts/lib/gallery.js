export function normalize(text) {
	return text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '')
		.replace(/[-_\s]+/g, ' ').trim();
}

export function readPage(params) {
	const page = Number(params.get('page'));
	return Number.isSafeInteger(page) && page > 0 ? page : 1;
}

export function writeParams(params, values) {
	for (const [key, value] of Object.entries(values)) {
		if (value) params.set(key, value);
		else params.delete(key);
	}
}

export const pageSize = 24;

export function paginate(entries, requestedPage) {
	const pages = Math.ceil(entries.length / pageSize);
	const page = Math.min(requestedPage, pages || 1);
	const start = (page - 1) * pageSize;
	return { page, pages, visible: entries.slice(start, start + pageSize) };
}
