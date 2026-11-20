<?php
/**
 * Fermeture exceptionnelle : congés, jour férié, inventaire… du jour « from » au
 * jour « to » inclus (dates AAAA-MM-JJ).
 */

namespace KafeStudio\PickupSlots\Domain;

defined( 'ABSPATH' ) || exit;

final class Closure {

	public function __construct(
		public string $from,
		public string $to,
		public string $label = ''
	) {
	}

	/** Null si les dates sont invalides. Dates inversées remises dans l'ordre. */
	public static function fromArray( array $data ): ?self {
		$from = self::date( (string) ( $data['from'] ?? '' ) );
		$to   = self::date( (string) ( $data['to'] ?? '' ) ) ?? $from;
		if ( null === $from || null === $to ) {
			return null;
		}
		if ( $to < $from ) {
			[ $from, $to ] = [ $to, $from ];
		}
		return new self( $from, $to, trim( (string) ( $data['label'] ?? '' ) ) );
	}

	public function toArray(): array {
		return [ 'from' => $this->from, 'to' => $this->to, 'label' => $this->label ];
	}

	public function covers( string $ymd ): bool {
		return $ymd >= $this->from && $ymd <= $this->to;
	}

	/** Fermeture entièrement passée (on peut la retirer de la liste). */
	public function isPast( string $today ): bool {
		return $this->to < $today;
	}

	private static function date( string $value ): ?string {
		$value = trim( $value );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return null;
		}
		return $value;
	}
}
