<?php
/**
 * WooCommerce order attribution follows the visitor's choice in the Consentik banner.
 *
 * @package Consentik_CMP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce stores the visitor's traffic source in sbjs_* cookies and only honours consent when the WP Consent
 * API plugin is active. This class covers the stores that do not have that plugin.
 */
class Consentik_CMP_WooCommerce {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		// After WooCommerce has enqueued its attribution script (priority 10).
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 20 );
		add_filter( 'wc_order_attribution_allow_tracking', array( $this, 'allow_tracking' ) );
	}

	/**
	 * Whether this class is in charge of attribution consent.
	 *
	 * @return bool
	 */
	private function is_enabled() {
		return Consentik_CMP_Frontend::is_connected()
			// Older versions expect a different flag and throw when tracking starts off.
			&& defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '8.9', '>=' )
			&& 'on' === get_option( 'consentik_woo_attribution', 'on' )
			// With the WP Consent API, WooCommerce asks it directly and the widget keeps it up to date.
			&& ! class_exists( 'WP_CONSENT_API' );
	}

	/**
	 * Off in the page source. The browser turns it on from the visitor's own cookie, so a cached page never
	 * carries someone else's consent.
	 *
	 * @param bool $allow Whether tracking is allowed.
	 * @return bool
	 */
	public function allow_tracking( $allow ) {
		return $this->is_enabled() ? false : $allow;
	}

	/**
	 * Load the script that applies the visitor's choice.
	 */
	public function enqueue_scripts() {
		if ( ! $this->is_enabled() || ! wp_script_is( 'wc-order-attribution', 'enqueued' ) ) {
			return;
		}

		// Runs before WooCommerce reads the flag: starting from "off" would delete a returning visitor's first-visit data.
		wp_add_inline_script(
			'wc-order-attribution',
			"try { window.wc_order_attribution.params.allowTracking = JSON.parse( ( document.cookie.match( /(?:^|; )_consentik_cookie=([^;]*)/ ) || [] )[1] ).consent.indexOf( 'advertising' ) !== -1; } catch ( e ) {}",
			'before'
		);

		wp_enqueue_script(
			'consentik-cmp-woo-attribution',
			CONSENTIK_CMP_PLUGIN_URL . 'assets/js/woo-attribution.js',
			array( 'wc-order-attribution' ),
			CONSENTIK_CMP_VERSION,
			true
		);
	}
}
