<?php
/**
 * Plugin Name: Consentik CMP – GDPR/CCPA Cookie Consent Banner
 * Plugin URI: https://consentik.com
 * Description: Connects your WordPress or WooCommerce site to Consentik CMP: cookie consent banner, Google Consent Mode v2, and consent-aware WooCommerce order attribution.
 * Version: 1.1.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Consentik
 * Author URI: https://consentik.com
 * Developer: Consentik
 * Developer URI: https://consentik.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: consentik-cmp
 *
 * WC requires at least: 8.9
 * WC tested up to: 11.4
 *
 * @package Consentik_CMP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CONSENTIK_CMP_VERSION', '1.1.0' );
define( 'CONSENTIK_CMP_PLUGIN_FILE', __FILE__ );
define( 'CONSENTIK_CMP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CONSENTIK_CMP_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

if ( ! defined( 'CONSENTIK_CMP_API' ) ) {
	// WP_CMP_API is the name used up to 1.0.5; keep honouring it when wp-config.php sets it.
	define( 'CONSENTIK_CMP_API', defined( 'WP_CMP_API' ) ? WP_CMP_API : 'https://cmp.consentik.com' );
}

require_once CONSENTIK_CMP_PLUGIN_PATH . 'includes/class-consentik-cmp.php';
require_once CONSENTIK_CMP_PLUGIN_PATH . 'includes/class-consentik-cmp-frontend.php';
require_once CONSENTIK_CMP_PLUGIN_PATH . 'includes/class-consentik-cmp-woocommerce.php';

/**
 * Start the plugin.
 */
function consentik_cmp_init() {
	new Consentik_CMP();
	new Consentik_CMP_Frontend();
	new Consentik_CMP_WooCommerce();
}
add_action( 'plugins_loaded', 'consentik_cmp_init' );

/**
 * Create the options with their defaults.
 */
function consentik_cmp_activate() {
	add_option( 'consentik_site_id', '' );
	add_option( 'consentik_instance_id', '' );
	add_option( 'consentik_wait_for_update', 500 );
	add_option( 'consentik_woo_attribution', 'on' );
}
register_activation_hook( __FILE__, 'consentik_cmp_activate' );

/**
 * Declare compatibility with WooCommerce features. The plugin reads no order data and adds nothing to the
 * cart or checkout, so both storages and both checkouts work.
 */
function consentik_cmp_declare_woocommerce_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'consentik_cmp_declare_woocommerce_compatibility' );
