<?php
/**
 * Calcule les créneaux qu'un client peut choisir maintenant, pour un lieu.
 *
 * Un créneau est proposé si :
 * - son jour est dans l'horizon de commande et n'est pas un jour de fermeture ;
 * - l'heure limite de ce jour n'est pas passée ;
 * - le temps de préparation est respecté : le créneau commence assez tard ; sans
 *   découpage en créneaux, il suffit que la plage d'ouverture se termine assez tard ;
 * - chaque filtre supplémentaire l'accepte (ajouté par une extension avec
 *   withFilter()). Un filtre reçoit le créneau et renvoie le créneau
 *   (éventuellement annoté dans $slot->extra) ou null pour l'écarter.
 *
 * Aucune dépendance à WordPress : testé en PHP pur (tests/run.php).
 */

namespace KafeStudio\PickupSlots\Domain;

use DateTimeImmutable;

defined( 'ABSPATH' ) || exit;

final class Availability {

	/** @var Closure[] */
	private array $closures;

	/** @var callable[] */
	private array $filters = [];

	/**
	 * @param Closure[] $closures
	 */
	public function __construct( private OrderingRules $rules, array $closures = [] ) {
		$this->closures = $closures;
	}

	/** @param callable(Slot): ?Slot $filter */
	public function withFilter( callable $filter ): self {
		$c            = clone $this;
		$c->filters[] = $filter;
		return $c;
	}

	public function isClosed( string $ymd ): ?Closure {
		foreach ( $this->closures as $closure ) {
			if ( $closure->covers( $ymd ) ) {
				return $closure;
			}
		}
		return null;
	}

	/**
	 * @return array<string, Slot[]> créneaux proposés, par date (AAAA-MM-JJ), dans l'ordre.
	 */
	public function forLocation( Location $location, DateTimeImmutable $now ): array {
		$out   = [];
		$today = $now->setTime( 0, 0 );
		$ready = $now->modify( '+' . $this->rules->leadMinutes . ' minutes' );

		for ( $i = 0; $i < $this->rules->daysAhead; $i++ ) {
			$day = $i ? $today->modify( "+$i days" ) : $today;
			$ymd = $day->format( 'Y-m-d' );
			if ( $this->isClosed( $ymd ) ) {
				continue;
			}
			$deadline = $this->rules->deadline( $day );
			if ( $deadline && $now >= $deadline ) {
				continue;
			}
			$slots = [];
			foreach ( $location->schedule->slots( (int) $day->format( 'N' ) ) as $s ) {
				// Sans découpage : la plage reste ouverte après le temps de préparation.
				// Avec découpage : le créneau commence après le temps de préparation.
				$limit = $s['whole'] ? $s['end'] : $s['start'];
				$at    = $day->setTime( intdiv( $limit, 60 ), $limit % 60 );
				if ( $s['whole'] ? $at <= $ready : $at < $ready ) {
					continue;
				}
				$slot = new Slot( $ymd, $s['start'], $s['end'], $location->id, $s['extra'], $s['whole'] );
				foreach ( $this->filters as $filter ) {
					$slot = $filter( $slot );
					if ( null === $slot ) {
						continue 2;
					}
				}
				$slots[] = $slot;
			}
			if ( $slots ) {
				$out[ $ymd ] = $slots;
			}
		}
		return $out;
	}

	/** Le créneau choisi par le client, s'il est toujours proposé. */
	public function find( Location $location, DateTimeImmutable $now, string $date, int $start ): ?Slot {
		foreach ( $this->forLocation( $location, $now )[ $date ] ?? [] as $slot ) {
			if ( $slot->start === $start ) {
				return $slot;
			}
		}
		return null;
	}

	/** Premier créneau proposé, ou null. */
	public function first( Location $location, DateTimeImmutable $now ): ?Slot {
		foreach ( $this->forLocation( $location, $now ) as $slots ) {
			return $slots[0];
		}
		return null;
	}
}
