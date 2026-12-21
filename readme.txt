=== Callback Widget – Bazz CallBack ===
Contributors: glomberg
Tags: callback widget, callback request, call back, lead generation, telegram
Requires at least: 4.7
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 4.2
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Free floating callback request widget for WordPress. Capture phone leads by email or send them straight to Telegram — lead to Telegram in a couple of clicks.

== Description ==

Bazz CallBack is a free plugin that adds a simple, floating callback request form to your WordPress site. Visitors leave a phone number (and optionally their name), and you receive the request instantly by email. Connect Telegram to send leads straight to your chat — one of the fastest ways to follow up while the request is still hot.

**Leads to Telegram in a couple of clicks**

Want callback leads in Telegram? Enable Telegram in the plugin settings, click **Connect Telegram**, and confirm in the bot. The API key is delivered automatically, so you can start receiving callback requests in your Telegram chat without copy-pasting keys. Leads arrive as instant messages on your phone or desktop, alongside your email notifications.

The widget is lightweight, mobile-friendly, and easy to set up. It does not require a page builder, JavaScript configuration, or a custom form builder.

**How it works**

1. A visitor clicks the floating "Call me" button.
2. The visitor enters a phone number and an optional name.
3. The plugin validates the request and sends it using your WordPress mail settings.
4. If Telegram is connected, the request is also delivered to your Telegram chat.

**Why use Bazz CallBack?**

* Turn mobile and landing-page visitors into phone conversations.
* Capture callback requests without building a full contact form.
* Receive callback leads by email or get every request straight in Telegram.
* Match the widget to your brand with a custom color, position, and messages.
* Control availability with working hours and separate day/night texts.
* Add the widget to any WordPress site with no page-builder dependency.

**Features**

* Floating callback button shown on the left or right.
* Custom button color and vertical position.
* Working hours with different messages for working and non-working time.
* Configurable countdown timer.
* Phone input with automatic formatting for Russian numbers.
* Email delivery via `wp_mail`.
* Leads to Telegram with automatic API key delivery — no manual copy-paste for the standard connection flow.
* Lead requests are not stored in the WordPress database.
* Custom `bazzSuccessSubmit` JavaScript event for analytics and conversion tracking.
* RTL support and a multilingual interface.

**Telegram integration — lead to Telegram without a CRM**

Get callback requests where you already chat. Connecting Telegram takes a few clicks:

1. Open the **Telegram** tab in the plugin settings.
2. Click **Connect Telegram**. The **Open Telegram** button appears in the settings.
3. Open the link and confirm the connection in the Telegram bot.
4. The API key is saved automatically and the settings page shows "Connected".

New callback requests are then sent to both email and Telegram. Each Telegram notification includes the visitor's name and phone number, so you can call back right away. No manual API key copy-paste is required.

**Who is it for?**

Bazz CallBack is a good fit for service businesses, local companies, landing pages, advertising campaigns, agencies, and any WordPress site that wants a quick callback option without a heavy form builder.

**Supported languages**

English, Russian, Ukrainian, French, Italian, Spanish (Spain), Spanish (Mexico), German, Swedish, Romanian, Polish, Dutch, Greek, Persian, Chinese.

== Installation ==

1. Go to **Plugins → Add New** and search for "Bazz CallBack", or upload the plugin ZIP file.
2. Click **Activate**.
3. Open **Settings → Bazz CallBack Widget**.
4. Set the notification email, working hours, messages, color, and position.
5. Optional: open the **Telegram** tab and click **Connect Telegram** to connect your bot.
6. Save the changes.

The callback widget will now appear on your site.

== Frequently Asked Questions ==

= Do not receive an email from the widget =

1. Check the email address in **Settings → Bazz CallBack Widget**.
2. Click the callback button on your site and check whether the success message is shown.
3. If the success message appears but no email arrives, check your spam folder and the mail logs on your host. Some hosting providers limit or block WordPress email. Install an SMTP plugin and send mail through a reliable SMTP server if needed.

= How do I connect Telegram? =

1. In **Settings → Bazz CallBack Widget**, open the **Telegram** tab.
2. Click **Connect Telegram**. The plugin registers the site and shows the **Open Telegram** button.
3. Open the link and confirm the connection in the bot.
4. Return to the settings page. The status should show "Connected".

The API key is delivered automatically through the plugin's REST endpoints, so there is no need to paste it manually.

= How do I track callback submissions in Google Analytics or Yandex Metrica? =

The plugin fires the `bazzSuccessSubmit` JavaScript event after a successful submission. Add a listener to your site:

```javascript
document.addEventListener( 'bazzSuccessSubmit', function ( event ) {
	// Google Analytics 4 (if gtag is available)
	if ( typeof gtag === 'function' ) {
		gtag( 'event', 'generate_lead', { event_category: 'callback' } );
	}

	// Yandex Metrica (replace the counter ID and goal name)
	if ( typeof ym === 'function' ) {
		ym( 111222333, 'reachGoal', 'CALLBACK_SUBMITTED' );
	}
} );
```

Adjust the analytics tool, counter ID, and goal name to your setup.

= Does the plugin store lead data? =

No. The plugin sends notifications and does not create a leads database in WordPress. You are responsible for your privacy policy and for the consent text shown to visitors.

= Does the plugin work with page caching? =

The front-end form uses a WordPress nonce. Some full-page caching configurations may serve an expired nonce to visitors. If submissions stop after a while, exclude pages with the widget from full-page caching or configure the cache to bypass nonce-sensitive pages.

= Which versions are required? =

WordPress 4.7 or newer and PHP 7.0 or newer.

== Screenshots ==

1. Front-end callback widget with phone and name fields.

2. Plugin settings: General and Telegram tabs, working hours, appearance, and Telegram connection.

== External services ==

Bazz CallBack connects to external services only when you use the Telegram integration:

* **Bazz CallBack bot service** (https://bazz-callback-bot.twc1.net/) — when you start the connection, the plugin sends the site URL, site name, site ID, and a registration token. When a lead is forwarded to Telegram, the plugin sends the site ID, API key, lead name, and phone number through this service.
* **Telegram** (https://telegram.org/) — the bot service delivers notifications to the Telegram chat you confirm. Data stored in Telegram is governed by Telegram's privacy policy (https://telegram.org/privacy).

Email notifications are sent through your WordPress site's mail configuration. The plugin does not store lead data in the WordPress database.

== Changelog ==

= 4.2 - December 21, 2026 =
* New. Leads to Telegram: connect the Bazz CallBack bot and receive callback requests directly in your Telegram chat.
* New. Secure Telegram connection flow with automatic API key delivery.
* New. REST endpoints for site verification and API key saving, protected by a per-site registration token.
* New. Admin AJAX handlers for connecting Telegram, disconnecting it, and polling the connection status.
* New. Separate General and Telegram settings tabs with a connection status indicator.
* New. Uninstall now removes all plugin options, including the site ID, registration token, and Telegram connection data.
* Upd. New installations receive random UUID site IDs; existing site IDs are preserved.
* Upd. Telegram settings are stored separately from the widget settings, with automatic fallback to legacy values.
* Upd. Settings page rebuilt with the standard WordPress form-table layout, clearer labels, and an improved working-hours slider.
* Upd. Telegram connect links are validated against the configured bot and current site before use.
* Upd. The admin script handles Telegram connect, disconnect, and status polling with translated messages.
* Fix. Saving general settings no longer overwrites or clears the Telegram API key.
* Fix. A stale settings form can no longer overwrite a newer Telegram connection state.
* Fix. Disconnecting Telegram clears stored keys, tokens, and connection data.
* Fix. API key format is validated before saving; the previous key is kept when validation fails.
* Fix. Plugin version constant now matches the plugin header.
* Fix. Requests no longer fail with an "Email sending error." when no recipient email is configured. Email is skipped when empty, Telegram-only setups report success, and installs with no delivery destination show a clear translated message instead of attempting to send mail.

= 4.1 - Dec 04, 2026 =
* Fix. Some typo fixed.

= 4.0 - July 08, 2026 =
* New. Telegram messenger integration testing.

= 3.26 - June, 2, 2026 =
* Upd. Mobile adaptive updated.

= 3.25 - June, 1, 2026 =
* New. Adaptive support added.

= 3.24 - May, 31, 2026 =
* Tested up to 7.0

= 3.23 - 19 March 2023 =
* JS errors fixed.
* WP 6.2 support.

= 3.22 - 22 December 2020 =
* JS attaching fixed.
* WP 5.6 support.

= 3.21 - 22 October 2020 =
* JS custom event "bazzSuccessSubmit" added.

= 3.20 - 22 September 2020 =
* Fronend validation fixed.

= 3.19 - 19 March 2020 =
* Some layout updates.
* Simple spam protection.
* Translation updated.

= 3.18 - 06 March 2019 =
* Fix masked input bug
* Added Chinese language (thanks to Josh)

= 3.17 - 04 October 2018 =
* Fix some grammar
* Remake some phrases for future translations. It will be easy to translate for now.
* Added Greek language (thanks to PC Security)
* Added Romanian language (thanks to Genry Ceal)

= 3.16 - 21 August 2018 =
* Added Italian language (thanks to Bobo)

= 3.15 - 26 May 2018 =
* Added Spanish (Spain) language (thanks to Josie Monginsidi)

= 3.14 - 17 January 2018 =
* Added Spanish (Mexico) language (thanks to Ruben Lara)
* Added Swedish language (thanks to Alfons Passgård)

= 3.13 - 17 January 2018 =
* Minor fixes.
* Added German language (thanks to Daniel)
* If you want to translate the plugin into your language, email me!

= 3.12 - 17 November 2017 =
* Tested up to 4.9 WordPress
* Fix RTL bugs
* Fix vertical position of the text on the button.
* Change the name in the header FROM
* Added Dutch localization (thanks to Pascal)
* Added Polish localization (thanks Leszek Czerwiński)
* If you want to translate the plugin into your language, email me!


= 3.11 - 11 October 2017 =
* Added RTL support
* Added Persian localization (thanks to Emad)
* Fix minor issues
* If you want to translate the plugin into your language, email me!

= 3.10 - 03 October 2017 =
* Mistake fixed

= 3.9 - 28 September 2017 =
* Ukrainian localization added.
* Fix minor issues

= 3.8 - 26 August 2017 =
* Fixed "fixed" position (position: fixed !important;) in CSS file

= 3.7 - 28 July 2017 =
* Non-Russian phone mask removed
* Russian 152 support.
* Phone number in email fixed.

= 3.6 - 04 July 2017 =
* Settings button added

= 3.5 - 25 May 2017 =
* Layout fixed
* Fix minor issues

= 3.4 - 26 April 2017 =
* Fix minor issues

= 3.3 - 26 April 2017 =
* Fix left-right opening error

= 3.2 - 09 March 2017 =
* The widget disabled on mobile screens
* Style versions implemented
* Z-index increased
* Fix minor issues

= 3.1 - 25 January 2017 =
* !Clear cache after updating (ctrl+F5)
* Fix minor issues

= 3.0 - 23 January 2017 =
* !Clear cache after updating (ctrl+F5)
* You can change color scheme
* You can change left/right side to the show
* Mail() function was changed to wp_mail()
* Fix translations
* Fix minor issues

= 2.3 - 20 January 2017 =
* Fix minor issues

= 2.2 - 23 December 2016 =
* Fix minor issues
* Phones masks

= 2.1 =
* Fix minor issues

= 2.0 =
* This is the major update.
* Localization: added default EN language
* Localization: added RU language
* Some options were removed.


= 1.4 =
* Mistake fixed

= 1.3 =
* jQuery hook fixed
* Some logic fixed
* Right side position fixed (75px)

= 1.2 =
* Selecting of working time implementing

= 1.1 =
* Allow to change working time
* Allow to change position
* Safari support fix

= 1.0 =
* Start version.

== Upgrade Notice ==

= 4.2 =
Leads to Telegram in a couple of clicks: connect the Bazz CallBack bot and receive callback requests directly in your Telegram chat. The settings page now has separate General and Telegram tabs, and existing Telegram connections continue to work with their saved API keys.
