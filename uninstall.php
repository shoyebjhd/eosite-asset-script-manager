<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'eosite_rt_settings' );
delete_option( 'eosite_rt_unload_rules' );
delete_option( 'eosite_rt_last_inspected' );

