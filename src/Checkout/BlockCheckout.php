<?php
/**
 * Tunnel de paiement en blocs (bloc « Validation de commande » de WooCommerce).
 *
 * - API Store, panier : les créneaux disponibles sont joints à chaque réponse
 *   (extensions.kafestudio-pickup-slots), donc recalculés quand le client change
 *   de mode de livraison ou d'adresse ;
 * - API Store, validation : le choix arrive dans extensions.kafestudio-pickup-slots,
 *   il est revérifié ici avant d'être enregistré sur la commande ;
 * - script (assets/js/checkout-blocks.js, sans étape de compilation) : affiche le
 *   choix sous les modes de livraison, sous le point de retrait WooCommerce, ou
 *   sous les coordonnées quand la commande n'a pas besoin de livraison.
 */

namespace KafeStudio\PickupSlots\Checkout;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;
use KafeStudio\PickupSlots\Order\OrderSlot;

defined( 'ABSPATH' ) || exit;

final class BlockCheckout {

	public const NS = 'kafestudio-pickup-slots';

	public function register(): void {
		// WooCommerce charge ses blocs avant nous (plugins_loaded, priorité 10).
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->extendStoreApi();
		} else {
			add_action( 'woocommerce_blocks_loaded', [ $this, 'extendStoreApi' ] );
		}
		add_action( 'woocommerce_blocks_checkout_block_registration', [ $this, 'registerIntegration' ] );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', [ $this, 'save' ], 10, 2 );
	}

	public function extendStoreApi(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			[
				'endpoint'        => CartSchema::IDENTIFIER,
				'namespace'       => self::NS,
				'data_callback'   => [ Context::class, 'payload' ],
				'schema_callback' => static fn() => [
					'mode'      => [ 'type' => [ 'string', 'null' ], 'readonly' => true ],
					'locations' => [ 'type' => 'array', 'readonly' => true ],
				],
				'schema_type'     => ARRAY_A,
			]
		);
		woocommerce_store_api_register_endpoint_data(
			[
				'endpoint'        => CheckoutSchema::IDENTIFIER,
				'namespace'       => self::NS,
				'schema_callback' => static fn() => [
					'location' => [ 'type' => [ 'string', 'null' ], 'context' => [ 'view', 'edit' ] ],
					'date'     => [ 'type' => [ 'string', 'null' ], 'context' => [ 'view', 'edit' ] ],
					'start'    => [ 'type' => [ 'string', 'null' ], 'context' => [ 'view', 'edit' ] ],
				],
				'schema_type'     => ARRAY_A,
			]
		);
	}

	public function registerIntegration( $registry ): void {
		$registry->register( new BlockIntegration() );
	}

	/**
	 * @param \WC_Order        $order
	 * @param \WP_REST_Request $request
	 */
	public function save( $order, $request ): void {
		$data   = (array) ( $request['extensions'][ self::NS ] ?? [] );
		$result = Context::validate(
			sanitize_key( (string) ( $data['location'] ?? '' ) ),
			sanitize_text_field( (string) ( $data['date'] ?? '' ) ),
			sanitize_text_field( (string) ( $data['start'] ?? '' ) )
		);
		if ( is_string( $result ) ) {
			throw new RouteException( 'ksps_slot', esc_html( $result ), 400 );
		}
		if ( is_array( $result ) ) {
			OrderSlot::save( $order, $result['slot'], $result['location'], $result['mode'] );
		} else {
			OrderSlot::delete( $order );
		}
	}
}
