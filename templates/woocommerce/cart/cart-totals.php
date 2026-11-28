<?php
/**
 * Cart summary card (TBT Access 0.5.0, T3). Based on WooCommerce
 * cart/cart-totals.php 2.3.6.
 *
 * Printed inside form.woocommerce-cart-form by our cart/cart.php, so the
 * coupon box here is part of the cart form (cart.js needs that). Keeps the
 * .cart_totals wrapper and every action hook.
 *
 * Shipping is not shown: the shop sells digital products and shipping is
 * disabled (Switch-over 1).
 *
 * @package TBT_Access
 * @version 2.3.6
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="cart_totals tbt-shop-card tbt-shop-card--featured tbt-shop-totals">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<h2 class="tbt-shop-h3"><?php echo esc_html( tbt_shop_text( 'cart_summary' ) ); ?></h2>

	<div class="tbt-shop-trow cart-subtotal">
		<span><?php echo esc_html( tbt_shop_text( 'cart_subtotal' ) ); ?></span>
		<span><?php wc_cart_totals_subtotal_html(); ?></span>
	</div>

	<?php if ( wc_coupons_enabled() ) : ?>
		<details class="tbt-shop-coupon">
			<summary><?php echo esc_html( tbt_shop_text( 'cart_coupon' ) ); ?></summary>
			<div class="coupon tbt-shop-coupon__row">
				<label for="coupon_code" class="tbt-shop-sr"><?php echo esc_html( tbt_shop_text( 'cart_coupon_ph' ) ); ?></label>
				<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php echo esc_attr( tbt_shop_text( 'cart_coupon_ph' ) ); ?>" autocomplete="off" />
				<button type="submit" class="button tbt-shop-btn tbt-shop-btn--ghost" name="apply_coupon" value="<?php echo esc_attr( tbt_shop_text( 'cart_coupon_btn' ) ); ?>"><?php echo esc_html( tbt_shop_text( 'cart_coupon_btn' ) ); ?></button>
				<?php do_action( 'woocommerce_cart_coupon' ); ?>
			</div>
		</details>
	<?php endif; ?>

	<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
		<div class="tbt-shop-trow cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
			<span><?php wc_cart_totals_coupon_label( $coupon ); ?></span>
			<span><?php wc_cart_totals_coupon_html( $coupon ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
		<div class="tbt-shop-trow fee">
			<span><?php echo esc_html( $fee->name ); ?></span>
			<span><?php wc_cart_totals_fee_html( $fee ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php
	if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) {
		if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
			foreach ( WC()->cart->get_tax_totals() as $code => $tax ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				?>
				<div class="tbt-shop-trow tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
					<span><?php echo esc_html( $tax->label ); ?></span>
					<span><?php echo wp_kses_post( $tax->formatted_amount ); ?></span>
				</div>
				<?php
			}
		} else {
			?>
			<div class="tbt-shop-trow tax-total">
				<span><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
				<span><?php wc_cart_totals_taxes_total_html(); ?></span>
			</div>
			<?php
		}
	}
	?>

	<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

	<div class="tbt-shop-trow tbt-shop-trow--total order-total">
		<span><?php echo esc_html( tbt_shop_text( 'cart_total' ) ); ?></span>
		<span><?php wc_cart_totals_order_total_html(); ?></span>
	</div>

	<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>

	<div class="wc-proceed-to-checkout">
		<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
	</div>

	<a class="tbt-shop-back" href="<?php echo esc_url( tbt_shop_courses_url() ); ?>"><?php echo esc_html( tbt_shop_text( 'cart_back' ) ); ?></a>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div>
