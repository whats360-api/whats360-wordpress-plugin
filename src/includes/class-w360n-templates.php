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
		$languages = array(
			'en' => 'English',
			'ar' => 'العربية',
			'hi' => 'हिन्दी',
		);

		/*
		 * Only the languages the plugin ships templates for are offered, and each
		 * one has a full set in defaults() below. A language
		 * the user already saved a template for stays on screen, and a site can
		 * add its own through the filter below.
		 */
		// Read the stored option directly: Settings::get() resolves its own
		// defaults through this list, and asking it here would loop.
		$stored = get_option( 'w360n_settings', array() );

		if ( ! empty( $stored['events'] ) && is_array( $stored['events'] ) ) {
			foreach ( $stored['events'] as $row ) {
				if ( empty( $row['templates'] ) || ! is_array( $row['templates'] ) ) {
					continue;
				}

				foreach ( $row['templates'] as $code => $text ) {
					if ( ! isset( $languages[ $code ] ) && '' !== trim( (string) $text ) ) {
						$languages[ $code ] = strtoupper( (string) $code );
					}
				}
			}
		}

		return apply_filters( 'w360n_template_languages', $languages );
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
	 * One short line that says when a message goes out.
	 *
	 * @param string $event Event key.
	 * @return string
	 */
	public static function event_when( $event ) {
		$when = array(
			'new_post'             => __( 'When a post is published on the site.', 'notivane-order-alerts' ),
			'new_comment'          => __( 'When a comment arrives on a post.', 'notivane-order-alerts' ),
			'new_user'             => __( 'When someone registers on the site.', 'notivane-order-alerts' ),
			'generic'              => __( 'When your own code calls the generic hook with a message.', 'notivane-order-alerts' ),
			'order_placed'         => __( 'When an order is created in the store.', 'notivane-order-alerts' ),
			'order_processing'     => __( 'When an order moves to processing.', 'notivane-order-alerts' ),
			'order_shipped'        => __( 'When an order moves to the shipped status you chose in the integration tab.', 'notivane-order-alerts' ),
			'order_delivered'      => __( 'When an order is marked delivered or completed.', 'notivane-order-alerts' ),
			'order_cancelled'      => __( 'When an order is cancelled.', 'notivane-order-alerts' ),
			'order_refunded'       => __( 'When an order is refunded, in full or in part.', 'notivane-order-alerts' ),
			'order_failed'         => __( 'When a payment for an order fails.', 'notivane-order-alerts' ),
			'membership_created'   => __( 'When a membership is created.', 'notivane-order-alerts' ),
			'membership_cancelled' => __( 'When a membership is cancelled.', 'notivane-order-alerts' ),
			'payment_received'     => __( 'When a payment is received.', 'notivane-order-alerts' ),
		);

		return isset( $when[ $event ] ) ? $when[ $event ] : '';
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
			'new_post' => array(
				'en' => "Hello, there is a new post on {site_name}: {post_title}.\nYou can read it here: {post_url}",
				'ar' => "مرحبًا، صدر مقال جديد على {site_name}: {post_title}.\nيمكنك قراءته من هنا: {post_url}",
				'hi' => "नमस्ते, {site_name} पर नई पोस्ट आई है: {post_title}।\nइसे यहाँ पढ़ें: {post_url}",
			),
			'new_comment' => array(
				'en' => "Hello, a new comment from {comment_author} arrived on {site_name}.\n{comment_content}",
				'ar' => "مرحبًا، وصل تعليق جديد من {comment_author} على {site_name}.\n{comment_content}",
				'hi' => "नमस्ते, {site_name} पर {comment_author} का नया कमेंट आया है।\n{comment_content}",
			),
			'new_user' => array(
				'en' => "Hello, a new member joined {site_name}: {user_name} ({user_email}).",
				'ar' => "مرحبًا، انضم عضو جديد إلى {site_name}: {user_name} ({user_email}).",
				'hi' => "नमस्ते, {site_name} पर एक नया सदस्य जुड़ा है: {user_name} ({user_email})।",
			),
			'generic' => array(
				'en' => "{message}",
				'ar' => "{message}",
				'hi' => "{message}",
			),
			'order_placed' => array(
				'en' => "Hello {customer_name}, your order {order_number} has been received successfully.\nThe total amount is {order_total}.\nWe are now preparing your order and will notify you as soon as it ships. Thank you for shopping with us!",
				'ar' => "مرحبًا {customer_name}، تم استلام طلبك رقم {order_number} بنجاح.\nقيمة الطلب {order_total}.\nبدأنا تجهيز طلبك وسنرسل إليك تحديثًا فور شحنه. شكرًا لثقتك بنا!",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर {order_number} सफलतापूर्वक प्राप्त हो गया है।\nऑर्डर की कुल राशि {order_total} है।\nहमने आपका ऑर्डर तैयार करना शुरू कर दिया है और शिप होते ही आपको सूचित करेंगे। हमारे साथ खरीदारी के लिए धन्यवाद!",
			),
			'order_processing' => array(
				'en' => "Hello {customer_name}, your order {order_number} is confirmed and we have started preparing it.\nWe will send you an update as soon as it ships, and you can reply to this message at any time.",
				'ar' => "مرحبًا {customer_name}، تم تأكيد طلبك رقم {order_number} وبدأنا تجهيزه الآن.\nسنرسل إليك تحديثًا فور شحنه، ويمكنك الرد على هذه الرسالة في أي وقت.",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर {order_number} पक्का हो गया है और हमने उसे तैयार करना शुरू कर दिया है।\nशिप होते ही हम आपको सूचित करेंगे, और आप कभी भी इस संदेश का जवाब दे सकते हैं।",
			),
			'order_shipped' => array(
				'en' => "Hello {customer_name}, we are glad to let you know that your order {order_number} has shipped and is on its way to you.\nYou can follow your shipment here: {tracking_link}\nThank you for shopping with us!",
				'ar' => "مرحبًا {customer_name}، يسعدنا إبلاغك بأن طلبك رقم {order_number} تم شحنه بنجاح وأصبح في طريقه إليك.\nيمكنك متابعة شحنتك من خلال الرابط التالي: {tracking_link}\nشكرًا لثقتك بنا!",
				'hi' => "नमस्ते {customer_name}, हमें यह बताते हुए खुशी है कि आपका ऑर्डर {order_number} शिप हो गया है और आपकी ओर बढ़ रहा है।\nअपनी शिपमेंट यहाँ ट्रैक करें: {tracking_link}\nहमारे साथ खरीदारी के लिए धन्यवाद!",
			),
			'order_delivered' => array(
				'en' => "Hello {customer_name}, your order {order_number} has been delivered successfully.\nWe hope you love what you ordered, and we would be glad to serve you again any time!",
				'ar' => "مرحبًا {customer_name}، تم تسليم طلبك رقم {order_number} بنجاح.\nنتمنى أن تنال مشترياتك إعجابك، ونسعد دائمًا بخدمتك مرة أخرى!",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर {order_number} सफलतापूर्वक डिलीवर हो गया है।\nहमें उम्मीद है कि आपको आपकी खरीद पसंद आएगी, और हम आपकी सेवा के लिए हमेशा तैयार हैं!",
			),
			'order_cancelled' => array(
				'en' => "Hello {customer_name}, your order {order_number} has been cancelled.\nIf you have paid anything, the amount goes back to the same payment method, and if you need any help just reply to this message.",
				'ar' => "مرحبًا {customer_name}، تم إلغاء طلبك رقم {order_number}.\nإذا كنت قد دفعت أي مبلغ فسيتم استرداده إلى وسيلة الدفع نفسها، وإذا احتجت أي مساعدة رد على هذه الرسالة.",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर {order_number} रद्द कर दिया गया है।\nअगर आपने कोई भुगतान किया है तो वह उसी भुगतान माध्यम में लौटा दिया जाएगा, और कोई मदद चाहिए तो इस संदेश का जवाब दें।",
			),
			'order_refunded' => array(
				'en' => "Hello {customer_name}, the refund for your order {order_number} has been processed.\nThe amount is {order_total}, returned to the payment method you used.\nIt may take a few days to appear in your account, and if you need any help just reply to this message.",
				'ar' => "مرحبًا {customer_name}، تم استرداد مبلغ طلبك رقم {order_number} بنجاح.\nالمبلغ المسترد {order_total} ويعود إلى وسيلة الدفع التي استخدمتها.\nقد يستغرق ظهوره في حسابك بضعة أيام، وإذا احتجت أي مساعدة رد على هذه الرسالة.",
				'hi' => "नमस्ते {customer_name}, आपके ऑर्डर {order_number} का रिफंड हो गया है।\nराशि {order_total} है और यह उसी भुगतान माध्यम में लौटाई गई है।\nबैंक में दिखने में कुछ दिन लग सकते हैं, और कोई मदद चाहिए तो इस संदेश का जवाब दें।",
			),
			'order_failed' => array(
				'en' => "Hello {customer_name}, the payment for your order {order_number} did not go through, and nothing has been charged.\nYou can try again from the store, and if it keeps failing just reply to this message and we will help.",
				'ar' => "مرحبًا {customer_name}، لم تكتمل عملية الدفع لطلبك رقم {order_number}، ولم يتم خصم أي مبلغ.\nيمكنك المحاولة مرة أخرى من المتجر، وإذا تكررت المشكلة رد على هذه الرسالة وسنساعدك.",
				'hi' => "नमस्ते {customer_name}, आपके ऑर्डर {order_number} का भुगतान पूरा नहीं हो सका और कोई राशि नहीं कटी।\nआप स्टोर से दोबारा कोशिश कर सकते हैं, और समस्या बनी रहे तो इस संदेश का जवाब दें, हम मदद करेंगे।",
			),
			'membership_created' => array(
				'en' => "Hello {customer_name}, your membership at {site_name} is now active.\nWe are glad to have you with us, and if you need any help just reply to this message.",
				'ar' => "مرحبًا {customer_name}، تم تفعيل عضويتك في {site_name} بنجاح.\nيسعدنا انضمامك إلينا، وإذا احتجت أي مساعدة رد على هذه الرسالة.",
				'hi' => "नमस्ते {customer_name}, {site_name} पर आपकी सदस्यता सक्रिय हो गई है।\nहमें आपका साथ पाकर खुशी है, और कोई मदद चाहिए तो इस संदेश का जवाब दें।",
			),
			'membership_cancelled' => array(
				'en' => "Hello {customer_name}, your membership at {site_name} has been cancelled.\nThank you for the time you spent with us, and you are welcome back any time.",
				'ar' => "مرحبًا {customer_name}، تم إلغاء عضويتك في {site_name}.\nشكرًا لك على وقتك معنا، والباب مفتوح لك للعودة في أي وقت.",
				'hi' => "नमस्ते {customer_name}, {site_name} पर आपकी सदस्यता रद्द कर दी गई है।\nहमारे साथ बिताए समय के लिए धन्यवाद, आप कभी भी वापस आ सकते हैं।",
			),
			'payment_received' => array(
				'en' => "Hello {customer_name}, we have received your payment.\nThe amount received is {order_total}.\nThank you for shopping with us!",
				'ar' => "مرحبًا {customer_name}، استلمنا دفعتك بنجاح.\nالمبلغ المستلم {order_total}.\nشكرًا لثقتك بنا!",
				'hi' => "नमस्ते {customer_name}, हमें आपका भुगतान मिल गया है।\nप्राप्त राशि {order_total} है।\nहमारे साथ खरीदारी के लिए धन्यवाद!",
			),
			'order_placed_noref' => array(
				'en' => "Hello {customer_name}, your order has been received successfully.\nThe total amount is {order_total}.\nWe are now preparing your order and will notify you as soon as it ships. Thank you for shopping with us!",
				'ar' => "مرحبًا {customer_name}، تم استلام طلبك بنجاح.\nقيمة الطلب {order_total}.\nبدأنا تجهيز طلبك وسنرسل إليك تحديثًا فور شحنه. شكرًا لثقتك بنا!",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर सफलतापूर्वक प्राप्त हो गया है।\nऑर्डर की कुल राशि {order_total} है।\nहमने आपका ऑर्डर तैयार करना शुरू कर दिया है और शिप होते ही आपको सूचित करेंगे। हमारे साथ खरीदारी के लिए धन्यवाद!",
			),
			'order_processing_noref' => array(
				'en' => "Hello {customer_name}, your order is confirmed and we have started preparing it.\nWe will send you an update as soon as it ships, and you can reply to this message at any time.",
				'ar' => "مرحبًا {customer_name}، تم تأكيد طلبك وبدأنا تجهيزه الآن.\nسنرسل إليك تحديثًا فور شحنه، ويمكنك الرد على هذه الرسالة في أي وقت.",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर पक्का हो गया है और हमने उसे तैयार करना शुरू कर दिया है।\nशिप होते ही हम आपको सूचित करेंगे, और आप कभी भी इस संदेश का जवाब दे सकते हैं।",
			),
			'order_shipped_noref' => array(
				'en' => "Hello {customer_name}, we are glad to let you know that your order has shipped and is on its way to you.\nYou can follow your shipment here: {tracking_link}\nThank you for shopping with us!",
				'ar' => "مرحبًا {customer_name}، يسعدنا إبلاغك بأن طلبك تم شحنه بنجاح وأصبح في طريقه إليك.\nيمكنك متابعة شحنتك من خلال الرابط التالي: {tracking_link}\nشكرًا لثقتك بنا!",
				'hi' => "नमस्ते {customer_name}, हमें यह बताते हुए खुशी है कि आपका ऑर्डर शिप हो गया है और आपकी ओर बढ़ रहा है।\nअपनी शिपमेंट यहाँ ट्रैक करें: {tracking_link}\nहमारे साथ खरीदारी के लिए धन्यवाद!",
			),
			'order_delivered_noref' => array(
				'en' => "Hello {customer_name}, your order has been delivered successfully.\nWe hope you love what you ordered, and we would be glad to serve you again any time!",
				'ar' => "مرحبًا {customer_name}، تم تسليم طلبك بنجاح.\nنتمنى أن تنال مشترياتك إعجابك، ونسعد دائمًا بخدمتك مرة أخرى!",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर सफलतापूर्वक डिलीवर हो गया है।\nहमें उम्मीद है कि आपको आपकी खरीद पसंद आएगी, और हम आपकी सेवा के लिए हमेशा तैयार हैं!",
			),
			'order_cancelled_noref' => array(
				'en' => "Hello {customer_name}, your order has been cancelled.\nIf you have paid anything, the amount goes back to the same payment method, and if you need any help just reply to this message.",
				'ar' => "مرحبًا {customer_name}، تم إلغاء طلبك.\nإذا كنت قد دفعت أي مبلغ فسيتم استرداده إلى وسيلة الدفع نفسها، وإذا احتجت أي مساعدة رد على هذه الرسالة.",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर रद्द कर दिया गया है।\nअगर आपने कोई भुगतान किया है तो वह उसी भुगतान माध्यम में लौटा दिया जाएगा, और कोई मदद चाहिए तो इस संदेश का जवाब दें।",
			),
			'order_refunded_noref' => array(
				'en' => "Hello {customer_name}, the refund for your order has been processed.\nThe amount is {order_total}, returned to the payment method you used.\nIt may take a few days to appear in your account, and if you need any help just reply to this message.",
				'ar' => "مرحبًا {customer_name}، تم استرداد مبلغ طلبك بنجاح.\nالمبلغ المسترد {order_total} ويعود إلى وسيلة الدفع التي استخدمتها.\nقد يستغرق ظهوره في حسابك بضعة أيام، وإذا احتجت أي مساعدة رد على هذه الرسالة.",
				'hi' => "नमस्ते {customer_name}, आपके ऑर्डर का रिफंड हो गया है।\nराशि {order_total} है और यह उसी भुगतान माध्यम में लौटाई गई है।\nबैंक में दिखने में कुछ दिन लग सकते हैं, और कोई मदद चाहिए तो इस संदेश का जवाब दें।",
			),
			'order_failed_noref' => array(
				'en' => "Hello {customer_name}, the payment did not go through, and nothing has been charged.\nYou can try again from the store, and if it keeps failing just reply to this message and we will help.",
				'ar' => "مرحبًا {customer_name}، لم تكتمل عملية الدفع، ولم يتم خصم أي مبلغ.\nيمكنك المحاولة مرة أخرى من المتجر، وإذا تكررت المشكلة رد على هذه الرسالة وسنساعدك.",
				'hi' => "नमस्ते {customer_name}, भुगतान पूरा नहीं हो सका और कोई राशि नहीं कटी।\nआप स्टोर से दोबारा कोशिश कर सकते हैं, और समस्या बनी रहे तो इस संदेश का जवाब दें, हम मदद करेंगे।",
			),
			'payment_confirmed' => array(
				'en' => "Hello {customer_name}, your payment has been confirmed.\nThe amount paid is {order_total}.\nThank you for shopping with us, and we will send you an update as soon as your order ships!",
				'ar' => "مرحبًا {customer_name}، تم تأكيد دفعتك بنجاح.\nالمبلغ المدفوع {order_total}.\nشكرًا لثقتك بنا، وسنرسل إليك تحديثًا فور شحن طلبك!",
				'hi' => "नमस्ते {customer_name}, आपका भुगतान सफलतापूर्वक पुष्ट हो गया है।\nभुगतान की राशि {order_total} है।\nहमारे साथ खरीदारी के लिए धन्यवाद, और शिप होते ही हम आपको सूचित करेंगे!",
			),
		);

		// Used when an order event arrives without an order number (a Stripe payment, a SureCart purchase): the same message without the number, so nothing reads "your order ,".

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
	 * Why a finished message must not be sent, or an empty string when it can go.
	 *
	 * A template can look fine and still leave nothing to say: a body that is
	 * only variables, a value that was never filled, or text made of spaces.
	 * The service answers such a request with success, so the check has to
	 * happen here, before anything leaves the site.
	 *
	 * @param string $text     The message after the variables were filled.
	 * @param string $template The template it came from, when it is known. A
	 *                         message made only of a stand-in word, with no words
	 *                         of its own around it, has nothing to say.
	 * @return string 'empty', 'unresolved', 'no_words' or 'fallback', or '' when
	 *                it is fine.
	 */
	public static function problem( $text, $template = '' ) {
		$text = (string) $text;

		/*
		 * A campaign message may carry the service's own per-recipient fields.
		 * The service fills {{name}} and {{phone}} for each recipient, so they are
		 * a value that is coming, not a variable that was left empty.
		 */
		$text = (string) preg_replace( '/\{\{\s*(?:name|phone)\s*\}\}/i', 'x', $text );

		/*
		 * A template made of variables only has nothing to say once they are
		 * filled: "{customer_name}" arrives as the empty-name word, and
		 * "{order_total}" arrives as an amount on its own. problem() sees only the
		 * finished text, where the fallback and the money format make both look
		 * like a message, so the template itself is judged first.
		 */
		/*
		 * only_variables() is true for any template with no words of its own, so a
		 * template of dots ("...") would be reported as "variables only" while it
		 * holds no variable at all. The placeholder is checked first, so each of
		 * the two problems gets its own message: a template with a variable and no
		 * words is only_variables, and a template with neither is no_words.
		 */
		if ( '' !== trim( (string) $template ) && preg_match( '/\{\{?[A-Za-z0-9_]+\}?\}/', $template ) && self::only_variables( $template ) ) {
			return 'only_variables';
		}

		if ( '' === trim( $text ) ) {
			return 'empty';
		}

		if ( preg_match( '/\{[A-Za-z0-9_]+\}/', $text ) ) {
			return 'unresolved';
		}

		/*
		 * Letters or digits in any script, or a symbol: an emoji says something on
		 * its own, while a body of dots, dashes or spaces says nothing.
		 */
		if ( ! preg_match( '/[\p{L}\p{N}\p{So}]/u', $text ) ) {
			return 'no_words';
		}

		return '';
	}

	/**
	 * Whether a template is made of variables only.
	 *
	 * "{customer_name}" on its own fills to the empty-name word and
	 * "{order_total}" on its own fills to a bare amount; neither is a message.
	 * The placeholders are taken out and what is left is judged: no letter, no
	 * digit and no symbol means the merchant wrote no words of their own.
	 *
	 * @param string $template Template as it was written.
	 * @return bool
	 */
	public static function only_variables( $template ) {
		$template = (string) $template;

		/*
		 * The generic hook carries the whole message in {message}: the words are
		 * written where the hook is called, not in the template, so a template of
		 * "{message}" does say something and is not judged here.
		 */
		$left = (string) preg_replace( '/\{\{?\s*message\s*\}?\}/i', ' x ', $template );
		$left = (string) preg_replace( '/\{\{?[A-Za-z0-9_]+\}?\}/', ' ', $left );

		return ! preg_match( '/[\p{L}\p{N}\p{So}]/u', $left );
	}

	/**
	 * Replace placeholders in a template.
	 *
	 * @param string $template Template text.
	 * @param array  $data     Placeholder => value, keys with braces.
	 * @param string $language Language for the empty-name fallback; empty uses the site language.
	 * @return string
	 */
	public static function render( $template, array $data, $language = '' ) {
		// A variable may be written as {token} or {{token}}: both mean the same.
		$template = (string) preg_replace( '/\{\{([A-Za-z0-9_]+)\}\}/', '{$1}', (string) $template );

		$data['{site_name}'] = isset( $data['{site_name}'] ) ? $data['{site_name}'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$replace = array();
		foreach ( $data as $key => $value ) {
			$replace[ $key ] = is_scalar( $value ) ? (string) $value : '';
		}

		/*
		 * A money value is already written by W360N_Templates::money() where the
		 * store's own value and its currency were still at hand, so it is
		 * printed as it is. Re-formatting it here would cast it to a number and
		 * lose the decimals the store wrote.
		 */


		$text = (string) $template;

		// An empty customer name reads "Hi there", never "Hi ,".
		if ( array_key_exists( '{customer_name}', $replace ) && '' === trim( $replace['{customer_name}'] ) ) {
			$replace['{customer_name}'] = self::name_fallback( $language );
		}

		/*
		 * In a template of several lines, a line that holds a value which is
		 * empty goes whole: "Track it here: {tracking_link}" with no link leaves
		 * no dangling label. A one-line template is left to the label rule
		 * below, so a message never vanishes altogether.
		 */
		$lines = preg_split( '/\R/u', $text );

		if ( is_array( $lines ) && count( $lines ) > 1 ) {
			$kept = array();

			foreach ( $lines as $index => $line ) {
				$drop = false;

				// The first line is the greeting and is never dropped.
				if ( 0 !== $index && preg_match_all( '/\{[a-z_]+\}/', $line, $found ) ) {
					foreach ( $found[0] as $holder ) {
						if ( array_key_exists( $holder, $replace ) && '' === trim( $replace[ $holder ] ) ) {
							$drop = true;
							break;
						}
					}
				}

				if ( ! $drop ) {
					$kept[] = $line;
				}
			}

			if ( ! empty( $kept ) ) {
				$text = implode( "\n", $kept );
			}
		}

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

		/*
		 * A value can itself carry a placeholder: the generic hook passes
		 * {message}, and the text of that message may use another key from the
		 * same data array, as the documented example does ("Order {order_number}
		 * is ready." with data {order_number} => 1042). strtr() does not look at
		 * the text it has just written, so one more pass is made for each of
		 * those, at most three, and a value that contains its own placeholder
		 * cannot loop.
		 */
		for ( $pass = 0; $pass < 3; $pass++ ) {
			$swapped = strtr( $text, $replace );

			if ( $swapped === $text ) {
				break;
			}

			$text = $swapped;
		}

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
	 * Whether a code is an ISO 4217 currency code.
	 *
	 * The list is the active ISO 4217 table. It is here because the shape of a
	 * code is not proof of one: "SRA" is three capital letters and is not a
	 * currency, and an amount written with it would tell the customer the wrong
	 * thing. A code that is not on this list is refused and named in the Log,
	 * never guessed at.
	 *
	 * @param string $code Code, already trimmed and upper-cased.
	 * @return bool
	 */
	private static function is_iso( $code ) {
		static $codes = null;

		if ( null === $codes ) {
			$codes = array_flip(
				explode(
					' ',
					'AED AFN ALL AMD ANG AOA ARS AUD AWG AZN BAM BBD BDT BGN BHD BIF BMD BND BOB BOV BRL BSD BTN BWP BYN BZD '
					. 'CAD CDF CHE CHF CHW CLF CLP CNY COP COU CRC CUC CUP CVE CZK DJF DKK DOP DZD EGP ERN ETB EUR FJD FKP GBP '
					. 'GEL GHS GIP GMD GNF GTQ GYD HKD HNL HTG HUF IDR ILS INR IQD IRR ISK JMD JOD JPY KES KGS KHR KMF KPW KRW '
					. 'KWD KYD KZT LAK LBP LKR LRD LSL LYD MAD MDL MGA MKD MMK MNT MOP MRU MUR MVR MWK MXN MXV MYR MZN NAD NGN '
					. 'NIO NOK NPR NZD OMR PAB PEN PGK PHP PKR PLN PYG QAR RON RSD RUB RWF SAR SBD SCR SDG SEK SGD SHP SLE SLL SOS '
					. 'SRD SSP STN SVC SYP SZL THB TJS TMT TND TOP TRY TTD TWD TZS UAH UGX USD USN UYI UYU UYW UZS VED VES VND '
					. 'VUV WST XAD XAF XAG XAU XBA XBB XBC XBD XCD XCG XDR XOF XPD XPF XPT XSU XTS XUA XXX YER ZAR ZMW ZWG ZWL'
				)
			);
		}

		return isset( $codes[ (string) $code ] );
	}

	/**
	 * The currency code a value may be written with, or an empty string.
	 *
	 * @param string $currency Code as the store sent it.
	 * @return string The code when it is an ISO 4217 one, '' otherwise.
	 */
	private static function iso_code( $currency ) {
		$code = strtoupper( trim( (string) $currency ) );

		return self::is_iso( $code ) ? $code : '';
	}

	/**
	 * How many decimals a currency is written with.
	 *
	 * Two is the rule; the currencies written with none or with three are named
	 * here, so a yen amount is never shown as 1,250.00 JPY.
	 *
	 * @param string $code Three-letter currency code.
	 * @return int
	 */
	public static function currency_decimals( $code ) {
		$code = strtoupper( trim( (string) $code ) );

		$none  = array( 'BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );
		$three = array( 'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND' );

		if ( in_array( $code, $none, true ) ) {
			return 0;
		}

		if ( in_array( $code, $three, true ) ) {
			return 3;
		}

		return 2;
	}

	/**
	 * The one place a money value becomes the text of a message.
	 *
	 * The value is turned into a number once, and the decimals it is written
	 * with come from the currency it was sent with, so "12" and 12 read the
	 * same. There is no way to pass another count: the currency is the only
	 * source of decimals, so a shop setting can never change what a message
	 * says. Thousands separators are added here and the code goes behind the
	 * number.
	 *
	 * @param mixed  $raw      Value as the store sent it.
	 * @param string $currency Three-letter currency code from the same store.
	 * @param string $units    major, or minor when the store sends the smallest unit.
	 * @return string
	 * @throws \InvalidArgumentException When units is neither major nor minor.
	 */
	public static function money( $raw, $currency, $units ) {
		if ( 'major' !== $units && 'minor' !== $units ) {
			throw new \InvalidArgumentException( 'money() needs units: major or minor' );
		}

		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$text = trim( (string) $raw );

		if ( '' === $text ) {
			return '';
		}

		$code = self::iso_code( $currency );

		if ( '' === $code ) {
			/*
			 * An amount is never converted without a currency it can be read in: a
			 * bare number in a message is read as whatever the customer expects, and
			 * a code that is not ISO 4217 is not a currency at all. Nothing is
			 * divided and no code is invented, so the value goes out exactly as the
			 * store sent it, with the code it sent beside it when it sent one, and
			 * the Log gets one line naming that code.
			 */
			return self::unreadable_currency( $currency, $text );
		}

		/*
		 * The decimals come from the currency, never from the text and never
		 * from a shop setting: "12" and 12 are the same amount and are written
		 * the same way, in the currency the order was placed in. They are also
		 * what decides how a dot or a comma in the value is read.
		 */
		$decimals = self::currency_decimals( $code );

		/*
		 * A PHP number is not text: it carries no separator, so there is nothing
		 * in it that could be read two ways. It is written straight away, which is
		 * what keeps a float total in a three-decimal currency from being refused
		 * for looking like "1.25".
		 */
		if ( is_int( $raw ) || is_float( $raw ) ) {
			$amount = (float) $raw;

			if ( 'minor' === $units ) {
				$amount = $amount / pow( 10, $decimals );
			}

			return number_format( $amount, $decimals, '.', ',' ) . ' ' . $code;
		}

		/*
		 * number_text() is the one reader: it answers with the plain number, with
		 * null for a value that is not a number at all, and with false for a number
		 * whose separators cannot be read, naming that one in the Log itself.
		 */
		$normalized = self::number_text( $text, $decimals, $code );

		if ( false === $normalized ) {
			/*
			 * Nothing is divided and nothing is guessed: the value goes out as the
			 * store sent it with its currency beside it.
			 */
			return $text . ' ' . $code;
		}

		if ( null === $normalized ) {
			// Not a number at all: a word, a symbol, a display string. As it came.
			return $text;
		}

		$amount = (float) $normalized;

		if ( 'minor' === $units ) {
			$amount = $amount / pow( 10, $decimals );
		}

		return number_format( $amount, $decimals, '.', ',' ) . ' ' . $code;
	}

	/**
	 * Write one log line for a currency the formatter could not use.
	 *
	 * The amount itself is never dropped: it goes into the message exactly as
	 * the store sent it, and this line is the only trace of the problem. The
	 * same code is written once per request, not once per occurrence: a message
	 * that prints the total twice, or a campaign that sends the same store's
	 * message to five numbers, would otherwise fill the Log with one sentence
	 * repeated.
	 *
	 * @param string $code  Code as the store sent it, or '' when it sent none.
	 * @param string $value Amount as it arrived.
	 * @return void
	 */
	private static function note_currency( $code, $value ) {
		static $noted = array();

		$key = strtolower( (string) $code );

		if ( isset( $noted[ $key ] ) ) {
			return;
		}

		$noted[ $key ] = true;

		if ( ! class_exists( 'W360N_Events' ) || ! method_exists( 'W360N_Events', 'log_skipped' ) ) {
			return;
		}

		W360N_Events::log_skipped(
			'money',
			'format',
			(string) $value,
			'',
			'' === (string) $code
				? __( 'The amount arrived with no currency code. It was written into the message exactly as it arrived, unformatted and undivided: a number without a currency is read as whatever the customer expects. Check the currency setting of that store.', 'notivane-order-alerts' )
				: sprintf(
					/* translators: %s: currency code the store sent. */
					__( 'The currency code "%s" is not an ISO 4217 currency code. The amount was written into the message exactly as it arrived, followed by that code: a code that is not a currency cannot be formatted or read safely. Check the currency setting of that store.', 'notivane-order-alerts' ),
					(string) $code
				)
		);
	}

	/**
	 * What an amount becomes when its currency cannot be used.
	 *
	 * Nothing is divided, no decimals are invented and no code is made up: the
	 * value goes out exactly as the store sent it, with the code the store sent
	 * beside it when it sent one, and the Log gets one line so the store's
	 * currency setting can be fixed. A bare number with no code at all stays
	 * bare, which is the one case the readme promises and the Log explains.
	 *
	 * @param string $currency Code as the store sent it.
	 * @param string $text     Value as the store sent it.
	 * @return string
	 */
	private static function unreadable_currency( $currency, $text ) {
		$sent = trim( (string) $currency );

		self::note_currency( $sent, $text );

		return '' === $sent ? $text : $text . ' ' . $sent;
	}

	/**
	 * A money value read as one plain number.
	 *
	 * Three answers, and the difference between the last two is the difference
	 * between a value that is not a number and a value that is a number the
	 * plugin refuses to guess at:
	 *
	 *   a string  the value as one plain number ("1250", "1250.00")
	 *   null      not a number at all: a word, a symbol, a display string such
	 *             as "$25.00" or "25,00 EUR". Written as it came, no log line.
	 *   false     a number whose separators cannot be read. Written as it came,
	 *             with exactly one line in the Log.
	 *
	 * The separator itself carries the meaning. A comma always groups. A dot is
	 * the decimal point unless exactly three digits follow it and they form a
	 * proper thousands group:
	 *
	 *   "1,250.00"  both a comma and a dot    -> the last one is the decimal
	 *                                            point, the other groups: 1250.00
	 *   "1.250,00"  the same, the other way   -> 1250.00
	 *   "1,250"     a comma only              -> grouping: 1250
	 *   "12,5"      a comma and two digits    -> not a group: false, one line
	 *   "12.50"     a dot, in a currency
	 *               written with two decimals -> the decimal point: 12.50
	 *   "1.250"     a dot, in a currency
	 *               written with two decimals -> a group of three: 1250
	 *   "12.50"     a dot, in a currency
	 *               written with three        -> the decimal point: 12.500
	 *   "1.25"      two digits after the dot,
	 *               whatever the currency    -> the decimal point: 1.25
	 *   "5000.00"   two digits, a currency
	 *               written with none        -> the decimal point: 5000.00
	 *   "1.250.000" a currency written with
	 *               three decimals             -> the last dot is the decimal
	 *                                            point: 1250.000
	 *   "1.250.000" a currency written with
	 *               two decimals              -> grouping: 1250000
	 *
	 * This is the one reader every path asks, and the one place a value whose
	 * separators cannot be read is named in the Log. money(), money_display()
	 * and money_from_value() all inherit that behaviour instead of each deciding
	 * for itself, so the same input is never converted in one path and refused in
	 * another. The line is written once per request for a repeated value: a shop
	 * sending one message to five numbers does not fill the Log with it.
	 *
	 * @param string $text     Value as the store sent it.
	 * @param int    $decimals Decimals the currency is written with.
	 * @param string $code     Currency code, named in the Log line.
	 * @return string|null|false Plain number; null when the text is not a number;
	 *                           false when it is a number that cannot be read.
	 */
	private static function number_text( $text, $decimals, $code = '' ) {
		$text = trim( (string) $text );

		if ( ! preg_match( '/^-?\d+(?:[.,]\d+)*$/', $text ) ) {
			return null;
		}

		$negative = ( '-' === substr( $text, 0, 1 ) );
		$digits   = $negative ? substr( $text, 1 ) : $text;
		$sign     = $negative ? '-' : '';

		$has_dot   = ( false !== strpos( $digits, '.' ) );
		$has_comma = ( false !== strpos( $digits, ',' ) );

		$plain = null;

		if ( $has_dot && $has_comma ) {
			$grouped = self::grouped_number( $digits );

			if ( null !== $grouped ) {
				$plain = $grouped;
			}
		} elseif ( $has_comma ) {
			/*
			 * A comma groups thousands and is never a decimal point. A proper group
			 * of three is a formatted number; anything else cannot be read without
			 * guessing, because reading "12,5" as 125 changes the amount silently.
			 */
			if ( preg_match( '/^\d{1,3}(?:,\d{3})+$/', $digits ) ) {
				$plain = str_replace( ',', '', $digits );
			}
		} elseif ( $has_dot ) {
			/*
			 * A dot is a decimal point unless it can be nothing else. Only a group
			 * of exactly three digits can be a thousands separator, so one, two,
			 * four or five digits after the dot have one reading and are decimals:
			 * 1.25 KWD is one and a quarter, 5000.00 JPY is five thousand, 250.5 EGP
			 * is 250.50. Refusing those refused values that were never in doubt.
			 *
			 * The order is: the currency's own decimals first, then a three-digit
			 * group, then everything else as a decimal point.
			 */
			$last  = strrpos( $digits, '.' );
			$after = (int) strlen( substr( $digits, $last + 1 ) );

			if ( $after === (int) $decimals ) {
				/*
				 * The last dot is the decimal point and every dot before it groups,
				 * so 1.250.000 in a three-decimal currency is 1250.000, and 1.250,00
				 * with a comma decimal reads the same way round.
				 */
				$plain = str_replace( '.', '', substr( $digits, 0, $last ) ) . '.' . substr( $digits, $last + 1 );
			} elseif ( 3 === $after ) {
				/*
				 * Three digits is the one count that can be a thousands group, so it
				 * is the one count that can be ambiguous: 1.250 USD is 1,250 in the
				 * smallest unit, and a value of three digits that does not form a
				 * proper group is refused rather than guessed at.
				 */
				if ( preg_match( '/^\d{1,3}(?:\.\d{3})+$/', $digits ) ) {
					$plain = str_replace( '.', '', $digits );
				}
			} elseif ( substr_count( $digits, '.' ) > 1 ) {
				/*
				 * More than one dot, and neither reading above applies, so the value
				 * cannot be read: 1.2.5 is not a number in any currency. It used to
				 * lose every dot but the last and go out as 12.50, a wrong amount with
				 * nothing in the Log. A proper thousands group was settled above.
				 */
				$plain = false;
			} else {
				// One, two, four or five digits: a decimal point, and nothing else.
				$plain = str_replace( '.', '', substr( $digits, 0, $last ) ) . '.' . substr( $digits, $last + 1 );
			}
		} else {
			$plain = $digits;
		}

		if ( null !== $plain && false !== $plain ) {
			return $sign . $plain;
		}

		/*
		 * The one line for a number whose separators cannot be read. The static map
		 * is what keeps it to one line per value per request.
		 */
		static $noted = array();

		$key = (string) $code . '|' . $text;

		if ( ! isset( $noted[ $key ] ) ) {
			$noted[ $key ] = true;

			if ( class_exists( 'W360N_Events' ) && method_exists( 'W360N_Events', 'log_skipped' ) ) {
				W360N_Events::log_skipped(
					'money',
					'format',
					(string) $text,
					'',
					sprintf(
						/* translators: 1: amount as the store sent it, 2: currency code. */
						__( 'The amount "%1$s" could not be read as a number in %2$s: its separators do not form a thousands group and do not match the decimals of that currency. It was written as it came with the currency beside it and nothing was divided. Check the order total in the store.', 'notivane-order-alerts' ),
						(string) $text,
						(string) $code
					)
				);
			}
		}

		return false;
	}

	/**
	 * Read a number that carries both a decimal point and a grouping separator.
	 *
	 * The one that comes last is the decimal point, whichever it is, and the
	 * other one must be used as a group of exactly three digits. Anything else
	 * is not readable without guessing, and comes back as null.
	 *
	 * @param string $text Value, possibly with a minus in front.
	 * @return string|null Plain number, or null when the grouping does not hold.
	 */
	private static function grouped_number( $text ) {
		$text     = trim( (string) $text );
		$negative = ( '-' === substr( $text, 0, 1 ) );
		$body     = $negative ? substr( $text, 1 ) : $text;

		if ( ! preg_match( '/^\d[\d.,]*\d$/', $body ) ) {
			return null;
		}

		$dot   = strrpos( $body, '.' );
		$comma = strrpos( $body, ',' );

		$decimal = max( $dot, $comma );
		$group   = min( $dot, $comma );

		$integer  = substr( $body, 0, $decimal );
		$fraction = substr( $body, $decimal + 1 );
		$grouped  = substr( $body, $group, 1 );

		if ( ! preg_match( '/^\d+$/', $fraction ) ) {
			return null;
		}

		if ( ! preg_match( '/^\d{1,3}(?:' . preg_quote( $grouped, '/' ) . '\d{3})+$/', $integer ) ) {
			return null;
		}

		return ( $negative ? '-' : '' ) . str_replace( $grouped, '', $integer ) . '.' . $fraction;
	}

	/**
	 * The unit a readable value is in, from the shape of the value itself.
	 *
	 * This only places the unit. It never decides whether a value can be read:
	 * that is number_text(), which runs first, so a value that reaches this
	 * method has already been read or refused. The two use the same shape rules,
	 * which is why a value is never converted in one path and refused in another.
	 *
	 *   no separator            -> the smallest unit
	 *   both separators         -> a number written for display, major units
	 *   a comma only            -> grouping, so a formatted number, major units
	 *   a dot, two or more
	 *   groups of three         -> grouping, smallest unit
	 *   a dot, digits after it
	 *   equal to the decimals   -> the decimal point, major units
	 *   a dot, one group of
	 *   three                   -> grouping, smallest unit
	 *
	 * @param string $text     Value as the store sent it.
	 * @param int    $decimals Decimals the currency is written with.
	 * @return string major or minor.
	 */
	private static function value_units( $text, $decimals ) {
		$text = trim( (string) $text );

		if ( ! preg_match( '/[.,]/', $text ) ) {
			return 'minor';
		}

		$has_dot   = ( false !== strpos( $text, '.' ) );
		$has_comma = ( false !== strpos( $text, ',' ) );

		if ( $has_dot && $has_comma ) {
			return 'major';
		}

		if ( $has_comma ) {
			return 'major';
		}

		$after = (int) strlen( substr( $text, strrpos( $text, '.' ) + 1 ) );

		/*
		 * The same order number_text() uses: the currency's decimals are the
		 * decimal point, a group of exactly three digits is thousands, and every
		 * other count is the decimal point. A three-digit value that is not a
		 * proper group never reaches this method, because number_text() refuses it.
		 */
		if ( $after === (int) $decimals ) {
			return 'major';
		}

		if ( 3 === $after && preg_match( '/^-?\d{1,3}(?:\.\d{3})+$/', $text ) ) {
			return 'minor';
		}

		return 'major';
	}

	/**
	 * A money value whose unit comes from the value itself.
	 *
	 * This is the rule the shop owner set for a store that does not say which
	 * unit it sends. The unit is placed from the shape of the value by
	 * value_units(), and the value is read and written by money(), so this path
	 * has no separator rule of its own and no log line of its own: a value whose
	 * separators cannot be read is refused and named once by number_text().
	 *
	 * @param mixed  $raw      Value as the store sent it.
	 * @param string $currency Currency code the store sent.
	 * @return string
	 */
	public static function money_from_value( $raw, $currency ) {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$text = trim( (string) $raw );

		if ( '' === $text ) {
			return '';
		}

		$code = self::iso_code( $currency );

		if ( '' === $code ) {
			/*
			 * No usable currency means no unit and no conversion: the value goes out
			 * as the store sent it and the Log names the code that arrived.
			 */
			return self::unreadable_currency( $currency, $text );
		}

		$decimals = self::currency_decimals( $code );
		$plain    = self::number_text( $text, $decimals, $code );

		if ( false === $plain ) {
			// A number whose separators cannot be read: as it came, already logged.
			return $text . ' ' . $code;
		}

		if ( null === $plain ) {
			// Not a number at all, so there is no unit to place: as it came.
			return self::money( $text, $code, 'major' );
		}

		/*
		 * The unit was decided from the text the store sent, and the number has
		 * already been read, so the value is handed on in a shape money() cannot
		 * misread: an integer for the smallest unit, and a number written with
		 * exactly the decimals of the currency for major units. Re-reading a
		 * normalised number would otherwise turn 1250.000, the read of
		 * 1,250.000, back into an ambiguous three-digit fraction.
		 */
		if ( 'minor' === self::value_units( $text, $decimals ) ) {
			return self::money( $plain, $code, 'minor' );
		}

		return self::money( number_format( (float) $plain, $decimals, '.', '' ), $code, 'major' );
	}

	/**
	 * A money value for a store whose unit is not confirmed.
	 *
	 * SureCart and MemberPress are the two stores this plugin cannot place: one
	 * may send the smallest unit and the other a total already written for
	 * display, and the event does not say which. The digits are therefore taken
	 * as the store displays them, with no division and no guess. What this adds
	 * is what the message lost when the old formatter was removed: a currency
	 * code beside the number and thousands separators, so a message no longer
	 * reads "2500" on its own when the store sends a currency. A value that
	 * already carries a symbol, a code or a word comes back untouched, and an
	 * amount with no currency at all is left as it arrived, with a line in the
	 * Log.
	 *
	 * @param mixed  $raw      Value as the store sent it.
	 * @param string $currency Currency code the store sent, when it sent one.
	 * @return string
	 */
	public static function money_display( $raw, $currency = '' ) {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$text = trim( (string) $raw );

		if ( '' === $text ) {
			return '';
		}

		$code = self::iso_code( $currency );

		if ( '' === $code ) {
			// The same rule as money(): nothing is converted, and the Log names the code.
			return self::unreadable_currency( $currency, $text );
		}

		$decimals = self::currency_decimals( $code );

		// A PHP number carries no separator, so it is written straight away.
		if ( is_int( $raw ) || is_float( $raw ) ) {
			return number_format( (float) $raw, $decimals, '.', ',' ) . ' ' . $code;
		}

		$plain = self::number_text( $text, $decimals, $code );

		if ( false === $plain ) {
			// A number whose separators cannot be read: as it came, already logged.
			return $text . ' ' . $code;
		}

		if ( null === $plain ) {
			// A value that already carries its own symbol, code or words.
			return $text;
		}

		return number_format( (float) $plain, $decimals, '.', ',' ) . ' ' . $code;
	}

	/**
	 * What an empty customer name reads as, in the language being sent.
	 *
	 * Every language the plugin ships templates for gets a word of its own, so a
	 * Hindi message never falls back to an English word inside Hindi text.
	 *
	 * @return string
	 */
	public static function name_fallback( $language = '' ) {
		$words = array(
			'ar' => 'عميلنا العزيز',
			'hi' => 'ग्राहक',
			'en' => 'there',
		);

		if ( '' === $language ) {
			$language = self::language();
		}

		return isset( $words[ $language ] ) ? $words[ $language ] : 'there';
	}

	/**
	 * Sample data for the preview.
	 *
	 * @param string $event    Event key.
	 * @param string $language Language code the preview is shown in.
	 * @return array
	 */
	public static function sample_data( $event, $language = 'en' ) {
		$names = array(
			'ar' => 'أحمد',
			'hi' => 'अहमद',
			'en' => 'Ahmed',
		);
		$statuses = array(
			'ar' => 'قيد التجهيز',
			'hi' => 'तैयार किया जा रहा है',
			'en' => 'being prepared',
		);
		$comment = array(
			'ar' => 'مقال مفيد، شكرًا.',
			'hi' => 'बहुत उपयोगी लेख, धन्यवाद।',
			'en' => 'Great article, thanks.',
		);
		$message = array(
			'ar' => 'هذه رسالة من متجرك بخصوص طلبك: يمكنك استلام طلبك من الفرع اليوم حتى الساعة 9 مساءً.',
			'hi' => 'यह आपके ऑर्डर के बारे में हमारा संदेश है: आप आज रात 9 बजे तक शाखा से अपना ऑर्डर ले सकते हैं।',
			'en' => 'A message from our store about your order: you can collect it from the branch today until 9 pm.',
		);
		$titles = array(
			'ar' => 'كيف تختار مقاسك المناسب',
			'hi' => 'अपना सही साइज़ कैसे चुनें',
			'en' => 'How to choose your size',
		);
		$name = isset( $names[ $language ] ) ? $names[ $language ] : $names['en'];

		$data = array(
			'{site_name}'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{customer_name}'  => $name,
			'{order_number}'   => '10582',
			'{order_total}'    => self::money( 1250, 'EGP', 'major' ),
			'{order_status}'   => isset( $statuses[ $language ] ) ? $statuses[ $language ] : $statuses['en'],
			'{tracking_link}'  => 'https://www.17track.net/en/track?nums=10582',
			'{customer_phone}' => '201030741766',
			'{post_title}'     => isset( $titles[ $language ] ) ? $titles[ $language ] : $titles['en'],
			'{post_url}'       => home_url( '/blog/size-guide/' ),
			'{author_name}'    => 'admin',
			'{comment_author}' => $name,
			'{comment_content}' => isset( $comment[ $language ] ) ? $comment[ $language ] : $comment['en'],
			'{user_name}'      => $name,
			'{user_email}'     => 'ahmed@example.com',
			'{message}'        => isset( $message[ $language ] ) ? $message[ $language ] : $message['en'],
			'{name}'           => $name,
			'{phone}'          => '201030741766',
			'{site_url}'       => home_url( '/' ),
			'{time}'           => '14:30',
			'{date}'           => wp_date( 'Y-m-d' ),
		);

		return $data;
	}

	/**
	 * The message as it reads, for the preview on the templates screen.
	 *
	 * Two scenarios, because a sentence has to survive both: 'full' with every
	 * example value in place, and 'missing' with the values a store does not
	 * always send left out, which is the message a customer really gets from a
	 * shop that has no total or no tracking link.
	 *
	 * @param string $event    Event key.
	 * @param string $template Template text.
	 * @param string $scenario 'full' or 'missing'.
	 * @param string $language Language the preview is shown in.
	 * @return string
	 */
	public static function preview( $event, $template, $scenario = 'full', $language = '' ) {
		if ( '' === trim( (string) $template ) ) {
			return '';
		}

		if ( '' === $language ) {
			$language = self::language();
		}

		$data = self::sample_data( $event, $language );

		if ( 'missing' === $scenario ) {
			$optional = array( '{customer_name}', '{order_total}', '{tracking_link}', '{order_status}', '{customer_phone}', '{post_url}', '{user_email}', '{author_name}' );

			foreach ( $optional as $key ) {
				if ( isset( $data[ $key ] ) ) {
					$data[ $key ] = '';
				}
			}
		}

		return self::render( $template, $data, $language );
	}

	/**
	 * The ready-made messages in every language, before any language is picked.
	 *
	 * @return array Key => array( label, ar, en, hi ).
	 */
	public static function ready_texts() {
		return array(
			'status_update' => array(
				'label' => __( "Order status update", 'notivane-order-alerts' ),
				'ar' => "مرحبًا {customer_name}، نود إبلاغك بأن حالة طلبك رقم {order_number} أصبحت: {order_status}.\nسنوافيك بأي تحديث جديد فور حدوثه.",
				'en' => "Hello {customer_name}, a quick update: the status of your order {order_number} is now {order_status}.\nWe will keep you posted as soon as anything changes.",
				'hi' => "नमस्ते {customer_name}, छोटा अपडेट: आपके ऑर्डर {order_number} की स्थिति अब {order_status} है।\nकोई भी बदलाव होते ही हम आपको बताएंगे।",
			),
			'out_for_delivery' => array(
				'label' => __( "Order out for delivery", 'notivane-order-alerts' ),
				'ar' => "مرحبًا {customer_name}، طلبك رقم {order_number} خرج الآن مع مندوب التوصيل وسيصل إليك اليوم.\nيرجى إبقاء هاتفك متاحًا، وإذا كنت تفضل موعدًا آخر رد على هذه الرسالة.",
				'en' => "Hello {customer_name}, your order {order_number} is out for delivery and should reach you today.\nPlease keep your phone nearby, and if you would prefer another time just reply to this message.",
				'hi' => "नमस्ते {customer_name}, आपका ऑर्डर {order_number} अब डिलीवरी के लिए निकल गया है और आज पहुँच जाएगा।\nकृपया अपना फ़ोन पास रखें, और अगर आप कोई और समय चाहते हैं तो इस संदेश का जवाब दें।",
			),
			'failed_delivery' => array(
				'label' => __( "Delivery attempt failed", 'notivane-order-alerts' ),
				'ar' => "مرحبًا {customer_name}، حاول مندوب التوصيل تسليم طلبك رقم {order_number} اليوم ولم يتمكن من الوصول إليك.\nسنحاول التسليم مرة أخرى غدًا، وإذا كنت تفضل موعدًا أو عنوانًا مختلفًا رد على هذه الرسالة.",
				'en' => "Hello {customer_name}, our courier tried to deliver your order {order_number} today but could not reach you.\nWe will try again tomorrow, and if you would prefer a different time or address just reply to this message.",
				'hi' => "नमस्ते {customer_name}, कूरियर आज आपका ऑर्डर {order_number} डिलीवर करने आया था लेकिन आपसे संपर्क नहीं हो सका।\nहम कल फिर कोशिश करेंगे, और अगर आप कोई और समय या पता चाहते हैं तो इस संदेश का जवाब दें।",
			),
			'replacement' => array(
				'label' => __( "Order replacement", 'notivane-order-alerts' ),
				'ar' => "مرحبًا {customer_name}، تمت الموافقة على استبدال طلبك رقم {order_number}.\nسيتم تجهيز البديل وشحنه في أقرب وقت، وسنرسل إليك تحديثًا فور شحنه. شكرًا لتفهمك!",
				'en' => "Hello {customer_name}, your replacement for order {order_number} has been approved.\nWe will prepare and ship it as soon as possible, and we will send you an update as soon as it ships. Thank you for your patience!",
				'hi' => "नमस्ते {customer_name}, आपके ऑर्डर {order_number} का रिप्लेसमेंट स्वीकृत हो गया है।\nहम इसे जल्द से जल्द तैयार करके शिप करेंगे, और शिप होते ही आपको सूचित करेंगे। आपके धैर्य के लिए धन्यवाद!",
			),
		);
	}

	/**
	 * Messages that are ready to send but have no automatic event.
	 *
	 * A shop sends them from the Send screen: the text is placed in the message
	 * box with its variables in place, and the customer values are filled in
	 * before sending. They are not events: nothing fires them on its own.
	 *
	 * @return array Key => array( label, text ).
	 */
	public static function ready_messages() {
		$own = self::ready_texts();

		$events = array(
			'order_placed'      => __( 'Order received', 'notivane-order-alerts' ),
			'order_shipped'     => __( 'Order shipped', 'notivane-order-alerts' ),
			'order_delivered'   => __( 'Order delivered', 'notivane-order-alerts' ),
			'order_cancelled'   => __( 'Order cancelled', 'notivane-order-alerts' ),
			'order_refunded'    => __( 'Refund', 'notivane-order-alerts' ),
			'order_failed'      => __( 'Payment failed', 'notivane-order-alerts' ),
			'payment_confirmed' => __( 'Payment confirmed', 'notivane-order-alerts' ),
		);

		$language = self::language();
		$out      = array();

		foreach ( $own as $key => $item ) {
			$out[ $key ] = array(
				'label' => $item['label'],
				'text'  => isset( $item[ $language ] ) ? $item[ $language ] : $item['en'],
			);
		}

		foreach ( $events as $key => $label ) {
			$out[ $key ] = array(
				'label' => $label,
				'text'  => W360N_Settings::template( $key ),
			);
		}

		return $out;
	}

	/**
	 * An example message for the send screen, shown as a placeholder so the
	 * shape of a complete, polite message is visible before anything is typed.
	 *
	 * @return string
	 */
	public static function direct_message_example( $language = '' ) {
		$texts = array(
			'ar' => "مرحبًا {{name}}، معك فريق خدمة العملاء في {{site_name}}.\nكيف يمكننا مساعدتك؟",
			'en' => "Hello {{name}}, this is the customer service team at {{site_name}}.\nHow can we help you today?",
			'hi' => "नमस्ते {{name}}, यह {{site_name}} की ग्राहक सेवा टीम है।\nहम आपकी कैसे मदद कर सकते हैं?",
		);

		if ( '' === $language ) {
			$language = self::language();
		}

		return isset( $texts[ $language ] ) ? $texts[ $language ] : $texts['en'];
	}

	/**
	 * An example campaign message, shown as a placeholder on the campaign form.
	 *
	 * @return string
	 */
	public static function campaign_example( $language = '' ) {
		$texts = array(
			'ar' => "مرحبًا {{name}}، لدينا في {{site_name}} عرض خاص لك: خصم 20% على كل الطلبات حتى نهاية الأسبوع.\nتصفح العرض من هنا: {{site_url}}\nإذا لم ترغب في استلام عروضنا، رد بكلمة إلغاء.",
			'en' => "Hello {{name}}, we have a special offer for you at {{site_name}}: 20% off everything until the end of the week.\nBrowse the offer here: {{site_url}}\nIf you would rather not receive our offers, reply STOP.",
			'hi' => "नमस्ते {{name}}, {{site_name}} पर आपके लिए एक खास ऑफर है: इस हफ्ते के अंत तक सभी ऑर्डर पर 20% छूट।\nऑफर यहाँ देखें: {{site_url}}\nहमारे ऑफर नहीं चाहिए तो STOP लिखकर जवाब दें।",
		);

		if ( '' === $language ) {
			$language = self::language();
		}

		return isset( $texts[ $language ] ) ? $texts[ $language ] : $texts['en'];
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

	/**
	 * The variables a campaign message can use. Built here so the screen and the
	 * substitution can never drift apart.
	 *
	 * @return array
	 */
	public static function campaign_placeholders() {
		/*
		 * Two kinds of variable, and the difference is who fills them.
		 *
		 * The platform reads {{name}} and {{phone}} itself, per recipient, from
		 * the name and phone of every recipient in the campaign. A test with two
		 * recipients proved it: each one received their own name and their own
		 * number. So these travel to the service untouched.
		 *
		 * Everything else is filled here, before the message leaves the site.
		 */
		$platform = array(
			'{{name}}'  => __( 'Recipient name, read by the service for each recipient', 'notivane-order-alerts' ),
			'{{phone}}' => __( 'Recipient phone number, read by the service for each recipient', 'notivane-order-alerts' ),
		);

		$plugin = array(
			'{{site_name}}' => __( 'Site name, filled here before sending', 'notivane-order-alerts' ),
			'{{site_url}}'  => __( 'Site address, filled here before sending', 'notivane-order-alerts' ),
			'{{time}}'      => __( 'Time the message is sent, filled here before sending', 'notivane-order-alerts' ),
			'{{date}}'      => __( 'Date the message is sent, filled here before sending', 'notivane-order-alerts' ),
		);

		for ( $i = 1; $i <= 10; $i++ ) {
			$plugin[ '{{var' . $i . '}}' ] = sprintf(
				/* translators: %d: number of the custom variable. */
				__( 'Custom variable %d, filled from the Variables field', 'notivane-order-alerts' ),
				$i
			);
		}

		return array(
			'platform' => $platform,
			'plugin'   => $plugin,
		);
	}

	/**
	 * Fill message variables in the plugin, before anything is sent.
	 *
	 * The messaging service does not substitute them, so a campaign sent with a
	 * {name} placeholder delivered the braces themselves to the recipient. Every
	 * known variable is replaced here in both its {name} and {{name}} form, and a
	 * placeholder the plugin does not know is removed, so no recipient ever sees
	 * a brace.
	 *
	 * @param string $text      Message text.
	 * @param string $variables name=value pairs, comma or newline separated.
	 * @param string $name      Recipient name, when the caller knows it.
	 * @return string
	 */
	public static function fill_variables( $text, $variables = '', $name = '', $phone = '', $keep_platform = false ) {
		$text = (string) $text;

		/*
		 * In a campaign the platform fills the recipient fields itself, per
		 * recipient, so {{name}} and {{phone}} are held aside untouched. A single
		 * brace typed by hand means the same thing there, so it is promoted to
		 * the double form the service reads rather than being deleted.
		 */
		$mark_name  = "\x01w360nname\x01";
		$mark_phone = "\x01w360nphone\x01";

		if ( $keep_platform ) {
			$text = (string) preg_replace( '/(?<!\{)\{\s*name\s*\}(?!\})/i', '{{name}}', $text );
			$text = (string) preg_replace( '/(?<!\{)\{\s*phone\s*\}(?!\})/i', '{{phone}}', $text );
			$text = str_replace( array( '{{name}}', '{{phone}}' ), array( $mark_name, $mark_phone ), $text );
		}
		$map  = array(
			'site_name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'site_url'  => home_url( '/' ),
			'name'      => self::name_fallback(),
			'phone'     => '',
			'time'      => wp_date( 'H:i' ),
			'date'      => wp_date( 'Y-m-d' ),
		);

		for ( $i = 1; $i <= 10; $i++ ) {
			$map[ 'var' . $i ] = '';
		}

		foreach ( preg_split( '/[,\n]/', (string) $variables ) as $pair ) {
			$parts = explode( '=', (string) $pair, 2 );

			if ( 2 !== count( $parts ) ) {
				continue;
			}

			$key = sanitize_key( trim( $parts[0] ) );

			if ( '' !== $key ) {
				$map[ $key ] = sanitize_text_field( trim( $parts[1] ) );
			}
		}

		if ( '' !== trim( (string) $name ) ) {
			$map['name'] = sanitize_text_field( (string) $name );
		}

		if ( '' !== trim( (string) $phone ) ) {
			$map['phone'] = sanitize_text_field( (string) $phone );
		}

		foreach ( $map as $key => $value ) {
			$text = str_replace( array( '{{' . $key . '}}', '{' . $key . '}' ), $value, $text );
		}

		$text = (string) preg_replace( '/\{\{?[A-Za-z0-9_]+\}?\}/', '', $text );

		if ( $keep_platform ) {
			$text = str_replace( array( $mark_name, $mark_phone ), array( '{{name}}', '{{phone}}' ), $text );
		}

		return trim( (string) preg_replace( '/  +/u', ' ', $text ) );
	}
}
