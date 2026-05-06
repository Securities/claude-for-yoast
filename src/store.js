import { select, dispatch } from '@wordpress/data';

const CORE_EDITOR = 'core/editor';
const YOAST = 'yoast-seo/editor';

export function getPostId() {
	return select(CORE_EDITOR).getCurrentPostId();
}

export function getPlainPostText() {
	const html = select(CORE_EDITOR).getEditedPostContent() || '';
	const tmp = document.createElement('div');
	tmp.innerHTML = html;
	const text = tmp.textContent || tmp.innerText || '';
	return text.replace(/\s+/g, ' ').trim();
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
