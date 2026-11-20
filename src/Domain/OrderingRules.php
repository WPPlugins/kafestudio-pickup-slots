<?php
/**
 * Règles de prise de commande, communes à tous les lieux :
 *
 * - temps de préparation : un créneau ne peut être choisi que s'il commence au
 *   moins N minutes après la commande (ou, sans découpage en créneaux, si la plage
 *   reste ouverte assez longtemps) ;
 * - heure limite : les commandes d'un jour ferment à HH:MM, le jour même, la veille
 *   ou N jours avant (ex. « avant 8 h 45 pour le jour même ») ;
 * - horizon : jusqu'à combien de jours à l'avance on peut commander.
 */

namespace KafeStudio\PickupSlots\Domain;

use DateTimeImmutable;

defined( 'ABSPATH' ) || exit;

final class OrderingRules {

	public function __construct(
		public int $leadMinutes = 60,
		public bool $cutoffEnabled = false,
		public int $cutoffTime = 1080,
		public int $cutoffDaysBefore = 1,
		public int $daysAhead = 14
	) {
		$this->leadMinutes      = max( 0, min( 60 * 24 * 14, $this->leadMinutes ) );
		$this->cutoffTime       = max( 0, min( 1439, $this->cutoffTime ) );
		$this->cutoffDaysBefore = max( 0, min( 14, $this->cutoffDaysBefore ) );
		$this->daysAhead        = max( 1, min( 365, $this->daysAhead ) );
	}

	public static function fromArray( array $data ): self {
		return new self(
			(int) ( $data['lead_minutes'] ?? 60 ),
			! empty( $data['cutoff_enabled'] ),
			Time::parse( (string) ( $data['cutoff_time'] ?? '' ) ) ?? 1080,
			(int) ( $data['cutoff_days'] ?? 1 ),
			(int) ( $data['days_ahead'] ?? 14 )
		);
	}

	public function toArray(): array {
		return [
			'lead_minutes'   => $this->leadMinutes,
			'cutoff_enabled' => $this->cutoffEnabled,
			'cutoff_time'    => Time::hhmm( $this->cutoffTime ),
			'cutoff_days'    => $this->cutoffDaysBefore,
			'days_ahead'     => $this->daysAhead,
		];
	}

	/**
	 * Heure limite pour commander pour le jour $day (à minuit, fuseau du site).
	 * Null sans heure limite.
	 */
	public function deadline( DateTimeImmutable $day ): ?DateTimeImmutable {
		if ( ! $this->cutoffEnabled ) {
			return null;
		}
		$d = $day->setTime( 0, 0 );
		if ( $this->cutoffDaysBefore > 0 ) {
			$d = $d->modify( '-' . $this->cutoffDaysBefore . ' days' );
		}
		return $d->setTime( intdiv( $this->cutoffTime, 60 ), $this->cutoffTime % 60 );
	}
}
