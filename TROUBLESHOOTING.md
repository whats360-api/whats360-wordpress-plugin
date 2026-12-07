# Troubleshooting

Start with the **Log** tab. Every attempt and every skipped event is a row there, with the reason when nothing was sent. A row is a better answer than a guess.

## Test connection fails

The token is wrong, expired, or the site cannot make outgoing requests. Open the Response block and read the HTTP code.

- 400 or 401: the token. Paste the current token on the Connection tab.
- A network error: the hosting blocks outgoing HTTPS.

## The device list is empty

The account has no devices yet. Create one on the Devices tab and connect it, then press Refresh list.

## An order produced no message

Open the Log and look for a skipped row for that event. The reason is written there:

- the event is off in Templates;
- the store is off in its tab;
- the event is off for that store;
- the template is empty;
- there is no recipient number;
- the number cannot be completed into an international one;
- the event was already sent for that order;
- the service is not configured.

## The message is refused with 463

That number has never opened a chat with your device. Send one message from the device phone to that number, then send again.

## The pairing code does not appear

The device may already be connected, in which case there is no code to scan. Check the status first. If the service answers with a plain code instead of an image, the code is printed above the refresh button.

## HTTP codes the service returns

| Code | Meaning | What to do |
|---|---|---|
| 400 | A parameter is missing or empty, or the token is not recognised. | Check the token and fill every required field. |
| 401 | The token is wrong or has expired. | Paste the current token on the Connection tab. |
| 403 | A plan limit was reached. | Compare the usage on the Subscription tab with the limits. |
| 404 | The device was not found. | Refresh the device list and choose the device again. |
| 463 | The recipient has not opened a chat with this device. | Send one message from the device phone to that number first, then send again. |
| 500 | The service had an internal error. | Try again in a few minutes; the plugin already retries. |

Every failed request also shows an Errors block on the screen with the code, the error string the service returned, what it means and what to do.

## The AI writer says it is off or has no key

The AI writer is switched off on the AI tab, or no Gemini key is saved. Switch it on, save a key, and reload the page so the button appears.

## The AI writer returns no draft

Read the message it shows: Google refused the key, the site could not reach Google, the request was blocked, or the answer was empty. The rest of the plugin keeps working either way.

## A sandbox message looks like a real one

Sandbox mode records the send as sent, because the service answered with success. Read the sandbox mark in the response column, and switch sandbox mode off on the Connection tab when the tests are done.

## The webhook is refused

A request without the key is answered 401 before the plugin reads the body. Generate a key on the Connection tab, copy the address from the platform's tab again, and paste the new address into the platform. Generating a new key replaces the old one immediately, so the old address stops working at once.

## Messages stopped after a plan change

Open the Subscription tab and compare the usage bars with the limits. A 403 in the log means a limit was reached.
