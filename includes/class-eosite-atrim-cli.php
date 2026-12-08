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

	/**
	 * Export AssetTrim settings and handle rules as a JSON blueprint.
	 *
	 * ## EXAMPLES
	 *     wp eosite-atrim export
	 */
	public function export() {
		$json = wp_json_encode( Eosite_Atrim_Rest::build_blueprint(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		WP_CLI::line( (string) $json );
	}

	/**
	 * Import an AssetTrim JSON blueprint from a file path or raw JSON string.
	 *
	 * ## OPTIONS
	 * <input>
	 * : Path to JSON file or inline JSON string.
	 *
	 * [--merge-rules]
	 * : Append imported dequeue rules to existing rules instead of replacing.
	 *
	 * ## EXAMPLES
	 *     wp eosite-atrim import blueprint.json
	 *     wp eosite-atrim import blueprint.json --merge-rules
	 *
	 * @param array<int, string>   $args       Positional CLI arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 */
	public function import( $args, $assoc_args ) {
		$raw_arg = isset( $args[0] ) ? trim( (string) $args[0] ) : '';
		if ( '' === $raw_arg ) {
			WP_CLI::error( 'Provide a JSON file path or raw JSON string.' );
		}

		$raw_json = $raw_arg;
		if ( '{' !== substr( $raw_arg, 0, 1 ) ) {
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			WP_Filesystem();
			global $wp_filesystem;
			if ( ! $wp_filesystem || ! $wp_filesystem->exists( $raw_arg ) ) {
				WP_CLI::error( 'Blueprint file not found: ' . $raw_arg );
			}
			$raw_json = (string) $wp_filesystem->get_contents( $raw_arg );
		}

		$decoded = json_decode( $raw_json, true );
		if ( ! is_array( $decoded ) ) {
			WP_CLI::error( 'Invalid JSON blueprint payload.' );
		}

		$merge = ! empty( $assoc_args['merge-rules'] );
		$res   = Eosite_Atrim_Rest::apply_blueprint_payload( $decoded, $merge );
		if ( is_wp_error( $res ) ) {
			WP_CLI::error( $res->get_error_message() );
		}
		WP_CLI::success( (string) $res['message'] );
	}
}
