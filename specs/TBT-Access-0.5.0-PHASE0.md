# TBT Access 0.5.0: Phase 0 checks

The spec says: read-only inventory first, **no code until Mariusz and Claude have read the report**. This file is that kit and the proposed implementation routes. SQL for 0.1–0.3 and 0.5–0.7 is in `specs/TBT-Access-0.5.0-PHASE0.sql`; 0.4 and two short wp-admin checks are below. Nothing here changes the site.

---

## 1. Run the SQL

phpMyAdmin → `serwer135893_bluetree` → **SQL** tab. Run one block at a time; each starts with `-- [0.x]`. Before running 0.1d, 0.2, 0.3 and 0.5a, click **+ Options → Full texts → Go** above the results, or phpMyAdmin cuts the long texts. Send back each block's result as a paste or CSV export.

All blocks are SELECTs. I ran the whole kit on MariaDB 10.11 against a mock WordPress schema, in both normal and `ONLY_FULL_GROUP_BY` mode.

| Block | Spec item | What it answers |
|---|---|---|
| 0.1a | 0.1 | The Theme Builder posts (live / draft) |
| 0.1b | 0.1 | Every live Theme Builder template: conditions (use on / exclude from), header/body/footer layout IDs and on/off, flags for 5191, 5192, all pages, product, WooCommerce conditions |
| 0.1c | 0.1 | Every header/body/footer layout: size and which modules it uses (post title, post content, Woo modules, code, DiviMenus) |
| 0.1d | 0.1 | Full content of the body layout(s) that can apply to 5191/5192, i.e. module order, uppercase title setting, module classes |
| 0.2 | 0.2 | 5191, 5192, 371168: title, content, Divi builder on/off, Divi sidebar setting, page template, page custom CSS, excerpt length |
| 0.3 | 0.3 | Active Code Snippets: name, scope, priority, full code, plus flags for each checkout/template/order/gettext hook they touch (`0.3-tables` only if 0.3 errors) |
| 0.5a | 0.5 | Customizer "Additional CSS" (per theme) and whether it styles notices or `entry-title` |
| 0.5b | 0.5 | Divi colours from `et_divi`: **accent colour** (Divi uses it for WooCommerce notice bars), link, header, buttons, shop sidebar, Divi custom CSS |
| 0.5c | 0.5 | Pages, products and Theme Builder layouts whose own Divi custom CSS mentions notices or `entry-title` |
| 0.6a | 0.6 | Every published product and variation: type, prices, virtual/downloadable, sold individually, tax status, grant key + duration, image IDs, Divi builder/sidebar, short/long description length, categories, tags |
| 0.6b | 0.6 | Product categories (to find the "Kursy" archive for the back link and the breadcrumb) |
| 0.7a | 0.7 | Selling/shipping locations, default location, guest checkout, account creation and generated username/password, coupons, redirect-to-basket, AJAX add-to-cart, **Customizer checkout fields** (company / address 2 / phone: optional/required/hidden), privacy and terms texts, page IDs, endpoints, taxes, currency, HPOS, gateway order |
| 0.7b | 0.7 | Payment gateways' enabled flag and title only (cut before any credential fields) |
| 0.7c | context | Active plugins: anything else that hooks into the cart or checkout |

---

## 2. Paste from wp-admin

### 0.4 Child theme `functions.php`

1. **Appearance → Theme File Editor**.
2. Top right, **Select theme to edit: thebluetree** → **Select**.
3. In the file list on the right, click **Theme Functions (functions.php)**.
4. Click in the code, **Ctrl+A**, **Ctrl+C**, and paste the whole file here.
5. **Do not click "Update File".** If the file holds any key, password or token (`define( '…KEY'`, `api_key`, `secret`), replace the value with `XXX` before pasting.
6. Also paste the list of files the right-hand panel shows under **woocommerce/** (names only), so I can confirm which overrides are left.

I'll report every WooCommerce hook in it and any CSS it enqueues for shop pages. The four legacy login callbacks that 0.4.x already unhooks are known.

### 0.5 extra (recommended, 1 minute): what colours the notice

SQL finds the *candidates*. The browser shows which rule actually wins:

1. Open `/basket/` with a product in the basket (the orange "added" notice shows), in Chrome.
2. Right-click the orange bar → **Inspect**.
3. In the **Styles** panel on the right, find the rule with the orange `background` (or `background-color`). Paste the selector and the file name/line shown at its right (e.g. `style.css:412`, `(index):88`, `et-divi-customizer-global.min.css`).
4. Do the same for the uppercase title ("HERE'S WHAT YOU PUT IN THE CART"): the rule with `text-transform: uppercase`.

### 0.7 extra: WooCommerce → Status

**WooCommerce → Status → System status** → scroll to the **Templates** section and paste it (it lists every template override and flags outdated ones against 11.3.1).

---

## 3. Facts from the plugin's own code that shape 0.5.0

- **Existing template filter.** `includes/account-screens.php` already hooks `woocommerce_locate_template` (priority 20) for the four signed-out account templates. `shop.php` adds its own filter for its own templates and doesn't touch that one.
- **T3b checkout note.** `tbt_access_checkout_account_note()` (`includes/grants.php`) prints *"Kurs jest przypisany do konta, dlatego przy tym zamówieniu założymy je dla Ciebie. Masz już konto? Zaloguj się."* above the account fields. It shows for **every** signed-out checkout with a course or pass, which is every checkout today. Together with the new blue guest notice (T4), a signed-out buyer would see **two** "log in" invitations saying the same thing. → **Decision needed (D1), below.**
- **Login link with return.** `tbt_access_account_url()` plus the `redirect_to` handling from 0.4.x already send a signed-in buyer back to a safe same-site URL. A guest-notice link `…/my-account/?redirect_to=/checkout/` therefore works without new code, and lands on the TBT-styled login form from 0.4.x.
- **Course lesson count (T2 facts).** Courses come from `tbt_access_courses()` (categories + pages + posts). The count of published posts per course can use the same helper the admin list uses (`tbt_access_category_post_count()`), plus the course's own posts.
- **Grant keys.** `platform` = pass, `library` / `course-*` = course (T2 kicker rule). 0.6a will show which products carry which key.

---

## 4. Proposed implementation route per screen

Rule from the spec: smallest route that gives the prototype, and never touch Theme Builder layouts. These are my proposals *before* the results; I'll revise them if 0.1–0.7 contradict an assumption (each assumption is named).

### Shared frame (T1): one wrapper for cart, checkout, thank-you and pay page

All four are printed by the `[woocommerce_cart]` / `[woocommerce_checkout]` shortcodes inside the page content. I'd use the **`do_shortcode_tag` filter** (the plugin already uses it in `tbt-access.php`) to wrap that output as `<div class="tbt-shop-frame">` + breadcrumbs + header bar + the shortcode's own HTML. Why:

- one place for every state: full cart, empty cart, checkout, order received and order pay all come through these two shortcodes;
- the bar sits inside the page body, so the Theme Builder header (DiviMenus) and the footer with payment logos are untouched;
- the WooCommerce markup inside (form, nonces, AJAX fragments) is not changed by the wrapper.

The Theme Builder `entry-title` is hidden with CSS scoped to `body.tbt-shop` (route **c**); 0.1d tells me the exact module class to target. *Assumes 0.2 shows the shortcodes, not cart/checkout blocks, and 0.1c shows a post-content module.*

The product page has no shortcode. There the frame is printed on `woocommerce_before_main_content`, after Divi's wrapper opens (priority 10), replacing WooCommerce's breadcrumb.

### Product page (T2) → **(b) hooks + CSS, no template**

- Header bar + breadcrumbs on `woocommerce_before_main_content`.
- In `woocommerce_single_product_summary`, remove the default title/rating/price/excerpt/add-to-cart/meta/sharing callbacks and add **one** callback that prints the buy card (kicker, h2, short description, facts, `get_price_html()`, and `woocommerce_template_single_add_to_cart()` so the real form and its hooks stay). The "try a free lesson" line goes under it.
- Replace `woocommerce_output_product_data_tabs` with a plain description block, and remove `woocommerce_output_related_products` and `woocommerce_upsell_display`.
- Layout: CSS grid on `div.product` (gallery left, card right spanning two rows, description left under the gallery). Divi's floats and widths are reset inside `.tbt-shop--product`. The gallery's own JS (zoom, lightbox, thumbnails) is untouched.
- **Sidebar:** Divi product pages usually have the right sidebar. I'll hide `#sidebar` and the container divider inside `.tbt-shop--product` with CSS (0.2/0.6a show the layout setting).
- **Quantity:** with *Sold individually* ticked (Switch-over 2) WooCommerce prints the quantity as a hidden input already. As a fallback CSS hides `.quantity` inside `.tbt-shop`. No product data is changed in code (decision 10).
- *Assumes 0.2/0.6a show `_et_pb_use_builder` off on products. If a product is built with the Divi builder, the summary hooks may not run on it, and I'll report that.*

### Cart (T3) → **(a) plugin templates `cart/cart.php` + `cart/cart-totals.php`, plus `cart/cart-empty.php`**

The line-card + summary layout is too far from WooCommerce's table for CSS alone. One technical constraint decides the structure: WooCommerce's `cart.js` only applies a coupon if `#coupon_code` and the **Użyj** button sit **inside** `form.woocommerce-cart-form`. After every AJAX update it replaces `.woocommerce-cart-form` and `.cart_totals`. So `cart.php` will put the whole two-column grid inside the cart form: left the line card, right the summary card with the coupon `<details>` and an inner `.cart_totals` (from `cart-totals.php`). Kept as WooCommerce has them: `woocommerce-cart-nonce`, a hidden `update_cart` button, all `woocommerce_*cart*` action hooks, the remove link (`wc_get_cart_remove_url`, so "Cofnij" works), and `woocommerce_proceed_to_checkout`, restyled. The quantity is a hidden input with value 1. `cart-empty.php` gives the empty-state card.

### Checkout (T4) → **(b) hooks + CSS, plus (a) for two small templates**

- **Fields:** `woocommerce_checkout_fields` + `woocommerce_default_address_fields` set the labels, order, required flags and the 00-000 placeholder, and remove `address_2`, `state` and order notes (`woocommerce_enable_order_notes_field` → false). The country field disappears by itself once only Poland is allowed (Switch-over 1). *Watch 0.7a: the Customizer's `woocommerce_checkout_company_field` / `address_2_field` / `phone_field`. If phone is "required" today, decision 7 drops it; please confirm (D3).*
- **Two field cards:** **(a) `checkout/form-billing.php`**, so that "Twoje dane" (name, e-mail) and "Adres do rachunku" (street, postcode, city, company) are two cards. It keeps `woocommerce_before/after_checkout_billing_form` and prints every field through `woocommerce_form_field()`, so field names and validation are WooCommerce's. The account fields (`form-billing.php`'s registration part, including the T3b hook) stay in it unchanged.
- **Steps row + guest notice:** on `woocommerce_before_checkout_form`. Remove `woocommerce_checkout_coupon_form` from it. WooCommerce's own login toggle (`woocommerce_checkout_login_form`) is replaced by our blue notice, which **links to My account with `redirect_to` back to checkout** (the TBT-styled login from 0.4.x). No second, English, inline login form to restyle.
- **Order review:** **(a) `checkout/review-order.php`** (keeps the `woocommerce-checkout-review-order-table` class the AJAX refresh replaces) for "name + total / Do zapłaty".
- **Payment, consents, terms, button:** `checkout/payment.php` is **not** overridden. Gateways (Przelewy24) and the snippet "TBT – kasa: przycisk i zgody" print into it, so it is restyled with CSS only: method tiles, terms box, full-width pill on `#place_order`. The order of privacy line / consents / terms / button stays whatever the snippet's hooks give today (0.3 shows which hooks); the texts stay word for word. Empty-methods message via `woocommerce_no_available_payment_methods_message`.
- **Layout:** CSS grid on `form.checkout` (`#customer_details` left, `#order_review_heading` + `#order_review` right). Validation: the `.woocommerce-NoticeGroup-checkout` group at the top in red, `.woocommerce-invalid` rows with red borders, and the inline error messages under fields that recent WooCommerce versions add.

### Thank-you (T5) → **(a) plugin template `checkout/thankyou.php`**

As the spec says. It keeps `woocommerce_before_thankyou`, `woocommerce_thankyou_{payment_method}` and `woocommerce_thankyou`. The guest e-mail check form (`checkout/form-verify-email.php` in current WooCommerce) is restyled only, and the order-pay page (`checkout/form-pay.php`) gets the frame and CSS only. *During the build I'll confirm the 11.3.1 template names and variables against WooCommerce's own source before copying any structure.*

### Polish strings (T6): two things the spec doesn't spell out

- The `gettext` filter receives WooCommerce's **original (US English) msgid**, not the en-GB text Mariusz sees. So the array keys will be e.g. `'Proceed to checkout'` and `'Cart totals'`, not "Proceed to basket" / "Basket totals". I'll put a comment on top of the array saying so.
- The AJAX allow-list must include **`checkout`** (the place-order request, which returns the validation errors), `add_to_cart`, `remove_coupon` and `get_refreshed_fragments`, besides the spec's `update_order_review`, `apply_coupon` and `remove_from_cart`. Notices saved for the next page (e.g. "added to basket" after the redirect) are translated when they are *created*, so the add-to-cart request (form POST to the product page, which is already a product screen) is covered.

---

## 5. Decisions needed (with my recommendation)

- **D1: T3b note vs the new guest notice.** Recommended: when the 0.5.0 guest notice shows, **don't print** the T3b note's text. The account-required logic (filters forcing registration for courses/passes) is unchanged; only the duplicate sentence goes. Alternative: keep both.
- **D2: Redirect to basket after adding.** If 0.7a shows `woocommerce_cart_redirect_after_add = no`, the "added" notice appears on the product page with a "View basket" button, not on the cart as the acceptance check expects. Recommended: turn it **on** (add as Switch-over step 4). No code needed.
- **D3: Phone field.** Only if 0.7a shows it is not hidden: decision 7 drops it, so the code will remove it. Confirm.

---

## What happens next

Send the results of the SQL blocks, `functions.php` and the woocommerce/ file list (0.4), the two DevTools selectors (0.5 extra), the Status → Templates section, and your answers to D1–D3. I'll then finish this report with the findings, revise the routes if needed, and build T1–T8.
