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
}
