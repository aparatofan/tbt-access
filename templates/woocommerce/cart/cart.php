<?php
/**
 * Cart (TBT Access 0.5.0, T3). Based on WooCommerce 11.3.0 cart/cart.php.
 *
 * One line card per item (no quantity field: courses and passes are bought
 * once) and the summary card on the right. The whole two-column layout sits
 * inside form.woocommerce-cart-form, because cart.js only applies a coupon
 * whose #coupon_code and "Użyj" button are inside that form, and replaces
 * the form wholesale after every AJAX update. Kept from WooCommerce: the
 * form, its nonce, the hidden update_cart button, every action hook, the
 * remove link (.product-remove > a, so the AJAX remove and "Cofnij" work)
 * and the .woocommerce-cart-form__contents class cart.js looks for.
 *
 * @package TBT_Access
 * @version 11.3.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' ); ?>

<form class="woocommerce-cart-form tbt-shop-grid tbt-shop-cart" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
	<div class="tbt-shop-cart__main">
		<?php do_action( 'woocommerce_before_cart_table' ); ?>

		<div class="tbt-shop-card tbt-shop-lines woocommerce-cart-form__contents">
			<?php do_action( 'woocommerce_before_cart_contents' ); ?>

			<?php
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
				$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
				$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
				$visible    = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.

				if ( ! ( $_product instanceof WC_Product && $_product->exists() && $cart_item['quantity'] > 0 && $visible ) ) {
					continue;
				}

				$cart_item_name    = WC()->cart->get_item_product_name( $cart_item, $_product );
				$product_name      = apply_filters( 'woocommerce_cart_item_name', $cart_item_name, $cart_item, $cart_item_key ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
				$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
				$thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( array( 144, 108 ) ), $cart_item, $cart_item_key ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
				$meta_line         = tbt_shop_item_meta( $_product );
				?>
				<div class="tbt-shop-line woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook. ?>">
					<div class="tbt-shop-line__thumb product-thumbnail" aria-hidden="true">
						<?php
						if ( $product_permalink ) {
							printf( '<a href="%s" tabindex="-1">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image HTML.
						} else {
							echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image HTML.
						}
						?>
					</div>

					<div class="tbt-shop-line__info product-name">
						<p class="tbt-shop-line__name">
							<?php
							if ( $product_permalink ) {
								echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', sprintf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $cart_item_name ), $cart_item, $cart_item_key ) ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
							} else {
								echo wp_kses_post( $product_name );
							}
							?>
						</p>
						<?php
						do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );

						echo wc_get_formatted_cart_item_data( $cart_item, false, $cart_item_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
						<?php if ( '' !== $meta_line || $cart_item['quantity'] > 1 ) : ?>
							<p class="tbt-shop-line__meta">
								<?php
								echo esc_html( $meta_line );

								if ( $cart_item['quantity'] > 1 ) {
									echo ( '' !== $meta_line ? ' · ' : '' ) . esc_html( sprintf( tbt_shop_text( 'cart_qty' ), (int) $cart_item['quantity'] ) );
								}
								?>
							</p>
						<?php endif; ?>
					</div>

					<div class="tbt-shop-line__price product-subtotal">
						<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook. ?>
					</div>

					<div class="tbt-shop-line__remove product-remove">
						<?php
						echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
							'woocommerce_cart_item_remove_link',
							sprintf(
								'<a role="button" href="%s" class="remove tbt-shop-remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">%s</a>',
								esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
								esc_attr( sprintf( tbt_shop_text( 'cart_remove_label' ), wp_strip_all_tags( $product_name ) ) ),
								esc_attr( $product_id ),
								esc_attr( $_product->get_sku() ),
								esc_html( tbt_shop_text( 'cart_remove' ) )
							),
							$cart_item_key
						);
						?>
					</div>

					<?php // No quantity field: the quantity is kept as it is (1 for courses and passes). ?>
					<input type="hidden" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="<?php echo esc_attr( (string) $cart_item['quantity'] ); ?>" />
				</div>
				<?php
			}
			?>

			<?php do_action( 'woocommerce_cart_contents' ); ?>

			<div class="actions tbt-shop-cart__actions">
				<button type="submit" class="button tbt-shop-sr" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Update cart', 'woocommerce' ); ?></button>
				<?php do_action( 'woocommerce_cart_actions' ); ?>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
			</div>

			<?php do_action( 'woocommerce_after_cart_contents' ); ?>
		</div>

		<?php do_action( 'woocommerce_after_cart_table' ); ?>
	</div>

	<div class="tbt-shop-cart__side">
		<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>

		<div class="cart-collaterals">
			<?php
			/**
			 * Cart collaterals hook: woocommerce_cart_totals (our cart/cart-totals.php).
			 * Cross-sells are removed on this screen.
			 */
			do_action( 'woocommerce_cart_collaterals' );
			?>
		</div>
	</div>
</form>

<?php do_action( 'woocommerce_after_cart' ); ?>
