<?php
/**
 * Horaires de la semaine d'un point de retrait (ou d'une zone de livraison) :
 * des plages d'ouverture par jour (1 = lundi … 7 = dimanche), éventuellement
 * découpées en créneaux de durée fixe.
 *
 * Exemple : mardi 9:00–12:30 et 15:00–19:00, créneaux de 30 minutes.
 * Chaque plage peut porter des données d'extension (« extra », clé → texte),
 * gardées telles quelles et transmises à ses créneaux.
 */

namespace KafeStudio\PickupSlots\Domain;

defined( 'ABSPATH' ) || exit;

final class WeeklySchedule {

	/** Durées de créneau proposées, en minutes (0 = la plage entière). */
	public const LENGTHS = [ 0, 15, 20, 30, 45, 60, 90, 120 ];

	/** @var array<int, array<int, array{start:int,end:int,extra:array<string,string>}>> */
	private array $days;
	private int $slotLength;

	/**
	 * @param array<int, array<int, array{start:int,end:int,extra:array<string,string>}>> $days
	 */
	public function __construct( array $days, int $slotLength = 0 ) {
		$this->days       = $days;
		$this->slotLength = in_array( $slotLength, self::LENGTHS, true ) ? $slotLength : 0;
	}

	/**
	 * Lit les données enregistrées (ou saisies) en écartant tout ce qui est invalide :
	 * heures illisibles, fin avant le début, plages qui se chevauchent.
	 *
	 * @param array $data [ 'slot_length' => 30, 'days' => [ 2 => [ [ 'start' => '09:00', 'end' => '12:30' ] ] ] ]
	 */
	public static function fromArray( array $data ): self {
		$days = [];
		for ( $d = 1; $d <= 7; $d++ ) {
			$periods = [];
			foreach ( (array) ( $data['days'][ $d ] ?? $data['days'][ (string) $d ] ?? [] ) as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$start = Time::parse( (string) ( $row['start'] ?? '' ) );
				$end   = Time::parse( (string) ( $row['end'] ?? '' ) );
				if ( null === $start || null === $end || $end <= $start ) {
					continue;
				}
				$periods[] = [
					'start' => $start,
					'end'   => $end,
					'extra' => array_filter( Location::extra( $row['extra'] ?? [] ), 'strlen' ),
				];
			}
			usort( $periods, static fn( $a, $b ) => $a['start'] <=> $b['start'] );
			// Une plage qui chevauche la précédente est écartée.
			$clean = [];
			foreach ( $periods as $p ) {
				$last = end( $clean );
				if ( $last && $p['start'] < $last['end'] ) {
					continue;
				}
				$clean[] = $p;
			}
			if ( $clean ) {
				$days[ $d ] = $clean;
			}
		}
		return new self( $days, (int) ( $data['slot_length'] ?? 0 ) );
	}

	public function toArray(): array {
		$days = [];
		foreach ( $this->days as $d => $periods ) {
			foreach ( $periods as $p ) {
				$days[ $d ][] = array_filter(
					[
						'start' => Time::hhmm( $p['start'] ),
						'end'   => Time::hhmm( $p['end'] ),
						'extra' => $p['extra'],
					]
				);
			}
		}
		return [ 'slot_length' => $this->slotLength, 'days' => $days ];
	}

	public function slotLength(): int {
		return $this->slotLength;
	}

	public function isEmpty(): bool {
		return ! $this->days;
	}

	/** @return array<int, array{start:int,end:int,extra:array<string,string>}> */
	public function periods( int $isoWeekday ): array {
		return $this->days[ $isoWeekday ] ?? [];
	}

	/** Jours ouverts (1 = lundi … 7 = dimanche). */
	public function openDays(): array {
		return array_keys( $this->days );
	}

	/**
	 * Créneaux proposés un jour donné. Avec une durée de créneau, chaque plage est
	 * découpée en créneaux de cette durée ; un reste plus court est laissé de côté
	 * (9:00–12:30 en créneaux d'une heure : 9–10, 10–11, 11–12).
	 *
	 * @return array<int, array{start:int,end:int,extra:array<string,string>,whole:bool}>
	 */
	public function slots( int $isoWeekday ): array {
		$out = [];
		foreach ( $this->periods( $isoWeekday ) as $p ) {
			if ( 0 === $this->slotLength ) {
				$out[] = $p + [ 'whole' => true ];
				continue;
			}
			for ( $s = $p['start']; $s + $this->slotLength <= $p['end']; $s += $this->slotLength ) {
				$out[] = [ 'start' => $s, 'end' => $s + $this->slotLength, 'extra' => $p['extra'], 'whole' => false ];
			}
		}
		return $out;
	}
}
