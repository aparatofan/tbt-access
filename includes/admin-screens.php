<?php
/**
 * TBT Access's own admin menu (0.9.0).
 *
 *   A1  Menu "TBT Access": By person, By course, Courses & settings; shared
 *       header and tabs; old Users → TBT Access courses bookmarks redirect.
 *   A2  Person search (wp_ajax_tbt_access_user_search): every WordPress user,
 *       TBT Register's matching rules, Polish letters folded in the query.
 *   A3  By person: one card with every key the person holds or could hold.
 *   A4  By course: everyone with a grant for one key, expired included.
 *   A5  One write endpoint (wp_ajax_tbt_access_admin_grant) with Undo.
 *
 * Every write goes through tbt_access_set() with source { type: admin, by }.
 * Additive data only: user meta tbt_access_recent (on the admin) and one
 * transient per undo. Admin text in English.
 *
 * @package TBT_Access
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * A1 — Menu, URLs, header, assets
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'tbt_access_admin_menu' );

/**
 * Page hook suffixes of the three screens, filled by the menu.
 *
 * @param array|null $set Hooks to store.
 * @return array<string,string> tab => hook suffix
 */
function tbt_access_admin_hooks( $set = null ) {
	static $hooks = array();

	if ( is_array( $set ) ) {
		$hooks = $set;
	}

	return $hooks;
}

/**
 * Register the top-level menu (position 3.2: after TBT at 3 and TBT
 * Register at 3.1) and its three items.
 *
 * @return void
 */
function tbt_access_admin_menu() {
	$hooks = array();

	$hooks['person'] = add_menu_page(
		__( 'TBT Access', 'tbt-access' ),
		__( 'TBT Access', 'tbt-access' ),
		'manage_options',
		'tbt-access',
		'tbt_access_person_screen',
		'dashicons-unlock',
		3.2
	);

	// Same slug as the parent: renames the first item.
	add_submenu_page( 'tbt-access', __( 'By person', 'tbt-access' ), __( 'By person', 'tbt-access' ), 'manage_options', 'tbt-access', 'tbt_access_person_screen' );

	$hooks['course'] = add_submenu_page( 'tbt-access', __( 'By course', 'tbt-access' ), __( 'By course', 'tbt-access' ), 'manage_options', 'tbt-access-course', 'tbt_access_course_holders_screen' );

	$hooks['courses'] = add_submenu_page( 'tbt-access', __( 'Courses & settings', 'tbt-access' ), __( 'Courses & settings', 'tbt-access' ), 'manage_options', 'tbt-access-courses', 'tbt_access_courses_screen' );

	tbt_access_admin_hooks( array_filter( $hooks ) );
}

/**
 * URL of a person's card.
 *
 * @param int $user_id User ID (0 = the page without a card).
 * @return string
 */
function tbt_access_person_url( $user_id = 0 ) {
	$args = array( 'page' => 'tbt-access' );

	if ( (int) $user_id > 0 ) {
		$args['user'] = (int) $user_id;
	}

	return add_query_arg( $args, admin_url( 'admin.php' ) );
}

/**
 * URL of "By course" for one key.
 *
 * @param string $key Grant key ('' = default).
 * @return string
 */
function tbt_access_course_holders_url( $key = '' ) {
	$args = array( 'page' => 'tbt-access-course' );

	if ( '' !== (string) $key ) {
		$args['key'] = (string) $key;
	}

	return add_query_arg( $args, admin_url( 'admin.php' ) );
}

add_action( 'admin_init', 'tbt_access_admin_old_url_redirect' );
add_action( 'admin_page_access_denied', 'tbt_access_admin_old_url_redirect' );

/**
 * Old bookmarks: users.php?page=tbt-access-courses&… → admin.php?page=tbt-access-courses&…
 *
 * @return void
 */
function tbt_access_admin_old_url_redirect() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- redirect only.
	if ( 'users.php' !== ( $GLOBALS['pagenow'] ?? '' ) || ! isset( $_GET['page'] ) || 'tbt-access-courses' !== $_GET['page'] ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- every arg is carried over as it is.
	$args = map_deep( wp_unslash( $_GET ), 'rawurlencode' );

	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Shared header: title, one-line description, the three tabs.
 *
 * @param string $current person|course|courses.
 * @return void
 */
function tbt_access_admin_header( $current ) {
	$tabs = array(
		'person'  => array( __( 'By person', 'tbt-access' ), tbt_access_person_url() ),
		'course'  => array( __( 'By course', 'tbt-access' ), tbt_access_course_holders_url() ),
		'courses' => array( __( 'Courses & settings', 'tbt-access' ), tbt_access_courses_screen_url() ),
	);
	?>
	<h1><?php esc_html_e( 'TBT Access', 'tbt-access' ); ?></h1>
	<p class="tbt-access-adm-lead"><?php esc_html_e( 'Who can open what: platform pass, the whole library and courses.', 'tbt-access' ); ?></p>
	<hr class="wp-header-end">
	<nav class="nav-tab-wrapper tbt-access-adm-tabs" aria-label="<?php esc_attr_e( 'TBT Access', 'tbt-access' ); ?>">
		<?php foreach ( $tabs as $tab => $info ) : ?>
			<a href="<?php echo esc_url( $info[1] ); ?>" class="nav-tab<?php echo $tab === $current ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $info[0] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php
}

add_action( 'admin_enqueue_scripts', 'tbt_access_admin_assets' );

/**
 * CSS and JS, on the three TBT Access screens only.
 *
 * @param string $hook_suffix Current screen's hook suffix.
 * @return void
 */
function tbt_access_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, tbt_access_admin_hooks(), true ) ) {
		return;
	}

	wp_enqueue_style( 'tbt-access-admin', TBT_ACCESS_URL . 'assets/tbt-access-admin.css', array(), tbt_access_asset_version( 'assets/tbt-access-admin.css' ) );
	wp_enqueue_script( 'tbt-access-admin', TBT_ACCESS_URL . 'assets/tbt-access-admin.js', array(), tbt_access_asset_version( 'assets/tbt-access-admin.js' ), true );

	wp_localize_script(
		'tbt-access-admin',
		'tbtAccessAdmin',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'tbt_access_admin' ),
			'personUrl'    => tbt_access_person_url(),
			'today'        => wp_date( 'Y-m-d' ),
			'defaultUntil' => tbt_access_admin_default_until(),
			'texts'        => array(
				'noMatch'      => __( 'No user matches “%s”', 'tbt-access' ),
				'searching'    => __( 'Searching…', 'tbt-access' ),
				'undo'         => __( 'Undo', 'tbt-access' ),
				'failed'       => __( 'Couldn\'t save. Nothing was changed.', 'tbt-access' ),
				'pickDate'     => __( 'Pick today or a later date.', 'tbt-access' ),
				'lifetime'     => __( 'Lifetime', 'tbt-access' ),
				'untilIncl'    => __( 'Until (inclusive)', 'tbt-access' ),
				'save'         => __( 'Save', 'tbt-access' ),
				'cancel'       => __( 'Cancel', 'tbt-access' ),
				'paidTitle'    => __( 'Remove a paid course?', 'tbt-access' ),
				/* translators: 1: person, 2: course, 3: order number, 4: order total. */
				'paidBody'     => __( '%1$s bought %2$s (order #%3$s, %4$s). Removing access does not refund the order. If the money should go back, refund the order in WooCommerce instead — access ends by itself.', 'tbt-access' ),
				'removeAccess' => __( 'Remove access', 'tbt-access' ),
				'recent'       => __( 'Recently changed:', 'tbt-access' ),
				'noFilter'     => __( 'Nobody matches the filter.', 'tbt-access' ),
			),
		)
	);
}

/* -------------------------------------------------------------------------
 * Shared helpers: dates, chips, grouping, paid info
 * ---------------------------------------------------------------------- */

/**
 * Admin date "4 Mar 2027" (site timezone).
 *
 * @param int $timestamp UTC timestamp.
 * @return string
 */
function tbt_access_admin_date( $timestamp ) {
	return (string) wp_date( 'j M Y', (int) $timestamp );
}

/**
 * Default end date for new dated grants: today + 12 months (Y-m-d).
 *
 * @return string
 */
function tbt_access_admin_default_until() {
	return (string) wp_date( 'Y-m-d', tbt_access_shift( time(), 12, 'months' ) );
}

/**
 * State of a grant: on (lifetime), until, exp, off.
 *
 * @param array|null $grant Normalised grant or null.
 * @return string
 */
function tbt_access_admin_state( $grant ) {
	if ( ! is_array( $grant ) ) {
		return 'off';
	}

	if ( null === $grant['until'] ) {
		return 'on';
	}

	return (int) $grant['until'] > time() ? 'until' : 'exp';
}

/**
 * Status chip: Lifetime / Until {date} / Expired {date} / No access.
 *
 * @param array|null $grant Normalised grant or null.
 * @return string HTML.
 */
function tbt_access_admin_chip( $grant ) {
	$state = tbt_access_admin_state( $grant );

	switch ( $state ) {
		case 'on':
			$text = __( 'Lifetime', 'tbt-access' );
			break;
		case 'until':
			/* translators: %s: date. */
			$text = sprintf( __( 'Until %s', 'tbt-access' ), tbt_access_admin_date( $grant['until'] ) );
			break;
		case 'exp':
			/* translators: %s: date. */
			$text = sprintf( __( 'Expired %s', 'tbt-access' ), tbt_access_admin_date( $grant['until'] ) );
			break;
		default:
			$text = __( 'No access', 'tbt-access' );
	}

	return '<span class="tbt-access-adm-st is-' . esc_attr( $state ) . '">' . esc_html( $text ) . '</span>';
}

/**
 * Group labels, in display order.
 *
 * @return array<string,string>
 */
function tbt_access_admin_group_labels() {
	return array(
		'platform' => __( 'Platform', 'tbt-access' ),
		'library'  => __( 'Library', 'tbt-access' ),
		'sale'     => __( 'Courses on sale', 'tbt-access' ),
		'hand'     => __( 'Courses given by hand', 'tbt-access' ),
		'old'      => __( 'Older courses (not on sale)', 'tbt-access' ),
		'other'    => __( 'Other', 'tbt-access' ),
	);
}

/**
 * Name, group and kind line of a key. Cached per request.
 *
 * Group: platform; library; exclusive course = hand (wins over a product,
 * as in tbt_access_offer_for()); course with a product = sale; other
 * course = old; undefined = other.
 *
 * @param string $key Grant key.
 * @return array{name:string,group:string,kind:string}
 */
function tbt_access_admin_key_info( $key ) {
	static $cache = array();

	$key = (string) $key;

	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$keys = tbt_access_grant_keys();

	if ( 'platform' === $key ) {
		$info = array(
			'name'  => __( 'Platform pass', 'tbt-access' ),
			'group' => 'platform',
			'kind'  => __( 'Notes + Teacher Tools for teachers', 'tbt-access' ),
		);
	} elseif ( ! isset( $keys[ $key ] ) || ! tbt_access_course( $key ) ) {
		$info = array(
			/* translators: %s: grant key. */
			'name'  => isset( $keys[ $key ] ) ? (string) $keys[ $key ] : sprintf( __( '%s (no longer defined)', 'tbt-access' ), $key ),
			'group' => 'other',
			'kind'  => __( 'No longer defined', 'tbt-access' ),
		);
	} else {
		$course = tbt_access_course( $key );
		$info   = array(
			'name'  => $course['name'],
			'group' => 'old',
			'kind'  => __( 'Not on sale', 'tbt-access' ),
		);

		if ( 'library' === $key ) {
			$info['group'] = 'library';
			$info['kind']  = __( 'Learning English, General Interest, Personal Development', 'tbt-access' );
		} elseif ( $course['exclusive'] ) {
			$info['group'] = 'hand';
			$info['kind']  = __( 'Exclusive · given by hand', 'tbt-access' );
		} else {
			$product_id = tbt_access_course_product( $key );

			if ( $product_id ) {
				$info['group'] = 'sale';
				$price         = tbt_access_admin_product_price( $product_id );
				$info['kind']  = '' !== $price
					/* translators: %s: price. */
					? sprintf( __( 'On sale · %s', 'tbt-access' ), $price )
					: __( 'On sale', 'tbt-access' );
			}
		}
	}

	$cache[ $key ] = $info;

	return $info;
}

/**
 * Plain-text price of a product ("49 zł"), '' if unknown.
 *
 * @param int $product_id Product ID.
 * @return string
 */
function tbt_access_admin_product_price( $product_id ) {
	try {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}

		$product = wc_get_product( (int) $product_id );

		if ( ! $product || '' === (string) $product->get_price() ) {
			return '';
		}

		$price    = (float) $product->get_price();
		$decimals = floor( $price ) === $price ? 0 : wc_get_price_decimals();

		return tbt_access_admin_plain_money( wc_price( $price, array( 'decimals' => $decimals ) ) );
	} catch ( \Throwable $e ) {
		return '';
	}
}

/**
 * wc_price() HTML → plain text.
 *
 * @param string $html Price HTML.
 * @return string
 */
function tbt_access_admin_plain_money( $html ) {
	return trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) ) );
}

/**
 * Keys grouped for display: every defined key, plus (with a user) the keys
 * that user holds that are no longer defined. Registry order in a group.
 *
 * @param int $user_id User whose undefined keys to add (0 = none).
 * @return array<string,string[]> group => keys
 */
function tbt_access_admin_grouped_keys( $user_id = 0 ) {
	$groups = array_fill_keys( array_keys( tbt_access_admin_group_labels() ), array() );
	$keys   = $user_id ? tbt_access_profile_keys( (int) $user_id ) : tbt_access_grant_keys();

	foreach ( array_keys( $keys ) as $key ) {
		$info                       = tbt_access_admin_key_info( (string) $key );
		$groups[ $info['group'] ][] = (string) $key;
	}

	return array_filter( $groups );
}

/**
 * Paid info for decision 5: the newest order on the grant whose status is
 * not refunded, while the grant is active. Null otherwise.
 *
 * @param array|null $grant Normalised grant.
 * @return array{number:string,total:string}|null
 */
function tbt_access_admin_paid( $grant ) {
	if ( ! is_array( $grant ) || empty( $grant['orders'] ) || ! in_array( tbt_access_admin_state( $grant ), array( 'on', 'until' ), true ) || ! function_exists( 'wc_get_order' ) ) {
		return null;
	}

	try {
		foreach ( array_reverse( $grant['orders'] ) as $order_id ) {
			$order = wc_get_order( (int) $order_id );

			if ( $order instanceof WC_Order && 'refunded' !== $order->get_status() ) {
				return array(
					'number' => (string) $order->get_order_number(),
					'total'  => tbt_access_admin_plain_money( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
				);
			}
		}
	} catch ( \Throwable $e ) {
		tbt_access_log( 'paid check failed: ' . $e->getMessage() );
	}

	return null;
}

/**
 * data-* attributes every editable row carries.
 *
 * @param WP_User    $user  Person.
 * @param string     $key   Grant key.
 * @param array|null $grant Normalised grant or null.
 * @return string Attribute HTML.
 */
function tbt_access_admin_row_attrs( WP_User $user, $key, $grant ) {
	$info  = tbt_access_admin_key_info( $key );
	$until = is_array( $grant ) && is_int( $grant['until'] ) ? tbt_access_iso_date( $grant['until'] ) : '';
	$attrs = array(
		'data-user'   => (int) $user->ID,
		'data-key'    => $key,
		'data-person' => $user->display_name,
		'data-label'  => $info['name'],
		'data-until'  => $until,
		'data-state'  => tbt_access_admin_state( $grant ),
		'data-dated'  => ( 'platform' === $key || '' !== $until ) ? '1' : '0',
	);

	$paid = tbt_access_admin_paid( $grant );

	if ( $paid ) {
		$attrs['data-paid-order'] = $paid['number'];
		$attrs['data-paid-total'] = $paid['total'];
	}

	$html = '';

	foreach ( $attrs as $name => $value ) {
		$html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
	}

	return $html;
}

/**
 * Link to the WooCommerce orders list filtered by one customer.
 *
 * @param int $user_id Customer.
 * @return string '' without WooCommerce.
 */
function tbt_access_admin_orders_url( $user_id ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return '';
	}

	$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

	return $hpos
		? add_query_arg( array( 'page' => 'wc-orders', '_customer_user' => (int) $user_id ), admin_url( 'admin.php' ) )
		: add_query_arg( array( 'post_type' => 'shop_order', '_customer_user' => (int) $user_id ), admin_url( 'edit.php' ) );
}

/* -------------------------------------------------------------------------
 * A3 — By person
 * ---------------------------------------------------------------------- */

/**
 * The admin's "Recently changed" people (newest first, still existing).
 *
 * @return array<int,array{id:int,name:string}>
 */
function tbt_access_admin_recent() {
	$ids = get_user_meta( get_current_user_id(), 'tbt_access_recent', true );
	$out = array();

	foreach ( is_array( $ids ) ? $ids : array() as $id ) {
		$user = get_userdata( (int) $id );

		if ( $user ) {
			$out[] = array(
				'id'   => (int) $user->ID,
				'name' => $user->display_name,
			);
		}
	}

	return $out;
}

/**
 * Put a person at the front of the admin's "Recently changed" (max 5).
 *
 * @param int $user_id Person changed.
 * @return void
 */
function tbt_access_admin_touch_recent( $user_id ) {
	$admin = get_current_user_id();
	$ids   = get_user_meta( $admin, 'tbt_access_recent', true );
	$ids   = is_array( $ids ) ? array_map( 'intval', $ids ) : array();

	array_unshift( $ids, (int) $user_id );
	update_user_meta( $admin, 'tbt_access_recent', array_slice( array_values( array_unique( $ids ) ), 0, 5 ) );
}

/**
 * The By person screen.
 *
 * @return void
 */
function tbt_access_person_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view.
	$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
	$user    = $user_id ? get_userdata( $user_id ) : false;
	$recent  = tbt_access_admin_recent();
	?>
	<div class="wrap tbt-access-adm">
		<?php tbt_access_admin_header( 'person' ); ?>
		<div class="tbt-access-adm-search" data-search="person">
			<label class="screen-reader-text" for="tbt-access-adm-ps"><?php esc_html_e( 'Find a person', 'tbt-access' ); ?></label>
			<input id="tbt-access-adm-ps" type="search" class="tbt-access-adm-search-input" placeholder="<?php esc_attr_e( 'Type a name, e-mail or username…', 'tbt-access' ); ?>" autocomplete="off">
		</div>
		<div class="tbt-access-adm-recent" id="tbt-access-adm-recent"<?php echo $recent ? '' : ' hidden'; ?>>
			<?php esc_html_e( 'Recently changed:', 'tbt-access' ); ?>
			<?php foreach ( $recent as $item ) : ?>
				<a class="tbt-access-adm-chipb" href="<?php echo esc_url( tbt_access_person_url( $item['id'] ) ); ?>" data-user="<?php echo (int) $item['id']; ?>"><?php echo esc_html( $item['name'] ); ?></a>
			<?php endforeach; ?>
		</div>
		<div id="tbt-access-adm-card">
			<?php
			echo $user ? tbt_access_person_card_html( $user ) : tbt_access_person_empty_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
			?>
		</div>
	</div>
	<?php
}

/**
 * Empty state (no person picked).
 *
 * @return string HTML.
 */
function tbt_access_person_empty_html() {
	return '<div class="tbt-access-adm-card"><div class="tbt-access-adm-empty">' . esc_html__( 'Start typing a name above, or pick someone you changed recently.', 'tbt-access' ) . '</div></div>';
}

/**
 * Number of active grants of a user.
 *
 * @param int $user_id User ID.
 * @return int
 */
function tbt_access_admin_active_count( $user_id ) {
	$n = 0;

	foreach ( tbt_access_get_grants( (int) $user_id ) as $grant ) {
		if ( in_array( tbt_access_admin_state( $grant ), array( 'on', 'until' ), true ) ) {
			++$n;
		}
	}

	return $n;
}

/**
 * The person card.
 *
 * @param WP_User $user Person.
 * @return string HTML.
 */
function tbt_access_person_card_html( WP_User $user ) {
	$user_id = (int) $user->ID;
	$labels  = tbt_access_admin_group_labels();
	$orders  = tbt_access_admin_orders_url( $user_id );
	$edit    = get_edit_user_link( $user_id );
	$active  = tbt_access_admin_active_count( $user_id );

	ob_start();
	?>
	<div class="tbt-access-adm-card" data-user="<?php echo (int) $user_id; ?>">
		<div class="tbt-access-adm-ph">
			<h2><?php echo esc_html( $user->display_name ); ?></h2>
			<span class="tbt-access-adm-meta">
				<?php
				echo esc_html( $user->user_email . ' · ' . $user->user_login . ' · ' );
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'registered %s', 'tbt-access' ), tbt_access_admin_date( strtotime( $user->user_registered . ' UTC' ) ) ) );
				echo ' · ';
				/* translators: %s: number of active grants. */
				printf( esc_html__( '%s active', 'tbt-access' ), '<span class="tbt-access-adm-active">' . (int) $active . '</span>' );
				?>
			</span>
			<span class="tbt-access-adm-links">
				<?php if ( $edit ) : ?>
					<a href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit user ↗', 'tbt-access' ); ?></a>
				<?php endif; ?>
				<?php if ( $orders ) : ?>
					<a href="<?php echo esc_url( $orders ); ?>"><?php esc_html_e( 'Orders ↗', 'tbt-access' ); ?></a>
				<?php endif; ?>
			</span>
		</div>
		<?php foreach ( tbt_access_admin_grouped_keys( $user_id ) as $group => $keys ) : ?>
			<div class="tbt-access-adm-grp">
				<h3><?php echo esc_html( $labels[ $group ] ); ?></h3>
				<?php
				foreach ( $keys as $key ) {
					echo tbt_access_person_row_html( $user, $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
				}
				?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * One key row on the person card.
 *
 * @param WP_User $user Person.
 * @param string  $key  Grant key.
 * @return string HTML.
 */
function tbt_access_person_row_html( WP_User $user, $key ) {
	$key    = (string) $key;
	$grants = tbt_access_get_grants( (int) $user->ID );
	$grant  = $grants[ $key ] ?? null;
	$state  = tbt_access_admin_state( $grant );
	$info   = tbt_access_admin_key_info( $key );
	$active = in_array( $state, array( 'on', 'until' ), true );
	$btn    = static function ( $op, $text, $class = 'button' ) {
		return '<button type="button" class="' . esc_attr( $class ) . '" data-op="' . esc_attr( $op ) . '">' . esc_html( $text ) . '</button>';
	};

	$acts = '';

	if ( 'platform' === $key ) {
		if ( 'on' !== $state ) {
			$acts .= $btn( 'extend-1', __( '+1 month', 'tbt-access' ) ) . $btn( 'extend-12', __( '+12 months', 'tbt-access' ) );
		}
		$acts .= $btn( 'panel', __( 'Set…', 'tbt-access' ) );
		if ( $grant ) {
			$acts .= $btn( 'remove', __( 'Remove', 'tbt-access' ), 'button-link button-link-delete' );
		}
	} elseif ( 'other' === $info['group'] ) {
		if ( $grant ) {
			$acts .= $btn( 'remove', __( 'Remove', 'tbt-access' ), 'button-link button-link-delete' );
		}
	} elseif ( $active ) {
		$acts .= $btn( 'panel', __( 'Change…', 'tbt-access' ) ) . $btn( 'remove', __( 'Remove', 'tbt-access' ), 'button-link button-link-delete' );
	} else {
		$acts .= $btn( 'lifetime', __( 'Give · lifetime', 'tbt-access' ), 'button button-primary' ) . $btn( 'panel', __( 'Until a date…', 'tbt-access' ) );
	}

	$source = $grant ? tbt_access_grant_source_html( $grant ) : '';

	ob_start();
	?>
	<div class="tbt-access-adm-row"<?php echo tbt_access_admin_row_attrs( $user, $key, $grant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>>
		<div class="tbt-access-adm-nm"><?php echo esc_html( $info['name'] ); ?><small><?php echo esc_html( $info['kind'] ); ?></small></div>
		<div>
			<?php echo tbt_access_admin_chip( $grant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( '' !== $source ) : ?>
				<span class="tbt-access-adm-src"><?php echo wp_kses_post( $source ); ?></span>
			<?php endif; ?>
		</div>
		<div class="tbt-access-adm-acts"><?php echo $acts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. ?></div>
		<?php if ( 'platform' === $key ) : ?>
			<?php echo tbt_access_admin_platform_extra( $user, $grant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. ?>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Platform row extras: help text and "Send reminder now (test)".
 *
 * @param WP_User    $user  Person.
 * @param array|null $grant Platform grant.
 * @return string HTML.
 */
function tbt_access_admin_platform_extra( WP_User $user, $grant ) {
	$user_id  = (int) $user->ID;
	$test_url = wp_nonce_url(
		add_query_arg(
			array(
				'action'  => 'tbt_access_test_reminder',
				'user_id' => $user_id,
			),
			admin_url( 'admin-post.php' )
		),
		'tbt_access_test_reminder_' . $user_id
	);
	$timed = is_array( $grant ) && is_int( $grant['until'] );

	ob_start();
	?>
	<div class="tbt-access-adm-extra">
		<p class="description"><?php esc_html_e( 'Only adds capabilities. Roles and capabilities set by hand are never taken away. To end access now, use Remove.', 'tbt-access' ); ?></p>
		<p>
			<?php if ( $timed ) : ?>
				<a class="button button-small" href="<?php echo esc_url( $test_url ); ?>"><?php esc_html_e( 'Send reminder now (test)', 'tbt-access' ); ?></a>
			<?php else : ?>
				<button type="button" class="button button-small" disabled><?php esc_html_e( 'Send reminder now (test)', 'tbt-access' ); ?></button>
			<?php endif; ?>
			<span class="description"><?php esc_html_e( 'Sends the "7 days before" email to this user now. It is not recorded, so the scheduled reminder still goes out.', 'tbt-access' ); ?></span>
		</p>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* -------------------------------------------------------------------------
 * A4 — By course
 * ---------------------------------------------------------------------- */

/**
 * The key "By course" shows: ?key= if known, else the first course with a
 * product, else platform.
 *
 * @return string
 */
function tbt_access_course_holders_key() {
	$keys = tbt_access_grant_keys();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view.
	$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

	if ( '' !== $key && isset( $keys[ $key ] ) ) {
		return $key;
	}

	$groups = tbt_access_admin_grouped_keys();

	return ! empty( $groups['sale'] ) ? $groups['sale'][0] : 'platform';
}

/**
 * The By course screen.
 *
 * @return void
 */
function tbt_access_course_holders_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$key     = tbt_access_course_holders_key();
	$info    = tbt_access_admin_key_info( $key );
	$labels  = tbt_access_admin_group_labels();
	$holders = tbt_access_grant_holders();
	$grants  = tbt_access_key_grants( $key );
	$users   = $grants ? get_users(
		array(
			'include' => array_keys( $grants ),
			'fields'  => 'all',
			'orderby' => 'display_name',
		)
	) : array();
	$dated   = 'platform' === $key || 'hand' === $info['group'];
	?>
	<div class="wrap tbt-access-adm">
		<?php tbt_access_admin_header( 'course' ); ?>
		<div class="tbt-access-adm-cgrid">
			<ul class="tbt-access-adm-clist" aria-label="<?php esc_attr_e( 'Courses', 'tbt-access' ); ?>">
				<?php foreach ( tbt_access_admin_grouped_keys() as $group => $keys ) : ?>
					<li class="tbt-access-adm-clabel"><?php echo esc_html( $labels[ $group ] ); ?></li>
					<?php foreach ( $keys as $k ) : ?>
						<li>
							<a href="<?php echo esc_url( tbt_access_course_holders_url( $k ) ); ?>"<?php echo $k === $key ? ' aria-current="page"' : ''; ?>>
								<span><?php echo esc_html( tbt_access_admin_key_info( $k )['name'] ); ?></span>
								<span class="tbt-access-adm-n" data-count-key="<?php echo esc_attr( $k ); ?>"><?php echo (int) count( $holders[ $k ] ?? array() ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</ul>
			<div class="tbt-access-adm-card tbt-access-adm-holders" data-key="<?php echo esc_attr( $key ); ?>">
				<div class="tbt-access-adm-ph">
					<h2><?php echo esc_html( $info['name'] ); ?></h2>
					<span class="tbt-access-adm-meta">
						<?php
						echo esc_html( $info['kind'] ) . ' · ';
						/* translators: %s: number of people. */
						printf( esc_html__( '%s with a grant', 'tbt-access' ), '<span class="tbt-access-adm-total">' . (int) count( $users ) . '</span>' );
						?>
					</span>
				</div>
				<div class="tbt-access-adm-addrow">
					<div class="tbt-access-adm-search" data-search="add" data-exclude-key="<?php echo esc_attr( $key ); ?>">
						<label class="screen-reader-text" for="tbt-access-adm-cs"><?php esc_html_e( 'Add a person', 'tbt-access' ); ?></label>
						<input id="tbt-access-adm-cs" type="search" class="tbt-access-adm-search-input" placeholder="<?php esc_attr_e( 'Add a person: type a name or e-mail…', 'tbt-access' ); ?>" autocomplete="off">
					</div>
					<select id="tbt-access-adm-add-len" aria-label="<?php esc_attr_e( 'Access length', 'tbt-access' ); ?>">
						<option value="lifetime"<?php selected( ! $dated ); ?>><?php esc_html_e( 'Lifetime', 'tbt-access' ); ?></option>
						<option value="until"<?php selected( $dated ); ?>><?php esc_html_e( 'Until…', 'tbt-access' ); ?></option>
					</select>
					<input type="date" id="tbt-access-adm-add-date" aria-label="<?php esc_attr_e( 'Until (inclusive)', 'tbt-access' ); ?>" value="<?php echo esc_attr( tbt_access_admin_default_until() ); ?>" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
				</div>
				<div class="tbt-access-adm-addrow tbt-access-adm-filterrow">
					<label class="screen-reader-text" for="tbt-access-adm-filter"><?php esc_html_e( 'Filter this list', 'tbt-access' ); ?></label>
					<input id="tbt-access-adm-filter" type="search" placeholder="<?php esc_attr_e( 'Filter this list', 'tbt-access' ); ?>">
				</div>
				<table class="widefat striped tbt-access-adm-table"<?php echo $users ? '' : ' hidden'; ?>>
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'tbt-access' ); ?></th>
							<th><?php esc_html_e( 'E-mail', 'tbt-access' ); ?></th>
							<th><?php esc_html_e( 'Access', 'tbt-access' ); ?></th>
							<th><?php esc_html_e( 'From', 'tbt-access' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'tbt-access' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $users as $user ) {
							echo tbt_access_holder_row_html( $user, $key, $grants[ (int) $user->ID ] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
						}
						?>
						<tr class="tbt-access-adm-nofilter" hidden><td colspan="5"><?php esc_html_e( 'Nobody matches the filter.', 'tbt-access' ); ?></td></tr>
					</tbody>
				</table>
				<div class="tbt-access-adm-empty tbt-access-adm-noholders"<?php echo $users ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody has this yet. Add someone with the search above.', 'tbt-access' ); ?></div>
			</div>
		</div>
	</div>
	<?php
}

/**
 * One row of the By course table ('' when the person has no grant).
 *
 * @param WP_User    $user  Person.
 * @param string     $key   Grant key.
 * @param array|null $grant Normalised grant.
 * @return string HTML.
 */
function tbt_access_holder_row_html( WP_User $user, $key, $grant ) {
	if ( ! is_array( $grant ) ) {
		return '';
	}

	ob_start();
	?>
	<tr class="tbt-access-adm-hrow"<?php echo tbt_access_admin_row_attrs( $user, (string) $key, $grant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?> data-filter="<?php echo esc_attr( $user->display_name . ' ' . $user->user_email ); ?>">
		<td><a href="<?php echo esc_url( tbt_access_person_url( (int) $user->ID ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a></td>
		<td><?php echo esc_html( $user->user_email ); ?></td>
		<td><?php echo tbt_access_admin_chip( $grant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
		<td><span class="tbt-access-adm-src"><?php echo wp_kses_post( tbt_access_grant_source_html( $grant ) ); ?></span></td>
		<td><button type="button" class="button-link button-link-delete" data-op="remove"><?php esc_html_e( 'Remove', 'tbt-access' ); ?></button></td>
	</tr>
	<?php
	return (string) ob_get_clean();
}

/* -------------------------------------------------------------------------
 * AJAX guard
 * ---------------------------------------------------------------------- */

/**
 * manage_options + nonce, else a JSON error.
 *
 * @return void
 */
function tbt_access_admin_ajax_guard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json(
			array(
				'ok'      => false,
				'message' => __( 'Sorry, you are not allowed to do that.', 'tbt-access' ),
			),
			403
		);
	}

	if ( ! check_ajax_referer( 'tbt_access_admin', 'nonce', false ) ) {
		wp_send_json(
			array(
				'ok'      => false,
				'message' => __( 'The page has expired. Reload it and try again.', 'tbt-access' ),
			),
			403
		);
	}

	nocache_headers();
}

/* -------------------------------------------------------------------------
 * A2 — Person search
 * ---------------------------------------------------------------------- */

/**
 * Fold text the way TBT Register's foldText() does: lower-case, ł → l,
 * accents removed. "Łukasz" → "lukasz".
 *
 * @param string $text Text.
 * @return string
 */
function tbt_access_fold( $text ) {
	$text = mb_strtolower( (string) $text, 'UTF-8' );
	$text = strtr(
		$text,
		array(
			'ą' => 'a',
			'ć' => 'c',
			'ę' => 'e',
			'ł' => 'l',
			'ń' => 'n',
			'ó' => 'o',
			'ś' => 's',
			'ź' => 'z',
			'ż' => 'z',
		)
	);

	return remove_accents( $text );
}

/**
 * SQL that folds a column's Polish letters (lower-case first), so a folded
 * word can be LIKE-matched against it whatever the column's collation.
 *
 * @param string $column Column expression (trusted).
 * @return string
 */
function tbt_access_fold_sql( $column ) {
	$sql = 'LOWER(' . $column . ')';

	foreach ( array( 'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z' ) as $from => $to ) {
		$sql = "REPLACE({$sql},'{$from}','{$to}')";
	}

	return $sql;
}

/**
 * Find users. TBT Register's rules: every typed word must appear in one of
 * the fields; people with a name word starting with the first typed word
 * come first. Fields: display name, first name, last name, e-mail, login.
 *
 * @param string $term        Typed text.
 * @param string $exclude_key Leave out people with an active grant for this key.
 * @param int    $limit       Max results.
 * @return array<int,array{id:int,name:string,email:string,login:string}>
 */
function tbt_access_user_search( $term, $exclude_key = '', $limit = 8 ) {
	global $wpdb;

	$words = array_slice( array_values( array_filter( preg_split( '/\s+/u', tbt_access_fold( trim( (string) $term ) ) ) ) ), 0, 5 );

	if ( ! $words || mb_strlen( implode( '', $words ), 'UTF-8' ) < 2 ) {
		return array();
	}

	$f_name  = tbt_access_fold_sql( 'u.display_name' );
	$f_first = tbt_access_fold_sql( 'fn.meta_value' );
	$f_last  = tbt_access_fold_sql( 'ln.meta_value' );
	$f_mail  = tbt_access_fold_sql( 'u.user_email' );
	$f_login = tbt_access_fold_sql( 'u.user_login' );

	$where  = array();
	$params = array();

	foreach ( $words as $word ) {
		$like     = '%' . $wpdb->esc_like( $word ) . '%';
		$where[]  = "({$f_name} LIKE %s OR {$f_first} LIKE %s OR {$f_last} LIKE %s OR {$f_mail} LIKE %s OR {$f_login} LIKE %s)";
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
	}

	// Prefix rank (Register): a name word starts with the first typed word.
	$first    = $wpdb->esc_like( $words[0] );
	$rank     = "CASE WHEN {$f_name} LIKE %s OR {$f_name} LIKE %s OR {$f_first} LIKE %s OR {$f_last} LIKE %s THEN 0 ELSE 1 END";
	$params[] = $first . '%';
	$params[] = '% ' . $first . '%';
	$params[] = $first . '%';
	$params[] = $first . '%';

	$sql = "SELECT u.ID, u.display_name, u.user_email, u.user_login
		FROM {$wpdb->users} u
		LEFT JOIN {$wpdb->usermeta} fn ON fn.user_id = u.ID AND fn.meta_key = 'first_name'
		LEFT JOIN {$wpdb->usermeta} ln ON ln.user_id = u.ID AND ln.meta_key = 'last_name'
		WHERE " . implode( ' AND ', $where ) . "
		ORDER BY {$rank}, u.display_name ASC
		LIMIT 50";

	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	$out  = array();

	foreach ( (array) $rows as $row ) {
		if ( '' !== $exclude_key && tbt_access_has_grant( (int) $row->ID, $exclude_key ) ) {
			continue;
		}

		$out[] = array(
			'id'    => (int) $row->ID,
			'name'  => '' !== (string) $row->display_name ? (string) $row->display_name : (string) $row->user_login,
			'email' => (string) $row->user_email,
			'login' => (string) $row->user_login,
		);

		if ( count( $out ) >= $limit ) {
			break;
		}
	}

	return $out;
}

add_action( 'wp_ajax_tbt_access_user_search', 'tbt_access_ajax_user_search' );

/**
 * AJAX: [{ id, name, email, login }].
 *
 * @return void
 */
function tbt_access_ajax_user_search() {
	tbt_access_admin_ajax_guard();

	$term    = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
	$exclude = isset( $_POST['exclude_key'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_key'] ) ) : '';

	try {
		$users = tbt_access_user_search( $term, $exclude );
	} catch ( \Throwable $e ) {
		tbt_access_log( 'user search failed: ' . $e->getMessage() );
		$users = array();
	}

	wp_send_json(
		array(
			'ok'    => true,
			'users' => $users,
		)
	);
}

add_action( 'wp_ajax_tbt_access_person_card', 'tbt_access_ajax_person_card' );

/**
 * AJAX: the person card HTML.
 *
 * @return void
 */
function tbt_access_ajax_person_card() {
	tbt_access_admin_ajax_guard();

	$user = get_userdata( isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0 );

	wp_send_json(
		array(
			'ok'   => true,
			'user' => $user ? (int) $user->ID : 0,
			'html' => $user ? tbt_access_person_card_html( $user ) : tbt_access_person_empty_html(),
		)
	);
}

/* -------------------------------------------------------------------------
 * A5 — Write endpoint
 * ---------------------------------------------------------------------- */

/**
 * Transient name of an undo.
 *
 * @param int    $user_id Person.
 * @param string $key     Grant key.
 * @return string
 */
function tbt_access_admin_undo_name( $user_id, $key ) {
	$key = strlen( $key ) > 60 ? md5( $key ) : $key;

	return 'tbt_access_undo_' . get_current_user_id() . '_' . (int) $user_id . '_' . $key;
}

add_action( 'wp_ajax_tbt_access_admin_grant', 'tbt_access_ajax_admin_grant' );

/**
 * AJAX: change one grant. op = lifetime | until (+date) | extend (+months,
 * platform) | remove | undo. view = person | course decides which row HTML
 * comes back.
 *
 * @return void
 */
function tbt_access_ajax_admin_grant() {
	tbt_access_admin_ajax_guard();

	$fail = static function ( $message, $status = 200 ) {
		wp_send_json(
			array(
				'ok'      => false,
				'message' => $message,
			),
			$status
		);
	};

	$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
	$key     = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$op      = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	$view    = isset( $_POST['view'] ) && 'course' === $_POST['view'] ? 'course' : 'person';
	$user    = $user_id ? get_userdata( $user_id ) : false;

	if ( ! $user || ! current_user_can( 'edit_user', $user_id ) ) {
		$fail( __( 'Sorry, you are not allowed to change this user.', 'tbt-access' ), 403 );
	}

	$known   = isset( tbt_access_grant_keys()[ $key ] );
	$grants  = tbt_access_get_grants( $user_id );
	$held    = isset( $grants[ $key ] );
	$undo_tk = tbt_access_admin_undo_name( $user_id, $key );

	if ( '' === $key || ! in_array( $op, array( 'lifetime', 'until', 'extend', 'remove', 'undo' ), true ) ) {
		$fail( __( 'Couldn\'t save. Nothing was changed.', 'tbt-access' ), 400 );
	}

	// Undefined keys: only removal (and undoing it).
	if ( ! $known && ! ( ( 'remove' === $op && $held ) || 'undo' === $op ) ) {
		$fail( __( 'Couldn\'t save. Nothing was changed.', 'tbt-access' ), 400 );
	}

	$info   = tbt_access_admin_key_info( $key );
	$source = array(
		'type' => 'admin',
		'by'   => get_current_user_id(),
	);

	try {
		$before = $grants[ $key ] ?? null;

		if ( 'undo' === $op ) {
			$stored = get_transient( $undo_tk );

			if ( false === $stored ) {
				$fail( __( 'Undo has expired. Nothing was changed.', 'tbt-access' ) );
			}

			$current = tbt_access_get_grants( $user_id );

			if ( is_array( $stored ) ) {
				$current[ $key ] = $stored;
			} else {
				unset( $current[ $key ] );
			}

			tbt_access_save_grants( $user_id, $current );
			delete_transient( $undo_tk );
			$expect = is_array( $stored ) ? array( 'until' => $stored['until'] ) : false;
			$label  = __( 'change undone', 'tbt-access' );
		} else {
			if ( 'lifetime' === $op ) {
				$until = null;
				$label = __( 'lifetime', 'tbt-access' );
			} elseif ( 'until' === $op ) {
				$date = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';

				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || false === tbt_access_end_of_day( $date ) ) {
					$fail( __( 'Pick a date.', 'tbt-access' ) );
				}

				if ( $date < wp_date( 'Y-m-d' ) ) {
					$fail( __( 'Pick today or a later date.', 'tbt-access' ) );
				}

				$until = tbt_access_end_of_day( $date );
				/* translators: %s: date. */
				$label = sprintf( __( 'until %s', 'tbt-access' ), tbt_access_admin_date( $until ) );
			} elseif ( 'extend' === $op ) {
				$months = isset( $_POST['months'] ) ? absint( $_POST['months'] ) : 0;

				if ( 'platform' !== $key || ! in_array( $months, array( 1, 12 ), true ) ) {
					$fail( __( 'Couldn\'t save. Nothing was changed.', 'tbt-access' ), 400 );
				}

				if ( is_array( $before ) && null === $before['until'] ) {
					$fail( __( 'The platform pass is already lifetime.', 'tbt-access' ) );
				}

				// Same arithmetic as tbt_access_extend(): from the current end
				// while it is still active, else from now; end of that day.
				$base  = is_array( $before ) ? max( time(), (int) $before['until'] ) : time();
				$until = tbt_access_end_of_day( (string) wp_date( 'Y-m-d', tbt_access_shift( $base, $months, 'months' ) ) );
				/* translators: %s: date. */
				$label = sprintf( __( 'until %s', 'tbt-access' ), tbt_access_admin_date( $until ) );
			} else {
				$until = false;
				$label = __( 'access removed', 'tbt-access' );
			}

			set_transient( $undo_tk, is_array( $before ) ? $before : 'none', 10 * MINUTE_IN_SECONDS );

			if ( false === $until ) {
				tbt_access_set( $user_id, $key, false );
			} else {
				tbt_access_set( $user_id, $key, $until, $source );
			}

			$expect = false === $until ? false : array( 'until' => $until );
		}

		// Re-read to confirm: tbt_access_set() logs and swallows its errors.
		tbt_access_get_grants( $user_id, true );
		$after = tbt_access_get_grants( $user_id );
		$ok    = false === $expect ? ! isset( $after[ $key ] ) : ( isset( $after[ $key ] ) && $after[ $key ]['until'] === $expect['until'] );

		if ( ! $ok ) {
			if ( 'undo' !== $op ) {
				delete_transient( $undo_tk );
			}
			tbt_access_log( sprintf( 'admin grant %s on user %d, key "%s" did not stick.', $op, $user_id, $key ) );
			$fail( __( 'Couldn\'t save. Nothing was changed.', 'tbt-access' ) );
		}

		tbt_access_admin_touch_recent( $user_id );

		$active = 0;
		foreach ( tbt_access_key_grants( $key ) as $grant ) {
			if ( in_array( tbt_access_admin_state( $grant ), array( 'on', 'until' ), true ) ) {
				++$active;
			}
		}

		$row = 'course' === $view
			? tbt_access_holder_row_html( $user, $key, $after[ $key ] ?? null )
			: tbt_access_person_row_html( $user, $key );

		wp_send_json(
			array(
				'ok'       => true,
				'row_html' => $row,
				'toast'    => $user->display_name . ' · ' . $info['name'] . ': ' . $label,
				'undo'     => 'undo' !== $op,
				'counts'   => $active,
				'total'    => count( tbt_access_key_grants( $key ) ),
				'active'   => tbt_access_admin_active_count( $user_id ),
				'recent'   => tbt_access_admin_recent(),
			)
		);
	} catch ( \Throwable $e ) {
		tbt_access_log( 'admin grant failed: ' . $e->getMessage() );
		$fail( __( 'Couldn\'t save. Nothing was changed.', 'tbt-access' ) );
	}
}
