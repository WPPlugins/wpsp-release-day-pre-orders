<?php
/**
 * Centralized configuration constants.
 *
 * @package WPSPReleaseDayPreOrders
 * @since   1.0.0
 */

declare(strict_types=1);

namespace WPSPReleaseDayPreOrders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the option, meta and hook names shared across the plugin, and the default settings.
 *
 * @since 1.0.0
 */
class Config {

	/**
	 * Option name for the single settings array.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const OPTION_SETTINGS = 'wpsp_release_day_pre_orders_settings';

	/**
	 * Settings API option group.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const OPTION_GROUP = 'wpsp_release_day_pre_orders_settings_group';

	/**
	 * Product meta key: whether the product or variation is a pre-order ("yes" or "no").
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const META_ENABLED = '_wpsp_release_day_pre_orders_enabled';

	/**
	 * Product meta key: release time as a UTC unix timestamp.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const META_RELEASE = '_wpsp_release_day_pre_orders_release_ts';

	/**
	 * Product meta key: when the product was auto-released, as a UTC unix timestamp.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const META_RELEASED = '_wpsp_release_day_pre_orders_released_ts';

	/**
	 * Order and order-item meta key that flags a pre-order (holds the release timestamp on items).
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ORDER_META = '_wpsp_release_day_pre_orders_has_preorder';

	/**
	 * Cron hook that releases products whose release date has passed.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const RELEASE_HOOK = 'wpsp_release_day_pre_orders/release_due';

	/**
	 * Returns the default settings array.
	 *
	 * @since  1.0.0
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'button_text'       => __( 'Pre-order now', 'wpsp-release-day-pre-orders' ),
			'notice_text'       => __( 'Available on {date}.', 'wpsp-release-day-pre-orders' ),
			'block_mixed_carts' => true,
		);
	}

	/**
	 * Returns the saved settings merged over the defaults.
	 *
	 * @since  1.0.0
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		return wp_parse_args( get_option( self::OPTION_SETTINGS, array() ), self::get_defaults() );
	}
}
