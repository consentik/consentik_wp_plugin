<?php
/**
 * Admin settings page.
 *
 * @package Consentik_CMP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's settings screen, under WooCommerce when it is active and under Settings otherwise.
 */
class Consentik_CMP {

	const PAGE  = 'consentik-cmp-settings';
	const GROUP = 'consentik_cmp_settings';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		// After WooCommerce has added its own menu.
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 60 );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_action( 'admin_notices', array( $this, 'consent_api_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CONSENTIK_CMP_PLUGIN_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * @return bool
	 */
	private static function has_woocommerce() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Add the settings page.
	 */
	public function add_admin_menu() {
		$this->hook = (string) add_submenu_page(
			self::has_woocommerce() ? 'woocommerce' : 'options-general.php',
			__( 'Consentik CMP Settings', 'consentik-cmp' ),
			__( 'Cookie consent', 'consentik-cmp' ),
			'manage_options',
			self::PAGE,
			array( $this, 'admin_page' )
		);
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$url = admin_url( ( self::has_woocommerce() ? 'admin.php' : 'options-general.php' ) . '?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'consentik-cmp' ) . '</a>' );
		return $links;
	}

	/**
	 * Where to create a Consentik account. WooCommerce.com adds a "Woo" header to the copy it distributes; those
	 * customers are billed through WooCommerce.com, so Consentik has to know where they come from.
	 *
	 * @return string
	 */
	private static function register_url() {
		$url     = 'https://cmp.consentik.com/admin/register';
		$headers = get_file_data( CONSENTIK_CMP_PLUGIN_FILE, array( 'woo' => 'Woo' ) );
		return '' === $headers['woo'] ? $url : add_query_arg( 'source', 'woocommerce', $url );
	}

	/**
	 * Register settings, sections and fields.
	 */
	public function admin_init() {
		$text   = array( 'sanitize_callback' => 'sanitize_text_field' );
		$toggle = array( 'sanitize_callback' => array( $this, 'sanitize_toggle' ) );

		register_setting( self::GROUP, 'consentik_site_id', $text );
		register_setting( self::GROUP, 'consentik_instance_id', $text );
		register_setting( self::GROUP, 'consentik_enable_gcm', $toggle );
		register_setting(
			self::GROUP,
			'consentik_wait_for_update',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 500,
			)
		);

		add_settings_section( 'consentik_cmp_section', __( 'Connection', 'consentik-cmp' ), array( $this, 'connection_intro' ), self::PAGE );
		$this->add_field( 'consentik_site_id', __( 'Site ID', 'consentik-cmp' ), 'text_field', 'consentik_cmp_section' );
		$this->add_field( 'consentik_instance_id', __( 'Instance ID', 'consentik-cmp' ), 'text_field', 'consentik_cmp_section' );

		add_settings_section( 'consentik_cmp_gcm_section', __( 'Google Consent Mode', 'consentik-cmp' ), '__return_null', self::PAGE );
		$this->add_field(
			'consentik_enable_gcm',
			__( 'Consent Mode v2', 'consentik-cmp' ),
			'checkbox_field',
			'consentik_cmp_gcm_section',
			__( 'Send the visitor’s consent to Google tags on this site.', 'consentik-cmp' )
		);
		$this->add_field(
			'consentik_wait_for_update',
			__( 'Wait for update (ms)', 'consentik-cmp' ),
			'number_field',
			'consentik_cmp_gcm_section',
			__( 'How long Google tags wait for the visitor’s saved choice before they fire. Default: 500.', 'consentik-cmp' )
		);

		// Registered only with WooCommerce: a field that is not on the page would be saved as off.
		if ( self::has_woocommerce() ) {
			register_setting( self::GROUP, 'consentik_woo_attribution', $toggle );
			add_settings_section( 'consentik_cmp_woo_section', __( 'WooCommerce', 'consentik-cmp' ), '__return_null', self::PAGE );
			$this->add_field(
				'consentik_woo_attribution',
				__( 'Order attribution', 'consentik-cmp' ),
				'checkbox_field',
				'consentik_cmp_woo_section',
				class_exists( 'WP_CONSENT_API' )
					? __( 'Handled by the WP Consent API plugin, which is active: WooCommerce already waits for marketing consent.', 'consentik-cmp' )
					: __( 'Record where an order came from only after the visitor accepts marketing cookies.', 'consentik-cmp' )
			);
		}
	}

	/**
	 * Add one field whose label points at its input.
	 *
	 * @param string $option      Option name, also the input id.
	 * @param string $label       Label.
	 * @param string $callback    Method that prints the input.
	 * @param string $section     Section id.
	 * @param string $description Help text.
	 */
	private function add_field( $option, $label, $callback, $section, $description = '' ) {
		add_settings_field(
			$option,
			$label,
			array( $this, $callback ),
			self::PAGE,
			$section,
			array(
				'label_for'   => $option,
				'description' => $description,
			)
		);
	}

	/**
	 * Checkbox value: 'on' or ''.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_toggle( $value ) {
		return 'on' === $value ? 'on' : '';
	}

	/**
	 * Intro of the connection section.
	 */
	public function connection_intro() {
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: 1: dashboard URL, 2: registration URL */
				__( 'Copy the Site ID and Instance ID from your <a href="%1$s" target="_blank" rel="noopener">Consentik dashboard</a>. No account yet? <a href="%2$s" target="_blank" rel="noopener">Create one</a>, then add this site.', 'consentik-cmp' ),
				esc_url( 'https://cmp.consentik.com/admin/' ),
				esc_url( self::register_url() )
			),
			array(
				'a' => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
				),
			)
		) . '</p>';
	}

	/**
	 * Print a text input.
	 *
	 * @param array $args Field arguments.
	 */
	public function text_field( $args ) {
		printf(
			'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text" autocomplete="off" />',
			esc_attr( $args['label_for'] ),
			esc_attr( get_option( $args['label_for'], '' ) )
		);
	}

	/**
	 * Print the number input.
	 *
	 * @param array $args Field arguments.
	 */
	public function number_field( $args ) {
		printf(
			'<input type="number" min="0" step="100" id="%1$s" name="%1$s" value="%2$s" class="small-text" aria-describedby="%1$s-help" /><p class="description" id="%1$s-help">%3$s</p>',
			esc_attr( $args['label_for'] ),
			esc_attr( get_option( $args['label_for'], 500 ) ),
			esc_html( $args['description'] )
		);
	}

	/**
	 * Print a checkbox.
	 *
	 * @param array $args Field arguments.
	 */
	public function checkbox_field( $args ) {
		$default = 'consentik_woo_attribution' === $args['label_for'] ? 'on' : '';
		printf(
			'<input type="checkbox" id="%1$s" name="%1$s" value="on" aria-describedby="%1$s-help" %2$s /> <span id="%1$s-help">%3$s</span>',
			esc_attr( $args['label_for'] ),
			checked( 'on', get_option( $args['label_for'], $default ), false ),
			esc_html( $args['description'] )
		);
	}

	/**
	 * Recommend the WP Consent API plugin, on this page only.
	 */
	public function consent_api_notice() {
		$screen = get_current_screen();
		if ( ! $screen || $screen->id !== $this->hook || class_exists( 'WP_CONSENT_API' ) || ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'The free WP Consent API plugin passes the visitor’s choice on to other plugins that support it.', 'consentik-cmp' ),
			esc_url( admin_url( 'plugin-install.php?s=wp-consent-api&tab=search&type=term' ) ),
			esc_html__( 'View WP Consent API', 'consentik-cmp' )
		);
	}

	/**
	 * Print the settings page.
	 */
	public function admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$connected = Consentik_CMP_Frontend::is_connected();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php
			// Pages under Settings print saved messages themselves.
			if ( self::has_woocommerce() ) {
				settings_errors();
			}
			?>
			<p class="consentik-cmp-status <?php echo $connected ? 'is-on' : 'is-off'; ?>">
				<strong><?php echo $connected ? esc_html__( 'Connected.', 'consentik-cmp' ) : esc_html__( 'Not connected.', 'consentik-cmp' ); ?></strong>
				<?php
				echo $connected
					? esc_html__( 'Consentik loads on your site. Edit the banner in your Consentik dashboard.', 'consentik-cmp' )
					: esc_html__( 'Enter your Site ID and Instance ID to load the banner.', 'consentik-cmp' );
				?>
			</p>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Load the page's styles.
	 *
	 * @param string $hook Current page.
	 */
	public function admin_enqueue_scripts( $hook ) {
		if ( $hook === $this->hook ) {
			wp_enqueue_style( 'consentik-cmp-admin', CONSENTIK_CMP_PLUGIN_URL . 'assets/admin.css', array(), CONSENTIK_CMP_VERSION );
		}
	}
}
