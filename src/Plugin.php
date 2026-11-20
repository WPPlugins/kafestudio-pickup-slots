<?php
/**
 * Point d'entrée : branche les modules une fois WooCommerce chargé.
 */

namespace KafeStudio\PickupSlots;

use KafeStudio\PickupSlots\Checkout\BlockCheckout;
use KafeStudio\PickupSlots\Checkout\ClassicCheckout;
use KafeStudio\PickupSlots\Order\OrderDisplay;
use KafeStudio\PickupSlots\Order\OrdersList;
use KafeStudio\PickupSlots\Settings\SettingsPage;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public const TEXT_DOMAIN = 'kafestudio-pickup-slots';

	public static function boot(): void {
		// Langue de l'extension (réglage « Plugin language »), chargée à « init ».
		Language::register();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					echo '<div class="notice notice-error"><p>'
						. esc_html__( 'Kafé Pickup & Delivery Time Slots needs WooCommerce to work.', 'kafestudio-pickup-slots' )
						. '</p></div>';
				}
			);
			return;
		}

		( new SettingsPage() )->register();
		( new ClassicCheckout() )->register();
		( new BlockCheckout() )->register();
		( new OrderDisplay() )->register();
		( new OrdersList() )->register();

		/**
		 * Les modules du plugin sont en place : une extension peut se brancher ici.
		 */
		do_action( 'ksps_boot' );

		/**
		 * Bandeau et page « Time slots Pro » (présentation de la version Pro).
		 *
		 * @param bool $show Faux pour ne pas les afficher.
		 */
		if ( apply_filters( 'ksps_upgrade_page', true ) ) {
			( new Admin\Upgrade() )->register();
		}

		add_filter( 'plugin_action_links_' . plugin_basename( KSPS_FILE ), [ self::class, 'actionLinks' ] );
	}

	public static function actionLinks( array $links ): array {
		array_unshift(
			$links,
			'<a href="' . esc_url( SettingsPage::url() ) . '">' . esc_html__( 'Settings', 'kafestudio-pickup-slots' ) . '</a>'
		);
		return $links;
	}
}
