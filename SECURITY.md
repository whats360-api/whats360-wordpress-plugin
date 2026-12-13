# Security

## How the plugin handles your data

- Every form carries a nonce, and every action checks the `manage_options` capability before it does anything.
- Every query that carries a value uses the WordPress prepare step, and every value is escaped on the way out. The only statements that name a table without prepare are the ones that name a table this plugin owns and carry no value at all.
- The API token is stored in one option, never displayed, and stripped from every error, response and log row. Every message, response and request address passes through a redaction step before it is written and again before it is shown.
- No code is evaluated at run time, and no remote code is loaded. The only JavaScript the plugin loads is its own file.
- The webhook endpoint is protected by a shared key, read from the `X-W360n-Key` header first and from the `key` parameter second, because some platforms can only paste an address. A request that carries neither is refused with 401 before the plugin reads the body. The endpoint accepts up to 600 requests a minute per site; above that it answers 429 and nothing is sent.
- Uninstalling removes the settings, the usage counters, the scheduled task, the log table and every queued or finished send this plugin put in the queue, on every site of a network. That deletion happens only when the box that deletes the plugin data is ticked on the Connection tab.

## What leaves the site

- When a message is sent: the recipient number, the message text and the device id go to the service API, over HTTPS, with the account token in an Authorization header. The same details are stored in the site's own log table so you can see what was sent. Nothing else leaves the site: no analytics, no usage reporting, no update checks.
- When you press Write with AI or Test the key: the brief (the event, the tone, the language, the placeholder names, anything you typed in the hint box and the length limit) goes from the site's server to Google Gemini with the site's own key. No message history, no customer list and no order data are sent. The key is never sent to the browser, never printed on screen and never written to the log.
- The webhook address carries the key in its query string, because some platforms cannot add a header. Treat the address like a password: do not paste it into a ticket, a screenshot or a chat.

## What you are responsible for

- The messages you send, and the numbers you send them to.
- Having permission to message those people. Messages sent without permission can break the rules of the messaging platform and the law where you operate.
- Keeping the API token and the webhook key private. Anyone who holds the token can send from your account; anyone who holds the webhook key can make your site send a message to any number.

## Reporting a security issue

Report a suspected vulnerability privately to support before writing about it anywhere public. Include what you found, which version you tested, and the steps to reproduce it. Do not open a public issue with exploit details, and do not publish them in this repository.

## This repository

This repository is public. It carries no tokens, no keys, no passwords, no webhook secrets, no customer data, no phone numbers other than the public support number, and no internal dashboard links. The one number that appears anywhere in this repository is the public support number 201030741766.

Release files attached to GitHub Releases are the official plugin packages, unchanged. They are published under the GNU General Public License version 2 or later, which permits redistribution.
