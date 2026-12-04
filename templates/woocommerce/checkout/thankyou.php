<?php
/**
 * Thank-you screen (TBT Access 0.5.0, T5; reworked in 0.7.9). Replaces
 * WooCommerce checkout/thankyou.php (11.2.0); the child-theme copy was retired.
 *
 * Paid (processing/completed): order card ("{product} jest już na Twoim
 * koncie", order overview, "Moje konto", download links when the order has
 * files) and the thank-you picture on the right; under both, one row per
 * bought course (square product image, name, "Przejdź do strony kursu" to
 * the course page). Waiting (pending/on-hold and anything else): "Czekamy na
 * potwierdzenie płatności", same picture, no course rows. A buyer whose
 * account was created at this checkout (order meta _tbt_shop_new_account)
 * gets one blue line in the order card. Failed: red notice and "Zapłać
 * ponownie".
 *
 * Keeps woocommerce_before_thankyou, woocommerce_thankyou_{gateway} and
 * woocommerce_thankyou (gateways print there). WooCommerce's own order
 * details table (hooked to woocommerce_thankyou) is replaced by the
 * overview, so it is unhooked for this render.
 *
 * @package TBT_Access
 * @version 11.2.0
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;

$tbt_account = wc_get_page_permalink( 'myaccount' );
?>
<div class="woocommerce-order tbt-shop-thanks">

	<?php echo tbt_shop_steps( 3 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>

	<?php if ( $order instanceof WC_Order ) : ?>

		<?php
		do_action( 'woocommerce_before_thankyou', $order->get_id() );

		$tbt_state = tbt_shop_order_state( $order );
		$tbt_items = array_values( array_filter( $order->get_items(), static fn( $item ) => $item instanceof WC_Order_Item_Product ) );
		$tbt_date  = $order->get_date_created();
		$tbt_tiles = array(
			tbt_shop_text( 'ty_number' ) => $order->get_order_number(),
			tbt_shop_text( 'ty_date' )   => $tbt_date ? tbt_access_pl_date( $tbt_date->getTimestamp() ) : '',
			tbt_shop_text( 'ty_total' )  => $order->get_formatted_order_total(),
			tbt_shop_text( 'ty_method' ) => $order->get_payment_method_title(),
		);
		?>

		<?php if ( 'failed' === $tbt_state ) : ?>

			<?php echo tbt_shop_notice( 'error', esc_html( tbt_shop_text( 'ty_failed' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped. ?>
			<div class="tbt-shop-actions woocommerce-thankyou-order-failed-actions">
				<a class="tbt-shop-btn pay" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php echo esc_html( tbt_shop_text( 'ty_pay_again' ) ); ?></a>
				<a class="tbt-shop-btn tbt-shop-btn--ghost" href="<?php echo esc_url( $tbt_account ); ?>"><?php echo esc_html( tbt_shop_text( 'ty_account' ) ); ?></a>
			</div>

		<?php else : ?>

			<?php
			$tbt_pic     = tbt_shop_thanks_image();
			$tbt_courses = 'paid' === $tbt_state ? tbt_shop_order_courses( $order ) : array();
			?>
			<div class="tbt-shop-grid<?php echo '' === $tbt_pic ? ' tbt-shop-grid--single' : ''; ?>">
				<div class="tbt-shop-card tbt-shop-card--featured">
					<?php if ( 'paid' === $tbt_state ) : ?>
						<h2 class="tbt-shop-h2">
							<?php
							echo esc_html(
								1 === count( $tbt_items )
									? sprintf( tbt_shop_text( 'ty_paid_one' ), $tbt_items[0]->get_name() )
									: tbt_shop_text( 'ty_paid_many' )
							);
							?>
						</h2>
						<p class="tbt-shop-lead"><?php echo esc_html( tbt_shop_text( 'ty_paid_text' ) ); ?></p>
					<?php else : ?>
						<h2 class="tbt-shop-h2"><?php echo esc_html( tbt_shop_text( 'ty_wait' ) ); ?></h2>
						<p class="tbt-shop-lead"><?php echo esc_html( tbt_shop_text( 'ty_wait_text' ) ); ?></p>
					<?php endif; ?>

					<dl class="tbt-shop-overview woocommerce-order-overview">
						<?php foreach ( $tbt_tiles as $tbt_label => $tbt_value ) : ?>
							<?php if ( '' !== trim( wp_strip_all_tags( (string) $tbt_value ) ) ) : ?>
								<div>
									<dt><?php echo esc_html( $tbt_label ); ?></dt>
									<dd><?php echo wp_kses_post( $tbt_value ); ?></dd>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</dl>

					<div class="tbt-shop-actions">
						<a class="tbt-shop-btn" href="<?php echo esc_url( $tbt_account ); ?>"><?php echo esc_html( tbt_shop_text( 'ty_account' ) ); ?></a>
					</div>

					<?php
					if ( tbt_shop_order_is_new_account( $order ) ) :
						$tbt_signed_in = is_user_logged_in() && get_current_user_id() === (int) $order->get_customer_id();
						$tbt_email     = '<strong>' . esc_html( $order->get_billing_email() ) . '</strong>';
						?>
						<p class="tbt-shop-thanks-newacct"><?php echo sprintf( esc_html( tbt_shop_text( $tbt_signed_in ? 'ty_newacct_in' : 'ty_newacct_out' ) ), $tbt_email ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts. ?></p>
					<?php endif; ?>

					<?php
					$tbt_downloads = 'paid' === $tbt_state ? $order->get_downloadable_items() : array();
					if ( $tbt_downloads ) :
						?>
						<div class="tbt-shop-downloads">
							<h3 class="tbt-shop-h3"><?php echo esc_html( tbt_shop_text( 'ty_downloads' ) ); ?></h3>
							<ul>
								<?php foreach ( $tbt_downloads as $tbt_download ) : ?>
									<li>
										<span><?php echo esc_html( $tbt_download['download_name'] ?? $tbt_download['product_name'] ?? '' ); ?></span>
										<a class="tbt-shop-btn tbt-shop-btn--ghost tbt-shop-btn--small" href="<?php echo esc_url( $tbt_download['download_url'] ?? '' ); ?>"><?php echo esc_html( tbt_shop_text( 'ty_download_btn' ) ); ?></a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( '' !== $tbt_pic ) : ?>
					<figure class="tbt-shop-thanks-pic"><?php echo $tbt_pic; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(). ?></figure>
				<?php endif; ?>
			</div>

			<?php if ( $tbt_courses ) : ?>
				<section class="tbt-shop-thanks-courses" aria-label="<?php echo esc_attr( tbt_shop_text( 'ty_course_many' ) ); ?>">
					<h2 class="tbt-shop-h3"><?php echo esc_html( tbt_shop_text( count( $tbt_courses ) > 1 ? 'ty_course_many' : 'ty_course_one' ) ); ?></h2>
					<?php foreach ( $tbt_courses as $tbt_course ) : ?>
						<article class="tbt-shop-card tbt-shop-thanks-course">
							<a class="tbt-shop-thanks-course__media<?php echo '' === $tbt_course['image'] ? ' tbt-shop-thanks-course__media--tree' : ''; ?>" href="<?php echo esc_url( $tbt_course['url'] ); ?>" tabindex="-1" aria-hidden="true">
								<?php if ( '' !== $tbt_course['image'] ) : ?>
									<?php echo wp_kses_post( $tbt_course['image'] ); ?>
								<?php else : ?>
									<img class="tbt-shop-thanks-course__tree" src="<?php echo esc_url( TBT_ACCESS_URL . 'assets/tbt-tree-white.svg' ); ?>" alt="" loading="lazy">
								<?php endif; ?>
							</a>
							<div class="tbt-shop-thanks-course__body">
								<h3 class="tbt-shop-thanks-course__title"><a href="<?php echo esc_url( $tbt_course['url'] ); ?>"><?php echo esc_html( $tbt_course['name'] ); ?></a></h3>
								<a class="tbt-shop-btn" href="<?php echo esc_url( $tbt_course['url'] ); ?>"><?php echo esc_html( tbt_shop_text( 'ty_course_go' ) ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>

		<?php endif; ?>

		<?php
		$tbt_details_priority = has_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
		if ( false !== $tbt_details_priority ) {
			remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $tbt_details_priority );
		}

		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
		do_action( 'woocommerce_thankyou', $order->get_id() );

		if ( false !== $tbt_details_priority ) {
			add_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', $tbt_details_priority );
		}
		?>

	<?php else : ?>

		<div class="tbt-shop-card tbt-shop-card--featured">
			<h2 class="tbt-shop-h2 woocommerce-thankyou-order-received"><?php echo esc_html( tbt_shop_text( 'ty_unknown' ) ); ?></h2>
			<div class="tbt-shop-actions">
				<a class="tbt-shop-btn" href="<?php echo esc_url( $tbt_account ); ?>"><?php echo esc_html( tbt_shop_text( 'ty_account' ) ); ?></a>
			</div>
		</div>

	<?php endif; ?>

</div>
