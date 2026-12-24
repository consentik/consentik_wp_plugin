/**
 * Turns WooCommerce order attribution on or off with the visitor's choice in the Consentik banner.
 */
( function () {
	'use strict';

	var attribution = window.wc_order_attribution;
	if ( ! attribution || typeof attribution.setOrderTracking !== 'function' ) {
		return;
	}

	/** The saved choice: true or false for marketing, null when the visitor has not chosen. */
	function savedChoice() {
		var match = document.cookie.match( /(?:^|; )_consentik_cookie=([^;]*)/ );
		if ( ! match ) {
			return null;
		}
		try {
			var saved = JSON.parse( match[ 1 ] );
			if ( saved.expires && saved.expires < Date.now() ) {
				return null;
			}
			return ( saved.consent || [] ).indexOf( 'advertising' ) !== -1;
		} catch ( e ) {
			return false;
		}
	}

	/**
	 * No banner for this visitor, so there is no choice to wait for: the banner is switched off in Consentik, or
	 * the visitor is outside its regions. Anything unknown (widget blocked, location lookup failed) is not this.
	 */
	function bannerNotShown() {
		var app = window.cstAppData;
		if ( ! app || ! app.settings ) {
			return false;
		}
		if ( ! app.settings.appEnable ) {
			return true;
		}
		// The widget sets CSTSettings when it starts the banner, right after it has located the visitor.
		return app.settings.showAllRegions === false && !! ( window.cstUserInfo && window.cstUserInfo.loc ) && ! window.CSTSettings;
	}

	function apply() {
		var choice = savedChoice();
		var allow = choice === null ? bannerNotShown() : choice;
		if ( allow !== attribution.params.allowTracking ) {
			attribution.setOrderTracking( allow );
		}
	}

	apply();
	// The widget has no event for "choice saved", so look at its cookie.
	window.setInterval( apply, 1000 );
} )();
