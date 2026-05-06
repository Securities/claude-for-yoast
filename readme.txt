=== Claude for Yoast ===
Contributors: poconoreview
Tags: yoast, seo, ai, anthropic, claude
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.1.0
License: MIT

Adds a Claude button next to Yoast's Focus Keyphrase, SEO Title, and Meta Description fields. One click pulls 3 AI suggestions from the Anthropic API.

== Description ==

Claude for Yoast is a drop-in replacement for the AI suggestion features of Yoast Premium. You bring your own Anthropic API key; the plugin adds a small "Claude" button next to three Yoast fields:

* Focus Keyphrase
* SEO Title
* Meta Description

Click the button → the plugin sends the post content + the current value of that field to Anthropic's API → 3 suggestions come back in a popover → click one to apply. Yoast re-analyzes the post automatically.

Defaults to Claude Haiku 4.5 (fast and cheap, typically a fraction of a cent per click). Switch to Claude Sonnet 4.6 in settings for higher-quality output at higher cost.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install through the Plugins screen.
2. Activate the plugin.
3. Make sure Yoast SEO (free or premium) is also active.
4. Go to **Settings → Claude for Yoast** and paste your Anthropic API key.
5. Open any post in the block editor. Look for the green ✦ Claude buttons in the Yoast sidebar.

You'll need an Anthropic API key — get one at https://console.anthropic.com/settings/keys

== Frequently Asked Questions ==

= Does this work with the Classic Editor? =

Not yet. v1 supports the block editor (Gutenberg) only.

= Will my drafts be sent to Anthropic? =

Yes — the post body is sent with each click so Claude has context to write good suggestions. Don't use this plugin if your drafts contain content you don't want leaving your server.

= How is my API key stored? =

In `wp_options` (table) under `claude_for_yoast_settings`, with autoload disabled. Plaintext. Appropriate for single-site, single-user installs only.

= How much does it cost? =

On Claude Haiku 4.5 with prompt caching, expect roughly $0.001-$0.002 per click. Monitor real usage at https://console.anthropic.com/settings/usage

= The Focus Keyphrase button is missing. =

Yoast doesn't expose a public filter for that input, so the button is mounted via a DOM observer. If your Yoast version uses a non-default selector, open the browser console — there will be a warning starting with `[claude-for-yoast]`. File an issue and we'll update the selectors.

== Changelog ==

= 0.1.0 =
* Initial release: Focus Keyphrase, SEO Title, Meta Description.
* 3-suggestion popover with character counts.
* Settings page with API key + model selector.
* Server-side Anthropic API calls with prompt caching and forced JSON via tool_use.
