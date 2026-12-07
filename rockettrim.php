<?php
/**
 * Plugin Name:       RocketTrim
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Visual Perfmatters & WP Rocket script bloat manager: live frontend CSS/JS handle profiler with local file KB weight calculation, 1-click surgical dequeue rules per URL or post type, core bloat killers (emojis, oEmbed, dashicons, jQuery Migrate, WooCommerce cart fragments, Heartbeat throttle), WOFF2 font preloads & preconnect hints.
 * Version:           2.3.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb
 * Author URI:        https://eosite.com/about/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rockettrim
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_RT_VERSION', '2.3.1' );
define( 'EOSITE_RT_URL', plugin_dir_url( __FILE__ ) );
define( 'EOSITE_RT_OPT_CFG', 'eosite_rt_settings' );
define( 'EOSITE_RT_OPT_RULES', 'eosite_rt_unload_rules' );
define( 'EOSITE_RT_OPT_INSPECT', 'eosite_rt_last_inspected' );

/**
 * Retrieve global trim settings with zero-bloat defaults.
 *
 * @return array<string, mixed>
 */
function eosite_rt_get_settings() {
	$defaults = array(
		'disable_emojis'       => 1,
		'disable_embeds'       => 1,
		'disable_dashicons'    => 1,
		'disable_jquery_mig'   => 0,
		'disable_wc_fragments' => 0,
		'disable_self_pings'   => 1,
		'disable_shortlinks'   => 1,
		'remove_ver_query'     => 0,
		'heartbeat_interval'   => 60,
		'preload_fonts'        => '',
		'preconnect_origins'   => '',
		'defer_handles'        => '',
		'delay_handles'        => '',
	);
	$saved = get_option( EOSITE_RT_OPT_CFG, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, $defaults );
}

/**
 * Retrieve structured unload rules.
 *
 * @return array<int, array<string, string>>
 */
function eosite_rt_get_rules() {
	$rules = get_option( EOSITE_RT_OPT_RULES, array() );
	return is_array( $rules ) ? $rules : array();
}

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=eosite-rockettrim' ) ),
				esc_html__( 'Asset Studio', 'rockettrim' )
			)
		);
		return $links;
	}
);

/**
 * Resolve an enqueued asset URL to its local file size in KB cleanly.
 *
 * @param string $src Asset URL.
 * @return array{kb:float,source:string}
 */
function rtrim_measure_asset_meta( $src ) {
	$src = (string) $src;
	if ( '' === $src ) {
		return array( 'kb' => 0.0, 'source' => 'Inline/Alias' );
	}
	$path_part = (string) wp_parse_url( $src, PHP_URL_PATH );
	$kb        = 0.0;
	if ( '' !== $path_part ) {
		$abs = wp_normalize_path( untrailingslashit( ABSPATH ) . '/' . ltrim( $path_part, '/' ) );
		if ( file_exists( $abs ) && is_file( $abs ) ) {
			$kb = round( (float) filesize( $abs ) / 1024, 1 );
		}
	}
	$source = 'Core';
	if ( false !== strpos( $src, '/wp-content/plugins/' ) ) {
		$seg    = explode( '/wp-content/plugins/', $src );
		$parts  = explode( '/', (string) ( $seg[1] ?? '' ) );
		$source = ! empty( $parts[0] ) ? ucwords( str_replace( '-', ' ', $parts[0] ) ) : 'Plugin';
	} elseif ( false !== strpos( $src, '/wp-content/themes/' ) ) {
		$source = 'Active Theme';
	} elseif ( 0 !== strpos( $src, home_url() ) && 0 !== strpos( $src, '/' ) ) {
		$source = 'External CDN';
	}
	return array( 'kb' => $kb, 'source' => $source );
}

/**
 * Apply global WordPress bloat reductions cleanly on frontend.
 */
function eosite_rt_apply_global_trims() {
	$cfg = eosite_rt_get_settings();

	if ( ! empty( $cfg['disable_emojis'] ) ) {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	}

	if ( ! empty( $cfg['disable_shortlinks'] ) ) {
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
	}

	if ( ! empty( $cfg['disable_self_pings'] ) ) {
		add_action(
			'pre_ping',
			static function ( &$links ) {
				$home = home_url();
				foreach ( $links as $l => $link ) {
					if ( 0 === strpos( $link, $home ) ) {
						unset( $links[ $l ] );
					}
				}
			}
		);
	}

	if ( ! empty( $cfg['disable_embeds'] ) && ! is_admin() ) {
		wp_deregister_script( 'wp-embed' );
	}

	if ( ! empty( $cfg['heartbeat_interval'] ) ) {
		add_filter(
			'heartbeat_settings',
			static function ( $settings ) use ( $cfg ) {
				$settings['interval'] = max( 15, min( 300, (int) $cfg['heartbeat_interval'] ) );
				return $settings;
			}
		);
	}
}
add_action( 'init', 'eosite_rt_apply_global_trims' );

/**
 * Conditionally dequeue frontend CSS/JS bloat & custom per-URL/per-post-type rules.
 */
function eosite_rt_frontend_dequeue() {
	if ( is_admin() ) {
		return;
	}
	$cfg = eosite_rt_get_settings();

	if ( ! empty( $cfg['disable_dashicons'] ) && ! is_user_logged_in() ) {
		wp_dequeue_style( 'dashicons' );
	}

	if ( ! empty( $cfg['disable_wc_fragments'] ) && function_exists( 'is_cart' ) && ! is_cart() && ! is_checkout() ) {
		wp_dequeue_script( 'wc-cart-fragments' );
	}

	$current_path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '/';
	$post_type    = is_singular() ? (string) get_post_type() : ( is_front_page() ? 'front_page' : 'archive' );

	foreach ( eosite_rt_get_rules() as $rule ) {
		$handle  = sanitize_key( (string) ( $rule['handle'] ?? '' ) );
		$kind    = ( 'style' === ( $rule['kind'] ?? '' ) ) ? 'style' : 'script';
		$scope   = (string) ( $rule['scope'] ?? 'everywhere' );
		$pattern = (string) ( $rule['pattern'] ?? '' );

		if ( '' === $handle ) {
			continue;
		}
		$match = false;
		if ( 'everywhere' === $scope ) {
			$match = true;
		} elseif ( 'post_type' === $scope && '' !== $pattern && $post_type === $pattern ) {
			$match = true;
		} elseif ( 'url_prefix' === $scope && '' !== $pattern && 0 === strpos( $current_path, $pattern ) ) {
			$match = true;
		} elseif ( 'not_url_prefix' === $scope && '' !== $pattern && 0 !== strpos( $current_path, $pattern ) ) {
			$match = true;
		}

		if ( $match ) {
			if ( 'style' === $kind ) {
				wp_dequeue_style( $handle );
			} else {
				wp_dequeue_script( $handle );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'eosite_rt_frontend_dequeue', 999 );

/**
 * Strip jQuery Migrate cleanly when enabled.
 */
add_action(
	'wp_default_scripts',
	static function ( $scripts ) {
		if ( is_admin() ) {
			return;
		}
		$cfg = eosite_rt_get_settings();
		if ( ! empty( $cfg['disable_jquery_mig'] ) && isset( $scripts->registered['jquery'] ) ) {
			$script = $scripts->registered['jquery'];
			if ( ! empty( $script->deps ) ) {
				$script->deps = array_diff( $script->deps, array( 'jquery-migrate' ) );
			}
		}
	}
);

/**
 * Defer configured frontend script handles safely.
 */
add_filter(
	'script_loader_tag',
	static function ( $tag, $handle ) {
		if ( is_admin() || wp_doing_ajax() || is_customize_preview() || false !== strpos( $tag, 'data-rt-delay-src' ) ) {
			return $tag;
		}
		if ( in_array( $handle, array( 'jquery', 'jquery-core', 'wp-i18n', 'wp-hooks' ), true ) ) {
			return $tag;
		}
		$cfg     = eosite_rt_get_settings();
		$handles = array_filter( array_map( 'sanitize_key', preg_split( '/[\r\n,]+/', (string) $cfg['defer_handles'] ) ?: array() ) );
		$delays  = array_filter( array_map( 'sanitize_key', preg_split( '/[\r\n,]+/', (string) $cfg['delay_handles'] ) ?: array() ) );
		if ( in_array( $handle, $delays, true ) && false !== strpos( $tag, ' src=' ) ) {
			$clean_tag = (string) preg_replace( '#\stype=(["\'])[^"\']*\1#i', '', $tag );
			return preg_replace( '#\ssrc=(["\'])([^"\']+)\1#i', ' type="text/plain" data-rt-delay-src="$2"', $clean_tag, 1 ) ?: $tag;
		}
		if ( false === strpos( $tag, ' defer' ) && in_array( $handle, $handles, true ) ) {
			return str_replace( ' src=', ' defer src=', $tag );
		}
		return $tag;
	},
	10,
	2
);

/**
 * Remove ?ver= query strings on frontend static assets & emit tiny JS delay loader when configured.
 */
add_filter(
	'script_loader_src',
	static function ( $src ) {
		$cfg = eosite_rt_get_settings();
		if ( ! is_admin() && ! empty( $cfg['remove_ver_query'] ) && is_string( $src ) ) {
			return remove_query_arg( 'ver', $src );
		}
		return $src;
	}
);
add_filter(
	'style_loader_src',
	static function ( $src ) {
		$cfg = eosite_rt_get_settings();
		if ( ! is_admin() && ! empty( $cfg['remove_ver_query'] ) && is_string( $src ) ) {
			return remove_query_arg( 'ver', $src );
		}
		return $src;
	}
);
add_action(
	'wp_footer',
	static function () {
		if ( is_admin() || ! function_exists( 'wp_print_inline_script_tag' ) ) {
			return;
		}
		$cfg    = eosite_rt_get_settings();
		$delays = array_filter( array_map( 'sanitize_key', preg_split( '/[\r\n,]+/', (string) $cfg['delay_handles'] ) ?: array() ) );
		if ( empty( $delays ) ) {
			return;
		}
		$js = "(function(){var f=false;function g(){if(f)return;f=true;document.querySelectorAll('script[data-rt-delay-src]').forEach(function(e){var s=document.createElement('script');s.src=e.getAttribute('data-rt-delay-src');s.async=false;document.body.appendChild(s);});}['mousemove','touchstart','keydown','scroll'].forEach(function(ev){window.addEventListener(ev,g,{once:true,passive:true});});setTimeout(g,5000);})();";
		wp_print_inline_script_tag( $js, array( 'id' => 'rockettrim-delay-loader' ) );
	},
	95
);

/**
 * Output critical self-hosted WOFF2 preload hints + preconnect origins cleanly in wp_head.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() ) {
			return;
		}
		$cfg     = eosite_rt_get_settings();
		$origins = preg_split( '/[\r\n]+/', (string) $cfg['preconnect_origins'] );
		if ( is_array( $origins ) ) {
			foreach ( $origins as $orig ) {
				$clean = esc_url( trim( $orig ) );
				if ( '' !== $clean && 0 === stripos( $clean, 'https://' ) ) {
					echo '<link rel="preconnect" href="' . esc_url( $clean ) . '" crossorigin>' . "\n";
				}
			}
		}
		$fonts = preg_split( '/[\r\n]+/', (string) $cfg['preload_fonts'] );
		if ( is_array( $fonts ) ) {
			foreach ( $fonts as $url ) {
				$clean = esc_url( trim( $url ) );
				if ( '' !== $clean && 0 === stripos( $clean, 'https://' ) ) {
					echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url( $clean ) . '" crossorigin>' . "\n";
				}
			}
		}
	},
	2
);

/**
 * Admin-only Inspector: capture enqueued CSS/JS handles + KB weights when ?eosite_rt_scan=1 is requested.
 */
add_action(
	'wp_footer',
	static function () {
		if ( is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['eosite_rt_scan'] ) ) {
			return;
		}
		global $wp_scripts, $wp_styles;
		$captured = array(
			'url'     => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( home_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) ) : home_url( '/' ),
			'ts'      => gmdate( 'Y-m-d H:i' ) . ' UTC',
			'scripts' => array(),
			'styles'  => array(),
		);
		if ( $wp_scripts instanceof WP_Scripts ) {
			foreach ( $wp_scripts->done as $handle ) {
				if ( isset( $wp_scripts->registered[ $handle ] ) ) {
					$src  = (string) $wp_scripts->registered[ $handle ]->src;
					$meta = rtrim_measure_asset_meta( $src );
					$captured['scripts'][] = array(
						'handle' => (string) $handle,
						'src'    => $src,
						'kb'     => $meta['kb'],
						'source' => $meta['source'],
					);
				}
			}
		}
		if ( $wp_styles instanceof WP_Styles ) {
			foreach ( $wp_styles->done as $handle ) {
				if ( isset( $wp_styles->registered[ $handle ] ) ) {
					$src  = (string) $wp_styles->registered[ $handle ]->src;
					$meta = rtrim_measure_asset_meta( $src );
					$captured['styles'][] = array(
						'handle' => (string) $handle,
						'src'    => $src,
						'kb'     => $meta['kb'],
						'source' => $meta['source'],
					);
				}
			}
		}
		update_option( EOSITE_RT_OPT_INSPECT, $captured, false );

		echo '<div style="position:fixed;bottom:16px;right:16px;z-index:999999;background:#0f172a;color:#fff;padding:12px 18px;border-radius:10px;border:1px solid #6366f1;box-shadow:0 12px 30px rgba(0,0,0,.35);font:600 13px/1.4 sans-serif;">';
		echo esc_html(
			sprintf(
				/* translators: 1: script count, 2: style count */
				__( 'RocketTrim captured %1$d scripts & %2$d styles on this URL.', 'rockettrim' ),
				count( $captured['scripts'] ),
				count( $captured['styles'] )
			)
		);
		echo ' <a href="' . esc_url( admin_url( 'options-general.php?page=eosite-rockettrim' ) ) . '" style="color:#c084fc;margin-left:8px;text-decoration:underline;">' . esc_html__( 'Open Asset Studio ->', 'rockettrim' ) . '</a></div>';
	},
	999
);

/**
 * Admin Bar quick-inspect link for logged-in administrators.
 */
add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$current_url = ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) . sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );
		$bar->add_node(
			array(
				'id'    => 'eosite-rt-inspect',
				'title' => __( 'RocketTrim: Scan Assets', 'rockettrim' ),
				'href'  => add_query_arg( 'eosite_rt_scan', '1', $current_url ),
			)
		);
	},
	95
);

/**
 * Register Settings -> RocketTrim screen and enqueue Studio assets strictly there.
 */
add_action(
	'admin_menu',
	static function () {
		add_options_page(
			__( 'RocketTrim Asset Studio', 'rockettrim' ),
			__( 'RocketTrim', 'rockettrim' ),
			'manage_options',
			'eosite-rockettrim',
			'eosite_rt_render_admin_page'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'settings_page_eosite-rockettrim' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'rtrim-admin', EOSITE_RT_URL . 'assets/admin.css', array(), EOSITE_RT_VERSION );
		wp_enqueue_script( 'rtrim-admin', EOSITE_RT_URL . 'assets/admin.js', array(), EOSITE_RT_VERSION, true );
	}
);

/**
 * Render Settings -> RocketTrim Visual Asset Studio.
 */
function eosite_rt_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice_msg = '';

	if ( isset( $_POST['eosite_rt_save'] ) && check_admin_referer( 'eosite_rt_save_nonce' ) ) {
		$next = array(
			'disable_emojis'       => isset( $_POST['disable_emojis'] ) ? 1 : 0,
			'disable_embeds'       => isset( $_POST['disable_embeds'] ) ? 1 : 0,
			'disable_dashicons'    => isset( $_POST['disable_dashicons'] ) ? 1 : 0,
			'disable_jquery_mig'   => isset( $_POST['disable_jquery_mig'] ) ? 1 : 0,
			'disable_wc_fragments' => isset( $_POST['disable_wc_fragments'] ) ? 1 : 0,
			'disable_self_pings'   => isset( $_POST['disable_self_pings'] ) ? 1 : 0,
			'disable_shortlinks'   => isset( $_POST['disable_shortlinks'] ) ? 1 : 0,
			'remove_ver_query'     => isset( $_POST['remove_ver_query'] ) ? 1 : 0,
			'heartbeat_interval'   => isset( $_POST['heartbeat_interval'] ) ? max( 15, min( 300, absint( wp_unslash( $_POST['heartbeat_interval'] ) ) ) ) : 60,
			'preload_fonts'        => isset( $_POST['preload_fonts'] ) ? sanitize_textarea_field( wp_unslash( $_POST['preload_fonts'] ) ) : '',
			'preconnect_origins'   => isset( $_POST['preconnect_origins'] ) ? sanitize_textarea_field( wp_unslash( $_POST['preconnect_origins'] ) ) : '',
			'defer_handles'        => isset( $_POST['defer_handles'] ) ? sanitize_textarea_field( wp_unslash( $_POST['defer_handles'] ) ) : '',
			'delay_handles'        => isset( $_POST['delay_handles'] ) ? sanitize_textarea_field( wp_unslash( $_POST['delay_handles'] ) ) : '',
		);
		update_option( EOSITE_RT_OPT_CFG, $next, false );
		$notice_msg = __( 'RocketTrim global asset settings saved.', 'rockettrim' );
	}

	if ( isset( $_POST['eosite_rt_apply_preset'] ) && check_admin_referer( 'eosite_rt_preset_nonce' ) ) {
		$preset = sanitize_key( wp_unslash( $_POST['eosite_rt_apply_preset'] ) );
		$curr   = eosite_rt_get_settings();
		if ( 'editorial' === $preset ) {
			$curr = array_merge( $curr, array( 'disable_emojis' => 1, 'disable_embeds' => 1, 'disable_dashicons' => 1, 'disable_jquery_mig' => 1, 'disable_wc_fragments' => 0, 'disable_self_pings' => 1, 'disable_shortlinks' => 1 ) );
			$notice_msg = __( 'Applied Lean Editorial Blog preset cleanly.', 'rockettrim' );
		} elseif ( 'woo' === $preset ) {
			$curr = array_merge( $curr, array( 'disable_emojis' => 1, 'disable_embeds' => 1, 'disable_dashicons' => 1, 'disable_jquery_mig' => 0, 'disable_wc_fragments' => 1, 'disable_self_pings' => 1, 'disable_shortlinks' => 1 ) );
			$notice_msg = __( 'Applied WooCommerce Cart-Only optimization preset.', 'rockettrim' );
		}
		update_option( EOSITE_RT_OPT_CFG, $curr, false );
	}

	if ( isset( $_POST['eosite_rt_add_rule'] ) && check_admin_referer( 'eosite_rt_rule_nonce' ) ) {
		$handle  = isset( $_POST['rule_handle'] ) ? sanitize_key( wp_unslash( $_POST['rule_handle'] ) ) : '';
		$kind    = ( isset( $_POST['rule_kind'] ) && 'style' === wp_unslash( $_POST['rule_kind'] ) ) ? 'style' : 'script';
		$scope   = isset( $_POST['rule_scope'] ) ? sanitize_key( wp_unslash( $_POST['rule_scope'] ) ) : 'everywhere';
		$pattern = isset( $_POST['rule_pattern'] ) ? sanitize_text_field( wp_unslash( $_POST['rule_pattern'] ) ) : '';
		if ( '' !== $handle ) {
			$rules   = eosite_rt_get_rules();
			$rules[] = array(
				'id'      => wp_generate_password( 8, false, false ),
				'handle'  => $handle,
				'kind'    => $kind,
				'scope'   => $scope,
				'pattern' => $pattern,
			);
			update_option( EOSITE_RT_OPT_RULES, $rules, false );
			/* translators: %s: Handle name */
			$notice_msg = sprintf( __( 'Added dequeue rule for "%s".', 'rockettrim' ), $handle );
		}
	}

	if ( isset( $_POST['eosite_rt_delete_rule'], $_POST['rule_id'] ) && check_admin_referer( 'eosite_rt_del_nonce' ) ) {
		$del_id = sanitize_text_field( wp_unslash( $_POST['rule_id'] ) );
		$rules  = array_values(
			array_filter(
				eosite_rt_get_rules(),
				static function ( $r ) use ( $del_id ) {
					return ( $r['id'] ?? '' ) !== $del_id;
				}
			)
		);
		update_option( EOSITE_RT_OPT_RULES, $rules, false );
		$notice_msg = __( 'Unload rule removed.', 'rockettrim' );
	}

	$cfg       = eosite_rt_get_settings();
	$rules     = eosite_rt_get_rules();
	$inspected = get_option( EOSITE_RT_OPT_INSPECT, array() );
	if ( ! is_array( $inspected ) ) {
		$inspected = array();
	}

	$scripts    = isset( $inspected['scripts'] ) && is_array( $inspected['scripts'] ) ? $inspected['scripts'] : array();
	$styles     = isset( $inspected['styles'] ) && is_array( $inspected['styles'] ) ? $inspected['styles'] : array();
	$js_kb      = 0.0;
	$css_kb     = 0.0;
	foreach ( $scripts as $s ) {
		$js_kb += (float) ( $s['kb'] ?? 0 );
	}
	foreach ( $styles as $st ) {
		$css_kb += (float) ( $st['kb'] ?? 0 );
	}
	$total_kb = round( $js_kb + $css_kb, 1 );

	$saved_kb = 0;
	if ( ! empty( $cfg['disable_emojis'] ) ) {
		$saved_kb += 18;
	}
	if ( ! empty( $cfg['disable_embeds'] ) ) {
		$saved_kb += 6;
	}
	if ( ! empty( $cfg['disable_dashicons'] ) ) {
		$saved_kb += 32;
	}
	if ( ! empty( $cfg['disable_jquery_mig'] ) ) {
		$saved_kb += 14;
	}
	if ( ! empty( $cfg['disable_wc_fragments'] ) ) {
		$saved_kb += 9;
	}
	$active_trims = (int) $cfg['disable_emojis'] + (int) $cfg['disable_embeds'] + (int) $cfg['disable_dashicons'] + (int) $cfg['disable_jquery_mig'] + (int) $cfg['disable_wc_fragments'] + (int) $cfg['disable_shortlinks'];
	$perf_score   = min( 100, 48 + ( $active_trims * 7 ) + min( 10, count( $rules ) * 2 ) );
	$ring_dash    = round( ( $perf_score / 100 ) * 251.3, 1 );
	?>
	<div class="wrap rt-studio">
		<?php if ( '' !== $notice_msg ) : ?>
			<div class="rt-toast is-visible" id="rt-toast" role="status"><?php echo esc_html( $notice_msg ); ?></div>
		<?php else : ?>
			<div class="rt-toast" id="rt-toast" role="status"></div>
		<?php endif; ?>

		<div class="rt-hero">
			<div class="rt-hero-left">
				<div class="rt-kicker">
					<span class="rt-dot"></span>
					<?php esc_html_e( 'SURGICAL SCRIPT, STYLE & CORE BLOAT MANAGER', 'rockettrim' ); ?>
					<span class="rt-ver">v<?php echo esc_html( EOSITE_RT_VERSION ); ?></span>
				</div>
				<h1><?php esc_html_e( 'RocketTrim Asset Studio', 'rockettrim' ); ?></h1>
				<p><?php esc_html_e( 'Zero-bloat Perfmatters alternative: profile live page scripts & CSS by KB file weight, dequeue heavy plugin assets per route, and preload critical WOFF2 fonts.', 'rockettrim' ); ?></p>
			</div>
			<div class="rt-hero-actions">
				<a href="<?php echo esc_url( add_query_arg( 'eosite_rt_scan', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener noreferrer" class="rt-btn rt-btn-primary">
					<?php esc_html_e( 'Scan Homepage Assets Live', 'rockettrim' ); ?> &nearr;
				</a>
			</div>
		</div>

		<div class="rt-kpi-grid">
			<div class="rt-card rt-gauge-card">
				<svg class="rt-ring" viewBox="0 0 100 100" aria-hidden="true">
					<circle class="rt-ring-bg" cx="50" cy="50" r="40"></circle>
					<circle class="rt-ring-fg" cx="50" cy="50" r="40" stroke-dasharray="<?php echo esc_attr( $ring_dash . ' 251.3' ); ?>"></circle>
				</svg>
				<div>
					<div class="rt-kpi-lbl"><?php esc_html_e( 'Lean Score', 'rockettrim' ); ?></div>
					<div class="rt-kpi-val"><?php echo esc_html( (string) $perf_score ); ?><span>/100</span></div>
					<div class="rt-kpi-sub"><?php echo esc_html( $active_trims . '/6 ' . __( 'core trims active', 'rockettrim' ) ); ?></div>
				</div>
			</div>
			<div class="rt-card">
				<div class="rt-kpi-lbl"><?php esc_html_e( 'Estimated Core Savings', 'rockettrim' ); ?></div>
				<div class="rt-kpi-val">-<?php echo esc_html( (string) $saved_kb ); ?> <small>KB</small></div>
				<div class="rt-kpi-sub"><?php esc_html_e( 'Per page view via core bloat toggles', 'rockettrim' ); ?></div>
			</div>
			<div class="rt-card">
				<div class="rt-kpi-lbl"><?php esc_html_e( 'Last Inspected Page', 'rockettrim' ); ?></div>
				<div class="rt-kpi-val"><?php echo esc_html( (string) ( count( $scripts ) + count( $styles ) ) ); ?> <small><?php esc_html_e( 'files', 'rockettrim' ); ?></small></div>
				<div class="rt-kpi-sub"><?php echo esc_html( $total_kb . ' KB (' . round( $js_kb, 1 ) . ' KB JS / ' . round( $css_kb, 1 ) . ' KB CSS)' ); ?></div>
			</div>
			<div class="rt-card">
				<div class="rt-kpi-lbl"><?php esc_html_e( 'Surgical Rules', 'rockettrim' ); ?></div>
				<div class="rt-kpi-val"><?php echo esc_html( (string) count( $rules ) ); ?></div>
				<div class="rt-kpi-sub"><?php esc_html_e( 'URL & post-type dequeue policies', 'rockettrim' ); ?></div>
			</div>
		</div>

		<div class="rt-tabs" role="tablist">
			<button type="button" class="rt-tab is-active" data-tab="inspector"><?php esc_html_e( 'Asset Waterfall', 'rockettrim' ); ?> (<?php echo esc_html( (string) ( count( $scripts ) + count( $styles ) ) ); ?>)</button>
			<button type="button" class="rt-tab" data-tab="trims"><?php esc_html_e( 'Core Bloat Killers', 'rockettrim' ); ?></button>
			<button type="button" class="rt-tab" data-tab="rules"><?php esc_html_e( 'Dequeue Rules', 'rockettrim' ); ?> (<?php echo esc_html( (string) count( $rules ) ); ?>)</button>
			<button type="button" class="rt-tab" data-tab="hints"><?php esc_html_e( 'Preloads & Defer', 'rockettrim' ); ?></button>
		</div>

		<div class="rt-tab-pane is-active" data-pane="inspector">
			<div class="rt-panel">
				<div class="rt-panel-head">
					<div>
						<h2><?php esc_html_e( 'Captured Frontend Scripts & Stylesheets', 'rockettrim' ); ?></h2>
						<span class="rt-muted">
							<?php
							echo ! empty( $inspected['url'] )
								/* translators: %s: Relative or full target URL probed during asset scan. */
								? esc_html( sprintf( __( 'Target: %s', 'rockettrim' ), (string) $inspected['url'] ) )
								: esc_html__( 'Click "Scan Homepage Assets Live" above or use Admin Bar -> RocketTrim: Scan Assets on any page.', 'rockettrim' );
							?>
						</span>
					</div>
					<input type="search" id="rt-asset-filter" class="rt-search" placeholder="<?php esc_attr_e( 'Filter handle or plugin...', 'rockettrim' ); ?>">
				</div>

				<?php if ( $total_kb > 0 ) : ?>
					<div class="rt-weight-bar">
						<div class="rt-weight-js" style="width:<?php echo esc_attr( (string) round( ( $js_kb / $total_kb ) * 100, 1 ) ); ?>%;">JS <?php echo esc_html( round( $js_kb, 1 ) ); ?> KB</div>
						<div class="rt-weight-css" style="width:<?php echo esc_attr( (string) round( ( $css_kb / $total_kb ) * 100, 1 ) ); ?>%;">CSS <?php echo esc_html( round( $css_kb, 1 ) ); ?> KB</div>
					</div>
				<?php endif; ?>

				<div class="rt-table-wrap">
					<table class="rt-table" id="rt-asset-table">
						<thead><tr><th><?php esc_html_e( 'Type', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Handle', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Source', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Size (KB)', 'rockettrim' ); ?></th><th><?php esc_html_e( '1-Click Dequeue', 'rockettrim' ); ?></th></tr></thead>
						<tbody>
							<?php if ( empty( $scripts ) && empty( $styles ) ) : ?>
								<tr><td colspan="5"><?php esc_html_e( 'No frontend scan captured yet. Click "Scan Homepage Assets Live" above!', 'rockettrim' ); ?></td></tr>
							<?php else : ?>
								<?php
								$merged = array();
								foreach ( $scripts as $s ) {
									$s['kind'] = 'script';
									$merged[]  = $s;
								}
								foreach ( $styles as $st ) {
									$st['kind'] = 'style';
									$merged[]   = $st;
								}
								usort(
									$merged,
									static function ( $a, $b ) {
										return ( (float) ( $b['kb'] ?? 0 ) ) <=> ( (float) ( $a['kb'] ?? 0 ) );
									}
								);
								foreach ( $merged as $item ) :
									$h   = (string) ( $item['handle'] ?? '' );
									$knd = (string) ( $item['kind'] ?? 'script' );
									$kb  = (float) ( $item['kb'] ?? 0 );
									$src = (string) ( $item['source'] ?? 'WordPress' );
									?>
									<tr data-search="<?php echo esc_attr( strtolower( $h . ' ' . $src . ' ' . $knd ) ); ?>">
										<td><span class="rt-pill rt-pill-<?php echo esc_attr( $knd ); ?>"><?php echo esc_html( strtoupper( $knd ) ); ?></span></td>
										<td><code><?php echo esc_html( $h ); ?></code></td>
										<td><?php echo esc_html( $src ); ?></td>
										<td><strong><?php echo $kb > 0 ? esc_html( $kb . ' KB' ) : '—'; ?></strong></td>
										<td>
											<form method="post" action="" class="rt-inline-form">
												<?php wp_nonce_field( 'eosite_rt_rule_nonce' ); ?>
												<input type="hidden" name="rule_handle" value="<?php echo esc_attr( $h ); ?>">
												<input type="hidden" name="rule_kind" value="<?php echo esc_attr( $knd ); ?>">
												<input type="hidden" name="rule_scope" value="everywhere">
												<input type="hidden" name="rule_pattern" value="">
												<button type="submit" name="eosite_rt_add_rule" class="rt-btn-sm"><?php esc_html_e( 'Unload Everywhere', 'rockettrim' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<form method="post" action="">
			<?php wp_nonce_field( 'eosite_rt_save_nonce' ); ?>

			<div class="rt-tab-pane" data-pane="trims">
				<div class="rt-panel">
					<div class="rt-panel-head">
						<h2><?php esc_html_e( 'Global Core Bloat Killers', 'rockettrim' ); ?></h2>
					</div>
					<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
						<form method="post" action=""><?php wp_nonce_field( 'eosite_rt_preset_nonce' ); ?><button type="submit" name="eosite_rt_apply_preset" value="editorial" class="rt-btn-sm"><?php esc_html_e( 'Preset: Lean Editorial Blog', 'rockettrim' ); ?></button></form>
						<form method="post" action=""><?php wp_nonce_field( 'eosite_rt_preset_nonce' ); ?><button type="submit" name="eosite_rt_apply_preset" value="woo" class="rt-btn-sm"><?php esc_html_e( 'Preset: WooCommerce Checkout-Safe', 'rockettrim' ); ?></button></form>
					</div>
					<div class="rt-toggle-grid">
						<label class="rt-toggle-card"><input type="checkbox" name="disable_emojis" value="1" <?php checked( 1, (int) $cfg['disable_emojis'] ); ?>><div><strong><?php esc_html_e( 'Remove WP Emojis (-18 KB)', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Strips wp-emoji-release.min.js and inline emoji CSS.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="disable_embeds" value="1" <?php checked( 1, (int) $cfg['disable_embeds'] ); ?>><div><strong><?php esc_html_e( 'Disable wp-embed.min.js (-6 KB)', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Removes oEmbed frontend runtime when not embedding external WP cards.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="disable_dashicons" value="1" <?php checked( 1, (int) $cfg['disable_dashicons'] ); ?>><div><strong><?php esc_html_e( 'Strip Dashicons for Guests (-32 KB)', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Keeps Dashicons active for logged-in editors and admins.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="disable_jquery_mig" value="1" <?php checked( 1, (int) $cfg['disable_jquery_mig'] ); ?>><div><strong><?php esc_html_e( 'Remove jQuery Migrate (-14 KB)', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Removes legacy jQuery compatibility shim on modern themes.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="disable_wc_fragments" value="1" <?php checked( 1, (int) $cfg['disable_wc_fragments'] ); ?>><div><strong><?php esc_html_e( 'Woo Cart Fragments Only in Cart/Checkout (-9 KB + AJAX)', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Eliminates ?wc-ajax=get_refreshed_fragments TTFB hit on content pages.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="disable_shortlinks" value="1" <?php checked( 1, (int) $cfg['disable_shortlinks'] ); ?>><div><strong><?php esc_html_e( 'Strip Shortlinks, RSD & WLW Links', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Cleans unused head discovery metadata tags.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="disable_self_pings" value="1" <?php checked( 1, (int) $cfg['disable_self_pings'] ); ?>><div><strong><?php esc_html_e( 'Disable Self-Pingbacks', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Prevents internal post links from generating pingback comments.', 'rockettrim' ); ?></span></div></label>
						<label class="rt-toggle-card"><input type="checkbox" name="remove_ver_query" value="1" <?php checked( 1, (int) $cfg['remove_ver_query'] ); ?>><div><strong><?php esc_html_e( 'Strip ?ver= Static Query Strings', 'rockettrim' ); ?></strong><span><?php esc_html_e( 'Improves CDN proxy asset cacheability on JS/CSS URLs.', 'rockettrim' ); ?></span></div></label>
						<div class="rt-toggle-card"><div><strong><label for="heartbeat_interval"><?php esc_html_e( 'Heartbeat API Interval (Seconds)', 'rockettrim' ); ?></label></strong><input type="number" id="heartbeat_interval" name="heartbeat_interval" min="15" max="300" value="<?php echo esc_attr( (string) $cfg['heartbeat_interval'] ); ?>" class="small-text"> <span>(15–300s)</span></div></div>
					</div>
					<p><button type="submit" name="eosite_rt_save" class="rt-btn rt-btn-primary"><?php esc_html_e( 'Save Global Optimizations', 'rockettrim' ); ?></button></p>
				</div>
			</div>

			<div class="rt-tab-pane" data-pane="hints">
				<div class="rt-panel">
					<div class="rt-panel-head"><h2><?php esc_html_e( 'Font Preloads, Preconnect Origins & Script Defer', 'rockettrim' ); ?></h2></div>
					<div class="rt-form-stack">
						<label><strong><?php esc_html_e( 'Critical WOFF2 Font Preload URLs (one https:// URL per line)', 'rockettrim' ); ?></strong>
							<textarea name="preload_fonts" rows="3" class="large-text code" placeholder="https://example.com/wp-content/themes/mytheme/fonts/jakarta.woff2"><?php echo esc_textarea( (string) $cfg['preload_fonts'] ); ?></textarea>
						</label>
						<label><strong><?php esc_html_e( 'Preconnect Third-Party Origins (one https://origin per line)', 'rockettrim' ); ?></strong>
							<textarea name="preconnect_origins" rows="2" class="large-text code" placeholder="https://fonts.gstatic.com"><?php echo esc_textarea( (string) $cfg['preconnect_origins'] ); ?></textarea>
						</label>
						<label><strong><?php esc_html_e( 'Defer Frontend Script Handles (comma or newline separated)', 'rockettrim' ); ?></strong>
							<textarea name="defer_handles" rows="2" class="large-text code" placeholder="contact-form-7, swiper-js"><?php echo esc_textarea( (string) $cfg['defer_handles'] ); ?></textarea>
						</label>
						<label><strong><?php esc_html_e( 'Delay JS Handles Until First Interaction (INP Booster)', 'rockettrim' ); ?></strong>
							<textarea name="delay_handles" rows="2" class="large-text code" placeholder="crisp-chat, hubspot-tracking, tawk-widget"><?php echo esc_textarea( (string) $cfg['delay_handles'] ); ?></textarea>
						</label>
					</div>
					<p><button type="submit" name="eosite_rt_save" class="rt-btn rt-btn-primary"><?php esc_html_e( 'Save Resource Hints', 'rockettrim' ); ?></button></p>
				</div>
			</div>
		</form>

		<div class="rt-tab-pane" data-pane="rules">
			<div class="rt-panel">
				<div class="rt-panel-head"><h2><?php esc_html_e( 'Custom Surgical Dequeue Rules', 'rockettrim' ); ?></h2></div>
				<form method="post" action="" class="rt-rule-form">
					<?php wp_nonce_field( 'eosite_rt_rule_nonce' ); ?>
					<input type="text" name="rule_handle" class="regular-text" placeholder="contact-form-7" required>
					<select name="rule_kind">
						<option value="script">JS Script</option>
						<option value="style">CSS Style</option>
					</select>
					<select name="rule_scope">
						<option value="everywhere"><?php esc_html_e( 'Everywhere', 'rockettrim' ); ?></option>
						<option value="not_url_prefix"><?php esc_html_e( 'Everywhere EXCEPT URL starts with', 'rockettrim' ); ?></option>
						<option value="url_prefix"><?php esc_html_e( 'ONLY when URL starts with', 'rockettrim' ); ?></option>
						<option value="post_type"><?php esc_html_e( 'ONLY on Post Type', 'rockettrim' ); ?></option>
					</select>
					<input type="text" name="rule_pattern" class="regular-text" placeholder="/contact/ or product">
					<button type="submit" name="eosite_rt_add_rule" class="rt-btn rt-btn-primary"><?php esc_html_e( 'Add Unload Rule', 'rockettrim' ); ?></button>
				</form>

				<div class="rt-table-wrap">
					<table class="rt-table">
						<thead><tr><th><?php esc_html_e( 'Handle', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Type', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Condition', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Pattern', 'rockettrim' ); ?></th><th><?php esc_html_e( 'Remove', 'rockettrim' ); ?></th></tr></thead>
						<tbody>
							<?php if ( empty( $rules ) ) : ?>
								<tr><td colspan="5"><?php esc_html_e( 'No custom unload rules added yet.', 'rockettrim' ); ?></td></tr>
							<?php else : ?>
								<?php foreach ( $rules as $rule ) : ?>
									<tr>
										<td><code><?php echo esc_html( (string) ( $rule['handle'] ?? '' ) ); ?></code></td>
										<td><span class="rt-pill"><?php echo esc_html( strtoupper( (string) ( $rule['kind'] ?? 'script' ) ) ); ?></span></td>
										<td><?php echo esc_html( (string) ( $rule['scope'] ?? 'everywhere' ) ); ?></td>
										<td><code><?php echo esc_html( (string) ( $rule['pattern'] ?? '*' ) ); ?></code></td>
										<td>
											<form method="post" action="">
												<?php wp_nonce_field( 'eosite_rt_del_nonce' ); ?>
												<input type="hidden" name="rule_id" value="<?php echo esc_attr( (string) ( $rule['id'] ?? '' ) ); ?>">
												<button type="submit" name="eosite_rt_delete_rule" class="rt-btn-sm rt-btn-danger"><?php esc_html_e( 'Delete', 'rockettrim' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
	<?php
}
