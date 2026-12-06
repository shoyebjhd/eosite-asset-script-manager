=== RocketTrim - Script & Asset Unloader ===
Contributors: abdullahalshoyeb
Tags: performance, core web vitals, asset cleanup, dequeue, speed
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat per-URL & per-post-type CSS/JS script unloader, WooCommerce cart fragments killer, bloat trimmer & WOFF2 font preloader.

== Description ==

**RocketTrim** cuts render-blocking JavaScript and CSS bloat per URL prefix or post type without adding extra frontend scripts, heavy caches, or database overhead.

= Key Features =

* **Admin Bar Frontend Asset Scanner:** Open any public page while logged in as administrator and click **RocketTrim: Scan Assets** to capture exact enqueued `wp_scripts` and `wp_styles` handles.
* **Surgical Handle Dequeue Rules:** Unload specific plugin CSS/JS handles (`contact-form-7`, `wc-cart-fragments`, page-builder widgets) everywhere on the frontend, only on a URL prefix, everywhere *except* a URL prefix, or by post type.
* **One-Click Core Bloat Trimmers:** Remove WordPress emojis, disable frontend `wp-embed`, unload guest Dashicons CSS, strip jQuery Migrate, dequeue WooCommerce Cart Fragments outside Cart/Checkout, and throttle Heartbeat intervals.
* **WOFF2 Critical Font Preloads:** Add self-hosted `.woff2` font `<link rel="preload" as="font" crossorigin>` tags directly in `<head>` for faster First Contentful Paint.

== Installation ==

1. Upload `rockettrim` to `/wp-content/plugins/` or install `rockettrim.zip` from **Plugins -> Add New**.
2. Activate the plugin and open **Settings -> RocketTrim**.
3. Use the Admin Bar **RocketTrim: Scan Assets** button on any public URL to inspect loaded handles and create dequeue rules.

== Frequently Asked Questions ==

= Does RocketTrim add any JavaScript or CSS to the public frontend? =
No. It executes strictly inside `wp_enqueue_scripts` / `wp_head` / `wp_admin` with zero extra HTTP asset requests.

= Will unloading scripts break wp-admin or the block editor? =
Never. All dequeue rules explicitly bail early when `is_admin()` is true.

= How do I unload Contact Form 7 everywhere except my /contact/ page? =
Inspect handles on `/contact/`, then add a rule with Handle `contact-form-7`, Scope `Unload EXCEPT URL Prefix`, and Pattern `/contact/`.

= Does RocketTrim improve Core Web Vitals (INP & LCP)? =
Yes. Removing unused JS reduces main-thread Total Blocking Time (TBT) and INP, while preloading critical WOFF2 fonts accelerates FCP/LCP.

== Changelog ==

= 1.0.1 =
* Standalone WordPress.org branding alignment (`RocketTrim`), clean text domain, and UTF-8 Plugin Check readiness.

= 1.0.0 =
* Initial release with admin handle scanner, URL/post-type dequeue rules, global bloat toggles, and WOFF2 preload hints.
