# TBT Access 0.9.0 (own admin menu: By person / By course): Phase 0 report

Read-only. Nothing on the site was changed, and there is no plugin code in this branch yet. The spec says to stop and report.

Sources:
- this repository (`main` = 0.8.0, live);
- `aparatofan/mm_register` (TBT Register), default branch: `assets/js/admin.js`, `includes/class-mmr-ajax.php`, `includes/class-mmr-data.php`, `includes/class-mmr-db.php`, `includes/class-mmr-plugin.php`, `includes/pages/classes.php`, `includes/pages/students.php`;
- `aparatofan/TBT-Hub`, default branch: `tbt-hub.php`.

**Not in this session:** the prototype `specs/TBT-Access-0.9.0-PROTOTYPE.html` (a project doc, not in the repo). I need it before A3/A4/A7 so the layout, wording and CSS match. Please add it to the branch or send it.

**0.1 hits the hard-stop condition as worded, but I don't think it should stop the release.** Register's student search is **not** a WordPress-user search: it filters Register's own `mmr_students` table, which is put into the page as JSON, in the browser. Its *code* can't run over WordPress users. Its *behaviour* (matching, Polish letters, ordering, keyboard, row look) can be copied exactly onto a new server endpoint, which A2 already asks for. **Mariusz: OK to go ahead that way (proposal in 0.1)?**

**0.3: no hard stop.** Every link to the old screen either goes through `tbt_access_courses_screen_url()` or is in the list of three below, which A1 already covers.

---

## 0.1 Register's search

### What it is

There are two type-ahead searches in Register. Neither runs over WordPress users.

1. **Class members, student field** (`assets/js/admin.js:317–527`, `initMemberSearch()`). This is "the student search". Data: `includes/pages/classes.php:400`, `<script type="application/json" id="mmr-member-students">` with **every** Register student (`{id, name, email}`) from the table `{prefix}mmr_students` (`includes/class-mmr-db.php:193`: `name`, `email`, `email_2`, `phone`, …, no link to `wp_users`). All matching happens in the browser.
2. **Calendar class picker** (`admin.js:975–1054`): AJAX `mmr_search_classes` (`includes/class-mmr-ajax.php:54`), `current_user_can( MMR_CAP )` + `check_ajax_referer( 'mmr_ajax', 'nonce' )`, SQL `name LIKE %term%` on classes. 150 ms debounce. Classes only, no folding in SQL.

### Behaviour of the student search (the one to copy)

| | Register (`initMemberSearch`) |
|---|---|
| Endpoint | none: whole list in the page, filtered client-side |
| Capability / nonce | page capability only (`MMR_CAP`) |
| Fields | `name` (one field, "First Last") and `email` |
| Matching | the text is split into words; **every** word must appear somewhere in the name or the e-mail (`admin.js:367–372`) |
| Polish letters | `foldText()` (`admin.js:322–328`): lower-case, `ł → l`, then NFD and strip the accents. **"lukasz" finds "Łukasz"**, "slawek" finds "Sławek" |
| Order | names with a word that **starts** with the first typed word come first, the rest A–Z (`admin.js:374–381`) |
| Minimum characters | none: focus alone opens the list (all students) |
| Debounce | none (local data) |
| Result count | no limit (scrolling list) |
| Keyboard | ↓ ↑ (wraps), Enter picks the highlighted item (top one by default once something is typed), Esc closes the list first (`admin.js:484–508`) |
| Highlight of the matched part | no |
| Row | name, then the e-mail muted underneath (`.mmr-pi-name`, `.mmr-pi-meta`) |
| Empty | "No matching students" |

### Why it doesn't fit as it is

- It searches Register students, not WordPress users. Many site users (buyers, PwC people) aren't Register students, and Register students have no WordPress user ID.
- "Whole list in the page" over all WordPress users would put every user's e-mail into the page source and grow the page with the user count (≈ 80 bytes per user). Block **[0.1b]** of the SQL kit gives the count.

### Proposal (A2)

Server endpoint `wp_ajax_tbt_access_user_search`, as A2 specifies, with Register's matching rules:

- **Fields:** `display_name`, `first_name`, `last_name` (usermeta), `user_email`, `user_login`.
- **Each typed word must match one of the fields** (Register's rule). Words are folded in PHP with the same rule as `foldText()` (lower-case, `ł → l`, strip accents).
- **Polish letters in SQL:** each field is compared as `REPLACE(…REPLACE(LOWER(col),'ą','a')…,'ż','z') LIKE '%word%'` (ą ć ę ł ń ó ś ź ż). This doesn't depend on the table collation; `ł` in particular isn't equal to `l` in some MySQL collations. Each column gets an explicit `COLLATE` so mixed table collations can't cause "Illegal mix of collations" (seen on this host in 0.4.0). Blocks **[0.1a]**, **[0.1c]** and **[0.1d]** check this on the live database.
- **Order:** Register's rule (a name word starting with the first typed word comes first), then display name. Done in PHP on up to 50 SQL rows, then cut to **8**.
- What Register lacks and the spec adds: **2 characters** minimum, **200 ms** debounce, **8 results**, matched part highlighted (built with text nodes, no HTML), *No user matches “…”*.
- Keyboard and row look exactly as in Register: ↓ ↑ wrap; Enter takes the highlighted item (the top one by default); Esc closes the list; row = **display name**, then *e-mail · login* muted.
- All WordPress users, every role.

## 0.2 Menu position

- TBT Hub, `tbt-hub.php:518–533`: `add_menu_page( 'TBT', 'TBT', 'edit_posts', TBT_HUB_SLUG, …, 'dashicons-welcome-learn-more', 3 )`, on `admin_menu` priority 9.
- TBT Register, `includes/class-mmr-plugin.php:83–91`: own top-level menu "TBT Register", slug `mmr-calendar`, position **3.1**.
- **TBT Access: position 3.2** (right after TBT and TBT Register; Register already shows that a decimal position works on this site). If you want TBT Access *before* Register, 3.05.

## 0.3 Links to the old screen

**Through `tbt_access_courses_screen_url()`** (all move with the function):
- `includes/courses.php`: 1261 (back from import), 1325 (Add course), 1363 (edit links), 1424 (Import button), 1480 (back from edit), 1600, 1700, 1707, 1730, 1737, 1760 (redirects after save, delete, enforce), 2341 (TBT Collections' list: the course cell);
- `includes/migrate.php:366` (redirect after import);
- `includes/restrict.php:655` (admin-bar "locked for others" link).

**Not through it:**
1. `courses.php:1177`, `add_users_page()` in `tbt_access_courses_menu()`: removed in A1.
2. `courses.php:1956–1957`, the Access check form: `action="users.php"` + hidden `page=tbt-access-courses`. A1 changes it to `admin.php`.
3. `grants.php:1620–1621`, the test-reminder redirect: back to the profile, else `users.php` (the Users list, not this screen). It changes in A3 (see 0.4).

Not affected: the forms post to `admin-post.php`; `courses.php:2190` (bulk notice) is about the Users list itself. TBT Hub and TBT Register have no link to this screen.

**Old bookmarks:** they can be redirected. `wp-admin/admin.php` runs `admin_init` before it looks up the plugin page, so the redirect in A1 runs before "Sorry, you are not allowed to access this page". `menu.php`'s `user_can_access_admin_page()` check runs earlier still. I'll also hook the same redirect to `admin_page_access_denied`, in case that check refuses the old URL first, and test both.

## 0.4 Profile code

| Function | Callers | On the new screens |
|---|---|---|
| `tbt_access_profile_section()` | `show_user_profile`, `edit_user_profile` (`grants.php:1340–1341`) | rewritten read-only (A6); its inline script goes |
| `tbt_access_profile_save()` | only `personal_options_update`, `edit_user_profile_update` (`grants.php:1510–1511`) | **no other caller**: hooks and function deleted (A6) |
| `tbt_access_profile_keys()` | profile section and profile save only | **reused as is**: known keys + held keys that are no longer defined, labelled "{key} (no longer defined)", which is the "Other" group |
| `tbt_access_status_text()` | profile section only | not reused: it says `until 2026-12-31` (ISO, lower-case). The chips and the read-only list need *Until 4 Mar 2027* / *— until 4 Mar 2027*, so I'll add one date helper (`d M Y`, site timezone). The old function stays (harmless). |
| `tbt_access_grant_source_html()` | profile section only | **reused as is** (orders with links + status, "Set by … on 2026-11-29", "Migrated from Memberships …"), as acceptance 4 expects |
| `admin_post_tbt_access_test_reminder` | button on the profile | **reused**, two small changes: it redirects to `admin.php?page=tbt-access&user={id}&tbt_access_test=…` (the profile won't have the button any more), and `tbt_access_test_reminder_notice()` (now `user-edit.php` / `profile.php` only) also shows on the By person page |

Two things in `tbt_access_set()` matter for A5:
- **It swallows exceptions** (`try/catch` inside, `grants.php:385–420`), so A5 can't tell "saved" from "failed" by catching. A5 will re-read the grant after the write (`tbt_access_get_grants( $id, true )`, then read again) and return *"Couldn't save. Nothing was changed."* if the result isn't what was asked.
- Removing (`until = false`) records no source. That's the same as the profile today.

**Undo:** the transient keeps only **that key's** previous grant (or "none"). Undo writes back only that key into the user's current grants with `tbt_access_save_grants()`, so a change to another key in the 10 seconds isn't lost.

## 0.5 Holders, including expired

`tbt_access_grant_holders()` (`courses.php:1132`): one query `SELECT user_id, meta_value FROM usermeta WHERE meta_key = 'tbt_access_grants'`; keeps active ones only; static cache for the request.

Proposed helper next to it:

```php
/**
 * Everyone with a grant for one key, expired included.
 * @return array<int,array> user_id => normalised grant (until, orders, updated, source?)
 */
function tbt_access_key_grants( string $key ): array
```

- The same single query, plus `AND meta_value LIKE '%s:{len}:"{key}";%'` (the serialised array key) so only users who have that key come back. The PHP check after `maybe_unserialize()` decides; the `LIKE` only narrows.
- Grants normalised the same way as `tbt_access_get_grants()` (`until`, `orders`, `updated`, `source`).
- Names and e-mails: one `get_users( [ 'include' => ids, 'fields' => [ 'ID', 'display_name', 'user_email' ] ] )`.
- The header count (*{n} with a grant*) comes from it. The left column keeps `tbt_access_grant_holders()` (active only). The `counts` A5 returns are computed after the write. `tbt_access_grant_holders()`'s static cache is still empty at that point in an AJAX request, so the count is fresh.

## 0.6 Grouping

All the data is there:

| Group | Rule | Source |
|---|---|---|
| Platform | key `platform` | `tbt_access_grant_keys()` |
| Library | key `library` | course registry (seeded record "Cała biblioteka") |
| Courses on sale | course key with `tbt_access_course_product( $key )` (published product granting it) | price: `wc_get_product()->get_price()` through `wc_price()`, as "On sale · 49 zł" |
| Courses given by hand | `course['exclusive']` | registry |
| Older courses (not on sale) | other course keys | registry |
| Other | keys the user holds that aren't defined | `tbt_access_profile_keys()` |

Registry order inside a group: `tbt_access_courses()` keeps the stored order.

**One overlap to decide:** a course that is **exclusive and has a product**. I propose **exclusive wins** ("Courses given by hand"), the same priority as `tbt_access_offer_for()` (`courses.php:896`: exclusive first, then product). Today Persuasive Presentations and English for Graphic Designers are exclusive. If either has a product, it would still show under "given by hand". **Mariusz: OK?**

Library kind line: the spec's fixed text "Learning English, General Interest, Personal Development". The library has 5 categories (668, 497, 498, 507, 1738), so I won't build the line from them.

---

## Waiting on

1. **Go-ahead on 0.1**: server search over all users with Register's matching rules, instead of Register's "whole list in the page".
2. **The prototype** `TBT-Access-0.9.0-PROTOTYPE.html`.
3. Optional: blocks [0.1a]–[0.1d] of `specs/TBT-Access-0.9.0-PHASE0.sql` (collation and user count). Without them I'll keep the REPLACE folding, which works whatever the collation.
4. Exclusive + product → "given by hand" (0.6)?
5. Menu position 3.2, after TBT Register (0.2)?
