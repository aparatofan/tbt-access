<?php
/**
 * Orders — TBT Access 0.7.0 override.
 *
 * One card per order: number and date, products, total, status pill and
 * "Szczegóły". Pagination as WooCommerce's (same URLs). Every action of the
 * original template still fires.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.5.0
 */

defined( 'ABSPATH' ) || exit;

$tbt_t = 'tbt_access_account_text';

do_action( 'woocommerce_before_account_orders', $has_orders ); ?>

<?php if ( $has_orders ) : ?>

	<ul class="tbt-acct-orders">
		<?php
		foreach ( $customer_orders->orders as $customer_order ) :
			$order = wc_get_order( $customer_order ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$tbt_names = array();

			foreach ( $order->get_items() as $tbt_item ) {
				$tbt_names[] = $tbt_item->get_name();
			}

			$tbt_what = $tbt_names ? $tbt_names[0] : '';

			if ( count( $tbt_names ) > 1 ) {
				$tbt_what = sprintf( $tbt_t( 'orders_more' ), $tbt_names[0], count( $tbt_names ) - 1 );
			}

			$tbt_created = $order->get_date_created();
			$tbt_date    = $tbt_created ? tbt_access_pl_date( $tbt_created->getTimestamp() ) : '';
			$tbt_status  = $order->get_status();
			$tbt_actions = wc_get_account_orders_actions( $order );
			?>
			<li class="tbt-acct-order tbt-acct-order--<?php echo esc_attr( $tbt_status ); ?>">
				<div class="tbt-acct-order__main">
					<p class="tbt-acct-order__no">
						<?php
						if ( $tbt_created ) {
							printf(
								esc_html( $tbt_t( 'orders_no' ) ),
								esc_html( $order->get_order_number() ),
								'<time datetime="' . esc_attr( $tbt_created->date( 'c' ) ) . '">' . esc_html( $tbt_date ) . '</time>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
							);
						} else {
							echo esc_html( sprintf( $tbt_t( 'orders_no' ), $order->get_order_number(), '' ) );
						}
						?>
					</p>
					<p class="tbt-acct-order__what"><?php echo esc_html( $tbt_what ); ?></p>
				</div>
				<div class="tbt-acct-order__side">
					<p class="tbt-acct-order__sum"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></p>
					<span class="tbt-acct-pill tbt-acct-pill--<?php echo esc_attr( tbt_access_order_pill( $tbt_status ) ); ?>"><?php echo esc_html( wc_get_order_status_name( $tbt_status ) ); ?></span>
				</div>
				<div class="tbt-acct-order__acts">
					<?php if ( isset( $tbt_actions['pay'] ) ) : ?>
						<a class="tbt-shop-btn tbt-shop-btn--small" href="<?php echo esc_url( $tbt_actions['pay']['url'] ); ?>"><?php echo esc_html( $tbt_actions['pay']['name'] ); ?></a>
					<?php endif; ?>
					<a class="tbt-shop-btn tbt-shop-btn--ghost tbt-shop-btn--small" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php echo esc_html( $tbt_t( 'orders_details' ) ); ?><span class="screen-reader-text tbt-acct-sr"> <?php echo esc_html( sprintf( $tbt_t( 'title_view_order' ), $order->get_order_number() ) ); ?></span></a>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>

	<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
		<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination tbt-acct-pagination">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="tbt-shop-btn tbt-shop-btn--ghost tbt-shop-btn--small" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>"><?php echo esc_html( $tbt_t( 'orders_newer' ) ); ?></a>
			<?php endif; ?>

			<?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?>
				<a class="tbt-shop-btn tbt-shop-btn--ghost tbt-shop-btn--small" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>"><?php echo esc_html( $tbt_t( 'orders_older' ) ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

<?php else : ?>

	<div class="tbt-acct-empty">
		<div>
			<p class="tbt-acct-h3"><?php echo esc_html( $tbt_t( 'orders_empty' ) ); ?></p>
			<p class="tbt-acct-muted"><?php echo esc_html( $tbt_t( 'orders_empty_line' ) ); ?></p>
		</div>
		<div class="tbt-acct-acts">
			<a class="tbt-shop-btn" href="<?php echo esc_url( function_exists( 'tbt_shop_courses_url' ) ? tbt_shop_courses_url() : home_url( '/' ) ); ?>"><?php echo esc_html( $tbt_t( 'orders_browse' ) ); ?></a>
		</div>
	</div>

<?php endif; ?>

<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
