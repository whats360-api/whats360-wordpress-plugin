<?php
/**
 * The Guide tab: the plugin's own documentation.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

class W360N_Guide {

	/**
	 * Section keys in the order they appear in the sidebar.
	 *
	 * @return array
	 */
	public static function order() {
		return array(
			'overview',
			'install',
			'connection',
			'devices',
			'send',
			'campaigns',
			'events',
			'integrations',
			'reports',
			'log',
			'subscription',
			'api',
			'errors',
			'sandbox',
			'multi-device',
			'security',
			'terms',
			'troubleshooting',
			'support',
		);
	}

	/**
	 * Every section, as structured blocks.
	 *
	 * @return array Key => array( 'title' => string, 'blocks' => array ).
	 */
	public static function sections() {
		$sections = array();

		$sections['overview'] = array(
			'title'  => __( 'Overview', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'Notivane Order Alerts connects your WordPress site to your own account on the notification service. It sends chat messages from a device you own when something happens on the site: a new order, a new post, a new comment, a new user, or anything your own code hands to the plugin.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The plugin sends its messages to one host only, the API host documented in the readme, and it sends nothing anywhere until you save a token and choose a device. The one other address it opens is an attachment address you give a campaign: the plugin checks that address and downloads the file from it before the campaign is created, so that host sees a request from this site.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'What is in the plugin', 'notivane-order-alerts' ) ),
				array(
					'ul',
					array(
						__( 'Connection: the API token, the default device, the message language, retries, log retention, the webhook key and sandbox mode.', 'notivane-order-alerts' ),
						__( 'Devices: list, create, connect, check the status, disconnect and delete devices, and draw the pairing code inside WordPress.', 'notivane-order-alerts' ),
						__( 'Send: text, image, video, audio and document messages, each with its own form.', 'notivane-order-alerts' ),
						__( 'Campaigns: create a campaign, add recipients, start, pause, resume, stop, delete and read its status.', 'notivane-order-alerts' ),
						__( 'Templates: one template per event, in English, Arabic and Hindi, with the placeholders and a preview.', 'notivane-order-alerts' ),
						__( 'One tab per store integration, so you can switch each store on or off on its own.', 'notivane-order-alerts' ),
						__( 'Reports: messages sent, failed, unknown and skipped, the success rate, and the split per device, per event and per campaign.', 'notivane-order-alerts' ),
						__( 'Log: every attempt and every skipped event, with the HTTP code and the full response.', 'notivane-order-alerts' ),
						__( 'Subscription: the plan you are on, the four limits and the live usage against each.', 'notivane-order-alerts' ),
					)
				),
				array( 'note', __( 'Nothing here uploads, downloads or changes anything on your account until you switch something on or press a button on a screen in this plugin. A switched-on event then sends on its own when that event happens on the site, and a campaign sends only after you start it.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['install'] = array(
			'title'  => __( 'Installation', 'notivane-order-alerts' ),
			'blocks' => array(
				array(
					'ul',
					array(
						__( 'In WordPress open Plugins, Add New Plugin, Upload Plugin.', 'notivane-order-alerts' ),
						__( 'Choose the zip file and press Install Now, then Activate.', 'notivane-order-alerts' ),
						__( 'Open Notivane Order Alerts in the menu. The plugin creates its log table when it is activated.', 'notivane-order-alerts' ),
						__( 'Create an account with the service, copy your API token, open the Connection tab, paste it, press Save, then press Test connection. The device list arrives and is saved for the selectors.', 'notivane-order-alerts' ),
						__( 'Choose the default device, switch on the events you want in the Templates tab, and switch on the stores you use in their own tabs.', 'notivane-order-alerts' ),
					)
				),
				array( 'h', __( 'Updating from 1.0.0', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Updating is safe. The settings option keeps its name and every key it already had, and the log table only gains columns. Your token, device, recipients, templates and switches are read as they are, and the new settings are filled in with defaults without writing over anything.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['connection'] = array(
			'title'  => __( 'Connection settings', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'Everything on the Connection tab, what it does and what it accepts.', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Setting', 'notivane-order-alerts' ), __( 'Type', 'notivane-order-alerts' ), __( 'Default', 'notivane-order-alerts' ), __( 'What it does', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( __( 'API token', 'notivane-order-alerts' ), __( 'text, secret', 'notivane-order-alerts' ), __( 'empty', 'notivane-order-alerts' ), __( 'The token from your service account. The saved token is never shown again. Leave the field empty to keep it, type a new one to replace it, or tick "Remove the saved token" to delete it.', 'notivane-order-alerts' ) ),
							array( __( 'Device id', 'notivane-order-alerts' ), __( 'text or list', 'notivane-order-alerts' ), __( 'empty', 'notivane-order-alerts' ), __( 'The device that sends. Pick one from the list once Test connection has run, or type the id by hand.', 'notivane-order-alerts' ) ),
							array( __( 'Default recipients', 'notivane-order-alerts' ), __( 'text', 'notivane-order-alerts' ), __( 'empty', 'notivane-order-alerts' ), __( 'Phone numbers with the country code, separated by commas. Used when an event has no recipients of its own and the order carries no customer phone number, and by every event while Send to is on.', 'notivane-order-alerts' ) ),
							array( __( 'Send to', 'notivane-order-alerts' ), __( 'on or off', 'notivane-order-alerts' ), __( 'off', 'notivane-order-alerts' ), __( 'Off, an order message goes to the customer\'s phone number when the order has one. On, every event goes to the default recipients instead, for a shop that keeps all its notifications on its own numbers.', 'notivane-order-alerts' ) ),
							array( __( 'Country code', 'notivane-order-alerts' ), __( 'text, digits', 'notivane-order-alerts' ), __( 'the store country', 'notivane-order-alerts' ), __( 'Added in front of a local phone number when the order does not say which country it is in, for example 20 for Egypt or 966 for Saudi Arabia. Type the digits only; the plus sign in front of the box is fixed. A number that already starts with + or 00 is used as it is.', 'notivane-order-alerts' ) ),
							array( __( 'Orders without a customer phone', 'notivane-order-alerts' ), __( 'on or off', 'notivane-order-alerts' ), __( 'off', 'notivane-order-alerts' ), __( 'Off, an order with no customer phone number is sent to the default recipients. On, that message is skipped and the Log row says why.', 'notivane-order-alerts' ) ),
							array( __( 'Deleting the plugin', 'notivane-order-alerts' ), __( 'on or off', 'notivane-order-alerts' ), __( 'off', 'notivane-order-alerts' ), __( 'Off, deleting or replacing the plugin keeps every table, every option, the token, the devices, the templates and the log, so a reinstall carries on where you left off. On, the plugin removes all of it from the database when it is deleted. WordPress prints "(will also delete its data)" on its own delete screen in both cases, because it adds that sentence whenever a plugin has an uninstall file and never asks the plugin about this setting: with this option off that sentence is wrong for your store, and nothing is deleted.', 'notivane-order-alerts' ) ),
							array( __( 'Message language', 'notivane-order-alerts' ), __( 'list', 'notivane-order-alerts' ), __( 'follow the site language', 'notivane-order-alerts' ), __( 'Which template language is sent: English, Arabic, Hindi, or the site language when it is one of those.', 'notivane-order-alerts' ) ),
							array( __( 'Tries per message', 'notivane-order-alerts' ), __( 'number, 1 to 5', 'notivane-order-alerts' ), __( '3', 'notivane-order-alerts' ), __( 'How many times a message is retried after a connection failure: no DNS answer, no connection, no TLS. A rate limit is retried separately, at most twice, with the wait the service asks for, and then logged as a final failure. A server error is tried once and then logged as unknown, and a request that timed out is not sent again, because the message may already have reached the customer.', 'notivane-order-alerts' ) ),
							array( __( 'Keep log entries for', 'notivane-order-alerts' ), __( 'number, 1 to 365 days', 'notivane-order-alerts' ), __( '30', 'notivane-order-alerts' ), __( 'A daily task deletes log entries older than this. The same note is shown on the Log tab.', 'notivane-order-alerts' ) ),
							array( __( 'Webhook key', 'notivane-order-alerts' ), __( 'text', 'notivane-order-alerts' ), __( 'empty', 'notivane-order-alerts' ), __( 'The shared secret Salla, Zid or Ecwid must send with their webhook, in the X-W360n-Key header or as ?key= on the address. Empty means the webhook endpoints stay closed: a request that arrives without the key is rejected with 401. Create one with the Generate a key button on the Connection tab, then paste the address shown on the webhook tab and send the key in the X-W360n-Key header (add ?key= to the address only when the platform cannot send a header); generating a new key replaces the old one, so the address has to be updated in the platform too.', 'notivane-order-alerts' ) ),
							array( __( 'Sandbox mode', 'notivane-order-alerts' ), __( 'on or off', 'notivane-order-alerts' ), __( 'off', 'notivane-order-alerts' ), __( 'Adds sandbox=true to every request, so the service answers without sending. A banner stays visible on every plugin screen while it is on.', 'notivane-order-alerts' ) ),
							array( __( 'Support number', 'notivane-order-alerts' ), __( 'text', 'notivane-order-alerts' ), __( '201030741766', 'notivane-order-alerts' ), __( 'The number the Contact support button opens, with the site name, site address, plugin version and current page already written into the message.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'h', __( 'The token is never shown', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The token field is always empty when the page loads. If a token is saved, the field says so in its placeholder. Nothing in this plugin ever prints the token back: every error, every response and every log row is passed through a redaction step that removes the token and any token parameter from a URL before it is stored or displayed.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['devices'] = array(
			'title'  => __( 'Devices', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'A device is the phone line that sends your messages. The Devices tab lists what the service reports for your account and gives you the same actions the service offers.', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Action', 'notivane-order-alerts' ), __( 'What it does', 'notivane-order-alerts' ), __( 'Safe to press?', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( __( 'Refresh list', 'notivane-order-alerts' ), __( 'Reads the device list from the service and saves it for every selector.', 'notivane-order-alerts' ), __( 'Yes, read only.', 'notivane-order-alerts' ) ),
							array( __( 'Create device', 'notivane-order-alerts' ), __( 'Creates a new device on the account. The id is required, the name is optional.', 'notivane-order-alerts' ), __( 'It adds a device to your account.', 'notivane-order-alerts' ) ),
							array( __( 'Connect', 'notivane-order-alerts' ), __( 'Starts the device so it can send and receive.', 'notivane-order-alerts' ), __( 'It changes the state of that device.', 'notivane-order-alerts' ) ),
							array( __( 'Show pairing code', 'notivane-order-alerts' ), __( 'Asks the service for the pairing code and draws it as an image on this page. You never leave WordPress and the token never appears in a browser address bar.', 'notivane-order-alerts' ), __( 'Read only.', 'notivane-order-alerts' ) ),
							array( __( 'Status', 'notivane-order-alerts' ), __( 'Asks the service for the live status of the device: connected, logged in, name and phone.', 'notivane-order-alerts' ), __( 'Read only.', 'notivane-order-alerts' ) ),
							array( __( 'Disconnect', 'notivane-order-alerts' ), __( 'Stops the device. Messages are not sent until it is connected again.', 'notivane-order-alerts' ), __( 'It stops sending. Confirmation required.', 'notivane-order-alerts' ) ),
							array( __( 'Delete', 'notivane-order-alerts' ), __( 'Removes the device from the account. This cannot be undone.', 'notivane-order-alerts' ), __( 'Destructive. Confirmation required.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'note', __( 'Every one of these actions needs the manage_options capability and a fresh nonce, and every destructive one asks for confirmation first.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'How the pairing code is drawn', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The service answers the pairing request with JSON. When the answer carries an image (a data URL or base64 image), the plugin prints it in an image tag. When it carries a plain code string, the plugin prints the code and a refresh button, and explains what to do with it. Either way the request is made from your server, so the token stays in the server and never in a link you could accidentally share.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['send'] = array(
			'title'  => __( 'Sending messages', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'The Send tab has one form per message type. Every form has a device selector, so one site can send from more than one device.', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Type', 'notivane-order-alerts' ), __( 'Fields', 'notivane-order-alerts' ), __( 'Notes', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( __( 'Text', 'notivane-order-alerts' ), __( 'device, recipient, message', 'notivane-order-alerts' ), __( 'The message is required.', 'notivane-order-alerts' ) ),
							array( __( 'Image', 'notivane-order-alerts' ), __( 'device, recipient, image URL, caption', 'notivane-order-alerts' ), __( 'The image URL is checked before the message goes out: it must be a public http or https address that answers, and it must not point at this machine or at a private network.', 'notivane-order-alerts' ) ),
							array( __( 'Video', 'notivane-order-alerts' ), __( 'device, recipient, video URL, caption', 'notivane-order-alerts' ), __( 'The video URL is checked before the message goes out: it must be a public http or https address that answers, and it must not point at this machine or at a private network.', 'notivane-order-alerts' ) ),
							array( __( 'Audio', 'notivane-order-alerts' ), __( 'device, recipient, audio URL', 'notivane-order-alerts' ), __( 'The audio URL is checked before the message goes out: it must be a public http or https address that answers, and it must not point at this machine or at a private network.', 'notivane-order-alerts' ) ),
							array( __( 'Document', 'notivane-order-alerts' ), __( 'device, recipient, document URL, caption', 'notivane-order-alerts' ), __( 'The document URL is checked before the message goes out: it must be a public http or https address that answers, and it must not point at this machine or at a private network.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'note', __( 'A media address is refused when the address that was checked cannot be the address that is opened: a site that sends its requests through a proxy, or a server without the curl extension or without CURLOPT_RESOLVE. The reason is on the screen and the Log row carries w360n_media_proxy, so the message names the proxy or the missing extension rather than the link.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'A recipient is a phone number. A full international number, with + or 00 in front, is used as it is. A local number such as 01012345678 gets the country code added: the country on the order first, then the Country code setting on the Connection tab. The plugin turns the number into the address the service expects and adds the protocol suffix for you.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'A second press of the same send button inside a minute is refused, with the reason on the screen and a line in the Log, so a double click sends one message and not two.', 'notivane-order-alerts' ) ),
				array( 'note', __( 'Every send shows a Response block with the HTTP code, the success flag, the message and every field the service returned, and an Errors block with the code, the error string, what it means and what to do when something went wrong.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['campaigns'] = array(
			'title'  => __( 'Campaigns', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'A campaign sends one message to a list of recipients at a pace the service controls. Campaigns belong to a device, so pick the device first and then work with its campaigns.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Creating a campaign', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Field', 'notivane-order-alerts' ), __( 'Type', 'notivane-order-alerts' ), __( 'Range or default', 'notivane-order-alerts' ), __( 'What it does', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( 'name', __( 'text, required', 'notivane-order-alerts' ), __( 'no default', 'notivane-order-alerts' ), __( 'The campaign name, for you.', 'notivane-order-alerts' ) ),
							array( 'message_content', __( 'text, required', 'notivane-order-alerts' ), __( 'up to 4,096 characters', 'notivane-order-alerts' ), __( 'The message every recipient receives. It carries the same ceiling as a template: a longer message is refused when the campaign is created, with the reason on the screen and a line in the Log, instead of being stored and sent.', 'notivane-order-alerts' ) ),
							array( 'daily_limit', __( 'number', 'notivane-order-alerts' ), __( 'maximum 1000, default 500', 'notivane-order-alerts' ), __( 'How many messages may go out per day.', 'notivane-order-alerts' ) ),
							array( 'min_delay_ms', __( 'number', 'notivane-order-alerts' ), __( 'default 3000', 'notivane-order-alerts' ), __( 'The shortest pause between two messages, in milliseconds.', 'notivane-order-alerts' ) ),
							array( 'max_delay_ms', __( 'number', 'notivane-order-alerts' ), __( 'default 7000', 'notivane-order-alerts' ), __( 'The longest pause between two messages, in milliseconds.', 'notivane-order-alerts' ) ),
							array( 'batch_size', __( 'number', 'notivane-order-alerts' ), __( '1 to 50, default 20', 'notivane-order-alerts' ), __( 'How many messages go out before the campaign pauses between batches.', 'notivane-order-alerts' ) ),
							array( 'batch_pause_min', __( 'number', 'notivane-order-alerts' ), __( 'no default', 'notivane-order-alerts' ), __( 'The pause between two batches, in minutes.', 'notivane-order-alerts' ) ),
							array( 'send_hour_start', __( 'number', 'notivane-order-alerts' ), __( '0 to 23, default 8', 'notivane-order-alerts' ), __( 'The hour sending may start.', 'notivane-order-alerts' ) ),
							array( 'send_hour_end', __( 'number', 'notivane-order-alerts' ), __( '0 to 23, default 22', 'notivane-order-alerts' ), __( 'The hour sending must stop.', 'notivane-order-alerts' ) ),
							array( 'variables', __( 'text', 'notivane-order-alerts' ), __( 'optional', 'notivane-order-alerts' ), __( 'Placeholder values for the message, as name=value pairs.', 'notivane-order-alerts' ) ),
							array( 'campaign_type', __( 'list', 'notivane-order-alerts' ), __( 'promotional or transactional', 'notivane-order-alerts' ), __( 'What kind of message this is. Transactional campaigns are for messages the customer expects, such as an order update.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'note', __( 'A campaign is refused when it is created, with the reason on the screen and a line in the Log, in four cases: the shortest delay is longer than the longest, the shortest pause between batches is longer than the longest, a sending hour is outside 0 to 23, or the start hour equals the end hour. The delays are a straight range and are never wrapped. The sending window itself is circular: 20 to 6 is a night window that runs past midnight and is accepted. The message is measured again once the plugin fills its own variables: if the finished text is longer than 4,096 characters, that message is not sent and the Log gets one line with its real length and the limit. A campaign message is different: {{name}} and {{phone}} are filled by the service for each recipient, so its finished length cannot be measured here.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Recipients', 'notivane-order-alerts' ) ),
				array( 'p', __( 'One recipient per line as phone or phone,name. A phone number alone is enough. Recipients are added to an existing campaign, so create the campaign first and then paste the list.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Actions', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Start begins sending. Pause stops sending but keeps the campaign. Resume continues a paused campaign. Stop ends it for good. Delete removes it from the account. Status shows what the service reports for that campaign.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['events'] = array(
			'title'  => __( 'Events and templates', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'An event is what happens on the site. Each event has one switch, one recipient list and one template per language. Nothing is sent unless the event is switched on in the Templates tab and, for a store event, the store is switched on in its own tab and the event is switched on there too.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Why an event can be skipped', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Every detected event is recorded in the Log, including the ones that are not sent. A skipped row carries the reason: the event is off in Templates, the integration is off in its tab, the event is off for that integration, the template is empty, there is no recipient number, the number cannot be completed into an international one, the event was already sent for that order, or the service is not configured. That way a dropped notification is never invisible.', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Event', 'notivane-order-alerts' ), __( 'Placeholders', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( __( 'New post published', 'notivane-order-alerts' ), '{post_title} {post_url} {author_name} {site_name}' ),
							array( __( 'New comment', 'notivane-order-alerts' ), '{comment_author} {comment_content} {post_title} {site_name}' ),
							array( __( 'New user registration', 'notivane-order-alerts' ), '{user_name} {user_email} {site_name}' ),
							array( __( 'Order placed, processing, shipped, delivered, cancelled, refunded, payment failed', 'notivane-order-alerts' ), '{customer_name} {order_number} {order_total} {order_status} {tracking_link} {customer_phone} {site_name}' ),
							array( __( 'Membership created, membership cancelled, payment received', 'notivane-order-alerts' ), '{customer_name} {order_number} {order_total} {order_status} {user_email} {site_name}' ),
							array( __( 'Custom message', 'notivane-order-alerts' ), '{message} {site_name}' ),
						),
					)
				),
				array( 'h', __( 'Placeholders that are empty', 'notivane-order-alerts' ) ),
				array( 'p', __( 'A placeholder the store does not provide is removed from the message instead of being printed as braces, so a customer never sees {tracking_link} in a message.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Store events and the customer number', 'notivane-order-alerts' ) ),
				array( 'p', __( 'A store event goes to the customer\'s phone number when the order has one, so an order update reaches the buyer. When the order has no customer number, the message goes to the default recipients and the Log row says so. The Send to switch on the Connection tab sends every event to the default recipients instead. An event that has already gone out for an order is not sent again when that order moves back and forth between statuses.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Order placed for an order created by hand', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Order placed also fires for an order that was created outside the checkout: one typed into the WooCommerce admin, or one imported through the REST API. A shop that takes orders on the phone or on WhatsApp records them in the admin, and the customer now gets the same confirmation a checkout sends. A checkout order is not announced twice, and an order that is created and set to Processing in the same request sends one message, not two.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Order shipped', 'notivane-order-alerts' ) ),				array( 'p', __( 'WooCommerce has no shipped status of its own, so the WooCommerce tab has a Shipped status list: pick the status your store uses and Order shipped fires when an order moves to it. The status is stored by its key, so translating its label does not break it. Order shipped fires only when an order reaches the status picked in that list. With no shipped status on the store the event stays quiet and sends nothing rather than a wrong message.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'The generic hook', 'notivane-order-alerts' ) ),
				array( 'code', "do_action( 'w360n_send', 'Your message text', '201030741766' );" ),
				array( 'code', "do_action( 'w360n_notify', array(\n    'message'    => 'Order {order_number} is ready.',\n    'recipients' => '201030741766',\n    'data'       => array( '{order_number}' => '1042' ),\n) );" ),
				array( 'p', __( 'The custom message event has to be switched on in the Templates tab before the hook sends anything. The same text to the same numbers is sent once: a second call within ten minutes is skipped, and the next one after that goes out normally, so a reminder that repeats the same words still arrives.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['integrations'] = array(
			'title'  => __( 'Integrations', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'Each store has its own tab. The tab says whether the store plugin is active on this site, and it lists the events that store can send.', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Integration', 'notivane-order-alerts' ), __( 'How events arrive', 'notivane-order-alerts' ), __( 'Events', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( 'WooCommerce', __( 'The order status hooks the plugin fires.', 'notivane-order-alerts' ), __( 'Order placed, processing, shipped, completed, cancelled, refunded, payment failed.', 'notivane-order-alerts' ) ),
							array( 'Easy Digital Downloads', __( 'The purchase hooks the plugin fires.', 'notivane-order-alerts' ), __( 'Purchase complete, revoked, refunded, failed.', 'notivane-order-alerts' ) ),
							array( 'SureCart', __( 'The purchase hooks the plugin fires.', 'notivane-order-alerts' ), __( 'Purchase created, order paid, purchase revoked.', 'notivane-order-alerts' ) ),
							array( 'FluentCart', __( 'The order hooks the plugin fires.', 'notivane-order-alerts' ), __( 'Order paid, order placed offline, order shipped, order cancelled, order refunded.', 'notivane-order-alerts' ) ),
							array( 'Ecwid by Lightspeed', __( 'The webhook endpoint on this site.', 'notivane-order-alerts' ), __( 'Order placed, shipped, delivered, cancelled, refunded.', 'notivane-order-alerts' ) ),
							array( 'MemberPress', __( 'The membership hooks the plugin fires.', 'notivane-order-alerts' ), __( 'Membership created, stopped, payment completed.', 'notivane-order-alerts' ) ),
							array( 'WP Simple Pay', __( 'The payment hooks the plugin fires.', 'notivane-order-alerts' ), __( 'Payment completed, payment failed.', 'notivane-order-alerts' ) ),
							array( 'Salla', __( 'The webhook endpoint on this site.', 'notivane-order-alerts' ), __( 'Order created, shipped, delivered, cancelled, refunded.', 'notivane-order-alerts' ) ),
							array( 'Zid', __( 'The webhook endpoint on this site.', 'notivane-order-alerts' ), __( 'Order created, shipped, delivered, cancelled, refunded.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'h', __( 'The webhook endpoints', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Salla, Zid and Ecwid run in their own cloud, so they push their orders to this site. The address is shown on each of their tabs, and the request has to carry the webhook key from the Connection tab. The key goes in the X-W360n-Key header, which is the preferred way; when a platform only lets you paste an address, add ?key= and the key to the end of that address instead. The plugin reads the header first and the address second, and it never writes the key to its own log.', 'notivane-order-alerts' ) ),
				array( 'note', __( 'The hooks are registered whenever the store plugin is detected, even when the integration is switched off. That is what lets a switched-off integration record its events as skipped with the reason instead of dropping them silently.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['reports'] = array(
			'title'  => __( 'Reports', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'The Reports tab is built from this site\'s own log, because the service has no statistics endpoint. It shows messages sent, failed, unknown and skipped, the success rate, and the same numbers split per device, per event and per campaign.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Choose today, the last 7 days, the last 30 days, or a custom range with a start and an end date. The success rate is sent divided by all recorded rows, so skipped events lower it, which is the honest reading: a skipped order alert is a message the customer did not get.', 'notivane-order-alerts' ) ),
				array( 'note', __( 'The numbers only cover what this site sent. Messages sent from the service dashboard or from another site are not in this log.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['log'] = array(
			'title'  => __( 'Log', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'Every attempt is one row: when, the integration, the event, the recipient, the device, the status, the number of tries, the message, the HTTP code and the response. A skipped event is a row too, with the reason in place of the response.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Sent, failed and unknown', 'notivane-order-alerts' ) ),
				array( 'p', __( 'A row is sent when the service confirmed the message. It is failed when nothing reached the recipient and the service said so: a refusal such as a wrong token, or a request that never left the site. It is unknown when the request may have arrived and the service did not confirm it, which is a server error (500, 502, 503, 504) or a timeout. An unknown row is not a failure: the message may be in the customer\'s chat already, so the plugin never sends it again on its own and the row says to check the conversation before sending by hand. That is what keeps a customer from receiving the same alert twice.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The token never reaches the log. Every message, response and request address is passed through the redaction step before it is written, and again before it is shown.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'An amount the plugin could not read', 'notivane-order-alerts' ) ),
				array( 'p', __( 'An order total is written into the message as the store sent it, and the Log gets one line naming it, in three cases: the value is a number whose separators do not form a thousands group and do not match the decimals of its currency, such as 12,5 in a currency written with two; the amount arrived with no currency code at all; the code is not an ISO 4217 currency code. Nothing is divided and no currency is invented in any of them, and a display string such as $25.00 is not a number at all, so it is written as it came with no line.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Retention', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Entries older than the retention period are deleted by a daily task. The period is set on the Connection tab, between 1 and 365 days, and the Log tab states the current one. Deactivating the plugin removes the task and keeps the rows. Uninstalling removes the settings and the rows only when the box that deletes the plugin data is ticked on the Connection tab; with that box unticked the rows stay, so a shop can reinstall and keep its history.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['subscription'] = array(
			'title'  => __( 'Subscription and limits', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'pay', '' ),
				array( 'p', __( 'Payment methods: the service accepts Visa, MasterCard, Vodafone Cash, InstaPay and e-wallets.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The Subscription tab holds the plan name you are on, as you type it, and the four limits of that plan. The limits are settings, not fixed numbers, because the service changes its plans. Change them here when your plan changes and the usage bars follow. Each limit has a floor and a ceiling: a number outside that range is stored as the nearest end of it, so a mistyped digit cannot become a limit nothing reaches.', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Limit', 'notivane-order-alerts' ), __( 'Default', 'notivane-order-alerts' ), __( 'Where the usage comes from', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( __( 'Devices', 'notivane-order-alerts' ), '1', __( 'The device list the service returns.', 'notivane-order-alerts' ) ),
							array( __( 'Messages per month', 'notivane-order-alerts' ), '1000', __( 'Rows recorded as sent this month in this site\'s log.', 'notivane-order-alerts' ) ),
							array( __( 'API requests per month', 'notivane-order-alerts' ), '10000', __( 'Requests this plugin made this month, counted as they are sent.', 'notivane-order-alerts' ) ),
							array( __( 'Campaigns per month', 'notivane-order-alerts' ), '100', __( 'Campaigns created from this plugin this month.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'p', __( 'The plan page itself is one link, and it opens through the service redirect rather than a hard-coded address, so it keeps working when the service moves the page.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['api'] = array(
			'title'  => __( 'API reference', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'Every request is a POST to the API host of this plugin under /api/v1/, with the account token in an Authorization: Bearer header and a JSON body of the shape {"params":{...},"body":{...},"method":"GET"}. The service relay unwraps that envelope into the call the origin expects, so the token, the recipient number and the message text never travel in a URL. The tables below list the logical method and the parameters that go inside the envelope. Adding sandbox=true to the parameters tests a call without sending anything.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'Sending', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Method', 'notivane-order-alerts' ), __( 'Path', 'notivane-order-alerts' ), __( 'Parameters', 'notivane-order-alerts' ), __( 'Returns', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( 'GET', '/api/v1/send-text', 'instance_id, jid, msg', __( 'success, message, response with the message id and timestamp.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/send-image', 'instance_id, jid, imageurl, caption', __( 'The same shape.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/send-video', 'instance_id, jid, videourl, caption', __( 'The same shape.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/send-audio', 'instance_id, jid, audiourl', __( 'The same shape.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/send-doc', 'instance_id, jid, docurl, caption', __( 'The same shape.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'h', __( 'Devices', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Method', 'notivane-order-alerts' ), __( 'Path', 'notivane-order-alerts' ), __( 'Parameters', 'notivane-order-alerts' ), __( 'Returns', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( 'GET', '/api/v1/instances', 'None', __( 'count and the list of instances, each with id, name, status, phone.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/create', 'id, name', __( 'The created device.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/connect', 'instance_id', __( 'The new state of the device.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/disconnect', 'instance_id', __( 'The new state of the device.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/status', 'instance_id', __( 'connected, logged_in, name, phone, push_name and status.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/qr', 'instance_id', __( 'The pairing code as JSON.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/qr-page', 'instance_id', __( 'An interactive page, not used by this plugin.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/instances/delete', 'instance_id', __( 'The result of the deletion.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'h', __( 'Campaigns', 'notivane-order-alerts' ) ),
				array(
					'table',
					array(
						'head' => array( __( 'Method', 'notivane-order-alerts' ), __( 'Path', 'notivane-order-alerts' ), __( 'Parameters', 'notivane-order-alerts' ), __( 'Returns', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( 'GET', '/api/v1/campaigns', 'instance_id, limit, offset', __( 'The campaigns of that device and a total.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/create', 'instance_id and the campaign body', __( 'The created campaign.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/recipients', 'instance_id, campaign_id, recipients', __( 'How many recipients were added.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/start', 'instance_id, campaign_id', __( 'The new campaign state.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/pause', 'instance_id, campaign_id', __( 'The new campaign state.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/resume', 'instance_id, campaign_id', __( 'The new campaign state.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/stop', 'instance_id, campaign_id', __( 'The new campaign state.', 'notivane-order-alerts' ) ),
							array( 'POST', '/api/v1/campaigns/delete', 'instance_id, campaign_id', __( 'The result of the deletion.', 'notivane-order-alerts' ) ),
							array( 'GET', '/api/v1/campaigns/status', 'instance_id, campaign_id', __( 'The campaign and its counters.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'h', __( 'Links the API does not have', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Webhooks, HookURL and the plan are web pages, not API endpoints. The plugin links out to them through the service redirect: /go/webhooks, /go/hookurl, /go/plan and /go/developers on the same host.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['errors'] = array(
			'title'  => __( 'Error codes', 'notivane-order-alerts' ),
			'blocks' => array(
				array(
					'table',
					array(
						'head' => array( __( 'Code', 'notivane-order-alerts' ), __( 'Meaning', 'notivane-order-alerts' ), __( 'What to do', 'notivane-order-alerts' ) ),
						'rows' => array(
							array( '400', __( 'A parameter is missing or empty, or the token is not recognised.', 'notivane-order-alerts' ), __( 'Check the token and fill every required field.', 'notivane-order-alerts' ) ),
							array( '401', __( 'The token is wrong or has expired.', 'notivane-order-alerts' ), __( 'Paste the current token on the Connection tab.', 'notivane-order-alerts' ) ),
							array( '403', __( 'A plan limit was reached.', 'notivane-order-alerts' ), __( 'Compare the usage on the Subscription tab with the limits.', 'notivane-order-alerts' ) ),
							array( '404', __( 'The device was not found.', 'notivane-order-alerts' ), __( 'Refresh the device list and choose the device again.', 'notivane-order-alerts' ) ),
							array( '463', __( 'The recipient has not opened a chat with this device.', 'notivane-order-alerts' ), __( 'Send one message from the device phone to that number first, then send again.', 'notivane-order-alerts' ) ),
							array( '500, 502, 503, 504', __( 'The service had an internal error, or did not answer before the request timed out. The message may already have arrived.', 'notivane-order-alerts' ), __( 'Check the conversation on the service before sending again. The row is logged as unknown and is not sent again automatically.', 'notivane-order-alerts' ) ),
						),
					)
				),
				array( 'p', __( 'Every failed request also shows an Errors block on the screen with the code, the error string the service returned, what it means and what to do.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['sandbox'] = array(
			'title'  => __( 'Sandbox mode', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'Sandbox mode adds sandbox=true to every request this plugin makes. The service answers as if it had sent the message, without sending anything, so you can test a template, a campaign or a device without a real customer receiving it.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'While it is on, a banner stays visible at the top of every plugin screen, and the Response block marks the request as sandbox. Switch it off on the Connection tab when the tests are done.', 'notivane-order-alerts' ) ),
				array( 'note', __( 'A sandbox message is recorded in the log as sent, because the service answered with success. Read the sandbox mark in the response column before you conclude that a real message went out.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['multi-device'] = array(
			'title'  => __( 'Using several devices', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'One site can send from more than one device. There are three places to choose a device, and the more specific one wins.', 'notivane-order-alerts' ) ),
				array(
					'ul',
					array(
						__( 'The event device on the Templates tab is used for that event, when it is set.', 'notivane-order-alerts' ),
						__( 'The default device on the Connection tab is used for every event that has no device of its own.', 'notivane-order-alerts' ),
						__( 'The device id on the Connection tab is the last fallback, so an installation that never opens the new selectors keeps working exactly as it did.', 'notivane-order-alerts' ),
						__( 'Every send form and every campaign has its own device selector, so a manual send never depends on the event settings.', 'notivane-order-alerts' ),
					)
				),
			),
		);

		$sections['security'] = array(
			'title'  => __( 'Security and data', 'notivane-order-alerts' ),
			'blocks' => array(
				array(
					'ul',
					array(
						__( 'Every form carries a nonce, and every action checks the manage_options capability before it does anything.', 'notivane-order-alerts' ),
						__( 'Every query that carries a value uses the WordPress prepare step, and every value is escaped on the way out. The only statements that name a table without prepare are the ones that name a table this plugin owns and carry no value at all.', 'notivane-order-alerts' ),
						__( 'The token is stored in one option, never displayed, and stripped from every error, response and log row.', 'notivane-order-alerts' ),
						__( 'No code is evaluated at run time, and no remote code is loaded. The only JavaScript the plugin loads is its own file.', 'notivane-order-alerts' ),
						__( 'Uninstalling removes the settings, the usage counters, the scheduled task, the log table and every queued or finished send this plugin put in the queue, on every site of a network. That deletion happens only when the box that deletes the plugin data is ticked on the Connection tab.', 'notivane-order-alerts' ),
					)
				),
				array( 'h', __( 'What leaves the site', 'notivane-order-alerts' ) ),
				array( 'p', __( 'When a message is sent, the recipient number, the message text, the device id and, for a media message, the address of the file go to the service API. The same details are stored in this site\'s own log table so you can see what was sent. When you give a campaign an attachment address, the plugin asks that address for the file before the campaign is created, so that host sees a request from this site. Apart from the service API and an attachment address you give a campaign, nothing leaves the site.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['troubleshooting'] = array(
			'title'  => __( 'Troubleshooting', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'h', __( 'Test connection fails', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The token is wrong, expired, or the site cannot make outgoing requests. Open the Response block to see the HTTP code. A 400 or a 401 means the token; a network error means the hosting blocks outgoing HTTPS.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'The device list is empty', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The account has no devices yet. Create one on the Devices tab and connect it, then refresh the list.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'An order produced no message', 'notivane-order-alerts' ) ),
				array( 'p', __( 'Open the Log and look for a skipped row for that event. The reason is written there: the event is off in Templates, the store is off in its tab, the event is off for that store, the template is empty, there is no recipient, or the service is not configured.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'The message is refused with 463', 'notivane-order-alerts' ) ),
				array( 'p', __( 'That number has never opened a chat with your device. Send one message from the device phone to that number, then send again.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'The pairing code does not appear', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The device may already be connected, in which case there is no code to scan. Check the status first. If the service answers with a plain code instead of an image, the code is printed above the refresh button.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['terms'] = array(
			'title'  => __( 'Terms of use', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'This plugin is an interface to an external messaging service. You need your own account there before the plugin can send anything, and using the plugin means using that service.', 'notivane-order-alerts' ) ),
				array( 'h', __( 'What you are responsible for', 'notivane-order-alerts' ) ),
				array(
					'ul',
					array(
						__( 'The messages you send, and the phone numbers you send them to.', 'notivane-order-alerts' ),
						__( 'Having permission to message those people. Messages sent without permission can break the rules of the messaging platform and the law where you operate.', 'notivane-order-alerts' ),
						__( 'Keeping your API token private. Anyone who has it can send from your account.', 'notivane-order-alerts' ),
						__( 'The wording of your templates and campaigns, and the accuracy of the details they contain.', 'notivane-order-alerts' ),
					)
				),
				array( 'h', __( 'What the service is responsible for', 'notivane-order-alerts' ) ),
				array(
					'ul',
					array(
						__( 'Delivering the messages and running your account.', 'notivane-order-alerts' ),
						__( 'What it does with the data it receives. Its privacy policy, set by that service, covers that.', 'notivane-order-alerts' ),
					)
				),
				array( 'p', __( 'The refund and cancellation policy is set by that service.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The plugin itself is free software, released under the GNU General Public License version 2 or later, and comes with no warranty, as that licence says.', 'notivane-order-alerts' ) ),
			),
		);

		$sections['support'] = array(
			'title'  => __( 'Support', 'notivane-order-alerts' ),
			'blocks' => array(
				array( 'p', __( 'The Contact support button opens a chat with support and writes the site name, the site address, the plugin version and the page you were on into the message, so you do not have to look them up.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The number behind that button is a setting on the Connection tab, so it can change without a new version of the plugin.', 'notivane-order-alerts' ) ),
				array( 'p', __( 'The Watch the tutorial link opens the video playlist for this plugin.', 'notivane-order-alerts' ) ),
			),
		);

		return $sections;
	}

	/**
	 * Render one section body.
	 *
	 * @param array $blocks Blocks.
	 * @return void
	 */
	private static function render_blocks( array $blocks ) {
		foreach ( $blocks as $block ) {
			$type = isset( $block[0] ) ? $block[0] : '';
			$data = isset( $block[1] ) ? $block[1] : '';

			switch ( $type ) {
				case 'p':
					printf( '<p>%s</p>', esc_html( (string) $data ) );
					break;
				case 'h':
					printf( '<h3>%s</h3>', esc_html( (string) $data ) );
					break;
				case 'note':
					printf( '<p class="w360n-note">%s</p>', esc_html( (string) $data ) );
					break;
				case 'pay':
					W360N_UI::payment_methods();
					break;
				case 'code':
					printf( '<pre class="w360n-code">%s</pre>', esc_html( (string) $data ) );
					break;
				case 'ul':
					echo '<ul class="w360n-list">';
					foreach ( (array) $data as $item ) {
						printf( '<li>%s</li>', esc_html( (string) $item ) );
					}
					echo '</ul>';
					break;
				case 'table':
					if ( ! is_array( $data ) ) {
						break;
					}
					echo '<table class="widefat striped w360n-table"><thead><tr>';
					foreach ( (array) $data['head'] as $heading ) {
						printf( '<th scope="col">%s</th>', esc_html( (string) $heading ) );
					}
					echo '</tr></thead><tbody>';
					foreach ( (array) $data['rows'] as $row ) {
						echo '<tr>';
						foreach ( (array) $row as $cell ) {
							printf( '<td>%s</td>', esc_html( (string) $cell ) );
						}
						echo '</tr>';
					}
					echo '</tbody></table>';
					break;
			}
		}
	}

	/**
	 * The whole Guide tab.
	 *
	 * @return void
	 */
	public static function render() {
		$sections = self::sections();
		$order    = self::order();

		printf(
			'<p class="description">%s</p>',
			esc_html__( 'The full documentation for this plugin. Use the search box to filter every section at once, or the sidebar to jump to one.', 'notivane-order-alerts' )
		);

		printf(
			'<p><label class="screen-reader-text" for="w360n-guide-search">%s</label><input type="search" id="w360n-guide-search" class="regular-text" placeholder="%s" /></p>',
			esc_html__( 'Search the guide', 'notivane-order-alerts' ),
			esc_attr__( 'Search the guide…', 'notivane-order-alerts' )
		);

		echo '<div class="w360n-guide">';
		echo '<nav class="w360n-guide-nav" aria-label="' . esc_attr__( 'Guide sections', 'notivane-order-alerts' ) . '"><ul>';

		foreach ( $order as $key ) {
			if ( ! isset( $sections[ $key ] ) ) {
				continue;
			}

			printf(
				'<li><a href="#w360n-guide-%1$s" data-target="w360n-guide-%1$s">%2$s</a></li>',
				esc_attr( $key ),
				esc_html( $sections[ $key ]['title'] )
			);
		}

		echo '</ul></nav>';
		echo '<div class="w360n-guide-body">';

		foreach ( $order as $key ) {
			if ( ! isset( $sections[ $key ] ) ) {
				continue;
			}

			printf(
				'<section id="w360n-guide-%1$s" class="w360n-guide-section" data-section="%1$s"><h2>%2$s</h2>',
				esc_attr( $key ),
				esc_html( $sections[ $key ]['title'] )
			);

			self::render_blocks( $sections[ $key ]['blocks'] );
			echo '</section>';
		}

		echo '</div></div>';

		printf(
			'<p class="w360n-guide-empty" id="w360n-guide-empty" style="display:none;">%s</p>',
			esc_html__( 'No section matches that search.', 'notivane-order-alerts' )
		);
	}

	/**
	 * The terms of use, in one place.
	 *
	 * @return array Sections, each with a heading and one or more paragraphs.
	 */
	public static function terms_sections() {
		return array(
			array(
				__( 'What this plugin does', 'notivane-order-alerts' ),
				array(
					__( 'This plugin connects your WordPress site to an external messaging service and asks that service to deliver chat messages to the phone numbers you choose. The plugin does not deliver messages itself.', 'notivane-order-alerts' ),
					__( 'You need an account with the messaging service and an API token from it. The service is separate from this plugin and has its own terms, privacy policy and prices.', 'notivane-order-alerts' ),
					__( 'Whats360 is the provider of that messaging service, and using the service through this plugin is governed by Whats360 own published policies: the terms of service and the privacy policy, both published on the service site and linked at the bottom of this page.', 'notivane-order-alerts' ),
				),
			),
			array(
				__( 'Your responsibility for the people you message', 'notivane-order-alerts' ),
				array(
					__( 'You are responsible for having a lawful reason to message each person, and for following the rules of the messaging platform you send through.', 'notivane-order-alerts' ),
					__( 'Do not use this plugin for unsolicited bulk messaging. Honour opt-out requests promptly, and stop messaging anyone who asks you to.', 'notivane-order-alerts' ),
				),
			),
			array(
				__( 'What is sent to the service', 'notivane-order-alerts' ),
				array(
					__( 'To deliver a message, the plugin sends the recipient phone number, the message text, and the device and account identifiers to the messaging service. Nothing else about your site, your customers or your orders is sent.', 'notivane-order-alerts' ),
				),
			),
			array(
				__( 'No warranty', 'notivane-order-alerts' ),
				array(
					__( 'The plugin is provided as it is, without warranty of any kind. Message delivery depends on the messaging service and on the messaging platform, and is not guaranteed.', 'notivane-order-alerts' ),
				),
			),
			array(
				__( 'Limitation of liability', 'notivane-order-alerts' ),
				array(
					__( 'To the extent the law allows, the plugin author is not liable for any loss of profit, loss of business, or indirect or consequential loss arising from the use of the plugin or the messaging service.', 'notivane-order-alerts' ),
				),
			),
			array(
				__( 'Governing law', 'notivane-order-alerts' ),
				array(
					__( 'These terms are governed by the laws of Egypt.', 'notivane-order-alerts' ),
				),
			),
		);
	}

	/**
	 * Render the Terms of Use tab.
	 *
	 * @return void
	 */
	public static function render_terms() {
		echo '<h2>' . esc_html__( 'Terms of Use', 'notivane-order-alerts' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'This text is a template and is not legal advice.', 'notivane-order-alerts' ) . '</p>';

		foreach ( self::terms_sections() as $section ) {
			echo '<h3>' . esc_html( $section[0] ) . '</h3>';

			foreach ( $section[1] as $paragraph ) {
				echo '<p>' . esc_html( $paragraph ) . '</p>';
			}
		}

		printf(
			'<p><a class="button" href="%1$s">%2$s</a></p>',
			esc_url( W360N_UI::url( 'general' ) ),
			esc_html__( 'Back to the Connection tab', 'notivane-order-alerts' )
		);

		printf(
			'<p class="description">%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_html__( 'Full terms:', 'notivane-order-alerts' ),
			esc_url( 'https://affiegy.com/whats360-plugins/policies/' )
		);

		printf(
			'<p class="description">%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_html__( 'Privacy policy:', 'notivane-order-alerts' ),
			esc_url( 'https://whats360.live/privacy' )
		);
	}
}
