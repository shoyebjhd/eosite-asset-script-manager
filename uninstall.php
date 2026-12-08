<?php
/**
 * Uninstall cleanup for EOSITE AssetTrim.
 *
 * @package Eosite_AssetTrim_Scripts
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'eosite_atrim_settings' );
delete_transient( 'eosite_atrim_last_scan' );
