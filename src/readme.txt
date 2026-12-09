=== Notivane Order Alerts ===
Contributors: notivane
Tags: notifications, orders, alerts, chat
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send order and site notifications as chat messages from your own account for new posts, comments, users and store orders.

== Description ==

Notivane Order Alerts connects your WordPress site to Whats360, a chat messaging service (https://whats360.live), and sends chat messages when something happens on the site. A Whats360 account and API token are required.

It works on any WordPress site. No store plugin is required: the site events and the generic hook are enough to be useful.

Supported integrations, each with its own tab:

* WooCommerce: order placed, processing, shipped, completed, cancelled, refunded, payment failed.
* Easy Digital Downloads: purchase complete, revoked, refunded, failed.
* SureCart: purchase created, order paid, purchase revoked.
* FluentCart: order paid, placed offline, order shipped, cancelled, refunded.
* MemberPress: membership created, membership stopped, payment completed.
* WP Simple Pay: payment completed, payment failed.
* Ecwid by Lightspeed, Salla and Zid: through the webhook endpoint.

Every integration tab is always visible, whether or not the store plugin behind it is installed. A tab for a plugin that is not active says so and does nothing, and the hooks for that integration are only registered when its plugin is active.

Ten more tabs do the rest. Connection holds the token and the settings, and the Log lists every message with its status. Templates holds one editable template per event in English, Arabic and Hindi, with the placeholders listed and a preview of the message the customer receives. Devices lists, creates, connects, disconnects and deletes the sending devices, with the pairing code. Send sends text, image, video, audio and document messages. Campaigns creates campaigns, adds recipients, and starts, pauses, resumes, stops and deletes them. Reports shows sent, failed and skipped counts per device, per event and per campaign. Subscription shows the plan, its four limits and the live usage. Guide holds the full documentation with a sidebar, tables and a search box, and a question mark next to every setting links to its section. Terms of Use holds the terms text the acceptance box refers to.

The generic hook lets any other plugin or custom code send a message:

`do_action( 'w360n_send', 'Your message text', '201234567890' );`

`do_action( 'w360n_notify', array( 'message' => 'Order {order_number} is ready.', 'recipients' => '201234567890', 'data' => array( '{order_number}' => '1042' ) ) );`

Messages are retried when the network or the service fails, and every message is recorded in the Log tab as one row, with the number of attempts, its status, HTTP code and error. An event that is not sent is recorded too, with the reason.

== External services ==

Notivane is the name of this plugin and of the brand behind it, and Whats360 is the messaging service the plugin sends through. Both belong to the same developer.

This plugin is not affiliated with, endorsed by, or part of WordPress, WooCommerce, or Automattic Inc.

= Whats360, the messaging service =

What it is and what it is used for: Whats360 is a chat messaging service. The plugin uses it to send one chat message for each event you switch on, such as a new post, a new comment, a new user or an order event, and for each campaign you start. Whats360 delivers the message to the recipient's phone; the plugin only builds the message and asks the service to send it.

Who provides it: Whats360 (https://whats360.live) is a service operated by the same developer who maintains this plugin.

An account at https://whats360.live/user/register and an API token are required before the plugin can send anything. The Connection tab links to that page.

What is sent to it, and when: nothing is sent when the plugin is installed or activated. Your API token, the device id, the recipient phone number and the message text go to Whats360 only when you press Test connection, when you refresh or act on the device list, when you open the Campaigns tab with a device selected, or when a message is sent. The fields for each event are listed in "What is sent, event by event" below.

Links:
* Service: Whats360, https://whats360.live
* Terms of service: https://affiegy.com/whats360-terms/ (published on the developer's site)
* Privacy policy: https://whats360.live/privacy

= ntv-api.notivane.workers.dev, the API endpoint =

What it is and what it is used for: this is the address the plugin sends its requests to, over HTTPS, and each request goes on from there to your Whats360 account. It is the only endpoint the plugin talks to.

Who provides it: the endpoint is run by the same provider that runs Whats360, which is the same developer who maintains this plugin.

What is sent to it, and when: the requests listed in "What is sent, event by event" below, at the same moments. Each one carries your API token in the Authorization header and the device id, and a message also carries the recipient phone number and the message text. The endpoint receives nothing beyond the fields listed here and in the next section.

Links: the Whats360 terms of service and privacy policy cover this endpoint as well. They are the same two links, and there is no separate policy for the endpoint.
* Endpoint: https://ntv-api.notivane.workers.dev
* Terms of service: https://affiegy.com/whats360-terms/ (published on the developer's site)
* Privacy policy: https://whats360.live/privacy

== What is sent, event by event ==

The plugin sends nothing when it is installed or activated, and it has no telemetry of its own. Requests to the endpoint above, which passes them to Whats360, start only when you do one of these:

* press Test connection on the Connection tab: the plugin sends your API token and asks for the device list;
* press Refresh list on the Devices tab, or use any device action there: the token, plus the device id for an action on one device;
* open the Campaigns tab with a device selected: the token and the device id, to list the campaigns on that device;
* send a message, from the Send tab, from an event you switched on, or from a campaign: the token, the device id, the recipient phone number and the message text.

The message text carries the details of the event:

* new post: the post title, its address, the author's display name and the site name;
* new comment: the commenter's name, the comment text, the post title and the site name;
* new user: the user's display name and email address;
* order events: the customer's name, phone number, order number, order total and order status, as the store plugin reports them;
* campaigns: the message you wrote, and the phone numbers and optional names you pasted.

Customer and order details therefore do reach the endpoint and Whats360, but only inside the text of a message you switched on, and only the fields listed above. Nothing else about your site, your customers or your orders is sent: no analytics, no usage reporting and no update checks.

The plugin keeps the same details in its log table, so you can see what was sent and what failed. A daily task deletes rows older than the retention period you set, 30 days by default. Whats360 keeps and processes what it receives under its own privacy policy, linked above.

The plugin refuses every one of those requests until the merchant ticks the box on the Connection tab that accepts the terms of use shown on the Terms of Use tab, and the time of that acceptance is stored with the settings.

The webhook endpoint is protected by the shared key and by nothing else:
* The key is the only protection on the endpoint. It is read from an x_w360n_key header first and from the key parameter second, because Salla, Zid and Ecwid only accept a pasted address. A request that carries neither is refused with 401 before the plugin reads the body.
* The endpoint accepts up to 600 requests a minute per site. Above that it answers 429 and nothing is sent; the request is not queued and the plugin does not retry it.
* Anyone who holds the key can make this site send a message to any number, because the endpoint sends to the customer number that arrives in the payload. Keep the key private.
* If the key is ever leaked, generate a new one on the Connection tab and paste the new webhook address into every store. Generating a new key replaces the stored one immediately, so the old address stops working at once.
* The webhook address is itself a secret. It carries the key as a parameter, because Salla, Zid and Ecwid only accept a pasted address and cannot add a header, so the full address is written into that platform's settings and into this site's server access log every time a webhook arrives. Treat the address like a password: do not paste it into a ticket, a screenshot or a chat.

== Terms of use ==

This plugin is an interface to an external messaging service. You need your own account there before the plugin can send anything, and using the plugin means using that service.

What you are responsible for:

* the messages you send, and the phone numbers you send them to;
* having permission to message those people. Messages sent without permission can break the rules of the messaging platform and the law where you operate;
* keeping your API token private. Anyone who has it can send from your account;
* the wording of your templates and campaigns, and the accuracy of the details they contain.

What the service is responsible for:

* delivering the messages and running your account;
* what it does with the data it receives. Its privacy policy, set by that service, covers that.

The refund and cancellation policy is set by that service.

The plugin itself is free software, released under the GNU General Public License version 2 or later, and comes with no warranty, as that licence says.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install the zip through Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Notivane Order Alerts > Connection, follow the link there to create an account with the service, sign in, copy your API token, paste it, save, and use Test connection to read the device list.
4. Read the Terms of Use tab and tick the box on the Connection tab that accepts them. Nothing is sent until it is ticked; a site that already had a token counts as accepted.
5. Choose the default device, switch on the events you want in the Templates tab, and the integrations you want in their own tabs.

== Frequently Asked Questions ==

= Does it need WooCommerce? =

No. It works on a plain WordPress site. WooCommerce is one of the integrations.

= What happens if I deactivate a store plugin? =

Its tab stays visible and says the plugin was not detected. Nothing else changes.

= Which integrations are verified? =

WooCommerce, Easy Digital Downloads, SureCart and FluentCart use the actions those plugins fire. MemberPress and WP Simple Pay are built from their documented hooks and marked unverified in their tabs. Salla, Zid and Ecwid use the webhook endpoint, because those platforms run in their own cloud and fire no WordPress order hooks.

= Where do the messages come from? =

From your own account on the messaging service, using the device you choose. The plugin does not send anything to any other service.

= What data leaves the site? =

The recipient phone number, the device id and the message text go to the service API at https://ntv-api.notivane.workers.dev so the message can be delivered. The message text carries the details of the event: the post title, the commenter's name and comment, the user's name and email, or the customer's name, phone, order number and total. The full list is in the "What is sent, event by event" section above. The same details stay in the site's log table until the retention period you set.

= Is the token safe? =

The token is stored in one option and never displayed. Every error, response and log row is redacted before it is stored or shown, and the raw response body is not kept at all: the Response block is drawn from the redacted fields.

When a send is queued instead of sent immediately, the recipient number and the message text are stored in the queue row's own arguments. Action Scheduler keeps that row after the action runs, in its finished state, so the number and the text stay in the queue table until the row is removed. This plugin does not remove a finished row on its own; uninstalling with the delete-data box ticked removes every row this plugin put there, waiting or finished, along with the log table.

= What happens to my settings when I update? =

Nothing is reset. The option keeps its name and every key it had; only missing settings are filled in.

== Changelog ==

= 1.1.7 =

* WordPress events that are not about an order (new post, new comment, new user) are sent again, and each one is deduplicated on the object it is about: a post on its post id, a comment on its comment id, a user on the user id. That record is a guard row and lives 48 hours, like an order event's.
* The generic w360n_notify hook is deduplicated separately and briefly: the same text to the same numbers is sent once, and a second call inside ten minutes is skipped. It writes no guard row, so a reminder or a report that repeats the same words every hour is not silenced for two days; it goes out again once the ten minutes have passed. A store webhook whose body was already received in the last ten minutes is answered as a duplicate and not sent again.
* The duplicate guard claims a send with an INSERT IGNORE and checks the affected row, because add_option() in WordPress 6.0 and later reports success for an existing row. Two simultaneous requests can no longer both claim the same event.
* A claim carries a token, so a run whose claim expired and was taken over cannot send the message a second time.
* When Action Scheduler refuses a queued send, the failure is logged and the message is sent straight away instead of being left reserved and silent.
* The deadline is checked before every attempt and before each recipient, so no attempt starts after the budget has run out. It is checked between attempts, not during one, so the real ceiling on a synchronous send is the ten-second budget plus the time of the single request that was already running when the budget expired (six seconds at most).
* FluentCart: the shipped event now hangs on FluentCart's documented shipping hook. SureCart: the paid event comes from the order being paid, not from purchase_invoked, which only means access was granted.
* A template value the store does not provide is cleaned up in one place, before the message is sent: an empty customer name no longer leaves "Hi ," behind, and a label whose value is gone (an empty tracking link or an empty total) goes with it. Arabic, English and Hindi text keeps its own punctuation.
* Version 1.1.7.

= 1.1.6 =

* The readme now describes the plugin's behaviour exactly: every integration tab is always visible, and the external services section describes Whats360 and its API endpoint separately, saying what is sent to each, when, and where the terms and privacy policy are. It also states that the plugin is not affiliated with WordPress, WooCommerce or Automattic, and that Whats360 is a service operated by the same developer who maintains the plugin.
* The log cleanup hook is registered when the plugin loads, so WP-Cron runs it; it was only registered inside the admin before, so old log rows could outlive the retention period.
* Removed the load_plugin_textdomain() call, which WordPress.org does not need.
* The Salla, Zid and Ecwid webhook addresses now come with a random shared key: it is created with the Generate a key button on the Connection tab, shown next to each webhook address, and a request without it is rejected with 401 before the plugin reads or writes anything. Until a key exists those endpoints stay closed.
* Order events are handed to Action Scheduler when it is available (WooCommerce ships it), so the request that places the order no longer waits on the messaging service. Sites without it keep the synchronous send, bounded by a 6-second timeout and a 10-second deadline.
* One notification per order event, per status and per recipient: the plugin claims each send with an INSERT IGNORE on the options table and checks the affected row, so exactly one request can win even when two arrive in the same instant. The identity of a send is the integration, the event, the order, the status and the recipient, so a repeated hook cannot send the same event twice, while the same order number reported by two different integrations is two different sends. A failed send stays retryable.
* Test connection now fills an empty Device id with the first device on the account, and a message sent while the Device id is still empty uses the first saved device instead of being skipped. The Connection tab warns only when the account has no device at all.

= 1.1.5 =

* Terms of Use tab with a required acceptance before anything is sent.
* The terms link now uses the final address with its trailing slash.
* The readme names the external service and explains what is sent to it.

= 1.1.4 =
* A rejected Send, test message or connection test writes a log row with the reason.
* A service rejection reads as a sentence, not a raw HTTP error, with the reason in the Log.
* The Log recipient column stores the number used; the typed number stays in the row's context.
* Webhook: the key is read from the X-W360n-Key header first, with ?key= as a fallback, and is never logged.
* A Terms of Use tab, and sending needs it accepted on the Connection tab; a site that already had a token saved counts as accepted.

= 1.1.3 =
* Local phone numbers get their country code: the order's country first, then a Country code setting. A number that starts with + or 00 is used as it is.
* Order messages go to the customer's phone number; a Send to switch sends every event to the default recipients instead.
* WooCommerce: a Shipped status setting, and an event already sent for an order is not sent twice.
* Tracking link: also read from _tracking_url and tracking plugins.
* Two Connection switches, both off: skip orders with no customer phone, and delete all data on delete.
* Subscription tab: the accepted payment methods as a row of badges.

= 1.1.2 =
* Renamed to Notivane Order Alerts: "for WooCommerce" is gone from the name and the tags, because WooCommerce is one of nine integrations and is not required.
* Readme: External service, privacy and Terms of use sections.
* Readme: added the License URI, and the install steps now say where to get the API token.
* Connection tab: a link to the account page where the token is copied.
* A one-time setup notice on other admin screens points to the Templates and Connection tabs, and stops once a token is saved and an event is switched on.
* No change to how messages are sent, to the saved settings or to the log table.

= 1.1.1 =
* WooCommerce is no longer required: the plugin installs and activates without it, and the other integrations and the generic hook work on their own.

== Upgrade Notice ==

= 1.1.7 =
Fixes event delivery for posts, comments and new users, makes the duplicate guard atomic under simultaneous requests, and corrects the FluentCart and SureCart events.

= 1.1.6 =
Fixes the readme contradictions and the external services disclosure, registers the log cleanup task so WP-Cron runs it, and fills the device id automatically so event messages are not skipped on a fresh install.
