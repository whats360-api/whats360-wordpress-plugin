# What is in the installable file

| | |
|---|---|
| File | `notivane-order-alerts-1.1.10.zip` |
| Size | 183,752 bytes |
| SHA-256 | `d97f9156adfcc7d43b00ef9e352026861eced3c995c8f4a18ca23b239c01c062` |
| Unpacked | 32 files, 647,128 bytes |
| Top folder | `notivane-order-alerts/` |

WordPress installs the folder, so the ZIP's single top folder is the plugin's directory name and must stay `notivane-order-alerts`.

The same 32 files are in [`src/`](../src), unchanged; see [source-structure.md](source-structure.md) for where that tree comes from.

## Entry by entry

| File | Bytes | What it is |
|---|---|---|
| `notivane-order-alerts.php` | 3,451 | The plugin header, the constants and the loader WordPress reads first |
| `uninstall.php` | 6,442 | What is removed when the plugin is deleted: the table, the options, the guard records |
| `readme.txt` | 45,393 | The WordPress.org readme: description, changelog, `Stable tag: 1.1.10` |
| `includes/class-w360n-admin-campaigns.php` | 53,294 | The Campaigns tab |
| `includes/class-w360n-admin-devices.php` | 11,439 | The Devices tab |
| `includes/class-w360n-admin-reports.php` | 10,693 | The Reports tab |
| `includes/class-w360n-admin-send.php` | 15,455 | The Send tab |
| `includes/class-w360n-admin-subscription.php` | 6,110 | The Subscription tab |
| `includes/class-w360n-admin.php` | 71,256 | The twenty tabs and the form handlers |
| `includes/class-w360n-api.php` | 41,046 | The HTTP client |
| `includes/class-w360n-events.php` | 52,663 | The dispatch path every event goes through |
| `includes/class-w360n-guard.php` | 26,819 | The one-send-per-event claim |
| `includes/class-w360n-guide.php` | 57,502 | The text of the Guide tab |
| `includes/class-w360n-integrations.php` | 25,544 | The adapter registry and the webhook routes |
| `includes/class-w360n-log.php` | 18,203 | The log table |
| `includes/class-w360n-media-url.php` | 13,816 | The address check made before a media address is used |
| `includes/class-w360n-queue.php` | 7,191 | The queue a queued send waits in, and how its health is read |
| `includes/class-w360n-settings.php` | 21,111 | The settings array and its defaults |
| `includes/class-w360n-templates.php` | 72,660 | The templates and their placeholders |
| `includes/class-w360n-ui.php` | 17,495 | The admin screen shell and the field helpers |
| `includes/integrations/class-w360n-integration-base.php` | 5,749 | What every store adapter shares |
| `includes/integrations/class-w360n-integration-ecwid.php` | 1,852 | Ecwid by Lightspeed, webhook |
| `includes/integrations/class-w360n-integration-edd.php` | 4,139 | Easy Digital Downloads |
| `includes/integrations/class-w360n-integration-fluentcart.php` | 5,109 | FluentCart |
| `includes/integrations/class-w360n-integration-memberpress.php` | 3,686 | MemberPress |
| `includes/integrations/class-w360n-integration-salla.php` | 1,817 | Salla, webhook |
| `includes/integrations/class-w360n-integration-simplepay.php` | 4,322 | WP Simple Pay |
| `includes/integrations/class-w360n-integration-surecart.php` | 5,280 | SureCart |
| `includes/integrations/class-w360n-integration-woocommerce.php` | 13,569 | WooCommerce |
| `includes/integrations/class-w360n-integration-zid.php` | 1,781 | Zid, webhook |
| `assets/css/admin.css` | 7,898 | The admin stylesheet |
| `assets/js/admin.js` | 14,343 | The admin script |

## What is not in the file

- No vendor directory, no build tooling, no tests: the plugin is plain PHP with no Composer or npm dependency.
- No token, key, customer name, number or order. The ZIP is the code only.
