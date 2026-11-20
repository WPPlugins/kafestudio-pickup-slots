<?php
/**
 * Tunnel de paiement classique (shortcode [woocommerce_checkout]).
 *
 * Le choix s'affiche dans le récapitulatif de la commande, juste avant le total :
 * WooCommerce le redessine à chaque changement (mode de livraison, adresse), donc
 * il suit toujours le mode choisi. Le choix du client est gardé en session entre
 * deux mises à jour. Le script ne fait que remplir la liste des heures quand le
 * client change de jour ou de lieu.
 */

namespace KafeStudio\PickupSlots\Checkout;

use KafeStudio\PickupSlots\Order\OrderSlot;

defined( 'ABSPATH' ) || exit;

final class ClassicCheckout {

	private const SESSION = 'ksps_choice';

	/** @var array|string|null résultat de la validation, réutilisé à l'enregistrement. */
	private $checked = null;

	public function register(): void {
		add_action( 'woocommerce_review_order_before_order_total', [ $this, 'render' ] );
		add_action( 'woocommerce_checkout_update_order_review', [ $this, 'remember' ] );
		add_action( 'woocommerce_after_checkout_validation', [ $this, 'validate' ], 10, 2 );
		add_action( 'woocommerce_checkout_create_order', [ $this, 'save' ], 10, 1 );
		add_action( 'wp_enqueue_scripts', [ $this, 'assets' ] );
	}

	public function assets(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || has_block( 'woocommerce/checkout' ) ) {
			return;
		}
		wp_enqueue_style( 'ksps-checkout', KSPS_URL . 'assets/css/checkout.css', [], KSPS_VERSION );
		wp_enqueue_script( 'ksps-checkout-classic', KSPS_URL . 'assets/js/checkout-classic.js', [ 'jquery' ], KSPS_VERSION, true );
	}

	/** Choix envoyé avec la mise à jour du récapitulatif (chaîne de formulaire encodée). */
	public function remember( $postData ): void {
		parse_str( (string) $postData, $data );
		if ( ! isset( $data['ksps_date'] ) && ! isset( $data['ksps_location'] ) ) {
			return;
		}
		WC()->session->set(
			self::SESSION,
			[
				'location' => sanitize_key( (string) ( $data['ksps_location'] ?? '' ) ),
				'date'     => sanitize_text_field( (string) ( $data['ksps_date'] ?? '' ) ),
				'start'    => sanitize_text_field( (string) ( $data['ksps_start'] ?? '' ) ),
			]
		);
	}

	public function render(): void {
		$payload = Context::payload();
		if ( null === $payload['mode'] ) {
			return;
		}
		$saved = WC()->session ? (array) WC()->session->get( self::SESSION, [] ) : [];
		$locs  = $payload['locations'];
		$locId = (string) ( $saved['location'] ?? '' );
		$loc   = null;
		foreach ( $locs as $l ) {
			if ( $l['id'] === $locId ) {
				$loc = $l;
			}
		}
		$loc  = $loc ?? ( $locs[0] ?? null );
		$date = (string) ( $saved['date'] ?? '' );
		$day  = null;
		foreach ( $loc['days'] ?? [] as $d ) {
			if ( $d['date'] === $date ) {
				$day = $d;
			}
		}
		$day   = $day ?? ( $loc['days'][0] ?? null );
		$start = (string) ( $saved['start'] ?? '' );
		?>
		<tr class="ksps-row">
			<td colspan="2">
				<fieldset class="ksps-picker" data-ksps="<?php echo esc_attr( (string) wp_json_encode( $payload ) ); ?>">
					<legend class="ksps-picker__title"><?php echo esc_html( $payload['title'] ); ?><?php echo $payload['required'] ? ' <abbr class="required" title="' . esc_attr__( 'required', 'kafestudio-pickup-slots' ) . '">*</abbr>' : ''; ?></legend>
					<?php foreach ( $payload['notices'] as $notice ) : ?>
						<p class="ksps-picker__notice"><?php echo esc_html( $notice ); ?></p>
					<?php endforeach; ?>

					<?php if ( ! $loc || ! $loc['days'] ) : ?>
						<p class="ksps-picker__empty"><?php esc_html_e( 'No time slot is available at the moment. Please contact us.', 'kafestudio-pickup-slots' ); ?></p>
					<?php else : ?>
						<?php if ( count( $locs ) > 1 ) : ?>
							<p class="form-row ksps-picker__field">
								<label for="ksps_location"><?php echo esc_html( $payload['placeLabel'] ); ?></label>
								<select name="ksps_location" id="ksps_location" class="ksps-location">
									<?php foreach ( $locs as $l ) : ?>
										<option value="<?php echo esc_attr( $l['id'] ); ?>" <?php selected( $l['id'], $loc['id'] ); ?>><?php echo esc_html( $l['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php else : ?>
							<input type="hidden" name="ksps_location" value="<?php echo esc_attr( $loc['id'] ); ?>">
						<?php endif; ?>
						<p class="ksps-picker__address"<?php echo '' === $loc['address'] ? ' hidden' : ''; ?>><?php echo esc_html( $loc['address'] ); ?></p>

						<p class="form-row ksps-picker__field">
							<label for="ksps_date"><?php esc_html_e( 'Day', 'kafestudio-pickup-slots' ); ?></label>
							<select name="ksps_date" id="ksps_date" class="ksps-date">
								<?php foreach ( $loc['days'] as $d ) : ?>
									<option value="<?php echo esc_attr( $d['date'] ); ?>" <?php selected( $d['date'], $day['date'] ); ?>><?php echo esc_html( $d['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<div class="ksps-picker__field">
							<span class="ksps-picker__label" id="ksps-times-label"><?php esc_html_e( 'Time', 'kafestudio-pickup-slots' ); ?></span>
							<div class="ksps-times" role="radiogroup" aria-labelledby="ksps-times-label">
								<?php foreach ( $day['slots'] as $s ) : ?>
									<label class="ksps-time">
										<input type="radio" name="ksps_start" value="<?php echo esc_attr( $s['start'] ); ?>" <?php checked( $s['start'], $start ); ?>>
										<span><?php echo esc_html( $s['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</fieldset>
			</td>
		</tr>
		<?php
	}

	private function check() {
		// Jeton du formulaire de paiement de WooCommerce (déjà vérifié par WooCommerce avant ces crochets).
		$nonce = sanitize_text_field( wp_unslash( (string) ( $_POST['woocommerce-process-checkout-nonce'] ?? $_POST['_wpnonce'] ?? '' ) ) );
		if ( ! wp_verify_nonce( $nonce, 'woocommerce-process_checkout' ) ) {
			return __( 'Your session has expired. Please reload the page and try again.', 'kafestudio-pickup-slots' );
		}
		return Context::validate(
			sanitize_key( wp_unslash( (string) ( $_POST['ksps_location'] ?? '' ) ) ),
			sanitize_text_field( wp_unslash( (string) ( $_POST['ksps_date'] ?? '' ) ) ),
			sanitize_text_field( wp_unslash( (string) ( $_POST['ksps_start'] ?? '' ) ) )
		);
	}

	/** @param \WP_Error $errors */
	public function validate( $data, $errors ): void {
		$this->checked = $this->check();
		if ( is_string( $this->checked ) ) {
			$errors->add( 'ksps_slot', $this->checked );
		}
	}

	public function save( \WC_Order $order ): void {
		$result = is_array( $this->checked ) ? $this->checked : $this->check();
		if ( is_array( $result ) ) {
			OrderSlot::save( $order, $result['slot'], $result['location'], $result['mode'] );
			WC()->session->set( self::SESSION, null );
		}
	}
}
