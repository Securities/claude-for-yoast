const cache = new Map();

const cacheKey = (type, contentHash, currentValue) =>
	`${type}|${contentHash}|${currentValue}`;

const hash = (s) => {
	let h = 0;
	for (let i = 0; i < s.length; i++) {
		h = ((h << 5) - h) + s.charCodeAt(i);
		h |= 0;
	}
	return String(h);
};

export async function fetchSuggestions({ type, postId, currentValue, focusKeyphrase, contentText }) {
	const key = cacheKey(type, hash(contentText) + '|' + (focusKeyphrase || ''), currentValue || '');
	if (cache.has(key)) {
		return cache.get(key);
	}

	const { restUrl, nonce } = window.claudeForYoast || {};
	if (!restUrl) {
		throw new Error('Claude for Yoast: REST URL not configured');
	}

	const res = await fetch(restUrl, {
		method: 'POST',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': nonce,
		},
		body: JSON.stringify({
			type,
			post_id: postId,
			current_value: currentValue || '',
			focus_keyphrase: focusKeyphrase || '',
		}),
	});

	const data = await res.json().catch(() => ({}));

	if (!res.ok) {
		const msg = data?.message || `Request failed (${res.status})`;
		throw new Error(msg);
	}

	const suggestions = Array.isArray(data?.suggestions) ? data.suggestions : [];
	cache.set(key, suggestions);
	return suggestions;
}
