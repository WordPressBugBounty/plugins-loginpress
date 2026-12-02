<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * LoginPress Allow Domain Class.
 *
 * This class handles allow/disallow domains for registration.
 * Purpose of this class is to restrict user registration based on email domains.
 *
 * @package LoginPress
 * @since 6.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Domains' ) ) {

	/**
	 * Add LoginPress Allow/Disallow Domains for registration.
	 *
	 * @since 6.0.0
	 */
	class LoginPress_Domains {

		/**
		 * LoginPress settings array.
		 *
		 * @var array<string, mixed> $loginpress_setting
		 * @since 6.0.0
		 */
		public $loginpress_setting;

		/**
		 * Final validated domains list.
		 *
		 * @var array<string> $final_domains_list
		 * @since 6.0.0
		 */
		public $final_domains_list;

		/**
		 * LoginPress integration settings array.
		 *
		 * @var array
		 * @since 6.1.2
		 */
		public $loginpress_integration_setting;

		/**
		 * Class Constructor.
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 */
		public function __construct() {

			$this->loginpress_setting             = loginpress_normalize_option_array( get_option( 'loginpress_setting' ) );
			$this->loginpress_integration_setting = loginpress_get_integration_settings();
			$for_validation                       = isset( $this->loginpress_setting['restrict_domains_textarea'] ) && is_array( $this->loginpress_setting['restrict_domains_textarea'] )
				? $this->loginpress_setting['restrict_domains_textarea']
				: array();
			$this->final_domains_list             = array_map( 'strtolower', $this->loginpress_validate_domain_list( $for_validation ) );
			$this->hooks();
		}

		/**
		 * Add hooks.
		 *
		 * @since 6.0.0
		 * @version 6.3.0
		 * @return void
		 */
		public function hooks() {

			if ( empty( $this->final_domains_list ) ) {
				return;
			}

			add_filter( 'registration_errors', array( $this, 'loginpress_reg_allow_disallow' ), 10, 3 );
			add_filter( 'loginpress_social_login_register_email', array( $this, 'loginpress_login_allow_disallow' ), 10, 1 );
			add_action( 'login_message', array( $this, 'loginpress_display_domain_restriction_error' ) );
			if ( is_multisite() ) {
				add_filter( 'wpmu_validate_user_signup', array( $this, 'loginpress_wpmu_validate_user_signup' ) );
			}
			if ( loginpress_is_integration_enabled( 'loginpress_enable_domain_woo_co' ) ) {
				add_filter( 'woocommerce_process_registration_errors', array( $this, 'loginpress_reg_allow_disallow' ), 10, 4 );
			}

			if ( loginpress_is_integration_enabled( 'loginpress_enable_domain_llms_co' ) ) {
				add_filter( 'lifterlms_user_registration_data', array( $this, 'loginpress_llms_reg_allow_disallow' ), 10, 3 );
			}

			if ( ( loginpress_is_integration_enabled( 'loginpress_enable_domain_bp' ) || loginpress_is_integration_enabled( 'loginpress_enable_domain_bb' ) )
				&& function_exists( 'buddypress' ) ) {
				add_action( 'bp_signup_validate', array( $this, 'loginpress_bb_reg_allow_disallow' ) );
			}

			if ( loginpress_is_integration_enabled( 'loginpress_enable_domain_edd_co' ) ) {
				add_action( 'edd_process_register_form', array( $this, 'loginpress_edd_reg_allow_disallow' ) );
			}

			if ( loginpress_is_integration_enabled( 'loginpress_enable_domain_ld' ) ) {
				add_filter( 'learndash_registration_errors', array( $this, 'add_domain_errors_to_learndash' ) );
			}
		}

		/**
		 * Normalize and validate a hostname-like domain value.
		 *
		 * @since 7.0.0
		 *
		 * @param string $domain Raw domain value.
		 * @return string|false Normalized `@domain.tld` (IDN as punycode) or false when invalid.
		 */
		private static function loginpress_normalize_domain_hostname( $domain ) {
			if ( ! is_string( $domain ) ) {
				return false;
			}

			$domain = trim( $domain );
			$domain = ltrim( $domain, '@' );
			$domain = rtrim( $domain, '.' );

			if ( '' === $domain ) {
				return false;
			}

			// Reject scheme, path, query, fragment and ports for strict hostname-only matching.
			if ( false !== strpos( $domain, '://' ) || false !== strpbrk( $domain, '/?#:' ) ) {
				return false;
			}

			// Unicode (IDN) domains: compare in their ASCII (punycode) form, as emails are.
			if ( preg_match( '/[^\x00-\x7F]/', $domain ) ) {
				if ( ! function_exists( 'idn_to_ascii' ) ) {
					return false;
				}
				$ascii_domain = defined( 'INTL_IDNA_VARIANT_UTS46' )
					? idn_to_ascii( $domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 )
					: idn_to_ascii( $domain ); // phpcs:ignore PHPCompatibility.ParameterValues.NewIDNVariantDefault.NotSet
				if ( ! is_string( $ascii_domain ) || '' === $ascii_domain ) {
					return false;
				}
				$domain = $ascii_domain;
			}

			$domain = strtolower( $domain );

			if ( ! filter_var( $domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ) {
				return false;
			}

			return '@' . $domain;
		}

		/**
		 * Lowercase @domain.tld for restriction checks, or false if not usable.
		 *
		 * @since 6.2.0
		 *
		 * @param string $user_email Raw email.
		 * @return string|false
		 */
		private function loginpress_get_user_domain_for_restriction( $user_email ) {
			$user_email = is_email( $user_email ) ? sanitize_email( $user_email ) : '';
			if ( '' === $user_email ) {
				return false;
			}
			$parts = explode( '@', $user_email, 2 );
			if ( ! isset( $parts[1] ) || false === strpos( $parts[1], '.' ) ) {
				return false;
			}
			return self::loginpress_normalize_domain_hostname( $parts[1] );
		}

		/**
		 * Whether allow/disallow rules block this domain.
		 *
		 * Use empty string when the domain cannot be parsed (social login: same as legacy in_array( '', $list )).
		 *
		 * @since 6.2.0
		 *
		 * @param string $domain_lower Value like @example.com (lowercase), or ''.
		 * @return bool
		 */
		private function loginpress_is_email_domain_blocked( $domain_lower ) {
			$mode = isset( $this->loginpress_setting['restrict_domains_radio'] )
				? $this->loginpress_setting['restrict_domains_radio']
				: '';
			if ( 'allow' === $mode ) {
				return ! in_array( $domain_lower, $this->final_domains_list, true );
			}
			if ( 'disallow' === $mode ) {
				return in_array( $domain_lower, $this->final_domains_list, true );
			}
			return false;
		}

		/**
		 * Whether allow/disallow rules block this email address.
		 *
		 * @since 6.2.0
		 *
		 * @param string $user_email User email address.
		 * @return bool True when registration should be blocked.
		 */
		private function loginpress_is_user_email_blocked_by_domain( $user_email ) {
			$domain = $this->loginpress_get_user_domain_for_restriction( $user_email );
			if ( false === $domain ) {
				return true;
			}

			return $this->loginpress_is_email_domain_blocked( $domain );
		}

		/**
		 * Multisite signup: apply the same domain rules as standard registration.
		 *
		 * @since 6.2.0
		 *
		 * @param array<string, mixed> $result Result from wpmu_validate_user_signup().
		 * @return array<string, mixed>
		 */
		public function loginpress_wpmu_validate_user_signup( $result ) {
			if ( ! isset( $result['user_email'], $result['errors'] ) || ! ( $result['errors'] instanceof WP_Error ) ) {
				return $result;
			}
			if ( ! is_email( $result['user_email'] ) ) {
				return $result;
			}
			$domain = $this->loginpress_get_user_domain_for_restriction( $result['user_email'] );
			if ( false === $domain ) {
				return $result;
			}
			if ( $this->loginpress_is_email_domain_blocked( $domain ) ) {
				$result['errors']->add(
					'user_email',
					__( 'Registration from this domain is not allowed.', 'loginpress' )
				);
			}
			return $result;
		}

		/**
		 * Validate registration based on allowed/disallowed domains.
		 *
		 * If the option to restrict domains is enabled, this function checks if the user's email domain is in the list of allowed/disallowed domains.
		 * If it is, the registration is blocked and an error message is added to the WP_Error object.
		 *
		 * @param WP_Error $errors   WP_Error object.
		 * @param string   $sanitized_user_login Sanitized username.
		 * @param string   $user_email User email.
		 * @param string   $woo_email WooCommerce email.
		 *
		 * @return WP_Error
		 *
		 * @since  6.0.0
		 */
		public function loginpress_reg_allow_disallow( $errors, $sanitized_user_login, $user_email, $woo_email = '' ) {

			if ( current_filter() === 'woocommerce_process_registration_errors' ) {
				$user_email = $woo_email;
			}
			// LearnDash uses registration_errors too — only enforce when LD domain toggle is on.
			// Trust the LD marker only when LearnDash is active and its form nonce is valid.
			if ( defined( 'LEARNDASH_VERSION' )
				&& isset( $_POST['learndash-registration-form'] )
				&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['learndash-registration-form'] ) ), 'learndash-registration-form' )
				&& ! loginpress_is_integration_enabled( 'loginpress_enable_domain_ld' ) ) {
				return $errors;
			}
			$domain = $this->loginpress_get_user_domain_for_restriction( $user_email );
			if ( false === $domain ) {
				$errors->add( 'invalid_email_format', __( 'Please enter a valid email address.', 'loginpress' ) );
				return $errors;
			}
			if ( $this->loginpress_is_email_domain_blocked( $domain ) ) {
				$errors->add( 'restricted_domain', __( 'Registration from this domain is not allowed.', 'loginpress' ) );
			}
			return $errors;
		}

		/**
		 * Validate and format a list of domains.
		 *
		 * This function takes a list of domains and ensures each domain is valid.
		 * It trims any leading '@' character and validates the domain format.
		 * If valid, it adds '@' back to the domain and includes it in the final list.
		 *
		 * @param array<string> $domain_list Array of domains to be validated.
		 * @return array<string> $final_domain_list Array of validated and formatted domains.
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 */
		public function loginpress_validate_domain_list( $domain_list ) {
			return self::loginpress_get_valid_domains( $domain_list );
		}

		/**
		 * Validate and normalize a list of domains (static, for the settings save).
		 *
		 * @since 7.0.0
		 * @param array<string> $domain_list Raw domains.
		 * @return array<string> Normalized `@domain.tld` values (IDN as punycode).
		 */
		public static function loginpress_get_valid_domains( $domain_list ) {
			$final_domain_list = array();
			foreach ( (array) $domain_list as $domain ) {
				$normalized_domain = self::loginpress_normalize_domain_hostname( $domain );
				if ( false !== $normalized_domain ) {
					$final_domain_list[] = $normalized_domain;
				}
			}
			return array_values( array_unique( $final_domain_list ) );
		}

		/**
		 * Whether a single domain entry is valid (IDN accepted when the intl extension is available).
		 *
		 * @since 7.0.0
		 * @param string $domain Raw domain.
		 * @return bool
		 */
		public static function loginpress_is_valid_domain( $domain ) {
			return false !== self::loginpress_normalize_domain_hostname( $domain );
		}

		/**
		 * Validates login based on allowed/disallowed domains for Social login.
		 *
		 * @param string $user_email User email address.
		 *
		 * @return string|void Returns the user email if the domain is allowed; otherwise, it redirects to login page with error.
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 */
		public function loginpress_login_allow_disallow( $user_email ) {

			$user_email = is_email( $user_email ) ? sanitize_email( $user_email ) : '';
			if ( $this->loginpress_is_user_email_blocked_by_domain( $user_email ) ) {
				$this->loginpress_show_domain_restriction_error();
			}
			return $user_email;
		}

		/**
		 * Show domain restriction error on login page.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_show_domain_restriction_error() {

			wp_safe_redirect(
				add_query_arg(
					array(
						'lp_domain_restriction_error' => 'true',
					),
					wp_login_url()
				)
			);
			exit;
		}

		/**
		 * Display domain restriction error message on login page.
		 *
		 * @param string $message Existing login message.
		 * @since 7.0.0
		 * @return string Modified login message.
		 */
		public function loginpress_display_domain_restriction_error( $message ) {
			$domain_restriction_error = isset( $_GET['lp_domain_restriction_error'] ) ? sanitize_text_field( wp_unslash( $_GET['lp_domain_restriction_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			// Hardcoded message only: reflecting a GET-supplied message would allow phishing text on the login page.
			$error_message = __( 'Registration from this domain is not allowed.', 'loginpress' );

			// Check if we have a domain restriction error.
			if ( 'true' === $domain_restriction_error ) {
				$message .= '<div id="login_error" class="notice notice-error"><p><strong>' . esc_html__( 'Error:', 'loginpress' ) . '</strong> ' . esc_html( $error_message ) . '</p></div>';
			}

			return $message;
		}

		/**
		 * Validates registration based on allowed/disallowed domains for EDD.
		 *
		 * @return boolean False if the domain is blocked, true otherwise.
		 *
		 * @since 6.0.1
		 */
		public function loginpress_edd_reg_allow_disallow() {

			$user_email = isset( $_POST['edd_user_email'] ) ? sanitize_text_field( wp_unslash( $_POST['edd_user_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( $this->loginpress_is_user_email_blocked_by_domain( $user_email ) ) {
				edd_set_error( 'restricted_domain', esc_html__( 'Registration from this domain is not allowed.', 'loginpress' ) );
				return null;
			}
		}

		/**
		 * Validates registration based on allowed/disallowed domains for BuddyPress/BuddyBoss.
		 *
		 * @since 6.0.1
		 */
		public function loginpress_bb_reg_allow_disallow() {

			$bp         = buddypress();
			$user_email = isset( $_POST['signup_email'] ) ? sanitize_text_field( wp_unslash( $_POST['signup_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( $this->loginpress_is_user_email_blocked_by_domain( $user_email ) ) {
				$error                              = __( 'Registration from this domain is not allowed.', 'loginpress' );
				$bp->signup->errors['signup_email'] = $error;
			}
		}

		/**
		 * Validates registration based on allowed/disallowed domains for LifterLMS.
		 *
		 * @param WP_Error $valid The validation result.
		 * @param array    $posted_data The posted data.
		 *
		 * @return WP_Error The validation result.
		 *
		 * @since 6.0.1
		 * @version 7.0.0
		 */
		public function loginpress_llms_reg_allow_disallow( $valid, $posted_data ) {

			$user_email = isset( $posted_data['email_address'] ) ? $posted_data['email_address'] : '';
			if ( $this->loginpress_is_user_email_blocked_by_domain( $user_email ) ) {
				$error = __( '<b>Error:</b> Registration from this domain is not allowed.', 'loginpress' );
				if ( is_wp_error( $valid ) ) {
					$valid->add( 'registration_error', $error );
					return $valid;
				}
				return new WP_Error( 'registration_error', $error );
			}
			return $valid;
		}

		/**
		 * Add domain restriction errors to LearnDash's error conditions
		 *
		 * @param array<string> $registration_errors Array of LearnDash registration errors.
		 * @return array<string> Modified array with domain restriction errors.
		 * @since 6.0.1
		 */
		public function add_domain_errors_to_learndash( $registration_errors ) {

			// This filter is the LD error-code => message map (array), not WP_Error.
			if ( ! is_array( $registration_errors ) ) {
				return $registration_errors;
			}

			// Add domain-related errors to LearnDash's error conditions.
			$registration_errors['restricted_domain']    = __( 'Registration from this domain is not allowed.', 'loginpress' );
			$registration_errors['invalid_email_format'] = __( 'Please enter a valid email address.', 'loginpress' );

			return $registration_errors;
		}
	}
}
$loginpress_domains = new LoginPress_Domains();
