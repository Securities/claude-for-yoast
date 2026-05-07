import { select, dispatch } from '@wordpress/data';

const CORE_EDITOR = 'core/editor';
const YOAST = 'yoast-seo/editor';

export function getPostId() {
	try {
		return select(CORE_EDITOR)?.getCurrentPostId?.() || 0;
	} catch (e) {
		return 0;
	}
}

export function getPlainPostText() {
	try {
		const html = select(CORE_EDITOR)?.getEditedPostContent?.() || '';
		const tmp = document.createElement('div');
		tmp.innerHTML = html;
		const text = tmp.textContent || tmp.innerText || '';
		return text.replace(/\s+/g, ' ').trim();
	} catch (e) {
		return '';
	}
}

// Returns { post_id } on a post/page screen, { term_id, taxonomy } on a term screen,
// or null if neither is available.
export function getEntityRef() {
	const ctx = (typeof window !== 'undefined' && window.claudeForYoast?.context) || null;

	// Prefer the live core/editor post id (handles Gutenberg's autosave/draft id changes).
	const livePostId = getPostId();
	if (livePostId) {
		return { post_id: livePostId };
	}

	// Fall back to whatever PHP localized — covers Composer / classic-editor pages where core/editor isn't loaded.
	if (ctx?.kind === 'post' && ctx.post_id) {
		return { post_id: ctx.post_id };
	}

	if (ctx?.kind === 'term' && ctx.term_id) {
		return { term_id: ctx.term_id, taxonomy: ctx.taxonomy };
	}

	return null;
}

export function getFocusKeyphrase() {
	try {
		return select(YOAST)?.getFocusKeyphrase?.() || '';
	} catch (e) {
		return '';
	}
}

export function setFocusKeyphrase(value) {
	const d = dispatch(YOAST);
	if (d?.setFocusKeyword) {
		d.setFocusKeyword(value);
	} else if (d?.updateData) {
		d.updateData({ focusKeyword: value });
	}
}

export function getSeoTitle() {
	try {
		return select(YOAST)?.getSeoTitle?.() || '';
	} catch (e) {
		return '';
	}
}

export function setSeoTitle(value) {
	const d = dispatch(YOAST);
	if (d?.updateData) {
		d.updateData({ snippetEditorTitle: value, title: value });
	}
	if (d?.updateAnalysisData) {
		d.updateAnalysisData();
	}
}

export function getMetaDescription() {
	try {
		return select(YOAST)?.getMetaDescription?.() || '';
	} catch (e) {
		return '';
	}
}

export function setMetaDescription(value) {
	const d = dispatch(YOAST);
	if (d?.updateData) {
		d.updateData({ snippetEditorDescription: value, description: value });
	}
	if (d?.updateAnalysisData) {
		d.updateAnalysisData();
	}
}
