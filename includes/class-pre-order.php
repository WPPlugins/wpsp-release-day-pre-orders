<?php
/**
 * Pre-order state helpers.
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
 * Answers "is this product a pre-order right now?" in one place, so every
 * caller agrees and nothing depends on the release cron having run yet.
 *
 * @since 1.0.0
 */
class Pre_Order {

	/**
	 * Whether the product or variation is currently a pre-order: switched on,
	 * with a release date that is still in the future.
	 *
	 * The date is compared at read time rather than trusting the switch alone,
	 * so a late release cron never leaves a product stuck in pre-order state.
	 *
	 * @since  1.0.0
	 * @param  \WC_Product $product Product or variation.
	 * @return bool
	 */
	public static function is_active( \WC_Product $product ): bool {
		if ( 'yes' !== $product->get_meta( Config::META_ENABLED ) ) {
			return false;
		}

		return self::get_release_timestamp( $product ) > time();
	}

	/**
	 * Returns the release time of a product or variation.
	 *
	 * @since  1.0.0
	 * @param  \WC_Product $product Product or variation.
	 * @return int UTC unix timestamp, or 0 when none is set.
	 */
	public static function get_release_timestamp( \WC_Product $product ): int {
		return (int) $product->get_meta( Config::META_RELEASE );
	}

	/**
	 * Formats a timestamp using the site's date format and timezone.
	 *
	 * @since  1.0.0
	 * @param  int $timestamp UTC unix timestamp.
	 * @return string
	 */
	public static function format_date( int $timestamp ): string {
		return wp_date( get_option( 'date_format' ), $timestamp );
	}

	/**
	 * Returns the customer-facing notice for a pre-order product, with {date}
	 * replaced by its release date.
	 *
	 * @since  1.0.0
	 * @param  \WC_Product $product Product or variation.
	 * @return string Plain text, not yet escaped.
	 */
	public static function get_notice( \WC_Product $product ): string {
		$settings = Config::get_settings();

		return str_replace( '{date}', self::format_date( self::get_release_timestamp( $product ) ), (string) $settings['notice_text'] );
	}
}
