# The Whats360 API

The plugin talks to one service: Whats360. Everything it sends leaves through the client in `includes/class-w360n-api.php`.

## Base address

- Default: `https://ntv-api.notivane.workers.dev`
- Filter: `w360n_api_base_url`, so a site can point the plugin at another address.
- Every call goes to `<base>/api/v1/<path>`.

## Authentication

The API token from the Connection tab travels in the `Authorization: Bearer <token>` header. It never appears in a URL: the parameters and the body travel inside one JSON envelope, posted to the path.

```
POST <base>/api/v1/<path>
Authorization: Bearer <token>
Content-Type: application/json

{ "params": {...}, "body": {...} | null, "method": "GET" | "POST" }
```

When no token is stored, the client falls back to a plain GET with no `Authorization` header.

## What the plugin calls

| Path | Used for |
|---|---|
| `devices` | The device list, the default device, pairing and checks |
| `templates` | The template list the plugin reads |
| `send-text`, `send-image`, `send-video`, `send-audio`, `send-doc` | The five manual message types on the Send tab |
| `send` | The message an event produces |
| `campaigns`, `campaigns/create`, `campaigns/recipients`, `campaigns/status` | The Campaigns tab: create, add recipients, read status, start, pause, resume, stop |
| `reports` | The Reports tab |
| `subscription` | The plan name and the four limits |
| `go/<slug>` | A link out to the service's own pages, not an API call: the service has no API endpoint for them, so the admin screen links to the page |

## Sandbox mode

When sandbox mode is on in the settings, every request carries `sandbox=true`, so the service can answer without sending anything.

## Redaction

Before any answer is stored in the log or shown on a screen, `W360N_API::redact()` replaces the value of `token=` and `key=` and any `Bearer` credential with `[redacted]`. The stored `request_url` is redacted the same way. A response that echoes the token therefore cannot write it into the database.

## Timeouts and counters

- Each request has a timeout from the client and follows at most two redirects.
- `Accept: application/json` on every call.
- Every request increments a counter (`W360N_Settings::count_request()`), which is what the Subscription tab shows as usage.

## What leaves the site

A send call carries the message text, the recipient number, the device id and the values the template was filled with, plus the account token in the header. Nothing else: no database dump, no user list, no order table. The exact field list of a send is in `W360N_API` and the dispatch path in `W360N_Events`; read those two files before changing what is sent.
