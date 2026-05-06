import { Button } from '@wordpress/components';

const HEADERS = {
	keyphrase: 'Pick a focus keyphrase',
	seo_title: 'Pick an SEO title',
	meta_description: 'Pick a meta description',
};

export function SuggestionPopover({ type, suggestions, error, onPick, onRetry }) {
	if (error) {
		return (
			<div className="cfy-popover-inner cfy-popover-error">
				<p><strong>Claude error:</strong> {error}</p>
				<Button variant="secondary" size="small" onClick={onRetry}>Try again</Button>
			</div>
		);
	}

	if (!suggestions || suggestions.length === 0) {
		return null;
	}

	return (
		<div className="cfy-popover-inner">
			<h4 className="cfy-popover-heading">{HEADERS[type] || 'Suggestions'}</h4>
			<ul className="cfy-suggestion-list">
				{suggestions.map((s, i) => (
					<li key={i}>
						<button
							type="button"
							className="cfy-suggestion-card"
							onClick={() => onPick(s)}
						>
							<span className="cfy-suggestion-text">{s}</span>
							<span className="cfy-suggestion-meta">{s.length} chars</span>
						</button>
					</li>
				))}
			</ul>
		</div>
	);
}
