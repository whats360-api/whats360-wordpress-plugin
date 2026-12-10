# UI reference

Every tab of the plugin's admin screen, in the order the plugin renders them, with the fields it holds, what it is for, what you have to fill in, what you should see, and an example.

The screen is one page with a row of tabs. The tab list is built in this order: Connection, Devices, Send, Campaigns, Templates, AI, the nine store integrations, Reports, Log, Subscription, Guide, Terms of Use.

Defaults and full descriptions of every setting are in [../SETTINGS.md](../SETTINGS.md).

---

## 1. Connection

**Purpose.** Holds the account token, the sending device, the default recipients and the behaviour of the plugin as a whole. Nothing is sent until the token is saved and the terms are accepted here.

**Fields.** API token, Device id, Default recipients, Send to, Country code, Orders without a customer phone, Deleting the plugin, Message language, Tries per message, Keep log entries for, Webhook key, Sandbox mode, Support number, Terms acceptance.

**Required inputs.** API token, a device, and a ticked terms box. The rest has a working default.

**How to use.** Paste the token and press Save. Press Test connection to pull the device list. Choose the default device. Tick the terms box and save again.

**Expected result.** The Response block shows the HTTP code and the device list. The device selectors on every other tab fill with the account's devices.

**Example.** A shop pastes its token, presses Test connection and sees one device listed. It picks that device as the default, sets Message language to Arabic, leaves tries at 3 and retention at 30 days, and ticks the terms box.

---

## 2. Devices

**Purpose.** Everything about the phone lines that send your messages, without leaving WordPress.

**Fields and actions.** Refresh list, Create device (id required, name optional), Connect, Show pairing code, Status, Disconnect, Delete.

**Required inputs.** For Create device, a device id. For every other action, a device.

**How to use.** Refresh the list, create a device if the account has none, connect it, show the pairing code and scan it from the phone, then read Status to confirm.

**Expected result.** The list shows the account's devices with their state. The pairing code is drawn on the page as an image, or printed as a code with a refresh button when the service returns a code string.

**Example.** A new account has no devices. The shop presses Create device with the id `shop-main`, connects it, opens the pairing code, scans it with the shop phone, then presses Status and reads `connected` and `logged in`.

Every action needs the `manage_options` capability and a fresh nonce. Disconnect and Delete ask for confirmation first.

---

## 3. Send

**Purpose.** One-off messages from any device on the account.

**Fields.** Five forms: Text (device, recipient, message), Image (device, recipient, image URL, caption), Video (device, recipient, video URL, caption), Audio (device, recipient, audio URL), Document (device, recipient, document URL, caption).

**Required inputs.** A device, a recipient phone number, and either the message text or a public https media address. The message is required for text; the caption is optional for image, video and document.

**How to use.** Pick the type, choose the device, type the number, fill the text or paste the address, send, then read the Response block.

**Expected result.** A Response block with the HTTP code, the success flag, the message and every field the service returned. On failure, an Errors block with the code, the error string, what it means and what to do.

**Example.** Send an image with the address `https://example.com/offer.jpg` and the caption "Today only" to a customer number, then check the Response block for the message id the service returned.

A full international number, with + or 00 in front, is used as it is. A local number gets the country code added: the country on the order first, then the Country code setting.

---

## 4. Campaigns

**Purpose.** One message to a list of recipients, at a pace the service controls.

**Fields.** Device selector; campaign: name, message content, daily limit (maximum 1000, default 500), minimum delay in milliseconds (default 3000), maximum delay in milliseconds (default 7000), batch size (1 to 50, default 20), pause between batches in minutes, send hour start (default 8), send hour end (default 22), variables as name=value pairs, campaign type (promotional or transactional); recipients.

**Required inputs.** A device, a campaign name and the message. Recipients are added after the campaign exists.

**How to use.** Pick the device, create the campaign, paste the recipients one per line as phone or phone,name, then start it.

**Expected result.** The campaign appears with the state the service reports. Start begins sending, Pause stops sending but keeps the campaign, Resume continues a paused campaign, Stop ends it for good, Delete removes it from the account, Status shows the service's view of it.

**Example.** A shop creates a transactional campaign named "Weekend hours" with 500 messages a day, a 3 to 7 second pause between messages, batches of 20, sending between 8 and 22, pastes 120 numbers, and starts it.

---

## 5. Templates

**Purpose.** The message for each event, in each language, with the placeholders and a preview.

**Fields.** One row per event: the event switch, the recipients for that event, the device for that event, and one template per language (English, Arabic, Hindi). Placeholders are listed next to the field, and the preview shows the message the customer receives.

**Required inputs.** A switched-on event and a non-empty template. A recipient comes from the event, the default recipients, or the customer's phone number on the order.

**How to use.** Switch the event on, open the template for your language, write the message, insert placeholders from the list, read the preview, save.

**Expected result.** The preview shows the message with the placeholders replaced. If the event is off, the tab says nothing will be sent yet.

**Example.** Order shipped in Arabic: `مرحباً {customer_name}، تم شحن طلبك {order_number}. التتبع: {tracking_link}`. The preview shows the customer's name and order number filled in; if the order has no tracking link, the label is removed rather than printed as braces.

---

## 6. AI

**Purpose.** Settings for the AI writer that drafts message text.

**Fields.** AI writer on/off, Gemini API key (saved once, never shown again, with a Delete the saved key box), Model (the list Google returns for the key, refreshed every twelve hours), Default language, Default tone, Maximum message length, Test the key.

**Required inputs.** The writer switched on and a saved Gemini key. Each site needs its own key.

**How to use.** Switch it on, paste the key, save, reload the tab, choose the model, choose the default language and tone, set the longest message, press Test the key.

**Expected result.** Test the key makes one real call and reports which API answered, in how long and over what. The **Write with AI** button then appears next to the message field in Campaigns and next to every template field in Templates.

**Example.** A shop switches the writer on, saves its key, picks a model from the list, sets the tone to friendly and the length to 300, and presses Write with AI under the Order placed template with the hint "mention the 10% code SPRING". The draft appears in the field; nothing is saved and nothing is sent until the page is saved.

---

## 7. WooCommerce

**Purpose.** Order events from WooCommerce.

**Fields.** Switched on; one switch per event: order placed, order processing, order shipped, order completed, order cancelled, order refunded, payment failed; Shipped status list.

**Required inputs.** WooCommerce active on the site, the integration switched on, and at least one event switched on. Order shipped needs a status picked in Shipped status.

**How to use.** Open the tab, read whether WooCommerce is active, switch the integration on, switch the events on, pick the shipped status, save.

**Expected result.** The tab lists the events that store can send. With the integration off, events are still detected and recorded as skipped with the reason.

**Example.** A store uses a custom status `wc-shipped`. The shop picks it in Shipped status, switches Order shipped on, and the event fires when an order reaches that status.

---

## 8. Easy Digital Downloads

**Purpose.** Purchase events from Easy Digital Downloads.

**Fields.** Switched on; events: order placed (purchase complete), order revoked, order refunded, payment failed.

**Required inputs.** Easy Digital Downloads active, the integration switched on, at least one event on.

**How to use and expected result.** Same as WooCommerce, without the shipped status list.

**Example.** Switch on purchase complete only, so a digital store is told about new purchases and nothing else.

---

## 9. SureCart

**Purpose.** Purchase events from SureCart.

**Fields.** Switched on; events: purchase created, order paid, purchase revoked.

**Required inputs.** SureCart active, the integration switched on, at least one event on.

**Example.** Switch on order paid to be told when money actually arrives, not when access is granted.

---

## 10. FluentCart

**Purpose.** Order events from FluentCart.

**Fields.** Switched on; events: order paid, order placed offline, order shipped, order cancelled, order refunded.

**Required inputs.** FluentCart active, the integration switched on, at least one event on.

**Example.** Switch on order paid and order shipped, and leave the rest off, for a store that only wants those two messages.

---

## 11. Ecwid by Lightspeed

**Purpose.** Order events from Ecwid, which runs in its own cloud and pushes them to your site.

**Fields.** Switched on; events: order placed, order shipped, order delivered, order cancelled, order refunded; the webhook address to paste into Ecwid.

**Required inputs.** A webhook key on the Connection tab, the integration switched on, at least one event on, and the address pasted into Ecwid.

**Expected result.** Ecwid calls the address; the plugin answers 401 for a request without the key and records the event.

**Example.** Generate the key, copy the address from the tab, paste it into Ecwid's webhook settings, place a test order, read the Log.

---

## 12. MemberPress

**Purpose.** Membership events from MemberPress.

**Fields.** Switched on; events: membership created, membership stopped, payment completed.

**Required inputs.** MemberPress active, the integration switched on, at least one event on.

**Example.** Switch on membership stopped to be told when a subscription lapses.

---

## 13. WP Simple Pay

**Purpose.** Payment events from WP Simple Pay.

**Fields.** Switched on; events: payment completed, payment failed.

**Required inputs.** WP Simple Pay active, the integration switched on, at least one event on.

**Example.** Switch both events on, so a failed payment is visible the moment it happens.

---

## 14. Salla

**Purpose.** Order events from Salla, pushed to your site.

**Fields.** Switched on; events: order created, order shipped, order delivered, order cancelled, order refunded; the webhook address.

**Required inputs.** A webhook key, the integration switched on, at least one event on, and the address pasted into Salla.

**Example.** Paste the address into Salla's webhook field, place a test order, read the Log row for it.

---

## 15. Zid

**Purpose.** Order events from Zid, pushed to your site.

**Fields.** Switched on; events: order created, order shipped, order delivered, order cancelled, order refunded; the webhook address.

**Required inputs.** A webhook key, the integration switched on, at least one event on, and the address pasted into Zid.

**Example.** The same as Salla: paste the address, place a test order, read the Log.

---

## 16. Reports

**Purpose.** Numbers from this site's own log.

**Fields.** Range: today, the last 7 days, the last 30 days, or a custom start and end date.

**Required inputs.** None.

**How to use.** Pick a range and read the numbers.

**Expected result.** Messages sent, failed and skipped, the success rate, and the same numbers split per device, per event and per campaign.

**Example.** After a week, 210 rows: 198 sent, 4 failed, 8 skipped, a 94% success rate, and the skipped rows attributed to the event that was off.

---

## 17. Log

**Purpose.** Every attempt and every skipped event.

**Fields.** One row per attempt: when, the integration, the event, the recipient, the device, the status, the number of tries, the message, the HTTP code, the response. A skipped row carries the reason in place of the response. The tab states the current retention period.

**Required inputs.** None.

**How to use.** Read the newest rows first. A skipped row is the first place to look when an order produced no message.

**Expected result.** Each row tells you what happened, including the case where nothing was sent and why. The token never appears in any row.

**Example.** An order produced no message. The log shows a skipped row for that order with the reason "the event is off in Templates".

---

## 18. Subscription

**Purpose.** The plan, its limits and the live usage.

**Fields.** Plan name (as typed in), and the four limits with usage bars: Devices (default 1), Messages per month (default 1000), API requests per month (default 10000), Campaigns per month (default 100). Payment methods shown: Visa, MasterCard, Vodafone Cash, InstaPay and e-wallets. One link opens the plan page through the service redirect.

**Required inputs.** The plan name, typed by you; the limits, changed when your plan changes.

**Expected result.** Each usage bar follows the limit you set, and the numbers come from the device list and this site's own log.

**Example.** A shop on a 5000-message plan changes Messages per month to 5000 and watches the bar through the month.

---

## 19. Guide

**Purpose.** The full documentation inside the plugin.

**Fields.** A search box (label "Search the guide"), a sidebar of sections, and a question mark next to every setting that links to its section.

**Required inputs.** None.

**How to use.** Type in the search box to filter every section at once, or jump from the sidebar.

**Expected result.** The sections match the search; "No section matches that search." when nothing does. The sections are: overview, install, connection, devices, send, campaigns, events, integrations, reports, log, subscription, api, errors, sandbox, multi-device, security, troubleshooting, terms, support.

---

## 20. Terms of Use

**Purpose.** The terms text the acceptance box on the Connection tab refers to.

**Fields.** Text only.

**Required inputs.** None; the acceptance happens on the Connection tab.

**Expected result.** The plugin refuses every request it would make until the box on the Connection tab is ticked, and the time of the acceptance is stored with the settings.

---

## Screenshots

No screenshot is committed yet, and there is no `assets/screenshots/` folder in this repository. [../assets/README.md](../assets/README.md) names the twenty files that folder will hold, one per tab, and the rule each one follows; [source-structure.md](source-structure.md) records why none of the shipped screens has been captured for publication.
