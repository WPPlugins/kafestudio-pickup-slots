<?php
/**
 * Créneau enregistré sur une commande (métadonnées, compatibles HPOS).
 *
 * Le nom et l'adresse du lieu sont recopiés : la commande garde ce qui a été
 * annoncé au client, même si le lieu est renommé ou supprimé ensuite.
 */

namespace KafeStudio\PickupSlots\Order;

use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\Slot;
use KafeStudio\PickupSlots\Domain\Time;
use KafeStudio\PickupSlots\Labels;

defined( 'ABSPATH' ) || exit;

final class OrderSlot {

	public const KEY = '_ksps_slot';

	public function __construct(
		public string $mode,
		public string $date,
		public int $start,
		public int $end,
		public string $locationId,
		public string $locationName = '',
		public string $address = ''
	) {
	}

	public static function save( \WC_Order $order, Slot $slot, Location $location, string $mode ): void {
		$order->update_meta_data( self::KEY, $slot->key() );
		$order->update_meta_data( '_ksps_mode', $mode );
		$order->update_meta_data( '_ksps_date', $slot->date );
		$order->update_meta_data( '_ksps_start', Time::hhmm( $slot->start ) );
		$order->update_meta_data( '_ksps_end', Time::hhmm( $slot->end ) );
		$order->update_meta_data( '_ksps_location', $location->id );
		$order->update_meta_data( '_ksps_location_name', $location->name );
		$order->update_meta_data( '_ksps_location_address', Location::PICKUP === $mode ? $location->address : '' );
	}

	/** Changement fait à la main par le commerçant (écran de la commande). */
	public static function saveManual( \WC_Order $order, self $s ): void {
		$order->update_meta_data( self::KEY, Slot::makeKey( $s->date, $s->locationId, $s->start ) );
		$order->update_meta_data( '_ksps_mode', $s->mode );
		$order->update_meta_data( '_ksps_date', $s->date );
		$order->update_meta_data( '_ksps_start', Time::hhmm( $s->start ) );
		$order->update_meta_data( '_ksps_end', Time::hhmm( $s->end ) );
		$order->update_meta_data( '_ksps_location', $s->locationId );
		$order->update_meta_data( '_ksps_location_name', $s->locationName );
		$order->update_meta_data( '_ksps_location_address', $s->address );
	}

	public static function delete( \WC_Order $order ): void {
		foreach ( [ self::KEY, '_ksps_mode', '_ksps_date', '_ksps_start', '_ksps_end', '_ksps_location', '_ksps_location_name', '_ksps_location_address' ] as $key ) {
			$order->delete_meta_data( $key );
		}
	}

	public static function from( $order ): ?self {
		if ( ! $order instanceof \WC_Order ) {
			return null;
		}
		$date  = (string) $order->get_meta( '_ksps_date' );
		$start = Time::parse( (string) $order->get_meta( '_ksps_start' ) );
		$end   = Time::parse( (string) $order->get_meta( '_ksps_end' ) );
		if ( '' === $date || null === $start || null === $end ) {
			return null;
		}
		return new self(
			Location::DELIVERY === $order->get_meta( '_ksps_mode' ) ? Location::DELIVERY : Location::PICKUP,
			$date,
			$start,
			$end,
			(string) $order->get_meta( '_ksps_location' ),
			(string) $order->get_meta( '_ksps_location_name' ),
			(string) $order->get_meta( '_ksps_location_address' )
		);
	}

	/** « Tuesday, November 17, 9:00 – 9:30 ». */
	public function when(): string {
		return Labels::slot( $this->date, $this->start, $this->end );
	}

	/** Lieu lisible : « Boutique – 3 rue du Port, 34000 Montpellier ». */
	public function where(): string {
		return trim( $this->locationName . ( '' !== $this->address ? ' – ' . $this->address : '' ), ' –' );
	}
}
