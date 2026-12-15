<?php
/**
 * Admin menu, Settings API registration and the settings page.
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
 * Renders the plugin's admin menu item and settings page.
 *
 * @since 1.0.0
 */
class Settings {

	/**
	 * Registers hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_woocommerce_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueues admin CSS on this plugin's own admin page only.
	 *
	 * @since  1.0.0
	 * @param  string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( 'toplevel_page_wpsp-release-day-pre-orders' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wpsp-release-day-pre-orders-admin', plugins_url( 'assets/css/wpsp-release-day-pre-orders-admin.css', WPSP_RELEASE_DAY_PRE_ORDERS_FILE ), array(), WPSP_RELEASE_DAY_PRE_ORDERS_VERSION );

		wp_enqueue_script( 'wpsp-release-day-pre-orders-admin', plugins_url( 'assets/js/wpsp-release-day-pre-orders-admin.js', WPSP_RELEASE_DAY_PRE_ORDERS_FILE ), array(), WPSP_RELEASE_DAY_PRE_ORDERS_VERSION, true );
	}

	/**
	 * Adds the top-level admin menu item.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function add_menu(): void {
		add_menu_page(
			__( 'WPSP Release Day Pre-Orders', 'wpsp-release-day-pre-orders' ),
			__( 'WPSP Release Day Pre-Orders', 'wpsp-release-day-pre-orders' ),
			'manage_options',
			'wpsp-release-day-pre-orders',
			array( $this, 'render_settings_page' ),
			'dashicons-calendar-alt',
			84
		);
	}

	/**
	 * Shows an admin notice when WooCommerce isn't active — this plugin has
	 * nothing to do without it.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function maybe_show_woocommerce_notice(): void {
		if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		// Only where an administrator is looking at the Plugins list or this plugin, not on every screen of the dashboard.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( 'plugins' !== $screen->id && false === strpos( $screen->id, 'wpsp-release-day-pre-orders' ) ) ) {
			return;
		}

		echo '<div class="notice notice-warning is-dismissible"><p>' .
			esc_html__( 'WPSP Release Day Pre-Orders requires WooCommerce to be installed and active. Products cannot be sold as pre-orders until then.', 'wpsp-release-day-pre-orders' ) .
			'</p></div>';
	}

	/**
	 * Registers the setting, its section and its fields.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			Config::OPTION_GROUP,
			Config::OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Validator::class, 'sanitize_settings' ),
				'default'           => Config::get_defaults(),
			)
		);

		add_settings_section(
			'wpsp_release_day_pre_orders_general_section',
			__( 'Storefront text and rules', 'wpsp-release-day-pre-orders' ),
			array( $this, 'render_section_intro' ),
			'wpsp-release-day-pre-orders'
		);

		$fields = array(
			'button_text'       => array( __( 'Button Text', 'wpsp-release-day-pre-orders' ), 'text', __( 'Replaces "Add to cart" on pre-order products.', 'wpsp-release-day-pre-orders' ) ),
			'notice_text'       => array( __( 'Notice Text', 'wpsp-release-day-pre-orders' ), 'text', __( 'Shown above the button. Use {date} for the release date.', 'wpsp-release-day-pre-orders' ) ),
			'block_mixed_carts' => array( __( 'Separate Carts', 'wpsp-release-day-pre-orders' ), 'checkbox', __( 'Do not allow pre-order and regular items in the same cart', 'wpsp-release-day-pre-orders' ) ),
		);

		foreach ( $fields as $key => $field ) {
			add_settings_field(
				'wpsp_release_day_pre_orders_' . $key,
				$field[0],
				array( $this, 'render_field' ),
				'wpsp-release-day-pre-orders',
				'wpsp_release_day_pre_orders_general_section',
				array(
					'label_for'   => 'wpsp-release-day-pre-orders-' . $key,
					'key'         => $key,
					'type'        => $field[1],
					'description' => $field[2],
				)
			);
		}
	}

	/**
	 * Explains where pre-orders are switched on.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_section_intro(): void {
		echo '<p>' . esc_html__( 'To sell a product as a pre-order, edit the product and tick "Pre-order" in the General tab (or on each variation), then choose a release date.', 'wpsp-release-day-pre-orders' ) . '</p>';
	}

	/**
	 * Renders one settings field.
	 *
	 * @since  1.0.0
	 * @param  array<string, string> $args Field arguments: key, type, description, label_for.
	 * @return void
	 */
	public function render_field( array $args ): void {
		$settings = Config::get_settings();
		$key      = $args['key'];
		$name     = Config::OPTION_SETTINGS . '[' . $key . ']';
		$id       = $args['label_for'];
		$value    = $settings[ $key ];

		if ( 'checkbox' === $args['type'] ) {
			printf(
				'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( ! empty( $value ), true, false ),
				esc_html( $args['description'] )
			);
			return;
		}

		printf( '<input type="text" id="%1$s" name="%2$s" class="regular-text" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
		echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
	}

	/**
	 * Renders the tabbed settings page — same tab chrome used across this
	 * ecosystem's other Free plugins (Settings | Support).
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wpsp-release-day-pre-orders' ) );
		}

		$tabs = array(
			'settings' => __( 'Settings', 'wpsp-release-day-pre-orders' ),
			'support'  => __( 'Support', 'wpsp-release-day-pre-orders' ),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab navigation, no state change.
		$requested   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$current_tab = isset( $tabs[ $requested ] ) ? $requested : 'settings';

		include plugin_dir_path( WPSP_RELEASE_DAY_PRE_ORDERS_FILE ) . 'includes/views/settings-page.php';
	}

	/**
	 * Renders the static Support tab content.
	 *
	 * @since  1.1.0
	 * @return void
	 */
	public function render_support_tab(): void {
		echo '<h2>' . esc_html__( 'Storefront text and rules', 'wpsp-release-day-pre-orders' ) . '</h2>';
		echo '<p>' . esc_html__( 'To sell a product as a pre-order, edit the product and tick "Pre-order" in the General tab (or on each variation), then choose a release date. Button text, notice text, and the separate-carts option are set on the Settings tab.', 'wpsp-release-day-pre-orders' ) . '</p>';
		echo '<h2>' . esc_html__( 'Need help?', 'wpsp-release-day-pre-orders' ) . '</h2>';
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: WordPress.org support forum URL for this plugin */
				__( 'Get help from the community on the <a href="%s" target="_blank" rel="noopener noreferrer">WordPress.org support forum</a>.', 'wpsp-release-day-pre-orders' ),
				'https://wordpress.org/support/plugin/wpsp-release-day-pre-orders/'
			),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		) . '</p>';
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: Pro upgrade link */
				__( 'Want faster support? %s customers get priority support — no forum wait.', 'wpsp-release-day-pre-orders' ),
				'<a href="https://wpsmallplugins.com/wpsp-release-day-pre-orders-pro" target="_blank" rel="noopener noreferrer"><strong>' . esc_html__( 'WPSP Release Day Pre-Orders Pro', 'wpsp-release-day-pre-orders' ) . '</strong></a>'
			),
			array(
				'a'      => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
				'strong' => array(),
			)
		) . '</p>';
	}
}
