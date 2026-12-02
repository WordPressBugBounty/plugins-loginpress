<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * Plugin Name: LoginPress
 * Plugin URI: https://loginpress.pro?utm_source=loginpress-lite&utm_medium=plugin-header&utm_campaign=pro-upgrade&utm_content=plugin-uri
 * Description: LoginPress is the best <code>wp-login</code> Login Page Customizer plugin by <a href="https://wpbrigade.com/?utm_source=loginpress-lite&utm_medium=plugins&utm_campaign=wpbrigade-home&utm_content=WPBrigade-text-link">WPBrigade</a> which allows you to completely change the layout of login, register and forgot password forms.
 * Version: 7.0.0
 * Author: LoginPress
 * Author URI: https://loginpress.pro?utm_source=loginpress-lite&utm_medium=plugin-header&utm_campaign=pro-upgrade&utm_content=author-uri
 * Text Domain: loginpress
 * Domain Path: /languages
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Tested up to: 7.2
 * License: GPLv2 or later
 * GitHub Plugin URI: https://github.com/WPBrigade/loginpress
 *
 * @package loginpress
 * @category Core
 * @author WPBrigade
 *
 * phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Define constants for PHPStan.
if ( ! defined( 'LOGINPRESS_PLUGIN_BASENAME' ) ) {
	define( 'LOGINPRESS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}
if ( ! defined( 'LOGINPRESS_DIR_PATH' ) ) {
	define( 'LOGINPRESS_DIR_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'LOGINPRESS_DIR_URL' ) ) {
	define( 'LOGINPRESS_DIR_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'LOGINPRESS_ROOT_PATH' ) ) {
	define( 'LOGINPRESS_ROOT_PATH', __DIR__ . '/' );
}
if ( ! defined( 'LOGINPRESS_ROOT_FILE' ) ) {
	define( 'LOGINPRESS_ROOT_FILE', __FILE__ );
}
if ( ! defined( 'LOGINPRESS_VERSION' ) ) {
	define( 'LOGINPRESS_VERSION', '7.0.0' );
}
if ( ! defined( 'LOGINPRESS_FEEDBACK_SERVER' ) ) {
	define( 'LOGINPRESS_FEEDBACK_SERVER', 'https://wpbrigade.com/' );
}
if ( ! defined( 'LOGINPRESS_REST_NAMESPACE' ) ) {
	define( 'LOGINPRESS_REST_NAMESPACE', 'loginpress/v1' );
}

if ( ! function_exists( 'loginpress_wpb53407382' ) ) {
	/**
	 * Create a helper function for easy SDK access.
	 *
	 * @version 7.0.0
	 * @return mixed
	 */
	function loginpress_wpb53407382() {
		global $loginpress_wpb53407382;

		if ( ! isset( $loginpress_wpb53407382 ) || ! is_array( $loginpress_wpb53407382 ) ) {
			require_once __DIR__ . '/lib/wpb-sdk/start.php';

			/**
			 * Initialize WPB SDK.
			 *
			 * @phpstan-ignore-next-line
			 */
			$loginpress_wpb53407382 = wpb_sdk_dynamic_init(
				array(
					'id'              => '6',
					'slug'            => 'loginpress',
					'type'            => 'plugin',
					'plugin_file'     => __FILE__,
					'sdk_views_dir'   => __DIR__ . '/lib/wpb-sdk/views',
					'public_key'      => '1|4aOA8EuyIN4pi2miMvC23LLpnHbBZFNki9R9pVmwd673d3c8',
					'secret_key'      => 'sk_b36c525848fee035',
					'is_premium'      => false,
					'has_addons'      => false,
					'has_paid_plans'  => false,
					'optin_user_meta' => array(
						'token'          => '_loginpress_verification_token',
						'email_verified' => '_loginpress_email_verified',
					),
					'optin'           => array(
						'verify_query_arg' => 'loginpress_optin_verify',
						'option_name'      => '_loginpress_optin',
						'settings_page'    => 'loginpress-settings',
						'optin_page'       => 'loginpress-optin',
					),
					'menu'            => array(
						'slug'    => 'loginpress',
						'account' => false,
						'support' => false,
					),
					'settings'        => array(
						'loginpress_customization'       => '',
						'loginpress_setting'             => '',
						'loginpress_addon_active_time'   => '',
						'loginpress_addon_dismiss_1'     => '',
						'loginpress_review_dismiss'      => '',
						'loginpress_active_time'         => '',
						'_loginpress_optin'              => '',
						'_loginpress_welcome_completed'  => '',
						'wpb_sdk_loginpress'             => '',
						'wpb_sdk_loginpress_fallback_verify_token' => '',
						'wpb_sdk_loginpress_initial_log_sent' => '',
						'loginpress_friday_sale_active_time' => '',
						'loginpress_friday_sale_dismiss' => '',
						'loginpress_friday_21_sale_dismiss' => '',
					),
				)
			);
		}

		return $loginpress_wpb53407382;
	}

	loginpress_wpb53407382();
	do_action( 'loginpress_wpb53407382_loaded' );
}

if ( ! class_exists( 'LoginPress' ) ) :
	// REST endpoints moved into a trait to keep main file slimmer.
	require_once plugin_dir_path( __FILE__ ) . 'classes/traits/loginpress-rest-trait.php';

	/**
	 * LoginPress Main Class
	 *
	 * Main LoginPress plugin class.
	 *
	 * @package   LoginPress
	 * @since 1.0.0
	 * @version 7.0.0
	 */
	final class LoginPress {
		use LoginPress_Rest_Trait;

		/**
		 * Plugin version number.
		 *
		 * @var string Current version of the LoginPress plugin.
		 */
		public $version = '7.0.0';

		/**
		 * The single instance of the LoginPress class.
		 *
		 * @var LoginPress|null Singleton instance of the LoginPress class.
		 * @since 1.0.0
		 *
		 * phpcs:disable PSR2.Classes.PropertyDeclaration.Underscore
		 */
		protected static $_instance = null;

		/**
		 * Session data storage.
		 *
		 * @var mixed WordPress session data or null if not set.
		 */
		public $session = null;

		/**
		 * Database query object.
		 *
		 * @var mixed WordPress database query object or null if not set.
		 */
		public $query = null;

		/**
		 * Countries data for forms.
		 *
		 * @var mixed Array of countries data or null if not loaded.
		 */
		public $countries = null;

		/**
		 * Custom password field module (constructor registers hooks).
		 *
		 * @var LoginPress_Custom_Password|null
		 */
		public $custom_password = null;

		/**
		 * Password strength module (constructor registers hooks).
		 *
		 * @var LoginPress_Password_Strength|null
		 */
		public $password_strength = null;

		/**
		 * Force password reset module (constructor registers hooks).
		 *
		 * @var LoginPress_Force_Password_Reset|null
		 */
		public $force_password_reset = null;

		/**
		 * Compatibility helpers (constructor registers hooks).
		 *
		 * @var LoginPress_Compatibility|null
		 */
		public $compatibility = null;

		/**
		 * Addons meta (constructor registers hooks).
		 *
		 * @var LoginPress_Addons_Meta|null
		 */
		public $addons_meta = null;

		/**
		 * Customizer module (constructor registers hooks).
		 *
		 * @var LoginPress_Customizer|null
		 */
		public $customizer = null;

		/**
		 * Welcome screen module.
		 *
		 * @var LoginPress_Welcome_Screen|null
		 */
		public $welcome_screen = null;

		/**
		 * Settings module (constructor registers hooks).
		 *
		 * @var LoginPress_Settings|null
		 */
		public $settings = null;

		/**
		 * Login order module (username/email login preference).
		 *
		 * @var LoginPress_Login_Order|null
		 */
		public $login_order = null;

		/**
		 * Auto-creates the LoginPress page when missing.
		 *
		 * @var LoginPress_Page_Create|null
		 */
		public $loginpress_page_create = null;

		/**
		 * Class Constructor.
		 *
		 * @since 1.0.0
		 * @version 6.0.0
		 * @return void
		 */
		public function __construct() {
			$this->define_constants();
			$this->includes();
			$this->_hooks();
		}

		/**
		 * Define LoginPress Constants.
		 *
		 * @return void
		 */
		private function define_constants() {

			$this->define( 'LOGINPRESS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
			$this->define( 'LOGINPRESS_DIR_PATH', plugin_dir_path( __FILE__ ) );
			$this->define( 'LOGINPRESS_DIR_URL', plugin_dir_url( __FILE__ ) );
			$this->define( 'LOGINPRESS_ROOT_PATH', __DIR__ . '/' );
			$this->define( 'LOGINPRESS_ROOT_FILE', __FILE__ );
			$this->define( 'LOGINPRESS_VERSION', $this->version );
			$this->define( 'LOGINPRESS_FEEDBACK_SERVER', 'https://wpbrigade.com/' );
			$this->define( 'LOGINPRESS_REST_NAMESPACE', 'loginpress/v1' );
		}

		/**
		 * Include required core files used in admin and on the frontend.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @return void
		 */
		public function includes() {

			include_once LOGINPRESS_DIR_PATH . 'include/loginpress-utilities.php';
			include_once LOGINPRESS_DIR_PATH . 'include/class-loginpress-compatibility.php';
			$this->compatibility = new LoginPress_Compatibility();
			include_once LOGINPRESS_DIR_PATH . 'include/class-loginpress-domains.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/customizer/class-loginpress-customizer.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-setup.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-ajax.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-welcome-screen.php';
			$this->welcome_screen = new LoginPress_Welcome_Screen();
			$this->welcome_screen->loginpress_welcome_init();
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-developer-hooks.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-notifications.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-dashboard.php';
			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-error-logger.php';
			// Load early so addons_options_array() can hook `init` to sync new addons (meta was previously loaded only on Add-ons page, after init). since 6.3.0.
			require_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-addons-meta.php';
			$this->addons_meta = new LoginPress_Addons_Meta();
			if ( is_multisite() ) {
				require_once LOGINPRESS_DIR_PATH . 'include/class-loginpress-theme-template.php';
			}

			$loginpress_setting = get_option( 'loginpress_setting' );

			$loginpress_privacy_policy = isset( $loginpress_setting['enable_privacy_policy'] ) ? $loginpress_setting['enable_privacy_policy'] : 'off';
			if ( 'off' !== $loginpress_privacy_policy ) {
				include_once LOGINPRESS_DIR_PATH . 'include/privacy-policy.php';
			}

			$login_with_email = isset( $loginpress_setting['login_order'] ) ? $loginpress_setting['login_order'] : 'default';
			if ( 'default' !== $login_with_email ) {
				include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-login-order.php';
				$this->login_order = new LoginPress_Login_Order();
			}

			$enable_reg_pass_field = isset( $loginpress_setting['enable_reg_pass_field'] ) ? $loginpress_setting['enable_reg_pass_field'] : 'off';
			if ( 'off' !== $enable_reg_pass_field ) {
				include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-custom-password.php';
				$this->custom_password = new LoginPress_Custom_Password();
			}

			// Evaluated on every load so the one-time flag reflects the settings at upgrade time. since 7.0.0.
			$pass_strength_legacy = loginpress_pass_strength_legacy_mode( $loginpress_setting );
			$enable_pass_strength = isset( $loginpress_setting['enable_pass_strength'] ) ? $loginpress_setting['enable_pass_strength'] : 'off';
			if ( 'off' !== $enable_pass_strength ) {
				// Always define the class: Pro widgets call its static hint helper.
				include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-password-strength.php';
				// Sites upgraded from 6.x with Custom Password Fields off keep the 6.x scope.
				if ( 'off' !== $enable_reg_pass_field || ! $pass_strength_legacy ) {
					$this->password_strength = new LoginPress_Password_Strength();
				}
			}
			$loginpress_password_reset_time_limit = isset( $loginpress_setting['loginpress_password_reset_time_limit'] ) ? $loginpress_setting['loginpress_password_reset_time_limit'] : 'off';
			if ( 'off' !== $loginpress_password_reset_time_limit ) {
				include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-force-password-reset.php';
				$this->force_password_reset = new LoginPress_Force_Password_Reset();
			}
		}

		/**
		 * Hook into actions and filters
		 *
		 * @since  1.0.0
		 * @version 7.0.0
		 * @return void
		 *
		 * phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
		 */
		private function _hooks() {
			add_action( 'rest_api_init', array( $this, 'loginpress_register_routes' ) );
			add_action( 'admin_menu', array( $this, 'register_options_page' ) );
			add_action( 'init', array( $this, 'textdomain' ) );
			add_filter( 'get_pages', array( $this, 'loginpress_exclude_page_from_pages' ) );
			add_filter( 'render_block_core/navigation-link', array( $this, 'loginpress_hide_navigation_link' ), 10, 2 );
			add_filter( 'wp_nav_menu_objects', array( $this, 'loginpress_exclude_page_from_nav_menu' ) );
			add_filter( 'wp_list_pages_excludes', array( $this, 'loginpress_exclude_page_from_list_pages' ) );
			add_filter( 'plugin_row_meta', array( $this, '_row_meta' ), 10, 2 );
			add_action( 'admin_enqueue_scripts', array( $this, '_admin_scripts' ) );
			add_filter( 'plugin_action_links', array( $this, 'loginpress_action_links' ), 10, 2 );
			add_action( 'admin_init', array( $this, 'redirect_optin' ) );
			add_filter( 'auth_cookie_expiration', array( $this, '_change_auth_cookie_expiration' ), 10, 2 );
			add_action( 'wp_wpb_sdk_after_uninstall', array( $this, 'plugin_uninstallation' ) );
			if ( is_multisite() ) {
				add_action( 'admin_init', array( $this, 'redirect_loginpress_edit_page' ) );
				add_action( 'admin_init', array( $this, 'check_loginpress_page' ) );
				// Makes sure the plugin is defined before trying to use it.
				if ( ! function_exists( 'is_plugin_active_for_network' ) || ! function_exists( 'is_plugin_active' ) ) {
					/**
					 * Include plugin functions.
					 *
					 * @phpstan-ignore-next-line
					 */
					require_once ABSPATH . '/wp-admin/includes/plugin.php';
					if ( is_plugin_active_for_network( 'wordpress-seo/wp-seo.php' ) ) {
						/**
						 * This filters the ID of the page/post which you want to remove from the sitemap XML.
						 *
						 * @since 1.5.14
						 *
						 * @documentation https://developer.yoast.com/features/xml-sitemaps/api/
						 */
						add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( $this, 'loginpress_exclude_from_sitemap' ) );
					}
				}
			}
			add_filter( 'wpb_sdk_optin_logo_url_loginpress', array( $this, 'loginpress_sdk_optin_form_logo_url' ) );
		}

		/**
		 * Get the LoginPress page ID.
		 *
		 * @since 7.0.0
		 * @return int
		 */
		public function loginpress_get_customizer_page_id() {
			$settings = get_option( 'loginpress_setting', array() );
			return isset( $settings['loginpress_page'] ) ? absint( $settings['loginpress_page'] ) : 0;
		}

		/**
		 * Check if the LoginPress page should be hidden on this request.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		public function loginpress_should_hide_page() {
			if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_customize_preview() ) {
				return false;
			}

			return (bool) $this->loginpress_get_customizer_page_id();
		}

		/**
		 * Remove the LoginPress page from frontend page lists (block themes).
		 *
		 * Runs on get_pages() so the Page List block (block themes) also hides the page.
		 *
		 * @since 7.0.0
		 * @param WP_Post[] $pages List of page objects.
		 * @return WP_Post[] Pages without the LoginPress page.
		 */
		public function loginpress_exclude_page_from_pages( $pages ) {
			if ( ! $this->loginpress_should_hide_page() ) {
				return $pages;
			}

			$page_id = $this->loginpress_get_customizer_page_id();

			if ( ! $page_id ) {
				return $pages;
			}

			foreach ( $pages as $key => $page ) {
				if ( $page_id === (int) $page->ID ) {
					unset( $pages[ $key ] );
				}
			}

			return array_values( $pages );
		}

		/**
		 * Hide the LoginPress page from the frontend navigation block (link and submenu).
		 *
		 * @since 7.0.0
		 * @param string $block_content Rendered block HTML.
		 * @param array  $block         Parsed block data.
		 * @return string Empty string for the LoginPress page link, otherwise the original HTML.
		 */
		public function loginpress_hide_navigation_link( $block_content, $block ) {
			if ( ! $this->loginpress_should_hide_page() ) {
				return $block_content;
			}

			$page_id = $this->loginpress_get_customizer_page_id();
			$link_id = isset( $block['attrs']['id'] ) ? absint( $block['attrs']['id'] ) : 0;
			$kind    = $block['attrs']['kind'] ?? '';
			$type    = $block['attrs']['type'] ?? '';

			if ( 'post-type' !== $kind || 'page' !== $type ) {
				return $block_content;
			}

			if ( $page_id && $page_id === $link_id ) {
				return '';
			}

			return $block_content;
		}

		/**
		 * Remove the LoginPress page from classic nav menus.
		 *
		 * @since 7.0.0
		 * @param array $items Menu items.
		 * @return array
		 */
		public function loginpress_exclude_page_from_nav_menu( $items ) {
			if ( ! $this->loginpress_should_hide_page() ) {
				return $items;
			}

			$page_id = $this->loginpress_get_customizer_page_id();

			foreach ( $items as $key => $item ) {
				if ( 'page' === $item->object && $page_id === (int) $item->object_id ) {
					unset( $items[ $key ] );
				}
			}

			return $items;
		}

		/**
		 * Exclude the LoginPress page from wp_list_pages().
		 *
		 * @since 7.0.0
		 * @param array $exclude_array Page IDs to exclude.
		 * @return array
		 */
		public function loginpress_exclude_page_from_list_pages( $exclude_array ) {
			if ( ! $this->loginpress_should_hide_page() ) {
				return $exclude_array;
			}

			$exclude_array[] = $this->loginpress_get_customizer_page_id();

			return $exclude_array;
		}

		/**
		 * Callback function to exclude LoginPress page from sitemap.
		 *
		 * @return array<int>|false Exclude page/s or post/s.
		 * @since 1.5.14
		 * @version 1.6.3
		 */
		public function loginpress_exclude_from_sitemap() {

			$page = get_page_by_path( 'loginpress' );
			if ( is_object( $page ) ) {
				// This is used as a filter callback, so we need to return the array
				// even though the action expects void return.
				return array( $page->ID );
			}
			return false;
		}

		/**
		 * Redirect to Optin page.
		 *
		 * @since 1.0.15
		 * @version 7.0.0
		 * @return void
		 */
		public function redirect_optin() {
			LoginPress_Welcome_Screen::loginpress_maybe_redirect_welcome();
		}

		/**
		 * Main Instance.
		 *
		 * @since 1.0.0
		 * @static
		 * @see loginpress_loader()
		 * @return LoginPress instance
		 */
		public static function instance() {
			if ( is_null( self::$_instance ) ) {
				self::$_instance = new self();
			}
			return self::$_instance;
		}

		/**
		 * Load Languages.
		 *
		 * @since 1.0.0
		 * @return void
		 */
		public function textdomain() {

			$plugin_dir = dirname( plugin_basename( __FILE__ ) );
			load_plugin_textdomain( 'loginpress', false, $plugin_dir . '/languages/' );
		}

		/**
		 * Define constant if not already set.
		 *
		 * @param string      $name  The constant name to define.
		 * @param string|bool $value The constant value to set.
		 * @return void
		 */
		private function define( $name, $value ) {
			if ( ! defined( $name ) ) {
				define( $name, $value );
			}
		}

		/**
		 * Init WPBrigade when WordPress Initializes.
		 *
		 * @return void
		 */
		public function init() {
			// Before init action.
		}

		/**
		 * Create LoginPress Page Template.
		 *
		 * @since 1.1.3
		 * @version 7.0.0
		 * @return void
		 */
		public function check_loginpress_page() {

			// Retrieve the LoginPress admin page option, that was created during the activation process.
			$option = $this->get_loginpress_page();

			include_once LOGINPRESS_DIR_PATH . 'include/class-loginpress-page-create.php';
			// Retrieve the status of the page, if the option is available.
			if ( $option ) {
				$page   = get_post( $option );
				$status = $page ? $page->post_status : null;
			} else {
				$status = null;
			}

			// Check the status of the page. Let's fix it, if the page is missing or in the trash.
			if ( empty( $status ) || 'trash' === $status ) {
				$this->loginpress_page_create = new LoginPress_Page_Create();
			}
		}

		/**
		 * Function for redirect the LoginPress page on editing.
		 *
		 * @since 1.1.3
		 * @return void
		 */
		public function redirect_loginpress_edit_page() {
			global $pagenow;

			$page = $this->get_loginpress_page();

			if ( ! $page ) {
				return;
			}

			$page_url = get_permalink( $page );
			$page_id  = $page->ID;

			// Generate the redirect url.
			$url = add_query_arg(
				array(
					'autofocus[panel]' => 'loginpress_panel',
					'url'              => rawurlencode( $page_url ? $page_url : '' ),
				),
				admin_url( 'customize.php' )
			);

			// Check current admin page (read-only GET `post` compare for redirect).
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			if ( 'post.php' === $pagenow && isset( $_GET['post'] ) && absint( wp_unslash( $_GET['post'] ) ) === $page_id ) {
				wp_safe_redirect( $url );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Add new page in Appearance to customize Login Page.
		 *
		 * @version 3.0.0
		 * @return void
		 */
		public function register_options_page() {

			add_submenu_page( 'LoginPress', __( 'Activate', 'loginpress' ), __( 'Activate', 'loginpress' ), 'manage_options', 'loginpress-optin', array( $this, 'render_optin' ) );

			add_theme_page( __( 'LoginPress', 'loginpress' ), __( 'LoginPress', 'loginpress' ), 'manage_options', 'abw', '__return_null' );
		}


		/**
		 * Show Opt-in Page.
		 *
		 * @since 1.0.15
		 * @version 7.0.0
		 * @return void
		 */
		public function render_optin() {
			if ( function_exists( 'wpb_sdk_render_optin_form' ) ) {
				wpb_sdk_render_optin_form( 'loginpress' );
			}
		}

		/**
		 * Session Expiration.
		 *
		 * @since 1.0.18
		 * @version 7.0.0
		 * @param int $expiration Default expiration time in seconds.
		 * @param int $user_id    User ID.
		 * @return int Modified expiration time in seconds.
		 */
		public function _change_auth_cookie_expiration( $expiration, $user_id ) {
			$loginpress_setting = get_option( 'loginpress_setting' );
			$expiration_time    = isset( $loginpress_setting['session_expiration'] ) ? absint( $loginpress_setting['session_expiration'] ) : 0;
			$expiration_max     = loginpress_session_expiration_max();

			if ( $expiration_time > $expiration_max ) {
				$expiration_time = $expiration_max;
			}

			/**
			 * Return the WordPress default $expiration time if LoginPress Session Expiration time set 0 or empty.
			 *
			 * @since 1.0.18
			 */
			// @phpstan-ignore-next-line
			if ( empty( $expiration_time ) || '0' === $expiration_time ) {
				return $expiration;
			}

			/**
			 * $filter_role Use filter `loginpress_exclude_role_session` for return the role.
			 * By default it's false and $expiration time will apply on all user.
			 *
			 * @return string|array|false role name.
			 * @since 1.3.2
			 */
			$filter_role = apply_filters( 'loginpress_exclude_role_session', false );

			if ( $this->loginpress_user_excluded_from_session_expiration( $filter_role, $user_id ) ) {
				return $expiration;
			}

			// Convert Duration (minutes) of the expiration period in seconds.
			return $expiration_time * 60;
		}

		/**
		 * Whether the user role is excluded from LoginPress session expiration.
		 *
		 * @since 7.0.0
		 * @param string|array|false $filter_role Role name, list of roles, or false.
		 * @param int                $user_id     User ID.
		 * @return bool
		 */
		private function loginpress_user_excluded_from_session_expiration( $filter_role, $user_id ) {
			if ( ! $filter_role ) {
				return false;
			}

			$user_data = get_userdata( $user_id );
			if ( ! $user_data ) {
				return true;
			}

			$user_roles = $user_data->roles;

			if ( is_array( $filter_role ) ) {
				foreach ( $filter_role as $role ) {
					if ( in_array( $role, $user_roles, true ) ) {
						return true;
					}
				}
				return false;
			}

			return in_array( $filter_role, $user_roles, true );
		}

		/**
		 * Load JS or CSS files at admin side and enqueue them.
		 *
		 * phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
		 *
		 * @version 7.0.0
		 * @param string $hook The current admin page hook identifier.
		 * @return void
		 */
		public function _admin_scripts( $hook ) {
			if ( 'loginpress_page_loginpress-settings' === $hook ) {
				$this->loginpress_enqueue_youtube_api();
			}

			$should_load = $this->loginpress_should_load_admin_assets( $hook );
			$pro_loaded  = class_exists( 'LoginPress_Pro' );
			// The Dashboard has its own bundle and Free adds nothing to users.php; there the
			// settings bundle only hosts Pro's React (which depends on it) and license notices.
			$pro_host_hook = in_array( $hook, array( 'toplevel_page_loginpress-dashboard', 'users.php' ), true );
			$react_load    = $pro_host_hook ? $pro_loaded : $should_load;

			if ( $react_load ) {
				$this->loginpress_enqueue_react_settings( $hook );
			}
			if ( $should_load || $react_load ) {
				$this->loginpress_enqueue_admin_page_assets( $hook );
			}

			wp_enqueue_script( 'lp_outside_plugin_admin', loginpress_get_asset_url( 'js/outside-plugin-admin.js' ), array(), loginpress_get_asset_version( 'js/outside-plugin-admin.js' ), false );
		}

		/**
		 * Enqueue YouTube iframe API and pause-other-videos inline script.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_enqueue_youtube_api() {
			wp_enqueue_script( 'youtube-api', 'https://www.youtube.com/iframe_api', array(), LOGINPRESS_VERSION, true );

			$js_code = '
			var ytPlayers = {};

			function onYouTubeIframeAPIReady() {
				var iframes = document.querySelectorAll("iframe.loginPress-feature-video");

				Array.prototype.forEach.call(iframes, function(iframe) {
					// Assign a unique ID if not present
					if (!iframe.id) {
						iframe.id = "yt-player-" + Math.random().toString(36).substring(2, 15);
					}

					var id = iframe.id;

					ytPlayers[id] = new YT.Player(id, {
						events: {
						"onStateChange": function(event) {
							handleStateChange(event, id);
						}
					}
				});
			});
		}

		function handleStateChange(event, currentId) {
			if (event.data === YT.PlayerState.PLAYING) {
				for (var id in ytPlayers) {
					if (ytPlayers.hasOwnProperty(id) && id !== currentId) {
						var player = ytPlayers[id];
						if (typeof player.pauseVideo === "function") {
							player.pauseVideo();
						}
					}
				}
			}
		}
		';

			wp_add_inline_script( 'youtube-api', $js_code );
		}

		/**
		 * Whether the current admin hook should load LoginPress admin assets.
		 *
		 * @since 7.0.0
		 * @param string $hook Current admin page hook.
		 * @return bool
		 */
		private function loginpress_should_load_admin_assets( $hook ) {
			$hooks = array(
				'loginpress_page_loginpress-settings',
				'toplevel_page_loginpress-dashboard',
				'loginpress_page_loginpress-addons',
				'loginpress_page_loginpress-help',
				'loginpress_page_loginpress-import-export',
				'loginpress_page_loginpress-license',
				'admin_page_loginpress-optin',
			);

			return in_array( $hook, $hooks, true );
		}

		/**
		 * Register and localize the React settings bundle.
		 *
		 * @since 7.0.0
		 * @param string $hook Current admin page hook.
		 * @return void
		 */
		private function loginpress_enqueue_react_settings( $hook ) {
			$asset_file = LOGINPRESS_DIR_PATH . 'build/settings.asset.php';
			$asset      = file_exists( $asset_file ) ? require $asset_file : array(
				'dependencies' => array( 'wp-element', 'wp-i18n', 'wp-api-fetch' ),
				'version'      => LOGINPRESS_VERSION,
			);

			wp_register_script(
				'loginpress-react-settings',
				LOGINPRESS_DIR_URL . 'build/settings.js',
				$asset['dependencies'],
				$asset['version'],
				true
			);

			wp_enqueue_script( 'loginpress-react-settings' );
			wp_enqueue_style(
				'loginpress_style_react',
				plugins_url( 'build/settings.css', __FILE__ ),
				array(),
				$asset['version']
			);
			wp_style_add_data( 'loginpress_style_react', 'rtl', 'replace' );

			wp_set_script_translations( 'loginpress-react-settings', 'loginpress', LOGINPRESS_DIR_PATH . 'languages' );

			wp_localize_script(
				'loginpress-react-settings',
				'loginpressReactData',
				$this->loginpress_build_react_localize_data( $hook )
			);

			loginpress_enqueue_pro_settings_compat( $hook );
		}

		/**
		 * Build localize data for the React settings script.
		 *
		 * @since 7.0.0
		 * @param string $hook Current admin page hook.
		 * @return array<string, mixed>
		 */
		private function loginpress_build_react_localize_data( $hook ) {
			$is_pro_active        = is_plugin_active( 'loginpress-pro/loginpress-pro.php' );
			$is_license_activated = false;
			if ( $is_pro_active && class_exists( 'LoginPress_Pro' ) && is_callable( array( 'LoginPress_Pro', 'is_activated' ) ) ) {
				$is_license_activated = LoginPress_Pro::is_activated();
			}

			$license_tab_url = admin_url( 'admin.php?page=loginpress-settings&tab=loginpress_pro_license' );

			/**
			 * Filters the purchase / pricing URL in the license sticky notice.
			 *
			 * @since 6.2.3
			 *
			 * @param string $url Pricing page URL.
			 */
			$purchase_license_url = apply_filters(
				'loginpress_license_sticky_purchase_url',
				'https://loginpress.pro/pricing/?utm_source=loginpress-pro&utm_medium=license-sticky-notice&utm_campaign=pro-upgrade&utm_content=Purchase+New+License'
			);

			$active_addons = $is_pro_active ? loginpress_get_pro_active_addon_slugs() : array();
			$hidelogin     = get_option( 'loginpress_hidelogin' );

			$react_data = array(
				'ajaxUrl'                 => admin_url( 'admin-ajax.php' ),
				'isProActive'             => $is_pro_active,
				// Force Login must show visitors the login page, which reveals a Hide Login slug.
				'hideLoginSlugSet'        => in_array( 'hide-login', (array) $active_addons, true ) && is_array( $hidelogin ) && ! empty( $hidelogin['rename_login_slug'] ),
				'proxyHeadersDetected'    => loginpress_proxy_headers_detected(),
				'proxyTrustOverridden'    => $is_pro_active && loginpress_trust_proxy_headers() !== ( 'on' === loginpress_get_saved_proxy_trust() ),
				'activeAddons'            => $active_addons,
				'isLicenseActivated'      => $is_license_activated,
				'licenseTabUrl'           => esc_url( $license_tab_url ),
				'purchaseLicenseUrl'      => esc_url( $purchase_license_url ),
				'licenseStickyInCore'     => true,
				'wp_login_url'            => wp_login_url(),
				'language_switcher'       => ! empty( get_available_languages() ),
				'sessionExpirationMax'    => loginpress_session_expiration_max(),
				'showRegisterFieldsAddon' => LoginPress_Addons_Meta::loginpress_show_register_fields_addon_ui(),
				'usersCanRegister'        => (bool) get_option( 'users_can_register' ),
				'generalSettingsUrl'      => esc_url( admin_url( 'options-general.php' ) ),
			);

			if ( 'loginpress_page_loginpress-addons' === $hook && loginpress_addons_react() ) {
				require_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-addons.php';
				$loginpress_addons_boot = new LoginPress_Addons();
				/**
				 * Ignore next line for PHPStan analysis.
				 *
				 * @phpstan-ignore-next-line
				 */
				$loginpress_addons_boot->addons_array_construct();
				/**
				 * Ignore next line for PHPStan analysis.
				 *
				 * @phpstan-ignore-next-line
				 */
				$react_data['addonsPage'] = $loginpress_addons_boot->get_addons_page_config();
			}

			return $react_data;
		}

		/**
		 * Enqueue classic admin CSS/JS for LoginPress screens.
		 *
		 * @since 7.0.0
		 * @param string $hook Current admin page hook.
		 * @return void
		 */
		private function loginpress_enqueue_admin_page_assets( $hook ) {
			loginpress_enqueue_style_asset( 'loginpress_style', 'css/style.css' );
			loginpress_enqueue_script_asset( 'loginpress_js', 'js/admin-custom.js', array(), false );

			$loginpress_localize = array(
				'plugin_url'            => plugins_url(),
				'localize_translations' => array(
					_x( 'Name', 'Login Redirect Roles', 'loginpress' ),
				),
				'help_nonce'            => wp_create_nonce( 'loginpress-log-nonce' ),
			);

			wp_localize_script( 'loginpress_js', 'loginpress_script', $loginpress_localize );

			if ( function_exists( 'loginpress_addons_react' ) && loginpress_addons_react() && 'loginpress_page_loginpress-addons' === $hook ) {
				$loginpress_addons_notice_move = 'document.addEventListener( "DOMContentLoaded", function () {'
					. 'var notices = document.querySelectorAll( ".notice:not(.loginpress-notice)" );'
					. 'var container = document.getElementById( "loginpress-notices-container" );'
					. 'if ( ! container ) { return; }'
					. 'notices.forEach( function ( notice ) { container.appendChild( notice ); } );'
					. '} );';
				wp_add_inline_script( 'loginpress_js', $loginpress_addons_notice_move );
			}
		}

		/**
		 * Add rating icon on plugins page.
		 *
		 * @since 1.0.9
		 * @version 1.1.22
		 * @param array<string> $meta_fields Array of existing meta fields.
		 * @param string        $file        Plugin file path.
		 * @return array<string> Modified meta fields array.
		 *
		 * phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
		 */
		public function _row_meta( $meta_fields, $file ) {

			if ( 'loginpress/loginpress.php' !== $file ) {
				return $meta_fields;
			}

			echo '<style>.loginpress-rate-stars { display: inline-block; color: #ffb900; position: relative; top: 3px; }.loginpress-rate-stars svg{ fill:#ffb900; } .loginpress-rate-stars svg:hover{ fill:#ffb900 } .loginpress-rate-stars svg:hover ~ svg{ fill:none; } </style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			$plugin_rate   = 'https://wordpress.org/support/plugin/loginpress/reviews/?rate=5#rate-response';
			$plugin_filter = 'https://wordpress.org/support/plugin/loginpress/reviews/?filter=5';
			$svg_xmlns     = 'https://www.w3.org/2000/svg';
			$svg_icon      = '';

			for ( $i = 0; $i < 5; $i++ ) {
				$svg_icon .= "<svg xmlns='" . esc_url( $svg_xmlns ) . "' width='15' height='15' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' class='feather feather-star'><polygon points='12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2'/></svg>";
			}

			// Set icon for thumbs up.
			$meta_fields[] = '<a href="' . esc_url( $plugin_filter ) . '" target="_blank"><span class="dashicons dashicons-thumbs-up"></span>' . esc_html__( 'Vote!', 'loginpress' ) . '</a>';

			// Set icon for 5-star reviews, v1.1.22.
			$meta_fields[] = "<a href='" . esc_url( $plugin_rate ) . "' target='_blank' title='" . esc_html__( 'Rate', 'loginpress' ) . "'><i class='loginpress-rate-stars'>" . $svg_icon . '</i></a>';

			return $meta_fields;
		}

		/**
		 * Plugin activation.
		 *
		 * @since  1.0.15
		 * @version 7.0.0
		 * @return void
		 */
		public static function plugin_activation() {

			include_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-error-logger.php';
			loginpress_schedule_error_log_cleanup();

			$loginpress_key     = get_option( 'loginpress_customization' );
			$loginpress_setting = get_option( 'loginpress_setting' );

			// Create a key 'loginpress_customization' with empty array.
			if ( ! $loginpress_key ) {
				update_option( 'loginpress_customization', array() );
			}

			// Create a key 'loginpress_setting' with empty array.
			if ( ! $loginpress_setting ) {
				update_option( 'loginpress_setting', array() );
			}
		}

		/**
		 * Plugin deactivation: stop the error log cleanup cron.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public static function plugin_deactivation() {
			wp_clear_scheduled_hook( 'loginpress_cleanup_error_logs' );
		}

		/**
		 * Plugin uninstallation callback for the shared WPB SDK action.
		 *
		 * Only cleans LoginPress data when LoginPress itself is uninstalled —
		 * other WPBrigade products fire the same action with their own slug.
		 *
		 * @param string $slug Uninstalling product slug from the SDK.
		 * @return void
		 */
		public function plugin_uninstallation( $slug = '' ) {
			if ( 'loginpress' !== $slug ) {
				return;
			}

			include_once LOGINPRESS_DIR_PATH . 'include/uninstall.php';
		}


		/**
		 * Pull the LoginPress page from options.
		 *
		 * @since 1.1.3
		 * @version 7.0.0
		 * @access public
		 * @return mixed
		 */
		public function get_loginpress_page() {

			$loginpress_setting = get_option( 'loginpress_setting', array() );
			if ( ! is_array( $loginpress_setting ) && empty( $loginpress_setting ) ) {
				$loginpress_setting = array();
			}

			return array_key_exists( 'loginpress_page', $loginpress_setting )
				? get_post( $loginpress_setting['loginpress_page'] )
				: false;
		}

		/**
		 * LoginPress SDK Optin Form Logo URL.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		public function loginpress_sdk_optin_form_logo_url() {
			return plugins_url( 'img/loginpress-optin-logo.svg', __FILE__ );
		}
	} // End Of Class.
endif;


/**
 * Returns the main instance of WP to prevent the need to use globals.
 *
 * @since  1.0.0
 * @return LoginPress
 */
function loginpress_loader() {
	return LoginPress::instance();
}

// Call the function and boot Customizer / Settings.
$loginpress_loader_instance             = loginpress_loader();
$loginpress_loader_instance->customizer = new LoginPress_Customizer();
$loginpress_loader_instance->settings   = new LoginPress_Settings();

/**
* Create the Object of Remote Notification.
*
* @since  1.0.9
*/
if ( ! class_exists( 'TAV_Remote_Notification_Client' ) ) {
	require_once LOGINPRESS_ROOT_PATH . 'include/class-remote-notification-client.php';
}
$notification = new TAV_Remote_Notification_Client( 125, '16765c0902705d62', 'https://wpbrigade.com?post_type=notification' );

register_activation_hook( __FILE__, array( 'LoginPress', 'plugin_activation' ) );
register_deactivation_hook( __FILE__, array( 'LoginPress', 'plugin_deactivation' ) );
