import { addFilter } from '@wordpress/hooks';
import { createElement } from '@wordpress/element';
import { ClaudeButton } from '../components/ClaudeButton';
import { getSeoTitle, getMetaDescription } from '../store';

addFilter(
	'yoast.replacementVariableEditor.additionalButtons',
	'claude-for-yoast/title-and-meta',
	(buttons, ctx) => {
		const fieldType = ctx?.type;
		if (fieldType === 'title') {
			return [
				...buttons,
				createElement(ClaudeButton, {
					key: 'cfy-title-' + (ctx.fieldId || 'default'),
					type: 'seo_title',
					getCurrentValue: getSeoTitle,
				}),
			];
		}
		if (fieldType === 'description') {
			return [
				...buttons,
				createElement(ClaudeButton, {
					key: 'cfy-desc-' + (ctx.fieldId || 'default'),
					type: 'meta_description',
					getCurrentValue: getMetaDescription,
				}),
			];
		}
		return buttons;
	}
);
