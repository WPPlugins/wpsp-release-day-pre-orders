<?php
/**
 * Main plugin singleton.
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
 * Singleton that wires up every other class once WordPress has loaded all plugins.
 *
 * @since 1.0.0
 */
class Plugin {

	/**
	 * Sole instance of this class.
	 *
	 * @since 1.0.0
	 * @var   ?self
	 */
	private static ?self $instance = null;

	/**
	 * Constructor. Boots every subsystem.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		// WPSP Release Day Pre-Orders Pro does everything this plugin does and reads the same settings. While it is loaded this plugin
		// stays idle (no menu, hooks or front end); Pro deactivates it, with its own explanation, on the next admin page.
		if ( defined( 'WPSP_RELEASE_DAY_PRE_ORDERS_PRO_FILE' ) ) {
			return;
		}

		$product_meta = new Product_Meta();
		$storefront   = new Storefront();
		$release      = new Release();
		$settings     = new Settings();

		$product_meta->init_hooks();
		$storefront->init_hooks();
		$release->init_hooks();
		$settings->init_hooks();

		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPSP_RELEASE_DAY_PRE_ORDERS_FILE ), array( $this, 'plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
	}

	// No load_textdomain() method — deliberately. load_plugin_textdomain()
	// has been discouraged since WordPress 4.6 for plugins hosted on
	// WordPress.org: core auto-loads translations for a WordPress.org-hosted
	// plugin's own slug without any explicit call being needed.

	/**
	 * Returns the singleton instance, creating it if necessary.
	 *
	 * @since  1.0.0
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Tells WooCommerce this plugin works with High-Performance Order Storage
	 * and the block-based cart and checkout, so it isn't flagged as incompatible.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function declare_woocommerce_compatibility(): void {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WPSP_RELEASE_DAY_PRE_ORDERS_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WPSP_RELEASE_DAY_PRE_ORDERS_FILE, true );
	}

	/**
	 * Adds a "Settings" link to the plugin's row on the Plugins screen.
	 *
	 * @since  1.0.0
	 * @param  string[] $links Existing plugin action links.
	 * @return string[]
	 */
	public function plugin_action_links( array $links ): array {
		$url           = admin_url( 'admin.php?page=wpsp-release-day-pre-orders' );
		$settings_link = sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'wpsp-release-day-pre-orders' ) );
		array_splice( $links, 1, 0, $settings_link );

		return $links;
	}

	/**
	 * Adds a "Support" link to this plugin's row on the Plugins screen,
	 * pointing to its WordPress.org support forum.
	 *
	 * The {slug} segment is this plugin's own directory name, matching the
	 * wp.org convention (`wordpress.org/support/plugin/{slug}/`) ahead of
	 * the plugin's actual directory listing/approval — correct once listed
	 * under this slug, otherwise a dead link to fix post-approval.
	 *
	 * @since  1.1.0
	 * @param  string[] $links Existing row meta links.
	 * @param  string   $file  Plugin basename the links are being built for.
	 * @return string[]
	 */
	public function plugin_row_meta( array $links, string $file ): array {
		if ( plugin_basename( WPSP_RELEASE_DAY_PRE_ORDERS_FILE ) !== $file ) {
			return $links;
		}
		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://wordpress.org/support/plugin/wpsp-release-day-pre-orders/' ),
			esc_html__( 'Support', 'wpsp-release-day-pre-orders' )
		);
		return $links;
	}
}
