<?php
/**
 * Saisie des horaires de la semaine : une ligne par jour, une ou plusieurs plages
 * d'ouverture par jour, durée des créneaux. Utilisé pour chaque point de retrait.
 *
 * Points d'extension : « ksps_schedule_head » (en-tête de la colonne des plages)
 * et « ksps_period_fields » (champs ajoutés à chaque plage, enregistrés dans
 * [extra] de la plage, voir WeeklySchedule).
 */

namespace KafeStudio\PickupSlots\Settings;

use KafeStudio\PickupSlots\Domain\Availability;
use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\Time;
use KafeStudio\PickupSlots\Domain\WeeklySchedule;
use KafeStudio\PickupSlots\Labels;

defined( 'ABSPATH' ) || exit;

final class ScheduleEditor {

	public static function render( WeeklySchedule $schedule, string $name = 'schedule' ): void {
		?>
		<div class="ksps-schedule" data-name="<?php echo esc_attr( $name ); ?>">
			<p class="ksps-field">
				<label for="<?php echo esc_attr( $name ); ?>-length"><strong><?php esc_html_e( 'Time slots', 'kafestudio-pickup-slots' ); ?></strong></label>
				<select id="<?php echo esc_attr( $name ); ?>-length" name="<?php echo esc_attr( $name ); ?>[slot_length]">
					<?php foreach ( WeeklySchedule::LENGTHS as $len ) : ?>
						<option value="<?php echo esc_attr( (string) $len ); ?>" <?php selected( $schedule->slotLength(), $len ); ?>><?php echo esc_html( self::lengthLabel( $len ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( 'Short slots spread your customers over the day.', 'kafestudio-pickup-slots' ); ?></span>
			</p>
			<table class="ksps-week widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Day', 'kafestudio-pickup-slots' ); ?></th>
						<th scope="col">
							<?php esc_html_e( 'Opening hours', 'kafestudio-pickup-slots' ); ?>
							<?php do_action( 'ksps_schedule_head' ); ?>
						</th>
					</tr>
				</thead>
				<tbody>
				<?php for ( $d = 1; $d <= 7; $d++ ) : ?>
					<tr data-day="<?php echo esc_attr( (string) $d ); ?>">
						<th scope="row"><?php echo esc_html( ucfirst( Labels::weekday( $d ) ) ); ?></th>
						<td>
							<div class="ksps-periods">
								<?php foreach ( $schedule->periods( $d ) as $i => $p ) : ?>
									<?php self::periodRow( $name, $d, (string) $i, Time::hhmm( $p['start'] ), Time::hhmm( $p['end'] ), $p['extra'] ); ?>
								<?php endforeach; ?>
							</div>
							<span class="ksps-closed"><?php esc_html_e( 'Closed', 'kafestudio-pickup-slots' ); ?></span>
							<button type="button" class="button-link ksps-add-period"><?php esc_html_e( '+ Add opening hours', 'kafestudio-pickup-slots' ); ?></button>
							<?php if ( 1 === $d ) : ?>
								<button type="button" class="button-link ksps-copy-monday"><?php esc_html_e( 'Copy to every day', 'kafestudio-pickup-slots' ); ?></button>
							<?php endif; ?>
						</td>
					</tr>
				<?php endfor; ?>
				</tbody>
			</table>
			<template class="ksps-period-template">
				<?php self::periodRow( $name, 0, '__i__', '', '', [], true ); ?>
			</template>
		</div>
		<?php
	}

	/** @param array<string, string> $extra */
	private static function periodRow( string $name, int $day, string $i, string $start, string $end, array $extra, bool $template = false ): void {
		$base = $template ? $name . '[days][__d__][' . $i . ']' : $name . '[days][' . $day . '][' . $i . ']';
		?>
		<div class="ksps-period">
			<input type="time" name="<?php echo esc_attr( $base . '[start]' ); ?>" value="<?php echo esc_attr( $start ); ?>" step="300" required aria-label="<?php esc_attr_e( 'From', 'kafestudio-pickup-slots' ); ?>">
			<span aria-hidden="true">–</span>
			<input type="time" name="<?php echo esc_attr( $base . '[end]' ); ?>" value="<?php echo esc_attr( $end ); ?>" step="300" required aria-label="<?php esc_attr_e( 'to', 'kafestudio-pickup-slots' ); ?>">
			<?php
			/**
			 * Champs ajoutés à une plage d'ouverture, nommés « {$base}[extra][clé] ».
			 *
			 * @param string                $base  Préfixe du nom des champs de la plage.
			 * @param array<string, string> $extra Valeurs enregistrées.
			 */
			do_action( 'ksps_period_fields', $base, $extra );
			?>
			<button type="button" class="button-link ksps-remove-period" aria-label="<?php esc_attr_e( 'Remove these opening hours', 'kafestudio-pickup-slots' ); ?>">×</button>
		</div>
		<?php
	}

	public static function lengthLabel( int $len ): string {
		if ( 0 === $len ) {
			return __( 'Whole opening period (no split)', 'kafestudio-pickup-slots' );
		}
		if ( $len < 60 ) {
			/* translators: %d: number of minutes */
			return sprintf( __( 'Every %d minutes', 'kafestudio-pickup-slots' ), $len );
		}
		if ( 60 === $len ) {
			return __( 'Every hour', 'kafestudio-pickup-slots' );
		}
		/* translators: %s: duration, e.g. "1 h 30" */
		return sprintf( __( 'Every %s', 'kafestudio-pickup-slots' ), self::duration( $len ) );
	}

	public static function duration( int $minutes ): string {
		$h = intdiv( $minutes, 60 );
		$m = $minutes % 60;
		if ( 0 === $h ) {
			/* translators: %d: minutes */
			return sprintf( _n( '%d minute', '%d minutes', $m, 'kafestudio-pickup-slots' ), $m );
		}
		if ( 0 === $m ) {
			/* translators: %d: hours */
			return sprintf( _n( '%d hour', '%d hours', $h, 'kafestudio-pickup-slots' ), $h );
		}
		/* translators: 1: hours, 2: minutes, e.g. "1 h 30 min" */
		return sprintf( __( '%1$d h %2$02d min', 'kafestudio-pickup-slots' ), $h, $m );
	}

	public static function fromPost( array $raw ): WeeklySchedule {
		return WeeklySchedule::fromArray( $raw );
	}

	/** Aperçu : les prochains créneaux que verront les clients. */
	public static function preview( Location $location ): void {
		$availability = new Availability( Options::rules(), Options::closures() );
		$days         = array_slice( $availability->forLocation( $location, current_datetime() ), 0, 3, true );
		?>
		<div class="ksps-preview">
			<h3><?php esc_html_e( 'What your customers can choose right now', 'kafestudio-pickup-slots' ); ?></h3>
			<?php if ( ! $days ) : ?>
				<p><?php esc_html_e( 'Nothing yet: add opening hours, or check your closing days and order deadline.', 'kafestudio-pickup-slots' ); ?></p>
			<?php else : ?>
				<ul>
					<?php foreach ( $days as $ymd => $slots ) : ?>
						<li>
							<?php echo wp_kses( Labels::colon( '<strong>' . esc_html( Labels::date( $ymd, true ) ) . '</strong>' ), [ 'strong' => [] ] ); ?>
							<?php
							$labels = array_map( static fn( $s ) => Labels::range( $s->start, $s->end ), array_slice( $slots, 0, 8 ) );
							echo esc_html( implode( ' · ', $labels ) . ( count( $slots ) > 8 ? ' …' : '' ) );
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
