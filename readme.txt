=== WPSP Release Day Pre-Orders ===
Contributors: wpsmallplugins
Tags: woocommerce, pre-order, release date, coming soon, upcoming products
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lets WooCommerce customers pre-order a product before its release date. The product becomes a regular product automatically on that date.

== Description ==

**WPSP Release Day Pre-Orders** turns any WooCommerce product, or any single variation, into a pre-order with one tick and a release date. Customers can buy it before it is available, and on the release date it becomes a regular product without you doing anything.

= Features =
* **Pre-order switch and release date** on every simple product and on each variation of a variable product
* **Buyable even when out of stock** — a pre-order product can be added to the cart with a stock quantity of zero
* **Customer-facing labels** — the add-to-cart button says "Pre-order now" and a notice shows "Available on {date}". Both texts are editable
* **Automatic release** — on the release date the product goes back to normal. This is checked whenever the product is viewed and tidied up by an hourly background task, so nothing depends on the task running on time
* **Clear cart and orders** — the release date is shown in the cart and checkout, and every pre-order line on an order (and in its emails) is labelled "Pre-order"
* **Separate carts** — optionally keep pre-order items and regular items out of the same cart, so an order does not wait on a product that has not arrived
* Works with the classic and the block-based cart and checkout, and with High-Performance Order Storage
* No third-party services, no tracking, nothing sent off your site
* Requires WooCommerce — this plugin has nothing to do without it

= What it does not do =
WPSP Release Day Pre-Orders takes full payment when the customer orders. It does not take deposits, charge later, or charge automatically on release, because those depend on your payment gateway.

= Upgrade to Pro =
**WPSP Release Day Pre-Orders Pro** adds a pre-order price that ends on release day, a limit on how many pre-orders each product accepts, and a pre-orders list with CSV export and an email to your customers when their product is released.

== Installation ==

1. Upload the `wpsp-release-day-pre-orders` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress (requires WooCommerce to already be active)
3. Edit a product, open **Product data → General**, tick **Pre-order** and choose a release date. For a variable product, do this on the variation instead
4. Optional: go to **WPSP Release Day Pre-Orders** in the admin menu to change the button and notice text

== Frequently Asked Questions ==

= Does this require WooCommerce? =
Yes. Pre-orders only make sense for products in a WooCommerce store, so the plugin does nothing without it.

= Do I need to set the product to "out of stock"? =
No. While a product is a pre-order it can be bought whatever its stock status or quantity. After the release date it follows its normal stock settings again.

= What happens on the release date? =
The product stops being a pre-order and becomes a regular product. Orders already placed keep their "Pre-order" label. The release date is midnight at the start of that day in your site's time zone.

= Can customers pay a deposit, or pay when the product ships? =
No. Pre-orders are paid in full at checkout, like any other order. Deposits and charging later depend on the payment gateway, so this plugin leaves them out on purpose.

= Can a customer buy a pre-order and an in-stock product together? =
Not by default: mixed carts are refused so an in-stock item does not wait on a pre-order. You can allow mixed carts under **WPSP Release Day Pre-Orders** in the admin menu.

= Does this work with the block-based cart and checkout? =
Yes, and with High-Performance Order Storage.

= Is this plugin Multisite compatible? =
No, WPSP Release Day Pre-Orders is designed for single-site use only.

= Where can I get support? =
Ask on the [WordPress.org support forum](https://wordpress.org/support/plugin/wpsp-release-day-pre-orders/) — the Support tab in the plugin's own settings links there too. WPSP Release Day Pre-Orders Pro customers get priority support instead of the forum queue.

== Screenshots ==

1. A pre-order product page, with the release date and the "Pre-order now" button
2. The pre-order switch and release date in the product's General tab
3. Settings page — button text, notice text and the separate-carts option

== Changelog ==

= 1.3.2 =
* Initial release on WordPress.org.
