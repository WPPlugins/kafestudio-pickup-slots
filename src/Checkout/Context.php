<?php
/**
 * Ce que le client doit choisir pour le panier en cours, dans les deux tunnels
 * de paiement (classique et en blocs) :
 *
 * - le mode : retrait, livraison, ou rien (expédition par colis…), selon le mode
 *   de livraison choisi et le réglage « Demander un créneau » ;
 * - les lieux possibles et leurs créneaux disponibles maintenant.
 *
 * Les deux tunnels partagent la même session WooCommerce : le mode de livraison
 * choisi y est lu de la même façon.
 */

namespace KafeStudio\PickupSlots\Checkout;

use KafeStudio\PickupSlots\Domain\Availability;
use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\Slot;
use KafeStudio\PickupSlots\Labels;
use KafeStudio\PickupSlots\Settings\Options;

defined( 'ABSPATH' ) || exit;

final class Context {

	/** Modes de livraison WooCommerce qui sont un retrait sur place. */
	public static function pickupMethods(): array {
		return (array) apply_filters( 'ksps_pickup_methods', [ 'local_pickup', 'pickup_location' ] );
	}

	/** Mode de livraison choisi (sans le numéro d'instance), ou '' si aucun. */
	public static function chosenMethod(): string {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return '';
		}
		$chosen = (array) WC()->session->get( 'chosen_shipping_methods', [] );
		$first  = (string) ( reset( $chosen ) ?: '' );
		return (string) strtok( $first, ':' );
	}

	public static function needsShipping(): bool {
		return function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping();
	}

	/**
	 * Retrait (« pickup »), livraison (« delivery ») ou null si aucun créneau n'est à demander.
	 */
	public static function mode(): ?string {
		$method = self::chosenMethod();
		$mode   = null;
		if ( '' !== $method && in_array( $method, self::pickupMethods(), true ) ) {
			$mode = Location::PICKUP;
		} else {
			$ask = Options::askFor();
			if ( Options::ASK_ALL === $ask ) {
				$mode = Location::PICKUP;
			} elseif ( Options::ASK_ALL_DELIVERY === $ask ) {
				$mode = Location::DELIVERY;
			}
		}
		/**
		 * Mode du créneau à demander (point d'extension).
		 *
		 * @param string|null $mode   'pickup', 'delivery' ou null.
		 * @param string      $method Mode de livraison WooCommerce choisi.
		 */
		return apply_filters( 'ksps_checkout_mode', $mode, $method );
	}

	/**
	 * Où le tunnel en blocs affiche le choix : sous le choix du point de retrait
	 * WooCommerce, sous les modes de livraison, ou (sans livraison) sous les coordonnées.
	 */
	public static function area(): string {
		if ( ! self::needsShipping() ) {
			return 'contact';
		}
		// Valeur par défaut seulement : le script des blocs choisit lui-même entre l'onglet
		// Retrait et les modes de livraison (prefersCollection), car l'ancien local_pickup
		// apparaît dans l'un ou l'autre selon que le retrait des blocs est activé.
		return in_array( self::chosenMethod(), [ 'pickup_location', 'local_pickup' ], true ) ? 'pickup' : 'shipping';
	}

	/**
	 * Lieux entre lesquels le client choisit.
	 *
	 * @return array<string, Location>
	 */
	public static function locations( ?string $mode ): array {
		if ( null === $mode ) {
			return [];
		}
		$all = Options::locations();
		if ( Location::DELIVERY === $mode && Options::ASK_ALL_DELIVERY === Options::askFor() ) {
			// Le commerçant livre lui-même toutes les commandes, aux horaires du point principal.
			$list = isset( $all['main'] ) ? [ 'main' => $all['main'] ] : [];
		} else {
			$list = array_filter( $all, static fn( Location $l ) => $l->kind === $mode );
		}
		return (array) apply_filters( 'ksps_checkout_locations', $list, $mode );
	}

	/** Calcul des disponibilités ; une extension peut y ajouter ses filtres (Availability::withFilter). */
	public static function availability(): Availability {
		$availability = new Availability( Options::rules(), Options::closures() );
		return apply_filters( 'ksps_availability', $availability );
	}

	/** Messages à montrer au-dessus du choix (ex. délai imposé par un produit). @return string[] */
	public static function notices(): array {
		return (array) apply_filters( 'ksps_checkout_notices', [] );
	}

	/**
	 * Données du choix pour l'affichage (tunnel classique et en blocs).
	 */
	public static function payload(): array {
		$mode = self::mode();
		$out  = [
			'mode'      => $mode,
			'area'      => self::area(),
			'required'  => Options::required(),
			'title'     => Location::DELIVERY === $mode ? __( 'Delivery time', 'kafestudio-pickup-slots' ) : __( 'Pickup time', 'kafestudio-pickup-slots' ),
			/**
			 * Libellé du choix du lieu, affiché quand plusieurs lieux sont proposés.
			 *
			 * @param string      $label « Pickup point ».
			 * @param string|null $mode  'pickup', 'delivery' ou null.
			 */
			'placeLabel' => (string) apply_filters( 'ksps_place_label', __( 'Pickup point', 'kafestudio-pickup-slots' ), $mode ),
			'notices'   => [],
			'locations' => [],
		];
		if ( null === $mode ) {
			return $out;
		}
		$out['notices'] = self::notices();
		$availability   = self::availability();
		$now            = current_datetime();
		foreach ( self::locations( $mode ) as $loc ) {
			$days = [];
			foreach ( $availability->forLocation( $loc, $now ) as $ymd => $slots ) {
				$days[] = [
					'date'  => $ymd,
					'label' => Labels::date( $ymd, true ),
					'slots' => array_map( [ self::class, 'slotData' ], $slots ),
				];
			}
			$out['locations'][] = [
				'id'      => $loc->id,
				'name'    => $loc->name,
				'address' => Location::PICKUP === $mode ? $loc->address : '',
				'days'    => $days,
			];
		}
		return $out;
	}

	private static function slotData( Slot $slot ): array {
		/**
		 * Libellé d'un créneau proposé au client (point d'extension).
		 *
		 * @param string $label « 9:00 – 9:30 ».
		 * @param Slot   $slot  Le créneau.
		 */
		$label = (string) apply_filters( 'ksps_slot_label', Labels::range( $slot->start, $slot->end ), $slot );
		return [
			'start' => \KafeStudio\PickupSlots\Domain\Time::hhmm( $slot->start ),
			'label' => $label,
		];
	}

	/**
	 * Vérifie le choix envoyé par le client. Renvoie le créneau, null si aucun
	 * créneau n'est à demander (ou facultatif et laissé vide), ou un message d'erreur.
	 *
	 * @return array{slot:Slot, location:Location, mode:string}|string|null
	 */
	public static function validate( string $locationId, string $date, string $start ) {
		$mode = self::mode();
		if ( null === $mode ) {
			return null;
		}
		$locations = self::locations( $mode );
		if ( '' === $locationId && 1 === count( $locations ) ) {
			$locationId = (string) array_key_first( $locations );
		}
		// Jour choisi mais pas d'heure : c'est un oubli, pas un créneau devenu indisponible.
		if ( '' === $start ) {
			if ( ! Options::required() ) {
				return null;
			}
			return Location::DELIVERY === $mode
				? __( 'Please choose a delivery time.', 'kafestudio-pickup-slots' )
				: __( 'Please choose a pickup time.', 'kafestudio-pickup-slots' );
		}
		$loc     = $locations[ $locationId ] ?? null;
		$minutes = \KafeStudio\PickupSlots\Domain\Time::parse( $start );
		$slot    = $loc && null !== $minutes ? self::availability()->find( $loc, current_datetime(), $date, $minutes ) : null;
		if ( ! $slot ) {
			return __( 'The time slot you chose is no longer available. Please choose another one.', 'kafestudio-pickup-slots' );
		}
		return [ 'slot' => $slot, 'location' => $loc, 'mode' => $mode ];
	}
}
