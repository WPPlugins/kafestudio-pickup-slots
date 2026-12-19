=== Kafé Pickup & Delivery Time Slots for WooCommerce ===
Contributors: fabiendst
Tags: pickup, time slots, delivery date, click and collect, order deadline
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customers pick a pickup or delivery time slot at checkout. Opening hours, order deadline (e.g. 8:45 am today), closing days. Block checkout ready.

== Description ==

Caterers, bakeries, cheese shops, greengrocers and farmers have constraints WooCommerce does not know about. Without an order deadline and closing days, they end up refusing orders by hand.

This plugin adds a simple time slot choice to the WooCommerce checkout:

* **Pickup time slots per weekday**: one or more opening periods per day (e.g. 9:00–12:30 and 15:00–19:00), split into slots of 15, 30, 60 minutes… or not split at all.
* **Several pickup points** (shop, market, partner store), each with its own address and opening hours: customers choose the place, then the time.
* **Order deadline**: "orders for a day close at 8:45 the same day", or "at 18:00 the day before". Plus a minimum preparation time between the order and the slot.
* **Closing days and holidays**: no slot is offered on these days.
* **Time slot everywhere**: in the order, in a new column of the orders list (filter by today or tomorrow), on the thank-you page, in the customer account and in the order emails.
* **Change a slot** from the order screen when a customer calls.
* **Block checkout and classic checkout** both supported, and HPOS (High-Performance Order Storage) compatible.
* **For pickup or for your own deliveries**: ask for a slot on every order, or only when the customer chooses "Local pickup" (if you also ship parcels).
* A live preview shows what customers can choose right now.
* Ready for translation, with the time format of each language ("9:00 am – 12:30 pm", "9 h – 12 h 30" in French, "9:00 – 12:30").

= Pro version =

A separate Pro plugin (from €59/year, not hosted on WordPress.org) adds:

* **Maximum number of orders per slot**: a full slot is no longer offered, the last places are shown.
* **Delivery areas by postcode**, each with its own fee, minimum order and delivery hours.
* **Daily production list**: total quantities to prepare per product, then orders by pickup point and slot. Printable, exportable to Excel, and emailed every day after your deadline.
* **Rules per product**: "order this cake 48 hours ahead", "this bread on Saturdays only".
* A step-by-step setup guide.

Nothing in the free version is locked or limited.

== Installation ==

1. Install and activate the plugin (WooCommerce must be active).
2. Go to WooCommerce › Time slots.
3. Set your opening hours, add your other pickup points if you have some, then your ordering rules (deadline, preparation time) and your closing days.
4. Place a test order: the time slot choice appears at checkout, under the shipping options.

== Frequently Asked Questions ==

= Does it work with the new block checkout? =

Yes. The time slot choice appears in the block checkout and in the classic checkout (shortcode), and the slot is checked again on the server when the order is placed.

= I also ship parcels. Will customers be asked for a pickup time? =

Not if you choose "Only when the customer chooses Local pickup" in WooCommerce › Time slots › Ordering rules.

= How does the order deadline work? =

With "orders close at 08:45 the same day", a customer ordering at 08:44 can still choose today; at 08:45 the first day offered is the next opening day. With "18:00 the day before", orders for Tuesday close on Monday at 18:00.

= Which time zone is used? =

The one set in Settings › General › Timezone.

= Can the plugin use a different language from my site? =

Yes. In WooCommerce › Time slots › Ordering rules, "Plugin language" can follow the site language (default), be English, or be any language whose translation of the plugin is installed on your site (translations come from translate.wordpress.org). It applies to the settings, the checkout, order details and emails.

= Is my data kept if I uninstall? =

Time slots stay on your orders. The plugin settings are kept too, in case you reinstall it.

== Screenshots ==

1. Customers pick a pickup day and time in the block checkout (the classic checkout works too).
2. Opening hours per weekday, split into 30-minute slots, with a live preview of what customers can choose.
3. Time slot column in the orders list, filterable by day.
4. Pro: the daily production list, with total quantities to prepare and orders by place and time.
5. Pro: delivery areas by postcode, each with its fee, minimum order and delivery hours.
6. What the separate Pro version adds, and how to switch to it.

== External services ==

This plugin does not connect to any external service and sends no data anywhere.

The "Time slots Pro" admin page only contains links, opened if you click them: the Freemius checkout page to buy the separate Pro plugin (https://checkout.freemius.com/) and the Freemius customer area (https://users.freemius.com/). Freemius terms: https://freemius.com/terms/ – privacy policy: https://freemius.com/privacy/.

== Changelog ==

= 1.0.0 =
* First stable release. Same features as 0.1.6, no functional change.

= 0.1.6 =
* Maintenance release for the separate Pro plugin (Freemius SDK 2.13.5). No change in this plugin.

= 0.1.5 =
* Translation files are no longer bundled: translations come from translate.wordpress.org. "Plugin language" lists the languages whose translation is installed.
* Product notice time is no longer part of the free code (it belonged to the separate Pro plugin).

= 0.1.4 =
* Several pickup points are now part of the free plugin (new "Pickup points" tab).
* The "Time slots Pro" page no longer stores a license key: it only describes the separate Pro plugin.
* Admin styles are loaded with wp_enqueue_style; the classic checkout checks the WooCommerce checkout nonce.

= 0.1.3 =
* Spanish, German and Italian translations.
* "Plugin language" setting: Español, Deutsch and Italiano added. Times follow the language (9:30 am, 9 h 30, 9:30).
* Sites in a regional variant (es_MX, de_AT, de_CH, fr_CA, it_CH…) use the included translation of their language.

= 0.1.2 =
* Plugin renamed "Kafé Pickup & Delivery Time Slots for WooCommerce".

= 0.1.1 =
* New "Plugin language" setting: site language (default), English or French, for settings, checkout, order details and emails.
* Day and month names follow the plugin language.
* French translation file readable by every WordPress version.
* Tested with WooCommerce 11.3 and Plugin Check.

= 0.1.0 =
* First version: pickup time slots per weekday, order deadline, preparation time, closing days, block and classic checkout, HPOS.
