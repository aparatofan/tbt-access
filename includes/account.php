<?php
/**
 * TBT-style signed-in "Moje konto" (0.7.0).
 *
 * WooCommerce still does all the work: endpoints, form handlers, nonces,
 * notices and redirects are untouched. This file decides what the signed-in
 * account screens render: the TBT frame and header bar, a two-group menu, a
 * dashboard built from data other TBT plugins already own (read-only), and
 * calmer Orders / Downloads / Billing / Account screens.
 *
 * Every read from another plugin is guarded (class_exists / method_exists +
 * try/catch), so a missing or inactive plugin only hides its card.
 *
 * Checked against WooCommerce 11.3.1, TBT Students 0.4.1, TBT Results 0.1.0,
 * TBT Points 0.1.5, TBT Notes 1.23 and Delete Me 3.2.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * A1 — Which screen are we on?
 * ---------------------------------------------------------------------- */

/**
 * Whether this request is a signed-in My account screen (every endpoint
 * except customer-logout).
 *
 * @return bool
 */
function tbt_access_is_account_screen() {
	if ( ! is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! did_action( 'wp' ) || ! is_account_page() ) {
		return false;
	}

	return ! ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'customer-logout' ) );
}

/**
 * The current account endpoint key ('' = dashboard).
 *
 * @return string
 */
function tbt_access_account_endpoint() {
	if ( ! function_exists( 'WC' ) || ! WC()->query ) {
		return '';
	}

	return (string) WC()->query->get_current_endpoint();
}

/* -------------------------------------------------------------------------
 * A1 — Texts (one array: fix wording here)
 * ---------------------------------------------------------------------- */

/**
 * One customer-facing text of this release by key, or all of them.
 *
 * @param string|null $key Key.
 * @return string|array<string,string>
 */
function tbt_access_account_text( $key = null ) {
	static $texts = null;

	if ( null === $texts ) {
		$texts = array(
			// Frame.
			'eyebrow'            => 'THE BLUE TREE · MOJE KONTO',
			'crumb_account'      => 'Moje konto',
			'title_dashboard'    => 'Moje konto',
			'line_dashboard'     => 'Twoje kursy, poziom i postępy w jednym miejscu.',
			'line_other'         => 'Moje konto',
			'title_orders'       => 'Zamówienia',
			'title_view_order'   => 'Zamówienie nr %s',
			'title_order'        => 'Zamówienie',
			'title_downloads'    => 'Pobrania',
			'title_billing'      => 'Dane do faktury',
			'title_account'      => 'Dane konta i hasło',

			// Menu.
			'nav_label'          => 'Moje konto',
			'nav_group_account'  => 'Konto',
			'nav_group_learning' => 'Nauka',
			'nav_dashboard'      => 'Pulpit',
			'nav_orders'         => 'Zamówienia',
			'nav_downloads'      => 'Pobrania',
			'nav_billing'        => 'Dane do faktury',
			'nav_account'        => 'Dane konta i hasło',
			'nav_students'       => 'Moi uczniowie',
			'nav_results'        => 'Moje wyniki',
			'nav_points'         => 'Moje punkty',
			'nav_history'        => 'Historia nauki',
			'nav_logout'         => 'Wyloguj się',

			// Greeting.
			'hello'              => 'Cześć, %s!',
			'hello_new'          => 'Witaj w The Blue Tree!',
			'hello_new_line'     => 'Twoje konto jest gotowe. Zacznij od kursu albo darmowej lekcji.',
			'hello_teacher_line' => 'Twoje kursy, dostęp i uczniowie w jednym miejscu.',
			'hello_line'         => 'Miło Cię widzieć. Oto, co słychać na Twoim koncie.',

			// Platform access.
			'pass_label'         => 'Dostęp do platformy',
			'pass_until'         => 'do %s',
			'pass_lifetime'      => 'bezterminowy',
			'pass_expired'       => 'wygasł %s',
			'pass_extend'        => 'Przedłuż',
			'pass_renew'         => 'Odnów',

			// Courses.
			'courses_title'      => 'Moje kursy',
			'courses_all'        => 'Zobacz wszystkie kursy →',
			'course_lifetime'    => 'bezterminowo',
			'course_until'       => 'do %s',
			'course_go'          => 'Przejdź do kursu →',
			'courses_empty'      => 'Nie masz jeszcze kursu.',
			'courses_empty_line' => 'Każdy kurs to kilkadziesiąt lekcji z ćwiczeniami i nagraniami, z dostępem bez limitu czasu.',
			'courses_browse'     => 'Zobacz kursy',
			'courses_try'        => 'Wypróbuj darmową lekcję',

			// Level.
			'level_title'        => 'Mój poziom',
			'level_pill'         => 'Ocenia Twój nauczyciel',
			'level_badge'        => 'poziom',
			'level_near'         => 'Jesteś już blisko poziomu %s.',
			'level_updated'      => 'Zaktualizowano %s.',
			'level_dash_note'    => 'Kreska „—” znaczy, że tej umiejętności jeszcze nie oceniono.',
			'level_unset'        => 'nie oceniono',
			'skill_listening'          => 'Słuchanie',
			'skill_reading'            => 'Czytanie',
			'skill_spoken_interaction' => 'Rozmowa',
			'skill_spoken_production'  => 'Wypowiedź ustna',
			'skill_writing'            => 'Pisanie',

			// Results.
			'results_title'      => 'Moje wyniki',
			'results_all'        => 'Zobacz wszystkie wyniki →',
			'results_done'       => '✓ ukończone',
			'today'              => 'dziś',
			'yesterday'          => 'wczoraj',

			// Points.
			'points_title'       => 'Moje punkty',
			'points_line'        => 'Zdobywasz je za lekcje, testy, fiszki i prace domowe.',
			'points_week'        => 'w tym tygodniu',
			'points_button'      => 'Moje punkty',

			// Students.
			'students_title'     => 'Moi uczniowie',
			'students_all'       => 'Zobacz wszystkich →',
			'students_open'      => '%s – otwórz Moi uczniowie',
			'students_line'      => 'Ostatnio dodani. Poziomy i profile ustawiasz na stronie „Moi uczniowie”.',

			// Orders.
			'orders_no'          => 'Nr %1$s · %2$s',
			'orders_more'        => '%1$s i jeszcze %2$d',
			'orders_details'     => 'Szczegóły',
			'orders_newer'       => 'Nowsze',
			'orders_older'       => 'Starsze',
			'orders_empty'       => 'Nie masz jeszcze zamówień.',
			'orders_empty_line'  => 'Tu zobaczysz każdy zakup, jego status i fakturę.',
			'orders_browse'      => 'Zobacz kursy',

			// Downloads.
			'downloads_get'      => 'Pobierz',
			'downloads_until'    => 'do %s',
			'downloads_empty'    => 'Nie masz plików do pobrania.',

			// Billing.
			'billing_title'      => 'Dane do faktury',
			'billing_line'       => 'Użyjemy ich przy następnym zamówieniu.',
			'billing_save'       => 'Zapisz',

			// Account details.
			'acc_title'          => 'Dane konta i hasło',
			'acc_you'            => 'Twoje dane',
			'acc_first_name'     => 'Imię',
			'acc_last_name'      => 'Nazwisko',
			'acc_display_name'   => 'Wyświetlana nazwa',
			'acc_display_hint'   => 'Tak zobaczą Cię nauczyciel i inni uczniowie.',
			'acc_email'          => 'E-mail',
			'acc_password'       => 'Zmiana hasła',
			'acc_password_line'  => 'Zostaw puste, jeśli nie chcesz zmieniać hasła.',
			'acc_pass_current'   => 'Obecne hasło',
			'acc_pass_new'       => 'Nowe hasło',
			'acc_pass_repeat'    => 'Powtórz nowe hasło',
			'acc_save'           => 'Zapisz zmiany',

			// Delete account.
			'del_question'       => 'Chcesz zamknąć konto?',
			'del_open'           => 'Usuń konto',
			'del_title'          => 'Usunąć konto?',
			'del_line'           => 'Stracisz dostęp do kursów, wyników i punktów. Tego nie da się cofnąć.',
			'del_yes'            => 'Tak, usuń konto',
			'del_cancel'         => 'Anuluj',
		);
	}

	if ( null === $key ) {
		return $texts;
	}

	return $texts[ $key ] ?? '';
}

/* -------------------------------------------------------------------------
 * A1 — Content, frame, body classes
 * ---------------------------------------------------------------------- */

/**
 * The signed-in account page content: frame + header bar + WooCommerce's
 * My account. Called from tbt_access_account_content() (account-screens.php),
 * which owns the once-per-request and wp_head / excerpt guards.
 *
 * @return string
 */
function tbt_access_account_frame() {
	$top = '';

	tbt_access_account_rendering( true );

	try {
		$body = do_shortcode( '[woocommerce_my_account]' );
	} finally {
		tbt_access_account_rendering( false );
	}

	// 0.7.1: our own layout class (menu + content) instead of a :has()
	// selector; absent when WooCommerce renders something without the menu
	// (e.g. its confirm-email form).
	$layout = str_contains( (string) $body, 'tbt-acct-nav' ) ? ' tbt-acct-layout' : '';

	try {
		if ( function_exists( 'tbt_shop_frame_top' ) ) {
			$top = tbt_shop_frame_top( tbt_access_account_frame_args() );
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account frame failed: ' . $e->getMessage() );
	}

	return '<div class="tbt-shop-frame tbt-account">' . $top . '<div class="tbt-shop-body' . $layout . '">' . $body . '</div></div>';
}

/**
 * Whether our frame is rendering the account right now (get), or set it.
 *
 * @param bool|null $set New state, or null to read.
 * @return bool
 */
function tbt_access_account_rendering( $set = null ) {
	static $on = false;

	if ( null !== $set ) {
		$on = (bool) $set;
	}

	return $on;
}

add_filter( 'pre_do_shortcode_tag', 'tbt_access_account_block_page_shortcodes', 10, 2 );

/**
 * 0.7.1: on the signed-in account screen, the page's own [woocommerce_my_account]
 * and [plugin_delete_me] (in its Divi code module) must not run. The page
 * content goes through do_shortcode (priority 11) before our the_content
 * filter (999) replaces it; that first render printed WooCommerce's notices
 * and emptied the queue, so our frame showed none. Only our frame renders
 * them now. Signed-out screens (0.2.0) are not affected.
 *
 * @param false|string $output Short-circuit value.
 * @param string       $tag    Shortcode tag.
 * @return false|string
 */
function tbt_access_account_block_page_shortcodes( $output, $tag ) {
	if ( false !== $output || ! in_array( $tag, array( 'woocommerce_my_account', 'plugin_delete_me' ), true ) ) {
		return $output;
	}

	if ( tbt_access_account_rendering() || ! tbt_access_is_account_screen() ) {
		return $output;
	}

	return '';
}

/**
 * Crumbs, eyebrow, title and line of the header bar for this endpoint.
 *
 * @return array
 */
function tbt_access_account_frame_args() {
	$endpoint = tbt_access_account_endpoint();
	$t        = 'tbt_access_account_text';

	if ( '' === $endpoint ) {
		return array(
			'crumbs'  => array( array( $t( 'crumb_account' ), '' ) ),
			'eyebrow' => $t( 'eyebrow' ),
			'title'   => $t( 'title_dashboard' ),
			'line'    => $t( 'line_dashboard' ),
		);
	}

	$titles = array(
		'orders'       => $t( 'title_orders' ),
		'downloads'    => $t( 'title_downloads' ),
		'edit-address' => $t( 'title_billing' ),
		'edit-account' => $t( 'title_account' ),
	);

	if ( 'view-order' === $endpoint ) {
		$title = $t( 'title_order' );
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( get_query_var( 'view-order' ) ) ) : null;

		if ( $order instanceof WC_Order && (int) $order->get_customer_id() === get_current_user_id() ) {
			$title = sprintf( $t( 'title_view_order' ), $order->get_order_number() );
		}
	} elseif ( isset( $titles[ $endpoint ] ) ) {
		$title = $titles[ $endpoint ];
	} else {
		// Any other endpoint (payment methods, Przelewy24, …): WooCommerce's
		// own title.
		$title = wp_strip_all_tags( (string) WC()->query->get_endpoint_title( $endpoint ) );
		$title = '' !== $title ? $title : $t( 'title_dashboard' );
	}

	return array(
		'crumbs'  => array( array( $t( 'crumb_account' ), tbt_access_account_url() ), array( $title, '' ) ),
		'eyebrow' => $t( 'eyebrow' ),
		'title'   => $title,
		'line'    => $t( 'line_other' ),
	);
}

add_filter( 'body_class', 'tbt_access_account_body_class' );

/**
 * Body classes tbt-shop tbt-shop--account tbt-account (Phase 0.8: safe).
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function tbt_access_account_body_class( $classes ) {
	if ( tbt_access_is_account_screen() ) {
		$classes[] = 'tbt-shop';
		$classes[] = 'tbt-shop--account';
		$classes[] = 'tbt-account';
	}

	return $classes;
}

add_action( 'wp_enqueue_scripts', 'tbt_access_account_enqueue', 99 );

/**
 * Fonts, tbt-shop.css, TBT Hub's tree, tbt-account.css and tbt-account.js on
 * the account screens only.
 *
 * @return void
 */
function tbt_access_account_enqueue() {
	if ( ! tbt_access_is_account_screen() ) {
		return;
	}

	wp_enqueue_style(
		'tbt-shop-fonts',
		'https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;600;700&family=Roboto+Mono:wght@500;700&family=Roboto+Slab:wght@400;700&display=swap',
		array(),
		null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL must stay exact.
	);

	$deps = wp_style_is( 'tbt-tokens', 'registered' ) ? array( 'tbt-tokens' ) : array();

	wp_enqueue_style( 'tbt-shop', TBT_ACCESS_URL . 'assets/tbt-shop.css', $deps, tbt_access_asset_version( 'assets/tbt-shop.css' ) );

	if ( wp_style_is( 'tbt-tree', 'registered' ) ) {
		wp_enqueue_style( 'tbt-tree' );
	}

	wp_enqueue_style( 'tbt-account', TBT_ACCESS_URL . 'assets/tbt-account.css', array( 'tbt-shop' ), tbt_access_asset_version( 'assets/tbt-account.css' ) );
	wp_enqueue_script( 'tbt-account', TBT_ACCESS_URL . 'assets/tbt-account.js', array(), tbt_access_asset_version( 'assets/tbt-account.js' ), true );
}

/* -------------------------------------------------------------------------
 * A2, A5, A7–A10 — Template overrides
 * ---------------------------------------------------------------------- */

add_filter( 'woocommerce_locate_template', 'tbt_access_account_locate_template', 20, 2 );

/**
 * Serve the six signed-in account templates on the account screen only.
 *
 * @param string $template      Resolved template path.
 * @param string $template_name Template name relative to the templates folder.
 * @return string
 */
function tbt_access_account_locate_template( $template, $template_name ) {
	$ours = array(
		'myaccount/navigation.php',
		'myaccount/dashboard.php',
		'myaccount/orders.php',
		'myaccount/downloads.php',
		'myaccount/form-edit-address.php',
		'myaccount/form-edit-account.php',
	);

	if ( ! in_array( $template_name, $ours, true ) || ! tbt_access_is_account_screen() ) {
		return $template;
	}

	$path = TBT_ACCESS_DIR . 'templates/' . $template_name;

	return is_readable( $path ) ? $path : $template;
}

/* -------------------------------------------------------------------------
 * A2 — Menu
 * ---------------------------------------------------------------------- */

/**
 * Inline SVG icon of the account screens (prototype icons).
 *
 * @param string $name Icon name.
 * @param int    $size Size.
 * @return string
 */
function tbt_access_account_icon( $name, $size = 18 ) {
	$paths = array(
		'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
		'orders'    => '<path d="M6 2h12l2 4v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6z"/><path d="M4 6h16M9 11h6M9 15h6"/>',
		'downloads' => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
		'billing'   => '<path d="M7 3h10v18l-2.5-1.5L12 21l-2.5-1.5L7 21z"/><path d="M10 8h4M10 12h4"/>',
		'account'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		'students'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5.5 6.5-5.5s5.5 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.5c2.6.2 4.6 2 5.5 5"/>',
		'results'   => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		'points'    => '<path d="M12 2l3 6.5 7 .8-5.2 4.8 1.5 7L12 17.6 5.7 21l1.5-7L2 9.3l7-.8z"/>',
		'history'   => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4M8 14l2.5 2.5L16 12"/>',
		'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
		// Skills.
		'listening'          => '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4" height="7" rx="1.5"/><rect x="17" y="14" width="4" height="7" rx="1.5"/>',
		'reading'            => '<path d="M2 5h7a3 3 0 0 1 3 3v12a2.5 2.5 0 0 0-2.5-2.5H2zM22 5h-7a3 3 0 0 0-3 3v12a2.5 2.5 0 0 1 2.5-2.5H22z"/>',
		'spoken_interaction' => '<path d="M3 6a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H8l-4 3V6z"/><path d="M19 9h1a2 2 0 0 1 2 2v9l-3.5-2.5H12a2 2 0 0 1-2-2v-1"/>',
		'spoken_production'  => '<path d="M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4z"/>',
		'writing'            => '<path d="M16 3l5 5L8 21H3v-5z"/><path d="M13 6l5 5"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg class="tbt-acct-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		(int) $size,
		$paths[ $name ]
	);
}

/**
 * The menu: two groups and the sign-out link.
 *
 * @return array{account:array[],learning:array[],logout:string}
 */
function tbt_access_account_menu() {
	$t       = 'tbt_access_account_text';
	$user_id = get_current_user_id();
	$items   = function_exists( 'wc_get_account_menu_items' ) ? wc_get_account_menu_items() : array();
	$account = array();

	$wanted = array(
		'dashboard'    => array( $t( 'nav_dashboard' ), 'dashboard' ),
		'orders'       => array( $t( 'nav_orders' ), 'orders' ),
		'downloads'    => array( $t( 'nav_downloads' ), 'downloads' ),
		'edit-address' => array( $t( 'nav_billing' ), 'billing' ),
		'edit-account' => array( $t( 'nav_account' ), 'account' ),
	);

	foreach ( $wanted as $key => list( $label, $icon ) ) {
		if ( ! isset( $items[ $key ] ) ) {
			continue;
		}

		if ( 'downloads' === $key ) {
			try {
				if ( ! function_exists( 'wc_get_customer_available_downloads' ) || ! wc_get_customer_available_downloads( $user_id ) ) {
					continue;
				}
			} catch ( \Throwable $e ) {
				tbt_access_log( 'downloads check failed: ' . $e->getMessage() );
				continue;
			}
		}

		$url = 'edit-address' === $key ? tbt_access_billing_url() : wc_get_account_endpoint_url( $key );

		$account[] = array(
			'label'   => $label,
			'icon'    => $icon,
			'url'     => $url,
			'current' => wc_is_current_account_menu_item( $key ),
		);
	}

	$links    = tbt_access_account_links();
	$learning = array();
	$nauka    = array(
		'students' => array( $t( 'nav_students' ), 'students' ),
		'results'  => array( $t( 'nav_results' ), 'results' ),
		'points'   => array( $t( 'nav_points' ), 'points' ),
		'history'  => array( $t( 'nav_history' ), 'history' ),
	);

	foreach ( $nauka as $key => list( $label, $icon ) ) {
		if ( '' === $links[ $key ] ) {
			continue;
		}

		if ( 'students' === $key && ! current_user_can( 'tbtstu_manage' ) ) {
			continue;
		}

		$learning[] = array(
			'label' => $label,
			'icon'  => $icon,
			'url'   => $links[ $key ],
		);
	}

	return array(
		'account'  => $account,
		'learning' => $learning,
		'logout'   => wc_logout_url(),
	);
}

/**
 * The billing form's URL (the address slug is translated: …/rozliczeniowy/).
 *
 * @return string
 */
function tbt_access_billing_url() {
	return wc_get_endpoint_url( 'edit-address', wc_edit_address_i18n( 'billing' ), tbt_access_account_url() );
}

/* -------------------------------------------------------------------------
 * A3 — Page links
 * ---------------------------------------------------------------------- */

/**
 * URLs of the pages the menu and the cards link to; '' when not found.
 *
 * @return array{students:string,results:string,points:string,history:string}
 */
function tbt_access_account_links() {
	static $links = null;

	if ( null !== $links ) {
		return $links;
	}

	$cached = get_transient( 'tbt_access_account_links' );

	if ( is_array( $cached ) ) {
		$ids = $cached;
	} else {
		$ids = array(
			'students' => tbt_access_find_page_with( '[tbt_students' ),
			'results'  => tbt_access_find_page_with( '[tbt_my_results' ),
			'points'   => tbt_access_find_page_with( '[tbt_my_points' ),
			'history'  => tbt_access_find_history_page(),
		);
		set_transient( 'tbt_access_account_links', $ids, 12 * HOUR_IN_SECONDS );
	}

	$links = array();

	foreach ( array( 'students', 'results', 'points', 'history' ) as $key ) {
		$id            = (int) ( $ids[ $key ] ?? 0 );
		$url           = $id > 0 && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
		$links[ $key ] = is_string( $url ) ? $url : '';
	}

	/**
	 * Override any link of the account screens (students, results, points,
	 * history). '' hides the menu item and the card's link.
	 *
	 * @param array<string,string> $links Links.
	 */
	$filtered = apply_filters( 'tbt_access_account_links', $links );
	$links    = array_merge( array_fill_keys( array( 'students', 'results', 'points', 'history' ), '' ), array_map( 'strval', (array) $filtered ) );

	return $links;
}

/**
 * The first published page whose content contains a string (lowest ID).
 *
 * @param string $needle Text to find, e.g. '[tbt_students'.
 * @return int Page ID or 0.
 */
function tbt_access_find_page_with( $needle ) {
	global $wpdb;

	try {
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1",
				'%' . $wpdb->esc_like( $needle ) . '%'
			)
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'page lookup failed: ' . $e->getMessage() );
		return 0;
	}
}

/**
 * Learning history (Phase 0.6, Q1): the published page with slug
 * my-learning-history; else the newest published page with
 * [wp_customcalendar] or [wp_customcalendar …] (not the _single shortcode).
 *
 * @return int Page ID or 0.
 */
function tbt_access_find_history_page() {
	global $wpdb;

	try {
		$page = get_page_by_path( 'my-learning-history', OBJECT, 'page' );

		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			return (int) $page->ID;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND ( post_content LIKE %s OR post_content LIKE %s ) ORDER BY ID DESC LIMIT 1",
				'%' . $wpdb->esc_like( '[wp_customcalendar]' ) . '%',
				'%' . $wpdb->esc_like( '[wp_customcalendar ' ) . '%'
			)
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'history page lookup failed: ' . $e->getMessage() );
		return 0;
	}
}

add_action( 'save_post_page', 'tbt_access_flush_account_links' );
add_action( 'deleted_post', 'tbt_access_flush_account_links_for_post', 10, 2 );
add_action( 'trashed_post', 'tbt_access_flush_account_links_for_post' );

/**
 * Forget the cached page links.
 *
 * @return void
 */
function tbt_access_flush_account_links() {
	delete_transient( 'tbt_access_account_links' );
}

/**
 * Forget the cached page links when a page is deleted or trashed.
 *
 * @param int          $post_id Post ID.
 * @param WP_Post|null $post    Post (deleted_post only).
 * @return void
 */
function tbt_access_flush_account_links_for_post( $post_id, $post = null ) {
	$type = $post instanceof WP_Post ? $post->post_type : get_post_type( $post_id );

	if ( 'page' === $type ) {
		tbt_access_flush_account_links();
	}
}

/* -------------------------------------------------------------------------
 * A4 — Dashboard data (one function per card; null = card hidden)
 * ---------------------------------------------------------------------- */

/**
 * Everything the dashboard template renders.
 *
 * @param int $user_id User ID.
 * @return array
 */
function tbt_access_account_dashboard_data( $user_id ) {
	$user_id = (int) $user_id;
	$data    = array(
		'pass'     => tbt_access_account_pass( $user_id ),
		'courses'  => tbt_access_account_courses_card( $user_id ),
		'level'    => tbt_access_account_level( $user_id ),
		'results'  => tbt_access_account_results( $user_id ),
		'points'   => tbt_access_account_points( $user_id ),
		'students' => tbt_access_account_students( $user_id ),
	);

	$data['greeting'] = tbt_access_account_greeting( $user_id, $data );

	return $data;
}

/**
 * 1. Greeting.
 *
 * @param int   $user_id User ID.
 * @param array $data    The other cards.
 * @return array{title:string,line:string}
 */
function tbt_access_account_greeting( $user_id, array $data ) {
	$t = 'tbt_access_account_text';

	$empty = ! $data['courses']['tiles'] && null === $data['level'] && null === $data['results'] && null === $data['points'] && null === $data['students'];

	if ( $empty ) {
		return array(
			'title' => $t( 'hello_new' ),
			'line'  => $t( 'hello_new_line' ),
		);
	}

	$user = get_userdata( $user_id );
	$name = $user ? trim( (string) $user->first_name ) : '';
	$name = '' !== $name ? $name : ( $user ? (string) $user->display_name : '' );

	$teacher = user_can( $user_id, 'tbtstu_manage' ) || tbt_access_has_grant( $user_id, 'platform' );

	return array(
		'title' => '' !== $name ? sprintf( $t( 'hello' ), $name ) : $t( 'hello_new' ),
		'line'  => $teacher ? $t( 'hello_teacher_line' ) : $t( 'hello_line' ),
	);
}

/**
 * 2. Platform access (the 0.4.x line).
 *
 * @param int $user_id User ID.
 * @return array|null {state, value, link_label, link_url}
 */
function tbt_access_account_pass( $user_id ) {
	try {
		$t     = 'tbt_access_account_text';
		$until = tbt_access_grant_until( $user_id, 'platform' );

		if ( $user_id <= 0 || false === $until ) {
			return null;
		}

		if ( null === $until ) {
			return array(
				'state'      => 'active',
				'value'      => $t( 'pass_lifetime' ),
				'link_label' => '',
				'link_url'   => '',
			);
		}

		$active = $until > time();

		return array(
			'state'      => $active ? 'active' : 'expired',
			'value'      => sprintf( $active ? $t( 'pass_until' ) : $t( 'pass_expired' ), tbt_access_pl_date( (int) $until ) ),
			'link_label' => $active ? $t( 'pass_extend' ) : $t( 'pass_renew' ),
			'link_url'   => tbt_access_renewal_url( $user_id, 'platform' ),
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account pass failed: ' . $e->getMessage() );
		return null;
	}
}

/**
 * 3. Moje kursy (always shown).
 *
 * @param int $user_id User ID.
 * @return array{tiles:array[],all_url:string,browse_url:string,try_url:string}
 */
function tbt_access_account_courses_card( $user_id ) {
	$t     = 'tbt_access_account_text';
	$tiles = array();

	try {
		foreach ( tbt_access_courses() as $key => $course ) {
			if ( ! tbt_access_has_grant( $user_id, $key ) ) {
				continue;
			}

			$until = tbt_access_grant_until( $user_id, $key );
			$when  = null === $until ? $t( 'course_lifetime' ) : sprintf( $t( 'course_until' ), tbt_access_pl_date( (int) $until ) );
			$count = function_exists( 'tbt_shop_lesson_count' ) ? (int) tbt_shop_lesson_count( $key ) : 0;
			$meta  = $count > 0 ? $count . ' ' . tbt_shop_plural( $count, 'lekcja', 'lekcje', 'lekcji' ) . ' · ' . $when : $when;

			$image      = '';
			$product_id = tbt_access_course_product( (string) $key );

			if ( $product_id ) {
				$thumb = (int) get_post_thumbnail_id( $product_id );

				if ( $thumb > 0 ) {
					$image = (string) wp_get_attachment_image(
						$thumb,
						'medium_large',
						false,
						array(
							'class'   => 'tbt-acct-tile__img',
							'alt'     => '',
							'loading' => 'lazy',
						)
					);
				}
			}

			$tiles[] = array(
				'name'  => (string) ( $course['name'] ?? $key ),
				'meta'  => $meta,
				'url'   => (string) tbt_access_course_url( $key ),
				'image' => $image,
			);
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account courses failed: ' . $e->getMessage() );
	}

	return array(
		'tiles'      => $tiles,
		'all_url'    => function_exists( 'tbt_shop_courses_url' ) ? tbt_shop_courses_url() : home_url( '/' ),
		'browse_url' => function_exists( 'tbt_shop_courses_url' ) ? tbt_shop_courses_url() : home_url( '/' ),
		'try_url'    => $tiles ? '' : ( function_exists( 'tbt_shop_try_url' ) ? tbt_shop_try_url() : '' ),
	);
}

/**
 * The 25-step scale (TBT Students; fallback: the same list).
 *
 * @return string[]
 */
function tbt_access_level_scale() {
	if ( class_exists( 'TBT_Students_DB' ) && method_exists( 'TBT_Students_DB', 'valid_levels' ) ) {
		try {
			$levels = array_values( (array) TBT_Students_DB::valid_levels() );

			if ( $levels ) {
				return array_map( 'strval', $levels );
			}
		} catch ( \Throwable $e ) {
			tbt_access_log( 'level scale failed: ' . $e->getMessage() );
		}
	}

	return array(
		'A0', 'A0.3', 'A0.5', 'A0.7',
		'A1', 'A1.3', 'A1.5', 'A1.7',
		'A2', 'A2.3', 'A2.5', 'A2.7',
		'B1', 'B1.3', 'B1.5', 'B1.7',
		'B2', 'B2.3', 'B2.5', 'B2.7',
		'C1', 'C1.3', 'C1.5', 'C1.7',
		'C2',
	);
}

/**
 * Band names and descriptions.
 *
 * @return array<string,array{0:string,1:string}>
 */
function tbt_access_level_bands() {
	return array(
		'A0' => array( 'A0 · początkujący', 'Znasz pierwsze słowa i zwroty. Każda lekcja to teraz duży krok naprzód.' ),
		'A1' => array( 'A1 · podstawowy', 'Rozumiesz i używasz prostych zwrotów o sobie, rodzinie i codziennych sprawach.' ),
		'A2' => array( 'A2 · niższy średnio zaawansowany', 'Radzisz sobie w prostych, codziennych sytuacjach: zakupy, praca, krótka rozmowa.' ),
		'B1' => array( 'B1 · średnio zaawansowany', 'Rozumiesz główne myśli rozmów i tekstów na znane tematy. Radzisz sobie w podróży i opowiadasz o swoich doświadczeniach i planach.' ),
		'B2' => array( 'B2 · wyższy średnio zaawansowany', 'Rozmawiasz płynnie i swobodnie, rozumiesz dłuższe teksty i dyskusje, także w swojej dziedzinie.' ),
		'C1' => array( 'C1 · zaawansowany', 'Mówisz płynnie i precyzyjnie, także w pracy i na studiach. Rozumiesz długie, trudne teksty i to, co powiedziane między wierszami.' ),
		'C2' => array( 'C2 · biegły', 'Rozumiesz praktycznie wszystko, co słyszysz i czytasz, i wyrażasz się swobodnie, z niuansami.' ),
	);
}

/**
 * 4. Mój poziom.
 *
 * @param int $user_id User ID.
 * @return array|null
 */
function tbt_access_account_level( $user_id ) {
	if ( ! class_exists( 'TBT_Students' ) || ! method_exists( 'TBT_Students', 'get_level' ) || ! method_exists( 'TBT_Students', 'get_skills' ) ) {
		return null;
	}

	try {
		$t     = 'tbt_access_account_text';
		$level = (string) TBT_Students::get_level( $user_id );

		if ( '' === $level ) {
			return null;
		}

		$scale = tbt_access_level_scale();
		$steps = count( $scale );
		$bands = tbt_access_level_bands();
		$band  = substr( $level, 0, 2 );
		$order = array_keys( $bands );

		$near = '';

		if ( str_ends_with( $level, '.7' ) ) {
			$pos = array_search( $band, $order, true );

			if ( false !== $pos && isset( $order[ $pos + 1 ] ) ) {
				$near = sprintf( $t( 'level_near' ), $order[ $pos + 1 ] );
			}
		}

		$skills = (array) TBT_Students::get_skills( $user_id );
		$bars   = array();
		$unset  = false;

		foreach ( array( 'listening', 'reading', 'spoken_interaction', 'spoken_production', 'writing' ) as $skill ) {
			$value = isset( $skills[ $skill ] ) ? (string) $skills[ $skill ] : '';
			$index = '' !== $value ? array_search( $value, $scale, true ) : false;

			if ( false === $index ) {
				$value = '';
				$unset = true;
			}

			$bars[] = array(
				'key'   => $skill,
				'label' => $t( 'skill_' . $skill ),
				'value' => $value,
				'pct'   => false === $index ? 0 : round( ( $index + 1 ) / $steps * 100, 2 ),
			);
		}

		$ticks = array();

		foreach ( array( 'A1', 'A2', 'B1', 'B2', 'C1', 'C2' ) as $tick ) {
			$index = array_search( $tick, $scale, true );

			if ( false !== $index ) {
				$ticks[ $tick ] = round( ( $index + 1 ) / $steps * 100, 2 );
			}
		}

		$updated = '';

		if ( class_exists( 'TBT_Students_DB' ) && method_exists( 'TBT_Students_DB', 'get' ) ) {
			$row = TBT_Students_DB::get( $user_id );

			// updated_at is site local time (current_time( 'mysql' )).
			if ( is_object( $row ) && ! empty( $row->updated_at ) ) {
				$date = date_create_immutable( (string) $row->updated_at, wp_timezone() );

				if ( $date ) {
					$updated = sprintf( $t( 'level_updated' ), tbt_access_pl_date( $date->getTimestamp() ) );
				}
			}
		}

		return array(
			'level' => $level,
			'name'  => $bands[ $band ][0] ?? $level,
			'desc'  => $bands[ $band ][1] ?? '',
			'near'  => $near,
			'bars'  => $bars,
			'ticks' => $ticks,
			'foot'  => trim( $updated . ( $unset ? ' ' . $t( 'level_dash_note' ) : '' ) ),
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account level failed: ' . $e->getMessage() );
		return null;
	}
}

/**
 * "dziś", "wczoraj", "12 listopada", "12 listopada 2025" (site time zone).
 *
 * @param string $utc MySQL datetime in UTC.
 * @return string
 */
function tbt_access_account_when( $utc ) {
	$t    = 'tbt_access_account_text';
	$date = date_create_immutable( (string) $utc, new DateTimeZone( 'UTC' ) );

	if ( ! $date ) {
		return '';
	}

	$tz    = wp_timezone();
	$local = $date->setTimezone( $tz );
	$today = new DateTimeImmutable( 'now', $tz );

	if ( $local->format( 'Y-m-d' ) === $today->format( 'Y-m-d' ) ) {
		return $t( 'today' );
	}

	if ( $local->format( 'Y-m-d' ) === $today->modify( '-1 day' )->format( 'Y-m-d' ) ) {
		return $t( 'yesterday' );
	}

	$full = tbt_access_pl_date( $date->getTimestamp() );

	return $local->format( 'Y' ) === $today->format( 'Y' ) ? preg_replace( '/\s+\d{4}$/', '', $full ) : $full;
}

/**
 * 5. Moje wyniki: the 3 newest rows.
 *
 * @param int $user_id User ID.
 * @return array|null
 */
function tbt_access_account_results( $user_id ) {
	if ( ! class_exists( 'TBTR_Access' ) || ! class_exists( 'TBTR_Query' ) || ! method_exists( 'TBTR_Access', 'scope' ) || ! method_exists( 'TBTR_Query', 'page' ) ) {
		return null;
	}

	try {
		$scope = TBTR_Access::scope( $user_id, 'student' );

		if ( ! is_array( $scope ) ) {
			return null;
		}

		$page = TBTR_Query::page( $scope, array(), 1 );
		$rows = is_array( $page ) && ! empty( $page['rows'] ) ? array_slice( (array) $page['rows'], 0, 3 ) : array();

		if ( ! $rows ) {
			return null;
		}

		$has_label = class_exists( 'TBTR_Format' ) && method_exists( 'TBTR_Format', 'tool_label' );
		$out       = array();

		foreach ( $rows as $row ) {
			$tool  = (string) ( $row['tool'] ?? '' );
			$label = $has_label ? (string) TBTR_Format::tool_label( $tool ) : ucfirst( $tool );
			$title = trim( (string) ( $row['object_title'] ?? '' ) );
			$score = $row['score'] ?? null;
			$max   = $row['score_max'] ?? null;

			if ( null !== $score && '' !== $score && null !== $max && '' !== $max ) {
				$shown = (int) $score . '/' . (int) $max;
			} elseif ( null !== $score && '' !== $score ) {
				$shown = (string) (int) $score;
			} else {
				$shown = '';
			}

			$out[] = array(
				'title' => '' !== $title ? $title : $label,
				'tool'  => $label,
				'when'  => tbt_access_account_when( (string) ( $row['created_at'] ?? '' ) ),
				'score' => $shown,
			);
		}

		return array(
			'rows'    => $out,
			'all_url' => tbt_access_account_links()['results'],
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account results failed: ' . $e->getMessage() );
		return null;
	}
}

/**
 * 6. Moje punkty.
 *
 * @param int $user_id User ID.
 * @return array|null
 */
function tbt_access_account_points( $user_id ) {
	if ( ! class_exists( 'TBTP_DB' ) ) {
		return null;
	}

	foreach ( array( 'table_exists', 'balance', 'history', 'earned_since' ) as $method ) {
		if ( ! method_exists( 'TBTP_DB', $method ) ) {
			return null;
		}
	}

	try {
		if ( ! TBTP_DB::table_exists() ) {
			return null;
		}

		$history = TBTP_DB::history( $user_id, 1, 1 );

		if ( ! is_array( $history ) || empty( $history['rows'] ) ) {
			return null;
		}

		$balance = (int) TBTP_DB::balance( $user_id );
		$monday  = ( new DateTimeImmutable( 'monday this week', wp_timezone() ) )->setTime( 0, 0 )->setTimezone( new DateTimeZone( 'UTC' ) );
		$week    = (int) TBTP_DB::earned_since( $user_id, $monday->format( 'Y-m-d H:i:s' ) );

		return array(
			'balance' => $balance,
			'unit'    => tbt_shop_plural( abs( $balance ), 'punkt', 'punkty', 'punktów' ),
			'week'    => max( 0, $week ),
			'url'     => tbt_access_account_links()['points'],
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account points failed: ' . $e->getMessage() );
		return null;
	}
}

/**
 * 7. Moi uczniowie: the 6 most recently added.
 *
 * @param int $user_id User ID.
 * @return array|null
 */
function tbt_access_account_students( $user_id ) {
	if ( ! user_can( $user_id, 'tbtstu_manage' ) || ! class_exists( 'TBT_Students_DB' ) || ! method_exists( 'TBT_Students_DB', 'for_teacher' ) ) {
		return null;
	}

	try {
		$rows = (array) TBT_Students_DB::for_teacher( $user_id );

		if ( ! $rows ) {
			return null;
		}

		usort(
			$rows,
			static function ( $a, $b ) {
				return strcmp( (string) ( $b->created_at ?? '' ), (string) ( $a->created_at ?? '' ) ) ?: ( (int) ( $b->user_id ?? 0 ) <=> (int) ( $a->user_id ?? 0 ) );
			}
		);

		$list = array();

		foreach ( array_slice( $rows, 0, 6 ) as $row ) {
			$id     = (int) ( $row->user_id ?? 0 );
			$list[] = array(
				'name'   => (string) ( $row->display_name ?? '' ),
				'level'  => ! empty( $row->level ) ? (string) $row->level : '—',
				'colour' => ( $id % 3 ) + 1,
			);
		}

		return array(
			'count'   => count( $rows ),
			'list'    => $list,
			'all_url' => tbt_access_account_links()['students'],
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'account students failed: ' . $e->getMessage() );
		return null;
	}
}

/* -------------------------------------------------------------------------
 * A7 — Orders: status pills, no e-mail verification bar
 * ---------------------------------------------------------------------- */

/**
 * Status pill modifier.
 *
 * @param string $status Order status without "wc-".
 * @return string ok | blue | error | grey
 */
function tbt_access_order_pill( $status ) {
	if ( in_array( $status, array( 'processing', 'completed' ), true ) ) {
		return 'ok';
	}

	if ( in_array( $status, array( 'pending', 'on-hold' ), true ) ) {
		return 'blue';
	}

	if ( 'failed' === $status ) {
		return 'error';
	}

	return 'grey';
}

add_filter( 'woocommerce_customer_email_verification_should_show_prompt', 'tbt_access_hide_verification_prompt', 20 );

/**
 * Phase 0.4 / Q2: no "Potwierdź swój adres email…" bar on My account.
 *
 * @param bool $show Whether WooCommerce would show it.
 * @return bool
 */
function tbt_access_hide_verification_prompt( $show ) {
	return tbt_access_is_account_screen() ? false : $show;
}

/* -------------------------------------------------------------------------
 * A9 — Dane do faktury
 * ---------------------------------------------------------------------- */

add_action( 'template_redirect', 'tbt_access_billing_redirect', 5 );

/**
 * /edit-address/ (no type, or the shipping form) → the billing form.
 *
 * @return void
 */
function tbt_access_billing_redirect() {
	if ( ! tbt_access_is_account_screen() || ! is_wc_endpoint_url( 'edit-address' ) ) {
		return;
	}

	$type = sanitize_title( (string) get_query_var( 'edit-address' ) );

	if ( '' !== $type && 'billing' === wc_edit_address_i18n( $type, true ) ) {
		return;
	}

	wp_safe_redirect( tbt_access_billing_url(), 302 );
	exit;
}

add_filter( 'woocommerce_my_account_get_addresses', 'tbt_access_only_billing_address', 20 );

/**
 * Only the billing address on My account.
 *
 * @param array $addresses type => title.
 * @return array
 */
function tbt_access_only_billing_address( $addresses ) {
	if ( ! tbt_access_is_account_screen() ) {
		return $addresses;
	}

	return array_intersect_key( (array) $addresses, array( 'billing' => true ) );
}

add_action( 'wp', 'tbt_access_billing_form_hooks', 20 );

/**
 * The shop's address-field rules on the billing form (render and save).
 *
 * @return void
 */
function tbt_access_billing_form_hooks() {
	if ( ! tbt_access_is_account_screen() || ! is_wc_endpoint_url( 'edit-address' ) ) {
		return;
	}

	if ( function_exists( 'tbt_shop_address_fields' ) ) {
		add_filter( 'woocommerce_default_address_fields', 'tbt_shop_address_fields', 20 );
	}

	if ( function_exists( 'tbt_shop_form_field_html' ) ) {
		add_filter( 'woocommerce_form_field', 'tbt_shop_form_field_html', 20, 4 );
	}

	add_filter( 'woocommerce_billing_fields', 'tbt_access_billing_fields', 20 );
}

/**
 * No phone or e-mail on this form (the account e-mail is edited in "Dane
 * konta i hasło"; stored billing values are not touched).
 *
 * @param array $fields Billing fields.
 * @return array
 */
function tbt_access_billing_fields( $fields ) {
	unset( $fields['billing_phone'], $fields['billing_email'] );

	return $fields;
}

/* -------------------------------------------------------------------------
 * A10 — Usuń konto (Delete Me)
 * ---------------------------------------------------------------------- */

/**
 * Delete Me's own output for this user (Phase 0.5, Q3): its link URL, or its
 * password form. Null when the plugin is inactive or this user may not delete
 * themselves (no output, or an administrator's reminder without a link).
 *
 * @return array{url:string,form:string}|null
 */
function tbt_access_delete_me() {
	if ( ! shortcode_exists( 'plugin_delete_me' ) ) {
		return null;
	}

	try {
		$html = (string) do_shortcode( '[plugin_delete_me]' );

		if ( '' === trim( $html ) ) {
			return null;
		}

		if ( preg_match( '#<form\b.*</form>#is', $html, $m ) ) {
			return array(
				'url'  => '',
				'form' => $m[0],
			);
		}

		if ( preg_match( '#<a\b[^>]*\bhref=(["\'])(.*?)\1#is', $html, $m ) ) {
			$url = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );

			if ( str_contains( $url, 'plugin_delete_me' ) ) {
				return array(
					'url'  => $url,
					'form' => '',
				);
			}
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'Delete Me link failed: ' . $e->getMessage() );
	}

	return null;
}
