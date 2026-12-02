<?php
/**
 * LoginPress Compatibility Functions.
 *
 * This is a LoginPress Compatibility to make it compatible for older versions.
 *
 * @package LoginPress
 * @since 1.0.22
 * @version 6.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed -- Reason: local helper function used only in this file
/**
 * Run a compatibility check on 1.0.21 and change the settings.
 *
 * @since 1.0.22
 */
add_filter( 'init', 'loginpress_upgrade_1_0_22', 1 );

$loginpress_preset = get_option( 'customize_presets_settings' );

if ( ! isset( $loginpress_preset ) || empty( $loginpress_preset ) ) {
	add_action( 'init', 'loginpress_upgrade_3_0_3', 1 );
}

/**
 * Select a default theme preset when user updates and no customization has been made.
 *
 * @since 3.0.3
 * @return void
 */
function loginpress_upgrade_3_0_3() {
	$loginpress_customizer = get_option( 'loginpress_customization' );

	if ( empty( $loginpress_customizer ) ) {
		update_option( 'customize_presets_settings', 'minimalist', true );
	}
}

/**
 * LoginPress upgrade function for version 1.0.22.
 *
 * Remove element 'login_with_email' from loginpress_setting array that was defined in 1.0.21
 * and update 'login_order' in loginpress_setting for compatibility.
 *
 * @since   1.0.22
 * @return  array<string, mixed> update loginpress_setting
 */
function loginpress_upgrade_1_0_22() {

	$loginpress_setting = get_option( 'loginpress_setting' );
	$login_with_email   = isset( $loginpress_setting['login_with_email'] ) ? $loginpress_setting['login_with_email'] : '';

	if ( isset( $loginpress_setting['login_with_email'] ) ) {

		if ( 'on' === $login_with_email ) {

			$loginpress_setting['login_order'] = 'email';
			unset( $loginpress_setting['login_with_email'] );
			update_option( 'loginpress_setting', $loginpress_setting );
			return $loginpress_setting;
		} elseif ( 'off' === $login_with_email ) {

			$loginpress_setting['login_order'] = 'default';
			unset( $loginpress_setting['login_with_email'] );
			update_option( 'loginpress_setting', $loginpress_setting );
			return $loginpress_setting;
		}
	}
	return $loginpress_setting;
}

if ( ! class_exists( 'LoginPress_Compatibility' ) ) :
	require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-compatibility-conflicts-trait.php';

	/**
	 * LoginPress compatibility Class is used to make LoginPress compatible with other plugins.
	 * Remove conflict.
	 * Add CSS Support.
	 *
	 * @since 1.0.3
	 * @version 1.3.2
	 */
	class LoginPress_Compatibility {
		use LoginPress_Compatibility_Conflicts_Trait;

		/**
		 * Variable that Check for LoginPress Key.
		 *
		 * @var array<string, mixed>|string
		 * @since 1.3.2
		 */
		public $loginpress_key;

		/**
		 * Whether the PCI compliance output buffer is active.
		 *
		 * @var bool
		 */
		private $pci_compliance_buffer_active = false;

		/**
		 * Constructor.
		 *
		 * @since 1.3.2
		 */
		public function __construct() {
			$this->loginpress_key = get_option( 'loginpress_customization' );
			$this->dependencies();
		}

		/**
		 * Add dependencies and hooks.
		 *
		 * @return void
		 */
		public function dependencies() {

			add_action( 'wp_print_scripts', array( $this, 'dequeue_conflicted_script' ), 100 );
			add_action( 'login_headerurl', array( $this, 'remove_conflicted_action' ) );
			add_action( 'init', array( $this, 'enqueue_loginpress_compatibility_script' ) );

			/*
				WebArx Compatibility Fix // v1.2.3.
			*/
			add_action( 'plugins_loaded', array( $this, 'plugins_loaded_remove_action' ), 10 );
			add_action( 'init', array( $this, 'loginpress_webarx_compatibility' ), 9 );

			/**
			 * Login page Compatibility Fix.
			 *
			 * @since v1.3.2
			 */
			add_action( 'login_enqueue_scripts', array( $this, 'dequeue_login_page_conflicting_scripts' ), 99 );

			/**
			 * Oxygen Builder Compatibility Fix.
			 *
			 * @since v1.4.0
			 */
			add_filter( 'template_include', array( $this, 'template_include_ob' ), 100 );

			/**
			 * All In One WP Security & Firewall Compatibility Fix.
			 *
			 * @since 1.4.0
			 */
			add_action( 'init', array( $this, 'aiowps_login_init_remove_action' ) );

			/**
			 * BuddyBoss theme Compatibility with login page Fix.
			 *
			 * @since 3.0.9
			 */
			add_action( 'login_head', array( $this, 'lp_remove_filter_buddyboss' ) );

			/**
			 * WPS Hide Login Fix.
			 *
			 * @version 3.0.8
			 */
			add_filter( 'whl_logged_in_redirect', array( $this, 'wps_hide_login_compatibility' ), 10, 3 );
			add_filter( 'wps_hide_login_before_redirect', array( $this, 'wps_hide_login_redirect' ) );

			/**
			 * PCI Compliance: disable autocomplete server-side on wp-login.php.
			 *
			 * @since 7.0.0
			 */
			add_action( 'login_init', array( $this, 'loginpress_pci_compliance_buffer_start' ), 0 );
			add_action( 'login_footer', array( $this, 'loginpress_pci_compliance_buffer_end' ), PHP_INT_MAX );
			add_action( 'shutdown', array( $this, 'loginpress_pci_compliance_buffer_end' ), 0 );
		}

		/**
		 * Dequeue login page styles.
		 *
		 * @since 1.3.2
		 * @version 1.4.3
		 */
		/**
		 * Dequeue conflicting scripts on login page.
		 *
		 * @since 1.0.22
		 * @return void
		 */
		public function dequeue_login_page_conflicting_scripts() {

			/**
			 * Dequeue thrive theme login page styles.
			 *
			 * @since 1.3.2
			 */
			wp_dequeue_style( 'thrive-custom-login' );
			wp_dequeue_script( 'thrive-custom-login' );

			/**
			 * Dequeue listing-pro theme login page styles.
			 *
			 * @since 1.4.3
			 */
			wp_dequeue_style( 'listable-custom-login' );
		}

		/**
		 * Start output buffering so wp-login.php ships autocomplete="off" server-side.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public function loginpress_pci_compliance_buffer_start() {
			if ( ! function_exists( 'loginpress_is_pci_compliance_enabled' ) || ! loginpress_is_pci_compliance_enabled() ) {
				return;
			}

			ob_start( 'loginpress_pci_compliance_filter_html' );
			$this->pci_compliance_buffer_active = true;
		}

		/**
		 * Flush the PCI compliance output buffer once per request.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public function loginpress_pci_compliance_buffer_end() {
			if ( ! $this->pci_compliance_buffer_active ) {
				return;
			}

			$this->pci_compliance_buffer_active = false;

			if ( ob_get_level() ) {
				ob_end_flush();
			}
		}

		/**
		 * Override the oxygen template with loginpress on login customizer screen.
		 *
		 * @since 1.4.0
		 * @param string $template The template path.
		 * @return string
		 */
		public function template_include_ob( $template ) {

			// Safely exit if methods not defined yet.
			if ( ! function_exists( 'is_customize_preview' ) || ! function_exists( 'wp_get_referer' ) ) {
				return $template;
			}

			$referer = wp_get_referer();
			if ( is_customize_preview() && ABSPATH . 'wp-content/plugins/oxygen/component-framework//oxygen-main-template.php' === $template && ( false !== strpos( $referer ? $referer : '', 'autofocus[panel]=loginpress_panel' ) ) ) {
				return ABSPATH . 'wp-content/plugins/loginpress/include/template-loginpress.php';
			}

			return $template;
		}

		/**
		 * BuddyBoss theme Compatibility Fix for login page logo.
		 *
		 * @since 3.0.9
		 * @return void
		 */
		public function lp_remove_filter_buddyboss() {
			$active_theme = get_template();
			if ( 'buddyboss-theme' === $active_theme ) {
				remove_filter( 'login_headerurl', 'change_wp_login_url' );
				remove_filter( 'login_headertext', 'change_wp_login_title' );
			}
		}

		/**
		 * To check the WebARX hooks if class exist.
		 *
		 * @since 3.1.1
		 * @return void
		 */
		public function loginpress_webarx_compatibility() {
			if ( class_exists( 'Webarx' ) ) {
				$this->init_remove_action();
				add_filter( 'wp_redirect', array( $this, 'wp_redirect_remove_filter' ), 9 );
				add_filter( 'site_url', array( $this, 'site_url_remove_filter' ), 9 );
				add_filter( 'network_site_url', array( $this, 'network_site_url_remove_filter' ), 9 );
				add_action( 'wp_loaded', array( $this, 'wp_loaded_remove_action' ), 9 );
			}
		}

		/**
		 * Enqueue LoginPress CSS on Password_Protected plugin.
		 *
		 * @return void
		 */
		public function enqueue_loginpress_compatibility_script() {

			/**
			 * Enqueue LoginPress CSS on Password_Protected plugin.
			 *
			 * Hooked to the password_protected_login_head action,
			 * Head URL & Title on logo as well.
			 *
			 * so that it is after the script was enqueued.
			 *
			 * @since 1.0.3
			 * @version 1.3.2
			 */
			if ( class_exists( 'Password_Protected' ) ) {
				add_action( 'password_protected_login_head', array( $this, 'enqueue_loginpress_script' ) );
				add_filter( 'password_protected_login_headerurl', array( $this, 'password_protected_login_headerurl_cb' ) );
				add_filter( 'password_protected_login_headertitle', array( $this, 'password_protected_login_headertitle_cb' ) );
			}
		}

		/**
		 * Include LoginPress CSS for Support with other plugins.
		 *
		 * @since 1.0.3
		 * @version 7.0.0
		 * @return void
		 */
		public function enqueue_loginpress_script() {

			/**
			 * Include LoginPress style presets.
			 *
			 * @phpstan-ignore-next-line
			 */
			include_once LOGINPRESS_DIR_PATH . 'css/style-presets.php';
			/**
			 * Include LoginPress login styles.
			 *
			 * @phpstan-ignore-next-line
			 */
			include_once LOGINPRESS_DIR_PATH . 'css/style-login.php';
		}
	}
endif;
// phpcs:enable Universal.Files.SeparateFunctionsFromOO.Mixed
