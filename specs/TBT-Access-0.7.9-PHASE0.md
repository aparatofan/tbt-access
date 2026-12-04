# TBT Access 0.7.9 ("Dziękujemy" screen): Phase 0 report

Read-only. Nothing on the site was changed and there is no plugin code in this branch yet. The spec says: stop and report.

Sources:
- this repository (`main` = 0.7.8, live);
- WooCommerce **11.3.1** source (tag `11.3.1` on GitHub): `includes/class-wc-checkout.php`, `includes/wc-user-functions.php`;
- the live site through the WordPress.com connector (read-only): Media Library and product records.

Two things the connector can't show: the four WooCommerce options (0.2) and Code Snippets / child-theme files (0.1, 0.5). They are in the SQL kit `specs/TBT-Access-0.7.9-PHASE0.sql` (SELECTs only).

**No hard stop.** The customer is created before the order (0.2), and the repository has no other copy of the template (0.1). The snippets and child theme still need checking with the SQL kit.

---

## 0.1 Template in use

- `includes/shop.php:1180`: `add_filter( 'woocommerce_locate_template', 'tbt_shop_locate_template', 25, 2 )`. For `checkout/thankyou.php` it returns `TBT_ACCESS_DIR . 'templates/woocommerce/checkout/thankyou.php'` whenever `tbt_shop_active()` holds and the file is readable.
- This filter runs **after** WooCommerce's own lookup (theme → child theme → plugin default), so it would also win over a child-theme copy in `woocommerce/checkout/thankyou.php`. The template's header says the child-theme copy was retired in 0.5.0.
- Only a snippet hooked to `woocommerce_locate_template` above priority 25, or to `wc_get_template`, could swap it. **SQL block [0.1]** lists any snippet that mentions `thankyou`, `locate_template` or `wc_get_template`. It also returns the active theme and stylesheet, so Mariusz can check `/wp-content/themes/{child}/woocommerce/checkout/` in the file manager.

## 0.2 Account creation at checkout

**Order of events in WooCommerce 11.3.1 (`WC_Checkout::process_checkout()`):**

| Line | What happens |
|---|---|
| 1506 | `do_action( 'woocommerce_before_checkout_process' )` |
| 1525 | `do_action( 'woocommerce_checkout_process' )` |
| 1557 | `$this->process_customer( $posted_data )` → `wc_create_new_customer()` (fires `woocommerce_created_customer` in `wc-user-functions.php:198`), then `wc_set_customer_auth_cookie( $customer_id )` (line 1398) |
| 1558 | `$this->create_order( $posted_data )` → `$order->set_customer_id( apply_filters( 'woocommerce_checkout_customer_id', get_current_user_id() ) )`, then `do_action( 'woocommerce_checkout_create_order', $order, $data )` (line 497), then `$order->save()` (line 500) |

So the customer **is** created before the order, and the order gets the new user's ID: `wc_set_customer_auth_cookie()` sets the current user. The B1 guard `did_action( 'woocommerce_before_checkout_process' )` is true when `woocommerce_created_customer` fires. I'll use that one.

Also, `create_order()` may reuse an order still awaiting payment from the same session (`order_awaiting_payment`). `woocommerce_checkout_create_order` still fires and the meta is written. A retry that is already signed in creates no customer, so the meta stays as the first attempt set it.

**Can a guest order (customer 0) happen?**
- Every course or pass product has a grant (`_tbt_access_grant`), and `includes/grants.php:901–902` forces `woocommerce_checkout_registration_required` and `…_enabled` to true for a signed-out buyer with a grant in the cart. So a signed-out course buyer **always** gets an account at checkout. A course order with customer 0 can't happen through the classic checkout.
- Products with no grant (files and other products) follow the store setting. If `woocommerce_enable_guest_checkout = yes`, they can be bought as a guest (customer 0). No account means no flag and no line, which is right.
- **The four live values are not readable through the connector**: **SQL block [0.2]**. With the code above they only matter for products with no grant.

**Block checkout / Store API:** it doesn't fire `woocommerce_before_checkout_process` or `woocommerce_checkout_create_order`. The site uses the `[woocommerce_checkout]` shortcode (classic), which `shop.php` wraps, so this doesn't matter today. If the checkout ever moves to the block, the new-account line won't show. Nothing else would break.

## 0.3 Images

- **Attachment 372039** exists: `2026/12/Gemini_Generated_Image_9sfis9sfis9sfis9.jpeg`, 1920×1920 JPEG. It has square sizes `large` 1024², `medium_large` 768², `1536x1536`, `medium` 300² and others. Because the sizes are registered, `wp_get_attachment_image( 372039, 'large' )` will print `srcset`. I can only run that call on the live site, so it gets checked when acceptance test 1 runs.
  Its alt text in the Library is "Dziękuję za zakup na The Blue Tree". The spec passes `'alt' => ''` explicitly, which overrides it, so the picture stays decorative.
- **Featured images**, all square `TBT-Kursy-*.jpg` as expected:

| Product | Featured image | File |
|---|---|---|
| 371322 Better Conversations at Work | 371315 | `2026/11/TBT-Kursy-Better-Conversatitons-at-work.jpg` |
| 371354 Everyday Psychology | 371364 | `2026/11/TBT-Kursy-Everyday-psychology.jpg` |
| 371389 New Year, New Habits | 371391 | `2026/11/TBT-Kursy-New-Year-New-Habits.jpg` |

## 0.4 CSS (`assets/tbt-shop.css`)

| Lines | Rule | After 0.7.9 |
|---|---|---|
| 384–389 | `.tbt-shop-grid` (2 columns, 1.1fr / 1fr, `align-items:start`) | stays (cart and checkout use it too) |
| 1713–1738 | `.tbt-shop-overview` … | stays |
| 1739–1762 | `.tbt-shop-downloads` … | stays (file orders) |
| 1764–1770 | `.tbt-shop-next` | **unused → remove** |
| 1772–1775 | `.tbt-shop-next li` | **unused → remove** |
| 1777–1779 | `.tbt-shop-thanks > .tbt-shop-actions` | stays (failed state) |
| 1789–1803 | `@container tbtshop (max-width: 700px)`: `.tbt-shop-grid, form.checkout` → 1 column | stays; the new rules for the picture and course rows go in a new block of the same query |
| 1834–1837 | `@media (max-width: 860px)`: `.tbt-shop-grid` → 1 column | stays |

There is no rule for `.tbt-shop-thanks` itself. The info token exists: `--tbt-shop-info-bg` (line 41, `#EDF4FF`). The card radius is 14 px (`.tbt-shop-card`).

## 0.5 Texts

`grep` across the repository (PHP, CSS, JS; `specs/` left out):
- `ty_start`, `ty_next`, `ty_next_1…3`: only in `tbt_shop_text()` (`includes/shop.php:319, 328–331`) and `templates/woocommerce/checkout/thankyou.php`.
- `tbt_shop_order_course_url()`: defined in `includes/shop.php:2112`, called only from `thankyou.php:87`.

So all of them can go (B2, B3.5) unless a snippet uses them: **SQL block [0.5]** searches Code Snippets for these names.

---

## Next

1. Mariusz runs `specs/TBT-Access-0.7.9-PHASE0.sql` (blocks [0.1], [0.2], [0.5]) and sends the results.
2. If there's no surprise (no snippet override, no snippet using these texts), give the go-ahead and I'll build B1–B5 in this branch.
