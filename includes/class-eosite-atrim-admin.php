<?php
/**
 * Admin Studio UI for EOSITE AssetTrim.
 *
 * @package Eosite_AssetTrim_Scripts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Atrim_Admin
 */
class Eosite_Atrim_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . EOSITE_ATRIM_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add submenu under Tools.
	 */
	public static function register_menu() {
		add_management_page(
			__( 'EOSITE AssetTrim', 'eosite-assettrim-scripts' ),
			__( 'AssetTrim', 'eosite-assettrim-scripts' ),
			'manage_options',
			'eosite-assettrim-scripts',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Add Studio shortcut on Plugins list table.
	 *
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'tools.php?page=eosite-assettrim-scripts' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Open Studio', 'eosite-assettrim-scripts' ) . '</a>' );
		return $links;
	}

	/**
	 * Enqueue Studio stylesheet & controller JS strictly on this page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'tools_page_eosite-assettrim-scripts' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'eosite-atrim-admin', EOSITE_ATRIM_URL . 'assets/admin.css', array(), EOSITE_ATRIM_VERSION );
		wp_enqueue_script( 'eosite-atrim-admin', EOSITE_ATRIM_URL . 'assets/admin.js', array(), EOSITE_ATRIM_VERSION, true );

		$cfg = Eosite_Atrim_Engine::get_settings();
		wp_localize_script(
			'eosite-atrim-admin',
			'eositeAtrimData',
			array(
				'restUrl'  => esc_url_raw( rest_url( 'eosite-atrim/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'settings' => $cfg,
				'critical' => Eosite_Atrim_Engine::get_critical_handles(),
				'i18n'     => array(
					'saved'          => __( 'AssetTrim settings saved.', 'eosite-assettrim-scripts' ),
					'presetApplied'  => __( 'Optimization preset applied.', 'eosite-assettrim-scripts' ),
					'resetDone'      => __( 'Defaults restored.', 'eosite-assettrim-scripts' ),
					'criticalWarn'   => __( 'Caution: This is a core or checkout-critical handle. Dequeuing or delaying it may break interactive pages. Confirm adding rule?', 'eosite-assettrim-scripts' ),
					'needHandle'     => __( 'Enter a valid script or style handle first.', 'eosite-assettrim-scripts' ),
					'addedRule'      => __( 'Rule added. Click Save Settings to apply.', 'eosite-assettrim-scripts' ),
					'addedDelay'     => __( 'Handle queued for interaction delay.', 'eosite-assettrim-scripts' ),
					'error'          => __( 'Request failed. Please retry.', 'eosite-assettrim-scripts' ),
					'remove'         => __( 'Remove', 'eosite-assettrim-scripts' ),
					'criticalBadge'  => __( 'Critical Handle', 'eosite-assettrim-scripts' ),
					'enabled'        => __( 'Active', 'eosite-assettrim-scripts' ),
					'paused'         => __( 'Paused', 'eosite-assettrim-scripts' ),
				),
			)
		);
	}

	/**
	 * Render Studio v2 dashboard.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$cfg       = Eosite_Atrim_Engine::get_settings();
		$summary   = Eosite_Atrim_Engine::get_summary( $cfg );
		$presets   = Eosite_Atrim_Engine::get_presets();
		$critical  = Eosite_Atrim_Engine::get_critical_handles();
		$last_scan = is_array( $summary['last_scan'] ) ? $summary['last_scan'] : null;
		$scan_url  = add_query_arg( 'eosite_atrim_scan', '1', home_url( '/' ) );
		$pt_objs   = function_exists( 'get_post_types' ) ? get_post_types( array( 'public' => true ), 'objects' ) : array();
		unset( $pt_objs['attachment'] );
		$blueprint_json = wp_json_encode( Eosite_Atrim_Rest::build_blueprint(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		$bloat_items = array(
			'disable_emojis'         => array( __( 'Disable WP Emojis', 'eosite-assettrim-scripts' ), __( 'Removes wp-emoji-release.min.js and inline emoji styles.', 'eosite-assettrim-scripts' ) ),
			'disable_embeds'         => array( __( 'Disable oEmbed Script', 'eosite-assettrim-scripts' ), __( 'Removes wp-embed.js and oEmbed discovery head links.', 'eosite-assettrim-scripts' ) ),
			'clean_head_meta'        => array( __( 'Strip Legacy Head Meta', 'eosite-assettrim-scripts' ), __( 'Removes RSD, WLW Manifest, Shortlink, REST link, and WP generator.', 'eosite-assettrim-scripts' ) ),
			'disable_rss_links'      => array( __( 'Remove RSS Feed Head Links', 'eosite-assettrim-scripts' ), __( 'Removes automatic RSS & comment feed link tags from <head>.', 'eosite-assettrim-scripts' ) ),
			'disable_dashicons'      => array( __( 'Disable Guest Dashicons', 'eosite-assettrim-scripts' ), __( 'Stops loading ~35 KB dashicons.min.css for logged-out visitors.', 'eosite-assettrim-scripts' ) ),
			'disable_xmlrpc'         => array( __( 'Disable XML-RPC & Pingback Header', 'eosite-assettrim-scripts' ), __( 'Blocks XML-RPC endpoint and removes X-Pingback HTTP header.', 'eosite-assettrim-scripts' ) ),
			'disable_jquery_migrate' => array( __( 'Remove jQuery Migrate (Guests)', 'eosite-assettrim-scripts' ), __( 'Drops legacy jquery-migrate wrapper for logged-out frontend traffic.', 'eosite-assettrim-scripts' ) ),
			'disable_self_pingbacks' => array( __( 'Disable Self-Pingbacks', 'eosite-assettrim-scripts' ), __( 'Prevents WordPress from pinging your own internal links.', 'eosite-assettrim-scripts' ) ),
			'strip_query_strings'    => array( __( 'Strip ?ver= Query Strings', 'eosite-assettrim-scripts' ), __( 'Optional cache-key cleanup for static CSS/JS on public pages.', 'eosite-assettrim-scripts' ) ),
			'disable_wc_fragments'   => array( __( 'Trim WooCommerce Cart Fragments', 'eosite-assettrim-scripts' ), __( 'Dequeues wc-cart-fragments AJAX polling outside cart, checkout & shop.', 'eosite-assettrim-scripts' ) ),
		);

		$circumference = 176;
		$dash_offset   = (int) round( $circumference * ( 1 - ( $summary['score'] / 100 ) ) );
		$ring_tone     = $summary['score'] >= 70 ? '' : ( $summary['score'] >= 40 ? 'eosite-atrim-tone-warn' : 'eosite-atrim-tone-crit' );
		?>
		<div class="wrap eosite-atrim-studio">
			<div class="eosite-atrim-hero">
				<div>
					<div class="eosite-atrim-kicker">
						<span class="eosite-atrim-dot"></span>
						<span><?php esc_html_e( 'EOSITE PERFORMANCE STUDIO', 'eosite-assettrim-scripts' ); ?></span>
						<span class="eosite-atrim-ver">v<?php echo esc_html( EOSITE_ATRIM_VERSION ); ?></span>
					</div>
					<h1><?php esc_html_e( 'EOSITE AssetTrim – Script Manager & Bloat Cleaner', 'eosite-assettrim-scripts' ); ?></h1>
					<p><?php esc_html_e( 'Eliminate render-blocking assets with conditional dequeue rules, critical-handle guardrails, interaction-driven JS delay, LCP preloads, and live asset profiling.', 'eosite-assettrim-scripts' ); ?></p>
				</div>
				<div class="eosite-atrim-hero-actions">
					<a class="eosite-atrim-btn eosite-atrim-btn-ghost" href="<?php echo esc_url( $scan_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Launch Live Waterfall Scan', 'eosite-assettrim-scripts' ); ?></a>
					<button type="button" class="eosite-atrim-btn eosite-atrim-btn-primary" id="eosite-atrim-save-top"><?php esc_html_e( 'Save All Settings', 'eosite-assettrim-scripts' ); ?></button>
				</div>
			</div>

			<div class="eosite-atrim-checklist">
				<div class="eosite-atrim-step <?php echo $summary['enabled_bloat'] >= 4 ? 'is-done' : ''; ?>">
					<span class="eosite-atrim-step-num">1</span>
					<div>
						<strong><?php esc_html_e( 'Trim Core WordPress Bloat', 'eosite-assettrim-scripts' ); ?></strong>
						<span><?php esc_html_e( 'Pick a safe starter preset or toggle individual head/script trims.', 'eosite-assettrim-scripts' ); ?></span>
					</div>
				</div>
				<div class="eosite-atrim-step <?php echo ! empty( $last_scan ) ? 'is-done' : ''; ?>">
					<span class="eosite-atrim-step-num">2</span>
					<div>
						<strong><?php esc_html_e( 'Profile Live Asset Waterfall', 'eosite-assettrim-scripts' ); ?></strong>
						<span><?php esc_html_e( 'Scan the homepage to inspect exact handles & KB weight.', 'eosite-assettrim-scripts' ); ?></span>
					</div>
				</div>
				<div class="eosite-atrim-step <?php echo ( $summary['active_rules'] > 0 || $summary['hints_count'] > 0 ) ? 'is-done' : ''; ?>">
					<span class="eosite-atrim-step-num">3</span>
					<div>
						<strong><?php esc_html_e( 'Apply Rules & LCP Preloads', 'eosite-assettrim-scripts' ); ?></strong>
						<span><?php esc_html_e( 'Conditionally dequeue unused assets and preload LCP hero media.', 'eosite-assettrim-scripts' ); ?></span>
					</div>
				</div>
			</div>

			<div class="eosite-atrim-kpi-grid">
				<div class="eosite-atrim-card eosite-atrim-gauge-card <?php echo esc_attr( $ring_tone ); ?>">
					<svg class="eosite-atrim-ring" viewBox="0 0 68 68" aria-hidden="true">
						<circle class="eosite-atrim-ring-bg" cx="34" cy="34" r="28"></circle>
						<circle class="eosite-atrim-ring-fg" cx="34" cy="34" r="28" stroke-dasharray="<?php echo esc_attr( (string) $circumference ); ?>" stroke-dashoffset="<?php echo esc_attr( (string) $dash_offset ); ?>"></circle>
					</svg>
					<div>
						<div class="eosite-atrim-kpi-lbl"><?php esc_html_e( 'Trim Readiness', 'eosite-assettrim-scripts' ); ?></div>
						<div class="eosite-atrim-kpi-val" id="eosite-atrim-kpi-score"><?php echo absint( $summary['score'] ); ?><span>/100</span></div>
						<div class="eosite-atrim-kpi-sub"><?php esc_html_e( 'Zero external APIs · 100% local', 'eosite-assettrim-scripts' ); ?></div>
					</div>
				</div>
				<div class="eosite-atrim-card">
					<div class="eosite-atrim-kpi-lbl"><?php esc_html_e( 'Bloat Toggles Active', 'eosite-assettrim-scripts' ); ?></div>
					<div class="eosite-atrim-kpi-val" id="eosite-atrim-kpi-bloat"><?php echo absint( $summary['enabled_bloat'] ); ?><span>/<?php echo absint( $summary['total_bloat'] ); ?></span></div>
					<div class="eosite-atrim-kpi-sub"><?php esc_html_e( 'Core & WooCommerce overhead', 'eosite-assettrim-scripts' ); ?></div>
				</div>
				<div class="eosite-atrim-card">
					<div class="eosite-atrim-kpi-lbl"><?php esc_html_e( 'Conditional Dequeue Rules', 'eosite-assettrim-scripts' ); ?></div>
					<div class="eosite-atrim-kpi-val" id="eosite-atrim-kpi-rules"><?php echo absint( $summary['active_rules'] ); ?></div>
					<div class="eosite-atrim-kpi-sub"><?php esc_html_e( 'Protected by dependency alerts', 'eosite-assettrim-scripts' ); ?></div>
				</div>
				<div class="eosite-atrim-card">
					<div class="eosite-atrim-kpi-lbl"><?php esc_html_e( 'Delayed JS & Hints', 'eosite-assettrim-scripts' ); ?></div>
					<div class="eosite-atrim-kpi-val" id="eosite-atrim-kpi-hints"><?php echo absint( $summary['delay_count'] ); ?> <span>/ <?php echo absint( $summary['hints_count'] ); ?></span></div>
					<div class="eosite-atrim-kpi-sub"><?php esc_html_e( 'Delayed patterns / preload hints', 'eosite-assettrim-scripts' ); ?></div>
				</div>
			</div>

			<div class="eosite-atrim-tabs" role="tablist">
				<button type="button" class="eosite-atrim-tab is-active" data-tab="bloat" role="tab" aria-selected="true"><?php esc_html_e( 'Bloat Cleaner & Presets', 'eosite-assettrim-scripts' ); ?></button>
				<button type="button" class="eosite-atrim-tab" data-tab="rules" role="tab" aria-selected="false"><?php esc_html_e( 'Script & Style Manager', 'eosite-assettrim-scripts' ); ?></button>
				<button type="button" class="eosite-atrim-tab" data-tab="delay" role="tab" aria-selected="false"><?php esc_html_e( 'JS Delay & LCP Hints', 'eosite-assettrim-scripts' ); ?></button>
				<button type="button" class="eosite-atrim-tab" data-tab="waterfall" role="tab" aria-selected="false"><?php esc_html_e( 'Live Waterfall Scan', 'eosite-assettrim-scripts' ); ?></button>
				<button type="button" class="eosite-atrim-tab" data-tab="blueprint" role="tab" aria-selected="false"><?php esc_html_e( 'Blueprint Export / Import', 'eosite-assettrim-scripts' ); ?></button>
			</div>

			<section class="eosite-atrim-tab-pane is-active" data-pane="bloat">
				<div class="eosite-atrim-panel" style="margin-bottom:14px;">
					<div class="eosite-atrim-panel-head">
						<h2><?php esc_html_e( '1-Click Safe Starter Presets', 'eosite-assettrim-scripts' ); ?></h2>
						<button type="button" class="eosite-atrim-btn-sm eosite-atrim-btn-warn" id="eosite-atrim-reset-btn"><?php esc_html_e( 'Reset Defaults', 'eosite-assettrim-scripts' ); ?></button>
					</div>
					<div class="eosite-atrim-preset-grid">
						<?php foreach ( $presets as $p_key => $preset ) : ?>
							<div class="eosite-atrim-preset-card <?php echo $cfg['active_preset'] === $p_key ? 'is-selected' : ''; ?>">
								<strong><?php echo esc_html( $preset['label'] ); ?></strong>
								<p><?php echo esc_html( $preset['description'] ); ?></p>
								<button type="button" class="eosite-atrim-btn-sm eosite-atrim-apply-preset" data-preset="<?php echo esc_attr( $p_key ); ?>"><?php esc_html_e( 'Apply Preset', 'eosite-assettrim-scripts' ); ?></button>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="eosite-atrim-two-col">
					<div class="eosite-atrim-panel">
						<div class="eosite-atrim-panel-head">
							<h2><?php esc_html_e( 'Core Bloat Removal', 'eosite-assettrim-scripts' ); ?></h2>
						</div>
						<div class="eosite-atrim-toggle-list">
							<?php foreach ( $bloat_items as $key => $meta ) : ?>
								<label class="eosite-atrim-toggle-row">
									<input type="checkbox" data-setting="<?php echo esc_attr( $key ); ?>" <?php checked( ! empty( $cfg[ $key ] ) ); ?>>
									<span>
										<strong><?php echo esc_html( $meta[0] ); ?></strong>
										<small><?php echo esc_html( $meta[1] ); ?></small>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="eosite-atrim-panel">
						<div class="eosite-atrim-panel-head">
							<h2><?php esc_html_e( 'WordPress Heartbeat API Controller', 'eosite-assettrim-scripts' ); ?></h2>
						</div>
						<p class="eosite-atrim-muted"><?php esc_html_e( 'Reduce admin-ajax.php CPU spikes without breaking post autosave locks.', 'eosite-assettrim-scripts' ); ?></p>
						<div class="eosite-atrim-form">
							<label>
								<span><?php esc_html_e( 'Frontend Heartbeat', 'eosite-assettrim-scripts' ); ?></span>
								<select data-setting="heartbeat_frontend">
									<option value="disable" <?php selected( $cfg['heartbeat_frontend'], 'disable' ); ?>><?php esc_html_e( 'Disable (Recommended)', 'eosite-assettrim-scripts' ); ?></option>
									<option value="60" <?php selected( $cfg['heartbeat_frontend'], '60' ); ?>><?php esc_html_e( 'Throttle to 60 seconds', 'eosite-assettrim-scripts' ); ?></option>
									<option value="default" <?php selected( $cfg['heartbeat_frontend'], 'default' ); ?>><?php esc_html_e( 'WordPress Default', 'eosite-assettrim-scripts' ); ?></option>
								</select>
							</label>
							<label>
								<span><?php esc_html_e( 'WP-Admin Dashboard Heartbeat', 'eosite-assettrim-scripts' ); ?></span>
								<select data-setting="heartbeat_dashboard">
									<option value="60" <?php selected( $cfg['heartbeat_dashboard'], '60' ); ?>><?php esc_html_e( 'Throttle to 60 seconds (Recommended)', 'eosite-assettrim-scripts' ); ?></option>
									<option value="disable" <?php selected( $cfg['heartbeat_dashboard'], 'disable' ); ?>><?php esc_html_e( 'Disable outside Post Editor', 'eosite-assettrim-scripts' ); ?></option>
									<option value="default" <?php selected( $cfg['heartbeat_dashboard'], 'default' ); ?>><?php esc_html_e( 'WordPress Default', 'eosite-assettrim-scripts' ); ?></option>
								</select>
							</label>
							<label>
								<span><?php esc_html_e( 'Post & Block Editor Heartbeat', 'eosite-assettrim-scripts' ); ?></span>
								<select data-setting="heartbeat_editor">
									<option value="60" <?php selected( $cfg['heartbeat_editor'], '60' ); ?>><?php esc_html_e( '60 seconds (Balanced)', 'eosite-assettrim-scripts' ); ?></option>
									<option value="30" <?php selected( $cfg['heartbeat_editor'], '30' ); ?>><?php esc_html_e( '30 seconds', 'eosite-assettrim-scripts' ); ?></option>
									<option value="120" <?php selected( $cfg['heartbeat_editor'], '120' ); ?>><?php esc_html_e( '120 seconds', 'eosite-assettrim-scripts' ); ?></option>
									<option value="default" <?php selected( $cfg['heartbeat_editor'], 'default' ); ?>><?php esc_html_e( 'WordPress Default (15s)', 'eosite-assettrim-scripts' ); ?></option>
								</select>
							</label>
						</div>
					</div>
				</div>
			</section>

			<section class="eosite-atrim-tab-pane" data-pane="rules">
				<div class="eosite-atrim-panel">
					<div class="eosite-atrim-panel-head">
						<h2><?php esc_html_e( 'Conditional Script & Style Dequeue Rules', 'eosite-assettrim-scripts' ); ?></h2>
					</div>
					<p class="eosite-atrim-muted"><?php esc_html_e( 'Dequeue unused plugin scripts or stylesheets on specific page scopes. Core & checkout-critical handles display a dependency safety warning.', 'eosite-assettrim-scripts' ); ?></p>

					<div class="eosite-atrim-rule-builder">
						<input type="text" id="eosite-atrim-rule-handle" placeholder="<?php esc_attr_e( 'Handle (e.g. contact-form-7)', 'eosite-assettrim-scripts' ); ?>">
						<select id="eosite-atrim-rule-type">
							<option value="script"><?php esc_html_e( 'Script (JS)', 'eosite-assettrim-scripts' ); ?></option>
							<option value="style"><?php esc_html_e( 'Style (CSS)', 'eosite-assettrim-scripts' ); ?></option>
						</select>
						<select id="eosite-atrim-rule-scope">
							<option value="everywhere"><?php esc_html_e( 'Everywhere (Frontend)', 'eosite-assettrim-scripts' ); ?></option>
							<option value="front_page"><?php esc_html_e( 'Front Page Only', 'eosite-assettrim-scripts' ); ?></option>
							<option value="posts"><?php esc_html_e( 'Single Posts Only', 'eosite-assettrim-scripts' ); ?></option>
							<option value="pages"><?php esc_html_e( 'Static Pages Only', 'eosite-assettrim-scripts' ); ?></option>
							<option value="non_woo"><?php esc_html_e( 'Outside WooCommerce Pages', 'eosite-assettrim-scripts' ); ?></option>
							<option value="url_contains"><?php esc_html_e( 'URL Contains Substring', 'eosite-assettrim-scripts' ); ?></option>
							<option value="post_type"><?php esc_html_e( 'Only on Post Type(s)', 'eosite-assettrim-scripts' ); ?></option>
							<option value="except_post_type"><?php esc_html_e( 'Everywhere Except Post Type(s) / Slug', 'eosite-assettrim-scripts' ); ?></option>
						</select>
						<input type="text" id="eosite-atrim-rule-post-type" placeholder="<?php esc_attr_e( 'Post types (e.g. product,page)', 'eosite-assettrim-scripts' ); ?>">
						<input type="text" id="eosite-atrim-rule-match" placeholder="<?php esc_attr_e( 'URL/slug match (optional)', 'eosite-assettrim-scripts' ); ?>">
						<button type="button" class="eosite-atrim-btn eosite-atrim-btn-primary" id="eosite-atrim-add-rule"><?php esc_html_e( 'Add Rule', 'eosite-assettrim-scripts' ); ?></button>
					</div>

					<div class="eosite-atrim-pt-matrix">
						<span class="eosite-atrim-muted"><?php esc_html_e( 'Quick Post-Type Matrix (click to toggle in Post Type field):', 'eosite-assettrim-scripts' ); ?></span>
						<div class="eosite-atrim-pt-pills">
							<?php foreach ( $pt_objs as $pt_slug => $pt_obj ) : ?>
								<button type="button" class="eosite-atrim-btn-sm eosite-atrim-pt-pill" data-pt="<?php echo esc_attr( $pt_slug ); ?>">
									<?php echo esc_html( $pt_obj->labels->singular_name . ' (' . $pt_slug . ')' ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="eosite-atrim-table-wrap">
						<table class="eosite-atrim-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Handle', 'eosite-assettrim-scripts' ); ?></th>
									<th><?php esc_html_e( 'Type', 'eosite-assettrim-scripts' ); ?></th>
									<th><?php esc_html_e( 'Scope & Post Types', 'eosite-assettrim-scripts' ); ?></th>
									<th><?php esc_html_e( 'Status', 'eosite-assettrim-scripts' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'eosite-assettrim-scripts' ); ?></th>
								</tr>
							</thead>
							<tbody id="eosite-atrim-rules-body"></tbody>
						</table>
					</div>
				</div>
			</section>

			<section class="eosite-atrim-tab-pane" data-pane="delay">
				<div class="eosite-atrim-two-col">
					<div class="eosite-atrim-panel">
						<div class="eosite-atrim-panel-head">
							<h2><?php esc_html_e( 'Interaction-Driven JS Delay Engine', 'eosite-assettrim-scripts' ); ?></h2>
						</div>
						<p class="eosite-atrim-muted"><?php esc_html_e( 'Delays matched non-critical scripts until the first scroll, tap, click, or keypress (or failsafe timeout) for logged-out visitors.', 'eosite-assettrim-scripts' ); ?></p>
						<div class="eosite-atrim-form">
							<label class="eosite-atrim-inline-check">
								<input type="checkbox" data-setting="delay_enabled" <?php checked( ! empty( $cfg['delay_enabled'] ) ); ?>>
								<span><?php esc_html_e( 'Enable JS Delay Loader on Public Frontend', 'eosite-assettrim-scripts' ); ?></span>
							</label>
							<label>
								<span><?php esc_html_e( 'Failsafe Auto-Load Timeout (seconds, 2–15)', 'eosite-assettrim-scripts' ); ?></span>
								<input type="number" min="2" max="15" data-setting="delay_timeout_sec" value="<?php echo absint( $cfg['delay_timeout_sec'] ); ?>">
							</label>
							<label>
								<span><?php esc_html_e( 'Delayed Script Handles or URL Substrings (one per line)', 'eosite-assettrim-scripts' ); ?></span>
								<textarea rows="6" data-setting="delay_handles" placeholder="intercom&#10;crisp&#10;chat-widget"><?php echo esc_textarea( implode( "\n", (array) $cfg['delay_handles'] ) ); ?></textarea>
							</label>
						</div>
					</div>

					<div class="eosite-atrim-panel">
						<div class="eosite-atrim-panel-head">
							<h2><?php esc_html_e( 'Core Web Vitals: LCP & Resource Hints', 'eosite-assettrim-scripts' ); ?></h2>
						</div>
						<div class="eosite-atrim-form">
							<label>
								<span><?php esc_html_e( 'LCP Hero Image Preload URL (fetchpriority="high")', 'eosite-assettrim-scripts' ); ?></span>
								<input type="url" data-setting="lcp_preload_url" value="<?php echo esc_attr( (string) $cfg['lcp_preload_url'] ); ?>" placeholder="https://example.com/wp-content/uploads/hero.avif">
							</label>
							<label>
								<span><?php esc_html_e( 'LCP Preload Scope', 'eosite-assettrim-scripts' ); ?></span>
								<select data-setting="lcp_preload_scope">
									<option value="front_page" <?php selected( $cfg['lcp_preload_scope'], 'front_page' ); ?>><?php esc_html_e( 'Front Page Only', 'eosite-assettrim-scripts' ); ?></option>
									<option value="everywhere" <?php selected( $cfg['lcp_preload_scope'], 'everywhere' ); ?>><?php esc_html_e( 'All Frontend Pages', 'eosite-assettrim-scripts' ); ?></option>
								</select>
							</label>
							<label>
								<span><?php esc_html_e( 'Critical Font Preloads (.woff2 / .woff, one URL per line)', 'eosite-assettrim-scripts' ); ?></span>
								<textarea rows="4" data-setting="preload_fonts" placeholder="https://example.com/wp-content/themes/theme/fonts/inter.woff2"><?php echo esc_textarea( implode( "\n", (array) $cfg['preload_fonts'] ) ); ?></textarea>
							</label>
							<label>
								<span><?php esc_html_e( 'Preconnect & DNS-Prefetch Origins (one origin per line)', 'eosite-assettrim-scripts' ); ?></span>
								<textarea rows="4" data-setting="preconnect_origins" placeholder="https://fonts.gstatic.com"><?php echo esc_textarea( implode( "\n", (array) $cfg['preconnect_origins'] ) ); ?></textarea>
							</label>
						</div>
					</div>
				</div>
			</section>

			<section class="eosite-atrim-tab-pane" data-pane="waterfall">
				<div class="eosite-atrim-panel">
					<div class="eosite-atrim-panel-head">
						<h2><?php esc_html_e( 'Captured Frontend Asset Waterfall', 'eosite-assettrim-scripts' ); ?></h2>
						<a class="eosite-atrim-btn-sm" href="<?php echo esc_url( $scan_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Rescan Homepage', 'eosite-assettrim-scripts' ); ?></a>
					</div>
					<?php if ( empty( $last_scan ) || empty( $last_scan['assets'] ) ) : ?>
						<p class="eosite-atrim-muted"><?php esc_html_e( 'No waterfall scan captured yet. Click "Launch Live Waterfall Scan" above (or "AssetTrim Scan" in your frontend WP Admin Bar) to record every loaded script, style, and local file size.', 'eosite-assettrim-scripts' ); ?></p>
					<?php else : ?>
						<p class="eosite-atrim-muted">
							<?php
							printf(
								/* translators: 1: scanned URL, 2: asset count, 3: KB total, 4: UTC timestamp */
								esc_html__( 'Last scan on %1$s: %2$d assets totaling %3$s KB (recorded %4$s UTC).', 'eosite-assettrim-scripts' ),
								esc_html( (string) $last_scan['url'] ),
								absint( $last_scan['count'] ),
								esc_html( number_format_i18n( (float) $last_scan['total_kb'], 1 ) ),
								esc_html( (string) $last_scan['scanned_at'] )
							);
							?>
						</p>
						<div class="eosite-atrim-table-wrap">
							<table class="eosite-atrim-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Handle', 'eosite-assettrim-scripts' ); ?></th>
										<th><?php esc_html_e( 'Type', 'eosite-assettrim-scripts' ); ?></th>
										<th><?php esc_html_e( 'Size', 'eosite-assettrim-scripts' ); ?></th>
										<th><?php esc_html_e( 'Quick Action', 'eosite-assettrim-scripts' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( array_slice( (array) $last_scan['assets'], 0, 40 ) as $asset ) : ?>
										<tr>
											<td>
												<code><?php echo esc_html( (string) $asset['handle'] ); ?></code>
												<?php if ( isset( $critical[ $asset['handle'] ] ) ) : ?>
													<span class="eosite-atrim-pill is-crit"><?php esc_html_e( 'Critical', 'eosite-assettrim-scripts' ); ?></span>
												<?php endif; ?>
											</td>
											<td><span class="eosite-atrim-pill"><?php echo esc_html( strtoupper( (string) $asset['type'] ) ); ?></span></td>
											<td><?php echo null !== $asset['kb'] ? esc_html( $asset['kb'] . ' KB' ) : esc_html__( 'External', 'eosite-assettrim-scripts' ); ?></td>
											<td class="eosite-atrim-row-actions">
												<button type="button" class="eosite-atrim-btn-sm eosite-atrim-quick-dequeue" data-handle="<?php echo esc_attr( (string) $asset['handle'] ); ?>" data-type="<?php echo esc_attr( (string) $asset['type'] ); ?>"><?php esc_html_e( 'Dequeue', 'eosite-assettrim-scripts' ); ?></button>
												<?php if ( 'script' === $asset['type'] ) : ?>
													<button type="button" class="eosite-atrim-btn-sm eosite-atrim-quick-delay" data-handle="<?php echo esc_attr( (string) $asset['handle'] ); ?>"><?php esc_html_e( 'Delay JS', 'eosite-assettrim-scripts' ); ?></button>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<section class="eosite-atrim-tab-pane" data-pane="blueprint">
				<div class="eosite-atrim-two-col">
					<div class="eosite-atrim-panel">
						<div class="eosite-atrim-panel-head">
							<h2><?php esc_html_e( 'Export Settings & Handle Rules Blueprint', 'eosite-assettrim-scripts' ); ?></h2>
							<div class="eosite-atrim-row-actions">
								<button type="button" class="eosite-atrim-btn-sm" id="eosite-atrim-export-btn"><?php esc_html_e( 'Download .json', 'eosite-assettrim-scripts' ); ?></button>
								<button type="button" class="eosite-atrim-btn-sm" id="eosite-atrim-copy-blueprint-btn"><?php esc_html_e( 'Copy JSON', 'eosite-assettrim-scripts' ); ?></button>
							</div>
						</div>
						<pre class="eosite-atrim-code-pre" id="eosite-atrim-blueprint-pre"><?php echo esc_html( (string) $blueprint_json ); ?></pre>
					</div>
					<div class="eosite-atrim-panel">
						<div class="eosite-atrim-panel-head">
							<h2><?php esc_html_e( 'Import Blueprint JSON', 'eosite-assettrim-scripts' ); ?></h2>
						</div>
						<div class="eosite-atrim-form">
							<label>
								<span><?php esc_html_e( 'Upload .json Blueprint File (Optional)', 'eosite-assettrim-scripts' ); ?></span>
								<input type="file" id="eosite-atrim-import-file" accept=".json,application/json">
							</label>
							<label class="eosite-atrim-inline-check">
								<input type="checkbox" id="eosite-atrim-import-merge" value="1">
								<span><?php esc_html_e( 'Merge imported handle rules with existing rules (instead of replacing)', 'eosite-assettrim-scripts' ); ?></span>
							</label>
							<label>
								<span><?php esc_html_e( 'Blueprint JSON Payload', 'eosite-assettrim-scripts' ); ?></span>
								<textarea rows="10" id="eosite-atrim-import-text" placeholder="{&quot;plugin&quot;:&quot;eosite-assettrim-scripts&quot;,&quot;settings&quot;:{...}}"></textarea>
							</label>
							<div>
								<button type="button" class="eosite-atrim-btn eosite-atrim-btn-primary" id="eosite-atrim-import-btn"><?php esc_html_e( 'Import Blueprint', 'eosite-assettrim-scripts' ); ?></button>
							</div>
						</div>
					</div>
				</div>
			</section>

			<div class="eosite-atrim-toast" id="eosite-atrim-toast" role="status" aria-live="polite"></div>
		</div>
		<?php
	}
}
