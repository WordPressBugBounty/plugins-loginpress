<?php

/**
 * LoginPress Settings API Class.
 *
 * This class provides a settings API for the LoginPress plugin.
 * Purpose of this class is to handle settings form generation, validation, and data management.
 *
 * @package LoginPress
 * @since 1.0.9
 * @version 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'LOGINPRESS_DIR_PATH' ) ) {
	require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-settings-api-callbacks-trait.php';
	require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-settings-api-forms-trait.php';
}

if ( ! class_exists( 'LoginPress_Settings_API' ) ) :

	class LoginPress_Settings_API {
		use LoginPress_Settings_API_Callbacks_Trait;
		use LoginPress_Settings_API_Forms_Trait;

		/**
		 * Settings sections array for organizing settings into tabs.
		 *
		 * @var array<string, mixed> Array of settings sections with id, title, and description.
		 */
		protected $settings_sections = array();

		/**
		 * Settings fields array containing all form fields and their configurations.
		 *
		 * @var array<string, mixed> Array of settings fields organized by section.
		 */
		protected $settings_fields = array();

		/**
		 * Captcha settings configuration for reCAPTCHA and other captcha services.
		 *
		 * @var array<string, mixed> Captcha settings including API keys and configuration options.
		 * @since 5.0.0
		 */
		public $loginpress_captcha_settings;

		/**
		 * LoginPress Pro addons activation status and configuration.
		 *
		 * @var array<string, mixed> Pro addons status including activation state and settings.
		 * @since 5.0.0
		 */
		public $loginpress_pro_addons;

		/**
		 * Section intro/description HTML keyed by section id (already passed through wp_kses).
		 *
		 * @since 6.2.0
		 * @var array<string, string>
		 */
		protected $section_description_markup = array();

		/**
		 * Class constructor.
		 *
		 * @since 1.0.9
		 * @return void
		 */
		public function __construct() {
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
			$this->loginpress_captcha_settings = get_option( 'loginpress_captcha_settings' );
			$this->loginpress_pro_addons       = get_option( 'loginpress_pro_addons' );
		}

		/**
		 * Allowed HTML for settings field output (forms, descriptions, filters).
		 * Extends post-like tags with form controls wp_kses_post strips.
		 *
		 * @since 6.2.0
		 * @return array<string, array<string, bool>>
		 */
		private function loginpress_allowed_html_settings() {
			static $allowed = null;
			if ( null !== $allowed ) {
				return $allowed;
			}
			$allowed = wp_kses_allowed_html( 'post' );
			$allowed['input']   = array(
				'type'               => true,
				'class'              => true,
				'id'                 => true,
				'name'               => true,
				'value'              => true,
				'placeholder'        => true,
				'min'                => true,
				'max'                => true,
				'step'               => true,
				'multiple'           => true,
				'checked'            => true,
				'disabled'           => true,
				'required'           => true,
				'data-default-color' => true,
			);
			$allowed['select']  = array(
				'class' => true,
				'name'  => true,
				'id'    => true,
			);
			$allowed['option']  = array(
				'value'    => true,
				'selected' => true,
			);
			$allowed['textarea'] = array(
				'rows'        => true,
				'cols'        => true,
				'class'       => true,
				'id'          => true,
				'name'        => true,
				'placeholder' => true,
			);
			$allowed['fieldset'] = array();
			$allowed['label']    = array(
				'for'   => true,
				'class' => true,
			);
			$allowed['button']   = array(
				'type'  => true,
				'class' => true,
				'value' => true,
			);
			$allowed['ul']       = array( 'class' => true );
			$allowed['li']       = array( 'class' => true );
			return $allowed;
		}

		/**
		 * Enqueue scripts and styles.
		 *
		 * @since 1.0.9
		 * @param string $hook The current admin page hook.
		 * @return void
		 */
		public function admin_enqueue_scripts( $hook ) {
			if ( 'loginpress_page_loginpress-settings' !== $hook ) {
				return;
			}
			wp_enqueue_script( 'jquery' );
		}

		/**
		 * Set settings sections.
		 *
		 * @param array<string, mixed> $sections setting sections array.
		 * @return $this
		 */
		public function set_sections( $sections ) {
			$this->settings_sections = $sections;

			return $this;
		}

		/**
		 * Add a single section or multiple sections.
		 *
		 * @param array<string, mixed> $section section array to add.
		 * @return $this
		 */
		public function add_section( $section ) {
			$this->settings_sections[] = $section;

			return $this;
		}

		/**
		 * Set settings fields.
		 *
		 * @param array<string, mixed> $fields settings fields array.
		 * @return $this
		 */
		public function set_fields( $fields ) {
			$this->settings_fields = $fields;

			return $this;
		}

		/**
		 * Add settings field.
		 *
		 * @param string               $section settings section name.
		 * @param array<string, mixed> $field settings field array.
		 * @return $this
		 */
		public function add_field( $section, $field ) {
			$defaults = array(
				'name'  => '',
				'label' => '',
				'desc'  => '',
				'type'  => 'text',
			);

			$arg                                 = wp_parse_args( $field, $defaults );
			$this->settings_fields[ $section ][] = $arg;

			return $this;
		}

		/**
		 * Initialize and registers the settings sections and fileds to WordPress.
		 *
		 * Usually this should be called at `admin_init` hook.
		 *
		 * This function gets the initiated settings sections and fields. Then
		 * registers them to WordPress and ready for use.
		 */
		/**
		 * Initialize admin settings.
		 *
		 * @since 1.0.9
		 * @version 7.0.0
		 * @return void
		 */
		public function admin_init() {
			$this->loginpress_register_settings_sections();
			$this->loginpress_register_settings_fields();
			$this->loginpress_register_settings_options();
		}

		/**
		 * Register settings sections for the Settings API.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_register_settings_sections() {
			foreach ( $this->settings_sections as $section ) {
				if ( ! get_option( $section['id'] ) ) {
					add_option( $section['id'] );
				}

				$callback = $this->loginpress_build_section_callback( $section );
				add_settings_section( $section['id'], $section['title'], $callback, $section['id'] );
			}
		}

		/**
		 * Build section callback / description markup for a settings section.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $section Section config.
		 * @return callable|null
		 */
		private function loginpress_build_section_callback( $section ) {
			$video_link = '';
			if ( isset( $section['video_link'] ) && ! empty( $section['video_link'] ) ) {
				$video_link = '<div class="video"><a href="https://www.youtube.com/watch?v=' . esc_attr( $section['video_link'] ) . '" target="_blank">' . esc_html__( 'How to Setup', 'loginpress' ) . '</a></div>';
			}
			if ( isset( $section['desc'] ) && ! empty( $section['desc'] ) ) {
				$wrapped_desc = '<div class="inside"><div class="desc">' . wp_kses( $section['desc'], $this->loginpress_allowed_html_settings() ) . '</div>' . esc_url( $video_link ) . '</div>';
				$this->section_description_markup[ $section['id'] ] = $wrapped_desc;
				return array( $this, 'render_section_description_markup' );
			}
			if ( isset( $section['callback'] ) ) {
				return $section['callback'];
			}
			return null;
		}

		/**
		 * Register settings fields for all sections.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_register_settings_fields() {
			foreach ( $this->settings_fields as $section => $field ) {
				foreach ( $field as $option ) {
					$name     = $option['name'];
					$type     = isset( $option['type'] ) ? $option['type'] : 'text';
					$label    = isset( $option['label'] ) ? $option['label'] : '';
					$callback = isset( $option['callback'] ) ? $option['callback'] : array( $this, 'callback_' . $type );
					$args     = $this->loginpress_build_field_args( $section, $option, $name, $type, $label );

					add_settings_field( "{$section}[{$name}]", $label, $callback, $section, $section, $args );
				}
			}
		}

		/**
		 * Build args array for add_settings_field.
		 *
		 * @since 7.0.0
		 * @param string               $section Section id.
		 * @param array<string, mixed> $option  Field option.
		 * @param string               $name    Field name.
		 * @param string               $type    Field type.
		 * @param string               $label   Field label.
		 * @return array<string, mixed>
		 */
		private function loginpress_build_field_args( $section, $option, $name, $type, $label ) {
			return array(
				'id'                => $name,
				'class'             => isset( $option['class'] ) ? $option['class'] : $name,
				'label_for'         => "{$section}[{$name}]",
				'desc'              => isset( $option['desc'] ) ? $option['desc'] : '',
				'name'              => $label,
				'section'           => $section,
				'size'              => isset( $option['size'] ) ? $option['size'] : null,
				'options'           => isset( $option['options'] ) ? $option['options'] : '',
				'std'               => isset( $option['default'] ) ? $option['default'] : '',
				'sanitize_callback' => isset( $option['sanitize_callback'] ) ? $option['sanitize_callback'] : '',
				'type'              => $type,
				'placeholder'       => isset( $option['placeholder'] ) ? $option['placeholder'] : '',
				'min'               => isset( $option['min'] ) ? $option['min'] : '',
				'max'               => isset( $option['max'] ) ? $option['max'] : '',
				'step'              => isset( $option['step'] ) ? $option['step'] : '',
				'multiple'          => isset( $option['multiple'] ) ? $option['multiple'] : '',
			);
		}

		/**
		 * Register option groups for settings sections.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_register_settings_options() {
			foreach ( $this->settings_sections as $section ) {
				register_setting( $section['id'], $section['id'], array( $this, 'sanitize_options' ) );
			}
		}

		/**
		 * Sanitize callback for Settings API.
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $options The options array.
		 * @return mixed
		 */
		public function sanitize_options( $options ) {

			// Some section options (e.g. Pro tabs that store nothing) can hold a string.
			if ( ! is_array( $options ) || empty( $options ) ) {
				return $options;
			}

			foreach ( $options as $option_slug => $option_value ) {
				$sanitize_callback = $this->get_sanitize_callback( $option_slug );

				if ( $sanitize_callback ) {
					$options[ $option_slug ] = call_user_func( $sanitize_callback, $option_value );
				}
			}

			return $options;
		}

		/**
		 * Get sanitization callback for given option slug.
		 *
		 * @version 7.0.0
		 * @param string $slug option slug
		 * @return mixed string or bool false
		 */
		public function get_sanitize_callback( $slug = '' ) {
			if ( empty( $slug ) ) {
				return false;
			}

			// Iterate over registered fields and see if we can find proper callback.
			foreach ( $this->settings_fields as $options ) {
				foreach ( $options as $option ) {
					if ( $option['name'] !== $slug ) {
						continue;
					}

					// Return the callback name.
					return isset( $option['sanitize_callback'] ) && is_callable( $option['sanitize_callback'] ) ? $option['sanitize_callback'] : false;
				}
			}

			return false;
		}

		/**
		 * Get the value of a settings field.
		 *
		 * @version 7.0.0
		 * @param string $option  settings field name.
		 * @param string $section the section name this field belongs to.
		 * @param string $default default text if it's not found.
		 * @return string
		 */
		public function get_option( $option, $section, $default = '' ) {

			$options = get_option( $section );

			if ( isset( $options[ $option ] ) ) {
				return $options[ $option ];
			}

			return $default;
		}
	}
endif;
