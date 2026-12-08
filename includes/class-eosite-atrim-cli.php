<?php
/**
 * WP-CLI commands for EOSITE AssetTrim.
 *
 * @package Eosite_AssetTrim_Scripts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Atrim_Cli
 */
class Eosite_Atrim_Cli {

	/**
	 * Register WP-CLI command namespace if available.
	 */
	public static function init() {
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			WP_CLI::add_command( 'eosite-atrim', __CLASS__ );
		}
	}

	/**
	 * Show current AssetTrim bloat toggles, dequeue rules, and score.
	 *
	 * ## EXAMPLES
	 *     wp eosite-atrim status
	 */
	public function status() {
		$cfg     = Eosite_Atrim_Engine::get_settings();
		$summary = Eosite_Atrim_Engine::get_summary( $cfg );

		WP_CLI::log( sprintf( 'EOSITE AssetTrim v%s — Trim Score: %d/100', EOSITE_ATRIM_VERSION, $summary['score'] ) );
		WP_CLI::log( sprintf( 'Bloat Toggles: %d/%d | Active Dequeue Rules: %d | Delayed Scripts: %d | Resource Hints: %d', $summary['enabled_bloat'], $summary['total_bloat'], $summary['active_rules'], $summary['delay_count'], $summary['hints_count'] ) );
	}

	/**
	 * Apply a built-in safe preset (lean_editorial, woo_safe, minimal_core).
	 *
	 * ## OPTIONS
	 * <preset>
	 * : Preset slug.
	 *
	 * ## EXAMPLES
	 *     wp eosite-atrim preset woo_safe
	 *
	 * @param array<int, string> $args Positional CLI arguments.
	 */
	public function preset( $args ) {
		$slug    = isset( $args[0] ) ? sanitize_key( (string) $args[0] ) : '';
		$presets = Eosite_Atrim_Engine::get_presets();
		if ( empty( $presets[ $slug ] ) ) {
			WP_CLI::error( 'Invalid preset. Available: ' . implode( ', ', array_keys( $presets ) ) );
		}
		$merged = array_merge( Eosite_Atrim_Engine::get_settings(), $presets[ $slug ]['values'] );
		update_option( EOSITE_ATRIM_OPT_CFG, Eosite_Atrim_Engine::sanitize_settings( $merged ), false );
		WP_CLI::success( sprintf( 'Applied AssetTrim preset: %s', $slug ) );
	}
}
