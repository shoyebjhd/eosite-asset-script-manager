<?php
/**
 * Core script manager, bloat cleaner, JS delay engine, resource hints, and live waterfall profiler.
 *
 * @package Eosite_AssetTrim_Scripts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Atrim_Engine
 */
class Eosite_Atrim_Engine {

	/**
	 * Track whether any script was delayed on the current request.
	 *
	 * @var bool
	 */
	private static $has_delayed_scripts = false;

	/**
	 * Cached scan snapshot built during wp_print_footer_scripts.
	 *
	 * @var array<string, mixed>
	 */
	private static $captured_assets = array();

	/**
	 * Return handles that require explicit caution before dequeuing or delaying.
	 *
	 * @return array<string, string>
	 */
	public static function get_critical_handles() {
		return array(
			'jquery'                => 'Core jQuery wrapper relied on by many themes and checkout forms.',
			'jquery-core'           => 'Core jQuery library; dequeuing breaks jQuery-dependent scripts.',
			'wp-hooks'              => 'WordPress JS hooks API used by Gutenberg blocks and extensions.',
			'wp-i18n'               => 'WordPress JS internationalization API used by block scripts.',
			'wp-polyfill'           => 'Core browser compatibility polyfill.',
			'wc-checkout'           => 'WooCommerce checkout submission and payment gateway handler.',
			'wc-add-to-cart'        => 'WooCommerce AJAX Add-to-Cart button handler.',
			'elementor-frontend'    => 'Elementor frontend layout and interactive widget runtime.',
		);
	}

	/**
	 * Default configuration values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'disable_emojis'         => true,
			'disable_embeds'         => true,
			'clean_head_meta'        => true,
			'disable_rss_links'      => false,
			'disable_dashicons'      => true,
			'disable_xmlrpc'         => true,
			'disable_jquery_migrate' => false,
			'disable_self_pingbacks' => true,
			'strip_query_strings'    => false,
			'disable_wc_fragments'   => false,
			'heartbeat_frontend'     => 'disable',
			'heartbeat_dashboard'    => '60',
			'heartbeat_editor'       => '60',
			'delay_enabled'          => false,
			'delay_timeout_sec'      => 6,
			'delay_handles'          => array(),
			'rules'                  => array(),
			'lcp_preload_url'        => '',
			'lcp_preload_scope'      => 'front_page',
			'preload_fonts'          => array(),
			'preconnect_origins'     => array(),
			'active_preset'          => 'custom',
		);
	}

	/**
	 * Built-in safe starter presets.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_presets() {
		return array(
			'lean_editorial' => array(
				'label'       => __( 'Lean Editorial', 'eosite-assettrim-scripts' ),
				'description' => __( 'Strips emojis, embeds, head meta, logged-out dashicons, XML-RPC, self-pingbacks, and throttles Heartbeat to 60s.', 'eosite-assettrim-scripts' ),
				'values'      => array(
					'disable_emojis'         => true,
					'disable_embeds'         => true,
					'clean_head_meta'        => true,
					'disable_rss_links'      => false,
					'disable_dashicons'      => true,
					'disable_xmlrpc'         => true,
					'disable_jquery_migrate' => true,
					'disable_self_pingbacks' => true,
					'strip_query_strings'    => false,
					'disable_wc_fragments'   => false,
					'heartbeat_frontend'     => 'disable',
					'heartbeat_dashboard'    => '60',
					'heartbeat_editor'       => '60',
					'active_preset'          => 'lean_editorial',
				),
			),
			'woo_safe'       => array(
				'label'       => __( 'WooCommerce Safe', 'eosite-assettrim-scripts' ),
				'description' => __( 'Removes core bloat and disables cart fragments off cart/checkout while preserving jQuery and checkout handlers.', 'eosite-assettrim-scripts' ),
				'values'      => array(
					'disable_emojis'         => true,
					'disable_embeds'         => true,
					'clean_head_meta'        => true,
					'disable_rss_links'      => false,
					'disable_dashicons'      => true,
					'disable_xmlrpc'         => true,
					'disable_jquery_migrate' => false,
					'disable_self_pingbacks' => true,
					'strip_query_strings'    => false,
					'disable_wc_fragments'   => true,
					'heartbeat_frontend'     => 'disable',
					'heartbeat_dashboard'    => '60',
					'heartbeat_editor'       => '60',
					'active_preset'          => 'woo_safe',
				),
			),
			'minimal_core'   => array(
				'label'       => __( 'Minimal Core', 'eosite-assettrim-scripts' ),
				'description' => __( 'Conservative footprint: removes emojis, legacy head meta tags, and self-pingbacks only.', 'eosite-assettrim-scripts' ),
				'values'      => array(
					'disable_emojis'         => true,
					'disable_embeds'         => false,
					'clean_head_meta'        => true,
					'disable_rss_links'      => false,
					'disable_dashicons'      => false,
					'disable_xmlrpc'         => false,
					'disable_jquery_migrate' => false,
					'disable_self_pingbacks' => true,
					'strip_query_strings'    => false,
					'disable_wc_fragments'   => false,
					'heartbeat_frontend'     => 'default',
					'heartbeat_dashboard'    => 'default',
					'heartbeat_editor'       => 'default',
					'active_preset'          => 'minimal_core',
				),
			),
		);
	}

	/**
	 * Fetch settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved = get_option( EOSITE_ATRIM_OPT_CFG, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_default_settings() );
	}

	/**
	 * Sanitize settings payload safely.
	 *
	 * @param array<string, mixed> $input Raw payload.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		$defaults = self::get_default_settings();
		$in       = is_array( $input ) ? $input : array();
		$out      = $defaults;

		$bool_keys = array(
			'disable_emojis',
			'disable_embeds',
			'clean_head_meta',
			'disable_rss_links',
			'disable_dashicons',
			'disable_xmlrpc',
			'disable_jquery_migrate',
			'disable_self_pingbacks',
			'strip_query_strings',
			'disable_wc_fragments',
			'delay_enabled',
		);

		foreach ( $bool_keys as $k ) {
			$out[ $k ] = ! empty( $in[ $k ] );
		}

		$hb_front = isset( $in['heartbeat_frontend'] ) ? sanitize_key( (string) $in['heartbeat_frontend'] ) : 'disable';
		$hb_dash  = isset( $in['heartbeat_dashboard'] ) ? sanitize_key( (string) $in['heartbeat_dashboard'] ) : '60';
		$hb_edit  = isset( $in['heartbeat_editor'] ) ? sanitize_key( (string) $in['heartbeat_editor'] ) : '60';

		$out['heartbeat_frontend']  = in_array( $hb_front, array( 'default', '60', 'disable' ), true ) ? $hb_front : 'disable';
		$out['heartbeat_dashboard'] = in_array( $hb_dash, array( 'default', '60', 'disable' ), true ) ? $hb_dash : '60';
		$out['heartbeat_editor']    = in_array( $hb_edit, array( 'default', '30', '60', '120' ), true ) ? $hb_edit : '60';

		$timeout                  = isset( $in['delay_timeout_sec'] ) ? absint( $in['delay_timeout_sec'] ) : 6;
		$out['delay_timeout_sec'] = max( 2, min( 15, $timeout ) );

		$out['delay_handles'] = self::sanitize_handle_list( isset( $in['delay_handles'] ) ? $in['delay_handles'] : array() );
		$out['rules']         = self::sanitize_rules( isset( $in['rules'] ) ? $in['rules'] : array() );

		$lcp_url                  = isset( $in['lcp_preload_url'] ) ? esc_url_raw( trim( (string) $in['lcp_preload_url'] ) ) : '';
		$out['lcp_preload_url']   = $lcp_url;
		$lcp_scope                = isset( $in['lcp_preload_scope'] ) ? sanitize_key( (string) $in['lcp_preload_scope'] ) : 'front_page';
		$out['lcp_preload_scope'] = in_array( $lcp_scope, array( 'front_page', 'everywhere' ), true ) ? $lcp_scope : 'front_page';

		$out['preload_fonts']      = self::sanitize_url_list( isset( $in['preload_fonts'] ) ? $in['preload_fonts'] : array(), 8 );
		$out['preconnect_origins'] = self::sanitize_origin_list( isset( $in['preconnect_origins'] ) ? $in['preconnect_origins'] : array(), 8 );

		$preset               = isset( $in['active_preset'] ) ? sanitize_key( (string) $in['active_preset'] ) : 'custom';
		$valid_presets        = array_merge( array( 'custom' ), array_keys( self::get_presets() ) );
		$out['active_preset'] = in_array( $preset, $valid_presets, true ) ? $preset : 'custom';

		return $out;
	}

	/**
	 * Sanitize script handle / pattern list.
	 *
	 * @param mixed $raw Array or newline string.
	 * @return array<int, string>
	 */
	public static function sanitize_handle_list( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/[\r\n,]+/', $raw );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$clean = array();
		foreach ( $raw as $item ) {
			$val = preg_replace( '/[^a-zA-Z0-9_\-\.\/]/', '', trim( (string) $item ) );
			if ( '' !== $val ) {
				$clean[] = $val;
			}
		}
		return array_slice( array_values( array_unique( $clean ) ), 0, 60 );
	}

	/**
	 * Sanitize conditional dequeue rule array.
	 *
	 * @param mixed $raw Raw rules list.
	 * @return array<int, array<string, mixed>>
	 */
	public static function sanitize_rules( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$allowed_scopes = array( 'everywhere', 'front_page', 'posts', 'pages', 'non_woo', 'url_contains', 'post_type', 'except_post_type' );
		$clean          = array();
		$seen           = array();

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$handle = sanitize_key( isset( $row['handle'] ) ? (string) $row['handle'] : '' );
			if ( '' === $handle ) {
				continue;
			}
			$type  = ( isset( $row['type'] ) && 'style' === $row['type'] ) ? 'style' : 'script';
			$scope = isset( $row['scope'] ) ? sanitize_key( (string) $row['scope'] ) : 'everywhere';
			if ( ! in_array( $scope, $allowed_scopes, true ) ) {
				$scope = 'everywhere';
			}
			$post_type = self::sanitize_post_type_csv( isset( $row['post_type'] ) ? (string) $row['post_type'] : '' );
			$match     = isset( $row['match'] ) ? sanitize_text_field( trim( (string) $row['match'] ) ) : '';
			$enabled   = ! isset( $row['enabled'] ) || ! empty( $row['enabled'] );
			$key       = $type . '|' . $handle . '|' . $scope . '|' . $post_type . '|' . $match;

			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$clean[]      = array(
				'handle'    => $handle,
				'type'      => $type,
				'scope'     => $scope,
				'post_type' => $post_type,
				'match'     => $match,
				'enabled'   => $enabled,
			);
			if ( count( $clean ) >= 100 ) {
				break;
			}
		}

		return $clean;
	}

	/**
	 * Sanitize comma-separated post type slugs.
	 *
	 * @param string $raw Comma-separated post type list.
	 * @return string
	 */
	public static function sanitize_post_type_csv( $raw ) {
		$parts = preg_split( '/[\s,]+/', strtolower( trim( (string) $raw ) ) );
		if ( ! is_array( $parts ) ) {
			return '';
		}
		$out = array();
		foreach ( $parts as $pt ) {
			$slug = sanitize_key( $pt );
			if ( '' !== $slug ) {
				$out[] = $slug;
			}
		}
		return implode( ',', array_values( array_unique( $out ) ) );
	}

	/**
	 * Sanitize a list of URLs.
	 *
	 * @param mixed $raw Raw string or array.
	 * @param int   $max Max count.
	 * @return array<int, string>
	 */
	public static function sanitize_url_list( $raw, $max = 8 ) {
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/[\r\n]+/', $raw );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $line ) {
			$url = esc_url_raw( trim( (string) $line ) );
			if ( '' !== $url ) {
				$out[] = $url;
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, $max );
	}

	/**
	 * Sanitize origin URLs (scheme + host + optional port).
	 *
	 * @param mixed $raw Raw string or array.
	 * @param int   $max Max count.
	 * @return array<int, string>
	 */
	public static function sanitize_origin_list( $raw, $max = 8 ) {
		$urls = self::sanitize_url_list( $raw, $max );
		$out  = array();
		foreach ( $urls as $u ) {
			$parts = wp_parse_url( $u );
			if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
				continue;
			}
			$origin = $parts['scheme'] . '://' . $parts['host'];
			if ( ! empty( $parts['port'] ) ) {
				$origin .= ':' . absint( $parts['port'] );
			}
			$out[] = $origin;
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Register runtime optimization hooks.
	 */
	public static function init() {
		$cfg = self::get_settings();

		if ( ! empty( $cfg['disable_emojis'] ) ) {
			add_action( 'init', array( __CLASS__, 'disable_emojis' ) );
		}
		if ( ! empty( $cfg['disable_embeds'] ) ) {
			add_action( 'init', array( __CLASS__, 'disable_embeds' ), 9999 );
		}
		if ( ! empty( $cfg['clean_head_meta'] ) ) {
			self::clean_head_meta();
		}
		if ( ! empty( $cfg['disable_rss_links'] ) ) {
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}
		if ( ! empty( $cfg['disable_xmlrpc'] ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'wp_headers', array( __CLASS__, 'strip_pingback_header' ) );
		}
		if ( ! empty( $cfg['disable_self_pingbacks'] ) ) {
			add_action( 'pre_ping', array( __CLASS__, 'disable_self_pingbacks' ) );
		}

		add_action( 'init', array( __CLASS__, 'control_heartbeat' ), 1 );
		add_filter( 'heartbeat_settings', array( __CLASS__, 'filter_heartbeat_interval' ) );

		if ( ! is_admin() ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'apply_frontend_dequeues' ), 999 );
			add_action( 'wp_default_scripts', array( __CLASS__, 'maybe_remove_jquery_migrate' ) );
			add_action( 'wp_head', array( __CLASS__, 'output_resource_hints' ), 2 );

			if ( ! empty( $cfg['strip_query_strings'] ) ) {
				add_filter( 'script_loader_src', array( __CLASS__, 'strip_ver_query_arg' ), 15 );
				add_filter( 'style_loader_src', array( __CLASS__, 'strip_ver_query_arg' ), 15 );
			}
			if ( ! empty( $cfg['delay_enabled'] ) && ! empty( $cfg['delay_handles'] ) ) {
				add_filter( 'script_loader_tag', array( __CLASS__, 'filter_delayed_script_tag' ), 20, 3 );
				add_action( 'wp_print_footer_scripts', array( __CLASS__, 'print_delay_loader' ), 999 );
			}
		}

		add_action( 'admin_bar_menu', array( __CLASS__, 'add_admin_bar_scanner' ), 95 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'capture_asset_waterfall' ), 998 );
		add_action( 'wp_footer', array( __CLASS__, 'render_waterfall_drawer' ), 999 );
	}

	/**
	 * Disable WP Emoji scripts & styles.
	 */
	public static function disable_emojis() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * Disable WP oEmbed scripts & head discovery.
	 */
	public static function disable_embeds() {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		add_filter( 'embed_oembed_discover', '__return_false' );
		add_action(
			'wp_footer',
			function () {
				wp_deregister_script( 'wp-embed' );
			},
			1
		);
	}

	/**
	 * Strip legacy head meta tags.
	 */
	private static function clean_head_meta() {
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
	}

	/**
	 * Strip X-Pingback HTTP header.
	 *
	 * @param array<string, string> $headers HTTP headers.
	 * @return array<string, string>
	 */
	public static function strip_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Prevent self-pingbacks on internal links.
	 *
	 * @param array<int, string> $links Pingback URLs.
	 */
	public static function disable_self_pingbacks( &$links ) {
		$home = home_url();
		foreach ( $links as $idx => $link ) {
			if ( 0 === strpos( $link, $home ) ) {
				unset( $links[ $idx ] );
			}
		}
	}

	/**
	 * Control Heartbeat API by context.
	 */
	public static function control_heartbeat() {
		$cfg = self::get_settings();
		if ( ! is_admin() ) {
			if ( 'disable' === $cfg['heartbeat_frontend'] ) {
				wp_deregister_script( 'heartbeat' );
			}
			return;
		}
		global $pagenow;
		$is_editor = in_array( (string) $pagenow, array( 'post.php', 'post-new.php' ), true );
		if ( ! $is_editor && 'disable' === $cfg['heartbeat_dashboard'] ) {
			wp_deregister_script( 'heartbeat' );
		}
	}

	/**
	 * Adjust Heartbeat polling interval.
	 *
	 * @param array<string, mixed> $settings Heartbeat config.
	 * @return array<string, mixed>
	 */
	public static function filter_heartbeat_interval( $settings ) {
		$cfg = self::get_settings();
		if ( ! is_admin() ) {
			if ( '60' === $cfg['heartbeat_frontend'] ) {
				$settings['interval'] = 60;
			}
			return $settings;
		}
		global $pagenow;
		$is_editor = in_array( (string) $pagenow, array( 'post.php', 'post-new.php' ), true );
		$target    = $is_editor ? $cfg['heartbeat_editor'] : $cfg['heartbeat_dashboard'];
		if ( is_numeric( $target ) ) {
			$settings['interval'] = max( 15, min( 120, absint( $target ) ) );
		}
		return $settings;
	}

	/**
	 * Optionally drop jquery-migrate on public frontend for guests.
	 *
	 * @param WP_Scripts $scripts Registered scripts object.
	 */
	public static function maybe_remove_jquery_migrate( $scripts ) {
		$cfg = self::get_settings();
		if ( is_admin() || is_user_logged_in() || empty( $cfg['disable_jquery_migrate'] ) ) {
			return;
		}
		if ( isset( $scripts->registered['jquery'] ) && is_array( $scripts->registered['jquery']->deps ) ) {
			$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
		}
	}

	/**
	 * Strip ?ver= query arguments on static assets when enabled.
	 *
	 * @param string $src Asset URL.
	 * @return string
	 */
	public static function strip_ver_query_arg( $src ) {
		if ( is_admin() || is_customize_preview() ) {
			return $src;
		}
		if ( false !== strpos( $src, 'ver=' ) ) {
			$src = remove_query_arg( 'ver', $src );
		}
		return $src;
	}

	/**
	 * Evaluate whether a conditional rule matches the current frontend request.
	 *
	 * @param array<string, mixed> $rule        Rule definition.
	 * @param string               $request_uri Current request URI.
	 * @return bool
	 */
	public static function rule_matches_request( $rule, $request_uri = '' ) {
		if ( empty( $rule['enabled'] ) ) {
			return false;
		}
		$scope      = isset( $rule['scope'] ) ? (string) $rule['scope'] : 'everywhere';
		$post_types = array_values( array_filter( explode( ',', self::sanitize_post_type_csv( (string) ( $rule['post_type'] ?? '' ) ) ) ) );
		$needle     = isset( $rule['match'] ) ? trim( (string) $rule['match'] ) : '';

		$is_pt_match = false;
		if ( ! empty( $post_types ) ) {
			$cur_pt      = function_exists( 'get_post_type' ) ? (string) get_post_type() : '';
			$is_pt_match = ( function_exists( 'is_singular' ) && is_singular( $post_types ) )
				|| ( function_exists( 'is_post_type_archive' ) && is_post_type_archive( $post_types ) )
				|| ( '' !== $cur_pt && in_array( $cur_pt, $post_types, true ) );
		}

		switch ( $scope ) {
			case 'everywhere':
				return empty( $post_types ) ? true : $is_pt_match;
			case 'front_page':
				return function_exists( 'is_front_page' ) && is_front_page();
			case 'posts':
				return function_exists( 'is_single' ) && is_single();
			case 'pages':
				return function_exists( 'is_page' ) && is_page();
			case 'non_woo':
				return ! self::is_woocommerce_context() && ( empty( $post_types ) || $is_pt_match );
			case 'url_contains':
				if ( '' === $needle ) {
					return false;
				}
				return false !== stripos( $request_uri, $needle ) && ( empty( $post_types ) || $is_pt_match );
			case 'post_type':
				if ( empty( $post_types ) ) {
					return false;
				}
				if ( '' !== $needle && false === stripos( $request_uri, $needle ) ) {
					return false;
				}
				return $is_pt_match;
			case 'except_post_type':
				if ( $is_pt_match ) {
					return false;
				}
				if ( '' !== $needle ) {
					$slugs = array_filter( array_map( 'trim', explode( ',', $needle ) ) );
					foreach ( $slugs as $slug ) {
						if ( false !== stripos( $request_uri, $slug ) ) {
							return false;
						}
					}
				}
				return ! empty( $post_types ) || '' !== $needle;
		}
		return false;
	}

	/**
	 * Detect WooCommerce storefront/cart/checkout context safely.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_context() {
		if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			return true;
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return true;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return true;
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return true;
		}
		return false;
	}

	/**
	 * Dequeue Dashicons, WooCommerce fragments, and user rules on frontend.
	 */
	public static function apply_frontend_dequeues() {
		if ( is_admin() || is_customize_preview() ) {
			return;
		}
		$cfg = self::get_settings();

		if ( ! empty( $cfg['disable_dashicons'] ) && ! is_user_logged_in() ) {
			wp_deregister_style( 'dashicons' );
		}

		if ( ! empty( $cfg['disable_wc_fragments'] ) && ! self::is_woocommerce_context() ) {
			wp_dequeue_script( 'wc-cart-fragments' );
			wp_deregister_script( 'wc-cart-fragments' );
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$rules       = isset( $cfg['rules'] ) && is_array( $cfg['rules'] ) ? $cfg['rules'] : array();

		foreach ( $rules as $rule ) {
			if ( ! self::rule_matches_request( $rule, $request_uri ) ) {
				continue;
			}
			$handle = sanitize_key( (string) $rule['handle'] );
			if ( '' === $handle ) {
				continue;
			}
			if ( 'style' === $rule['type'] ) {
				wp_dequeue_style( $handle );
				wp_deregister_style( $handle );
			} else {
				wp_dequeue_script( $handle );
				wp_deregister_script( $handle );
			}
		}
	}

	/**
	 * Output LCP hero image preload, font preloads, and preconnect tags in <head>.
	 */
	public static function output_resource_hints() {
		$cfg = self::get_settings();

		if ( ! empty( $cfg['lcp_preload_url'] ) ) {
			$allow_lcp = ( 'everywhere' === $cfg['lcp_preload_scope'] ) || ( function_exists( 'is_front_page' ) && is_front_page() );
			if ( $allow_lcp ) {
				echo '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url( $cfg['lcp_preload_url'] ) . '">' . "\n";
			}
		}

		if ( ! empty( $cfg['preload_fonts'] ) && is_array( $cfg['preload_fonts'] ) ) {
			foreach ( $cfg['preload_fonts'] as $font_url ) {
				$ext  = strtolower( (string) pathinfo( (string) wp_parse_url( $font_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
				$mime = 'font/woff2';
				if ( 'woff' === $ext ) {
					$mime = 'font/woff';
				} elseif ( 'ttf' === $ext ) {
					$mime = 'font/ttf';
				}
				echo '<link rel="preload" as="font" type="' . esc_attr( $mime ) . '" href="' . esc_url( $font_url ) . '" crossorigin="anonymous">' . "\n";
			}
		}

		if ( ! empty( $cfg['preconnect_origins'] ) && is_array( $cfg['preconnect_origins'] ) ) {
			foreach ( $cfg['preconnect_origins'] as $origin ) {
				echo '<link rel="dns-prefetch" href="' . esc_url( $origin ) . '">' . "\n";
				echo '<link rel="preconnect" href="' . esc_url( $origin ) . '" crossorigin>' . "\n";
			}
		}
	}

	/**
	 * Rewrite matched frontend script tags for interaction-driven delayed execution.
	 *
	 * @param string $tag    Original script HTML tag.
	 * @param string $handle Registered handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	public static function filter_delayed_script_tag( $tag, $handle, $src ) {
		if ( is_admin() || is_user_logged_in() || '' === $src ) {
			return $tag;
		}
		if ( isset( $_GET['eosite_atrim_scan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only diagnostic flag.
			return $tag;
		}

		$cfg      = self::get_settings();
		$patterns = isset( $cfg['delay_handles'] ) && is_array( $cfg['delay_handles'] ) ? $cfg['delay_handles'] : array();
		$matched  = false;

		foreach ( $patterns as $pattern ) {
			if ( $handle === $pattern || false !== stripos( $src, $pattern ) ) {
				$matched = true;
				break;
			}
		}

		if ( ! $matched ) {
			return $tag;
		}

		self::$has_delayed_scripts = true;
		$delayed                   = preg_replace( '/\btype=(["\']).*?\1/i', '', $tag );
		$delayed                   = preg_replace(
			'/\bsrc=(["\'])(.*?)\1/i',
			'type="eosite-atrim-delayed" data-eosite-atrim-src=$1$2$1',
			(string) $delayed,
			1
		);
		return $delayed ? $delayed : $tag;
	}

	/**
	 * Output the interaction-driven JS delay bootstrapper using WordPress core wp_print_inline_script_tag().
	 */
	public static function print_delay_loader() {
		if ( ! self::$has_delayed_scripts ) {
			return;
		}
		$cfg     = self::get_settings();
		$timeout = max( 2, min( 15, absint( $cfg['delay_timeout_sec'] ) ) ) * 1000;

		$js = '(function(){var fired=false;function loadAll(){if(fired){return;}fired=true;'
			. 'var nodes=document.querySelectorAll("script[type=\'eosite-atrim-delayed\']");'
			. 'for(var i=0;i<nodes.length;i++){var n=nodes[i],s=document.createElement("script");'
			. 's.src=n.getAttribute("data-eosite-atrim-src")||"";s.async=false;'
			. 'if(n.id){s.id=n.id;}if(n.parentNode){n.parentNode.replaceChild(s,n);}}}'
			. '["pointerdown","keydown","touchstart","scroll","mousemove"].forEach(function(ev){'
			. 'window.addEventListener(ev,loadAll,{once:true,passive:true});});'
			. 'setTimeout(loadAll,' . $timeout . ');})();';

		if ( function_exists( 'wp_print_inline_script_tag' ) ) {
			wp_print_inline_script_tag( $js, array( 'id' => 'eosite-atrim-delay-loader' ) );
		}
	}

	/**
	 * Add frontend Asset Waterfall Profiler toggle to WP Admin Bar.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public static function add_admin_bar_scanner( $wp_admin_bar ) {
		if ( is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$active = isset( $_GET['eosite_atrim_scan'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- View toggle only.
		$url    = $active ? remove_query_arg( 'eosite_atrim_scan' ) : add_query_arg( 'eosite_atrim_scan', '1' );

		$wp_admin_bar->add_node(
			array(
				'id'    => 'eosite-atrim-scanner',
				'title' => $active ? __( 'Close AssetTrim Scan', 'eosite-assettrim-scripts' ) : __( 'AssetTrim Scan', 'eosite-assettrim-scripts' ),
				'href'  => esc_url( $url ),
			)
		);
	}

	/**
	 * Measure local file size in KB for an enqueued asset URL.
	 *
	 * @param string $src Asset URL.
	 * @return array<string, mixed>
	 */
	public static function measure_asset_meta( $src ) {
		$site_url = home_url( '/' );
		$is_local = ( 0 === strpos( (string) $src, $site_url ) ) || ( 0 === strpos( (string) $src, '/' ) );
		$kb       = null;

		if ( $is_local ) {
			$path = (string) wp_parse_url( (string) $src, PHP_URL_PATH );
			$abs  = wp_normalize_path( untrailingslashit( ABSPATH ) . $path );
			if ( '' !== $path && file_exists( $abs ) && is_readable( $abs ) ) {
				$bytes = filesize( $abs );
				if ( false !== $bytes ) {
					$kb = round( $bytes / 1024, 1 );
				}
			}
		}

		return array(
			'local' => $is_local,
			'kb'    => $kb,
		);
	}

	/**
	 * Capture frontend enqueued scripts & styles during ?eosite_atrim_scan=1 for admins.
	 */
	public static function capture_asset_waterfall() {
		if ( is_admin() || ! current_user_can( 'manage_options' ) || ! isset( $_GET['eosite_atrim_scan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin read-only view.
			return;
		}

		global $wp_scripts, $wp_styles;
		$critical = self::get_critical_handles();
		$items    = array();
		$total_kb = 0.0;

		if ( $wp_scripts instanceof WP_Scripts ) {
			foreach ( (array) $wp_scripts->done as $handle ) {
				if ( empty( $wp_scripts->registered[ $handle ] ) ) {
					continue;
				}
				$obj  = $wp_scripts->registered[ $handle ];
				$src  = (string) $obj->src;
				$meta = self::measure_asset_meta( $src );
				if ( null !== $meta['kb'] ) {
					$total_kb += (float) $meta['kb'];
				}
				$items[] = array(
					'handle'   => (string) $handle,
					'type'     => 'script',
					'src'      => $src,
					'kb'       => $meta['kb'],
					'local'    => $meta['local'],
					'deps'     => is_array( $obj->deps ) ? array_values( $obj->deps ) : array(),
					'critical' => isset( $critical[ $handle ] ),
				);
			}
		}

		if ( $wp_styles instanceof WP_Styles ) {
			foreach ( (array) $wp_styles->done as $handle ) {
				if ( empty( $wp_styles->registered[ $handle ] ) ) {
					continue;
				}
				$obj  = $wp_styles->registered[ $handle ];
				$src  = (string) $obj->src;
				$meta = self::measure_asset_meta( $src );
				if ( null !== $meta['kb'] ) {
					$total_kb += (float) $meta['kb'];
				}
				$items[] = array(
					'handle'   => (string) $handle,
					'type'     => 'style',
					'src'      => $src,
					'kb'       => $meta['kb'],
					'local'    => $meta['local'],
					'deps'     => is_array( $obj->deps ) ? array_values( $obj->deps ) : array(),
					'critical' => isset( $critical[ $handle ] ),
				);
			}
		}

		usort(
			$items,
			function ( $a, $b ) {
				return (float) ( $b['kb'] ?? 0 ) <=> (float) ( $a['kb'] ?? 0 );
			}
		);

		$snapshot = array(
			'url'        => isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/',
			'scanned_at' => gmdate( 'Y-m-d H:i:s' ),
			'count'      => count( $items ),
			'total_kb'   => round( $total_kb, 1 ),
			'assets'     => array_slice( $items, 0, 120 ),
		);

		self::$captured_assets = $snapshot;
		set_transient( EOSITE_ATRIM_TRANS_SCAN, $snapshot, 12 * HOUR_IN_SECONDS );
	}

	/**
	 * Render lightweight frontend overlay drawer when ?eosite_atrim_scan=1 is active.
	 */
	public static function render_waterfall_drawer() {
		if ( empty( self::$captured_assets ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$snap      = self::$captured_assets;
		$admin_url = admin_url( 'tools.php?page=eosite-assettrim-scripts' );
		?>
		<div id="eosite-atrim-drawer" style="position:fixed;left:16px;right:16px;bottom:16px;max-height:42vh;overflow:auto;background:#0b1120;color:#e2e8f0;border:1px solid #334155;border-radius:12px;padding:16px 20px;z-index:999999;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,sans-serif;font-size:13px;box-shadow:0 20px 50px rgba(0,0,0,.45);">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px;">
				<div>
					<strong style="color:#fff;font-size:14px;"><?php esc_html_e( 'EOSITE AssetTrim — Live Waterfall Scan', 'eosite-assettrim-scripts' ); ?></strong>
					<span style="margin-left:10px;color:#34d399;font-weight:700;">
						<?php
						printf(
							/* translators: 1: asset count, 2: total KB */
							esc_html__( '%1$d assets · %2$s KB measured', 'eosite-assettrim-scripts' ),
							absint( $snap['count'] ),
							esc_html( number_format_i18n( (float) $snap['total_kb'], 1 ) )
						);
						?>
					</span>
				</div>
				<div style="display:flex;gap:8px;">
					<a href="<?php echo esc_url( $admin_url ); ?>" style="background:#4f46e5;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-weight:600;"><?php esc_html_e( 'Manage in Studio', 'eosite-assettrim-scripts' ); ?></a>
					<a href="<?php echo esc_url( remove_query_arg( 'eosite_atrim_scan' ) ); ?>" style="background:#1e293b;color:#cbd5e1;padding:6px 12px;border-radius:6px;text-decoration:none;font-weight:600;"><?php esc_html_e( 'Close', 'eosite-assettrim-scripts' ); ?></a>
				</div>
			</div>
			<table style="width:100%;border-collapse:collapse;font-size:12px;">
				<thead>
					<tr style="border-bottom:1px solid #334155;color:#94a3b8;text-align:left;">
						<th style="padding:6px;"><?php esc_html_e( 'Handle', 'eosite-assettrim-scripts' ); ?></th>
						<th style="padding:6px;"><?php esc_html_e( 'Type', 'eosite-assettrim-scripts' ); ?></th>
						<th style="padding:6px;"><?php esc_html_e( 'Size', 'eosite-assettrim-scripts' ); ?></th>
						<th style="padding:6px;"><?php esc_html_e( 'Source', 'eosite-assettrim-scripts' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_slice( $snap['assets'], 0, 30 ) as $row ) : ?>
						<tr style="border-bottom:1px solid #1e293b;">
							<td style="padding:6px;font-family:monospace;color:#f8fafc;">
								<?php echo esc_html( $row['handle'] ); ?>
								<?php if ( ! empty( $row['critical'] ) ) : ?>
									<span style="background:#7f1d1d;color:#fecaca;padding:1px 6px;border-radius:99px;font-size:10px;margin-left:4px;"><?php esc_html_e( 'Critical', 'eosite-assettrim-scripts' ); ?></span>
								<?php endif; ?>
							</td>
							<td style="padding:6px;color:#a5b4fc;"><?php echo esc_html( strtoupper( (string) $row['type'] ) ); ?></td>
							<td style="padding:6px;"><?php echo null !== $row['kb'] ? esc_html( $row['kb'] . ' KB' ) : esc_html__( 'External', 'eosite-assettrim-scripts' ); ?></td>
							<td style="padding:6px;color:#94a3b8;max-width:460px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo esc_html( $row['src'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Compute optimization summary metrics for KPI cards.
	 *
	 * @param array<string, mixed>|null $cfg Settings array.
	 * @return array<string, mixed>
	 */
	public static function get_summary( $cfg = null ) {
		if ( null === $cfg ) {
			$cfg = self::get_settings();
		}
		$bloat_keys = array(
			'disable_emojis',
			'disable_embeds',
			'clean_head_meta',
			'disable_rss_links',
			'disable_dashicons',
			'disable_xmlrpc',
			'disable_jquery_migrate',
			'disable_self_pingbacks',
			'strip_query_strings',
			'disable_wc_fragments',
		);
		$enabled_bloat = 0;
		foreach ( $bloat_keys as $k ) {
			if ( ! empty( $cfg[ $k ] ) ) {
				++$enabled_bloat;
			}
		}

		$active_rules = 0;
		foreach ( (array) $cfg['rules'] as $r ) {
			if ( ! empty( $r['enabled'] ) ) {
				++$active_rules;
			}
		}

		$hints_count = count( (array) $cfg['preload_fonts'] ) + count( (array) $cfg['preconnect_origins'] ) + ( '' !== (string) $cfg['lcp_preload_url'] ? 1 : 0 );
		$delay_count = ! empty( $cfg['delay_enabled'] ) ? count( (array) $cfg['delay_handles'] ) : 0;

		$score = min( 100, ( $enabled_bloat * 7 ) + ( 'default' !== $cfg['heartbeat_frontend'] ? 10 : 0 ) + min( 12, $active_rules * 4 ) + min( 8, $hints_count * 4 ) + ( $delay_count > 0 ? 5 : 0 ) );

		return array(
			'score'         => $score,
			'enabled_bloat' => $enabled_bloat,
			'total_bloat'   => count( $bloat_keys ),
			'active_rules'  => $active_rules,
			'delay_count'   => $delay_count,
			'hints_count'   => $hints_count,
			'last_scan'     => get_transient( EOSITE_ATRIM_TRANS_SCAN ),
		);
	}
}
