<?php
/**
 * Langue de l'extension, indépendante de celle du site si le commerçant le veut.
 *
 * Réglage « Plugin language » (ksps_settings['language']) :
 * - « site » (défaut) : langue de WordPress (celle du site, ou de l'utilisateur
 *   dans l'administration) ; anglais si aucune traduction n'existe ;
 * - « en » : anglais partout, aucune traduction chargée ;
 * - une langue (« fr_FR »…) : cette langue partout, même sur un site dans une
 *   autre langue. Seules les langues dont une traduction de l'extension est
 *   installée sont proposées (wp-content/languages/plugins/, traductions de
 *   translate.wordpress.org, ou dossier languages/ de l'extension) ; si le
 *   fichier disparaît, l'extension repasse en anglais.
 *
 * Un site en fr_CA, de_AT… reçoit, à défaut de sa propre traduction, une
 * traduction installée de la même langue (fr_FR, de_DE…).
 *
 * Le filtre « plugin_locale » est limité à notre domaine de texte. Le .mo voulu
 * est chargé à « init » (priorité 1, avant tout affichage) puis à chaque
 * changement de langue (switch_to_locale, utilisé par WooCommerce pour les
 * e-mails) : le choix vaut aussi pour les e-mails envoyés.
 *
 * Depuis WordPress 6.5, les traductions sont rangées par langue et lues dans la
 * langue courante de WordPress : le fichier choisi (français par exemple) est
 * donc chargé SOUS la langue courante (en_US sur un site anglais), sinon il ne
 * serait jamais lu. Tout autre chargement de notre domaine (chargement à la
 * demande de WordPress) est bloqué par « override_load_textdomain ».
 *
 * Les textes du JavaScript sont traduits côté PHP (get_script_data,
 * wp_localize_script) : ils suivent donc le même réglage.
 */

namespace KafeStudio\PickupSlots;

use KafeStudio\PickupSlots\Settings\Options;

defined( 'ABSPATH' ) || exit;

final class Language {

	public const SITE    = 'site';
	public const ENGLISH = 'en';

	/** Noms de langue écrits dans leur propre langue (jamais traduits) ; sinon le code de la langue. */
	private const NAMES = [
		'fr_FR' => 'Français',
		'fr_CA' => 'Français (Canada)',
		'es_ES' => 'Español',
		'de_DE' => 'Deutsch',
		'it_IT' => 'Italiano',
		'nl_NL' => 'Nederlands',
		'pt_PT' => 'Português',
		'pt_BR' => 'Português do Brasil',
	];

	/** Langue réellement chargée ('' = anglais, texte source). */
	private static string $active = '';

	/** Vrai pendant notre propre chargement : les autres sont bloqués. */
	private static bool $loading = false;

	public static function register(): void {
		add_filter( 'plugin_locale', [ self::class, 'pluginLocale' ], 10, 2 );
		add_filter( 'override_load_textdomain', [ self::class, 'blockOtherLoads' ], 10, 2 );
		add_action( 'init', [ self::class, 'load' ], 1 );
		add_action( 'change_locale', [ self::class, 'load' ] );
	}

	/** @return array<string, string> */
	public static function choices(): array {
		$out = [
			self::SITE    => __( 'Site language (default)', 'kafestudio-pickup-slots' ),
			self::ENGLISH => 'English',
		];
		foreach ( self::installed() as $locale ) {
			$out[ $locale ] = self::NAMES[ $locale ] ?? $locale;
		}
		return $out;
	}

	/**
	 * Langues dont une traduction de l'extension est installée (fichier .mo ou
	 * .l10n.php), dans wp-content/languages/plugins/ ou dans languages/.
	 *
	 * @return string[]
	 */
	public static function installed(): array {
		$found = [];
		foreach ( [ WP_LANG_DIR . '/plugins/', KSPS_DIR . 'languages/' ] as $dir ) {
			foreach ( [ '.mo', '.l10n.php' ] as $ext ) {
				foreach ( (array) glob( $dir . Plugin::TEXT_DOMAIN . '-*' . $ext ) as $file ) {
					$locale = substr( basename( (string) $file ), strlen( Plugin::TEXT_DOMAIN ) + 1, -strlen( $ext ) );
					if ( preg_match( '/^[a-z]{2,3}(?:_[A-Z]{2})?(?:_[a-z0-9]+)?$/', $locale ) && 'en_US' !== $locale ) {
						$found[ $locale ] = true;
					}
				}
			}
		}
		ksort( $found );
		return array_keys( $found );
	}

	public static function choice(): string {
		$choice = (string) ( Options::get()['language'] ?? self::SITE );
		// Sans passer par choices() : pas de texte traduit ici (appelé pendant le chargement des traductions).
		return in_array( $choice, array_merge( [ self::SITE, self::ENGLISH ], self::installed() ), true ) ? $choice : self::SITE;
	}

	/**
	 * Langue à charger pour un réglage et une langue WordPress donnés ('' = anglais).
	 * Calcul pur, testé sans WordPress.
	 */
	public static function resolve( string $choice, string $wpLocale ): string {
		if ( self::ENGLISH === $choice ) {
			return '';
		}
		$locale = self::SITE === $choice ? $wpLocale : $choice;
		return ( '' === $locale || 'en_US' === $locale ) ? '' : $locale;
	}

	/**
	 * Fichiers à essayer pour une langue : la langue exacte, puis une traduction
	 * installée de la même langue (« de_CH_informal » → « de_DE »). Calcul pur.
	 *
	 * @param string[] $installed langues installées (voir installed()).
	 * @return string[]
	 */
	public static function candidates( string $locale, array $installed ): array {
		$list = [ $locale ];
		foreach ( $installed as $other ) {
			if ( $other !== $locale && substr( $other, 0, 3 ) === substr( $locale, 0, 3 ) ) {
				$list[] = $other;
			}
		}
		return $list;
	}

	/** Filtre « plugin_locale », pour notre domaine seulement. */
	public static function pluginLocale( $locale, $domain = '' ) {
		if ( Plugin::TEXT_DOMAIN !== $domain ) {
			return $locale;
		}
		$resolved = self::resolve( self::choice(), (string) $locale );
		return '' === $resolved ? 'en_US' : $resolved;
	}

	/** Seul notre chargeur charge notre domaine (pas le chargement à la demande de WordPress). */
	public static function blockOtherLoads( $override, $domain ) {
		return ( Plugin::TEXT_DOMAIN === $domain && ! self::$loading ) ? true : $override;
	}

	/**
	 * Charge la traduction voulue : celle de translate.wordpress.org si elle existe
	 * (wp-content/languages/plugins), sinon celle livrée avec l'extension.
	 */
	public static function load(): void {
		$domain       = Plugin::TEXT_DOMAIN;
		$wpLocale     = determine_locale();
		// Filtre de WordPress (pas le nôtre), appliqué comme load_plugin_textdomain() le fait.
		$locale       = (string) apply_filters( 'plugin_locale', $wpLocale, $domain ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		self::$active = '';
		unload_textdomain( $domain );

		if ( '' === $locale || 'en_US' === $locale ) {
			return; // Anglais : texte source, rien à charger.
		}
		self::$loading = true;
		foreach ( self::candidates( $locale, self::installed() ) as $candidate ) {
			foreach ( [ WP_LANG_DIR . '/plugins/', KSPS_DIR . 'languages/' ] as $dir ) {
				// Fichier de la langue choisie, rangé sous la langue courante de WordPress.
				if ( load_textdomain( $domain, $dir . $domain . '-' . $candidate . '.mo', $wpLocale ) ) {
					self::$active = $candidate;
					break 2;
				}
			}
		}
		self::$loading = false;
	}

	/** Langue des textes de l'extension en ce moment ('' = anglais). */
	public static function active(): string {
		return self::$active;
	}

	public static function isFrench(): bool {
		return str_starts_with( self::$active, 'fr' );
	}

	/** Code court pour les liens externes (paiement Freemius) : « fr », « es », « de », « it » ou « en ». */
	public static function shortCode(): string {
		$code = substr( self::$active, 0, 2 );
		return in_array( $code, [ 'fr', 'es', 'de', 'it' ], true ) ? $code : 'en';
	}
}
