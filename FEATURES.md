# Features

Everything here exists in version 1.2.0 of Whats360 Notifications for WordPress. Nothing is described that the build does not do.

## Events

- New post published.
- New comment.
- New user registration.
- Store order events, per integration: order placed, processing, shipped, delivered or completed, cancelled, refunded, payment failed, depending on what the store plugin reports.
- Membership events through MemberPress: membership created, membership stopped, payment completed.
- Payment events through WP Simple Pay: payment completed, payment failed.
- A custom message event, driven by the plugin's own hooks (`w360n_send` and `w360n_notify`) from any other plugin or custom code.

Every event has its own switch. Nothing is sent unless the event is switched on in the Templates tab and, for a store event, the store is switched on in its own tab and the event is switched on there too.

## Store integrations

Nine integrations, each on its own tab: WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid by Lightspeed, MemberPress, WP Simple Pay, Salla and Zid.

- A tab is always visible, whether or not the store plugin is installed. A tab for a plugin that is not active says so and does nothing.
- The hooks for an integration are registered only when its plugin is active.
- A switched-off integration still sees its events, and records each one as skipped with the reason, so nothing disappears silently.
- Salla, Zid and Ecwid run in their own cloud and push orders to the site's webhook endpoint, protected by a shared key.

## Templates

- One template per event in English, Arabic and Hindi.
- The placeholders the event supports are listed next to the field, and the message the customer receives is previewed.
- A placeholder the store does not provide is removed from the message instead of being printed as braces.
- The message language is chosen on the Connection tab or follows the site language.

## Sending

- Text, image, video, audio and document messages, each with its own form and its own device selector.
- Media must be a public https address.
- Every send shows the HTTP code, the success flag and every field the service returned, plus an Errors block with the code, the error string, what it means and what to do.
- Failed messages are retried; a message the service rejects is not retried.
- Sandbox mode sends nothing and answers as if it had, for testing a template, a campaign or a device.

## Campaigns

- Campaigns belong to a device. Create one, add recipients, then start, pause, resume, stop, delete and read its status.
- Per campaign: name, message, daily limit (maximum 1000, default 500), minimum and maximum delay between messages, batch size (1 to 50), pause between batches, the hours sending may start and stop, placeholder values, and the campaign type (promotional or transactional).
- Recipients are pasted one per line as phone or phone,name.

## Devices

- List the devices the service reports for the account.
- Create a device, connect it, read its live status, disconnect it, delete it.
- Show the pairing code inside WordPress, drawn as an image when the service returns an image and printed as a code when it returns a code string, so the token never appears in a browser address bar.
- Destructive actions ask for confirmation first.

## Log and reports

- Every attempt is one row: when, the integration, the event, the recipient, the device, the status, the number of tries, the message, the HTTP code and the response.
- Every skipped event is a row too, with the reason in place of the response.
- The token never reaches the log; every message, response and request address passes through a redaction step before it is written and again before it is shown.
- Retention is set between 1 and 365 days, 30 by default, and a daily task deletes older rows.
- Reports show sent, failed and skipped counts, the success rate, and the same numbers per device, per event and per campaign, for today, the last 7 days, the last 30 days or a custom range.

## Subscription

- The plan name as typed in, and the plan's four limits with live usage against each: devices, messages per month, API requests per month, campaigns per month.
- The limits are settings, because the service changes its plans.
- Payment methods shown on the tab: Visa, MasterCard, Vodafone Cash, InstaPay and e-wallets.

## AI writer

- A **Write with AI** button next to the message field in Campaigns and next to every template field in Templates.
- Tone, language and an optional hint; the draft goes into the field for editing.
- The draft respects the event and the placeholders that event supports, and is told never to invent a placeholder.
- The model list is read from Google for the saved key and refreshed every twelve hours.
- The call goes from the site's server to Google Gemini with the site's own key. The key is never sent to the browser, never printed on screen and never written to the log.
- The writer never sends a message and never saves one.

## Inside the plugin

- A Guide tab with the full documentation, a sidebar of sections, a search box that filters every section, tables, and a question mark next to every setting that links to its section.
- A Terms of Use tab holding the text the acceptance box on the Connection tab refers to.
- A Contact support button that opens a chat with the site name, site address, plugin version and current page already written into the message. The number behind it is a setting, so it can change without a new version.
