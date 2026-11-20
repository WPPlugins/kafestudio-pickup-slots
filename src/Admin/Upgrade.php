<?php
/**
 * Bandeau « Passer à la version Pro » et page qui présente la version Pro, un
 * plugin distinct vendu sur Freemius.
 *
 * Règles du répertoire WordPress.org respectées :
 * - rien n'est verrouillé : tout ce que contient ce plugin fonctionne, sans clé ;
 * - aucune clé de licence n'est demandée ni gardée ici, et aucun code n'est
 *   téléchargé depuis un autre serveur : la page renvoie vers la page d'achat ;
 * - le bandeau ne s'affiche que sur les écrans du plugin, et peut être masqué.
 *
 * Une extension peut masquer bandeau et page par le filtre « ksps_upgrade_page »
 * (voir Plugin::boot).
 */

namespace KafeStudio\PickupSlots\Admin;

use KafeStudio\PickupSlots\Language;
use KafeStudio\PickupSlots\Settings\SettingsPage;

defined( 'ABSPATH' ) || exit;

final class Upgrade {

	public const SLUG       = 'ksps-pro';
	private const HIDE_META = 'ksps_hide_pro_banner';

	/** Produit et plan payant « Pro » Freemius (tableau de bord Freemius › Plans), pour le lien d'achat. */
	private const FS_PRODUCT_ID = '44937';
	private const FS_PLAN_ID    = '79221';

	public function register(): void {
		add_action( 'admin_menu', [ $this, 'menu' ], 60 );
		add_action( 'admin_post_ksps_hide_pro_banner', [ $this, 'hideBanner' ] );
		add_action( 'ksps_settings_top', [ $this, 'banner' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( KSPS_FILE ), [ $this, 'actionLink' ], 20 );
	}

	public static function url( array $args = [] ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	/** Page d'achat : paiement Freemius dès que le produit existe, sinon le site de l'éditeur. */
	public static function pricingUrl(): string {
		// Langue de la page de paiement : celle réellement utilisée par l'extension.
		$lang = Language::shortCode();
		$url  = '' !== self::FS_PLAN_ID && '' !== self::FS_PRODUCT_ID
			? 'https://checkout.freemius.com/mode/page/plugin/' . self::FS_PRODUCT_ID . '/plan/' . self::FS_PLAN_ID . '/?licenses=1&billing_cycle=annual&currency=eur&language=' . $lang
			: 'https://kafestudio.fr/';
		return (string) apply_filters( 'ksps_pricing_url', $url );
	}

	public function menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Time slots Pro', 'kafestudio-pickup-slots' ),
			__( 'Time slots Pro', 'kafestudio-pickup-slots' ),
			'manage_woocommerce',
			self::SLUG,
			[ $this, 'render' ]
		);
	}

	public function actionLink( array $links ): array {
		$links[] = '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Go Pro', 'kafestudio-pickup-slots' ) . '</a>';
		return $links;
	}

	// ------------------------------------------------------------------ bandeau

	public function banner(): void {
		if ( get_user_meta( get_current_user_id(), self::HIDE_META, true ) ) {
			return;
		}
		$hide = wp_nonce_url( admin_url( 'admin-post.php?action=ksps_hide_pro_banner' ), 'ksps_hide_pro_banner' );
		?>
		<div class="ksps-banner">
			<div class="ksps-banner__text">
				<strong><?php esc_html_e( 'Pro version: never take more orders than you can prepare.', 'kafestudio-pickup-slots' ); ?></strong>
				<span><?php esc_html_e( 'Maximum orders per slot, delivery areas by postcode, daily production list, rules per product.', 'kafestudio-pickup-slots' ); ?></span>
			</div>
			<a class="button button-primary" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Discover the Pro version', 'kafestudio-pickup-slots' ); ?></a>
			<a class="ksps-banner__hide" href="<?php echo esc_url( $hide ); ?>"><?php esc_html_e( 'Hide', 'kafestudio-pickup-slots' ); ?></a>
		</div>
		<?php
	}

	public function hideBanner(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'ksps_hide_pro_banner' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'kafestudio-pickup-slots' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::HIDE_META, 1 );
		wp_safe_redirect( wp_get_referer() ?: SettingsPage::url() );
		exit;
	}

	// ------------------------------------------------------------------ page

	public function render(): void {
		?>
		<div class="wrap ksps-up">
			<h1><?php esc_html_e( 'Time slots Pro', 'kafestudio-pickup-slots' ); ?></h1>

			<div class="ksps-up__hero">
				<h2><?php esc_html_e( 'Take only the orders you can prepare, and know exactly what to prepare', 'kafestudio-pickup-slots' ); ?></h2>
				<p><?php esc_html_e( 'Caterers, bakers, cheese shops, greengrocers and farmers use the Pro version to cap orders per time slot, deliver by postcode and print each morning the total quantities to prepare.', 'kafestudio-pickup-slots' ); ?></p>
				<a class="button button-primary button-hero" href="<?php echo esc_url( self::pricingUrl() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See pricing and buy (from €59/year)', 'kafestudio-pickup-slots' ); ?></a>
			</div>

			<div class="ksps-up__cols">
				<section class="ksps-up__card">
					<h3><?php esc_html_e( 'What the Pro version adds', 'kafestudio-pickup-slots' ); ?></h3>
					<ul class="ksps-up__list">
						<li><?php esc_html_e( 'Maximum number of orders per time slot: a full slot is no longer offered, the last places are shown to customers.', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Delivery areas by postcode, each with its own fee, minimum order and delivery hours.', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Daily production list: total quantities per product, then orders by pickup point and time slot. Printable, exportable, and emailed to you when orders close.', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Rules per product: a cake to order 48 hours ahead, a bread only available on Saturdays.', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'A step-by-step setup guide.', 'kafestudio-pickup-slots' ); ?></li>
					</ul>
				</section>
				<section class="ksps-up__card">
					<h3><?php esc_html_e( 'Already included in your free version', 'kafestudio-pickup-slots' ); ?></h3>
					<ul class="ksps-up__list ksps-up__list--free">
						<li><?php esc_html_e( 'Pickup time slots per weekday', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Several pickup points, each with its own opening hours', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Order deadline and preparation time', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Closing days and holidays', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Time slot in the order, the orders list and the emails', 'kafestudio-pickup-slots' ); ?></li>
						<li><?php esc_html_e( 'Block checkout and classic checkout', 'kafestudio-pickup-slots' ); ?></li>
					</ul>
					<p class="description"><?php esc_html_e( 'Nothing of this goes away: the Pro version is installed over this one and keeps your settings and orders.', 'kafestudio-pickup-slots' ); ?></p>
				</section>
			</div>

			<section class="ksps-up__card ksps-up__how">
				<h3><?php esc_html_e( 'How to switch to the Pro version', 'kafestudio-pickup-slots' ); ?></h3>
				<ol class="ksps-up__steps">
					<li>
						<strong><?php esc_html_e( 'Download the Pro version.', 'kafestudio-pickup-slots' ); ?></strong>
						<?php
						printf(
							/* translators: %s: link to the Freemius customer area */
							esc_html__( 'The link is in the email you received after your purchase, or in your %s.', 'kafestudio-pickup-slots' ),
							'<a href="https://users.freemius.com/" target="_blank" rel="noopener">' . esc_html__( 'customer area', 'kafestudio-pickup-slots' ) . '</a>'
						);
						?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Install it in place of this one.', 'kafestudio-pickup-slots' ); ?></strong>
						<?php esc_html_e( 'Plugins › Add New › Upload Plugin, then “Replace current with uploaded”. Your settings and orders are kept.', 'kafestudio-pickup-slots' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Enter your license key in the Pro version.', 'kafestudio-pickup-slots' ); ?></strong>
						<?php esc_html_e( 'It asks for it right after activation. A guide then helps you set up the Pro features.', 'kafestudio-pickup-slots' ); ?>
					</li>
				</ol>
			</section>
		</div>
		<?php
	}
}
