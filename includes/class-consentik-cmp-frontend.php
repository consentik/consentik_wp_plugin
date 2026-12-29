<?php
/**
 * Storefront scripts: Google Consent Mode default, the Consentik widget, WP Consent API.
 *
 * @package Consentik_CMP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the banner on the front end.
 */
class Consentik_CMP_Frontend {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		// As early as possible: the consent default has to run before any Google tag.
		add_action( 'wp_head', array( $this, 'print_consent_mode' ), -10000000 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_widget' ) );

		add_filter( 'wp_consent_api_registered_' . plugin_basename( CONSENTIK_CMP_PLUGIN_FILE ), '__return_true' );
		add_filter( 'wp_get_consent_type', array( $this, 'consent_type' ) );
	}

	/**
	 * Whether the site is connected to a Consentik site.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		return '' !== self::site_url( '' );
	}

	/**
	 * URL of a file generated for this site, or an empty string when the site is not connected.
	 *
	 * @param string $file File name.
	 * @return string
	 */
	private static function site_url( $file ) {
		$site_id     = (string) get_option( 'consentik_site_id', '' );
		$instance_id = (string) get_option( 'consentik_instance_id', '' );
		if ( '' === $site_id || '' === $instance_id ) {
			return '';
		}
		return CONSENTIK_CMP_API . '/sites/' . rawurlencode( $instance_id ) . '/' . rawurlencode( $site_id ) . '/' . $file;
	}

	/**
	 * Consent type for the WP Consent API. Left alone until the site is connected, because without a banner
	 * nobody could ever opt in.
	 *
	 * @param string|bool $type Current type.
	 * @return string|bool
	 */
	public function consent_type( $type ) {
		return self::is_connected() ? 'optin' : $type;
	}

	/**
	 * Mirrors the official Consentik embed snippet:
	 * 1. A synchronous inline all-denied consent default, so script-optimization plugins (WP Rocket,
	 *    Autoptimize, NitroPack) cannot defer or reorder it behind Google tags.
	 * 2. A synchronous gcm.js load. gcm.js carries the region-scoped consent default, the out-of-region
	 *    granted default, saved-consent restoration, ads_data_redaction / url_passthrough, and the
	 *    useDefaultTemplate handling. It also sets window.__CST_CMP_ALREADY_SET so the copy of the consent
	 *    script bundled inside index.js does not fire a second time.
	 *    Do NOT set __CST_CMP_ALREADY_SET here: that would suppress gcm.js / index.js entirely and break
	 *    region-based defaults.
	 */
	public function print_consent_mode() {
		if ( 'on' !== get_option( 'consentik_enable_gcm', '' ) || ! self::is_connected() ) {
			return;
		}

		$wait = absint( get_option( 'consentik_wait_for_update', 500 ) );
		$js   = "window.dataLayer = window.dataLayer || [];
function gtag() { dataLayer.push(arguments); }
gtag('set', 'developer_id.dNjA1Yz', true);
gtag('consent', 'default', {
	ad_storage: 'denied',
	ad_user_data: 'denied',
	ad_personalization: 'denied',
	analytics_storage: 'denied',
	functionality_storage: 'denied',
	personalization_storage: 'denied',
	security_storage: 'denied',
	wait_for_update: {$wait}
});
window.__CST_INLINE_DEFAULT_SET = true;";

		wp_print_inline_script_tag( $js, array( 'data-cfasync' => 'false' ) );
		wp_print_script_tag(
			array(
				'data-cfasync' => 'false',
				'src'          => esc_url( self::site_url( 'gcm.js' ) ),
			)
		);
	}

	/**
	 * Load the widget, async like the official embed snippet.
	 */
	public function enqueue_widget() {
		if ( ! self::is_connected() ) {
			return;
		}

		// The hour, not the minute: a new version on every page made browsers and the CDN download the same file
		// again. Banner text and design are not in this file: they come from index.json, which has no version.
		wp_enqueue_script(
			'consentik-cmp-js',
			self::site_url( 'index.js' ),
			array(),
			gmdate( 'YmdH' ),
			array(
				'strategy'  => 'async',
				'in_footer' => false,
			)
		);
		wp_add_inline_script( 'consentik-cmp-js', "window.wp_consent_type = 'optin';", 'before' );

		// Its own handle: an "after" inline script on the widget would make WordPress drop async. Fired once the
		// page is parsed, when every WP Consent API listener is in place.
		wp_register_script( 'consentik-cmp-consent-type', false, array(), CONSENTIK_CMP_VERSION, true );
		wp_enqueue_script( 'consentik-cmp-consent-type' );
		wp_add_inline_script(
			'consentik-cmp-consent-type',
			"document.addEventListener('DOMContentLoaded', function () { document.dispatchEvent(new CustomEvent('wp_consent_type_defined')); });"
		);
	}
}
