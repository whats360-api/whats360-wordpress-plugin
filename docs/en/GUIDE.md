# Notivane Order Alerts — Whats360 notifications for WordPress — user guide

Version **1.1.10** · WordPress 6.0 or later, tested up to 7.2 · PHP 7.4 or later · GNU GPL v2 or later

Repository: https://github.com/whats360-api/whats360-wordpress-plugin · Package: `notivane-order-alerts-1.1.10.zip`

العربية: [docs/ar/GUIDE.md](../ar/GUIDE.md) · Listing text: [docs/LISTING.md](../LISTING.md)

---

## 1. What it does and who it is for

Notivane Order Alerts connects a WordPress site to your own Whats360 account and sends a WhatsApp message when something happens on the site: a new order, an order status change, a new post, a new comment, a new user, or any event your own code hands to the plugin. It works on any WordPress site, with or without a store, and it can also send a message by hand or to a list of numbers as a campaign.

It is built for the shop owner or site owner who wants the news on their phone instead of refreshing a screen, and for the small team that answers "did it send?" a month later and needs a log that says so. The plugin reads events and sends messages; it never changes an order, a post, a user or a status.

## 2. Requirements

| Requirement | Value |
|---|---|
| WordPress | 6.0 or later, tested up to 7.2 |
| PHP | 7.4 or later |
| Whats360 account | Required: the API token comes from it |
| Device | Required: messages are sent from a device on that account, connected to a phone |
| Store plugin | Optional: WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid, MemberPress, WP Simple Pay, Salla or Zid |
| Access | An administrator who can install plugins (`manage_options`) |

## 3. Installation, step by step

1. In WordPress open **Plugins**, **Add New Plugin**, **Upload Plugin**, choose `notivane-order-alerts-1.1.10.zip`, press **Install Now**, then **Activate**.
2. The plugin appears in the plugin list under the folder `notivane-order-alerts`, and in the admin menu as **Order Alerts**. Activation creates the log table `wp_w360n_log` and writes the default settings; nothing else on the site is touched.
3. Open **Order Alerts**, then the **Connection** tab, and paste your API token. Save.
4. Press **Test connection**. The plugin reads the device list from your account and saves it, so the device selector fills itself.
5. Choose the device that will send, on the same tab.
6. Tick the terms acceptance box and save. Nothing is sent before it is ticked.
7. Open the **Templates** tab and switch on the events you want. If you use a store plugin, open that store's tab and switch the store on first, then its events.

## 4. Every setting, and what it changes

Settings live on one screen. Each table below is one tab of that screen.

### Connection tab

The tab that decides whether anything can be sent at all.

| Setting | Type | Default | What it changes |
|---|---|---|---|
| API token | text, secret | empty | The token from your Whats360 account. It is stored once and never shown again: after a reload the box is empty with a line saying a value is saved. Leave it empty to keep it, type a new one to replace it, or tick **Remove the saved token** to delete it. |
| Device id | text or list | empty | The device that sends. Pick one from the list once **Test connection** has run, or type the id by hand. |
| Default recipients | text | empty | Numbers with the country code, separated by commas. Used when an event has no recipients of its own and the order carries no customer phone number, and by every event while **Send to** is on. |
| Send to | on/off | off | Off, an order message goes to the customer's phone number when the order has one. On, every event goes to the default recipients instead, for a shop that keeps all its notifications on its own numbers. |
| Country code | text, digits | the store country | Added in front of a local number when the order does not say which country it is in, for example 20 for Egypt. A number that already starts with + or 00 is used as it is. |
| Orders without a customer phone | on/off | off | Off, such an order is sent to the default recipients. On, that message is skipped and the log row says why. |
| Deleting the plugin | on/off | off | Off, deleting or replacing the plugin keeps the settings, token, devices, templates and log. On, the plugin removes all of it from the database when it is deleted. |
| Message language | list | follow the site language | Which template language is sent: English, Arabic, Hindi, or the site language when it is one of those. |
| Tries per message | number, 1 to 5 | 3 | How many times a message is retried when the network or the service fails. A message the service rejects is not retried, because it would fail the same way. |
| Keep log entries for | number, 1 to 365 days | 30 | A daily task deletes log entries older than this. The same note is shown on the Log tab. |
| Webhook key | text | empty | The shared secret Salla, Zid or Ecwid must send with their webhook, in the `X-W360n-Key` header or as `?key=` on the address. Empty means the webhook endpoints stay closed and a request without the key is rejected with 401. **Generate a key** creates one; generating a new key replaces the old one, so the address has to be updated in the platform too. |
| Sandbox mode | on/off | off | Adds `sandbox=true` to every request, so the service answers without delivering. A banner stays visible on every plugin screen while it is on. |
| Support number | text | 201030741766 | The number the Contact support button opens, with the site name, site address, plugin version and current page already written into the message. |
| Terms acceptance | checkbox | unticked | Required before anything is sent. The time of the acceptance is stored with the settings. |

### AI tab

Optional. It drafts text into a field and stops there: it never saves and never sends.

| Setting | Type | Default | What it changes |
|---|---|---|---|
| AI writer | on/off | off | Shows or hides **Write with AI** next to message fields. While it is off the button is not offered. |
| Gemini API key | text, secret | empty | Your own key from Google AI Studio. Saved once and never shown again; each site needs its own key. |
| Model | list | the first model Google returns for the key | The list comes from Google for the saved key and is refreshed every twelve hours. Save a key first, then reload the tab. |
| Default language | list | site language | The language a draft is written in when you do not pick one at the button. |
| Default tone | list | friendly | The tone a draft is written in. The button offers friendly, formal and promotional. |
| Maximum message length | number | plugin default | The longest draft the writer returns; the draft is written under that length. |

### Store integration tabs

Nine tabs, one per store integration: WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid, MemberPress, WP Simple Pay, Salla and Zid. Every tab is always visible, whether or not its plugin is installed; a tab for a plugin that is not active says so and does nothing.

| Setting | Type | Default | What it changes |
|---|---|---|---|
| Switched on | on/off | off | Switches the whole integration on. With it off the store's events are still detected and recorded as skipped, with the reason, so you can see what would have been sent. |
| One switch per event | on/off | off | Chooses which of that store's events send a message. Each event also has its own recipients, device and template on the Templates tab. |
| Shipped status (WooCommerce only) | list of the store's order statuses | empty | WooCommerce has no shipped status of its own, so pick the status your store uses and Order shipped fires when an order moves to it. The status is stored by its key, so translating its label does not break it. With no status picked the event stays quiet rather than sending a wrong message. |

### Templates tab

One template per event in English, Arabic and Hindi, with the placeholders for that event listed above the text and a preview of the message.

| Setting | Type | Default | What it changes |
|---|---|---|---|
| Event switch | on/off | off | Switches one event on or off. |
| Recipients for the event | text | empty | Numbers for this event, when they should differ from the default recipients. |
| Device for the event | list | empty | The device this event sends from. More specific than the default device on the Connection tab. |
| Template per language | text | the plugin's default text | The message for that event in English, Arabic and Hindi. |

### Subscription tab

Four limits and usage bars built from this site's own log. They are settings, not fixed numbers, because the service changes its plans.

| Setting | Type | Default | What it changes |
|---|---|---|---|
| Devices | number | 1 | How many devices the plan allows; the usage comes from the device list the service returns. |
| Messages per month | number | 1000 | Messages allowed per month; the usage counts rows recorded as sent this month in this site's log. |
| API requests per month | number | 10000 | Requests allowed per month; the usage counts requests as they are made. |
| Campaigns per month | number | 100 | Campaigns allowed per month; the usage counts campaigns created from this plugin this month. |

## 5. Connecting WhatsApp

Three things have to be true before a message can go out: a Whats360 account with a token, a device on that account that is connected to a phone, and at least one recipient number. This section does them in order.

1. Create a Whats360 account or open the one you have, at https://whats360.live/user/.
2. Copy the **API token** from your account's developer page. Treat it like a password: anyone who has it can send from your account.
3. In WordPress open **Order Alerts**, **Connection**, paste the token and save. The box stays empty after saving, with a line under it saying a value is saved; that is how a saved secret behaves.
4. Press **Test connection**. The plugin asks the service for the devices on the account and saves the list. If it returns nothing, the token is wrong or the account has no device yet.
5. Open the **Devices** tab and create a device if the account has none. Connect it to a phone once, with the pairing code the dashboard shows. After that it stays connected.
6. Choose the device in **Device** on the Connection tab, then tick the terms box and save.
7. Add the numbers that must always receive a message in **Default recipients**, with the country code and no leading zero, and set **Country code** for local numbers from your store.
8. Salla, Zid and Ecwid send to the site instead of the site sending to them. For those three, press **Generate a key** on the Connection tab, then paste the webhook address the store's tab shows into the platform, key included.

### The business number

The message leaves from the WhatsApp number of the **device** you picked, not from a number the plugin invents. The recipient therefore sees a number they may already know: your shop's own line. One site can send from more than one device; the device set for an event wins over the default device, and a manual send or a campaign has its own device selector. To change the sending number, connect a different device on the account and pick it in **Device**.

### One real order, end to end

1. Turn on one event only: WooCommerce, **Order placed**, for a store, or **New post** for a site without a store. Leave the rest off so the test is unambiguous.
2. Place one small real order in the store (or publish one private test post). Use a real checkout, not an admin-only save, the first time.
3. Watch the phone that belongs to the device. The message should arrive within seconds, with the order number and total filled in.
4. Open **Order Alerts**, **Log**. The newest row should read `sent`, with the HTTP code, the number of attempts, the exact text and the service's answer.
5. Open **Reports** and confirm the same send is counted there. A report that disagrees with the log is a bug worth reporting.
6. Place the same event a second time, or reload the order screen and save again: the second row must say `skipped` with `already_sent` or `duplicate`. That is the duplicate guard proving itself.

## 6. Five-minute test checklist

Run this before you tell anyone the shop is live. Each line is something you can see for yourself; tick it only when you have seen it.

| # | Check | What you should see |
|---|---|---|
| 1 | The plugin is active and the terms box is ticked | Plugins shows it active, and the Connection tab keeps the terms ticked after a reload |
| 2 | The token is saved | The line under the token box says a value is saved |
| 3 | A device is chosen | **Device** shows the device, and the Devices tab shows it connected |
| 4 | At least one recipient is a full international number | **Default recipients** holds a number with its country code and no leading zero |
| 5 | Only the events you want are on | Templates and the store tabs show the rest off |
| 6 | Test connection answers with a device list | No error line, and the selector is filled |
| 7 | One real order produced one message | The phone received it, with the order number and total |
| 8 | The log row says `sent` | Log, newest row: `sent`, HTTP 2xx, one attempt |
| 9 | A repeat of the same event did not send twice | The second row says `skipped` with `already_sent` or `duplicate` |
| 10 | Sandbox mode is off | No banner on the plugin screens, and the message really arrived |

If a line fails, read the log first: the row names the reason in words. Section 8 maps the usual reasons to a fix.

## 7. FAQ

**Do I need a store plugin?**

No. The site events (new post, new comment, new user) and the two public hooks work on any WordPress site. A store tab only adds that store's order events.

**Will the customer see the message?**

That depends on **Send to**. Off, an order message goes to the phone number on the order when there is one. On, every message goes to **Default recipients**, which is normally the shop's own numbers. Check which one you want before going live.

**Can the same order send twice?**

No. The order, event, new status, recipient and integration are hashed into one key, a claim is written before the send, and a finished claim blocks a second copy. The second attempt is logged as `skipped` with `already_sent`, `in_progress` or `duplicate`.

**Does the AI writer send anything?**

No. It writes a draft into the field and stops. It never saves and never sends, and it needs your own Google AI Studio key.

**Is the token safe?**

It is stored in the site database, never written to the log, and never sent back to the browser. The API client also strips `token=`, `key=` and any `Bearer` value out of any answer before storing it.

**What leaves my site?**

A send carries the message text, the recipient number, the device id and the values the template was filled with, plus the token in an `Authorization` header. No database dump, no user list, no order table. With the AI writer, the brief goes to Google Gemini with your key.

**How does a site get a new version?**

Only from WordPress.org, for the slug `notivane-order-alerts`. The plugin ships no updater of its own.

## 8. Troubleshooting

Start at the log: **Order Alerts**, **Log**. One row per attempt and per skipped event, newest first, with the integration, event, recipient, status, attempts, the exact text, the device, the HTTP code and the service's answer. The table is `wp_w360n_log`.

| What you see | What it means | The fix |
|---|---|---|
| Nothing is sent at all | The token is missing, the terms are not accepted, or the event is off | Check the Connection tab first: the token, the terms box, the device selector |
| The token box looks empty after a reload | This is how it works: a saved secret is never sent back to the browser | The line under the box says whether a value is saved |
| Test connection returns no devices | The token is wrong, or the account has no device | Check the token in the dashboard, and create and pair a device |
| A row says `invalid_recipient` or `no_usable_recipient` | The number is local or malformed, or the order has no phone and the fallback is off | Set the country code, add the default recipients, or allow orders without a customer phone |
| A row says `already_sent` or `duplicate` | The duplicate guard doing its job | Nothing to do |
| A row says `in_progress` | A second request arrived while the first was still sending | Nothing to do |
| A row says `guard_error` | The claim could not be written, so nothing was sent | Check the database is writable, then send again |
| A message failed with no HTTP code | The site could not reach the service | Check the server's outbound HTTPS and any firewall |
| A message failed with 401 or 403 | The service refused the token | Paste the token again and save |
| A message failed with 429 | A rate or plan limit was reached | Wait, and check the Subscription tab and your plan |
| A webhook from Salla, Zid or Ecwid is rejected with 401 | The webhook key is empty or does not match | Generate a key and paste the address the store's tab shows into the platform |
| A test message never arrives but the log says sent | Sandbox mode is on | Turn sandbox mode off and send again |

## 9. Notes for this version

Version 1.1.10 was uploaded to WordPress.org on 10 December 2026 and is under review there. While a plugin is in review, WordPress.org has no source repository for it and no update to serve, so until that review finishes the only installable file is the release asset on this repository. Nothing else in 1.1.10 is held back.

## 10. Support and licence

Notivane Order Alerts — Whats360 notifications for WordPress is free software under the GNU General Public License, version 2 or later, with no warranty. Using it means using the Whats360 service, which has its own plan, terms and refund policy.

- Account and dashboard: https://whats360.live/user/
- Open a ticket: https://whats360.live/user/tickets
- WhatsApp support: 201030741766 ([start a chat](https://wa.me/201030741766))
- Terms: https://affiegy.com/whats360-terms/
- Privacy policy: https://whats360.live/privacy

Download: https://github.com/whats360-api/whats360-wordpress-plugin/releases/download/v1.1.10/notivane-order-alerts-1.1.10.zip
