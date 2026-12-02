<?php
/**
 * LoginPress Utilities
 *
 * @package loginpress
 * @since 6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Active LoginPress Pro addon slugs from the Pro options table.
 *
 * @since 7.0.0
 *
 * @return string[]
 */
function loginpress_get_pro_active_addon_slugs() {
	$addons = get_option( 'loginpress_pro_addons', array() );
	if ( ! is_array( $addons ) || empty( $addons ) ) {
		return array();
	}

	$active = array();
	foreach ( $addons as $slug => $addon ) {
		if ( empty( $addon['is_active'] ) ) {
			continue;
		}
		if ( is_string( $slug ) && '' !== $slug ) {
			$active[] = $slug;
		}
	}

	return array_values( array_unique( $active ) );
}

/**
 * Enqueue Pro React settings bundle when Pro only hooks the legacy toplevel slug.
 *
 * @since 7.0.0
 *
 * @return void
 */
function loginpress_enqueue_pro_react_compat() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) ) {
		return;
	}

	if (
		! defined( 'LOGINPRESS_PRO_VERSION' )
		|| ! defined( 'LOGINPRESS_PRO_DIR_PATH' )
		|| ! defined( 'LOGINPRESS_PRO_DIR_URL' )
	) {
		return;
	}

	if ( version_compare( LOGINPRESS_PRO_VERSION, '6.0.0', '<' ) ) {
		return;
	}

	if ( wp_script_is( 'loginpress-pro-react-script', 'enqueued' ) || wp_script_is( 'loginpress-pro-react-script', 'done' ) ) {
		return;
	}

	$asset_file = LOGINPRESS_PRO_DIR_PATH . 'build/index.asset.php';
	if ( ! file_exists( $asset_file ) ) {
		return;
	}

	$asset = function_exists( 'loginpress_pro_get_build_index_asset' )
		? loginpress_pro_get_build_index_asset()
		: require $asset_file;
	$deps  = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
		? $asset['dependencies']
		: array();

	if ( ! in_array( 'loginpress-react-settings', $deps, true ) ) {
		$deps[] = 'loginpress-react-settings';
	}

	if (
		wp_script_is( 'loginpress_integration', 'enqueued' )
		&& ! in_array( 'loginpress_integration', $deps, true )
	) {
		$deps[] = 'loginpress_integration';
	}

	if (
		wp_script_is( 'loginpress-integration-data', 'enqueued' )
		&& ! in_array( 'loginpress-integration-data', $deps, true )
	) {
		$deps[] = 'loginpress-integration-data';
	}

	wp_enqueue_script(
		'loginpress-pro-react-script',
		LOGINPRESS_PRO_DIR_URL . 'build/index.js',
		$deps,
		LOGINPRESS_PRO_VERSION,
		true
	);

	wp_set_script_translations(
		'loginpress-pro-react-script',
		'loginpress-pro',
		LOGINPRESS_PRO_DIR_PATH . 'languages'
	);

	wp_enqueue_style(
		'loginpress_pro_style_react',
		LOGINPRESS_PRO_DIR_URL . 'build/index.css',
		array(),
		LOGINPRESS_PRO_VERSION
	);
}

/**
 * Whether Pro legacy admin assets were enqueued for the current screen.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_pro_legacy_admin_assets_loaded() {
	return wp_script_is( 'loginpress-all-addons', 'enqueued' )
		|| wp_script_is( 'loginpress-all-addons', 'done' )
		|| wp_script_is( 'loginpress-admin-action', 'enqueued' )
		|| wp_script_is( 'loginpress-admin-action', 'done' )
		|| wp_script_is( 'main-js', 'enqueued' )
		|| wp_script_is( 'main-js', 'done' );
}

/**
 * Whether Pro already enqueued the React settings stack for this request.
 *
 * Used to avoid forcing legacy jQuery addon bundles when Pro (develop+) loads natively.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_pro_react_settings_assets_loaded() {
	$react = wp_script_is( 'loginpress-pro-react-script', 'enqueued' )
		|| wp_script_is( 'loginpress-pro-react-script', 'done' );
	$style = wp_style_is( 'loginpress_pro_style_react', 'enqueued' )
		|| wp_style_is( 'loginpress_pro_style_react', 'done' );

	return $react && $style;
}

/**
 * Admin hooks where Free loads the React settings bundle.
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return bool
 */
function loginpress_is_loginpress_react_admin_hook( $hook ) {
	static $hooks = array(
		'loginpress_page_loginpress-settings',
		'toplevel_page_loginpress-dashboard',
		'loginpress_page_loginpress-addons',
		'loginpress_page_loginpress-help',
		'loginpress_page_loginpress-import-export',
		'loginpress_page_loginpress-license',
		'admin_page_loginpress-optin',
		'toplevel_page_loginpress-settings',
	);

	return is_string( $hook ) && in_array( $hook, $hooks, true );
}

/**
 * Settings screen hooks (Pro addon assets target these or the legacy toplevel slug).
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return bool
 */
function loginpress_is_loginpress_settings_admin_hook( $hook ) {
	static $hooks = array(
		'loginpress_page_loginpress-settings',
		'toplevel_page_loginpress-settings',
	);

	return is_string( $hook ) && in_array( $hook, $hooks, true );
}

/**
 * Whether to invoke a Pro addon admin_enqueue_scripts callback with the legacy hook.
 *
 * @since 7.0.0
 *
 * @param object $callback_object Callback object.
 * @param string $method          Callback method name.
 * @return bool
 */
function loginpress_should_invoke_pro_addon_admin_callback( $callback_object, $method ) {
	if ( ! is_object( $callback_object ) || ! is_string( $method ) || '' === $method ) {
		return false;
	}

	if ( $callback_object instanceof LoginPress_Pro ) {
		return false;
	}

	if ( class_exists( 'LoginPress_Pro_Init', false ) && $callback_object instanceof LoginPress_Pro_Init ) {
		return false;
	}

	if ( class_exists( 'LoginPress_Integration', false ) && $callback_object instanceof LoginPress_Integration ) {
		return false;
	}

	$class = get_class( $callback_object );
	if ( 0 !== strpos( $class, 'LoginPress' ) ) {
		return false;
	}

	if ( 'admin_scripts' === $method ) {
		return true;
	}

	if ( 'loginpress_captchas_enqueue_script' === $method ) {
		return true;
	}

	if ( false !== strpos( $method, 'admin_action_scripts' ) ) {
		return true;
	}

	return false;
}

/**
 * Run Pro addon admin_enqueue_scripts handlers that still check the legacy toplevel hook.
 *
 * Safe when Pro is updated to accept Free 7.x hooks: callbacks no-op or duplicate enqueue only.
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function loginpress_trigger_pro_addon_admin_assets( $hook ) {
	static $did_run = false;
	static $invoked = array();

	if ( $did_run || ! loginpress_is_loginpress_settings_admin_hook( $hook ) ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) ) {
		return;
	}

	global $wp_filter;

	if ( ! isset( $wp_filter['admin_enqueue_scripts'] ) ) {
		return;
	}

	$hook_callbacks = $wp_filter['admin_enqueue_scripts'];
	if ( ! is_object( $hook_callbacks ) || ! isset( $hook_callbacks->callbacks ) ) {
		return;
	}

	$legacy_hook = 'toplevel_page_loginpress-settings';

	foreach ( $hook_callbacks->callbacks as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			if ( ! isset( $callback['function'] ) || ! is_array( $callback['function'] ) ) {
				continue;
			}

			list( $object_data, $method ) = $callback['function'];
			if ( ! loginpress_should_invoke_pro_addon_admin_callback( $object_data, $method ) ) {
				continue;
			}

			if ( ! method_exists( $object_data, $method ) ) {
				continue;
			}

			$object_data_id = function_exists( 'spl_object_id' ) ? spl_object_id( $object_data ) : spl_object_hash( $object_data );
			$key            = $object_data_id . '::' . $method;
			if ( isset( $invoked[ $key ] ) ) {
				continue;
			}

			$object_data->{$method}( $legacy_hook );
			$invoked[ $key ] = true;
		}
	}

	$did_run = true;
}

/**
 * Ensure shared Pro admin.css loads on the settings screen (Pro 6.x hook mismatch).
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function loginpress_enqueue_pro_admin_css_compat( $hook ) {
	if ( ! loginpress_is_loginpress_settings_admin_hook( $hook ) ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if (
		! is_plugin_active( 'loginpress-pro/loginpress-pro.php' )
		|| ! defined( 'LOGINPRESS_PRO_DIR_URL' )
		|| ! defined( 'LOGINPRESS_PRO_VERSION' )
	) {
		return;
	}

	if ( wp_style_is( 'loginpress-admin-styles', 'enqueued' ) || wp_style_is( 'loginpress-admin-styles', 'done' ) ) {
		return;
	}

	wp_enqueue_style(
		'loginpress-admin-styles',
		LOGINPRESS_PRO_DIR_URL . 'assets/css/admin.css',
		array(),
		LOGINPRESS_PRO_VERSION
	);
}

/**
 * Run a Pro admin_enqueue_scripts callback using the legacy toplevel hook slug.
 *
 * @since 7.0.0
 *
 * @param string $class_name   Class name to match on registered callbacks.
 * @param string $method       Callback method name on LoginPress_Pro / LoginPress_Pro_Init.
 * @param string $legacy_hook  Hook slug Pro 6.x expects.
 * @return bool
 */
function loginpress_invoke_class_admin_enqueue( $class_name, $method, $legacy_hook = 'toplevel_page_loginpress-settings' ) {
	global $wp_filter;

	if ( ! isset( $wp_filter['admin_enqueue_scripts'] ) ) {
		return false;
	}

	$hook_callbacks = $wp_filter['admin_enqueue_scripts'];
	if ( ! is_object( $hook_callbacks ) || ! isset( $hook_callbacks->callbacks ) ) {
		return false;
	}

	foreach ( $hook_callbacks->callbacks as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			if ( ! isset( $callback['function'] ) || ! is_array( $callback['function'] ) ) {
				continue;
			}

			list( $object_data, $callback_method ) = $callback['function'];
			if ( $method !== $callback_method || ! is_object( $object_data ) ) {
				continue;
			}

			if ( ! is_a( $object_data, $class_name, false ) ) {
				continue;
			}

			if ( ! method_exists( $object_data, $method ) ) {
				continue;
			}

			$object_data->{$method}( $legacy_hook );
			return true;
		}
	}

	return false;
}

/**
 * Run a Pro admin_enqueue_scripts callback using the legacy toplevel hook slug.
 *
 * @since 7.0.0
 *
 * @param string $method       Callback method name on LoginPress_Pro / LoginPress_Pro_Init.
 * @param string $legacy_hook  Hook slug Pro 6.x expects.
 * @return bool
 */
function loginpress_invoke_pro_legacy_admin_enqueue( $method, $legacy_hook = 'toplevel_page_loginpress-settings' ) {
	global $wp_filter;

	if ( ! isset( $wp_filter['admin_enqueue_scripts'] ) ) {
		return false;
	}

	$hook_callbacks = $wp_filter['admin_enqueue_scripts'];
	if ( ! is_object( $hook_callbacks ) || ! isset( $hook_callbacks->callbacks ) ) {
		return false;
	}

	foreach ( $hook_callbacks->callbacks as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			if ( ! isset( $callback['function'] ) || ! is_array( $callback['function'] ) ) {
				continue;
			}

			list( $object_data, $callback_method ) = $callback['function'];
			if ( $method !== $callback_method || ! is_object( $object_data ) ) {
				continue;
			}

			$is_pro  = $object_data instanceof LoginPress_Pro;
			$is_init = class_exists( 'LoginPress_Pro_Init', false ) && $object_data instanceof LoginPress_Pro_Init;
			if ( ! $is_pro && ! $is_init ) {
				continue;
			}

			if ( ! method_exists( $object_data, $method ) ) {
				continue;
			}

			$object_data->{$method}( $legacy_hook );
			return true;
		}
	}

	return false;
}

/**
 * Whether Pro already registered loginpress_integration_data for this request.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_pro_integration_data_enqueued() {
	return wp_script_is( 'loginpress-integration-data', 'enqueued' )
		|| wp_script_is( 'loginpress-integration-data', 'done' )
		|| wp_script_is( 'loginpress_integration', 'enqueued' )
		|| wp_script_is( 'loginpress_integration', 'done' );
}

/**
 * Admin hook slug to pass into LoginPress_Integration::admin_scripts().
 *
 * Pro 6.x only checks toplevel; Pro 7+ uses the Free 7.x submenu hook.
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return string
 */
function loginpress_resolve_pro_integration_admin_hook( $hook ) {
	if ( 'loginpress_page_loginpress-settings' !== $hook ) {
		return $hook;
	}

	// Pro 6.x expects toplevel; 7.0.0.
	if ( defined( 'LOGINPRESS_PRO_VERSION' ) && version_compare( LOGINPRESS_PRO_VERSION, '6.9.9', '<=' ) ) {
		return 'toplevel_page_loginpress-settings';
	}

	return $hook;
}

/**
 * Pro Integrations tab assets (separate from LoginPress_Pro legacy enqueue).
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function loginpress_trigger_pro_integration_admin_assets( $hook ) {
	static $did_run = false;

	if ( $did_run || ! loginpress_is_loginpress_settings_admin_hook( $hook ) ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) || ! class_exists( 'LoginPress_Integration', false ) ) {
		return;
	}

	if ( loginpress_pro_integration_data_enqueued() ) {
		$did_run = true;
		return;
	}

	loginpress_invoke_class_admin_enqueue(
		'LoginPress_Integration',
		'admin_scripts',
		loginpress_resolve_pro_integration_admin_hook( $hook )
	);

	$did_run = true;
}

/**
 * Boot Pro 6.x legacy admin assets when the menu hook changed under Free 7.x.
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function loginpress_trigger_pro_legacy_admin_assets( $hook ) {
	static $did_run = false;

	if ( $did_run || ! loginpress_is_loginpress_react_admin_hook( $hook ) ) {
		return;
	}

	if ( loginpress_pro_legacy_admin_assets_loaded() ) {
		return;
	}

	// Pro develop+ may enqueue React settings on the Free 7.x hook; skip legacy jQuery bootstrapping.
	if ( loginpress_pro_react_settings_assets_loaded() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) || ! class_exists( 'LoginPress_Pro' ) ) {
		return;
	}

	$legacy_hook = 'toplevel_page_loginpress-settings';

	loginpress_invoke_pro_legacy_admin_enqueue( 'loginpress_pro_admin_action_scripts', $legacy_hook );
	loginpress_invoke_pro_legacy_admin_enqueue( 'loginpress_admin_scripts', $legacy_hook );

	$did_run = true;
}

/**
 * Localize Pro globals expected by legacy Pro React panels (6.x) on Free admin screens.
 *
 * @since 7.0.0
 *
 * @return void
 */
function loginpress_localize_pro_admin_compat() {
	// Nonces and license state below are admin-only (the bundle also loads on users.php).
	if ( ! loginpress_can_manage_options() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) ) {
		return;
	}

	if ( loginpress_pro_legacy_admin_assets_loaded() ) {
		return;
	}

	if ( ! wp_script_is( 'loginpress-react-settings', 'registered' ) ) {
		return;
	}

	wp_localize_script(
		'loginpress-react-settings',
		'loginpressProData',
		array(
			'activeAddons' => loginpress_get_pro_active_addon_slugs(),
		)
	);

	wp_localize_script(
		'loginpress-react-settings',
		'loginpress_pro_local',
		array(
			'update_nonce' => wp_create_nonce( 'updates' ),
			'active_nonce' => wp_create_nonce( 'loginpress_active_free' ),
			'admin_url'    => admin_url( 'admin.php?page=loginpress-settings' ),
			'search_nonce' => wp_create_nonce( 'loginpress_autocomplete_search_nonce' ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'siteUrl'      => site_url(),
			'homeUrl'      => home_url(),
		)
	);

	$loginpress_setting = get_option( 'loginpress_setting', array() );
	$cap_language       = is_array( $loginpress_setting ) && isset( $loginpress_setting['hcaptcha_language'] )
		? sanitize_text_field( $loginpress_setting['hcaptcha_language'] )
		: 'en';

	wp_localize_script(
		'loginpress-react-settings',
		'loginpressLicense',
		array(
			'ajaxurl'       => admin_url( 'admin-ajax.php' ),
			'license_nonce' => wp_create_nonce( 'loginpress_deactivate_license' ),
			'admin_url'     => admin_url(),
			'recaptchaUrl'  => 'https://www.google.com/recaptcha/api.js',
			'hcaptchaUrl'   => 'https://js.hcaptcha.com/1/api.js?hl=' . $cap_language,
		)
	);
}

/**
 * Load Pro React + legacy globals on Free LoginPress admin screens (Pro 6.x hook mismatch).
 *
 * Safe when Pro is latest: skips if Pro already enqueued its bundles.
 *
 * @since 7.0.0
 *
 * @param string $hook Current admin page hook suffix.
 * @return void
 */
function loginpress_enqueue_pro_settings_compat( $hook = '' ) {
	loginpress_trigger_pro_integration_admin_assets( $hook );
	loginpress_trigger_pro_addon_admin_assets( $hook );
	loginpress_trigger_pro_legacy_admin_assets( $hook );
	loginpress_enqueue_pro_admin_css_compat( $hook );
	loginpress_enqueue_pro_react_compat();
	loginpress_localize_pro_admin_compat();
	loginpress_localize_pro_integration_react_compat();
}

/**
 * Ensure loginpress_integration_data exists before the Pro React bundle runs.
 *
 * @since 7.0.0
 *
 * @return void
 */
function loginpress_localize_pro_integration_react_compat() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) ) {
		return;
	}

	if ( loginpress_pro_integration_data_enqueued() ) {
		return;
	}

	if ( ! wp_script_is( 'loginpress-pro-react-script', 'enqueued' ) ) {
		return;
	}

	wp_localize_script(
		'loginpress-pro-react-script',
		'loginpress_integration_data',
		loginpress_get_pro_integration_localize_data()
	);
}

/**
 * Integration plugin cards data for Pro React (mirrors LoginPress_Integration::admin_scripts).
 *
 * @since 7.0.0
 *
 * @return array<string, mixed>
 */
function loginpress_get_pro_integration_localize_data() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$edd_pro    = 'easy-digital-downloads-pro/easy-digital-downloads.php';
	$edd_free   = 'easy-digital-downloads/easy-digital-downloads.php';
	$edd_status = 'learn-more';

	$pro_active  = is_plugin_active( $edd_pro ) || is_plugin_active_for_network( $edd_pro );
	$free_active = is_plugin_active( $edd_free ) || is_plugin_active_for_network( $edd_free );
	if ( $pro_active || $free_active ) {
		$edd_status = 'active';
	} elseif ( file_exists( WP_PLUGIN_DIR . '/' . $edd_pro ) || file_exists( WP_PLUGIN_DIR . '/' . $edd_free ) ) {
		$edd_status = 'not-active';
	}

	$plugin_status = static function ( $plugin_file ) {
		$plugin_path = WP_PLUGIN_DIR . '/' . $plugin_file;
		if ( ! file_exists( $plugin_path ) ) {
			return 'learn-more';
		}
		if ( ! is_plugin_active( $plugin_file ) && ! is_plugin_active_for_network( $plugin_file ) ) {
			return 'not-active';
		}
		if ( 'buddypress/bp-loader.php' === $plugin_file && class_exists( 'LoginPress_Buddyboss_Integration', false ) ) {
			return 'not-active';
		}
		return 'active';
	};

	return array(
		'plugins' => array(
			'woocommerce' => array(
				'description' => esc_html__( 'Quick, secure logins for your WooCommerce store.', 'loginpress' ),
				'status'      => $plugin_status( 'woocommerce/woocommerce.php' ),
			),
			'edd'         => array(
				'description' => esc_html__( 'Secure digital purchases with login enhancements.', 'loginpress' ),
				'status'      => $edd_status,
			),
			'buddypress'  => array(
				'description' => esc_html__( 'Boost community logins with social and captcha support.', 'loginpress' ),
				'status'      => $plugin_status( 'buddypress/bp-loader.php' ),
			),
			'buddyboss'   => array(
				'description' => esc_html__( 'Hassle-free login experience for your BuddyBoss community.', 'loginpress' ),
				'status'      => $plugin_status( 'buddyboss-platform/bp-loader.php' ),
			),
			'lifterlms'   => array(
				'description' => esc_html__( 'Let students log in easily and securely.', 'loginpress' ),
				'status'      => $plugin_status( 'lifterlms/lifterlms.php' ),
			),
			'learndash'   => array(
				'description' => esc_html__( 'Simplify learning access with our login tools.', 'loginpress' ),
				'status'      => $plugin_status( 'sfwd-lms/sfwd_lms.php' ),
			),
			'maxmind'     => array(
				'description' => esc_html__( 'Select and block users from certain countries.', 'loginpress' ),
				'status'      => 'active',
			),
		),
	);
}

/**
 * Add legacy Pro admin body class so Pro 6.x CSS selectors apply under Free 7.x submenu.
 *
 * @since 7.0.0
 *
 * @param string $classes Space-separated admin body classes.
 * @return string
 */
function loginpress_pro_admin_body_class_compat( $classes ) {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) ) {
		return $classes;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen routing only.
	if ( ! isset( $_GET['page'] ) || 'loginpress-settings' !== sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
		return $classes;
	}

	if ( false === strpos( $classes, 'toplevel_page_loginpress-settings' ) ) {
		$classes .= ' toplevel_page_loginpress-settings';
	}

	return $classes;
}

add_filter( 'admin_body_class', 'loginpress_pro_admin_body_class_compat' );

/**
 * Whether a submenu item is the Pro License Manager entry.
 *
 * @since 7.0.0
 *
 * @param array $item Submenu item: [ title, capability, slug, page_title ].
 * @return bool
 */
function loginpress_is_license_manager_submenu_item( $item ) {
	if ( ! is_array( $item ) || empty( $item[2] ) || ! is_string( $item[2] ) ) {
		return false;
	}

	$slug = $item[2];

	return 'loginpress-license' === $slug
		|| false !== strpos( $slug, 'tab=loginpress_pro_license' )
		|| false !== strpos( $slug, 'page=loginpress-license' );
}

/**
 * Reparent Pro License Manager under Free 7.x top-level dashboard menu.
 *
 * Pro (master and current develop) registers License Manager with parent
 * `loginpress-settings`. Free 7.x made Settings a submenu of
 * `loginpress-dashboard`, so that item never appears in the admin UI.
 * Core moves the existing Pro item onto the visible parent without
 * registering a duplicate.
 *
 * @since 7.0.0
 * @return void
 */
function loginpress_reparent_pro_license_submenu() {
	global $submenu;

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! is_plugin_active( 'loginpress-pro/loginpress-pro.php' ) ) {
		return;
	}

	/**
	 * Allow hiding License Manager (same filter Pro uses).
	 *
	 * @since 2.1.1
	 * @param bool $show Whether to show the license page.
	 */
	if ( ! apply_filters( 'loginpress_show_license_page', true ) ) {
		return;
	}

	if ( empty( $submenu['loginpress-dashboard'] ) || ! is_array( $submenu['loginpress-dashboard'] ) ) {
		return;
	}

	$license_tab_slug = 'admin.php?page=loginpress-settings&tab=loginpress_pro_license';
	$already_visible  = false;

	foreach ( $submenu['loginpress-dashboard'] as $item ) {
		if ( loginpress_is_license_manager_submenu_item( $item ) ) {
			$already_visible = true;
			break;
		}
	}

	// Prefer moving Pro's orphaned registration under the old parent slug.
	$moved = false;
	if ( ! empty( $submenu['loginpress-settings'] ) && is_array( $submenu['loginpress-settings'] ) ) {
		foreach ( $submenu['loginpress-settings'] as $key => $item ) {
			if ( ! loginpress_is_license_manager_submenu_item( $item ) ) {
				continue;
			}

			// Point at the React license tab when Free supports it.
			if (
				defined( 'LOGINPRESS_VERSION' )
				&& version_compare( LOGINPRESS_VERSION, '6.0.0', '>=' )
				&& (
					'loginpress-license' === $item[2]
					|| false !== strpos( (string) $item[2], 'page=loginpress-license' )
				)
			) {
				$item[2] = $license_tab_slug;
			}

			if ( ! $already_visible ) {
				$submenu['loginpress-dashboard'][] = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$already_visible                   = true;
				$moved                             = true;
			}

			unset( $submenu['loginpress-settings'][ $key ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}

		if ( empty( $submenu['loginpress-settings'] ) ) {
			unset( $submenu['loginpress-settings'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	// Safety net: Pro active but menu missing entirely (edge load order).
	if ( ! $already_visible && ! $moved ) {
		$submenu['loginpress-dashboard'][] = array( // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			'<b style="color:#5fcf80">' . esc_html__( 'License Manager', 'loginpress' ) . '</b>',
			'manage_options',
			$license_tab_slug,
			esc_html__( 'Activate your license to get automatic plugin updates and premium support.', 'loginpress' ),
		);
	}
}

/**
 * Highlight License Manager when the React license tab is open (Free 7 parent).
 *
 * @since 7.0.0
 *
 * @param string|null $submenu_file Current submenu file.
 * @param string      $parent_file  Parent menu file.
 * @return string|null
 */
function loginpress_license_submenu_file_compat( $submenu_file, $parent_file ) {
	if ( 'loginpress-dashboard' !== $parent_file ) {
		return $submenu_file;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin routing.
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin routing.
	$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

	if ( 'loginpress_pro_license' === $tab || 'loginpress-license' === $page ) {
		return 'admin.php?page=loginpress-settings&tab=loginpress_pro_license';
	}

	// Pro: highlight Integrations when its settings tab is open.
	if ( 'loginpress-settings' === $page && 'loginpress_integration_settings' === $tab && loginpress_is_pro() ) {
		return LOGINPRESS_INTEGRATIONS_TAB_SLUG;
	}

	return $submenu_file;
}

add_action( 'admin_menu', 'loginpress_reparent_pro_license_submenu', 1000 );
add_filter( 'submenu_file', 'loginpress_license_submenu_file_compat', 10, 2 );

/**
 * Captcha option keys that store site/secret API keys.
 *
 * @since 7.0.0
 * @return string[]
 */
function loginpress_captcha_api_key_fields() {
	return array(
		'hcaptcha_site_key',
		'hcaptcha_secret_key',
		'site_key',
		'secret_key',
		'site_key_v2_invisible',
		'secret_key_v2_invisible',
		'site_key_v3',
		'secret_key_v3',
		'site_key_cf',
		'secret_key_cf',
	);
}

/**
 * Sanitize captcha API keys without stripping valid secret characters.
 *
 * @since 7.0.0
 * @param mixed $value Raw key value.
 * @return string
 */
function loginpress_sanitize_captcha_api_key( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	return sanitize_text_field( $value );
}

/**
 * Resolved LoginPress Customizer preset slug.
 *
 * `get_option( ..., true )` was used as a "never saved" sentinel. This helper
 * returns the actual theme slug instead of boolean `true`.
 *
 * @since 7.0.0
 * @return string
 */
function loginpress_get_customize_preset() {
	$preset = get_option( 'customize_presets_settings', false );
	if ( is_string( $preset ) && '' !== $preset ) {
		return $preset;
	}

	$customization = get_option( 'loginpress_customization' );
	$setting       = get_option( 'loginpress_setting' );

	return ( empty( $customization ) && empty( $setting ) ) ? 'minimalist' : 'default1';
}

/**
 * Clear hCaptcha verified flag after a sitekey-secret-mismatch response.
 *
 * @since 7.0.0
 * @param object|null $result hCaptcha siteverify result.
 * @return void
 */
function loginpress_hcaptcha_invalidate_verified_on_mismatch( $result ) {
	if ( ! is_object( $result ) || empty( $result->{'error-codes'} ) ) {
		return;
	}
	$error_codes = (array) $result->{'error-codes'};
	if ( ! in_array( 'sitekey-secret-mismatch', $error_codes, true ) ) {
		return;
	}

	static $invalidated = false;
	if ( $invalidated ) {
		return;
	}
	$invalidated = true;

	$settings = get_option( 'loginpress_captcha_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['hcaptcha_verified'] ) || 'on' !== $settings['hcaptcha_verified'] ) {
		return;
	}

	$settings['hcaptcha_verified'] = 'off';
	update_option( 'loginpress_captcha_settings', $settings );
	set_transient( 'loginpress_hcaptcha_key_mismatch', 1, HOUR_IN_SECONDS );
}

/**
 * Generate UTM link for LoginPress Pro upgrade.
 *
 * @since 6.0.0
 *
 * @param string $link     Base URL.
 * @param string $source   UTM source parameter.
 * @param string $medium   UTM medium parameter.
 * @param string $campaign UTM campaign parameter.
 * @param string $term     UTM term parameter.
 * @param string $content  UTM content parameter.
 *
 * @return string
 */
function loginpress_utm_link( $link, $source = 'loginpress-lite', $medium = '', $campaign = 'pro-upgrade', $term = '', $content = '' ) {

	// Manually construct the URL to ensure correct parameter order.
	$params = array();

	// Add parameters in the correct order: utm_source, utm_medium, utm_campaign, utm_content, utm_term.
	$params[] = 'utm_source=' . rawurlencode( $source );
	$params[] = 'utm_medium=' . rawurlencode( $medium );
	$params[] = 'utm_campaign=' . rawurlencode( $campaign );

	if ( ! empty( $content ) ) {
		$params[] = 'utm_content=' . rawurlencode( $content );
	}

	if ( ! empty( $term ) ) {
		$params[] = 'utm_term=' . rawurlencode( $term );
	}

	$separator = strpos( $link, '?' ) !== false ? '&' : '?';
	return $link . $separator . implode( '&', $params );
}

/**
 * Generate upgrade link for LoginPress Pro.
 *
 * @since 6.0.0
 *
 * @param string $medium  UTM medium parameter.
 * @param string $content UTM content parameter.
 *
 * @return string
 */
function loginpress_admin_upgrade_link( $medium = 'link', $content = '' ) {

	$url = 'https://loginpress.pro/pricing/';

	// Don't add content for admin-menu as it will be added dynamically by loginpress_adjust_pro_menu_item.
	if ( 'settings-tab' !== $medium && 'admin-menu' !== $medium ) {
		$current_screen = get_current_screen();
		if ( $current_screen ) {
			$content = $content ? $content . ' - ' . $current_screen->base : $current_screen->base;
		}
	}

	// Add view parameter if available (not for admin-menu).
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for UTM tracking purposes.
	if ( 'admin-menu' !== $medium && isset( $_GET['view'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for UTM tracking purposes.
		$content = $content ? $content . ': ' . sanitize_key( $_GET['view'] ) : sanitize_key( $_GET['view'] );
	}

	// Add tab parameter if available (not for admin-menu).
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for UTM tracking purposes.
	if ( 'admin-menu' !== $medium && isset( $_GET['tab'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for UTM tracking purposes.
		$content = $content ? $content . ': ' . sanitize_key( $_GET['tab'] ) : sanitize_key( $_GET['tab'] );
	}
	$source   = 'loginpress-lite';
	$campaign = 'pro-upgrade';
	$term     = '';
	/**
	 * Filter the upgrade link medium parameter.
	 *
	 * @since 6.0.0
	 *
	 * @param string $medium UTM medium parameter.
	 */
	$medium = apply_filters( 'loginpress_upgrade_link_medium', $medium );

	// Build the upgrade link from the (possibly filtered) medium.
	$upgrade = loginpress_utm_link( $url, $source, $medium, $campaign, $term, $content );

	/**
	 * Filter the upgrade link.
	 *
	 * Allows plugins to modify the final URL or append tracking/affiliate parameters.
	 *
	 * @since 6.0.0
	 *
	 * @param string $upgrade Upgrade link.
	 */
	return apply_filters( 'loginpress_upgrade_link', $upgrade );
}

/**
 * Settings slug of the Integrations tab (registered by Pro).
 *
 * @since 7.0.0
 */
if ( ! defined( 'LOGINPRESS_INTEGRATIONS_TAB_SLUG' ) ) {
	define( 'LOGINPRESS_INTEGRATIONS_TAB_SLUG', 'admin.php?page=loginpress-settings&tab=loginpress_integration_settings' );
}

/**
 * Integrations link for the admin sidebar.
 *
 * Pro: the in-plugin Integrations settings tab. Free: the loginpress.pro
 * Integrations page with UTM tags (opened in a new tab by outside-plugin-admin.js).
 *
 * @since 7.0.0
 *
 * @return string
 */
function loginpress_integrations_menu_link() {
	$link = loginpress_is_pro()
		? LOGINPRESS_INTEGRATIONS_TAB_SLUG
		: loginpress_utm_link( 'https://loginpress.pro/integrations/', 'loginpress-lite', 'admin-menu', 'pro-upgrade', '', 'Integrations' );

	/**
	 * Filter the Integrations sidebar menu link.
	 *
	 * @since 7.0.0
	 *
	 * @param string $link Integrations page URL.
	 */
	return apply_filters( 'loginpress_integrations_menu_link', $link );
}

/**
 * Check if LoginPress Pro is active.
 *
 * @since 6.0.0
 *
 * @return bool
 */
function loginpress_is_pro() {
	return class_exists( 'LoginPress_Pro' ) || defined( 'LOGINPRESS_PRO_VERSION' );
}

/**
 * Whether PCI Compliance (disable login autofill) is enabled.
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_is_pci_compliance_enabled() {
	$loginpress_setting = loginpress_normalize_option_array( get_option( 'loginpress_setting' ) );
	$pci_compliance     = isset( $loginpress_setting['enable_pci_compliance'] ) ? $loginpress_setting['enable_pci_compliance'] : 'off';

	return 'off' !== $pci_compliance;
}

/**
 * Rewrite login page HTML so sensitive fields ship with autocomplete="off".
 *
 * @since 7.0.0
 * @param string $html Login page HTML.
 * @return string
 */
function loginpress_pci_compliance_filter_html( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	$replacements = array(
		'autocomplete="username"'         => 'autocomplete="off"',
		'autocomplete="current-password"' => 'autocomplete="off"',
		'autocomplete="new-password"'     => 'autocomplete="off"',
		'autocomplete="email"'            => 'autocomplete="off"',
	);

	$html = str_replace( array_keys( $replacements ), array_values( $replacements ), $html );

	$form_names = array( 'loginform', 'lostpasswordform', 'registerform', 'resetpassform' );
	foreach ( $form_names as $form_name ) {
		$html = preg_replace_callback(
			'/(<form\b[^>]*\bname="' . preg_quote( $form_name, '/' ) . '"[^>]*)(>)/i',
			static function ( $matches ) {
				if ( false !== stripos( $matches[1], 'autocomplete=' ) ) {
					return $matches[0];
				}

				return $matches[1] . ' autocomplete="off"' . $matches[2];
			},
			$html
		);
	}

	$html = preg_replace_callback(
		'/<input(?=[^>]*\btype=["\'](?:text|password|email)["\'])(?![^>]*\bautocomplete=)[^>]*>/i',
		static function ( $matches ) {
			return str_replace( '<input', '<input autocomplete="off"', $matches[0] );
		},
		$html
	);

	return $html;
}

/**
 * Return an autocomplete HTML attribute for login-related fields.
 *
 * @since 7.0.0
 * @param string $default_val Default autocomplete token when PCI compliance is off.
 * @return string Attribute fragment, e.g. ` autocomplete="off"`.
 */
function loginpress_pci_autocomplete_html_attr( $default_val = '' ) {
	if ( loginpress_is_pci_compliance_enabled() ) {
		return ' autocomplete="off"';
	}

	if ( '' === $default_val ) {
		return '';
	}

	return ' autocomplete="' . esc_attr( $default_val ) . '"';
}

/**
 * Normalize a LoginPress option value to an array.
 *
 * @since 7.0.0
 *
 * @param mixed $option Raw option value.
 * @return array<string, mixed>
 */
function loginpress_normalize_option_array( $option ) {
	return is_array( $option ) ? $option : array();
}

if ( ! function_exists( 'loginpress_get_integration_settings' ) ) {
	/**
	 * Get LoginPress integration settings as a sanitized array.
	 *
	 * @since 7.0.0
	 *
	 * @return array<string, mixed>
	 */
	function loginpress_get_integration_settings() {
		return loginpress_normalize_option_array( get_option( 'loginpress_integration_settings', array() ) );
	}
}

/**
 * Read a single LoginPress integration setting.
 *
 * @since 7.0.0
 *
 * @param string $key         Option key.
 * @param string $default_val Default when missing.
 * @return string
 */
function loginpress_get_integration_setting( $key, $default_val = '' ) {
	$settings = loginpress_get_integration_settings();
	return isset( $settings[ $key ] ) ? (string) $settings[ $key ] : $default_val;
}

/**
 * Whether an integration toggle is enabled (anything other than "off").
 *
 * @since 7.0.0
 *
 * @param string $key Integration settings key.
 * @return bool
 */
function loginpress_is_integration_enabled( $key ) {
	return 'off' !== loginpress_get_integration_setting( $key, '' );
}

/**
 * Whether LearnDash native password fields are enabled in registration settings.
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_ld_native_password_enabled() {
	if ( ! class_exists( 'LearnDash_Settings_Section_Registration_Fields' ) ) {
		return false;
	}
	$fields = LearnDash_Settings_Section_Registration_Fields::get_section_settings_all();
	return ! empty( $fields['password_enabled'] ) && 'yes' === $fields['password_enabled'];
}

/**
 * Whether the current request is the LearnDash dedicated registration page.
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_ld_is_registration_page() {
	if ( ! defined( 'LEARNDASH_VERSION' ) || ! class_exists( 'LearnDash_Settings_Section' ) ) {
		return false;
	}
	$page_id = LearnDash_Settings_Section::get_section_setting(
		'LearnDash_Settings_Section_Registration_Pages',
		'registration'
	);
	return $page_id && is_page( (int) $page_id );
}

/**
 * Whether the current POST is from the learndash_registerform (not the login modal).
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_ld_is_registerform_post() {
	if ( ! isset( $_POST['ld_register_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return false;
	}
	if ( array_key_exists( 'loginpress-reg-pass', $_POST ) || array_key_exists( 'loginpress-reg-pass-2', $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return false;
	}
	return true;
}

if ( ! function_exists( 'loginpress_ld_registration_validate_once' ) ) {
	/**
	 * Run registration validation once per request on LearnDash registration posts.
	 *
	 * LearnDash applies registration_errors twice (register_post @99 and WP core).
	 *
	 * @since 7.0.0
	 * @param string   $cache_key Cache key.
	 * @param callable $callback  Validator callback.
	 * @return mixed
	 */
	function loginpress_ld_registration_validate_once( $cache_key, $callback ) {
		static $cache = array();

		$is_ld_register = isset( $_POST['learndash-registration-form'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$is_ld_login    = isset( $_POST['learndash-login-form'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$is_ld_post     = $is_ld_register || $is_ld_login;

		if ( ! $is_ld_post ) {
			return call_user_func( $callback );
		}

		if ( ! array_key_exists( $cache_key, $cache ) ) {
			$cache[ $cache_key ] = call_user_func( $callback );
		}

		return $cache[ $cache_key ];
	}
}

/**
 * Compare plugin versions.
 *
 * Feature gates such as ">= 7.0.0" would otherwise be off on beta builds.
 *
 * @since 7.0.0
 * @param string $version  Version to test.
 * @param string $target   Version to compare against.
 * @param string $operator version_compare() operator.
 * @return bool
 */
function loginpress_version_compare( $version, $target, $operator ) {
	$version = preg_replace( '/[-+].*$/', '', (string) $version );
	return (bool) version_compare( $version, $target, $operator );
}

if ( ! function_exists( 'loginpress_captcha_is_core_login_screen' ) ) {
	/**
	 * Whether the current request is the core wp-login.php screen.
	 *
	 * @since 7.0.0
	 * @return bool
	 */
	function loginpress_captcha_is_core_login_screen() {
		global $pagenow;

		if ( 'wp-login.php' === $pagenow ) {
			return true;
		}

		return did_action( 'login_enqueue_scripts' ) || doing_action( 'login_enqueue_scripts' );
	}
}

/**
 * Whether a captcha login authenticate callback should run for this request.
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_captcha_should_verify_login_request() {
	if ( ! empty( $_POST['captcha_response'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Context probe only.
		|| ! empty( $_POST['g-recaptcha-response'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Context probe only.
		|| ! empty( $_POST['h-captcha-response'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Context probe only.
		|| ! empty( $_POST['cf-turnstile-response'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Context probe only.
		return true;
	}

	if ( loginpress_captcha_is_core_login_screen() ) {
		return true;
	}

	/**
	 * Filter whether captcha should verify a non-core login request.
	 *
	 * @since 7.0.0
	 *
	 * @param bool $verify Default false.
	 */
	return (bool) apply_filters( 'loginpress_captcha_should_verify_login_request', false );
}

/**
 * Transient key for the cached add-ons catalog.
 *
 * Keyed by plugin version so an upgrade picks up the bundled catalog right away.
 *
 * @since 7.0.0
 * @return string
 */
function loginpress_addons_catalog_transient_key() {
	return 'loginpress_api_addons_' . LOGINPRESS_VERSION;
}

/**
 * Whether LoginPress may use proxy headers (CF-Connecting-IP, X-Forwarded-For) for client IP.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_trust_proxy_headers() {
	// The toggle is a Pro setting (hidden without Pro), so it only applies while Pro is active.
	$trust = loginpress_is_pro() && 'on' === loginpress_get_saved_proxy_trust();

	/**
	 * Trust CF-Connecting-IP / X-Forwarded-For when behind a known reverse proxy (e.g. CDN).
	 *
	 * Defaults to the "Trust proxy IP headers" setting (off): only REMOTE_ADDR is used
	 * so spoofed headers cannot affect lockouts. Code can force either value.
	 *
	 * @since 7.0.0
	 *
	 * @param bool $trust Whether the setting is on.
	 */
	return (bool) apply_filters( 'loginpress_trust_proxy_headers', $trust );
}

/**
 * Saved value of the "Trust Proxy IP Headers" setting.
 *
 * @since 7.0.0
 *
 * @return string 'on', 'off', or '' when it has never been saved.
 */
function loginpress_get_saved_proxy_trust() {
	$settings = get_option( 'loginpress_setting', array() );
	return is_array( $settings ) && isset( $settings['trust_proxy_headers'] ) ? (string) $settings['trust_proxy_headers'] : '';
}

/**
 * Turn "Trust Proxy IP Headers" on once for sites that are behind a proxy but never saved it.
 *
 * Releases before 7.0 always trusted X-Forwarded-For, so a site upgraded from them
 * behind Cloudflare or a load balancer would otherwise start seeing every visitor
 * as the proxy (shared lockouts, whitelists stop matching). Runs for an admin
 * while Pro is active, only when the setting was never saved and the admin's own
 * request shows a proxy; then shows a one-time notice. Sites without a proxy stay off.
 *
 * @since 7.0.0
 *
 * @return void
 */
function loginpress_maybe_auto_enable_proxy_trust() {
	if ( ! current_user_can( 'manage_options' ) || ! loginpress_is_pro() || wp_doing_ajax() ) {
		return;
	}

	$settings = get_option( 'loginpress_setting', array() );
	if ( ! is_array( $settings ) || '' !== loginpress_get_saved_proxy_trust() || ! loginpress_proxy_headers_detected() ) {
		return;
	}

	loginpress_auto_enable_proxy_trust( $settings );
}
add_action( 'admin_init', 'loginpress_maybe_auto_enable_proxy_trust' );

/**
 * Kept for backward compatibility; no longer hooked.
 *
 * This used to turn "Trust Proxy IP Headers" on from any visitor's request. A
 * security setting must not change from an unauthenticated request (one forged
 * X-Forwarded-For on a site behind a local reverse proxy switched it on), so it
 * now only runs for an admin, exactly like loginpress_maybe_auto_enable_proxy_trust().
 *
 * @since 7.0.0
 * @version 7.0.0
 *
 * @return void
 */
function loginpress_maybe_auto_enable_proxy_trust_on_request() {
	loginpress_maybe_auto_enable_proxy_trust();
}

/**
 * Save "Trust Proxy IP Headers" as on and flag it for the one-time admin notice.
 *
 * @since 7.0.0
 *
 * @param array $settings Current loginpress_setting value.
 * @return void
 */
function loginpress_auto_enable_proxy_trust( $settings ) {
	$settings['trust_proxy_headers'] = 'on';
	update_option( 'loginpress_setting', $settings );
	update_option( 'loginpress_proxy_auto_enabled', 'yes', false );
}

/**
 * One-time notice after "Trust Proxy IP Headers" was turned on automatically.
 *
 * @since 7.0.0
 *
 * @return void
 */
function loginpress_proxy_auto_enabled_notice() {
	if ( 'yes' !== get_option( 'loginpress_proxy_auto_enabled' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// The admin turned the setting off after it was auto-enabled: they decided, so never show this again.
	if ( 'off' === loginpress_get_saved_proxy_trust() ) {
		delete_option( 'loginpress_proxy_auto_enabled' );
		return;
	}

	// Only while proxy headers are really trusted (Pro active, setting on, not forced off by the filter).
	// Pro inactive keeps the flag, so the notice still shows once when Pro is back.
	if ( ! loginpress_trust_proxy_headers() ) {
		return;
	}

	if ( isset( $_GET['loginpress_proxy_notice'], $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'loginpress-proxy-notice' ) ) {
		delete_option( 'loginpress_proxy_auto_enabled' );
		return;
	}

	$settings_url = admin_url( 'admin.php?page=loginpress-settings' );
	$dismiss_url  = wp_nonce_url( add_query_arg( 'loginpress_proxy_notice', 'dismiss' ), 'loginpress-proxy-notice' );
	?>
	<div class="notice notice-info">
		<p>
			<?php esc_html_e( 'LoginPress detected that your site is behind a proxy or CDN, so it turned on "Trust Proxy IP Headers". Limit Login Attempts, Hide Login, Block by Country and Auto Login keep seeing the real IP of each visitor, as before the update.', 'loginpress' ); ?>
			<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Review setting', 'loginpress' ); ?></a>
			|
			<a href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'loginpress' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'loginpress_proxy_auto_enabled_notice' );

/**
 * Normalize an IP taken from a proxy header: trims it and strips a :port or [IPv6]:port.
 *
 * @since 7.0.0
 *
 * @param string $value Raw header value (one address).
 * @return string Valid IP address or ''.
 */
function loginpress_normalize_header_ip( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^\[([0-9a-f:.]+)\](?::\d+)?$/i', $value, $match ) ) {
		$value = $match[1];
	} elseif ( preg_match( '/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $value, $match ) ) {
		$value = $match[1];
	}

	return filter_var( $value, FILTER_VALIDATE_IP ) ? $value : '';
}

/**
 * Whether the current request looks like it came through a proxy or CDN.
 *
 * True when Cloudflare's CF-Connecting-IP is present, or when X-Forwarded-For is
 * present and REMOTE_ADDR is a private/loopback address (a public REMOTE_ADDR,
 * e.g. Apache mod_remoteip, is already the visitor). Used only as a settings hint.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_proxy_headers_detected() {
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
		return true;
	}

	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	return ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] )
		&& filter_var( $remote, FILTER_VALIDATE_IP )
		&& ! filter_var( $remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

/**
 * Whether the TCP connection itself shows a proxy, so a visitor can't fake it.
 *
 * True when CF-Connecting-IP is present and REMOTE_ADDR is one of Cloudflare's
 * published ranges, or when X-Forwarded-For is present and REMOTE_ADDR is a
 * private/loopback address (a load balancer or local reverse proxy).
 * Request headers alone are not enough: anyone can send them.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_proxy_verified_by_connection() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return false;
	}

	if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) && ! filter_var( $remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return true;
	}

	return ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && loginpress_remote_is_cloudflare( $remote );
}

/**
 * Cloudflare's published edge IP ranges (https://www.cloudflare.com/ips/).
 *
 * @since 7.0.0
 *
 * @return string[] CIDR ranges.
 */
function loginpress_cloudflare_ip_ranges() {
	$ranges = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	/**
	 * Filter the Cloudflare IP ranges used to confirm a request came through Cloudflare.
	 *
	 * @since 7.0.0
	 *
	 * @param string[] $ranges CIDR ranges.
	 */
	return (array) apply_filters( 'loginpress_cloudflare_ip_ranges', $ranges );
}

/**
 * Whether an IPv4 or IPv6 address is inside a CIDR range.
 *
 * @since 7.0.0
 *
 * @param string $ip   IP address.
 * @param string $cidr Range such as 192.0.2.0/24 or 2001:db8::/32.
 * @return bool
 */
function loginpress_ip_in_cidr( $ip, $cidr ) {
	$parts = explode( '/', (string) $cidr, 2 );
	if ( isset( $parts[1] ) && ! ctype_digit( $parts[1] ) ) {
		return false; // '10.0.0.0/' or '10.0.0.0/abc' would otherwise be a /0 and match every address.
	}
	$ip  = @inet_pton( loginpress_unmap_ipv4( (string) $ip ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
	$net = @inet_pton( $parts[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.

	if ( false === $ip || false === $net || strlen( $ip ) !== strlen( $net ) ) {
		return false;
	}

	$bits = isset( $parts[1] ) ? (int) $parts[1] : strlen( $ip ) * 8;
	if ( $bits < 0 || $bits > strlen( $ip ) * 8 ) {
		return false;
	}

	$bytes = intdiv( $bits, 8 );
	if ( substr( $ip, 0, $bytes ) !== substr( $net, 0, $bytes ) ) {
		return false;
	}

	$rest = $bits % 8;
	if ( 0 === $rest ) {
		return true;
	}

	$mask = chr( ( 0xFF << ( 8 - $rest ) ) & 0xFF );
	return ( $ip[ $bytes ] & $mask ) === ( $net[ $bytes ] & $mask );
}

/**
 * Turn an IPv4-mapped IPv6 address (::ffff:203.0.113.5) into plain IPv4.
 *
 * Dual-stack listeners report IPv4 clients this way; PHP's private/reserved
 * filter treats the mapped form as reserved, and IPv4 CIDR ranges never match it.
 *
 * @since 7.0.0
 *
 * @param string $ip IP address.
 * @return string
 */
function loginpress_unmap_ipv4( $ip ) {
	if ( preg_match( '/^::ffff:(\d{1,3}(?:\.\d{1,3}){3})$/i', (string) $ip, $match ) && filter_var( $match[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		return $match[1];
	}

	return (string) $ip;
}

/**
 * Whether REMOTE_ADDR is one of Cloudflare's edge addresses.
 *
 * @since 7.0.0
 *
 * @param string $remote REMOTE_ADDR.
 * @return bool
 */
function loginpress_remote_is_cloudflare( $remote ) {
	$remote = loginpress_unmap_ipv4( $remote );
	if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return false;
	}

	foreach ( loginpress_cloudflare_ip_ranges() as $range ) {
		if ( loginpress_ip_in_cidr( $remote, $range ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Whether REMOTE_ADDR is a proxy allowed to set X-Forwarded-For.
 *
 * Private and loopback addresses (a load balancer or local reverse proxy) and
 * Cloudflare's edge are trusted. Proxies on other public addresses can be added
 * with the `loginpress_trusted_proxy_ranges` filter.
 *
 * @since 7.0.0
 *
 * @param string $remote REMOTE_ADDR.
 * @return bool
 */
function loginpress_remote_is_trusted_proxy( $remote ) {
	$remote = loginpress_unmap_ipv4( $remote );
	if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return false;
	}

	if ( ! filter_var( $remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) || loginpress_remote_is_cloudflare( $remote ) ) {
		return true;
	}

	/**
	 * Filter extra proxy addresses (CIDR ranges) allowed to set X-Forwarded-For.
	 *
	 * @since 7.0.0
	 *
	 * @param string[] $ranges CIDR ranges, e.g. array( '203.0.113.10/32' ). Default empty.
	 */
	foreach ( (array) apply_filters( 'loginpress_trusted_proxy_ranges', array() ) as $range ) {
		if ( loginpress_ip_in_cidr( $remote, $range ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Resolve the client IP for rate limiting and geo lookups.
 *
 * Uses REMOTE_ADDR by default. Proxy headers are honored only when
 * loginpress_trust_proxy_headers is true, and only from the proxy that sets
 * them: CF-Connecting-IP when REMOTE_ADDR is a Cloudflare edge address,
 * X-Forwarded-For when REMOTE_ADDR is a trusted proxy (private/loopback,
 * Cloudflare, or the `loginpress_trusted_proxy_ranges` filter). X-Forwarded-For
 * is read from the right, skipping trusted hops, so chained proxies such as
 * Cloudflare -> local nginx still resolve to the visitor. A public proxy that is
 * not Cloudflare (Sucuri, Fastly, ...) must be added with the filter.
 *
 * @since 7.0.0
 * @return string
 */
function loginpress_get_trusted_client_ip() {
	$remote = ! empty( $_SERVER['REMOTE_ADDR'] )
		? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
		: '';

	if ( ! loginpress_trust_proxy_headers() ) {
		if ( $remote && filter_var( $remote, FILTER_VALIDATE_IP ) ) {
			return $remote;
		}

		return '' !== $remote ? $remote : 'UNKNOWN';
	}

	// Headers are only believed from the proxy that sets them; anyone can send them.
	// CF-Connecting-IP counts only when the connection comes from Cloudflare's edge.
	// Otherwise walk X-Forwarded-For from the right (each proxy appends the address it
	// received the request from; leftmost values are client-supplied) and take the first
	// address that is not a trusted proxy. This only starts when the connection itself
	// comes from a trusted proxy, so a client can't add trusted-looking hops after its
	// own address. Covers Cloudflare -> local nginx and other chained proxies.
	// An invalid CF value falls through to X-Forwarded-For; ports are stripped.
	$forwarded = '';
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && loginpress_remote_is_cloudflare( $remote ) ) {
		$forwarded = loginpress_normalize_header_ip( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) );
	}
	if ( '' === $forwarded && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) && loginpress_remote_is_trusted_proxy( $remote ) ) {
		$hops = array_reverse( explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) ) );
		foreach ( $hops as $hop ) {
			$hop = loginpress_unmap_ipv4( loginpress_normalize_header_ip( $hop ) );
			if ( '' === $hop ) {
				break; // A malformed hop: stop rather than trust anything to its left.
			}
			$forwarded = $hop;
			if ( ! loginpress_remote_is_trusted_proxy( $hop ) ) {
				break;
			}
		}
	}

	if ( '' !== $forwarded ) {
		return $forwarded;
	}

	$remote = loginpress_unmap_ipv4( $remote );
	if ( $remote && filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return $remote;
	}

	return '' !== $remote ? $remote : 'UNKNOWN';
}

/**
 * Current front-end request URL (scheme + host + path + query).
 *
 * @since 7.0.0
 *
 * @return string
 */
function loginpress_request_url() {
	if ( ! isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
		return '';
	}

	$host        = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
	$request_uri = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$url         = esc_url_raw( set_url_scheme( 'http://' . $host . $request_uri ) );

	return is_string( $url ) && '' !== $url ? rtrim( $url, '/' ) : '';
}

/**
 * Current request path without a trailing slash.
 *
 * @since 7.0.0
 *
 * @return string
 */
function loginpress_request_path() {
	static $path = null;

	if ( null !== $path ) {
		return $path;
	}

	$path = '';
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		$parsed = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		$path   = is_string( $parsed ) ? rtrim( $parsed, '/' ) : '';
	}

	return $path;
}

/**
 * URL path component without a trailing slash.
 *
 * @since 7.0.0
 *
 * @param string $url Full or partial URL.
 * @return string
 */
function loginpress_get_url_path( $url ) {
	$path = wp_parse_url( $url, PHP_URL_PATH );
	return is_string( $path ) ? rtrim( $path, '/' ) : '';
}

/**
 * Normalized wp-admin path for the current site (no trailing slash).
 *
 * @since 7.0.0
 * @version 7.0.0
 * @return string
 */
function loginpress_get_wp_admin_path() {
	static $admin_path = null;

	if ( null !== $admin_path ) {
		return $admin_path;
	}

	$parsed            = wp_parse_url( rtrim( admin_url(), '/' ), PHP_URL_PATH );
	return $admin_path = is_string( $parsed ) ? rtrim( $parsed, '/' ) : ''; // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.Found -- For SonarQube.
}

/**
 * Whether a request path equals or is nested under a prefix path.
 *
 * @since 7.0.0
 *
 * @param string $path   Request path.
 * @param string $prefix Excluded path prefix.
 * @return bool
 */
function loginpress_is_path_under_prefix( $path, $prefix ) {
	if ( ! is_string( $path ) || ! is_string( $prefix ) || '' === $prefix ) {
		return false;
	}

	$path   = rtrim( $path, '/' );
	$prefix = rtrim( $prefix, '/' );

	if ( $path === $prefix ) {
		return true;
	}

	return 0 === strpos( $path, $prefix . '/' );
}

/**
 * Virtual multiselect value for excluding the site homepage from force login.
 *
 * @since 7.0.0
 *
 * @return string
 */
function loginpress_force_login_exclude_homepage_id() {
	return 'homepage';
}

/**
 * Dropdown option payload for the force-login homepage exclusion.
 *
 * @since 7.0.0
 *
 * @return array{id: string, title: string, type: string}
 */
function loginpress_force_login_homepage_option() {
	return array(
		'id'    => loginpress_force_login_exclude_homepage_id(),
		'title' => sprintf(
			/* translators: %s: site homepage URL */
			__( 'Homepage/Frontpage (%s)', 'loginpress' ),
			untrailingslashit( home_url( '/' ) )
		),
		'type'  => __( 'Site', 'loginpress' ),
	);
}

/**
 * Whether the site has no published static front page to pick in the multiselect.
 *
 * True for “Your latest posts”, missing front page, or trashed/deleted front page.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_force_login_need_homepage_virtual() {
	if ( 'posts' === get_option( 'show_on_front' ) ) {
		return true;
	}

	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id <= 0 ) {
		return true;
	}

	$front = get_post( $front_id );
	return ! ( $front instanceof WP_Post ) || 'publish' !== $front->post_status;
}

/**
 * Whether a post search query should surface the virtual homepage exclusion.
 *
 * @since 7.0.0
 *
 * @param string $search Raw search string.
 * @return bool
 */
function loginpress_force_login_homepage_search_matches( $search ) {
	$search = strtolower( trim( $search ) );
	if ( '' === $search ) {
		return false;
	}

	$needles = array( 'homepage', 'index', 'index.php', 'front' );
	if ( loginpress_force_login_need_homepage_virtual() ) {
		$needles[] = 'home';
	}

	foreach ( $needles as $needle ) {
		if ( function_exists( 'str_contains' ) ) {
			if ( str_contains( $search, $needle ) ) {
				return true;
			}
		} elseif ( false !== strpos( $search, $needle ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Whether search results already include the configured static front page.
 *
 * @since 7.0.0
 *
 * @param array<int, array<string, mixed>> $posts REST search rows.
 * @return bool
 */
function loginpress_force_login_search_includes_front_page( $posts ) {
	if ( 'page' !== get_option( 'show_on_front' ) ) {
		return false;
	}

	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id <= 0 ) {
		return false;
	}

	$front = get_post( $front_id );
	if ( ! ( $front instanceof WP_Post ) || 'publish' !== $front->post_status ) {
		return false;
	}

	foreach ( (array) $posts as $row ) {
		if ( isset( $row['id'] ) && (int) $row['id'] === $front_id ) {
			return true;
		}
	}

	return false;
}

/**
 * Plugin login page URLs used by force login (EDD, WooCommerce, etc.).
 *
 * Register additional URLs via the loginpress_fl_integration_urls filter.
 *
 * @since 7.0.0
 *
 * @return array<string, string> Integration key => login page URL.
 */
function loginpress_fl_integration_urls() {
	$urls = array();

	if ( function_exists( 'edd_get_option' ) ) {
		$page_id = absint( edd_get_option( 'login_page', 0 ) );
		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
			if ( is_string( $url ) && '' !== $url ) {
				$urls['edd'] = $url;
			}
		}
	}

	/**
	 * Filter integration login page URLs for force login.
	 *
	 * @since 7.0.0
	 *
	 * @param array<string, string> $urls Integration key => login page URL.
	 */
	return apply_filters( 'loginpress_fl_integration_urls', $urls );
}

/**
 * URL paths excluded from force login for third-party login pages.
 *
 * @since 7.0.0
 *
 * @return string[]
 */
function loginpress_fl_integration_paths() {
	$paths = array();

	foreach ( loginpress_fl_integration_urls() as $url ) {
		$path = loginpress_get_url_path( $url );
		if ( '' !== $path ) {
			$paths[] = $path;
		}
	}

	return array_values( array_unique( $paths ) );
}

/**
 * Built-in paths always excluded from force login.
 *
 * @since 7.0.0
 *
 * @return string[]
 */
function loginpress_fl_builtin_paths() {
	$paths = array();

	$admin_path = loginpress_get_wp_admin_path();
	if ( '' !== $admin_path ) {
		$paths[] = $admin_path;
	}

	$login_path = loginpress_get_url_path( wp_login_url() );
	if ( '' !== $login_path ) {
		$paths[] = $login_path;
	}

	/*
	 * Browsers request /favicon.ico automatically on every page, including the
	 * reset-password screen. Redirecting it to the login screen lets WordPress
	 * core clear the wp-resetpass-* cookie and breaks the reset. Over plain HTTP
	 * the request carries no Sec-Fetch-* headers, so background-request
	 * detection cannot catch it. WordPress only serves the site icon here.
	 * See ticket #56360.
	 */
	$favicon_path = loginpress_get_url_path( home_url( '/favicon.ico' ) );
	if ( '' !== $favicon_path ) {
		$paths[] = $favicon_path;
	}

	$paths = array_merge( $paths, loginpress_fl_integration_paths() );

	return array_values( array_unique( array_filter( $paths ) ) );
}

/**
 * Whether a request path is excluded by built-in force login rules.
 *
 * @since 7.0.0
 *
 * @param string $path URL path component.
 * @return bool
 */
function loginpress_fl_is_builtin_excluded( $path ) {
	if ( ! is_string( $path ) || '' === $path ) {
		return false;
	}

	$path = rtrim( $path, '/' );

	foreach ( loginpress_fl_builtin_paths() as $excluded_path ) {
		if ( loginpress_is_path_under_prefix( $path, $excluded_path ) ) {
			return true;
		}
	}

	/**
	 * Filter built-in force login path exclusion.
	 *
	 * @since 7.0.0
	 *
	 * @param bool   $is_excluded Whether the path is excluded.
	 * @param string $path        Request path.
	 */
	return (bool) apply_filters( 'loginpress_fl_builtin_excluded', false, $path );
}

/**
 * Whether the current request is already in a login redirect flow.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_fl_in_login_flow() {
	$redirect_to = '';
	if ( isset( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$redirect_to = sanitize_text_field( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$redirect_to = is_string( $redirect_to ) ? urldecode( $redirect_to ) : '';
	}

	/**
	 * Filter login-flow detection for force login.
	 *
	 * A present redirect_to or reauth query arg is not a login flow by itself
	 * (either can be appended to any URL). Default false so only built-in login
	 * paths or this filter skip Force Login.
	 *
	 * @since 7.0.0
	 *
	 * @param bool   $in_flow     Default false.
	 * @param string $redirect_to Decoded redirect_to value, empty if absent.
	 */
	return (bool) apply_filters( 'loginpress_fl_in_login_flow', false, $redirect_to );
}

/**
 * Whether force login should not run for this request.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_fl_should_skip() {
	if ( loginpress_fl_in_login_flow() ) {
		return true;
	}

	$path = loginpress_request_path();
	if ( '' !== $path && loginpress_fl_is_builtin_excluded( $path ) ) {
		return true;
	}

	/**
	 * Filter whether force login should be skipped for this request.
	 *
	 * @since 7.0.0
	 *
	 * @param bool $skip Default false.
	 */
	return (bool) apply_filters( 'loginpress_fl_should_skip', false );
}

/**
 * Whether the current request looks like a background fetch/XHR call rather
 * than a full browser navigation.
 *
 * Force Login cannot usefully redirect a background request to the login
 * screen -- the visitor never sees it -- and letting the redirect land on
 * wp-login.php?reauth=1 carries the request's cookies onto the default login
 * screen, where WordPress core clears any `wp-resetpass-*` cookie it finds.
 * Detecting these lets callers deny the request outright instead.
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_fl_is_background_request() {
	if ( isset( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && 'xmlhttprequest' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}

	if ( isset( $_SERVER['HTTP_SEC_FETCH_MODE'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$mode = strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_FETCH_MODE'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$dest = isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_FETCH_DEST'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'navigate' !== $mode && 'document' !== $dest ) {
			return true;
		}
	}

	/**
	 * Filter background-request detection for Force Login.
	 *
	 * @since 7.0.0
	 *
	 * @param bool $is_background Default false.
	 */
	return (bool) apply_filters( 'loginpress_fl_is_background_request', false );
}

/**
 * Login URL used when force login redirects unauthenticated visitors.
 *
 * @since 7.0.0
 * @version 7.0.0
 * @param string $redirect_to Destination after successful login.
 * @return string
 */
function loginpress_fl_redirect_url( $redirect_to = '' ) {
	$redirect_to = $redirect_to ? wp_validate_redirect( $redirect_to, home_url( '/' ) ) : '';

	$integration_urls = loginpress_fl_integration_urls();
	$login_url        = ! empty( $integration_urls ) ? (string) reset( $integration_urls ) : '';

	/**
	 * Filter the integration login URL used for force login redirects.
	 *
	 * @since 7.0.0
	 *
	 * @param string               $login_url Preferred login page URL.
	 * @param array<string,string> $urls      All registered integration login URLs.
	 * @param string               $redirect_to Post-login destination.
	 */
	$login_url = (string) apply_filters( 'loginpress_fl_redirect_login_url', $login_url, $integration_urls, $redirect_to );

	if ( '' !== $login_url && $redirect_to ) {
		return add_query_arg( 'redirect_to', $redirect_to, $login_url );
	}
	if ( '' !== $login_url ) {
		return $login_url;
	}

	if ( apply_filters( 'loginpress_forcelogin_noauth', false ) ) {
		return wp_login_url();
	}

	return wp_login_url( $redirect_to, true );
}

/**
 * Check if LoginPress Pro is installed (active or inactive).
 *
 * @since 7.0.0
 *
 * @return bool
 */
function loginpress_is_pro_installed() {
	if ( loginpress_is_pro() ) {
		return true;
	}

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = get_plugins();

	return isset( $plugins['loginpress-pro/loginpress-pro.php'] );
}

/**
 * Whether the Add-Ons admin screen should use the React UI.
 *
 * Lite must be 6.0.0+ for the React bundle. When Pro is active, Pro must be
 * 6.0.0+ for API/UI parity. An additional guard disables React when an old
 * Pro older than 3.0.0 is active so the legacy add-ons PHP UI still loads.
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_addons_react() {
	if ( ! defined( 'LOGINPRESS_VERSION' ) || version_compare( LOGINPRESS_VERSION, '6.0.0', '<' ) ) {
		return false;
	}
	if ( class_exists( 'LoginPress_Pro' ) && defined( 'LOGINPRESS_PRO_VERSION' ) && version_compare( LOGINPRESS_PRO_VERSION, '6.0.0', '<' ) ) {
		return false;
	}
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( 'loginpress-pro/loginpress-pro.php' )
		&& defined( 'LOGINPRESS_PRO_VERSION' )
		&& version_compare( LOGINPRESS_PRO_VERSION, '3.0.0', '<' ) ) {
		return false;
	}
	return true;
}

/**
 * Maximum session expiration time in minutes for the settings field.
 *
 * @since 6.2.3
 *
 * @return int Non - negative minute cap( default 43200 = 30 days ) .
 */
function loginpress_session_expiration_max() {
	/**
	 * Filter the maximum session expiration time in minutes.
	 *
	 * @since 6.2.3
	 *
	 * @param int $max Maximum minutes. Default 43200 (30 days).
	 */
	$max = absint( apply_filters( 'loginpress_session_expiration_max', 43200 ) );

	return max( 0, $max );
}

/**
 * Shared capability check for LoginPress admin REST routes.
 *
 * @since 7.0.0
 * @return bool
 */
function loginpress_can_manage_options() {
	return current_user_can( 'manage_options' );
}

/**
 * Asset suffix for LoginPress scripts and styles.
 *
 * Follows the WordPress SCRIPT_DEBUG convention used by core script/style loaders.
 *
 * @since 7.0.0
 * @return string Empty string when debugging, otherwise ".min".
 */
function loginpress_get_assets_suffix() {
	return ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
}

/**
 * Resolve a plugin-relative asset path with an optional minified suffix.
 *
 * @since 7.0.0
 * @param string $relative_path Path relative to the plugin root, e.g. "js/admin-custom.js".
 * @return string Absolute filesystem path.
 */
function loginpress_get_asset_path( $relative_path ) {
	$relative_path = ltrim( $relative_path, '/' );

	if ( '' === loginpress_get_assets_suffix() ) {
		return LOGINPRESS_DIR_PATH . $relative_path;
	}

	$min_relative_path = preg_replace( '/\.([^.]+)$/', '.min.$1', $relative_path );

	if ( is_string( $min_relative_path ) && file_exists( LOGINPRESS_DIR_PATH . $min_relative_path ) ) {
		return LOGINPRESS_DIR_PATH . $min_relative_path;
	}

	return LOGINPRESS_DIR_PATH . $relative_path;
}

/**
 * Resolve a plugin-relative asset URL with an optional minified suffix.
 *
 * @since 7.0.0
 * @param string $relative_path Path relative to the plugin root, e.g. "js/admin-custom.js".
 * @return string
 */
function loginpress_get_asset_url( $relative_path ) {
	$relative_path = ltrim( $relative_path, '/' );

	if ( '' === loginpress_get_assets_suffix() ) {
		return LOGINPRESS_DIR_URL . $relative_path;
	}

	$min_relative_path = preg_replace( '/\.([^.]+)$/', '.min.$1', $relative_path );

	if ( is_string( $min_relative_path ) && file_exists( LOGINPRESS_DIR_PATH . $min_relative_path ) ) {
		return LOGINPRESS_DIR_URL . $min_relative_path;
	}

	return LOGINPRESS_DIR_URL . $relative_path;
}

/**
 * Version string for a plugin asset file.
 *
 * @since 7.0.0
 * @param string $relative_path Path relative to the plugin root.
 * @return string
 */
function loginpress_get_asset_version( $relative_path ) {
	$asset_path = loginpress_get_asset_path( $relative_path );

	if ( file_exists( $asset_path ) ) {
		return (string) filemtime( $asset_path );
	}

	return defined( 'LOGINPRESS_VERSION' ) ? LOGINPRESS_VERSION : '1.0.0';
}

/**
 * Sanitize a CSS color value from a color picker setting.
 *
 * Accepts hex (#rgb, #rgba, #rrggbb, #rrggbbaa), the CSS color functions
 * (rgb, hsl, hwb, lab, lch, oklab, oklch, color, color-mix), var() and the
 * CSS named colors and keywords such as "transparent". Anything else returns
 * an empty string. None of the accepted forms can hold `;`, `{`, `}` or quotes,
 * so a value can never close the CSS rule it is printed into.
 *
 * Keep in sync with loginpress_is_valid_color() in customize-controls.js.
 *
 * @since 7.0.0
 * @param mixed $color Raw color value.
 * @return string Sanitized color, or an empty string when invalid.
 */
function loginpress_sanitize_color( $color ) {
	if ( ! is_string( $color ) ) {
		return '';
	}

	$color = trim( $color );

	// Custom property names are case-sensitive, so var() keeps its case.
	if ( preg_match( '/^var\(\s*--[a-z0-9_-]+\s*(?:,\s*[#a-z0-9.,%\s\/+-]+)?\)$/i', $color ) ) {
		return $color;
	}

	$color = strtolower( $color );
	$args  = '[a-z0-9.,%\s\/+-]+';

	if ( preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $color )
		|| preg_match( '/^(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(\s*' . $args . '\)$/', $color )
		|| preg_match( '/^color-mix\((?:[#a-z0-9.,%\s\/+-]|\(' . $args . '\))+\)$/', $color )
		|| in_array( $color, loginpress_css_color_keywords(), true ) ) {
		return $color;
	}

	return '';
}

/**
 * CSS named colors and color keywords accepted by loginpress_sanitize_color().
 *
 * @since 7.0.0
 * @return string[]
 */
function loginpress_css_color_keywords() {
	return array(
		'transparent',
		'currentcolor',
		'inherit',
		'initial',
		'unset',
		'revert',
		'aliceblue',
		'antiquewhite',
		'aqua',
		'aquamarine',
		'azure',
		'beige',
		'bisque',
		'black',
		'blanchedalmond',
		'blue',
		'blueviolet',
		'brown',
		'burlywood',
		'cadetblue',
		'chartreuse',
		'chocolate',
		'coral',
		'cornflowerblue',
		'cornsilk',
		'crimson',
		'cyan',
		'darkblue',
		'darkcyan',
		'darkgoldenrod',
		'darkgray',
		'darkgreen',
		'darkgrey',
		'darkkhaki',
		'darkmagenta',
		'darkolivegreen',
		'darkorange',
		'darkorchid',
		'darkred',
		'darksalmon',
		'darkseagreen',
		'darkslateblue',
		'darkslategray',
		'darkslategrey',
		'darkturquoise',
		'darkviolet',
		'deeppink',
		'deepskyblue',
		'dimgray',
		'dimgrey',
		'dodgerblue',
		'firebrick',
		'floralwhite',
		'forestgreen',
		'fuchsia',
		'gainsboro',
		'ghostwhite',
		'gold',
		'goldenrod',
		'gray',
		'green',
		'greenyellow',
		'grey',
		'honeydew',
		'hotpink',
		'indianred',
		'indigo',
		'ivory',
		'khaki',
		'lavender',
		'lavenderblush',
		'lawngreen',
		'lemonchiffon',
		'lightblue',
		'lightcoral',
		'lightcyan',
		'lightgoldenrodyellow',
		'lightgray',
		'lightgreen',
		'lightgrey',
		'lightpink',
		'lightsalmon',
		'lightseagreen',
		'lightskyblue',
		'lightslategray',
		'lightslategrey',
		'lightsteelblue',
		'lightyellow',
		'lime',
		'limegreen',
		'linen',
		'magenta',
		'maroon',
		'mediumaquamarine',
		'mediumblue',
		'mediumorchid',
		'mediumpurple',
		'mediumseagreen',
		'mediumslateblue',
		'mediumspringgreen',
		'mediumturquoise',
		'mediumvioletred',
		'midnightblue',
		'mintcream',
		'mistyrose',
		'moccasin',
		'navajowhite',
		'navy',
		'oldlace',
		'olive',
		'olivedrab',
		'orange',
		'orangered',
		'orchid',
		'palegoldenrod',
		'palegreen',
		'paleturquoise',
		'palevioletred',
		'papayawhip',
		'peachpuff',
		'peru',
		'pink',
		'plum',
		'powderblue',
		'purple',
		'rebeccapurple',
		'red',
		'rosybrown',
		'royalblue',
		'saddlebrown',
		'salmon',
		'sandybrown',
		'seagreen',
		'seashell',
		'sienna',
		'silver',
		'skyblue',
		'slateblue',
		'slategray',
		'slategrey',
		'snow',
		'springgreen',
		'steelblue',
		'tan',
		'teal',
		'thistle',
		'tomato',
		'turquoise',
		'violet',
		'wheat',
		'white',
		'whitesmoke',
		'yellow',
		'yellowgreen',
	);
}

/**
 * Enqueue a LoginPress script using SCRIPT_DEBUG-aware minified paths.
 *
 * @since 7.0.0
 * @param string $handle        Script handle.
 * @param string $relative_path Path relative to the plugin root.
 * @param array  $deps          Script dependencies.
 * @param bool   $in_footer     Whether to load in footer.
 * @return void
 */
function loginpress_enqueue_script_asset( $handle, $relative_path, $deps = array(), $in_footer = true ) {
	wp_enqueue_script(
		$handle,
		loginpress_get_asset_url( $relative_path ),
		$deps,
		loginpress_get_asset_version( $relative_path ),
		$in_footer
	);
}

/**
 * Enqueue a LoginPress stylesheet using SCRIPT_DEBUG-aware minified paths.
 *
 * @since 7.0.0
 * @param string $handle        Style handle.
 * @param string $relative_path Path relative to the plugin root.
 * @param array  $deps          Style dependencies.
 * @return void
 */
function loginpress_enqueue_style_asset( $handle, $relative_path, $deps = array() ) {
	wp_enqueue_style(
		$handle,
		loginpress_get_asset_url( $relative_path ),
		$deps,
		loginpress_get_asset_version( $relative_path )
	);
}

/**
 * Whether Password Strength should keep its 6.x scope (only with Custom Password Fields).
 *
 * LoginPress 6.x loaded Password Strength only through Custom Password Fields. On sites
 * upgraded with Password Strength on and Custom Password Fields off, a one-time flag keeps
 * that behaviour so reset/register forms don't start enforcing rules unannounced. New
 * installs, and any later admin change to these settings, use the 7.0 behaviour.
 *
 * @since 7.0.0
 * @param array<string, mixed> $loginpress_setting Current loginpress_setting option.
 * @return bool
 */
function loginpress_pass_strength_legacy_mode( $loginpress_setting ) {
	$legacy = get_option( 'loginpress_pass_strength_legacy', false );

	if ( false === $legacy ) {
		$loginpress_setting = is_array( $loginpress_setting ) ? $loginpress_setting : array();
		$strength_on        = isset( $loginpress_setting['enable_pass_strength'] ) && 'off' !== $loginpress_setting['enable_pass_strength'];
		$custom_pass_on     = isset( $loginpress_setting['enable_reg_pass_field'] ) && 'off' !== $loginpress_setting['enable_reg_pass_field'];
		$legacy             = ( $strength_on && ! $custom_pass_on ) ? 'yes' : 'no';
		add_option( 'loginpress_pass_strength_legacy', $legacy );
	}

	return 'yes' === $legacy;
}

/**
 * End the 6.x Password Strength scope once the admin changes a related setting.
 *
 * @since 7.0.0
 * @param array<string, mixed> $old_settings Stored settings before the save.
 * @param array<string, mixed> $new_settings Settings being saved.
 * @return void
 */
function loginpress_maybe_end_pass_strength_legacy_mode( $old_settings, $new_settings ) {
	if ( 'yes' !== get_option( 'loginpress_pass_strength_legacy', false ) ) {
		return;
	}

	$keys = array( 'enable_pass_strength', 'enable_reg_pass_field', 'enable_pass_strength_forms', 'pass_strength', 'minimum_pass_char', 'password_strength_meter' );
	foreach ( $keys as $key ) {
		$old_value = isset( $old_settings[ $key ] ) ? $old_settings[ $key ] : null;
		$new_value = isset( $new_settings[ $key ] ) ? $new_settings[ $key ] : null;
		if ( wp_json_encode( $old_value ) !== wp_json_encode( $new_value ) ) {
			update_option( 'loginpress_pass_strength_legacy', 'no' );
			return;
		}
	}
}
