=== Notivane Order Alerts ===
Contributors: notivane
Tags: notifications, orders, alerts, chat
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send order and site notifications as chat messages from your own account for new posts, comments, users and store orders.

== Description ==

Notivane Order Alerts connects your WordPress site to Whats360, a chat messaging service (https://whats360.live), and sends chat messages when something happens on the site. A Whats360 account and API token are required.

It works on any WordPress site. No store plugin is required: the site events and the generic hook are enough to be useful.

Supported integrations, each with its own tab:

* WooCommerce: order placed (at checkout, or created in the admin or through the REST API), processing, shipped, completed, cancelled, refunded, payment failed.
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

Whats360 provides the messaging service this plugin sends through, and using the service through this plugin is governed by Whats360's own published policies. They are published on the developer's site and on the service's site, and are the same links shown on the plugin's Terms of Use tab:

* Terms of service, privacy and refunds: https://affiegy.com/whats360-plugins/policies/
* Privacy policy: https://whats360.live/privacy

= Whats360, the messaging service =

What it is and what it is used for: Whats360 is a chat messaging service. The plugin uses it to send one chat message for each event you switch on, such as a new post, a new comment, a new user or an order event, and for each campaign you start. Whats360 delivers the message to the recipient's phone; the plugin only builds the message and asks the service to send it.

Who provides it: Whats360 (https://whats360.live) is a service operated by the same developer who maintains this plugin.

An account at https://whats360.live/user/register and an API token are required before the plugin can send anything. The Connection tab links to that page.

What is sent to it, and when: nothing is sent when the plugin is installed or activated. Your API token, the device id, the recipient phone number and the message text go to Whats360 only when you press Test connection, when you refresh or act on the device list, when you open the Campaigns tab with a device selected, or when a message is sent. The fields for each event are listed in "What is sent, event by event" below.

Links:
* Service: Whats360, https://whats360.live
* Terms of service, privacy and refunds: https://affiegy.com/whats360-plugins/policies/ (published on the developer's site)
* Privacy policy: https://whats360.live/privacy

= ntv-api.notivane.workers.dev, the API endpoint =

What it is and what it is used for: this is the address the plugin sends its requests to, over HTTPS, and each request goes on from there to your Whats360 account. It is the only endpoint the plugin talks to.

Who provides it: the endpoint is run by the same provider that runs Whats360, which is the same developer who maintains this plugin.

What is sent to it, and when: the requests listed in "What is sent, event by event" below, at the same moments. Each one carries your API token in the Authorization header and the device id, and a message also carries the recipient phone number and the message text. The endpoint receives nothing beyond the fields listed here and in the next section.

Links: the Whats360 terms of service and privacy policy cover this endpoint as well. They are the same links, and there is no separate policy for the endpoint.
* Endpoint: https://ntv-api.notivane.workers.dev
* Terms of service, privacy and refunds: https://affiegy.com/whats360-plugins/policies/ (published on the developer's site)
* Privacy policy: https://whats360.live/privacy

= Links that open in your browser =

These are plain links. The plugin sends nothing when you do not click them. The buttons "Open the webhooks page on the service", "Open HookURL on the service", "Open your plan page on the service" and the "Create an account with the service" link open an address on ntv-api.notivane.workers.dev that redirects your browser to the matching page of the service, with no parameters added. The "Contact support" button opens a WhatsApp chat in your browser with a message already written: it carries your site name, site address, plugin version and the plugin page you were on. Nothing is sent until you send that message yourself.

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

= Does "Sent" mean the message arrived? =

No. "Sent" means the messaging service accepted the message. The plugin cannot see whether it reached the phone, and it makes no promise of delivery.

= Does it need WooCommerce? =

No. It works on a plain WordPress site. WooCommerce is one of the integrations.

= What happens if I deactivate a store plugin? =

Its tab stays visible and says the plugin was not detected. Nothing else changes.

= Which integrations are verified? =

WooCommerce, Easy Digital Downloads, SureCart and FluentCart use the actions those plugins fire. MemberPress and WP Simple Pay are built from their documented hooks and marked unverified in their tabs. Salla, Zid and Ecwid use the webhook endpoint, because those platforms run in their own cloud and fire no WordPress order hooks.

= Why is a campaign file refused on my server? =

If the site sends its outgoing requests through a proxy, the plugin cannot pin the address it checked to the request: the proxy resolves the name itself. A campaign file is refused in that case, with a message that names the proxy, because an address that was not pinned cannot be trusted. Message and event sends are not affected. Ask the host to allow direct outgoing requests if you need campaign files.

= How long can a message be? =

The template field holds 4,096 characters, and that ceiling applies to the text as you type it, before the variables are filled. The message is longer once {customer_name}, {order_total} and the rest are filled in, so the text that goes out can be longer than 4,096 characters.

The finished text is measured too: if it is longer than 4,096 characters once the variables are filled, nothing is sent and the Log gets one line with the real length and the limit. A campaign message is not measured this way: its {{name}} and {{phone}} are filled by the service for each recipient, so the finished length is not known on the site.

= Where do the messages come from? =

From your own account on the messaging service, using the device you choose. The plugin does not send anything to any other service.

= What data leaves the site? =

The recipient phone number, the device id and the message text go to the service API at https://ntv-api.notivane.workers.dev so the message can be delivered. The message text carries the details of the event: the post title, the commenter's name and comment, the user's name and email, or the customer's name, phone, order number and total. The full list is in the "What is sent, event by event" section above. The same details stay in the site's log table until the retention period you set.

= Is the token safe? =

The token is stored in one option and never displayed. It is removed from the database whenever the plugin is deleted, even if you chose to keep the rest of the data. Every error, response and log row is redacted before it is stored or shown, and the raw response body is not kept at all: the Response block is drawn from the redacted fields.

When a send is queued instead of sent immediately, the queue row holds a reference, the integration and the event, never the message: the recipient number and the text wait in a temporary record that is deleted as soon as the queued send reads it. Action Scheduler keeps the row after the action runs, in its finished state, so a row queued by an earlier version, which did carry the number and the text, stays in the queue table until the row is removed. This plugin does not remove a finished row on its own; uninstalling with the delete-data box ticked removes every row this plugin put there, waiting or finished, along with the log table.

= What happens to my settings when I update? =

Nothing is reset. The option keeps its name and every key it had; only missing settings are filled in.

== Changelog ==

= 1.1.10 =

* A message is now measured once the variables are filled, not only as it was typed. If the finished text is longer than 4,096 characters nothing is sent, no request leaves the site, and the Log gets one line with the real length and the limit. The ceiling on the template screen and in its counter now comes from one constant instead of a number written into the page and the script.
* An amount with more than one dot and no thousands group, such as 1.2.5, is now written into the message as it arrived, with its currency code and one line in the Log. It used to lose every dot but the last and go out as 12.50, a wrong amount with nothing recorded. A proper thousands group such as 1.250.000 is read as before.
* The line that describes the retry setting now says what happens: the setting covers retries after a connection failure, a rate limit is retried separately at most twice, a server error is tried once and logged as unknown, and a request that timed out is not sent again.
* The campaign and template help now state that the service fills {{name}} and {{phone}} for each recipient, so a campaign message can be longer than the ceiling by the time it is sent and that growth cannot be measured on the site.
* Internal: the variable that holds the id of a queued send is named for what it holds.

= 1.1.9 =

* A new webhook key shorter than 8 characters is now refused when it is saved, and the previous key is kept. The refusal now shows on the screen: it used to be written first and then replaced by "Saved." in the same request. A key of 8 to 15 characters is accepted and the screens say that 16 or more is stronger; a key saved by an earlier version keeps working, with the same warning. The Log shows a key of 8 to 15 characters as its first four characters and an ellipsis, and replaces a shorter key only where it follows key=, so a short key no longer cuts the middle out of unrelated text.
* The empty-message check now covers the campaign screen too, and a template made of variables only ("{customer_name}" or "{order_total}" on its own) is refused instead of sending a stand-in word or a bare amount. A message that is only an emoji is accepted, where it used to count as having no words.
* The order total now carries the currency Salla and Zid send with it, so a shop that is not WooCommerce no longer shows a bare number.
* A send that the service does not confirm is now logged as "unknown" instead of "failed": a 5xx answer or a timeout can arrive after the message was delivered, so the row says the outcome is unknown and the event is never sent again on its own. A 4xx refusal and a request that never left the site are still logged as failed and can be sent again. The Log tab has an Unknown filter and the Reports tab counts it in the total, so a merchant no longer reads "failed" for a message that reached the customer.
* A slow send is now waited out long enough to hear the service's own answer. Inside the order the request used to give up at six seconds against a service that can take nearly fourteen, so the row said timeout and the service's reason was never seen; it now waits fifteen seconds inside a twenty-second budget. A slow send is logged with the service's real answer, a 504 and its reason, instead of our own timeout.
* A rate limit (429) that is still answered after the last retry is now logged as a final failure and releases its claim, instead of being left as unknown, because the message never left the service. A retry is now also scheduled on sites that do not have Action Scheduler.
* A successful send that returns no message id is logged with a note saying it cannot be traced on the service side. When an id is returned it is stored in the log row.
* A refunded WooCommerce order message now shows the order total once, instead of the crossed-out total followed by the remaining amount (for example "$150.00 $0.00").
* A user who is not allowed to change the settings now gets a 403 response, not a 500.
* The API token and the webhook key are removed from the database on every uninstall.
* The account link no longer carries the service address in the code; it goes through the same redirect as the other service links.
* A request that timed out is no longer sent again. The service can receive a message, deliver it to the recipient, and only then fail to answer in time, so repeating that request sent the customer the same message two or three times. Only an answer that proves the message was not accepted is retried now: a rate limit (429), which is retried later, plus the connection errors that happen before the request leaves the site (no DNS answer, no connection, no TLS). A server error (5xx) is tried once and logged as unknown, and is not sent again.
* When the service does not answer, the log says the outcome is unknown and that the message is not sent again, instead of reporting a plain network failure.
* A placeholder inside the value of another placeholder is now replaced: {message} whose text uses {order_number} used to print the second placeholder literally. The replacement is repeated at most three times and stops as soon as the text stops changing.
* The record that stops a message going twice now keeps its answer instead of guessing later. A send whose outcome is unknown (a timeout, or a server error) holds the record for good, so the same event is never sent again after the wait window. A request the service refused outright (400, 401, 403, 404, 422) gives the record back at once, so the event can be sent once the API token is fixed, and the log says the refusal was final instead of calling it unknown.
* A rate limit (429) is no longer treated as a lost message. The record is held, the wait the service asked for in its Retry-After answer is honoured, and the send is tried again on the queue, up to three attempts. When the site has no queue, or the wait would not fit, the record is held as unknown instead of being released.
* Every order event now carries an Idempotency-Key header built from the same hash as the local record. The header is sent for compatibility with the API shape, and the service does not read it: two calls with the same key were answered with two different message ids, and the header is not named in the service documentation. The protection against a second send is the record this plugin keeps, not the header. The key is the same on every attempt of one event and is not sent when there is no order to key on.
* A message that fills to nothing is now refused instead of sent. A body that is only variables with no value, an empty body, or text left holding a variable that was never filled is stopped before the request leaves the site, the Send screen explains why, and the log row says the message was skipped and gives the reason.
* The API client refuses an empty text message itself, as a last guard, so no caller can send one and have the service answer with a success for a message nobody receives.
* A country code is now judged as it arrived. A broken value such as E1G used to be cleaned into EG and could send the message to the wrong country; it is now refused.
* A webhook body with no order number is now checked for repeats as well, so the same body sent twice by the provider no longer produces two messages.
* The log now keeps its context as valid JSON: long values are shortened inside the record instead of the JSON text being cut, so the Log screen shows the fields again.
* A row for a request that never left the site no longer says the service refused it with code 0. The network sentence stands on its own, so the row carries one diagnosis instead of two.
* An error code the service returns (no_token, upstream_timeout, instance_not_found, no_chat and the rest) is now written out in words in the log and on the Send screen. A code the plugin does not know is still shown exactly as it arrived.
* The attachment address check has one ten-second budget for the whole redirect walk, with three seconds held back for every hop that can still follow, instead of eight seconds per hop.
* The host lookup in that check no longer calls gethostbynamel() without asking whether the host allows it. When the function is disabled the check falls to dns_get_record(), and when neither is available the address is refused with a clear message: a check that cannot look the name up refuses the link instead of passing it.
* A webhook that sends its event name or its order id as an object no longer writes "Array" in the log or raises a conversion warning. The readable field is used, and an object with nothing readable in it is shown by its keys.
* A redirect target read from a header is cleaned with esc_url_raw() and must be http or https, so a crafted Location cannot carry a second header with it.
* A campaign whose creation fails after its file was stored now deletes that file, so the media library does not keep an attachment nothing points at. A campaign that was created keeps the file it uses.
* The record that stops a message going twice is now moved with a conditional update: the statement only matches the value this run wrote, and the number of changed rows decides the result. A run that no longer holds the record changes nothing, and the log says the state was not moved instead of writing over another run.
* The address that the attachment check verified is pinned to the request with CURLOPT_RESOLVE, so the name is not resolved a second time. A site that sends its requests through a proxy is refused, because the pin does not reach the proxy: the campaign screen says so in the place the other attachment errors appear, with its own error code w360n_media_proxy in the log, and the message names the proxy as the cause rather than the link.
* The order total in a message is now written in one place for the stores whose unit the plugin knows, and the number of decimals follows the currency of the order, not the shop's setting: two by default, none for yen and the other currencies written without them, three for the dinar and the other currencies written with three. Thousands separators are added and the currency is the one the store sent with the order rather than the shop's. Seven of the nine integrations are written this way. SureCart is the eighth: its amount is in cents, which is what SureCart's own documentation says ("The amount in cents to be charged ... 9900 is equivalent to $99"), so it is divided by the currency and written like the rest. MemberPress is the one store whose unit is not confirmed, and its total is still written as MemberPress sends it, with the currency code and the separators around the digits and no division.
* Salla, Zid and Ecwid: the order total is read from the webhook before it is turned into text, so a total of 1,250 is written 1,250.00 SAR with the currency the store sent beside it, and it no longer borrows the shop's currency when the store sent its own.
* WooCommerce: the order total is now written by the same money() formatter as the other stores, with the currency of the order and the decimals that currency uses. The shop's decimal setting no longer decides what the message says.
* SureCart: the total was written as SureCart displayed it, because the unit of the amount looked unconfirmed. It is confirmed now: the amount is in cents, so 2500 is 25.00 and the message says 25.00 USD instead of 2,500.00 USD. The two display fields SureCart also sends, total_display_amount and display_amount, are strings already written for a screen, so they are written as they came and are never divided.
* SimplePay: the amount is written with the decimals of the currency the charge was made in, and thousands separators are added.
* Easy Digital Downloads: the total is written with the currency of the order and with the decimals that currency uses, instead of a fixed two for every currency outside a short list.
* MemberPress: the transaction total is still written the way MemberPress sends it, and this is the one store where the unit is unconfirmed: MemberPress is not installed here and its transaction total is a decimal in the shop's currency, so the digits are kept, the currency code is written beside them and nothing is divided. If a MemberPress total ever arrives in cents, that is the one path to change, and it is marked unverified on its tab for the same reason.
* FluentCart: the total is written with the currency of the order and with the decimals that currency uses, instead of a fixed two for every currency outside a short list.
* WooCommerce orders used to print their total with two decimals whatever the shop was set to, so a shop set to no decimals saw 1,250.00 in the message while its own pages showed 1,250; the message now follows the currency of the order, not the shop's setting.
* A WooCommerce shop whose decimal setting differs from its currency's own decimals sees the currency's decimals in the message: a shop set to two decimals selling in yen reads 1,250 JPY, not 1,250.00 JPY. Orders and payments recorded before this version read the same way, because the message is written when it is sent, not when the order was placed.
* A comma on its own in a total is a thousands separator and never a decimal point, so 12,50 is no longer read as 1250 in a two-decimal currency: a comma groups whatever follows it, and the number of digits after it never turns it into a decimal point. When a value carries both a comma and a dot, the one that comes last is the decimal point and the other groups thousands. A value whose separators neither form a proper thousands group nor match the decimals of the currency, such as 12,5 USD or 1,25 KWD, is written into the message exactly as the store sent it with the currency beside it, and the Log gets one line naming it. Nothing is divided and nothing is guessed.
* One trade-off is accepted, and it is written here so nobody has to find it in a message: in a currency written with two decimals, 1.250 reads as a thousands group, so 1.250 USD is written 12.50 USD and not 1.25 USD. A store that sends one and a quarter dollars in that shape gets a message ten times the amount, and no Log line is written for it, because the value does form a proper group of three. That shape is the price of reading 1.250.000 as one and a quarter million; reading it the other way would turn a genuine 1,250 in the smallest unit into 1.25 and lose the same factor in silence, which is the defect this version removes. The trade-off is confined to that one shape: three digits after a dot. Every other count has one reading and is read as a decimal point, so 1.25 and 250.5 and 5000.00 are never refused.
* A negative total, such as a refund of -1250.00, used to be left exactly as it arrived, without a currency. A minus in front of a number is now part of the amount, so it is written -1,250.00 USD like any other total.
* SureCart and MemberPress: the total is no longer printed as a bare number, and the two are not the same case. SureCart's amount is in cents and is divided, so 2500 reads 25.00 with the currency beside it. MemberPress's total is unconfirmed and is written as it came with the currency beside it and no division. Neither message carries a bare number any more.
* The decimals() helper, which returned a count based on whether an amount was whole, is deleted rather than left in place. It carried the rule this version removed from the formatter, and a later caller would have brought the defect back.
* The documentation above error_text() in the API class described a function that no longer sits there; it now describes the function it is above.
* The unit tests for the money formatter are kept in the project repository under tests/ and are not shipped in the plugin zip. They run with: php tests/money-test.php
* Deleting the plugin now keeps the API token and the webhook key when "delete all plugin data" is off, like the rest of the settings, so a reinstall carries on without entering them again. With the option on they are removed with everything else, and the Connection tab warns beside each field while it is empty. One thing to know when that option is off: WordPress prints "(will also delete its data)" on its own delete screen whatever the plugin is set to, because it adds that sentence whenever a plugin ships an uninstall file and never asks the plugin about its setting. With the option off the plugin deliberately keeps every table, every option, the token and the webhook key, so that sentence is wrong for your store and nothing is deleted. The plugin cannot change that screen, so it is written here instead.
* A message queued through Action Scheduler no longer expires on its way out. The claim on it waited thirty minutes while the queued copy waited seven days, so a queue delayed past half an hour logged the message as skipped and dropped it while its text was still stored. A queued run now takes its own claim again, through the same conditional update a first claim uses, so exactly one run sends it.
* An amount whose currency code is not an ISO 4217 one is no longer converted: the code is kept as the store sent it and written beside the amount, and the Log gets a line naming it, where three capital letters used to be enough to format the number with two decimals and say nothing. An amount that arrives with no currency at all is left exactly as the store sent it, with its own line in the Log. This holds on every path, including a WP Simple Pay charge whose currency is missing, which used to be written in the smallest unit with no line at all. The list of currencies written with no decimals now includes UYI.
* The sample total in the preview on the Templates tab is now written the way a message writes it, 1,250.00 EGP, instead of the raw 1250 EGP it used to show.
* A campaign whose shortest delay is longer than its longest, or whose shortest pause between batches is longer than its longest, is refused when it is created, with the reason on the screen and a line in the Log, instead of being sent to the service to fail there. The delays are a straight range and are never wrapped.
* The sending window is a circular range: 20 to 6 is a night window that runs past midnight and is accepted. Only two windows are refused, with the reason on the screen and a line in the Log: one whose start equals its end, and one with an hour outside 0 to 23.
* A manual send from the Send screen now refuses a second press of the same button within a minute, with the reason on the screen and a line in the Log, so a double click no longer sends the same message twice.
* The per-record counters that recorded a claim a run failed to move are one option now, pruned as they age and removed by the daily cleanup and by uninstall. Before this, every event whose claim was lost left an option in the database for good, and uninstall did not remove them.
* A log row that the database refuses is no longer lost in silence: the failure is written to the PHP error log with the integration, the event, the status and the database error, and without the message text, the recipient or the token.
* The webhook key is generated from random_bytes() instead of md5() over a pseudo-random number. A webhook key is a credential, so it comes from a cryptographic source.
* An attachment address is refused when the server cannot pin the checked address to the request (no curl extension, or no CURLOPT_RESOLVE): without the pin the name is looked up a second time and a different machine could answer, which is the window the check exists to close.
* The plan limits on the Subscription tab have a ceiling as well as a floor, so a mistyped number is stored as the ceiling instead of becoming a limit nothing reaches.
* FluentCart: the unit of the order total is read from the shape of the value instead of from the field name. Digits only are the smallest unit and are divided by the currency; a dot that matches the currency's own decimals is major units and is not divided, where a total of 12.50 used to become 0.013. A dot followed by three digits that form a proper thousands group is read as that group in the smallest unit, so 1.250 is 1250 and the message reads 12.50 USD, the shape the trade-off above describes. A comma always groups, so 1,250 is major units and reads 1,250.00 USD. A value that is not a number at all is written exactly as it came, with nothing added beside it and no line in the Log, which is a different case from a number whose separators cannot be read: that one is written as it came with the currency beside it and one line in the Log.
* One reader decides what a total is. money(), money_display() and money_from_value() all ask the same function, which answers with the number, with nothing at all when the value is not a number, and with a refusal when it is a number whose separators cannot be read. The same value is therefore never converted in one path and refused in another, and the refusal is one line in the Log per value per request rather than one per message.
* Only a group of exactly three digits can be a thousands separator, so a dot followed by any other number of digits is a decimal point and is read as one: 1.25 KWD is 1.250, 5000.00 JPY is 5,000, 250.5 EGP is 250.50, 99.9 is 99.90 and 12.50 KWD is 12.500. A dot followed by exactly three digits is the one case that can be read two ways, and there the currency's own decimals decide first and a proper thousands group decides second. A value of exactly three digits that is neither is refused and named in the Log.
* A value with both a comma and a dot is never in doubt: the one that comes last is the decimal point and the other groups thousands. 1.250,00 is 1,250.00 and 1,250.00 is 1,250.00, whichever side of the Atlantic the shop writes on.
* Version 1.1.9.

= 1.1.8 =

* A queued send no longer puts the message text or the recipient numbers into the Action Scheduler row. The row keeps a reference, the integration and the event, and the text and the numbers wait in a temporary record that is deleted the moment the queued send reads it. A message queued by an earlier version still runs the same way.
* WooCommerce: an order created outside the checkout now sends Order placed. That covers an order typed into the admin and an order imported through the REST API, which used to send the status events only. A checkout order is not announced twice, and an order that is created and set to Processing in the same request sends one message, not two.
* Version 1.1.8.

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

= 1.1.9 =
Stops a timed-out request from being sent again, which delivered the same message to the customer two or three times, and replaces a placeholder that sits inside another placeholder's value.

= 1.1.8 =
Keeps the message text and the phone numbers out of the queue table, and sends Order placed for orders created in the admin or through the REST API.

= 1.1.7 =
Fixes event delivery for posts, comments and new users, makes the duplicate guard atomic under simultaneous requests, and corrects the FluentCart and SureCart events.

= 1.1.6 =
Fixes the readme contradictions and the external services disclosure, registers the log cleanup task so WP-Cron runs it, and fills the device id automatically so event messages are not skipped on a fresh install.
