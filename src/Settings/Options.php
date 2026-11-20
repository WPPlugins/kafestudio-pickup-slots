<?php
/**
 * Réglages enregistrés : règles de commande, fermetures et lieux.
 *
 * - option ksps_settings  : ask_for, required, règles de commande, fermetures,
 *   langue de l'extension (language) ;
 * - option ksps_locations : points de retrait (le principal « main », puis les
 *   autres : marché, dépôt…).
 *
 * Une extension peut ajouter d'autres lieux par le filtre « ksps_locations ».
 */

namespace KafeStudio\PickupSlots\Settings;

use KafeStudio\PickupSlots\Domain\Closure;
use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\OrderingRules;

defined( 'ABSPATH' ) || exit;

final class Options {

	public const SETTINGS  = 'ksps_settings';
	public const LOCATIONS = 'ksps_locations';

	/** Le client choisit un créneau pour toute commande, ou seulement en retrait sur place. */
	public const ASK_ALL          = 'all';
	public const ASK_ALL_DELIVERY = 'all_delivery';
	public const ASK_PICKUP       = 'pickup';

	private static ?array $cache = null;

	public static function defaults(): array {
		return [
			'ask_for'  => self::ASK_ALL,
			'required' => true,
			'rules'    => ( new OrderingRules() )->toArray(),
			'closures' => [],
			'language' => 'site',
		];
	}

	public static function get(): array {
		if ( null === self::$cache ) {
			$saved       = get_option( self::SETTINGS, [] );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : [] );
		}
		return self::$cache;
	}

	public static function update( array $values ): void {
		$all = array_merge( self::get(), $values );
		update_option( self::SETTINGS, $all, true );
		self::$cache = $all;
	}

	public static function askFor(): string {
		$ask = (string) self::get()['ask_for'];
		return in_array( $ask, [ self::ASK_PICKUP, self::ASK_ALL_DELIVERY ], true ) ? $ask : self::ASK_ALL;
	}

	public static function required(): bool {
		return (bool) self::get()['required'];
	}

	public static function rules(): OrderingRules {
		return OrderingRules::fromArray( (array) self::get()['rules'] );
	}

	/** @return Closure[] */
	public static function closures(): array {
		return array_values( array_filter( array_map( [ Closure::class, 'fromArray' ], (array) self::get()['closures'] ) ) );
	}

	// ------------------------------------------------------------------ lieux

	/** Points de retrait enregistrés, actifs ou non (pour l'administration). @return array<string, Location> */
	public static function storedLocations(): array {
		$out   = [];
		$saved = get_option( self::LOCATIONS, [] );
		foreach ( is_array( $saved ) ? $saved : [] as $data ) {
			$loc = is_array( $data ) ? Location::fromArray( $data ) : null;
			if ( $loc && Location::PICKUP === $loc->kind ) {
				$out[ $loc->id ] = $loc;
			}
		}
		if ( ! isset( $out['main'] ) ) {
			$out = [ 'main' => self::defaultMain() ] + $out;
		}
		return $out;
	}

	/** @param Location[] $locations */
	public static function saveLocations( array $locations ): void {
		update_option( self::LOCATIONS, array_values( array_map( static fn( Location $l ) => $l->toArray(), $locations ) ), true );
	}

	public static function main(): Location {
		return self::storedLocations()['main'];
	}

	/**
	 * Lieux proposés aux clients : les points de retrait actifs qui ont des horaires.
	 *
	 * @return array<string, Location>
	 */
	public static function locations(): array {
		$locations = (array) apply_filters( 'ksps_locations', self::storedLocations() );
		return array_filter( $locations, static fn( $l ) => $l instanceof Location && $l->enabled && ! $l->schedule->isEmpty() );
	}

	public static function location( string $id ): ?Location {
		return self::locations()[ $id ] ?? null;
	}

	/** Point de retrait de départ : la boutique, du mardi au samedi. */
	public static function defaultMain(): Location {
		$week = [ [ 'start' => '09:00', 'end' => '12:30' ], [ 'start' => '15:00', 'end' => '19:00' ] ];
		return Location::fromArray(
			[
				'id'       => 'main',
				'kind'     => Location::PICKUP,
				'name'     => (string) get_bloginfo( 'name' ),
				'address'  => trim( implode( ', ', array_filter( [ get_option( 'woocommerce_store_address' ), trim( get_option( 'woocommerce_store_postcode' ) . ' ' . get_option( 'woocommerce_store_city' ) ) ] ) ) ),
				'schedule' => [ 'slot_length' => 30, 'days' => array_fill( 2, 5, $week ) ],
			]
		);
	}

	public static function flush(): void {
		self::$cache = null;
	}
}
