# TBT Access 0.8.0 — the /shop/ page and the top menu move into the plugin; discount code on the checkout

**Repo:** `aparatofan/tbt-access` → **0.8.0** (one PR). `TBT_ACCESS_VERSION = '0.8.0'` + plugin header.
**Data contract:** additive only. New product meta `_tbt_shop_card_text`, `_tbt_shop_card_acc`, `_tbt_shop_card_acc_dark`, `_tbt_shop_card_acc_soft`; new option `tbt_access_shop_cards_seeded`. No tables, no renamed keys or files. `*_DB_VERSION` untouched.
**Site (4 Dec 2026):** WordPress 7.1.5, PHP 8.5, WooCommerce 11.3.1, Divi 4, TBT Access 0.7.9 live (= repo `main`), Przelewy24 live.

*Written 4 Dec 2026 from Mariusz's decisions.*

---

## Why

Three Code Snippets carry shop code that belongs in TBT Access:

| Snippet | Name | Scope | What it does |
|---|---|---|---|
| **23** | TBT – nowy sklep (/shop/) | front-end | Draws the whole `/shop/` page (course cards, "Jak to działa", "Masz pytanie?"), ~20 kB incl. inline CSS |
| **25** | TBT – menu główne wg zalogowania i sklepu | front-end | Filters the `primary-menu` items by who is viewing and where |
| **22** | TBT – produkt: bez lupy na obrazku | global | Removes the product-gallery zoom and lightbox |

Snippets are edited in a browser box with no version history, and the three course texts and colours are hard-coded in snippet 23 (`tbt_sklep_ustawienia()`), so every new course means editing PHP. Moving them into the plugin puts them in git, and the card text and colours become product fields.

Separately, the **discount code field exists only in the cart**: TBT Access removes WooCommerce's coupon form from the checkout (`tbt_shop_setup_hooks()`, `remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 )`). A buyer who goes straight from a product to the checkout, or who gets a code later, can't use it. 0.8.0 adds a TBT-style code box to the checkout.

## Locked decisions

1. **A move, not a redesign.** `/shop/` and the menu must look and behave **exactly** as they do now with the snippets: same HTML structure, same class names (`.tbs-*`), same texts, same animations, same order of cards (product Menu order, then date). Only the code's home changes, plus decision 4.
2. **Source of truth for the port = the live snippet code.** Mariusz exports snippets 22, 23 and 25 from Code Snippets (see Phase 0.0) and gives CC the export. Port the logic line for line; rename functions to English `tbt_shop_*` / `tbt_menu_*` names (the snippet names `tbt_sklep_*`, `tbt_menu_kontekst_sklepu`, `tbt_menu_ma_kurs` must **not** be reused — see decision 3). Comments in English. Customer-facing text stays Polish, word for word.
3. **Safe switch-over, no downtime.** The plugin's shop page and menu filter stay **off while the snippet is active**, detected at hook time (not at file load):
   - shop page off if `function_exists( 'tbt_sklep_render' )`;
   - menu filter off if `function_exists( 'tbt_menu_ma_kurs' )`;
   - zoom/lightbox removal always runs (doing it twice is harmless).

   While a snippet is detected, admins see a dismissible admin notice (English): *"TBT Access 0.8.0 now draws the shop page / top menu. Deactivate Code Snippet 23 'TBT – nowy sklep (/shop/)' / 25 '…' — until then the snippet keeps running and TBT Access stays out of the way."* (one line per snippet still active). Mariusz deactivates the snippets after deploy; the plugin takes over on the next request.
4. **Card text and colours become product fields** (Product data → General → TBT Access group, below the existing Grants/Duration), admin in English:
   - **Shop card text** (textarea): the 1–2 sentence text on the `/shop/` card. Empty → the snippet's fallback (first two sentences of the short description).
   - **Card accent**, **Card accent (dark)**, **Card accent (soft)**: `#rrggbb` text inputs with a small swatch (or `type="color"` if it fits the existing field style). Empty accent → the snippet's fallback (`--tbt-course-accent` in the description, else TBT blue `#0859C6`). Empty dark → the accent. Empty soft → `#F2F7FE`.
   - Validation: `#` + 6 hex digits, case-insensitive, stored upper-case; anything else saves as empty and shows the existing admin-notice pattern.
   - **One-time seed** (option `tbt_access_shop_cards_seeded`, run from the existing `tbt_access_courses_upgrade()` path or an equivalent `init` upgrade step): for products 371322, 371354 and 371389, fill any **empty** field with the values from snippet 23's `tbt_sklep_ustawienia()`:

     | Product | Accent | Dark | Soft | Text |
     |---|---|---|---|---|
     | 371322 Better Conversations at Work | `#C8553D` | `#B4472E` | `#FBEFEA` | copy from the export |
     | 371354 Everyday Psychology | `#66866C` | `#49694F` | `#EEF4EE` | copy from the export |
     | 371389 New Year, New Habits | `#B17A38` | `#80541F` | `#FBF4E9` | copy from the export |

     Never overwrite a non-empty field. Products that don't exist are skipped silently.
5. **Discount code on the checkout:** a collapsed **"Masz kod rabatowy?"** box inside the **"Twoje zamówienie"** card, under the order table and above the payment heading — the same look and texts as the cart's box (`cart_coupon`, `cart_coupon_ph`, `cart_coupon_btn`). The cart keeps its box. WooCommerce's own checkout coupon toggle ("Masz kupon? Kliknij tutaj…") stays removed.
6. **Customer-facing text is Polish, admin is English** (as before). Fail open: a shop-card or menu error never breaks a page; log with `tbt_access_log()` and fall back to the unfiltered menu / default WooCommerce archive.

---

## Phase 0 — read-only, then stop and report

- **0.0 Export (Mariusz).** In WordPress: **Snippets → All Snippets**, tick **22, 23 and 25**, **Bulk actions → Export**, **Apply**. Give CC the downloaded `.json`. CC confirms the three snippets in it match the table above (names, scopes) and quotes back the three `tekst` values from `tbt_sklep_ustawienia()`.
- **0.1 Load order.** Confirm when Code Snippets runs front-end snippets relative to TBT Access's hooks (`template_redirect` 20 for the shop page, `wp_nav_menu_objects` 20 for the menu), so the `function_exists()` checks in decision 3 see the snippet's functions. If a check could run before the snippet loads, say where to move it.
- **0.2 Shop archive.** Confirm the snippet's approach still holds with Divi 4 and the **disabled** Divi Theme Builder "Shop" template: `woocommerce_before_main_content` (priority 1) starts a buffer, `woocommerce_after_main_content` (999) discards it and prints the new page, `woocommerce_sidebar` actions removed; only on `is_shop() && ! is_search() && ! is_paged()`. Report anything in TBT Access that already touches `is_shop()` or the archive (`tbt_shop_screen()` returns `''` there today; `tbt_shop_courses_url()` points at the "Kursy" category archive — say whether it should now point at `/shop/`, but don't change it without asking).
- **0.3 Menu.** Confirm `primary-menu` is the theme location of menu TOP_MAIN, and that the child theme's Log Out item (`add_loginlogout_register_menu()`, `wp_nav_menu_items` priority 100) and TBT Hub's Teacher/Student Tools item are added **after** `wp_nav_menu_objects`, so the port doesn't touch them.
- **0.4 Checkout coupon.** In WooCommerce 11.3.1 `assets/js/frontend/checkout.js`: how the stock checkout coupon form posts (`wc-ajax=apply_coupon`, `security: wc_checkout_params.apply_coupon_nonce`), how errors come back, which events fire (`applied_coupon_in_checkout`, `update_checkout`), and how `.woocommerce-remove-coupon` in the review table removes a code. Confirm the removal link works in our `review-order.php` today (a code applied in the cart, then removed on the checkout).
- **0.5 Product fields.** Where `tbt_access_product_fields()` / `tbt_access_save_product_fields()` (grants.php) render and save the TBT Access group, so the new fields sit in the same group with the same markup.

Stop and report. **Hard stop** if 0.1 shows the snippet detection can't work reliably (then we switch over with a short maintenance window instead — ask Mariusz).

---

## Tasks

### S1 — The /shop/ page (`includes/shop-page.php`, new; `assets/tbt-shop-page.css`, new)

- Require the new file from `tbt-access.php` after `includes/shop.php`.
- Port snippet 23:
  - `tbt_sklep_ustawienia()` → **gone**; card text and colours come from the product fields (decision 4) with the snippet's fallbacks.
  - `tbt_sklep_cena()` → `tbt_shop_page_price()`; `tbt_sklep_karta_dane()` → `tbt_shop_page_card( WC_Product $product ): array`; `tbt_sklep_render()` → `tbt_shop_page_render()`. Same data fields, same parsing of the description (`figure.tbt-course-hero` image and alt, 768w srcset → `medium_large`, `dl` facts *Lekcje / Poziom / Umiejętności / Dla kogo*).
  - "Masz ten kurs": use `tbt_shop_holds_product( get_current_user_id(), $product )` for the grant check (same result as the snippet's `tbt_access_product_grant()` + `tbt_access_has_grant()` for course products), then the snippet's `wc_customer_bought_product()` fallback for older purchases. "Otwórz kurs" → `tbt_access_course_url( $key )`, else the product permalink.
  - The hooks: `template_redirect` (20) → buffer/replace as in 0.2; `body_class` adds `tbt-sklep`; fonts enqueued on the shop page (reuse the `tbt-shop-fonts` handle and URL from `tbt_shop_enqueue()` so the font request isn't duplicated).
  - All gated by decision 3 (`function_exists( 'tbt_sklep_render' )` → do nothing).
- **CSS:** the snippet's inline `<style>` block moves **verbatim** to `assets/tbt-shop-page.css`, enqueued only on the shop page with `tbt_access_asset_version()`. No `<style>` left in the markup. Keep the `.tbs` prefix, the keyframes names and the `prefers-reduced-motion` block.
- Header facts ("Kursy", "Poziom", "Cena", "Dostęp") and the "Gry językowe · wkrótce" / "Książki · wkrótce" pills stay as in the snippet.

### S2 — Card fields on the product (`includes/grants.php` next to the existing fields, or `includes/shop-page.php` hooked to the same actions)

- Decision 4: four fields, saved through the product object on `woocommerce_admin_process_product_object`, shown for **all** products (a non-course product on `/shop/` uses them too).
- Help text under the group (English): *"Used on the /shop/ card. Empty = taken from the description."*
- Seed step from decision 4.

### S3 — Top menu (`includes/menu.php`, new)

- Port snippet 25 as is: `wp_nav_menu_objects` priority 20, only for theme location `primary-menu`.
  - Guests: the three groups (`/learn-english/`, `/general_interest/`, `/personal_development/`) removed; "Courses" shown as **"Kursy"**; items with class `tbt-guest-only` shown.
  - Signed in: `tbt-guest-only` items removed; under "Courses" only the courses the user holds (page slug = product slug → product grant), the whole "Courses" item removed when none is left; users with `edit_others_posts` see all.
  - Shop, product, cart, checkout (`is_woocommerce() || is_cart() || is_checkout()`): the three groups removed for everyone.
  - Children of removed items removed too.
- Function names: `tbt_menu_in_shop()`, `tbt_menu_holds_course( $url )`, `tbt_menu_filter( $items, $args )`. Cache the slug → product lookup per request.
- Gated by decision 3 (`function_exists( 'tbt_menu_ma_kurs' )` → do nothing).

### S4 — No zoom/lightbox on product pages (`includes/shop.php`)

- `after_setup_theme` priority 100: `remove_theme_support( 'wc-product-gallery-lightbox' )` and `remove_theme_support( 'wc-product-gallery-zoom' )` (snippet 22, comment: it covered the KURS label).

### S5 — Discount code on the checkout (`includes/shop.php`, `assets/tbt-shop.css`)

- **Markup** — on the checkout screen, `add_action( 'woocommerce_checkout_order_review', 'tbt_shop_checkout_coupon', 12 )` (after the order table at 10, before `tbt_shop_payment_heading` at 15), only when `wc_coupons_enabled()`:
  ```html
  <details class="tbt-shop-coupon tbt-shop-coupon--checkout">
    <summary>Masz kod rabatowy?</summary>
    <div class="tbt-shop-coupon__row">
      <label for="tbt-checkout-coupon" class="tbt-shop-sr">Kod rabatowy</label>
      <input type="text" id="tbt-checkout-coupon" class="input-text" placeholder="Kod rabatowy" autocomplete="off">
      <button type="button" class="button tbt-shop-btn tbt-shop-btn--ghost tbt-shop-coupon__apply">Użyj</button>
    </div>
    <div class="tbt-shop-coupon__msg" role="status" aria-live="polite"></div>
  </details>
  ```
  - The input has **no `name`**, so it isn't sent with the order, and it sits **outside** the review table, so `update_checkout` doesn't re-render (and close) it. Texts from `tbt_shop_text()` (`cart_coupon`, `cart_coupon_ph`, `cart_coupon_btn`).
  - Confirm in Phase 0 that this hook position puts it inside the "Twoje zamówienie" card; if not, use the closest hook that does.
- **JS** (inline on `wc-checkout`, like the cart's inline script):
  - Click on *Użyj*, or **Enter in the input** (must `preventDefault()` so the order is **not** submitted): if empty → show `Wpisz kod rabatowy.` in `.tbt-shop-coupon__msg`; else POST to `wc_checkout_params.wc_ajax_url` with endpoint `apply_coupon`, `security: wc_checkout_params.apply_coupon_nonce`, `coupon_code`. Disable the button while waiting.
  - Response (HTML notices): put it in `.tbt-shop-coupon__msg` (the shop's gettext already makes it Polish). On success, clear the input, `$( document.body ).trigger( 'applied_coupon_in_checkout', [ code ] )` and `trigger( 'update_checkout', { update_shipping_method: false } )`, close the box after the totals refresh. On error keep the box open with the message.
  - Removing a code: the existing `.woocommerce-remove-coupon` link in the review table (0.4). No new code if it already works; if it doesn't, fix it here.
- **CSS:** reuse the cart's `.tbt-shop-coupon` rules; add only what the checkout card needs (`--checkout` modifier: margin-top 16 px, top border like the other card dividers; `.tbt-shop-coupon__msg` notices styled like the cart's `.coupon-error-notice` — red for errors, the shop's green for "Kod został użyty" / success).
- **Order of steps for the buyer stays the same.** No change to the cart box.

### S6 — Version and changelog

`TBT_ACCESS_VERSION` and header → `0.8.0`. `CHANGELOG.md` entry in the usual style, ending with:
*After deploy (Mariusz): merge; in **Snippets** deactivate 23 "TBT – nowy sklep (/shop/)", 25 "TBT – menu główne wg zalogowania i sklepu" and 22 "TBT – produkt: bez lupy na obrazku" (don't delete them for a week); then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.*

---

## Acceptance (Mariusz, live)

**Before deactivating the snippets** (plugin deployed, snippets still on):
1. `/shop/`, the menu and a product page look exactly as before. Any admin page (e.g. the WordPress dashboard) shows the notice naming snippets 23 and 25.
2. **Products → Better Conversations at Work → Product data → General → TBT Access**: the four card fields are filled (text + `#C8553D` / `#B4472E` / `#FBEFEA`). Same for Everyday Psychology and New Year, New Habits.

**After deactivating 22, 23 and 25** (and Purge All):
3. `/shop/` signed out: same page as before — header with facts, three cards in the same order with their colours, images, texts, chips, prices, "Zobacz" and "Do koszyka", "Jak to działa", "Masz pytanie?". No `<style>` tag in the page source (`tbt-shop-page.css` loads instead). Animations run; nothing jumps.
4. `/shop/` as `hi@thebluetree.pl` (owns Better Conversations at Work from order 372038): that card says **✓ Masz ten kurs** + **Otwórz kurs** → `/better-conversations-at-work/`; the other two show prices.
5. Change the card text of one course in the product field → `/shop/` shows the new text. Clear it → the short-description fallback shows. Put it back.
6. Menu signed out (any page outside the shop): **Kursy · Sklep · LOGOWANIE**. Signed in as `hi@`: Learn English, General Interest, Personal Development, Courses with **only** Better Conversations at Work, Teacher/Student Tools, Wyloguj; no "Sklep". As admin: Courses lists all three.
7. On `/shop/`, a product page, the cart and the checkout, signed in: no Learn English / General Interest / Personal Development.
8. Product page: clicking the image doesn't open a full-screen viewer or zoom.
9. **Checkout coupon:** add a course to the cart, go to the checkout **without** using the cart's code box. "Masz kod rabatowy?" is under the order list. Open it:
   - empty + *Użyj* → "Wpisz kod rabatowy.";
   - a wrong code → Polish error in the box, box stays open;
   - press **Enter** in the field → the code is checked, the order is **not** placed;
   - a valid code (the 1 zł test coupon) → discount row appears in the order, total updates, box closes;
   - the *[Usuń]* link next to the discount → code removed, total back to normal.
10. The cart's code box still works as before.
11. Narrow window (≤ 700 px): `/shop/` cards in one column, the checkout code box fits the card; nothing overflows.

**Rollback:** reactivate snippets 22, 23 and 25 — the plugin steps aside again (decision 3).

---

## Decisions after Phase 0 (4 Dec 2026)

CC's Phase 0 report: `specs/TBT-Access-0.8.0-PHASE0.md` on branch `claude/lucid-dijkstra-sf99sa`.

1. **Snippet export:** Mariusz sends the Code Snippets `.json` export of 22, 23 and 25 (Phase 0.0). Until it arrives, CC builds S4 (zoom/lightbox) and S5 (checkout coupon) on the same branch; S1–S3 follow once the export is in.
2. **Admin notice reads Code Snippets' own record** (snippets 23 and 25: active or not, name), not `function_exists()`, because snippets don't run in wp-admin. If that read fails, show no notice. The front-end switch-over (decision 3) keeps using `function_exists()`, which works there (snippets load on `plugins_loaded` 1).
3. **`tbt_shop_courses_url()` → `/shop/`** (`wc_get_page_permalink( 'shop' )`), so the "Kursy" link on product pages leads to the designed shop page instead of the old category archive.
4. **Card fields in a second box** ("TBT shop card") shown on all products, with its own save step; the colour fields are text inputs (`#rrggbb` or empty = fallback).
5. Accepted from the report: Teacher Tools / Student tools are real TOP_MAIN items — the menu filter removes only what snippet 25 removes; the checkout coupon request also sends the billing email (as WooCommerce's own form does); the checkout field gets its own copy of the cart input's style rule.
