# TBT Access 0.7.9 — the "Dziękujemy" screen: thank-you picture, course rows, no "Co dalej?"

**Repo:** `aparatofan/tbt-access` → **0.7.9** (one PR). `TBT_ACCESS_VERSION = '0.7.9'` + plugin header.
**Prototype:** project doc `specs/TBT-Access-0.7.9-PROTOTYPE.html` shows the first idea (course card on the right). Mariusz changed it on 4 Dec 2026, and **this spec wins over the prototype**: the right column holds a fixed thank-you picture; the bought courses go in rows **under** the two cards (square course image left, name + link right).
**Data contract:** one new order meta key (`_tbt_shop_new_account`, additive). No options, tables or renamed keys/files. `*_DB_VERSION` untouched.
**Site (4 Dec 2026):** WordPress 7.1.5, PHP 8.5, WooCommerce 11.3.1, Divi 4, TBT Access 0.7.8 live (= repo `main`). Przelewy24 (woo-przelewy24 1.2.1) live in production; test order **372038** (Better Conversations at Work, 1,00 zł, BLIK) is paid, status Processing, course granted.

*Written 4 Dec 2026 from Mariusz's decisions.*

---

## Why

The first real P24 purchase worked, and the thank-you screen showed three weak spots: no picture of what was bought, a "Zacznij pierwszą lekcję" button that skips the course page Mariusz built for each course, and a "Co dalej?" list ("Zaloguj się…") that a signed-in buyer does not need. It is a short-stay screen: keep it simple.

## Locked decisions

1. **Right column = thank-you picture**, the same for every order: Media Library attachment **372039** (`/wp-content/uploads/2026/12/Gemini_Generated_Image_9sfis9sfis9sfis9.jpeg`, 1920×1920, watercolour of Mariusz with hands pressed together). Decorative: `alt=""`. Shown for paid **and** waiting orders, not for failed ones.
2. **Under the two cards, full width: one row per bought course** (paid orders only). Left: the product's square featured image (the one the shop uses, e.g. `TBT-Kursy-Better-Conversatitons-at-work.jpg`, 1200×1200). Right: small label, course name, button **"Przejdź do strony kursu"** → the course page (`tbt_access_course_url()`, the same target as the "Moje kursy" tile, e.g. `/better-conversations-at-work/`).
3. **"Zacznij pierwszą lekcję" goes.** The order card keeps one button: **Moje konto**.
4. **"Co dalej?" goes for everyone.** A buyer whose account was created at this checkout gets one blue line in the order card instead (B3). A buyer who was signed in before placing the order sees no instructions.
5. Failed orders and orders with no course (pass, files): unchanged apart from points 1, 3 and 4.

---

## Phase 0 — read-only, then stop and report

- **0.1 Template in use.** Confirm `templates/woocommerce/checkout/thankyou.php` (TBT Access) is the template WooCommerce loads for `/checkout/order-received/` (via `tbt_shop_locate_template()`), and that no child-theme or snippet copy overrides it.
- **0.2 Account creation at checkout.** Report the live settings `woocommerce_enable_guest_checkout`, `woocommerce_enable_signup_and_login_from_checkout`, `woocommerce_registration_generate_username`, `woocommerce_registration_generate_password`. Confirm in WooCommerce 11.3.1 `WC_Checkout::process_checkout()` that `process_customer()` (which fires `woocommerce_created_customer` and calls `wc_set_customer_auth_cookie()`) runs **before** `create_order()` (which fires `woocommerce_checkout_create_order`). Report whether a guest order (customer 0) is possible with these settings.
- **0.3 Images.** Attachment 372039 exists and `wp_get_attachment_image( 372039, 'large' )` returns an `<img>` with srcset. Featured image IDs of products 371322, 371354, 371389 (expected: the square `TBT-Kursy-*.jpg`).
- **0.4 CSS.** In `assets/tbt-shop.css`: every rule for `.tbt-shop-thanks`, `.tbt-shop-grid` on the thank-you screen, `.tbt-shop-next`, and the `@container tbtshop (max-width: 700px)` block. Say which rules become unused.
- **0.5 Texts.** Any other use of `ty_start`, `ty_next`, `ty_next_1…3` and `tbt_shop_order_course_url()` outside `thankyou.php` (grep the repo; also ask Mariusz to check snippets — Claude found none on 4 Dec 2026).

Stop and report. Hard stop if 0.2 shows the order is created before the customer, or 0.1 finds another template copy.

---

## Tasks

### B1 — Remember a new account on the order (`includes/shop.php`)

- `add_action( 'woocommerce_created_customer', 'tbt_shop_mark_new_customer', 10, 1 )` → sets a static/global flag `tbt_shop_new_customer_id = $customer_id` for this request. Only during checkout: guard with `did_action( 'woocommerce_before_checkout_process' ) || doing_action( 'woocommerce_checkout_process' )` or an equivalent check you confirm in 0.2.
- `add_action( 'woocommerce_checkout_create_order', 'tbt_shop_flag_new_account_order', 10, 2 )` → if the flag is set and equals `$order->get_customer_id()`, `$order->update_meta_data( '_tbt_shop_new_account', 'yes' )` (the order is saved by WooCommerce right after; no extra `save()`).
- Helper `tbt_shop_order_is_new_account( WC_Order $order ): bool` → meta === `'yes'`. Old orders have no meta → `false` (no line shown).
- Register both hooks where the other always-on checkout filters are added (`tbt_shop_setup_ajax_hooks()` or plain top level): checkout is submitted over AJAX (`?wc-ajax=checkout`), so they must not depend on `is_checkout()`.

### B2 — Course rows helper (`includes/shop.php`)

- `tbt_shop_order_courses( WC_Order $order ): array` — one entry per **distinct** course key among the order's product items (`tbt_shop_product_kind()` type `course`), in item order: `array( 'key', 'name', 'url', 'image' )`.
  - `name`: course record name (`tbt_access_course( $key )['name']`), else the item name.
  - `url`: `tbt_access_course_url( $key )`; if empty, the product permalink.
  - `image`: the product's featured image: `$product->get_image_id()` → `wp_get_attachment_image( $id, 'medium_large', false, array( 'class' => 'tbt-shop-thanks-course__img', 'alt' => '', 'loading' => 'lazy' ) )`; if the product has none, `tbt_access_course_tile_image( $key, … )`; else `''` (the row then shows the blue square with the white tree, `assets/tbt-tree-white.svg`, as the "Moje kursy" tiles do).
- Delete `tbt_shop_order_course_url()` if 0.5 shows no other caller; otherwise leave it.

### B3 — Template (`templates/woocommerce/checkout/thankyou.php`)

Keep every hook call as it is (`woocommerce_before_thankyou`, `woocommerce_thankyou_{gateway}`, `woocommerce_thankyou`, and the order-details unhook/rehook). Changes:

1. **Order card actions:** remove the `ty_start` button and the `$tbt_start` logic; **Moje konto** is always the main button (`tbt-shop-btn`, not ghost).
2. **New-account line** (paid or waiting, when `tbt_shop_order_is_new_account()`), after the actions, inside the order card:
   `<p class="tbt-shop-thanks-newacct">` + text:
   - signed in now (`is_user_logged_in()` and current user = order customer): **"Założyliśmy Ci konto i jesteś już zalogowany. Dane do logowania wysłaliśmy na {email}."**
   - otherwise: **"Założyliśmy Ci konto. Dane do logowania wysłaliśmy na {email}."**
   `{email}` = `$order->get_billing_email()`, escaped, in `<strong>`. Texts as `ty_newacct_in` / `ty_newacct_out` in `tbt_shop_text()` with `%s` for the email.
3. **Right column** (paid or waiting): replace the "Co dalej?" card with
   `<figure class="tbt-shop-thanks-pic">` + `wp_get_attachment_image( TBT_SHOP_THANKS_IMAGE, 'large', false, array( 'alt' => '', 'loading' => 'eager', 'decoding' => 'async', 'sizes' => '(max-width: 700px) 100vw, 480px' ) )` + `</figure>`.
   `define( 'TBT_SHOP_THANKS_IMAGE', 372039 )` near the top of `includes/shop.php`, filterable: `(int) apply_filters( 'tbt_shop_thanks_image_id', TBT_SHOP_THANKS_IMAGE )`. If the attachment is missing, print nothing (the grid then shows the order card alone, full width — add the class `tbt-shop-grid--single` in that case).
4. **Course rows** (paid only, when `tbt_shop_order_courses()` is not empty), after the grid, still inside `.tbt-shop-thanks`:
   ```html
   <section class="tbt-shop-thanks-courses" aria-label="Twoje kursy">
     <h2 class="tbt-shop-h3">Twój kurs</h2>            <!-- "Twoje kursy" when 2+ -->
     <article class="tbt-shop-card tbt-shop-thanks-course">
       <a class="tbt-shop-thanks-course__media" href="{url}" tabindex="-1" aria-hidden="true">{image}</a>
       <div class="tbt-shop-thanks-course__body">
         <h3 class="tbt-shop-thanks-course__title"><a href="{url}">{name}</a></h3>
         <a class="tbt-shop-btn" href="{url}">Przejdź do strony kursu</a>
       </div>
     </article>
     …
   </section>
   ```
   Texts: `ty_course_one` = "Twój kurs", `ty_course_many` = "Twoje kursy", `ty_course_go` = "Przejdź do strony kursu".
5. **Texts:** remove `ty_start`, `ty_next`, `ty_next_1`, `ty_next_2`, `ty_next_3` from `tbt_shop_text()` (unless 0.5 finds another use). Keep `contact_email`.
6. Update the file's doc comment to describe 0.7.9.

### B4 — CSS (`assets/tbt-shop.css`, new block at the end)

- `.tbt-shop-thanks-pic`: margin 0; `img` width 100%, height auto, `aspect-ratio: 1 / 1`, `object-fit: cover`, `border-radius` = the shop card radius, `display:block`. Max width 480 px, aligned to the top of the order card.
- `.tbt-shop-grid--single`: `grid-template-columns: minmax(0, 1fr)`.
- `.tbt-shop-thanks-newacct`: same look as the shop's blue info notice (background `#EDF4FF` or the existing info token), radius 10 px, padding 12px 14px, margin-top 18 px, 15 px text.
- `.tbt-shop-thanks-courses`: margin-top `calc(28px * var(--tbt-step))`; heading as the other `tbt-shop-h3`; rows stacked with 16 px gap.
- `.tbt-shop-thanks-course`: grid `180px minmax(0,1fr)`, gap 24 px, `align-items:center`, padding 16 px. Media: square, radius 12 px, `overflow:hidden`, `img` 100% / `aspect-ratio:1/1` / `object-fit:cover`; no-image fallback = TBT blue square with the white tree centred (as the "Moje kursy" tile). Title: Roboto Slab 700, 22 px, ink colour, no underline; hover underline. Button under the title, 12 px gap.
- Inside `@container tbtshop (max-width: 700px)`: picture under the order card, max width 360 px, centred; course rows `120px minmax(0,1fr)`, gap 16 px, title 18 px. TBT is desktop/tablet first; just make sure nothing overflows.
- Remove the now-unused `.tbt-shop-next` rules (0.4).

### B5 — Version and changelog

`TBT_ACCESS_VERSION` and header → `0.7.9`. `CHANGELOG.md` entry in the usual style, ending with: *After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → Purge All and Ctrl+F5.*

---

## Acceptance (Mariusz, live)

1. Order 372038's thank-you page (the page shown after paying: `/checkout/order-received/372038/?key=…` from the browser history; CC prints the full URL in the PR description from `$order->get_checkout_order_received_url()` if Mariusz asks): order card with **Moje konto** only, no "Zacznij pierwszą lekcję", no "Co dalej?"; the watercolour picture on the right; under the cards **"Twój kurs"** with the square Better Conversations image, the name and **Przejdź do strony kursu** → `/better-conversations-at-work/`. No new-account line (old order, no meta).
2. New buyer test: in a private window, buy a course with a new e-mail (coupon to 1 zł) → after payment the order card shows "Założyliśmy Ci konto i jesteś już zalogowany. Dane do logowania wysłaliśmy na …"; order meta `_tbt_shop_new_account = yes`.
3. Signed-in buyer test: buy while signed in → no new-account line.
4. Two courses in one order → heading "Twoje kursy", two rows, each to its own course page.
5. Traditional transfer (bacs) order → waiting state: heading "Czekamy na potwierdzenie płatności", picture on the right, **no** course rows.
6. Narrow window (≤ 700 px frame): picture under the order card, rows readable, nothing overflows.
7. Przelewy24 return still lands on this screen and the P24 thank-you hook output (if any) still prints.
