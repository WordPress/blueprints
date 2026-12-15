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
