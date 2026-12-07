# FAQ

**Is WooCommerce required?**
No. The plugin installs and activates without any store plugin. The site events and the generic hook work on their own.

**Does the plugin open a WhatsApp line by itself?**
No. It connects your site's events to your own Whats360 account, and the message leaves from the device you paired in that account. Without a Whats360 account nothing is sent.

**Where do I get the API token?**
From your Whats360 account's developer page. The Connection tab links to the page where it is copied.

**Why is nothing being sent after installing?**
A fresh install has everything switched off: the terms box unticked, the events off, the stores off. Tick the terms on the Connection tab, switch the event on in Templates, and switch the store on in its own tab.

**Which number receives an order message?**
The customer's phone number when the order has one. When it has none, the default recipients on the Connection tab, and the log row says so. The Send to switch sends every event to the default recipients instead.

**Why does a message not arrive at a customer number?**
The number may be local rather than international, or the number may never have opened a chat with your device (the service answers 463 for that). The log row carries the reason.

**Can I send from more than one device?**
Yes. Set a device per event on the Templates tab, or a default device on the Connection tab, and pick a device on every send form and campaign.

**What happens if the network or the service fails?**
The message is retried, up to the number of tries set on the Connection tab. A message the service rejects is not retried. Every attempt is a log row.

**Can I test without messaging a customer?**
Yes. Turn on Sandbox mode on the Connection tab: the service answers as if it had sent, without sending. A sandbox send is recorded as sent, so read the sandbox mark in the response column.

**Does the AI writer send anything?**
No. It writes a draft into a message or template field and stops there. Nothing is saved and nothing is sent until you save the page.

**What leaves my site?**
When a message is sent: the recipient number, the message text and the device id go to the service API, and the same details are stored in the site's own log table. When you press Write with AI: the brief (event, tone, language, placeholder names, your hint, the length limit) goes to Google Gemini. Nothing else leaves the site.

**How long are log rows kept?**
30 days by default, between 1 and 365 days, set on the Connection tab. A daily task deletes older rows.

**What happens when I uninstall?**
Settings, usage counters, the scheduled task and the log table are removed only when the box that deletes the plugin data is ticked on the Connection tab. With it unticked, the rows stay.

**Is the plugin free?**
The plugin is free software under the GNU General Public License version 2 or later, and comes with no warranty, as that licence says. Using it means using the Whats360 service, which has its own plan, terms and refund policy.

**Which version should I install?**
The newest version on the WordPress.org listing, or the newest GitHub Release in this repository. The public product page may lag behind the listing; the release record here is kept current with every release.
