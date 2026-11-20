<?php
/**
 * Textes affichés aux clients et au commerçant : dates, heures, créneaux.
 */

namespace KafeStudio\PickupSlots;

use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\Time;

defined( 'ABSPATH' ) || exit;

final class Labels {

	/**
	 * Style des heures selon la langue de l'extension : 9 h 30 en français,
	 * 9:30 en espagnol, allemand et italien, et en anglais celui du réglage
	 * WordPress (9:30 am ou 09:30).
	 */
	public static function timeStyle(): string {
		if ( Language::isFrench() ) {
			return 'fr';
		}
		if ( in_array( substr( Language::active(), 0, 2 ), [ 'es', 'de', 'it' ], true ) ) {
			return 'H';
		}
		return preg_match( '/[aA]/', (string) get_option( 'time_format', 'H:i' ) ) ? '12h' : '24h';
	}

	public static function time( int $minutes ): string {
		return Time::format( $minutes, self::timeStyle() );
	}

	public static function range( int $start, int $end ): string {
		return Time::range( $start, $end, self::timeStyle() );
	}

	/** « Tuesday, November 17 » / « mardi 17 novembre », avec l'année si ce n'est pas l'année en cours. */
	public static function date( string $ymd, bool $relative = false ): string {
		$tz   = wp_timezone();
		$day  = new \DateTimeImmutable( $ymd, $tz );
		$now  = current_datetime();
		$same = $day->format( 'Y' ) === $now->format( 'Y' );
		/* translators: date format for a pickup day (PHP letters l D j d F M n m Y y; backslash to escape), see https://www.php.net/manual/datetime.format.php */
		$format = $same ? __( 'l, F j', 'kafestudio-pickup-slots' ) : __( 'l, F j, Y', 'kafestudio-pickup-slots' );
		$label  = self::formatDate( $format, $day );
		if ( $relative ) {
			$today = $now->format( 'Y-m-d' );
			if ( $ymd === $today ) {
				/* translators: %s: date, e.g. "Tuesday, November 17" */
				return sprintf( __( 'Today, %s', 'kafestudio-pickup-slots' ), $label );
			}
			if ( $ymd === $now->modify( '+1 day' )->format( 'Y-m-d' ) ) {
				/* translators: %s: date, e.g. "Wednesday, November 18" */
				return sprintf( __( 'Tomorrow, %s', 'kafestudio-pickup-slots' ), $label );
			}
		}
		return $label;
	}

	/**
	 * Formate une date avec les noms de jours et de mois de l'extension, et non
	 * ceux de WordPress : un site en français dont l'extension est réglée en
	 * anglais affiche « Tuesday, November 17 », et inversement.
	 * Lettres prises en charge : l D j d N F M n m Y y, « \ » pour échapper.
	 */
	public static function formatDate( string $format, \DateTimeInterface $day ): string {
		$out = '';
		$len = strlen( $format );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $format[ $i ];
			if ( '\\' === $c && $i + 1 < $len ) {
				$out .= $format[ ++$i ];
				continue;
			}
			switch ( $c ) {
				case 'l':
					$out .= self::weekday( (int) $day->format( 'N' ) );
					break;
				case 'D':
					$out .= self::weekdayShort( (int) $day->format( 'N' ) );
					break;
				case 'F':
					$out .= self::month( (int) $day->format( 'n' ) );
					break;
				case 'M':
					$out .= self::monthShort( (int) $day->format( 'n' ) );
					break;
				case 'j':
				case 'd':
				case 'N':
				case 'n':
				case 'm':
				case 'Y':
				case 'y':
					$out .= $day->format( $c );
					break;
				default:
					$out .= $c;
			}
		}
		return $out;
	}

	/** Nom d'un jour de la semaine (1 = lundi). */
	public static function weekday( int $iso ): string {
		switch ( ( ( $iso - 1 ) % 7 + 7 ) % 7 + 1 ) {
			case 1:
				return _x( 'Monday', 'weekday', 'kafestudio-pickup-slots' );
			case 2:
				return _x( 'Tuesday', 'weekday', 'kafestudio-pickup-slots' );
			case 3:
				return _x( 'Wednesday', 'weekday', 'kafestudio-pickup-slots' );
			case 4:
				return _x( 'Thursday', 'weekday', 'kafestudio-pickup-slots' );
			case 5:
				return _x( 'Friday', 'weekday', 'kafestudio-pickup-slots' );
			case 6:
				return _x( 'Saturday', 'weekday', 'kafestudio-pickup-slots' );
			default:
				return _x( 'Sunday', 'weekday', 'kafestudio-pickup-slots' );
		}
	}

	/** Jour abrégé (1 = lundi). */
	public static function weekdayShort( int $iso ): string {
		switch ( ( ( $iso - 1 ) % 7 + 7 ) % 7 + 1 ) {
			case 1:
				return _x( 'Mon', 'weekday abbreviation', 'kafestudio-pickup-slots' );
			case 2:
				return _x( 'Tue', 'weekday abbreviation', 'kafestudio-pickup-slots' );
			case 3:
				return _x( 'Wed', 'weekday abbreviation', 'kafestudio-pickup-slots' );
			case 4:
				return _x( 'Thu', 'weekday abbreviation', 'kafestudio-pickup-slots' );
			case 5:
				return _x( 'Fri', 'weekday abbreviation', 'kafestudio-pickup-slots' );
			case 6:
				return _x( 'Sat', 'weekday abbreviation', 'kafestudio-pickup-slots' );
			default:
				return _x( 'Sun', 'weekday abbreviation', 'kafestudio-pickup-slots' );
		}
	}

	/** Nom du mois (1 = janvier). */
	public static function month( int $n ): string {
		$months = [
			1  => _x( 'January', 'month name', 'kafestudio-pickup-slots' ),
			2  => _x( 'February', 'month name', 'kafestudio-pickup-slots' ),
			3  => _x( 'March', 'month name', 'kafestudio-pickup-slots' ),
			4  => _x( 'April', 'month name', 'kafestudio-pickup-slots' ),
			5  => _x( 'May', 'month name', 'kafestudio-pickup-slots' ),
			6  => _x( 'June', 'month name', 'kafestudio-pickup-slots' ),
			7  => _x( 'July', 'month name', 'kafestudio-pickup-slots' ),
			8  => _x( 'August', 'month name', 'kafestudio-pickup-slots' ),
			9  => _x( 'September', 'month name', 'kafestudio-pickup-slots' ),
			10 => _x( 'October', 'month name', 'kafestudio-pickup-slots' ),
			11 => _x( 'November', 'month name', 'kafestudio-pickup-slots' ),
			12 => _x( 'December', 'month name', 'kafestudio-pickup-slots' ),
		];
		return $months[ $n ] ?? '';
	}

	/** Mois abrégé (1 = janvier). */
	public static function monthShort( int $n ): string {
		$months = [
			1  => _x( 'Jan', 'month abbreviation', 'kafestudio-pickup-slots' ),
			2  => _x( 'Feb', 'month abbreviation', 'kafestudio-pickup-slots' ),
			3  => _x( 'Mar', 'month abbreviation', 'kafestudio-pickup-slots' ),
			4  => _x( 'Apr', 'month abbreviation', 'kafestudio-pickup-slots' ),
			5  => _x( 'May', 'month abbreviation', 'kafestudio-pickup-slots' ),
			6  => _x( 'Jun', 'month abbreviation', 'kafestudio-pickup-slots' ),
			7  => _x( 'Jul', 'month abbreviation', 'kafestudio-pickup-slots' ),
			8  => _x( 'Aug', 'month abbreviation', 'kafestudio-pickup-slots' ),
			9  => _x( 'Sep', 'month abbreviation', 'kafestudio-pickup-slots' ),
			10 => _x( 'Oct', 'month abbreviation', 'kafestudio-pickup-slots' ),
			11 => _x( 'Nov', 'month abbreviation', 'kafestudio-pickup-slots' ),
			12 => _x( 'Dec', 'month abbreviation', 'kafestudio-pickup-slots' ),
		];
		return $months[ $n ] ?? '';
	}

	/**
	 * « Label: » en anglais, « Libellé : » en français (espace insécable) : jamais de
	 * deux-points écrits en dur. Le libellé n'est pas échappé.
	 */
	public static function colon( string $label ): string {
		/* translators: %s: a label followed by a colon, e.g. "Pickup:" (French: "%s :" with a non-breaking space) */
		return sprintf( __( '%s:', 'kafestudio-pickup-slots' ), $label );
	}

	public static function mode( string $mode ): string {
		return Location::DELIVERY === $mode ? __( 'Delivery', 'kafestudio-pickup-slots' ) : __( 'Pickup', 'kafestudio-pickup-slots' );
	}

	/** Phrase complète : « Tuesday, November 17, 9:00 – 9:30 ». */
	public static function slot( string $ymd, int $start, int $end ): string {
		/* translators: 1: date, 2: time range */
		return sprintf( __( '%1$s, %2$s', 'kafestudio-pickup-slots' ), self::date( $ymd ), self::range( $start, $end ) );
	}
}
