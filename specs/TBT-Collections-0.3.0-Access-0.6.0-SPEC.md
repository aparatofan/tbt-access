# TBT Collections 0.3.0 + TBT Access 0.6.0 — Collections as courses

**Repos and order of work:**
1. `aparatofan/tbt-collections` → **0.3.0** (PR 1). `TBTCOL_VERSION = '0.3.0'` + header.
2. `aparatofan/tbt-access` → **0.6.0** (PR 2). `TBT_ACCESS_VERSION = '0.6.0'` + header.

TBT Access must keep working when TBT Collections is inactive or older (every call into it behind `function_exists()` / `taxonomy_exists()`).

**Data contract:** no keys renamed. New only: term meta `tbtcol_order` (TBT Collections) and a `collections` field in each record of the option `tbt_access_courses` (TBT Access). No files renamed.
**Prototype (accepted 28 Nov 2026):** project doc `specs/TBT-Access-0.6.0-PROTOTYPE.html` ("Strona kursu (kolekcja)"). Its top grey bar is prototype-only; the simplified tree there = the real Hub tree on the site. Lesson titles, price and the name "Work & Career" are examples.
**Decisions log:** `specs/TBT-Collections-Courses-NOTES.md`.
**Site (28 Nov 2026):** WordPress 7.1.5, PHP 8.5, WooCommerce 11.3.1, Divi 4, site language Polish, TBT Access 0.5.1 live, TBT Collections 0.2.0 live (taxonomy `tbt_collection` on `post`, hierarchical, REST on, rewrite `/collection/<slug>/`). Mariusz deleted the "Learn from TED" collection today.

*Written 28 Nov 2026 from Mariusz's decisions.*

---

## Why

Mariusz will sell themed courses built from ~30 hand-picked lessons that come from different categories. A collection groups them without moving any lesson out of its category. Each collection becomes one course and one product. Personal Productivity and Man and Society (category courses) will later be replaced by collections; nothing about them changes in this release.

## Locked decisions

1. **One lesson, one collection.** A lesson belongs to at most one collection. The editor offers a single choice; every other path (Bulk Edit, Quick Edit, REST, code) is refused with a notice when it would give a lesson a second collection.
2. **Collections are only for paid products.** One collection = one course = one product. A lesson in a collection is paid (unless marked free).
3. **Course ↔ collection link is made by hand (option A).** On **Users → TBT Access courses → Edit**, a new **Collections** field. The course keeps its own name, description and "exclusive" flag. (Several collections per course are allowed by the data, but the screen and docs assume one.)
4. **Lesson order is manual.** On the collection's edit screen, Mariusz drags the lessons into order. A lesson added to the collection later goes to the end. The course page, "Zacznij od lekcji 1" and "Zacznij pierwszą lekcję" follow this order.
5. **Course page = product page.** For a course that contains a collection, the product page gets the automatic **"Program kursu"** section of the prototype. `/collection/<slug>/` redirects to that product page when the course has a published product.
6. **Access rules unchanged** (0.4.0 decision 4): a lesson in a collection course opens with that course's grant, or with any other course it belongs to (e.g. `library` through its category), or when it is free; exclusive courses still win. Grants, lifetime, refunds, the product "Grants" setting — unchanged.
7. **Profile fix:** unticking **Lifetime** on a user's profile with no date entered **removes** the grant (same as Remove). Unticking it with a date sets that date.
8. Customer-facing text Polish, admin English.

---

## Phase 0 — read-only, then stop and report

No code until Mariusz and Claude have read the report.

- **0.1** List the `tbt_collection` terms (ID, name, slug, count). Expected: none or a few test terms; "Learn from TED" gone.
- **0.2** Where a lesson's **level** (A2/B1/B2/C1) is stored on the site, if anywhere: a tag, a category, post meta, a Divi module text, a TBT plugin field. SQL for Mariusz if needed (database `serwer135893_bluetree`, prefix `wp_`, queries start with `USE serwer135893_bluetree;`). **If there is no reliable source, the level pill is left out of the program list** (no new data entry in this release).
- **0.3** Every caller of `tbt_access_course_url()` and what each needs (course home vs. first lesson): product buy card (owned state), thank-you "Zacznij pierwszą lekcję" (`tbt_shop_order_course_url()`), My account "Twoje kursy" (`restrict.php`), locked page. Report the list.
- **0.4** Transients/caches keyed on a course's content (e.g. `tbt_shop_lesson_count()` key uses categories + posts) — all must include `collections`.
- **0.5** How the product page lays out `woocommerce_after_single_product_summary` output inside the 0.5.x grid (which column), so "Program kursu" can span both columns.
- **0.6** Whether WordPress 7.1 Bulk Edit can **remove** a hierarchical term from posts (report what the core UI does for `tbt_collection`).

---

## PR 1 — TBT Collections 0.3.0

### C1 — One collection per lesson in the editor

- Replace the default checkbox box (`tbt_collectiondiv`) with a meta box **"Collection"** (side): radio list of all collections (name + lesson count) plus **"— none —"**. Hierarchy ignored (collections are not nested).
- Block editor: the taxonomy panel is replaced the same way (register `show_in_rest` stays true for the REST guard below, but hide the default panel; provide the radio box as a classic meta box — Divi lessons are edited in the classic screen; report in Phase 0 if not).
- Saving sets exactly one term or none.

### C2 — Guard on every other path

- On `set_object_terms` for taxonomy `tbt_collection`: if the post would end with **more than one** collection, restore `$old_tt_ids` (guard against recursion) and queue an admin notice for the current user (transient, shown once):
  `TBT Collections: "{lesson title}" is already in "{collection}". A lesson can be in one collection only — remove it from there first.` One line per refused lesson (Bulk Edit may refuse several).
- REST: return the restored state; no fatal.
- Quick Edit's checklist: same guard (no UI change needed).

### C3 — Lesson order

- Term meta `tbtcol_order`: array of post IDs, in order.
- **Edit collection screen** (Posts → Collections → Edit): a section **"Lessons in this collection"** — sortable list (WordPress's bundled jQuery UI Sortable) of the collection's posts (all statuses except trash), each row: drag handle, position number, title (link to edit), status if not published, **Remove** (removes the lesson from the collection on save). Saves with the term form. Empty state: "No lessons yet. Choose this collection in a lesson's Collection box."
- When a lesson joins a collection by any path and is not in `tbtcol_order`, append it at the end. When it leaves, drop it from the order.
- Public API (used by TBT Access):
  - `tbtcol_lessons( int $term_id, string $status = 'publish' ): int[]` — ordered IDs: those in `tbtcol_order` that still belong and have the status, then any others by date ascending.
  - `tbtcol_post_collection( int $post_id ): ?WP_Term` — the lesson's collection or null.

### C4 — Collections list

- Posts → Collections list: column **Lessons** (published / total). TBT Access adds a **Course** column through a filter (see A6); TBT Collections only renders what the filter returns.

### C5 — Clean-up

- Remove the activation seed of "Learn from TED" (`tbtcol_activate()` only registers the taxonomy and flushes rewrites).
- `[tbtcol_count]` unchanged.

### C6 — Version and changelog

0.3.0; CHANGELOG (or readme section): one collection per lesson, manual order, API, TED seed removed.

---

## PR 2 — TBT Access 0.6.0

### A1 — Course record

- `tbt_access_normalise_course()` adds `'collections' => int[]` (term IDs, same `$ids` cleaning). Old records without it read as `[]`. Seeds unchanged.

### A2 — Resolver

- `tbt_access_resolve_post_courses()`: when `taxonomy_exists( 'tbt_collection' )` and the post type is in that taxonomy, read the post's `tbt_collection` terms (`get_the_terms`; a `WP_Error` throws like categories) and add every course whose `collections` contains one of them. Build a collection → course keys map once per request (like `tbt_access_category_map()`). Registry order kept.
- Everything built on the resolver (decision, offer, locked view, lock icons, REST/feeds excerpts, admin-bar note, Access check tool) then works unchanged. The Access check reason text names the collection when it's the reason (e.g. `course "Work & Career" (collection)`).

### A3 — Admin course screen

- Edit form: new row **Collections** under Categories — checkbox list of `tbt_collection` terms with lesson counts; when TBT Collections is inactive: "TBT Collections is not active." and the stored value is kept untouched on save.
- Validation on save: a collection already used by **another** course → error notice, course not saved (one collection = one course).
- List view: content column shows collections too (name + published lesson count).

### A4 — Course home and course start

Split today's `tbt_access_course_url()` (keep the function; its result changes only for collection courses):

- `tbt_access_course_url( $key )` — **course home**. Collection course with a published product → the product permalink. Otherwise unchanged (first category, then extra page/post).
- New `tbt_access_course_start_url( $key )` — **first lesson**. Collection course → first ID of `tbtcol_lessons()` for its (first) collection. Otherwise = `tbt_access_course_url()` (no change for category courses).
- Use them per Phase 0.3: buy card owned state and thank-you → **start**; My account "Twoje kursy" → **home**.

### A5 — Product page: "Program kursu" (prototype)

Only for a product whose grant is a course that contains a collection with ≥ 1 published lesson.

- Section after the description, **spanning both columns** of the product grid: heading **Program kursu**; meta line `{N} lekcji · poziom {min}–{max}` (level part only if Phase 0.2 found levels) `· {F} za darmo` (buyers only, only if F > 0).
- Numbered list (`01`, `02`…) in the collection order (`tbtcol_lessons()`), published lessons only. Row: number, title, level pill (if available), state:
  - **Owner** (has the course's grant, or `edit_others_posts`): title is a link; state `Otwórz →`.
  - **Visitor/buyer**: free lesson (`_tbt_access_free`) → title link + green pill **Za darmo** + `Otwórz →`; other lessons → plain title + padlock + `W kursie`. Never link a locked lesson.
- First **10** rows, then button **Pokaż wszystkie {N} lekcji** / **Pokaż mniej** (plain JS toggle; all rows are in the HTML, hidden ones with `hidden`, so it works with JS off as "show all" via `<noscript>` style or by rendering all when JS is off — CC's choice, report it).
- Buyers: closing card under the list — course name, `{N} lekcji · dostęp bez limitu czasu`, price, **Dodaj do koszyka** (same add-to-cart as the buy card).
- Owner: the buy card becomes the prototype's green **"Masz ten kurs"** card: text `Wszystkie {N} lekcji jest otwartych. Kurs znajdziesz też w „Moje konto → Twoje kursy”.`, buttons **Zacznij od lekcji 1** (start URL) and **Moje konto**. Header-bar subline for owners: `Ten kurs jest na Twoim koncie.` No closing card, no price.
- Buy card facts for collection courses: `{N} lekcji z ćwiczeniami i nagraniami` (count from the collection), and when F > 0 a third fact `{F} lekcje/lekcji możesz wypróbować za darmo` (Polish plural via `tbt_shop_plural()`), replacing the "Moje konto" fact. Below the card: `Zobacz program kursu` (anchor `#program`) · `Wypróbuj darmową lekcję` → first free lesson of the collection (fallback: today's 947 rule).
- Polish strings go into the one strings array in `includes/shop.php`. CSS in `tbt-shop.css`, using the 0.5.1 size tokens; rows 44 px min height; phone (< 600 px): level pill under the title, state shows the icon/pill only.
- Lesson count (`tbt_shop_lesson_count()`): include collection lessons; cache key includes `collections` (Phase 0.4).

### A6 — Collection archive and admin column

- `template_redirect`: on `is_tax( 'tbt_collection' )`, when a course contains that collection and has a published product → `wp_safe_redirect( product permalink, 302 )`. Editors (`edit_others_posts`) are not redirected (they can still see the archive). No product → archive unchanged.
- Filter for TBT Collections' list column (C4): course name linked to its edit screen, or `—`.

### A7 — Profile "Lifetime" fix (`includes/grants.php`, `tbt_access_profile_save()`)

- Row had a lifetime grant, Lifetime now unticked, no date → `tbt_access_set( $user_id, $key, false )` (remove), recorded like Remove.
- Lifetime unticked + a date → set that date (end of day), as today for dates.
- The date field is disabled while Lifetime is ticked; the JS already enables it on untick — keep. Add a description line under the row: `Untick Lifetime and leave the date empty to remove access.`

### A8 — Version and changelog

0.6.0; CHANGELOG: collections in courses, program on the product page, collection redirect, course start URL, Lifetime fix.

---

## Out of scope

- Turning Personal Productivity / Man and Society into collections (Mariusz's content work, then a switch-over: new collection courses and products, old products to Draft, then delete).
- Collections in the locked-lesson screen wording (it already names the course; no change), My account in TBT style, emails, Przelewy24.
- Any new "level" data entry.

## After deploy (Mariusz)

Merge PR 1, check, then PR 2. LiteSpeed → **Toolbox → Purge All** after each.

## Acceptance checklist (live)

Set-up: a test collection **"Test kolekcja"** with 4 lessons from two different categories (one marked free), a test course "Test kurs" (Collections: Test kolekcja), a **Draft** test product granting it at 1 zł — publish the product only for the test, then back to Draft. Test account `hi@` (no grants) unless stated.

TBT Collections:
- [ ] Lesson editor: Collection box with radio buttons; choosing another collection moves the lesson; "— none —" removes it.
- [ ] Bulk Edit adding "Test kolekcja" to a lesson already in another collection → refused, notice names lesson and collection.
- [ ] Edit collection screen: 4 lessons, drag to a new order, save, order kept; Remove takes a lesson out.
- [ ] A lesson added later appears at the end.
- [ ] Collections list: Lessons column; Course column shows "Test kurs".

TBT Access:
- [ ] Course edit screen: Collections row; choosing a collection used by another course is refused.
- [ ] Signed out, a test lesson that isn't free → locked page offering "Test kurs" with the product; the free one opens.
- [ ] Product page (signed out and as `hi@`): Program kursu in the saved order, numbers, Za darmo on the free lesson (opens), padlocks on the rest (not links), meta line, closing card with price.
- [ ] More than 10 lessons (add some or test with a real collection): first 10 + "Pokaż wszystkie" works.
- [ ] Buy as `hi@` with a 100 % coupon: thank-you **Zacznij pierwszą lekcję** → lesson 1 of the order; all test lessons open; product page shows "Masz ten kurs", **Zacznij od lekcji 1**, every row a link, no price.
- [ ] My account "Twoje kursy" → the product page.
- [ ] `/collection/test-kolekcja/` → redirects to the product page (signed out, `hi@`); Mariusz (editor) sees the archive.
- [ ] Refund the test order: lessons lock again.
- [ ] Profile: give `hi@` a lifetime grant, untick Lifetime with no date, Update → grant removed. Lifetime unticked + a date → that date.
- [ ] Personal Productivity and Man and Society products, locked pages and buyers unchanged.
- [ ] Phone (375 px): program rows readable, nothing wider than the screen.
- [ ] Clean-up: test product back to Draft, test grant removed, test collection and course deleted (or kept as Draft for later).
- [ ] PHP error log: no new warnings from `tbt-access` or `tbt-collections`.
