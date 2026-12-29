=== Consentik CMP – GDPR Cookie Consent Banner ===
Contributors: consentik
Donate link: https://consentik.com/
Tags: gdpr, cookie banner, cookie consent, woocommerce
Requires at least: 6.3
Tested up to: 7.2
Stable tag: 1.1.2
Requires PHP: 7.4
WC requires at least: 8.9
WC tested up to: 11.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie consent banner for WordPress and WooCommerce, with Google Consent Mode v2 and consent-aware order attribution.

== Description ==

Consentik CMP shows a cookie consent banner on your WordPress or WooCommerce site and passes each visitor's choice to Google tags, WooCommerce and other plugins.

You design and manage the banner in the Consentik dashboard. This plugin connects your site to it, so there is no code to paste into your theme. A Consentik account is required; there is a free plan.

= What you get =

* **Consent banner:** Accept, Decline and Preferences, as a bar, a corner box or a centered dialog. Set the text, colors and position in the dashboard.
* **Preferences by category:** visitors choose functional, analytics and advertising cookies separately, and see the cookies you list in each category.
* **Google Consent Mode v2:** consent is denied by default before any Google tag runs, then updated with the visitor's choice.
* **WooCommerce order attribution:** WooCommerce records where an order came from only after the visitor accepts marketing cookies.
* **WP Consent API:** plugins that support the WP Consent API follow the visitor's choice.
* **IAB TCF v2.4:** for publishers and advertisers, on paid plans.

= WooCommerce =

* Works with High-Performance Order Storage (HPOS) and with the block and classic cart and checkout.
* Adds nothing to your cart or checkout and does not read order data.
* If the WP Consent API plugin is active, WooCommerce asks it for consent directly. If not, Consentik switches order attribution on and off itself (WooCommerce 8.9 or later).

= Good to know =

The plugin does not find or block third-party scripts by itself. Google tags follow Consent Mode; other scripts need to support the WP Consent API or be set up to wait for consent, for example in Google Tag Manager.

A consent banner is one part of complying with laws such as the GDPR and the CCPA. This plugin does not guarantee compliance and is not legal advice.

== External services ==

This plugin connects your site to Consentik, the service that hosts your banner. Nothing is loaded until you enter a Site ID and an Instance ID.

* **Consentik (cmp.consentik.com):** visitors' browsers load the banner script and its settings from here on each page. As with any web request, the server receives the visitor's IP address and browser details. [Terms of service](https://consentik.com/terms-of-service/), [privacy policy](https://consentik.com/privacy-policy/).
* **GeoJS (get.geojs.io):** the banner script looks up the visitor's country and region from their IP address, to decide whether to show the banner. [Terms of service](https://www.geojs.io/tos/), [privacy policy](https://www.geojs.io/privacy/).
* **Cloudflare (www.cloudflare.com/cdn-cgi/trace):** used for the same lookup when GeoJS does not answer. [Terms of use](https://www.cloudflare.com/website-terms/), [privacy policy](https://www.cloudflare.com/privacypolicy/).

== Installation ==

1. In WordPress, go to Plugins > Add New, search for "Consentik", then install and activate the plugin.
2. Create an account at https://cmp.consentik.com/admin/register and add your site.
3. Open WooCommerce > Cookie consent. Without WooCommerce, open Settings > Cookie consent.
4. Paste your Site ID and Instance ID, then save.
5. If you use Google tags, turn on Consent Mode v2 on the same page.
6. Open your site in a private window and check that the banner appears.

== Frequently Asked Questions ==

= Where do I find my Site ID and Instance ID? =

In the Consentik dashboard, after you add your site.

= Where do I change the text and colors of the banner? =

In the Consentik dashboard. Changes appear on your site without updating the plugin.

= Does this plugin block cookies automatically? =

No. It tells Google tags, WooCommerce and plugins that support the WP Consent API what the visitor chose. Other scripts have to be set up to wait for that choice.

= What happens to WooCommerce order attribution? =

Until a visitor accepts marketing cookies, WooCommerce does not set its attribution cookies, and those orders show an unknown origin. Visitors who are outside the regions where you show the banner are recorded as usual. You can turn this off under WooCommerce > Cookie consent.

= Do I need the WP Consent API plugin? =

No, but it is useful if other plugins on your site support it.

= What is removed when I delete the plugin? =

The plugin's settings in WordPress. Your Consentik account and banner stay as they are.

== Changelog ==

= 1.1.2 =
* Fixed: the banner script address changed every minute, so visitors downloaded the same file again as they moved between pages. It now changes once an hour.

= 1.1.1 =
* Change the plugin name to match what the plugin supports today.

= 1.1.0 =
* New: WooCommerce order attribution follows the visitor's marketing consent, with or without the WP Consent API plugin.
* New: declared compatibility with WooCommerce HPOS and cart and checkout blocks.
* Changed: the settings page moved to WooCommerce > Cookie consent, or Settings > Cookie consent without WooCommerce.
* Changed: the banner script now loads asynchronously, like the official Consentik embed code.
* Changed: the plugin no longer sets a consent type for the WP Consent API until a site is connected.
* Changed: requires WordPress 6.3 or later. Tested with WordPress 7.2 and WooCommerce 11.4.
* Fixed: field labels on the settings page now work with screen readers. All text can be translated.
* Fixed: the plugin's settings are removed when it is deleted.
* Updated the plugin description to match what the plugin does.

= 1.0.5 =
* Google Consent Mode v2: the plugin now loads the site's gcm.js synchronously, so region-scoped consent defaults, out-of-region measurement, and saved-consent restoration apply before any Google tag fires.
* Consent defaults are now always denied until the visitor acts, in line with Google CMP Partner Program requirements.
* Fixed an issue where region-based consent defaults were suppressed by the inline consent snippet.
* Removed the remote configuration request on every page load, improving page rendering speed.

= 1.0.4 =
* Confirmed compatibility with WordPress 7.0.
* Updated the Consentik Dashboard link on the settings page.

= 1.0.3 =
* Fixed the admin settings UI alignment for the "Wait for update" field.

= 1.0.2 =
* Added a "Wait for update" setting to configure the Google Consent Mode v2 wait_for_update delay (default 500ms).

= 1.0.1 =
* Added support for Google Consent Mode v2.
* Updated consent signals to meet Google’s latest requirements.
* Improved compatibility with Google Analytics and Google Ads.

= 1.0.0 =
*   Initial release.

== Upgrade Notice ==

= 1.1.0 =
Order attribution in WooCommerce now waits for marketing consent. The settings page moved to WooCommerce > Cookie consent.

= 1.0.5 =
Important Google Consent Mode v2 fix: region-scoped consent defaults now apply correctly. Recommended for all sites with GCM enabled.
