<?php
/**
 * Top menu by viewer and place (TBT Access 0.8.0, S3).
 *
 * Moved from Code Snippet 25 "TBT – menu główne wg zalogowania i sklepu".
 * Only the theme location primary-menu (menu TOP_MAIN).
 *
 * Guest: Kursy (the "Courses" item, renamed), Sklep and LOGOWANIE.
 * Signed in: Learn English, General Interest, Personal Development,
 *   Courses (only the courses they hold; editors and admins see all; the
 *   whole item goes when none is left), Teacher Tools / Student tools (TBT
 *   Hub sorts those by role), Log Out.
 * Shop, product, cart, checkout: nobody sees Learn English / General
 *   Interest / Personal Development.
 *
 * Groups are recognised by URL (/learn-english/, /general_interest/,
 * /personal_development/); courses by their parent item "Courses" (URL #)
 * and page slug = product slug. "Sklep" has the CSS class tbt-guest-only.
 *
 * Switch-over (spec decision 3): off while snippet 25 is active (its
 * tbt_menu_ma_kurs() exists, checked at hook time).
 *
 * @package TBT_Access
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this is a shop, product, cart or checkout page.
 *
 * @return bool
 */
function tbt_menu_in_shop() {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}

	return is_woocommerce() || is_cart() || is_checkout();
}

/**
 * Whether the signed-in user holds the course a menu item leads to (course
 * page slug = product slug). The slug → product lookup is cached per request.
 *
 * @param string $url Menu item URL.
 * @return bool
 */
function tbt_menu_holds_course( $url ) {
	static $products = array();

	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );

	if ( '' === $path ) {
		return false;
	}

	$slug = basename( $path );

	if ( ! array_key_exists( $slug, $products ) ) {
		$post              = get_page_by_path( $slug, OBJECT, 'product' );
		$products[ $slug ]  = $post ? wc_get_product( $post->ID ) : null;
	}

	$product = $products[ $slug ];

	if ( ! $product ) {
		return false;
	}

	$grant = tbt_access_product_grant( $product );

	return $grant && tbt_access_has_grant( get_current_user_id(), $grant['key'] );
}

add_filter( 'wp_nav_menu_objects', 'tbt_menu_filter', 20, 2 );

/**
 * Filter the primary-menu items. Fails open: on any error the menu is left
 * as it was.
 *
 * @param array    $items Menu item objects.
 * @param stdClass $args  wp_nav_menu() arguments.
 * @return array
 */
function tbt_menu_filter( $items, $args ) {
	if ( function_exists( 'tbt_menu_ma_kurs' ) || ! is_array( $items ) ) {
		return $items; // Snippet 25 still active: it does the work.
	}

	if ( empty( $args->theme_location ) || 'primary-menu' !== $args->theme_location ) {
		return $items;
	}

	try {
		$signed_in = is_user_logged_in();
		$editor    = current_user_can( 'edit_others_posts' );
		$in_shop   = tbt_menu_in_shop();
		$groups    = '#/(learn-english|general_interest|personal_development)/?$#';

		// Top level: groups and Courses.
		$remove  = array();
		$courses = array();

		foreach ( $items as $item ) {
			if ( (int) $item->menu_item_parent ) {
				continue;
			}

			$path = untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) ) . '/';

			if ( preg_match( $groups, $path ) && ( ! $signed_in || $in_shop ) ) {
				$remove[] = (int) $item->ID;
			}

			if ( 'courses' === strtolower( trim( wp_strip_all_tags( $item->title ) ) ) ) {
				$courses[] = (int) $item->ID;

				if ( ! $signed_in ) {
					$item->title = 'Kursy'; // Guests: Polish, like Sklep and LOGOWANIE.
				}
			}

			if ( in_array( 'tbt-guest-only', (array) $item->classes, true ) && $signed_in ) {
				$remove[] = (int) $item->ID;
			}
		}

		// Courses for signed-in users: only the courses they hold.
		if ( $signed_in && ! $editor && $courses ) {
			foreach ( $courses as $course_id ) {
				$kept = 0;

				foreach ( $items as $item ) {
					if ( (int) $item->menu_item_parent !== $course_id ) {
						continue;
					}

					if ( tbt_menu_holds_course( $item->url ) ) {
						++$kept;
					} else {
						$remove[] = (int) $item->ID;
					}
				}

				if ( ! $kept ) {
					$remove[] = $course_id;
				}
			}
		}

		if ( ! $remove ) {
			return $items;
		}

		do { // Children of removed items go too.
			$added = false;

			foreach ( $items as $item ) {
				if ( in_array( (int) $item->menu_item_parent, $remove, true ) && ! in_array( (int) $item->ID, $remove, true ) ) {
					$remove[] = (int) $item->ID;
					$added    = true;
				}
			}
		} while ( $added );

		return array_values(
			array_filter(
				$items,
				function ( $item ) use ( $remove ) {
					return ! in_array( (int) $item->ID, $remove, true );
				}
			)
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'menu filter failed: ' . $e->getMessage() );
		return $items;
	}
}
