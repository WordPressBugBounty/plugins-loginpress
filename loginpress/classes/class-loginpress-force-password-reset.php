<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * LoginPress Force Password Reset Class.
 *
 * Force users to change the password every 6 months by default.
 * Newly created users are affected by default.
 * Developer's hooks are provided to change the effect on existing users.
 *
 * @package LoginPress
 * @since 3.0.0
 * @version 6.2.0
 */
class LoginPress_Force_Password_Reset {

	/**
	 * Password reset time limit array.
	 *
	 * @access private
	 * @var array<string, mixed>
	 */
	private $loginpress_password_reset_time_limit;

	/**
	 * Session token issued by the login that is being checked.
	 *
	 * @since 7.0.0
	 * @var string
	 */
	private static $loginpress_login_token = '';

	/**
	 * Force Password Reset constructor.
	 *
	 * @since 3.0.0
	 */
	public function __construct() {

		$time_limit = $this->loginpress_get_limit();

		if ( false === $time_limit ) {
			return;
		}

		$this->loginpress_password_reset_time_limit = array(
			'loginpress_password_reset_time_limit' => $time_limit,
		);

		$this->hooks();
	}

	/**
	 * Action Hooks.
	 *
	 * @since 3.0.0
	 * @version 4.0.0
	 * @return void
	 */
	public function hooks() {

		add_action( 'user_register', array( $this, 'loginpress_update_expire_duration' ) );
		add_action( 'after_password_reset', array( $this, 'loginpress_update_expire_duration' ), 10 );
		add_action( 'profile_update', array( $this, 'loginpress_user_profile_update' ), 10 );
		add_action( 'set_logged_in_cookie', array( __CLASS__, 'loginpress_capture_login_token' ), 10, 6 );
		add_action( 'wp_login', array( $this, 'loginpress_user_login_check' ), 10, 2 );
		add_filter( 'login_message', array( $this, 'loginpress_reset_pass_message_text' ), 10, 1 );
	}

	/**
	 * Remember the session token of the login in progress.
	 *
	 * The auth cookie is not part of the current request yet, so wp_logout() cannot
	 * find (and destroy) the new session on its own.
	 *
	 * @since 7.0.0
	 * @param string $logged_in_cookie The logged-in cookie value.
	 * @param int    $expire           Cookie expiry.
	 * @param int    $expiration       Session expiration.
	 * @param int    $user_id          User ID.
	 * @param string $scheme           Cookie scheme.
	 * @param string $token            Session token.
	 * @return void
	 */
	public static function loginpress_capture_login_token( $logged_in_cookie, $expire, $expiration, $user_id, $scheme, $token ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		self::$loginpress_login_token = (string) $token;
	}

	/**
	 * Return the password age limit setting.
	 *
	 * @since 3.0.0
	 * @version 7.0.0
	 * @return mixed $limit The password age limit.
	 */
	public function loginpress_get_limit() {
		$loginpress_setting = get_option( 'loginpress_setting' );

		if ( empty( $loginpress_setting['loginpress_password_reset_time_limit'] ) || ! isset( $loginpress_setting['loginpress_password_reset_time_limit'] ) ) {
			return false;
		}

		// By default if value is empty or equal to 0 add 182 Days by default.
		$limit = absint( $loginpress_setting['loginpress_password_reset_time_limit'] ) === 0 || empty( $loginpress_setting['loginpress_password_reset_time_limit'] )
			? 182
			: absint( $loginpress_setting['loginpress_password_reset_time_limit'] );

		$timestamp = strtotime( "$limit days" );
		return $timestamp ? esc_html( (string) $timestamp ) : false;
	}

	/**
	 * Updates User meta for force change password.
	 *
	 * @since 3.0.0
	 * @param mixed $user User ID or User Object.
	 * @return void
	 */
	public function loginpress_update_expire_duration( $user ) {

		if ( is_object( $user ) ) {
			$user_id = isset( $user->ID ) ? $user->ID : 0;
		} else {
			$user_id = (int) $user;
		}

		// Update User meta with 6 months time-frame.
		update_user_meta( $user_id, 'loginpress_password_reset_limit', $this->loginpress_password_reset_time_limit );
	}

	/**
	 * Callback function which Fires Fires after the user's password is reset.
	 *
	 * @param int $user_id The user ID whose password was reset.
	 *
	 * @return void
	 */
	public function loginpress_user_profile_update( $user_id ) {

		// Returns if Password is unchanged during Profile Update.
		if ( ! isset( $_POST['pass1'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- This is called during profile update process.
			return;
		}

		// Update User meta with 6 months time-frame.
		update_user_meta( $user_id, 'loginpress_password_reset_limit', $this->loginpress_password_reset_time_limit );
	}

	/**
	 * Fires on login submit to check if the user has reset the password less than 6 months ago.
	 *
	 * @since 3.0.0
	 * @version 7.0.0
	 * @param string  $user_login The user login name.
	 * @param WP_User $user WP_User object of the logged-in user.
	 * @return void
	 */
	public static function loginpress_user_login_check( $user_login, $user ) {

		$loginpress_settings   = get_option( 'loginpress_setting' );
		$enable_password_reset = isset( $loginpress_settings['enable_password_reset'] ) && ! empty( $loginpress_settings['enable_password_reset'] ) ? $loginpress_settings['enable_password_reset'] : 'off';

		if ( 'off' === $enable_password_reset ) {
			return;
		}

		// Return from widget.
		if ( isset( $_POST['action'] ) && sanitize_text_field( wp_unslash( $_POST['action'] ) ) === 'loginpress_widget_login_process' ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Widget login process.
			return;
		}

		if ( ! self::loginpress_user_password_expired( $user, $loginpress_settings ) ) {
			return;
		}

		// End the session this login just created, not only the cookies.
		if ( '' !== self::$loginpress_login_token ) {
			WP_Session_Tokens::get_instance( $user->ID )->destroy( self::$loginpress_login_token );
		}

		wp_logout();

		wp_safe_redirect(
			add_query_arg(
				array(
					'action'  => 'lostpassword',
					'expired' => 'expired',
				),
				wp_login_url()
			),
			302
		);

		exit;
	}

	/**
	 * Whether the user's password has expired for a restricted role.
	 *
	 * @since 7.0.0
	 * @param WP_User              $user                Logged-in user.
	 * @param array<string, mixed> $loginpress_settings Plugin settings.
	 * @return bool
	 */
	private static function loginpress_user_password_expired( $user, $loginpress_settings ) {
		$restricted_roles         = self::loginpress_password_reset_restricted_roles( $loginpress_settings );
		$user_meta                = get_user_meta( $user->ID, 'loginpress_password_reset_limit', true );
		$reset_time_left          = ! empty( $user_meta ) && isset( $user_meta['loginpress_password_reset_time_limit'] ) ? $user_meta['loginpress_password_reset_time_limit'] : '';
		$loginpress_reset_for_all = (bool) apply_filters( 'loginpress_password_reset_for_all', false );
		$user_roles               = is_array( $user->roles ) ? $user->roles : array();
		$primary_role             = reset( $user_roles );

		return strtotime( 'now' ) > $reset_time_left
			&& ( $loginpress_reset_for_all || ( $primary_role && in_array( $primary_role, $restricted_roles, true ) ) );
	}

	/**
	 * Map configured role display names to role slugs for password reset.
	 *
	 * @since 7.0.0
	 * @param array<string, mixed> $loginpress_settings Plugin settings.
	 * @return array<string, string>
	 */
	private static function loginpress_password_reset_restricted_roles( $loginpress_settings ) {
		$desired_role_names = isset( $loginpress_settings['roles_for_password_reset'] ) && ! empty( $loginpress_settings['roles_for_password_reset'] ) ? $loginpress_settings['roles_for_password_reset'] : array( false );

		global $wp_roles;
		$restricted_roles = array();
		foreach ( $wp_roles->roles as $role => $val ) {
			if ( in_array( $val['name'], $desired_role_names, true ) ) {
				$restricted_roles[ $role ] = $role;
			}
		}

		return $restricted_roles;
	}

	/**
	 * Function to convert simple days to years, months, and days depending on input.
	 *
	 * @version 7.0.0
	 * @return string $time_frame time converted to days, months, and years.
	 */
	public function loginpress_convert_days() {

		$loginpress_setting = get_option( 'loginpress_setting' );
		$limit              = isset( $loginpress_setting['loginpress_password_reset_time_limit'] ) && ! empty( $loginpress_setting['loginpress_password_reset_time_limit'] ) ? absint( $loginpress_setting['loginpress_password_reset_time_limit'] ) : 0;
		$years              = (int) floor( $limit / 365 );
		$month              = (int) floor( ( $limit % 365 ) / 30 );
		$days               = (int) ( ( $limit % 365 ) % 30 );

		if ( 0 !== $years ) {
			return $this->loginpress_format_years_months_days( $years, $month, $days );
		}

		if ( 0 !== $month ) {
			return $this->loginpress_format_months_days( $month, $days );
		}

		$remain_string = 1 === $days ? __( 'Day', 'loginpress' ) : __( 'Days', 'loginpress' );
		return sprintf( '%1$s %2$s', $days, $remain_string );
	}

	/**
	 * Format a duration that includes years.
	 *
	 * @since 7.0.0
	 * @param int|float $years Years component.
	 * @param int|float $month Months component.
	 * @param int|float $days  Days component.
	 * @return string
	 */
	private function loginpress_format_years_months_days( $years, $month, $days ) {
		$parts = array();

		$year_string = 1 === (int) $years ? __( 'Year', 'loginpress' ) : __( 'Years', 'loginpress' );
		$parts[]     = sprintf( '%1$s %2$s', (int) $years, $year_string );

		if ( 0 !== (int) $month ) {
			$month_string = 1 === (int) $month ? __( 'Month', 'loginpress' ) : __( 'Months', 'loginpress' );
			$parts[]      = sprintf( '%1$s %2$s', (int) $month, $month_string );
		}

		if ( 0 !== (int) $days ) {
			$day_string = 1 === (int) $days ? __( 'Day', 'loginpress' ) : __( 'Days', 'loginpress' );
			$parts[]    = sprintf( '%1$s %2$s', (int) $days, $day_string );
		}

		return $this->loginpress_join_duration_parts( $parts );
	}

	/**
	 * Format a duration of months (and optional days).
	 *
	 * @since 7.0.0
	 * @param int|float $month Months component.
	 * @param int|float $days  Days component.
	 * @return string
	 */
	private function loginpress_format_months_days( $month, $days ) {
		$parts        = array();
		$month_string = 1 === (int) $month ? __( 'Month', 'loginpress' ) : __( 'Months', 'loginpress' );
		$parts[]      = sprintf( '%1$s %2$s', (int) $month, $month_string );

		if ( 0 !== (int) $days ) {
			$day_string = 1 === (int) $days ? __( 'Day', 'loginpress' ) : __( 'Days', 'loginpress' );
			$parts[]    = sprintf( '%1$s %2$s', (int) $days, $day_string );
		}

		return $this->loginpress_join_duration_parts( $parts );
	}

	/**
	 * Join duration parts with commas and "and".
	 *
	 * @since 7.0.0
	 * @param array<int, string> $parts Duration parts.
	 * @return string
	 */
	private function loginpress_join_duration_parts( $parts ) {
		$count = count( $parts );

		if ( 0 === $count ) {
			return '';
		}

		if ( 1 === $count ) {
			return $parts[0];
		}

		if ( 2 === $count ) {
			return sprintf(
				/* translators: 1: first duration part, 2: second duration part */
				__( '%1$s and %2$s', 'loginpress' ),
				$parts[0],
				$parts[1]
			);
		}

		$last = array_pop( $parts );

		return sprintf(
			/* translators: 1: comma-separated duration parts, 2: last duration part */
			__( '%1$s and %2$s', 'loginpress' ),
			implode( ', ', $parts ),
			$last
		);
	}

	/**
	 * Function callback to change the Message upon Lost password.
	 *
	 * @version 3.0.0
	 * @param string $message The message.
	 * @return string
	 */
	public function loginpress_reset_pass_message_text( $message ) {

		$status = isset( $_GET['expired'] ) && ! empty( $_GET['expired'] ) ? sanitize_text_field( wp_unslash( $_GET['expired'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display purposes.

		if ( 'expired' === $status ) {
			$limit           = $this->loginpress_convert_days();
			$default_message = sprintf(
				// translators: Update Password.
				__( 'It\'s been %1$s%2$s%3$s since you last updated your password. Kindly update your password.', 'loginpress' ), // phpcs:ignore
				'<b>',
				$limit,
				'</b>',
				'</br>'
			);
			$message = apply_filters( 'loginpress_change_reset_message', $default_message, $limit );
			return '<p id="login_error">' . wp_kses_post( $message ) . '</p>';
		}

		return $message;
	}
}
