-- TBT Access 0.7.9 ("Dziękujemy" screen) — Phase 0 checks (READ-ONLY: every statement is a SELECT).
-- How to run: phpMyAdmin > serwer135893_bluetree > SQL tab. Run one block at a time (each starts with -- [0.x]).
-- Table prefix: wp_. Long texts: in the results grid click "+ Options" > "Full texts" > Go.
-- Send results back as a paste or "Export" > CSV, one per block.
-- The report that goes with this file: specs/TBT-Access-0.7.9-PHASE0.md.

USE serwer135893_bluetree;

-- ============================================================================
-- [0.1a] Code Snippets that could swap the thank-you template.
-- Expected: no rows. Any row: tell me (hard stop).
-- Skip this block if it says the table wp_snippets doesn't exist.
-- (Needs "Full texts" for the code column.)
-- ============================================================================
SELECT id, name, active, scope, priority, modified, code
FROM wp_snippets
WHERE code LIKE '%thankyou%'
   OR code LIKE '%order-received%'
   OR code LIKE '%locate\_template%'
   OR code LIKE '%wc\_get\_template%';

-- ============================================================================
-- [0.1b] Active theme and child theme. Then in the file manager, check that
-- /wp-content/themes/{stylesheet}/woocommerce/checkout/thankyou.php does NOT exist.
-- ============================================================================
SELECT option_name, option_value
FROM wp_options
WHERE option_name IN ('template', 'stylesheet');

-- ============================================================================
-- [0.2] Account creation at checkout: the four store settings.
-- ============================================================================
SELECT option_name, option_value
FROM wp_options
WHERE option_name IN (
	'woocommerce_enable_guest_checkout',
	'woocommerce_enable_signup_and_login_from_checkout',
	'woocommerce_registration_generate_username',
	'woocommerce_registration_generate_password'
);

-- ============================================================================
-- [0.5] Snippets that use the texts or the helper 0.7.9 removes.
-- Expected: no rows.
-- (Needs "Full texts" for the code column.)
-- ============================================================================
SELECT id, name, active, scope, modified, code
FROM wp_snippets
WHERE code LIKE '%ty\_start%'
   OR code LIKE '%ty\_next%'
   OR code LIKE '%tbt\_shop\_order\_course\_url%'
   OR code LIKE '%tbt\_shop\_text%';
