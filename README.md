# EOSITE AssetTrim – Script Manager & Bloat Cleaner

![WordPress 6.2–7.1](https://img.shields.io/badge/WordPress-6.2%E2%80%937.1-21759b?style=flat-square)
![PHP 7.4–8.3](https://img.shields.io/badge/PHP-7.4%E2%80%938.3-777bb4?style=flat-square)
![License GPLv2+](https://img.shields.io/badge/License-GPLv2%2B-10b981?style=flat-square)
![Release v2.5.0](https://img.shields.io/badge/Release-v2.5.0-6366f1?style=flat-square)

Visual frontend script & style dequeue manager with dependency guardrails, interaction-driven JS delay, LCP preloads & WordPress bloat cleaner.

- **Direct WordPress Install ZIP (v2.5.0):** [eosite-assettrim-scripts.zip](https://github.com/shoyebjhd/eosite-asset-script-manager/releases/latest/download/eosite-assettrim-scripts.zip)
- **EOSITE Open-Source Hub & Companion Tools:** [https://eosite.com/open-source/#eosite-assettrim-scripts](https://eosite.com/open-source/#eosite-assettrim-scripts)
- **Plugin Slug / Text Domain:** `eosite-assettrim-scripts`
- **Author:** [Abdullah Al Shoyeb](https://eosite.com/about/) (`@abdullahalshoyeb` / `@shoyebjhd`)

## Highlights in v2.5.0

- Conditional frontend JS/CSS handle dequeue manager with Critical Handle dependency guardrails (`jquery`, `wc-checkout`, `elementor-frontend`)
- 3 one-click safe presets (`Lean Editorial`, `WooCommerce Safe`, `Minimal Core`), 10 core bloat toggles, and Heartbeat API throttling
- Interaction-driven JS delay loader (`wp_print_inline_script_tag()`), LCP hero image `fetchpriority="high"` & `.woff2` font preloads, and Admin Bar live asset waterfall scanner
- WordPress 7.1 + PHP 8.3 verified: 0 PCP errors, 0 warnings

## Quick Installation

1. Download the ready-to-install ZIP from the [Latest Release](https://github.com/shoyebjhd/eosite-asset-script-manager/releases/latest/download/eosite-assettrim-scripts.zip).
2. In your WordPress Admin, open **Plugins -> Add New -> Upload Plugin**.
3. Upload `eosite-assettrim-scripts.zip`, click **Install Now**, and activate.

For full documentation, FAQs, WP-CLI commands, and External Services disclosures, see [`readme.txt`](./readme.txt).

## License

Licensed under the [GNU General Public License v2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
