# Compatibility

## WordPress and PHP

| Item | Requirement | Status |
|---|---|---|
| WordPress | 6.0 or later | Required by the plugin header (`Requires at least: 6.0`) |
| WordPress tested up to | 7.1 | Declared in the plugin's readme (`Tested up to: 7.1`) |
| PHP | 7.4 or later | Required by the plugin header (`Requires PHP: 7.4`) |

## Store plugins

| Integration | How events arrive | Events |
|---|---|---|
| WooCommerce | The order status hooks the plugin fires | Order placed, processing, shipped, completed, cancelled, refunded, payment failed |
| Easy Digital Downloads | The purchase hooks the plugin fires | Purchase complete, revoked, refunded, failed |
| SureCart | The purchase hooks the plugin fires | Purchase created, order paid, purchase revoked |
| FluentCart | The order hooks the plugin fires | Order paid, placed offline, shipped, cancelled, refunded |
| Ecwid by Lightspeed | The webhook endpoint on this site | Order placed, shipped, delivered, cancelled, refunded |
| MemberPress | The membership hooks the plugin fires | Membership created, stopped, payment completed |
| WP Simple Pay | The payment hooks the plugin fires | Payment completed, payment failed |
| Salla | The webhook endpoint on this site | Order created, shipped, delivered, cancelled, refunded |
| Zid | The webhook endpoint on this site | Order created, shipped, delivered, cancelled, refunded |

The plugin installs and activates without any store plugin. The site events (new post, new comment, new user) and the generic hook work on their own.

## Verification status per integration

- WooCommerce: exercised on a live install. A real order event was sent and the service answered HTTP 200 (recorded for version 1.1.2, on WooCommerce 11.3.1).
- MemberPress and WP Simple Pay: **Needs Verification**. Their hooks follow each plugin's own documentation and have not been exercised on a running install. If an event does not appear, use the generic hook instead.
- The other integrations: the hooks follow each plugin's documentation. Treat an event that never fires as a question for support before assuming a plugin bug.

## Server and hosting

- The site must be able to make outgoing HTTPS requests to the service API. A host that blocks outgoing requests makes Test connection fail with a network error.
- WP-Cron must run for the daily log cleanup. The cleanup hook is registered when the plugin loads.
- Action Scheduler, when present (WooCommerce ships it), takes order events off the request that placed the order. Without it the plugin sends synchronously, bounded by a 6-second timeout and a 10-second deadline.

## Browser

The admin screen is plain WordPress admin HTML with one JavaScript file of its own. No remote script is loaded and no code is evaluated at run time.
