# Hooks and events

## The two public hooks

Any plugin or custom code can send through this plugin:

```php
do_action( 'w360n_send', 'Your message text', '201030741766' );

do_action( 'w360n_notify', array(
    'message'    => 'Order {order_number} is ready.',
    'recipients' => '201030741766',
    'data'       => array( '{order_number}' => '1042' ),
) );
```

The custom message event has to be switched on in the Templates tab before either hook sends anything.

## Event keys

The keys are the same names the templates and the log use. Each adapter declares the ones it sends in its `events()` method.

### WooCommerce, mapped to its hooks

| Event key | Label in the Templates tab | Hook |
|---|---|---|
| `order_placed` | Order placed | `woocommerce_checkout_order_processed`, `woocommerce_store_api_checkout_order_processed` |
| `order_processing` | Order processing | `woocommerce_order_status_processing` |
| `order_shipped` | Order shipped | `woocommerce_order_status_shipped`, and the site's own shipped status when one is configured |
| `order_delivered` | Order completed | `woocommerce_order_status_completed` |
| `order_cancelled` | Order cancelled | `woocommerce_order_status_cancelled` |
| `order_refunded` | Order refunded | `woocommerce_order_status_refunded` |
| `order_failed` | Payment failed | `woocommerce_order_status_failed` |

### The other adapters

| Store | File | Hooks it registers |
|---|---|---|
| Easy Digital Downloads | `includes/integrations/class-w360n-integration-edd.php` | `edd_complete_purchase`, `edd_update_payment_status` |
| SureCart | `includes/integrations/class-w360n-integration-surecart.php` | `surecart/purchase_created`, `surecart/purchase_revoked`, `surecart/order_updated` |
| FluentCart | `includes/integrations/class-w360n-integration-fluentcart.php` | `fluent_cart/order_paid_done`, `fluent_cart/order_placed_offline`, `fluent_cart/shipping_status_changed_to_shipped`, `fluent_cart/order_canceled`, `fluent_cart/order_refunded` |
| MemberPress | `includes/integrations/class-w360n-integration-memberpress.php` | `mepr-event-subscription-created`, `mepr-event-subscription-stopped`, `mepr-event-transaction-completed` |
| WP Simple Pay | `includes/integrations/class-w360n-integration-simplepay.php` | `simpay_webhook_payment_complete`, `simpay_webhook_payment_failed` |
| Ecwid by Lightspeed | `includes/integrations/class-w360n-integration-ecwid.php` | Webhook, see below |
| Salla | `includes/integrations/class-w360n-integration-salla.php` | Webhook, see below |
| Zid | `includes/integrations/class-w360n-integration-zid.php` | Webhook, see below |

The event keys each of these sends are in its own `events()` method; the file is the authority, not this table.

### Site events

| Event | Hook |
|---|---|
| New post published | `transition_post_status` |
| New comment | `comment_post`, `transition_comment_status` |
| New user registration | `user_register` |
| Custom message | `w360n_send`, `w360n_notify` |

## The webhook endpoint

Ecwid, Salla and Zid push their order events instead of raising a WordPress action. The plugin registers one REST route per platform:

```
POST https://example.com/wp-json/w360n/v1/<platform>
```

`<platform>` is `salla`, `zid` or `ecwid`. The request has to carry the shared webhook key from the Connection tab; a request without it, or with the wrong one, is refused with 401. A webhook that repeats within ten minutes is logged as `skipped` and not sent twice.

## The duplicate guard

Every order event is claimed before it is sent. The claim is an option, not a table row, because an option name is unique in the database: `add_option()` succeeds for exactly one request and fails for every other request trying the same name at the same moment, so the database decides, never a read followed by a write.

- The name carries a hash of the order, the event, the new status and the recipient. So "order placed" and "order shipped" on the same order are two events and both are sent; an order that returns to an earlier status is a new event too; the same event arriving twice is the duplicate that is stopped.
- The recipient is part of the name because one event is sent once per number. Without it the first number would claim the event and every other number would be suppressed, which is a lost notification.
- A claim sits as `pending:<time>` while the send is in flight and becomes `sent:<time>` when the service answers 2xx with `success: true`. A claim older than thirty minutes is treated as abandoned and may be taken over by one request.
- A failed send deletes its claim, so the event can be retried at once.

## What never sends

- An event that is switched off in the Templates tab. The row is written as `skipped` with the reason.
- Anything at all until the terms are accepted on the Connection tab.
- Anything without an API token and a default device.
- A row with no recipient, or one whose placeholders are empty. The row says which.
