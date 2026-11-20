<?php
/**
 * Liste des commandes : colonne « Créneau » et filtre par jour (aujourd'hui,
 * demain, ou une date), pour voir d'un coup d'œil qui vient chercher quoi.
 * Fonctionne avec le stockage HPOS et avec l'ancien stockage en articles.
 */

namespace KafeStudio\PickupSlots\Order;

use KafeStudio\PickupSlots\Labels;

defined( 'ABSPATH' ) || exit;

final class OrdersList {

	private const PARAM = 'ksps_day';

	public function register(): void {
		// HPOS.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', [ $this, 'columns' ], 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', [ $this, 'cell' ], 10, 2 );
		add_action( 'woocommerce_order_list_table_restrict_manage_orders', [ $this, 'filter' ], 20 );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', [ $this, 'hposQuery' ] );
		// Ancien stockage.
		add_filter( 'manage_edit-shop_order_columns', [ $this, 'columns' ], 20 );
		add_action( 'manage_shop_order_posts_custom_column', [ $this, 'cell' ], 10, 2 );
		add_action( 'restrict_manage_posts', [ $this, 'legacyFilter' ], 20 );
		add_action( 'pre_get_posts', [ $this, 'legacyQuery' ] );
	}

	public function columns( array $columns ): array {
		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'order_date' === $key ) {
				$out['ksps_slot'] = __( 'Time slot', 'kafestudio-pickup-slots' );
			}
		}
		if ( ! isset( $out['ksps_slot'] ) ) {
			$out['ksps_slot'] = __( 'Time slot', 'kafestudio-pickup-slots' );
		}
		return $out;
	}

	public function cell( $column, $order ): void {
		if ( 'ksps_slot' !== $column ) {
			return;
		}
		$slot = OrderSlot::from( $order instanceof \WC_Order ? $order : wc_get_order( $order ) );
		if ( ! $slot ) {
			echo '<span aria-hidden="true">–</span>';
			return;
		}
		$today = current_datetime()->format( 'Y-m-d' );
		$day   = $slot->date === $today ? __( 'Today', 'kafestudio-pickup-slots' ) : Labels::date( $slot->date );
		printf(
			'<strong>%s</strong><br>%s<br><small>%s</small>',
			esc_html( $day ),
			esc_html( Labels::range( $slot->start, $slot->end ) ),
			esc_html( Labels::mode( $slot->mode ) . ( '' !== $slot->locationName ? ' – ' . $slot->locationName : '' ) )
		);
	}

	private function selected(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple filtre d'affichage.
		$value = sanitize_text_field( wp_unslash( (string) ( $_GET[ self::PARAM ] ?? '' ) ) );
		$now   = current_datetime();
		if ( 'today' === $value ) {
			return $now->format( 'Y-m-d' );
		}
		if ( 'tomorrow' === $value ) {
			return $now->modify( '+1 day' )->format( 'Y-m-d' );
		}
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}

	public function filter(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$value = sanitize_text_field( wp_unslash( (string) ( $_GET[ self::PARAM ] ?? '' ) ) );
		$date  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		?>
		<select name="<?php echo esc_attr( self::PARAM ); ?>" id="ksps-day-filter">
			<option value=""><?php esc_html_e( 'All time slots', 'kafestudio-pickup-slots' ); ?></option>
			<option value="today" <?php selected( $value, 'today' ); ?>><?php esc_html_e( 'Time slot today', 'kafestudio-pickup-slots' ); ?></option>
			<option value="tomorrow" <?php selected( $value, 'tomorrow' ); ?>><?php esc_html_e( 'Time slot tomorrow', 'kafestudio-pickup-slots' ); ?></option>
			<?php if ( $date ) : ?>
				<option value="<?php echo esc_attr( $date ); ?>" selected><?php echo esc_html( Labels::date( $date ) ); ?></option>
			<?php endif; ?>
		</select>
		<?php
	}

	public function hposQuery( array $args ): array {
		$date = $this->selected();
		if ( '' !== $date ) {
			// Seulement quand le commerçant filtre la liste par jour, sur une seule clé.
			$args['meta_query']   = (array) ( $args['meta_query'] ?? [] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			$args['meta_query'][] = [ 'key' => '_ksps_date', 'value' => $date ];
		}
		return $args;
	}

	public function legacyFilter( $postType ): void {
		if ( 'shop_order' === $postType ) {
			$this->filter();
		}
	}

	public function legacyQuery( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || 'shop_order' !== $query->get( 'post_type' ) ) {
			return;
		}
		$date = $this->selected();
		if ( '' !== $date ) {
			$meta   = (array) $query->get( 'meta_query' );
			$meta[] = [ 'key' => '_ksps_date', 'value' => $date ];
			$query->set( 'meta_query', $meta );
		}
	}
}
