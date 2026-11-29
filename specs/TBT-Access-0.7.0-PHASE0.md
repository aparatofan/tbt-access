# TBT Access 0.7.0 ("Moje konto"): Phase 0 report

The spec says: read-only inventory first, **no code until Mariusz and Claude have read the report**. This is that report. Nothing on the site was changed, and there is no plugin code in this branch.

I answered what I could from:
- the code: TBT Access 0.6.0 (this repository), TBT Students 0.4.1, TBT Results 0.1.0, TBT Points 0.1.5, TBT Notes 1.23.1, TBT Hub 1.6.0, WP Custom Calendar 1.5.0 (`learning-history`), WooCommerce **11.3.1** (tag `11.3.1` on GitHub) and Delete Me (see 0.5);
- the live site, signed out: the REST API (page content and shortcode search) and the asset `?ver=` numbers in the page HTML.

What only the database or a signed-in view can show is in the SQL kit `specs/TBT-Access-0.7.0-PHASE0.sql`. Every block is a SELECT. I ran the kit on MariaDB against a mock WordPress schema, in normal and `ONLY_FULL_GROUP_BY` mode.

**Missing file:** the 0.7.0 prototype (`specs/TBT-Access-0.7.0-PROTOTYPE.html`) wasn't attached. The attached HTML is the 0.6.0 product-page prototype, which is already in `specs/`. I need the 0.7.0 one before building (icons, menu, cards, bars). The 0.7.0 spec is now in `specs/TBT-Access-0.7.0-SPEC.md`.

---

## 1. Run the SQL

phpMyAdmin → `serwer135893_bluetree` → **SQL**. Run one block at a time; each starts with `-- [0.x]`. Before 0.1, the snippets block, 0.5 and 0.7, click **+ Options → Full texts → Go**. Send each result as a paste or CSV.

| Block | Spec item | What it answers |
|---|---|---|
| 0.1 | 0.1 | Which page WooCommerce uses as My account, its template and Divi flag, and its full `post_content` |
| snippets | 0.2, 0.3, 0.4 | Every Code Snippet that touches My account: menu items, account hooks, endpoint URLs, the verification prompt, Delete Me, "learning history" |
| 0.2 | 0.2 | Endpoint slugs (an empty slug hides a menu item), `active_plugins`, the active theme and child theme |
| 0.4 | 0.4 | E-mail verification settings, guest checkout, and test account 3024: roles, verified flag, password nag |
| 0.5 | 0.5 | Delete Me settings (allowed roles, JS confirm, "form instead of link", landing URL), and which roles hold `plugin_delete_me` / `tbtstu_manage` |
| 0.6 | 0.6 | Every page with `[tbt_students`, `[tbt_my_results`, `[tbt_my_points`, `[wp_customcalendar`, any status |
| 0.7 | 0.7 | Installed versions (from WordPress's stored update check) of Students, Results, Points, Notes, Access, Collections, Delete Me, WooCommerce, WP Custom Calendar, plus each plugin's schema version |
| 0.9 | 0.9 | Shipping options and zones |
| context | checklist 7, 10 | How many users have download permissions (counts only, no names) |

**If the snippets block doesn't find "Learning history":** it's in the child theme. The site runs Divi with a child theme called `thebluetree` (seen in the page HTML). Look in Appearance → Theme File Editor → `functions.php`, search for "learning", and paste that part.

---

## 2. Findings

### 0.1 The My account page content

Page **5193** `/my-account/`, last edited 5 Sep 2026. From the REST API (rendered, signed out), it holds two Divi sections:

1. **"TBT TOOLS HEADER"** (row class `tbt-header-row`): a text module with `THE BLUE TREE ADMIN PAGE` / `MY DASHBOARD` / `Everything about you profile on The Blue Tree…`, and a code module with TBT Hub's tree (`[tbt_tree]`) plus a few lines of custom CSS for the tree's position.
2. A code module with `[woocommerce_my_account]` (it renders as `<div class="woocommerce">` in REST) followed by `[plugin_delete_me]Delete Your Account[/plugin_delete_me]`.

There's nothing else: no other shortcodes, modules or sections. A1 can replace the whole content for signed-in users, as 0.2.0 does for signed-out ones. SQL block 0.1 confirms this from `post_content`.

### 0.2 Menu items

The exact list depends on the signed-in user, so it can't be seen from here. From the code, the items are:

| Key | Label today | Added by | 0.7.0 |
|---|---|---|---|
| `dashboard` | Kokpit | WooCommerce | **Pulpit** |
| `orders` | Zamówienia | WooCommerce | **Zamówienia** |
| `downloads` | Pobrania | WooCommerce | **Pobrania**, only with downloads |
| `edit-address` | Adresy (plural because shipping is on, 0.9) | WooCommerce | **Dane do faktury** |
| `payment-methods` | Metody płatności | WooCommerce, **only if** a gateway supports saved cards (tokenization / add method) | left out |
| `edit-account` | Szczegóły konta | WooCommerce | **Dane konta i hasło** |
| `customer-logout` | Wyloguj | WooCommerce | **Wyloguj się** (own row) |
| `p24-one-click…` | Płatności One click | Przelewy24 | already removed (0.5.1 rule, stays) |
| ? → `/my-learning-history/` | Learning history | **not** WooCommerce, TBT Access, Students, Results, Points, Notes, Hub or WP Custom Calendar: a Code Snippet or the child theme `thebluetree` | left out; Historia nauki is linked in the **Nauka** group instead |
| `wishlist`, stock notifications, `order-withdrawal` | — | WooCommerce 11 features, **off by default**; only there if switched on | left out |

The difference between user 3024 and an administrator should only be `payment-methods`, which doesn't depend on the user. Because A2 builds the Konto group from an allow-list, an item we don't know about simply isn't shown. Its endpoint keeps working.

### 0.3 Hooks on the account screens

What I can read (WooCommerce 11.3.1 core, every TBT plugin above, WP Custom Calendar, Delete Me):

| Hook | Callbacks |
|---|---|
| `woocommerce_account_dashboard` | **only TBT Access:** `tbt_access_account_pass_line` (grants.php, priority 10) and `tbt_access_account_courses` (restrict.php, 11) |
| `woocommerce_before_account_navigation` / `after_` | none |
| `woocommerce_account_content` | WC `woocommerce_output_all_notices` (5), WC e-mail verification `print_result_notice` (6), WC `woocommerce_account_content` (10, it renders the endpoint) |
| `woocommerce_before_account_orders` | WC e-mail verification `render_prompt` (10): **the orange bar** (0.4) |
| `woocommerce_account_edit-address_endpoint` | WC `woocommerce_account_edit_address` |
| `woocommerce_edit_account_form_start` / `_form` / `_form_end` | none |

So in the code I can see, nothing besides our two callbacks would be lost by not firing `woocommerce_account_dashboard`. WooCommerce's `dashboard.php` also fires the deprecated `woocommerce_before_my_account` / `woocommerce_after_my_account`, and nothing I can see uses them either.

**What I can't see:** Przelewy24, Divi, Jetpack, Complianz, other plugins, snippets and the child theme. The snippets block covers snippets. For plugins, the safe rule in the build:
- our `navigation.php` still fires `woocommerce_before_account_navigation` and `woocommerce_after_account_navigation`;
- `orders.php` still fires `woocommerce_before_account_orders` / `woocommerce_after_account_orders`, and `downloads.php` its `before/after_account_downloads`;
- `form-edit-account.php` and `form-edit-address.php` keep all their hooks.

Only the dashboard's own hook goes, as the spec says (see Q4).

### 0.4 The orange bar on Zamówienia

It's a **WooCommerce 11.0 feature, "customer e-mail verification"** (`src/Internal/CustomerEmailVerification/VerificationController.php`). It's not a plugin or a snippet. The text is the Polish translation of "Confirm your email address to check for past orders and link them to your account." with a **Potwierdź adres e-mail** button. It's orange because Divi colours every `.woocommerce-info` orange.

- **When it shows:** a signed-in user whose `_wc_email_verified` meta isn't set, **and** the "Verify email" customer e-mail is enabled (default yes), **and** guest checkout is on (`woocommerce_enable_guest_checkout`), and the user has no temporary-password nag. Only on Zamówienia (`woocommerce_before_account_orders`).
- **What it's for:** a customer who once bought **as a guest** with the same e-mail confirms the address, and WooCommerce then attaches those guest orders to their account.
- **Cleanest way to hide it on My account only:** the filter WooCommerce provides for exactly this (since 11.1),
  `add_filter( 'woocommerce_customer_email_verification_should_show_prompt', fn( $show ) => tbt_access_is_account_screen() ? false : $show );`
  We don't stop firing the action, and nothing else changes. The verification e-mail, the link handling and the result notices still work.
- **Trade-off:** with the bar hidden, a customer can't link old guest orders themselves (you still can, in wp-admin). See **Q2**.
- Related: when a customer opens a verification link, WooCommerce renders its own "confirm e-mail" form (`myaccount/form-confirm-email.php`, not overridden) **in place of** My account. It will sit inside our frame with the generic form styles.

### 0.5 Delete Me

- **Live version 3.2** (the plugin's `readme.txt` on the site). wordpress.org is blocked from this session, so I read the **1.8 source** (GitHub mirror) and the changelog 1.9–3.2 on the site. The changelog has nothing that changes the trigger, the nonce or the delete flow. Mariusz can confirm in Plugins → Plugin File Editor → Delete Me → `inc/shortcode.php` that the URL is built as below.
- **Who may delete:** the roles ticked in Settings → Delete Me receive the capability **`plugin_delete_me`**. The link is printed only when `current_user_can( 'plugin_delete_me' )` (and never for a multisite super admin). Since 2.6, administrators see a reminder text instead of the link.
- **The link:** the shortcode builds `add_query_arg( [ 'plugin_delete_me' => {user ID}, 'plugin_delete_me_nonce' => wp_create_nonce( 'plugin_delete_me_nonce' ), 'plugin_delete_me_landing_url' => {only if the shortcode sets one} ] )` on the **current URL**. Nonce action = `plugin_delete_me_nonce`. With "JS confirm" on, it adds `onclick="if ( ! confirm( '…' ) ) return false;"`, which is today's English dialog. Since 2.9 the link is wrapped in `<p>`.
- **What the request does:** on `wp_loaded`, when `?plugin_delete_me` is present: capability check, the ID must equal the current user, nonce check. Then it **deletes at once**: `wp_delete_user()` (posts of types that delete with the user; comments only if that setting is on; optional e-mail to the admin), `wp_logout()`, and a redirect to the landing URL (setting, default the home page; empty = the same page). **There's no server-side confirmation step** in link mode.
- **"Form instead of link" (since 2.1):** a setting that prints a POST form asking for the **password** instead of the link. SQL block 0.5 shows whether it's on.
- **Recommendation (Q3):** don't rebuild the URL. Render the plugin's own shortcode (`do_shortcode( '[plugin_delete_me]' )`) and take the `href` out of its `<a>`, dropping the `onclick`. That gives us the plugin's own role rule, nonce, trigger name and landing URL from one call:
  - no output → no "Usuń konto" row;
  - an admin's reminder text, no `<a>` → no row;
  - a `<form>` (form mode) → the red panel shows that form (password + button) instead of our **Tak, usuń konto** link.
- **Safety note:** deletion happens on a plain GET, so nothing may prefetch that link. WordPress's speculative loading is off for signed-in users and skips URLs with a query string, but LiteSpeed's "Instant Click" prefetches on hover if it's switched on. The **Tak, usuń konto** link gets `rel="nofollow"` and the class `no-prefetch` (which core honours), and sits inside the closed `<details>` until the user opens it. Please check that LiteSpeed Cache → Page Optimization → **Instant Click** is OFF. This exposure also exists with today's link; it's not new.

### 0.6 The pages to link

From the REST API (shortcode search on content, plus the rendered output's classes):

| Link | Page ID | Slug | Shortcode | Notes |
|---|---|---|---|---|
| Moi uczniowie | **369312** | `/students/` | `[tbt_students]` | renders `tbtstu-locked` when signed out |
| Moje wyniki | **370794** | `/tbt-results-learners/` | `[tbt_my_results]` | teacher page 370790 `/tbt-results-teacher/` is separate, not linked |
| Moje punkty | **370802** | `/tbt-points-learner/` | `[tbt_my_points]` | teacher page 370806 `/tbt-points-teacher/` is separate |
| Historia nauki | **369955** | `/my-learning-history/` | `[wp_customcalendar…]` (WP Custom Calendar 1.5.0) | **watch out**, see below |

**Learning history:** a second, older published page also holds `[wp_customcalendar`: **12513 `/historia-lekcji/`** (2021, English "LEARNING HISTORY"). It has the lower ID, so a "first page that contains the shortcode" rule would pick the wrong one. Also, `[wp_customcalendar` prefix-matches `[wp_customcalendar_single`.
**Proposal (Q1):** Historia nauki = the published page with slug `my-learning-history`. Fallback: the newest published page whose content has `[wp_customcalendar]` or `[wp_customcalendar ` (not `_single`). The other three use "first published page containing …" as the spec says; each has exactly one match. SQL block 0.6 lists drafts and private pages too, so we can see nothing else would match.

### 0.7 Plugin APIs

All exist with the signatures the spec names. Details that matter for A4:

| API | Returns | Note for the build |
|---|---|---|
| `TBT_Students::get_level( $user_id )` | `string`, `''` when none / not a listed student | filtered (`tbt_student_level`) |
| `TBT_Students::get_skills( $user_id )` | always the 5 keys `listening, reading, spoken_interaction, spoken_production, writing`; `''` = not assessed | same order as the spec |
| `TBT_Students_DB::get( $user_id )` | row object or `null` | **`updated_at` is site local time** (`current_time( 'mysql' )`), **not UTC**: format it without a time-zone shift |
| `TBT_Students_DB::for_teacher( $teacher_id )` | `object[]` sorted by display name (Polish order) with `user_id, level, created_at, updated_at, display_name, email`, all students, no limit | sort by `created_at` desc in PHP, take 6; `created_at` is also local time |
| `TBT_Students_DB::valid_levels()` | 25 levels: `A0 A0.3 A0.5 A0.7 A1 … C1.7 C2` | bar width `(index+1)/25`: A0 = 4 %, B1.5 = 60 %, C2 = 100 %. The scale under the bars starts at A1, so A0 has no label (fine) |
| capability `tbtstu_manage` | given to the roles in option `tbt_students_manager_roles` (default `administrator`, `teacher`) | |
| `TBTR_Access::scope( $user_id, 'student' )` | `['user_id' => …]` for **every** signed-in user, `null` only when TBT Notes ≥ 1.22.0 isn't active with the methods Results needs | the card shows on "has rows", not on "scope not null" |
| `TBTR_Query::page( $scope, [], 1 )` | **`['rows' => [...], 'has_more' => bool, 'total' => int]`**, rows newest first (`id DESC`), columns `id, user_id, class_id, student_name, tool, object_ref, object_title, score, score_max, created_at` | rows are under `['rows']`. It reads up to 101 rows for page 1 (100 per page); we take 3. `created_at` is **UTC** |
| `TBTR_Format::tool_label( $slug, $labels = null )` | label, or the slug with a capital letter | |
| `TBTP_DB::table_exists()` | `bool` (cached per request) | call it first: `balance()` doesn't check the table itself |
| `TBTP_DB::balance( $user_id )` | `int` | |
| `TBTP_DB::history( $user_id, $page, $per_page )` | `['rows' => [...], 'has_more' => bool]` | "has a row" = `! empty( history( $id, 1, 1 )['rows'] )` |
| `TBTP_DB::earned_since( $user_id, $since )` | `int`, only the earned kinds (`earn`, `repeat`, `day`) | `$since` is **UTC** `Y-m-d H:i:s`, as the spec says |

**Live versions** (asset `?ver=` on the site, or `readme.txt`): TBT Results **0.1.0**, TBT Points **0.1.5**, WP Custom Calendar **1.5.0**, WooCommerce **11.3.1**, Delete Me **3.2**, TBT Access **0.6.0**. TBT Notes: the live `readme.txt` says **1.23.0** (repository 1.23.1); either is above the 1.22.0 Results needs. TBT Students doesn't load its assets for signed-out visitors, so its live version comes from SQL block 0.7 (repository: 0.4.1). The table above is from the repository code. If 0.7 shows an older live version of anything, I'll re-check that plugin.

### 0.8 `tbt-shop.css` on the account screens

**Safe to add `tbt-shop tbt-shop--account tbt-account` and the `.tbt-shop-frame` wrapper.** Why:

- **The My account page has no Theme Builder header or body.** Its body classes are `et-tb-has-template et-tb-has-footer` (classic Divi `#main-header`; signed out, checked live). The content sits straight in `article .entry-content`, and the 999 filter already removes the Divi sections. So:
  - the `.et_pb_post_title` / `.entry-title` hiding rules are scoped to `--cart`, `--checkout`, `--thanks` and **won't fire** (there's no Theme Builder title here anyway);
  - the `:has(.tbt-shop-frame)` resets for Divi sections and rows match nothing (harmless);
  - the 124 px left gutter only applies with `et-tb-has-header`, so My account gets the normal 24 px gutters. That's right, because this page has no icon menu. Theme Builder templates are assigned per page, not per sign-in state, so signed in should look the same. Checklist item 1 will show it.
- **What applies, as intended:** the width and size tokens (`--tbt-frame-w` 1080 / 1280 / 1440), the top gap, the notices (`body.tbt-shop .woocommerce-message/-info/-error` with Divi's orange overridden), pill buttons on `.tbt-shop-frame .button` (Divi's arrow removed), and the input and select styles.
- **Watch in A11:** `.tbt-shop-frame h1–h4, p, ul, ol, dl, dd` have their margins reset. Screens we don't override (view-order, payment methods, Przelewy24, the confirm-email form) need spacing put back in `tbt-account.css`.
- `body.tbt-shop { overflow-x: clip }` doesn't break the sticky menu. `clip` doesn't create a scroll container, unlike `hidden`.
- `tbt_shop_screen()` stays as it is, so `tbt_shop_enqueue()` and `tbt_shop_body_class()` don't run here. A1 enqueues the fonts, `tbt-shop.css` and the tree itself, as the spec says. `tbt-access.css` (signed-out screens) isn't loaded for signed-in users. No change to `tbt-shop.css` is needed.

### 0.9 Shipping

The spec notes that the shipping address shows on Adresy today. In WooCommerce 11.3.1 that means `wc_shipping_enabled()` is true (`woocommerce_ship_to_countries` ≠ `disabled`) and `woocommerce_ship_to_destination` ≠ `billing_only`. SQL block 0.9 shows the values. It doesn't change the plan: A9 keeps only `billing` through `woocommerce_my_account_get_addresses`, and shipping stays as configured for checkout (where 0.5.x already handles it).

**Also found:** the address slug in the URL is **translated**. WooCommerce builds it with `wc_edit_address_i18n( 'billing' )` (`_x( 'billing', 'edit-address-slug' )`), so on a Polish site it may not be `/edit-address/billing/`. The build uses `wc_get_endpoint_url( 'edit-address', wc_edit_address_i18n( 'billing' ) )` for the menu link and the A9 redirect, and compares the same way. Q6 asks what the URL is today.

### 0.10 WooCommerce 11.3.1 template versions

Read from the `11.3.1` tag:

| Template | `@version` |
|---|---|
| `myaccount/navigation.php` | **9.3.0** |
| `myaccount/dashboard.php` | **4.4.0** |
| `myaccount/orders.php` | **9.5.0** |
| `myaccount/downloads.php` | **7.8.0** |
| `myaccount/form-edit-address.php` | **9.3.0** |
| `myaccount/form-edit-account.php` | **11.0.0** |
| (not overridden) `my-address.php` 9.3.0, `view-order.php` 10.6.0 | |

Our overrides carry these numbers in their headers.

---

## 3. How I'll build the parts the spec leaves open

- **Header bar on other endpoints.** The spec's table covers six screens. For anything else that renders inside My account (payment methods, Przelewy24, the confirm-email form, a WooCommerce 11 endpoint if switched on later): title = WooCommerce's own endpoint title (already Polish), line `Moje konto`, crumbs `… / Moje konto / {title}`.
- **Dates.** Students `updated_at` / `created_at` are local time: no conversion. Results `created_at` and Points are UTC: converted to the site zone for "dziś / wczoraj / {d} {miesiąc}".
- **Results card.** "Shown" = scope not null **and** `page()['rows']` not empty, then the first 3 rows.
- **Delete Me.** As in 0.5, the URL is taken from the plugin's own shortcode output. The row shows only when that output has a link or a form.
- **Hooks.** As in 0.3: every template keeps its WooCommerce actions except the dashboard's `woocommerce_account_dashboard`.

## 4. Questions for you

- **Q1. Historia nauki:** OK to find it by slug `my-learning-history` first, with the shortcode as fallback (because the old `/historia-lekcji/` page also holds `[wp_customcalendar]`)?
- **Q2. Orange bar:** guest checkout is on, so the bar is WooCommerce asking customers to confirm their e-mail and attach **their old guest orders**. (a) Hide it on My account as the spec says (the cleanest way is the filter in 0.4; customers then can't link guest orders themselves), or (b) keep it on Zamówienia as a calm blue TBT notice? I'd go with (a) if you don't sell to guests in practice; SQL block 0.4 shows whether guest checkout is really on.
- **Q3. Delete Me:** OK to take the URL from the plugin's own shortcode output (recommended), rather than rebuilding it? If SQL 0.5 shows "form instead of link" is on, the panel shows the plugin's password form. OK?
- **Q4. `woocommerce_account_dashboard`:** in the code I can see, only our two callbacks use it. If the snippets block or the active-plugin list turns up anything else, I'll report it before building. Otherwise, OK not to fire it?
- **Q5. The 0.7.0 prototype:** please attach `TBT-Access-0.7.0-PROTOTYPE.html`. The attached file is the 0.6.0 one.
- **Q6. Billing address URL:** on My account → Adresy, what's the URL of the billing address's "Edytuj" link (`…/edit-address/billing/` or a Polish word)? I build it with WooCommerce's own function either way; this is just to write the checklist correctly.
- **Q7. LiteSpeed Instant Click:** is it off (0.5, safety note)?

## What happens next

Send the SQL results (and the child-theme snippet if the snippets block doesn't find "Learning history"), the 0.7.0 prototype, and answers to Q1–Q7. I'll then finish this report and build the 0.7.0 PR.

---

## Answers (29 Nov 2026)

- **Q1:** yes — Historia nauki by slug `my-learning-history`, shortcode as fallback.
- **Q2:** (a) — hide the bar with `woocommerce_customer_email_verification_should_show_prompt`, on My account only.
- **Q3:** yes — the URL comes from `[plugin_delete_me]`'s own output; form mode is handled too.
- **Q4:** yes — `woocommerce_account_dashboard` is not fired.
- **Q5:** the 0.7.0 prototype is now `specs/TBT-Access-0.7.0-PROTOTYPE.html`.
- **Q6:** the billing form is `/my-account/edit-address/rozliczeniowy/`. Delete Me is in link mode.
- **Q7:** LiteSpeed Instant Click is OFF.
- SQL skipped: the plan covers every case.
