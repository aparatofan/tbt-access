<?php
/**
 * Downloads — TBT Access 0.7.0 override.
 *
 * A list card: product name, file name, "do {date}" when access expires, and
 * "Pobierz". The before/after actions of the original template still fire.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.8.0
 */

defined( 'ABSPATH' ) || exit;

$tbt_t         = 'tbt_access_account_text';
$downloads     = WC()->customer->get_downloadable_products();
$has_downloads = (bool) $downloads;

do_action( 'woocommerce_before_account_downloads', $has_downloads ); ?>

<?php if ( $has_downloads ) : ?>

	<?php do_action( 'woocommerce_before_available_downloads' ); ?>

	<ul class="tbt-acct-list tbt-acct-downloads">
		<?php foreach ( $downloads as $tbt_download ) : ?>
			<?php
			$tbt_until   = '';
			$tbt_expires = $tbt_download['access_expires'] ?? null;

			if ( $tbt_expires instanceof WC_DateTime ) {
				$tbt_until = sprintf( $tbt_t( 'downloads_until' ), tbt_access_pl_date( $tbt_expires->getTimestamp() ) );
			} elseif ( is_string( $tbt_expires ) && '' !== $tbt_expires && false !== strtotime( $tbt_expires ) ) {
				$tbt_until = sprintf( $tbt_t( 'downloads_until' ), tbt_access_pl_date( (int) strtotime( $tbt_expires ) ) );
			}

			$tbt_file = (string) ( $tbt_download['download_name'] ?? ( $tbt_download['file']['name'] ?? '' ) );
			?>
			<li>
				<span class="tbt-acct-downloads__what">
					<b><?php echo esc_html( (string) ( $tbt_download['product_name'] ?? '' ) ); ?></b>
					<?php if ( '' !== $tbt_file ) : ?>
						<span class="tbt-acct-muted tbt-acct-small"><?php echo esc_html( $tbt_file ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $tbt_until ) : ?>
						<span class="tbt-acct-muted tbt-acct-small">· <?php echo esc_html( $tbt_until ); ?></span>
					<?php endif; ?>
				</span>
				<a class="tbt-shop-btn tbt-shop-btn--ghost tbt-shop-btn--small" href="<?php echo esc_url( (string) ( $tbt_download['download_url'] ?? '' ) ); ?>"><?php echo esc_html( $tbt_t( 'downloads_get' ) ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php do_action( 'woocommerce_after_available_downloads' ); ?>

<?php else : ?>

	<div class="tbt-acct-empty">
		<p class="tbt-acct-h3"><?php echo esc_html( $tbt_t( 'downloads_empty' ) ); ?></p>
	</div>

<?php endif; ?>

<?php do_action( 'woocommerce_after_account_downloads', $has_downloads ); ?>
