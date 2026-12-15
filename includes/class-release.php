<?php
/**
 * Automatic release of products whose pre-order date has passed.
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
 * Turns a product back into a regular product once its release date has
 * passed, and tells other code (such as the Pro add-on) that it happened.
 *
 * Storefront behaviour never waits for this: {@see Pre_Order::is_active()}
 * compares the date directly. This cron only tidies the stored flag.
 *
 * @since 1.0.0
 */
class Release {

	/**
	 * How many products one cron run releases.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const BATCH_SIZE = 50;

	/**
	 * Registers hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_action( Config::RELEASE_HOOK, array( $this, 'run' ) );
		add_action( 'admin_init', array( self::class, 'schedule' ) );
	}

	/**
	 * Schedules the hourly release check if it isn't already scheduled.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( Config::RELEASE_HOOK ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'hourly', Config::RELEASE_HOOK );
		}
	}

	/**
	 * Removes the scheduled release check.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function unschedule(): void {
		// Pro schedules and uses the very same release event. When this plugin switches itself off because
		// Pro was activated, clearing it here would remove Pro's schedule too.
		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'wpsp-release-day-pre-orders-pro/wpsp-release-day-pre-orders-pro.php' ) ) {
			return;
		}

		wp_clear_scheduled_hook( Config::RELEASE_HOOK );
	}

	/**
	 * Releases one batch of due products and variations.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function run(): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$ids = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => 'any',
				'posts_per_page' => self::BATCH_SIZE,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, bounded set of flagged products.
					'relation' => 'AND',
					array(
						'key'   => Config::META_ENABLED,
						'value' => 'yes',
					),
					array(
						'key'     => Config::META_RELEASE,
						'value'   => time(),
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		foreach ( $ids as $id ) {
			try {
				$this->release( (int) $id );
			} catch ( \Throwable $error ) {
				// One product that cannot be saved (a duplicate SKU, say) must not stop the others, and must not be
				// first in line again on every run: switch its flag off by hand and log why.
				update_post_meta( (int) $id, Config::META_ENABLED, 'no' );
				wc_get_logger()->error( sprintf( 'Pre-order release failed for product %d: %s', (int) $id, $error->getMessage() ), array( 'source' => 'wpsp-release-day-pre-orders' ) );
			}
		}

		// More may be due than one batch covers; come back soon rather than waiting an hour. The hourly
		// event is always already queued while this runs, so asking whether one exists would always say yes.
		if ( count( $ids ) >= self::BATCH_SIZE ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, Config::RELEASE_HOOK );
		}
	}

	/**
	 * Releases a single product or variation.
	 *
	 * @since  1.0.0
	 * @param  int $id Product or variation ID.
	 * @return void
	 */
	private function release( int $id ): void {
		$product = wc_get_product( $id );

		if ( ! $product instanceof \WC_Product ) {
			// The product is gone; drop the flag so it can't be picked up again on every run.
			delete_post_meta( $id, Config::META_ENABLED );
			return;
		}

		$timestamp = Pre_Order::get_release_timestamp( $product );

		$product->update_meta_data( Config::META_ENABLED, 'no' );
		$product->update_meta_data( Config::META_RELEASED, $timestamp );
		$product->save();

		wc_delete_product_transients( $product->get_parent_id() ? $product->get_parent_id() : $id );

		/**
		 * Fires after a pre-order product or variation has been released.
		 *
		 * @since 1.0.0
		 * @param int $id        ID of the released product or variation.
		 * @param int $parent_id ID of the parent product for a variation, or 0.
		 */
		do_action( 'wpsp_release_day_pre_orders/product_released', $id, $product->get_parent_id() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- slash format is this ecosystem's custom-hook naming rule.
	}
}
