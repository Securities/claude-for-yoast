# Claude for Yoast

A WordPress plugin that adds a **✦ Claude** button next to Yoast SEO's three most-edited fields — **Focus Keyphrase**, **SEO Title**, and **Meta Description** — and pipes them through the Anthropic API. One click pulls 3 suggestions, another click applies one. Yoast re-scores automatically.

This is a drop-in replacement for the suggestion features of Yoast Premium. You bring your own Anthropic API key and pay for what you use (typically fractions of a cent per click on Claude Haiku 4.5).

---

## Requirements

- WordPress 6.0 or newer
- PHP 7.4 or newer
- [Yoast SEO Free](https://wordpress.org/plugins/wordpress-seo/) installed and active
- An [Anthropic API key](https://console.anthropic.com/settings/keys)
- Block editor (Gutenberg). Classic editor is not yet supported.

If you're installing from source you'll also need Node.js 18+ and npm.

---

## Install — from a release zip

1. Download the latest `claude-for-yoast.zip` from the Releases page (or build it yourself, see below).
2. WP admin → **Plugins → Add New → Upload Plugin** → choose the zip → **Install Now**.
3. **Activate** the plugin.
4. Go to **Settings → Claude for Yoast**, paste your Anthropic API key, save.

That's it. Open any post in the block editor and look for the green **✦ Claude** buttons in the Yoast sidebar.

## Install — from source

```bash
git clone <this-repo> claude-for-yoast
cd claude-for-yoast
npm install
npm run build
```

Then either:

**Option A** — zip and upload through WP admin:
```bash
zip -r claude-for-yoast.zip claude-for-yoast \
  -x 'claude-for-yoast/node_modules/*' \
  -x 'claude-for-yoast/.git/*' \
  -x 'claude-for-yoast/src/*'
```

**Option B** — copy the folder directly to your server:
```bash
rsync -av --exclude=node_modules --exclude=.git \
  ./ user@host:/path/to/wordpress/wp-content/plugins/claude-for-yoast/
```

Then activate via WP admin or `wp plugin activate claude-for-yoast`.

> The `build/` folder is required at runtime. The `src/` folder is only needed for development.

---

## Configuration

**Settings → Claude for Yoast**

| Field | Notes |
|---|---|
| Anthropic API key | Stored in `wp_options` with `autoload = no`. Single-site installs only — see [Security](#security). |
| Model | `Claude Haiku 4.5` (default; fast and cheap) or `Claude Sonnet 4.6` (higher quality, ~3× cost). |

Get an API key at <https://console.anthropic.com/settings/keys>. New accounts come with a small amount of free credit; you'll typically need to add a payment method for sustained use.

---

## How to use

1. Open any post in the block editor.
2. Open the **Yoast SEO** sidebar (the Yoast logo in the top toolbar, then **SEO** or scroll the sidebar to the SEO panels).
3. You should see a small green **✦ Claude** button next to:
   - **Focus keyphrase**
   - **SEO title** (in the Google preview editor)
   - **Meta description** (in the Google preview editor)
4. Click any Claude button. After a couple of seconds a popover shows 3 suggestions with character counts.
5. Click one — the field updates, the popover closes, and Yoast's analysis re-runs automatically.

The button is debounced for 2 seconds to prevent accidental double-clicks. Identical requests (same field type, same post content, same focus keyphrase) are cached in memory for the duration of the editing session, so re-opening the popover is free.

---

## Cost expectations

Rough per-click cost on Claude Haiku 4.5 with prompt caching enabled:

| Field | Typical input tokens | Typical output tokens | Cost per click* |
|---|---|---|---|
| Focus keyphrase | ~2,000 | ~50 | < $0.001 |
| SEO title | ~2,000 | ~150 | ~ $0.001 |
| Meta description | ~2,000 | ~250 | ~ $0.002 |

*at Haiku 4.5 pricing as of 2026; cached system prompts are billed at a fraction of normal input rate. Sonnet 4.6 is roughly 3× these costs.

You can monitor real usage at <https://console.anthropic.com/settings/usage>.

---

## Troubleshooting

**The Claude buttons don't show up at all.**
- Make sure the plugin is **active** and Yoast SEO is also active.
- Make sure you're using the **block editor**, not the classic editor.
- Hard-reload the editor page (Ctrl/Cmd + Shift + R) — Yoast caches assets aggressively.
- Open browser devtools → Network → filter by `index.js` and confirm `claude-for-yoast/build/index.js` loaded with status 200.

**SEO title and meta description buttons appear, but the focus keyphrase button is missing.**
- Yoast does not expose a public filter for the keyphrase input, so we mount that button via DOM injection. If the input ID has changed in your Yoast version, the injector can't find it.
- Open the browser console — you'll see `[claude-for-yoast] keyphrase input not found after 30s — selectors may need updating`.
- Open an issue including the HTML of the keyphrase input row (right-click the input → Inspect, copy the surrounding markup), or update `src/injectors/keyphrase.js` and rebuild.

**Clicking Claude shows "Anthropic API key is not configured."**
- Set the key under Settings → Claude for Yoast and save.

**Clicking Claude shows a 401 / 403 / "invalid x-api-key" error.**
- The key is wrong, expired, or revoked. Generate a fresh one at the Anthropic console and re-save.

**Clicking Claude shows "Claude did not return suggestions in the expected format."**
- Rare; usually a transient API hiccup. Try again. If it persists, switch the model to Sonnet 4.6 in Settings to see if the issue is model-specific, then file an issue.

**The suggestions look generic / off-topic.**
- Make sure your post body has real content saved — Claude reads what's currently in the editor. Empty posts produce generic results.
- For SEO title and meta description suggestions, set a Focus Keyphrase first; Claude uses it to anchor the suggestions.

---

## Security

- Your Anthropic API key is stored in plaintext in `wp_options` with `autoload = no`. This is appropriate for **single-site, single-user** WordPress installs where the only people with database access are you. **Do not use this plugin on multi-tenant or shared WordPress installs.**
- The REST endpoint requires both a valid WP nonce and `edit_post` capability for the post being edited, so non-authors cannot trigger Anthropic calls.
- The post body is sent to Anthropic's API. If your posts contain sensitive draft content you don't want to leave your server, do not use this plugin.

---

## How it works (for the curious / contributors)

- **SEO title + meta description**: hooks into Yoast's public JS filter `yoast.replacementVariableEditor.additionalButtons`. The filter is invoked with `(buttons, { fieldId, type })` where `type` is `"title"` or `"description"`. We append our React `ClaudeButton` to the array.
- **Focus keyphrase**: no public filter exists for that input. We use a `MutationObserver` against selectors like `#focus-keyword-input` and mount a React root into the input row.
- **Anthropic API**: server-side `wp_remote_post` to `/v1/messages`. The system prompt is cached via `cache_control: ephemeral`. Output is forced to a strict JSON schema via `tool_use` with a `return_suggestions` tool — no parsing of free-form text.
- **Settings storage**: a single `claude_for_yoast_settings` option (array of `api_key` + `model`) with `autoload = no`, gated behind `manage_options`.

File layout:

```
claude-for-yoast/
├── claude-for-yoast.php       # Plugin header, asset enqueue, bootstrap
├── includes/
│   ├── class-settings.php     # Settings page + sanitization
│   ├── class-rest-api.php     # /wp-json/claude-for-yoast/v1/suggest
│   └── class-claude-client.php# Anthropic API call + tool_use parsing
├── src/                       # React/JS source (build input)
├── build/                     # Compiled JS + CSS (deployed runtime)
├── package.json
└── readme.txt
```

---

## Uninstall

WP admin → **Plugins** → **Deactivate**, then **Delete**.

The plugin does not create custom DB tables. Deleting it removes the plugin files but leaves the saved settings option (`claude_for_yoast_settings`) in `wp_options`. To remove that too, run on the server:

```bash
wp option delete claude_for_yoast_settings
```

---

## License

MIT. See `LICENSE` (if/when added).
