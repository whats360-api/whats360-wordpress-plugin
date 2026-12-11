# Listing text — Notivane Order Alerts — Whats360 notifications for WordPress

Copy-paste blocks for the directory pages. Nothing here is published automatically: paste a block into the page yourself, in the field the heading names.

| Block | Where it goes |
|---|---|
| Short description | The one-line summary a directory shows in search results and at the top of the page |
| Long description | The body of the listing page |
| Feature bullets | The feature list, under the long description |
| Directory fields | Version, licence, platform and links, for the submission form |

## English

### Short description

```text
WhatsApp notifications for WordPress from your own Whats360 account: order alerts for nine stores, new posts, comments and users, manual sends and campaigns, with a full message log.
```

### Long description

```text
Notivane Order Alerts connects your WordPress site to your own Whats360 account and sends a WhatsApp message when something happens on the site. It works on any WordPress site, with or without a store.

Store alerts come from nine integrations, each with its own tab and its own switch per event: WooCommerce (order placed, processing, shipped, completed, cancelled, refunded, payment failed), Easy Digital Downloads, SureCart, FluentCart, Ecwid by Lightspeed, MemberPress, WP Simple Pay, Salla and Zid. A tab for a store plugin that is not active says so and does nothing, and its hooks are only registered when the plugin is active.

Site alerts need no store: new post, new comment, new user registration, and a custom message event for your own code.

Beyond alerts, the same screen sends a message by hand (text, image, video, audio, document) and runs campaigns to a list of recipients.

Every message is written from a template in English, Arabic or Hindi, with placeholders for the order's own values. A value the order does not have takes its label with it, so nobody receives "Total: ." An optional AI writer drafts text into the field with your own Google Gemini key, and stops there: it never saves and never sends.

Every attempt and every skipped event is a row in the plugin's own log, with the HTTP code, the number of attempts and the service's answer. Messages are retried on network and server failures, and a duplicate guard stops the same order event from sending twice.

Requirements: WordPress 6.0 or later, PHP 7.4 or later, a Whats360 account with an API token and a connected device. A store plugin is optional.
```

### Feature bullets

```text
* Order alerts from nine stores: WooCommerce, Easy Digital Downloads, SureCart, FluentCart, Ecwid, MemberPress, WP Simple Pay, Salla and Zid
* Site alerts with no store: new post, new comment, new user, and a custom message event
* One template per event in English, Arabic and Hindi, with placeholders and a live preview
* Manual sends: text, image, video, audio and document from any device on the account
* Campaigns: create, add recipients, start, pause, resume, stop and read the status
* Read-only log of every attempt and every skipped event, with the HTTP code and the service's answer
* Retries on network and server failures, and a duplicate guard that stops a second copy
* Test connection that reads the device list from your account, so the device selector fills itself
* Two public hooks, `w360n_send` and `w360n_notify`, for your own code
* Sandbox mode that lets the service answer without delivering
* Optional AI writer with your own Google Gemini key; it drafts and never sends
* GPL-2.0-or-later, free, no account with anyone but Whats360
```

### Directory fields

| Field | Value |
|---|---|
| Plugin name | Notivane Order Alerts |
| Slug / text domain | notivane-order-alerts |
| Version | 1.1.10 |
| Licence | GPL-2.0-or-later |
| Requires | WordPress 6.0, PHP 7.4 |
| Tested up to | WordPress 7.2 |
| Tags | notifications, orders, alerts, chat, whatsapp, woocommerce |
| Author | Whats360 — https://whats360.live |
| Support | https://whats360.live/user/tickets |
| JED listing | Not applicable: this is a WordPress plugin, not a Joomla extension |

---

## العربية

### وصف قصير

```text
إشعارات واتساب لووردبريس من حساب Whats360 الخاص بك: تنبيهات طلبات لتسعة متاجر، ومقالات وتعليقات ومستخدمون جدد، وإرسال يدوي وحملات، مع سجل كامل للرسائل.
```

### وصف طويل

```text
تربط الإضافة موقع ووردبريس بحساب Whats360 الخاص بك، وترسل رسالة واتساب عند حدوث شيء على الموقع. تعمل على أي موقع ووردبريس، بمتجر أو بغيره.

تنبيهات المتجر تأتي من تسعة تكاملات، لكل منها تبويب ومفتاح لكل حدث: WooCommerce (طلب جديد، قيد التنفيذ، مشحون، مكتمل، ملغى، مسترجع، فشل دفع)، و Easy Digital Downloads و SureCart و FluentCart و Ecwid by Lightspeed و MemberPress و WP Simple Pay و Salla و Zid. وتبويب إضافة غير نشطة يقول ذلك ولا يفعل شيئًا، وخطّافاته لا تُسجّل إلا حين تكون إضافته نشطة.

وتنبيهات الموقع لا تحتاج متجرًا: مقال جديد، تعليق جديد، تسجيل مستخدم جديد، وحدث رسالة مخصصة لكودك.

وإلى جانب التنبيهات، ترسل نفس الشاشة رسالة يدويًا (نص، صورة، فيديو، صوت، مستند) وتدير حملات إلى قائمة مستلمين.

كل رسالة تُكتب من قالب بالإنجليزية أو العربية أو الهندية، وفيه متغيرات لقيم الطلب. والقيمة الغائبة تأخذ عنوانها معها، فلا يقرأ أحد "Total: ." وكاتب الذكاء الاصطناعي الاختياري يكتب مسودة في الحقل بمفتاحك من Google Gemini ويتوقف: لا يحفظ ولا يرسل.

كل محاولة وكل حدث متخطّى سطر في سجل الإضافة، ومعه كود HTTP وعدد المحاولات وردّ الخدمة. والرسائل تُعاد عند فشل الشبكة أو الخادم، وحارس التكرار يمنع إرسال نفس حدث الطلب مرتين.

المتطلبات: ووردبريس 6.0 أو أحدث، و PHP 7.4 أو أحدث، وحساب Whats360 بتوكن واجهة وجهاز متصل. وإضافة المتجر اختيارية.
```

### نقاط المزايا

```text
* تنبيهات طلبات من تسعة متاجر: WooCommerce و Easy Digital Downloads و SureCart و FluentCart و Ecwid و MemberPress و WP Simple Pay و Salla و Zid
* تنبيهات موقع بلا متجر: مقال جديد وتعليق جديد ومستخدم جديد وحدث رسالة مخصصة
* قالب واحد لكل حدث بثلاث لغات: الإنجليزية والعربية والهندية، بمتغيرات ومعاينة مباشرة
* إرسال يدوي: نص وصورة وفيديو وصوت ومستند من أي جهاز على الحساب
* حملات: إنشاء وإضافة مستلمين وبدء وإيقاف مؤقت واستكمال وإيقاف وقراءة الحالة
* سجل للقراءة فقط لكل محاولة ولكل حدث متخطّى، ومعه كود HTTP وردّ الخدمة
* إعادة المحاولة عند فشل الشبكة أو الخادم، وحارس تكرار يمنع النسخة الثانية
* زر اختبار يقرأ قائمة الأجهزة من حسابك فتمتلئ قائمة الاختيار وحدها
* خطّافان عامّان `w360n_send` و `w360n_notify` لكودك الخاص
* وضع تجريبي يجعل الخدمة تجيب دون تسليم
* كاتب ذكاء اصطناعي اختياري بمفتاحك من Google Gemini، يكتب ولا يرسل
* رخصة GPL-2.0-or-later، مجانية، ولا حساب عند أحد غير Whats360
```

### بيانات صفحة الدليل

| الحقل | القيمة |
|---|---|
| اسم الإضافة | Notivane Order Alerts |
| السلَغ / نطاق النص | notivane-order-alerts |
| الإصدار | 1.1.10 |
| الرخصة | GPL-2.0-or-later |
| المتطلبات | ووردبريس 6.0، و PHP 7.4 |
| مختبَرة حتى | ووردبريس 7.2 |
| الكلمات المفتاحية | notifications, orders, alerts, chat, whatsapp, woocommerce |
| المطوّر | Whats360 — https://whats360.live |
| الدعم | https://whats360.live/user/tickets |
| صفحة JED | لا تنطبق: هذه إضافة ووردبريس لا امتداد جوملا |
