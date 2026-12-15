<?php
/**
 * Front-end behaviour: purchasability, button text, notices, cart rules and order flags.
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
 * Makes pre-order products buyable, labels them for the shopper, keeps them
 * out of mixed carts, and marks them on the resulting order.
 *
 * @since 1.0.0
 */
class Storefront {

	/**
	 * Registers hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_filter( 'woocommerce_product_is_in_stock', array( $this, 'filter_in_stock' ), 10, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( $this, 'filter_backorders' ), 10, 3 );
		add_filter( 'woocommerce_get_availability', array( $this, 'filter_availability' ), 10, 2 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'filter_button_text' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'filter_loop_button_text' ), 10, 2 );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_notice' ) );
		add_filter( 'woocommerce_available_variation', array( $this, 'add_variation_data' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 4 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'validate_cart' ) );
		add_filter( 'woocommerce_get_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'flag_order_item' ), 10, 4 );
		add_filter( 'woocommerce_order_is_download_permitted', array( $this, 'filter_download_permitted' ), 10, 2 );
	}

	/**
	 * Reports a pre-order product as in stock so it can be added to the cart
	 * even while its stock status is "out of stock".
	 *
	 * @since  1.0.0
	 * @param  bool        $in_stock Whether WooCommerce considers the product in stock.
	 * @param  \WC_Product $product  The product.
	 * @return bool
	 */
	public function filter_in_stock( $in_stock, $product ): bool {
		if ( $product instanceof \WC_Product && Pre_Order::is_active( $product ) ) {
			return true;
		}

		return (bool) $in_stock;
	}

	/**
	 * Allows pre-orders beyond the stock quantity, which is usually zero
	 * before the product arrives.
	 *
	 * @since  1.0.0
	 * @param  bool        $allowed    Whether backorders are allowed.
	 * @param  int         $product_id Product ID.
	 * @param  \WC_Product $product    The product.
	 * @return bool
	 */
	public function filter_backorders( $allowed, $product_id, $product = null ): bool {
		if ( $product instanceof \WC_Product && Pre_Order::is_active( $product ) ) {
			return true;
		}

		return (bool) $allowed;
	}

	/**
	 * Drops the stock line ("Out of stock", "Available on backorder") for a
	 * pre-order; the pre-order notice replaces it.
	 *
	 * @since  1.0.0
	 * @param  array       $availability Availability text and CSS class.
	 * @param  \WC_Product $product      The product.
	 * @return array
	 */
	public function filter_availability( $availability, $product ): array {
		if ( $product instanceof \WC_Product && Pre_Order::is_active( $product ) ) {
			return array(
				'availability' => '',
				'class'        => 'pre-order',
			);
		}

		return (array) $availability;
	}

	/**
	 * Holds back the downloads of an order that contains a pre-order which has not been released yet.
	 *
	 * WooCommerce marks an order of virtual, downloadable products as completed the moment it is paid and
	 * shows the download links at once, which would hand the file over before the release date. Every place
	 * that shows or serves a download (emails, the order page, My Account, the download link itself) asks
	 * the order, so answering "not yet" here is enough. From the release date on, the order answers as usual.
	 *
	 * @since  1.3.2
	 * @param  bool            $permitted Whether WooCommerce permits downloads for the order.
	 * @param  \WC_Order|mixed $order     The order.
	 * @return bool
	 */
	public function filter_download_permitted( $permitted, $order ): bool {
		if ( ! $permitted || ! $order instanceof \WC_Order ) {
			return (bool) $permitted;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product || ! $item->get_meta( Config::ORDER_META ) ) {
				continue;
			}

			$product = $item->get_product();
			if ( $product instanceof \WC_Product && Pre_Order::is_active( $product ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Replaces the add-to-cart button text on a single pre-order product page.
	 *
	 * @since  1.0.0
	 * @param  string      $text    Current button text.
	 * @param  \WC_Product $product The product.
	 * @return string
	 */
	public function filter_button_text( $text, $product ): string {
		if ( $product instanceof \WC_Product && Pre_Order::is_active( $product ) ) {
			return (string) Config::get_settings()['button_text'];
		}

		return (string) $text;
	}

	/**
	 * Replaces the button text in shop listings, for simple products only —
	 * a variable product still says "Select options".
	 *
	 * @since  1.0.0
	 * @param  string      $text    Current button text.
	 * @param  \WC_Product $product The product.
	 * @return string
	 */
	public function filter_loop_button_text( $text, $product ): string {
		if ( $product instanceof \WC_Product && $product->is_type( 'simple' ) ) {
			return $this->filter_button_text( $text, $product );
		}

		return (string) $text;
	}

	/**
	 * Prints the "Available on {date}" notice above the add-to-cart button of
	 * a simple pre-order product.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_notice(): void {
		global $product;

		if ( $product instanceof \WC_Product && Pre_Order::is_active( $product ) ) {
			echo '<p class="wpsp-release-day-pre-orders-notice">' . esc_html( Pre_Order::get_notice( $product ) ) . '</p>';
		}
	}

	/**
	 * Adds the notice and button text to a variation's data, so the script can
	 * show them when the shopper picks that variation.
	 *
	 * @since  1.0.0
	 * @param  array                 $data      Variation data sent to the browser.
	 * @param  \WC_Product           $variable_product The variable product (unused).
	 * @param  \WC_Product_Variation $variation The variation.
	 * @return array
	 */
	public function add_variation_data( $data, $variable_product, $variation ): array {
		$data = (array) $data;

		if ( $variation instanceof \WC_Product && Pre_Order::is_active( $variation ) ) {
			$data['wpsp_release_day_pre_orders_notice'] = Pre_Order::get_notice( $variation );
			$data['wpsp_release_day_pre_orders_button'] = (string) Config::get_settings()['button_text'];
		}

		return $data;
	}

	/**
	 * Loads the small stylesheet on product pages, and the variation script on
	 * variable products only.
	 *
	 * WooCommerce's global $product isn't set yet when scripts are enqueued,
	 * so the queried object is used to find the product.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! function_exists( 'is_product' ) ) {
			return;
		}

		// Shop and category pages get the script too: a quick view opens a variable product there.
		if ( ! is_product() ) {
			if ( is_shop() || is_product_taxonomy() ) {
				wp_enqueue_script( 'wpsp-release-day-pre-orders', plugins_url( 'assets/js/wpsp-release-day-pre-orders.js', WPSP_RELEASE_DAY_PRE_ORDERS_FILE ), array( 'jquery' ), WPSP_RELEASE_DAY_PRE_ORDERS_VERSION, true );
			}
			return;
		}

		wp_enqueue_style( 'wpsp-release-day-pre-orders', plugins_url( 'assets/css/wpsp-release-day-pre-orders.css', WPSP_RELEASE_DAY_PRE_ORDERS_FILE ), array(), WPSP_RELEASE_DAY_PRE_ORDERS_VERSION );

		$product = wc_get_product( get_queried_object_id() );
		if ( $product instanceof \WC_Product && $product->is_type( 'variable' ) ) {
			wp_enqueue_script( 'wpsp-release-day-pre-orders', plugins_url( 'assets/js/wpsp-release-day-pre-orders.js', WPSP_RELEASE_DAY_PRE_ORDERS_FILE ), array( 'jquery' ), WPSP_RELEASE_DAY_PRE_ORDERS_VERSION, true );
		}
	}

	/**
	 * Refuses to add a pre-order to a cart of regular items, or the reverse,
	 * when mixed carts are switched off.
	 *
	 * @since  1.0.0
	 * @param  bool $passed       Whether validation has passed so far.
	 * @param  int  $product_id   Product ID.
	 * @param  int  $quantity     Quantity being added.
	 * @param  int  $variation_id Variation ID, or 0.
	 * @return bool
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity = 1, $variation_id = 0 ): bool {
		if ( ! $passed || ! $this->should_block_mixed() || WC()->cart->is_empty() ) {
			return (bool) $passed;
		}

		$product = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $product instanceof \WC_Product ) {
			return (bool) $passed;
		}

		if ( $this->cart_has_state( ! Pre_Order::is_active( $product ) ) ) {
			wc_add_notice( $this->mixed_cart_message(), 'error' );
			return false;
		}

		return true;
	}

	/**
	 * Catches a mixed cart that got past the add-to-cart check, for example
	 * because a product's release date passed while it sat in the cart.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function validate_cart(): void {
		if ( ! $this->should_block_mixed() || ! $this->cart_has_state( true ) || ! $this->cart_has_state( false ) ) {
			return;
		}

		if ( ! wc_has_notice( $this->mixed_cart_message(), 'error' ) ) {
			wc_add_notice( $this->mixed_cart_message(), 'error' );
		}
	}

	/**
	 * Shows the release date under a pre-order's name in the cart and checkout.
	 *
	 * @since  1.0.0
	 * @param  array $item_data Extra data lines for the cart item.
	 * @param  array $cart_item The cart item.
	 * @return array
	 */
	public function add_cart_item_data( $item_data, $cart_item ): array {
		$item_data = (array) $item_data;

		if ( isset( $cart_item['data'] ) && $cart_item['data'] instanceof \WC_Product && Pre_Order::is_active( $cart_item['data'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Pre-order', 'wpsp-release-day-pre-orders' ),
				'value' => Pre_Order::get_notice( $cart_item['data'] ),
			);
		}

		return $item_data;
	}

	/**
	 * Flags a pre-order on the order: a visible line on the item (which
	 * WooCommerce also prints in emails) and hidden meta for later use.
	 *
	 * @since  1.0.0
	 * @param  \WC_Order_Item_Product $item          The order line item.
	 * @param  string                 $cart_item_key Cart item key (unused).
	 * @param  array                  $values        The cart item.
	 * @param  \WC_Order              $order         The order being built.
	 * @return void
	 */
	public function flag_order_item( $item, $cart_item_key, $values, $order ): void {
		if ( ! isset( $values['data'] ) || ! $values['data'] instanceof \WC_Product || ! Pre_Order::is_active( $values['data'] ) ) {
			return;
		}

		$item->add_meta_data( __( 'Pre-order', 'wpsp-release-day-pre-orders' ), Pre_Order::get_notice( $values['data'] ) );
		$item->add_meta_data( Config::ORDER_META, Pre_Order::get_release_timestamp( $values['data'] ) );
		$order->update_meta_data( Config::ORDER_META, 'yes' );
	}

	/**
	 * Whether pre-order and regular items must stay in separate carts.
	 *
	 * @since  1.0.0
	 * @return bool
	 */
	private function should_block_mixed(): bool {
		return ! empty( Config::get_settings()['block_mixed_carts'] ) && WC()->cart instanceof \WC_Cart;
	}

	/**
	 * Whether the cart holds at least one item in the given state.
	 *
	 * @since  1.0.0
	 * @param  bool $preorder True to look for pre-order items, false for regular items.
	 * @return bool
	 */
	private function cart_has_state( bool $preorder ): bool {
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( isset( $cart_item['data'] ) && $cart_item['data'] instanceof \WC_Product && Pre_Order::is_active( $cart_item['data'] ) === $preorder ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns the error shown when a cart would mix pre-orders and regular items.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	private function mixed_cart_message(): string {
		return __( 'Pre-order items cannot be bought together with regular items. Please check out one type at a time.', 'wpsp-release-day-pre-orders' );
	}
}
