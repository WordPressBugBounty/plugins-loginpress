<?php
/**
 * LoginPress Notifications Deals Trait
 *
 * Sale / promo admin notice helpers for LoginPress_Notifications.
 * Methods originally defined in `class-loginpress-notifications.php`.
 *
 * @package   LoginPress
 * @subpackage Traits
 * @since     7.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Notifications_Deals_Trait' ) ) {
	/**
	 * LoginPress Notifications Deals Trait
	 *
	 * Handles Friday sale, AppSumo, and related deal notice markup.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     7.0.0
	 */
	trait LoginPress_Notifications_Deals_Trait {
		/**
		 * Ask users to review our plugin on wordpress.org.
		 *
		 * @since 1.1.3
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_friday_sale_notice() {

			$this->loginpress_deals_notice_dismiss( 'loginpress-friday-sale-nonce', 'loginpress_friday_21_sale_dismiss' );

			$activation_time = get_site_option( 'loginpress_friday_sale_active_time' );
			$addon_dismissal = get_site_option( 'loginpress_friday_21_sale_dismiss' );

			if ( 'yes' === $addon_dismissal ) {
				return;
			}

			if ( ! $activation_time ) :

				$activation_time = time();
				add_site_option( 'loginpress_friday_sale_active_time', $activation_time );
			endif;
		}

		/**
		 * Ask users to review our plugin on wordpress.org.
		 *
		 * @since 1.2.1
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_appsumo_notice() {

			$this->loginpress_deals_notice_dismiss( 'loginpress-appsumo-nonce', 'loginpress_appsumo_dismiss' );

			$activation_time = get_site_option( 'loginpress_appsumo_active_time' );
			$addon_dismissal = get_site_option( 'loginpress_appsumo_dismiss' );

			if ( 'yes' === $addon_dismissal ) {
				return;
			}

			if ( ! $activation_time ) :

				$activation_time = time();
				add_site_option( 'loginpress_appsumo_active_time', $activation_time );
			endif;

			// Check if pro template action exists.
			if ( ! has_action( 'loginpress_pro_add_template' ) ) {
				add_action( 'admin_notices', array( $this, 'loginpress_appsumo_notice_text' ) );
			}
		}

		/**
		 * Review notice message.
		 *
		 * @since 1.1.14
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_friday_sale_notice_text() {

			$scheme      = ( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY ) ) ? '&' : '?';
			$url         = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) . $scheme . 'loginpress_friday_21_sale_dismiss=yes';
			$dismiss_url = wp_nonce_url( $url, 'loginpress-friday-sale-nonce' );

			loginpress_enqueue_style_asset( 'loginpress_review_style', 'css/style-review.css' );
			?>
			<div class="loginpress-alert-notice black_friday_notice">
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="notice-dismiss" ><span class="screen-reader-text"></span></a>
				<a href="https://loginpress.pro/black-friday/?utm_source=loginpress-lite&utm_medium=freepluginbanner&utm_campaign=blackfriday2021" target="_blank">
					<div class="loginpress-alert-thumbnail">
						<img src="<?php echo esc_url( LOGINPRESS_DIR_URL . 'img/notification_logo.svg' ); ?>" alt="Notification Logo">
					</div>
					<div class="loginpress-alert-text black_friday">
						<img src="<?php echo esc_url( LOGINPRESS_DIR_URL . 'img/black-friday.png' ); ?>" alt="Black Friday 2021">
						<div class="loginpress-alert-button-section black_friday_sale_btn">
							<a href="https://loginpress.pro/black-friday/?utm_source=loginpress-lite&utm_medium=freepluginbanner-button&utm_campaign=blackfriday2021" class="loginpress-alert-button" target="_blank"><?php echo esc_html__( 'FLAT 50% OFF', 'loginpress' ); ?></a>
						</div>
					</div>
				</a>
			</div>
			<?php
		}

		/**
		 * HTML for Black Friday Deal Notice.
		 *
		 * @since 1.1.15
		 * @version 3.0.0
		 */
		/**
		 * New Friday sale notice text.
		 *
		 * @since 1.0.11
		 * @version 7.0.0
		 * @return void
		 */
		public function new_loginpress_friday_sale_notice_text() {

			$scheme      = ( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY ) ) ? '&' : '?';
			$url         = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) . $scheme . 'loginpress_friday_21_sale_dismiss=yes';
			$dismiss_url = wp_nonce_url( $url, 'loginpress-friday-sale-nonce' );

			if ( current_user_can( 'install_plugins' ) && ! has_action( 'loginpress_pro_add_template' ) ) {

				loginpress_enqueue_style_asset( 'loginpress_review_style', 'css/style-review.css' );

				$message  = '<p> ';
				$message .= sprintf(
					// translators: Winter deal ad.
					esc_html__(
						'<strong>Biggest Winter Deal</strong> in the WordPress Universe! Get <strong>LoginPress Pro and all Premium Add-ons</strong> with <strong>20%% OFF</strong> [Limited Availability].<a href="https://loginpress.pro/pricing/?utm_source=loginpress-lite&utm_medium=freepluginbanner-button&utm_campaign=early20" target="_blank" style="text-decoration: none;"><span class="dashicons dashicons-smiley" style="margin-left: 10px;"></span> Grab The Deal</a>
  					<a href="%1$s" style="text-decoration: none; margin-left: 10px;"><span class="dashicons dashicons-dismiss"></span> I\'m good with free version</a>',
						'loginpress'
					),
					esc_url( $dismiss_url )
				);
				$message .= '</p>';
				$class    = 'loginpress-notice-success';
				$this->loginpress_admin_notice( $message, $class );
			}
		}

		/**
		 * HTML for AppSumo Deal Notice.
		 *
		 * @since 1.2.1
		 * @version 3.0.0
		 */
		/**
		 * AppSumo notice text.
		 *
		 * @since 1.0.11
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_appsumo_notice_text() {

			$scheme      = ( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY ) ) ? '&' : '?';
			$url         = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) . $scheme . 'loginpress_appsumo_dismiss=yes';
			$dismiss_url = wp_nonce_url( $url, 'loginpress-appsumo-nonce' );

			if ( current_user_can( 'install_plugins' ) && ! has_action( 'loginpress_pro_add_template' ) ) {

				loginpress_enqueue_style_asset( 'loginpress_review_style', 'css/style-review.css' );

				$message  = '<p>';
				$message .= sprintf(
					// translators: Summer deal ad.
					esc_html__(
						'<strong>Biggest Summer Deal</strong> in the WordPress Universe! Get <strong>LoginPress Pro and all Premium Add-ons</strong> with <strong>20%% OFF</strong> [Limited Availability].<a href="https://loginpress.pro/pricing/?utm_source=loginpress-lite&utm_medium=freepluginbanner-button&utm_campaign=early20" target="_blank" style="text-decoration: none;"><span class="dashicons dashicons-smiley" style="margin-left: 10px;"></span> Grab The Deal</a>
					<a href="%1$s" style="text-decoration: none; margin-left: 10px;"><span class="dashicons dashicons-dismiss"></span> I\'m good with free version</a>',
						'loginpress'
					),
					esc_url( $dismiss_url )
				);
				$message .= '</p>';
				$class    = 'loginpress-notice-success';
				$this->loginpress_admin_notice( $message, $class );
			}
		}

		/**
		 * Add custom admin notice.
		 *
		 * @since 1.1.15
		 * @version 7.0.0
		 * @param  string $message Custom Message.
		 * @param  string $css_class   loginpress-notice-success,loginpress-notice-danger.
		 * @return void
		 */
		public function loginpress_admin_notice( $message, $css_class = 'loginpress-notice-success' ) {
			echo '<div class="loginpress-notification ' . esc_attr( $css_class ) . '">
					<a class="" href="#" aria-label="Dismiss the welcome panel"></a>
					<div class="loginpress-notice-logo">
						<img src="' . esc_url( LOGINPRESS_DIR_URL . 'img/loginpress.png' ) . '" alt="notification-logo">
					</div>
					<div class="loginpress-notice-description">
						<p>' . wp_kses_post( $message ) . '</p>
					</div>
				</div>';
		}

		/**
		 * Check and Dismiss addon message.
		 *
		 * @since 1.1.3
		 * @version 7.0.0
		 * @param string $nonce Nonce value.
		 * @param string $option Option name.
		 * @return void
		 */
		private function loginpress_deals_notice_dismiss( $nonce, $option ) {
			if ( ! is_admin() ||
				! current_user_can( 'manage_options' ) ||
				! isset( $_GET['_wpnonce'] ) ||
				! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), $nonce ) ||
				! isset( $_GET[ $option ] ) ) :

				return;
			endif;

			add_site_option( $option, 'yes' );
		}
	}
}
