<?php
/**
 * LoginPress Customizer Entities Class.
 *
 * Some functions are moved into traits to keep main file slimmer.
 *
 * @package   LoginPress
 * @since 1.0.0
 * @version 6.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ignore next line for PHPStan analysis.
 *
 * @phpstan-ignore-next-line
 */
require_once LOGINPRESS_DIR_PATH . 'classes/customizer/loginpress-customizer-core-trait.php';
/**
 * Ignore next line for PHPStan analysis.
 *
 * @phpstan-ignore-next-line
 */
require_once LOGINPRESS_DIR_PATH . 'classes/customizer/loginpress-customizer-layout-trait.php';
/**
 * Ignore next line for PHPStan analysis.
 *
 * @phpstan-ignore-next-line
 */
require_once LOGINPRESS_DIR_PATH . 'classes/customizer/loginpress-customizer-sections-trait.php';
/**
 * Ignore next line for PHPStan analysis.
 *
 * @phpstan-ignore-next-line
 */
require_once LOGINPRESS_DIR_PATH . 'classes/customizer/loginpress-customizer-background-trait.php';
/**
 * Ignore next line for PHPStan analysis.
 *
 * @phpstan-ignore-next-line
 */
require_once LOGINPRESS_DIR_PATH . 'classes/customizer/loginpress-customizer-form-trait.php';
/**
 * Ignore next line for PHPStan analysis.
 *
 * @phpstan-ignore-next-line
 */
require_once LOGINPRESS_DIR_PATH . 'classes/customizer/loginpress-customizer-messages-trait.php';

/**
 * LoginPress Customizer Entities Class.
 *
 * Handles customizer functionality for LoginPress.
 *
 * @package   LoginPress
 * @since 1.0.0
 * @version 3.0.0
 */
class LoginPress_Customizer {
	use LoginPress_Customizer_Core;
	use LoginPress_Customizer_Layout;
	use LoginPress_Customizer_Sections;
	use LoginPress_Customizer_Background;
	use LoginPress_Customizer_Form;
	use LoginPress_Customizer_Messages;

	/**
	 * Variable that Check for LoginPress Key.
	 *
	 * @var array<string, mixed>|string
	 * @since 1.0.0
	 * @version 3.0.0
	 */
	public $loginpress_key;

	/**
	 * Variable that Check for LoginPress Settings.
	 *
	 * @var array<string, mixed>
	 * @since 6.0.0
	 */
	public $loginpress_settings;

	/**
	 * LoginPress template name.
	 *
	 * @since 1.6.4
	 * @var string LoginPress template name.
	 */
	public $loginpress_preset;

	/**
	 * Login-screen WP_Error captured from core filters.
	 *
	 * Fallback for `login_error_messages()` when wp-login.php is loaded outside
	 * the global scope (e.g. by a hide-login feature) and `global $errors` is not set.
	 *
	 * @since 7.0.0
	 * @var WP_Error|null
	 */
	private $loginpress_login_screen_errors = null;

	/**
	 * Class constructor
	 *
	 * @since 1.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function __construct() {
		$this->loginpress_key      = get_option( 'loginpress_customization' );
		$this->loginpress_settings = get_option( 'loginpress_setting' );
		$this->loginpress_preset   = loginpress_get_customize_preset();
		$this->hooks();
	}


	/**
	 * Hook into actions and filters.
	 *
	 * @since 1.0.0
	 * @version 6.0.0
	 * @return void
	 */
	private function hooks() {
		add_filter( 'login_title', array( $this, 'login_page_title' ), 99 );
		add_filter( 'login_headerurl', array( $this, 'login_page_logo_url' ) );
		if ( version_compare( $GLOBALS['wp_version'], '5.2', '<' ) ) {
			add_filter( 'login_headertitle', array( $this, 'login_page_logo_title' ) );
		} else {
			add_filter( 'login_headertext', array( $this, 'login_page_logo_title' ) );
		}

		add_filter( 'login_errors', array( $this, 'login_error_messages' ) );
		add_filter( 'wp_login_errors', array( $this, 'loginpress_capture_login_screen_errors' ), PHP_INT_MAX );
		add_filter( 'registration_errors', array( $this, 'loginpress_capture_login_screen_errors' ), PHP_INT_MAX );
		add_filter( 'lostpassword_errors', array( $this, 'loginpress_capture_login_screen_errors' ), PHP_INT_MAX );
		add_filter( 'login_message', array( $this, 'change_welcome_message' ), 1, 1 );
		add_action( 'customize_register', array( $this, 'customize_login_panel' ) );
		add_action( 'login_footer', array( $this, 'login_page_custom_footer' ) );
		add_filter( 'site_icon_meta_tags', array( $this, 'login_page_custom_favicon' ), 1, 1 );
		add_action( 'login_head', array( $this, 'login_page_custom_head' ) );
		add_action( 'woocommerce_login_form', array( $this, 'loginpress_wc_login_page_url_redirection' ) );
		add_action( 'init', array( $this, 'redirect_to_custom_page' ) );
		add_action( 'admin_menu', array( $this, 'menu_url' ), 10 );
		add_filter( 'wp_login_errors', array( $this, 'remove_error_messages_in_wp_customizer' ), 10, 2 );
		add_filter( 'enable_login_autofocus', array( $this, 'loginpress_disable_customizer_autofocus' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'loginpress_login_page_scripts' ) );

		if ( version_compare( $GLOBALS['wp_version'], '5.9', '>=' ) ) {
			add_filter( 'login_display_language_dropdown', array( $this, 'loginpress_language_switch' ) );
		}

		/**
		 * This function enqueues scripts and styles in the Customizer.
		 */
		add_action( 'customize_controls_enqueue_scripts', array( $this, 'loginpress_customizer_js' ) );

		/**
		 * This function is triggered on the initialization of the Previewer in the Customizer.
		 * We add actions that pertain to the Previewer window here.
		 * The actions added here are triggered only in the Previewer and not in the Customizer.
		 *
		 * @since 1.0.23
		 * @version 7.0.0
		 */
		add_action( 'customize_preview_init', array( $this, 'loginpress_customizer_previewer_js' ) );
		add_filter( 'woocommerce_process_login_errors', array( $this, 'loginpress_woo_login_errors' ), 10, 3 );

		if ( $this->loginpress_ext_username_enabled() ) {
			add_filter( 'sanitize_user', array( $this, 'loginpress_sanitize_username' ), 10, 3 );
		}

		if ( is_multisite() && (bool) apply_filters( 'loginpress_multisite_ext_username_enabled', $this->loginpress_ext_username_enabled() ) ) {
			add_filter( 'wpmu_validate_user_signup', array( $this, 'loginpress_wpmu_validate_user_signup' ) );
		}
	}

	/**
	 * Login Page Custom Favicon ( Overwrites the default meta tags if favicon is set from LoginPress ).
	 *
	 * @param array<string> $meta_tags default meta tags for login page.
	 * @return array<string> $meta_tags modified meta tags for login page.
	 *
	 * @since 3.0.0
	 */
	public function login_page_custom_favicon( $meta_tags ) {
		$login_favicon = 'off';
		if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['login_favicon'] ) ) {
			$login_favicon = $this->loginpress_key['login_favicon'];
		}

		if ( has_site_icon() && ! empty( $login_favicon ) ) {
			/**
			 * If Login favicon is set then only show the favicon of login page else site icon will be shown.
			 */
			if ( 'off' !== $login_favicon && function_exists( 'login_header' ) ) {
				unset( $meta_tags );
				$meta_tags[] = '<link rel="shortcut icon" href="' . esc_url( $login_favicon ) . '" type="image/x-icon" />';
			}
		}
		return $meta_tags;
	}

	/**
	 * Login Page YouTube Video Background scripts.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function loginpress_login_page_scripts() {
		$loginpress_customization = get_option( 'loginpress_customization' );
		$loginpress_yt_id         = isset( $loginpress_customization['yt_video_id'] ) && ! empty( $loginpress_customization['yt_video_id'] ) ? $loginpress_customization['yt_video_id'] : false;

		if ( $loginpress_yt_id ) {
			wp_enqueue_script( 'loginpress-yt-iframe', 'https://www.youtube.com/iframe_api', array(), LOGINPRESS_VERSION, true );
		}
		if ( $this->loginpress_key && is_array( $this->loginpress_key ) && array_key_exists( 'customize_logo_hover_title', $this->loginpress_key ) && ! empty( $this->loginpress_key['customize_logo_hover_title'] ) ) {
			?>
			<script type="text/javascript">
				document.addEventListener('DOMContentLoaded', function() {
					// Target all links specifically within the login container.
					var links = document.querySelectorAll('.login a');
					links.forEach(function(link) {
						// Trim removes extra whitespace/newlines.
						var linkText = link.textContent || link.innerText;
						link.setAttribute('title', linkText.trim());
					});
				});
			</script>
			<?php
		}
	}

	/**
	 * Enqueue jQuery and use wp_localize_script.
	 *
	 * @since 1.0.9
	 * @version 7.0.0
	 * @return void
	 */
	public function loginpress_customizer_js() {
		/*
		* Our Customizer script.
		*
		* Dependencies: Customizer Controls script (core).
		*/
		wp_enqueue_script( 'jquery' );
		loginpress_enqueue_script_asset( 'loginpress-control-script', 'classes/customizer/js/customizer.js', array( 'customize-controls' ), true );
		loginpress_enqueue_script_asset( 'loginpress-customize-control', 'classes/customizer/js/customize-controls.js', array( 'jquery' ), true );
		loginpress_enqueue_script_asset( 'loginpress-color-picker-iris-script', 'classes/customizer/js/controls/loginpress-color-picker-alpha-control.js', array( 'wp-color-picker' ), true );

		// Get Background URL for use in Customizer JS.
		$loginpress_bg     = get_option( 'loginpress_customization' );
		$cap_type          = isset( $this->loginpress_settings['recaptcha_type'] ) ? $this->loginpress_settings['recaptcha_type'] : 'v2-robot'; // 1.2.1
		$loginpress_bg_url = $loginpress_bg['setting_background'] ? $loginpress_bg['setting_background'] : false;

		/**
		 * Included in version 1.2.0.
		 */
		if (
			( isset( $_GET['autofocus'] ) && is_array( $_GET['autofocus'] ) && isset( $_GET['autofocus']['panel'] ) && 'loginpress_panel' === sanitize_text_field( wp_unslash( $_GET['autofocus']['panel'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display purposes.
			|| ( isset( $_GET['autofocus'] ) && 'loginpress_panel' === sanitize_text_field( wp_unslash( $_GET['autofocus'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy deep link format.
		) {
			$loginpress_auto_focus = true;
		} else {
			$loginpress_auto_focus = false;
		}

		// Check if WPS Hide Login plugin is actually active (not just installed).
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$wps_hide_login_active = is_plugin_active( 'wps-hide-login/wps-hide-login.php' ) || class_exists( '\WPS\WPS_Hide_Login\Plugin' );
		$login_url             = wp_login_url();
		$parsed_login_url      = wp_parse_url( $login_url );
		$login_path            = isset( $parsed_login_url['path'] ) ? $parsed_login_url['path'] : '/wp-login.php';
		$default_path          = '/wp-login.php';
		// Only use custom login URL if WPS Hide Login is active AND path is different.
		$use_custom_login_url = $wps_hide_login_active && ( $login_path !== $default_path );

		// Array for localize.
		$loginpress_localize = array(
			'admin_url'               => esc_url( admin_url() ),
			'ajaxurl'                 => esc_url( admin_url( 'admin-ajax.php' ) ),
			'plugin_url'              => esc_url( plugins_url() ),
			'login_theme'             => $this->loginpress_preset,
			'loginpress_bg_url'       => $loginpress_bg_url ? esc_url( $loginpress_bg_url ) : false,
			'preset_nonce'            => wp_create_nonce( 'loginpress-preset-nonce' ),
			'attachment_nonce'        => wp_create_nonce( 'loginpress-attachment-nonce' ),
			'preset_loader'           => esc_url( includes_url( 'js/tinymce/skins/lightgray/img/loader.gif' ) ),
			'autoFocusPanel'          => $loginpress_auto_focus,
			'recaptchaType'           => $cap_type,
			'filter_bg'               => esc_url( apply_filters( 'loginpress_default_bg', '' ) ),
			'video_mediums_supported' => loginpress_version_compare( LOGINPRESS_VERSION, '7.0.0', '>=' ) && defined( 'LOGINPRESS_PRO_VERSION' ) && loginpress_version_compare( LOGINPRESS_PRO_VERSION, '7.0.0', '>=' ),
			'login_url'               => esc_url( $login_url ),
			'use_custom_login_url'    => $use_custom_login_url,
			'translated_strings'      => array(
				'wrong_yt_id'    => _x( 'Wrong YouTube Video ID', 'Wrong YouTube Video ID (Customizer)', 'loginpress' ),
				'sample_error'   => __( '<strong>Error:</strong> Sample error message. <a href="#">Lost your password?</a>', 'loginpress' ),
				'sample_warning' => __( 'Sample warning message with a <a href="#">link</a>.', 'loginpress' ),
				/* translators: %s: Contrast ratio, e.g. 2.3. */
				'low_contrast'   => __( 'Low contrast: text and background are %s:1. WCAG AA needs at least 4.5:1, so this message may be hard to read.', 'loginpress' ),
			),
		);

		$loginpress_customizer_localize = array(
			'translations' => array(
				'title'    => _x( 'Add Images to Gallery', 'Add Images to Gallery (Customizer)', 'loginpress' ),
				'btn_text' => _x( 'Add to Gallery', 'Add to Gallery Button Text (Customizer)', 'loginpress' ),
			),
		);

		wp_localize_script( 'loginpress-customize-control', 'loginpress_script', $loginpress_localize );
		wp_localize_script( 'loginpress-control-script', 'loginpress_customizer', $loginpress_customizer_localize );
	}

	/**
	 * This function is called only on the Previewer and enqueues scripts and styles.
	 * Our Customizer script.
	 *
	 * Dependencies: Customizer Preview script (core).
	 *
	 * @since 1.0.23
	 * @return void
	 */
	public function loginpress_customizer_previewer_js() {
		loginpress_enqueue_style_asset( 'loginpress-customizer-previewer-style', 'classes/customizer/css/style-previewer.css' );
		loginpress_enqueue_script_asset( 'loginpress-customizer-previewer-script', 'classes/customizer/js/customizer-previewer.js', array( 'customize-preview' ), true );
	}

	/**
	 * Creates a method for setting and controlling LoginPress_Range_Control.
	 *
	 *     Range control configuration.
	 * }
	 *
	 * @since 1.1.3
	 * @version 7.0.0
	 * @param mixed                $wp_customize The WordPress Customize object.
	 * @param array<string>        $control The control name.
	 * @param array<string>        $default_val The default value.
	 * @param array<string>        $label The label for the control.
	 * @param array<string, mixed> $config {.
	 *     @type array<array<string, mixed>> $attrs    Input attributes array.
	 *     @type array<string>               $unit     Unit array.
	 *     @type string                      $section  Section name.
	 *     @type int                         $index    Control index.
	 *     @type string|int                  $priority Control priority.
	 * @return void
	 */
	public function loginpress_range_setting( $wp_customize, $control, $default_val, $label, $config ) {
		$input_attr = $config['attrs'];
		$unit       = $config['unit'];
		$section    = $config['section'];
		$index      = $config['index'];
		$priority   = isset( $config['priority'] ) ? $config['priority'] : '';

		$wp_customize->add_setting(
			"loginpress_customization[{$control[$index]}]",
			array(
				'default'           => $default_val[ $index ],
				'type'              => 'option',
				'capability'        => 'manage_options',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'absint',
			)
		);

		$wp_customize->add_control(
			new LoginPress_Range_Control(
				$wp_customize,
				"loginpress_customization[{$control[$index]}]",
				array(
					'type'        => 'loginpress-range',
					'label'       => $label[ $index ],
					'section'     => $section,
					'priority'    => $priority,
					'settings'    => "loginpress_customization[{$control[$index]}]",
					'default'     => $default_val[ $index ],
					'input_attrs' => $input_attr[ $index ],
					'unit'        => $unit[ $index ],
				)
			)
		);
	}


	/**
	 * Creates a method for setting and controlling LoginPress_Group_Control.
	 *
	 * @param mixed         $wp_customize The WordPress Customize object.
	 * @param array<string> $control The control name.
	 * @param array<string> $label The label for the control.
	 * @param array<string> $info_test The information text.
	 * @param string        $section The section name.
	 * @param int           $index The index of the control.
	 * @param string|int    $priority To set the Priority of the section.
	 *
	 * @return mixed The modified WordPress Customize object.
	 *
	 * @since 1.1.3
	 */
	public function loginpress_group_setting( $wp_customize, $control, $label, $info_test, $section, $index, $priority = '' ) {
		$wp_customize->add_setting(
			"loginpress_customization[{$control[$index]}]",
			array(
				'default'           => '',
				'type'              => 'option',
				'capability'        => 'manage_options',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		$wp_customize->add_control(
			new LoginPress_Group_Control(
				$wp_customize,
				"loginpress_customization[{$control[$index]}]",
				array(
					'settings'  => "loginpress_customization[{$control[$index]}]",
					'label'     => $label[ $index ],
					'section'   => $section,
					'type'      => 'group',
					'info_text' => $info_test[ $index ],
					'priority'  => $priority,
				)
			)
		);
	}

	/**
	 * Creates a method for setting and controlling WP_Customize_Color_Control.
	 *
	 * @param mixed         $wp_customize The WordPress Customize object.
	 * @param array<string> $control The control name.
	 * @param array<string> $label The label for the control.
	 * @param string        $section The section name.
	 * @param int           $index The index of the control.
	 * @param string|int    $priority To set the Priority of the section.
	 * @param string|null   $default_value Optional. Default value for the setting (e.g. for new options never saved).
	 * @param string|null   $description Optional. Control description shown under the label in the Customizer.
	 *
	 * @return mixed The modified WordPress Customize object.
	 * @since 1.1.3
	 * @version 6.2.0
	 */
	public function loginpress_color_setting( $wp_customize, $control, $label, $section, $index, $priority = '', $default_value = null, $description = null ) {
		$setting_args = array(
			'type'              => 'option',
			'capability'        => 'manage_options',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
		);
		if ( null !== $default_value ) {
			$setting_args['default'] = $default_value;
		}
		$wp_customize->add_setting(
			"loginpress_customization[{$control[$index]}]",
			$setting_args
		);

		$control_args = array(
			'label'       => $label[ $index ],
			'section'     => $section,
			'settings'    => "loginpress_customization[{$control[$index]}]",
			'priority'    => $priority,
			'input_attrs' => array(
				'name'               => $label[ $index ],
				'data-alpha-enabled' => 'true',
			),
		);
		if ( null !== $description && '' !== $description ) {
			$control_args['description'] = $description;
		}

		$wp_customize->add_control(
			new LoginPress_Color_Picker_Alpha(
				$wp_customize,
				"loginpress_customization[{$control[$index]}]",
				$control_args
			)
		);
	}

	/**
	 * Creates a thematic break.
	 *
	 * @param mixed         $wp_customize The WordPress Customize object.
	 * @param array<string> $control The control name.
	 * @param string        $section The section name.
	 * @param int           $index The index of the control.
	 * @param string|int    $priority To set the Priority of the section.
	 *
	 * @return void
	 * @since 1.1.3
	 * @version 3.0.0
	 */
	public function loginpress_hr_setting( $wp_customize, $control, $section, $index, $priority = '' ) {
		if ( isset( $control[ $index ] ) ) {
			$wp_customize->add_setting(
				"loginpress_customization[{$control[$index]}]",
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Misc_Control(
					$wp_customize,
					"loginpress_customization[{$control[$index]}]",
					array(
						'section'  => $section,
						'type'     => 'hr',
						'priority' => $priority,
					)
				)
			);
		}
	}



	/**
	 * Manage the Login Footer Links.
	 *
	 * @since   1.0.0
	 * @version 7.0.0
	 * @return void
	 */
	public function login_page_custom_footer() {
		$position = $this->loginpress_footer_love_position_class();

		/**
		 * Add functionality of disabling the templates of LoginPress.
		 *
		 * @since 1.6.4
		 */
		$disable_default_style = (bool) apply_filters( 'loginpress_disable_default_style', false );

		if ( 'default1' === $this->loginpress_preset && $disable_default_style ) {
			require_once LOGINPRESS_DIR_PATH . 'include/login-footer.php';
		}

		$this->loginpress_render_show_love( $position );
		$this->loginpress_render_footer_copyright();

		/**
		 * Include LoginPress script in footer.
		 *
		 * @since 1.2.2
		 */
		require_once LOGINPRESS_DIR_PATH . 'js/script-login.php';
	}

	/**
	 * CSS class suffix for brand/love position.
	 *
	 * @since 7.0.0
	 * @return string
	 */
	private function loginpress_footer_love_position_class() {
		if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['show_love_position'] ) && 'left' === $this->loginpress_key['show_love_position'] ) {
			return ' love-position';
		}
		return '';
	}

	/**
	 * Output the "Powered by LoginPress" brand markup when enabled.
	 *
	 * @since 7.0.0
	 * @param string $position Position class suffix.
	 * @return void
	 */
	private function loginpress_render_show_love( $position ) {
		$show_love = true;
		if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['loginpress_show_love'] ) && 1 != $this->loginpress_key['loginpress_show_love'] ) { // phpcs:ignore
			$show_love = false;
		}
		if ( empty( $this->loginpress_key ) || $show_love ) {
			echo '<div class="loginpress-show-love' . esc_attr( $position ) . '">' . esc_html__( 'Powered by:', 'loginpress' ) . ' <a href="https://wpbrigade.com" target="_blank" rel="noopener noreferrer">' . esc_html__( 'LoginPress', 'loginpress' ) . '</a></div>';
		}
	}

	/**
	 * Output footer wrapper and optional copyright block.
	 *
	 * @since 7.0.0
	 * @return void
	 */
	private function loginpress_render_footer_copyright() {
		echo '<div class="footer-wrapper">';
		echo '<div class="footer-cont">';

		if ( $this->loginpress_key ) {
			do_action( 'loginpress_footer_menu' );

			if ( isset( $this->loginpress_key['login_copy_right_display'] ) && true === $this->loginpress_key['login_copy_right_display'] ) {
				echo '<div class="copyRight">' . wp_kses_post( apply_filters( 'loginpress_footer_copyright', $this->loginpress_footer_copyright_text() ) ) . '</div>';
			}
		}
		echo '</div></div>';
	}

	/**
	 * Resolve footer copyright text, expanding $YEAR$ placeholders.
	 *
	 * @since 7.0.0
	 * @return string
	 */
	private function loginpress_footer_copyright_text() {
		if ( isset( $this->loginpress_key['login_footer_copy_right'] ) && ! empty( $this->loginpress_key['login_footer_copy_right'] ) && strpos( $this->loginpress_key['login_footer_copy_right'], '$YEAR$' ) !== false ) {
			$this->loginpress_key['login_footer_copy_right'] = str_replace( '$YEAR$', gmdate( 'Y' ), $this->loginpress_key['login_footer_copy_right'] );
		}

		if ( array_key_exists( 'login_footer_copy_right', $this->loginpress_key ) && ! empty( $this->loginpress_key['login_footer_copy_right'] ) ) {
			return $this->loginpress_key['login_footer_copy_right'];
		}

		return sprintf(
			// translators: Rights Reserved.
			esc_html__( '© %1$s %2$s, All Rights Reserved.', 'loginpress' ),
			gmdate( 'Y' ),
			get_bloginfo( 'name' )
		);
	}

	/**
	 * Manage the Login Head
	 *
	 * @return void
	 * @since 1.0.0
	 * @version 6.0.0
	 */
	public function login_page_custom_head() {
		add_filter( 'gettext', array( $this, 'change_lostpassword_message' ), 20, 3 );
		add_filter( 'gettext', array( $this, 'change_username_label' ), 20, 3 );
		// Include CSS File in header.
		$has_custom_js = false;
		if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['loginpress_custom_js'] ) && ! empty( $this->loginpress_key['loginpress_custom_js'] ) ) {
			$has_custom_js = true;
		}
		if ( $has_custom_js ) { // 1.2.2
			wp_enqueue_script( 'jquery' );
		}

		/**
		 * Add functionality of disabling the templates of LoginPress.
		 *
		 * @since 1.6.4
		 */
		$disable_default_style = (bool) apply_filters( 'loginpress_disable_default_style', false );

		if ( ! $disable_default_style || 'default1' !== $this->loginpress_preset ) {
			require_once LOGINPRESS_DIR_PATH . 'css/style-presets.php';
			require_once LOGINPRESS_DIR_PATH . 'css/style-login.php';
		}

		do_action( 'loginpress_header_menu' );

		/**
		 * Filter for changing the lost password URL of lifter LMS plugin to default Lost Password URL of WordPress.
		 * By using this filter, you can prevent the redirection of lost password to Lifter LMS's lost password page over lost password link.
		 *
		 * @param bool $value
		 *
		 * @since 1.5.3
		 */
		if ( apply_filters( 'loginpress_llms_lostpassword_url', false ) ) {
			remove_filter( 'lostpassword_url', 'llms_lostpassword_url', 10 );
		}

		if ( ! has_site_icon() && ! is_customize_preview() ) {
			$login_favicon = 'off';
			if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['login_favicon'] ) ) {
				$login_favicon = $this->loginpress_key['login_favicon'];
			}

			if ( 'off' !== $login_favicon && function_exists( 'login_header' ) ) {
				echo '<link rel="shortcut icon" href="' . esc_url( $login_favicon ) . '" />';
			}
		}
	}

	/**
	 * Redirecting the WooCommerce lost password url to default WP lost password url.
	 *
	 * @since 3.0.8
	 * @return void
	 */
	public function loginpress_wc_login_page_url_redirection() {
		$loginpress_setting = get_option( 'loginpress_setting' );
		$lostpassword_url   = isset( $loginpress_setting['lostpassword_url'] ) ? $loginpress_setting['lostpassword_url'] : 'off';

		if ( 'on' === $lostpassword_url ) {
			remove_filter( 'lostpassword_url', 'wc_lostpassword_url', 10 );
		}
	}

	/**
	 * Filters the Languages select input activation on the login screen.
	 *
	 * @since 1.5.11
	 * @version 7.0.0
	 * @return bool
	 */
	public function loginpress_language_switch() { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameter required by WordPress filter.
		$language_switcher = isset( $this->loginpress_settings['enable_language_switcher'] ) ? $this->loginpress_settings['enable_language_switcher'] : 'off';

		return 'off' === $language_switcher;
	}
}
