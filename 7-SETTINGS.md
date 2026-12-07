# Settings

Every setting in the plugin, with its type, its default and what it does. Settings live on three kinds of screen: the Connection tab, the AI tab, and the tab of each store integration. The Subscription tab holds four limits that are settings too.

## Connection tab

| Setting | Type | Default | What it does |
|---|---|---|---|
| API token | text, secret | empty | The token from your Whats360 account. The saved token is never shown again. Leave the field empty to keep it, type a new one to replace it, or tick "Remove the saved token" to delete it. |
| Device id | text or list | empty | The device that sends. Pick one from the list once Test connection has run, or type the id by hand. |
| Default recipients | text | empty | Phone numbers with the country code, separated by commas. Used when an event has no recipients of its own and the order carries no customer phone number, and by every event while Send to is on. |
| Send to | on or off | off | Off, an order message goes to the customer's phone number when the order has one. On, every event goes to the default recipients instead, for a shop that keeps all its notifications on its own numbers. |
| Country code | text, digits | the store country | Added in front of a local phone number when the order does not say which country it is in, for example 20 for Egypt or 966 for Saudi Arabia. Type the digits only; the plus sign in front of the box is fixed. A number that already starts with + or 00 is used as it is. |
| Orders without a customer phone | on or off | off | Off, an order with no customer phone number is sent to the default recipients. On, that message is skipped and the Log row says why. |
| Deleting the plugin | on or off | off | Off, deleting or replacing the plugin keeps the settings, token, devices, templates and log, so a reinstall carries on where you left off. On, the plugin removes all of it from the database when it is deleted. |
| Message language | list | follow the site language | Which template language is sent: English, Arabic, Hindi, or the site language when it is one of those. |
| Tries per message | number, 1 to 5 | 3 | How many times a message is retried when the network or the service fails. A message the service rejects is not retried. |
| Keep log entries for | number, 1 to 365 days | 30 | A daily task deletes log entries older than this. The same note is shown on the Log tab. |
| Webhook key | text | empty | The shared secret Salla, Zid or Ecwid must send with their webhook, in the `X-W360n-Key` header or as `?key=` on the address. Empty means the webhook endpoints stay closed: a request that arrives without the key is rejected with 401. Create one with the **Generate a key** button, then paste the address shown on the webhook tab. Generating a new key replaces the old one, so the address has to be updated in the platform too. |
| Sandbox mode | on or off | off | Adds `sandbox=true` to every request, so the service answers without sending. A banner stays visible on every plugin screen while it is on. |
| Support number | text | 201030741766 | The number the Contact support button opens, with the site name, site address, plugin version and current page already written into the message. |
| Terms acceptance | checkbox | unticked | Required before anything is sent. The time of the acceptance is stored with the settings. |

## AI tab

| Setting | Type | Default | What it does |
|---|---|---|---|
| AI writer | on or off | off | Shows or hides the **Write with AI** button next to message fields. While it is off, the button is not offered. |
| Gemini API key | text, secret | empty | The Google AI Studio key. Saved once and never shown again; type a new one to replace it, or tick "Delete the saved key" to remove it. Each site needs its own key. |
| Model | list | the first model Google returns for the key | The model list comes from Google for the saved key and is refreshed every twelve hours. Save a key first, then reload the tab to choose from the list. |
| Default language | list | site language | The language a draft is written in when you do not pick one at the button. |
| Default tone | list | friendly | The tone a draft is written in when you do not pick one at the button. The button offers friendly, formal and promotional. |
| Maximum message length | number | plugin default | The longest draft the writer returns. The draft is written under that length. |

## Store integration tabs

Each of the nine store tabs holds the same two kinds of setting:

| Setting | Type | Default | What it does |
|---|---|---|---|
| Switched on | on or off | off | Switches the whole integration on. With it off, the store's events are still detected and are recorded as skipped with the reason. |
| One switch per event | on or off | off | Chooses which of that store's events send a message. |

WooCommerce adds one setting of its own:

| Setting | Type | Default | What it does |
|---|---|---|---|
| Shipped status | list of the store's order statuses | empty | WooCommerce has no shipped status of its own, so pick the status your store uses and Order shipped fires when an order moves to it. The status is stored by its key, so translating its label does not break it. With no shipped status picked, the event stays quiet and sends nothing rather than a wrong message. |

Salla, Zid and Ecwid show the webhook address that platform has to call, with the key already in it.

## Templates tab

| Setting | Type | Default | What it does |
|---|---|---|---|
| Event switch | on or off | off | Switches one event on or off. |
| Recipients for the event | text | empty | Numbers for this event, when they should differ from the default recipients. |
| Device for the event | list | empty | The device this event sends from. More specific than the default device on the Connection tab. |
| Template per language | text | the plugin's default text | The message for that event in English, Arabic and Hindi. |

## Subscription tab

The four limits are settings, not fixed numbers, because the service changes its plans. Change them here when your plan changes and the usage bars follow.

| Limit | Default | Where the usage comes from |
|---|---|---|
| Devices | 1 | The device list the service returns. |
| Messages per month | 1000 | Rows recorded as sent this month in this site's log. |
| API requests per month | 10000 | Requests this plugin made this month, counted as they are sent. |
| Campaigns per month | 100 | Campaigns created from this plugin this month. |

## Which device is used

One site can send from more than one device. Three places choose a device, and the more specific one wins:

1. The device set for the event on the Templates tab, when it is set.
2. The default device on the Connection tab, for every event that has no device of its own.
3. The device id on the Connection tab, as the last fallback, so an installation that never opens the selectors keeps working exactly as it did.

Every send form and every campaign has its own device selector, so a manual send never depends on the event settings.
