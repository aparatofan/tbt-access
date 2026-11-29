<?php
/**
 * Edit address form — TBT Access 0.7.0 override ("Dane do faktury").
 *
 * Billing only (includes/account.php redirects /edit-address/ and the
 * shipping form here). Fields follow the shop's rules; WooCommerce's
 * save_address button name, nonce and hidden fields are unchanged.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;

$tbt_t = 'tbt_access_account_text';

do_action( 'woocommerce_before_edit_account_address_form' ); ?>

<?php if ( ! $load_address ) : ?>
	<?php wc_get_template( 'myaccount/my-address.php' ); ?>
<?php else : ?>

	<div class="tbt-acct-intro">
		<h2 class="tbt-acct-h2"><?php echo esc_html( $tbt_t( 'billing_title' ) ); ?></h2>
		<p class="tbt-acct-muted"><?php echo esc_html( $tbt_t( 'billing_line' ) ); ?></p>
	</div>

	<form method="post" class="tbt-acct-card tbt-acct-form tbt-acct-address" novalidate>

		<div class="woocommerce-address-fields">
			<?php do_action( "woocommerce_before_edit_address_form_{$load_address}" ); ?>

			<div class="woocommerce-address-fields__field-wrapper tbt-acct-grid">
				<?php
				foreach ( $address as $key => $field ) {
					woocommerce_form_field( $key, $field, wc_get_post_data_by_key( $key, $field['value'] ) );
				}
				?>
			</div>

			<?php do_action( "woocommerce_after_edit_address_form_{$load_address}" ); ?>

			<p class="tbt-acct-form__acts">
				<button type="submit" class="tbt-shop-btn button" name="save_address" value="<?php echo esc_attr( $tbt_t( 'billing_save' ) ); ?>"><?php echo esc_html( $tbt_t( 'billing_save' ) ); ?></button>
				<?php wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
				<input type="hidden" name="action" value="edit_address" />
			</p>
		</div>

	</form>

<?php endif; ?>

<?php do_action( 'woocommerce_after_edit_account_address_form' ); ?>
