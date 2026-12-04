-- TBT Access 0.8.0 (/shop/ page, top menu, checkout coupon) — Phase 0 checks (READ-ONLY: every statement is a SELECT).
-- How to run: phpMyAdmin > serwer135893_bluetree > SQL tab. Run one block at a time (each starts with -- [0.x]).
-- Table prefix: wp_. Long texts: in the results grid click "+ Options" > "Full texts" > Go.
-- Send results back as a paste or "Export" > CSV, one per block.
-- The report that goes with this file: specs/TBT-Access-0.8.0-PHASE0.md.

USE serwer135893_bluetree;

-- ============================================================================
-- [0.0] Snippets 22, 23, 25: name, scope, active, and the full code.
-- This can stand in for the Code Snippets export (Phase 0.0).
-- Expected: 3 rows, scopes 22 = global, 23 and 25 = front-end, all active.
-- (Needs "Full texts" for the code column. Export as CSV keeps the code whole.)
-- ============================================================================
SELECT id, name, scope, active, priority, modified, code
FROM wp_snippets
WHERE id IN (22, 23, 25);

-- ============================================================================
-- [0.0b] Any OTHER snippet that defines the function names the plugin checks
-- (decision 3), so the switch-over can't be fooled. Expected: only 23 and 25.
-- ============================================================================
SELECT id, name, scope, active
FROM wp_snippets
WHERE code LIKE '%function tbt\_sklep\_render%'
   OR code LIKE '%function tbt\_menu\_ma\_kurs%';

-- ============================================================================
-- [0.3] Snippets that touch menus or the TBT Hub role items.
-- Expected: 25 only (any other active row: tell me).
-- ============================================================================
SELECT id, name, scope, active, priority
FROM wp_snippets
WHERE code LIKE '%wp\_nav\_menu%'
   OR code LIKE '%nav\_menu\_items%'
   OR code LIKE '%tbt-role-%'
   OR code LIKE '%tbt-guest-only%';

-- ============================================================================
-- [0.5] Current card-field meta on the three courses (expected: no rows yet).
-- ============================================================================
SELECT post_id, meta_key, meta_value
FROM wp_postmeta
WHERE post_id IN (371322, 371354, 371389)
  AND meta_key LIKE '\_tbt\_shop\_card%';
