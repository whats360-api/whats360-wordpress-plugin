<?php
/**
 * Message templates, placeholders and rendering.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the default templates for every event in every supported language.
 */
class W360N_Templates {

	/**
	 * Languages the plugin ships templates for.
	 *
	 * @return array Code => label.
	 */
	public static function languages() {
		return array(
			'en' => 'English',
			'ar' => 'العربية',
			'hi' => 'हिन्दी',
		);
	}

	/**
	 * Site level events.
	 *
	 * @return array Key => label.
	 */
	public static function core_events() {
		return array(
			'new_post'    => __( 'New post published', 'notivane-order-alerts' ),
			'new_comment' => __( 'New comment', 'notivane-order-alerts' ),
			'new_user'    => __( 'New user registration', 'notivane-order-alerts' ),
			'generic'     => __( 'Custom message (generic hook)', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Order and payment events, used by every store integration.
	 *
	 * @return array Key => label.
	 */
	public static function store_events() {
		return array(
			'order_placed'     => __( 'Order placed', 'notivane-order-alerts' ),
			'order_processing' => __( 'Order processing', 'notivane-order-alerts' ),
			'order_shipped'    => __( 'Order shipped', 'notivane-order-alerts' ),
			'order_delivered'  => __( 'Order delivered or completed', 'notivane-order-alerts' ),
			'order_cancelled'  => __( 'Order cancelled', 'notivane-order-alerts' ),
			'order_refunded'   => __( 'Order refunded', 'notivane-order-alerts' ),
			'order_failed'     => __( 'Payment failed', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Membership events.
	 *
	 * @return array Key => label.
	 */
	public static function membership_events() {
		return array(
			'membership_created'   => __( 'Membership created', 'notivane-order-alerts' ),
			'membership_cancelled' => __( 'Membership cancelled', 'notivane-order-alerts' ),
			'payment_received'     => __( 'Payment received', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Every event the plugin knows, in one list.
	 *
	 * @return array Key => label.
	 */
	public static function all_events() {
		return array_merge( self::core_events(), self::store_events(), self::membership_events() );
	}

	/**
	 * Default template text for one event, in every language.
	 *
	 * @param string $event Event key.
	 * @return array Language => text.
	 */
	public static function defaults( $event ) {
		$sets = array(
			'new_post'             => array(
				'en' => 'New post on {site_name}: {post_title} {post_url}',
				'ar' => 'مقال جديد على {site_name}: {post_title} {post_url}',
				'hi' => '{site_name} पर नई पोस्ट: {post_title} {post_url}',
			),
			'new_comment'          => array(
				'en' => 'New comment from {comment_author} on {site_name}: {comment_content}',
				'ar' => 'تعليق جديد من {comment_author} على {site_name}: {comment_content}',
				'hi' => '{site_name} पर {comment_author} की नई टिप्पणी: {comment_content}',
			),
			'new_user'             => array(
				'en' => 'New user registered on {site_name}: {user_name} ({user_email})',
				'ar' => 'مستخدم جديد سجّل في {site_name}: {user_name} ({user_email})',
				'hi' => '{site_name} पर नया उपयोगकर्ता: {user_name} ({user_email})',
			),
			'generic'              => array(
				'en' => '{message}',
				'ar' => '{message}',
				'hi' => '{message}',
			),
			'order_placed'         => array(
				'en' => 'Hi {customer_name}, thank you for your order {order_number} at {site_name}. Total: {order_total}.',
				'ar' => 'مرحباً {customer_name}، شكراً لطلبك {order_number} من {site_name}. الإجمالي: {order_total}.',
				'hi' => 'नमस्ते {customer_name}, {site_name} पर आपके ऑर्डर {order_number} के लिए धन्यवाद। कुल: {order_total}।',
			),
			'order_processing'     => array(
				'en' => 'Hi {customer_name}, your order {order_number} is being prepared.',
				'ar' => 'مرحباً {customer_name}، جاري تجهيز طلبك {order_number}.',
				'hi' => 'नमस्ते {customer_name}, आपका ऑर्डर {order_number} तैयार किया जा रहा है।',
			),
			'order_shipped'        => array(
				'en' => 'Hi {customer_name}, your order {order_number} has shipped. Tracking: {tracking_link}',
				'ar' => 'مرحباً {customer_name}، تم شحن طلبك {order_number}. التتبع: {tracking_link}',
				'hi' => 'नमस्ते {customer_name}, आपका ऑर्डर {order_number} भेज दिया गया है। ट्रैकिंग: {tracking_link}',
			),
			'order_delivered'      => array(
				'en' => 'Hi {customer_name}, your order {order_number} is complete. Thank you for shopping with {site_name}.',
				'ar' => 'مرحباً {customer_name}، تم إتمام طلبك {order_number}. شكراً لتسوقك من {site_name}.',
				'hi' => 'नमस्ते {customer_name}, आपका ऑर्डर {order_number} पूरा हो गया। {site_name} से खरीदारी के लिए धन्यवाद।',
			),
			'order_cancelled'      => array(
				'en' => 'Hi {customer_name}, your order {order_number} has been cancelled.',
				'ar' => 'مرحباً {customer_name}، تم إلغاء طلبك {order_number}.',
				'hi' => 'नमस्ते {customer_name}, आपका ऑर्डर {order_number} रद्द कर दिया गया है।',
			),
			'order_refunded'       => array(
				'en' => 'Hi {customer_name}, order {order_number} has been refunded. Amount: {order_total}.',
				'ar' => 'مرحباً {customer_name}، تم استرداد مبلغ الطلب {order_number}. المبلغ: {order_total}.',
				'hi' => 'नमस्ते {customer_name}, ऑर्डर {order_number} का रिफंड हो गया है। राशि: {order_total}।',
			),
			'order_failed'         => array(
				'en' => 'Hi {customer_name}, the payment for order {order_number} did not go through. Please try again.',
				'ar' => 'مرحباً {customer_name}، لم تكتمل عملية الدفع للطلب {order_number}. برجاء المحاولة مرة أخرى.',
				'hi' => 'नमस्ते {customer_name}, ऑर्डर {order_number} का भुगतान नहीं हो सका। कृपया फिर से प्रयास करें।',
			),
			'membership_created'   => array(
				'en' => 'Hi {customer_name}, your membership at {site_name} is active.',
				'ar' => 'مرحباً {customer_name}، عضويتك في {site_name} أصبحت مفعّلة.',
				'hi' => 'नमस्ते {customer_name}, {site_name} पर आपकी सदस्यता सक्रिय है।',
			),
			'membership_cancelled' => array(
				'en' => 'Hi {customer_name}, your membership at {site_name} has been cancelled.',
				'ar' => 'مرحباً {customer_name}، تم إلغاء عضويتك في {site_name}.',
				'hi' => 'नमस्ते {customer_name}, {site_name} पर आपकी सदस्यता रद्द कर दी गई है।',
			),
			'payment_received'     => array(
				'en' => 'Hi {customer_name}, we received your payment of {order_total} at {site_name}.',
				'ar' => 'مرحباً {customer_name}، استلمنا دفعتك بمبلغ {order_total} في {site_name}.',
				'hi' => 'नमस्ते {customer_name}, {site_name} पर आपका भुगतान {order_total} प्राप्त हुआ।',
			),
		);

		if ( isset( $sets[ $event ] ) ) {
			return $sets[ $event ];
		}

		return array(
			'en' => '{message}',
			'ar' => '{message}',
			'hi' => '{message}',
		);
	}

	/**
	 * Placeholders that make sense for one event.
	 *
	 * @param string $event Event key.
	 * @return array Placeholder => description.
	 */
	public static function placeholders( $event ) {
		$common = array(
			'{site_name}' => __( 'Site name', 'notivane-order-alerts' ),
		);

		switch ( $event ) {
			case 'new_post':
				return array_merge(
					$common,
					array(
						'{post_title}' => __( 'Post title', 'notivane-order-alerts' ),
						'{post_url}'   => __( 'Post URL', 'notivane-order-alerts' ),
						'{author_name}' => __( 'Post author', 'notivane-order-alerts' ),
					)
				);
			case 'new_comment':
				return array_merge(
					$common,
					array(
						'{comment_author}'  => __( 'Comment author', 'notivane-order-alerts' ),
						'{comment_content}' => __( 'Comment text', 'notivane-order-alerts' ),
						'{post_title}'      => __( 'Post the comment is on', 'notivane-order-alerts' ),
					)
				);
			case 'new_user':
				return array_merge(
					$common,
					array(
						'{user_name}'  => __( 'User name', 'notivane-order-alerts' ),
						'{user_email}' => __( 'User email', 'notivane-order-alerts' ),
					)
				);
			case 'generic':
				return array(
					'{message}'   => __( 'The message you pass to the hook', 'notivane-order-alerts' ),
					'{site_name}' => __( 'Site name', 'notivane-order-alerts' ),
				);
			default:
				return array_merge(
					$common,
					array(
						'{customer_name}' => __( 'Customer name', 'notivane-order-alerts' ),
						'{order_number}'  => __( 'Order number', 'notivane-order-alerts' ),
						'{order_total}'   => __( 'Order total, with currency', 'notivane-order-alerts' ),
						'{order_status}'  => __( 'Order status', 'notivane-order-alerts' ),
						'{tracking_link}' => __( 'Tracking link, when the store provides one', 'notivane-order-alerts' ),
						'{customer_phone}' => __( 'Customer phone, can be used as the recipient', 'notivane-order-alerts' ),
					)
				);
		}
	}

	/**
	 * Replace placeholders in a template.
	 *
	 * @param string $template Template text.
	 * @param array  $data     Placeholder => value, keys with braces.
	 * @return string
	 */
	public static function render( $template, array $data ) {
		$data['{site_name}'] = isset( $data['{site_name}'] ) ? $data['{site_name}'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$replace = array();
		foreach ( $data as $key => $value ) {
			$replace[ $key ] = is_scalar( $value ) ? (string) $value : '';
		}

		$text = (string) $template;

		/*
		 * A label whose value is empty goes with the value, and it goes before
		 * anything is substituted: "Tracking: {tracking_link}" with no link leaves
		 * nothing behind, and "Total: {order_total}." leaves one period, not two.
		 *
		 * The label is removed only at the start of the text or right after a
		 * sentence mark, so the pattern can never reach into the middle of a
		 * sentence, and it is anchored on the placeholder itself, so a label longer
		 * than the character limit stays where it is instead of being cut in half.
		 */
		foreach ( $replace as $key => $value ) {
			if ( '' !== $value ) {
				continue;
			}

			$text = (string) preg_replace(
				'/(^|[.!?।]\s+)[\p{L}\p{M} ]{2,24}:\s*' . preg_quote( (string) $key, '/' ) . '\s*[.،।!?]?/u',
				'$1',
				$text
			);
		}

		$text = strtr( $text, $replace );

		// Leave no raw placeholder behind when a store does not provide that value.
		$text = (string) preg_replace( '/\{[a-z_]+\}/', '', $text );

		// Punctuation that has lost the value in front of it: " ," becomes ",".
		$text = (string) preg_replace( '/\s+([,،.।!?])/u', '$1', $text );

		// Punctuation repeated because two values went missing: ",," becomes ",".
		$text = (string) preg_replace( '/([,،])\s*\1/u', '$1', $text );

		// Runs of spaces left behind by a removed value.
		$text = (string) preg_replace( '/[ \t]{2,}/u', ' ', $text );

		return trim( $text );
	}

	/**
	 * Sample data for the preview.
	 *
	 * @param string $event Event key.
	 * @return array
	 */
	public static function sample_data( $event ) {
		$data = array(
			'{site_name}'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{customer_name}'  => 'Mohamed',
			'{order_number}'   => '1042',
			'{order_total}'    => 'EGP 750.00',
			'{order_status}'   => 'processing',
			'{tracking_link}'  => home_url( '/track/1042/' ),
			'{customer_phone}' => '201030741766',
			'{post_title}'     => __( 'Example post', 'notivane-order-alerts' ),
			'{post_url}'       => home_url( '/' ),
			'{author_name}'    => 'admin',
			'{comment_author}' => 'Sara',
			'{comment_content}' => __( 'Great article, thanks.', 'notivane-order-alerts' ),
			'{user_name}'      => 'newcustomer',
			'{user_email}'     => 'newcustomer@example.com',
			'{message}'        => __( 'This is the message you passed to the hook.', 'notivane-order-alerts' ),
		);

		return $data;
	}

	/**
	 * The language a message should be written in.
	 *
	 * @return string Language code the plugin has templates for.
	 */
	public static function language() {
		$settings  = W360N_Settings::get();
		$choice    = isset( $settings['language'] ) ? (string) $settings['language'] : 'auto';
		$languages = self::languages();

		if ( 'auto' !== $choice && isset( $languages[ $choice ] ) ) {
			return $choice;
		}

		$locale = strtolower( (string) get_locale() );

		if ( 0 === strpos( $locale, 'ar' ) ) {
			return 'ar';
		}
		if ( 0 === strpos( $locale, 'hi' ) ) {
			return 'hi';
		}

		return 'en';
	}
}
