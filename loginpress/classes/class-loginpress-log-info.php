<?php
/**
 * LoginPress Log Info Handler.
 *
 * Log file to know more about users website environment.
 * helps in debugging and providing support.
 *
 * @package    LoginPress
 * @since      1.0.19
 * @version    5.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

require_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-options-registry.php'; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_include -- Plugin class loader.
require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-sysinfo-trait.php'; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_include -- Plugin trait loader.

/**
 * LoginPress Log Info Class.
 *
 * Log file to know more about users website environment.
 * helps in debugging and providing support.
 *
 * @package    LoginPress
 * @since      1.0.19
 * @version    5.0.0
 */
class LoginPress_Log_Info {

	use LoginPress_Sysinfo_Trait;

	/**
	 * Returns the plugin & system information.
	 *
	 * @since 1.0.19
	 * @version 7.0.0
	 * @access public
	 * @package LoginPress
	 * @return string
	 */
	public static function get_sysinfo() {

		$loginpress_setting    = get_option( 'loginpress_setting' );
		$loginpress_captcha    = get_option( 'loginpress_captcha_settings' );
		$loginpress_config     = get_option( 'loginpress_customization' );
		$disable_default_style = (bool) apply_filters( 'loginpress_disable_default_style', false );

		// Basic site info (overwrites Begin marker — do not concatenate).
		$html  = self::loginpress_sysinfo_wp_config_section( $disable_default_style );
		$html .= self::loginpress_sysinfo_loginpress_config_section( $loginpress_setting, $loginpress_config, $disable_default_style );
		$html .= self::loginpress_sysinfo_pro_config_section( $loginpress_setting, $loginpress_captcha );
		$html .= LoginPress_Options_Registry::loginpress_get_stored_options_log_section();
		$html .= self::loginpress_sysinfo_server_php_section();
		$html .= self::loginpress_sysinfo_theme_plugins_section();
		$html .= "\n" . '### End System Info ###';

		return $html;
	}

	/**
	 * Returns the llla info.
	 *
	 * @access public
	 * @package LoginPress
	 * @since 5.0.0
	 * @return string
	 */
	public static function get_limit_login_attempts_logs() {
		$settings = get_option( 'loginpress_limit_login_attempts', array() );

		$attempts_allowed = $settings['attempts_allowed'] ?? 'Not Set';
		$minutes_lockout  = $settings['minutes_lockout'] ?? 'Not Set';
		$lockout_message  = $settings['lockout_message'] ?? 'Not Set';
		$ip_add_remove    = $settings['ip_add_remove'] ?? 'Not Set';
		$disable_xml_rpc  = isset( $settings['disable_xml_rpc_request'] ) && 'on' === $settings['disable_xml_rpc_request'] ? 'Enabled' : 'Disabled';

		return "-- LoginPress Limit Login Attempts --\n" .
				"Allowed Login Attempts:     {$attempts_allowed}\n" .
				"Lockout Duration (Minutes): {$minutes_lockout}\n" .
				"Lockout Message:            {$lockout_message}\n" .
				"Managed IP Addresses:       {$ip_add_remove}\n" .
				"Disable XML-RPC:            {$disable_xml_rpc}\n";
	}

	/**
	 * Returns the hide login info.
	 *
	 * @access public
	 * @package LoginPress
	 * @since 5.0.0
	 * @version 7.0.0
	 * @return string
	 */
	public static function get_hide_login_logs() {
		$settings = get_option( 'loginpress_hidelogin', array() );

		$rename_login_slug    = esc_html( $settings['rename_login_slug'] ?? 'Not Set' );
		$is_rename_send_email = isset( $settings['is_rename_send_email'] ) && 'on' === $settings['is_rename_send_email'] ? 'Yes' : 'No';
		$rename_email_send_to = esc_html( $settings['rename_email_send_to'] ?? 'Not Set' );

		return "-- LoginPress Hide Login Settings --\n" .
				"Rename Login Slug:         {$rename_login_slug}\n" .
				"Send Email Notification:   {$is_rename_send_email}\n" .
				"Email Recipients:          {$rename_email_send_to}\n";
	}

	/**
	 * Returns the social login info.
	 *
	 * @access public
	 * @package LoginPress
	 * @since 5.0.0
	 * @return string
	 */
	public static function get_social_login_logs() {
		$social_login_settings = get_option( 'loginpress_social_logins', array() );

		// General Settings.
		$enable_social_login_links = isset( $social_login_settings['enable_social_login_links'] ) && ! empty( $social_login_settings['enable_social_login_links'] ) ? implode( ', ', array_keys( $social_login_settings['enable_social_login_links'] ) ) : 'None';
		$social_login_button_label = isset( $social_login_settings['social_login_button_label'] ) && ! empty( $social_login_settings['social_login_button_label'] ) ? $social_login_settings['social_login_button_label'] : 'Login with %provider%';
		$social_button_styles      = isset( $social_login_settings['social_button_styles'] ) && ! empty( $social_login_settings['social_button_styles'] ) ? $social_login_settings['social_button_styles'] : 'default';
		$social_button_position    = isset( $social_login_settings['social_button_position'] ) && ! empty( $social_login_settings['social_button_position'] ) ? $social_login_settings['social_button_position'] : 'below';

		$log = "-- LoginPress Social Login Settings --\n" .
				"Enable Social Login On:     {$enable_social_login_links}\n" .
				"Social Login Button Label:  {$social_login_button_label}\n" .
				"Button Styles:              {$social_button_styles}\n" .
				"Button Position:            {$social_button_position}\n";

				$providers = array( 'facebook', 'twitter', 'gplus', 'linkedin', 'microsoft', 'github', 'discord', 'wordpress', 'apple', 'amazon', 'twitch', 'pinterest', 'spotify', 'reddit', 'disqus' );

		foreach ( $providers as $provider ) {
			if ( isset( $social_login_settings[ $provider ] ) && 'on' === $social_login_settings[ $provider ] ) {
				$provider_status = isset( $social_login_settings[ $provider . '_status' ] ) ? $social_login_settings[ $provider . '_status' ] : 'Not verified';
				$log            .= ucfirst( $provider ) . ' Status:            ' . esc_html( $provider_status ) . "\n";
			}
		}

		return $log;
	}

	/**
	 * Checks if an addon is active.
	 *
	 * @param array<string, mixed> $addons Addons option.
	 * @since 7.0.0
	 * @param string               $slug   Addon slug.
	 * @return bool
	 */
	private static function loginpress_is_addon_active( $addons, $slug ) {
		if ( ! is_array( $addons ) || ! is_string( $slug ) || '' === $slug ) {
			return false;
		}

		return isset( $addons[ $slug ]['is_active'] ) && $addons[ $slug ]['is_active'];
	}

	/**
	 * Appends addon log output when the addon is active.
	 *
	 * @since 7.0.0
	 * @param array<string, mixed> $addons   Addons option.
	 * @param string               $slug     Addon slug.
	 * @param callable             $callback Log builder callback.
	 * @return string
	 */
	private static function loginpress_get_addon_logs_if_active( $addons, $slug, $callback ) {
		if ( ! self::loginpress_is_addon_active( $addons, $slug ) || ! is_callable( $callback ) ) {
			return '';
		}

		return (string) call_user_func( $callback );
	}

	/**
	 * Returns the login redirects info.
	 *
	 * @since 7.0.0
	 * @return string
	 */
	public static function loginpress_get_login_redirects_logs() {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
		$roles = get_option( 'loginpress_redirects_role', array() );
		$count = is_array( $roles ) ? count( $roles ) : 0;

		$log  = "-- LoginPress Login Redirects --\n";
		$log .= 'Role redirect rules:      ' . $count . "\n";

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
		$groups = get_option( 'loginpress_redirects_group', array() );
		$log   .= 'LearnDash group rules:    ' . ( is_array( $groups ) ? count( $groups ) : 0 ) . "\n";

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
		$llms = get_option( 'loginpress_redirects_llms', array() );
		$log .= 'LifterLMS rules:          ' . ( is_array( $llms ) ? count( $llms ) : 0 ) . "\n";

		return $log;
	}

	/**
	 * Returns the login widget info.
	 *
	 * @since 7.0.0
	 * @return string
	 */
	public static function loginpress_get_login_widget_logs() {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
		$attrs = get_option( 'loginpress_block_attributes', array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Option value from DB, not raw request input.

		return "-- LoginPress Login Widget --\n" .
			'Block attributes saved:   ' . ( is_array( $attrs ) && ! empty( $attrs ) ? 'Yes' : 'No' ) . "\n";
	}

	/**
	 * Returns the integration info.
	 *
	 * @since 7.0.0
	 * @param array<string, mixed> $settings Integration settings.
	 * @return string
	 */
	public static function loginpress_get_integration_logs( $settings ) {
		$log  = "-- LoginPress Integrations --\n";
		$log .= LoginPress_Options_Registry::loginpress_encode_for_log(
			LoginPress_Options_Registry::loginpress_redact_sensitive( $settings )
		) . "\n";

		return $log;
	}
}
