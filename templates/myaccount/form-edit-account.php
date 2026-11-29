<?php
/**
 * Edit account form — TBT Access 0.7.0 override ("Dane konta i hasło").
 *
 * Every field name, the nonce, the action and all of WooCommerce's hooks are
 * kept. Under the form: "Usuń konto" (Delete Me), opened in a <details>
 * panel with a Polish confirmation instead of the browser's confirm().
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.0.0
 */

defined( 'ABSPATH' ) || exit;

$tbt_t      = 'tbt_access_account_text';
$tbt_delete = tbt_access_delete_me();

/**
 * Hook - woocommerce_before_edit_account_form.
 *
 * @since 2.6.0
 */
do_action( 'woocommerce_before_edit_account_form' );
?>

<form class="woocommerce-EditAccountForm edit-account tbt-acct-card tbt-acct-form" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?> >

	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>

	<p class="tbt-acct-h3 tbt-acct-form__title"><?php echo esc_html( $tbt_t( 'acc_you' ) ); ?></p>

	<div class="tbt-acct-grid">
		<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
			<label for="account_first_name"><?php echo esc_html( $tbt_t( 'acc_first_name' ) ); ?></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" aria-required="true" />
		</p>
		<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
			<label for="account_last_name"><?php echo esc_html( $tbt_t( 'acc_last_name' ) ); ?></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" aria-required="true" />
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="account_display_name"><?php echo esc_html( $tbt_t( 'acc_display_name' ) ); ?></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_display_name" id="account_display_name" aria-describedby="account_display_name_description" value="<?php echo esc_attr( $user->display_name ); ?>" aria-required="true" />
			<span class="tbt-acct-hint" id="account_display_name_description"><?php echo esc_html( $tbt_t( 'acc_display_hint' ) ); ?></span>
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="account_email"><?php echo esc_html( $tbt_t( 'acc_email' ) ); ?></label>
			<input type="email" class="woocommerce-Input woocommerce-Input--email input-text" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( $user->user_email ); ?>" aria-required="true" />
		</p>
	</div>

	<?php
		/**
		 * Hook where additional fields should be rendered.
		 *
		 * @since 8.7.0
		 */
		do_action( 'woocommerce_edit_account_form_fields' );
	?>

	<fieldset class="tbt-acct-fieldset">
		<legend class="tbt-acct-h3"><?php echo esc_html( $tbt_t( 'acc_password' ) ); ?></legend>
		<p class="tbt-acct-muted tbt-acct-small tbt-acct-fieldset__line"><?php echo esc_html( $tbt_t( 'acc_password_line' ) ); ?></p>

		<div class="tbt-acct-grid">
			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="password_current"><?php echo esc_html( $tbt_t( 'acc_pass_current' ) ); ?></label>
				<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_current" id="password_current" autocomplete="current-password" />
			</p>
			<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
				<label for="password_1"><?php echo esc_html( $tbt_t( 'acc_pass_new' ) ); ?></label>
				<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_1" id="password_1" autocomplete="new-password" />
			</p>
			<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
				<label for="password_2"><?php echo esc_html( $tbt_t( 'acc_pass_repeat' ) ); ?></label>
				<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_2" id="password_2" autocomplete="new-password" />
			</p>
		</div>
	</fieldset>

	<?php
		/**
		 * My Account edit account form.
		 *
		 * @since 2.6.0
		 */
		do_action( 'woocommerce_edit_account_form' );
	?>

	<p class="tbt-acct-form__acts">
		<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
		<button type="submit" class="woocommerce-Button tbt-shop-btn button" name="save_account_details" value="<?php echo esc_attr( $tbt_t( 'acc_save' ) ); ?>"><?php echo esc_html( $tbt_t( 'acc_save' ) ); ?></button>
		<input type="hidden" name="action" value="save_account_details" />
	</p>

	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>

<?php if ( $tbt_delete ) : ?>
	<details class="tbt-acct-delete">
		<summary class="tbt-acct-delete__row">
			<span class="tbt-acct-muted tbt-acct-small"><?php echo esc_html( $tbt_t( 'del_question' ) ); ?></span>
			<span class="tbt-acct-delete__open"><?php echo esc_html( $tbt_t( 'del_open' ) ); ?></span>
		</summary>
		<div class="tbt-acct-delete__panel" role="group" aria-labelledby="tbt-acct-del-title">
			<p class="tbt-acct-h3" id="tbt-acct-del-title"><?php echo esc_html( $tbt_t( 'del_title' ) ); ?></p>
			<p class="tbt-acct-delete__line"><?php echo esc_html( $tbt_t( 'del_line' ) ); ?></p>
			<?php if ( '' !== $tbt_delete['form'] ) : ?>
				<div class="tbt-acct-delete__form">
					<?php echo $tbt_delete['form']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Delete Me's own form markup. ?>
				</div>
				<div class="tbt-acct-acts">
					<button type="button" class="tbt-shop-btn tbt-shop-btn--ghost" data-tbt-close><?php echo esc_html( $tbt_t( 'del_cancel' ) ); ?></button>
				</div>
			<?php else : ?>
				<div class="tbt-acct-acts">
					<a class="tbt-shop-btn tbt-acct-btn--danger no-prefetch" rel="nofollow" href="<?php echo esc_url( $tbt_delete['url'] ); ?>"><?php echo esc_html( $tbt_t( 'del_yes' ) ); ?></a>
					<button type="button" class="tbt-shop-btn tbt-shop-btn--ghost" data-tbt-close><?php echo esc_html( $tbt_t( 'del_cancel' ) ); ?></button>
				</div>
			<?php endif; ?>
		</div>
	</details>
<?php endif; ?>

<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
