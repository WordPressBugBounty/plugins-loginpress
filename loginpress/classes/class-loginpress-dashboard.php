<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName

/**
 * LoginPress Dashboard Class.
 *
 * This class handles dashboard-related functionality for the LoginPress plugin.
 * This includes graphical representation of the plugin's performance and usage.
 *
 * @package LoginPress
 * @since 7.0.0
 */
if ( defined( 'LOGINPRESS_DIR_PATH' ) ) {
	require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-dashboard-layout-trait.php';
}

if ( ! class_exists( 'LoginPress_Dashboard' ) ) :

	/**
	 * LoginPress Dashboard Class
	 *
	 * This class handles dashboard-related functionality for the LoginPress plugin.
	 * This includes graphical representation of the plugin's performance and usage.
	 *
	 * @package LoginPress
	 * @since 7.0.0
	 */
	class LoginPress_Dashboard {
		use LoginPress_Dashboard_Layout_Trait;


		/**
		 * LoginPress settings
		 *
		 * @var array
		 */
		private $loginpress_settings;

		/**
		 * User meta key for dashboard layout (order + widths).
		 *
		 * @var string
		 */
		const DASHBOARD_LAYOUT_META_KEY = 'loginpress_dashboard_layout';

		/**
		 * Legacy user meta key for widget order only.
		 *
		 * @var string
		 */
		const LEGACY_WIDGET_ORDER_META_KEY = 'loginpress_dashboard_widget_order';

		/**
		 * Constructor Function
		 *
		 * @since 7.0.0
		 */
		public function __construct() {
			$this->loginpress_settings = get_option( 'loginpress_setting', array() );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dashboard_scripts' ) );
			add_action( 'rest_api_init', array( $this, 'loginpress_register_widget_order' ) );
			add_action( 'rest_api_init', array( $this, 'loginpress_register_dashboard_layout' ) );
			// Priority 0: before other plugins' login_init callbacks that may redirect logged-in users.
			add_action( 'login_init', array( $this, 'maybe_prepare_dashboard_login_preview' ), 0 );
		}

		/**
		 * Check whether the request is an authorized dashboard login preview.
		 *
		 * @return bool
		 * @since 7.0.0
		 */
		public static function is_dashboard_login_preview_request() {
			if ( empty( $_GET['loginpress_dash_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
				return false;
			}

			if ( empty( $_GET['loginpress_preview_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
				return false;
			}

			if ( ! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_GET['loginpress_preview_nonce'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification.
				'loginpress_dashboard_login_preview'
			) ) {
				return false;
			}

			return true;
		}

		/**
		 * Prepare wp-login.php when it is embedded in the dashboard preview iframe.
		 *
		 * @return void
		 * @since 7.0.0
		 */
		public function maybe_prepare_dashboard_login_preview() {
			if ( ! self::is_dashboard_login_preview_request() ) {
				return;
			}

			add_action(
				'login_head',
				static function () {
					if ( headers_sent() ) {
						return;
					}

					header( 'X-Frame-Options: SAMEORIGIN' );
				},
				0
			);

			add_action( 'login_enqueue_scripts', array( $this, 'disable_dashboard_preview_autofocus' ), 20 );

			// The preview loads the login page while the admin is logged in. Security plugins
			// (e.g. All-In-One WP Security) redirect logged-in users from the login page to
			// wp-admin, so the widget showed the admin dashboard. This read-only render must
			// always show the login page, so cancel redirects for this verified request.
			add_filter( 'wp_redirect', array( $this, 'cancel_dashboard_preview_redirect' ), PHP_INT_MAX );
		}

		/**
		 * Cancel redirects during an authorized dashboard login preview.
		 *
		 * @since 7.0.0
		 * @param string $location Redirect location.
		 * @return false
		 */
		public function cancel_dashboard_preview_redirect( $location ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Filter signature.
			return false;
		}

		/**
		 * Prevent the embedded login preview from stealing focus on load.
		 *
		 * @return void
		 * @since 7.0.0
		 */
		public function disable_dashboard_preview_autofocus() {
			wp_register_script( 'loginpress-dash-preview-focus', false, array(), LOGINPRESS_VERSION, true );
			wp_enqueue_script( 'loginpress-dash-preview-focus' );
			wp_add_inline_script(
				'loginpress-dash-preview-focus',
				'(function(){function lpClearLoginPreviewFocus(){var form=document.getElementById("loginform");if(form){form.querySelectorAll("[autofocus]").forEach(function(el){el.removeAttribute("autofocus");});}var userLogin=document.getElementById("user_login");if(userLogin){userLogin.setAttribute("tabindex","-1");}if(document.activeElement&&document.activeElement!==document.body){document.activeElement.blur();}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",lpClearLoginPreviewFocus);}else{lpClearLoginPreviewFocus();}window.setTimeout(lpClearLoginPreviewFocus,0);window.setTimeout(lpClearLoginPreviewFocus,100);})();'
			);
		}

		/**
		 * Enqueue the necessary scripts and styles for the LoginPress Dashboard page.
		 *
		 * This function handles enqueuing the necessary WordPress Dashboard styles and scripts,
		 * WordPress React, and the built LoginPress React script. It also provides the necessary data
		 * for the dashboard widgets.
		 *
		 * @since 7.0.0
		 * @param string $hook The current admin page hook.
		 */
		public function enqueue_dashboard_scripts( $hook ) {

			if ( 'toplevel_page_loginpress-dashboard' !== $hook ) {
				return;
			}

			$this->loginpress_ensure_legacy_react_asset_file();

			// Enqueue WordPress Dashboard Styles and Scripts.
			wp_enqueue_style( 'dashboard' );
			wp_enqueue_script( 'dashboard' );

			$asset_file = LOGINPRESS_DIR_PATH . 'build/dashboard.asset.php';
			$asset      = file_exists( $asset_file ) ? require $asset_file : array(
				'dependencies' => array( 'wp-element', 'wp-i18n', 'wp-api-fetch' ),
				'version'      => LOGINPRESS_VERSION,
			);

			// Enqueue WordPress React.
			wp_enqueue_script( 'wp-element' );
			wp_enqueue_script( 'wp-api-fetch' );

			// Enqueue the built React script.
			wp_enqueue_script(
				'loginpress-dashboard-react',
				LOGINPRESS_DIR_URL . 'build/dashboard.js',
				array_merge( array( 'dashboard' ), $asset['dependencies'] ),
				$asset['version'],
				true
			);
			wp_set_script_translations( 'loginpress-dashboard-react', 'loginpress', LOGINPRESS_DIR_PATH . 'languages' );

			wp_enqueue_style(
				'loginpress-dashboard-react-css',
				LOGINPRESS_DIR_URL . 'build/dashboard.css',
				array( 'dashboard' ),
				$asset['version']
			);
			wp_style_add_data( 'loginpress-dashboard-react-css', 'rtl', 'replace' );

			wp_enqueue_style(
				'loginpress_style',
				loginpress_get_asset_url( 'css/style.css' ),
				array(),
				loginpress_get_asset_version( 'css/style.css' )
			);

			// LoginPress Pro registers its dashboard bundle against this legacy handle.
			wp_register_script(
				'loginpress-react',
				'',
				array( 'loginpress-dashboard-react' ),
				$asset['version'],
				true
			);
			wp_enqueue_script( 'loginpress-react' );

			/**
			 * Fires after LoginPress dashboard scripts are enqueued.
			 *
			 * @param string $hook Current admin page hook.
			 */
			do_action( 'loginpress_enqueue_dashboard_scripts', $hook );

			// Provide data for dashboard widgets.
			wp_localize_script(
				'loginpress-dashboard-react',
				'loginpressDashboardData',
				array(
					'ajaxUrl'                  => admin_url( 'admin-ajax.php' ),
					'nonce'                    => wp_create_nonce( 'loginpress_dashboard_nonce' ),
					'data'                     => $this->loginpress_get_dashboard_data(),
					'page'                     => 'loginpress-dashboard',
					'restUrl'                  => esc_url_raw( rest_url() ),
					'restNonce'                => wp_create_nonce( 'wp_rest' ),
					'widgetOrder'              => $this->loginpress_get_widget_order(),
					'layout'                   => $this->loginpress_get_dashboard_layout(),
					'passwordStrengthSettings' => array(
						'enable_pass_strength'       => isset( $this->loginpress_settings['enable_pass_strength'] ) ? ( $this->loginpress_settings['enable_pass_strength'] ) : false,
						'enable_pass_strength_forms' => isset( $this->loginpress_settings['enable_pass_strength_forms'] ) ? $this->loginpress_settings['enable_pass_strength_forms'] : 'off',
						'minimum_pass_char'          => isset( $this->loginpress_settings['minimum_pass_char'] ) ? intval( $this->loginpress_settings['minimum_pass_char'] ) : 8,
						'lower_upper_char_must'      => isset( $this->loginpress_settings['pass_strength']['lower_upper_char_must'] ) ? $this->loginpress_settings['pass_strength']['lower_upper_char_must'] : 'off',
						'special_char_must'          => isset( $this->loginpress_settings['pass_strength']['special_char_must'] ) ? $this->loginpress_settings['pass_strength']['special_char_must'] : 'off',
						'integer_no_must'            => isset( $this->loginpress_settings['pass_strength']['integer_no_must'] ) ? $this->loginpress_settings['pass_strength']['integer_no_must'] : 'off',
						'pci_compliance'             => isset( $this->loginpress_settings['enable_pci_compliance'] ) ? $this->loginpress_settings['enable_pci_compliance'] : 'Off',
					),
					'addonState'               => $this->loginpress_get_dashboard_addon_state(),
				)
			);
		}

		/**
		 * Keep build/index.asset.php available for LoginPress Pro dashboard enqueue.
		 *
		 * Pro checks this path before loading its React bundle. After the free
		 * plugin split its build into dashboard.js and settings.js, the legacy
		 * asset file is mirrored from dashboard.asset.php when missing.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_ensure_legacy_react_asset_file() {
			$legacy_asset     = LOGINPRESS_DIR_PATH . 'build/index.asset.php';
			$legacy_script    = LOGINPRESS_DIR_PATH . 'build/index.js';
			$legacy_style     = LOGINPRESS_DIR_PATH . 'build/index.css';
			$legacy_style_rtl = LOGINPRESS_DIR_PATH . 'build/index-rtl.css';
			$dashboard_asset  = LOGINPRESS_DIR_PATH . 'build/dashboard.asset.php';
			$dashboard_script = LOGINPRESS_DIR_PATH . 'build/dashboard.js';
			$dashboard_style  = LOGINPRESS_DIR_PATH . 'build/dashboard.css';
			$dashboard_rtl    = LOGINPRESS_DIR_PATH . 'build/dashboard-rtl.css';

			if ( ! file_exists( $dashboard_asset ) ) {
				return;
			}

			$legacy_files = array(
				$legacy_asset     => $dashboard_asset,
				$legacy_script    => $dashboard_script,
				$legacy_style     => $dashboard_style,
				$legacy_style_rtl => $dashboard_rtl,
			);

			// Read-only installs (immutable containers, locked file permissions): skip the
			// mirror instead of letting copy() raise warnings. The files ship in build/ anyway.
			if ( ! wp_is_writable( LOGINPRESS_DIR_PATH . 'build' ) ) {
				return;
			}

			foreach ( $legacy_files as $legacy_path => $source_path ) {
				if ( file_exists( $legacy_path ) || ! file_exists( $source_path ) ) {
					continue;
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- Build artifact mirror for backward compatibility.
				copy( $source_path, $legacy_path );
			}
		}

		/**
		 * Get Pro addon availability for dashboard widgets.
		 *
		 * @return array
		 * @since 7.0.0
		 * @version 7.0.0
		 */
		private function loginpress_get_dashboard_addon_state() {
			$this->loginpress_ensure_plugin_functions();

			$is_pro_active = $this->loginpress_is_pro_active_for_dashboard();
			$active_addons = array();
			$addons        = get_option( 'loginpress_pro_addons', array() );

			if ( is_array( $addons ) ) {
				foreach ( $addons as $slug => $addon ) {
					if ( $this->loginpress_is_dashboard_addon_active( $slug, $addon ) ) {
						$active_addons[] = $slug;
					}
				}
			}

			$captcha_settings = get_option( 'loginpress_captcha_settings', array() );
			$captcha_enabled  = isset( $captcha_settings['enable_captchas'] )
				&& 'on' === $captcha_settings['enable_captchas'];

			return array(
				'isProActive'    => $is_pro_active,
				'activeAddons'   => array_values( array_unique( $active_addons ) ),
				'captchaEnabled' => $captcha_enabled,
			);
		}

		/**
		 * Whether LoginPress Pro is active for dashboard widgets.
		 *
		 * Intentionally checks plugin-active only (not license activation). Settings and
		 * other Pro surfaces use the same boundary via isProActive; license state is
		 * handled separately (e.g. isLicenseActivated / sticky notice).
		 *
		 * @return bool
		 * @since 7.0.0
		 */
		private function loginpress_is_pro_active_for_dashboard() {
			$this->loginpress_ensure_plugin_functions();

			return class_exists( 'LoginPress_Pro' )
				&& is_plugin_active( 'loginpress-pro/loginpress-pro.php' );
		}

		/**
		 * Whether a Pro addon is active for dashboard widgets.
		 *
		 * @param string               $slug  Addon slug.
		 * @param array<string, mixed> $addon Addon option data.
		 * @return bool
		 * @since 7.0.0
		 */
		private function loginpress_is_dashboard_addon_active( $slug, $addon = array() ) {
			if ( ! empty( $addon['is_active'] ) && filter_var( $addon['is_active'], FILTER_VALIDATE_BOOLEAN ) ) {
				return true;
			}

			$this->loginpress_ensure_plugin_functions();

			$plugin_file = 'loginpress-' . $slug . '/loginpress-' . $slug . '.php';

			return $this->loginpress_is_plugin_file_active( $plugin_file );
		}

		/**
		 * Ensure wp-admin plugin helpers are loaded once per request.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_ensure_plugin_functions() {
			if ( ! function_exists( 'is_plugin_active' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
		}

		/**
		 * Cached is_plugin_active() lookup for dashboard addon checks.
		 *
		 * @param string $plugin_file Plugin basename path.
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_is_plugin_file_active( $plugin_file ) {
			static $cache = array();

			if ( ! isset( $cache[ $plugin_file ] ) ) {
				$cache[ $plugin_file ] = is_plugin_active( $plugin_file );
			}

			return $cache[ $plugin_file ];
		}

		/**
		 * Get dashboard data for widgets
		 *
		 * @return array Dashboard data.
		 * @since 6.0.x
		 */
		private function loginpress_get_dashboard_data() {

			return array(
				'passwordResetSettings' => array(
					'forceReset'    => isset( $this->loginpress_settings['enable_password_reset'] ) ? ( 'on' === $this->loginpress_settings['enable_password_reset'] ) : false,
					'sessionExpire' => isset( $this->loginpress_settings['session_expiration'] ) ? intval( $this->loginpress_settings['session_expiration'] ) : 0,
					'resetRoles'    => isset( $this->loginpress_settings['roles_for_password_reset'] ) ? $this->loginpress_settings['roles_for_password_reset'] : array(),
				),
				'themeSettings'         => array(
					'img'        => $this->loginpress_theme_settings_data(),
					'name'       => $this->loginpress_theme_settings_name(),
					'previewUrl' => $this->loginpress_get_dashboard_login_preview_url(),
				),
			);
		}


		/**
		 * LoginPress Pro Dashboard function for the LoginPress Dashboard class.
		 *
		 * This function is used for displaying the LoginPress Pro dashboard.
		 *
		 * @since 7.0.0
		 */
		public static function loginpress_overview_dashboard() {

			LoginPress_Settings::loginpress_admin_page_header();
			echo '<div class="wrap">';
			echo '<div id="loginpress-dashboard-container"></div>';
			echo '</div>';
		}

		/**
		 * Get a signed URL for embedding the live login page in the dashboard.
		 *
		 * @return string
		 * @since 7.0.0
		 */
		private function loginpress_get_dashboard_login_preview_url() {
			$this->loginpress_ensure_preview_page_exists();

			return add_query_arg(
				array(
					'loginpress_dash_preview'  => '1',
					'loginpress_preview_nonce' => wp_create_nonce( 'loginpress_dashboard_login_preview' ),
				),
				wp_login_url()
			);
		}

		/**
		 * Ensure the LoginPress preview page exists for multisite/customizer flows.
		 *
		 * @return void
		 * @since 7.0.0
		 */
		private function loginpress_ensure_preview_page_exists() {
			$loginpress_obj = loginpress_loader();
			$page           = $loginpress_obj->get_loginpress_page();

			if ( $page && 'trash' !== $page->post_status ) {
				return;
			}

			if ( ! class_exists( 'LoginPress_Page_Create' ) ) {
				require_once LOGINPRESS_DIR_PATH . 'include/class-loginpress-page-create.php';
			}

			$page_creator = new LoginPress_Page_Create();
			$page_creator->loginpress_run_install();
		}

		/**
		 * Get theme settings data for the LoginPress Dashboard.
		 *
		 * @since 7.0.0
		 * @return string The URL of the selected theme settings data.
		 */
		public function loginpress_theme_settings_data() {

			$customizer_preset = loginpress_get_customize_preset();

			$theme_images = array(
				'default1'   => apply_filters( 'loginpress_default_bg', plugins_url( 'img/minimalist.jpg', LOGINPRESS_PLUGIN_BASENAME ) ),
				'minimalist' => apply_filters( 'loginpress_default_bg', plugins_url( 'img/bg-default.jpg', LOGINPRESS_PLUGIN_BASENAME ) ),
				'default2'   => plugins_url( 'loginpress-pro/assets/img/bg2.jpg' ),
				'default3'   => plugins_url( 'loginpress-pro/assets/img/bg3.jpg' ),
				'default4'   => plugins_url( 'loginpress-pro/assets/img/bg4.jpg' ),
				'default5'   => plugins_url( 'loginpress-pro/assets/img/bg5.jpg' ),
				'default6'   => plugins_url( 'loginpress-pro/assets/img/bg6.jpg' ),
				'default7'   => plugins_url( 'loginpress-pro/assets/img/bg7.jpg' ),
				'default8'   => plugins_url( 'loginpress-pro/assets/img/bg8.jpg' ),
				'default9'   => plugins_url( 'loginpress-pro/assets/img/bg9.jpg' ),
				'default10'  => plugins_url( 'loginpress-pro/assets/img/bg10.jpg' ),
				'default11'  => plugins_url( 'loginpress-pro/assets/img/bg11.png' ),
				'default12'  => plugins_url( 'loginpress-pro/assets/img/bg12.jpg' ),
				'default13'  => plugins_url( 'loginpress-pro/assets/img/bg13.jpg' ),
				'default14'  => plugins_url( 'loginpress-pro/assets/img/bg14.jpg' ),
				'default15'  => plugins_url( 'loginpress-pro/assets/img/bg15.jpg' ),
				'default16'  => plugins_url( 'loginpress-pro/assets/img/bg16.jpg' ),
				'default17'  => plugins_url( 'loginpress-pro/assets/img/bg17.jpg' ),
				'default18'  => plugins_url( 'loginpress-pro/assets/img/bg18.jpg' ),
				'default19'  => plugins_url( 'loginpress-pro/assets/img/bg17.jpg' ),
			);

			return isset( $theme_images[ $customizer_preset ] ) ? $theme_images[ $customizer_preset ] : '';
		}

		/**
		 * Get the selected LoginPress theme name for the dashboard widget.
		 *
		 * @return string
		 * @since 7.0.0
		 */
		public function loginpress_theme_settings_name() {
			$customizer_preset = loginpress_get_customize_preset();

			$theme_names = array(
				'default1'   => __( 'Default', 'loginpress' ),
				'minimalist' => __( 'Minimalist', 'loginpress' ),
				'default2'   => __( 'Company', 'loginpress' ),
				'default3'   => __( 'Persona', 'loginpress' ),
				'default4'   => __( 'Corporate', 'loginpress' ),
				'default5'   => __( 'Corporate', 'loginpress' ),
				'default6'   => __( 'Startup', 'loginpress' ),
				'default7'   => __( 'Wedding', 'loginpress' ),
				'default8'   => __( 'Wedding #2', 'loginpress' ),
				'default9'   => __( 'Company', 'loginpress' ),
				'default10'  => __( 'Bikers', 'loginpress' ),
				'default11'  => __( 'Fitness', 'loginpress' ),
				'default12'  => __( 'Shopping', 'loginpress' ),
				'default13'  => __( 'Writers', 'loginpress' ),
				'default14'  => __( 'Persona', 'loginpress' ),
				'default15'  => __( 'Geek', 'loginpress' ),
				'default16'  => __( 'Innovation', 'loginpress' ),
				'default17'  => __( 'Photographers', 'loginpress' ),
				'default18'  => __( 'Animated Wapo', 'loginpress' ),
				'default19'  => __( 'Custom Design', 'loginpress' ),
			);

			if ( isset( $theme_names[ $customizer_preset ] ) ) {
				return $theme_names[ $customizer_preset ];
			}

			return __( 'Default', 'loginpress' );
		}
	}
	$loginpress_dashboard = new LoginPress_Dashboard();
endif;
