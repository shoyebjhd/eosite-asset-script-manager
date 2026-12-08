<?php
/**
 * Plugin Name:       EOSITE AssetTrim – Script Manager & Bloat Cleaner
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Visual frontend script & style dequeue manager with critical-handle dependency guardrails, interaction-driven JS delay loader, LCP hero image & font preloads, WordPress bloat cleaner, Heartbeat controller, and live asset waterfall profiler.
 * Version:           2.5.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb
 * Author URI:        https://eosite.com/about/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eosite-assettrim-scripts
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_ATRIM_VERSION', '2.5.0' );
define( 'EOSITE_ATRIM_PATH', plugin_dir_path( __FILE__ ) );
define( 'EOSITE_ATRIM_URL', plugin_dir_url( __FILE__ ) );
define( 'EOSITE_ATRIM_BASENAME', plugin_basename( __FILE__ ) );
define( 'EOSITE_ATRIM_OPT_CFG', 'eosite_atrim_settings' );
define( 'EOSITE_ATRIM_TRANS_SCAN', 'eosite_atrim_last_scan' );

require_once EOSITE_ATRIM_PATH . 'includes/class-eosite-atrim-engine.php';
require_once EOSITE_ATRIM_PATH . 'includes/class-eosite-atrim-rest.php';
require_once EOSITE_ATRIM_PATH . 'includes/class-eosite-atrim-admin.php';
require_once EOSITE_ATRIM_PATH . 'includes/class-eosite-atrim-cli.php';

/**
 * Retrieve AssetTrim settings merged with safe defaults.
 *
 * @return array<string, mixed>
 */
function eosite_atrim_get_settings() {
	return Eosite_Atrim_Engine::get_settings();
}

/**
 * Activation hook: seed non-autoloaded defaults cleanly.
 */
function eosite_atrim_activate() {
	if ( false === get_option( EOSITE_ATRIM_OPT_CFG, false ) ) {
		add_option( EOSITE_ATRIM_OPT_CFG, Eosite_Atrim_Engine::get_default_settings(), '', false );
	}
}
register_activation_hook( __FILE__, 'eosite_atrim_activate' );

/**
 * Boot AssetTrim modules.
 */
function eosite_atrim_boot() {
	Eosite_Atrim_Engine::init();
	Eosite_Atrim_Rest::init();
	if ( is_admin() ) {
		Eosite_Atrim_Admin::init();
	}
	Eosite_Atrim_Cli::init();
}
add_action( 'plugins_loaded', 'eosite_atrim_boot' );
