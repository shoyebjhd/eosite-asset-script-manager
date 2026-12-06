<?php
/**
 * Plugin Name:       EOSITE RocketTrim - Script & Asset Manager
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Perfmatters & WP Rocket asset bloat alternative: frontend Script/Style Handle Inspector for admins, surgical dequeue rules per URL or post type, one-click bloat killers (emojis, oEmbed, dashicons, jQuery Migrate, WooCommerce cart fragments, Heartbeat throttle), and WOFF2 font preload manager.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Tested up to:      6.7
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb (EOSITE)
 * Author URI:        https://eosite.com/about/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eosite-asset-script-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_RT_VERSION', '1.0.0' );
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
		'disable_emojis'        => 1,
		'disable_embeds'        => 1,
		'disable_dashicons'     => 1,
		'disable_jquery_mig'    => 0,
		'disable_wc_fragments'  => 0,
		'heartbeat_interval'    => 60,
		'preload_fonts'         => '',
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
				esc_html__( 'Asset Manager', 'eosite-asset-script-manager' )
			)
		);
		return $links;
	}
);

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
		$handle    = sanitize_key( (string) ( $rule['handle'] ?? '' ) );
		$kind      = ( 'style' === ( $rule['kind'] ?? '' ) ) ? 'style' : 'script';
		$scope     = (string) ( $rule['scope'] ?? 'everywhere' );
		$pattern   = (string) ( $rule['pattern'] ?? '' );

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
 * Output critical self-hosted WOFF2 preload hints cleanly in wp_head.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() ) {
			return;
		}
		$cfg   = eosite_rt_get_settings();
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
 * Admin-only Inspector: record enqueued CSS/JS handles for the viewed URL when ?eosite_rt_scan=1 is requested.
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
			'scripts' => array(),
			'styles'  => array(),
		);
		if ( $wp_scripts instanceof WP_Scripts ) {
			foreach ( $wp_scripts->done as $handle ) {
				if ( isset( $wp_scripts->registered[ $handle ] ) ) {
					$captured['scripts'][] = array(
						'handle' => (string) $handle,
						'src'    => (string) $wp_scripts->registered[ $handle ]->src,
					);
				}
			}
		}
		if ( $wp_styles instanceof WP_Styles ) {
			foreach ( $wp_styles->done as $handle ) {
				if ( isset( $wp_styles->registered[ $handle ] ) ) {
					$captured['styles'][] = array(
						'handle' => (string) $handle,
						'src'    => (string) $wp_styles->registered[ $handle ]->src,
					);
				}
			}
		}
		update_option( EOSITE_RT_OPT_INSPECT, $captured, false );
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
				'title' => __( 'RocketTrim: Scan Assets', 'eosite-asset-script-manager' ),
				'href'  => add_query_arg( 'eosite_rt_scan', '1', $current_url ),
			)
		);
	},
	95
);

add_action(
	'admin_menu',
	static function () {
		add_options_page(
			__( 'EOSITE RocketTrim Asset Manager', 'eosite-asset-script-manager' ),
			__( 'EOSITE RocketTrim', 'eosite-asset-script-manager' ),
			'manage_options',
			'eosite-rockettrim',
			'eosite_rt_render_admin_page'
		);
	}
);

/**
 * Render Settings -> EOSITE RocketTrim screen.
 */
function eosite_rt_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_POST['eosite_rt_save'] ) && check_admin_referer( 'eosite_rt_save_nonce' ) ) {
		$next = array(
			'disable_emojis'       => isset( $_POST['disable_emojis'] ) ? 1 : 0,
			'disable_embeds'       => isset( $_POST['disable_embeds'] ) ? 1 : 0,
			'disable_dashicons'    => isset( $_POST['disable_dashicons'] ) ? 1 : 0,
			'disable_jquery_mig'   => isset( $_POST['disable_jquery_mig'] ) ? 1 : 0,
			'disable_wc_fragments' => isset( $_POST['disable_wc_fragments'] ) ? 1 : 0,
			'heartbeat_interval'   => isset( $_POST['heartbeat_interval'] ) ? max( 15, min( 300, absint( wp_unslash( $_POST['heartbeat_interval'] ) ) ) ) : 60,
			'preload_fonts'        => isset( $_POST['preload_fonts'] ) ? sanitize_textarea_field( wp_unslash( $_POST['preload_fonts'] ) ) : '',
		);
		update_option( EOSITE_RT_OPT_CFG, $next, false );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'RocketTrim global asset settings saved.', 'eosite-asset-script-manager' ) . '</p></div>';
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
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Unload rule added.', 'eosite-asset-script-manager' ) . '</p></div>';
		}
	}

	if ( isset( $_POST['eosite_rt_del_rule'] ) && check_admin_referer( 'eosite_rt_del_nonce' ) ) {
		$del_id = sanitize_key( wp_unslash( $_POST['eosite_rt_del_rule'] ) );
		$rules  = array_values(
			array_filter(
				eosite_rt_get_rules(),
				static function ( $r ) use ( $del_id ) {
					return ( $r['id'] ?? '' ) !== $del_id;
				}
			)
		);
		update_option( EOSITE_RT_OPT_RULES, $rules, false );
	}

	$cfg      = eosite_rt_get_settings();
	$rules    = eosite_rt_get_rules();
	$inspected = get_option( EOSITE_RT_OPT_INSPECT, array() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'EOSITE RocketTrim — Zero-Bloat Script & Asset Manager', 'eosite-asset-script-manager' ); ?></h1>
		<p>
			<?php esc_html_e( 'Eliminate render-blocking CSS/JS handles per URL/post type and cut Core Web Vitals bloat without heavy cache suites.', 'eosite-asset-script-manager' ); ?>
			<a href="https://eosite.com/tools/dom-bloat-inspector/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'DOM Bloat Inspector ->', 'eosite-asset-script-manager' ); ?></a> &middot;
			<a href="https://eosite.com/elementor-speed-optimization/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Elementor Speed Sprint', 'eosite-asset-script-manager' ); ?></a>
		</p>

		<div class="card" style="max-width:960px;padding:16px 20px;margin-bottom:20px;">
			<h2><?php esc_html_e( 'Global Bloat Killers & WOFF2 Font Preloads', 'eosite-asset-script-manager' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'eosite_rt_save_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Core Asset Trimming', 'eosite-asset-script-manager' ); ?></th>
						<td>
							<label><input type="checkbox" name="disable_emojis" value="1" <?php checked( 1, (int) $cfg['disable_emojis'] ); ?>> <?php esc_html_e( 'Remove WordPress Emoji JS & CSS', 'eosite-asset-script-manager' ); ?></label><br>
							<label><input type="checkbox" name="disable_embeds" value="1" <?php checked( 1, (int) $cfg['disable_embeds'] ); ?>> <?php esc_html_e( 'Disable Frontend wp-embed Script', 'eosite-asset-script-manager' ); ?></label><br>
							<label><input type="checkbox" name="disable_dashicons" value="1" <?php checked( 1, (int) $cfg['disable_dashicons'] ); ?>> <?php esc_html_e( 'Unload Dashicons CSS for Logged-Out Visitors', 'eosite-asset-script-manager' ); ?></label><br>
							<label><input type="checkbox" name="disable_jquery_mig" value="1" <?php checked( 1, (int) $cfg['disable_jquery_mig'] ); ?>> <?php esc_html_e( 'Remove jQuery Migrate on Frontend', 'eosite-asset-script-manager' ); ?></label><br>
							<label><input type="checkbox" name="disable_wc_fragments" value="1" <?php checked( 1, (int) $cfg['disable_wc_fragments'] ); ?>> <?php esc_html_e( 'Unload WooCommerce Cart Fragments Outside Cart & Checkout', 'eosite-asset-script-manager' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="heartbeat_interval"><?php esc_html_e( 'Heartbeat Interval (Seconds)', 'eosite-asset-script-manager' ); ?></label></th>
						<td><input type="number" id="heartbeat_interval" name="heartbeat_interval" min="15" max="300" value="<?php echo esc_attr( (string) $cfg['heartbeat_interval'] ); ?>" class="small-text"> s</td>
					</tr>
					<tr>
						<th scope="row"><label for="preload_fonts"><?php esc_html_e( 'WOFF2 Font Preload URLs (1 per line)', 'eosite-asset-script-manager' ); ?></label></th>
						<td><textarea id="preload_fonts" name="preload_fonts" rows="3" class="large-text code" placeholder="https://yoursite.com/wp-content/themes/your-theme/assets/fonts/font.woff2"><?php echo esc_textarea( (string) $cfg['preload_fonts'] ); ?></textarea></td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Asset Settings', 'eosite-asset-script-manager' ), 'primary', 'eosite_rt_save' ); ?>
			</form>
		</div>

		<div class="card" style="max-width:960px;padding:16px 20px;margin-bottom:20px;">
			<h2><?php esc_html_e( 'Add Surgical Dequeue Rule', 'eosite-asset-script-manager' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'eosite_rt_rule_nonce' ); ?>
				<p style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
					<input type="text" name="rule_handle" placeholder="Handle (e.g. contact-form-7)" required>
					<select name="rule_kind"><option value="script">Script (JS)</option><option value="style">Style (CSS)</option></select>
					<select name="rule_scope">
						<option value="everywhere">Everywhere (Frontend)</option>
						<option value="not_url_prefix">Unload EXCEPT URL Prefix</option>
						<option value="url_prefix">Unload ON URL Prefix</option>
						<option value="post_type">Unload ON Post Type</option>
					</select>
					<input type="text" name="rule_pattern" placeholder="Prefix (e.g. /contact/) or post_type">
					<button type="submit" name="eosite_rt_add_rule" class="button button-secondary"><?php esc_html_e( 'Add Unload Rule', 'eosite-asset-script-manager' ); ?></button>
				</p>
			</form>
			<table class="widefat striped" style="margin-top:12px;">
				<thead><tr><th>Handle</th><th>Type</th><th>Scope</th><th>Pattern</th><th>Remove</th></tr></thead>
				<tbody>
					<?php if ( empty( $rules ) ) : ?>
						<tr><td colspan="5"><?php esc_html_e( 'No custom handle dequeue rules active yet.', 'eosite-asset-script-manager' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rules as $r ) : ?>
							<tr>
								<td><code><?php echo esc_html( (string) $r['handle'] ); ?></code></td>
								<td><?php echo esc_html( (string) $r['kind'] ); ?></td>
								<td><?php echo esc_html( (string) $r['scope'] ); ?></td>
								<td><code><?php echo esc_html( (string) $r['pattern'] ); ?></code></td>
								<td>
									<form method="post" action="">
										<?php wp_nonce_field( 'eosite_rt_del_nonce' ); ?>
										<button type="submit" name="eosite_rt_del_rule" value="<?php echo esc_attr( (string) $r['id'] ); ?>" class="button button-small"><?php esc_html_e( 'Delete', 'eosite-asset-script-manager' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<div class="card" style="max-width:960px;padding:16px 20px;">
			<h2><?php esc_html_e( 'Last Inspected Frontend Page Handles', 'eosite-asset-script-manager' ); ?></h2>
			<p><?php esc_html_e( 'Visit any public page while logged in as admin and click "RocketTrim: Scan Assets" in the top bar (or append ?eosite_rt_scan=1) to capture its exact JS & CSS handles here.', 'eosite-asset-script-manager' ); ?></p>
			<?php if ( ! empty( $inspected['url'] ) ) : ?>
				<p><strong>URL:</strong> <code><?php echo esc_html( (string) $inspected['url'] ); ?></code></p>
				<p><strong>Scripts (<?php echo esc_html( (string) count( $inspected['scripts'] ?? array() ) ); ?>):</strong>
					<?php foreach ( (array) ( $inspected['scripts'] ?? array() ) as $s ) : ?>
						<code style="margin-right:6px;"><?php echo esc_html( (string) $s['handle'] ); ?></code>
					<?php endforeach; ?>
				</p>
				<p><strong>Styles (<?php echo esc_html( (string) count( $inspected['styles'] ?? array() ) ); ?>):</strong>
					<?php foreach ( (array) ( $inspected['styles'] ?? array() ) as $s ) : ?>
						<code style="margin-right:6px;"><?php echo esc_html( (string) $s['handle'] ); ?></code>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
