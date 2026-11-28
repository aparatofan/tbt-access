# TBT Collections 0.3.0 + TBT Access 0.6.0: Phase 0 report

The spec says: read-only inventory first, **no code until Mariusz and Claude have read the report**. This is that report. I answered what the plugins' own code and WordPress core can answer (0.3, 0.4, 0.5, 0.6). 0.1 and 0.2 need the live database, so they're in the SQL kit `specs/TBT-Access-0.6.0-PHASE0.sql`, along with one more check the spec asks for under C1 (which editor lessons are edited in). Nothing here changes the site.

---

## 1. Run the SQL

phpMyAdmin → `serwer135893_bluetree` → **SQL** tab. Run one block at a time; each starts with `-- [0.x]`. Before running 0.1c, 0.2c-sample, 0.2e and the C1 blocks, click **+ Options → Full texts → Go**, or phpMyAdmin cuts the long texts. Send back each result as a paste or CSV.

All blocks are SELECTs. I ran the kit on MariaDB 10.11 against a mock WordPress schema, in normal and `ONLY_FULL_GROUP_BY` mode.

| Block | Spec item | What it answers |
|---|---|---|
| 0.1a | 0.1 | Every `tbt_collection` term: ID, name, slug, parent, WordPress count, lessons per status, term meta |
| 0.1b | 0.1 / decision 1 | Lessons **already** in two or more collections. Must be empty before 0.3.0 goes live: the new guard refuses any save that keeps a lesson in two |
| 0.1c | context | The stored course registry (`tbt_access_courses`), to check the new `collections` field against real records |
| 0.2a | 0.2 | Level as a **term** (tag, category or other taxonomy named A1–C2 / "Level …" / "poziom …"), with published-lesson counts |
| 0.2b | 0.2 | Level as **post meta** (keys with level / poziom / cefr / difficulty), with sample values |
| 0.2c | 0.2 | Level as **text** in the lesson body ("Level: B1"): totals plus 10 examples |
| 0.2d | 0.2 | TBT Search Table's options (it shows a level per lesson, see below) and other options named "level" |
| 0.2e | 0.2 | The active Code Snippet that prints the blue `.tbt-actions` panel (it has a level icon). Skip if `wp_snippets` doesn't exist |
| C1 | C1 | Classic Editor plugin settings, Divi's "Enable Classic Editor", Divi builder on/off for published lessons, active plugins |

### 0.2: one thing to paste besides the SQL

Two TBT tools already show a level per lesson, so a source probably exists:

- **TBT Search Table** outputs "title, URL, level and tags" for each lesson (0.4.0 Phase 0, `TBTST_Sources::lesson()`).
- The blue icon panel on lesson cards (`.tbt-actions`) has a **level** icon.

Neither is in the two repositories this session can see. If 0.2a–0.2e don't make it obvious, please paste the part of TBT Search Table's `TBTST_Sources::lesson()` that reads the level (Plugins → Plugin File Editor → TBT Search Table, or from its repository). **Rule from the spec:** if there's no reliable source, the level pill and the "poziom B1–C1" part of the meta line are left out.

---

## 2. Findings from the code

### 0.3: Callers of `tbt_access_course_url()`

Three call sites today, plus one the spec lists that doesn't call it:

| # | Where | Code | Needs | 0.6.0 |
|---|---|---|---|---|
| 1 | Product buy card, **owned** state ("Masz już ten kurs" notice + **Przejdź do kursu**) | `includes/shop.php` `tbt_shop_buy_card()` | first lesson | **start**. For collection courses the whole owned block becomes the green "Masz ten kurs" card (A5). Category courses keep today's notice and button; their start URL = today's URL |
| 2 | Thank-you **Zacznij pierwszą lekcję** | `includes/shop.php` `tbt_shop_order_course_url()` ← `templates/woocommerce/checkout/thankyou.php` | first lesson | **start** |
| 3 | My account **Twoje kursy** → "Przejdź do kursu" | `includes/restrict.php` (Twoje kursy list) | course home | **home** (the product page for collection courses) |
| — | Locked page | `templates/locked.php` | — | **Doesn't call it.** Its course card links the product (`$product->get_permalink()`), and the "try" links are lesson permalinks. Nothing to change |

### 0.4: Caches keyed on a course's content

- **Transient `tbt_shop_lessons_{md5}`** (`tbt_shop_lesson_count()`, 1 hour). This is the only one. Its key is `key | categories | posts` today.
  - Adding `collections` to the key handles a course that gains or loses a collection. It **does not** handle a lesson that joins or leaves a collection the course already has (same IDs, same key, a stale count for up to an hour).
  - **Proposal:** the key also includes each of the course's collections' `tbtcol_order`. That meta changes whenever a lesson joins or leaves (C3 appends or drops it), so the count follows membership changes at once. No new option or key is needed, so the data contract holds. A lesson that goes from draft to published is still counted within the hour, as categories are today.
- **Request caches** (static, per page load): `tbt_access_courses()` and the resolver cache (`cat_map`, `term`, `post`). The new collection → course map goes into the same resolver cache, so `tbt_access_save_courses()` already flushes it.
- Other transients (`tbt_access_dup_product_*`, `tbt_access_course_problems_*`, `tbt_access_course_draft_*`, `tbt_access_no_teacher_role`, `tbt_access_product_notice_*`) aren't keyed on course content. The course draft transient stores the whole submitted record, so it carries `collections` once A3 adds it to the form.

### 0.5: Where `woocommerce_after_single_product_summary` output sits in the grid

From `assets/tbt-shop.css` (T2) and the hooks in `shop.php`:

- `div.product` is a 2-column grid (`1.1fr | 1fr`). Divi's `.clearfix` wrapper is `display: contents`, so the gallery, `.summary` and everything printed on `woocommerce_after_single_product_summary` are **direct grid items**.
- Rule `div.product > * { grid-column: 1 }`: everything goes to the **left column** by default. Gallery = row 1. `.summary` (buy card) = column 2, rows 1–2. `.tbt-shop-desc` (our description, priority 10 on that hook) = column 1, row 2.
- ≤ 860 px: one column. Gallery row 1, summary row 2, description row 3.

**Plan for "Program kursu":** print `<section class="tbt-prog" id="program">` on the same hook at **priority 15** (after the description). CSS: `grid-column: 1 / -1; grid-row: 3`, and `grid-row: 4` under 860 px. It then spans both columns under the gallery, description and buy card, as in the prototype. If a product has no description, row 2 stays empty and collapses (the summary still spans 1–2).

### 0.6: Can WordPress Bulk Edit remove a `tbt_collection` term?

**No.** I checked `bulk_edit_posts()` (`wp-admin/includes/post.php`) and `inline-edit-post.js` in current WordPress core (trunk, 7.3-alpha; this code hasn't changed since the 6.x line, so 7.1.5 behaves the same):

- For every taxonomy except `category`, bulk edit sends `array_merge( current terms, ticked terms )`. It can **only add**. Unticking a box does nothing.
- The tri-state ("some selected posts have this") checkboxes, which make removal possible, exist **only for Categories** (`indeterminate_post_category[]`).

What that means for 0.3.0:

- Bulk Edit is purely an *add* path. Ticking "Test kolekcja" for lessons already in another collection always reaches `set_object_terms` with two terms, so the C2 guard refuses it and names each lesson.
- Ticking the collection a lesson is already in gives the same single term, so nothing is refused.
- To remove lessons from a collection, use the new **Remove** on the Edit collection screen (C3) or "— none —" in the lesson editor. No bulk removal; that matches the spec.
- **Quick Edit** sends the full checklist (a replace, not a merge). Ticking two boxes there reaches the guard and is refused. Moving a lesson from one collection to another with Quick Edit (untick one, tick another) works.

### C1: Which editor lessons use

The C1 SQL block answers this (Classic Editor plugin, Divi's classic-editor setting, Divi builder per lesson). The build covers both cases anyway:

- The "Collection" radio box is a classic meta box (`add_meta_box`, side). The core checkbox box is removed with `remove_meta_box( 'tbt_collectiondiv' )`.
- In the block editor, the core taxonomy panel is hidden by setting `visibility.show_ui = false` in the taxonomy's REST response (`rest_prepare_taxonomy`). The taxonomy itself stays `show_in_rest`, so the C2 guard covers REST writes. The classic meta box then shows in the block editor's meta-box area.
- The meta box saves through its own nonce. It always ends with exactly one term or none (`wp_set_object_terms( $id, [ $term ] | [], 'tbt_collection' )`), so "choose another collection" is a move that the guard allows.

---

## 3. How I'll build the parts the spec leaves to me

- **"Pokaż wszystkie" with JS off (A5, CC's choice).** Every row is in the HTML. Rows 11+ carry `hidden` and the class `is-more`. A `<noscript><style>` right after the list shows them and hides the button. With JS on, the button toggles `hidden` and its label (`Pokaż wszystkie {N} lekcji` / `Pokaż mniej`) and keeps `aria-expanded` in step. The script is a few lines inline after the list, so there's no new asset file.
- **Several collections on one course.** The data allows it; the screen and docs assume one. Program list = the collections in the course's stored order, each in its `tbtcol_lessons()` order, no duplicates. Start URL = first lesson of the first collection that has one.
- **Course with both categories and a collection.** Program list = collection lessons only (it's "the collection's program"). Lesson count fact (`tbt_shop_lesson_count()`) = union of categories, extra posts and collection lessons, deduplicated. For a collection-only course that equals the collection count, which is what the spec asks for.
- **Owned state scope.** The green "Masz ten kurs" card, the owner subline in the header bar and "every row a link" apply **only to collection courses**, as the spec scopes A5. Category courses (Personal Productivity, Man and Society) keep today's owned notice. This keeps checklist item "products … unchanged".
- **"Owner" on the product page** = has the course's grant, or `edit_others_posts`, as the spec says. Editors see the owner view and no buy card. Please confirm that's what you want when checking the page as yourself. To see the buyer view, use the `hi@` account.
- **"Wypróbuj darmową lekcję" link** = first published `_tbt_access_free` lesson in collection order. If there's none, today's 947 rule.
- **Guard notices (C2).** Stored per user in a transient (5 minutes) and shown once on the next admin screen, one line per refused lesson. A REST save gets the restored terms back with no error, and the notice shows on the next admin page load.
- **Order upkeep (C3).** Joining appends to `tbtcol_order`, leaving drops the ID. A hook on `set_object_terms` handles every path: editor, Quick/Bulk Edit, REST, code. Deleting a lesson for good drops it too. Trashing keeps it, so a restored lesson keeps its place. `tbtcol_lessons()` filters by status anyway.
- **Files.** Nothing renamed. TBT Collections stays one file unless the edit-screen JS needs its own (it can be inline, using the bundled `jquery-ui-sortable`). TBT Access: the collection parts go into the existing `courses.php` (record, resolver, admin, URLs) and `shop.php` (program, buy card, redirect), and the Lifetime fix into `grants.php`. CSS goes in `tbt-shop.css`.

## 4. Questions for you

- **Q1. 0.1b:** if any lesson is already in two collections, which one should it keep? (Fix it by hand before merging PR 1; the guard would refuse any later edit of that lesson's collections until it's down to one.)
- **Q2. Level:** answered by the SQL, or by the TBT Search Table snippet above.
- **Q3. Editors and the product page:** OK that an editor sees the owner view (no price, no add-to-cart) on collection-course products? (It follows the spec's "Owner" rule. The archive redirect already exempts editors in the same way.)
- **Q4. Notes file:** the spec points to `specs/TBT-Collections-Courses-NOTES.md`. It isn't in either repository and wasn't attached. If it holds anything beyond the spec, please attach it. The spec and the prototype are now in `specs/` (same names as attached).

## What happens next

Send the results of the SQL blocks (and the TBT Search Table snippet if 0.2 is unclear) and answers to Q1–Q4. I'll then finish this report and build PR 1 (TBT Collections 0.3.0), then PR 2 (TBT Access 0.6.0).

---

## Answers (28 Nov 2026, checked on the live site)

- **0.1 / Q1:** no `tbt_collection` terms at all (REST `/wp/v2/tbt_collection` returns `[]`). No lesson in two collections; nothing to fix before PR 1.
- **0.2 / Q2:** level = post tags "CEF A1" … "CEF C2" (TBT Search Table's rule, `TBTST_Format::cef_level()`: first tag matching `/^\s*cef\s*(a1|a2|b1|b2|c1|c2)\s*$/i`), fallback post meta `_tbtlb_level` (one valid level only). Live counts: B1 319, B2 225, C1 37, A2 34, A1 8, C2 4 (657 published posts). "CEF 1" and "CEFR B2" are ignored. Implemented inside TBT Access (no dependency on TBT Search Table). No level → no pill; the meta line's "poziom" part only when levels are found.
- **C1:** SQL not needed; the build covers both editors.
- **Q3:** yes — editors see the owner view on collection-course product pages; the buyer view is checked with `hi@`.
- **Q4:** the notes file holds only decisions already in the spec.
- Section 3 build choices approved as written.
