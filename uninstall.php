<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WPSPReleaseDayPreOrders
 * @since   1.0.0
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// WPSP Release Day Pre-Orders Pro reads the same settings option, release cron and per-product
// and per-order meta, so they are only removed when Pro isn't installed —
// deleting the free plugin shouldn't wipe the data the Pro version is running on.
if ( ! file_exists( WP_PLUGIN_DIR . '/wpsp-release-day-pre-orders-pro/wpsp-release-day-pre-orders-pro.php' ) ) {
	delete_option( 'wpsp_release_day_pre_orders_settings' );
	wp_clear_scheduled_hook( 'wpsp_release_day_pre_orders/release_due' );

	$wpsp_release_day_pre_orders_hpos_table = $wpdb->prefix . 'wc_orders_meta';
	$wpsp_release_day_pre_orders_has_hpos   = $wpsp_release_day_pre_orders_hpos_table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpsp_release_day_pre_orders_hpos_table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- checking for the optional HPOS table.

	// The visible "Pre-order" flag on each order line lives in the order-item meta table.
	$wpdb->delete( $wpdb->prefix . 'woocommerce_order_itemmeta', array( 'meta_key' => '_wpsp_release_day_pre_orders_has_preorder' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- removing the plugin's own order-line meta.

	// Product meta lives in postmeta; order meta lives in postmeta or, with HPOS, wc_orders_meta.
	foreach ( array( '_wpsp_release_day_pre_orders_enabled', '_wpsp_release_day_pre_orders_release_ts', '_wpsp_release_day_pre_orders_released_ts', '_wpsp_release_day_pre_orders_has_preorder' ) as $wpsp_release_day_pre_orders_meta_key ) {
		delete_post_meta_by_key( $wpsp_release_day_pre_orders_meta_key );
		if ( $wpsp_release_day_pre_orders_has_hpos ) {
			$wpdb->delete( $wpsp_release_day_pre_orders_hpos_table, array( 'meta_key' => $wpsp_release_day_pre_orders_meta_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- removing the plugin's own order meta.
		}
	}
}
