<?php
/**
 * Plugin Name:          Kafé Pickup & Delivery Time Slots for WooCommerce
 * Description:          Let customers choose a pickup time slot at checkout. Opening hours per weekday, order deadline (e.g. order before 8:45 am for the same day), closing days and holidays. Works with the block checkout and the classic checkout.
 * Version:              0.1.5
 * Author:               Kafé Studio
 * Author URI:           https://kafestudio.fr
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          kafestudio-pickup-slots
 * Requires at least:    6.4
 * Requires PHP:         8.0
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.6
 * WC tested up to:      11.3
 */

defined( 'ABSPATH' ) || exit;

define( 'KSPS_VERSION', '0.1.5' );
define( 'KSPS_FILE', __FILE__ );
define( 'KSPS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KSPS_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'KafeStudio\\PickupSlots\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$file = KSPS_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action( 'plugins_loaded', [ \KafeStudio\PickupSlots\Plugin::class, 'boot' ], 20 );
