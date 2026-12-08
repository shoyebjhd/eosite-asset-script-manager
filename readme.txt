=== EOSITE AssetTrim – Script Manager & Bloat Cleaner ===
Contributors: abdullahalshoyeb
Tags: script manager, bloat cleaner, core web vitals, delay javascript, preload
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visual frontend script & style dequeue manager with dependency guardrails, interaction-driven JS delay, LCP preloads & WordPress bloat cleaner.

== Description ==

**EOSITE AssetTrim – Script Manager & Bloat Cleaner** gives WordPress performance engineers, content publishers, and WooCommerce store owners surgical control over frontend JavaScript, CSS stylesheets, Core Web Vitals resource hints, Heartbeat API frequency, and core WordPress overhead—with **zero frontend stylesheet or library overhead** and zero upsells.

Most WordPress themes and plugins enqueue contact form scripts, slider stylesheets, emoji polyfills, and shopping cart fragments on every single URL—even pages where those features never appear. AssetTrim exposes every loaded handle through a live Admin Bar waterfall scanner and lets you conditionally dequeue or interaction-delay heavy assets safely without breaking checkout or WP-Admin.

### Ideal Use Cases

* **Core Web Vitals (INP, LCP, TBT) Engineering:** Reduce Main-Thread JavaScript blocking time by delaying chat widgets, embeds, and non-critical third-party scripts until first user interaction, while preloading your LCP hero image with `fetchpriority="high"` and critical `.woff2` fonts.
* **WooCommerce Speed Optimization:** Apply the 1-click **WooCommerce Safe** preset to disable `wc-cart-fragments` and store scripts on blog posts and landing pages while keeping Cart, Checkout, and My Account 100% untouched.
* **Editorial & Magazine Sites:** Dequeue unused block styles, guest Dashicons, jQuery Migrate, and form plugin assets on posts where they aren't rendered.
* **Developer Audits & Staging QA:** Capture exact per-page script and stylesheet waterfalls with local KB sizes via `?eosite_atrim_scan=1` and queue dequeue or delay rules straight from the Studio.

### Key Capabilities

* **3 One-Click Safe Starter Presets:** Apply **Lean Editorial**, **WooCommerce Safe**, or **Minimal Core** via instant REST calls with zero page reload friction and full reversibility.
* **10 Core Bloat Toggles & Heartbeat API Controller:** Cleanly disable WordPress Emojis, oEmbed discovery scripts, legacy `<head>` meta tags (WLW, RSD, shortlink, generator), RSS feed links, guest Dashicons, XML-RPC, guest `jquery-migrate`, self-pingbacks, static `?ver=` query strings, and non-storefront `wc-cart-fragments`, plus granular Heartbeat throttling for Frontend, Dashboard, and Post Editor.
* **Conditional Script & Style Dequeue Manager with Dependency Guardrails:** Unload handles Globally, on the Front Page, on Single Posts, on Static Pages, Outside WooCommerce pages, or by URL substring match (`/contact`, `/pricing`). Built-in **Critical Handle Guardrails** explicitly flag and confirm before unloading core dependencies like `jquery`, `jquery-core`, `wp-hooks`, `wp-i18n`, `wc-checkout`, or `elementor-frontend`.
* **Interaction-Driven JavaScript Delay Engine:** Hold heavy third-party or non-critical scripts until the first visitor scroll, touch, pointer move, click, or keypress—with a configurable `2–15` second automatic failsafe timer—rendered cleanly via WordPress core `wp_print_inline_script_tag()` for logged-out visitors only.
* **LCP Hero Image, Critical Font & Origin Resource Hints:** Emit `<link rel="preload" as="image" fetchpriority="high">` for your LCP hero media, preload critical `.woff2` web fonts with `crossorigin="anonymous"`, and configure `preconnect` and `dns-prefetch` domains.
* **Live Frontend Asset Waterfall Profiler:** Click **AssetTrim Scan** in the WP Admin Bar (or append `?eosite_atrim_scan=1` while logged in as admin) to inspect `$wp_scripts->done` and `$wp_styles->done` with local KB sizes, automatically syncing the snapshot into **Tools -> AssetTrim** for 1-click Dequeue or Delay actions.
* **WP-CLI Automation:** Audit active rules or apply presets from SSH or deployment scripts.

### WP-CLI & REST API Reference

Check AssetTrim readiness or apply a preset directly from the command line:

`wp eosite-atrim status`
`wp eosite-atrim preset woo_safe`
`wp eosite-atrim preset lean_editorial`
`wp eosite-atrim export`
`wp eosite-atrim import blueprint.json`

Authenticated admin REST endpoints live under `eosite-atrim/v1` (`/settings`, `/preset`, `/reset`, `/export`, `/import`).

### Privacy & External Services

This plugin executes **100% locally** on your WordPress server. It makes **zero external HTTP requests** and collects or transmits **zero analytics or visitor telemetry**.

== Installation ==

1. Upload the `eosite-assettrim-scripts` folder to `/wp-content/plugins/` or install the ZIP via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin and open **Tools -> AssetTrim**.
3. Apply a safe starter preset (**Lean Editorial** or **WooCommerce Safe**) or toggle individual core bloat switches.
4. Click **Launch Live Waterfall Scan** to inspect every script and CSS handle loaded on your homepage, then create scoped dequeue or JS delay rules directly from the captured waterfall table.

== Frequently Asked Questions ==

= Will AssetTrim ever break WP-Admin, the Block Editor, or WooCommerce Checkout? =
No. All conditional script dequeues and JavaScript delay transformations run strictly on the public frontend—never inside `/wp-admin/`, the Customizer, or REST requests. In addition, handles such as `jquery`, `jquery-core`, `wp-hooks`, `wp-i18n`, `wc-checkout`, and `elementor-frontend` are flagged by Critical Handle Guardrails before saving.

= How does the Live Asset Waterfall Profiler work? =
When a logged-in administrator clicks **AssetTrim Scan** in the WP Admin Bar (or visits any frontend URL with `?eosite_atrim_scan=1`), AssetTrim collects all rendered script and stylesheet handles along with local file sizes in KB, displays an on-page inspection drawer, and stores a short-lived transient snapshot so you can add rules in **Tools -> AssetTrim -> Live Asset Waterfall** with one click.

= Does Interaction-Driven JS Delay affect logged-in editors or page builders? =
No. Script delaying applies exclusively to logged-out public visitors, ensuring administrators, editors, and visual builders always run un-delayed scripts.

= What happens if a visitor loads a page and never scrolls or clicks? =
AssetTrim includes a configurable failsafe timeout (`2–15` seconds, default `5s`) so delayed scripts still initialize automatically even without user interaction.

= Does AssetTrim modify theme or plugin files on disk? =
Never. All dequeues, bloat toggles, script delays, and resource hints operate dynamically via standard WordPress hooks (`wp_enqueue_scripts`, `script_loader_tag`, `wp_head`, `heartbeat_settings`), making every change 100% reversible by toggling a switch or deactivating the plugin.

= How does WooCommerce Cart Fragment Trimming work? =
When **Disable WooCommerce Cart Fragments on non-shop pages** is active, AssetTrim dequeues `wc-cart-fragments` on blog posts and static marketing pages while preserving full AJAX cart behavior on Cart, Checkout, Shop, Product, and Account pages.

= Does AssetTrim work with full-page caching and CDNs? =
Yes. Because AssetTrim outputs clean static `<link rel="preload">` tags and deterministic HTML/script attributes, output caches cleanly on LiteSpeed, Nginx FastCGI, Varnish, and Cloudflare without dynamic PHP overhead per hit.

= Can I preload both a hero image and custom `.woff2` fonts? =
Yes. Under **JS Delay & LCP Preloads**, enter your hero image URL to emit `<link rel="preload" as="image" fetchpriority="high">`, list `.woff2` font URLs for `crossorigin="anonymous"` preloading, and add third-party `preconnect` origins.

== Screenshots ==

1. EOSITE AssetTrim Studio hero, Trim Readiness score ring, safe presets, and Core Bloat Removal controls.
2. Conditional Script & Style Manager with Critical Handle dependency safety badges.
3. Interaction-Driven JS Delay Engine and Core Web Vitals LCP hero image & font preload hints.
4. Captured Frontend Asset Waterfall with 1-click Dequeue and Delay JS actions.

== Changelog ==

= 2.6.0 =
* Added **Per-Post-Type Dequeue Matrix** with `post_type` and `except_post_type` scopes (allowing rules like dequeuing `contact-form-7` or `wc-*` CSS everywhere except specific post types or URL slugs) and interactive Studio quick-pick pills.
* Added portable **Blueprint JSON Export & Import** via REST (`GET /eosite-atrim/v1/export`, `POST /eosite-atrim/v1/import`), Studio UI controls, and WP-CLI `wp eosite-atrim export` / `import` (using `WP_Filesystem` cleanly).

= 2.5.0 =
* Expanded WordPress.org technical SEO documentation, Core Web Vitals usage playbooks, WP-CLI examples, and FAQs.
* Verified full WordPress 7.1 and PHP 8.3 compatibility with zero Plugin Check errors or warnings.

= 2.4.0 =
* Re-architected as modular **EOSITE AssetTrim – Script Manager & Bloat Cleaner** (`eosite-assettrim-scripts`) with unified `eosite_atrim_` prefixing and REST API persistence (`eosite-atrim/v1`).
* Fixed invalid nested HTML `<form>` markup from legacy templates by migrating all presets, toggles, and rules to REST endpoints.
* Added Critical Handle dependency warnings, LCP hero image preload (`fetchpriority="high"`), WooCommerce cart fragment trimming, Admin Bar live waterfall snapshot sync, and WP-CLI commands.

= 2.3.0 =
* Added interaction-driven script delay loader via `wp_print_inline_script_tag()` and font preloads.

== Upgrade Notice ==

= 2.6.0 =
Adds per-post-type script/style dequeue targeting matrix, portable Blueprint JSON export/import, and `wp eosite-atrim export` / `import`.

= 2.5.0 =
Maintenance and documentation polish release verifying full WordPress 7.1 and PHP 8.3 compatibility with zero Plugin Check warnings.
