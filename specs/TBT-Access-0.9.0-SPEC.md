# TBT Access 0.9.0 — its own admin menu: "By person" and "By course"

**Repo:** `aparatofan/tbt-access` → **0.9.0** (one PR). `TBT_ACCESS_VERSION = '0.9.0'` + plugin header.
**Prototype (approved 4 Dec 2026):** project doc `specs/TBT-Access-0.9.0-PROTOTYPE.html`. Layout, wording and behaviour come from it; where this spec is more precise, the spec wins.
**Reference for the person search:** TBT Register's student search (repo `aparatofan/mm_register`, private — Mariusz gives CC access). Copy its behaviour.
**Data contract:** additive only. New user meta `tbt_access_recent` (on the admin's own user: last 5 user IDs changed). New transient per undo (`tbt_access_undo_{admin}_{user}_{key}`, 10 min). Grants keep the existing shape `tbt_access_grants { key: { until, orders[], updated, source? } }`, written only through `tbt_access_set()`. No tables. `*_DB_VERSION` untouched.
**Site (4 Dec 2026):** WordPress 7.1.5, PHP 8.5, WooCommerce 11.3.1, TBT Access 0.8.0 live.

*Written 4 Dec 2026 from Mariusz's decisions.*

---

## Why

Today access is edited on **Users → Edit user**, in a long "TBT Access" section among a dozen unrelated WordPress fields: one date field + Lifetime + Remove per key, saved with the profile's Update button. You can't see who holds a course without opening profiles, and finding the person means the Users list search. Course setup lives at **Users → TBT Access courses**.

0.9.0 gives TBT Access its own admin menu: find a person by typing (as in Register) and see everything they hold on one card, or pick a course and see everyone who holds it. Each change saves at once.

## Locked decisions

1. **Own top-level menu "TBT Access"** (`add_menu_page`, capability `manage_options`, icon `dashicons-unlock`, position right after TBT Hub's "TBT" menu — find its position in Phase 0). Three submenu items, also shown as `nav-tab` tabs at the top of each page:
   - **By person** — `admin.php?page=tbt-access` (the menu's own page);
   - **By course** — `admin.php?page=tbt-access-course`;
   - **Courses & settings** — `admin.php?page=tbt-access-courses` (the current screen, moved).
2. **Plain wp-admin look** (`.wrap`, `nav-tab-wrapper`, `widefat striped`, `.button`, `.button-primary`), as in the prototype and as in TBT Hub's AI Keys page. Admin text in English.
3. **Every change saves at once** (AJAX, nonce + `manage_options`), shows a toast at the bottom ("Piotr Zieliński · Everyday Psychology: lifetime") with **Undo** for 10 seconds, and redraws only the affected row. No page-level Save button.
4. **All writes go through `tbt_access_set()`** with `source = { type: 'admin', by: current user }`, exactly like the profile save today. So "Set by Mariusz on {date}" keeps working, capabilities and course access keep working, and nothing new is stored on the grant.
5. **Removing a paid grant asks first.** If the grant has an order whose status is not `refunded` and the grant is active, a built-in dialog (not `window.confirm`) says: *"{name} bought {course} (order #{n}, {total}). Removing access does not refund the order. If the money should go back, refund the order in WooCommerce instead — access ends by itself."* Buttons: **Cancel** / **Remove access**. Everything else removes without asking (Undo covers mistakes).
6. **User profile becomes read-only:** the "TBT Access" section on **Users → Edit user** shows the person's active grants (*"Better Conversations at Work — lifetime"*, *"Platform pass — until 3 Jan 2027"*, or *"None"*) and a link **Manage in TBT Access →** to `admin.php?page=tbt-access&user={id}`. The profile no longer saves grants.
7. **Unchanged:** the Users list columns and its bulk actions ("TBT Access: grant… / remove…"), the courses registry, enforcement, Access check, Memberships import, reminder emails, order grants, front-end.

---

## Phase 0 — read-only, then stop and report

- **0.1 Register's search.** In `aparatofan/mm_register`: how the student search works — endpoint (AJAX action or REST route), capability/nonce, which fields it matches (login, e-mail, display name, first/last name?), minimum characters, debounce, number of results, how it handles Polish letters (ą, ł, ś…: does "lukasz" find "Łukasz"?), keyboard support, what a result row shows. Quote the relevant files and lines. This release copies that behaviour; say if anything in it doesn't fit (e.g. it only searches users with a role TBT Access doesn't care about).
- **0.2 Menu position.** Where TBT Hub registers its "TBT" menu (slug, position number). Pick the next free position for "TBT Access".
- **0.3 Old URL.** Every place that builds `users.php?page=tbt-access-courses` or posts to `users.php` for this screen (`tbt_access_courses_screen_url()`, the Access check form action, `restrict.php` admin-bar link, `migrate.php` redirects, notices). Confirm that changing `tbt_access_courses_screen_url()` to `admin.php` covers all of them, and list any that don't go through it.
- **0.4 Profile code.** Callers of `tbt_access_profile_section()`, `tbt_access_profile_save()`, `tbt_access_profile_keys()`, `tbt_access_status_text()`, `tbt_access_grant_source_html()` and the test-reminder action (`admin_post_tbt_access_test_reminder`, its redirect back). Which can be reused as they are on the new screens.
- **0.5 Holders.** `tbt_access_grant_holders()` returns **active** holders only (one usermeta query). The "By course" table also needs **expired** grants for the chosen key. Propose the helper (same single query, filtered to one key).
- **0.6 Grouping.** Confirm the data needed to group keys as in the prototype: `platform`; `library`; course keys with a product (`tbt_access_course_product()`) = **Courses on sale**; `exclusive` courses = **Courses given by hand**; other course keys = **Older courses (not on sale)**; keys a user holds that are no longer defined = **Other** (shown with "(no longer defined)", as `tbt_access_profile_keys()` does).

Stop and report. **Hard stop** if 0.1 shows Register's search can't be reused for all WordPress users, or if 0.3 finds a link to the old screen that can't be redirected.

---

## Tasks

### A1 — Menu and pages (`includes/admin-screens.php`, new; required from `tbt-access.php` after `includes/courses.php`)

- `add_menu_page( 'TBT Access', 'TBT Access', 'manage_options', 'tbt-access', 'tbt_access_person_screen', 'dashicons-unlock', {0.2} )`.
- `add_submenu_page( 'tbt-access', 'By person', 'By person', …, 'tbt-access', 'tbt_access_person_screen' )` (renames the first item), then **By course** (`tbt-access-course`, `tbt_access_course_holders_screen`), then **Courses & settings** (`tbt-access-courses`, the existing `tbt_access_courses_screen`).
- Remove `tbt_access_courses_menu()`'s `add_users_page()`.
- `tbt_access_courses_screen_url()` → `admin.php?page=tbt-access-courses` (+ args). Access check form: `action` → `admin.php`, with a hidden `page=tbt-access-courses`.
- **Old bookmarks:** on `admin_init`, if `$pagenow === 'users.php'` and `$_GET['page'] === 'tbt-access-courses'`, `wp_safe_redirect()` to the same query on `admin.php` (keep every other arg), then exit.
- Shared page header: `<h1>TBT Access</h1>`, one-line description *"Who can open what: platform pass, the whole library and courses."*, then the three tabs (`nav-tab-active` on the current one). The Courses & settings screen gets the same header and tabs above its existing content; its boxes (table, Enforcement, Access check, Import) are otherwise unchanged.
- Assets: `assets/tbt-access-admin.css` and `assets/tbt-access-admin.js`, enqueued only on these three pages (`admin_enqueue_scripts`, check the hook suffix), versioned with `tbt_access_asset_version()`. Localise: `ajaxUrl`, nonce, texts.

### A2 — Person search (`includes/admin-screens.php` + JS)

- Same behaviour as Register (0.1): endpoint, fields, minimum characters, debounce, result count, Polish-letter handling, keyboard (↑ ↓ Enter Esc), highlight of the matched part. If Register's search lacks any of these, add it here: match on display name, first name, last name, e-mail and login; at least 2 characters; 200 ms debounce; up to 8 results; "No user matches “…”" when empty.
- Result row: **display name**, then muted *e-mail · login*.
- One JS component, used in two places: the "By person" search (picking opens the card) and the "Add a person" field on "By course" (picking adds the grant; people who already hold an **active** grant for that key are left out).
- Endpoint: `wp_ajax_tbt_access_user_search`, `manage_options` + nonce. Returns JSON `[{ id, name, email, login }]`; all values inserted with `textContent`.

### A3 — "By person" (`tbt_access_person_screen`)

- **URL state:** `admin.php?page=tbt-access&user={id}`. Picking a person updates the URL with `history.replaceState` and loads the card (AJAX `tbt_access_person_card` → HTML, or render server-side on load when `user` is in the URL). Invalid ID → the empty state.
- **Under the search: "Recently changed:"** chips for the last 5 people this admin changed (user meta `tbt_access_recent` on the admin, newest first, de-duplicated; updated by every write in A5). Hidden when empty.
- **Empty state** (no person picked): a card *"Start typing a name above, or pick someone you changed recently."*
- **Person card:**
  - Header: display name (h2), muted *e-mail · login · registered {d M Y} · {n} active*, and links **Edit user ↗** (`get_edit_user_link()`) and **Orders ↗** (WooCommerce orders list filtered by this customer).
  - Groups in this order (0.6): **Platform**, **Library**, **Courses on sale**, **Courses given by hand**, **Older courses (not on sale)**, **Other** (only if not empty). Within a group, registry order.
  - **Row:** left — name (bold) and a muted line (*"On sale · 49 zł"* with the product's price / *"Exclusive · given by hand"* / *"Not on sale"* / for platform *"Notes + Teacher Tools for teachers"* / for library *"Learning English, General Interest, Personal Development"*). Middle — status chip and the source line. Right — actions.
  - **Status chip:** *Lifetime* (green), *Until {d M Y}* (blue), *Expired {d M Y}* (amber), *No access* (grey).
  - **Source line:** reuse `tbt_access_grant_source_html()` (orders with links and status; "Set by … on …" / "Migrated from Memberships …").
  - **Actions:**
    - course or library, no access or expired: **Give · lifetime** (primary) and **Until a date…**;
    - course or library, active: **Change…** and **Remove**;
    - platform: **+1 month** and **+12 months** (hidden when the pass is lifetime), **Set…**, **Remove** (when there is a grant). The platform row also keeps **Send reminder now (test)** (existing `admin_post_tbt_access_test_reminder`, redirecting back to this card) and the existing help text about capabilities.
  - **"Until a date… / Change… / Set…"** opens an inline panel under the row: radio **Lifetime** / **Until (inclusive) [date]**, **Save**, **Cancel**. Date defaults: the grant's current end date, else today + 12 months. "Until" is pre-selected for platform and for grants that already have a date.
  - **+1 month / +12 months:** new end = (current end if still active, else today) + 1 / 12 calendar months, end of that day, site timezone — the same arithmetic as `tbt_access_extend()` (decision 5 of 0.3.0), but written through `tbt_access_set()` with the admin source (no order).

### A4 — "By course" (`tbt_access_course_holders_screen`)

- **URL state:** `admin.php?page=tbt-access-course&key={key}`; default = the first course with a product, else `platform`.
- **Left column (280 px):** every grant key grouped as in A3 (Platform, Library, Courses on sale, Given by hand, Older), each with its **active** holder count (`tbt_access_grant_holders()`); the current one highlighted. Links (full page load is fine).
- **Right card:**
  - Header: key name (h2), muted *{kind line as in A3} · {n} with a grant*.
  - **Add a person:** the A2 search, then a select **Lifetime / Until…** and a date (default today + 12 months). Default select: *Until…* for `platform` and exclusive courses, *Lifetime* otherwise. Picking a person adds the grant at once (A5), with the toast and Undo.
  - **Filter this list:** a client-side text filter (name + e-mail, Polish-letter folding).
  - **Table** (`widefat striped`), everyone with a grant for this key **including expired** (0.5), sorted by display name (Polish collation, `localeCompare(…, 'pl')`): **Name** (link to the person card) · **E-mail** · **Access** (chip) · **From** (source line) · **Remove** (A5, with decision 5).
  - Empty: *"Nobody has this yet. Add someone with the search above."*; no filter match: *"Nobody matches the filter."*

### A5 — Write endpoint (`wp_ajax_tbt_access_admin_grant`)

- Input: `user_id`, `key` (must be a known grant key, or a key this user holds — for removal of undefined keys), `op` = `lifetime` | `until` (+ `date` Y-m-d) | `extend` (+ `months` 1 or 12; platform only) | `remove` | `undo`. Nonce + `manage_options` + `edit_user`.
- Before every change, store the previous grant array (or "none") in the undo transient; `undo` writes it back exactly (including `orders` and `source`) with `tbt_access_save_grants()`, then deletes the transient.
- `until`: `tbt_access_end_of_day( $date )`; reject dates before today with *"Pick today or a later date."* (to end access now, use Remove).
- After writing: `tbt_access_get_grants( $user_id, true )` to flush, update the admin's `tbt_access_recent`, return JSON `{ ok, row_html, toast, counts? }` (`counts` = new active count for the key, for the left column on "By course").
- Fail open: any exception → JSON error *"Couldn't save. Nothing was changed."*, logged with `tbt_access_log()`.
- Paid check for decision 5 is done client-side from `data-paid` attributes on the row (order number and formatted total from the grant's newest non-refunded order), and the server doesn't block.

### A6 — Read-only profile section (`includes/grants.php`)

- `tbt_access_profile_section()` renders (administrators only, as now): `<h2>TBT Access</h2>` and a `form-table` with one row **Access**: the active grants, one per line, *"{name} — lifetime"* / *"{name} — until {d M Y}"*, or *"None"*; and a second row with the link **Manage in TBT Access →** (`admin.php?page=tbt-access&user={id}`).
- Remove the `personal_options_update` / `edit_user_profile_update` hooks for `tbt_access_profile_save()` and delete that function (0.4 confirms no other caller). Remove the profile section's inline script.

### A7 — CSS and JS

- `assets/tbt-access-admin.css`: chips, rows, inline panel, the course list, the dialog and the toast as in the prototype. Prefix every class `tbt-access-adm-`. Desktop and tablet only (no phone work needed); nothing should overflow at 1024 px.
- `assets/tbt-access-admin.js`: vanilla JS, no jQuery needed. Values inserted as text. Esc closes the dialog and the suggestion list.

### A8 — Version and changelog

`TBT_ACCESS_VERSION` and header → `0.9.0`. `CHANGELOG.md` entry in the usual style, ending with: *After deploy (Mariusz): merge, then reload wp-admin (Ctrl+F5). The menu "TBT Access" appears on the left; Users → TBT Access courses is gone (old bookmarks redirect).*

---

## Acceptance (Mariusz, live)

1. Left menu: **TBT Access** with **By person**, **By course**, **Courses & settings**. **Users → TBT Access courses** is gone; opening an old bookmark (`/wp-admin/users.php?page=tbt-access-courses`) lands on **Courses & settings**.
2. **Courses & settings**: the course table, Enforcement, Access check (try one URL) and Import work as before.
3. **By person**: type the first letters of a student's name → suggestions appear as in Register; ↓ + Enter opens the card. Type a name without Polish letters (e.g. "lukasz" for Łukasz, if Register finds it) → found.
4. On `hi@thebluetree.pl`'s card: Platform *Expired 27 Nov 2026* with the refunded order; Cała biblioteka *Lifetime · Set by Mariusz on 2026-11-29*; Better Conversations at Work *Lifetime · Orders: #372038*.
5. Give `hi@` **Everyday Psychology · lifetime** → toast, row turns green; open an Everyday Psychology lesson as `hi@` → it opens. **Undo** → row back to *No access*.
6. `hi@` platform: **+1 month** → *Until {today + 1 month}*; Notes/Teacher Tools open for `hi@`; **Remove** → closed again.
7. **Remove** Better Conversations at Work on `hi@` → the "paid course" dialog with order #372038; **Cancel** → nothing changes. (Don't confirm — or confirm and then Undo.)
8. **Until a date…** with yesterday's date → *"Pick today or a later date."*
9. **Recently changed** shows `hi@` after the changes above; refresh the page → still there; the URL holds `&user=…`.
10. **By course → Persuasive Presentations**: the PwC people, with *Until 4 Mar 2027*; filter the list by a surname. Add `hi@` with *Until…* → appears in the table, count on the left +1; Remove → gone.
11. **Users → Edit user** for `hi@`: the TBT Access section is read-only with the list and **Manage in TBT Access →**, which opens the card. Saving the profile (Update user) changes no access.
12. Users list: the TBT Access columns and bulk actions still work.

---

## Decisions after Phase 0 (Mariusz, 4 Dec 2026)

1. Build the server search over all WordPress users with Register's matching rules (every word must match name / e-mail / login / first / last name; "lukasz" finds "Łukasz" via folding in the query; prefix matches first; ↑ ↓ Enter Esc; name + grey e-mail), plus 2-character minimum, 200 ms debounce, max 8 results, highlighted match. Never load all users into the page.
2. Prototype: `specs/TBT-Access-0.9.0-PROTOTYPE.html`.
3. Exclusive + on sale → "Courses given by hand".
4. Menu position 3.2.
5. SQL blocks of Phase 0 skipped.
6. Also OK: the test reminder returns to the person card with its message; the save endpoint re-reads the grant to confirm the write; new helper `tbt_access_key_grants( $key )`.
