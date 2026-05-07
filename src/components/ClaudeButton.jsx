import { useState, useRef, useCallback } from '@wordpress/element';
import { Spinner, Popover, Button } from '@wordpress/components';
import { fetchSuggestions } from '../api';
import {
	getEntityRef,
	getPlainPostText,
	getFocusKeyphrase,
	setFocusKeyphrase,
	setSeoTitle,
	setMetaDescription,
} from '../store';
import { SuggestionPopover } from './SuggestionPopover';

const APPLIERS = {
	keyphrase: setFocusKeyphrase,
	seo_title: setSeoTitle,
	meta_description: setMetaDescription,
};

const LABELS = {
	keyphrase: 'Suggest keyphrase',
	seo_title: 'Suggest SEO title',
	meta_description: 'Suggest meta description',
};

export function ClaudeButton({ type, getCurrentValue }) {
	const [loading, setLoading] = useState(false);
	const [suggestions, setSuggestions] = useState(null);
	const [error, setError] = useState(null);
	const buttonRef = useRef(null);
	const lastClickRef = useRef(0);

	const onClick = useCallback(async () => {
		// 2-second debounce
		const now = Date.now();
		if (now - lastClickRef.current < 2000) {
			return;
		}
		lastClickRef.current = now;

		setLoading(true);
		setError(null);
		try {
			const entityRef = getEntityRef();
			if (!entityRef) {
				throw new Error('Open a post or term to use Claude.');
			}
			const currentValue = typeof getCurrentValue === 'function' ? getCurrentValue() : '';
			const focusKeyphrase = getFocusKeyphrase();
			const contentText = entityRef.post_id ? getPlainPostText() : '';
			const out = await fetchSuggestions({
				type,
				entityRef,
				currentValue,
				focusKeyphrase,
				contentText,
			});
			setSuggestions(out);
		} catch (e) {
			setError(e.message || 'Request failed');
		} finally {
			setLoading(false);
		}
	}, [type, getCurrentValue]);

	const onPick = useCallback((value) => {
		const apply = APPLIERS[type];
		if (apply) {
			apply(value);
		}
		setSuggestions(null);
	}, [type]);

	const onClose = useCallback(() => {
		setSuggestions(null);
		setError(null);
	}, []);

	return (
		<span ref={buttonRef} className="cfy-button-wrap">
			<Button
				variant="secondary"
				size="small"
				className="cfy-button"
				onClick={onClick}
				disabled={loading}
				aria-label={LABELS[type]}
				title={LABELS[type]}
			>
				{loading ? <Spinner /> : (
					<>
						<span className="cfy-sparkle" aria-hidden="true">✦</span>
						<span>Claude</span>
					</>
				)}
			</Button>
			{(suggestions || error) && (
				<Popover
					anchor={buttonRef.current}
					placement="bottom-end"
					onClose={onClose}
					className="cfy-popover"
				>
					<SuggestionPopover
						type={type}
						suggestions={suggestions}
						error={error}
						onPick={onPick}
						onRetry={onClick}
					/>
				</Popover>
			)}
		</span>
	);
}
