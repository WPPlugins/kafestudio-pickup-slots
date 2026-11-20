<?php
/**
 * Déclare le script du tunnel en blocs auprès de WooCommerce, avec ses textes
 * déjà traduits (lus dans le navigateur par wc.wcSettings.getSetting()).
 */

namespace KafeStudio\PickupSlots\Checkout;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

defined( 'ABSPATH' ) || exit;

final class BlockIntegration implements IntegrationInterface {

	public function get_name() {
		return BlockCheckout::NS;
	}

	public function initialize() {
		wp_register_script(
			'ksps-checkout-blocks',
			KSPS_URL . 'assets/js/checkout-blocks.js',
			[ 'wc-blocks-checkout', 'wc-settings', 'wp-element', 'wp-data' ],
			KSPS_VERSION,
			true
		);
		wp_register_style( 'ksps-checkout', KSPS_URL . 'assets/css/checkout.css', [], KSPS_VERSION );
		wp_enqueue_style( 'ksps-checkout' );
	}

	public function get_script_handles() {
		return [ 'ksps-checkout-blocks' ];
	}

	public function get_editor_script_handles() {
		return [];
	}

	public function get_script_data() {
		return [
			'i18n' => [
				'day'          => __( 'Day', 'kafestudio-pickup-slots' ),
				'time'         => __( 'Time', 'kafestudio-pickup-slots' ),
				'none'         => __( 'No time slot is available at the moment. Please contact us.', 'kafestudio-pickup-slots' ),
				'choosePickup' => __( 'Please choose a pickup time.', 'kafestudio-pickup-slots' ),
				'chooseDeliv'  => __( 'Please choose a delivery time.', 'kafestudio-pickup-slots' ),
				'optional'     => __( '(optional)', 'kafestudio-pickup-slots' ),
			],
		];
	}
}
