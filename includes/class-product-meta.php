<?php
/**
 * Pre-order fields on the product edit screen.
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
 * Adds the "Pre-order" switch and release date to simple products and to each
 * variation, and saves them as product meta.
 *
 * @since 1.0.0
 */
class Product_Meta {

	/**
	 * Registers hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_simple_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_simple_fields' ) );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'render_variation_fields' ), 10, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( $this, 'save_variation_fields' ), 10, 2 );
	}

	/**
	 * Renders the fields in the General tab of a simple product.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_simple_fields(): void {
		global $product_object;

		$timestamp = $product_object instanceof \WC_Product ? Pre_Order::get_release_timestamp( $product_object ) : 0;

		echo '<div class="options_group show_if_simple">';

		woocommerce_wp_checkbox(
			array(
				'id'          => Config::META_ENABLED,
				'label'       => __( 'Pre-order', 'wpsp-release-day-pre-orders' ),
				'description' => __( 'Sell this product as a pre-order until its release date.', 'wpsp-release-day-pre-orders' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_wpsp_release_day_pre_orders_release_date',
				'label'       => __( 'Release date', 'wpsp-release-day-pre-orders' ),
				'type'        => 'date',
				'value'       => $timestamp > 0 ? wp_date( 'Y-m-d', $timestamp ) : '',
				'desc_tip'    => true,
				'description' => __( 'Customers can pre-order until this date (site time zone). The product then becomes a regular product automatically.', 'wpsp-release-day-pre-orders' ),
			)
		);

		$this->render_stock_hint( $product_object instanceof \WC_Product ? $product_object : null );

		echo '</div>';
	}

	/**
	 * Warns, on a store that hides out-of-stock products, that an out-of-stock pre-order will vanish from the shop pages.
	 *
	 * Buyability is decided when the page is built, but the "hide out of stock items" setting works from the stored
	 * stock status, so the product must not be stored as out of stock to stay in the catalogue.
	 *
	 * @since  1.3.2
	 * @param  \WC_Product|null $product The product being edited, if it exists yet.
	 * @return void
	 */
	private function render_stock_hint( ?\WC_Product $product ): void {
		if ( 'yes' !== get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			return;
		}

		if ( $product instanceof \WC_Product && 'outofstock' !== $product->get_stock_status( 'edit' ) ) {
			return;
		}

		echo '<p class="description">' . esc_html__( 'Your store hides out-of-stock products from the shop pages. Set this product\'s stock status to "On backorder" (Inventory tab) so the pre-order stays listed.', 'wpsp-release-day-pre-orders' ) . '</p>';
	}

	/**
	 * Saves the fields of a simple product.
	 *
	 * Runs on WooCommerce's own product-save action, after it has verified
	 * its nonce and the user's capability.
	 *
	 * @since  1.0.0
	 * @param  \WC_Product $product The product being saved.
	 * @return void
	 */
	public function save_simple_fields( \WC_Product $product ): void {
		if ( ! $product->is_type( 'simple' ) ) {
			// A simple product that was turned into a variable one keeps its old flag; only its variations
			// carry pre-orders now, so a leftover flag on the parent would make it look like a pre-order.
			if ( 'yes' === $product->get_meta( Config::META_ENABLED ) ) {
				$product->update_meta_data( Config::META_ENABLED, 'no' );
			}
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies its nonce before this hook fires.
		$enabled = isset( $_POST[ Config::META_ENABLED ] );
		$date    = isset( $_POST['_wpsp_release_day_pre_orders_release_date'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpsp_release_day_pre_orders_release_date'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$this->apply( $product, $enabled, $date );
	}

	/**
	 * Renders the fields for one variation.
	 *
	 * @since  1.0.0
	 * @param  int      $loop           Position of the variation in the list.
	 * @param  array    $variation_data Variation data (unused).
	 * @param  \WP_Post $variation      The variation post.
	 * @return void
	 */
	public function render_variation_fields( $loop, $variation_data, $variation ): void {
		$product   = wc_get_product( $variation->ID );
		$timestamp = $product instanceof \WC_Product ? Pre_Order::get_release_timestamp( $product ) : 0;
		$enabled   = $product instanceof \WC_Product ? (string) $product->get_meta( Config::META_ENABLED ) : 'no';

		woocommerce_wp_checkbox(
			array(
				'id'            => Config::META_ENABLED . $loop,
				'name'          => Config::META_ENABLED . '[' . $loop . ']',
				'value'         => $enabled,
				'label'         => __( 'Pre-order', 'wpsp-release-day-pre-orders' ),
				'description'   => __( 'Sell this variation as a pre-order', 'wpsp-release-day-pre-orders' ),
				'wrapper_class' => 'form-row form-row-first',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'            => '_wpsp_release_day_pre_orders_release_date' . $loop,
				'name'          => '_wpsp_release_day_pre_orders_release_date[' . $loop . ']',
				'value'         => $timestamp > 0 ? wp_date( 'Y-m-d', $timestamp ) : '',
				'label'         => __( 'Release date', 'wpsp-release-day-pre-orders' ),
				'type'          => 'date',
				'wrapper_class' => 'form-row form-row-last',
			)
		);
	}

	/**
	 * Saves the fields of one variation.
	 *
	 * @since  1.0.0
	 * @param  \WC_Product_Variation $variation The variation being saved.
	 * @param  int                   $index     Position of the variation in the submitted list.
	 * @return void
	 */
	public function save_variation_fields( $variation, $index ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies its nonce before this hook fires.
		// The simple-product fields share these names, so a field can arrive as a plain string; only an array has one value per variation.
		$posted  = static function ( string $key ) use ( $index ): ?string {
			if ( ! isset( $_POST[ $key ] ) || ! is_array( $_POST[ $key ] ) || ! isset( $_POST[ $key ][ $index ] ) ) {
				return null;
			}

			return sanitize_text_field( wp_unslash( (string) $_POST[ $key ][ $index ] ) );
		};
		$enabled = null !== $posted( Config::META_ENABLED );
		$date    = $posted( '_wpsp_release_day_pre_orders_release_date' ) ?? '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$this->apply( $variation, $enabled, $date );
	}

	/**
	 * Validates and stores the pre-order fields on a product or variation.
	 *
	 * A pre-order without a usable future date would either never start or
	 * end immediately, so it is switched off and the merchant is told why.
	 *
	 * @since  1.0.0
	 * @param  \WC_Product $product Product or variation.
	 * @param  bool        $enabled Whether the pre-order switch was ticked.
	 * @param  string      $date    Submitted release date (YYYY-MM-DD).
	 * @return void
	 */
	private function apply( \WC_Product $product, bool $enabled, string $date ): void {
		$timestamp = Validator::date_to_timestamp( $date );

		// A pre-order whose date has just passed, saved before the hourly release run has tidied it up, is
		// still flagged and keeps its date: switching it off here would stop it ever being released.
		// Only a new or changed date has to be in the future.
		$just_ended = $enabled && $timestamp > 0 && $timestamp <= time()
			&& 'yes' === $product->get_meta( Config::META_ENABLED ) && Pre_Order::get_release_timestamp( $product ) === $timestamp;

		if ( $enabled && ! $just_ended && $timestamp <= time() ) {
			\WC_Admin_Meta_Boxes::add_error(
				sprintf(
					/* translators: %s: product name */
					__( 'Pre-order was not enabled for "%s": choose a release date in the future.', 'wpsp-release-day-pre-orders' ),
					$product->get_name()
				)
			);
			$enabled = false;
		}

		$product->update_meta_data( Config::META_ENABLED, $enabled ? 'yes' : 'no' );

		if ( $timestamp > 0 ) {
			$product->update_meta_data( Config::META_RELEASE, $timestamp );
		} else {
			$product->delete_meta_data( Config::META_RELEASE );
		}
	}
}
