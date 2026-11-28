<?php
/**
 * Empty cart (TBT Access 0.5.0, T3). Based on WooCommerce cart/cart-empty.php 7.0.1.
 *
 * Keeps the woocommerce_cart_is_empty hook (notices print there, e.g.
 * "Usunięto: …. Cofnij") and the .wc-empty-cart-message class cart.js
 * looks for when the last item is removed by AJAX. WooCommerce's own
 * "Your cart is currently empty." notice is unhooked on this screen.
 *
 * @package TBT_Access
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_cart_is_empty' );
?>
<div class="wc-empty-cart-message tbt-shop-card tbt-shop-empty">
	<p class="tbt-shop-h3 cart-empty"><?php echo esc_html( tbt_shop_text( 'cart_empty' ) ); ?></p>
	<a class="button wc-backward tbt-shop-btn" href="<?php echo esc_url( tbt_shop_courses_url() ); ?>"><?php echo esc_html( tbt_shop_text( 'cart_empty_btn' ) ); ?></a>
</div>
