# TBT Access 0.8.0 (/shop/ page, top menu, checkout coupon): Phase 0 report

Read-only. Nothing on the site was changed, and there is no plugin code in this branch yet. The spec says to stop and report.

Sources:
- this repository (`main` = 0.7.9, live);
- WooCommerce **11.3.1** source (tag `11.3.1` on GitHub): `client/legacy/js/frontend/checkout.js`, `includes/class-wc-ajax.php`, `includes/class-wc-frontend-scripts.php`, `includes/wc-cart-functions.php`, `includes/wc-template-hooks.php`, `templates/checkout/form-checkout.php`;
- Code Snippets source (GitHub, branch `core`, version 4.1.1): `src/php/Plugin.php`, `src/php/Integration/Evaluate_Functions.php`;
- the live site through the WordPress.com connector (read-only): menu locations, menu TOP_MAIN items, a summary of `/shop/`. The connector returns only a summary of a page, not its HTML.

**No hard stop on 0.1.** Snippet detection works where the plugin draws the page and the menu. It does **not** work in wp-admin, so the admin notice needs another check (see 0.1).

**Blocked: 0.0.** The export of snippets 22, 23 and 25 isn't in this session. S1 (port of snippet 23 line for line, CSS verbatim) and S3 (port of snippet 25) can't start without it, and neither can the seed texts (decision 4). Two ways to get it to me: the export `.json` (Phase 0.0), **or** run block **[0.0]** of `specs/TBT-Access-0.8.0-PHASE0.sql` and send me the `code` column. S4 and S5 don't need the export.

---

## 0.0 Export: missing

Not received. When it comes I'll confirm the names and scopes against the spec table and quote the three `tekst` values back.

SQL block **[0.0]** also confirms that the function names in decision 3 are the real ones: `tbt_sklep_render` (23) and `tbt_menu_ma_kurs` (25). If a snippet declares them only inside a hook callback or in an `if ( ! function_exists() )` block, the check still works once that code has run, but I'll check it in the code.

## 0.1 Load order

**Code Snippets 4.x** (`Evaluate_Functions::__construct()`): `add_action( 'plugins_loaded', [ $this, 'evaluate_early' ], 1 )`. That runs the DB snippets with the scopes `[ 'global', 'single-use', is_admin() ? 'admin' : 'front-end' ]` (`evaluate_db_snippets()`, line 235), and the same for flat-file snippets.

So on any request where `is_admin()` is false (pages, `wc-ajax`, REST), snippets 23 and 25 are defined by `plugins_loaded` 1. That's long before:
- `template_redirect` 20 (shop page),
- `wp_nav_menu_objects` 20 (menu),
- `wp_enqueue_scripts`, `body_class`.

**→ `function_exists()` at hook time is reliable on the front end.** The checks must not run when the plugin file loads, because plugins load before `plugins_loaded`. That is how the spec already describes them.

**Exception: wp-admin, including `admin-ajax.php`.** `is_admin()` is true there, so **front-end snippets are not loaded** and `function_exists( 'tbt_sklep_render' )` is always false. The **admin notice (decision 3) cannot use `function_exists()`**. Proposal:
- In admin, read Code Snippets' own record: `\Code_Snippets\get_snippet( 23 )` (guarded with `function_exists`), with `->active` and `->name`. If that API is missing, query `{$wpdb->prefix}snippets` for `id IN (23,25) AND active = 1`. Fail open: on any error, no notice.
- To make it independent of the IDs, I'd also match by name (`TBT – nowy sklep (/shop/)`, `TBT – menu główne wg zalogowania i sklepu`).

Nothing in the front-end switch-over needs to move. **Mariusz: OK to detect the notice this way?**

Safe mode (`?snippets-safe-mode=1`) turns all snippets off, so the plugin takes over on that request. That's harmless and actually a handy preview.

## 0.2 Shop archive

What the repository shows:
- `tbt_shop_screen()` (`includes/shop.php:399`) knows only `thanks`, `checkout`, `cart`, `product`, and returns `''` on `is_shop()`. So the shop frame, `tbt-shop.css`, the gettext table and the `tbt-shop` body classes don't apply on `/shop/` today. Nothing else in the plugin calls `is_shop()` or hooks `woocommerce_before_main_content` / `woocommerce_after_main_content` / `woocommerce_sidebar` outside the product screen (`tbt_shop_setup_hooks()` touches `woocommerce_before_main_content` only when the screen is `product`). **No conflict** with the buffer approach.
- The body class `tbt-sklep` (snippet) doesn't collide with `tbt-shop` (plugin). The `/shop/` CSS keeps its `.tbs` prefix.
- **Fonts:** `tbt_shop_enqueue()` (`shop.php:1002`) enqueues `tbt-shop-fonts` only on our four screens. The shop page will enqueue the same handle with the same URL, so a page never asks for the fonts twice.
- **`tbt_shop_courses_url()`** (`shop.php:894`) returns the `product_cat` "Kursy" archive and is used only for the "Kursy" breadcrumb on the product page (`shop.php:1392`). Since `/shop/` is now the course list, I'd point it at `wc_get_page_permalink( 'shop' )` and fall back to the category. **Not changed. Mariusz, yes or no?**

What I can't check from here: that the Divi 4 + disabled Theme Builder "Shop" template still prints `woocommerce_before_main_content` / `woocommerce_after_main_content` (the connector only gives a summary). The live `/shop/` page (summary, signed out) has H1 "Gotowe kursy do Twoich zajęć", three H2 cards in the order Better Conversations at Work → Everyday Psychology → New Year, New Habits, "Od zakupu do pierwszej lekcji" with three H3 steps, and "Masz pytanie?". So the snippet's approach works today, and the port uses the same hooks. Acceptance test 3 covers it after the switch.

## 0.3 Menu

Confirmed through the connector:
- Theme location **`primary-menu`** ("Menu podstawowe") → menu **460 TOP_MAIN**.
- TOP_MAIN items (top level): Learn English (`/learn-english/`), General Interest (`/general_interest/`), Personal Development (`/personal_development/`), **Courses** (`#`, children: New Year, New Habits → `/new-year-new-habits/`; Everyday Psychology → `/everyday-psychology/`; Better Conversations → `/better-conversations-at-work/`), **Teacher Tools** (`#`, class `tbt-role-teacher`, 15 children), **Student tools** (`#`, class `tbt-role-student`, 7 children), **Sklep** (`/shop/`, class `tbt-guest-only`).

**Correction to the spec's assumption:** Teacher Tools / Student tools are **real items in TOP_MAIN**, not added after `wp_nav_menu_objects`. So the menu filter sees them. That's fine as long as the port removes only what snippet 25 removes (the three groups, `tbt-guest-only`, Courses children). TBT Hub presumably hides them by role through its own `wp_nav_menu_objects` (or `wp_get_nav_menu_items`) filter. Priority order only matters if one filter re-adds items, which neither should. SQL block **[0.3]** lists snippets that touch menus, and I'll check snippet 25's code for any reference to `tbt-role-*`.

The child theme's Log Out item (`add_loginlogout_register_menu()`, `wp_nav_menu_items` 100) is a filter on the **HTML string** after `wp_nav_menu_objects`, so the port can't touch it. I can't see the child theme's file from here. The name and priority come from the spec.

## 0.4 Checkout coupon

From WooCommerce 11.3.1 `checkout.js` (`wc_checkout_coupons`, lines 1203–1420):
- **Apply:** `POST wc_checkout_params.wc_ajax_url.replace('%%endpoint%%','apply_coupon')` with `security: wc_checkout_params.apply_coupon_nonce`, `coupon_code`, **and `billing_email`** (the value of `input[name="billing_email"]`). `WC_AJAX::apply_coupon()` (`class-wc-ajax.php:292`) sets the customer's billing email from it if it is valid, then `add_discount()`, then `wc_print_notices()`. **Response = HTML notices** (`dataType: 'html'`). An empty code gives the generic "Please enter a coupon code." error (translated in `tbt_shop_strings()` as "Wpisz kod rabatowy.").
  → **I'll send `billing_email` too**, as the stock form does, so coupons limited to an email address work. This adds to the spec, it doesn't change it.
- **Errors:** WooCommerce detects them by `woocommerce-error` or `is-error` in the response. On error it fires `errored_coupon_in_checkout`. Either way it then fires `applied_coupon_in_checkout` and `update_checkout` with `{ update_shipping_method: false }`. The port does the same.
- **Nonces:** `apply_coupon_nonce` and `remove_coupon_nonce` are in `wc_checkout_params` (`class-wc-frontend-scripts.php:725–726`).
- **Remove:** a delegated click on `.woocommerce-remove-coupon` (`data-coupon`) → `POST remove_coupon` with `remove_coupon_nonce`. It blocks `.parents('.woocommerce-checkout-review-order')`, puts the notice before `form.woocommerce-checkout`, fires `removed_coupon_in_checkout` and `update_checkout`. The link comes from `wc_cart_totals_coupon_html()` ("[Remove]" → "[Usuń]" in our table).
- **Our `review-order.php`** prints each coupon row with `wc_cart_totals_coupon_html( $coupon )`, so the link and its `data-coupon` are there. It sits inside `#order_review.woocommerce-checkout-review-order`, because we don't override `form-checkout.php`. `remove_coupon` is in `tbt_shop_ajax_actions()`, so its notice is Polish. **→ Removal should work as it is.** I can't click it live from here; acceptance test 9 (last step) checks it.
- **Hook position:** `form-checkout.php` prints `<div id="order_review" class="woocommerce-checkout-review-order">` around `do_action( 'woocommerce_checkout_order_review' )`. In `tbt-shop.css`, `form.checkout > #order_review` **is** the "Twoje zamówienie" card. Our hooks on it: heading 5, table 10 (core), **coupon 12**, payment heading 15, payment 20 (core). **→ Priority 12 is inside the card, under the table, above "Płatność".**
- **Re-render:** `update_order_review` returns fragments only for `.woocommerce-checkout-review-order-table`, `.woocommerce-checkout-payment` and our `.tbt-shop-payment-heading`. The box at 12 is outside all three, so it survives `update_checkout` (stays open, keeps its text).
- **Enter:** the input sits inside `form.checkout`, so Enter would submit the order. The keydown handler must `preventDefault()` (as the spec says). The input has class `input-text`, so `validate_field` runs on it. Without a `.form-row` parent that does nothing. Our `id` is `tbt-checkout-coupon`, not `#coupon_code`, so `wc_checkout_coupons`' own `#coupon_code` handlers ignore it.
- **CSS:** the cart rule `.tbt-shop-coupon__row #coupon_code` (`tbt-shop.css:1096`) is keyed to the cart's id. The checkout needs the same rule for `#tbt-checkout-coupon`.
- **Box closing:** `remove_coupon` and `apply_coupon` both remove every `.woocommerce-error, .woocommerce-message, .is-error, .is-success` on the page, which includes our message box's contents. That's harmless: after a remove the old message should go anyway.

## 0.5 Product fields

- `tbt_access_product_fields()` (`includes/grants.php:544`) is hooked to `woocommerce_product_options_general_product_data` and prints `<div class="options_group show_if_virtual tbt-access-product">` with a bold "TBT Access" line, then "Grants" (`woocommerce_wp_select`) and "Duration".
- `tbt_access_save_product_fields()` (`grants.php:608`) is on `woocommerce_admin_process_product_object`. It stores through `$product->update_meta_data()` and reports problems with the transient `tbt_access_product_notice_{user}`, shown by `tbt_access_product_notice()` (`grants.php:652`) as `notice-error`.

Two points for S2:
1. **The group is `show_if_virtual`**, so it is hidden for non-virtual products. The spec wants the card fields for **all** products. → I'll print the card fields in **their own** `options_group` (no `show_if_virtual`) directly below, with a "TBT Access · shop card" line. It looks the same, but it's two boxes instead of one. If you'd rather have one box, I'd have to drop `show_if_virtual` from the Grants group, which changes what non-virtual products show. I don't recommend that.
2. **The save function returns early** when Grants is "— none —" (and on any problem). So the card fields get their **own** save callback on the same action, otherwise they'd never save on a product with no grant. It uses the same notice transient (one message per save, appended).

Inputs: `woocommerce_wp_textarea_input` for the text; for colours, `woocommerce_wp_text_input` with `placeholder="#0859C6"`, `pattern`, and a small swatch `<span>` updated by a few lines of inline JS. `type="color"` can't be empty, and "empty = fallback" is the rule, so a text input it is.

**Seed:** `tbt_access_courses_upgrade()` (`includes/courses.php:421`) runs on `init` 1 on every request and on activation. I'll add `tbt_access_seed_shop_cards()` there, guarded by the option `tbt_access_shop_cards_seeded`. It needs WooCommerce (`wc_get_product`), which is loaded by `init` 1. If WooCommerce is missing it does nothing and doesn't set the option.

---

## What I need from Mariusz

1. **The snippet export** (or the `code` column of SQL block [0.0]). Without it S1, S3 and the seed texts can't start.
2. **Admin notice detection** via Code Snippets' record (0.1): OK?
3. **`tbt_shop_courses_url()` → `/shop/`** (0.2): yes or no?
4. Card fields in **a second box** under TBT Access (0.5): OK?
5. Optional: results of SQL blocks [0.3] (other menu snippets).

Once I have 1, I'll do S1–S6 in one PR as the spec says. S4 and S5 are clear and don't depend on the export. Say if you want them done first.
