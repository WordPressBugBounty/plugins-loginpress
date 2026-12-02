<?php
/**
 * LoginPress Settings API Callbacks Trait
 *
 * Field callback methods for LoginPress_Settings_API.
 * Methods originally defined in `class-loginpress-settings-api.php`.
 *
 * @package   LoginPress
 * @subpackage Traits
 * @since     7.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Settings_API_Callbacks_Trait' ) ) {
	/**
	 * LoginPress Settings API Callbacks Trait
	 *
	 * Handles settings field callback rendering.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     7.0.0
	 */
	trait LoginPress_Settings_API_Callbacks_Trait {
		/**
		 * Displays a text field for a settings field.
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $args settings field args.
		 * @return void
		 */
		public function callback_text( $args ) {

			$value       = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size        = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$type        = isset( $args['type'] ) ? $args['type'] : 'text';
			$placeholder = empty( $args['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $args['placeholder'] ) . '"';

			$html  = sprintf( '<input type="%1$s" class="%2$s-text" id="%3$s[%4$s]" name="%3$s[%4$s]" value="%5$s"%6$s/>', $type, $size, $args['section'], $args['id'], $value, $placeholder );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a text field for a settings field with type email.
		 *
		 * @since 1.2.5
		 * @version 7.0.0
		 * @param array<string, mixed> $args settings field args.
		 * @return void
		 */
		public function callback_email( $args ) {

			$value       = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size        = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$type        = isset( $args['type'] ) ? $args['type'] : 'email';
			$placeholder = empty( $args['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $args['placeholder'] ) . '"';
			$multiple    = empty( $args['multiple'] ) ? '' : 'multiple';

			$html  = sprintf( '<input type="%1$s" class="%2$s-text" id="%3$s[%4$s]" name="%3$s[%4$s]" value="%5$s"%6$s%7$s/>', $type, $size, $args['section'], $args['id'], $value, $placeholder, $multiple );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a url field for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_url( $args ) {
			$value       = esc_url( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size        = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$type        = isset( $args['type'] ) ? $args['type'] : 'text';
			$placeholder = empty( $args['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $args['placeholder'] ) . '"';

			$html  = sprintf( '<input type="%1$s" class="%2$s-text" id="%3$s[%4$s]" name="%3$s[%4$s]" value="%5$s"%6$s/>', $type, $size, $args['section'], $args['id'], $value, $placeholder );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a number field for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_number( $args ) {
			$value       = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size        = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$type        = isset( $args['type'] ) ? $args['type'] : 'number';
			$placeholder = empty( $args['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $args['placeholder'] ) . '"';
			$min         = ! isset( $args['min'] ) ? '' : ' min="' . esc_attr( $args['min'] ) . '"';
			$max         = empty( $args['max'] ) ? '' : ' max="' . esc_attr( $args['max'] ) . '"';
			$step        = empty( $args['step'] ) ? '' : ' step="' . esc_attr( $args['step'] ) . '"';
			$required    = isset( $args['min'] ) && $args['min'] > 0 ? 'required' : '';
			$html        = sprintf( '<input type="%1$s" class="%2$s-number" id="%3$s[%4$s]" name="%3$s[%4$s]" value="%5$s"%6$s%7$s%8$s%9$s%10$s/>', $type, $size, $args['section'], $args['id'], $value, $placeholder, $min, $max, $step, $required );
			$html       .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a checkbox for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_checkbox( $args ) {

			$value = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );

			// Get all LoginPress Pro addons.
			$addons = $this->loginpress_pro_addons;

			// Check if Social Login addon is active.
			$is_social_login_active = isset( $addons['social-login']['is_active'] ) && $addons['social-login']['is_active'];

			// Conditionally disable and uncheck specific fields.
			$should_disable = false;

			// Add more IDs here if needed.
			$disabled_ids = array( 'enable_social_woo_lf', 'enable_social_woo_rf', 'enable_social_woo_co', 'enable_social_llms_lf', 'enable_social_llms_rf', 'enable_social_llms_co', 'enable_social_ld_lf', 'enable_social_ld_rf', 'enable_social_ld_qf', 'enable_social_login_links_bp', 'enable_social_login_links_bb', 'enable_social_edd_lf', 'enable_social_edd_rf', 'enable_social_edd_co' );
			$html         = '';
			if ( in_array( $args['id'], $disabled_ids, true ) && ! $is_social_login_active ) {
				$should_disable = true;
				$value          = 'off'; // Force uncheck.
				if ( 'enable_social_woo_lf' === $args['id'] || 'enable_social_llms_lf' === $args['id'] || 'enable_social_ld_lf' === $args['id'] || 'enable_social_edd_lf' === $args['id'] || 'enable_social_login_links_bp' === $args['id'] || 'enable_social_login_links_bb' === $args['id'] ) {
					$html .= '<div class="message warning">' . esc_html__( 'Activate Social Login addon to use following settings.', 'loginpress' ) . '</div>';
				}
			}

			$html .= '<fieldset>';
			$html .= sprintf( '<label for="wpb-%1$s[%2$s]">', $args['section'], $args['id'] );
			$html .= sprintf( '<input type="hidden" name="%1$s[%2$s]" value="off" />', $args['section'], $args['id'] );
			$html .= sprintf( '<input type="checkbox" class="checkbox loginpress-check-hidden" id="wpb-%1$s[%2$s]" name="%1$s[%2$s]" value="on" %3$s %4$s />', $args['section'], $args['id'], checked( $value, 'on', false ), $should_disable ? 'disabled' : '' );
			$html .= sprintf( '%2$s%3$s%1$s%4$s</label>', $args['desc'], '<span class="loginpress-checkbox"></span>', '<p>', '</p>' );
			$html .= '</fieldset>';

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a multi-checkbox settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_multicheck( $args ) {
			$captcha_settings = $this->loginpress_captcha_settings;
			$captcha_enabled  = isset( $captcha_settings['enable_captchas'] ) ? $captcha_settings['enable_captchas'] : 'off';
			// Check if the whole field should be disabled.
			// For example: disable if it's the WooCommerce-related setting and WooCommerce is not active.
			$disabled_attr           = '';
			$html                    = '';
			$captcha_integration_ids = array(
				'enable_captcha_woo',
				'enable_captcha_ld',
				'enable_captcha_llms',
				'enable_captcha_bp',
				'enable_captcha_bb',
				'enable_captcha_edd',
			);
			if ( in_array( $args['id'], $captcha_integration_ids, true ) && 'off' === $captcha_enabled ) {
				$disabled_attr = 'disabled';
				$html         .= '<div class="message warning">' . esc_html__( 'Please enable Captcha first.', 'loginpress' ) . '</div>';
			}
			$br    = ( 'roles_for_password_reset' === $args['id'] || 'exclude_roles' === $args['id'] ) ? '' : '<br>';
			$value = $this->get_option( $args['id'], $args['section'], $args['std'] );
			$html .= '<fieldset>';
			$html .= sprintf( '<input type="hidden" name="%1$s[%2$s]" value="" />', $args['section'], $args['id'] );

			foreach ( $args['options'] as $key => $label ) {
				$checked = isset( $value[ $key ] ) ? $value[ $key ] : '0';
				$html   .= sprintf( '<label for="wpb-%1$s[%2$s][%3$s]">', $args['section'], $args['id'], $key );
				$html   .= sprintf( '<input type="checkbox" class="checkbox loginpress-check-hidden" id="wpb-%1$s[%2$s][%3$s]" name="%1$s[%2$s][%3$s]" value="%3$s" %4$s %5$s/>', $args['section'], $args['id'], $key, checked( $checked, $key, false ), $disabled_attr );
				$html   .= sprintf( '%2$s%1$s</label>%3$s', $label, '<span class="loginpress-checkbox"></span>', $br );
			}

			$html .= $this->get_field_description( $args );
			$html .= '</fieldset>';

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a multi-checkbox settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_radio( $args ) {

			$value = $this->get_option( $args['id'], $args['section'], $args['std'] );
			$html  = '<fieldset>';

			foreach ( $args['options'] as $key => $label ) {
				$html .= sprintf( '<label for="wpb-%1$s[%2$s][%3$s]">', $args['section'], $args['id'], $key );
				$html .= sprintf( '<input type="radio" class="radio" id="wpb-%1$s[%2$s][%3$s]" name="%1$s[%2$s]" value="%3$s" %4$s />', $args['section'], $args['id'], $key, checked( $value, $key, false ) );
				$html .= sprintf( '%1$s</label><br>', $label );
			}

			$html .= $this->get_field_description( $args );
			$html .= '</fieldset>';

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a select box for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_select( $args ) {

			$value = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size  = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$html  = sprintf( '<select class="%1$s" name="%2$s[%3$s]" id="%2$s[%3$s]">', $size, $args['section'], $args['id'] );

			foreach ( $args['options'] as $key => $label ) {
				$html .= sprintf( '<option value="%s"%s>%s</option>', $key, selected( $value, $key, false ), $label );
			}

			$html .= sprintf( '</select>' );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a textarea for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_textarea( $args ) {

			$value       = esc_textarea( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size        = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$placeholder = empty( $args['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $args['placeholder'] ) . '"';

			$html  = sprintf( '<textarea rows="5" cols="55" class="%1$s-text" id="%2$s[%3$s]" name="%2$s[%3$s]"%4$s>%5$s</textarea>', $size, $args['section'], $args['id'], $placeholder, $value );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}


		/**
		 * Displays a textarea for a settings field.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param array<string, mixed> $args settings field args.
		 * @return string $html the html to be displayed.
		 */
		public function callback_html( $args ) {

			echo wp_kses( $this->get_field_description( $args ), $this->loginpress_allowed_html_settings() );
			return '';
		}

		/**
		 * Displays a rich text textarea for a settings field.
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $args settings field args.
		 * @return string $html the html to be displayed.
		 */
		public function callback_wysiwyg( $args ) {

			$value = $this->get_option( $args['id'], $args['section'], $args['std'] );
			$size  = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : '500px';

			echo '<div style="max-width: ' . esc_attr( $size ) . ';">';

			$editor_settings = array(
				'teeny'         => true,
				'textarea_name' => $args['section'] . '[' . $args['id'] . ']',
				'textarea_rows' => 10,
				'media_buttons' => false,
			);

			if ( isset( $args['options'] ) && is_array( $args['options'] ) ) {
				$editor_settings = array_merge( $editor_settings, $args['options'] );
			}

			wp_editor( $value, $args['section'] . '-' . $args['id'], $editor_settings );

			echo '</div>';

			echo wp_kses( $this->get_field_description( $args ), $this->loginpress_allowed_html_settings() );
			return '';
		}

		/**
		 * Displays a file upload field for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_file( $args ) {

			$value = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size  = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';
			$label = isset( $args['options']['button_label'] ) ? $args['options']['button_label'] : esc_html__( 'Choose File', 'loginpress' );

			$html  = sprintf( '<input type="text" class="%1$s-text wpsa-url" id="%2$s[%3$s]" name="%2$s[%3$s]" value="%4$s"/>', $size, $args['section'], $args['id'], $value );
			$html .= '<input type="button" class="button wpsa-browse" value="' . esc_attr( $label ) . '" />';
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a password field for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_password( $args ) {

			$value = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size  = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';

			$html  = sprintf( '<input type="password" class="%1$s-text" id="%2$s[%3$s]" name="%2$s[%3$s]" value="%4$s"/>', $size, $args['section'], $args['id'], $value );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a color picker field for a settings field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_color( $args ) {

			$value = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$size  = isset( $args['size'] ) && ! is_null( $args['size'] ) ? $args['size'] : 'regular';

			$html  = sprintf( '<input type="color" class="%1$s-color wp-color-picker-field" id="%2$s[%3$s]" name="%2$s[%3$s]" value="%4$s" data-default-color="%5$s" />', $size, $args['section'], $args['id'], $value, $args['std'] );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a search field for a autologin field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_autologin( $args ) {

			$html  = apply_filters( 'loginpress_autologin', $args );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a text field for a hidelogin field.
		 *
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_hidelogin( $args ) {

			$value = esc_attr( $this->get_option( $args['id'], $args['section'], $args['std'] ) );
			$html  = apply_filters( 'loginpress_hidelogin', $args, $value );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a search field for a login redirects.
		 *
		 * @since 1.0.23
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_login_redirect( $args ) {

			$html  = apply_filters( 'loginpress_login_redirects', $args );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Displays a search field for a Register Fields.
		 *
		 * @since 1.0.23
		 * @version 7.0.0
		 * @param array $args settings field args.
		 */
		public function callback_register_fields( $args ) {

			$html  = apply_filters( 'loginpress_register_fields', $args );
			$html .= $this->get_field_description( $args );

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}
	}
}
