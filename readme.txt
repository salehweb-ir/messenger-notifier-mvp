=== Messenger Notifier ===
Contributors: salehweb
Donate link: https://salehweb.ir/donate
Tags: eitaa, bale, notification, anonymous message, woocommerce
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Anonymous message form and WordPress notifications in Eitaa or Bale messenger.

== Description ==

Messenger Notifier lets your visitors send you anonymous messages, and informs you about events on your site in the Eitaa or Bale messenger.

= Anonymous message form =

* Create the form page from the settings, or use the shortcode `[messengernotifier_default_template]`
* Five form templates
* Basic spam protection: a hidden field and one message per minute

= Notifications =

* New comments, with view and moderation links
* New user registrations
* Newly published content
* WordPress, plugin and theme updates, plus a daily report of available updates
* New WooCommerce orders

Notifications are sent to one messenger. Recent sending errors are listed in the dashboard. Developers can extend the plugin with actions and filters.

== Installation ==

1. Install and activate the plugin.
2. Open the plugin settings from the dashboard menu.
3. Enable Eitaa or Bale, enter the bot token and chat ID, then test the connection.
4. Save the settings and choose your notifications.
5. To receive anonymous messages, create the form page in the form tab.

= Bot token =

* Eitaa: get an API token from [Eitaayar](https://eitaayar.ir/).
* Bale: create a bot with [BotFather](https://ble.ir/botfather).

= Chat ID =

* Eitaa: use the numeric channel ID shown in your Eitaayar panel, or the channel username without @.
* Bale: send a message to your bot, then open `https://tapi.bale.ai/bot<TOKEN>/getUpdates`. Do not share this address, because it contains your token.

== External services ==

The plugin sends messages to the messenger you enable. Nothing is sent before you enter a bot token and a chat ID.

**What is sent, and when:**

* Connection test: a test message, when you click the test button.
* Anonymous form: the message text, when a visitor submits the form.
* Comments: author name, status, an excerpt of the comment, and links.
* New users: display name, role, and a link to the user.
* Published content: content type, title, author name, and a link.
* Updates: update type and number of items.
* WooCommerce orders: order number, customer name, total, status, and a link.

Each request also includes your bot token and chat ID. Links contain your site address.

= Eitaayar (Eitaa messenger) =

Used to deliver messages to Eitaa through `https://eitaayar.ir/api/`.

* [Eitaayar website](https://eitaayar.ir/)
* [Terms of Service (Persian)](https://eitaa.com/pg/terms/)
* [Privacy Policy (Persian)](https://eitaa.com/privacy/)

= Bale Bot API =

Used to deliver messages to Bale through `https://tapi.bale.ai/`.

* [API documentation](https://docs.bale.ai/)
* [Terms of Service and privacy (Persian)](https://terms.bale.ai/)

== Frequently Asked Questions ==

= Can I use both Eitaa and Bale? =

This plugin sends each notification to one messenger.

= Is the sender of an anonymous message recorded? =

The sender's name and IP address are not sent to the messenger. To limit spam, a salted hash of the IP address is stored for one minute. Your server may keep its own access logs.

= Is data removed when I delete the plugin? =

The error log and scheduled tasks are removed. Settings, including bot tokens, are kept so that you can reinstall the plugin.

= The form shows a security error =

If you use a caching plugin, exclude the form page from the cache.

== Changelog ==

= 2.0.0 =
* Added Bale messenger.
* Added notifications for comments, users, published content and updates.
* Added five form templates and a tabbed settings page.
* Added a connection test and a list of recent errors.
* Settings of version 1.1 are moved to the new version.
* Order notifications are now sent when an order is placed, not after payment.

= 1.0 =
* Added WooCommerce order notifications.

= 0.2 =
* Added page title and slug settings.

= 0.1 =
* Initial release.

== Upgrade Notice ==

= 2.0.0 =
Major update. Check your settings after updating. Order notifications are now sent when an order is placed, even before payment.
