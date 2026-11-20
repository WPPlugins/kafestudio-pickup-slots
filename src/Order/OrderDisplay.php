<?php
/**
 * Affiche le créneau partout où la commande apparaît :
 * - client : page de confirmation, espace client, e-mails (ligne dans le tableau
 *   des totaux, juste après le mode de livraison) ;
 * - commerçant : écran de la commande, avec la possibilité de changer le créneau
 *   (le client a appelé pour décaler son retrait).
 */

namespace KafeStudio\PickupSlots\Order;

use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\Time;
use KafeStudio\PickupSlots\Labels;
use KafeStudio\PickupSlots\Settings\Options;

defined( 'ABSPATH' ) || exit;

final class OrderDisplay {

	public function register(): void {
		add_filter( 'woocommerce_get_order_item_totals', [ $this, 'totalsRow' ], 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', [ $this, 'adminBox' ] );
		add_action( 'woocommerce_process_shop_order_meta', [ $this, 'adminSave' ], 50, 1 );
	}

	/** Ligne « Retrait : mardi 17 novembre, 9 h – 9 h 30 – Boutique, 3 rue… » */
	public function totalsRow( array $rows, $order ): array {
		$slot = OrderSlot::from( $order );
		if ( ! $slot ) {
			return $rows;
		}
		$value = esc_html( $slot->when() );
		$where = $slot->where();
		if ( '' !== $where ) {
			$value .= '<br><small>' . esc_html( $where ) . '</small>';
		}
		$row = [
			'ksps_slot' => [
				/* translators: %s: "Pickup" or "Delivery" */
				'label' => Labels::colon( Labels::mode( $slot->mode ) ),
				'value' => $value,
			],
		];
		$pos = array_search( 'shipping', array_keys( $rows ), true );
		if ( false === $pos ) {
			$pos = max( 0, count( $rows ) - 1 );
		}
		return array_slice( $rows, 0, $pos + 1, true ) + $row + array_slice( $rows, $pos + 1, null, true );
	}

	/** @param \WC_Order $order */
	public function adminBox( $order ): void {
		$slot      = OrderSlot::from( $order );
		$locations = Options::storedLocations();
		?>
		<div class="ksps-admin-slot" style="clear:both;padding-top:8px">
			<h3><?php esc_html_e( 'Pickup or delivery time', 'kafestudio-pickup-slots' ); ?></h3>
			<?php if ( $slot ) : ?>
				<p>
					<?php echo wp_kses( Labels::colon( '<strong>' . esc_html( Labels::mode( $slot->mode ) ) . '</strong>' ), [ 'strong' => [] ] ); ?>
					<?php echo esc_html( $slot->when() ); ?>
					<?php if ( '' !== $slot->where() ) : ?>
						<br><?php echo esc_html( $slot->where() ); ?>
					<?php endif; ?>
				</p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'No time slot for this order.', 'kafestudio-pickup-slots' ); ?></p>
			<?php endif; ?>
			<details>
				<summary style="cursor:pointer;color:#2271b1"><?php echo esc_html( $slot ? __( 'Change the time slot', 'kafestudio-pickup-slots' ) : __( 'Add a time slot', 'kafestudio-pickup-slots' ) ); ?></summary>
				<?php wp_nonce_field( 'ksps_admin_slot', 'ksps_admin_nonce' ); ?>
				<p class="form-field form-field-wide">
					<label for="ksps_admin_location"><?php esc_html_e( 'Place', 'kafestudio-pickup-slots' ); ?></label>
					<select id="ksps_admin_location" name="ksps_admin_location">
						<?php foreach ( $locations as $loc ) : ?>
							<option value="<?php echo esc_attr( $loc->id ); ?>" <?php selected( $slot ? $slot->locationId : 'main', $loc->id ); ?>>
								<?php echo esc_html( Labels::mode( $loc->kind ) . ' – ' . ( '' !== $loc->name ? $loc->name : $loc->id ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="form-field form-field-wide">
					<label for="ksps_admin_date"><?php esc_html_e( 'Day', 'kafestudio-pickup-slots' ); ?></label>
					<input type="date" id="ksps_admin_date" name="ksps_admin_date" value="<?php echo esc_attr( $slot ? $slot->date : '' ); ?>">
				</p>
				<p class="form-field form-field-wide">
					<label for="ksps_admin_start"><?php esc_html_e( 'From', 'kafestudio-pickup-slots' ); ?></label>
					<input type="time" id="ksps_admin_start" name="ksps_admin_start" value="<?php echo esc_attr( $slot ? Time::hhmm( $slot->start ) : '' ); ?>" style="width:auto">
					<label for="ksps_admin_end" style="display:inline;margin-left:8px"><?php esc_html_e( 'to', 'kafestudio-pickup-slots' ); ?></label>
					<input type="time" id="ksps_admin_end" name="ksps_admin_end" value="<?php echo esc_attr( $slot ? Time::hhmm( $slot->end ) : '' ); ?>" style="width:auto">
				</p>
				<p class="description"><?php esc_html_e( 'Saved with the order. Opening hours and limits are not checked here, and the customer is not notified automatically.', 'kafestudio-pickup-slots' ); ?></p>
				<?php if ( $slot ) : ?>
					<p><label><input type="checkbox" name="ksps_admin_remove" value="1"> <?php esc_html_e( 'Remove the time slot from this order', 'kafestudio-pickup-slots' ); ?></label></p>
				<?php endif; ?>
			</details>
		</div>
		<?php
	}

	public function adminSave( $orderId ): void {
		if ( ! isset( $_POST['ksps_admin_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ksps_admin_nonce'] ) ), 'ksps_admin_slot' ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$order = wc_get_order( $orderId );
		if ( ! $order ) {
			return;
		}
		$before = OrderSlot::from( $order );
		if ( ! empty( $_POST['ksps_admin_remove'] ) ) {
			OrderSlot::delete( $order );
			$order->add_order_note( __( 'Time slot removed.', 'kafestudio-pickup-slots' ), false, true );
			$order->save();
			return;
		}
		$date  = sanitize_text_field( wp_unslash( (string) ( $_POST['ksps_admin_date'] ?? '' ) ) );
		$start = Time::parse( sanitize_text_field( wp_unslash( (string) ( $_POST['ksps_admin_start'] ?? '' ) ) ) );
		$end   = Time::parse( sanitize_text_field( wp_unslash( (string) ( $_POST['ksps_admin_end'] ?? '' ) ) ) );
		$locId = sanitize_key( wp_unslash( (string) ( $_POST['ksps_admin_location'] ?? 'main' ) ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || null === $start ) {
			return;
		}
		if ( null === $end || $end <= $start ) {
			$end = min( 1440, $start + 30 );
		}
		$loc  = Options::storedLocations()[ $locId ] ?? Options::main();
		$mode = $before && 'main' === $loc->id && $before->locationId === 'main' ? $before->mode : $loc->kind;
		$new  = new OrderSlot( $mode, $date, $start, $end, $loc->id, $loc->name, Location::PICKUP === $mode ? $loc->address : '' );
		if ( $before && $before->date === $new->date && $before->start === $new->start && $before->end === $new->end && $before->locationId === $new->locationId ) {
			return;
		}
		OrderSlot::saveManual( $order, $new );
		$order->add_order_note(
			/* translators: %s: new time slot */
			sprintf( __( 'Time slot changed: %s.', 'kafestudio-pickup-slots' ), trim( $new->when() . ' – ' . $new->where(), ' –' ) ),
			false,
			true
		);
		$order->save();
	}
}
