<?php
/**
 * LoginPress Customizer Form Trait.
 *
 * Handles customizer form functionality for LoginPress.
 *
 * @package   LoginPress
 * @subpackage Traits\Customizer
 * @since     6.1.0
 * @version   6.2.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


if ( ! trait_exists( 'LoginPress_Customizer_Form' ) ) {
	/**
	 * LoginPress Customizer Form Trait.
	 *
	 * Handles customizer form functionality for LoginPress.
	 *
 * @package   LoginPress
 * @subpackage Traits\Customizer
	 * @since     6.1.0
	 */
	trait LoginPress_Customizer_Form {

		/**
		 * Setup form section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_form_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			// Section for Form Beauty.
			$wp_customize->add_section(
				'section_form',
				array(
					'title'       => __( 'Customize Login Form', 'loginpress' ),
					'description' => '',
					'priority'    => 15,
					'panel'       => 'loginpress_panel',
				)
			);

			$this->setup_form_background_controls( $wp_customize );
			$this->setup_form_layout_controls( $wp_customize );
			$this->setup_form_input_controls( $wp_customize );
			$this->setup_form_label_controls( $wp_customize );
		}

		/**
		 * Form transparency, background image, and form background color.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_form_background_controls( $wp_customize ) {
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_form', 2, 4 );

			/**
			 * Enable / Disable Form Background Image with LoginPress_Radio_Control.
			 *
			 * @since 1.1.3
			 */

			$wp_customize->add_setting(
				'loginpress_customization[setting_form_display_bg]',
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
					'loginpress_customization[setting_form_display_bg]',
					array(
						'settings' => 'loginpress_customization[setting_form_display_bg]',
						'label'    => __( 'Enable Form Transparency:', 'loginpress' ),
						'section'  => 'section_form',
						'priority' => 5,
						'type'     => 'ios',
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[setting_form_background]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_image',
				)
			);

			$wp_customize->add_control(
				new WP_Customize_Image_Control(
					$wp_customize,
					'loginpress_customization[setting_form_background]',
					array(
						'label'    => __( 'Form Background Image:', 'loginpress' ),
						'section'  => 'section_form',
						'priority' => 6,
						'settings' => 'loginpress_customization[setting_form_background]',
					)
				)
			);

			$wp_customize->register_control_type( LoginPress_Color_Picker_Alpha::class );

			$this->loginpress_color_setting( $wp_customize, $loginpress_form_color_control, $loginpress_form_color_label, 'section_form', 0, 7 );
		}

		/**
		 * Form width, height, radius, shadow, opacity, padding, and margin.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_form_layout_controls( $wp_customize ) {
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$form_range_config = array(
				'attrs'   => $loginpress_form_range_attrs,
				'unit'    => $loginpress_form_range_unit,
				'section' => 'section_form',
			);

			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 0,
						'priority' => 15,
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[customize_form_width_mobile]',
				array(
					'default'           => 300,
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'absint',
				)
			);

			$wp_customize->add_control(
				new LoginPress_Range_Control(
					$wp_customize,
					'loginpress_customization[customize_form_width_mobile]',
					array(
						'label'       => __( 'Mobile Form Width:', 'loginpress' ),
						'description' => __( 'Screens up to 767px wide. Set to 0 to use the same value as Form Width.', 'loginpress' ),
						'section'     => 'section_form',
						'priority'    => 16,
						'settings'    => 'loginpress_customization[customize_form_width_mobile]',
						'input_attrs' => array(
							'min'  => 0,
							'max'  => 800,
							'step' => 1,
						),
					)
				)
			);

			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 1,
						'priority' => 20,
					)
				)
			);
			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 2,
						'priority' => 25,
					)
				)
			);
			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 3,
						'priority' => 30,
					)
				)
			);
			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 4,
						'priority' => 35,
					)
				)
			);
			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_button', 0, 44 );
			$form_padding = 0;
			while ( $form_padding < 2 ) :

				$wp_customize->add_setting(
					"loginpress_customization[{$loginpress_form_control[$form_padding]}]",
					array(
						'default'           => $loginpress_form_default[ $form_padding ],
						'type'              => 'option',
						'capability'        => 'manage_options',
						'transport'         => 'postMessage',
						'sanitize_callback' => $loginpress_form_sanitization[ $form_padding ],
					)
				);

				$wp_customize->add_control(
					"loginpress_customization[{$loginpress_form_control[$form_padding]}]",
					array(
						'label'    => $loginpress_form_label[ $form_padding ],
						'section'  => 'section_form',
						'priority' => 40,
						'settings' => "loginpress_customization[{$loginpress_form_control[$form_padding]}]",
					)
				);

				++$form_padding;
			endwhile;

			$wp_customize->add_control(
				new LoginPress_Spacing_Control(
					$wp_customize,
					'loginpress_customization-customize_form_padding_controls',
					array(
						'label'            => __( 'Padding', 'loginpress' ),
						'description'      => __( 'Set the padding values.', 'loginpress' ),
						'section'          => 'section_form',
						'settings'         => 'loginpress_customization[customize_form_padding]',
						'is_margin'        => false,
						'priority'         => 40,
						'loginpresstarget' => 'customize-control-loginpress_customization-customize_form_padding',
					)
				)
			);

			$this->loginpress_hr_setting( $wp_customize, $loginpress_close_control, 'section_form', 3, 41 );

			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_form', 0, 45 );
		}

		/**
		 * Form input field colors, width, and padding controls.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_form_input_controls( $wp_customize ) {
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$this->loginpress_color_setting( $wp_customize, $loginpress_form_color_control, $loginpress_form_color_label, 'section_form', 1, 50 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_form_color_control, $loginpress_form_color_label, 'section_form', 2, 55 );

			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array(
					'attrs'    => $loginpress_form_range_attrs,
					'unit'     => $loginpress_form_range_unit,
					'section'  => 'section_form',
					'index'    => 5,
					'priority' => 60,
				)
			);

			// @version 6.2.0. Created color setting for visibility_icon_color.
			$this->loginpress_color_setting(
				$wp_customize,
				$loginpress_form_color_control,
				$loginpress_form_color_label,
				'section_form',
				3,
				61,
				$loginpress_form_color_default[3],
				__( 'Set the color for the password visibility icon and "Remember Me” checkbox.', 'loginpress' )
			);

			$input_padding = 2;
			while ( $input_padding < 3 ) :

				$wp_customize->add_setting(
					"loginpress_customization[{$loginpress_form_control[$input_padding]}]",
					array(
						'default'           => $loginpress_form_default[ $input_padding ],
						'type'              => 'option',
						'capability'        => 'manage_options',
						'transport'         => 'postMessage',
						'sanitize_callback' => $loginpress_form_sanitization[ $input_padding ],
					)
				);

				$wp_customize->add_control(
					"loginpress_customization[{$loginpress_form_control[$input_padding]}]",
					array(
						'label'    => $loginpress_form_label[ $input_padding ],
						'section'  => 'section_form',
						'priority' => 85,
						'settings' => "loginpress_customization[{$loginpress_form_control[$input_padding]}]",
					)
				);

				++$input_padding;
			endwhile;

			$wp_customize->add_control(
				new LoginPress_Spacing_Control(
					$wp_customize,
					'loginpress_customization-customize_form_margin',
					array(
						'label'            => __( 'Margin', 'loginpress' ),
						'description'      => __( 'Set the margin values.', 'loginpress' ),
						'section'          => 'section_form',
						'settings'         => 'loginpress_customization[textfield_margin]',
						'is_margin'        => true,
						'priority'         => 49,
						'loginpresstarget' => 'customize-control-loginpress_customization-textfield_margin',
					)
				)
			);

			$this->loginpress_hr_setting( $wp_customize, $loginpress_close_control, 'section_form', 4, 86 );
		}

		/**
		 * Form label and remember-me color/size controls.
		 *
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_form_label_controls( $wp_customize ) {
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			$this->loginpress_group_setting( $wp_customize, $loginpress_group_control, $loginpress_group_label, $loginpress_group_info, 'section_form', 1, 90 );

			// @since 6.2.0. used WP_Customize_Color_Control for eye button/eye icon.
			$this->loginpress_color_setting( $wp_customize, $loginpress_form_color_control, $loginpress_form_color_label, 'section_form', 4, 95 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_form_color_control, $loginpress_form_color_label, 'section_form', 5, 100 );

			$form_range_config = array(
				'attrs'   => $loginpress_form_range_attrs,
				'unit'    => $loginpress_form_range_unit,
				'section' => 'section_form',
			);

			// customize_form_label.
			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 9,
						'priority' => 105,
					)
				)
			);
			// remember_me_font_size.
			$this->loginpress_range_setting(
				$wp_customize,
				$loginpress_form_range_control,
				$loginpress_form_range_default,
				$loginpress_form_range_label,
				array_merge(
					$form_range_config,
					array(
						'index'    => 10,
						'priority' => 110,
					)
				)
			);
			$this->loginpress_hr_setting( $wp_customize, $loginpress_close_control, 'section_form', 5, 111 );
		}

		/**
		 * Setup forget form section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_forget_form_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			// Section for Forget Form.
			$wp_customize->add_section(
				'section_forget_form',
				array(
					'title'       => __( 'Customize Forget Form', 'loginpress' ),
					'description' => '',
					'priority'    => 20,
					'panel'       => 'loginpress_panel',
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[forget_form_background]',
				array(
					'type'              => 'option',
					'capability'        => 'manage_options',
					'transport'         => 'postMessage',
					'sanitize_callback' => 'loginpress_sanitize_image',
				)
			);

			$wp_customize->add_control(
				new WP_Customize_Image_Control(
					$wp_customize,
					'loginpress_customization[forget_form_background]',
					array(
						'label'    => __( 'Forget Form Background Image:', 'loginpress' ),
						'section'  => 'section_forget_form',
						'priority' => 5,
						'settings' => 'loginpress_customization[forget_form_background]',
					)
				)
			);

			$wp_customize->add_setting(
				'loginpress_customization[forget_form_background_color]',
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
					'loginpress_customization[forget_form_background_color]',
					array(
						'label'       => __( 'Forget Form Background Color:', 'loginpress' ),
						'section'     => 'section_forget_form',
						'priority'    => 10,
						'settings'    => 'loginpress_customization[forget_form_background_color]',
						'input_attrs' => array(
							'name'               => 'loginpress_customization[forget_form_background_color]',
							'data-alpha-enabled' => 'true',
						),
					)
				)
			);
		}

		/**
		 * Setup button section.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		private function setup_button_section( $wp_customize ) {
			// Include required variables.
			include LOGINPRESS_ROOT_PATH . 'include/customizer-strings.php';

			// Section for Button Style.
			$wp_customize->add_section(
				'section_button',
				array(
					'title'       => __( 'Button Beauty', 'loginpress' ),
					'description' => '',
					'priority'    => 25,
					'panel'       => 'loginpress_panel',
				)
			);

			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 0, 5 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 1, 10 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 2, 15 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 3, 20 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 4, 25 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 5, 30 );
			$this->loginpress_color_setting( $wp_customize, $loginpress_button_control, $loginpress_button_label, 'section_button', 6, 35 );

			$button_range_config     = array(
				'attrs'   => $loginpress_button_range_attrs,
				'unit'    => $loginpress_button_range_unit,
				'section' => 'section_button',
			);
			$button_range_priorities = array( 35, 40, 45, 50, 55, 60, 65 );
			foreach ( $button_range_priorities as $button_range_index => $button_range_priority ) {
				$this->loginpress_range_setting(
					$wp_customize,
					$loginpress_button_range_control,
					$loginpress_button_range_default,
					$loginpress_button_range_label,
					array_merge(
						$button_range_config,
						array(
							'index'    => $button_range_index,
							'priority' => $button_range_priority,
						)
					)
				);
			}
		}
	}
}
