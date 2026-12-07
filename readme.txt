=== RocketTrim ===
Contributors: abdullahalshoyeb
Tags: speed optimization, asset manager, dequeue scripts, core web vitals, font preload
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight script & stylesheet manager: live asset KB profiler, per-URL dequeue rules, WordPress core bloat killers, defer & WOFF2 font preloads.

== Description ==

**RocketTrim** is a zero-bloat **WordPress Script Manager & Core Web Vitals asset optimizer** designed as a focused open-source alternative to heavy suites like Perfmatters and Asset CleanUp. Profile actual KB weights per URL, unload unused plugin CSS/JS per route, kill core head bloat, and configure WOFF2 preloads.

### Key Features

* **Frontend Asset Waterfall & Byte Profiler:** Click **RocketTrim: Scan Assets** in the Admin Bar on any page to log every loaded JS & CSS handle with local file KB weight and plugin attribution.
* **1-Click Stack Presets & Surgical Per-URL Dequeue Rules:** Apply verified `Lean Editorial Blog` or `WooCommerce Checkout-Safe` presets immediately, or unload plugin scripts by URL prefix, post type, or exclusion pattern.
* **Core Bloat Killers:** Strip emojis (-18 KB), embeds (-6 KB), guest Dashicons (-32 KB), jQuery Migrate (-14 KB), WooCommerce Cart Fragments off cart/checkout, shortlinks, self-pingbacks, and throttle Heartbeat API.
* **Font Preloads, Preconnect & Script Defer Studio:** Inject WOFF2 preload hints, third-party preconnect headers, and non-blocking `defer` attributes cleanly.

== Installation ==

1. Upload `rockettrim.zip` via **Plugins -> Add New -> Upload Plugin** and activate.
2. Open **Settings -> RocketTrim** to scan assets, apply a preset, and trim bloat.

== Frequently Asked Questions ==

= Will unloading WooCommerce Cart Fragments break Cart or Checkout pages? =
No. RocketTrim automatically skips unloading Cart Fragments whenever visitors are on Cart or Checkout routes.

= Does RocketTrim require page caching to speed up sites? =
No. Stripping unused CSS and JavaScript shrinks HTML payload and improves INP/LCP immediately even alongside LiteSpeed Cache, Cloudflare, or native hosting.

== Changelog ==

= 2.3.1 =
* Stripped duplicate type attributes before delaying scripts, exempted core dependencies/customizer from delay, and added translator comments.

= 2.3.0 =
* Added Delay JS Handles Until User Interaction (INP Booster) and Remove ?ver= Static Query Strings toggle.

= 2.2.0 =
* Added WP-Admin mobile & tablet responsiveness (`<= 782px`), full-width handle filter input, and stacked toggle grids.

= 2.1.0 =
* Added 1-click Lean Editorial Blog and WooCommerce Checkout-Safe optimization presets cleanly in Core Bloat Killers tab.

= 2.0.0 =
* Redesigned Asset Studio with Lean Score SVG ring, JS/CSS byte-weight bar, local file KB profiler, preconnect origins, and defer manager.
