<?php
/**
 * Settings page view — tabbed chrome matching this ecosystem's other Free
 * plugins' layout.
 *
 * Expects $tabs (array<string,string>) and $current_tab (string) to be set
 * by Settings::render_settings_page().
 *
 * @package WPSPReleaseDayPreOrders
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<div class="wpsp-release-day-pre-orders-settings-header">
		<img src="<?php echo esc_url( plugins_url( 'assets/icon.png', WPSP_RELEASE_DAY_PRE_ORDERS_FILE ) ); ?>" alt="" class="wpsp-release-day-pre-orders-settings-header__icon" />
		<h1 class="wpsp-release-day-pre-orders-settings-header__title"><?php echo esc_html( get_admin_page_title() ); ?></h1>
	</div>
	<hr class="wp-header-end" />
	<?php settings_errors(); ?>

	<?php // The upgrade line is shown on the first tab only, so it never follows the admin around the settings. ?>
	<?php if ( 'settings' === $current_tab ) : ?>
	<div class="wpsp-release-day-pre-orders-upgrade-banner">
		<strong><?php esc_html_e( 'Want more?', 'wpsp-release-day-pre-orders' ); ?></strong>
		<?php
		printf(
			/* translators: %s: upgrade link */
			esc_html__( 'Upgrade to %s for a pre-order price, per-product pre-order limits, a pre-orders list with CSV export, and automatic release emails.', 'wpsp-release-day-pre-orders' ),
			'<a href="https://wpsmallplugins.com/wpsp-release-day-pre-orders-pro" target="_blank" rel="noopener noreferrer"><strong>WPSP Release Day Pre-Orders Pro</strong></a>'
		);
		?>
	</div>
	<?php endif; ?>

	<div class="wpsp-release-day-pre-orders-settings-panel">
		<h2 class="nav-tab-wrapper">
			<?php
			foreach ( $tabs as $wpsp_release_day_pre_orders_tab_key => $wpsp_release_day_pre_orders_tab_label ) :
				$wpsp_release_day_pre_orders_tab_url = add_query_arg(
					array(
						'page' => 'wpsp-release-day-pre-orders',
						'tab'  => $wpsp_release_day_pre_orders_tab_key,
					),
					admin_url( 'admin.php' )
				);
				?>
				<a href="<?php echo esc_url( $wpsp_release_day_pre_orders_tab_url ); ?>" class="nav-tab<?php echo $current_tab === $wpsp_release_day_pre_orders_tab_key ? ' nav-tab-active' : ''; ?>">
					<?php echo esc_html( $wpsp_release_day_pre_orders_tab_label ); ?>
				</a>
			<?php endforeach; ?>
		</h2>

		<div class="wpsp-release-day-pre-orders-settings-panel__content">
			<?php if ( 'settings' === $current_tab ) : ?>
				<form method="post" action="options.php">
					<?php
					settings_fields( WPSPReleaseDayPreOrders\Config::OPTION_GROUP );
					do_settings_sections( 'wpsp-release-day-pre-orders' );
					submit_button();
					?>
				</form>
			<?php elseif ( 'support' === $current_tab ) : ?>
				<?php $this->render_support_tab(); ?>
			<?php endif; ?>
		</div>
	</div>
</div>
