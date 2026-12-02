<?php
/**
 * LoginPress Customizer Core Trait.
 *
 * Purpose:
 * Core bootstrapping for the Customizer integration.
 * Registers all the settings in the loginpress customizer.
 *
 * Contains methods moved from `class-loginpress-customizer.php`:
 *
 * @package   LoginPress
 * @subpackage Traits\Customizer
 * @since     6.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Customizer_Core' ) ) {
	/**
	 * LoginPress Customizer Core Trait.
	 *
	 * Handles core customizer functionality for LoginPress.
	 *
	 * @package    LoginPress
	 * @subpackage Traits\Customizer
	 * @since      6.1.0
	 *
	 * @mixin LoginPress_Customizer_Layout
	 * @mixin LoginPress_Customizer_Sections
	 * @mixin LoginPress_Customizer_Background
	 * @mixin LoginPress_Customizer_Form
	 * @mixin LoginPress_Customizer_Messages
	 */
	trait LoginPress_Customizer_Core {

		/**
		 * Register plugin settings Panel in WP Customizer.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param WP_Customize_Manager $wp_customize The WordPress Customize object.
		 * @return void
		 */
		public function customize_login_panel( $wp_customize ) {

			$this->include_required_files();
			$this->setup_customizer_panel( $wp_customize );
			$this->setup_presets_section( $wp_customize );
			$this->setup_logo_section( $wp_customize );
			$this->setup_background_section( $wp_customize );
			$this->setup_form_section( $wp_customize );
			$this->setup_forget_form_section( $wp_customize );
			$this->setup_button_section( $wp_customize );
			$this->setup_error_section( $wp_customize );
			$this->setup_welcome_section( $wp_customize );
			$this->setup_footer_section( $wp_customize );
			$this->setup_custom_css_js_section( $wp_customize );
			if ( ! has_action( 'loginpress_pro_add_template' ) ) :
				include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/loginpress-promo.php';
			endif;
		}

		/**
		 * Include required files for customizer.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @return void
		 */
		private function include_required_files() {
			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/class-loginpress-presets.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-background-gallery-control.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-range-control.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-group-control.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-radio-control.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-misc-control.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-color-picker-alpha.php';

			include_once LOGINPRESS_ROOT_PATH . 'include/customizer-validation.php';

			include_once LOGINPRESS_ROOT_PATH . 'classes/customizer/controls/class-loginpress-spacing-control.php'; // Adjust path as necessary.
		}
	}
}
