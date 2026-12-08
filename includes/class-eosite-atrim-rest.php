<?php
/**
 * REST API endpoints for EOSITE AssetTrim Studio.
 *
 * @package Eosite_AssetTrim_Scripts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Atrim_Rest
 */
class Eosite_Atrim_Rest {

	/**
	 * Register REST API initialization hook.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Permission callback restricted to site administrators.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Register plugin routes under eosite-atrim/v1.
	 */
	public static function register_routes() {
		register_rest_route(
			'eosite-atrim/v1',
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_state' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			'eosite-atrim/v1',
			'/preset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'apply_preset' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-atrim/v1',
			'/reset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'reset_defaults' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-atrim/v1',
			'/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'export_blueprint' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-atrim/v1',
			'/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'import_blueprint' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
	}

	/**
	 * GET /settings
	 *
	 * @return WP_REST_Response
	 */
	public static function get_state() {
		$cfg = Eosite_Atrim_Engine::get_settings();
		return rest_ensure_response(
			array(
				'settings' => $cfg,
				'summary'  => Eosite_Atrim_Engine::get_summary( $cfg ),
				'critical' => Eosite_Atrim_Engine::get_critical_handles(),
			)
		);
	}

	/**
	 * POST /settings
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public static function save_settings( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}
		$current = Eosite_Atrim_Engine::get_settings();
		$merged  = array_merge( $current, is_array( $params ) ? $params : array() );
		if ( ! isset( $params['active_preset'] ) ) {
			$merged['active_preset'] = 'custom';
		}

		$clean = Eosite_Atrim_Engine::sanitize_settings( $merged );
		update_option( EOSITE_ATRIM_OPT_CFG, $clean, false );

		return rest_ensure_response(
			array(
				'saved'    => true,
				'settings' => $clean,
				'summary'  => Eosite_Atrim_Engine::get_summary( $clean ),
			)
		);
	}

	/**
	 * POST /preset
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function apply_preset( WP_REST_Request $request ) {
		$params  = $request->get_json_params();
		$preset  = isset( $params['preset'] ) ? sanitize_key( (string) $params['preset'] ) : '';
		$presets = Eosite_Atrim_Engine::get_presets();

		if ( empty( $presets[ $preset ] ) ) {
			return new WP_Error( 'eosite_atrim_bad_preset', __( 'Unknown optimization preset.', 'eosite-assettrim-scripts' ), array( 'status' => 400 ) );
		}

		$merged = array_merge( Eosite_Atrim_Engine::get_settings(), $presets[ $preset ]['values'] );
		$clean  = Eosite_Atrim_Engine::sanitize_settings( $merged );
		update_option( EOSITE_ATRIM_OPT_CFG, $clean, false );

		return rest_ensure_response(
			array(
				'applied'  => $preset,
				'settings' => $clean,
				'summary'  => Eosite_Atrim_Engine::get_summary( $clean ),
			)
		);
	}

	/**
	 * POST /reset
	 *
	 * @return WP_REST_Response
	 */
	public static function reset_defaults() {
		$clean = Eosite_Atrim_Engine::get_default_settings();
		update_option( EOSITE_ATRIM_OPT_CFG, $clean, false );
		return rest_ensure_response(
			array(
				'reset'    => true,
				'settings' => $clean,
				'summary'  => Eosite_Atrim_Engine::get_summary( $clean ),
			)
		);
	}

	/**
	 * Build portable AssetTrim JSON blueprint payload.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_blueprint() {
		return array(
			'plugin'      => 'eosite-assettrim-scripts',
			'version'     => EOSITE_ATRIM_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => Eosite_Atrim_Engine::get_settings(),
		);
	}

	/**
	 * Import a decoded AssetTrim blueprint payload safely.
	 *
	 * @param array<string, mixed> $decoded     Decoded JSON blueprint or raw settings array.
	 * @param bool                 $merge_rules Whether to merge rules with existing rules.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function apply_blueprint_payload( $decoded, $merge_rules = false ) {
		if ( ! is_array( $decoded ) || empty( $decoded ) ) {
			return new WP_Error( 'eosite_atrim_bad_blueprint', __( 'Invalid AssetTrim JSON blueprint.', 'eosite-assettrim-scripts' ), array( 'status' => 400 ) );
		}
		if ( isset( $decoded['plugin'] ) && 'eosite-assettrim-scripts' !== (string) $decoded['plugin'] ) {
			return new WP_Error( 'eosite_atrim_wrong_plugin', __( 'JSON blueprint belongs to a different plugin.', 'eosite-assettrim-scripts' ), array( 'status' => 400 ) );
		}

		$incoming = isset( $decoded['settings'] ) && is_array( $decoded['settings'] ) ? $decoded['settings'] : $decoded;
		$current  = Eosite_Atrim_Engine::get_settings();
		$merged   = array_merge( $current, $incoming );
		if ( $merge_rules && isset( $incoming['rules'] ) && is_array( $incoming['rules'] ) ) {
			$merged['rules'] = array_merge( (array) $current['rules'], $incoming['rules'] );
		}

		$clean = Eosite_Atrim_Engine::sanitize_settings( $merged );
		update_option( EOSITE_ATRIM_OPT_CFG, $clean, false );

		return array(
			'imported' => true,
			'settings' => $clean,
			'summary'  => Eosite_Atrim_Engine::get_summary( $clean ),
			'message'  => sprintf(
				/* translators: %d: number of dequeue rules imported/active. */
				__( 'AssetTrim blueprint imported (%d active dequeue rule(s)).', 'eosite-assettrim-scripts' ),
				count( $clean['rules'] )
			),
		);
	}

	/**
	 * GET /export
	 *
	 * @return WP_REST_Response
	 */
	public static function export_blueprint() {
		return rest_ensure_response( self::build_blueprint() );
	}

	/**
	 * POST /import
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function import_blueprint( WP_REST_Request $request ) {
		$params      = $request->get_json_params();
		$merge_rules = ! empty( $params['merge_rules'] );
		$payload     = isset( $params['blueprint'] ) && is_string( $params['blueprint'] )
			? json_decode( $params['blueprint'], true )
			: ( isset( $params['blueprint'] ) && is_array( $params['blueprint'] ) ? $params['blueprint'] : $params );

		$res = self::apply_blueprint_payload( $payload, $merge_rules );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( $res );
	}
}
