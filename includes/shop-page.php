<?php
/**
 * The /shop/ page (TBT Access 0.8.0, S1/S2).
 *
 * Moved from Code Snippet 23 "TBT – nowy sklep (/shop/)": course cards in
 * the course-card style (TBT blue plus one colour per course, growing lines,
 * cards that slide in), "Jak to działa" and "Masz pytanie?". Divi renders the
 * shop archive as usual (header, footer); only the middle is replaced.
 * Needs the Divi Theme Builder "Shop" template disabled.
 *
 * Card text and colours are product fields ("TBT shop card" box on
 * Product data → General). Image, level and skills come from the product
 * description (figure.tbt-course-hero, --tbt-course-accent, dl facts).
 *
 * Switch-over (spec decision 3): while snippet 23 is active (its
 * tbt_sklep_render() exists, checked at hook time) this file does nothing on
 * the front end and admins see a notice.
 *
 * @package TBT_Access
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Switch-over
 * ---------------------------------------------------------------------- */

/**
 * Whether the plugin draws /shop/ (false while snippet 23 runs).
 *
 * Front-end snippets load on plugins_loaded 1, before every hook below.
 *
 * @return bool
 */
function tbt_shop_page_enabled() {
	return ! function_exists( 'tbt_sklep_render' );
}

/**
 * The shop archive (not a search), as the snippet checked it.
 *
 * @return bool
 */
function tbt_shop_page_is_shop() {
	return function_exists( 'is_shop' ) && is_shop() && ! is_search();
}

add_action( 'admin_notices', 'tbt_shop_page_snippet_notice' );

/**
 * Code Snippets that TBT Access 0.8.0 replaces and still finds active.
 *
 * Snippets don't run in wp-admin, so this reads Code Snippets' own record
 * (decision 2 after Phase 0). Any failure means "not active": no notice.
 *
 * @return array<int,array{name:string,what:string}>
 */
function tbt_shop_page_active_snippets() {
	$wanted = array(
		23 => array( 'TBT – nowy sklep (/shop/)', 'the shop page' ),
		25 => array( 'TBT – menu główne wg zalogowania i sklepu', 'the top menu' ),
	);
	$active = array();

	try {
		foreach ( $wanted as $id => $info ) {
			$name = '';
			$on   = false;

			if ( function_exists( 'Code_Snippets\get_snippet' ) ) {
				$snippet = \Code_Snippets\get_snippet( $id );

				if ( $snippet && (int) $snippet->id === $id ) {
					$on   = (bool) $snippet->active;
					$name = (string) $snippet->name;
				}
			} else {
				global $wpdb;

				$table = $wpdb->prefix . 'snippets';

				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$row = $wpdb->get_row( $wpdb->prepare( "SELECT name, active FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from the prefix.

					if ( $row ) {
						$on   = (bool) (int) $row->active;
						$name = (string) $row->name;
					}
				}
			}

			if ( $on ) {
				$active[ $id ] = array(
					'name' => '' !== $name ? $name : $info[0],
					'what' => $info[1],
				);
			}
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'reading Code Snippets failed: ' . $e->getMessage() );
		return array();
	}

	return $active;
}

/**
 * "Deactivate snippet 23 / 25" notice for admins, one line per snippet.
 *
 * @return void
 */
function tbt_shop_page_snippet_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$snippets = tbt_shop_page_active_snippets();

	if ( ! $snippets ) {
		return;
	}

	echo '<div class="notice notice-warning is-dismissible">';

	foreach ( $snippets as $id => $snippet ) {
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: version, 2: "the shop page" / "the top menu", 3: snippet ID, 4: snippet name. */
				__( 'TBT Access %1$s now draws %2$s. Deactivate Code Snippet %3$d \'%4$s\' — until then the snippet keeps running and TBT Access stays out of the way.', 'tbt-access' ),
				TBT_ACCESS_VERSION,
				$snippet['what'],
				$id,
				$snippet['name']
			)
		) . '</p>';
	}

	echo '</div>';
}

/* -------------------------------------------------------------------------
 * Card fields (S2): text and colours per product
 * ---------------------------------------------------------------------- */

/**
 * Meta keys of the card fields.
 *
 * @return array<string,string> field => meta key.
 */
function tbt_shop_card_keys() {
	return array(
		'text'     => '_tbt_shop_card_text',
		'acc'      => '_tbt_shop_card_acc',
		'acc_dark' => '_tbt_shop_card_acc_dark',
		'acc_soft' => '_tbt_shop_card_acc_soft',
	);
}

/**
 * A colour as stored: "#RRGGBB", or '' when empty or invalid.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function tbt_shop_card_colour( $value ) {
	$value = trim( (string) $value );

	return 1 === preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? strtoupper( $value ) : '';
}

add_action( 'woocommerce_product_options_general_product_data', 'tbt_shop_card_fields', 12 );

/**
 * "TBT shop card" box on Product data → General, for every product, below
 * the TBT Access group.
 *
 * @return void
 */
function tbt_shop_card_fields() {
	global $product_object;

	$product = $product_object instanceof WC_Product ? $product_object : wc_get_product( get_the_ID() );
	$keys    = tbt_shop_card_keys();
	$colours = array(
		'acc'      => array( __( 'Card accent', 'tbt-access' ), __( 'e.g. #C8553D', 'tbt-access' ) ),
		'acc_dark' => array( __( 'Card accent (dark)', 'tbt-access' ), __( 'empty = accent', 'tbt-access' ) ),
		'acc_soft' => array( __( 'Card accent (soft)', 'tbt-access' ), __( 'empty = #F2F7FE', 'tbt-access' ) ),
	);

	echo '<div class="options_group tbt-access-shop-card">';
	echo '<p class="form-field"><strong>' . esc_html__( 'TBT shop card', 'tbt-access' ) . '</strong></p>';

	woocommerce_wp_textarea_input(
		array(
			'id'          => $keys['text'],
			'label'       => __( 'Shop card text', 'tbt-access' ),
			'value'       => $product ? (string) $product->get_meta( $keys['text'] ) : '',
			'rows'        => 3,
			'desc_tip'    => true,
			'description' => __( 'One or two sentences on the /shop/ card. Empty = the first two sentences of the short description.', 'tbt-access' ),
		)
	);

	foreach ( $colours as $field => $labels ) {
		$id    = $keys[ $field ];
		$value = $product ? tbt_shop_card_colour( $product->get_meta( $id ) ) : '';
		?>
		<p class="form-field <?php echo esc_attr( $id ); ?>_field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $labels[0] ); ?></label>
			<input type="text" class="short tbt-shop-card-colour" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $labels[1] ); ?>" maxlength="7" pattern="#[0-9A-Fa-f]{6}" autocomplete="off" spellcheck="false" style="width:8em;font-family:monospace;">
			<span class="tbt-shop-card-swatch" aria-hidden="true" style="display:inline-block;width:22px;height:22px;margin:4px 0 0 8px;vertical-align:top;border:1px solid #c3c4c7;border-radius:4px;background:<?php echo esc_attr( '' !== $value ? $value : 'transparent' ); ?>;"></span>
		</p>
		<?php
	}

	echo '<p class="form-field"><span class="description">' . esc_html__( 'Used on the /shop/ card. Empty = taken from the description.', 'tbt-access' ) . '</span></p>';
	?>
	<script>
	( function () {
		document.querySelectorAll( '.tbt-shop-card-colour' ).forEach( function ( input ) {
			var swatch = input.parentNode.querySelector( '.tbt-shop-card-swatch' );
			if ( ! swatch ) { return; }
			input.addEventListener( 'input', function () {
				swatch.style.background = /^#[0-9a-f]{6}$/i.test( input.value.trim() ) ? input.value.trim() : 'transparent';
			} );
		} );
	} )();
	</script>
	<?php
	echo '</div>';
}

add_action( 'woocommerce_admin_process_product_object', 'tbt_shop_card_save', 20 );

/**
 * Save the card fields through the product object.
 *
 * Separate from tbt_access_save_product_fields(), which returns early for a
 * product without a grant. An invalid colour saves as empty and leaves the
 * usual admin notice.
 *
 * @param WC_Product $product Product being saved.
 * @return void
 */
function tbt_shop_card_save( $product ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce (woocommerce_meta_nonce).
	try {
		$keys = tbt_shop_card_keys();

		if ( ! $product instanceof WC_Product || ! isset( $_POST[ $keys['text'] ] ) ) {
			return;
		}

		$text = trim( sanitize_textarea_field( wp_unslash( $_POST[ $keys['text'] ] ) ) );

		if ( '' === $text ) {
			$product->delete_meta_data( $keys['text'] );
		} else {
			$product->update_meta_data( $keys['text'], $text );
		}

		$bad = false;

		foreach ( array( 'acc', 'acc_dark', 'acc_soft' ) as $field ) {
			$raw    = isset( $_POST[ $keys[ $field ] ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $keys[ $field ] ] ) ) ) : '';
			$colour = tbt_shop_card_colour( $raw );

			if ( '' === $colour ) {
				$bad = $bad || '' !== $raw;
				$product->delete_meta_data( $keys[ $field ] );
			} else {
				$product->update_meta_data( $keys[ $field ], $colour );
			}
		}

		if ( $bad ) {
			$name     = 'tbt_access_product_notice_' . get_current_user_id();
			$previous = get_transient( $name );
			$message  = __( 'TBT Access: a card colour must be # and 6 hex digits, e.g. #C8553D. That colour was saved empty (the card uses the fallback).', 'tbt-access' );

			set_transient( $name, ( is_string( $previous ) && '' !== $previous ? $previous . ' ' : '' ) . $message, 5 * MINUTE_IN_SECONDS );
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'saving shop card fields failed: ' . $e->getMessage() );
	}
	// phpcs:enable
}

add_action( 'init', 'tbt_shop_card_seed', 20 );

/**
 * One-time seed of the three courses' card fields with the values that were
 * hard-coded in snippet 23 (tbt_sklep_ustawienia()). Fills empty fields only;
 * missing products are skipped.
 *
 * Runs on init 20, after WooCommerce has registered its post types (init 5),
 * so wc_get_product() is allowed. The option is autoloaded: no cost later.
 *
 * @return void
 */
function tbt_shop_card_seed() {
	if ( get_option( 'tbt_access_shop_cards_seeded' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$seeds = array(
		371322 => array(
			'acc'      => '#C8553D',
			'acc_dark' => '#B4472E',
			'acc_soft' => '#FBEFEA',
			'text'     => 'Jak zabrać głos na spotkaniu, dopytać i taktownie się nie zgodzić? Krótkie nagrania, dialogi i pytania do dyskusji o rozmowach w pracy.',
		),
		371354 => array(
			'acc'      => '#66866C',
			'acc_dark' => '#49694F',
			'acc_soft' => '#EEF4EE',
			'text'     => 'Rozmowy o emocjach, przyjaźni i codziennym wsparciu na podstawie historii Brené Brown, Daniela Pinka i Adama Granta.',
		),
		371389 => array(
			'acc'      => '#B17A38',
			'acc_dark' => '#80541F',
			'acc_soft' => '#FBF4E9',
			'text'     => 'Każdy kursant wybiera własny 30-dniowy eksperyment i opowiada o postępach. Lekcje o nawykach, motywacji i podejmowaniu decyzji.',
		),
	);

	try {
		$keys = tbt_shop_card_keys();

		foreach ( $seeds as $product_id => $values ) {
			$product = wc_get_product( $product_id );

			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$changed = false;

			foreach ( $values as $field => $value ) {
				if ( '' === trim( (string) $product->get_meta( $keys[ $field ] ) ) ) {
					$product->update_meta_data( $keys[ $field ], $value );
					$changed = true;
				}
			}

			if ( $changed ) {
				$product->save();
			}
		}

		update_option( 'tbt_access_shop_cards_seeded', TBT_ACCESS_VERSION, true );
	} catch ( \Throwable $e ) {
		tbt_access_log( 'seeding shop cards failed: ' . $e->getMessage() );
	}
}

/* -------------------------------------------------------------------------
 * Card data (S1)
 * ---------------------------------------------------------------------- */

/**
 * "149 zł" / "149,50 zł".
 *
 * @param mixed $price Price.
 * @return string
 */
function tbt_shop_page_price( $price ) {
	$price = (float) $price;

	return ( floor( $price ) === $price ? number_format_i18n( $price, 0 ) : number_format_i18n( $price, 2 ) ) . ' zł';
}

/**
 * Everything one card shows.
 *
 * @param WC_Product $product Product.
 * @return array
 */
function tbt_shop_page_card( WC_Product $product ): array {
	$id   = $product->get_id();
	$keys = tbt_shop_card_keys();
	$desc = (string) $product->get_description();
	$card = array(
		'id'          => $id,
		'name'        => $product->get_name(),
		'url'         => get_permalink( $id ),
		'price'       => tbt_shop_page_price( $product->get_price() ),
		'price_raw'   => (float) $product->get_price(),
		'buy'         => add_query_arg( 'add-to-cart', $id, wc_get_cart_url() ),
		'img'         => '',
		'alt'         => '',
		'acc'         => array( '#0859C6', '#0859C6', '#F2F7FE' ),
		'text'        => '',
		'lessons'     => 0,
		'level'       => '',
		'codes'       => array(),
		'chips'       => array(),
		'owned'       => false,
		'purchasable' => $product->is_purchasable(),
		'open'        => '',
	);

	// Colours: product fields, else the description's accent, else TBT blue.
	$acc = tbt_shop_card_colour( $product->get_meta( $keys['acc'] ) );

	if ( '' === $acc && preg_match( '/--tbt-course-accent:\s*(#[0-9a-fA-F]{6})/', $desc, $m ) ) {
		$acc = $m[1];
	}

	$acc  = '' !== $acc ? $acc : '#0859C6';
	$dark = tbt_shop_card_colour( $product->get_meta( $keys['acc_dark'] ) );
	$soft = tbt_shop_card_colour( $product->get_meta( $keys['acc_soft'] ) );

	// Empty dark = the accent; empty soft = #F2F7FE (the snippet's defaults).
	$card['acc'] = array( $acc, '' !== $dark ? $dark : $acc, '' !== $soft ? $soft : '#F2F7FE' );

	// Image: the description's hero (768w from its srcset), as medium_large.
	if ( preg_match( '/<figure[^>]*tbt-course-hero[^>]*>.*?(<img[^>]+>)/s', $desc, $m ) ) {
		$img = $m[1];

		if ( preg_match( '/srcset="[^"]*?(\S+)\s+768w/', $img, $s ) ) {
			$card['img'] = $s[1];
		} elseif ( preg_match( '/src="([^"]+)"/', $img, $s ) ) {
			$card['img'] = $s[1];
		}

		if ( preg_match( '/alt="([^"]*)"/', $img, $s ) ) {
			$card['alt'] = html_entity_decode( $s[1], ENT_QUOTES, 'UTF-8' );
		}
	}

	if ( '' !== $card['img'] ) {
		$attachment = attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $card['img'] ) );

		if ( $attachment ) {
			$url = wp_get_attachment_image_url( $attachment, 'medium_large' );

			if ( $url ) {
				$card['img'] = $url;
			}
		}
	}

	if ( '' === $card['img'] && $product->get_image_id() ) {
		$card['img'] = (string) wp_get_attachment_image_url( $product->get_image_id(), 'medium_large' );
	}

	// Facts from the description's <dl>: Lekcje, Poziom, Umiejętności, Dla kogo.
	$facts = array();

	if ( preg_match_all( '/<dt>(.*?)<\/dt>\s*<dd>(.*?)<\/dd>/s', $desc, $mm, PREG_SET_ORDER ) ) {
		foreach ( $mm as $f ) {
			$facts[ trim( wp_strip_all_tags( $f[1] ) ) ] = trim( wp_strip_all_tags( $f[2] ) );
		}
	}

	if ( isset( $facts['Lekcje'] ) && preg_match( '/\d+/', $facts['Lekcje'], $m ) ) {
		$card['lessons'] = (int) $m[0];
	}

	if ( isset( $facts['Poziom'] ) && preg_match_all( '/[ABC][12]/', $facts['Poziom'], $m ) ) {
		$codes         = array_values( array_unique( $m[0] ) );
		$card['codes'] = $codes;
		$card['level'] = count( $codes ) > 1 ? reset( $codes ) . '–' . end( $codes ) : $codes[0];
	}

	foreach ( array( 'Umiejętności', 'Dla kogo' ) as $k ) {
		if ( ! empty( $facts[ $k ] ) ) {
			$card['chips'][] = $facts[ $k ];
		}
	}

	// Text: the product field, else the first two sentences of the short description.
	$text = trim( (string) $product->get_meta( $keys['text'] ) );

	if ( '' === $text ) {
		$text = trim( wp_strip_all_tags( (string) $product->get_short_description() ) );

		if ( preg_match( '/^(.+?[.?!])\s+(.+?[.?!])(\s|$)/u', $text, $m ) ) {
			$text = $m[1] . ' ' . $m[2];
		}
	}

	$card['text'] = $text;

	// "Masz ten kurs": a TBT Access grant…
	if ( is_user_logged_in() && tbt_shop_holds_product( get_current_user_id(), $product ) ) {
		$grant         = tbt_access_product_grant( $product );
		$card['owned'] = true;
		$card['open']  = $grant ? (string) tbt_access_course_url( $grant['key'] ) : '';

		if ( '' === $card['open'] ) {
			$card['open'] = $card['url'];
		}
	}

	// …or an older WooCommerce purchase without a grant.
	if ( ! $card['owned'] && is_user_logged_in() ) {
		$user = wp_get_current_user();

		if ( wc_customer_bought_product( $user->user_email, $user->ID, $id ) ) {
			$card['owned'] = true;
			$card['open']  = $card['url'];
		}
	}

	return $card;
}

/* -------------------------------------------------------------------------
 * Page (S1)
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', 'tbt_shop_page_enqueue', 20 );

/**
 * Fonts (the shop's handle, so they're requested once) and tbt-shop-page.css.
 *
 * @return void
 */
function tbt_shop_page_enqueue() {
	if ( ! tbt_shop_page_enabled() || ! tbt_shop_page_is_shop() ) {
		return;
	}

	wp_enqueue_style( 'tbt-shop-fonts', tbt_shop_fonts_url(), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL must stay exact.
	wp_enqueue_style( 'tbt-shop-page', TBT_ACCESS_URL . 'assets/tbt-shop-page.css', array(), tbt_access_asset_version( 'assets/tbt-shop-page.css' ) );
}

add_filter( 'body_class', 'tbt_shop_page_body_class' );

/**
 * Body class tbt-sklep on the shop page.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function tbt_shop_page_body_class( $classes ) {
	if ( tbt_shop_page_enabled() && tbt_shop_page_is_shop() ) {
		$classes[] = 'tbt-sklep';
	}

	return $classes;
}

add_action( 'template_redirect', 'tbt_shop_page_setup', 20 );

/**
 * On the first shop page: buffer WooCommerce's archive and print ours instead.
 *
 * @return void
 */
function tbt_shop_page_setup() {
	if ( ! tbt_shop_page_enabled() || ! tbt_shop_page_is_shop() || is_paged() ) {
		return;
	}

	add_action( 'woocommerce_before_main_content', 'tbt_shop_page_buffer_start', 1 );
	add_action( 'woocommerce_after_main_content', 'tbt_shop_page_buffer_end', 999 );
	remove_all_actions( 'woocommerce_sidebar' );
}

/**
 * Output-buffer level of the archive buffer (0 = not started).
 *
 * @param int|null $set New level.
 * @return int
 */
function tbt_shop_page_buffer_level( $set = null ) {
	static $level = 0;

	if ( null !== $set ) {
		$level = (int) $set;
	}

	return $level;
}

/**
 * Start buffering the default archive.
 *
 * @return void
 */
function tbt_shop_page_buffer_start() {
	ob_start();
	tbt_shop_page_buffer_level( ob_get_level() );
}

/**
 * Drop the default archive and print our page. If our page fails, the
 * default archive is printed instead (fail open).
 *
 * @return void
 */
function tbt_shop_page_buffer_end() {
	$level = tbt_shop_page_buffer_level();
	$html  = tbt_shop_page_html();

	if ( $level > 0 && ob_get_level() >= $level ) {
		while ( ob_get_level() > $level ) {
			ob_end_flush();
		}

		if ( '' === $html ) {
			ob_end_flush();
			tbt_shop_page_buffer_level( 0 );
			return;
		}

		ob_end_clean();
	}

	tbt_shop_page_buffer_level( 0 );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tbt_shop_page_render().
}

/**
 * Our page as a string, '' on any error.
 *
 * @return string
 */
function tbt_shop_page_html() {
	ob_start();

	try {
		tbt_shop_page_render();
		return (string) ob_get_clean();
	} catch ( \Throwable $e ) {
		ob_end_clean();
		tbt_access_log( 'shop page failed: ' . $e->getMessage() );
		return '';
	}
}

/**
 * Print the shop page: header with facts, category pills, course cards,
 * "Jak to działa", "Masz pytanie?".
 *
 * @return void
 */
function tbt_shop_page_render() {
	$products = wc_get_products(
		array(
			'status'     => 'publish',
			'limit'      => -1,
			'visibility' => 'catalog',
			'orderby'    => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
		)
	);

	$cards = array();

	foreach ( $products as $p ) {
		if ( $p instanceof WC_Product ) { // Owned ones too: the shop blocks buying them again.
			$cards[] = tbt_shop_page_card( $p );
		}
	}

	// Header facts.
	$n       = count( $cards );
	$lessons = array_filter( wp_list_pluck( $cards, 'lessons' ) );
	$codes   = array();
	$prices  = array();

	foreach ( $cards as $k ) {
		$codes    = array_merge( $codes, $k['codes'] );
		$prices[] = $k['price_raw'];
	}

	$codes = array_unique( $codes );
	sort( $codes );

	$fact_courses = ( $lessons && count( array_unique( $lessons ) ) === 1 && count( $lessons ) === $n ) ? $n . ' × ' . reset( $lessons ) . ' lekcji' : $n . ' ' . ( 1 === $n ? 'kurs' : ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 10 || $n % 100 >= 20 ) ? 'kursy' : 'kursów' ) );
	$fact_level   = $codes ? ( count( $codes ) > 1 ? reset( $codes ) . '–' . end( $codes ) : reset( $codes ) ) : '';
	$fact_price   = $prices ? ( count( array_unique( $prices ) ) > 1 ? 'od ' . tbt_shop_page_price( min( $prices ) ) : tbt_shop_page_price( $prices[0] ) . ' za kurs' ) : '';

	?>
<div id="main-content" class="tbs">
<div class="tbs-wrap">

<nav class="tbs-crumbs" aria-label="Okruszki"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Strona główna</a> <span aria-hidden="true">/</span> <span style="color:#14233B">Sklep</span></nav>

<header class="tbs-head">
<div class="tbs-head__main">
<p class="tbs-eyebrow">Sklep The Blue Tree</p>
<h1>Gotowe kursy do Twoich zajęć</h1>
<span class="tbs-line" aria-hidden="true"></span>
<p class="tbs-lead">Każdy kurs to <strong>10 lekcji angielskiego</strong> dla starszej młodzieży i dorosłych: ilustracja na start, nagranie, dialog i pytania do dyskusji. <strong class="tbs-hot">Płacisz raz</strong> i wracasz do lekcji z kolejnymi grupami.</p>
</div>
<?php if ( $n ) : ?>
<dl class="tbs-facts">
<div class="tbs-fact" style="--acc:#C8553D;--accd:#B4472E;--d:.5s"><dt>Kursy</dt><dd><?php echo esc_html( $fact_courses ); ?></dd></div>
	<?php if ( $fact_level ) : ?><div class="tbs-fact" style="--acc:#66866C;--accd:#49694F;--d:.65s"><dt>Poziom</dt><dd><?php echo esc_html( $fact_level ); ?></dd></div><?php endif; ?>
<div class="tbs-fact" style="--acc:#B17A38;--accd:#80541F;--d:.8s"><dt>Cena</dt><dd><?php echo esc_html( $fact_price ); ?></dd></div>
<div class="tbs-fact" style="--acc:#0859C6;--accd:#0859C6;--d:.95s"><dt>Dostęp</dt><dd>bez limitu czasu</dd></div>
</dl>
<?php endif; ?>
</header>

<div class="tbs-cats" id="kursy">
<span class="tbs-cat">Kursy · <?php echo (int) $n; ?></span>
<span class="tbs-cat tbs-cat--soon" aria-disabled="true">Gry językowe · wkrótce</span>
<span class="tbs-cat tbs-cat--soon" aria-disabled="true">Książki · wkrótce</span>
</div>

<?php if ( ! $n ) : ?>
<p class="tbs-empty">Kursy są w przygotowaniu. Napisz na <a href="mailto:hi@thebluetree.pl">hi@thebluetree.pl</a>, a dam znać, gdy będą gotowe.</p>
<?php else : ?>
<div class="tbs-grid">
		<?php
		foreach ( $cards as $i => $k ) :
			$eyebrow = 'KURS' . ( $k['lessons'] ? ' · ' . $k['lessons'] . ' LEKCJI' : '' ) . ( $k['level'] ? ' · ' . $k['level'] : '' );
			$style   = sprintf( '--acc:%s;--accd:%s;--accs:%s;--d:%ss', $k['acc'][0], $k['acc'][1], $k['acc'][2], number_format( 0.2 + 0.15 * min( $i, 6 ), 2, '.', '' ) );
			?>
<article class="tbs-card" style="<?php echo esc_attr( $style ); ?>">
<a class="tbs-card__img" href="<?php echo esc_url( $k['url'] ); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( $k['img'] ) : ?><img src="<?php echo esc_url( $k['img'] ); ?>" alt="<?php echo esc_attr( $k['alt'] ); ?>" loading="lazy" decoding="async"><?php endif; ?>
</a>
<div class="tbs-card__body">
<p class="tbs-card__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
<h2><a href="<?php echo esc_url( $k['url'] ); ?>"><?php echo esc_html( $k['name'] ); ?></a></h2>
			<?php if ( $k['text'] ) : ?><p class="tbs-card__text"><?php echo esc_html( $k['text'] ); ?></p><?php endif; ?>
			<?php if ( $k['chips'] ) : ?><p class="tbs-chips"><?php foreach ( $k['chips'] as $c ) : ?><span class="tbs-chip"><?php echo esc_html( $c ); ?></span><?php endforeach; ?></p><?php endif; ?>
<div class="tbs-card__foot">
			<?php if ( $k['owned'] ) : ?>
<p class="tbs-owned">✓ Masz ten kurs</p>
<span class="tbs-btns"><a class="tbs-btn tbs-btn--solid" href="<?php echo esc_url( $k['open'] ); ?>">Otwórz kurs</a></span>
			<?php else : ?>
<p class="tbs-price"><b><?php echo esc_html( $k['price'] ); ?></b><span>raz, bez abonamentu</span></p>
<span class="tbs-btns"><a class="tbs-btn tbs-btn--ghost" href="<?php echo esc_url( $k['url'] ); ?>" aria-label="<?php echo esc_attr( 'Zobacz kurs ' . $k['name'] ); ?>">Zobacz</a><?php if ( $k['purchasable'] ) : ?><a class="tbs-btn tbs-btn--solid" href="<?php echo esc_url( $k['buy'] ); ?>" rel="nofollow" aria-label="<?php echo esc_attr( 'Dodaj do koszyka: ' . $k['name'] ); ?>">Do koszyka</a><?php endif; ?></span>
			<?php endif; ?>
</div>
</div>
</article>
		<?php endforeach; ?>
</div>
<?php endif; ?>

<section class="tbs-how" aria-labelledby="tbs-how">
<p class="tbs-eyebrow">Jak to działa</p>
<h2 id="tbs-how">Od zakupu do pierwszej lekcji</h2>
<ol class="tbs-steps">
<li class="tbs-step"><span class="tbs-step__no" style="color:#B4472E">01</span><h3>Wybierz kurs</h3><p>Na stronie kursu zobaczysz program wszystkich 10 lekcji, poziom i to, co ćwiczą kursanci.</p></li>
<li class="tbs-step"><span class="tbs-step__no" style="color:#49694F">02</span><h3>Zapłać raz</h3><p>Płatność jest jednorazowa, bez abonamentu. Po zaksięgowaniu wpłaty kurs pojawia się na Twoim koncie.</p></li>
<li class="tbs-step"><span class="tbs-step__no" style="color:#80541F">03</span><h3>Prowadź zajęcia</h3><p>Otwórz lekcję na ekranie w klasie lub online i wracaj do niej z kolejnymi grupami, bez limitu czasu.</p></li>
</ol>
</section>

<section class="tbs-q" aria-labelledby="tbs-q">
<div style="flex:1 1 320px">
<h2 id="tbs-q">Masz pytanie?</h2>
<p class="tbs-q__lead">Chętnie pomogę w wyborze kursu.</p>
</div>
<p class="tbs-q__contact">Napisz: <a href="mailto:hi@thebluetree.pl">hi@thebluetree.pl</a><br>Zadzwoń: <a href="tel:+48693151938">+48 693 151 938</a> <span>(dni robocze, 9:00–17:00)</span></p>
</section>

</div>
</div>
	<?php
}
