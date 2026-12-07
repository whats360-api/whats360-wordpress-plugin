# User guide

How to do the things the plugin is for, in the order you do them. Every screen name here is the name you see in the plugin.

## 1. Before you start

You need three things:

- A Whats360 account, and the API token from its developer page.
- A device on that account. A device is the phone line that sends your messages. You can create and pair one from inside WordPress on the Devices tab.
- A WordPress administrator account that can install plugins.

You do not need a store plugin. The site events (new post, new comment, new user) and the generic hook work on any WordPress site.

## 2. Connect the plugin to your account

1. Open **Order Alerts** in the admin menu.
2. On the **Connection** tab, paste the API token into **API token** and press **Save**.
3. Press **Test connection**. The plugin asks the service for the account's devices and saves the list for every device selector.
4. Tick the terms acceptance box on the same tab. Until it is ticked the plugin refuses every request it would make.
5. Choose the **Default device**: the device messages leave from when an event has no device of its own.

Expected result: the Response block shows the HTTP code and the device list. A 400 or a 401 means the token; a network error means the hosting blocks outgoing HTTPS.

## 3. Set up a sending device

1. Open the **Devices** tab.
2. Press **Refresh list** to read the account's devices.
3. To add one, fill **Create device** (the id is required, the name is optional) and press the button.
4. Press **Connect** to start the device.
5. Press **Show pairing code**. The code is drawn on the page: as an image when the service returns an image, as a code and a refresh button when it returns a code string. Scan it from the phone that will send.
6. Press **Status** to confirm the device is connected and logged in, and to see its name and phone.

Disconnect and Delete both ask for confirmation. Disconnect stops sending until the device is connected again; Delete removes the device from the account and cannot be undone.

## 4. Choose language and recipients

On the **Connection** tab:

- **Message language** picks which template language is sent: English, Arabic, Hindi, or the site language when it is one of those.
- **Default recipients** holds the numbers that receive a message when an event has no recipients of its own and the order has no customer phone number.
- **Send to** sends every event to the default recipients instead of the customer. Useful for a shop that keeps all its notifications on its own numbers.
- **Country code** is added in front of a local number when the order does not say which country it is in. A number that already starts with + or 00 is used as it is.

## 5. Write the message for each event

1. Open the **Templates** tab.
2. Find the row of the event you want and switch it on.
3. Open the template for the language you send in, and write the message. The placeholders that event supports are listed next to the field.
4. Read the preview: it shows the message the customer receives with the placeholders filled in.
5. Save.

A placeholder the store does not provide is removed from the message instead of being printed as braces, so a customer never sees `{tracking_link}` in a message.

Nothing is sent unless the event is switched on here and, for a store event, the store is switched on in its own tab and the event is switched on there too.

## 6. Switch on a store integration

WooCommerce as the example, and the other eight work the same way:

1. Open the **WooCommerce** tab. It says whether WooCommerce is active on this site.
2. Switch the integration on.
3. Switch on the events you want: order placed, processing, shipped, completed, cancelled, refunded, payment failed.
4. For Order shipped, pick the store status that means shipped in **Shipped status**. WooCommerce has no shipped status of its own, so the event fires only when an order reaches the status you pick.
5. Save.

A store event goes to the customer's phone number when the order has one. When it has none, the message goes to the default recipients and the Log row says so. An event that has already gone out for an order is not sent again when that order moves back and forth between statuses.

## 7. Receive webhooks from Salla, Zid or Ecwid

Those three platforms run in their own cloud and push their orders to your site.

1. On the **Connection** tab press **Generate a key** if there is no webhook key yet.
2. Open the platform's tab and copy the address it shows. The address already carries the key.
3. In the platform's settings, paste that address as the webhook it should call.
4. Place a test order on the platform and read the **Log** tab.

The key is read from the `X-W360n-Key` header first and from the `key` parameter second, because some platforms only accept a pasted address. A request that carries neither is refused with 401 before the plugin reads the body. The endpoint accepts up to 600 requests a minute per site; above that it answers 429 and nothing is sent.

Anyone who holds the key can make the site send a message to any number, because the endpoint sends to the customer number that arrives in the payload. Keep the key private, and treat the webhook address like a password: it carries the key and it is written into the server access log every time a webhook arrives.

## 8. Send a message by hand

1. Open the **Send** tab.
2. Pick the message type: text, image, video, audio or document.
3. Choose the device, type the recipient, and write the message or paste the media address. Media must be a public https address.
4. Send.
5. Read the Response block: the HTTP code, the success flag, the message and every field the service returned. If it failed, read the Errors block: the code, the error string, what it means and what to do.

## 9. Create a campaign

1. Open the **Campaigns** tab and pick the device. Campaigns belong to a device.
2. Fill the campaign: name, message, daily limit (maximum 1000, default 500), the shortest and longest pause between messages, batch size (1 to 50), the pause between batches, the hours sending may start and stop, placeholder values, and the type: promotional or transactional.
3. Create it.
4. Add the recipients, one per line, as phone or phone,name.
5. Start it. Pause keeps the campaign, Resume continues it, Stop ends it for good, Delete removes it from the account.
6. Press **Status** to read what the service reports for that campaign.

## 10. Read the log

Open the **Log** tab after anything unexpected. Every attempt is one row: when, the integration, the event, the recipient, the device, the status, the number of tries, the message, the HTTP code and the response.

A skipped event is a row too, and its reason takes the place of the response: the event is off in Templates, the store is off in its tab, the event is off for that store, the template is empty, there is no recipient, the number cannot be completed into an international one, the event was already sent for that order, or the service is not configured.

Rows older than the retention period are deleted by a daily task. The period is set on the Connection tab, between 1 and 365 days, and the Log tab states the current one.

## 11. Read the reports

The **Reports** tab is built from this site's own log, because the service has no statistics endpoint. It shows messages sent, failed and skipped, the success rate, and the same numbers split per device, per event and per campaign.

Choose today, the last 7 days, the last 30 days, or a custom range with a start and an end date. The success rate is sent divided by all recorded rows, so skipped events lower it, which is the honest reading: a skipped order alert is a message the customer did not get.

The numbers cover only what this site sent. Messages sent from the service dashboard or from another site are not in this log.

## 12. Use the AI writer

1. Open the **AI** tab and switch the AI writer on.
2. Paste the Gemini API key from Google AI Studio. Each site needs its own key.
3. Save, then reload the tab and choose the model. The list comes from Google for that key.
4. Choose the default language, the default tone and the longest message you want.
5. Open **Templates** or **Campaigns** and press **Write with AI** next to a message field. Pick a tone and a language, add a hint if you like, and press Write.
6. Read the draft in the field, change it if you want, then save the page.

The draft respects the event: the model is told which event the message is for and which placeholders that event supports. The writer never sends and never saves anything: it writes text into the field and stops there. What leaves the site is the brief (the event, the tone, the language, the placeholder names, your hint and the length limit). No message history, no customer list and no order data are sent. Google's answer comes back to the site, and the plugin stores it only where you put it.

## 13. Sandbox mode

Turn **Sandbox mode** on the Connection tab while you test. Every request carries `sandbox=true`, the service answers as if it had sent the message without sending anything, and a banner stays visible on every plugin screen. A sandbox message is recorded in the log as sent, because the service answered with success: read the sandbox mark in the response column before you conclude that a real message went out. Switch it off when the tests are done.

## 14. Guide, terms and support

- The **Guide** tab holds the full documentation: a sidebar of sections, a search box that filters every section at once, tables, and a question mark next to every setting that links to its section.
- The **Terms of Use** tab holds the terms text that the acceptance box on the Connection tab refers to.
- The **Contact support** button opens a chat with the site name, site address, plugin version and current page already written into the message. The number behind it is a setting on the Connection tab, so it can change without a new version of the plugin.

## 15. Using several devices

Three places choose a device, and the more specific one wins: the device set for the event on the Templates tab, then the default device on the Connection tab, then the device id on the Connection tab as the last fallback. Every send form and every campaign has its own device selector.
