# TBT Access 0.7.0 — "Moje konto" in TBT style

**Repo:** `aparatofan/tbt-access` → **0.7.0** (one PR). `TBT_ACCESS_VERSION = '0.7.0'` + plugin header.
**Prototype (accepted 29 Nov 2026):** project doc `specs/TBT-Access-0.7.0-PROTOTYPE.html` ("Moje konto"). The grey bar at the top ("Kto ogląda?", "Odtwórz słupki") is prototype-only. Names, courses, levels, scores and points are sample data. The simplified tree is the real TBT Hub tree on the site. Course images in the prototype are drawn placeholders; the site uses the product image (A4).
**Data contract:** no option, meta or table changes. New: one transient (`tbt_access_account_links`). No keys or files renamed.
**Site (29 Nov 2026):** WordPress 7.1.5, PHP 8.5, WooCommerce 11.3.1, Divi 4, site language Polish, TBT Access 0.6.0 + TBT Collections 0.3.0 live. Signed-in My account today: an old Divi hero ("THE BLUE TREE ADMIN PAGE / MY DASHBOARD / Everything about you profile…"), WooCommerce's default menu and pages, the 0.4.x "Dostęp do platformy" and "Twoje kursy" boxes on the dashboard, a red "Delete Account" link (plugin Delete Me, `[plugin_delete_me]`) under the menu with a browser `confirm()` in English, an orange "Potwierdź swój adres email…" bar on Zamówienia, and a "Learning history" menu item that links to `/my-learning-history/`.

*Written 29 Nov 2026 from Mariusz's decisions.*

---

## Why

The signed-out screens (0.2.0), the locked lesson (0.4.3) and the shop (0.5.x) are already in TBT style. The signed-in "Moje konto" is the last screen in the old look. It should become the learner's and the teacher's home: their courses, their level, their latest results and points, and — for a teacher — their students. Everything else (orders, billing details, account details) gets the same calm TBT look.

## Locked decisions

1. **All of "Moje konto" in Polish** (dashboard included). Everything about money stays Polish anyway. Admin stays English.
2. **Dashboard = the learner's home** (option A plus Mariusz's additions): Moje kursy (tiles with images), Mój poziom (animated skill bars), Moje wyniki (last 3), Moje punkty (balance), Moi uczniowie (teachers), Dostęp do platformy. **Each card appears only when it has data**, except "Moje kursy", which is always there (with an empty state).
3. **Data comes from the plugins that already own it**, read-only: level and skills from TBT Students, results from TBT Results, points from TBT Points, courses and grants from TBT Access. Nothing is written to them. Every call is guarded (`class_exists()` / `method_exists()` + `try/catch`), so a missing or inactive plugin only hides its card.
4. **Menu:** two groups. **Konto:** Pulpit, Zamówienia, Pobrania (only when the user has downloads), Dane do faktury, Dane konta i hasło. **Nauka:** Moi uczniowie (teachers), Moje wyniki, Moje punkty, Historia nauki. These link to the existing pages; each appears only when its page exists. **Wyloguj się** at the bottom.
5. **Dane do faktury** = billing only; no shipping address.
6. **Usuń konto** moves from the red English link under the menu to a small link at the bottom of "Dane konta i hasło", with a Polish confirmation on the page (no browser `confirm()`). It still uses the Delete Me plugin.
7. **No reward progress bar.** TBT Points has no rewards yet (0.2.0 not built). The points card shows the balance and "+N w tym tygodniu".
8. Header bar, cards, buttons, fonts and widths as in the shop (0.5.x): same tokens and classes where they exist.

---

## Phase 0 — read-only, then stop and report

No code until Mariusz and Claude have read the report. Where something can only be seen in the database, write the SQL for Mariusz (database `serwer135893_bluetree`, prefix `wp_`, every query starts with `USE serwer135893_bluetree;`). Test account: `hi@thebluetree.pl` (user 3024, no courses, expired platform pass).

- **0.1 The My account page content.** The page's `post_content` (Divi layout): every section and shortcode in it. Expected: the "MY DASHBOARD" hero, `[woocommerce_my_account]`, `[plugin_delete_me]`. Report anything else, because A1 replaces the whole content for signed-in users as 0.2.0 does for signed-out ones.
- **0.2 Menu items.** `wc_get_account_menu_items()` for user 3024 and for an administrator: every key and label, and **which plugin or snippet adds each non-WooCommerce item** (especially "Learning history").
- **0.3 Hooks on the account screens.** Every callback on `woocommerce_account_dashboard`, `woocommerce_before_account_navigation`, `woocommerce_after_account_navigation`, `woocommerce_account_content`, `woocommerce_before_account_orders`, `woocommerce_account_edit-address_endpoint`, `woocommerce_edit_account_form*` (with file and priority). Our dashboard template does **not** fire `woocommerce_account_dashboard` (A5); say whether anything besides TBT Access's two callbacks would be lost.
- **0.4 The orange bar on Zamówienia** ("Potwierdź swój adres email, żeby sprawdzić poprzednie zamówienia i powiązać je ze swoim kontem."): where it comes from (WooCommerce feature, plugin, snippet) and the cleanest way to hide it on My account only.
- **0.5 Delete Me.** Plugin version; the function that builds the delete link (`plugin_delete_me`, `plugin_delete_me_nonce`) and the nonce action; what happens on that request (immediate deletion? redirect where? any extra server-side confirmation?); whether its settings (e.g. which roles may delete) must be respected — they must. Report whether we can get the URL from a plugin function or must rebuild it the same way.
- **0.6 The pages to link.** The published pages that hold `[tbt_students]`, `[tbt_my_results]`, `[tbt_my_points]`, and the Learning history page (`/my-learning-history/`): ID, slug, and the shortcode the Learning history page uses.
- **0.7 Plugin APIs used (versions live).** Confirm these exist with these signatures: TBT Students `TBT_Students::get_level()`, `TBT_Students::get_skills()`, `TBT_Students_DB::get()`, `TBT_Students_DB::for_teacher()`, `TBT_Students_DB::valid_levels()`, capability `tbtstu_manage`; TBT Results `TBTR_Access::scope()`, `TBTR_Query::page()`, `TBTR_Format::tool_label()`; TBT Points `TBTP_DB::table_exists()`, `TBTP_DB::balance()`, `TBTP_DB::history()`, `TBTP_DB::earned_since()`. Report the live version of each plugin and of TBT Notes (Results needs it).
- **0.8 `tbt-shop.css` on the account screens.** Which rules key on `body.tbt-shop`, `.tbt-shop-frame`, `.tbt-shop-body` (top gap, left gutter under the icon menu, frame width tokens, notices, bar). Report whether adding the body classes `tbt-shop tbt-shop--account` and the `.tbt-shop-frame` wrapper on My account is safe, and anything that would misfire there (e.g. hiding `.et_pb_post_title`).
- **0.9 Shipping.** Whether shipping is enabled (`woocommerce_ship_to_countries`, `wc_shipping_enabled()`) — the shipping address shows on Adresy today.
- **0.10 WooCommerce templates.** The `@version` of WooCommerce 11.3.1's `myaccount/navigation.php`, `dashboard.php`, `orders.php`, `downloads.php`, `form-edit-address.php`, `form-edit-account.php`. Our overrides carry these versions in their headers.

---

## Tasks

### A1 — Screen, frame and assets (`includes/account.php`, new)

- **Account screen** = signed in **and** `is_account_page()` (all endpoints except `customer-logout`). Helper `tbt_access_is_account_screen()`.
- **Content:** extend the 0.2.0 approach (`tbt_access_account_content()`, `the_content` at 999, the same once-per-request and `wp_head`/excerpt guards). On the account screen the page content becomes:
  `<div class="tbt-shop-frame tbt-account">` + `tbt_shop_frame_top( … )` + `<div class="tbt-shop-body">` + `do_shortcode( '[woocommerce_my_account]' )` + `</div></div>`.
  The Divi hero and the `[plugin_delete_me]` output go with the old content.
- **Header bar** (reuse `tbt_shop_frame_top()`): eyebrow `THE BLUE TREE · MOJE KONTO`; crumbs `Strona główna / Moje konto` (on the dashboard) or `Strona główna / Moje konto / {screen}`; title and line per screen:

  | Screen | Title | Line |
  |---|---|---|
  | Pulpit | Moje konto | Twoje kursy, poziom i postępy w jednym miejscu. |
  | Zamówienia | Zamówienia | Moje konto |
  | view-order | Zamówienie nr {number} | Moje konto |
  | Pobrania | Pobrania | Moje konto |
  | Dane do faktury | Dane do faktury | Moje konto |
  | Dane konta i hasło | Dane konta i hasło | Moje konto |

- **Body classes** `tbt-shop tbt-shop--account tbt-account`, as cleared in 0.8. `tbt_shop_screen()` is **not** changed: no shop gettext table, no shop hooks run here. The account screens are already Polish through the site language.
- **Assets** (account screen only): the same Google Fonts URL and `tbt-shop.css` as the shop, `tbt-tree` when registered, new `assets/tbt-account.css` (depends on `tbt-shop`) and `assets/tbt-account.js` (footer, no jQuery, about 60 lines). Versions via `tbt_access_asset_version()`.
- **Layout** (prototype): menu 240 px on the left (sticky from 861 px), content on the right, 32 px gap; below 861 px the menu becomes one horizontal scrolling row above the content (no group labels, active item underlined). The frame width follows the shop tokens (`--tbt-frame-w`).
- **Texts:** all customer-facing strings of this release in one array, `tbt_access_account_text( $key )`, as `tbt_shop_text()` does.

### A2 — Menu (`templates/myaccount/navigation.php` override)

- Served by the existing `woocommerce_locate_template` pattern, only on the account screen.
- **Group "Konto"** — built from `wc_get_account_menu_items()`, keeping only these keys, in this order, with these labels and the prototype's icons:
  `dashboard` → **Pulpit**; `orders` → **Zamówienia**; `downloads` → **Pobrania** (only when `wc_get_customer_available_downloads( $user_id )` is not empty); `edit-address` → **Dane do faktury** (links straight to `…/edit-address/billing/`); `edit-account` → **Dane konta i hasło**. Any other key (Phase 0.2) is left out of the menu; its endpoint is not disabled. The 0.5.1 Przelewy24 rule stays.
- **Group "Nauka"** — links to other pages, each with a small `→`, each only when its page is found (A3): **Moi uczniowie** (also needs `current_user_can( 'tbtstu_manage' )`), **Moje wyniki**, **Moje punkty**, **Historia nauki**.
- **Wyloguj się** last, under a divider, muted (`customer-logout` URL with its nonce, as WooCommerce builds it).
- Current item: `aria-current="page"`, blue tint + left bar (prototype). `<nav aria-label="Moje konto">`.

### A3 — Page links

- `tbt_access_account_links()`: `['students' => url, 'results' => url, 'points' => url, 'history' => url]`, each `''` when not found. Found by: the first published page whose content contains `[tbt_students`, `[tbt_my_results`, `[tbt_my_points`; Learning history by what Phase 0.6 reports (slug or shortcode).
- Cached in the transient `tbt_access_account_links` (12 h); deleted on `save_post_page`, `deleted_post` and `trashed_post` for pages.
- Filter `tbt_access_account_links` so Mariusz can override a URL in a snippet if ever needed.

### A4 — Dashboard data (`includes/account.php`)

One function per card; each returns `null` when the card is hidden. All in `try/catch`, logging through `tbt_access_log()`.

1. **Greeting.** `Cześć, {first name}!` (fallback: display name). Line under it:
   - no course, no level, no results, no points, no students: the heading becomes `Witaj w The Blue Tree!` and the line `Twoje konto jest gotowe. Zacznij od kursu albo darmowej lekcji.` (whatever the platform grant; the access notice below still shows)
   - otherwise, teacher (has `tbtstu_manage` or an active platform grant): `Twoje kursy, dostęp i uczniowie w jednym miejscu.`
   - everyone else: `Miło Cię widzieć. Oto, co słychać na Twoim koncie.`
2. **Dostęp do platformy.** The 0.4.x logic of `tbt_access_account_pass_line()` (active → `Dostęp do platformy: do {date}` + **Przedłuż**; lifetime → `bezterminowy`, no link; expired → red `Dostęp do platformy wygasł {date}` + **Odnów**), in the new notice style (blue or red, left bar), "Dostęp do platformy:" in bold.
3. **Moje kursy** (always shown).
   - Courses = every key in `tbt_access_courses()` the user holds (`tbt_access_has_grant()`), in registry order (as 0.4.x `tbt_access_account_courses()`).
   - **Tile:** image, name (Roboto Slab), meta `{N} lekcja/lekcje/lekcji · bezterminowo` or `· do {date}` (Polish plural, `tbt_shop_lesson_count()`; no count when 0), `Przejdź do kursu →`. The whole tile is the link, to `tbt_access_course_url( $key )` (course home, as in 0.6.0). No URL → tile not linked, no "Przejdź do kursu".
   - **Image:** the featured image of the course's product (`tbt_access_course_product( $key )`, size `medium_large`, 16:9 `object-fit: cover`, `alt=""`, `loading="lazy"`). No product or no image (e.g. hand-granted courses such as Lessons with Lucy) → a TBT-blue gradient with `assets/tbt-tree-white.svg` centred.
   - Heading row: **Moje kursy** and, when the user has at least one course, `Zobacz wszystkie kursy →` (`tbt_shop_courses_url()`).
   - **Empty state** (dashed card): `Nie masz jeszcze kursu.` / `Każdy kurs to kilkadziesiąt lekcji z ćwiczeniami i nagraniami, z dostępem bez limitu czasu.` + **Zobacz kursy** (`tbt_shop_courses_url()`) + **Wypróbuj darmową lekcję** (`tbt_shop_try_url()`; left out when empty).
4. **Mój poziom** — shown when TBT Students is active and `TBT_Students::get_level( $user_id )` is not `''`.
   - Pill `Ocenia Twój nauczyciel`.
   - **Badge:** blue circle with the level (`B1.5`) and `poziom` under it.
   - **Name and description** by band (the level's first two characters):

     | Band | Name | Description |
     |---|---|---|
     | A0 | A0 · początkujący | Znasz pierwsze słowa i zwroty. Każda lekcja to teraz duży krok naprzód. |
     | A1 | A1 · podstawowy | Rozumiesz i używasz prostych zwrotów o sobie, rodzinie i codziennych sprawach. |
     | A2 | A2 · niższy średnio zaawansowany | Radzisz sobie w prostych, codziennych sytuacjach: zakupy, praca, krótka rozmowa. |
     | B1 | B1 · średnio zaawansowany | Rozumiesz główne myśli rozmów i tekstów na znane tematy. Radzisz sobie w podróży i opowiadasz o swoich doświadczeniach i planach. |
     | B2 | B2 · wyższy średnio zaawansowany | Rozmawiasz płynnie i swobodnie, rozumiesz dłuższe teksty i dyskusje, także w swojej dziedzinie. |
     | C1 | C1 · zaawansowany | Mówisz płynnie i precyzyjnie, także w pracy i na studiach. Rozumiesz długie, trudne teksty i to, co powiedziane między wierszami. |
     | C2 | C2 · biegły | Rozumiesz praktycznie wszystko, co słyszysz i czytasz, i wyrażasz się swobodnie, z niuansami. |

     A level ending in `.7` adds a green line: `Jesteś już blisko poziomu {next band}.` (B1.7 → B2).
   - **Five bars**, in this order, labels and icons as the prototype: `listening` Słuchanie, `reading` Czytanie, `spoken_interaction` Rozmowa, `spoken_production` Wypowiedź ustna, `writing` Pisanie (`TBT_Students::get_skills()`). Bar width = `(index + 1) / 25` of the 25-step scale (`TBT_Students_DB::valid_levels()`; fallback: the same list as a constant here). Value at the right in Roboto Mono. Unset skill → grey label and icon, empty track, value `—`.
   - **Scale** under the bars: `A1 A2 B1 B2 C1 C2`, each label's right edge at its band's position.
   - Footer: `Zaktualizowano {date}.` (`TBT_Students_DB::get()->updated_at`, site time zone, `tbt_access_pl_date()`; left out when not available) and, only when a skill is unset, `Kreska „—” znaczy, że tej umiejętności jeszcze nie oceniono.`
   - Screen readers: each bar has a visually hidden `{label}: {value}` (or `nie oceniono`); the drawn track is `aria-hidden`.
5. **Moje wyniki** — shown when `TBTR_Access::scope( $user_id, 'student' )` is not null and returns rows.
   - The 3 newest rows of `TBTR_Query::page( $scope, [], 1 )`. Row: title (`object_title`, fallback the tool label) in Roboto Slab; under it a pill with `TBTR_Format::tool_label( tool )` and the date; at the right the score in Roboto Mono: `{score}/{score_max}` when both are set, `{score}` when only the score is set, otherwise green `✓ ukończone`.
   - Date: `dziś`, `wczoraj`, `{d} {month genitive}` (same year), `{d} {month} {year}` (earlier years); site time zone.
   - Heading link `Zobacz wszystkie wyniki →` (results page; left out when not found).
6. **Moje punkty** — shown when `TBTP_DB::table_exists()` and the user has at least one row (`TBTP_DB::history( $user_id, 1, 1 )`).
   - Big number `TBTP_DB::balance()` in Roboto Mono, blue, `punkt/punkty/punktów` (Polish plural) beside it; line `Zdobywasz je za lekcje, testy, fiszki i prace domowe.`
   - Green pill `+{N} w tym tygodniu` when `TBTP_DB::earned_since( $user_id, Monday 00:00 site time, converted to UTC 'Y-m-d H:i:s' ) > 0`.
   - Button **Moje punkty** (points page; left out when not found).
7. **Moi uczniowie** — shown when `current_user_can( 'tbtstu_manage' )` and `TBT_Students_DB::for_teacher( $user_id )` is not empty.
   - Heading `Moi uczniowie · {N}` + `Zobacz wszystkich →` (students page).
   - The 6 most recently added (`created_at` desc): name + level pill (Roboto Mono; `—` when none); left stripe colour `user_id % 3` → `#660000`, `#663366`, `#006600` (the TBT Students rule).
   - Line `Ostatnio dodani. Poziomy i profile ustawiasz na stronie „Moi uczniowie”.`

### A5 — Dashboard template (`templates/myaccount/dashboard.php` override)

- Order: greeting → Dostęp do platformy → Moje kursy → Mój poziom (full width) → row **Moje wyniki | Moje punkty** (1.5 : 1; when only one is shown it takes the full width; one column below 1000 px) → Moi uczniowie.
- The template only renders what A4 returns (no queries in the template).
- It does not fire `woocommerce_account_dashboard` (unless Phase 0.3 finds something that must stay). In `includes/restrict.php` and `includes/grants.php`, **remove** the two `add_action( 'woocommerce_account_dashboard', … )` lines and the two functions (`tbt_access_account_courses()`, `tbt_access_account_pass_line()`); their logic moves to A4. `tbt_access_enqueue_pass_style()` keeps only what the checkout note needs.

### A6 — Animation (`assets/tbt-account.js`, `assets/tbt-account.css`)

- Server-side, each bar's fill carries its final width as `style="--w: 64%"`. CSS: `.tbt-acct-bar__fill { width: var(--w) }`. With JS, the script adds `tbt-account--js` to the frame first; then `.tbt-account--js .tbt-acct-bar__fill { width: 0 }`, and the bars grow when the script adds `is-grown` to each bar: staggered 140 ms, 1.1 s `cubic-bezier(.22,1,.36,1)`; the value fades in after its bar. Without JS everything is simply shown.
- Points: the number counts up from 0 in 1 s (ease-out), from the final value already printed in the HTML.
- Runs once on page load, only when the card is on screen (`IntersectionObserver`, threshold 0.3; without it, at once).
- `prefers-reduced-motion: reduce` → no animation; final state at once.

### A7 — Zamówienia (`templates/myaccount/orders.php` override)

- One card per order (prototype): `Nr {number} · {date}` (Roboto Mono, muted), the products (first product name; with more, `{first} i jeszcze {n}`), the total, the status pill, **Szczegóły** (ghost button → `view-order` URL). Status pill colours: processing/completed green, pending/on-hold blue, failed red, refunded/cancelled grey; label = `wc_get_order_status_name()` (already Polish).
- Pagination as WooCommerce's (`Nowsze` / `Starsze` buttons, same URLs).
- **Empty state** (dashed card): `Nie masz jeszcze zamówień.` / `Tu zobaczysz każdy zakup, jego status i fakturę.` + **Zobacz kursy**.
- Hide the orange email-confirmation bar on My account only, as found in Phase 0.4.
- `view-order`: no template override; restyle only (CSS: cards, tables, notices in TBT style).

### A8 — Pobrania (`templates/myaccount/downloads.php` override)

- A list card: product name (bold) + file name (muted), **Pobierz** (ghost button → `download_url`). `access_expires` shown as `do {date}` when set. Empty: `Nie masz plików do pobrania.` (the menu item is hidden in that case anyway).

### A9 — Dane do faktury

- `/edit-address/` (no type) → 302 to `/edit-address/billing/` for signed-in users. `woocommerce_my_account_get_addresses` keeps only `billing`.
- On the account screen: the shop's address-field rules (`tbt_shop_address_fields()`: labels, order, `address_2` and `state` removed, postcode placeholder) and `tbt_shop_form_field_html()`; `woocommerce_billing_fields` removes `billing_phone` and `billing_email` on this form only (the account e-mail is edited in "Dane konta i hasło"; stored billing values are not touched).
- Template `myaccount/form-edit-address.php` override: heading `Dane do faktury`, line `Użyjemy ich przy następnym zamówieniu.`, one card with the fields in the prototype's 2-column grid, button **Zapisz** (WooCommerce's `save_address` button name, nonce and hidden fields unchanged).

### A10 — Dane konta i hasło (`templates/myaccount/form-edit-account.php` override)

- Keep every field name, the nonce, `action`, and the `woocommerce_edit_account_form_start`, `woocommerce_edit_account_form`, `woocommerce_edit_account_form_end` hooks.
- Card 1 **Twoje dane:** Imię, Nazwisko (two columns), Wyświetlana nazwa + hint `Tak zobaczą Cię nauczyciel i inni uczniowie.`, E-mail.
- Card section **Zmiana hasła** + line `Zostaw puste, jeśli nie chcesz zmieniać hasła.`: Obecne hasło (full width), Nowe hasło, Powtórz nowe hasło. Button **Zapisz zmiany** (`save_account_details`).
- **Usuń konto** (only when Delete Me is active and allows this user, per Phase 0.5): under the form, a row `Chcesz zamknąć konto?` + red text button **Usuń konto**. It opens (a `<details>` element, so it works without JS) a red-bordered panel: `Usunąć konto?` / `Stracisz dostęp do kursów, wyników i punktów. Tego nie da się cofnąć.` + red **Tak, usuń konto** (Delete Me's URL, built as Phase 0.5 found) + ghost **Anuluj** (closes the panel; JS). No `onclick="confirm(…)"`.

### A11 — Styles (`assets/tbt-account.css`)

- Classes prefixed `tbt-acct-`. Shop tokens and components reused (`tbt-shop.css`); nothing in `tbt-shop.css` or `tbt-access-locked.css` changes unless Phase 0.8 asks for a scoped fix.
- WooCommerce notices on the account screens (`.woocommerce-message`, `-info`, `-error`) look like the shop's notices (green / blue / red, left bar), Divi's orange `!important` overridden here only.
- Form fields as the shop (`#F0F5FE` fill, 12 px radius, blue focus ring), labels 14 px 500, no italics.
- Widths: from 1600 px the same step-up as the shop (0.5.1 tokens). Tablet and desktop are the target; phones must not break (one column, horizontal menu, bar labels 118 px, icons hidden under 600 px).

### A12 — Version and changelog

`TBT_ACCESS_VERSION = '0.7.0'`, plugin header; CHANGELOG entry in the 0.6.0 style (what changed, files, what was removed, "After deploy").

---

## Out of scope

- The pages Moje wyniki, Moje punkty, Moi uczniowie and Historia nauki themselves (only linked).
- Rewards and a "brakuje Ci N punktów" bar (needs TBT Points 0.2.0).
- The view-order template (CSS only), invoices, NIP, order e-mails.
- Free accounts and sign-up.
- Any change to grants, access rules, the shop or the signed-out screens.

## After deploy (Mariusz)

1. Merge the PR (GitHub Actions deploys).
2. LiteSpeed Cache → Toolbox → **Purge All**, then Ctrl+F5.
3. Nothing to set in wp-admin.

## Acceptance checklist (live)

Built-in browser, test account `hi@thebluetree.pl` unless stated.

1. **Moje konto** shows the TBT header bar (no "MY DASHBOARD" hero), the two-group menu, and no red "Delete Account".
2. Test account, as it is today (no course, expired pass): `Witaj w The Blue Tree!`, the red `Dostęp do platformy wygasł …` notice with **Odnów**, the "Nie masz jeszcze kursu." card with both buttons. No level, results, points or students cards.
3. Give the test account a collection course on its profile (Users → Edit → TBT Access): the tile appears with the product image, lesson count, `bezterminowo`; clicking it opens the course page. A course with no product shows the blue tree tile.
4. Add the test account as Mariusz's student in TBT Students and set a level and three skills: **Mój poziom** appears; the bars grow on load; two skills show `—` and the footer explains the dash. Set a `.7` level: the green "blisko poziomu" line appears.
5. With results and points on the account (play a Swipe deck as the test account): **Moje wyniki** shows the newest 3 with scores and dates; **Moje punkty** shows the balance, counts up, and shows `+N w tym tygodniu`. Links go to the right pages.
6. As Mariusz (teacher): **Moi uczniowie · N** with the 6 newest students and levels; the menu has **Moi uczniowie**.
7. **Zamówienia:** order cards with Polish status pills; **Szczegóły** opens the order; no orange email bar. Account with no orders: the empty card.
8. **Dane do faktury:** opens the billing form directly; no shipping address; no phone or e-mail field; **Zapisz** saves and shows a green notice.
9. **Dane konta i hasło:** saving the name works; a wrong current password shows a red notice; **Usuń konto** opens the Polish panel; **Anuluj** closes it. (Do not confirm on a real account.)
10. **Pobrania** is in the menu only for an account with downloads.
11. Narrow window (≈ 768 px and ≈ 400 px): menu becomes a horizontal row; nothing overflows. With "reduce motion" on in the OS, the bars appear without animation.
12. Signed out, `/my-account/` still shows the 0.2.0 sign-in screen; shop, checkout and the locked lesson look unchanged.
