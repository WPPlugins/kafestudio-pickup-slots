<?php
/**
 * Lieu où l'on remet les commandes, avec ses horaires : point de retrait
 * (« pickup » : la boutique, un marché, un dépôt…) ou livraison (« delivery »).
 *
 * « extra » garde des valeurs simples ajoutées par une extension (clé → texte),
 * enregistrées avec le lieu sans être lues ici.
 */

namespace KafeStudio\PickupSlots\Domain;

defined( 'ABSPATH' ) || exit;

final class Location {

	public const PICKUP   = 'pickup';
	public const DELIVERY = 'delivery';

	public function __construct(
		public string $id,
		public string $kind,
		public string $name,
		public WeeklySchedule $schedule,
		public string $address = '',
		public bool $enabled = true,
		public array $extra = []
	) {
	}

	public static function fromArray( array $data ): self {
		$kind = ( $data['kind'] ?? '' ) === self::DELIVERY ? self::DELIVERY : self::PICKUP;
		return new self(
			self::sanitizeId( (string) ( $data['id'] ?? '' ) ) ?: 'main',
			$kind,
			trim( (string) ( $data['name'] ?? '' ) ),
			WeeklySchedule::fromArray( (array) ( $data['schedule'] ?? [] ) ),
			trim( (string) ( $data['address'] ?? '' ) ),
			! isset( $data['enabled'] ) || (bool) $data['enabled'],
			self::extra( $data['extra'] ?? [] )
		);
	}

	public function toArray(): array {
		return [
			'id'        => $this->id,
			'kind'      => $this->kind,
			'name'      => $this->name,
			'address'   => $this->address,
			'enabled'   => $this->enabled,
			'schedule'  => $this->schedule->toArray(),
			'extra'     => $this->extra,
		];
	}

	/**
	 * Données d'extension : clés [a-z0-9_], valeurs texte (500 caractères au plus).
	 *
	 * @return array<string, string>
	 */
	public static function extra( $data ): array {
		$out = [];
		foreach ( is_array( $data ) ? $data : [] as $key => $value ) {
			if ( is_string( $key ) && preg_match( '/^[a-z0-9_]{1,40}$/', $key ) && is_scalar( $value ) ) {
				$out[ $key ] = substr( trim( (string) $value ), 0, 500 );
			}
		}
		return $out;
	}

	public static function sanitizeId( string $id ): string {
		return substr( (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( $id ) ), 0, 40 );
	}

	/** « 4,50 » ou « 4.50 » → 4.5. */
	public static function number( $value ): float {
		return (float) str_replace( [ ',', ' ', "\u{a0}" ], [ '.', '', '' ], (string) $value );
	}
}
