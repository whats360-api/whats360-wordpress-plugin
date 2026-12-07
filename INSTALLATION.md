# Installation

## Requirements

| Requirement | Value |
|---|---|
| WordPress | 6.0 or later |
| PHP | 7.4 or later |
| Whats360 account | Required: the API token comes from it |
| Device | Required: messages are sent from a device on that account |
| Store plugin | Optional: WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid by Lightspeed, MemberPress, WP Simple Pay, Salla or Zid |
| Capability | An administrator who can install plugins (`manage_options`) |

## Install from a ZIP

1. In WordPress open **Plugins**, **Add New Plugin**, **Upload Plugin**.
2. Choose the ZIP file and press **Install Now**.
3. Press **Activate**. The plugin appears in the plugin list under its internal folder name `notivane-order-alerts`, and in the admin menu as **Order Alerts**.
4. The plugin creates its log table when it is activated.

## First-run setup

1. Create an account with Whats360, or open the account you have.
2. Copy the API token from the account's developer page.
3. Open **Order Alerts**, then the **Connection** tab. Paste the token, press **Save**, then press **Test connection**. The device list arrives and is saved for the selectors.
4. Choose the default device on the same tab.
5. Tick the terms acceptance box on the Connection tab. Nothing is sent until it is ticked.
6. Open the **Templates** tab and switch on the events you want.
7. If you use a store plugin, open its tab and switch the store on, then choose its events.

A fresh install has everything switched off: the terms box unticked, the events off and the stores off. No message goes out until you turn those on yourself.

## Updating from 1.0.0

Updating is safe. The settings option keeps its name and every key it already had, and the log table only gains columns. The token, device, recipients, templates and switches are read as they are, and new settings are filled in with defaults without writing over anything.

## Updating to a later version

1. Back up the site, the database and the files.
2. Take the ZIP of the new version from its GitHub Release.
3. In WordPress open **Plugins**, **Add New Plugin**, **Upload Plugin**, choose the ZIP, and press **Replace current with uploaded**.
4. Open **Order Alerts** and check the Connection tab, then press **Test connection** once.
5. Read the new version's entry in [CHANGELOG.md](CHANGELOG.md) for anything that changes how you work.

## Uninstalling

Deactivating the plugin removes its scheduled task and keeps the log rows. Uninstalling removes the settings, the usage counters, the scheduled task, the log table and every queued or finished send the plugin put in the queue, on every site of a network, only when the box that deletes the plugin data is ticked on the Connection tab. With that box unticked the rows stay, so a shop can reinstall and keep its history.

## After installation: proving it works

A saved screen is not proof. Proof is a message that arrived and a log row that saw it.

1. Place a test order, or publish a test post, with the matching event switched on.
2. Wait for the message on WhatsApp.
3. If nothing arrives, open the **Log** tab first and read the status and the reason. Do not change settings before you have read the row.
4. After a few events, open **Reports** and compare sent, failed and skipped.
