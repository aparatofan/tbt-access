-- TBT Access 0.7.0 ("Moje konto") — Phase 0 checks (READ-ONLY: every statement is a SELECT, except SETs that only affect this phpMyAdmin session).
-- How to run: phpMyAdmin > serwer135893_bluetree > SQL tab. Run one block at a time (each starts with -- [0.x]).
-- Table prefix: wp_. Long texts: in the results grid click "+ Options" > "Full texts" > Go, otherwise phpMyAdmin cuts them at 50 characters.
-- Send results back as a paste or "Export" > CSV, one per block.
-- The report that goes with this file: specs/TBT-Access-0.7.0-PHASE0.md.

USE serwer135893_bluetree;
SET SESSION group_concat_max_len = 1000000;

-- ============================================================================
-- [0.1] The My account page: which page WooCommerce uses, and its full Divi content.
-- Expected: page 5193 (/my-account/), two Divi sections: the "TBT TOOLS HEADER" hero
-- (MY DASHBOARD + [tbt_tree]) and a code module with [woocommerce_my_account] and
-- [plugin_delete_me]Delete Your Account[/plugin_delete_me]. Anything else: tell me.
-- (Needs "Full texts".)
-- ============================================================================
SELECT o.option_value                       AS woocommerce_myaccount_page_id,
       p.ID, p.post_name, p.post_status, p.post_modified,
       (SELECT meta_value FROM wp_postmeta WHERE post_id = p.ID AND meta_key = '_wp_page_template')   AS page_template,
       (SELECT meta_value FROM wp_postmeta WHERE post_id = p.ID AND meta_key = '_et_pb_use_builder') AS divi_builder,
       CHAR_LENGTH(p.post_content)          AS chars,
       p.post_content
FROM wp_options o
JOIN wp_posts p ON p.ID = CAST(o.option_value AS UNSIGNED)
WHERE o.option_name = 'woocommerce_myaccount_page_id';

-- ============================================================================
-- [0.2 / 0.3 / 0.4] Code Snippets that touch My account: menu items ("Learning history"),
-- account hooks, endpoint URLs, the e-mail verification prompt, Delete Me.
-- Skip this block if it says the table wp_snippets doesn't exist.
-- If "Learning history" is not found here, it is in the child theme "thebluetree"
-- (Appearance > Theme File Editor > functions.php): please search there for "learning".
-- (Needs "Full texts" for the code column.)
-- ============================================================================
SELECT id, name, active, scope, priority, modified,
       CHAR_LENGTH(code) AS chars,
       code
FROM wp_snippets
WHERE code LIKE '%woocommerce\_account%'
   OR code LIKE '%woocommerce\_before\_account%'
   OR code LIKE '%woocommerce\_after\_account%'
   OR code LIKE '%woocommerce\_edit\_account%'
   OR code LIKE '%woocommerce\_get\_endpoint\_url%'
   OR code LIKE '%woocommerce\_my\_account%'
   OR code LIKE '%woocommerce\_customer\_email\_verification%'
   OR code LIKE '%is\_account\_page%'
   OR code LIKE '%my-account%'
   OR code LIKE '%learning-history%'
   OR code LIKE '%learning history%'
   OR code LIKE '%plugin\_delete\_me%'
ORDER BY active DESC, id;

-- ============================================================================
-- [0.2] My account endpoint slugs (an empty value hides that menu item), and the
-- active plugins list (to know which plugins can add menu items or account hooks).
-- ============================================================================
SELECT option_name, option_value
FROM wp_options
WHERE option_name LIKE 'woocommerce\_myaccount\_%\_endpoint'
   OR option_name IN ('woocommerce_logout_endpoint', 'active_plugins', 'template', 'stylesheet')
ORDER BY option_name;

-- ============================================================================
-- [0.4] Why the orange "Potwierdź swój adres email…" bar shows (WooCommerce 11 customer
-- e-mail verification): the e-mail setting, guest checkout, and the test account's state.
-- verified = 1 means the bar is already gone for that user.
-- ============================================================================
SELECT option_name, option_value
FROM wp_options
WHERE option_name IN ('woocommerce_customer_verify_email_settings', 'woocommerce_enable_guest_checkout',
                      'woocommerce_enable_checkout_login_reminder', 'woocommerce_feature_order_withdrawal_enabled')
ORDER BY option_name;

SELECT u.ID, u.user_email,
       (SELECT meta_value FROM wp_usermeta WHERE user_id = u.ID AND meta_key = 'wp_capabilities')        AS roles,
       (SELECT meta_value FROM wp_usermeta WHERE user_id = u.ID AND meta_key = '_wc_email_verified')     AS verified,
       (SELECT meta_value FROM wp_usermeta WHERE user_id = u.ID AND meta_key = 'default_password_nag')   AS password_nag
FROM wp_users u
WHERE u.ID = 3024;

-- ============================================================================
-- [0.5] Delete Me: its settings (roles allowed, JS confirm on/off, "form instead of link"
-- on/off, landing URL), and which roles hold its capability plugin_delete_me.
-- (Needs "Full texts".)
-- ============================================================================
SELECT option_name, CHAR_LENGTH(option_value) AS chars, option_value
FROM wp_options
WHERE option_name LIKE 'plugin\_delete\_me%';

SELECT option_name,
       (option_value LIKE '%"plugin_delete_me";b:1%') AS some_role_has_plugin_delete_me,
       (option_value LIKE '%"tbtstu_manage";b:1%')    AS some_role_has_tbtstu_manage,
       option_value
FROM wp_options
WHERE option_name = 'wp_user_roles';

-- ============================================================================
-- [0.6] Pages that hold the shortcodes we link to (published and not). Expected:
-- 369312 /students/ [tbt_students], 370794 /tbt-results-learners/ [tbt_my_results],
-- 370802 /tbt-points-learner/ [tbt_my_points], 369955 /my-learning-history/ and the old
-- 12513 /historia-lekcji/ (both [wp_customcalendar…]).
-- ============================================================================
SELECT p.ID, p.post_name, p.post_status, p.post_parent, p.post_modified,
       (p.post_content LIKE '%[tbt\_students%')        AS has_tbt_students,
       (p.post_content LIKE '%[tbt\_my\_results%')     AS has_tbt_my_results,
       (p.post_content LIKE '%[tbt\_my\_points%')      AS has_tbt_my_points,
       (p.post_content LIKE '%[wp\_customcalendar%')   AS has_wp_customcalendar,
       (p.post_content LIKE '%[wp\_custom\_calendar%') AS has_wp_custom_calendar
FROM wp_posts p
WHERE p.post_type = 'page'
  AND p.post_status NOT IN ('auto-draft', 'inherit')
  AND (p.post_content LIKE '%[tbt\_students%'
    OR p.post_content LIKE '%[tbt\_my\_results%'
    OR p.post_content LIKE '%[tbt\_my\_points%'
    OR p.post_content LIKE '%[wp\_customcalendar%'
    OR p.post_content LIKE '%[wp\_custom\_calendar%')
ORDER BY p.ID;

-- ============================================================================
-- [0.7] Live versions of the plugins we read from. WordPress keeps the installed version
-- of every plugin in the update check it stores; each row shows the plugin file and, right
-- after it, the version: "tbt-students/tbt-students.php";s:5:"0.4.1" means 0.4.1.
-- Plus the plugins' own schema/caps versions.
-- ============================================================================
SELECT x.plugin_folder,
       CASE WHEN LOCATE(CONCAT('"', x.plugin_folder, '/'), o.option_value, LOCATE('"checked";', o.option_value)) > 0
            THEN SUBSTRING(o.option_value,
                           LOCATE(CONCAT('"', x.plugin_folder, '/'), o.option_value, LOCATE('"checked";', o.option_value)),
                           CHAR_LENGTH(x.plugin_folder) + 60)
            ELSE '(not in the update check)'
       END AS file_and_installed_version
FROM wp_options o
JOIN (SELECT 'tbt-students' AS plugin_folder
      UNION ALL SELECT 'tbt-results'
      UNION ALL SELECT 'tbt-points'
      UNION ALL SELECT 'tbt-notes'
      UNION ALL SELECT 'tbt-access'
      UNION ALL SELECT 'tbt-collections'
      UNION ALL SELECT 'delete-me'
      UNION ALL SELECT 'woocommerce'
      UNION ALL SELECT 'wp-custom-calendar') x
WHERE o.option_name = '_site_transient_update_plugins';

SELECT option_name, option_value
FROM wp_options
WHERE option_name IN ('tbtstu_db_version', 'tbtstu_caps_version', 'tbt_students_manager_roles',
                      'tbt_notes_db_version', 'tbtp_db_version', 'wpcc_schema_version')
ORDER BY option_name;

-- ============================================================================
-- [0.9] Shipping. wc_shipping_enabled() = woocommerce_ship_to_countries is not 'disabled'.
-- The shipping address shows on "Adresy" when shipping is enabled and
-- woocommerce_ship_to_destination is not 'billing_only'.
-- ============================================================================
SELECT option_name, option_value
FROM wp_options
WHERE option_name IN ('woocommerce_ship_to_countries', 'woocommerce_ship_to_destination',
                      'woocommerce_calc_shipping', 'woocommerce_specific_ship_to_countries',
                      'woocommerce_allowed_countries')
ORDER BY option_name;

SELECT (SELECT COUNT(*) FROM wp_woocommerce_shipping_zones)         AS shipping_zones,
       (SELECT COUNT(*) FROM wp_woocommerce_shipping_zone_methods)  AS shipping_methods;

-- ============================================================================
-- [context] Who has downloads (the "Pobrania" menu item shows only for them) and how many
-- customers have orders, so the checklist can use a real account for items 7 and 10.
-- Counts only; no names or e-mails.
-- ============================================================================
SELECT COUNT(DISTINCT user_id)                                   AS users_with_download_permissions,
       SUM(access_expires IS NOT NULL)                           AS permissions_with_expiry,
       SUM(user_id = 3024)                                       AS test_account_permissions
FROM wp_woocommerce_downloadable_product_permissions
WHERE user_id > 0;
