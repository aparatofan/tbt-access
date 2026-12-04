-- TBT Access 0.9.0 (own admin menu: By person / By course) — Phase 0 checks (READ-ONLY: every statement is a SELECT).
-- How to run: phpMyAdmin > serwer135893_bluetree > SQL tab. Run one block at a time (each starts with -- [0.x]).
-- Table prefix: wp_. Send results back as a paste or "Export" > CSV, one per block.
-- The report that goes with this file: specs/TBT-Access-0.9.0-PHASE0.md.

USE serwer135893_bluetree;

-- ============================================================================
-- [0.1a] Collation of the columns the person search reads.
-- Tells whether "lukasz" LIKE-matches "Łukasz" without help (it decides how
-- much folding the SQL has to do itself).
-- ============================================================================
SELECT TABLE_NAME, COLUMN_NAME, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND ( ( TABLE_NAME = 'wp_users' AND COLUMN_NAME IN ('user_login', 'user_email', 'display_name') )
     OR ( TABLE_NAME = 'wp_usermeta' AND COLUMN_NAME = 'meta_value' ) );

-- ============================================================================
-- [0.1b] How many users the search runs over (decides server search vs.
-- Register-style "whole list in the page").
-- ============================================================================
SELECT COUNT(*) AS users FROM wp_users;

-- ============================================================================
-- [0.1c] Does the database itself treat ł = l and ą = a? Expected with
-- utf8mb4_unicode_ci: a_eq_a = 1; l_eq_l may be 0 (that's why the plan folds
-- ł in SQL with REPLACE).
-- ============================================================================
SELECT
  ( _utf8mb4'łukasz' COLLATE utf8mb4_unicode_ci = _utf8mb4'lukasz' ) AS l_eq_l_unicode,
  ( _utf8mb4'ą' COLLATE utf8mb4_unicode_ci = _utf8mb4'a' )           AS a_eq_a_unicode,
  ( _utf8mb4'łukasz' COLLATE utf8mb4_unicode_520_ci = _utf8mb4'lukasz' ) AS l_eq_l_520;

-- ============================================================================
-- [0.1d] The proposed folded match, on real data: users whose display name,
-- first or last name contains "lukasz" once Polish letters are folded.
-- Expected: every Łukasz on the site (ids + names only).
-- ============================================================================
SELECT u.ID, u.display_name
FROM wp_users u
LEFT JOIN wp_usermeta fn ON fn.user_id = u.ID AND fn.meta_key = 'first_name'
LEFT JOIN wp_usermeta ln ON ln.user_id = u.ID AND ln.meta_key = 'last_name'
WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
        LOWER(CONCAT_WS(' ', u.display_name, fn.meta_value, ln.meta_value)),
        'ą','a'),'ć','c'),'ę','e'),'ł','l'),'ń','n'),'ó','o'),'ś','s'),'ź','z'),'ż','z')
      LIKE '%lukasz%'
LIMIT 20;
