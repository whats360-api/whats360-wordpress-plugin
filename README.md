# Whats360 Notifications for WordPress

Whats360 Notifications connects a WordPress site to your own Whats360 account and sends chat messages when something happens on the site: a new order, an order status change, a new post, a new comment, a new user, or anything your own code hands to the plugin. It also sends messages by hand and runs campaigns from the same screen.

- Current version: **1.1.10**, package `notivane-order-alerts-1.1.10.zip`, 183,752 bytes
- Licence: GPL-2.0-or-later
- Platform: WordPress 6.0 or later, PHP 7.4 or later, tested up to WordPress 7.2
- Author: Whats360, https://whats360.live

The plugin's name inside WordPress and on WordPress.org is **Notivane Order Alerts** (slug `notivane-order-alerts`, text domain `notivane-order-alerts`, admin menu entry **Order Alerts**). This repository documents that plugin.

## About

Website: https://whats360.live
Email: info@whats360.live
WhatsApp: +201030741766
Support: https://whats360.live/user/tickets

| Where to go | Address |
|---|---|
| User guide, PDF, Arabic, 1.1.10 | [docs/guides/1-notivane-order-alerts-1.1.10-ar.pdf](docs/guides/1-notivane-order-alerts-1.1.10-ar.pdf) - 62 pages, the 1.1.10 edition |
| User guide, text, Arabic | [docs/ar/GUIDE.md](docs/ar/GUIDE.md), in this repository, next to the 1.1.10 source |
| User guide, text, English | [docs/en/GUIDE.md](docs/en/GUIDE.md) and [USER_GUIDE.md](USER_GUIDE.md), in this repository |
| Download the plugin | https://github.com/whats360-api/whats360-wordpress-plugin/releases/download/v1.1.10/notivane-order-alerts-1.1.10.zip |
| Release notes | https://github.com/whats360-api/whats360-wordpress-plugin/releases/tag/v1.1.10 |
| Video tutorials | https://www.youtube.com/playlist?list=PLYCgFoF0S_CxJu0cP_uflzBYnt1RHJZ0a |
| Product page | https://affiegy.com/whats360-notifications/ |
| Whats360 | https://whats360.live |

The plugin ships no update mechanism of its own: no update filter, no bundled updater, no self-hosted update endpoint. A site gets a new version when WordPress.org serves one for the slug `notivane-order-alerts`. Version 1.1.10 was uploaded to WordPress.org on 10 December 2026 and is under review there, so until that review finishes the only installable file is the release asset above. Nothing in this repository updates a site: a new version reaches a site only after WordPress.org finishes its review and publishes it for the slug. See [docs/updates.md](docs/updates.md).

## Screenshots

Real screens of the plugin, taken from the 1.1.7 edition of the user guide (the newest PDF; the version badge in the corner of each screen reads 1.1.7). No mockup, and nothing added to the screen.

| Screen | What it shows |
|---|---|
| ![Connection tab](assets/screenshots/01-connection.png) | **Connection**: the API token field, the device id, the default device, the default recipients and the switch that sends every event to the shop's own numbers |
| ![Templates tab](assets/screenshots/05-templates.png) | **Templates**: every event with its on/off switch, each holding one text per language |
| ![Log tab](assets/screenshots/17-log.png) | **Log**: one row per attempt, with the Sent, Failed and Skipped filters; this capture is a site that has not sent anything yet |

---

## 1. What this plugin does

A WordPress site already knows when something happened: an order was placed, a post was published, a customer registered. This plugin turns those moments into chat messages on the numbers you choose, sent from a device on your own Whats360 account.

It works on any WordPress site, with or without a store. That is the difference from the four Joomla packages in the family: this one is not only about orders, and it can also send a message by hand or to a list of numbers as a campaign.

What a shop owner or site owner gets:

- A message on their own phone when an order arrives, instead of refreshing the orders screen.
- The same for the site events they care about: a new post, a new comment, a new user.
- A message in the site's own words, in English, Arabic or Hindi, with the order's values filled in.
- A log that answers "did it send, to whom, and what did the service say" a month later.
- A way to send a message to one number, or to a list, without leaving WordPress.

**What it never does**

- It never changes an order, a post, a user or a status. It reads the event and sends a message.
- It sends nothing until an API token is saved, the terms are accepted and the event you want is switched on.
- The AI writer drafts text into a field and stops there. It never saves and never sends.

## 2. What it can do

**Alert on orders from nine stores.** WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid by Lightspeed, MemberPress, WP Simple Pay, Salla and Zid each get their own tab, with a switch per event. A tab for a plugin that is not active says so and does nothing, and the hooks for that integration are only registered when its plugin is active.

**Alert on the site itself.** New post, new comment, new user registration, and a custom message event for your own code. No store plugin needed.

**Send by hand when you want to.** The Send tab has one form per message type: text, image, video, audio and document, from any device on the account.

**Send to a list.** The Campaigns tab creates a campaign, adds recipients, starts, pauses, resumes and stops it, and reads its status.

**Say it in three languages.** One template per event in English, Arabic and Hindi, with the placeholders listed and a preview of the message the customer receives.

**Put the order's values in the text.** Placeholders are replaced at send time, and a value the order does not have takes its label with it, so nobody reads "Total: .".

**Write the text for you, if you want.** The AI tab turns on **Write with AI** next to the message fields. It drafts with Google Gemini using your own key, in the language and tone you pick, and stops there.

**Tell you the truth before you go live.** **Test connection** reads the device list from the account and saves it, so the device selector fills itself instead of asking you to type an id.

**Send a failed message again.** A message is retried on the network and server failures that can pass, up to the number of tries you set.

**Keep a record you can read.** Every message and every skipped event is a row in the plugin's own log, with the HTTP code, the number of attempts and the service's answer. The Log tab filters it, and the Reports tab counts it per device, per event and per campaign.

**Show where you stand against your plan.** The Subscription tab holds four limits, with usage bars built from this site's own log.

**Try it without sending.** Sandbox mode adds `sandbox=true` to every request, so the service answers without delivering, with a banner on every screen while it is on.

**Talk to your own code.** Two public hooks, `w360n_send` and `w360n_notify`, send a message through the same path, the same log and the same guards as every other event.

## 3. How to use it

### Step 1. Install and activate

Plugins, Add New Plugin, Upload Plugin, choose `notivane-order-alerts-1.1.10.zip`, press **Install Now**, then **Activate**. The plugin creates its own log table and stores its default settings; nothing else on the site is touched.

### Step 2. Paste the token

Open **Order Alerts** in the admin menu and go to the **Connection** tab. Paste the API token from https://whats360.live/user/ and save. The token is stored once and never shown again; the box stays empty after a reload, with a line that says a value is saved.

### Step 3. Test the connection and pick the device

Press **Test connection**. The plugin asks the service for the devices on the account and saves the list. Choose the device that will send from the **Device** selector.

A device has to be connected to a phone once, with the pairing code in the dashboard; after that it stays connected. The Devices tab can list, create, connect, check, pair, disconnect and delete devices from inside WordPress.

### Step 4. Accept the terms

On the Connection tab, tick the terms box and save. Nothing is sent before that: the acceptance and its time are stored with the settings.

### Step 5. Decide who receives what

Two settings decide the default address of an order message:

- **Send to** off: an order message goes to the customer's phone number when the order has one.
- **Send to** on: every event goes to the **Default recipients** instead, for a shop that keeps all its notifications on its own numbers.

**Country code** fills in the country for a local number when the order does not say which country it is in. **Orders without a customer phone** decides whether such an order falls back to the default recipients or is skipped with a reason in the log.

### Step 6. Switch on the events you want

Each integration tab has a switch for the integration and one switch per event. Each event has its own recipients, its own device and its own template per language on the **Templates** tab.

### Step 7. Check the wording

The Templates tab shows the placeholders for the event and a preview of the message; the full list per event is under [the variables a message can use](#the-variables-a-message-can-use). Edit the text, or press **Write with AI** if the AI writer is on. Save.

### Step 8. Place one real order and read the log

Place a small order in the store, then open the **Log** tab. The newest row should say `sent`, with the HTTP code, the number of attempts and the service's answer. That row is the proof the whole path works, and it is the first thing support asks for later.

### Everyday use

- **Send a message now:** the **Send** tab, one form per message type, with its own device selector.
- **Send to a list:** the **Campaigns** tab, then start, pause, resume or stop it.
- **See what is going on:** the **Reports** tab counts sent, failed and skipped per device, per event and per campaign, and the **Log** tab lists every row.
- **Check your limits:** the **Subscription** tab, with usage bars built from this site's own log.
- **Read the manual without leaving WordPress:** the **Guide** tab holds the full documentation and a search box.

## 4. What is coming next

- **The WordPress.org listing.** 1.1.10 was uploaded to WordPress.org on 10 December 2026 and is under review. While a plugin is in review, WordPress.org has no source repository for it and no update to serve, so the plugin directory entry and automatic updates arrive when that review finishes. Nothing else is needed from you for that.
- **Nothing else is held back.** The 1.1.10 build has no finished feature waiting for a later version.

Nothing in this list has a date.

## 5. Stability: what happens when things go wrong

This is the part that decides whether you can trust the plugin on a live site. Each answer below is what the 1.1.10 code does.

### When the network drops or the service does not answer

- Each send is an HTTP request with its own timeout. A message that fails on the network (no answer at all), on a 5xx from the service, or on a 429 rate answer is retried up to **Tries per message** times, which is 3 by default and settable from 1 to 5.
- A message the service rejects (a 4xx, or a settings problem) is not retried, because it would fail the same way and hammer the API. The row is written as failed with the reason.
- Every attempt count is kept on the row, so the log shows that a message took three tries before it went out.
- The site itself is never affected. The plugin reads the event and sends a message; a failed send changes nothing in the store, the post or the user.
- If the service is unreachable for a whole campaign or a manual send, the same retry rules apply and the failure is visible in the row and in the Reports tab.

### Why a message is never sent twice

Before a send, the plugin claims the event:

1. **A fingerprint per send.** The order (or post, or user), the event, the new status, the recipient and the integration are hashed into one key. An order that goes from on-hold back to processing is a new event and is not suppressed; the same event arriving twice is the duplicate to stop.
2. **A claim, not a check.** The plugin writes a reservation before it sends. A second request that arrives while the first is still sending sees the claim and is skipped with `in_progress` instead of sending a second copy.
3. **A finished claim stays.** A send that went out leaves the claim in place, so the next delivery of the same event is skipped with `already_sent`.
4. **A failure gives the claim back.** If the message never left, the claim is released, so a retry can still send it. A message that never left must not be blocked.

A separate short window stops the same call fired twice in a row within a few minutes, which is what a page reload or a repeated webhook looks like.

Consequences worth knowing:

- An event that a store fires twice sends one message and one skipped row.
- Two different integrations reporting the same order do not silence each other, because the integration is part of the key.
- One message goes out per event and per recipient; two recipients get two rows.

### What gets logged, and what does not

**Logged:**

- Every message attempt: the integration, the event, the recipient, the status, the number of attempts, the exact text, the device, the HTTP code and the service's answer.
- Every skipped event, with its reason: `duplicate`, `already_sent`, `in_progress`, `invalid_recipient`, `no_usable_recipient`, `guard_error`. A store integration that is switched off still detects its events and records them as skipped, so you can see what would have been sent.
- The context of the event, so a row can be matched to the order it belongs to.

**Not logged, on purpose:**

- Any secret. The token and the Gemini key are never written into a row.
- Nothing is logged twice for the same send: a retry updates the attempt count on the row rather than adding a second one.

The log lives in the site's own database, in the table `wp_w360n_log`. **Keep log entries for** decides how long a row stays (30 days by default, 1 to 365); a daily task deletes older rows, and the same note is shown on the Log tab. **Deleting the plugin** decides whether deleting the plugin removes the settings, the token, the devices, the templates and the log, or keeps them so a reinstall carries on where you left off. It keeps them by default.

### When the settings are incomplete

- No token: nothing is sent and the row says what is missing.
- No device: the send has no device to go out from, and the row says so.
- Terms not accepted: nothing is sent.
- No usable recipient: the event is recorded as skipped with `invalid_recipient` or `no_usable_recipient`, and the site keeps working.
- Sandbox mode on: every request carries `sandbox=true`, the service answers without sending, and a banner stays on every screen so nobody mistakes it for a live site.

## 6. The Whats360 plugin family

Whats360 ships five plugins. They share the same settings shape, the same two ways to send, the same log screen and the same rules about sending twice. What differs is the platform and the store each one talks to.

| Plugin | Platform and store | Repository | Package |
|---|---|---|---|
| Whats360 Notifications for WordPress (this repository) | WordPress 6.0 or later, with or without a store. WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid, MemberPress, WP Simple Pay, Salla and Zid each get their own tab | https://github.com/whats360-api/whats360-wordpress-plugin | `notivane-order-alerts-1.1.10.zip` |
| Whats360 Order Alerts for Joomla | Joomla 5 or 6 with HikaShop | https://github.com/whats360-api/whats360-joomla-plugin | `pkg_whats360_order_alerts-1.5.23.zip` |
| Whats360 Order Alerts for VirtueMart | Joomla 5 with VirtueMart | https://github.com/whats360-api/whats360-virtuemart-plugin | `pkg_whats360_vm_alerts-1.0.2-42f065fa.zip` |
| Whats360 Order Alerts for J2Commerce | Joomla with J2Commerce | https://github.com/whats360-api/whats360-j2commerce-plugin | `pkg_whats360_j2c_alerts-1.0.1.zip` |
| Whats360 Order Alerts for Phoca Cart | Joomla with Phoca Cart | https://github.com/whats360-api/whats360-phocacart-plugin | `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip` |

**Which one to install**

- A WordPress site: this plugin. It is the only one that also sends site events (new post, comment, user) and the only one with manual sends and campaigns.
- A Joomla site running HikaShop: the Joomla package. It has the HikaShop bridge, and it also carries retry buttons and a scheduled retry.
- A Joomla site running VirtueMart: the VirtueMart package. It has the VirtueMart bridge.
- A Joomla site running J2Commerce or Phoca Cart: the matching package, with the same shape as the other two.
- A Joomla site running more than one store: install one package per store. They install as separate extensions with separate settings and separate log tables, and the HikaShop and VirtueMart packages were tested side by side on the same Joomla 5 site.

**What all five share**

- Messages go out from a device on your own Whats360 account, so the recipient sees a number they may already know.
- Two transports: the Direct API with a token and a device, or a HookURL from an Incoming webhook (the Joomla packages offer both; this one uses the Direct API).
- A read-only log of every attempt and every skip, with the service's own answer.
- The same placeholder rules: a value the order does not have takes its label with it.
- The same promise: the plugin reads the store's events and never changes an order, a price, a status or a customer record.

## 7. Requirements

| Requirement | Value |
|---|---|
| WordPress | 6.0 or later, tested up to 7.2 |
| PHP | 7.4 or later |
| Whats360 account | an account and its API token |
| A device | a device on that account to send from |
| A store plugin | only if you want store events; the site events and the generic hook work on their own |

## 8. The tabs

The plugin screen is one page with nineteen tabs: five that every site uses, nine store integrations, and five that report and explain. Every store integration tab is always visible, whether or not its plugin is installed.

| # | Tab | Purpose |
|---|---|---|
| 1 | Connection | Token, default device, recipients, message language, retries, log retention, webhook key, sandbox mode, terms acceptance |
| 2 | Devices | List, create, connect, check, pair, disconnect and delete sending devices |
| 3 | Send | One form per message type: text, image, video, audio, document |
| 4 | Campaigns | Create a campaign, add recipients, start, pause, resume, stop, delete, read status |
| 5 | Templates | One template per event in English, Arabic and Hindi, with placeholders and preview |
| 6 | WooCommerce | Order placed, processing, shipped, completed, cancelled, refunded, payment failed |
| 7 | Easy Digital Downloads | Purchase complete, revoked, refunded, payment failed |
| 8 | SureCart | Purchase created, order paid, purchase revoked |
| 9 | FluentCart | Order paid, placed offline, shipped, cancelled, refunded |
| 10 | Ecwid by Lightspeed | Order placed, shipped, delivered, cancelled, refunded (webhook) |
| 11 | MemberPress | Membership created, membership stopped, payment completed |
| 12 | WP Simple Pay | Payment completed, payment failed |
| 13 | Salla | Orders and status changes (webhook) |
| 14 | Zid | Orders and status changes (webhook) |
| 15 | Reports | Sent, failed and skipped per device, per event and per campaign, built from the log |
| 16 | Log | Every message and every skipped event, with filters and the full response |
| 17 | Subscription | The four plan limits and the usage bars |
| 18 | Guide | The full documentation with a search box |
| 19 | Terms of Use | The terms that apply to this version |

### The variables a message can use

Every event has its own set, and the Templates tab lists them above the text. `{site_name}` works in every event. A value the order does not have takes its label with it, so nobody receives "Total: ".

| Event group | Variables |
|---|---|
| Order events (WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid, MemberPress, WP Simple Pay, Salla, Zid) | `{customer_name}`, `{order_number}`, `{order_total}` (with currency), `{order_status}`, `{tracking_link}` when the store provides one, `{customer_phone}` (can also be the recipient) |
| New post | `{post_title}`, `{post_url}`, `{author_name}` |
| New comment | `{comment_author}`, `{comment_content}`, `{post_title}` |
| New user | `{user_name}`, `{user_email}` |
| Generic hook (`w360n_notify`) | `{message}`, plus `{site_name}` |
| Every event above | `{site_name}` |

A campaign uses a second set, with double braces. The service fills the first two for each recipient; the plugin fills the rest on the site before the message leaves it.

| Campaign variable | Who fills it |
|---|---|
| `{{name}}` | The service, from each recipient's name |
| `{{phone}}` | The service, from each recipient's number |
| `{{site_name}}`, `{{site_url}}`, `{{time}}`, `{{date}}` | The plugin, before sending |
| `{{var1}}` to `{{var10}}` | The plugin, from the campaign's Variables field |

## 9. Every setting

### The Connection tab

| Setting | Type | Default | What it does |
|---|---|---|---|
| API token | text, secret | empty | The token from your account. The saved token is never shown again. Leave the field empty to keep it, type a new one to replace it, or tick **Remove the saved token** to delete it |
| Device id | text or list | empty | The device that sends. Pick one from the list once Test connection has run, or type the id by hand |
| Default recipients | text | empty | Numbers with the country code, separated by commas. Used when an event has no recipients of its own and the order carries no customer phone number, and by every event while Send to is on |
| Send to | on/off | off | Off, an order message goes to the customer's phone number when the order has one. On, every event goes to the default recipients instead |
| Country code | text, digits | the store country | Added in front of a local phone number when the order does not say which country it is in, for example 20 for Egypt. A number that already starts with + or 00 is used as it is |
| Orders without a customer phone | on/off | off | Off, such an order is sent to the default recipients. On, that message is skipped and the log row says why |
| Deleting the plugin | on/off | off | Off, deleting or replacing the plugin keeps the settings, token, devices, templates and log. On, the plugin removes all of it from the database when it is deleted |
| Message language | list | follow the site language | Which template language is sent: English, Arabic, Hindi, or the site language when it is one of those |
| Tries per message | number, 1 to 5 | 3 | How many times a message is retried when the network or the service fails. A message the service rejects is not retried |
| Keep log entries for | number, 1 to 365 days | 30 | A daily task deletes log entries older than this |
| Webhook key | text | empty | The shared secret Salla, Zid or Ecwid must send with their webhook, in the `X-W360n-Key` header or as `?key=` on the address. Empty means the webhook endpoints stay closed and a request without the key is rejected with 401. **Generate a key** creates one; generating a new key replaces the old one, so the address has to be updated in the platform too |
| Sandbox mode | on/off | off | Adds `sandbox=true` to every request, so the service answers without sending. A banner stays visible on every plugin screen while it is on |
| Support number | text | 201030741766 | The number the Contact support button opens, with the site name, site address, plugin version and current page already written into the message |
| Terms acceptance | checkbox | unticked | Required before anything is sent. The time of the acceptance is stored with the settings |

### The AI tab

| Setting | Type | Default | What it does |
|---|---|---|---|
| AI writer | on/off | off | Shows or hides **Write with AI** next to message fields |
| Gemini API key | text, secret | empty | The Google AI Studio key. Saved once and never shown again; type a new one to replace it, or tick **Delete the saved key** to remove it. Each site needs its own key |
| Model | list | the first model Google returns for the key | The list comes from Google for the saved key and is refreshed every twelve hours. Save a key first, then reload the tab |
| Default language | list | site language | The language a draft is written in when you do not pick one at the button |
| Default tone | list | friendly | The tone a draft is written in when you do not pick one at the button. The button offers friendly, formal and promotional |
| Maximum message length | number | plugin default | The longest draft the writer returns |

### The store integration tabs

| Setting | Type | Default | What it does |
|---|---|---|---|
| Switched on | on/off | off | Switches the whole integration on. With it off, the store's events are still detected and are recorded as skipped with the reason |
| One switch per event | on/off | off | Chooses which of that store's events send a message |

WooCommerce adds one setting of its own:

| Setting | Type | Default | What it does |
|---|---|---|---|
| Shipped status | list of the store's order statuses | empty | WooCommerce has no shipped status of its own, so pick the status your store uses and Order shipped fires when an order moves to it. The status is stored by its key, so translating its label does not break it. With no status picked, the event stays quiet rather than sending a wrong message |

Salla, Zid and Ecwid show the webhook address that platform has to call, with the key already in it.

### The Templates tab

| Setting | Type | Default | What it does |
|---|---|---|---|
| Event switch | on/off | off | Switches one event on or off |
| Recipients for the event | text | empty | Numbers for this event, when they should differ from the default recipients |
| Device for the event | list | empty | The device this event sends from. More specific than the default device on the Connection tab |
| Template per language | text | the plugin's default text | The message for that event in English, Arabic and Hindi |

### The Subscription tab

The four limits are settings, not fixed numbers, because the service changes its plans. Change them here when your plan changes and the usage bars follow.

| Limit | Default | Where the usage comes from |
|---|---|---|
| Devices | 1 | The device list the service returns |
| Messages per month | 1000 | Rows recorded as sent this month in this site's log |
| API requests per month | 10000 | Requests this plugin made this month, counted as they are sent |
| Campaigns per month | 100 | Campaigns created from this plugin this month |

### Which device is used

One site can send from more than one device. Three places choose a device, and the more specific one wins:

1. The device set for the event on the Templates tab, when it is set.
2. The default device on the Connection tab, for every event that has no device of its own.
3. The device id on the Connection tab, as the last fallback.

Every send form and every campaign has its own device selector, so a manual send never depends on the event settings.

## 10. The log

The **Log** tab lists every message and every skipped event, newest first, with the integration, the event, the recipient, the status, the number of attempts, the exact text, the device, the HTTP code and the service's answer. It filters by status and by integration, and it carries the same retention note as the setting.

Three statuses, the same as the Joomla packages: `sent` (the service accepted the message), `failed` (a request was made and refused, or no answer arrived), `skipped` (nothing was sent, on purpose, with the reason).

The **Reports** tab builds its counts from the same table, per device, per event and per campaign, so a report never disagrees with the log.

## 11. The generic hook

Any other plugin or custom code can send a message through the plugin:

```php
do_action( 'w360n_send', 'Your message text', '201030741766' );

do_action( 'w360n_notify', array(
    'message'    => 'Order {order_number} is ready.',
    'recipients' => '201030741766',
    'data'       => array( '{order_number}' => '1042' ),
) );
```

The custom message event has to be switched on in the Templates tab before the hook sends anything. The message goes through the same device rules, the same retry, the same duplicate guard and the same log as every other event.

## 12. Troubleshooting

| Symptom | What it means | The fix |
|---|---|---|
| Nothing is sent at all | The token is missing, the terms are not accepted, or the event is off | Check the Connection tab first: the token, the terms box, and the device selector |
| The token box looks empty after a reload | This is how it works: a saved secret is never sent back to the browser | The line under the box says whether a value is saved |
| Test connection returns no devices | The token is wrong, or the account has no device | Check the token in the dashboard, and create and pair a device |
| A row says `invalid_recipient` or `no_usable_recipient` | The number is local or malformed, or the order has no phone and the fallback is off | Set the country code, or turn on the default recipients, or allow orders without a customer phone |
| A row says `already_sent` or `duplicate` | The duplicate guard doing its job | Nothing to do |
| A row says `in_progress` | A second request arrived while the first was still sending | Nothing to do |
| A row says `guard_error` | The claim could not be written, so the plugin did not send | Check the database is writable, then send again |
| A message failed with no HTTP code | The site could not reach the service | Check the server's outbound HTTPS and any firewall |
| A message failed with 401 or 403 | The service refused the token | Paste the token again and save |
| A message failed with 429 | A rate or plan limit was reached | Wait, and check the Subscription tab and your plan |
| A webhook from Salla, Zid or Ecwid is rejected with 401 | The webhook key is empty or does not match | Generate a key and paste the address the tab shows into the platform |
| A test message never arrives but the log says sent | Sandbox mode is on | Turn sandbox mode off and send again |

## 13. Licence, version and changelog

GPL-2.0-or-later. The full text is in [LICENSE](LICENSE).

Current version **1.1.10**, released on this repository and uploaded to WordPress.org on 10 December 2026. The version in the plugin header, the `Stable tag` in `readme.txt`, the changelog entry and the tag carry the same number.

Full history: [CHANGELOG.md](CHANGELOG.md) and [RELEASE_HISTORY.md](RELEASE_HISTORY.md).

## 14. Documentation in this repository

| File | What it covers |
|---|---|
| [INSTALLATION.md](INSTALLATION.md) | Install and first-run setup |
| [USER_GUIDE.md](USER_GUIDE.md) | Step-by-step tasks |
| [SETTINGS.md](SETTINGS.md) | Every setting with its type, default and effect |
| [docs/ui-reference.md](docs/ui-reference.md) | Every tab, field and expected result |
| [FEATURES.md](FEATURES.md) | What the plugin does, by area |
| [COMPATIBILITY.md](COMPATIBILITY.md) | WordPress and PHP requirements, and what was tested |
| [TROUBLESHOOTING.md](TROUBLESHOOTING.md) | Why a message did not go out, and what to do |
| [FAQ.md](FAQ.md) | Short answers to common questions |
| [SECURITY.md](SECURITY.md) | How the plugin handles tokens and data |
| [docs/hooks-and-events.md](docs/hooks-and-events.md) | The public hooks, the event keys, the webhook routes and the duplicate guard |
| [docs/api-integration.md](docs/api-integration.md) | The API client: address, authentication, redaction, what leaves the site |
| [docs/updates.md](docs/updates.md) | How a site gets a new version, and where 1.1.10 stands on WordPress.org |
| [docs/source-structure.md](docs/source-structure.md) | The source tree, the classes and the path a message takes |
| [docs/package-files.md](docs/package-files.md) | Every file in the installable ZIP |
| [docs/public-sources.md](docs/public-sources.md) | Where every fact in this repository comes from |
| [docs/release-process.md](docs/release-process.md) | The protocol every future release follows |

The plugin's source is in [`src/`](src): the 1.1.10 build, unpacked and unchanged. [docs/source-structure.md](docs/source-structure.md) records exactly where that tree came from, with its size and SHA-256.

## 15. Support

- Whats360: https://whats360.live
- Account and dashboard: https://whats360.live/user/
- Open a ticket: https://whats360.live/user/tickets
- Product page: https://affiegy.com/whats360-notifications/
- WhatsApp support: 201030741766
- Whats360 terms: https://affiegy.com/whats360-terms/
- Whats360 privacy policy: https://whats360.live/privacy

Notivane is the name of this plugin and of the brand behind it; Whats360 is the messaging service it sends through. Both belong to the same developer. This plugin is not affiliated with, endorsed by, or part of WordPress, WooCommerce or Automattic Inc.

## Contact / التواصل

- Whats360 business WhatsApp: **+201030741766**
- WhatsApp link: **https://wa.me/201030741766**
