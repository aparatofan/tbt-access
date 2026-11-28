-- TBT Collections 0.3.0 + TBT Access 0.6.0 — Phase 0 checks (READ-ONLY: every statement is a SELECT, except SETs that only affect this phpMyAdmin session).
-- How to run: phpMyAdmin > serwer135893_bluetree > SQL tab. Run one block at a time (each starts with -- [0.x]).
-- Table prefix: wp_. Long texts: in the results grid click "+ Options" > "Full texts" > Go, otherwise phpMyAdmin cuts them at 50 characters.
-- Send results back as a paste or "Export" > CSV, one per block.
-- The report that goes with this file: specs/TBT-Access-0.6.0-PHASE0.md.

USE serwer135893_bluetree;
SET SESSION group_concat_max_len = 1000000;

-- ============================================================================
-- [0.1a] Every tbt_collection term: ID, name, slug, parent, WordPress's own count (published posts),
-- the real number of lessons per status, and any term meta already stored.
-- Expected: none or a few test terms; "Learn from TED" gone.
-- ============================================================================
SELECT t.term_id,
       t.name,
       t.slug,
       tt.parent,
       tt.count                                                     AS wp_count,
       SUM(p.post_status = 'publish')                               AS published,
       SUM(p.post_status IN ('draft', 'pending', 'future', 'private')) AS not_published,
       SUM(p.post_status = 'trash')                                 AS in_trash,
       (SELECT GROUP_CONCAT(CONCAT(tm.meta_key, '=', LEFT(tm.meta_value, 80)) SEPARATOR ' | ')
          FROM wp_termmeta tm WHERE tm.term_id = t.term_id)         AS term_meta
FROM wp_term_taxonomy tt
JOIN wp_terms t                    ON t.term_id = tt.term_id
LEFT JOIN wp_term_relationships tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
LEFT JOIN wp_posts p               ON p.ID = tr.object_id
WHERE tt.taxonomy = 'tbt_collection'
GROUP BY t.term_id, t.name, t.slug, tt.parent, tt.count
ORDER BY t.name;

-- ============================================================================
-- [0.1b] Lessons that are ALREADY in more than one collection (decision 1: one lesson, one collection).
-- Expected: no rows. Any row here must be fixed by hand before 0.3.0, because the new guard
-- refuses every save that keeps a lesson in two collections.
-- ============================================================================
SELECT p.ID, p.post_title, p.post_status,
       GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ' | ') AS collections
FROM wp_term_relationships tr
JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'tbt_collection'
JOIN wp_terms t          ON t.term_id = tt.term_id
JOIN wp_posts p          ON p.ID = tr.object_id
GROUP BY p.ID, p.post_title, p.post_status
HAVING COUNT(*) > 1
ORDER BY p.ID;

-- ============================================================================
-- [0.1c] (context) The TBT Access course registry as stored today, so the 0.6.0 record change
-- (new "collections" field) is checked against the real data. It holds no personal data.
-- ============================================================================
SELECT option_name, CHAR_LENGTH(option_value) AS chars, option_value
FROM wp_options
WHERE option_name = 'tbt_access_courses';

-- ============================================================================
-- [0.2a] LEVEL as a term: any term in any taxonomy named or slugged like a CEFR level
-- (A1, A2, B1, B2, C1, C2, also "B1+", "B1-B2", "Level B1", "poziom B2"), with how many
-- PUBLISHED posts carry it. A taxonomy with A2/B1/B2/C1 terms on most lessons = a reliable source.
-- ============================================================================
SELECT tt.taxonomy,
       t.term_id,
       t.name,
       t.slug,
       tt.count                       AS wp_count,
       SUM(p.post_status = 'publish') AS published_posts
FROM wp_terms t
JOIN wp_term_taxonomy tt           ON tt.term_id = t.term_id
LEFT JOIN wp_term_relationships tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
LEFT JOIN wp_posts p               ON p.ID = tr.object_id AND p.post_type = 'post'
WHERE t.name REGEXP '^(level |poziom )?(a1|a2|b1|b2|c1|c2)([^0-9]|$)'
   OR t.slug REGEXP '^(level-|poziom-)?(a1|a2|b1|b2|c1|c2)(-|$)'
   OR LOWER(t.name) LIKE '%level%'
   OR LOWER(t.name) LIKE '%poziom%'
   OR LOWER(t.name) LIKE '%cefr%'
GROUP BY tt.taxonomy, t.term_id, t.name, t.slug, tt.count
ORDER BY tt.taxonomy, t.name;

-- ============================================================================
-- [0.2b] LEVEL as post meta: meta keys that look like a level field, on published posts.
-- sample_values = up to 12 different values (first 30 characters each).
-- ============================================================================
SELECT m.meta_key,
       COUNT(DISTINCT m.post_id) AS published_posts,
       SUBSTRING_INDEX(GROUP_CONCAT(DISTINCT LEFT(m.meta_value, 30) ORDER BY m.meta_value SEPARATOR ' | '), ' | ', 12) AS sample_values
FROM wp_postmeta m
JOIN wp_posts p ON p.ID = m.post_id AND p.post_type = 'post' AND p.post_status = 'publish'
WHERE LOWER(m.meta_key) LIKE '%level%'
   OR LOWER(m.meta_key) LIKE '%poziom%'
   OR LOWER(m.meta_key) LIKE '%cefr%'
   OR LOWER(m.meta_key) LIKE '%difficulty%'
GROUP BY m.meta_key
ORDER BY published_posts DESC;

-- ============================================================================
-- [0.2c] LEVEL as text in the lesson body (e.g. a Divi text module "Level: B1").
-- First the totals: how many published posts there are, and how many mention a level word next to a CEFR code.
-- ============================================================================
SELECT COUNT(*)                                                                           AS published_posts,
       SUM(post_content REGEXP '(level|poziom)[^a-z0-9]{1,40}(a1|a2|b1|b2|c1|c2)([^0-9]|$)') AS mention_level_code,
       SUM(post_content LIKE '%tbt-actions%')                                             AS have_tbt_actions_markup
FROM wp_posts
WHERE post_type = 'post' AND post_status = 'publish';

-- [0.2c-sample] Ten examples with 200 characters around the first "level"/"poziom", to see the pattern.
SELECT ID, post_title,
       SUBSTRING(post_content,
                 GREATEST(1, LEAST(IF(LOCATE('level', LOWER(post_content)) = 0, 999999999, LOCATE('level', LOWER(post_content))),
                                   IF(LOCATE('poziom', LOWER(post_content)) = 0, 999999999, LOCATE('poziom', LOWER(post_content)))) - 60),
                 200) AS around_level
FROM wp_posts
WHERE post_type = 'post' AND post_status = 'publish'
  AND post_content REGEXP '(level|poziom)[^a-z0-9]{1,40}(a1|a2|b1|b2|c1|c2)([^0-9]|$)'
ORDER BY ID DESC
LIMIT 10;

-- ============================================================================
-- [0.2d] Where TBT's own tools keep levels: options of TBT Search Table (it shows a level per lesson)
-- and any other option whose name mentions level. First 300 characters of each.
-- ============================================================================
SELECT option_name, autoload, CHAR_LENGTH(option_value) AS chars, LEFT(option_value, 300) AS starts_with
FROM wp_options
WHERE option_name LIKE 'tbtst%'
   OR option_name LIKE '%search_table%'
   OR (LOWER(option_name) LIKE '%level%' AND option_name NOT LIKE '\_transient%' AND option_name NOT LIKE '\_site\_transient%')
ORDER BY option_name;

-- ============================================================================
-- [0.2e] The blue icon panel on lesson cards (.tbt-actions, with a "level" icon): which active
-- Code Snippet prints it, and from what. Skip this block if it errors with "Table ... wp_snippets doesn't exist".
-- ============================================================================
SELECT id, name, scope, active, CHAR_LENGTH(code) AS chars, code
FROM wp_snippets
WHERE active = 1
  AND (code LIKE '%tbt-actions%' OR LOWER(code) LIKE '%level%');

-- ============================================================================
-- [C1] Which editor lessons are edited in: the Classic Editor plugin's settings, Divi's
-- "Enable Classic Editor" setting, and whether the Divi builder is on for published lessons.
-- ============================================================================
SELECT option_name, LEFT(option_value, 200) AS value
FROM wp_options
WHERE option_name IN ('classic-editor-replace', 'classic-editor-allow-users');

SELECT SUBSTRING(option_value, LOCATE('et_enable_classic_editor', option_value), 60) AS divi_classic_editor
FROM wp_options
WHERE option_name = 'et_divi' AND LOCATE('et_enable_classic_editor', option_value) > 0;

SELECT x.builder AS et_pb_use_builder, COUNT(*) AS published_posts
FROM (
  SELECT COALESCE(m.meta_value, '(not set)') AS builder
  FROM wp_posts p
  LEFT JOIN wp_postmeta m ON m.post_id = p.ID AND m.meta_key = '_et_pb_use_builder'
  WHERE p.post_type = 'post' AND p.post_status = 'publish'
) x
GROUP BY x.builder;

SELECT option_value AS active_plugins
FROM wp_options
WHERE option_name = 'active_plugins';
