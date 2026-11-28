# TBT Access 0.5.0 — Shop in TBT style, in Polish (product, cart, checkout, thank-you)

**Repo:** `aparatofan/tbt-access` · **Version:** `TBT_ACCESS_VERSION = '0.5.0'` (header too) · **No new meta or option keys.** Existing files are not renamed; new files only: `includes/shop.php`, `assets/tbt-shop.css`, and plugin templates under `templates/woocommerce/` (Phase 0 decides which).
**Prototype (accepted 28 Nov 2026):** "Sklep TBT – produkt, koszyk, kasa (prototyp)", project doc `specs/TBT-Access-0.5.0-PROTOTYPE.html`. Its top grey bar of switches is prototype-only.
**Site now (28 Nov 2026):** WordPress 7.1.5, PHP 8.5, **WooCommerce 11.3.1** (updated today from 5.5.5), Divi 4, child theme `thebluetree`, site language **en-GB**. Memberships, Subscriptions and PayU are inactive. Przelewy24 Payment Gateway 1.2.1 is installed and active, **gateway disabled** until P24 sends live credentials.

*Written 28 Nov 2026 from Mariusz's decisions.*

---

## Why

The shop is the first thing a paying customer and the Przelewy24 verifier see, and today it looks unlike the rest of TBT: English WooCommerce texts ("Add to basket", "Proceed to checkout", "Billing details"), orange notice bars, uppercase English page titles ("HERE'S WHAT YOU PUT IN THE CART", "JUST ONE LAST STEP – THE PAYMENT"), a quantity box for a course, a 240-country list and order notes on a checkout for digital products. 0.4.3 gave the locked lesson the TBT look; 0.5.0 gives the same look and Polish wording to the four shop screens.

## Locked decisions

1. **Scope: four screens** — single product, cart (`/basket/`, page 5191), checkout (`/checkout/`, page 5192) and order received (thank-you). Not in scope: My account, emails, shop/category archives, the site menu (DiviMenus) and the footer with payment logos.
2. **Same visual language as the 0.4.3 locked screen:** the header bar with the TBT Hub tree (copy `.tbt-locked__bar` styles, Hub's `tbt_hub_tree_shortcode()`; no tree when Hub is inactive), 1080 px content, white cards with 1 px `#D8E3F0` border, featured card with 2 px blue border, Roboto Slab headings in sentence case, pill buttons (uppercase, 700, letter-spacing .04em), secondary = white pill.
3. **Polish everywhere on these screens.** Site language stays en-GB; the plugin translates only what these screens show (T6). Admin stays English.
4. **Notices:** success green, info blue, error red, each with an icon. **No orange anywhere** on these screens.
5. **Legal texts are untouched, word for word:** both consents, the privacy line, the button "Zamawiam z obowiązkiem zapłaty" (all from the Code Snippet "TBT – kasa: przycisk i zgody"), the terms box, and the footer from "TBT – stopka płatności". 0.5.0 only restyles them. The snippets are not edited.
6. **Checkout stays the classic WooCommerce form** (`form.checkout`, `#place_order`, field names, nonces, AJAX `update_order_review`). Only layout, labels and which optional fields show change. Nothing may break payment gateways (Przelewy24 next week).
7. **Checkout fields:** Imię*, Nazwisko*, E-mail*, Ulica i numer*, Kod pocztowy*, Miejscowość*, Firma (optional). **Removed:** address line 2, state, order notes ("Additional information"). **Country:** Poland only (see Switch-over); the country field is not shown when only one country is allowed (WooCommerce does this itself).
8. **Cart:** a line card per item, **no quantity field** (courses and passes are bought once); "Usuń" link; summary card with a collapsed coupon ("Masz kod rabatowy?"), "Do zapłaty", **Przejdź do kasy**, "← Wróć do kursów".
9. **Thank-you:** our own screen. Paid order (`processing`/`completed`) → "{product} jest już na Twoim koncie" with order overview and **Zacznij pierwszą lekcję** + **Moje konto**. Not yet paid (`pending`/`on-hold`) → "Czekamy na potwierdzenie płatności". Failed → error notice and **Zapłać ponownie** (`get_checkout_payment_url()`).
10. **Nothing changes in prices, products, grants or order handling.** 0.3.0 T3 (grant on payment), T3b (account required for passes/courses) and T4 (refund) are untouched.

---

## Phase 0 — read-only inventory, then stop and report

No code until Mariusz and Claude have read the report. Facts already known (28 Nov, live HTML):

- **Product page** (e.g. product 371168 "Personal Productivity"): **no** Divi Theme Builder body template; standard WooCommerce single-product markup (`h1.product_title`, "Description" tab, "Related products"). Theme Builder footer disabled.
- **Cart (5191) and checkout (5192):** Theme Builder **header** (DiviMenus) and **body** template; the uppercase English heading is the page's `entry-title` rendered by the body template. No Divi WooCommerce modules; the content is the classic `[woocommerce_cart]` / `[woocommerce_checkout]` output.
- **Checkout fields today:** billing first/last name*, company, country*, address 1*, address 2, postcode*, city*, state, email*, order comments.
- Child theme overrides left: `woocommerce/myaccount/dashboard.php`, `my-account.php`, `my-orders.php` (not in scope). `checkout/thankyou.php`, `myaccount/view-order.php` and `my-address.php` were renamed to `.old` today.

To check (CC writes SQL; Mariusz runs it in phpMyAdmin, database `serwer135893_bluetree`, prefix `wp_`, and pastes from wp-admin where noted):

- **0.1 Theme Builder.** Which Theme Builder templates exist (`et_template`, `et_header_layout`, `et_body_layout`, `et_footer_layout`), their conditions, and which ones apply to pages 5191, 5192, the product single and the order-received endpoint. Report the body layout used on 5191/5192 (modules and their order).
- **0.2 Page content** of 5191 and 5192 (`post_content`, `post_title`) and of the product 371168 (does it use the Divi builder, `_et_pb_use_builder`?).
- **0.3 Code Snippets** (`wp_snippets`, active only): name, scope, and every WooCommerce hook/filter each one uses. Expected: "TBT – kasa: przycisk i zgody", "TBT – stopka płatności", "TBT – Complianz po polsku", "TBT – stare kody Memberships". **Stop if** any snippet changes checkout fields, templates or the order button in a way that conflicts with T3/T4.
- **0.4 Child theme `functions.php`:** Mariusz pastes it (Appearance → Theme File Editor → thebluetree → functions.php). Report every WooCommerce hook and any CSS it enqueues for shop pages.
- **0.5 Where the orange comes from:** which stylesheet/rule colours `.woocommerce-info`, `.woocommerce-message`, `.woocommerce-error` and the uppercase `entry-title` on these pages (Divi customizer CSS, child theme, Divi Theme Options).
- **0.6 Products:** every published product: ID, name, type, price, virtual/downloadable, sold individually, TBT Access grant key and duration (0.3.0 meta), short-description length. Note: the Man and Society product is named "Me, Psychology and Society" (slug `me-psychology-and-society`) while the course is "Man and Society" — report the exact names only; renaming is Mariusz's content decision.
- **0.7 WooCommerce settings:** selling locations / specific countries, shipping enabled or not, guest checkout, account creation at checkout, coupons enabled, "Redirect to the basket page after successful addition".

**Report, then propose the implementation route** for each screen, choosing per screen between (a) plugin templates via the `wc_get_template` / `woocommerce_locate_template` filters, (b) hooks + CSS only, (c) hiding the Theme Builder body title and printing our header bar before the shortcode output. Prefer the smallest route that gives the prototype; never touch the Theme Builder layouts themselves.

---

## Tasks

### T1 — Shared frame (`includes/shop.php`, `assets/tbt-shop.css`)

- Active on `is_product()`, `is_cart()`, `is_checkout()` (incl. `is_order_received_page()` and `is_checkout_pay_page()`). Nowhere else. Body class `tbt-shop` + `tbt-shop--{product|cart|checkout|thanks}`.
- **Header bar** at the top of the content area, same markup classes and CSS as the 0.4.3 locked screen bar (share the CSS: either enqueue the bar part of `tbt-access-locked.css` or move it to a shared block in `tbt-shop.css`; no visual change to the locked screen). Texts per screen in T7. The page's own `entry-title` from the Theme Builder is hidden on cart/checkout (CSS on `.tbt-shop .entry-title` or the route from Phase 0).
- **Breadcrumbs** above the bar, Polish (T7).
- Enqueue `tbt-tree` (if registered) and Google Fonts as on the locked screen. All CSS scoped under `.tbt-shop` with class-on-class selectors; Divi/WooCommerce defaults reset inside (headings sentence case, `text-transform:none`, `letter-spacing:normal`).
- 1080 px max width; below 1120 px inline padding `max(4vw,20px)`; two-column grids collapse at 860 px; the bar goes vertical at 700 px (as 0.4.3).
- Notices (`.woocommerce-message`, `-info`, `-error`, `.woocommerce-NoticeGroup`) restyled per decision 4, inside `.tbt-shop` only.

### T2 — Product page

- Two columns: **left** WooCommerce gallery (main image + thumbnails, unchanged behaviour) and the long description (Roboto Slab 17 px), **right** a featured buy card:
  - kicker: `Kurs The Blue Tree` if the product's TBT Access grant key is a course or `library`, `Karnet dla nauczycieli` if `platform`, otherwise `The Blue Tree`;
  - product name (h2), short description;
  - **facts** (ticks): for a course: `{N} lekcji z ćwiczeniami i nagraniami` (N = published posts the course covers; Polish plural: 1 lekcja / 2–4 lekcje / 5+ lekcji, with the 12–14 exception), `Dostęp bez limitu czasu, od razu po zapłacie`, `Kurs pojawia się w „Moje konto → Twoje kursy”`; for a pass: duration from the grant (e.g. `Dostęp na 12 miesięcy`) and `Notatki i narzędzia dla nauczycieli`; for anything else: no facts;
  - price (`get_price_html()`) + **Dodaj do koszyka** (the normal add-to-cart form, quantity input hidden).
- Under the card: `Chcesz najpierw zobaczyć, jak wygląda lekcja? Wypróbuj darmową lekcję.` linking to the newest post in category 947 (same rule as 0.4.3 "try" block, first item only). Omitted for passes.
- Removed from the product page: the "Description" tab title (the description is shown directly), category/tag meta, "Related products". Reviews stay off.
- Header bar: eyebrow `THE BLUE TREE · KURS` (or `· KARNET`), title = product name, line = `Jednorazowa płatność, dostęp bez limitu czasu.` for courses, the pass duration line for passes, empty otherwise.

### T3 — Cart

- Header bar: `Koszyk` / `Sprawdź zamówienie i przejdź do płatności.`
- Left: card with one row per item: thumbnail (72×54, cover), name (link to product), meta line (`Kurs · dostęp bez limitu czasu` / pass duration / nothing), line total, **Usuń** (the normal remove link). No quantity input (hidden, value 1). Keep WooCommerce's cart form and nonce so remove/coupon/update still work.
- Right: featured summary card: `Podsumowanie`, `Wartość produktów`, coupon in a `<details>` (`Masz kod rabatowy?` → input + **Użyj** secondary pill; only if coupons are enabled), discounts lines when present, `Do zapłaty` (bold, 20 px), **Przejdź do kasy** (full width), `← Wróć do kursów` (link: the product category "Kursy" archive, fallback home).
- Empty cart: card `Twój koszyk jest pusty.` + **Zobacz kursy** (same link).
- "Added to cart" notice: green, `Dodano do koszyka: {name}.`

### T4 — Checkout

- Header bar: `Kasa` / `Ostatni krok – dane do zamówienia i płatność.`
- Steps row: ✓ Koszyk — **2 Dane i płatność** — 3 Gotowe.
- Guest notice (blue): `Masz już konto na The Blue Tree? Zaloguj się, a kurs dopiszemy do Twojego konta. Jeśli nie – założymy je dla Ciebie przy zamówieniu.` Link = WooCommerce's login (keep its toggle form or link to `wc_get_page_permalink('myaccount')` with redirect back; Phase 0 picks). Hidden when signed in.
- Coupon notice on checkout ("Have a coupon?") is removed (coupons live in the cart).
- Left column: two cards — `Twoje dane` (Imię, Nazwisko, E-mail + hint `Na ten adres wyślemy potwierdzenie i dane do logowania.`) and `Adres do rachunku` (Ulica i numer, Kod pocztowy, Miejscowość, Firma `(opcjonalnie – jeśli chcesz fakturę na firmę)`). Fields per decision 7 via `woocommerce_checkout_fields` / `woocommerce_default_address_fields` (labels, priority, required). Inputs: 46 px, radius 12 px, `#F0F5FE` fill, visible focus ring. Account fields (if WooCommerce shows username/password) styled the same.
- Right column: featured card `Twoje zamówienie`: lines (name + total), `Do zapłaty`, then `Płatność` with WooCommerce's payment methods list restyled as option tiles; then — unchanged text, restyled only — the privacy line, the two consents, the terms box, and **Zamawiam z obowiązkiem zapłaty** full-width pill.
- No payment method available: WooCommerce's notice in Polish: `Płatności online są chwilowo niedostępne. Napisz do nas: hi@thebluetree.pl.` (blue info, not an error).
- Validation errors: red notice group at the top, Polish messages (T6), fields with errors get a red border.

### T5 — Thank-you (order received)

- Plugin template for `checkout/thankyou.php` (the child-theme copy is gone).
- Header bar: `Dziękujemy!` / `Zamówienie przyjęte.`; steps row with 3 Gotowe active.
- Paid (`processing`, `completed`): featured card `{name} jest już na Twoim koncie` (one item) or `Twoje zakupy są już na Twoim koncie` (several), line `Potwierdzenie zamówienia wysłaliśmy na Twój e-mail.`, overview tiles (Numer zamówienia, Data, Suma, Płatność), **Zacznij pierwszą lekcję** (first course in the order → `tbt_access_course_url()`; omitted for passes) + **Moje konto** (secondary). Second card `Co dalej?` with the three points from the prototype.
- Waiting (`pending`, `on-hold`): heading `Czekamy na potwierdzenie płatności`, line `Gdy płatność dotrze, dostęp włączy się sam i dostaniesz e-mail.`, same overview, **Moje konto**.
- Failed: red notice `Płatność nie powiodła się. Spróbuj jeszcze raz.` + **Zapłać ponownie** + **Moje konto**.
- Keep `do_action( 'woocommerce_before_thankyou' )`, `woocommerce_thankyou_{gateway}` and `woocommerce_thankyou` (gateways print there). Guest order with no access to details: WooCommerce's own email-verification form, restyled.

### T6 — Polish strings

- A `gettext` / `gettext_with_context` / `ngettext` filter for the `woocommerce` text domain, **active only on the four screens and their AJAX fragments** (`update_order_review`, `apply_coupon`, `remove_from_cart`, add-to-cart notices; detect via `wp_doing_ajax()` + the `wc-ajax` action). One PHP array `en => pl`, at the top of `includes/shop.php`, so Mariusz can fix wording in one line.
- Must cover at least: add-to-cart button, cart table and totals labels, coupon texts and errors, "Proceed to checkout", empty cart, checkout section titles, field labels and "(optional)", every required-field and email/postcode validation error, "Place order" fallback, payment-method empty message (T4), order-received texts, "Order number/Date/Total/Payment method", order statuses shown to customers, "%s has been added to your cart" / "removed", "Undo?". CC lists the exact strings found in WooCommerce 11.3.1 templates used on these screens in the PR description.
- Never touches admin, emails or other pages.

### T7 — Texts (in `includes/shop.php`, one array)

```php
'crumb_home'        => 'Strona główna',
'crumb_courses'     => 'Kursy',
'crumb_cart'        => 'Koszyk',
'crumb_checkout'    => 'Kasa',
'crumb_thanks'      => 'Zamówienie przyjęte',
'eyebrow'           => 'THE BLUE TREE',
'eyebrow_course'    => 'THE BLUE TREE · KURS',
'eyebrow_pass'      => 'THE BLUE TREE · KARNET',
'course_line'       => 'Jednorazowa płatność, dostęp bez limitu czasu.',
'kicker_course'     => 'Kurs The Blue Tree',
'kicker_pass'       => 'Karnet dla nauczycieli',
'fact_lessons'      => '%s z ćwiczeniami i nagraniami',
'fact_lifetime'     => 'Dostęp bez limitu czasu, od razu po zapłacie',
'fact_where'        => 'Kurs pojawia się w „Moje konto → Twoje kursy”',
'fact_pass_tools'   => 'Notatki i narzędzia dla nauczycieli',
'add_to_cart'       => 'Dodaj do koszyka',
'try_lesson'        => 'Chcesz najpierw zobaczyć, jak wygląda lekcja? <a>Wypróbuj darmową lekcję</a>.',
'cart_title'        => 'Koszyk',
'cart_line'         => 'Sprawdź zamówienie i przejdź do płatności.',
'cart_added'        => 'Dodano do koszyka: %s.',
'cart_meta_course'  => 'Kurs · dostęp bez limitu czasu',
'cart_remove'       => 'Usuń',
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
'step_cart'         => 'Koszyk',
'step_pay'          => 'Dane i płatność',
'step_done'         => 'Gotowe',
'co_login'          => 'Masz już konto na The Blue Tree? <a>Zaloguj się</a>, a kurs dopiszemy do Twojego konta. Jeśli nie – założymy je dla Ciebie przy zamówieniu.',
'co_you'            => 'Twoje dane',
'co_email_hint'     => 'Na ten adres wyślemy potwierdzenie i dane do logowania.',
'co_address'        => 'Adres do rachunku',
'co_company_hint'   => '(opcjonalnie – jeśli chcesz fakturę na firmę)',
'co_order'          => 'Twoje zamówienie',
'co_payment'        => 'Płatność',
'co_no_methods'     => 'Płatności online są chwilowo niedostępne. Napisz do nas: hi@thebluetree.pl.',
'ty_title'          => 'Dziękujemy!',
'ty_line'           => 'Zamówienie przyjęte.',
'ty_paid_one'       => '%s jest już na Twoim koncie',
'ty_paid_many'      => 'Twoje zakupy są już na Twoim koncie',
'ty_paid_text'      => 'Potwierdzenie zamówienia wysłaliśmy na Twój e-mail.',
'ty_wait'           => 'Czekamy na potwierdzenie płatności',
'ty_wait_text'      => 'Gdy płatność dotrze, dostęp włączy się sam i dostaniesz e-mail.',
'ty_failed'         => 'Płatność nie powiodła się. Spróbuj jeszcze raz.',
'ty_pay_again'      => 'Zapłać ponownie',
'ty_start'          => 'Zacznij pierwszą lekcję',
'ty_account'        => 'Moje konto',
'ty_number'         => 'Numer zamówienia',
'ty_date'           => 'Data',
'ty_total'          => 'Suma',
'ty_method'         => 'Płatność',
'ty_next'           => 'Co dalej?',
'ty_next_1'         => 'Zaloguj się na The Blue Tree (jeśli konto powstało teraz, dane do logowania są w e-mailu).',
'ty_next_2'         => 'W „Moje konto” znajdziesz listę swoich kursów.',
'ty_next_3'         => 'Pytania? Napisz na hi@thebluetree.pl.',
```

Field labels: `Imię`, `Nazwisko`, `E-mail`, `Ulica i numer`, `Kod pocztowy`, `Miejscowość`, `Firma`. Placeholder for postcode `00-000`.

### T8 — Version and changelog

Bump to `0.5.0`; CHANGELOG entry listing the four screens, fields removed, Polish strings, and that legal texts and snippets are unchanged.

---

## Switch-over (Mariusz, after deploy)

1. **WooCommerce → Settings → General:** Selling location(s) = *Sell to specific countries* → **Poland**; Shipping location(s) = **Disable shipping & shipping calculations**; Default customer location = Poland.
2. Products: tick **Sold individually** on each course and pass (Inventory tab), if Phase 0.6 shows it is off.
3. LiteSpeed: purge CSS/JS optimisation cache (Remove Query Strings stays OFF).

## Out of scope

My account (separate prototype), WooCommerce emails, NIP field, shop/category archive pages, Przelewy24 credentials (when P24 sends them: WooCommerce → Settings → Payments → Przelewy24), product content/names, 0.4.x items (admin menu, reset-password message, `[wcm_restrict]`, "Lifetime" untick = remove).

## Acceptance checklist (live)

Signed out unless stated. Desktop ≥ 1280 px and phone ≈ 390 px.

- [ ] Product Personal Productivity: bar with product name and tree; gallery + description left; buy card with kicker, short description, `83 lekcje…`, lifetime and "Moje konto" facts, price, **Dodaj do koszyka**; "Wypróbuj darmową lekcję" → newest 947 lesson. No "Description" tab title, no tags, no related products, no English.
- [ ] A pass product: kicker `Karnet dla nauczycieli`, duration fact, no "try" link.
- [ ] Add to cart → cart: green `Dodano do koszyka: Personal Productivity.`; line card without quantity; **Usuń** works (and "Cofnij" restores); coupon details open/close; an invalid coupon shows a Polish red error; **Przejdź do kasy** works.
- [ ] Empty cart: `Twój koszyk jest pusty.` + **Zobacz kursy**.
- [ ] Checkout signed out: steps row, blue login notice, two field cards with exactly the decision-7 fields in Polish, no country/state/address 2/order notes, no orange anywhere.
- [ ] Submit with empty fields: red Polish errors at the top, red borders on the fields.
- [ ] Payment area today (gateway off): blue `Płatności online są chwilowo niedostępne…`. Consents, privacy line, terms box and **Zamawiam z obowiązkiem zapłaty** read exactly as before 0.5.0.
- [ ] Checkout signed in as `hi@`: no login notice; fields prefilled.
- [ ] Thank-you (use a 100 % coupon order or an admin-created order marked Processing for `hi@`): paid card with order overview and **Zacznij pierwszą lekcję**; set the order to On hold → "Czekamy na potwierdzenie płatności"; Failed → **Zapłać ponownie**. Refund/cancel the test order afterwards and remove the grant.
- [ ] Footer with payment logos and the site menu unchanged on all four screens.
- [ ] My account, a locked lesson (0.4.3), the home page and `/vip/` unchanged; no WooCommerce English strings changed outside the four screens.
- [ ] Phone: one column, bar vertical, nothing wider than the screen.
- [ ] PHP error log: no new warnings from `tbt-access`.
