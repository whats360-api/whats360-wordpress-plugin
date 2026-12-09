# What is in the installable file

| | |
|---|---|
| File | `notivane-order-alerts-1.1.7.zip` |
| Size | 110,329 bytes |
| SHA-256 | `ac8ecffe984168c4c6e040b7d5fa48d07247a8b09340212ad416fcf095d7cbf0` |
| Unpacked | 30 files, 396,992 bytes |
| Top folder | `notivane-order-alerts/` |

WordPress installs the folder, so the ZIP's single top folder is the plugin's directory name and must stay `notivane-order-alerts`.

The same 30 files are in [`src/`](../src), unchanged; see [source-structure.md](source-structure.md) for where that tree comes from.

## Entry by entry

| File | Bytes | What it is |
|---|---|---|
| `notivane-order-alerts.php` | 3,327 | The plugin header, the constants and the loader WordPress reads first |
| `uninstall.php` | 5,497 | What is removed when the plugin is deleted: the table, the options, the guard records |
| `readme.txt` | 19,782 | The WordPress.org readme: description, changelog, `Stable tag: 1.1.7` |
| `includes/class-w360n-settings.php` | 15,688 | The settings array and its defaults |
| `includes/class-w360n-api.php` | 26,450 | The HTTP client |
| `includes/class-w360n-guard.php` | 11,921 | The one-send-per-event claim |
| `includes/class-w360n-events.php` | 28,106 | The dispatch path every event goes through |
| `includes/class-w360n-log.php` | 11,929 | The log table |
| `includes/class-w360n-templates.php` | 13,345 | The templates and their placeholders |
| `includes/class-w360n-integrations.php` | 18,126 | The adapter registry and the webhook routes |
| `includes/class-w360n-ui.php` | 17,157 | The admin screen shell and the field helpers |
| `includes/class-w360n-admin.php` | 54,906 | The twenty tabs and the form handlers |
| `includes/class-w360n-admin-send.php` | 9,488 | The Send tab |
| `includes/class-w360n-admin-devices.php` | 11,139 | The Devices tab |
| `includes/class-w360n-admin-campaigns.php` | 14,842 | The Campaigns tab |
| `includes/class-w360n-admin-reports.php` | 6,509 | The Reports tab |
| `includes/class-w360n-admin-subscription.php` | 5,481 | The Subscription tab |
| `includes/class-w360n-guide.php` | 51,050 | The text of the Guide tab |
| `includes/integrations/class-w360n-integration-base.php` | 4,966 | What every store adapter shares |
| `includes/integrations/class-w360n-integration-woocommerce.php` | 8,450 | WooCommerce |
| `includes/integrations/class-w360n-integration-edd.php` | 3,642 | Easy Digital Downloads |
| `includes/integrations/class-w360n-integration-surecart.php` | 4,006 | SureCart |
| `includes/integrations/class-w360n-integration-fluentcart.php` | 4,162 | FluentCart |
| `includes/integrations/class-w360n-integration-ecwid.php` | 1,852 | Ecwid by Lightspeed, webhook |
| `includes/integrations/class-w360n-integration-memberpress.php` | 3,366 | MemberPress |
| `includes/integrations/class-w360n-integration-simplepay.php` | 2,960 | WP Simple Pay |
| `includes/integrations/class-w360n-integration-salla.php` | 1,817 | Salla, webhook |
| `includes/integrations/class-w360n-integration-zid.php` | 1,781 | Zid, webhook |
| `assets/css/admin.css` | 4,922 | The admin stylesheet |
| `assets/js/admin.js` | 1,653 | The admin script |

## What is not in the file

- No vendor directory, no build tooling, no tests: the plugin is plain PHP with no Composer or npm dependency.
- No token, key, customer name, number or order. The ZIP is the code only.
