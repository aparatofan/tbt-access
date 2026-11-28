# TBT Access 0.5.1 — Sales funnel fits every screen (phone → 4K) + two shop fixes

**Repo:** `aparatofan/tbt-access` · **Version:** `TBT_ACCESS_VERSION = '0.5.1'` (header too) · **No new meta or option keys. No files renamed.** Changes in `assets/tbt-shop.css`, `assets/tbt-access-locked.css`, `includes/shop.php` (and `assets/tbt-access.js` only if T3 needs it).
**Site (28 Nov 2026):** WordPress 7.1.5, PHP 8.5, WooCommerce 11.3.1, Divi 4, child theme `thebluetree`, site language Polish. TBT Access 0.5.0 + PR #12 live. Przelewy24 installed, gateway **disabled** (waiting for credentials).

*Written 28 Nov 2026 from Mariusz's live check (32" 4K monitor, browser at 100 %) and Claude's measurements in the browser pane signed in as `hi@` (user 3024).*

---

## Why

On Mariusz's 4K monitor the cart and checkout start with ~230 px of empty white space above the breadcrumbs, and the 1080 px content looks small in a 1700+ px wide window. On a phone the same empty band is there. Between 768 and ~1300 px the content slides under the fixed left icon menu. The funnel must look right on a phone, a laptop and a large 4K screen.

## Measured on the live site (28 Nov 2026)

**Cart `/basket/` (page 5191) and checkout `/checkout/` (5192)** use a Theme Builder header (fixed left icon column, `.et_pb_section_0_tb_header`, 100 px wide, icons at x 21–91 px) and a Theme Builder body template. The page content is itself a Divi builder layout. Above `.tbt-shop-frame` the spacing stacks up like this:

| Element | Desktop 1720 px | Phone 375 px |
|---|---|---|
| `.et_pb_section_0_tb_body` margin-top (collapses up to `#page-container`) | 70 | 70 |
| `.et_pb_section_0_tb_body` padding-top | 50 | 50 |
| `.et_pb_row_1_tb_body` padding-top | ≈17 | 30 |
| page's own `.et_pb_section_0` padding-top | ≈65 | 50 |
| page's own `.et_pb_row_0` padding-top | ≈11 | 30 |
| **Frame starts at** | **248** | **291** |

- The left icon header is **hidden at ≤ 767 px** (Divi rule `only screen and (max-width: 767px)`), shown from 768 px. Between 768 and ~1300 px the frame overlaps it (at 980 px the frame starts at x = 78, under the icons at x 21–91).
- On a phone there is no header at all.

**Product page** (e.g. 371168): no Theme Builder header; Divi's default top header (96 px, `#page-container` padding-top 96). Frame starts right under it. No overlap problem; width is the only issue.

**Locked lesson** (e.g. `/black-box-thinking/`, `tbt-access-locked.css`): no top gap problem; 1080 px wide.

**"Zaktualizuj koszyk"** (handoff item): already hidden (`.tbt-shop-sr`, clipped). No change.

**"Płatność" heading:** printed unconditionally by `tbt_shop_payment_heading()` (`woocommerce_checkout_order_review`, priority 15). At 0 zł WooCommerce shows no payment methods, so the heading stands alone.

**My account menu:** Przelewy24 adds "Płatności One click" (`/my-account/p24-one-click/`).

---

## Locked decisions

1. **One top gap.** Above the breadcrumbs: **32 px** on desktop, **16 px** on phones (< 768 px), measured from the top of the viewport on cart/checkout/thank-you, and from the bottom of the Divi header on the product page. All the Divi spacing in the table above is zeroed **only on the section/row that contains our frame** (`:has(.tbt-shop-frame)`) and only under `body.tbt-shop`. Other pages are untouched.
2. **Never under the left icon menu.** Where the Theme Builder icon header is shown (cart, checkout, thank-you, and any other funnel screen that has it, ≥ 768 px), content keeps **≥ 24 px clear of its right edge** (i.e. left gutter ≥ 124 px from the viewport edge). On wide screens the frame stays centred in the viewport as long as that clearance holds; when it doesn't, the frame shifts right instead of overlapping.
3. **Width grows with the screen.** One shared width for every funnel screen (locked lesson, product, cart, checkout, thank-you):

   | Viewport | Frame max width |
   |---|---|
   | < 1600 px | 1080 px (as today) |
   | 1600–2099 px | 1280 px |
   | ≥ 2100 px | 1440 px |

   Below that, the frame is 100 % of the space between the gutters.
4. **Text grows a step on big screens (≥ 1600 px).** Body 16 → 17 px, small 14 → 15 px, 18 → 20 px, 24 → 26 px, bar title max 44 → 52 px; card padding and gaps +10–15 %. Buttons follow the body size. Phones and laptops keep today's sizes. Implement as CSS custom properties set once on `body.tbt-shop` and on the locked screen's root, overridden in the `min-width: 1600px` query — not by `zoom` or `transform` (they break WooCommerce's select dropdowns and checkout JS positioning).
5. **Gutters:** phone (< 768 px) 16 px each side; ≥ 768 px without the icon header 24 px each side; with the icon header see decision 2.
6. **"Płatność" heading only when there is something to pay:** shown iff `WC()->cart->needs_payment()` (total > 0). It must also update after AJAX (`update_order_review`), e.g. a coupon that brings the total to 0 zł on the checkout page, or removes it again. While the gateway is disabled and the total is > 0, the heading **stays**, with the blue "Płatności online są chwilowo niedostępne…" notice under it.
7. **Hide "Płatności One click"** from the My account menu. The endpoint itself is not disabled.
8. Nothing else changes: texts, legal texts, snippets, Theme Builder layouts, grants, order handling.

---

## Phase 0 — confirm, then continue or stop

Read-only. Report in one short message. **If every point matches this spec, continue to the tasks. If anything differs, stop and report.**

- **0.1** Confirm the spacing chain on `/basket/` and `/checkout/` (classes above) and that the thank-you page (`is_order_received_page()`) uses the same Theme Builder templates.
- **0.2** Confirm the icon header width (100 px) and the 767/768 px breakpoint; check whether the locked lesson screen ever shows that header (which `get_header()` output it gets).
- **0.3** The My account menu key Przelewy24 registers (expected `p24-one-click`, check the plugin source).
- **0.4** Which selectors in `tbt-shop.css` and `tbt-access-locked.css` set `max-width: 1080px` and font sizes; list them, so the variables in T1/T2 cover all of them.

---

## Tasks

### T1 — Shared size tokens

In `tbt-shop.css` and `tbt-access-locked.css` (same names, same values in both files; each file must work on its own):

```
--tbt-frame-w: 1080px;   /* 1280px ≥1600, 1440px ≥2100 */
--tbt-fs-body: 16px;     /* 17px ≥1600 */
--tbt-fs-small: 14px;    /* 15px ≥1600 */
--tbt-fs-lead: 18px;     /* 20px ≥1600 */
--tbt-fs-h3: 24px;       /* 26px ≥1600 */
--tbt-fs-bar-max: 44px;  /* 52px ≥1600 */
--tbt-pad-card: <today's value>;  /* +10–15 % ≥1600 */
```

Replace the hard-coded `1080px` max widths and the matching font sizes with the variables (Phase 0.4 list). The `@media (max-width: 1120px)` gutter rules become rules based on the gutter decision (5). The locked screen's own breakpoints (860/700/600 px) stay.

### T2 — Top gap and gutters (`tbt-shop.css`)

- Under `body.tbt-shop`, for the Theme Builder body section/row and the page's own section/row that **contain** the frame: `margin-top: 0; padding-top: 0` (sections and rows), with `!important` only where Divi's own rule needs it. Then one gap: `padding-top: 32px` (16 px below 768 px) on the outermost wrapper we control.
- Product page: same idea under the Divi header — the frame's first element sits 32 px below the header.
- Bottom: keep today's bottom spacing (64 px frame padding) so the payment footer doesn't touch the cards.
- Gutters per decisions 2 and 5. Proposed: `body.tbt-shop.et-tb-has-header` (or the selector Phase 0.2 confirms) at `min-width: 768px` → row `padding-left: 124px; padding-right: 24px`, frame `margin: 0 auto`. Without the icon header: 24 px both sides. Phones: 16 px.

### T3 — "Płatność" heading (`includes/shop.php`)

- `tbt_shop_payment_heading()`: always print the element (so AJAX has something to replace) as `<h3 class="tbt-shop-h3 tbt-shop-payment-heading" …>`, with the `hidden` attribute when `! WC()->cart->needs_payment()`.
- Add the same markup to the AJAX fragments: `woocommerce_update_order_review_fragments` → `$fragments['.tbt-shop-payment-heading'] = <markup for the current cart>`. No extra JS if this works; if WooCommerce doesn't swap it, add a small `updated_checkout` handler in `tbt-access.js` instead.
- CSS: `.tbt-shop-payment-heading[hidden] { display: none !important; }` (Divi can override `hidden`).

### T4 — My account menu (`includes/shop.php` or `includes/account-screens.php`, wherever My account filters already live)

`woocommerce_account_menu_items`, priority 99: `unset( $items['p24-one-click'] )` (key from Phase 0.3).

### T5 — Version and changelog

Bump to `0.5.1`. CHANGELOG: one top gap, no overlap with the icon menu, width and text steps for large screens (locked screen + shop), "Płatność" heading only when paying, "Płatności One click" hidden.

---

## Out of scope

- Old downloadable products (mind maps, "Labirynt dźwięków"…): their product pages break with the new template; Mariusz is deleting/unpublishing them. If they return later, that's a separate release.
- Collections as courses (see `specs/TBT-Collections-Courses-NOTES.md`): next release.
- "Lifetime" untick = remove (profile), My account in TBT style, own admin menu, reset-password message, `[wcm_restrict]`, emails, NIP, CAPTCHA.
- Przelewy24 credentials.

## After deploy (Mariusz)

LiteSpeed → **Toolbox → Purge All** (Remove Query Strings stays OFF). Then hard-refresh (Ctrl+F5) on the 4K monitor.

## Acceptance checklist (live)

Test as `hi@` with Personal Productivity in the cart; remove it afterwards. Widths: **375, 768, 1024, 1280, 1720, 2560 px** (browser window or dev tools), plus Mariusz's own 4K monitor at 100 %.

- [ ] **Cart, every width:** breadcrumbs 32 px from the top (16 px on 375); no white band above them.
- [ ] **Cart and checkout, 768–1280 px:** nothing under the left icons; ≥ 24 px clear of them.
- [ ] **1720 px:** frame 1280 px wide, text one step larger; **2560 px:** frame 1440 px. Two columns still line up; nothing stretched or blurred.
- [ ] **375 px:** one column, 16 px side gutters, nothing wider than the screen.
- [ ] **Checkout:** same gap and widths; fields, consents, "Zamawiam z obowiązkiem zapłaty" unchanged.
- [ ] **Checkout, total > 0** (gateway off): "Płatność" + blue "Płatności online są chwilowo niedostępne…".
- [ ] **Checkout, 100 % coupon applied on the checkout page:** "Płatność" disappears without a reload; remove the coupon → it comes back.
- [ ] **Product page (Personal Productivity)** at 1280, 1720, 2560: gap under the header 32 px, width per decision 3.
- [ ] **Locked lesson** (`/black-box-thinking/`) at 1280, 1720, 2560: same widths and text step as the shop; phone layout unchanged.
- [ ] **Thank-you** (a 0 zł test order): same gap and width. Refund the test order and remove the grant afterwards.
- [ ] **My account:** no "Płatności One click".
- [ ] Other pages (home, `/vip/`, a normal lesson, My account) unchanged.
- [ ] PHP error log: no new warnings from `tbt-access`.
