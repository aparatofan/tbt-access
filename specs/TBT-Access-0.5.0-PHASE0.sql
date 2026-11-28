-- TBT Access 0.5.0 — Phase 0 checks (READ-ONLY: every statement is a SELECT, except SETs that only affect this phpMyAdmin session).
-- How to run: phpMyAdmin > serwer135893_bluetree > SQL tab. Run one block at a time (each starts with -- [0.x]).
-- Table prefix: wp_. Long texts: in the results grid click "+ Options" > "Full texts" > Go, otherwise phpMyAdmin cuts them at 50 characters.
-- Easiest way to send results back: under the results, "Export" > CSV (or copy the grid). One file/paste per block.
-- 0.4 (functions.php) is not SQL: see specs/TBT-Access-0.5.0-PHASE0.md.

SET SESSION group_concat_max_len = 1000000;

-- ============================================================================
-- [0.1a] Divi Theme Builder: the Theme Builder posts (live + any draft).
-- Expected: one 'publish' row (the live one). A second row is an unsaved draft and is ignored by the front end.
-- ============================================================================
SELECT p.ID, p.post_status, p.post_modified,
       (SELECT COUNT(*) FROM wp_postmeta m WHERE m.post_id = p.ID AND m.meta_key = '_et_template') AS templates_linked
FROM wp_posts p
WHERE p.post_type = 'et_theme_builder'
ORDER BY p.post_status, p.ID;

-- ============================================================================
-- [0.1b] Every Theme Builder template linked to the LIVE Theme Builder, with its conditions and layouts.
-- use_on / exclude_from are Divi's raw conditions, e.g. "singular:post_type:page:id:5191", "singular:post_type:product:all".
-- header/body/footer: layout ID + title; "(theme default)" = no custom layout; enabled = 0 means that area is switched off (blank).
-- The flags at the end say whether a template's conditions mention our four screens.
-- ============================================================================
SET SESSION group_concat_max_len = 1000000;
SELECT t.ID                                   AS template_id,
       t.post_title                           AS template_title,
       t.post_status,
       MAX(IF(m.meta_key = '_et_default', m.meta_value, NULL))   AS is_default,
       MAX(IF(m.meta_key = '_et_enabled', m.meta_value, NULL))   AS template_enabled,
       GROUP_CONCAT(DISTINCT IF(m.meta_key = '_et_use_on',       m.meta_value, NULL) ORDER BY m.meta_value SEPARATOR ' | ') AS use_on,
       GROUP_CONCAT(DISTINCT IF(m.meta_key = '_et_exclude_from', m.meta_value, NULL) ORDER BY m.meta_value SEPARATOR ' | ') AS exclude_from,
       MAX(IF(m.meta_key = '_et_header_layout_id',      m.meta_value, NULL)) AS header_id,
       MAX(IF(m.meta_key = '_et_header_layout_enabled', m.meta_value, NULL)) AS header_enabled,
       MAX(IF(m.meta_key = '_et_body_layout_id',        m.meta_value, NULL)) AS body_id,
       MAX(IF(m.meta_key = '_et_body_layout_enabled',   m.meta_value, NULL)) AS body_enabled,
       MAX(IF(m.meta_key = '_et_footer_layout_id',      m.meta_value, NULL)) AS footer_id,
       MAX(IF(m.meta_key = '_et_footer_layout_enabled', m.meta_value, NULL)) AS footer_enabled,
       SUM(m.meta_key = '_et_use_on' AND m.meta_value LIKE '%:5191')                      AS mentions_cart_5191,
       SUM(m.meta_key = '_et_use_on' AND m.meta_value LIKE '%:5192')                      AS mentions_checkout_5192,
       SUM(m.meta_key = '_et_use_on' AND m.meta_value LIKE 'singular:post_type:page:all%') AS mentions_all_pages,
       SUM(m.meta_key = '_et_use_on' AND m.meta_value LIKE '%product%')                   AS mentions_product,
       SUM(m.meta_key = '_et_use_on' AND m.meta_value LIKE '%woocommerce%')               AS mentions_woocommerce
FROM wp_posts tb
JOIN wp_postmeta link ON link.post_id = tb.ID AND link.meta_key = '_et_template'
JOIN wp_posts t       ON t.ID = CAST(link.meta_value AS UNSIGNED) AND t.post_type = 'et_template'
LEFT JOIN wp_postmeta m ON m.post_id = t.ID
WHERE tb.post_type = 'et_theme_builder' AND tb.post_status = 'publish'
GROUP BY t.ID, t.post_title, t.post_status
ORDER BY is_default DESC, t.ID;

-- ============================================================================
-- [0.1c] All Theme Builder layouts (header / body / footer) with title, size and which modules they contain.
-- has_* = 1 if the layout uses that module somewhere.
-- ============================================================================
SELECT l.ID, l.post_type, l.post_title, l.post_status, CHAR_LENGTH(l.post_content) AS content_chars,
       l.post_content LIKE '%[et_pb_post_title%'     AS has_post_title,
       l.post_content LIKE '%[et_pb_post_content%'   AS has_post_content,
       l.post_content LIKE '%[et_pb_fullwidth_post_title%' AS has_fw_post_title,
       l.post_content LIKE '%[et_pb_wc_%'            AS has_woo_modules,
       l.post_content LIKE '%[et_pb_code%'           AS has_code_module,
       l.post_content LIKE '%[et_pb_text%'           AS has_text_module,
       l.post_content LIKE '%divimenus%'             AS has_divimenus
FROM wp_posts l
WHERE l.post_type IN ('et_header_layout', 'et_body_layout', 'et_footer_layout')
  AND l.post_status <> 'trash'
ORDER BY l.post_type, l.ID;

-- ============================================================================
-- [0.1d] Full shortcode content of the BODY layouts used by templates that mention 5191, 5192, all pages, or the default template.
-- Turn on "Full texts" (see top) before running. This shows the modules in order and their settings
-- (e.g. title_font "|700|on|" = uppercase, custom CSS, module classes/IDs).
-- ============================================================================
SELECT DISTINCT l.ID AS body_layout_id, l.post_title, l.post_content
FROM wp_posts tb
JOIN wp_postmeta link ON link.post_id = tb.ID AND link.meta_key = '_et_template'
JOIN wp_posts t       ON t.ID = CAST(link.meta_value AS UNSIGNED) AND t.post_type = 'et_template'
JOIN wp_postmeta b    ON b.post_id = t.ID AND b.meta_key = '_et_body_layout_id'
JOIN wp_posts l       ON l.ID = CAST(b.meta_value AS UNSIGNED) AND l.post_type = 'et_body_layout'
WHERE tb.post_type = 'et_theme_builder' AND tb.post_status = 'publish'
  AND EXISTS (
    SELECT 1 FROM wp_postmeta c
    WHERE c.post_id = t.ID
      AND (   (c.meta_key = '_et_use_on' AND (c.meta_value LIKE '%:5191' OR c.meta_value LIKE '%:5192' OR c.meta_value LIKE 'singular:post_type:page:all%' OR c.meta_value LIKE '%woocommerce%'))
           OR (c.meta_key = '_et_default' AND c.meta_value = '1'))
  )
ORDER BY l.ID;

-- ============================================================================
-- [0.2] Pages 5191 (basket), 5192 (checkout), product 371168 (Personal Productivity) and the WooCommerce page settings.
-- use_builder = 'on' means the Divi builder renders that page's content. page_layout = Divi sidebar setting
-- (et_right_sidebar / et_left_sidebar / et_full_width_page / et_no_sidebar). Turn on "Full texts".
-- ============================================================================
SELECT p.ID, p.post_type, p.post_status, p.post_name, p.post_title,
       MAX(IF(m.meta_key = '_et_pb_use_builder',          m.meta_value, NULL)) AS use_builder,
       MAX(IF(m.meta_key = '_et_pb_page_layout',          m.meta_value, NULL)) AS page_layout,
       MAX(IF(m.meta_key = '_et_pb_product_page_layout',  m.meta_value, NULL)) AS product_page_layout,
       MAX(IF(m.meta_key = '_wp_page_template',           m.meta_value, NULL)) AS page_template,
       MAX(IF(m.meta_key = '_et_pb_custom_css',           m.meta_value, NULL)) AS page_custom_css,
       CHAR_LENGTH(p.post_excerpt) AS excerpt_chars,
       CHAR_LENGTH(p.post_content) AS content_chars,
       IF(CHAR_LENGTH(p.post_content) > 3000, CONCAT(LEFT(p.post_content, 3000), ' …[cut]'), p.post_content) AS post_content
FROM wp_posts p
LEFT JOIN wp_postmeta m ON m.post_id = p.ID
WHERE p.ID IN (5191, 5192, 371168)
GROUP BY p.ID, p.post_type, p.post_status, p.post_name, p.post_title, p.post_excerpt, p.post_content
ORDER BY p.ID;

-- ============================================================================
-- [0.3] Code Snippets: ACTIVE snippets only, with the WooCommerce/translation hooks each one touches.
-- Turn on "Full texts": the "code" column is needed in full (paste it all).
-- If this errors with "Table 'wp_snippets' doesn't exist", run [0.3-tables] and send me what it lists.
-- ============================================================================
SELECT s.id, s.name, s.scope, s.priority, s.modified,
       s.code LIKE '%woocommerce_checkout_fields%'            AS checkout_fields,
       s.code LIKE '%default_address_fields%'                 AS address_fields,
       s.code LIKE '%billing_fields%'                         AS billing_fields,
       s.code LIKE '%order_button%'                           AS order_button,
       s.code LIKE '%terms_and_conditions%'                   AS terms,
       s.code LIKE '%privacy_policy%'                         AS privacy,
       s.code LIKE '%review_order_%'                          AS review_order_hooks,
       s.code LIKE '%checkout_process%' OR s.code LIKE '%after_checkout_validation%' AS checkout_validation,
       s.code LIKE '%locate_template%' OR s.code LIKE '%wc_get_template%' AS templates,
       s.code LIKE '%thankyou%'                               AS thankyou,
       s.code LIKE '%payment_complete%' OR s.code LIKE '%order_status_%' AS order_status,
       s.code LIKE '%gettext%'                                AS gettext,
       s.code LIKE '%wp_footer%' OR s.code LIKE '%get_footer%' AS footer,
       s.code LIKE '%wp_head%' OR s.code LIKE '%<style%'      AS css,
       s.code
FROM wp_snippets s
WHERE s.active = 1
ORDER BY s.priority, s.id;

-- [0.3-tables] Only if [0.3] errored: which snippet tables exist.
SELECT table_name FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name LIKE '%snippet%';

-- ============================================================================
-- [0.5a] Where the orange may come from (1/3): the Customizer "Additional CSS" of each theme, and any Divi custom CSS.
-- post_name = theme folder; 'thebluetree' is the one that applies. Turn on "Full texts".
-- ============================================================================
SELECT p.ID, p.post_type, p.post_name, p.post_status, p.post_modified, CHAR_LENGTH(p.post_content) AS css_chars,
       p.post_content LIKE '%woocommerce-info%'    AS has_info,
       p.post_content LIKE '%woocommerce-message%' AS has_message,
       p.post_content LIKE '%woocommerce-error%'   AS has_error,
       p.post_content LIKE '%entry-title%'         AS has_entry_title,
       p.post_content
FROM wp_posts p
WHERE p.post_type = 'custom_css' AND p.post_status = 'publish'
ORDER BY p.post_name;

-- ============================================================================
-- [0.5b] Where the orange may come from (2/3): Divi Theme Options / Customizer colours (option et_divi).
-- Each column shows ~100 characters starting at that setting (serialized PHP); empty = setting not saved (Divi default).
-- In Divi 4 the WooCommerce notice bars use the ACCENT COLOUR, so accent_color is the prime suspect.
-- ============================================================================
SELECT
  CHAR_LENGTH(option_value) AS et_divi_chars,
  SUBSTRING(option_value, NULLIF(LOCATE('"accent_color"',          option_value), 0), 100) AS accent_color,
  SUBSTRING(option_value, NULLIF(LOCATE('"link_color"',            option_value), 0), 100) AS link_color,
  SUBSTRING(option_value, NULLIF(LOCATE('"header_color"',          option_value), 0), 100) AS header_color,
  SUBSTRING(option_value, NULLIF(LOCATE('"body_header_style"',     option_value), 0), 100) AS body_header_style,
  SUBSTRING(option_value, NULLIF(LOCATE('"all_buttons_bg_color"',  option_value), 0), 100) AS buttons_bg,
  SUBSTRING(option_value, NULLIF(LOCATE('"all_buttons_text_color"',option_value), 0), 100) AS buttons_text,
  SUBSTRING(option_value, NULLIF(LOCATE('"all_buttons_font_style"',option_value), 0), 100) AS buttons_font_style,
  SUBSTRING(option_value, NULLIF(LOCATE('"shop_page_sidebar"',     option_value), 0), 100) AS shop_page_sidebar,
  SUBSTRING(option_value, NULLIF(LOCATE('"divi_custom_css"',       option_value), 0), 400) AS divi_custom_css_start,
  SUBSTRING(option_value, GREATEST(NULLIF(LOCATE('woocommerce-info', option_value), 0) - 200, 1), 400) AS mentions_wc_info,
  SUBSTRING(option_value, GREATEST(NULLIF(LOCATE('woocommerce-message', option_value), 0) - 200, 1), 400) AS mentions_wc_message
FROM wp_options
WHERE option_name = 'et_divi';

-- ============================================================================
-- [0.5c] Where the orange may come from (3/3): page-level and Theme Builder layout CSS that mentions notices, titles or orange-ish colours.
-- Lists posts/layouts whose Divi custom CSS or content mentions these selectors (no content shown; [0.1d]/[0.2] show it).
-- ============================================================================
SELECT p.ID, p.post_type, p.post_title,
       SUM(m.meta_value LIKE '%woocommerce-%')  AS meta_css_mentions_wc,
       SUM(m.meta_value LIKE '%entry-title%')   AS meta_css_mentions_title,
       MAX(p.post_content LIKE '%woocommerce-%') AS content_mentions_wc
FROM wp_posts p
LEFT JOIN wp_postmeta m ON m.post_id = p.ID AND m.meta_key IN ('_et_pb_custom_css', '_et_pb_page_custom_css')
WHERE p.post_status IN ('publish', 'private')
  AND p.post_type IN ('page', 'product', 'et_header_layout', 'et_body_layout', 'et_footer_layout', 'et_template')
  AND (m.meta_value LIKE '%woocommerce-%' OR m.meta_value LIKE '%entry-title%' OR p.post_content LIKE '%.woocommerce-%')
GROUP BY p.ID, p.post_type, p.post_title
ORDER BY p.post_type, p.ID;

-- ============================================================================
-- [0.6a] Every published product (and its variations, if any): type, prices, flags, TBT Access grant, short description length, categories.
-- grant/duration = 0.3.0 product meta (_tbt_access_grant / _tbt_access_duration). sold_individually: 'yes' = no quantity box.
-- ============================================================================
SET SESSION group_concat_max_len = 1000000;
SELECT p.ID, p.post_parent AS parent_id, p.post_type, p.post_status, p.post_title, p.post_name AS slug,
       (SELECT GROUP_CONCAT(t.slug) FROM wp_term_relationships tr
          JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_type'
          JOIN wp_terms t ON t.term_id = tt.term_id WHERE tr.object_id = p.ID)                     AS product_type,
       MAX(IF(m.meta_key = '_regular_price',       m.meta_value, NULL)) AS regular_price,
       MAX(IF(m.meta_key = '_sale_price',          m.meta_value, NULL)) AS sale_price,
       MAX(IF(m.meta_key = '_price',               m.meta_value, NULL)) AS price,
       MAX(IF(m.meta_key = '_virtual',             m.meta_value, NULL)) AS is_virtual,
       MAX(IF(m.meta_key = '_downloadable',        m.meta_value, NULL)) AS downloadable,
       MAX(IF(m.meta_key = '_sold_individually',   m.meta_value, NULL)) AS sold_individually,
       MAX(IF(m.meta_key = '_tax_status',          m.meta_value, NULL)) AS tax_status,
       MAX(IF(m.meta_key = '_tbt_access_grant',    m.meta_value, NULL)) AS grant_key,
       MAX(IF(m.meta_key = '_tbt_access_duration', m.meta_value, NULL)) AS grant_duration,
       MAX(IF(m.meta_key = '_thumbnail_id',        m.meta_value, NULL)) AS thumbnail_id,
       MAX(IF(m.meta_key = '_product_image_gallery', m.meta_value, NULL)) AS gallery_ids,
       MAX(IF(m.meta_key = '_et_pb_use_builder',   m.meta_value, NULL)) AS divi_builder,
       MAX(IF(m.meta_key = '_et_pb_page_layout',   m.meta_value, NULL)) AS divi_sidebar,
       CHAR_LENGTH(p.post_excerpt) AS short_desc_chars,
       CHAR_LENGTH(p.post_content) AS long_desc_chars,
       (SELECT GROUP_CONCAT(CONCAT(t.term_id, ' ', t.name) SEPARATOR ' | ') FROM wp_term_relationships tr
          JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_cat'
          JOIN wp_terms t ON t.term_id = tt.term_id WHERE tr.object_id = p.ID)                     AS categories,
       (SELECT GROUP_CONCAT(t.name SEPARATOR ' | ') FROM wp_term_relationships tr
          JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_tag'
          JOIN wp_terms t ON t.term_id = tt.term_id WHERE tr.object_id = p.ID)                     AS tags
FROM wp_posts p
LEFT JOIN wp_postmeta m ON m.post_id = p.ID
WHERE (p.post_type = 'product' AND p.post_status = 'publish')
   OR (p.post_type = 'product_variation' AND p.post_status = 'publish'
       AND p.post_parent IN (SELECT ID FROM wp_posts WHERE post_type = 'product' AND post_status = 'publish'))
GROUP BY p.ID, p.post_parent, p.post_type, p.post_status, p.post_title, p.post_name, p.post_excerpt, p.post_content
ORDER BY COALESCE(NULLIF(p.post_parent, 0), p.ID), p.post_type, p.ID;

-- ============================================================================
-- [0.6b] Product categories (for the "← Wróć do kursów" / "Zobacz kursy" link and the breadcrumb "Kursy").
-- ============================================================================
SELECT t.term_id, t.name, t.slug, tt.parent, tt.count
FROM wp_term_taxonomy tt
JOIN wp_terms t ON t.term_id = tt.term_id
WHERE tt.taxonomy = 'product_cat'
ORDER BY tt.parent, t.name;

-- ============================================================================
-- [0.7a] WooCommerce settings that shape the four screens.
-- Value meanings: allowed_countries all / all_except / specific; ship_to_countries '' = ship everywhere you sell, 'disabled' = no shipping;
-- checkout_*_field: optional / required / hidden (Customizer > WooCommerce > Checkout); yes/no elsewhere.
-- A missing row = the setting was never saved, WooCommerce uses its default.
-- ============================================================================
SELECT option_name,
       IF(CHAR_LENGTH(option_value) > 500, CONCAT(LEFT(option_value, 500), ' …[cut]'), option_value) AS option_value
FROM wp_options
WHERE option_name IN (
  'WPLANG',
  'woocommerce_version', 'woocommerce_db_version',
  'woocommerce_default_country', 'woocommerce_allowed_countries', 'woocommerce_all_except_countries', 'woocommerce_specific_allowed_countries',
  'woocommerce_ship_to_countries', 'woocommerce_specific_ship_to_countries', 'woocommerce_ship_to_destination', 'woocommerce_default_customer_address',
  'woocommerce_currency', 'woocommerce_currency_pos', 'woocommerce_price_num_decimals', 'woocommerce_price_decimal_sep', 'woocommerce_price_thousand_sep',
  'woocommerce_calc_taxes', 'woocommerce_prices_include_tax', 'woocommerce_tax_display_cart', 'woocommerce_tax_total_display',
  'woocommerce_enable_coupons', 'woocommerce_calc_discounts_sequentially',
  'woocommerce_cart_redirect_after_add', 'woocommerce_enable_ajax_add_to_cart',
  'woocommerce_enable_guest_checkout', 'woocommerce_enable_checkout_login_reminder', 'woocommerce_enable_signup_and_login_from_checkout',
  'woocommerce_enable_myaccount_registration', 'woocommerce_registration_generate_username', 'woocommerce_registration_generate_password',
  'woocommerce_checkout_company_field', 'woocommerce_checkout_address_2_field', 'woocommerce_checkout_phone_field',
  'woocommerce_checkout_highlight_required_fields',
  'woocommerce_checkout_privacy_policy_text', 'woocommerce_registration_privacy_policy_text', 'woocommerce_checkout_terms_and_conditions_checkbox_text',
  'woocommerce_terms_page_id', 'wp_page_for_privacy_policy',
  'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id',
  'woocommerce_checkout_pay_endpoint', 'woocommerce_checkout_order_received_endpoint',
  'woocommerce_enable_reviews', 'woocommerce_custom_orders_table_enabled', 'woocommerce_gateway_order'
)
ORDER BY option_name;

-- ============================================================================
-- [0.7b] Payment gateways WooCommerce knows about and whether each is enabled.
-- Shows only the start of each settings array (enabled flag and title). No credentials are shown: the value is cut at 160 characters,
-- before key/merchant fields. If a row still shows a key or secret, blank it before pasting.
-- ============================================================================
SELECT option_name,
       SUBSTRING(option_value, NULLIF(LOCATE('"enabled"', option_value), 0), 40) AS enabled_flag,
       SUBSTRING(option_value, NULLIF(LOCATE('"title"',   option_value), 0), 120) AS title
FROM wp_options
WHERE option_name LIKE 'woocommerce\_%\_settings'
  AND option_value LIKE '%"enabled"%'
ORDER BY option_name;

-- ============================================================================
-- [0.7c] Active plugins (anything else that may hook into cart/checkout).
-- ============================================================================
SELECT option_value AS active_plugins
FROM wp_options
WHERE option_name = 'active_plugins';
