<?php
/**
 * My Account navigation — TBT Access 0.7.0 override.
 *
 * Two groups: "Konto" (WooCommerce endpoints, allow-list) and "Nauka" (links
 * to existing pages), then "Wyloguj się". Served only on the signed-in
 * account screens (includes/account.php).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;

$tbt_menu = tbt_access_account_menu();

do_action( 'woocommerce_before_account_navigation' );
?>

<nav class="woocommerce-MyAccount-navigation tbt-acct-nav" aria-label="<?php echo esc_attr( tbt_access_account_text( 'nav_label' ) ); ?>">
	<p class="tbt-acct-nav__group"><?php echo esc_html( tbt_access_account_text( 'nav_group_account' ) ); ?></p>
	<?php foreach ( $tbt_menu['account'] as $tbt_item ) : ?>
		<a class="tbt-acct-nav__link" href="<?php echo esc_url( $tbt_item['url'] ); ?>"<?php echo $tbt_item['current'] ? ' aria-current="page"' : ''; ?>>
			<?php echo tbt_access_account_icon( $tbt_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<span><?php echo esc_html( $tbt_item['label'] ); ?></span>
		</a>
	<?php endforeach; ?>

	<?php if ( $tbt_menu['learning'] ) : ?>
		<p class="tbt-acct-nav__group"><?php echo esc_html( tbt_access_account_text( 'nav_group_learning' ) ); ?></p>
		<?php foreach ( $tbt_menu['learning'] as $tbt_item ) : ?>
			<a class="tbt-acct-nav__link" href="<?php echo esc_url( $tbt_item['url'] ); ?>">
				<?php echo tbt_access_account_icon( $tbt_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php echo esc_html( $tbt_item['label'] ); ?></span>
				<span class="tbt-acct-nav__ext" aria-hidden="true">→</span>
			</a>
		<?php endforeach; ?>
	<?php endif; ?>

	<hr class="tbt-acct-nav__sep">
	<a class="tbt-acct-nav__link tbt-acct-nav__link--out" href="<?php echo esc_url( $tbt_menu['logout'] ); ?>">
		<?php echo tbt_access_account_icon( 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
		<span><?php echo esc_html( tbt_access_account_text( 'nav_logout' ) ); ?></span>
	</a>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
