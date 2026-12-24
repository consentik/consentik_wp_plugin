<?php
/**
 * Remove the plugin's options when it is deleted.
 *
 * @package Consentik_CMP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'consentik_site_id' );
delete_option( 'consentik_instance_id' );
delete_option( 'consentik_enable_gcm' );
delete_option( 'consentik_wait_for_update' );
delete_option( 'consentik_woo_attribution' );
