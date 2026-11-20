<?php
/**
 * Onglet « Pickup points » : le point de retrait principal (onglet Horaires) et
 * d'autres points (marché, dépôt, seconde boutique), chacun avec ses horaires.
 * Au paiement, le client choisit le lieu, puis le jour et l'heure.
 */

namespace KafeStudio\PickupSlots\Settings;

use KafeStudio\PickupSlots\Domain\Location;
use KafeStudio\PickupSlots\Labels;

defined( 'ABSPATH' ) || exit;

final class PickupPoints {

	public const TAB = 'points';

	/** @return array{label:string, render:callable, save:callable} */
	public function tab(): array {
		return [
			'label'  => __( 'Pickup points', 'kafestudio-pickup-slots' ),
			'render' => [ $this, 'render' ],
			'save'   => [ $this, 'save' ],
		];
	}

	public function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple navigation.
		$edit = sanitize_key( wp_unslash( (string) ( $_GET['edit'] ?? '' ) ) );
		$all  = Options::storedLocations();
		if ( 'new' === $edit || ( '' !== $edit && 'main' !== $edit && isset( $all[ $edit ] ) ) ) {
			$this->form( 'new' === $edit ? null : $all[ $edit ] );
			return;
		}
		?>
		<p class="ksps-intro"><?php esc_html_e( 'Besides your main pickup point (Opening hours tab), add a market, a partner store or a second shop. Customers choose the place, then the time.', 'kafestudio-pickup-slots' ); ?></p>
		<table class="widefat striped ksps-list-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Name', 'kafestudio-pickup-slots' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Address', 'kafestudio-pickup-slots' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Days', 'kafestudio-pickup-slots' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $all as $loc ) : ?>
					<tr>
						<td>
							<strong><a href="<?php echo esc_url( 'main' === $loc->id ? SettingsPage::url( 'hours' ) : SettingsPage::url( self::TAB, [ 'edit' => $loc->id ] ) ); ?>"><?php echo esc_html( '' !== $loc->name ? $loc->name : __( '(no name)', 'kafestudio-pickup-slots' ) ); ?></a></strong>
							<?php if ( 'main' === $loc->id ) : ?>
								<br><small><?php esc_html_e( 'Main pickup point', 'kafestudio-pickup-slots' ); ?></small>
							<?php elseif ( ! $loc->enabled ) : ?>
								<br><small><?php esc_html_e( 'Disabled', 'kafestudio-pickup-slots' ); ?></small>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $loc->address ); ?></td>
						<td><?php echo esc_html( self::daysSummary( $loc ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( SettingsPage::url( self::TAB, [ 'edit' => 'new' ] ) ); ?>"><?php esc_html_e( '+ Add a pickup point', 'kafestudio-pickup-slots' ); ?></a>
		</p>
		<?php
	}

	/** Jours ouverts d'un lieu : « Tuesday, Wednesday… ». */
	public static function daysSummary( Location $loc ): string {
		$days = $loc->schedule->openDays();
		if ( ! $days ) {
			return __( 'No opening hours', 'kafestudio-pickup-slots' );
		}
		return implode( ', ', array_map( static fn( $d ) => Labels::weekday( $d ), $days ) );
	}

	private function form( ?Location $loc ): void {
		$schedule = $loc ? $loc->schedule : Options::main()->schedule;
		?>
		<p><a href="<?php echo esc_url( SettingsPage::url( self::TAB ) ); ?>">← <?php esc_html_e( 'Back to the list', 'kafestudio-pickup-slots' ); ?></a></p>
		<input type="hidden" name="location_id" value="<?php echo esc_attr( $loc ? $loc->id : 'new' ); ?>">
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ksps-loc-name"><?php esc_html_e( 'Name', 'kafestudio-pickup-slots' ); ?></label></th>
				<td><input type="text" id="ksps-loc-name" name="loc[name]" value="<?php echo esc_attr( $loc ? $loc->name : '' ); ?>" class="regular-text" required placeholder="<?php esc_attr_e( 'e.g. Saturday market', 'kafestudio-pickup-slots' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ksps-loc-address"><?php esc_html_e( 'Address shown to customers', 'kafestudio-pickup-slots' ); ?></label></th>
				<td><textarea id="ksps-loc-address" name="loc[address]" rows="2" class="large-text"><?php echo esc_textarea( $loc ? $loc->address : '' ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'kafestudio-pickup-slots' ); ?></th>
				<td><label><input type="checkbox" name="loc[enabled]" value="1" <?php checked( ! $loc || $loc->enabled ); ?>> <?php esc_html_e( 'Offered to customers', 'kafestudio-pickup-slots' ); ?></label></td>
			</tr>
		</table>
		<h2><?php esc_html_e( 'Opening hours', 'kafestudio-pickup-slots' ); ?></h2>
		<?php ScheduleEditor::render( $schedule, 'loc[schedule]' ); ?>
		<?php if ( $loc ) : ?>
			<p class="ksps-delete">
				<label><input type="checkbox" name="delete" value="1"> <?php esc_html_e( 'Delete this place (orders already placed keep their time slot)', 'kafestudio-pickup-slots' ); ?></label>
			</p>
		<?php endif; ?>
		<?php
	}

	/** Enregistrement (formulaire déjà vérifié par SettingsPage::save : droits et jeton). */
	public function save( array $post ): string {
		$all = Options::storedLocations();
		$id  = sanitize_key( (string) ( $post['location_id'] ?? '' ) );
		if ( '' === $id || 'main' === $id ) {
			return SettingsPage::url( self::TAB );
		}
		if ( ! empty( $post['delete'] ) && isset( $all[ $id ] ) ) {
			unset( $all[ $id ] );
			Options::saveLocations( $all );
			return SettingsPage::url( self::TAB, [ 'ksps_msg' => 'saved' ] );
		}
		$data = (array) ( $post['loc'] ?? [] );
		$name = sanitize_text_field( (string) ( $data['name'] ?? '' ) );
		if ( 'new' === $id || ! isset( $all[ $id ] ) ) {
			// Identifiant libre, y compris parmi les lieux ajoutés par une extension.
			$taken = (array) apply_filters( 'ksps_locations', $all );
			$base  = Location::sanitizeId( sanitize_title( $name ) ) ?: 'point';
			$base  = 'main' === $base ? 'main-2' : $base;
			$id    = $base;
			for ( $n = 2; isset( $taken[ $id ] ); $n++ ) {
				$id = $base . '-' . $n;
			}
		}
		$all[ $id ] = Location::fromArray(
			[
				'id'       => $id,
				'kind'     => Location::PICKUP,
				'name'     => $name,
				'address'  => sanitize_textarea_field( (string) ( $data['address'] ?? '' ) ),
				'enabled'  => ! empty( $data['enabled'] ),
				'schedule' => (array) ( $data['schedule'] ?? [] ),
			]
		);
		Options::saveLocations( $all );
		return SettingsPage::url( self::TAB, [ 'edit' => $id, 'ksps_msg' => 'saved' ] );
	}
}
