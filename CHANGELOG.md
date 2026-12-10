# Changelog

All notable changes to Whats360 Notifications for WordPress (plugin name: Notivane Order Alerts).

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the plugin follows [Semantic Versioning](https://semver.org/).

Release dates are the dates the version was uploaded to its distribution channel, as recorded in the publishing record. Where the record does not hold a date, this file says so instead of guessing.

## [1.2.0] - in test, not yet published

### Added
- New AI tab and AI writer. A **Write with AI** button sits next to the message field in Campaigns and next to every template field in Templates: pick a tone (friendly, formal, promotional) and a language, add an optional hint, and the draft is written into the field to edit.
- The AI tab holds the settings: an on/off switch, the Gemini API key, the model, the default language, the default tone and the maximum message length. The model list is read from Google for the saved key and refreshed every twelve hours, so the dropdown only offers models the API actually returns. A **Test the key** button makes one real call and shows what came back.

### Changed
- The AI writer respects the event: the model is told which event the message is for and which placeholders that event supports, so it uses `{customer_name}`, `{order_number}` and the rest the way the plugin does, and it is told never to invent a placeholder or fill one in.
- The readme now discloses the Google Gemini request: what is sent, when, and where Google's terms and privacy policy are.

### Notes
- The call goes from the site's server to Google Gemini with the site's own key, over the WordPress HTTP API. It uses the current Interactions API and, only if that call fails, the older `generateContent` address for the same model; the Test the key result says which one answered. The key is never sent to the browser, never printed on screen and never written to the log.
- The AI writer never sends a message and never saves one: it writes text into a field and stops there.
- Not submitted to WordPress.org.

## [1.1.10] - December 10, 2026

### Fixed
- A message is measured once its variables are filled, not only as it was typed. If the finished text is longer than 4,096 characters nothing is sent, no request leaves the site, and the Log gets one line with the real length and the limit. The ceiling on the template screen and in its counter now comes from one constant instead of a number written into the page and the script.
- An amount with more than one dot and no thousands group, such as `1.2.5`, is written into the message as it arrived, with its currency code and one line in the Log. It used to lose every dot but the last and go out as `12.50`, a wrong amount with nothing recorded. A proper thousands group such as `1.250.000` is read as before.

### Changed
- The line that describes the retry setting now says what happens: the setting covers retries after a connection failure, a rate limit is retried separately at most twice, a server error is tried once and logged as unknown, and a request that timed out is not sent again.
- The campaign and template help now state that the service fills `{{name}}` and `{{phone}}` for each recipient, so a campaign message can be longer than the ceiling by the time it is sent and that growth cannot be measured on the site.

## [1.1.9] - not published

1.1.9 was built and replaced by 1.1.10 before it was submitted. Its full change list is in the plugin readme, which ships in 1.1.10. The changes that matter most:

- A message that fills to nothing is refused instead of sent, and the API client refuses an empty text itself as a last guard.
- A country code is judged as it arrived, so a broken value such as `E1G` is refused instead of being cleaned into `EG`.
- A webhook body with no order number is checked for repeats, so the same body sent twice by the provider no longer produces two messages.
- The log keeps its context as valid JSON, so the Log screen shows the fields again.
- One money reader decides what a store's total is, with the currency's own decimals, and a value whose separators cannot be read is written as it arrived with a line in the Log.
- A request that timed out is not sent again. A timeout or a 5xx is logged as unknown, a 4xx refusal as failed, and the Log tab has an Unknown filter.

## [1.1.8] - not published

1.1.8 was built and replaced by 1.1.9 before it was submitted. Its change list is in the plugin readme.

- A queued send no longer puts the message text or the recipient numbers into the Action Scheduler row. The row keeps a reference, and the text and the numbers wait in a temporary record that is deleted when the queued send reads it.
- WooCommerce: an order created outside the checkout now sends Order placed. A checkout order is not announced twice.

## [1.1.7] - December 7, 2026

### Fixed
- WordPress events that are not about an order (new post, new comment, new user) are sent again, and each one is deduplicated on the object it is about: a post on its post id, a comment on its comment id, a user on the user id. That record is a guard row and lives 48 hours, like an order event's.
- The generic `w360n_notify` hook is deduplicated separately and briefly: the same text to the same numbers is sent once, and a second call inside ten minutes is skipped. It writes no guard row, so a reminder that repeats the same words every hour is not silenced for two days.
- A store webhook whose body was already received in the last ten minutes is answered as a duplicate and not sent again.
- The duplicate guard claims a send with an INSERT IGNORE and checks the affected row, because `add_option()` in WordPress 6.0 and later reports success for an existing row. Two simultaneous requests can no longer both claim the same event.
- A claim carries a token, so a run whose claim expired and was taken over cannot send the message a second time.
- When Action Scheduler refuses a queued send, the failure is logged and the message is sent straight away instead of being left reserved and silent.
- The deadline is checked before every attempt and before each recipient, so no attempt starts after the budget has run out. It is checked between attempts, not during one.
- FluentCart: the shipped event now hangs on FluentCart's documented shipping hook. SureCart: the paid event comes from the order being paid, not from `purchase_invoked`, which only means access was granted.
- A template value the store does not provide is cleaned up in one place, before the message is sent: an empty customer name no longer leaves "Hi ," behind, and a label whose value is gone goes with it. Arabic, English and Hindi text keeps its own punctuation.

## [1.1.6] - date not recorded in the publishing record

### Fixed
- The readme describes the plugin's behaviour exactly: every integration tab is always visible, and the external services section describes Whats360 and its API endpoint separately, saying what is sent to each, when, and where the terms and privacy policy are.
- The log cleanup hook is registered when the plugin loads, so WP-Cron runs it; it was only registered inside the admin before, so old log rows could outlive the retention period.
- Removed the `load_plugin_textdomain()` call, which WordPress.org does not need.
- Test connection fills an empty Device id with the first device on the account, and a message sent while the Device id is still empty uses the first saved device instead of being skipped. The Connection tab warns only when the account has no device at all.

### Added
- The Salla, Zid and Ecwid webhook addresses come with a random shared key: created with the **Generate a key** button on the Connection tab, shown next to each webhook address, and a request without it is rejected with 401 before the plugin reads or writes anything. Until a key exists those endpoints stay closed.

### Changed
- Order events are handed to Action Scheduler when it is available (WooCommerce ships it), so the request that places the order no longer waits on the messaging service. Sites without it keep the synchronous send, bounded by a 6-second timeout and a 10-second deadline.
- One notification per order event, per status and per recipient: the plugin claims each send with an INSERT IGNORE on the options table and checks the affected row. The identity of a send is the integration, the event, the order, the status and the recipient, so a repeated hook cannot send the same event twice, while the same order number reported by two different integrations is two different sends. A failed send stays retryable.

## [1.1.5] - December 6, 2026

### Added
- Terms of Use tab with a required acceptance before anything is sent.

### Changed
- The terms link uses the final address with its trailing slash.
- The readme names the external service and explains what is sent to it.

## [1.1.4] - date not recorded in the publishing record

### Added
- A rejected Send, test message or connection test writes a log row with the reason.
- A Terms of Use tab; sending needs it accepted on the Connection tab, and a site that already had a token saved counts as accepted.

### Changed
- A service rejection reads as a sentence, not a raw HTTP error, with the reason in the Log.
- The Log recipient column stores the number used; the typed number stays in the row's context.
- Webhook: the key is read from the `X-W360n-Key` header first, with `?key=` as a fallback, and is never logged.

## [1.1.3] - date not recorded in the publishing record

### Added
- WooCommerce: a Shipped status setting, and an event already sent for an order is not sent twice.
- Two Connection switches, both off: skip orders with no customer phone, and delete all data on delete.
- Subscription tab: the accepted payment methods as a row of badges.

### Changed
- Local phone numbers get their country code: the order's country first, then a Country code setting. A number that starts with + or 00 is used as it is.
- Order messages go to the customer's phone number; a Send to switch sends every event to the default recipients instead.
- Tracking link: also read from `_tracking_url` and tracking plugins.

## [1.1.2] - date not recorded in the publishing record

### Changed
- Renamed to Notivane Order Alerts: "for WooCommerce" is gone from the name and the tags, because WooCommerce is one of nine integrations and is not required.
- Readme: External service, privacy and Terms of use sections, and the License URI; the install steps now say where to get the API token.
- Connection tab: a link to the account page where the token is copied.
- A one-time setup notice on other admin screens points to the Templates and Connection tabs, and stops once a token is saved and an event is switched on.
- No change to how messages are sent, to the saved settings or to the log table.

## [1.1.1] - date not recorded in the publishing record

### Changed
- WooCommerce is no longer required: the plugin installs and activates without it, and the other integrations and the generic hook work on their own.

## [1.0.0] - December 6, 2026

### Added
- First version uploaded to WordPress.org.

[1.2.0]: https://github.com/whats360-api/whats360-wordpress-plugin/releases/tag/v1.2.0
[1.1.10]: https://github.com/whats360-api/whats360-wordpress-plugin/releases/tag/v1.1.10
[1.1.7]: https://github.com/whats360-api/whats360-wordpress-plugin/releases/tag/v1.1.7
