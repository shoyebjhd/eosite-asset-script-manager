=== RocketTrim ===
Contributors: abdullahalshoyeb
Tags: performance, assets, dequeue, core web vitals, fonts
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visual WordPress script & stylesheet manager: live asset KB profiler, 1-click per-URL dequeue rules, core bloat killers & font preloads.

== Description ==

**RocketTrim** helps site owners and performance engineers strip unused plugin JavaScript/CSS across specific routes, eliminate WordPress core head bloat, and add WOFF2 font preloads + script defer without heavy dashboards.

= Key Features =

* **Frontend Asset Waterfall & Byte Profiler:** Click **RocketTrim: Scan Assets** in the Admin Bar to record every loaded CSS & JS handle with local file KB weight and plugin attribution.
* **1-Click Per-Route Dequeue Rules:** Unload Contact Form 7, WooCommerce, or theme scripts everywhere, only by post type, or except matching URLs (`/contact/`, `/shop/`).
* **Core Bloat Toggles:** Remove emojis (-18 KB), embeds (-6 KB), guest Dashicons (-32 KB), jQuery Migrate (-14 KB), WooCommerce Cart Fragments off cart/checkout, shortlinks, and self-pingbacks.
* **Preload, Preconnect & Script Defer Studio:** Manage WOFF2 preloads, origin preconnect hints, and non-blocking script defers cleanly.

== Installation ==

1. Upload `rockettrim.zip` via **Plugins -> Add New -> Upload Plugin** and activate.
2. Open **Settings -> RocketTrim** to scan assets and configure bloat killers.

== Changelog ==

= 2.0.0 =
* Redesigned Asset Studio with Lean Score SVG ring, JS/CSS byte-weight chart, local file KB profiler, 1-click handle unload, preconnect origins, and script defer rules.
* Fixed text-domain alignment and header compliance for WordPress 7.1.
