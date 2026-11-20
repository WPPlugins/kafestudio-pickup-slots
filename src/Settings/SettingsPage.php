<?php
/**
 * Page WooCommerce › Créneaux de retrait : horaires, points de retrait, règles
 * de commande, fermetures et aide. Une extension peut y ajouter ses onglets par
 * le filtre « ksps_settings_tabs ».
 */

namespace KafeStudio\PickupSlots\Settings;

use KafeStudio\PickupSlots\Language;
use KafeStudio\PickupSlots\Domain\Closure;
use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Domain\OrderingRules;
use KafeStudio\PickupSlots\Domain\Time;
use KafeStudio\PickupSlots\Labels;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	public const SLUG = 'ksps-settings';

	public function register(): void {
		add_action( 'admin_menu', [ $this, 'menu' ], 55 );
		add_action( 'admin_post_ksps_save', [ $this, 'save' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
	}

	public static function url( string $tab = '', array $args = [] ): string {
		$base = admin_url( 'admin.php?page=' . self::SLUG );
		return add_query_arg( array_filter( [ 'tab' => $tab ] ) + $args, $base );
	}

	/** Écrans du plugin (pour les styles et scripts). */
	public static function isOwnScreen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && false !== strpos( (string) $screen->id, 'ksps-' );
	}

	public function menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Pickup & delivery time slots', 'kafestudio-pickup-slots' ),
			__( 'Time slots', 'kafestudio-pickup-slots' ),
			'manage_woocommerce',
			self::SLUG,
			[ $this, 'render' ]
		);
	}

	public function assets(): void {
		if ( ! self::isOwnScreen() ) {
			return;
		}
		wp_enqueue_style( 'ksps-admin', KSPS_URL . 'assets/css/admin.css', [], KSPS_VERSION );
		wp_enqueue_script( 'ksps-admin', KSPS_URL . 'assets/js/admin.js', [], KSPS_VERSION, true );
		wp_localize_script(
			'ksps-admin',
			'kspsAdmin',
			[ 'confirmCopy' => __( 'Replace the opening hours of every other day with Monday’s?', 'kafestudio-pickup-slots' ) ]
		);
	}

	/** @return array<string, array{label:string, render:callable, save?:callable}> */
	public function tabs(): array {
		$tabs = [
			'hours'    => [ 'label' => __( 'Opening hours', 'kafestudio-pickup-slots' ), 'render' => [ $this, 'renderHours' ], 'save' => [ $this, 'saveHours' ] ],
			'points'   => ( new PickupPoints() )->tab(),
			'rules'    => [ 'label' => __( 'Ordering rules', 'kafestudio-pickup-slots' ), 'render' => [ $this, 'renderRules' ], 'save' => [ $this, 'saveRules' ] ],
			'closures' => [ 'label' => __( 'Closing days', 'kafestudio-pickup-slots' ), 'render' => [ $this, 'renderClosures' ], 'save' => [ $this, 'saveClosures' ] ],
		];
		$tabs = (array) apply_filters( 'ksps_settings_tabs', $tabs );
		$tabs['help'] = [ 'label' => __( 'Help', 'kafestudio-pickup-slots' ), 'render' => [ $this, 'renderHelp' ] ];
		return $tabs;
	}

	private function current( array $tabs ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple navigation.
		$tab = sanitize_key( wp_unslash( (string) ( $_GET['tab'] ?? '' ) ) );
		return isset( $tabs[ $tab ] ) ? $tab : (string) array_key_first( $tabs );
	}

	public function render(): void {
		$tabs    = $this->tabs();
		$current = $this->current( $tabs );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple affichage.
		$msg = sanitize_key( wp_unslash( (string) ( $_GET['ksps_msg'] ?? '' ) ) );
		?>
		<div class="wrap ksps-wrap">
			<h1><?php esc_html_e( 'Pickup & delivery time slots', 'kafestudio-pickup-slots' ); ?></h1>
			<?php do_action( 'ksps_settings_top' ); ?>
			<?php if ( 'saved' === $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'kafestudio-pickup-slots' ); ?></p></div>
			<?php endif; ?>
			<?php do_action( 'ksps_settings_notices', $msg ); ?>
			<nav class="nav-tab-wrapper wp-clearfix">
				<?php foreach ( $tabs as $id => $tab ) : ?>
					<a href="<?php echo esc_url( self::url( $id ) ); ?>" class="nav-tab<?php echo $id === $current ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $tab['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="ksps-tab ksps-tab--<?php echo esc_attr( $current ); ?>">
				<?php if ( isset( $tabs[ $current ]['save'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ksps_save">
						<input type="hidden" name="tab" value="<?php echo esc_attr( $current ); ?>">
						<?php wp_nonce_field( 'ksps_save_' . $current ); ?>
						<?php call_user_func( $tabs[ $current ]['render'] ); ?>
						<?php submit_button( __( 'Save changes', 'kafestudio-pickup-slots' ) ); ?>
					</form>
				<?php else : ?>
					<?php call_user_func( $tabs[ $current ]['render'] ); ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	public function save(): void {
		$tabs = $this->tabs();
		$tab  = sanitize_key( wp_unslash( (string) ( $_POST['tab'] ?? '' ) ) );
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $tabs[ $tab ]['save'] ) || ! check_admin_referer( 'ksps_save_' . $tab ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'kafestudio-pickup-slots' ), 403 );
		}
		$redirect = call_user_func( $tabs[ $tab ]['save'], wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- chaque onglet valide ses champs (domaine).
		wp_safe_redirect( is_string( $redirect ) && '' !== $redirect ? $redirect : self::url( $tab, [ 'ksps_msg' => 'saved' ] ) );
		exit;
	}

	// ------------------------------------------------------------------ horaires

	public function renderHours(): void {
		$main = Options::main();
		?>
		<p class="ksps-intro"><?php esc_html_e( 'When can customers come and collect their orders? Add one or more opening periods for each day. Days without hours are closed.', 'kafestudio-pickup-slots' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ksps-main-name"><?php esc_html_e( 'Pickup point name', 'kafestudio-pickup-slots' ); ?></label></th>
				<td><input type="text" id="ksps-main-name" name="main[name]" value="<?php echo esc_attr( $main->name ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Our shop', 'kafestudio-pickup-slots' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ksps-main-address"><?php esc_html_e( 'Address shown to customers', 'kafestudio-pickup-slots' ); ?></label></th>
				<td><textarea id="ksps-main-address" name="main[address]" rows="2" class="large-text"><?php echo esc_textarea( $main->address ); ?></textarea></td>
			</tr>
		</table>
		<?php
		ScheduleEditor::render( $main->schedule, 'main[schedule]' );
		ScheduleEditor::preview( $main );
	}

	public function saveHours( array $post ): void {
		$data     = (array) ( $post['main'] ?? [] );
		$all      = Options::storedLocations();
		$main     = $all['main'];
		$main     = Location::fromArray(
			[
				'id'       => 'main',
				'kind'     => Location::PICKUP,
				'name'     => sanitize_text_field( (string) ( $data['name'] ?? '' ) ),
				'address'  => sanitize_textarea_field( (string) ( $data['address'] ?? '' ) ),
				'schedule' => (array) ( $data['schedule'] ?? [] ),
			] + $main->toArray()
		);
		$all['main'] = $main;
		Options::saveLocations( $all );
	}

	// ------------------------------------------------------------------ règles

	public function renderRules(): void {
		$s     = Options::get();
		$rules = Options::rules();
		$ask   = Options::askFor();
		$leads = [ 0, 15, 30, 45, 60, 90, 120, 180, 240, 360, 720, 1440, 2880 ];
		if ( ! in_array( $rules->leadMinutes, $leads, true ) ) {
			$leads[] = $rules->leadMinutes;
			sort( $leads );
		}
		$pickup = $this->pickupMethodsInUse();
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Ask for a time slot', 'kafestudio-pickup-slots' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Ask for a time slot', 'kafestudio-pickup-slots' ); ?></legend>
						<label class="ksps-choice"><input type="radio" name="ask_for" value="all" <?php checked( $ask, Options::ASK_ALL ); ?>>
							<?php esc_html_e( 'For every order: customers come and collect it', 'kafestudio-pickup-slots' ); ?></label>
						<label class="ksps-choice"><input type="radio" name="ask_for" value="all_delivery" <?php checked( $ask, Options::ASK_ALL_DELIVERY ); ?>>
							<?php esc_html_e( 'For every order: you deliver it yourself', 'kafestudio-pickup-slots' ); ?></label>
						<label class="ksps-choice"><input type="radio" name="ask_for" value="pickup" <?php checked( $ask, Options::ASK_PICKUP ); ?>>
							<?php esc_html_e( 'Only when the customer chooses “Local pickup” at checkout (you also ship parcels)', 'kafestudio-pickup-slots' ); ?></label>
					</fieldset>
					<p class="description">
						<?php
						if ( $pickup ) {
							/* translators: %s: list of shipping methods */
							printf( esc_html__( 'Local pickup methods found in your shop: %s.', 'kafestudio-pickup-slots' ), esc_html( implode( ', ', $pickup ) ) );
						} else {
							esc_html_e( 'No “Local pickup” shipping method is enabled in your shop. Choose one of the first two options, or enable local pickup in WooCommerce › Settings › Shipping.', 'kafestudio-pickup-slots' );
						}
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Required', 'kafestudio-pickup-slots' ); ?></th>
				<td><label><input type="checkbox" name="required" value="1" <?php checked( ! empty( $s['required'] ) ); ?>> <?php esc_html_e( 'Customers must choose a time slot to place their order', 'kafestudio-pickup-slots' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><label for="ksps-lead"><?php esc_html_e( 'Preparation time', 'kafestudio-pickup-slots' ); ?></label></th>
				<td>
					<select id="ksps-lead" name="rules[lead_minutes]">
						<?php foreach ( $leads as $m ) : ?>
							<option value="<?php echo esc_attr( (string) $m ); ?>" <?php selected( $rules->leadMinutes, $m ); ?>><?php echo esc_html( 0 === $m ? __( 'None', 'kafestudio-pickup-slots' ) : ScheduleEditor::duration( $m ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Minimum time between the order and the time slot. Without split slots, customers can still order for the current opening period if it stays open long enough.', 'kafestudio-pickup-slots' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Order deadline', 'kafestudio-pickup-slots' ); ?></th>
				<td>
					<label><input type="checkbox" name="rules[cutoff_enabled]" value="1" <?php checked( $rules->cutoffEnabled ); ?>> <?php esc_html_e( 'Stop taking orders for a day at a fixed time', 'kafestudio-pickup-slots' ); ?></label>
					<p class="ksps-inline">
						<label for="ksps-cutoff-time"><?php esc_html_e( 'Orders for a day close at', 'kafestudio-pickup-slots' ); ?></label>
						<input type="time" id="ksps-cutoff-time" name="rules[cutoff_time]" value="<?php echo esc_attr( Time::hhmm( $rules->cutoffTime ) ); ?>" step="300">
						<select name="rules[cutoff_days]" aria-label="<?php esc_attr_e( 'Which day', 'kafestudio-pickup-slots' ); ?>">
							<?php foreach ( [ 0, 1, 2, 3, 7 ] as $n ) : ?>
								<option value="<?php echo esc_attr( (string) $n ); ?>" <?php selected( $rules->cutoffDaysBefore, $n ); ?>><?php echo esc_html( self::daysBeforeLabel( $n ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="description"><?php esc_html_e( 'Examples: 08:45 the same day (lunch delivered at noon), 18:00 the day before (bread for the morning).', 'kafestudio-pickup-slots' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ksps-ahead"><?php esc_html_e( 'Book ahead', 'kafestudio-pickup-slots' ); ?></label></th>
				<td>
					<?php
					printf(
						/* translators: %s: number input */
						esc_html__( 'Customers can choose a day up to %s days ahead.', 'kafestudio-pickup-slots' ),
						'<input type="number" id="ksps-ahead" name="rules[days_ahead]" min="1" max="365" step="1" class="small-text" value="' . esc_attr( (string) $rules->daysAhead ) . '">'
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ksps-language"><?php esc_html_e( 'Plugin language', 'kafestudio-pickup-slots' ); ?></label></th>
				<td>
					<select id="ksps-language" name="language">
						<?php foreach ( Language::choices() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( Language::choice(), $value ); ?><?php echo Language::SITE === $value ? '' : ' lang="' . esc_attr( substr( $value, 0, 2 ) ) . '"'; ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Language of this plugin’s texts: settings, checkout, order details and emails. “Site language” follows the WordPress language (English if no translation exists). Choose a language to use it everywhere, whatever the site language.', 'kafestudio-pickup-slots' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
		ScheduleEditor::preview( Options::main() );
	}

	public static function daysBeforeLabel( int $n ): string {
		if ( 0 === $n ) {
			return __( 'the same day', 'kafestudio-pickup-slots' );
		}
		if ( 1 === $n ) {
			return __( 'the day before', 'kafestudio-pickup-slots' );
		}
		/* translators: %d: number of days */
		return sprintf( _n( '%d day before', '%d days before', $n, 'kafestudio-pickup-slots' ), $n );
	}

	/** Noms des modes « Retrait » activés dans les zones de livraison. @return string[] */
	private function pickupMethodsInUse(): array {
		$names = [];
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return $names;
		}
		$zones   = \WC_Shipping_Zones::get_zones();
		$zones[] = [ 'shipping_methods' => ( new \WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) ];
		foreach ( $zones as $zone ) {
			foreach ( (array) ( $zone['shipping_methods'] ?? [] ) as $method ) {
				if ( 'local_pickup' === $method->id && 'yes' === $method->enabled ) {
					$names[] = $method->get_title();
				}
			}
		}
		$blocks = get_option( 'woocommerce_pickup_location_settings', [] );
		if ( is_array( $blocks ) && 'yes' === ( $blocks['enabled'] ?? 'no' ) ) {
			$names[] = (string) ( $blocks['title'] ?? __( 'Pickup', 'kafestudio-pickup-slots' ) );
		}
		return array_values( array_unique( array_filter( $names ) ) );
	}

	public function saveRules( array $post ): void {
		$ask   = (string) ( $post['ask_for'] ?? '' );
		$rules = OrderingRules::fromArray( (array) ( $post['rules'] ?? [] ) );
		Options::update(
			[
				'ask_for'  => in_array( $ask, [ Options::ASK_ALL, Options::ASK_ALL_DELIVERY, Options::ASK_PICKUP ], true ) ? $ask : Options::ASK_ALL,
				'required' => ! empty( $post['required'] ),
				'rules'    => $rules->toArray(),
				'language' => in_array( (string) ( $post['language'] ?? '' ), array_keys( Language::choices() ), true ) ? (string) $post['language'] : Language::SITE,
			]
		);
	}

	// ------------------------------------------------------------------ fermetures

	public function renderClosures(): void {
		$closures = Options::closures();
		?>
		<p class="ksps-intro"><?php esc_html_e( 'Holidays, public holidays, inventory day… No time slot is offered on these days. Past closing days are removed automatically.', 'kafestudio-pickup-slots' ); ?></p>
		<table class="widefat striped ksps-closures">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'From', 'kafestudio-pickup-slots' ); ?></th>
					<th scope="col"><?php esc_html_e( 'To (included)', 'kafestudio-pickup-slots' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Reason (for you)', 'kafestudio-pickup-slots' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'kafestudio-pickup-slots' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $closures as $i => $c ) : ?>
					<?php $this->closureRow( (string) $i, $c ); ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<template class="ksps-closure-template"><?php $this->closureRow( '__i__', null ); ?></template>
		<p><button type="button" class="button ksps-add-closure"><?php esc_html_e( '+ Add closing days', 'kafestudio-pickup-slots' ); ?></button></p>
		<?php
	}

	private function closureRow( string $i, ?Closure $c ): void {
		?>
		<tr>
			<td><input type="date" name="closures[<?php echo esc_attr( $i ); ?>][from]" value="<?php echo esc_attr( $c ? $c->from : '' ); ?>" required aria-label="<?php esc_attr_e( 'From', 'kafestudio-pickup-slots' ); ?>"></td>
			<td><input type="date" name="closures[<?php echo esc_attr( $i ); ?>][to]" value="<?php echo esc_attr( $c ? $c->to : '' ); ?>" aria-label="<?php esc_attr_e( 'To (included)', 'kafestudio-pickup-slots' ); ?>"></td>
			<td><input type="text" name="closures[<?php echo esc_attr( $i ); ?>][label]" value="<?php echo esc_attr( $c ? $c->label : '' ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Summer holidays', 'kafestudio-pickup-slots' ); ?>" aria-label="<?php esc_attr_e( 'Reason (for you)', 'kafestudio-pickup-slots' ); ?>"></td>
			<td><button type="button" class="button-link ksps-remove-row" aria-label="<?php esc_attr_e( 'Remove', 'kafestudio-pickup-slots' ); ?>">×</button></td>
		</tr>
		<?php
	}

	public function saveClosures( array $post ): void {
		$today = current_datetime()->format( 'Y-m-d' );
		$list  = [];
		foreach ( (array) ( $post['closures'] ?? [] ) as $row ) {
			$c = is_array( $row ) ? Closure::fromArray( array_map( 'sanitize_text_field', array_map( 'strval', $row ) ) ) : null;
			if ( $c && ! $c->isPast( $today ) ) {
				$list[] = $c;
			}
		}
		usort( $list, static fn( Closure $a, Closure $b ) => $a->from <=> $b->from );
		Options::update( [ 'closures' => array_map( static fn( Closure $c ) => $c->toArray(), $list ) ] );
	}

	// ------------------------------------------------------------------ aide

	public function renderHelp(): void {
		$faq = [
			[
				__( 'Where do customers choose their time slot?', 'kafestudio-pickup-slots' ),
				__( 'On the checkout page, under the shipping options (or under the contact details when nothing is shipped). It works with the new block checkout and with the classic checkout.', 'kafestudio-pickup-slots' ),
			],
			[
				__( 'Where do I see the chosen time slot?', 'kafestudio-pickup-slots' ),
				__( 'In the order (under the shipping address), in the “Time slot” column of the orders list, which you can filter by day, and in the order emails sent to you and to the customer.', 'kafestudio-pickup-slots' ),
			],
			[
				__( 'A customer wants to change their time slot. How do I do it?', 'kafestudio-pickup-slots' ),
				__( 'Open the order, click “Change the time slot” under the shipping address, choose the new day and time, then update the order. A note is added to the order.', 'kafestudio-pickup-slots' ),
			],
			[
				__( 'How does the order deadline work?', 'kafestudio-pickup-slots' ),
				__( 'If you close orders at 08:45 the same day, a customer ordering at 08:44 can still choose today; at 08:45 the first day offered is the next opening day. With 18:00 the day before, orders for Tuesday close on Monday at 18:00.', 'kafestudio-pickup-slots' ),
			],
			[
				__( 'What is the difference between the preparation time and the deadline?', 'kafestudio-pickup-slots' ),
				__( 'The preparation time is counted from each order (e.g. 1 hour to prepare it). The deadline is a fixed time for a whole day (e.g. you buy the ingredients in the morning). You can use both: the strictest one applies.', 'kafestudio-pickup-slots' ),
			],
			[
				__( 'I also ship parcels. Will customers be asked for a pickup time?', 'kafestudio-pickup-slots' ),
				__( 'Not if you choose “Only when the customer chooses Local pickup” in the Ordering rules tab. The time slot is then only asked when the customer picks up the order.', 'kafestudio-pickup-slots' ),
			],
			[
				__( 'Which time zone is used?', 'kafestudio-pickup-slots' ),
				__( 'The one set in Settings › General › Timezone. Check that it is your shop’s city, for example Paris.', 'kafestudio-pickup-slots' ),
			],
		];
		$faq = (array) apply_filters( 'ksps_help_faq', $faq );
		?>
		<div class="ksps-help">
			<?php foreach ( $faq as $item ) : ?>
				<details class="ksps-faq">
					<summary><?php echo esc_html( $item[0] ); ?></summary>
					<p><?php echo esc_html( $item[1] ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
