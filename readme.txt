=== Messenger Notifier ===
Contributors: salehweb
Donate link: https://salehweb.ir/donate
Tags: messenger, notification, bale, eitaa, sms, alert, admin, woocommerce
Requires at least: 6.9
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress to Iranian messengers (Bale & Eitaa) and receive instant notifications for important site events.

== Description ==

**My Messenger Notifier** sends real‑time WordPress event notifications directly to your Bale or Eitaa messenger. No more checking the dashboard – you'll know what's happening on your site instantly.

> **With us, you'll be informed faster than your site events! 🏎**

### 🆓 Free Version Features
* Connect **one** messenger (Bale or Eitaa)
* Receive notifications for:
  * New comments
  * New user registrations
  * Published posts (post, page & custom post types)
  * WordPress core, plugin & theme updates
* WooCommerce new order notifications
* Test connection button
* Clean, modern admin interface
* Persian translation ready

### 🔥 Pro Version Features (separate plugin)
* Connect **multiple messengers simultaneously**
* Advanced integrations:
  * **Wordfence** – security alerts
  * **Rank Math** – SEO score & ranking changes
  * **WooCommerce** – abandoned cart & detailed order info
* Custom message templates with shortcodes
* Priority levels (critical, high, normal, low)
* Notification history with pagination (CPT)
* Queue system with rate limiting
* Auto‑hashtags for better organisation
* Role‑based notifications
* Encrypted settings & license management

= How It Works =
1. Install and activate the plugin
2. Go to **Messenger Notifier > Settings**
3. Enable your messenger (Bale or Eitaa)
4. Enter bot token and chat ID
5. Choose which events to receive
6. Save and test the connection

= Getting Your Bot Token =

**Bale:** Open [BotFather](https://ble.ir/botfather), create a bot and copy the token.

**Eitaa:** Visit [EitaaYar](https://eitaayar.ir), create a bot and copy the API token.

= Getting Your Chat ID =
Send a message to your bot, then visit:
* Bale: `https://tapi.bale.ai/bot[TOKEN]/getUpdates`
* Eitaa: `https://eitaayar.ir/api/[TOKEN]/getUpdates`

For channels or groups, add the bot as admin and look for a chat ID starting with `-`.

= Privacy =
All messages are sent directly to the messenger API. No data passes through third‑party servers. Tokens and settings are stored locally in your database.

== Installation ==
1. Upload the `mni-free` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to **Messenger Notifier > Settings** and configure your messenger.

== Frequently Asked Questions ==

= Is it really free? =
Yes. The core plugin will always be free. A Pro version adds advanced features.

= Can I use both Bale and Eitaa? =
The free version supports one messenger. The Pro version supports both simultaneously.

= Does it work with WooCommerce? =
Basic new‑order notifications are in the free version. Advanced features are in Pro.

= How secure is it? =
All data is sent directly to the messenger API. Pro version settings are encrypted with AES‑256‑CBC.

= Can I customise the message text? =
Custom templates with shortcodes are available in the Pro version.

== Screenshots ==
1. Main settings page – messenger configuration
2. Feature boxes grouped by category
3. Successful connection test
4. Sample notification in Bale
5. Sample notification in Eitaa

== Changelog ==
= 1.0.0 =
* Initial release
* Bale & Eitaa messengers
* Comment, user registration, post publish, update notifications
* WooCommerce new order notification
* Custom post type hashtag support
* Connection test
* Modern admin UI

== Upgrade Notice ==
= 1.0.0 =
Initial release.

== Credits ==
Developed by [SalehWeb](https://salehweb.ir)