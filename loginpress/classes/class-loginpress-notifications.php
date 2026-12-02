<?php
/**
 * LoginPress Notification Class.
 *
 * Handling all the Notification calls in LoginPress.
 *
 * @package LoginPress
 * @since 1.1.14
 * @version 3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}
if ( defined( 'LOGINPRESS_DIR_PATH' ) ) {
	require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-notifications-deals-trait.php';
}

if ( ! class_exists( 'LoginPress_Notifications' ) ) :

	/**
	 * LoginPress Notification Class.
	 *
	 * Handles all notification functionality for the LoginPress plugin.
	 *
	 * @since  1.1.14
	 * @version 3.0.0
	 */
	class LoginPress_Notifications {
		use LoginPress_Notifications_Deals_Trait;

		/**
		 * User meta key: admin permanently dismissed the review notice.
		 *
		 * @since 7.0.0
		 * @var string
		 */
		const REVIEW_DISMISS_META_KEY = 'loginpress_review_dismiss';

		/**
		 * User meta key: per-admin review notice start time.
		 *
		 * @since 7.0.0
		 * @var string
		 */
		const REVIEW_ACTIVE_TIME_META_KEY = 'loginpress_review_active_time';


		/**
		 * Class Constructor.
		 *
		 * @since 1.1.14
		 * @return void
		 */
		public function __construct() {
			$this->hooks();
		}

		/**
		 * Hook into actions and filters.
		 *
		 * @since 1.1.14
		 * @return void
		 */
		private function hooks() {
			add_action( 'admin_init', array( $this, 'loginpress_review_notice' ) );
		}

		/**
		 * User meta key for per-admin review notice dismissal.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private function loginpress_review_dismiss_meta_key() {
			return self::REVIEW_DISMISS_META_KEY;
		}

		/**
		 * User meta key for per-admin review notice timing.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private function loginpress_review_active_time_meta_key() {
			return self::REVIEW_ACTIVE_TIME_META_KEY;
		}

		/**
		 * Whether the current admin has permanently dismissed the review notice.
		 *
		 * @since 7.0.0
		 * @param int $user_id Admin user ID.
		 * @return bool
		 */
		private function loginpress_is_review_dismissed_for_user( $user_id ) {
			return 'yes' === (string) get_user_meta( $user_id, $this->loginpress_review_dismiss_meta_key(), true );
		}

		/**
		 * Get the review notice activation time for the current admin.
		 *
		 * Falls back to the legacy site option so existing installs keep the same delay.
		 *
		 * @since 7.0.0
		 * @param int $user_id Admin user ID.
		 * @return int
		 */
		private function loginpress_get_review_active_time_for_user( $user_id ) {
			$activation_time = (int) get_user_meta( $user_id, $this->loginpress_review_active_time_meta_key(), true );

			if ( $activation_time < 1 ) {
				$activation_time = (int) get_site_option( 'loginpress_active_time' );
			}

			if ( $activation_time < 1 ) {
				$activation_time = time();

				if ( ! get_site_option( 'loginpress_active_time' ) ) {
					add_site_option( 'loginpress_active_time', $activation_time );
				}

				update_user_meta( $user_id, $this->loginpress_review_active_time_meta_key(), $activation_time );
			}

			return $activation_time;
		}

		/**
		 * Ask users to review our plugin on wordpress.org.
		 *
		 * @since 1.0.11
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_review_notice() {

			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$user_id = (int) get_current_user_id();
			if ( $user_id < 1 ) {
				return;
			}

			$this->loginpress_review_dismissal();
			$this->loginpress_review_pending();

			if ( $this->loginpress_is_review_dismissed_for_user( $user_id ) ) {
				return;
			}

			$activation_time = $this->loginpress_get_review_active_time_for_user( $user_id );

			// 648000 = 7 Days in seconds.
			if ( time() - $activation_time > 648000 ) {
				loginpress_enqueue_style_asset( 'loginpress_review_style', 'css/style-review.css' );
				add_action( 'admin_notices', array( $this, 'loginpress_review_notice_message' ) );
			}
		}

		/**
		 * Check and Dismiss review message.
		 *
		 * @since 1.0.11
		 * @version 3.0.0
		 * @return void
		 */
		private function loginpress_review_dismissal() {

			if ( ! is_admin() ||
				! current_user_can( 'manage_options' ) ||
				! isset( $_GET['_wpnonce'] ) ||
				! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'loginpress-review-nonce' ) ||
				! isset( $_GET['loginpress_review_dismiss'] ) ) {

				return;
			}

			$user_id = (int) get_current_user_id();
			if ( $user_id < 1 ) {
				return;
			}

			update_user_meta( $user_id, $this->loginpress_review_dismiss_meta_key(), 'yes' );
		}

		/**
		 * Set time to current so review notice will popup after 14 days.
		 *
		 * @since 1.0.11
		 * @version 3.0.0
		 */
		/**
		 * Check if review is pending.
		 *
		 * @since 1.0.11
		 * @return bool
		 */
		public function loginpress_review_pending() {

			if ( ! is_admin() ||
				! current_user_can( 'manage_options' ) ||
				! isset( $_GET['_wpnonce'] ) ||
				! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'loginpress-review-nonce' ) ||
				! isset( $_GET['loginpress_review_later'] ) ) :

				return false;
			endif;

			$user_id = (int) get_current_user_id();
			if ( $user_id < 1 ) {
				return false;
			}

			// Reset time for the current admin only.
			update_user_meta( $user_id, $this->loginpress_review_active_time_meta_key(), time() );
			return true;
		}

		/**
		 * Review notice message.
		 *
		 * @since 1.0.11
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_review_notice_message() {

			$current_user = wp_get_current_user();
			$user_email   = ( $current_user instanceof WP_User ) ? sanitize_email( $current_user->user_email ) : '';

			$scheme      = ( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY ) ) ? '&' : '?';
			$url         = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) . $scheme . 'loginpress_review_dismiss=yes';
			$dismiss_url = wp_nonce_url( $url, 'loginpress-review-nonce' );

			$later_link = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) . $scheme . 'loginpress_review_later=yes';
			$later_url  = wp_nonce_url( $later_link, 'loginpress-review-nonce' ); ?>

			<div class="loginpress-review-notice">
				<div class="loginpress-review-thumbnail">
					<img src="<?php echo esc_url( plugins_url( '../img/loginpress.png', __FILE__ ) ); ?>" alt="notification-logo">
				</div>
				<div class="loginpress-review-text">
					<h3>
						<?php
						if ( '' !== $user_email ) {
							echo '<div class="lp-review-notice">';
								printf(
									/* translators: %s: admin user email address. */
									esc_html__( 'Hey! %s', 'loginpress' ),
									esc_html( $user_email )
								);
							echo '</div>';
						} else {
							esc_html_e( 'Leave A Review?', 'loginpress' );
						}
						?>
					</h3>
					<p><?php esc_html_e( 'We hope you\'ve enjoyed using LoginPress! Would you consider leaving us a review on WordPress.org?', 'loginpress' ); ?></p>
					<ul class="loginpress-review-ul">
						<li><a href="https://wordpress.org/support/view/plugin-reviews/loginpress?rate=5#postform" target="_blank"><span class="dashicons dashicons-external"></span><?php esc_html_e( 'Sure! I\'d love to!', 'loginpress' ); ?></a></li>
						<li><a href="<?php echo esc_url( $later_url ); ?>"><span class="dashicons dashicons-calendar-alt"></span><?php esc_html_e( 'Maybe Later', 'loginpress' ); ?></a></li>
						<li><a href="<?php echo esc_url( $dismiss_url ); ?>"><span class="dashicons dashicons-dismiss"></span><?php esc_html_e( 'Never show again', 'loginpress' ); ?></a></li>
					</ul>
				</div>
			</div>
			<?php
		}

		/**
		 * Review notice message.
		 *
		 * @since 1.1.3
		 * @version 3.0.0
		 * @return void
		 */
		public function loginpress_addon_notice_text() {

			$scheme      = ( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY ) ) ? '&' : '?';
			$url         = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) . $scheme . 'loginpress_addon_dismiss_1=yes';
			$dismiss_url = wp_nonce_url( $url, 'loginpress-addon-nonce' );
			loginpress_enqueue_style_asset( 'loginpress_review_style', 'css/style-review.css' );
			?>
			<div class="loginpress-alert-notice">
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="notice-dismiss" ><span class="screen-reader-text"></span></a>
				<a href="https://wpbrigade.com/wordpress/plugins/loginpress/addons/?utm_source=loginpress-lite&utm_medium=addons-notice-banner&utm_campaign=pro-upgrade" class="loginpress-addon-notice-link" target="_blank">
					<div class="loginpress-alert-thumbnail">
						<img src="<?php echo esc_url( plugins_url( '../img/notification_logo.svg', __FILE__ ) ); ?>" alt="Notification Logo">
					</div>
					<div class="loginpress-alert-text">
						<div class="loginpress-text-inner">
							<h3><?php esc_html_e( 'Upgrade LoginPress Addons!', 'loginpress' ); ?></h3>
							<p><?php esc_html_e( 'Extend LoginPress with these add-ons and supercharge your login pages.', 'loginpress' ); ?></p>
						</div>
					</div>
				</a>
				<div class="loginpress-alert-button-section">
					<a href="https://wpbrigade.com/wordpress/plugins/loginpress/addons/?utm_source=loginpress-lite&utm_medium=addons-notice-more&utm_campaign=pro-upgrade" class="loginpress-alert-button" target="_blank"><?php esc_html_e( 'Learn More', 'loginpress' ); ?></a>
				</div>
			</div>
			<?php
		}

		/**
		 * LoginPress Pro 3.0 notice.
		 *
		 * @since 3.0.0
		 * @return void
		 */
		public function loginpress_pro30_install_notice() {
			printf(
				'<div class="%1$s"><p><a href="%2$s">%3$s</a> %4$s</p></div>',
				esc_attr( 'notice notice-error' ),
				esc_url( get_site_url() . '/wp-admin/update.php?action=upgrade-plugin&amp;plugin=loginpress-pro/loginpress-pro.php&amp;_wpnonce=' . wp_create_nonce( 'upgrade-plugin_loginpress-pro/loginpress-pro.php' ) ),
				esc_html__( 'Upgrade', 'loginpress' ),
				esc_html__( 'to LoginPress Pro 3.0', 'loginpress' )
			);
		}

		/**
		 * Check and Dismiss addon message.
		 *
		 * @since 1.1.3
		 * @version 3.0.0
		 * @return void
		 */
		private function loginpress_addon_dismissal() {

			if ( ! is_admin() ||
				! current_user_can( 'manage_options' ) ||
				! isset( $_GET['_wpnonce'] ) ||
				! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'loginpress-addon-nonce' ) ||
				! isset( $_GET['loginpress_addon_dismiss_1'] ) ) :

				return;
			endif;

			add_site_option( 'loginpress_addon_dismiss_1', 'yes' );
		}

		/**
		 * Ask users to review our plugin on wordpress.org.
		 *
		 * @since 1.1.3
		 * @version 3.0.0
		 * @return void
		 */
		public function loginpress_addon_notice() {

			$this->loginpress_addon_dismissal();

			$activation_time = get_site_option( 'loginpress_addon_active_time' );
			$addon_dismissal = get_site_option( 'loginpress_addon_dismiss_1' );

			if ( 'yes' === $addon_dismissal ) {
				return;
			}

			if ( ! $activation_time ) :

				$activation_time = time();
				add_site_option( 'loginpress_addon_active_time', $activation_time );
		endif;

			add_action( 'admin_notices', array( $this, 'loginpress_addon_notice_text' ) );
		}
	}
endif;
$loginpress_notifications = new LoginPress_Notifications();
