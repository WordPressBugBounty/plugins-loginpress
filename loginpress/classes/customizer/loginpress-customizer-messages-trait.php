<?php
/**
 * LoginPress Customizer Messages Trait.
 *
 * Handles customizer messages functionality for LoginPress.
 *
 * @package   LoginPress
 * @subpackage Traits\Customizer
 * @since     6.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Customizer_Messages' ) ) {
	/**
	 * LoginPress Customizer Messages Trait.
	 *
	 * Handles customizer messages functionality for LoginPress.
	 *
	 * @package   LoginPress
	 * @subpackage Traits\Customizer
	 * @since     6.1.0
	 */
	trait LoginPress_Customizer_Messages {

		/**
		 * Setup error section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_error_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_section(
				'section_error',
				array(
					'title'       => __( 'Error Messages', 'loginpress' ),
					'description' => '',
					'priority'    => 30,
					'panel'       => 'loginpress_panel',
				)
			);

			$error = 0;
			while ( $error < 11 ) :
				$wp_customize->add_setting(
					"loginpress_customization[{$loginpress_error_control[$error]}]",
					array(
						'default'           => $loginpress_error_default[ $error ],
						'type'              => 'option',
						'capability'        => 'manage_options',
						'transport'         => 'postMessage',
						'sanitize_callback' => 'wp_kses_post',
					)
				);

				$wp_customize->add_control(
					"loginpress_customization[{$loginpress_error_control[$error]}]",
					array(
						'label'    => $loginpress_error_label[ $error ],
						'section'  => 'section_error',
						'priority' => 5,
						'settings' => "loginpress_customization[{$loginpress_error_control[$error]}]",
					)
				);
				++$error;
			endwhile;

			$this->add_message_color_control(
				$wp_customize,
				'error_background_color',
				__( 'Error Message Background Color:', 'loginpress' ),
				__( 'You can change the background color of error messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_error',
				30
			);

			$this->add_message_color_control(
				$wp_customize,
				'error_text_color',
				__( 'Error Message Text Color:', 'loginpress' ),
				__( 'You can change the text color of error messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_error',
				31
			);

			$this->add_message_color_control(
				$wp_customize,
				'error_border_color',
				__( 'Error Message Border Color:', 'loginpress' ),
				__( 'You can change the color of the left border of error messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_error',
				32
			);

			$this->add_message_color_control(
				$wp_customize,
				'warning_background_color',
				__( 'Warning Message Background Color:', 'loginpress' ),
				__( 'You can change the background color of warning messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_error',
				33
			);

			$this->add_message_color_control(
				$wp_customize,
				'warning_text_color',
				__( 'Warning Message Text Color:', 'loginpress' ),
				__( 'You can change the text color of warning messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_error',
				34
			);

			$this->add_message_color_control(
				$wp_customize,
				'warning_border_color',
				__( 'Warning Message Border Color:', 'loginpress' ),
				__( 'You can change the color of the left border of warning messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_error',
				35
			);
		}

		/**
		 * Add an alpha color picker setting and control for a login message type.
		 *
		 * @since 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @param string               $key          Option key inside loginpress_customization.
		 * @param string               $label        Control label.
		 * @param string               $description  Control description.
		 * @param string               $section      Customizer section ID.
		 * @param int                  $priority     Control priority.
		 * @return void
		 */
		private function add_message_color_control( $wp_customize, $key, $label, $description, $section, $priority ) {
			$setting = "loginpress_customization[{$key}]";

			$wp_customize->add_setting(
				$setting,
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_color',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					$setting,
					array(
						'label'       => $label,
						'description' => $description,
						'section'     => $section,
						'priority'    => $priority,
						'settings'    => $setting,
						'input_attrs' => array(
							'name'               => $setting,
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);
		}

		/**
		 * Setup welcome section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_welcome_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_section(
				'section_welcome',
				array(
					'title'       => __( 'Welcome Messages', 'loginpress' ),
					'description' => '',
					'priority'    => 35,
					'panel'       => 'loginpress_panel',
				)
			);

			$welcome = 0;
			while ( $welcome < 5 ) :

				$wp_customize->add_setting(
					"loginpress_customization[{$loginpress_welcome_control[$welcome]}]",
					array(
						'type'              => 'option',
						'capability'        => 'manage_options',
						'transport'         => 'postMessage',
						'sanitize_callback' => $loginpress_welcome_sanitization[ $welcome ],
					)
				);

				$wp_customize->add_control(
					"loginpress_customization[{$loginpress_welcome_control[$welcome]}]",
					array(
						'label'       => $loginpress_welcome_label[ $welcome ],
						'section'     => 'section_welcome',
						'priority'    => 5,
						'settings'    => "loginpress_customization[{$loginpress_welcome_control[$welcome]}]",
						'input_attrs' => array(
							'placeholder' => $loginpress_welcome_default[ $welcome ],
						),
					)
				);

				++$welcome;
			endwhile;

			$wp_customize->add_setting(
				'loginpress_customization[message_background_color]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[message_background_color]',
					array(
						'label'       => __( 'Message Field Background Color:', 'loginpress' ),
						'description' => __( 'You can change the message field background color for all default forms including login, register, and forgot password pages.', 'loginpress' ),
						'section'     => 'section_welcome',
						'priority'    => 30,
						'settings'    => 'loginpress_customization[message_background_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[message_background_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			$this->add_message_color_control(
				$wp_customize,
				'message_text_color',
				__( 'Message Field Text Color:', 'loginpress' ),
				__( 'You can change the text color of info and welcome messages on the login, register, and forgot password pages.', 'loginpress' ),
				'section_welcome',
				31
			);

			$this->add_message_color_control(
				$wp_customize,
				'message_border_color',
				__( 'Message Field Border Color:', 'loginpress' ),
				__( 'You can change the color of the left border of info and welcome messages. Not used when "Message Field Border" is set, because that sets the whole border.', 'loginpress' ),
				'section_welcome',
				32
			);
		}

		/**
		 * Setup footer section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_section(
				'section_footer',
				array(
					'title'       => __( 'Form Footer', 'loginpress' ),
					'description' => '',
					'priority'    => 40,
					'panel'       => 'loginpress_panel',
				)
			);

			$this->setup_footer_lost_password_controls( $wp_customize );
			$this->setup_footer_back_to_controls( $wp_customize );
			$this->setup_footer_copyright_and_love_controls( $wp_customize );
		}

		/**
		 * Setup footer lost password controls.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_lost_password_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_footer', 3, 4 );
			$this->setup_footer_lost_password_text_controls( $wp_customize );
			$this->setup_footer_lost_password_style_controls( $wp_customize );
		}

		/**
		 * Setup footer lost password text controls.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_lost_password_text_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_setting(
				'loginpress_customization[footer_display_text]',
				array(
					'default'           => true,
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_checkbox',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Radio_Control(
					$wp_customize,
					'loginpress_customization[footer_display_text]',
					array(
						'settings' => 'loginpress_customization[footer_display_text]',
						'label'    => __( 'Enable Footer Text:', 'loginpress' ),
						'section'  => 'section_footer',
						'priority' => 5,
						'type'     => 'ios',
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_text]',
				array(
					'default'           => __( 'Lost your password?', 'loginpress' ),
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'wp_kses_post',
				)
			);

			$wp_customize->add_control(
				'loginpress_customization[login_footer_text]',
				array(
					'label'    => __( 'Lost Password Text:', 'loginpress' ),
					'section'  => 'section_footer',
					'priority' => 10,
					'settings' => 'loginpress_customization[login_footer_text]',
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_text_decoration]',
				array(
					'default'           => 'none',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_select',
				)
			);

			$wp_customize->add_control(
				'loginpress_customization[login_footer_text_decoration]',
				array(
					'settings' => 'loginpress_customization[login_footer_text_decoration]',
					'label'    => __( 'Select Text Decoration:', 'loginpress' ),
					'section'  => 'section_footer',
					'priority' => 15,
					'type'     => 'select',
					'choices'  => array(
						'none'         => 'none',
						'overline'     => 'overline',
						'line-through' => 'line-through',
						'underline'    => 'underline',
					),
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_color]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[login_footer_color]',
					array(
						'label'       => __( 'Footer Text Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 20,
						'settings'    => 'loginpress_customization[login_footer_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[login_footer_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_color_hover]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[login_footer_color_hover]',
					array(
						'label'       => __( 'Footer Text Hover Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 25,
						'settings'    => 'loginpress_customization[login_footer_color_hover]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[login_footer_color_hover]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);
		}

		/**
		 * Setup footer lost password style controls.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_lost_password_style_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_font_size]',
				array(
					'default'           => '13',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'absint',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Range_Control(
					$wp_customize,
					'loginpress_customization[login_footer_font_size]',
					array(
						'type'        => 'loginpress-range',
						'label'       => __( 'Text Font Size:', 'loginpress' ),
						'section'     => 'section_footer',
						'settings'    => 'loginpress_customization[login_footer_font_size]',
						'default'     => '13',
						'priority'    => 30,
						'input_attrs' => array(
							'min'    => 0,
							'max'    => 100,
							'step'   => 1,
							'suffix' => 'px',
						),
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_bg_color]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[login_footer_bg_color]',
					array(
						'label'       => __( 'Footer Background Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 35,
						'settings'    => 'loginpress_customization[login_footer_bg_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[login_footer_bg_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			$this->loginpress_hr_setting( $wp_customize, $loginpress_close_control, 'section_footer', 0, 36 );
		}

		/**
		 * Setup footer back to controls.
		 *
		 * @since 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_back_to_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_footer', 4, 40 );
			$this->setup_footer_back_to_text_controls( $wp_customize );
			$this->setup_footer_back_to_style_controls( $wp_customize );
		}

		/**
		 * Setup footer back to text controls.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_back_to_text_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_setting(
				'loginpress_customization[back_display_text]',
				array(
					'default'           => true,
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_checkbox',
				)
			);

			/**
			 * [Enable / Disable Footer Text with LoginPress_Radio_Control]
			 *
			 * @since 1.0.1
			 * @version 1.0.23
			 */
			$wp_customize->add_control(
				new LoginPress_Radio_Control(
					$wp_customize,
					'loginpress_customization[back_display_text]',
					array(
						'settings' => 'loginpress_customization[back_display_text]',
						'label'    => __( 'Enable "Back to" Text:', 'loginpress' ),
						'section'  => 'section_footer',
						'priority' => 45,
						'type'     => 'ios', // light, ios, flat.
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_back_text_decoration]',
				array(
					'default'           => 'none',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_select',

				)
			);

			$wp_customize->add_control(
				'loginpress_customization[login_back_text_decoration]',
				array(
					'settings' => 'loginpress_customization[login_back_text_decoration]',
					'label'    => __( '"Back to" Text Decoration:', 'loginpress' ),
					'section'  => 'section_footer',
					'priority' => 50,
					'type'     => 'select',
					'choices'  => array(
						'none'         => 'none',
						'overline'     => 'overline',
						'line-through' => 'line-through',
						'underline'    => 'underline',
					),
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_back_color]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[login_back_color]',
					array(
						'label'       => __( '"Back to" Text Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 55,
						'settings'    => 'loginpress_customization[login_back_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[login_back_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);
		}

		/**
		 * Setup footer back to style controls.
		 *
		 * @since 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_back_to_style_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_setting(
				'loginpress_customization[login_back_color_hover]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[login_back_color_hover]',
					array(
						'label'       => __( '"Back to" Text Hover Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 60,
						'settings'    => 'loginpress_customization[login_back_color_hover]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[login_back_color_hover]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_back_font_size]',
				array(
					'default'           => '13',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'absint',
				)
			);

			/**
			 * [ Change login_back_font_size Input fields with LoginPress_Range_Control ]
			 *
			 * @since 1.0.1
			 * @version 1.0.23
			 */
			$wp_customize->add_control(
				new LoginPress_Range_Control(
					$wp_customize,
					'loginpress_customization[login_back_font_size]',
					array(
						'type'        => 'loginpress-range',
						'label'       => __( '"Back to" Text Font Size:', 'loginpress' ),
						'section'     => 'section_footer',
						'settings'    => 'loginpress_customization[login_back_font_size]',
						'default'     => '13',
						'priority'    => 65,
						'input_attrs' => array(
							'min'    => 0,
							'max'    => 100,
							'step'   => 1,
							'suffix' => 'px',
						),
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_back_bg_color]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field', // validates 3 or 6 digit HTML hex color code.
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[login_back_bg_color]',
					array(
						'label'       => __( '"Back to" Background Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 70,
						'settings'    => 'loginpress_customization[login_back_bg_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[login_back_bg_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			$this->loginpress_hr_setting( $wp_customize, $loginpress_close_control, 'section_footer', 1, 71 );
		}

		/**
		 * Setup footer copyright and love controls.
		 *
		 * @since 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_copyright_and_love_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_footer', 5, 72 );

			$wp_customize->add_setting(
				'loginpress_customization[loginpress_show_love]',
				array(
					'default'           => true,
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_checkbox',
				)
			);

			$this->setup_footer_copyright_controls( $wp_customize );
			$this->setup_footer_love_controls( $wp_customize );
		}

		/**
		 * Setup footer copyright controls.
		 *
		 * @since 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_copyright_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			/**
			 * [Enable / Disable Footer Text with LoginPress_Radio_Control]
			 *
			 * @since 1.1.3
			 */
			$wp_customize->add_setting(
				'loginpress_customization[login_copy_right_display]',
				array(
					'default'           => false,
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_checkbox',
				)
			);
			$wp_customize->add_control(
				new LoginPress_Radio_Control(
					$wp_customize,
					'loginpress_customization[login_copy_right_display]',
					array(
						'settings' => 'loginpress_customization[login_copy_right_display]',
						'section'  => 'section_footer',
						'priority' => 73,
						'type'     => 'ios', // light, ios, flat.
						'label'    => __( 'Enable Copyright Note:', 'loginpress' ),
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[copyright_background_color]',
				array(
					'default'           => '',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[copyright_background_color]',
					array(
						'label'       => __( '"Copyright" Background Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 74,
						'settings'    => 'loginpress_customization[copyright_background_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[copyright_background_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			// Form Footer Text Color.
			$wp_customize->add_setting(
				'loginpress_customization[copyright_text_color]',
				array(
					'default'           => '',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[copyright_text_color]',
					array(
						'label'       => __( '"Copyright" Text Color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 75,
						'settings'    => 'loginpress_customization[copyright_text_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[copyright_text_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[login_footer_copy_right]',
				array(
					'default'           => sprintf(
						// translators: Rights Reserved.
						__( '© %1$s %2$s, All Rights Reserved.', 'loginpress' ),
						'$YEAR$',
						get_bloginfo( 'name' )
					),
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'wp_kses_post',
				)
			);
			$wp_customize->add_control(
				'loginpress_customization[login_footer_copy_right]',
				array(
					'label'       => __( 'Copyright Note:', 'loginpress' ),
					'description' => sprintf(
						// translators: Copyright Note.
						__( '%1$s will be replaced with the current year.', 'loginpress' ),
						'<code>$YEAR$</code>'
					),
					'type'        => 'textarea',
					'section'     => 'section_footer',
					'priority'    => 77,
					'settings'    => 'loginpress_customization[login_footer_copy_right]',
				)
			);
		}

		/**
		 * Setup footer love controls.
		 *
		 * @since 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_footer_love_controls( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			/**
			 * [Enable / Disable Footer Text with LoginPress_Radio_Control]
			 *
			 * @since 1.0.1
			 * @version 1.0.23
			 */
			$wp_customize->add_control(
				new LoginPress_Radio_Control(
					$wp_customize,
					'loginpress_customization[loginpress_show_love]',
					array(
						'settings' => 'loginpress_customization[loginpress_show_love]',
						'section'  => 'section_footer',
						'priority' => 80,
						'type'     => 'ios', // light, ios, flat.
						'label'    => __( 'Show some Love. Please help others learn about this free plugin by placing small link in footer. Thank you very much!', 'loginpress' ),
					)
				)
			);

			/**
			 * [Show some Love – text color for "Powered by: LoginPress".]
			 *
			 * @since 6.2.0
			 */
			$wp_customize->add_setting(
				'loginpress_customization[show_love_text_color]',
				array(
					'default'           => '',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[show_love_text_color]',
					array(
						'label'       => __( 'Show some Love - text color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 81,
						'settings'    => 'loginpress_customization[show_love_text_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[show_love_text_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			/**
			 * [Show some Love – LoginPress link hover color.]
			 *
			 * @since 6.2.0
			 */
			$wp_customize->add_setting(
				'loginpress_customization[show_love_link_hover_color]',
				array(
					'default'           => '',
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				new LoginPress_Color_Picker_Alpha(
					$wp_customize,
					'loginpress_customization[show_love_link_hover_color]',
					array(
						'label'       => __( 'LoginPress link hover color:', 'loginpress' ),
						'section'     => 'section_footer',
						'priority'    => 82,
						'settings'    => 'loginpress_customization[show_love_link_hover_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[show_love_link_hover_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);

			/**
			 * [Love position on footer.]
			 *
			 * @since 1.1.3
			 */
			$wp_customize->add_setting(
				'loginpress_customization[show_love_position]',
				array(
					'default'    => 'right',
					'type'       => 'option',
					'capability' => 'manage_options',
					'transport'  => 'postMessage',
				)
			);

			$wp_customize->add_control(
				'loginpress_customization[show_love_position]',
				array(
					'label'    => __( 'Love Position:', 'loginpress' ),
					'section'  => 'section_footer',
					'priority' => 85,
					'settings' => 'loginpress_customization[show_love_position]',
					'type'     => 'radio',
					'choices'  => array(
						'left'  => __( 'Left', 'loginpress' ),
						'right' => __( 'Right', 'loginpress' ),
					),
				)
			);
			$this->loginpress_hr_setting( $wp_customize, $loginpress_close_control, 'section_footer', 2, 90 );
		}

		/**
		 * Setup custom CSS/JS section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_custom_css_js_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$wp_customize->add_section(
				'loginpress_custom_css_js',
				array(
					'title'       => __( 'Custom CSS/JS', 'loginpress' ),
					'description' => '',
					'priority'    => 50,
					'panel'       => 'loginpress_panel',
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[loginpress_custom_css]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'wp_strip_all_tags',
				)
			);

			$wp_customize->add_control(
				'loginpress_customization[loginpress_custom_css]',
				array(
					'label'       => __( 'Customize CSS:', 'loginpress' ),
					'type'        => 'textarea',
					'section'     => 'loginpress_custom_css_js',
					'priority'    => 5,
					'settings'    => 'loginpress_customization[loginpress_custom_css]',
					'description' => sprintf(
						// translators: Customize CSS.
						__( 'Custom CSS does not make effect live. For preview please save the setting and visit %1$s login%2$s page or after save refresh the customizer.', 'loginpress' ),
						'<a href="' . wp_login_url() . '"title="Login" target="_blank">',
						'</a>'
					),
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[loginpress_custom_js]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'wp_strip_all_tags',
				)
			);

			$wp_customize->add_control(
				'loginpress_customization[loginpress_custom_js]',
				array(
					'label'       => __( 'Customize JS:', 'loginpress' ),
					'type'        => 'textarea',
					'section'     => 'loginpress_custom_css_js',
					'priority'    => 10,
					'settings'    => 'loginpress_customization[loginpress_custom_js]',
					'description' => sprintf(
						// translators: Customize JS.
						__( 'Custom JS does not make effect live. For preview please save the setting and visit %1$s login%2$s page or after save refresh the customizer.', 'loginpress' ),
						'<a href="' . wp_login_url() . '"title="Login" target="_blank">',
						'</a>'
					),
				)
			);
		}
	}
}
