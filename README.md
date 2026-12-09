# Whats360 Notifications for WordPress

Whats360 Notifications connects a WordPress site to your own Whats360 account and sends chat messages when something happens on the site: a new order, an order status change, a new post, a new comment, a new user, or anything your own code hands to the plugin.

Messages go out from a device you own on your Whats360 account. Nothing is sent until you save an API token, accept the terms and switch on the events you want.

The plugin's source is in [`src/`](src): the published 1.1.7 build, unpacked and unchanged. [docs/source-structure.md](docs/source-structure.md) records exactly where that tree came from, with its size and SHA-256.

The plugin's name inside WordPress and on WordPress.org is **Notivane Order Alerts** (slug `notivane-order-alerts`, text domain `notivane-order-alerts`, admin menu entry **Order Alerts**). This repository documents that plugin.

- Official product page: https://affiegy.com/whats360-notifications/
- Whats360: https://whats360.live
- Licence: GPL-2.0-or-later (see [LICENSE](LICENSE))

## What it does

- Site events without any store plugin: new post, new comment, new user registration, and a custom message event for the plugin's own hook.
- Nine store integrations, each on its own tab: WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid by Lightspeed, MemberPress, WP Simple Pay, Salla and Zid.
- One template per event in English, Arabic and Hindi, with the placeholders listed and a preview of the message the customer receives.
- Manual sends (text, image, video, audio, document) and campaigns to a list of recipients, from any device on the account.
- Every message and every skipped event recorded in the plugin's own log, with the HTTP code and the service's answer.
- Reports per device, per event and per campaign, built from that log.
- An AI writer that drafts message text into a field and stops there: it never saves and never sends.
- A Guide tab inside the plugin with the full documentation and a search box.

## Requirements

- WordPress 6.0 or later.
- PHP 7.4 or later.
- A Whats360 account and an API token.
- A device on that account to send from.
- A store plugin only if you want store events; the site events and the generic hook work on their own.

## Install in short

1. In WordPress open Plugins, Add New Plugin, Upload Plugin, choose the ZIP and press Install Now, then Activate.
2. Open **Order Alerts** in the admin menu and go to the Connection tab.
3. Paste the API token, save, and press Test connection. The device list arrives and is saved.
4. Choose the default device, accept the terms on the Connection tab.
5. Switch on the events you want in the Templates tab, and switch on the stores you use in their own tabs.

Full steps: [INSTALLATION.md](INSTALLATION.md).

## The tabs

The plugin screen is one page with twenty tabs, in this order. Every store integration tab is always visible, whether or not its plugin is installed; a tab for a plugin that is not active says so and does nothing.

| # | Tab | Purpose |
|---|---|---|
| 1 | Connection | Token, default device, recipients, message language, retries, log retention, webhook key, sandbox mode, terms acceptance |
| 2 | Devices | List, create, connect, check, pair, disconnect and delete sending devices |
| 3 | Send | One form per message type: text, image, video, audio, document |
| 4 | Campaigns | Create a campaign, add recipients, start, pause, resume, stop, delete, read status |
| 5 | Templates | One template per event in English, Arabic and Hindi, with placeholders and preview |
| 6 | AI | AI writer settings and the Gemini key; drafts text into message and template fields |
| 7 | WooCommerce | Order placed, processing, shipped, completed, cancelled, refunded, payment failed |
| 8 | Easy Digital Downloads | Purchase complete, revoked, refunded, payment failed |
| 9 | SureCart | Purchase created, order paid, purchase revoked |
| 10 | FluentCart | Order paid, placed offline, shipped, cancelled, refunded |
| 11 | Ecwid by Lightspeed | Order placed, shipped, delivered, cancelled, refunded (webhook) |
| 12 | MemberPress | Membership created, stopped, payment completed |
| 13 | WP Simple Pay | Payment completed, payment failed |
| 14 | Salla | Order created, shipped, delivered, cancelled, refunded (webhook) |
| 15 | Zid | Order created, shipped, delivered, cancelled, refunded (webhook) |
| 16 | Reports | Sent, failed and skipped counts, success rate, split per device, event and campaign |
| 17 | Log | Every attempt and every skipped event, with HTTP code and service answer |
| 18 | Subscription | Plan name, the four limits and the live usage against each |
| 19 | Guide | The full documentation with a sidebar and a search box |
| 20 | Terms of Use | The terms text the acceptance box refers to |

Every tab, every field and every option is documented in [docs/ui-reference.md](docs/ui-reference.md). Settings alone, in one table: [SETTINGS.md](SETTINGS.md).

## Versions

| Version | Date | Status |
|---|---|---|
| 1.2.0 | In test, not yet published | Not submitted to WordPress.org |
| 1.1.7 | December 7, 2026 | Uploaded to WordPress.org, under review |
| 1.1.5 | December 6, 2026 | Uploaded to WordPress.org, superseded |
| 1.0.0 | December 6, 2026 | First upload to WordPress.org, superseded |

The full history, with what changed in each version, is in [CHANGELOG.md](CHANGELOG.md) and [RELEASE_HISTORY.md](RELEASE_HISTORY.md). Release files are attached to GitHub Releases, not committed to the repository.

User guide for 1.1.7, as a PDF: https://github.com/whats360-api/whats360-wordpress-plugin/releases/download/v1.1.7/Notivane-Order-Alerts-1.1.7-User-Guide.pdf

## Documentation

| File | What it covers |
|---|---|
| [docs/ui-reference.md](docs/ui-reference.md) | Every tab, field, option, required input and expected result |
| [FEATURES.md](FEATURES.md) | What the plugin does, by area |
| [INSTALLATION.md](INSTALLATION.md) | Install, update and first-run setup |
| [USER_GUIDE.md](USER_GUIDE.md) | Step-by-step tasks: connect, devices, templates, stores, sends, campaigns, reports, log, AI |
| [SETTINGS.md](SETTINGS.md) | Every setting with its type, default and effect |
| [COMPATIBILITY.md](COMPATIBILITY.md) | WordPress, PHP, store plugin and integration status |
| [TROUBLESHOOTING.md](TROUBLESHOOTING.md) | Error codes and what to do about them |
| [FAQ.md](FAQ.md) | Short answers to the questions that come up most |
| [SECURITY.md](SECURITY.md) | How the plugin handles tokens, data and disclosure |
| [CHANGELOG.md](CHANGELOG.md) | Version by version, newest first |
| [RELEASE_HISTORY.md](RELEASE_HISTORY.md) | The release record: version, date, type, status, files |
| [docs/release-process.md](docs/release-process.md) | The update protocol that binds future releases |
| [docs/public-sources.md](docs/public-sources.md) | Where every fact in this repository comes from |
| [docs/source-structure.md](docs/source-structure.md) | The source tree, the classes, the path a message takes, and where the source came from |
| [docs/hooks-and-events.md](docs/hooks-and-events.md) | The public hooks, the event keys, the webhook routes and the duplicate guard |
| [docs/api-integration.md](docs/api-integration.md) | The API client: address, authentication, redaction, what leaves the site |
| [docs/updates.md](docs/updates.md) | How a site gets a new version, and where 1.1.7 stands on WordPress.org |
| [docs/package-files.md](docs/package-files.md) | Every file in the installable ZIP, entry by entry |
| [CONTRIBUTING.md](CONTRIBUTING.md) | How to propose a change, and the rules this repository keeps |

## The generic hook

Any other plugin or custom code can send a message through the plugin:

```php
do_action( 'w360n_send', 'Your message text', '201030741766' );

do_action( 'w360n_notify', array(
    'message'    => 'Order {order_number} is ready.',
    'recipients' => '201030741766',
    'data'       => array( '{order_number}' => '1042' ),
) );
```

The custom message event has to be switched on in the Templates tab before the hook sends anything.

## Links

- Whats360: https://whats360.live
- Whats360 terms: https://affiegy.com/whats360-terms/
- Whats360 privacy policy: https://whats360.live/privacy
- Product page: https://affiegy.com/whats360-notifications/
- Support: 201030741766

Notivane is the name of this plugin and of the brand behind it; Whats360 is the messaging service it sends through. Both belong to the same developer. This plugin is not affiliated with, endorsed by, or part of WordPress, WooCommerce or Automattic Inc.
