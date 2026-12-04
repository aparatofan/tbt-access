<?php
/**
 * TBT Access 0.5.0 — the shop in TBT style and in Polish.
 *
 * Four screens: single product, cart (/basket/), checkout (/checkout/, with
 * the order-pay page) and order received. Nowhere else: My account, e-mails,
 * shop archives, the site menu and the footer are untouched.
 *
 * Route (Phase 0, accepted):
 *   - Cart, checkout, thank-you: the `[woocommerce_cart]` / `[woocommerce_checkout]`
 *     output is wrapped (do_shortcode_tag) in our frame: breadcrumbs + the
 *     0.4.3 header bar. The Theme Builder page title is hidden with CSS.
 *   - Product: hooks + CSS only (no template).
 *   - Plugin templates (templates/woocommerce/): cart/cart.php,
 *     cart/cart-totals.php, cart/cart-empty.php, checkout/form-billing.php,
 *     checkout/review-order.php, checkout/thankyou.php.
 *     checkout/payment.php is NOT overridden: gateways (Przelewy24) and the
 *     snippet "TBT – kasa: przycisk i zgody" print into it. CSS only.
 *   - T6: WooCommerce strings in Polish through gettext, only on these
 *     screens and their AJAX requests.
 *   - T7b: two child-theme hooks are taken over (D4, D5).
 *
 * Nothing here changes prices, products, grants or order handling.
 *
 * @package TBT_Access
 */

defined( 'ABSPATH' ) || exit;

/*
 * Thank-you picture (0.7.9): Media Library attachment shown in the right
 * column of the order-received screen. Filter: tbt_shop_thanks_image_id.
 */
if ( ! defined( 'TBT_SHOP_THANKS_IMAGE' ) ) {
	define( 'TBT_SHOP_THANKS_IMAGE', 372039 );
}

/* -------------------------------------------------------------------------
 * T6 — WooCommerce strings in Polish (one array: fix wording here)
 *
 * KEYS ARE WOOCOMMERCE'S ORIGINAL (US ENGLISH) TEXTS, not the en-GB wording
 * shown on the site: "cart", not "basket". The gettext filter receives the
 * original, so 'Proceed to checkout' matches what the site shows as
 * "Proceed to basket"/"Proceed to checkout".
 *
 * Plain strings: 'original' => 'polski'.
 * With a context (_x): 'context|original' => 'polski'.
 * Plurals (_n): 'singular original' => [ 'jeden', '2–4', '5+' ].
 * ---------------------------------------------------------------------- */

/**
 * The en → pl table.
 *
 * @return array{plain:array<string,string>,context:array<string,string>,plural:array<string,string[]>}
 */
function tbt_shop_strings() {
	return array(
		'plain'   => array(
			// Product page.
			'Add to cart'                                  => 'Dodaj do koszyka',
			'Sale!'                                        => 'Promocja!',
			'Out of stock'                                 => 'Niedostępny',
			'In stock'                                     => 'Dostępny',
			'Original price was: %s.'                      => 'Cena przed obniżką: %s.',
			'Current price is: %s.'                        => 'Aktualna cena: %s.',
			'Free!'                                        => 'Za darmo!',
			'Sorry, this product cannot be purchased.'     => 'Tego produktu nie można teraz kupić.',
			'You cannot add another "%s" to your cart.'    => '„%s” jest już w koszyku.',
			'View cart'                                    => 'Zobacz koszyk',
			'%s quantity'                                  => 'Ilość: %s',
			'Product quantity'                             => 'Ilość',
			'Please choose product options&hellip;'        => 'Wybierz wariant produktu…',

			// Cart: items, totals, coupons.
			'Cart updated.'                                => 'Koszyk zaktualizowany.',
			'Product'                                      => 'Produkt',
			'Price'                                        => 'Cena',
			'Quantity'                                     => 'Ilość',
			'Subtotal'                                     => 'Wartość produktów',
			'Total'                                        => 'Do zapłaty',
			'Cart totals'                                  => 'Podsumowanie',
			'Proceed to checkout'                          => 'Przejdź do kasy',
			'Update cart'                                  => 'Zaktualizuj koszyk',
			'Remove item'                                  => 'Usuń produkt',
			'Remove %s from cart'                          => 'Usuń %s z koszyka',
			'Item'                                         => 'Produkt',
			'%s removed.'                                  => 'Usunięto: %s.',
			'Undo?'                                        => 'Cofnij',
			'Your cart is currently empty.'                => 'Twój koszyk jest pusty.',
			'Return to shop'                               => 'Zobacz kursy',
			'%s has been removed from your cart because it can no longer be purchased. Please contact us if you need assistance.' => '%s usunęliśmy z koszyka, bo nie można go już kupić. W razie pytań napisz do nas: hi@thebluetree.pl.',
			'(includes %s)'                                => '(w tym %s)',
			'VAT'                                          => 'VAT',
			'Tax'                                          => 'Podatek',
			'Coupon:'                                      => 'Kod rabatowy:',
			'Coupon code'                                  => 'Kod rabatowy',
			'Apply coupon'                                 => 'Użyj',
			'Coupon: %s'                                   => 'Kod rabatowy: %s',
			'[Remove]'                                     => '[Usuń]',
			'Remove %s coupon'                             => 'Usuń kod %s',
			'Free shipping coupon'                         => 'Kod na darmową dostawę',
			'Please enter a coupon code.'                  => 'Wpisz kod rabatowy.',
			'Coupon code applied successfully.'            => 'Kod rabatowy został użyty.',
			'Coupon code removed successfully.'            => 'Kod rabatowy został usunięty.',
			'Coupon "%s" cannot be applied because it is not valid.' => 'Kod „%s” jest nieprawidłowy.',
			'Coupon "%s" cannot be applied because it does not exist.' => 'Kod „%s” nie istnieje.',
			'Sorry, it seems the coupon "%s" is invalid - it has now been removed from your order.' => 'Kod „%s” jest nieprawidłowy i został usunięty z zamówienia.',
			'Please enter a valid email to use coupon code "%s".' => 'Podaj prawidłowy e-mail, aby użyć kodu „%s”.',
			'Please enter a valid email at checkout to use coupon code "%s".' => 'Podaj w kasie prawidłowy e-mail, aby użyć kodu „%s”.',
			'Coupon code "%s" already applied!'            => 'Kod „%s” jest już użyty.',
			'Sorry, coupon "%s" has already been applied and cannot be used in conjunction with other coupons.' => 'Kodu „%s” nie można łączyć z innymi kodami.',
			'Usage limit for coupon "%s" has been reached.' => 'Kod „%s” został już wykorzystany.',
			'Coupon "%s" has expired.'                     => 'Kod „%s” wygasł.',
			'The minimum spend for coupon "%1$s" is %2$s.' => 'Kod „%1$s” działa od kwoty %2$s.',
			'The maximum spend for coupon "%1$s" is %2$s.' => 'Kod „%1$s” działa do kwoty %2$s.',
			'Sorry, coupon "%s" is not applicable to your cart contents.' => 'Kod „%s” nie obejmuje produktów w koszyku.',
			'Usage limit for coupon "%s" has been reached. Please try again after some time, or contact us for help.' => 'Kod „%s” został już wykorzystany. Spróbuj później albo napisz do nas.',
			'Sorry, coupon "%1$s" is not applicable to the products: %2$s.' => 'Kod „%1$s” nie obejmuje produktów: %2$s.',
			'Sorry, coupon "%1$s" is not applicable to the categories: %2$s.' => 'Kod „%1$s” nie obejmuje kategorii: %2$s.',
			'Sorry, coupon "%s" is not valid for sale items.' => 'Kod „%s” nie obejmuje produktów w promocji.',

			// Checkout: sections, fields, account.
			'Checkout'                                     => 'Kasa',
			'Billing details'                              => 'Twoje dane',
			'Your order'                                   => 'Twoje zamówienie',
			'optional'                                     => 'opcjonalnie',
			'required'                                     => 'wymagane',
			'First name'                                   => 'Imię',
			'Last name'                                    => 'Nazwisko',
			'Company name'                                 => 'Firma',
			'Country / Region'                             => 'Kraj',
			'Street address'                               => 'Ulica i numer',
			'House number and street name'                 => 'Ulica i numer',
			'Postcode / ZIP'                               => 'Kod pocztowy',
			'Town / City'                                  => 'Miejscowość',
			'Email address'                                => 'E-mail',
			'Phone'                                        => 'Telefon',
			'Select a country / region&hellip;'            => 'Wybierz kraj…',
			'Create an account?'                           => 'Założyć konto?',
			'Account username'                             => 'Nazwa użytkownika',
			'Username'                                     => 'Nazwa użytkownika',
			'Create account password'                      => 'Hasło do konta',
			'Password'                                     => 'Hasło',
			'Payment methods'                              => 'Metody płatności',
			'Place order'                                  => 'Zamawiam z obowiązkiem zapłaty',
			'Update totals'                                => 'Przelicz',
			'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.' => 'Twoja przeglądarka nie obsługuje JavaScriptu albo jest on wyłączony. Przed złożeniem zamówienia kliknij %1$sPrzelicz%2$s, inaczej kwota może się różnić od podanej.',
			'Sorry, it seems that there are no available payment methods. Please contact us if you require assistance or wish to make alternate arrangements.' => 'Płatności online są chwilowo niedostępne. Napisz do nas: hi@thebluetree.pl.',
			'Please fill in your details above to see available payment methods.' => 'Uzupełnij dane powyżej, aby zobaczyć metody płatności.',

			// Checkout: validation.
			'%s is a required field.'                      => 'Pole %s jest wymagane.',
			'%s is not a valid email address.'             => 'Pole %s nie zawiera prawidłowego adresu e-mail.',
			'%s is not a valid postcode / ZIP.'            => 'Pole %s nie zawiera prawidłowego kodu pocztowego (np. 00-000).',
			'%s is not a valid phone number.'              => 'Pole %s nie zawiera prawidłowego numeru telefonu.',
			'Please read and accept the terms and conditions to proceed with your order.' => 'Zaakceptuj regulamin, aby złożyć zamówienie.',
			'Please enter a billing country.'              => 'Wybierz kraj.',
			'Sorry, we do not allow orders from the provided country (%s)' => 'Nie przyjmujemy zamówień z tego kraju (%s).',
			'Invalid payment method.'                      => 'Wybierz metodę płatności.',
			'Please provide a valid email address.'        => 'Podaj prawidłowy adres e-mail.',
			'Please provide a valid account username.'     => 'Podaj prawidłową nazwę użytkownika.',
			'Please create a password for your account.'   => 'Ustaw hasło do konta.',
			'An account is already registered with %s. Please log in or use a different email address.' => 'Masz już konto z adresem %s. Zaloguj się albo podaj inny adres e-mail.',
			'An account is already registered with that username. Please choose another.' => 'Ta nazwa użytkownika jest zajęta. Wybierz inną.',
			'We were unable to process your order, please try again.' => 'Nie udało się przetworzyć zamówienia. Spróbuj jeszcze raz.',
			'Unable to process this order. Please try again.' => 'Nie udało się przetworzyć zamówienia. Spróbuj jeszcze raz.',
			'Sorry, your session has expired. <a href="%s" class="wc-backward">Return to shop</a>' => 'Sesja wygasła. <a href="%s" class="wc-backward">Wróć do sklepu</a>',
			'There was an error processing your order. Please check for any charges in your payment method and review your <a href="%s">order history</a> before placing the order again.' => 'Wystąpił błąd przy zamówieniu. Zanim zamówisz ponownie, sprawdź, czy płatność nie została pobrana, i zajrzyj do <a href="%s">historii zamówień</a>.',
			'You must be logged in to checkout.'           => 'Aby złożyć zamówienie, zaloguj się.',

			// Order received / order pay.
			'Thank you. Your order has been received.'     => 'Dziękujemy. Zamówienie zostało przyjęte.',
			'Please log in to your account to view this order.' => 'Zaloguj się, aby zobaczyć to zamówienie.',
			'To view this page, you must either %1$slogin%2$s or verify the email address associated with the order.' => 'Aby zobaczyć tę stronę, %1$szaloguj się%2$s albo podaj e-mail użyty w zamówieniu.',
			'We were unable to verify the email address you provided. Please try again.' => 'Nie udało się potwierdzić tego adresu e-mail. Spróbuj jeszcze raz.',
			'Verify'                                       => 'Potwierdź',
			'Order number:'                                => 'Numer zamówienia:',
			'Date:'                                        => 'Data:',
			'Date'                                         => 'Data',
			'Total:'                                       => 'Suma:',
			'Email:'                                       => 'E-mail:',
			'Payment method:'                              => 'Płatność:',
			'Pay'                                          => 'Zapłać',
			'Pay for order'                                => 'Zapłać za zamówienie',
			'My account'                                   => 'Moje konto',
			'Username or email address'                    => 'Nazwa użytkownika lub e-mail',
			'Log in'                                       => 'Zaloguj się',
			'Remember me'                                  => 'Zapamiętaj mnie',
			'Lost your password?'                          => 'Nie pamiętasz hasła?',
			'This order&rsquo;s status is &ldquo;%s&rdquo;&mdash;it cannot be paid for. Please contact us if you need assistance.' => 'Status tego zamówienia to „%s” – nie można go opłacić. W razie pytań napisz do nas.',
			'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.' => 'Płatność nie powiodła się. Spróbuj jeszcze raz.',
		),
		'context' => array(
			'checkout-validation|Billing %s'  => '%s',
			'checkout-validation|Shipping %s' => '%s',
			'Item name in quotes|&ldquo;%s&rdquo;' => '„%s”',
			'Order status|Pending payment'    => 'Oczekuje na płatność',
			'Order status|Processing'         => 'W realizacji',
			'Order status|On hold'            => 'Wstrzymane',
			'Order status|Completed'          => 'Zrealizowane',
			'Order status|Cancelled'          => 'Anulowane',
			'Order status|Refunded'           => 'Zwrócone',
			'Order status|Failed'             => 'Nieudane',
			'Order status|Draft'              => 'Szkic',
		),
		'plural'  => array(
			'%s has been added to your cart.' => array( 'Dodano do koszyka: %s.', 'Dodano do koszyka: %s.', 'Dodano do koszyka: %s.' ),
			'%s item'                         => array( '%s produkt', '%s produkty', '%s produktów' ),
		),
	);
}

/* -------------------------------------------------------------------------
 * T7 — Texts of our own markup (one array: fix wording here)
 * ---------------------------------------------------------------------- */

/**
 * One text by key, or all of them.
 *
 * @param string|null $key Key.
 * @return string|array<string,string>
 */
function tbt_shop_text( $key = null ) {
	static $texts = null;

	if ( null === $texts ) {
		$texts = array(
			'crumb_home'        => 'Strona główna',
			'crumb_courses'     => 'Kursy',
			'crumb_cart'        => 'Koszyk',
			'crumb_checkout'    => 'Kasa',
			'crumb_thanks'      => 'Zamówienie przyjęte',
			'crumbs_label'      => 'Okruszki',
			'eyebrow'           => 'THE BLUE TREE',
			'eyebrow_course'    => 'THE BLUE TREE · KURS',
			'eyebrow_pass'      => 'THE BLUE TREE · KARNET',
			'eyebrow_download'  => 'THE BLUE TREE · MATERIAŁY',
			'course_line'       => 'Jednorazowa płatność, dostęp bez limitu czasu.',
			'download_line'     => '',
			'kicker_course'     => 'Kurs The Blue Tree',
			'kicker_pass'       => 'Karnet dla nauczycieli',
			'kicker_download'   => 'Materiały do pobrania',
			'kicker_other'      => 'The Blue Tree',
			'fact_lessons'      => '%s z ćwiczeniami i nagraniami',
			'fact_lifetime'     => 'Dostęp bez limitu czasu, od razu po zapłacie',
			'fact_where'        => 'Kurs pojawia się w „Moje konto → Twoje kursy”',
			'fact_pass_tools'   => 'Notatki i narzędzia dla nauczycieli',
			'fact_download_now' => 'Pliki do pobrania od razu po zapłacie',
			'fact_download_where' => 'Pliki znajdziesz też w „Moje konto → Pliki do pobrania”',
			'pass_lifetime'     => 'Dostęp bez limitu czasu',
			'pass_for'          => 'Dostęp na %s',
			'owned_title'       => 'Masz już ten kurs',
			'owned_text'        => 'Kurs jest na Twoim koncie. Możesz od razu wrócić do lekcji.',
			'owned_button'      => 'Przejdź do kursu',
			'owned_cart'        => 'Masz już kurs „%s” – znajdziesz go w „Moje konto”.',
			'add_to_cart'       => 'Dodaj do koszyka',
			// 0.6.0 — collection courses: buy card, owner card, "Program kursu".
			'fact_free'         => '%s możesz wypróbować za darmo',
			'see_program'       => 'Zobacz program kursu',
			'try_free'          => 'Wypróbuj darmową lekcję',
			'own_badge'         => 'Masz ten kurs',
			'own_line'          => 'Ten kurs jest na Twoim koncie.',
			'own_all_one'       => 'Lekcja jest otwarta.',
			'own_all_few'       => 'Wszystkie %d lekcje są otwarte.',
			'own_all_many'      => 'Wszystkie %d lekcji jest otwartych.',
			'own_where'         => 'Kurs znajdziesz też w „Moje konto → Twoje kursy”.',
			'own_start'         => 'Zacznij od lekcji 1',
			'own_account'       => 'Moje konto',
			'prog_title'        => 'Program kursu',
			'prog_level'        => 'poziom %s',
			'prog_free'         => '%d za darmo',
			'prog_open'         => 'Otwórz →',
			'prog_free_pill'    => 'Za darmo',
			'prog_locked'       => 'W kursie',
			'prog_locked_label' => 'Lekcja w kursie (zablokowana)',
			'prog_more'         => 'Pokaż wszystkie %s',
			'prog_less'         => 'Pokaż mniej',
			'prog_close_line'   => '%s · dostęp bez limitu czasu',
			'try_lesson'        => 'Chcesz najpierw zobaczyć, jak wygląda lekcja? <a>Wypróbuj darmową lekcję</a>.',
			'cart_title'        => 'Koszyk',
			'cart_line'         => 'Sprawdź zamówienie i przejdź do płatności.',
			'cart_added'        => 'Dodano do koszyka: %s.',
			'cart_view'         => 'Zobacz koszyk',
			'cart_meta_course'  => 'Kurs · dostęp bez limitu czasu',
			'cart_meta_download' => 'Materiały do pobrania',
			'cart_qty'          => 'Ilość: %d',
			'cart_remove'       => 'Usuń',
			'cart_remove_label' => 'Usuń %s z koszyka',
			'cart_summary'      => 'Podsumowanie',
			'cart_subtotal'     => 'Wartość produktów',
			'cart_coupon'       => 'Masz kod rabatowy?',
			'cart_coupon_ph'    => 'Kod rabatowy',
			'cart_coupon_btn'   => 'Użyj',
			'cart_total'        => 'Do zapłaty',
			'cart_checkout'     => 'Przejdź do kasy',
			'cart_back'         => '← Wróć do kursów',
			'cart_empty'        => 'Twój koszyk jest pusty.',
			'cart_empty_btn'    => 'Zobacz kursy',
			'co_title'          => 'Kasa',
			'co_line'           => 'Ostatni krok – dane do zamówienia i płatność.',
			'pay_title'         => 'Płatność',
			'pay_line'          => 'Opłać zamówienie.',
			'steps_label'       => 'Etapy zamówienia',
			'step_cart'         => 'Koszyk',
			'step_pay'          => 'Dane i płatność',
			'step_done'         => 'Gotowe',
			'co_login'          => 'Masz już konto na The Blue Tree? <a>Zaloguj się</a>, a kurs dopiszemy do Twojego konta. Jeśli nie – założymy je dla Ciebie przy zamówieniu.',
			'co_you'            => 'Twoje dane',
			'co_email_hint'     => 'Na ten adres wyślemy potwierdzenie i dane do logowania.',
			'co_address'        => 'Adres do rachunku',
			'co_company_hint'   => '(opcjonalnie – jeśli chcesz fakturę na firmę)',
			'co_country'        => 'Kraj: %s.',
			'co_account'        => 'Konto',
			'co_order'          => 'Twoje zamówienie',
			'co_payment'        => 'Płatność',
			'co_coupon_empty'   => 'Wpisz kod rabatowy.',
			'co_coupon_fail'    => 'Nie udało się sprawdzić kodu. Spróbuj jeszcze raz.',
			'co_no_methods'     => 'Płatności online są chwilowo niedostępne. Napisz do nas: hi@thebluetree.pl.',
			'co_email_exists'   => 'Masz już konto z tym adresem e-mail. <a>Zaloguj się</a>, a zamówienie dopiszemy do Twojego konta.',
			'ty_title'          => 'Dziękujemy!',
			'ty_line'           => 'Zamówienie przyjęte.',
			'ty_paid_one'       => '%s jest już na Twoim koncie',
			'ty_paid_many'      => 'Twoje zakupy są już na Twoim koncie',
			'ty_paid_text'      => 'Potwierdzenie zamówienia wysłaliśmy na Twój e-mail.',
			'ty_wait'           => 'Czekamy na potwierdzenie płatności',
			'ty_wait_text'      => 'Gdy płatność dotrze, dostęp włączy się sam i dostaniesz e-mail.',
			'ty_failed'         => 'Płatność nie powiodła się. Spróbuj jeszcze raz.',
			'ty_pay_again'      => 'Zapłać ponownie',
			'ty_account'        => 'Moje konto',
			'ty_number'         => 'Numer zamówienia',
			'ty_date'           => 'Data',
			'ty_total'          => 'Suma',
			'ty_method'         => 'Płatność',
			'ty_downloads'      => 'Pliki do pobrania',
			'ty_download_btn'   => 'Pobierz',
			'ty_unknown'        => 'Dziękujemy. Zamówienie zostało przyjęte.',
			'ty_newacct_in'     => 'Założyliśmy Ci konto i jesteś już zalogowany. Dane do logowania wysłaliśmy na %s.',
			'ty_newacct_out'    => 'Założyliśmy Ci konto. Dane do logowania wysłaliśmy na %s.',
			'ty_course_one'     => 'Twój kurs',
			'ty_course_many'    => 'Twoje kursy',
			'ty_course_go'      => 'Przejdź do strony kursu',
			'contact_email'     => 'hi@thebluetree.pl',
			'country_pl'        => 'Polska',
		);

		$texts = (array) apply_filters( 'tbt_shop_texts', $texts );
	}

	if ( null === $key ) {
		return $texts;
	}

	return isset( $texts[ $key ] ) ? (string) $texts[ $key ] : '';
}

/**
 * Field labels and the postcode placeholder (T7).
 *
 * @return array<string,string>
 */
function tbt_shop_field_labels() {
	return array(
		'first_name' => 'Imię',
		'last_name'  => 'Nazwisko',
		'email'      => 'E-mail',
		'address_1'  => 'Ulica i numer',
		'postcode'   => 'Kod pocztowy',
		'city'       => 'Miejscowość',
		'company'    => 'Firma',
		'country'    => 'Kraj',
		'postcode_placeholder' => '00-000',
	);
}

/* -------------------------------------------------------------------------
 * Which screen are we on?
 * ---------------------------------------------------------------------- */

/**
 * WooCommerce AJAX actions that belong to the four screens.
 *
 * Not get_refreshed_fragments: that one serves the mini cart on every page.
 *
 * @return string[]
 */
function tbt_shop_ajax_actions() {
	return array( 'update_order_review', 'checkout', 'apply_coupon', 'remove_coupon', 'remove_from_cart', 'add_to_cart', 'get_cart_totals', 'update_shipping_method' );
}

/**
 * The shop screen of this request: 'product', 'cart', 'checkout', 'thanks',
 * 'ajax' (one of our wc-ajax requests) or '' (none).
 *
 * Before the main query ('wp') the conditional tags don't work yet, but
 * WooCommerce's form handler (remove item, undo, apply coupon, add to cart)
 * runs on wp_loaded and creates its notices then, so the request path and
 * the add-to-cart parameter decide until 'wp'.
 *
 * @return string
 */
function tbt_shop_screen() {
	static $final = null;

	if ( null !== $final ) {
		return $final;
	}

	if ( ! did_action( 'init' ) || ! function_exists( 'WC' ) || ( is_admin() && ! wp_doing_ajax() ) ) {
		return '';
	}

	// phpcs:disable WordPress.Security.NonceVerification -- read-only routing checks.
	if ( wp_doing_ajax() ) {
		$action = isset( $_GET['wc-ajax'] ) ? sanitize_key( wp_unslash( $_GET['wc-ajax'] ) ) : '';
		$final  = in_array( $action, tbt_shop_ajax_actions(), true ) ? 'ajax' : '';
		return $final;
	}

	if ( did_action( 'wp' ) ) {
		$screen = '';

		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			$screen = 'thanks';
		} elseif ( function_exists( 'is_checkout' ) && is_checkout() ) {
			$screen = 'checkout';
		} elseif ( function_exists( 'is_cart' ) && is_cart() ) {
			$screen = 'cart';
		} elseif ( function_exists( 'is_product' ) && is_product() ) {
			$screen = 'product';
		}

		$final = (string) apply_filters( 'tbt_shop_screen', $screen );
		return $final;
	}

	// Early (form handler on wp_loaded): match the request path. Kept apart
	// from $final, which the conditional tags decide once 'wp' has run.
	static $early = null;

	if ( null !== $early ) {
		return $early;
	}

	if ( ! did_action( 'wp_loaded' ) && ! doing_action( 'wp_loaded' ) ) {
		return ''; // Too early for page lookups; nothing shop-related prints yet.
	}

	$early = '';

	if ( isset( $_REQUEST['add-to-cart'] ) ) {
		$early = 'product';
		return $early;
	}
	// phpcs:enable

	$request = isset( $_SERVER['REQUEST_URI'] ) ? tbt_access_path( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared.

	if ( '' === $request || '/' === $request ) {
		return $early;
	}

	foreach ( array( 'cart', 'checkout' ) as $page ) {
		$id = wc_get_page_id( $page );

		if ( $id > 0 ) {
			$path = tbt_access_path( (string) get_permalink( $id ) );

			if ( '/' !== $path && ( $request === $path || ( 'checkout' === $page && str_starts_with( $request, $path . '/' ) ) ) ) {
				$early = $page;
				break;
			}
		}
	}

	return $early;
}

/**
 * Whether the shop frame and translations apply.
 *
 * @return bool
 */
function tbt_shop_active() {
	return '' !== tbt_shop_screen();
}

/* -------------------------------------------------------------------------
 * T6 — gettext
 * ---------------------------------------------------------------------- */

add_filter( 'gettext', 'tbt_shop_gettext', 20, 3 );
add_filter( 'gettext_with_context', 'tbt_shop_gettext_context', 20, 4 );
add_filter( 'ngettext', 'tbt_shop_ngettext', 20, 5 );

/**
 * The table, loaded once.
 *
 * @return array
 */
function tbt_shop_table() {
	static $table = null;

	if ( null === $table ) {
		$table = (array) apply_filters( 'tbt_shop_strings', tbt_shop_strings() );
	}

	return $table;
}

/**
 * Translate a plain WooCommerce string on the shop screens.
 *
 * @param string $translation Current translation.
 * @param string $text        Original.
 * @param string $domain      Text domain.
 * @return string
 */
function tbt_shop_gettext( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain || ! tbt_shop_active() ) {
		return $translation;
	}

	$table = tbt_shop_table();

	return isset( $table['plain'][ $text ] ) ? $table['plain'][ $text ] : $translation;
}

/**
 * Translate a WooCommerce string with context on the shop screens.
 *
 * @param string $translation Current translation.
 * @param string $text        Original.
 * @param string $context     Context.
 * @param string $domain      Text domain.
 * @return string
 */
function tbt_shop_gettext_context( $translation, $text, $context, $domain ) {
	if ( 'woocommerce' !== $domain || ! tbt_shop_active() ) {
		return $translation;
	}

	$table = tbt_shop_table();
	$key   = $context . '|' . $text;

	if ( isset( $table['context'][ $key ] ) ) {
		return $table['context'][ $key ];
	}

	return isset( $table['plain'][ $text ] ) ? $table['plain'][ $text ] : $translation;
}

/**
 * Translate a WooCommerce plural on the shop screens (Polish plural forms).
 *
 * @param string $translation Current translation.
 * @param string $single      Singular original.
 * @param string $plural      Plural original.
 * @param int    $number      Number.
 * @param string $domain      Text domain.
 * @return string
 */
function tbt_shop_ngettext( $translation, $single, $plural, $number, $domain ) {
	if ( 'woocommerce' !== $domain || ! tbt_shop_active() ) {
		return $translation;
	}

	$table = tbt_shop_table();

	if ( ! isset( $table['plural'][ $single ] ) ) {
		return $translation;
	}

	$forms = array_values( (array) $table['plural'][ $single ] ) + array( '', '', '' );

	return tbt_shop_plural( (int) $number, $forms[0], $forms[1], $forms[2] );
}

/**
 * Polish plural form: 1 lekcja, 2–4 lekcje (not 12–14), 5+ lekcji.
 *
 * @param int    $n    Number.
 * @param string $one  Form for 1.
 * @param string $few  Form for 2–4, 22–24, …
 * @param string $many Form for 0, 5–21, 25–31, …
 * @return string
 */
function tbt_shop_plural( $n, $one, $few, $many ) {
	$n = abs( (int) $n );

	if ( 1 === $n ) {
		return $one;
	}

	$last = $n % 10;
	$tens = $n % 100;

	if ( $last >= 2 && $last <= 4 && ( $tens < 12 || $tens > 14 ) ) {
		return $few;
	}

	return $many;
}

/* -------------------------------------------------------------------------
 * T7b — Child-theme hooks taken over (D4, D5)
 * ---------------------------------------------------------------------- */

add_action( 'after_setup_theme', 'tbt_shop_no_gallery_zoom', 100 );

/**
 * Product pages: no full-screen image viewer and no hover zoom (0.8.0, S4;
 * from Code Snippet 22). The magnifier covered the KURS label.
 *
 * @return void
 */
function tbt_shop_no_gallery_zoom() {
	remove_theme_support( 'wc-product-gallery-lightbox' );
	remove_theme_support( 'wc-product-gallery-zoom' );
}

add_action( 'after_setup_theme', 'tbt_shop_unhook_theme', 99 );
add_action( 'init', 'tbt_shop_unhook_theme', 99 );

/**
 * Remove two callbacks the child theme's functions.php adds:
 *
 *   - webtoffee_custom_redirect_after_purchase: sends order-received to
 *     /welcome/, so our thank-you screen would never show (D4).
 *   - sv_disable_repeat_purchase: blocks buying anything twice, passes
 *     included, with the deprecated $product->id (D5; replaced below).
 *
 * They are found by name on whatever hook and priority they sit, so a change
 * in the theme's hook choice doesn't bring them back. functions.php is not
 * edited: deactivating the plugin restores them.
 *
 * @return void
 */
function tbt_shop_unhook_theme() {
	global $wp_filter;

	$targets = (array) apply_filters( 'tbt_shop_theme_callbacks', array( 'webtoffee_custom_redirect_after_purchase', 'sv_disable_repeat_purchase' ) );

	if ( ! $targets || ! is_array( $wp_filter ) ) {
		return;
	}

	$found = array();

	foreach ( $wp_filter as $hook => $hook_obj ) {
		if ( ! $hook_obj instanceof WP_Hook ) {
			continue;
		}

		foreach ( $hook_obj->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( isset( $callback['function'] ) && is_string( $callback['function'] ) && in_array( $callback['function'], $targets, true ) ) {
					$found[] = array( $hook, $callback['function'], $priority );
				}
			}
		}
	}

	foreach ( $found as list( $hook, $function, $priority ) ) {
		remove_filter( $hook, $function, $priority );
	}
}

add_filter( 'woocommerce_is_purchasable', 'tbt_shop_is_purchasable', 20, 2 );
add_filter( 'woocommerce_variation_is_purchasable', 'tbt_shop_is_purchasable', 20, 2 );

/**
 * D5: a course or the library that the signed-in customer already holds
 * (active grant) can't be bought again. Passes (buying again adds time) and
 * products without a TBT Access grant (downloadable materials) stay
 * purchasable. Not applied on admin screens (manual orders).
 *
 * @param bool       $purchasable Current value.
 * @param WC_Product $product     Product.
 * @return bool
 */
function tbt_shop_is_purchasable( $purchasable, $product ) {
	if ( ! $purchasable || ( is_admin() && ! wp_doing_ajax() ) ) {
		return $purchasable;
	}

	try {
		$user_id = get_current_user_id();

		if ( $user_id && tbt_shop_holds_product( $user_id, $product ) ) {
			return false;
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'purchasable check failed: ' . $e->getMessage() );
	}

	return $purchasable;
}

add_filter( 'woocommerce_cart_product_cannot_be_purchased_message', 'tbt_shop_cannot_purchase_message', 20, 2 );

/**
 * D5 message when a held course is added to the cart anyway (old link,
 * ?add-to-cart=): say why, not WooCommerce's generic "cannot be purchased".
 *
 * @param string     $message WooCommerce's message.
 * @param WC_Product $product Product.
 * @return string
 */
function tbt_shop_cannot_purchase_message( $message, $product ) {
	try {
		$user_id = get_current_user_id();

		if ( $user_id && $product instanceof WC_Product && tbt_shop_holds_product( $user_id, $product ) ) {
			return esc_html( sprintf( tbt_shop_text( 'owned_cart' ), $product->get_name() ) );
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'owned message failed: ' . $e->getMessage() );
	}

	return $message;
}

/**
 * Whether a user holds the course/library a product sells.
 *
 * @param int        $user_id User ID.
 * @param WC_Product $product Product.
 * @return bool
 */
function tbt_shop_holds_product( $user_id, $product ) {
	$grant = tbt_access_product_grant( $product );

	return $grant && tbt_access_is_course_key( $grant['key'] ) && tbt_access_has_grant( (int) $user_id, $grant['key'] );
}

/* -------------------------------------------------------------------------
 * Product helpers
 * ---------------------------------------------------------------------- */

/**
 * What kind of product this is for the shop texts.
 *
 * @param WC_Product $product Product.
 * @return array{type:string,key:string,duration:string}
 *         type: course | pass | download | other.
 */
function tbt_shop_product_kind( $product ) {
	$grant = $product instanceof WC_Product ? tbt_access_product_grant( $product ) : null;

	if ( $grant && tbt_access_is_course_key( $grant['key'] ) ) {
		return array( 'type' => 'course', 'key' => $grant['key'], 'duration' => $grant['duration'] );
	}

	if ( $grant ) {
		return array( 'type' => 'pass', 'key' => $grant['key'], 'duration' => $grant['duration'] );
	}

	if ( $product instanceof WC_Product && $product->is_downloadable() ) {
		return array( 'type' => 'download', 'key' => '', 'duration' => '' );
	}

	return array( 'type' => 'other', 'key' => '', 'duration' => '' );
}

/**
 * "Dostęp na 12 miesięcy" / "Dostęp bez limitu czasu" from a grant duration.
 *
 * @param string $duration Grant duration ("12 months", "lifetime").
 * @return string
 */
function tbt_shop_duration_text( $duration ) {
	$parsed = tbt_access_parse_duration( $duration );

	if ( ! $parsed ) {
		return '';
	}

	if ( $parsed['lifetime'] ) {
		return tbt_shop_text( 'pass_lifetime' );
	}

	$n     = (int) $parsed['n'];
	$forms = array(
		'days'   => array( 'dzień', 'dni', 'dni' ),
		'months' => array( 'miesiąc', 'miesiące', 'miesięcy' ),
		'years'  => array( 'rok', 'lata', 'lat' ),
	);
	$f     = $forms[ $parsed['unit'] ] ?? array( '', '', '' );

	return sprintf( tbt_shop_text( 'pass_for' ), $n . ' ' . tbt_shop_plural( $n, $f[0], $f[1], $f[2] ) );
}

/**
 * Published lessons a course covers: posts in its categories (subcategories
 * included), its extra posts and its collections' lessons. Cached for an
 * hour.
 *
 * @param string $key Course key.
 * @return int
 */
function tbt_shop_lesson_count( $key ) {
	$course = tbt_access_course( $key );

	if ( ! $course ) {
		return 0;
	}

	// 0.6.0: collections and their order (which changes whenever a lesson
	// joins or leaves) are part of the key.
	$collections = tbt_access_course_collections( $key );
	$orders      = array();

	foreach ( $collections as $term_id ) {
		$orders[] = get_term_meta( $term_id, 'tbtcol_order', true );
	}

	$cache_key = 'tbt_shop_lessons_' . md5( $key . '|' . wp_json_encode( array( $course['categories'], $course['posts'], $collections, $orders ) ) );
	$cached    = get_transient( $cache_key );

	if ( false !== $cached ) {
		return (int) $cached;
	}

	$ids = array();

	if ( $course['categories'] ) {
		$ids = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'numberposts'      => -1,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy'         => 'category',
						'field'            => 'term_id',
						'terms'            => array_map( 'intval', $course['categories'] ),
						'include_children' => true,
					),
				),
				'suppress_filters' => true,
				'no_found_rows'    => true,
			)
		);
	}

	foreach ( $course['posts'] as $post_id ) {
		if ( 'publish' === get_post_status( $post_id ) && 'post' === get_post_type( $post_id ) ) {
			$ids[] = (int) $post_id;
		}
	}

	$ids   = array_merge( (array) $ids, tbt_access_course_lessons( $key ) );
	$count = count( array_unique( array_map( 'intval', $ids ) ) );
	set_transient( $cache_key, $count, HOUR_IN_SECONDS );

	return $count;
}

/**
 * The newest open lesson in category 947 (the 0.4.3 "try" rule, first item).
 *
 * @return string URL or ''.
 */
function tbt_shop_try_url() {
	$try_cat = (int) apply_filters( 'tbt_access_try_category', 947 );

	if ( $try_cat <= 0 ) {
		return '';
	}

	$ids = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'fields'           => 'ids',
			'numberposts'      => 6,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy'         => 'category',
					'field'            => 'term_id',
					'terms'            => array( $try_cat ),
					'include_children' => true,
				),
			),
			'suppress_filters' => true,
			'no_found_rows'    => true,
		)
	);

	$user_id = get_current_user_id();

	foreach ( (array) $ids as $id ) {
		if ( tbt_access_can_view( $user_id, (int) $id ) ) {
			return (string) get_permalink( (int) $id );
		}
	}

	return '';
}

/**
 * The shop page (/shop/, 0.8.0), else the "Kursy" product category archive,
 * else home.
 *
 * @return string
 */
function tbt_shop_courses_url() {
	$url = wc_get_page_id( 'shop' ) > 0 ? (string) wc_get_page_permalink( 'shop' ) : '';

	if ( '' === $url ) {
		$term = get_term_by( 'slug', 'kursy', 'product_cat' );

		if ( ! $term instanceof WP_Term ) {
			$term = get_term_by( 'name', 'Kursy', 'product_cat' );
		}

		if ( $term instanceof WP_Term ) {
			$link = get_term_link( $term );
			$url  = is_string( $link ) ? $link : '';
		}
	}

	return (string) apply_filters( 'tbt_shop_courses_url', '' !== $url ? $url : home_url( '/' ) );
}

/**
 * Replace "<a>" in a T7 text with a real link; the rest is escaped.
 *
 * @param string $text T7 text with one <a>…</a>.
 * @param string $url  Link target.
 * @return string HTML.
 */
function tbt_shop_link_text( $text, $url ) {
	if ( ! preg_match( '#^(.*)<a>(.*)</a>(.*)$#s', (string) $text, $m ) ) {
		return esc_html( $text );
	}

	return esc_html( $m[1] ) . '<a href="' . esc_url( $url ) . '">' . esc_html( $m[2] ) . '</a>' . esc_html( $m[3] );
}

/**
 * Inline SVG icon.
 *
 * @param string $name check | info | alert | tick.
 * @param int    $size Size.
 * @return string
 */
function tbt_shop_icon( $name, $size = 20 ) {
	$paths = array(
		'check' => '<circle cx="12" cy="12" r="10"/><path d="M8 12.5l2.5 2.5L16 9.5"/>',
		'info'  => '<circle cx="12" cy="12" r="10"/><path d="M12 11v5.5"/><path d="M12 7.5h.01"/>',
		'alert' => '<circle cx="12" cy="12" r="10"/><path d="M12 7.5v5.5"/><path d="M12 16.5h.01"/>',
		'tick'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'lock'  => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg class="tbt-shop-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		(int) $size,
		$paths[ $name ]
	);
}

/**
 * Our own notice box.
 *
 * @param string $type success | info | error.
 * @param string $html Inner HTML (already escaped).
 * @return string
 */
function tbt_shop_notice( $type, $html ) {
	$icons = array(
		'success' => 'check',
		'info'    => 'info',
		'error'   => 'alert',
	);
	$type  = isset( $icons[ $type ] ) ? $type : 'info';
	$role  = 'error' === $type ? 'alert' : 'status';

	return '<div class="tbt-shop-notice tbt-shop-notice--' . esc_attr( $type ) . '" role="' . esc_attr( $role ) . '">' . tbt_shop_icon( $icons[ $type ] ) . '<div>' . $html . '</div></div>';
}

/* -------------------------------------------------------------------------
 * T1 — Shared frame: body classes, assets, breadcrumbs, header bar
 * ---------------------------------------------------------------------- */

add_filter( 'body_class', 'tbt_shop_body_class' );

/**
 * Body classes tbt-shop and tbt-shop--{product|cart|checkout|thanks}.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function tbt_shop_body_class( $classes ) {
	$screen = tbt_shop_screen();

	if ( in_array( $screen, array( 'product', 'cart', 'checkout', 'thanks' ), true ) ) {
		$classes[] = 'tbt-shop';
		$classes[] = 'tbt-shop--' . $screen;
	}

	return $classes;
}

add_action( 'wp_enqueue_scripts', 'tbt_shop_enqueue', 99 );

/**
 * The shop's Google Fonts request (also used by the /shop/ page, under the
 * same handle tbt-shop-fonts, so a page never asks twice).
 *
 * @return string
 */
function tbt_shop_fonts_url() {
	return 'https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;600;700&family=Roboto+Mono:wght@500;700&family=Roboto+Slab:wght@300;400;700&display=swap';
}

/**
 * Fonts, tbt-shop.css, TBT Hub's tree (in the head, as on the locked screen)
 * and a few lines of JS for the cart coupon box.
 *
 * @return void
 */
function tbt_shop_enqueue() {
	$screen = tbt_shop_screen();

	if ( ! in_array( $screen, array( 'product', 'cart', 'checkout', 'thanks' ), true ) ) {
		return;
	}

	wp_enqueue_style(
		'tbt-shop-fonts',
		tbt_shop_fonts_url(),
		array(),
		null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL must stay exact.
	);

	$deps = wp_style_is( 'tbt-tokens', 'registered' ) ? array( 'tbt-tokens' ) : array();

	wp_enqueue_style( 'tbt-shop', TBT_ACCESS_URL . 'assets/tbt-shop.css', $deps, tbt_access_asset_version( 'assets/tbt-shop.css' ) );

	if ( wp_style_is( 'tbt-tree', 'registered' ) ) {
		wp_enqueue_style( 'tbt-tree' );
	}

	if ( 'cart' === $screen && wp_script_is( 'wc-cart', 'registered' ) ) {
		// After an AJAX update WooCommerce re-renders the cart form, which
		// closes the coupon box; reopen it when it holds an error or was open.
		wp_add_inline_script(
			'wc-cart',
			'jQuery(function($){var o=false;$(document.body).on("click","details.tbt-shop-coupon > summary",function(){o=!$(this).parent().prop("open");});$(document.body).on("updated_wc_div applied_coupon errored_coupon",function(){if(o||$(".tbt-shop-coupon .coupon-error-notice").length){$("details.tbt-shop-coupon").prop("open",true);}});$(document.body).on("applied_coupon",function(e,c){if(!$(".tbt-shop-coupon .coupon-error-notice").length){o=false;}});});'
		);
	}

	if ( 'checkout' === $screen && wp_script_is( 'wc-checkout', 'registered' ) && wc_coupons_enabled() ) {
		wp_add_inline_script( 'wc-checkout', tbt_shop_checkout_coupon_js() );
	}
}

/**
 * Breadcrumbs + header bar.
 *
 * @param array $args {
 *     @type array  $crumbs  [ [label, url|''], … ] after "Strona główna".
 *     @type string $eyebrow Eyebrow.
 *     @type string $title   Title (h1).
 *     @type string $line    Line under the title ('' = none).
 * }
 * @return string HTML.
 */
function tbt_shop_frame_top( array $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'crumbs'  => array(),
			'eyebrow' => tbt_shop_text( 'eyebrow' ),
			'title'   => '',
			'line'    => '',
			'bar'     => true,
		)
	);

	$crumbs = array_merge( array( array( tbt_shop_text( 'crumb_home' ), home_url( '/' ) ) ), (array) $args['crumbs'] );
	$parts  = array();
	$last   = count( $crumbs ) - 1;

	foreach ( $crumbs as $i => $crumb ) {
		$label = (string) ( $crumb[0] ?? '' );
		$url   = (string) ( $crumb[1] ?? '' );

		if ( '' !== $url && $i !== $last ) {
			$parts[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		} else {
			$parts[] = '<span' . ( $i === $last ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</span>';
		}
	}

	$html = '<nav class="tbt-shop-crumbs" aria-label="' . esc_attr( tbt_shop_text( 'crumbs_label' ) ) . '">' . implode( ' <span class="tbt-shop-crumbs__sep" aria-hidden="true">/</span> ', $parts ) . '</nav>';

	// 0.7.7: no blue header bar on product pages — the product image and the
	// buy card (whose title is then the page's h1) already say what it is.
	if ( empty( $args['bar'] ) ) {
		return $html;
	}

	$html .= '<header class="tbt-locked__bar tbt-shop-bar"><div class="tbt-locked__bar-text">';
	$html .= '<p class="tbt-locked__eyebrow">' . esc_html( $args['eyebrow'] ) . '</p>';
	$html .= '<h1 class="tbt-locked__bar-title">' . esc_html( $args['title'] ) . '</h1>';

	if ( '' !== (string) $args['line'] ) {
		$html .= '<p class="tbt-locked__bar-line">' . esc_html( $args['line'] ) . '</p>';
	}

	$html .= '</div>';

	if ( function_exists( 'tbt_hub_tree_shortcode' ) ) {
		$html .= '<div class="tbt-locked__bar-tree">' . tbt_hub_tree_shortcode(
			array(
				'width' => 'clamp(200px,15vw,250px)',
				'class' => 'tbt-locked__tree',
			)
		) . '</div>';
	}

	$html .= '</header>';

	return $html;
}

/**
 * Steps row: ✓ Koszyk — 2 Dane i płatność — 3 Gotowe.
 *
 * @param int $current 2 (checkout) or 3 (thank-you).
 * @return string HTML.
 */
function tbt_shop_steps( $current ) {
	$steps = array( 1 => tbt_shop_text( 'step_cart' ), 2 => tbt_shop_text( 'step_pay' ), 3 => tbt_shop_text( 'step_done' ) );
	$out   = array();

	foreach ( $steps as $n => $label ) {
		if ( $n < $current ) {
			$out[] = '<li class="tbt-shop-steps__step is-done"><b aria-hidden="true">✓</b>' . esc_html( $label ) . '</li>';
		} elseif ( $n === $current ) {
			$out[] = '<li class="tbt-shop-steps__step is-current" aria-current="step"><b aria-hidden="true">' . (int) $n . '</b>' . esc_html( $label ) . '</li>';
		} else {
			$out[] = '<li class="tbt-shop-steps__step"><b aria-hidden="true">' . (int) $n . '</b>' . esc_html( $label ) . '</li>';
		}
	}

	return '<ol class="tbt-shop-steps" aria-label="' . esc_attr( tbt_shop_text( 'steps_label' ) ) . '">' . implode( '<li class="tbt-shop-steps__sep" aria-hidden="true"></li>', $out ) . '</ol>';
}

add_filter( 'do_shortcode_tag', 'tbt_shop_wrap_shortcode', 10, 2 );

/**
 * Wrap the cart/checkout shortcode output in our frame.
 *
 * The frame sits outside WooCommerce's `<div class="woocommerce">`, so
 * cart.js can replace that div (cart emptied) and the bar stays.
 *
 * @param string $output Shortcode output.
 * @param string $tag    Shortcode tag.
 * @return string
 */
function tbt_shop_wrap_shortcode( $output, $tag ) {
	if ( ! in_array( $tag, array( 'woocommerce_cart', 'woocommerce_checkout' ), true ) ) {
		return $output;
	}

	$screen = tbt_shop_screen();

	if ( ! in_array( $screen, array( 'cart', 'checkout', 'thanks' ), true ) ) {
		return $output;
	}

	try {
		if ( 'cart' === $screen ) {
			$top = array(
				'crumbs' => array( array( tbt_shop_text( 'crumb_cart' ), '' ) ),
				'title'  => tbt_shop_text( 'cart_title' ),
				'line'   => tbt_shop_text( 'cart_line' ),
			);
		} elseif ( 'thanks' === $screen ) {
			$top = array(
				'crumbs' => array( array( tbt_shop_text( 'crumb_thanks' ), '' ) ),
				'title'  => tbt_shop_text( 'ty_title' ),
				'line'   => tbt_shop_text( 'ty_line' ),
			);
		} elseif ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) {
			$top = array(
				'crumbs' => array( array( tbt_shop_text( 'crumb_checkout' ), '' ) ),
				'title'  => tbt_shop_text( 'pay_title' ),
				'line'   => tbt_shop_text( 'pay_line' ),
			);
		} else {
			$top = array(
				'crumbs' => array( array( tbt_shop_text( 'crumb_cart' ), wc_get_cart_url() ), array( tbt_shop_text( 'crumb_checkout' ), '' ) ),
				'title'  => tbt_shop_text( 'co_title' ),
				'line'   => tbt_shop_text( 'co_line' ),
			);
		}

		return '<div class="tbt-shop-frame">' . tbt_shop_frame_top( $top ) . '<div class="tbt-shop-body">' . $output . '</div></div>';
	} catch ( \Throwable $e ) {
		tbt_access_log( 'shop frame failed: ' . $e->getMessage() );
		return $output;
	}
}

/* -------------------------------------------------------------------------
 * Templates (route a)
 * ---------------------------------------------------------------------- */

add_filter( 'woocommerce_locate_template', 'tbt_shop_locate_template', 25, 2 );

/**
 * Serve our templates on the shop screens (and their AJAX requests).
 *
 * @param string $template      Resolved path.
 * @param string $template_name Name relative to the templates folder.
 * @return string
 */
function tbt_shop_locate_template( $template, $template_name ) {
	$ours = array(
		'cart/cart.php',
		'cart/cart-totals.php',
		'cart/cart-empty.php',
		'checkout/form-billing.php',
		'checkout/review-order.php',
		'checkout/thankyou.php',
	);

	if ( ! in_array( $template_name, $ours, true ) || ! tbt_shop_active() ) {
		return $template;
	}

	$path = TBT_ACCESS_DIR . 'templates/woocommerce/' . $template_name;

	return is_readable( $path ) ? $path : $template;
}

/* -------------------------------------------------------------------------
 * Hooks per screen (set once the main query is known)
 * ---------------------------------------------------------------------- */

add_action( 'wp', 'tbt_shop_setup_hooks', 20 );
add_action( 'init', 'tbt_shop_setup_ajax_hooks', 20 );

/**
 * Re-wire WooCommerce's default hooks on our screens.
 *
 * @return void
 */
function tbt_shop_setup_hooks() {
	$screen = tbt_shop_screen();

	if ( '' === $screen ) {
		return;
	}

	tbt_shop_common_hooks();

	if ( 'product' === $screen ) {
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		add_action( 'woocommerce_before_main_content', 'tbt_shop_product_top', 25 );

		foreach ( array(
			'woocommerce_template_single_title'       => 5,
			'woocommerce_template_single_rating'      => 10,
			'woocommerce_template_single_price'       => 10,
			'woocommerce_template_single_excerpt'     => 20,
			'woocommerce_template_single_add_to_cart' => 30,
			'woocommerce_template_single_meta'        => 40,
			'woocommerce_template_single_sharing'     => 50,
		) as $callback => $priority ) {
			remove_action( 'woocommerce_single_product_summary', $callback, $priority );
		}

		add_action( 'woocommerce_single_product_summary', 'tbt_shop_buy_card', 5 );

		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
		add_action( 'woocommerce_after_single_product_summary', 'tbt_shop_product_description', 10 );
		add_action( 'woocommerce_after_single_product_summary', 'tbt_shop_program', 15 );
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );

		add_filter( 'woocommerce_product_single_add_to_cart_text', 'tbt_shop_add_to_cart_text' );
	}

	if ( 'cart' === $screen ) {
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
		remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
		remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
		add_action( 'woocommerce_proceed_to_checkout', 'tbt_shop_proceed_button', 20 );
	}

	if ( 'checkout' === $screen ) {
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
		add_action( 'woocommerce_before_checkout_form', 'tbt_shop_checkout_steps', 5 );
		add_action( 'woocommerce_before_checkout_form', 'tbt_shop_checkout_login_notice', 15 );
		add_action( 'woocommerce_checkout_order_review', 'tbt_shop_order_heading', 5 );
		add_action( 'woocommerce_checkout_order_review', 'tbt_shop_checkout_coupon', 12 );
		add_action( 'woocommerce_checkout_order_review', 'tbt_shop_payment_heading', 15 );

		// D1: the 0.3.0 note ("Kurs jest przypisany do konta…") is replaced by
		// the guest notice above. The account-required rule stays.
		remove_action( 'woocommerce_before_checkout_registration_form', 'tbt_access_checkout_account_note' );
	}
}

/**
 * Hooks for both page and AJAX requests of the shop screens.
 *
 * @return void
 */
function tbt_shop_common_hooks() {
	static $done = false;

	if ( $done ) {
		return;
	}

	$done = true;

	add_filter( 'woocommerce_checkout_fields', 'tbt_shop_checkout_fields', 20 );
	add_filter( 'woocommerce_default_address_fields', 'tbt_shop_address_fields', 20 );
	add_filter( 'woocommerce_enable_order_notes_field', '__return_false', 20 );
	add_filter( 'woocommerce_form_field', 'tbt_shop_form_field_html', 20, 4 );
	add_filter( 'woocommerce_no_available_payment_methods_message', 'tbt_shop_no_methods_message', 20 );
	add_filter( 'woocommerce_registration_error_email_exists', 'tbt_shop_email_exists_message', 20 );
	add_filter( 'woocommerce_update_order_review_fragments', 'tbt_shop_payment_heading_fragment', 20 );
}

/**
 * On our wc-ajax requests the main query never runs, so set the field and
 * message filters here.
 *
 * @return void
 */
function tbt_shop_setup_ajax_hooks() {
	if ( 'ajax' === tbt_shop_screen() ) {
		tbt_shop_common_hooks();
	}
}

/*
 * Field and message filters also run where WooCommerce validates the checkout
 * (wc-ajax=checkout), which is covered by tbt_shop_setup_ajax_hooks().
 */

add_filter( 'wc_add_to_cart_message_html', 'tbt_shop_add_to_cart_message', 20, 2 );

/**
 * "Dodano do koszyka: {name}." (green on the cart). A "Zobacz koszyk" link
 * only when WooCommerce doesn't redirect to the cart after adding.
 *
 * @param string $message  WooCommerce's message.
 * @param array  $products product_id => quantity.
 * @return string
 */
function tbt_shop_add_to_cart_message( $message, $products ) {
	try {
		$names = array();

		foreach ( array_keys( (array) $products ) as $product_id ) {
			$names[] = wp_strip_all_tags( get_the_title( $product_id ) );
		}

		$names = array_filter( $names );

		if ( ! $names ) {
			return $message;
		}

		$text = sprintf( esc_html( tbt_shop_text( 'cart_added' ) ), '<strong>' . esc_html( implode( ', ', $names ) ) . '</strong>' );

		if ( 'yes' !== get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			$text .= ' <a href="' . esc_url( wc_get_cart_url() ) . '" class="button wc-forward">' . esc_html( tbt_shop_text( 'cart_view' ) ) . '</a>';
		}

		return $text;
	} catch ( \Throwable $e ) {
		return $message;
	}
}

/* -------------------------------------------------------------------------
 * T2 — Product page
 * ---------------------------------------------------------------------- */

/**
 * "Dodaj do koszyka".
 *
 * @return string
 */
function tbt_shop_add_to_cart_text() {
	return tbt_shop_text( 'add_to_cart' );
}

/**
 * Breadcrumbs + header bar above the product.
 *
 * @return void
 */
function tbt_shop_product_top() {
	try {
		$product = wc_get_product( get_queried_object_id() );

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$kind   = tbt_shop_product_kind( $product );
		$crumbs = array();

		if ( 'course' === $kind['type'] ) {
			$crumbs[] = array( tbt_shop_text( 'crumb_courses' ), tbt_shop_courses_url() );
		}

		$crumbs[] = array( $product->get_name(), '' );

		$eyebrow = array(
			'course'   => tbt_shop_text( 'eyebrow_course' ),
			'pass'     => tbt_shop_text( 'eyebrow_pass' ),
			'download' => tbt_shop_text( 'eyebrow_download' ),
		);
		$line    = array(
			'course'   => tbt_shop_is_course_owner( $kind ) && tbt_shop_program_lessons( $kind ) ? tbt_shop_text( 'own_line' ) : tbt_shop_text( 'course_line' ),
			'pass'     => tbt_shop_duration_text( $kind['duration'] ),
			'download' => tbt_shop_text( 'download_line' ),
		);

		echo '<div class="tbt-shop-frame tbt-shop-frame--product">' . tbt_shop_frame_top( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			array(
				'crumbs'  => $crumbs,
				'eyebrow' => $eyebrow[ $kind['type'] ] ?? tbt_shop_text( 'eyebrow' ),
				'title'   => $product->get_name(),
				'line'    => $line[ $kind['type'] ] ?? '',
				'bar'     => false,
			)
		) . '</div>';
	} catch ( \Throwable $e ) {
		tbt_access_log( 'product bar failed: ' . $e->getMessage() );
	}
}

/**
 * The buy card (replaces the summary's default parts).
 *
 * @return void
 */
function tbt_shop_buy_card() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	try {
		$kind    = tbt_shop_product_kind( $product );
		$user_id = get_current_user_id();
		$owned   = 'course' === $kind['type'] && $user_id && tbt_access_has_grant( $user_id, $kind['key'] );
		$program = tbt_shop_program_lessons( $kind );

		// 0.6.0: collection course, owner (grant or editor) → "Masz ten kurs".
		if ( $program && tbt_shop_is_course_owner( $kind ) ) {
			tbt_shop_owner_card( $product, $program );
			return;
		}

		$kickers = array(
			'course'   => 'kicker_course',
			'pass'     => 'kicker_pass',
			'download' => 'kicker_download',
			'other'    => 'kicker_other',
		);
		$facts   = array();

		if ( 'course' === $kind['type'] ) {
			$n = tbt_shop_lesson_count( $kind['key'] );

			if ( $n > 0 ) {
				$facts[] = sprintf( tbt_shop_text( 'fact_lessons' ), $n . ' ' . tbt_shop_plural( $n, 'lekcja', 'lekcje', 'lekcji' ) );
			}

			$facts[] = tbt_shop_text( 'fact_lifetime' );
			$free    = $program ? count( tbt_shop_free_lessons( $program ) ) : 0;
			$facts[] = $free > 0
				? sprintf( tbt_shop_text( 'fact_free' ), $free . ' ' . tbt_shop_plural( $free, 'lekcję', 'lekcje', 'lekcji' ) )
				: tbt_shop_text( 'fact_where' );
		} elseif ( 'pass' === $kind['type'] ) {
			$duration = tbt_shop_duration_text( $kind['duration'] );

			if ( '' !== $duration ) {
				$facts[] = $duration;
			}

			$facts[] = tbt_shop_text( 'fact_pass_tools' );
		} elseif ( 'download' === $kind['type'] ) {
			$facts[] = tbt_shop_text( 'fact_download_now' );
			$facts[] = tbt_shop_text( 'fact_download_where' );
		}

		$facts = array_values( array_filter( $facts, 'strlen' ) );
		$short = apply_filters( 'woocommerce_short_description', $product->get_short_description() ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- core hook.
		?>
		<article class="tbt-shop-card tbt-shop-card--featured tbt-shop-buy">
			<p class="tbt-shop-kicker"><?php echo esc_html( tbt_shop_text( $kickers[ $kind['type'] ] ) ); ?></p>
			<h1 class="tbt-shop-h2"><?php echo esc_html( $product->get_name() ); ?></h1>
			<?php if ( '' !== trim( wp_strip_all_tags( (string) $short ) ) ) : ?>
				<div class="tbt-shop-buy__short"><?php echo wp_kses_post( $short ); ?></div>
			<?php endif; ?>
			<?php if ( $facts ) : ?>
				<ul class="tbt-shop-facts">
					<?php foreach ( $facts as $fact ) : ?>
						<li><?php echo tbt_shop_icon( 'tick', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo esc_html( $fact ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $owned ) : ?>
				<div class="tbt-shop-owned">
					<?php
					echo tbt_shop_notice( 'success', '<strong>' . esc_html( tbt_shop_text( 'owned_title' ) ) . '</strong><br>' . esc_html( tbt_shop_text( 'owned_text' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
					$course_url = tbt_access_course_start_url( $kind['key'] );
					if ( '' !== $course_url ) :
						?>
						<a class="tbt-shop-btn" href="<?php echo esc_url( $course_url ); ?>"><?php echo esc_html( tbt_shop_text( 'owned_button' ) ); ?></a>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="tbt-shop-buy__row">
					<span class="tbt-shop-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
					<?php woocommerce_template_single_add_to_cart(); ?>
				</div>
			<?php endif; ?>
		</article>
		<?php
		if ( $program && ! $owned ) {
			tbt_shop_program_links( $program );
		} elseif ( 'course' === $kind['type'] && ! $owned ) {
			$try = tbt_shop_try_url();

			if ( '' !== $try ) {
				echo '<p class="tbt-shop-try">' . tbt_shop_link_text( tbt_shop_text( 'try_lesson' ), $try ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
			}
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'buy card failed: ' . $e->getMessage() );
	}
}

/**
 * The long description, shown directly (no "Description" tab).
 *
 * @return void
 */
function tbt_shop_product_description() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$content = (string) $product->get_description();

	if ( '' === trim( $content ) ) {
		return;
	}

	echo '<div class="tbt-shop-desc">' . apply_filters( 'the_content', $content ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output.
}

/* -------------------------------------------------------------------------
 * 0.6.0 — Collection courses: "Program kursu", owner card, buy-card links
 * ---------------------------------------------------------------------- */

/**
 * A lesson's CEFR level, by TBT Search Table's rule (implemented here so it
 * does not depend on that plugin): the first post tag named "CEF A1" …
 * "CEF C2" (any case and spacing), else post meta _tbtlb_level when it holds
 * one valid level. '' when there is none.
 *
 * @param int $post_id Lesson ID.
 * @return string A1|A2|B1|B2|C1|C2 or ''.
 */
function tbt_shop_cef_level( $post_id ) {
	$tags = get_the_terms( (int) $post_id, 'post_tag' );

	if ( is_array( $tags ) ) {
		foreach ( $tags as $tag ) {
			if ( $tag instanceof WP_Term && preg_match( '/^\s*cef\s*(a1|a2|b1|b2|c1|c2)\s*$/i', $tag->name, $m ) ) {
				return strtoupper( $m[1] );
			}
		}
	}

	$meta = strtoupper( trim( (string) get_post_meta( (int) $post_id, '_tbtlb_level', true ) ) );

	return in_array( $meta, array( 'A1', 'A2', 'B1', 'B2', 'C1', 'C2' ), true ) ? $meta : '';
}

/**
 * "poziom B1–C1" range from some levels ('' when none, "poziom B1" when one).
 *
 * @param string[] $levels Levels ('' ignored).
 * @return string
 */
function tbt_shop_level_range( array $levels ) {
	$order  = array( 'A1', 'A2', 'B1', 'B2', 'C1', 'C2' );
	$found  = array_values( array_intersect( $order, array_unique( array_filter( $levels ) ) ) );

	if ( ! $found ) {
		return '';
	}

	$first = $found[0];
	$last  = $found[ count( $found ) - 1 ];

	return sprintf( tbt_shop_text( 'prog_level' ), $first === $last ? $first : $first . '–' . $last );
}

/**
 * Published lessons of a collection course in program order; [] for any
 * other product (category courses, passes, downloads).
 *
 * @param array $kind tbt_shop_product_kind().
 * @return int[]
 */
function tbt_shop_program_lessons( $kind ) {
	static $cache = array();

	if ( 'course' !== ( $kind['type'] ?? '' ) || '' === ( $kind['key'] ?? '' ) ) {
		return array();
	}

	if ( ! isset( $cache[ $kind['key'] ] ) ) {
		$cache[ $kind['key'] ] = tbt_access_course_lessons( $kind['key'], 'publish' );
	}

	return $cache[ $kind['key'] ];
}

/**
 * Whether the visitor sees the owner view: holds the course's grant, or is
 * an editor (edit_others_posts).
 *
 * @param array $kind tbt_shop_product_kind().
 * @return bool
 */
function tbt_shop_is_course_owner( $kind ) {
	if ( 'course' !== ( $kind['type'] ?? '' ) ) {
		return false;
	}

	$user_id = get_current_user_id();

	return $user_id > 0 && ( user_can( $user_id, 'edit_others_posts' ) || tbt_access_has_grant( $user_id, $kind['key'] ) );
}

/**
 * The free-flagged lessons among some, same order.
 *
 * @param int[] $ids Lesson IDs.
 * @return int[]
 */
function tbt_shop_free_lessons( array $ids ) {
	return array_values( array_filter( $ids, 'tbt_access_is_free' ) );
}

/**
 * "{N} lekcja/lekcje/lekcji".
 *
 * @param int $n Number.
 * @return string
 */
function tbt_shop_lessons_text( $n ) {
	return (int) $n . ' ' . tbt_shop_plural( (int) $n, 'lekcja', 'lekcje', 'lekcji' );
}

/**
 * Under the buy card: "Zobacz program kursu · Wypróbuj darmową lekcję".
 * The free lesson is the first free one in the collection order, else
 * today's 947 rule; without either only the program link shows.
 *
 * @param int[] $program Program lesson IDs.
 * @return void
 */
function tbt_shop_program_links( array $program ) {
	$free = tbt_shop_free_lessons( $program );
	$try  = $free ? (string) get_permalink( $free[0] ) : tbt_shop_try_url();

	$links = array( '<a href="#program">' . esc_html( tbt_shop_text( 'see_program' ) ) . '</a>' );

	if ( '' !== $try ) {
		$links[] = '<a href="' . esc_url( $try ) . '">' . esc_html( tbt_shop_text( 'try_free' ) ) . '</a>';
	}

	echo '<p class="tbt-shop-try tbt-shop-try--program">' . implode( ' · ', $links ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
}

/**
 * The owner's card ("Masz ten kurs") in place of the buy card.
 *
 * @param WC_Product $product Product.
 * @param int[]      $program Program lesson IDs.
 * @return void
 */
function tbt_shop_owner_card( $product, array $program ) {
	$kind  = tbt_shop_product_kind( $product );
	$n     = count( $program );
	$all   = 1 === $n
		? tbt_shop_text( 'own_all_one' )
		: sprintf( tbt_shop_plural( $n, '', tbt_shop_text( 'own_all_few' ), tbt_shop_text( 'own_all_many' ) ), $n );
	$start = tbt_access_course_start_url( $kind['key'] );
	$acct  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : '';
	?>
	<article class="tbt-shop-card tbt-shop-card--own tbt-shop-buy">
		<p class="tbt-shop-own-badge"><?php echo tbt_shop_icon( 'check', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php echo esc_html( tbt_shop_text( 'own_badge' ) ); ?></p>
		<h2 class="tbt-shop-h2"><?php echo esc_html( $product->get_name() ); ?></h2>
		<p><?php echo esc_html( $all . ' ' . tbt_shop_text( 'own_where' ) ); ?></p>
		<div class="tbt-shop-own-actions">
			<?php if ( '' !== $start ) : ?>
				<a class="tbt-shop-btn tbt-shop-btn--ok" href="<?php echo esc_url( $start ); ?>"><?php echo esc_html( tbt_shop_text( 'own_start' ) ); ?></a>
			<?php endif; ?>
			<?php if ( '' !== $acct ) : ?>
				<a class="tbt-shop-btn tbt-shop-btn--ghost" href="<?php echo esc_url( $acct ); ?>"><?php echo esc_html( tbt_shop_text( 'own_account' ) ); ?></a>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/**
 * "Program kursu": spans both columns under the description. Only for a
 * collection course with at least one published lesson.
 *
 * All rows are in the HTML; rows 11+ carry `hidden`. JS toggles them; with
 * JS off a <noscript> style shows every row and hides the button.
 *
 * @return void
 */
function tbt_shop_program() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	try {
		$kind    = tbt_shop_product_kind( $product );
		$program = tbt_shop_program_lessons( $kind );

		if ( ! $program ) {
			return;
		}

		$owner  = tbt_shop_is_course_owner( $kind );
		$n      = count( $program );
		$free   = $owner ? array() : array_flip( tbt_shop_free_lessons( $program ) );
		$levels = array();

		foreach ( $program as $id ) {
			$levels[ $id ] = tbt_shop_cef_level( $id );
		}

		$meta = array( '<b>' . esc_html( tbt_shop_lessons_text( $n ) ) . '</b>' );
		$lvl  = tbt_shop_level_range( $levels );

		if ( '' !== $lvl ) {
			$meta[] = esc_html( $lvl );
		}

		if ( ! $owner && $free ) {
			$meta[] = '<b>' . esc_html( sprintf( tbt_shop_text( 'prog_free' ), count( $free ) ) ) . '</b>';
		}

		$limit = 10;
		$lock  = tbt_shop_icon( 'lock', 16 );
		?>
		<section class="tbt-prog" id="program" aria-labelledby="tbt-prog-title">
			<div class="tbt-prog__head">
				<h2 class="tbt-shop-h2 tbt-prog__title" id="tbt-prog-title"><?php echo esc_html( tbt_shop_text( 'prog_title' ) ); ?></h2>
				<p class="tbt-prog__meta"><?php echo implode( ' · ', $meta ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></p>
			</div>
			<ol class="tbt-prog__list" id="tbt-prog-list">
				<?php
				foreach ( $program as $i => $id ) :
					$url    = (string) get_permalink( $id );
					$title  = get_the_title( $id );
					$open   = $owner || isset( $free[ $id ] );
					$extra  = $i >= $limit;
					$number = str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
					?>
					<li class="tbt-prog__row<?php echo $extra ? ' is-more' : ''; ?>"<?php echo $extra ? ' hidden' : ''; ?>>
						<span class="tbt-prog__num"><?php echo esc_html( $number ); ?></span>
						<?php if ( $open ) : ?>
							<a class="tbt-prog__title" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a>
						<?php else : ?>
							<span class="tbt-prog__title"><?php echo esc_html( $title ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $levels[ $id ] ) : ?>
							<span class="tbt-prog__lvl"><?php echo esc_html( $levels[ $id ] ); ?></span>
						<?php else : ?>
							<span class="tbt-prog__lvl tbt-prog__lvl--none" aria-hidden="true"></span>
						<?php endif; ?>
						<?php if ( $owner ) : ?>
							<span class="tbt-prog__state tbt-prog__state--open"><a href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo esc_html( tbt_shop_text( 'prog_open' ) ); ?></a></span>
						<?php elseif ( $open ) : ?>
							<span class="tbt-prog__state tbt-prog__state--free"><span class="tbt-prog__pill"><?php echo esc_html( tbt_shop_text( 'prog_free_pill' ) ); ?></span><a class="tbt-prog__txt" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo esc_html( tbt_shop_text( 'prog_open' ) ); ?></a></span>
						<?php else : ?>
							<span class="tbt-prog__state tbt-prog__state--lock"><?php echo $lock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tbt-prog__txt" aria-hidden="true"><?php echo esc_html( tbt_shop_text( 'prog_locked' ) ); ?></span><span class="tbt-shop-sr"><?php echo esc_html( tbt_shop_text( 'prog_locked_label' ) ); ?></span></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $n > $limit ) : ?>
				<?php $more = sprintf( tbt_shop_text( 'prog_more' ), tbt_shop_lessons_text( $n ) ); ?>
				<div class="tbt-prog__more">
					<button type="button" class="tbt-shop-btn tbt-shop-btn--ghost" aria-expanded="false" aria-controls="tbt-prog-list" data-more="<?php echo esc_attr( $more ); ?>" data-less="<?php echo esc_attr( tbt_shop_text( 'prog_less' ) ); ?>"><?php echo esc_html( $more ); ?></button>
				</div>
				<noscript><style>.tbt-prog .tbt-prog__row.is-more{display:grid!important}.tbt-prog .tbt-prog__more{display:none!important}</style></noscript>
				<?php
				echo wp_get_inline_script_tag( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static script.
					'(function(){var s=document.getElementById("program");if(!s){return;}var b=s.querySelector(".tbt-prog__more button");if(!b){return;}'
					. 'b.addEventListener("click",function(){var open=b.getAttribute("aria-expanded")!=="true";'
					. 's.querySelectorAll(".tbt-prog__row.is-more").forEach(function(r){r.hidden=!open;});'
					. 'b.setAttribute("aria-expanded",open?"true":"false");b.textContent=open?b.getAttribute("data-less"):b.getAttribute("data-more");'
					. 'if(!open){s.scrollIntoView({block:"start"});}});})();'
				);
				?>
			<?php endif; ?>
			<?php if ( ! $owner ) : ?>
				<?php tbt_shop_program_closing( $product, $n ); ?>
			<?php endif; ?>
		</section>
		<?php
	} catch ( \Throwable $e ) {
		tbt_access_log( 'course program failed: ' . $e->getMessage() );
	}
}

/**
 * Buyers: the closing card under the program (name, lessons, price, add to
 * basket through the same add-to-cart request as the buy card).
 *
 * @param WC_Product $product Product.
 * @param int        $n       Lessons.
 * @return void
 */
function tbt_shop_program_closing( $product, $n ) {
	?>
	<div class="tbt-shop-card tbt-prog__closing">
		<div>
			<p class="tbt-shop-h3"><?php echo esc_html( $product->get_name() ); ?></p>
			<p class="tbt-prog__closing-line"><?php echo esc_html( sprintf( tbt_shop_text( 'prog_close_line' ), tbt_shop_lessons_text( $n ) ) ); ?></p>
		</div>
		<div class="tbt-prog__closing-buy">
			<span class="tbt-shop-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
			<?php if ( $product->is_purchasable() && $product->is_in_stock() ) : ?>
				<a class="tbt-shop-btn" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" rel="nofollow"><?php echo esc_html( tbt_shop_text( 'add_to_cart' ) ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * T3 — Cart
 * ---------------------------------------------------------------------- */

/**
 * "Przejdź do kasy" (same classes as WooCommerce's button).
 *
 * @return void
 */
function tbt_shop_proceed_button() {
	printf(
		'<a href="%1$s" class="checkout-button button alt wc-forward tbt-shop-btn tbt-shop-btn--block">%2$s</a>',
		esc_url( wc_get_checkout_url() ),
		esc_html( tbt_shop_text( 'cart_checkout' ) )
	);
}

/**
 * The meta line under a cart item's name.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function tbt_shop_item_meta( $product ) {
	$kind = tbt_shop_product_kind( $product );

	if ( 'course' === $kind['type'] ) {
		return tbt_shop_text( 'cart_meta_course' );
	}

	if ( 'pass' === $kind['type'] ) {
		return tbt_shop_duration_text( $kind['duration'] );
	}

	if ( 'download' === $kind['type'] ) {
		return tbt_shop_text( 'cart_meta_download' );
	}

	return '';
}

/* -------------------------------------------------------------------------
 * T4 — Checkout
 * ---------------------------------------------------------------------- */

/**
 * Steps row above the checkout form.
 *
 * @return void
 */
function tbt_shop_checkout_steps() {
	echo tbt_shop_steps( 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
}

/**
 * Blue guest notice with the sign-in link (back to checkout afterwards).
 *
 * @return void
 */
function tbt_shop_checkout_login_notice() {
	if ( is_user_logged_in() ) {
		return;
	}

	$url = add_query_arg( 'redirect_to', rawurlencode( wc_get_checkout_url() ), tbt_access_account_url() );

	echo tbt_shop_notice( 'info', tbt_shop_link_text( tbt_shop_text( 'co_login' ), $url ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helpers.
}

/**
 * "Twoje zamówienie" at the top of the order card.
 *
 * @return void
 */
function tbt_shop_order_heading() {
	echo '<h2 class="tbt-shop-h3 tbt-shop-order-heading">' . esc_html( tbt_shop_text( 'co_order' ) ) . '</h2>';
}

/**
 * "Masz kod rabatowy?" in the order card (0.8.0, S5): under the order table,
 * above "Płatność". Outside the table, so update_checkout doesn't re-render
 * (and close) it. The input has no name, so it isn't sent with the order;
 * the inline script on wc-checkout applies the code.
 *
 * @return void
 */
function tbt_shop_checkout_coupon() {
	if ( ! wc_coupons_enabled() ) {
		return;
	}
	?>
	<details class="tbt-shop-coupon tbt-shop-coupon--checkout">
		<summary><?php echo esc_html( tbt_shop_text( 'cart_coupon' ) ); ?></summary>
		<div class="tbt-shop-coupon__row">
			<label for="tbt-checkout-coupon" class="tbt-shop-sr"><?php echo esc_html( tbt_shop_text( 'cart_coupon_ph' ) ); ?></label>
			<input type="text" id="tbt-checkout-coupon" class="input-text" placeholder="<?php echo esc_attr( tbt_shop_text( 'cart_coupon_ph' ) ); ?>" autocomplete="off">
			<button type="button" class="button tbt-shop-btn tbt-shop-btn--ghost tbt-shop-coupon__apply"><?php echo esc_html( tbt_shop_text( 'cart_coupon_btn' ) ); ?></button>
		</div>
		<div class="tbt-shop-coupon__msg" role="status" aria-live="polite"></div>
	</details>
	<?php
}

/**
 * Inline script for the checkout code box.
 *
 * "Użyj" or Enter in the field (Enter must not place the order) posts to
 * wc-ajax=apply_coupon with the billing e-mail, as WooCommerce's own form
 * does. The HTML notices go into the box. On success the field clears,
 * WooCommerce's events fire, and the box closes once the totals are back
 * (updated_checkout). On error the box stays open with the message.
 * Removing a code is WooCommerce's own [Usuń] link in the order table.
 *
 * @return string
 */
function tbt_shop_checkout_coupon_js() {
	$empty = wp_json_encode( esc_html( tbt_shop_text( 'co_coupon_empty' ) ) );
	$fail  = wp_json_encode( esc_html( tbt_shop_text( 'co_coupon_fail' ) ) );

	return 'jQuery(function($){'
		. 'if(typeof wc_checkout_params==="undefined"){return;}'
		. 'var busy=false,closeNext=false;'
		. 'function box(){return $("details.tbt-shop-coupon--checkout");}'
		. 'function say(html,ok){box().find(".tbt-shop-coupon__msg").html(html?"<span class=\"tbt-shop-coupon__note "+(ok?"is-ok":"is-err")+"\">"+html+"</span>":"");}'
		. 'function apply(){'
		. 'if(busy){return;}'
		. 'var $b=box(),$i=$b.find("#tbt-checkout-coupon"),code=$.trim($i.val());'
		. 'if(!code){say(' . $empty . ',false);$i.trigger("focus");return;}'
		. 'busy=true;say("",false);$b.find(".tbt-shop-coupon__apply").prop("disabled",true);'
		. '$.ajax({type:"POST",url:wc_checkout_params.wc_ajax_url.toString().replace("%%endpoint%%","apply_coupon"),'
		. 'data:{security:wc_checkout_params.apply_coupon_nonce,coupon_code:code,billing_email:$("form.checkout").find("input[name=\"billing_email\"]").val()},'
		. 'dataType:"html"'
		. '}).done(function(r){'
		. 'r=r||"";var bad=r.indexOf("woocommerce-error")!==-1||r.indexOf("is-error")!==-1;'
		. 'var text=$.trim($("<div>").html(r).text());'
		. 'say(text?$("<div>").text(text).html():"",!bad);'
		. 'if(bad){$(document.body).trigger("errored_coupon_in_checkout",[code,r]);$i.trigger("focus");}'
		. 'else{$i.val("");closeNext=true;}'
		. '$(document.body).trigger("applied_coupon_in_checkout",[code]);'
		. '$(document.body).trigger("update_checkout",{update_shipping_method:false});'
		. '}).fail(function(){say(' . $fail . ',false);'
		. '}).always(function(){busy=false;box().find(".tbt-shop-coupon__apply").prop("disabled",false);});'
		. '}'
		. '$(document.body).on("click",".tbt-shop-coupon__apply",function(e){e.preventDefault();apply();});'
		. '$(document.body).on("keydown","#tbt-checkout-coupon",function(e){if(e.key==="Enter"||e.keyCode===13){e.preventDefault();apply();}});'
		. '$(document.body).on("updated_checkout",function(){if(closeNext){closeNext=false;box().prop("open",false);setTimeout(function(){say("",true);},0);}});'
		. '});';
}

/**
 * "Płatność" above the payment methods (0.5.1 decision 6): visible only when
 * there is something to pay. Always printed, with `hidden` at 0 zł, so the
 * update_order_review fragment below has an element to replace.
 *
 * @return void
 */
function tbt_shop_payment_heading() {
	echo tbt_shop_payment_heading_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the builder.
}

/**
 * Markup of the "Płatność" heading for the current cart.
 *
 * @return string
 */
function tbt_shop_payment_heading_html() {
	$pay = function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_payment();

	return '<h3 class="tbt-shop-h3 tbt-shop-payment-heading"' . ( $pay ? '' : ' hidden' ) . '>' . esc_html( tbt_shop_text( 'co_payment' ) ) . '</h3>';
}

/**
 * After update_order_review (e.g. a coupon applied or removed on the
 * checkout page) WooCommerce replaces each fragment's selector with its
 * markup, so the heading follows the new total without a reload.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function tbt_shop_payment_heading_fragment( $fragments ) {
	$fragments['.tbt-shop-payment-heading'] = tbt_shop_payment_heading_html();

	return $fragments;
}

add_filter( 'woocommerce_account_menu_items', 'tbt_shop_account_menu_items', 99 );

/**
 * 0.5.1 decision 7: no "Płatności One click" (Przelewy24) in the My account
 * menu. The endpoint itself stays.
 *
 * @param array $items Menu items, endpoint => label.
 * @return array
 */
function tbt_shop_account_menu_items( $items ) {
	foreach ( array_keys( (array) $items ) as $key ) {
		$k = strtolower( (string) $key );

		if ( 'p24-one-click' === $k || ( str_starts_with( $k, 'p24' ) && preg_match( '/one[-_]?click/', $k ) ) ) {
			unset( $items[ $key ] );
		}
	}

	return $items;
}

/**
 * Decision 7: labels, order and required flags of the address fields.
 * address_2 and state are removed. Country stays (WooCommerce shows it as a
 * fixed value once only Poland is allowed; our template then prints it as
 * one line).
 *
 * @param array $fields Default address fields.
 * @return array
 */
function tbt_shop_address_fields( $fields ) {
	$labels = tbt_shop_field_labels();

	unset( $fields['address_2'], $fields['state'] );

	$set = array(
		'first_name' => array( 10, true, array( 'form-row-first' ) ),
		'last_name'  => array( 20, true, array( 'form-row-last' ) ),
		'country'    => array( 40, true, array( 'form-row-wide', 'address-field', 'update_totals_on_change' ) ),
		'address_1'  => array( 50, true, array( 'form-row-wide', 'address-field' ) ),
		'postcode'   => array( 60, true, array( 'form-row-first', 'address-field' ) ),
		'city'       => array( 70, true, array( 'form-row-last', 'address-field' ) ),
		'company'    => array( 90, false, array( 'form-row-wide' ) ),
	);

	foreach ( $set as $key => list( $priority, $required, $class ) ) {
		if ( ! isset( $fields[ $key ] ) ) {
			continue;
		}

		$fields[ $key ]['label']    = $labels[ $key ];
		$fields[ $key ]['priority'] = $priority;
		$fields[ $key ]['required'] = $required;
		$fields[ $key ]['class']    = $class;
	}

	if ( isset( $fields['address_1'] ) ) {
		$fields['address_1']['placeholder'] = '';
	}

	if ( isset( $fields['postcode'] ) ) {
		$fields['postcode']['placeholder'] = $labels['postcode_placeholder'];
	}

	return $fields;
}

/**
 * Decision 7 on the checkout: e-mail after the names, with its hint; no
 * order notes, no address line 2 or state; phone stays removed (the theme
 * already removes it; removed here too in case the theme stops).
 *
 * @param array $fields Checkout fields.
 * @return array
 */
function tbt_shop_checkout_fields( $fields ) {
	unset( $fields['billing']['billing_address_2'], $fields['billing']['billing_state'], $fields['billing']['billing_phone'] );
	unset( $fields['order']['order_comments'] );

	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['label']       = tbt_shop_field_labels()['email'];
		$fields['billing']['billing_email']['priority']    = 30;
		$fields['billing']['billing_email']['class']       = array( 'form-row-wide' );
		$fields['billing']['billing_email']['description'] = tbt_shop_text( 'co_email_hint' );
	}

	return $fields;
}

/**
 * The company field reads "Firma (opcjonalnie – jeśli chcesz fakturę na
 * firmę)"; the e-mail hint is readable (WooCommerce hides descriptions from
 * screen readers and shows them only on focus).
 *
 * @param string $field HTML.
 * @param string $key   Field key.
 * @param array  $args  Field args.
 * @param mixed  $value Value.
 * @return string
 */
function tbt_shop_form_field_html( $field, $key, $args, $value ) {
	unset( $args, $value );

	if ( 'billing_company' === $key ) {
		$field = preg_replace( '#<span class="optional">.*?</span>#s', '<span class="optional">' . esc_html( tbt_shop_text( 'co_company_hint' ) ) . '</span>', $field, 1 );
	}

	if ( 'billing_email' === $key ) {
		$field = str_replace( ' aria-hidden="true">', '>', $field );
	}

	return (string) $field;
}

/**
 * No payment method: our text (blue info, WooCommerce prints it as a notice).
 *
 * @return string
 */
function tbt_shop_no_methods_message() {
	return esc_html( tbt_shop_text( 'co_no_methods' ) );
}

/**
 * "An account is already registered…" with a working sign-in link (the
 * default link opens WooCommerce's inline login, which 0.5.0 replaces).
 *
 * @return string
 */
function tbt_shop_email_exists_message() {
	$url = add_query_arg( 'redirect_to', rawurlencode( wc_get_checkout_url() ), tbt_access_account_url() );

	return tbt_shop_link_text( tbt_shop_text( 'co_email_exists' ), $url );
}

/* -------------------------------------------------------------------------
 * T5 — Thank-you helpers
 * ---------------------------------------------------------------------- */

/**
 * The order's state for the thank-you screen.
 *
 * @param WC_Order $order Order.
 * @return string paid | failed | waiting.
 */
function tbt_shop_order_state( $order ) {
	if ( $order->has_status( array( 'processing', 'completed' ) ) ) {
		return 'paid';
	}

	if ( $order->has_status( 'failed' ) ) {
		return 'failed';
	}

	return 'waiting';
}

/**
 * The courses bought in an order (0.7.9): one entry per distinct course key,
 * in item order.
 *
 * @param WC_Order $order Order.
 * @return array<int,array{key:string,name:string,url:string,image:string}>
 */
function tbt_shop_order_courses( WC_Order $order ) {
	$courses = array();

	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}

		$product = $item->get_product();
		$kind    = tbt_shop_product_kind( $product );

		if ( 'course' !== $kind['type'] || isset( $courses[ $kind['key'] ] ) ) {
			continue;
		}

		$key    = $kind['key'];
		$record = tbt_access_course( $key );
		$name   = is_array( $record ) && '' !== (string) ( $record['name'] ?? '' ) ? (string) $record['name'] : $item->get_name();
		$url    = tbt_access_course_url( $key );

		if ( '' === $url && $product instanceof WC_Product ) {
			$url = (string) get_permalink( $product->get_id() );
		}

		$attrs = array(
			'class'   => 'tbt-shop-thanks-course__img',
			'alt'     => '',
			'loading' => 'lazy',
		);
		$image = '';

		// A variation without its own picture falls back to the parent's.
		$image_id = $product instanceof WC_Product ? (int) $product->get_image_id() : 0;

		if ( ! $image_id && $product instanceof WC_Product && $product->get_parent_id() ) {
			$image_id = (int) get_post_thumbnail_id( $product->get_parent_id() );
		}

		if ( $image_id > 0 ) {
			$image = (string) wp_get_attachment_image( $image_id, 'medium_large', false, $attrs );
		}

		if ( '' === $image ) {
			$image = tbt_access_course_tile_image( $key, $attrs );
		}

		$courses[ $key ] = array(
			'key'   => $key,
			'name'  => $name,
			'url'   => $url,
			'image' => $image,
		);
	}

	return array_values( $courses );
}

/**
 * The thank-you picture (0.7.9), or '' when the attachment is missing.
 *
 * @return string <img> HTML or ''.
 */
function tbt_shop_thanks_image() {
	$id = (int) apply_filters( 'tbt_shop_thanks_image_id', TBT_SHOP_THANKS_IMAGE );

	if ( $id <= 0 ) {
		return '';
	}

	return (string) wp_get_attachment_image(
		$id,
		'large',
		false,
		array(
			'alt'      => '',
			'loading'  => 'eager',
			'decoding' => 'async',
			'sizes'    => '(max-width: 700px) 100vw, 480px',
		)
	);
}

/* -------------------------------------------------------------------------
 * 0.7.9 — Remember a new account on the order
 *
 * WooCommerce 11.3.1, WC_Checkout::process_checkout(): process_customer()
 * (wc_create_new_customer() → woocommerce_created_customer, then the auth
 * cookie) runs before create_order() (woocommerce_checkout_create_order,
 * then save). Registered at top level: checkout is submitted over AJAX
 * (wc-ajax=checkout), where is_checkout() is false.
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_created_customer', 'tbt_shop_mark_new_customer', 10, 1 );
add_action( 'woocommerce_checkout_create_order', 'tbt_shop_flag_new_account_order', 10, 2 );

/**
 * The customer created by this checkout request, or 0.
 *
 * @param int|null $set Customer ID to remember (internal).
 * @return int
 */
function tbt_shop_new_customer_id( $set = null ) {
	static $id = 0;

	if ( null !== $set ) {
		$id = (int) $set;
	}

	return $id;
}

/**
 * Remember an account created during checkout processing.
 *
 * @param int $customer_id New user ID.
 * @return void
 */
function tbt_shop_mark_new_customer( $customer_id ) {
	if ( did_action( 'woocommerce_before_checkout_process' ) ) {
		tbt_shop_new_customer_id( (int) $customer_id );
	}
}

/**
 * Flag the order when its customer was created by this checkout. WooCommerce
 * saves the order right after this hook.
 *
 * @param WC_Order $order Order being created.
 * @param array    $data  Posted data.
 * @return void
 */
function tbt_shop_flag_new_account_order( $order, $data = array() ) {
	try {
		$id = tbt_shop_new_customer_id();

		if ( $id > 0 && $order instanceof WC_Order && $id === (int) $order->get_customer_id() ) {
			$order->update_meta_data( '_tbt_shop_new_account', 'yes' );
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'new account flag failed: ' . $e->getMessage() );
	}
}

/**
 * Whether the order's account was created at its checkout (0.7.9). Orders
 * from before 0.7.9 have no meta: false.
 *
 * @param WC_Order $order Order.
 * @return bool
 */
function tbt_shop_order_is_new_account( WC_Order $order ) {
	return 'yes' === $order->get_meta( '_tbt_shop_new_account' );
}
