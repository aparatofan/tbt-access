# Changelog

## 0.9.0 — 2026-12-04

TBT Access gets its own admin menu: find a person by typing and see everything they hold on one card, or pick a course and see everyone who holds it. Each change saves at once, with Undo. Additive data only: user meta `tbt_access_recent` (on the admin: the last 5 people changed) and one transient per undo (`tbt_access_undo_{admin}_{user}_{key}`, 10 min). Grants keep their shape and are written only through `tbt_access_set()`. No tables, no renamed keys.

- **Menu "TBT Access"** (`includes/admin-screens.php`, new): top level, position 3.2 (after TBT and TBT Register), `dashicons-unlock`, `manage_options`. Items and tabs: **By person** (`admin.php?page=tbt-access`), **By course** (`page=tbt-access-course`), **Courses & settings** (`page=tbt-access-courses`). Shared header "TBT Access" + one-line description + tabs on all three.
- **Courses & settings** is the old **Users → TBT Access courses** screen, unchanged apart from the header (its inner titles are now `h2`). `tbt_access_courses_screen_url()` and the Access check form point at `admin.php`. **Old bookmarks** (`users.php?page=tbt-access-courses…`) redirect to the same query on `admin.php` (`admin_init`, and `admin_page_access_denied` as a backstop).
- **Person search** (`wp_ajax_tbt_access_user_search`, `manage_options` + nonce): every WordPress user, TBT Register's matching rules. Every typed word must match the display name, first name, last name, e-mail or login. Polish letters are folded in the query itself (ą ć ę ł ń ó ś ź ż), so "lukasz" finds "Łukasz" whatever the database collation. People with a name word starting with the first typed word come first. 2 characters minimum, 200 ms debounce, up to 8 results, typed words highlighted, ↑ ↓ (wrap) Enter Esc. Row: name, then *e-mail · login* in grey. The whole user list is never put into the page.
- **By person**: the card shows header (e-mail · login · registered · n active, **Edit user ↗**, **Orders ↗**) and groups **Platform**, **Library**, **Courses on sale**, **Courses given by hand** (exclusive wins over a product), **Older courses (not on sale)**, **Other** (keys no longer defined). Status chips *Lifetime / Until / Expired / No access*; source line from `tbt_access_grant_source_html()`. Actions: **Give · lifetime**, **Until a date…**, **Change…**, **Remove**; platform: **+1 month**, **+12 months** (from the current end while active, else today; end of that day), **Set…**, **Remove**, and **Send reminder now (test)**, which now returns to the card with its message. URL keeps `&user={id}`; **Recently changed** chips under the search.
- **By course**: left column with every key, grouped, with active holder counts. Right card: **Add a person** (the same search; people with an active grant are left out; Lifetime / Until… + date), a client-side filter (Polish-letter folding), and a table of everyone with a grant for the key, **expired included** (new `tbt_access_key_grants()` in `includes/courses.php`), sorted with Polish collation.
- **Writes** (`wp_ajax_tbt_access_admin_grant`, `manage_options` + `edit_user` + nonce): `lifetime`, `until` (dates before today: *"Pick today or a later date."*), `extend` (platform), `remove`, `undo`. Each change goes through `tbt_access_set()` with source `{ type: admin, by }`, is re-read to confirm it stuck (else *"Couldn't save. Nothing was changed."*), redraws only its row and shows a toast with **Undo** for 10 s. Undo writes back only that key's previous grant (orders and source included).
- **Removing a paid course asks first** (active grant whose newest order isn't refunded): *"{name} bought {course} (order #{n}, {total}). Removing access does not refund the order. …"* with **Cancel** / **Remove access**.
- **User profile → TBT Access is read-only**: the active grants (*"Cała biblioteka — lifetime"*, *"Platform pass — until 3 Jan 2027"*, or *None*) and **Manage in TBT Access →**. The profile no longer saves grants (`tbt_access_profile_save()` and its hooks removed).
- New assets `assets/tbt-access-admin.css` and `assets/tbt-access-admin.js` (vanilla), loaded only on the three screens.
- Unchanged: Users list columns and bulk actions, the course registry, enforcement, Access check, Memberships import, reminder emails, order grants, front end.

After deploy (Mariusz): merge, then reload wp-admin (Ctrl+F5). The menu "TBT Access" appears on the left; Users → TBT Access courses is gone (old bookmarks redirect).

## 0.8.0 — 2026-12-04

The `/shop/` page and the top menu move from Code Snippets into the plugin; a discount code box on the checkout. Additive data only: product meta `_tbt_shop_card_text`, `_tbt_shop_card_acc`, `_tbt_shop_card_acc_dark`, `_tbt_shop_card_acc_soft`; option `tbt_access_shop_cards_seeded`. No tables, no renamed keys or files.

- **`/shop/` page** (`includes/shop-page.php`, `assets/tbt-shop-page.css`, both new): ported line for line from snippet 23 "TBT – nowy sklep (/shop/)". Same HTML, `.tbs-*` classes, texts, animations and card order (Menu order, then date). The inline `<style>` block moved verbatim to `tbt-shop-page.css`, loaded only on the shop page. Fonts use the shop's `tbt-shop-fonts` handle (one request). "Masz ten kurs" uses `tbt_shop_holds_product()`, then the old `wc_customer_bought_product()` fallback. If the page fails, the default WooCommerce archive shows and the error is logged.
- **Card text and colours are product fields**: new box **TBT shop card** on Product data → General, for every product: *Shop card text*, *Card accent*, *Card accent (dark)*, *Card accent (soft)* (`#rrggbb`, stored upper-case; invalid = empty + admin notice). Empty text = first two sentences of the short description; empty accent = `--tbt-course-accent` in the description, else `#0859C6`; empty dark = the accent; empty soft = `#F2F7FE`. One-time seed for products 371322, 371354 and 371389 with the snippet's values (empty fields only).
- **Top menu** (`includes/menu.php`, new): ported as is from snippet 25 "TBT – menu główne wg zalogowania i sklepu" (`wp_nav_menu_objects` 20, `primary-menu` only). Guests: Kursy, Sklep, LOGOWANIE. Signed in: the groups, Courses with only the courses they hold (editors see all), Teacher/Student Tools, Log Out; no Sklep. Shop, product, cart, checkout: no Learn English / General Interest / Personal Development. On any error the menu is left unfiltered.
- **Safe switch-over:** while snippet 23 (`tbt_sklep_render()`) or 25 (`tbt_menu_ma_kurs()`) still runs, the plugin's shop page or menu filter stays off. Admins see a notice naming each snippet still active (read from Code Snippets' own record, since snippets don't run in wp-admin).
- **Product pages: no image zoom or full-screen viewer** (from snippet 22; `includes/shop.php`, `after_setup_theme` 100).
- **Checkout: "Masz kod rabatowy?"** in the "Twoje zamówienie" card, under the order list, above "Płatność". Same look and texts as the cart's box. "Użyj" or Enter checks the code (Enter never places the order); the message shows in the box (red/green); a valid code clears the field, refreshes the totals and closes the box. The request sends the billing e-mail, as WooCommerce's own form does. Removing a code: the existing [Usuń] link. The cart box is unchanged. New texts `co_coupon_empty`, `co_coupon_fail`; new CSS block at the end of `assets/tbt-shop.css`.
- **"Kursy" breadcrumb on product pages** (`tbt_shop_courses_url()`) now leads to `/shop/` (falls back to the "Kursy" category, then home).

After deploy (Mariusz): merge; in **Snippets** deactivate 23 "TBT – nowy sklep (/shop/)", 25 "TBT – menu główne wg zalogowania i sklepu" and 22 "TBT – produkt: bez lupy na obrazku" (don't delete them for a week); then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.9 — 2026-12-04

The "Dziękujemy" screen (order received): a thank-you picture, course rows, no "Co dalej?". One new order meta key (`_tbt_shop_new_account`, additive); no options, tables or renamed keys/files.

- **Right column: thank-you picture** (Media Library attachment 372039, decorative, `alt=""`), for paid and waiting orders, not for failed ones. Change it with the `tbt_shop_thanks_image_id` filter (constant `TBT_SHOP_THANKS_IMAGE`). If the attachment is missing, the order card runs full width.
- **Course rows under the two cards** (paid orders only): one row per bought course: the product's square featured image (else the course tile image, else the blue square with the white tree), the course name and **Przejdź do strony kursu** → the course page (same target as the "Moje kursy" tile). Heading "Twój kurs", or "Twoje kursy" for 2+.
- **"Zacznij pierwszą lekcję" removed.** The order card keeps one button: **Moje konto**.
- **"Co dalej?" removed for everyone.** A buyer whose account was created at this checkout gets one blue line in the order card: "Założyliśmy Ci konto i jesteś już zalogowany. Dane do logowania wysłaliśmy na {e-mail}." (signed out: "Założyliśmy Ci konto. …"). Orders from before 0.7.9 show no line.
- **New account flag** (`includes/shop.php`): `woocommerce_created_customer` during checkout processing remembers the new user; `woocommerce_checkout_create_order` writes `_tbt_shop_new_account = yes` when that user is the order's customer. Classic (shortcode) checkout only. With the block checkout the line would not show.
- Removed: texts `ty_start`, `ty_next`, `ty_next_1…3`; helper `tbt_shop_order_course_url()`; CSS `.tbt-shop-next`. New texts: `ty_newacct_in`, `ty_newacct_out`, `ty_course_one`, `ty_course_many`, `ty_course_go`. New CSS block at the end of `assets/tbt-shop.css`.
- Failed orders and orders without a course (pass, files): unchanged apart from the points above.

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.8 — 2026-11-29

Phones only, CSS only (`assets/tbt-shop.css`).

- Bigger text on product pages: description 17 px (first paragraph and buy-card short description 18 px), cards 16 px with 18 px titles, facts 17 px, subheadings 19 px. Line spacing unchanged.
- Titles (buy card `h1`, description `h2`/`h3`) break into even lines with `text-wrap: balance`, so "Better Conversations at Work" splits as "Better Conversations / at Work".

After deploy: LiteSpeed Cache → Purge All.

## 0.7.7 — 2026-11-29

Course product descriptions in the Course Card style (reference: `/better-conversations-at-work/`). CSS only (`assets/tbt-shop.css`, new block at the end); no PHP, no new options.

- **Plain HTML is styled automatically** inside `.tbt-shop-desc` on product pages: `h2` blue capitals with a blue → accent underline that draws itself, `h3` blue capitals with a growing side bar, `ul` as numbered cards (01, 02 …) with a blue → accent top bar (a `<strong>` at the start of an item is the card title), `strong` TBT blue, `em` accent.
- **Optional blocks:** `figure.tbt-course-hero` (wide illustration), `dl.tbt-course-facts` (label/value strip with growing lines: `<div><dt>Lekcje</dt><dd>10 gotowych lekcji</dd></div>`), `p.tbt-course-note`.
- **Accent per course:** terracotta `#C8553D` by default; wrap the description in `<div class="tbt-course" style="--tbt-course-accent:#…">` to change it. A description with that wrapper also runs full width under the gallery and buy card (desktop); other products keep the two-column layout.
- Lines and bars grow on scroll where the browser supports scroll-driven animations; otherwise, and with reduced motion, they are drawn in full.
- Headings inside course descriptions are capitals on purpose (overrides the shop's sentence-case rule only there).
- **Product pages: no blue header bar.** The product image and the buy card already name the product; the buy card title is now the page's `h1` (`includes/shop.php`, `tbt_shop_frame_top()` gets `'bar' => false` on product pages; cart, checkout and account keep the bar). Breadcrumbs stay.
- **Roboto Slab Light (300)** for the long description and the short description in the buy card (short description was Roboto); bold stays 700, in TBT blue. The shop's Google Fonts request now includes Roboto Slab 300.

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.6 — 2026-11-29

The two missing tile images. No files renamed; one new option (`tbt_access_course_images_seeded_2`).

- **Second one-time fill** (`includes/courses.php`, `tbt_access_seed_course_images_2()`), only for courses whose Tile image URL is still empty: Personal Productivity → `tbt-kursy-personal-productivity.jpeg` (by key), Lessons with Lucy → `tbt-kursy-lessons-with-lucy.jpeg` (by course name). Files in `/wp-content/uploads/2026/11/`.
- Personal Productivity's picture now wins over its product image (0.7.5 rule).

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.5 — 2026-11-29

Illustrations on the "Moje kursy" tiles instead of the blue background. No files renamed; one new field in the course record (`image`, additive) and one new option (`tbt_access_course_images_seeded`).

- **Tile image URL** (`includes/courses.php`). New field on **Users → TBT Access courses → Edit course**, with a small preview. When set, it is the tile picture and wins over the product's featured image; empty = product image, else the blue tree (0.7.4 behaviour). An image from the Media Library is printed with `wp_get_attachment_image()` (`medium_large`, srcset); any other http(s) URL as a plain `<img>`. Same 16:9 `object-fit: cover` as before.
- `tbt_access_account_courses_card()` (`includes/account.php`) now takes the picture from the new `tbt_access_course_tile_image()`.
- **One-time fill on deploy** (only empty images, never overwrites; files in `/wp-content/uploads/2026/11/`): Cała biblioteka → `feature-cala-biblioteka.jpeg`, Man and Society → `feature-man-and-society.jpeg`, English for Graphic Designers → `feature-english-for-graphic-designers.jpeg` (by key); Better Conversations → `feature-better-conversations.jpeg`, Private eyes only → `feature-private-eyes-only.jpeg` (by course name).

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5. Check the images on Users → TBT Access courses; any course whose name didn't match is left empty — paste the image's File URL there.

## 0.7.4 — 2026-11-29

Course tiles on "Moje konto" lead to the right pages. No files renamed; one new field in the course record (`url`, additive) and one new option (`tbt_access_course_urls_seeded`).

- **Course page URL** (`includes/courses.php`). New field on **Users → TBT Access courses → Edit course**: where the "Moje kursy" tile ("Przejdź do kursu →") leads. When set, `tbt_access_course_url()` returns it before the automatic guess (product page for a collection course, else the first category). Empty = the 0.7.3 behaviour. Must be http(s); a bad value shows an error and is not saved.
- **One-time fill on deploy.** Empty URLs are set once: Cała biblioteka → `/vip/`, Personal Productivity → `/personal_development/personal-productivity/`, Man and Society → `/general_interest/man-and-society/`, English for Graphic Designers → `/english-for-graphic-designers/` (by key); Lessons with Lucy → `/lessons-with-lucy/`, Private eyes only → `/private-eyes-only/` (by course name). Runs once (`tbt_access_course_urls_seeded`), never overwrites a URL already set.
- The same URL is used wherever `tbt_access_course_url()` was used: the account tiles, and the shop's "start the course" link for courses that are not collection courses. Collection courses still start at their first lesson.

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5. Check the six links on Users → TBT Access courses (edit each course); any course whose name didn't match is left empty — paste its URL there.

## 0.7.3 — 2026-11-29

Clickable student tiles on the teacher's dashboard. No data changes; no files renamed.

- **"Moi uczniowie" tiles link to the students page** (`templates/myaccount/dashboard.php`, `includes/account.php`, `assets/tbt-account.css`). Each tile holds an `<a>` that fills it, to the same URL as "Zobacz wszystkich →" (`tbt_access_account_links()['students']`), with `aria-label` "{imię i nazwisko} – otwórz Moi uczniowie" (new text `students_open`). No students page → plain tiles as before.
- Hover and keyboard focus as the course tiles: lifted 2 px, shadow, border `#B9CCE8`; the coloured left stripe stays. The link has a visible focus ring. With `prefers-reduced-motion: reduce` there is no lift (now also for the course tiles).

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.2 — 2026-11-29

Two menu fixes after testing 0.7.1 live. No data changes; no files renamed.

- **Menu row height below 861 px** (`assets/tbt-account.css`). The site's own CSS gives `nav` `flex: 0 0 260px`; inside the one-column account layout (`flex-direction: column`) that basis became the row's height (260 px, links in the middle). The menu now has `flex: none !important` (basis auto), so the row is as tall as its links.
- **No sticky menu** (`assets/tbt-account.css`, `assets/tbt-account.js`). Divi sets `overflow-x: hidden` on `html` and `body`, which makes `body` the scroll container, so `position: sticky` never worked and the menu scrolled under `#main-header`. The menu is now static at every width; the 0.7.1 script that measured the fixed header and the sticky variables (`--tbt-acct-sticky*`) are removed.

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.1 — 2026-11-29

Fixes after testing 0.7.0 live. No data changes; no files renamed.

- **WooCommerce notices on My account again** (`includes/account.php`). The page's Divi code module holds `[woocommerce_my_account]` and `[plugin_delete_me]`. `the_content` ran them first (do_shortcode, priority 11), which printed the notices and emptied the queue; our filter (999) then threw that output away and rendered the account a second time with no notices, so saving "Dane konta i hasło" / "Dane do faktury" showed neither the green success nor the red errors. Now, on the signed-in account screen, `pre_do_shortcode_tag` returns `''` for those two shortcodes unless our frame is rendering them (`tbt_access_account_rendering()` flag). Signed-out screens (0.2.0) are unchanged (same output as 0.7.0).
- **Sticky menu under Divi's fixed header** (`assets/tbt-account.js`, `assets/tbt-account.css`). The script measures what is fixed at the top (`#wpadminbar`, `#top-header`, `#main-header`, `.et-l--header`), sets `--tbt-acct-sticky-top` to its bottom + 16 px, and re-measures on scroll and resize (Divi shrinks its header on scroll). Without JS the 0.7.0 fallback stays (24 px, 104 px with `et_fixed_nav`).
- **Menu below 861 px is one horizontal scrolling row above the content** (A1). The layout is now mobile-first and no longer relies on `:has()`: PHP adds `tbt-acct-layout` to `.tbt-shop-body` when the menu is printed; up to 860 px the account is one column with the menu as a single row (no group labels, active item underlined); from 861 px the 240 px sticky column. Display, direction, width and position carry `!important` against Divi's and WooCommerce's account styles (floated 30 % / 68 % columns).

After deploy (Mariusz): merge, then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5.

## 0.7.0 — 2026-11-29

"Moje konto" in TBT style and in Polish, for signed-in users (prototype `specs/TBT-Access-0.7.0-PROTOTYPE.html`, Phase 0 `specs/TBT-Access-0.7.0-PHASE0.md`). No option, meta or table changes; one new transient (`tbt_access_account_links`). No keys or files renamed. Data from TBT Students, Results and Points is read-only; every call is guarded (`class_exists()` / `method_exists()` + `try/catch`), so a missing plugin only hides its card. Grants, access rules, the shop and the signed-out screens are unchanged.

- **Screen and frame** (new `includes/account.php`). Account screen = signed in + `is_account_page()`, except `customer-logout` (`tbt_access_is_account_screen()`). The 0.2.0 `the_content` filter (999, once per request, `wp_head`/excerpt guards) now also replaces the signed-in content: the Divi "MY DASHBOARD" hero and the red `[plugin_delete_me]` link go; the page renders `.tbt-shop-frame.tbt-account` + the shop header bar (`THE BLUE TREE · MOJE KONTO`, crumbs `Strona główna / Moje konto / {screen}`, title and line per screen; other endpoints use WooCommerce's own endpoint title) + `[woocommerce_my_account]`. Body classes `tbt-shop tbt-shop--account tbt-account`; `tbt_shop_screen()` unchanged. Assets on the account screen only: the shop's Google Fonts URL, `tbt-shop.css`, `tbt-tree`, new `assets/tbt-account.css` and `assets/tbt-account.js` (footer, no jQuery). All texts in `tbt_access_account_text()`.
- **Layout:** menu 240 px left (sticky from 861 px), content right, 32 px gap; below 861 px the menu is one horizontal scrolling row (no group labels, active item underlined).
- **Menu** (`templates/myaccount/navigation.php`). **Konto:** Pulpit, Zamówienia, Pobrania (only with downloads), Dane do faktury (straight to the billing form, translated slug via `wc_edit_address_i18n()`: `/edit-address/rozliczeniowy/`), Dane konta i hasło — an allow-list over `wc_get_account_menu_items()`; other items ("Learning history", Przelewy24, …) are left out, their endpoints still work. **Nauka:** Moi uczniowie (`tbtstu_manage`), Moje wyniki, Moje punkty, Historia nauki, each with `→`, each only when its page is found. **Wyloguj się** last. `woocommerce_before/after_account_navigation` still fire.
- **Page links** (`tbt_access_account_links()`): first published page with `[tbt_students`, `[tbt_my_results`, `[tbt_my_points`; Historia nauki = slug `my-learning-history`, fallback the newest page with `[wp_customcalendar]` (not the old `/historia-lekcji/`, not `_single`). Page IDs cached 12 h in the transient `tbt_access_account_links`, cleared on `save_post_page`, `deleted_post`, `trashed_post` (pages). Filter `tbt_access_account_links` overrides any URL.
- **Dashboard** (`templates/myaccount/dashboard.php`, data in `tbt_access_account_dashboard_data()`; the template runs no queries and does not fire `woocommerce_account_dashboard`): greeting (`Cześć, {imię}!` / `Witaj w The Blue Tree!` for an empty account; teacher or student line) → **Dostęp do platformy** (blue or red notice with a left bar, Przedłuż / Odnów) → **Moje kursy** (always: tiles with the product's featured image 16:9, else a blue tree tile; `{N} lekcji · bezterminowo|do {data}`; the whole tile links the course home; empty state with Zobacz kursy + Wypróbuj darmową lekcję) → **Mój poziom** (TBT Students level: badge, band name and description, `.7` → "Jesteś już blisko poziomu …", five skill bars on the 25-step scale with A1–C2 ticks, `—` for unset skills, "Zaktualizowano …" from `updated_at` in site time, screen-reader text per bar) → **Moje wyniki | Moje punkty** (1.5 : 1, one column below 1000 px; 3 newest TBT Results rows with score or `✓ ukończone` and `dziś / wczoraj / {data}`; TBT Points balance, `+N w tym tygodniu` since Monday 00:00 site time) → **Moi uczniowie · N** (6 most recently added, level pill, stripe by `user_id % 3`).
- **Animation** (`assets/tbt-account.js`): bars grow from 0 (staggered 140 ms, 1.1 s), values fade in after their bar, points count up in 1 s — once, when the card is 30 % on screen. No JS → final state; `prefers-reduced-motion` → no animation.
- **Zamówienia** (`templates/myaccount/orders.php`): one card per order (number · Polish date, products `{first} i jeszcze {n}`, total, status pill green/blue/red/grey with WooCommerce's status name, **Szczegóły**; pending orders also keep WooCommerce's pay action). **Nowsze / Starsze** pagination (same URLs). Empty: dashed card + Zobacz kursy. All order hooks still fire. WooCommerce 11's "Potwierdź swój adres email…" bar is hidden on My account only (`woocommerce_customer_email_verification_should_show_prompt`). View-order: CSS only.
- **Pobrania** (`templates/myaccount/downloads.php`): list card (product, file, `do {data}`, **Pobierz**).
- **Dane do faktury** (`templates/myaccount/form-edit-address.php`): `/edit-address/` without a type and the shipping form redirect (302) to the billing form; `woocommerce_my_account_get_addresses` keeps billing only. The shop's address rules (`tbt_shop_address_fields()`, `tbt_shop_form_field_html()`) apply; phone and e-mail are removed from this form only (stored values untouched). 2-column grid, **Zapisz** (WooCommerce's `save_address`, nonce and hidden fields unchanged).
- **Dane konta i hasło** (`templates/myaccount/form-edit-account.php`): Twoje dane (Imię, Nazwisko, Wyświetlana nazwa + hint, E-mail) and Zmiana hasła in one card, **Zapisz zmiany**; every field name, the nonce, the action and all WooCommerce hooks kept. **Usuń konto** under the form when Delete Me shows this user a link or form: a `<details>` panel ("Usunąć konto?" …) with **Tak, usuń konto** (Delete Me's own URL, taken from its shortcode output; `rel="nofollow"`, `no-prefetch`) and **Anuluj**; in Delete Me's form mode the panel shows its password form. No browser `confirm()`.
- **Styles** (`assets/tbt-account.css`, classes `tbt-acct-`): WooCommerce notices with a green/blue/red left bar; form fields as the shop; Divi's floated account columns overridden; tables and addresses on view-order in TBT style. `tbt-shop.css` and `tbt-access-locked.css` unchanged.
- **Removed:** the 0.4.x dashboard boxes `tbt_access_account_courses()` (`includes/restrict.php`) and `tbt_access_account_pass_line()` (`includes/grants.php`) with their `woocommerce_account_dashboard` hooks (logic moved to `includes/account.php`). `tbt_access_enqueue_pass_style()` now only styles the checkout note.

After deploy (Mariusz): merge the PR (GitHub Actions deploys), then LiteSpeed Cache → Toolbox → **Purge All** and Ctrl+F5. Nothing to set in wp-admin.

## 0.6.0 — 2026-11-28

Collections as courses. Needs TBT Collections 0.3.0 for the course page and course start; with TBT Collections inactive or older, everything else works as in 0.5.1 (every call into it is guarded). New data only: a `collections` field (term IDs) in each record of the option `tbt_access_courses`; old records read as `[]`. No keys or files renamed. Grants, lifetime, refunds, the product "Grants" setting and the access rules (0.4.0 decision 4) are unchanged.

- **Course record and resolver** (`includes/courses.php`). `tbt_access_normalise_course()` adds `collections`. `tbt_access_resolve_post_courses()` also adds every course whose `collections` contains the post's `tbt_collection` term (collection → course map built once per request; a `WP_Error` throws like categories). Everything built on the resolver — the decision, the offer, the locked screen, lock icons, REST/feed excerpts, the admin-bar note — picks it up. The Access check names the collection: `Work & Career [course-work-career] (collection)`.
- **Course screen** (Users → TBT Access courses → Edit): new **Collections** row under Categories (checkbox per collection with its published lesson count, and which other course uses it). A collection already in another course → error, course not saved (one collection = one course). With TBT Collections inactive: "TBT Collections is not active." and the stored value is kept on save. List: the content column shows collections with published lesson counts. TBT Collections' Collections list gets the **Course** column (`tbtcol_course_column`).
- **Course home vs. course start.** `tbt_access_course_url()` (home): a collection course with a published product → the product page; otherwise unchanged (first category, then extra page/post; a collection course without a product falls back to its first lesson). New `tbt_access_course_start_url()`: a collection course's first published lesson in the collection order; otherwise the same as the home URL. Used: product buy card (owned) and thank-you **Zacznij pierwszą lekcję** → start; My account **Twoje kursy** → home. The locked screen links the product, as before.
- **Product page: "Program kursu"** (`includes/shop.php`, `assets/tbt-shop.css`, prototype `specs/TBT-Access-0.6.0-PROTOTYPE.html`). Only for a product whose grant is a course with a collection holding ≥ 1 published lesson. Spans both columns under the description: meta line `{N} lekcji · poziom {min}–{max} · {F} za darmo` (level part only when lessons have levels; free part only for buyers and F > 0), numbered rows in the collection order. Owner (grant or `edit_others_posts`): every title a link, `Otwórz →`. Buyer: free lessons link with the green **Za darmo** pill; the rest plain title + padlock + `W kursie`, never linked. First 10 rows, then **Pokaż wszystkie {N} lekcji** / **Pokaż mniej**; all rows are in the HTML (rows 11+ `hidden`), and with JS off a `<noscript>` style shows them all and hides the button. Buyers get a closing card (name, `{N} lekcji · dostęp bez limitu czasu`, price, **Dodaj do koszyka** via the same add-to-cart request). Phones (< 600 px): level under the title, state as icon/pill only; rows 44 px min.
- **Levels:** TBT Search Table's rule, implemented here (no dependency): the first post tag named `CEF A1` … `CEF C2` (any case and spacing), else post meta `_tbtlb_level` when it holds one valid level. No level → no pill.
- **Owner card** for collection courses: the buy card becomes the green **Masz ten kurs** card (`Wszystkie {N} lekcji jest otwartych. Kurs znajdziesz też w „Moje konto → Twoje kursy”.`, Polish plural), **Zacznij od lekcji 1** (start URL) and **Moje konto**; header subline `Ten kurs jest na Twoim koncie.`; no closing card, no price. Category courses keep the 0.5.x owned notice.
- **Buy card for collection courses:** `{N} lekcji z ćwiczeniami i nagraniami`; when there are free lessons, `{F} lekcje/lekcji możesz wypróbować za darmo` replaces the "Moje konto" fact. Below the card: `Zobacz program kursu` (`#program`) · `Wypróbuj darmową lekcję` (first free lesson in the collection order; fallback the 947 rule).
- **Lesson count** (`tbt_shop_lesson_count()`): includes collection lessons; the transient key includes the course's collections and their `tbtcol_order`, so a lesson joining or leaving updates the count at once.
- **Collection archive:** `/collection/<slug>/` redirects (302) to the course's product page when the collection is in a course with a published product. Editors (`edit_others_posts`) still see the archive; no product → archive unchanged.
- **Profile Lifetime fix** (`includes/grants.php`): a lifetime grant with **Lifetime** unticked and no date is removed (same as Remove); unticked with a date sets that date (end of day). New line under lifetime rows: "Untick Lifetime and leave the date empty to remove access."

After deploy (Mariusz): merge TBT Collections 0.3.0 first, then this; LiteSpeed → Toolbox → Purge All after each.

## 0.5.1 — 2026-11-28

The sales funnel fits every screen, from a phone to a 4K monitor, plus two shop fixes. No new meta or option keys; no files renamed. Texts, legal texts, snippets, Theme Builder layouts, grants and order handling are unchanged.

- **One top gap** (`assets/tbt-shop.css`). Cart, checkout and thank-you: the Theme Builder body section/row and the page's own Divi section/row that contain the frame (`:has(.tbt-shop-frame)`, only under `body.tbt-shop`) lose their top margin/padding (about 230 px before), and the Theme Builder row that only holds the hidden page title is hidden. The frame sets one gap above the breadcrumbs: **32 px**, **16 px** below 768 px. Product page: Divi's container top padding is gone too; the breadcrumbs sit 32 px under the header. Bottom spacing (64 px) unchanged.
- **Never under the left icon menu.** With the Theme Builder header (`body.et-tb-has-header`, from 768 px) the content keeps a left gutter of at least 124 px (100 px icon column + 24 px). On wide screens the frame stays centred in the viewport; when that would overlap, it shifts right instead. Without the icon header: 24 px gutters from 768 px; phones 16 px. Replaces the old `max-width: 1120px` gutter rules.
- **Width and text grow with the screen** (shop screens and the locked lesson, `assets/tbt-access-locked.css`). Shared tokens with the same names and values in both files: `--tbt-frame-w` 1080 px (< 1600 px), 1280 px (1600–2099 px), 1440 px (≥ 2100 px); from 1600 px body 16 → 17 px, small 14 → 15 px, 18 → 20 px, 24 → 26 px, bar title max 44 → 52 px, buttons and the other sizes one step with them, card padding and gaps +12 %. CSS custom properties only, no `zoom`/`transform`. Phones and laptops keep today's sizes. The locked screen's own breakpoints (860/700/600 px) stay.
- **"Płatność" only when there is something to pay** (`includes/shop.php`). The heading is printed with `hidden` when `WC()->cart->needs_payment()` is false, and is sent as an `update_order_review` fragment, so a coupon applied or removed on the checkout page shows or hides it without a reload. With the total above 0 zł and no gateway, the heading stays with the blue "Płatności online są chwilowo niedostępne…" notice.
- **"Płatności One click" hidden** from the My account menu (`woocommerce_account_menu_items`, priority 99; key `p24-one-click`, or any `p24…one-click` key). The endpoint itself is not disabled.

After deploy (Mariusz): LiteSpeed → Toolbox → Purge All (Remove Query Strings stays OFF), then hard-refresh (Ctrl+F5).

## 0.5.0 — 2026-11-28

The shop in TBT style and in Polish: single product, basket, checkout (with the order-pay page) and order received. Prices, products, grants, order handling, the 0.3.0 rules (grant on payment, account required, refunds) and every legal text are unchanged. No new meta or option keys.

- **Shared frame** (`includes/shop.php`, `assets/tbt-shop.css`). Only on these screens (`body.tbt-shop tbt-shop--{product|cart|checkout|thanks}`): Polish breadcrumbs, then the 0.4.3 header bar (same classes and values, copied into `tbt-shop.css`, so the locked screen does not change) with TBT Hub's tree when Hub is active. 1080 px; white cards with a 1 px `#D8E3F0` border, the featured card with a 2 px blue border; Roboto Slab headings in sentence case; pill buttons. Cart, checkout and thank-you: the `[woocommerce_cart]` / `[woocommerce_checkout]` output is wrapped in the frame and the Theme Builder page title (`.et_pb_post_title`, `.entry-title`) is hidden. Theme Builder layouts, the site menu and the payment-logo footer are not touched. Grids follow the frame's own width (container queries), because the frame sits inside Divi's row.
- **Notices:** success green, info blue, error red, each with an icon. Overrides Divi's `!important` orange on these screens only.
- **Product page** (hooks + CSS, no template): gallery and description left, buy card right (kicker, name, short description, ticked facts, price, **Dodaj do koszyka**). Variants: course (`83 lekcje z ćwiczeniami i nagraniami`, lifetime, "Moje konto"), pass (duration, teacher tools), downloadable materials ("Materiały do pobrania"), and **"Masz już ten kurs"** with **Przejdź do kursu** for a signed-in customer who holds the course. "Wypróbuj darmową lekcję" (newest open lesson in 947) under course cards. No "Description" tab title, category/tag meta, related products, upsells or sale badge; Divi's sidebar is hidden on product pages.
- **Basket** (plugin templates `cart/cart.php`, `cart/cart-totals.php`, `cart/cart-empty.php`): a line card per item without a quantity field, **Usuń** (AJAX; "Cofnij" restores), the summary card with the coupon in "Masz kod rabatowy?" (inside the cart form, as cart.js requires), "Do zapłaty", **Przejdź do kasy**, "← Wróć do kursów" (product category "Kursy", else home). Empty basket: "Twój koszyk jest pusty." + **Zobacz kursy**. Added-to-basket notice: "Dodano do koszyka: {name}." Cross-sells off.
- **Checkout:** steps row; blue guest notice linking to the TBT sign-in with a return to checkout (WooCommerce's inline login toggle and the checkout coupon form are removed); two field cards (`checkout/form-billing.php`): Imię, Nazwisko, E-mail (+ hint) / Ulica i numer, Kod pocztowy (`00-000`), Miejscowość, Firma "(opcjonalnie – jeśli chcesz fakturę na firmę)". **Removed:** address line 2, state, order notes (and phone, which the theme already removes). With Poland as the only selling country the country shows as one line "Kraj: Polska."; until then the country select stays. Order card with lines and "Do zapłaty" (`checkout/review-order.php`). `checkout/payment.php` is **not** overridden: payment methods become tiles, the privacy line, the consents, the terms box and **Zamawiam z obowiązkiem zapłaty** keep their exact texts and are only restyled. No payment method: "Płatności online są chwilowo niedostępne. Napisz do nas: hi@thebluetree.pl." (blue). Validation: red notice group, red borders and inline messages, in Polish. The classic form (`form.checkout`, `#place_order`, field names, nonces, `update_order_review`) is unchanged.
- **D1:** the 0.3.0 checkout note ("Kurs jest przypisany do konta…") is no longer printed; the guest notice replaces it. The account-required rule stays.
- **Thank-you** (`checkout/thankyou.php`): paid → "{product} jest już na Twoim koncie" (or "Twoje zakupy…"), overview tiles (number, Polish date, total, payment), **Zacznij pierwszą lekcję** (first course in the order) + **Moje konto**, download links for files, "Co dalej?". Pending/on-hold → "Czekamy na potwierdzenie płatności". Failed → red notice + **Zapłać ponownie** + **Moje konto**. Gateway hooks (`woocommerce_before_thankyou`, `woocommerce_thankyou_{gateway}`, `woocommerce_thankyou`) stay; WooCommerce's own order-details table is replaced by the overview.
- **Polish strings (T6):** a `gettext` / `gettext_with_context` / `ngettext` table for the `woocommerce` domain at the top of `includes/shop.php`, active only on these screens and their wc-ajax requests (`update_order_review`, `checkout`, `apply_coupon`, `remove_coupon`, `remove_from_cart`, `add_to_cart`, `get_cart_totals`, `update_shipping_method`; never `get_refreshed_fragments`). Keys are WooCommerce's original US-English texts. Admin, e-mails and other pages keep English. All our own texts are in one array (`tbt_shop_text()`).
- **T7b, child-theme hooks taken over** (functions.php not edited; found by callback name on any hook):
  - `webtoffee_custom_redirect_after_purchase` (order received → /welcome/) is unhooked (**D4**), so the thank-you screen shows.
  - `sv_disable_repeat_purchase` (blocked buying anything twice, used the deprecated `$product->id`) is unhooked and replaced (**D5**): a course or the library the signed-in customer holds (active grant) is not purchasable; passes and products without a TBT Access grant stay purchasable. Adding a held course anyway says "Masz już kurs „…” – znajdziesz go w „Moje konto”."
- Code Snippets are not edited; "TBT – kasa: przycisk i zgody" keeps printing its consents, terms text and button.

After deploy (Mariusz): WooCommerce → Settings → General: sell to **Poland** only, **disable shipping**, default customer location Poland; tick **Sold individually** on each course and pass; purge LiteSpeed CSS/JS optimisation (Remove Query Strings stays OFF).

## 0.4.3 — 2026-11-28

A new locked-lesson screen. Access rules are unchanged. No new keys.

- **New layout.** The 0.4.2 screen reused the sign-in layout (half-screen blue panel, the lesson squeezed into a narrow column with a cropped, greyed image). Now:
  - **← Wróć do strony głównej**, then the **TBT header bar** as on `/swipe/` ("HT Header tree"): rounded bar, blue-to-white gradient, "THE BLUE TREE", the course name ("Biblioteka" on B and on a lesson in two courses), one line, and **TBT Hub's animated tree** (`[tbt_tree]`, blooms on load). The plugin draws the bar itself; only the tree comes from Hub. Hub inactive: no tree, texts only.
  - **1080 px wide**, two columns: the lesson on the left (sticky on desktop), the offer on the right. One column below 860 px; below 700 px the tree sits under the header text.
  - **The lesson:** the featured image whole, in its own proportions and in colour (portrait images up to 420 px wide), with a "Lekcja w kursie" / "Lekcja z biblioteki" pill; "LEKCJA"; the title as `<h1>`; the post's **manual excerpt** as plain text (no excerpt → no description, never an auto-excerpt).
- **Offer rules** (`tbt_access_locked_view()`, which the template only renders):
  - **A, course on sale:** one course → a featured card ("Ta lekcja jest częścią kursu", name, description, note, price, **Zobacz program kursu** → the product page). Two or more courses → a short lead and one card per course. Below, **"Odkryj też inne kursy"** with the other courses on sale (secondary button).
  - **B, library:** "Zacznij od kursu." and a card per course on sale. A viewer who already holds every course sees "Ta lekcja należy do biblioteki The Blue Tree." and the teacher line instead.
  - **C, course assigned by a teacher:** one card with the text, the contact e-mail and **Zaloguj się** for guests. No other blocks.
  - **A course the viewer already holds is never offered** (A's other courses and B).
  - **"Chcesz najpierw wypróbować lekcję?"** (A and B): up to 3 lessons, never the current one, each open to the viewer: free-flagged lessons from the lesson's top-level category first (none today), then the **newest posts in category 947** "darmowa lekcja".
  - "Masz już ten kurs? Zaloguj się" for signed-out visitors (A and B).
- **New texts.** "Oferta w przygotowaniu" is gone everywhere. Contact on the screen is **hi@thebluetree.pl** (a fixed string in the text array, not `admin_email`). All texts stay in one array at the top of `templates/locked.php`.
- **Buttons on this screen are pills** (as in the prototype): uppercase, bold, blue fill; "Odkryj też inne kursy" cards get the white secondary pill. Scoped to the locked screen; the 0.2.0 sign-in screens keep their buttons.
- `tbt-tree` (Hub) is enqueued in the head on this screen when Hub has registered it, so the tree never shows unstyled. Fonts add Roboto 300 and Roboto Slab 400.
- Unchanged: status 200, `noindex`, `nocache_headers()` for signed-in visitors, the excerpt swap in lists, REST and search, the `?tbt_buy=` handler, product pages, cart and checkout. `tbt_access_offer_for()` stays as is.

After deploy: no cache purge needed (LH.pl, no LiteSpeed page cache).

## 0.4.2 — 2026-11-27

The locked page is reworked as its own screen. Access rules are unchanged. No new keys.

- **Locked lesson = a clean full-page screen.** In 0.4.1 the buy page replaced only the post content, so Divi's Theme Builder post layout stayed around it: the left site menu, the numbered lesson nav and "THE END OF THE LESSON / Świetnie! Lekcja ukończona!", with the locked block top-left under the menu.
  - Now a locked lesson renders `templates/locked.php` as a standalone page at `template_redirect` and exits before the theme picks a template. It has its own `<html>`, `wp_head()` and `wp_footer()`, so styles load, but no Theme Builder header, footer or body layout.
  - **Layout:** the 0.2.0 sign-in screen layout, centred on the canvas, for all three variants. The gradient hero on the left carries "THE BLUE TREE", the course name ("Biblioteka" on B), one line and the small white tree bottom-right. The card column on the right holds:
    - **← Wróć do strony głównej**;
    - the featured image (greyed, with a centred lock) when there is one;
    - "LEKCJA" and the lesson title;
    - the A (sale), B (not on sale, with course cards and free lessons) or C (manual course) block;
    - "Masz już ten kurs? Zaloguj się" for signed-out visitors.
  - Buttons are the 0.2.0 primary button. Hero texts are in the text array at the top of the template with the rest.
  - The page loads `tbt-access.css` (0.2.0) plus `tbt-access-locked.css`, and Roboto, Roboto Slab and Roboto Mono.
  - Kept: status 200, `noindex` (header and robots tag), `nocache_headers()` for signed-in visitors. Divi's `et-tb-*` body classes are dropped on this screen.
- **KUP KURS (A) and ZOBACZ KURS (B) both link to the course's product page.** The `?tbt_buy=` add-to-cart handler stays only so links on pages cached before 0.4.2 keep working.
- **Locked list cards:** the lesson's icon panel inside `.et_pb_image_container` (`.tbt-actions`: rocket / level bars / stopwatch), and anything else laid over the image (Divi's hover overlay), is hidden. In its place is one larger lock (64 px), centred on the image. The image stays greyed out. Free cards are unchanged. Cards without an image keep the 🔒 by the title.
- Everywhere else a locked post is printed (archives, blog modules, home, search, feeds, REST), its content is still the excerpt (0.4.1).

After deploy: purge LiteSpeed's cache.

## 0.4.1 — 2026-11-27

Fixes from the live test of 0.4.0. No new keys.

- **Locked posts show only their excerpt everywhere except their own page.** 0.4.0 only cut REST. Divi archives, which print the full content, showed whole locked lessons below the lock icon, e.g. `/category/vip/general/society/`. Now one `the_content` filter at priority 999999 swaps the content of every locked post the viewer can't open. It runs after Divi's builder, shortcodes and wpautop, so none of the lesson survives. It covers category archives, Divi blog modules on any page (VIP, home), search, feeds, REST and AJAX pagination. The excerpt is the manual excerpt, otherwise 55 plain words with shortcodes stripped; the builder never runs. Open and free posts are untouched.
- **A locked lesson keeps the normal theme template.** In 0.4.0 the page was replaced by `get_header()` + `templates/locked.php` + `get_footer()`, which drew the Divi Theme Builder header without its CSS (huge tree logo, unstyled menu). Now the theme renders the lesson exactly as usual: Theme Builder header and footer with their styles, title, featured image. The same filter swaps only the post content for the buy page.
  - All three versions (A sale, B not on sale, C manual course) render this way.
  - The `noindex` header and robots tag, `nocache_headers()` for signed-in visitors and the `tbt-locked-page` body class stay.
  - Comments under a locked lesson are now hidden and closed.
  - `templates/locked.php` no longer prints its own title, image or `#main-content` wrapper. `assets/tbt-access-locked.css` no longer paints a page background, and resets Divi's content-area rules (`#left-area ul` etc.) inside the buy page.
- **ZOBACZ KURS** (not-on-sale page) links to the course's **product page**.
- **Access check** accepts addresses without a scheme, e.g. `thebluetree.pl/black-box-thinking/`, as well as `www.…`, `//…`, `/black-box-thinking/` and a bare `black-box-thinking`. The scheme and `www` follow the site's own address.
- **Seed:** a fresh install now seeds Cała biblioteka with only pages 225614, 225646 and 226096, matching the live correction. The other 24 were category listing pages, which must stay visible. Existing registries are not touched.

After deploy: purge LiteSpeed's cache.

## 0.4.0 — 2026-11-27

Courses, the library and content restriction, replacing WooCommerce Memberships. No custom tables. New keys, all additive: options `tbt_access_courses`, `tbt_access_enforce`, `tbt_access_migration_log`; post meta `_tbt_access_free`. Grants still live in user meta `tbt_access_grants` (new keys only); a grant set by hand or by the import also records an optional `source` (`{ type: admin|memberships, by, plan?, time }`) so the profile can say where it came from. 0.3.0 code ignores it. New files: `includes/courses.php`, `includes/restrict.php`, `includes/migrate.php`, `templates/locked.php`, `assets/tbt-access-locked.css`. Spec: `specs/TBT-Access-0.4.0-SPEC.md` (Phase 0 results included).

**Nothing changes for visitors after deploy:** enforcement is **off** until it's switched on (Switch-over in the spec).

- **Course registry** (Users → TBT Access courses, administrators). Each course is a definition: name, key (`library` or `course-<slug>`, fixed after the first save), Polish description, categories (every subcategory included at runtime, so a subcategory added later is covered), extra page and post IDs (validated), and an "exclusive" flag. Seeded on first run (when the option is missing) with Cała biblioteka, Personal Productivity, Man and Society, and the two exclusive manual courses, Persuasive Presentations and English for Graphic Designers, using the Phase 0 corrections. How to say it is not seeded. The list shows category names and the published item count incl. subcategories, extra items, exclusive, the product that sells it (or "not on sale") and how many users hold it. Deleting a course asks for confirmation and never deletes a grant.
- **Who can open what** (`tbt_access_can_view()`), in this order: free lesson → open to everyone, signed in or not; anyone with `edit_others_posts` → open; in no course → open; in an exclusive course → only that course's grant opens it (not even `library`); otherwise a grant for any course it belongs to. `tbt_access_post_courses()`, `tbt_access_offer_for()` and `tbt_access_course_product()` (the published product whose TBT Access grant is that key; lowest ID if several, logged once a day) are public too. All cached per request.
- **Errors:** a resolver error is logged. With enforcement off the post counts as open; with enforcement on a lesson shows the buy page, never the lesson.
- **Enforcement** (`on` / `off` on the courses screen, default `off`):
  - A locked post or page renders `templates/locked.php` inside the theme header and footer, status 200, `X-Robots-Tag: noindex` plus a robots noindex tag, `nocache_headers()` for signed-in visitors. WooCommerce pages and the front page are never locked, whatever a definition says.
  - REST (`/wp/v2/posts`, `/wp/v2/pages`): a locked post's `content.rendered` becomes a plain excerpt (manual excerpt, else 55 words with every shortcode stripped, so Divi's builder never runs) and `content.protected` is true. Phase 0.8 found full lessons there. Feeds and search already show excerpts only, so they're not touched.
  - Admin bar for editors: `TBT Access: locked for others (course: …)`, with "— enforcement off" while it's off.
  - Lists: `post_class` adds `tbt-locked` / `tbt-free` (front end only, same for signed-in and signed-out visitors). Small inline CSS, all inside `:where()`: locked card images desaturated and faded with a lock badge top-left of `.et_pb_image_container`, free cards get a green "Za darmo" pill. Titles and links are unchanged. Cards without an image get the marker next to the title.
- **Buy page**, in Polish, TBT style (gradient panel, Roboto Slab headings, pill buttons). All texts are in one array at the top of `templates/locked.php`.
  - **A** (course on sale): "Ta lekcja jest częścią kursu {name}.", the description, the price and **KUP KURS**, then "Jednorazowa płatność, dostęp bez limitu czasu."
  - **B** (not on sale yet): "Oferta w przygotowaniu.", a card for each course on sale (**ZOBACZ KURS** goes to its first free lesson, otherwise its category page), and up to 3 free lessons from the lesson's top-level category.
  - **C** (manual course): the teacher message with the site admin email as a `mailto:` link, and **ZALOGUJ SIĘ** for signed-out visitors.
  - Signed-out visitors on A and B also get "Masz już ten kurs? Zaloguj się", which returns them to the lesson.
  - KUP KURS is `/?tbt_buy=<product>`: it adds the product to the cart once (quantity 1, never twice) and goes to checkout. A product that can't be bought goes to its product page.
- **Free lesson switch:** a "TBT Access" side box on posts and pages (classic and block editor) with **Free lesson (open to everyone)**. It also shows which courses the post belongs to. Posts and Pages lists get a "Free" column and a "Free lessons (N)" filter link.
- **Selling courses:** every course and the library appear in the product's **TBT Access → Grants** select. Choosing a course switches Duration to lifetime. Grant on payment, account required at checkout, and refunds work exactly as in 0.3.0. Order note: `TBT Access: course "Personal Productivity" — lifetime.` With a course in the cart (and no pass), the checkout account note reads "Kurs jest przypisany do konta…". Reminder emails stay platform-only.
- **User profile → TBT Access:** one row per grant key (platform, library, every course, plus any stored key whose course was deleted), each with status, date, Lifetime and Remove. Under each row is where the grant came from: order links, "Migrated from Memberships plan {name} on {date}", or "Set by {admin} on {date}". The platform reminder test button stays on the platform row.
- **Users list:** "Courses" column for administrators, listing active library and course grants (`Biblioteka, Personal Productivity`), with full names and dates on hover. Two new bulk actions, **TBT Access: grant…** and **TBT Access: remove…**, use a course select next to the bulk actions. Grant gives the course for life.
- **Access check** (courses screen): pick a user, or tick "signed out", and give a URL or post ID. The result is **Open / Locked** with the reason (free, editor, no course, which course or grant) and the user's active grants. It works with enforcement off too.
- **Import from WooCommerce Memberships** (courses screen):
  - Reads `wc_user_membership` posts with status `wcm-active` straight from the database, so it works with Memberships deactivated, and never changes Memberships data.
  - Plans 10988, 28834, 28429, 28833, 10786, 10796 and 10799 → `library`, 11815 → Persuasive Presentations, 37312 → Graphic Designers. Any other plan (366754 How to say it, for example) is listed as not imported.
  - `_end_date` (UTC, as stored) → that end, or lifetime when empty.
  - The **preview** writes nothing. It lists every membership: user, plan, grant, until, what the user already has, and the result.
  - **Import** merges several memberships of one user into the best grant, never shortens an existing grant (lifetime beats a date, a later date beats an earlier one) and logs the run to `tbt_access_migration_log` (last 20 runs, shown on the screen). Running it twice writes nothing the second time.
- **My account:** "Twoje kursy" under the platform line, e.g. `Personal Productivity · bezterminowo`, `Cała biblioteka · do 4 marca 2027`, each with a link to the course's first category page. Users without library or course grants see nothing.
- **Upgrade:** on activation and on every `init` (an FTP deploy never runs activation), the registry is seeded if the option is missing, and `tbt_access_enforce` is set to `off` if missing.
- Checked against WooCommerce 11.3.0 (WordPress 7.1.5) and 5.5.4, PHP 8.3.

After deploy: purge LiteSpeed's cache. Then follow "Switch-over" in the spec: check the five definitions, write the descriptions, create the two course products, run the import (expect 108 active memberships), try the access check, then deactivate Memberships, set Enforcement on, and purge LiteSpeed again, in one sitting.

## 0.3.0 — 2026-11-26

Platform access passes, without subscriptions. A pass is an ordinary one-off WooCommerce product: buying it gives access to Notes and the teacher tools until a date (or for life), buying again adds time, and a reminder email goes out before the end. No custom tables. New keys, all additive: user meta `tbt_access_grants`, `tbt_access_reminded`; product meta `_tbt_access_grant`, `_tbt_access_duration`; order meta `_tbt_access_applied`. New file: `includes/grants.php`. WooCommerce Memberships is not touched.

- **Grants engine.** Grants are stored per user as `{ key: { until, orders[], updated } }`, where `until` is a UTC timestamp or `null` for lifetime. One key in this release: `platform`. Access is checked live at each request (cron only sends emails). Public functions: `tbt_access_grant_until()`, `tbt_access_has_grant()`, `tbt_access_extend()`, `tbt_access_set()`, `tbt_access_grant_keys()` (filter `tbt_access_grant_keys`) and `tbt_access_platform_caps()` (filter `tbt_access_platform_caps`).
- **What a pass opens:** every capability of the `teacher` role whose name starts with `tbt` (read at runtime, so a new tool that adds its capability to that role is covered), **plus `manage_tbt_notes`**. Notes gives that capability to individual users, not to the role, and Notes, Points, Results, the Homework queue and Hub's "Teacher Tools" menu all check it. A grant only ever **adds** capabilities. Nobody loses access they were given by hand or through a role.
- **Extending stacks:** new end = later of (now, current end) + the product's duration, in calendar units in the site timezone. Buying one month twice gives two months. Lifetime is never shortened automatically.
- **Product setting** on Product data → General, for virtual products: **TBT Access → Grants** (none / Platform access) and **Duration** (1–999 days, months or years, or lifetime). An invalid value, or a product that isn't virtual, saves as none with an admin notice.
- **Grant on payment:** on `woocommerce_payment_complete`, `woocommerce_order_status_processing` and `woocommerce_order_status_completed`. Processing is included because a virtual (not downloadable) product never auto-completes, and a bank transfer marked "Processing" by hand fires neither of the others. Applied once per order (`_tbt_access_applied`, plus a short per-order lock), once per quantity unit. Order note: `TBT Access: platform access until 2027-01-26 (+1 months).` or `… — lifetime.` An order without a customer account gets a note and no grant.
- **Account required for a pass.** Guest checkout stays on for everything else, but when the cart holds a pass a signed-out buyer must create an account. It works through `woocommerce_checkout_registration_required` / `_enabled`, which classic checkout and the 11.x block checkout and Store API all read. Classic checkout shows "Dostęp do platformy jest przypisany do konta, dlatego przy tym zamówieniu założymy je dla Ciebie. Masz już konto? Zaloguj się." above the account fields, linking to the sign-in screen and back to checkout.
- **Refunds and cancellations** (`refunded`, `cancelled`): each applied duration is subtracted from the current end, never earlier than now. Refunding the order that made a grant lifetime removes the grant. A lifetime grant from another order is left alone. Applied once, with an order note. Partial refunds change nothing and leave a note to adjust by hand.
- **Reminder emails:** daily WP-Cron event `tbt_access_daily` (first run 08:00 site time; scheduled on activation, self-healed on `init`, cleared on deactivation). One email 7 days before the end, one on the day, in Polish, each sent once per grant and date, never for lifetime. Sent through WooCommerce's mailer in the shop's email style (plain `wp_mail()` without WooCommerce). The renewal link is the product from the most recent order that extended the grant, or `/vip/`.
- **My account dashboard line:** `Dostęp do platformy: do 26 stycznia 2027` · Przedłuż, `Dostęp do platformy: bezterminowy`, or `Dostęp do platformy wygasł 26 stycznia 2027` · Odnów. Users who never had a pass see nothing.
- **User profile** (administrators): a "TBT Access" section with the status, a date ("access until", inclusive), **Lifetime**, **Remove**, the orders that extended the grant, and **Send reminder now (test)**, which sends the 7-day email immediately without recording it (disabled when there's no timed grant).
- **Users list:** new "Platform until" column (administrators): date, "expired {date}", "lifetime" or "—".
- Checked against WooCommerce 5.5.4 and 11.3.0. Orders are read and written only through `WC_Order` methods (HPOS-safe). Every grants error is logged to the PHP error log and never breaks checkout, sign-in or a page.

After deploy: purge LiteSpeed's cache. Then create the pass products as new simple **virtual** products (e.g. "Dostęp do platformy — 1 miesiąc", "— 12 miesięcy") and set TBT Access → Grants: Platform access with the duration.

## 0.2.2 — 2026-11-20

Close open sign-ups, keep checkout accounts. No database schema changes; one new user meta key, `tbt_access_created_via`. New file: `includes/signup-guard.php`.

- **WordPress registration stays off.** `users_can_register` always reads as 0, and saving Settings → General always stores 0, so "Anyone can register" stays unticked and an old tick can't reopen registration later. A stored 1 from before 0.2.2 is reset to 0 on the next admin page load. Settings → General shows a "Registration is closed by TBT Access" notice to administrators.
- **`/wp-login.php?action=register` goes to the Polish sign-in screen** (`/my-account/`, 302), instead of WordPress's form or its English "registration disabled" message. The "Register" link on `wp-login.php` is gone.
- **My account registration is closed**, both the form and direct POSTs: `woocommerce_enable_myaccount_registration` reads as `no`, and `WC_Form_Handler::process_registration` (`wp_loaded`, 20) is removed at `init`. It never checks that option itself, in WooCommerce 5.5.4 and 11.3.0 alike.
- **Checkout is not touched.** Classic checkout, block checkout, the 11.x order-received "create account" block, Subscriptions and Memberships purchases all keep creating accounts through `wc_create_new_customer()`. None of them reads `users_can_register` or uses `process_registration`. Users → Add New is not touched either.
- **Every new account records where it came from** in `tbt_access_created_via`: `cli`, `checkout`, `rest`, `my-account`, `wp-login`, `admin` or `other:/path`, checked in that order. Checkout is checked before REST because block checkout is a Store API request. Checkout means: `WOOCOMMERCE_CHECKOUT` is defined (classic checkout sets it just before creating the account), a Store API `/wc/store/…/checkout` request, or a `create-account` post on the order-received page. This never blocks or breaks account creation.
- **Users list: new "Created via" column** for administrators. Accounts created before 0.2.2 show "—".
- **One switch for Phase 3:** the `tbt_access_open_signup` filter (default `false`). When it returns `true`, the three closures above step aside. Nothing turns it on in this release.

After deploy: purge LiteSpeed's cache.

## 0.2.1 — 2026-11-18

- **The signed-out account screens hide the Divi header's navigation** (menu, cart, search, mobile menu), so sign in, forgot password and set new password are distraction-free. The logo stays and links home. Signed-in My account and every other page keep the full menu.

## 0.2.0 — 2026-11-18

TBT-style sign-in screens, in Polish.

- **Signed-out `/my-account/` is one TBT panel**: a blue Tool Hero with the white tree on the left and the form on the right. It replaces the Divi "MY DASHBOARD" section, the delete-account text and WooCommerce's default forms. The site header and footer are unchanged, and signed-in My account looks exactly as before.
- **Four WooCommerce templates overridden** (sign in, forgot password, check email, set new password), with exact Polish copy. WooCommerce still handles the form posts, nonces, endpoints, emails and redirects. Every WooCommerce hook in those templates is kept for Phase 3.
- **Messages in Polish inside the card** instead of WooCommerce's English notices: wrong password, unknown account, empty fields, unknown user on the forgot screen, passwords that differ, an expired or used reset link, and "Hasło zmienione." after a reset. The related field is highlighted, and the typed username is kept. Errors use `role="alert"` and info uses `role="status"`. The notice queue is cleared so English notices don't appear on the next page.
- **Login failures are read from the `authenticate` result**, because WordPress doesn't fire `wp_login_failed` for empty fields. WooCommerce notices are matched through WooCommerce's own translations, so the en_GB language pack can't break the matching.
- **Sign-out now lands on the sign-in screen** (`/my-account/?tbt_signed_out=1`), with the "Wylogowano." banner and the "Do zobaczenia" hero. `/do-zobaczenia/` is no longer used.
- **Show/hide on every password field**, labelled "Pokaż hasło" / "Ukryj hasło". WooCommerce's own English toggle is kept out.
- **Strength meter on the reset form** uses WordPress core zxcvbn, with four bars and Polish hints. The save button is disabled below "Średnie" (2) or while the fields differ. The minimum lives in TBT Access's JS. WooCommerce's meter is dequeued on these screens only, and the site-wide `woocommerce_min_password_strength` (3) is not touched, so checkout and Edit account keep their rule.
- **Assets load only on signed-out account screens**: `assets/tbt-access.css` (scoped under `.tbt-access`, Hub tokens with Style Book fallbacks; Hub's ink and muted colours win), `assets/tbt-access.js`, `assets/tbt-tree-white.svg` (generated from Hub 1.5.0's tree), and Roboto 600 + Roboto Mono from Google Fonts. Columns stack below 820px.
- Checked against WooCommerce 5.5.4 and 11.3.0.

After deploy: purge LiteSpeed's CSS/JS cache, because LiteSpeed strips `?ver=`. Optionally unpublish `/do-zobaczenia/`.

## 0.1.0 — 2026-11-18

First release: one sign-in page and one set of redirects.

- **One sign-in page.** Front-end `wp_login_url()` links (header, TBT Quotes and other TBT tools) now point to `/my-account/?redirect_to=…`. wp-admin, AJAX, REST, forced re-auth, wp-admin returns and the session-expired popup still use `wp-login.php`.
- **After sign-in:** back to the safe page the person started from. Otherwise administrators go to wp-admin and everyone else to `/vip/` (filter: `tbt_access_default_destination`). Sign-in pages, `/stop/`, `/do-zobaczenia/`, `/contents/`, the My account root and its lost-password/logout endpoints are never return targets. wp-admin is a return target only for administrators.
- **Return path survives the My account form** via a hidden `redirect` field (WooCommerce 5.5 and 11.x print none).
- **After sign-out:** `/do-zobaczenia/`, via `logout_redirect` and `woocommerce_logout_default_redirect_url`. WooCommerce 11.x logs out from the My account endpoint without going through `wp-login.php`, so it needs the second filter.
- **Old sign-in pages retired (302):** `logowanie`, `membership-login`, `login_2`, `mp-login-page`, `membership-registration`, `membership-dashboard` → `/my-account/`. `membership-login/password-reset` → `/my-account/lost-password/`. `contents` → `/vip/`. A safe `redirect_to` is carried along.
- **Signed-in visitors** opening `/my-account/?redirect_to=…` go straight to the resolved destination.
- **`[tbt_signin_button label="…"]`** for `/stop/` and elsewhere. It returns the visitor to `?redirect_to`, then `?r` (a post ID), then a same-site referer. It uses the Hub `.tbt-button.tbt-button--primary` style, with a built-in fallback when Hub is inactive. Signed-in visitors see nothing.
- **`[plugin_delete_me]`** output is hidden from signed-out visitors.
- **Theme legacy code unhooked at runtime** (`functions.php` untouched): `my_login_redirect`, `wc_custom_user_redirect`, `osc_redirect_external_after_logout`, `thebluetree_user_from_registration`. The `[bluetree_check_logged]` and `[pastuser_fullname]` shortcodes now render nothing. Deactivating TBT Access restores the old behaviour.

Notes:
- The WooCommerce code was checked against the 5.5.4 and 11.3.0 tags (5.5.5 has no GitHub tag).
- Not registered with TBT Hub, because it has no admin screen.
- The first deploy needs a manual workflow run with **allow_create** ticked.
