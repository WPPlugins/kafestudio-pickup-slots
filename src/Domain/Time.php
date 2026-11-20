<?php
/**
 * Heures de la journée en minutes depuis minuit (0 à 1440), et leur affichage.
 *
 * Quatre styles d'affichage :
 * - « fr »   : 9 h, 12 h 30, 9 h – 12 h 30 (typographie française) ;
 * - « H »    : 9:00, 12:30 (espagnol, allemand, italien : heure sans zéro devant) ;
 * - « 24h »  : 09:00, 12:30 ;
 * - « 12h »  : 9:00 am, 12:30 pm.
 */

namespace KafeStudio\PickupSlots\Domain;

defined( 'ABSPATH' ) || exit;

final class Time {

	/** « 09:00 » ou « 9:00 » → 540. Null si l'heure n'est pas valide. 24:00 accepté (fin de journée). */
	public static function parse( string $value ): ?int {
		if ( ! preg_match( '/^\s*(\d{1,2})\s*[:hH]\s*(\d{2})?\s*$/', $value, $m ) ) {
			return null;
		}
		$h   = (int) $m[1];
		$min = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : 0;
		if ( $min > 59 || $h > 24 || ( 24 === $h && $min > 0 ) ) {
			return null;
		}
		return $h * 60 + $min;
	}

	/** 540 → « 09:00 » (format de stockage et des champs <input type="time">). */
	public static function hhmm( int $minutes ): string {
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}

	public static function format( int $minutes, string $style = '24h' ): string {
		$h = intdiv( $minutes, 60 );
		$m = $minutes % 60;
		switch ( $style ) {
			case 'fr':
				return $m ? sprintf( "%d\u{a0}h\u{a0}%02d", $h, $m ) : sprintf( "%d\u{a0}h", $h );
			case 'H':
				return sprintf( '%d:%02d', $h, $m );
			case '12h':
				$suffix = ( $h % 24 ) < 12 ? 'am' : 'pm';
				$h12    = $h % 12 ?: 12;
				return sprintf( "%d:%02d\u{a0}%s", $h12, $m, $suffix );
			default:
				return self::hhmm( $minutes );
		}
	}

	/** Plage horaire : « 9 h – 12 h 30 ». */
	public static function range( int $start, int $end, string $style = '24h' ): string {
		return self::format( $start, $style ) . "\u{a0}– " . self::format( $end, $style );
	}
}
