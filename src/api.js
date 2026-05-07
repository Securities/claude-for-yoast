const cache = new Map();

const entityKey = (ref) => {
	if (!ref) return 'none';
	if (ref.post_id) return `p${ref.post_id}`;
	if (ref.term_id) return `t${ref.term_id}|${ref.taxonomy || ''}`;
	return 'none';
};

const cacheKey = (type, entity, contentHash, currentValue) =>
	`${type}|${entity}|${contentHash}|${currentValue}`;

const hash = (s) => {
	let h = 0;
	for (let i = 0; i < s.length; i++) {
		h = ((h << 5) - h) + s.charCodeAt(i);
		h |= 0;
	}
	return String(h);
};

export async function fetchSuggestions({ type, entityRef, currentValue, focusKeyphrase, contentText }) {
	// Cache only for posts: client has the full post body locally so the contentHash is meaningful.
	// For terms, content is assembled server-side from the term's name/description/recent posts —
	// the client can't tell when that changed, so caching would serve stale suggestions.
	const cacheable = !!entityRef?.post_id;
	const key = cacheable
		? cacheKey(
			type,
			entityKey(entityRef),
			hash(contentText || '') + '|' + (focusKeyphrase || ''),
			currentValue || ''
		)
		: null;
	if (key && cache.has(key)) {
		return cache.get(key);
	}

	const { restUrl, nonce } = window.claudeForYoast || {};
	if (!restUrl) {
		throw new Error('Claude for Yoast: REST URL not configured');
	}

	const body = {
		type,
		current_value: currentValue || '',
		focus_keyphrase: focusKeyphrase || '',
	};
	if (entityRef?.post_id) {
		body.post_id = entityRef.post_id;
	} else if (entityRef?.term_id) {
		body.term_id = entityRef.term_id;
		body.taxonomy = entityRef.taxonomy || '';
	}

	const res = await fetch(restUrl, {
		method: 'POST',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': nonce,
		},
		body: JSON.stringify(body),
	});

	const data = await res.json().catch(() => ({}));

	if (!res.ok) {
		const msg = data?.message || `Request failed (${res.status})`;
		throw new Error(msg);
	}

	const suggestions = Array.isArray(data?.suggestions) ? data.suggestions : [];
	if (key) {
		cache.set(key, suggestions);
	}
	return suggestions;
}
