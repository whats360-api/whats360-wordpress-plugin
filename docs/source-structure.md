# Source structure

The plugin source for 1.1.10 is in [`src/`](../src). It is the published build, unpacked, byte for byte.

## Where this tree comes from

- Build: `notivane-order-alerts-1.1.10.zip`, the asset on [GitHub Release v1.1.10](../releases/README.md), 183,752 bytes, SHA-256 `d97f9156adfcc7d43b00ef9e352026861eced3c995c8f4a18ca23b239c01c062`.
- Unpacked: 32 files, 647,128 bytes, under one top folder `notivane-order-alerts/`.
- Every file in `src/` is one of those 32 files, unchanged. Nothing was rewritten, added or removed.
- The WordPress.org source repository does not exist yet. `https://plugins.svn.wordpress.org/notivane-order-alerts/` answers 404, and the WordPress.org plugins API answers "Plugin not found" for the slug, because 1.1.10 is still in review there; see [RELEASE_HISTORY.md](../RELEASE_HISTORY.md). So there is no `tags/1.1.10` to check out, and nothing on that side to compare this tree against. When the plugin is approved, that repository becomes the second source and the two should match.

A WordPress plugin ZIP ships its PHP source, so the published build is the code: this tree is not a reconstruction and not taken from a trunk.

## The tree

```
src/
  notivane-order-alerts.php     the plugin header, the constants, the loader
  uninstall.php                 what is removed when the plugin is deleted
  readme.txt                    the WordPress.org readme, Stable tag 1.1.10
  includes/                     the seventeen classes of the plugin
  includes/integrations/        the base adapter and the nine store adapters
  assets/css/admin.css          the admin stylesheet
  assets/js/admin.js            the admin script
```

## The classes

| File | What it holds |
|---|---|
| `notivane-order-alerts.php` | The header, `W360N_VERSION` 1.1.10, `W360N_DB_VERSION` 1.1.0, the paths, and the requires that load the classes |
| `includes/class-w360n-settings.php` | The settings array, its defaults and its clamping: one option, `w360n_settings` |
| `includes/class-w360n-api.php` | The HTTP client: base address, the Bearer header, the request envelope, redaction, the request counter |
| `includes/class-w360n-guard.php` | The one-send-per-order-event claim, taken atomically on an option name |
| `includes/class-w360n-events.php` | The dispatch path every adapter hands its event to: switch checks, terms, templates, send, log |
| `includes/class-w360n-log.php` | The log table: its creation, its rows, the retention sweep |
| `includes/class-w360n-templates.php` | The per-event, per-language templates and their placeholders |
| `includes/class-w360n-integrations.php` | The adapter registry, the detection of each store plugin, and the webhook routes |
| `includes/class-w360n-ui.php` | The admin screen shell, the tab bar and the field helpers |
| `includes/class-w360n-admin.php` | The twenty tabs, the settings form and the `admin_post_w360n_*` handlers |
| `includes/class-w360n-admin-send.php` | The Send tab: text, image, video, audio and document |
| `includes/class-w360n-admin-devices.php` | The Devices tab |
| `includes/class-w360n-admin-campaigns.php` | The Campaigns tab |
| `includes/class-w360n-admin-reports.php` | The Reports tab, built from the log |
| `includes/class-w360n-admin-subscription.php` | The Subscription tab: plan name, the four limits, live usage |
| `includes/class-w360n-guide.php` | The text of the Guide tab |
| `includes/class-w360n-media-url.php` | The address check made before a media address is used: every address it resolves to is judged, and the address that passed is pinned to the request |
| `includes/class-w360n-queue.php` | The queue a queued send waits in, and how its health is read |
| `includes/integrations/class-w360n-integration-base.php` | What every store adapter shares: detection, the enabled switch, `send()`, the value helpers |
| `includes/integrations/class-w360n-integration-*.php` | One file per store: its hooks, its event keys, the read of its own order object |

The file itself is the authority on what a class does; this table is a map, not a replacement.

## How a message travels

1. The store plugin raises its own action, for example `woocommerce_order_status_completed`. The adapter for that store registered that hook in its `register()` method.
2. The adapter maps the hook to one event key, reads the order from the store's own API, and calls `W360N_Events::dispatch( integration, event, data, '', country )`.
3. The event is checked: switched on for that event, terms accepted, token and device present. A check that fails writes a `skipped` row with the reason and sends nothing.
4. The guard claims the send: one option named `w360n_seen_<hash of order, event, status, recipient>`, written with `add_option()`, which succeeds for exactly one request. The same event arriving twice is the duplicate that is stopped; a failed send deletes the claim so the event can be tried again.
5. The template for that event and language is filled from the placeholders.
6. `W360N_API::request()` posts to `/api/v1/send-<type>` with the Bearer token.
7. The result is written to `{prefix}w360n_log` with the HTTP code and the redacted answer. A failure is retried up to the `retries` setting, 3 by default.

Nothing in this path changes an order, a price or a status.

## The database

One table, `{prefix}w360n_log`, created by `W360N_Log::install()` with `dbDelta()` and dropped by `uninstall.php`:

| Column | Holds |
|---|---|
| `id` | The row id |
| `created_at` | When the attempt was made |
| `integration` | The store or `site`, or the webhook platform |
| `event` | The event key |
| `recipient` | The number the message went to |
| `status` | `sent`, `failed` or `skipped` |
| `attempts` | How many times the row was tried |
| `message` | The text that was sent |
| `response` | The service answer, with every token and key redacted |
| `device` | The device the message went out from |
| `campaign_id` | The campaign, when the row belongs to one |
| `http_code` | The HTTP code the service answered |
| `context` | The extra values the row was written with |

Rows older than the `retention_days` setting, 30 by default, are swept.

## Settings storage

- One option, `w360n_settings`, an array with every setting and its default; `w360n_db_version` beside it.
- The guard writes one option per claimed event, `w360n_seen_*`, with autoload off so it is not loaded on every page.

## What is not in this repository

- The installable ZIP itself. It is attached to the GitHub Release, see [../releases/README.md](../releases/README.md).
- The screenshots. [../assets/README.md](../assets/README.md) names the twenty files it expects in `screenshots/`; no screenshot file is committed yet, because none of the shipped screens has been captured for publication.
- Anything from a real shop: no orders, no customer names, no numbers, no tokens.
