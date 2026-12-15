<?php
/**
 * Plugin Name:       WPSP Release Day Pre-Orders
 * Plugin URI:        https://wpsmallplugins.com/wpsp-release-day-pre-orders
 * Description:       Lets WooCommerce customers pre-order a product before its release date.
 * Version:           1.3.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.8
 * WC tested up to:   11.3
 * Author:            WP Small Plugins
 * Author URI:        https://wpsmallplugins.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpsp-release-day-pre-orders
 *
 * @package WPSPReleaseDayPreOrders
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPSP_RELEASE_DAY_PRE_ORDERS_FILE', __FILE__ );
define( 'WPSP_RELEASE_DAY_PRE_ORDERS_VERSION', '1.3.2' );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-config.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-validator.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-pre-order.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-product-meta.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-storefront.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-release.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( \WPSPReleaseDayPreOrders\Release::class, 'schedule' ) );
register_deactivation_hook( __FILE__, array( \WPSPReleaseDayPreOrders\Release::class, 'unschedule' ) );

/**
 * Boots the plugin.
 *
 * @since  1.0.0
 * @return void
 */
function wpsp_release_day_pre_orders_init(): void {
	\WPSPReleaseDayPreOrders\Plugin::get_instance();
}
add_action( 'plugins_loaded', 'wpsp_release_day_pre_orders_init' );
