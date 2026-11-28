<?php
/**
 * Checkout fields in two cards (TBT Access 0.5.0, T4). Based on WooCommerce
 * checkout/form-billing.php 3.6.0.
 *
 * "Twoje dane" (first name, last name, e-mail) and "Adres do rachunku"
 * (street, postcode, city, company). Every field is printed by
 * woocommerce_form_field() with WooCommerce's own names, so validation,
 * AJAX refresh and gateways see the standard form. Fields other plugins add
 * go to the end of the second card, never dropped. Each card's grid carries
 * .woocommerce-billing-fields__field-wrapper: address-i18n.js re-sorts the
 * rows of each such wrapper by priority, and with one wrapper round both
 * cards it would pull every field into the first card. The account part
 * (registration hooks, account fields) is WooCommerce's, unchanged.
 *
 * @package TBT_Access
 * @version 3.6.0
 * @var WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;

$tbt_fields  = $checkout->get_checkout_fields( 'billing' );
$tbt_you     = array( 'billing_first_name', 'billing_last_name', 'billing_email' );
$tbt_address = array( 'billing_address_1', 'billing_postcode', 'billing_city', 'billing_company' );
$tbt_print   = static function ( array $keys ) use ( $tbt_fields, $checkout ) {
	foreach ( $keys as $key ) {
		if ( isset( $tbt_fields[ $key ] ) ) {
			woocommerce_form_field( $key, $tbt_fields[ $key ], $checkout->get_value( $key ) );
		}
	}
};

// Country: one allowed country (Switch-over 1) → a hidden input and one line.
$tbt_countries   = WC()->countries->get_allowed_countries();
$tbt_one_country = isset( $tbt_fields['billing_country'] ) && 1 === count( $tbt_countries );
$tbt_rest        = array_diff( array_keys( $tbt_fields ), $tbt_you, $tbt_address, array( 'billing_country' ) );
?>
<div class="woocommerce-billing-fields tbt-shop-billing">

	<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

	<div class="tbt-shop-billing__cards">
		<section class="tbt-shop-card tbt-shop-fieldcard">
			<h2 class="tbt-shop-h3"><?php echo esc_html( tbt_shop_text( 'co_you' ) ); ?></h2>
			<div class="woocommerce-billing-fields__field-wrapper tbt-shop-fields">
				<?php $tbt_print( $tbt_you ); ?>
			</div>
		</section>

		<section class="tbt-shop-card tbt-shop-fieldcard">
			<h2 class="tbt-shop-h3"><?php echo esc_html( tbt_shop_text( 'co_address' ) ); ?></h2>
			<div class="woocommerce-billing-fields__field-wrapper tbt-shop-fields">
				<?php
				$tbt_print( $tbt_address );
				$tbt_print( array_values( $tbt_rest ) );

				if ( isset( $tbt_fields['billing_country'] ) && ! $tbt_one_country ) {
					$tbt_print( array( 'billing_country' ) );
				}
				?>
			</div>
			<?php
			if ( $tbt_one_country ) :
				$tbt_code = (string) key( $tbt_countries );
				$tbt_name = 'PL' === $tbt_code ? tbt_shop_text( 'country_pl' ) : (string) current( $tbt_countries );
				?>
				<p class="form-row tbt-shop-country" id="billing_country_field">
					<input type="hidden" name="billing_country" id="billing_country" value="<?php echo esc_attr( $tbt_code ); ?>" class="country_to_state" readonly="readonly" />
					<?php echo esc_html( sprintf( tbt_shop_text( 'co_country' ), $tbt_name ) ); ?>
				</p>
			<?php endif; ?>
		</section>
	</div>

	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
</div>

<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
	<?php $tbt_account_visible = ! $checkout->is_registration_required() || (bool) $checkout->get_checkout_fields( 'account' ); ?>
	<div class="woocommerce-account-fields<?php echo $tbt_account_visible ? ' tbt-shop-card tbt-shop-fieldcard' : ''; ?>">
		<?php if ( ! $checkout->is_registration_required() ) : ?>

			<p class="form-row form-row-wide create-account">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
					<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook. ?> type="checkbox" name="createaccount" value="1" /> <span><?php esc_html_e( 'Create an account?', 'woocommerce' ); ?></span>
				</label>
			</p>

		<?php endif; ?>

		<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>

		<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>

			<div class="create-account tbt-shop-fields">
				<?php foreach ( $checkout->get_checkout_fields( 'account' ) as $key => $field ) : ?>
					<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
				<?php endforeach; ?>
				<div class="clear"></div>
			</div>

		<?php endif; ?>

		<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
	</div>
<?php endif; ?>
