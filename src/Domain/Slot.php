<?php
/**
 * Un créneau précis : un lieu, un jour, une heure de début et de fin.
 * Sa clé (« 2026-11-17|main|09:00 ») est enregistrée sur la commande ; elle se
 * trie par date et sert à compter les commandes par créneau.
 */

namespace KafeStudio\PickupSlots\Domain;

defined( 'ABSPATH' ) || exit;

final class Slot {

	/**
	 * @param array<string, string> $extra données d'extension de la plage d'ouverture
	 *                                    (voir WeeklySchedule), complétées au besoin
	 *                                    par les filtres d'Availability.
	 */
	public function __construct(
		public string $date,
		public int $start,
		public int $end,
		public string $locationId,
		public array $extra = [],
		public bool $whole = false
	) {
	}

	public function key(): string {
		return self::makeKey( $this->date, $this->locationId, $this->start );
	}

	public static function makeKey( string $date, string $locationId, int $start ): string {
		return $date . '|' . $locationId . '|' . Time::hhmm( $start );
	}

	/** @return array{date:string,location:string,start:int}|null */
	public static function parseKey( string $key ): ?array {
		$parts = explode( '|', $key );
		if ( 3 !== count( $parts ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $parts[0] ) ) {
			return null;
		}
		$start = Time::parse( $parts[2] );
		return null === $start ? null : [ 'date' => $parts[0], 'location' => $parts[1], 'start' => $start ];
	}

	public function weekday(): int {
		return (int) ( new \DateTimeImmutable( $this->date ) )->format( 'N' );
	}
}
