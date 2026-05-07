import { createRoot } from '@wordpress/element';
import { ClaudeButton } from '../components/ClaudeButton';
import { getFocusKeyphrase } from '../store';

const MOUNTED_ATTR = 'data-cfy-keyphrase-mounted';

const SELECTORS = [
	// Yoast 27.x block editor sidebar — keyphrase input
	'#focus-keyword-input',
	'#focus-keyphrase-input',
	'input[id^="focus-keyword-input"]',
	'input[id^="focus-keyphrase-input"]',
	// Yoast classic-editor metabox (legacy + 27.x)
	'#yoast_wpseo_focuskw_text_input',
	'#focus-keyword-input-metabox',
];

// Yoast Free does not render a visible focus-keyphrase UI on the term edit screen
// (only SEO title + meta description). Skip the injector entirely on term screens
// so we don't mount an orphan button next to a hidden input.
function isTermScreen() {
	const ctx = (typeof window !== 'undefined' && window.claudeForYoast?.context) || null;
	return ctx?.kind === 'term';
}

function findKeyphraseInput() {
	for (const sel of SELECTORS) {
		const el = document.querySelector(sel);
		if (el) return el;
	}
	return null;
}

function mountButton(input) {
	if (!input || input.getAttribute(MOUNTED_ATTR)) return;
	input.setAttribute(MOUNTED_ATTR, '1');

	// Find a stable parent row to append into.
	const row = input.closest('label, .yoast-field-group, .yoast-field-group__inline, div') || input.parentElement;
	if (!row) return;

	const host = document.createElement('span');
	host.className = 'cfy-keyphrase-host';
	row.appendChild(host);

	const root = createRoot(host);
	root.render(
		<ClaudeButton type="keyphrase" getCurrentValue={getFocusKeyphrase} />
	);
}

let observer = null;
let attempts = 0;
const MAX_ATTEMPTS = 60; // ~30s of observing

function tryMount() {
	const input = findKeyphraseInput();
	if (input) {
		mountButton(input);
		return true;
	}
	return false;
}

function start() {
	if (tryMount()) return;

	observer = new MutationObserver(() => {
		attempts += 1;
		if (tryMount() || attempts >= MAX_ATTEMPTS) {
			observer?.disconnect();
			observer = null;
			if (attempts >= MAX_ATTEMPTS && !findKeyphraseInput()) {
				// eslint-disable-next-line no-console
				console.warn('[claude-for-yoast] keyphrase input not found after 30s — selectors may need updating');
			}
		}
	});

	observer.observe(document.body, { childList: true, subtree: true });
}

if (isTermScreen()) {
	// Intentionally do nothing — no keyphrase UI on term screens in Yoast Free.
} else if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', start, { once: true });
} else {
	start();
}
