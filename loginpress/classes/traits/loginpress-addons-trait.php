<?php
/**
 * LoginPress Addons Trait
 *
 * Contains method to generate the markup of addons.
 * Method originally defined in `class-loginpress-addons.php` to keep the main file slim.
 *
 * @package   LoginPress
 * @subpackage Traits
 * @since     6.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Addons_Trait' ) ) {
	/**
	 * LoginPress Addons Trait
	 *
	 * Handles addons display and functionality.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     6.1.0
	 */
	trait LoginPress_Addons_Trait {
		/**
		 * Generate the markup for addons.
		 *
		 * @since 1.0.19
		 * @version 3.0.5
		 * @return void HTML of addons management interface with cards and controls
		 */
		public function addon_html() {

			?>
			<!-- Style for Add-ons Page -->
			<style media="screen">
				.loginpress_page_loginpress-addons #wpcontent .loginpress-addons-wrap{
					padding: 0px 20px 0 0;
					max-width: 1370px;
					width: 100%;
					margin: 0 auto;
					box-sizing: border-box;
				}
				.loginpress_page_loginpress-addons{
					background-color: #F6F9FF;
				}
				.loginpress-extension p:empty {
					display: none;
				}
				#wpbody-content .loginpress-extension p:has(.button-primary) {
					margin-top: auto;
					padding-top: 30px;
					padding-bottom: 0;
					text-align: center;
				}
				#wpbody-content .loginpress-extension .button-primary{
					border:0;
					text-shadow:none;
					background: #516885;
					padding: 12px 18px;
					height:auto;
					font-size:15px;
					cursor: pointer;
					box-shadow:none;
					border-radius:5px;
					transition: background-color .3s;
					font-size: 16px;
					line-height: 24px;
					color: #fff;
					font-family: "Poppins", sans-serif;
					font-weight: 500;
					text-decoration: none;
					margin-top: auto;
					width: 100%;
				}
				#wpbody-content .loginpress-extension .button-primary:active,
				#wpbody-content .loginpress-extension .button-primary:hover,
				#wpbody-content .loginpress-extension .button-primary:focus{
					background: #2B3D54;
					box-shadow: none;
					outline: none;
					}
				.notice_msg{
					box-shadow: rgba(0, 0, 0, 0.1) 0px 1px 1px 0px;
					background: rgb(255, 255, 255);
					border-left: 4px solid #46b450;
					margin: 5px 0 20px;
					padding: 15px;
				}
				.loginpress-extension button.button-primary{
					background: #f9fafa;
					border-radius: 0;
					box-shadow: none;
					color: #444;
				}
				.loginpress-extension button.button-primary:visited,
				.loginpress-extension button.button-primary:active,
				.loginpress-extension button.button-primary:hover,
				.loginpress-extension button.button-primary:focus{
					background: #36bcf2;
					color: #444;
					border: 0;
					outline: none;
					box-shadow: none;
				}
				.logoinpress_addons_thumbnails{
					max-width: 100px;
					position: absolute;
					top: 5px;
					inset-inline-start: 10px;
					height: auto;
					width: auto;
					max-height: 75px;
					position: static;
					vertical-align: middle;
					margin-inline-end: 20px;
					margin-top: 0;
				}
				.loginpress-extension p {
					margin: 0;
					padding: 15px 0 0;
					color: #5C7697;
					font-family: Poppins;
					font-weight: 400;
					font-style: Regular;
					line-height: 1.5;
					letter-spacing: 0%;

				}
				.loginpress-addons-loading-errors {
					padding-top: 15px;
				}
				.loginpress-addons-loading-errors img {
					float: left;
					padding-right: 10px;
				}
				.loginpress-free-add-ons h3:after{
					content: "Free";
					position: absolute;
					top: -15px;
					right: -50px;
					width: 100px;
					height: 30px;
					background-color: #14AE5C;
					color: #fff;
					transform: rotate(45deg);
					line-height: 30px;
					text-align: center;
					font-size: 16px;
					font-weight: 600;
					font-family: Poppins, Arial, Helvetica, sans-serif;
				}

				.loginpress-extension .logoinpress_addons_links{
					position: relative;
					text-decoration: none !important;
					display: inline-block;
					width: 100%;
					padding-bottom: 0px;
					height: auto;
				}

				@media only screen and (max-width: 1400px) {
					.loginpress-extension{
						width: calc(50% - 15px);
					}
				}
				@media only screen and (max-width: 670px) {
					.loginpress-extension:nth-child(n){
						width:100%;
						margin: 0 0 20px;
					}

					.addon_cards_wraper{
						margin: 0;
					}
				}
				.loginpress-addon-enable{
					position: absolute;
					top: -2px;;
					left: -2px;
					bottom: -2px;
					right: -2px;
					background: #fff;
					z-index: 100;
				}
				.loginpress-logo-container{
					position: absolute;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%);
					width: 250px;
					height: 250px;
					display: flex;
					flex-direction: column;
					align-items: center;
				}
				.loginpress-logo-container img{
					height: auto;
					position: absolute;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%);
					width: 100%;
					max-width: 64px;
				}
				.loginpress-addon-enable p{
					font-weight: 700;
					position: absolute;
					bottom: 15px;
					left: 0;
					width: 100%;
					text-align: center;
					box-sizing: border-box;
				}
				.loader-path {
					stroke-dasharray: 150,200;
					stroke-dashoffset: -10;
					-webkit-animation: dash 1.5s ease-in-out infinite, color 6s ease-in-out infinite;
					animation: dash 1.5s ease-in-out infinite, color 6s ease-in-out infinite;
					stroke-linecap: round;
				}
				@-webkit-keyframes rotate {
					100% {
						-webkit-transform: rotate(360deg);
						transform: rotate(360deg);
					}
				}

				@keyframes rotate {
					100% {
						-webkit-transform: rotate(360deg);
						transform: rotate(360deg);
					}
				}
				.circular-loader{
					-webkit-animation: rotate 2s ease-in-out infinite, color 6s ease-in-out infinite;
					animation: rotate 2s ease-in-out infinite, color 6s ease-in-out infinite;
					stroke-linecap: round;
				}
				@keyframes loader-spin {
					0% {
						transform: rotate(0deg);
					}
					100% {
						transform: rotate(360deg);
					}
				}
				@keyframes dash {
					0% {
						stroke-dasharray: 1,200;
						stroke-dashoffset: 0;
					}
					50% {
						stroke-dasharray: 89,200;
						stroke-dashoffset: -35;
					}
					100% {
						stroke-dasharray: 89,200;
						stroke-dashoffset: -124;
					}
				}
				.loginpress-install,.loginpress-uninstall,.loginpress-uninstalling, .loginpress-wrong{
					position: absolute;
					top: -2px;;
					left: -2px;
					bottom: -2px;
					right: -2px;
					background: rgb(255,255,255);
					z-index: 100;
				}
				.loader-path2{
					stroke-dasharray: 150,200;
					stroke-dashoffset: 150px;
					-webkit-animation: dashtwo 1s ease-in-out 1 forwards;
					animation: dashtwo 1s ease-in-out 1 forwards;
				}
				.checkmark__circle {
					stroke-width: 2;
					stroke: #ff0000;
				}
				.checkmark_login {
					width: 150px;
					height: 150px;
					border-radius: 50%;
					display: block;
					stroke-width: 2;
					stroke: #fff;
					stroke-miterlimit: 10;
					margin: 10% auto;
					animation: scale .3s ease-in-out .2s both;
					position: absolute;
					top: 50%;
					left: 50%;
					margin: -75px 0 0 -75px;
				}
				.checkmark__check {
					transform-origin: 50% 50%;
					stroke-dasharray: 29;
					stroke-dashoffset: 29;
					animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.5s forwards;
				}
				@keyframes stroke {
					100% {
						stroke-dashoffset: 0;
					}
				}
				@keyframes scale {
					0%, 100% {
						transform: none;
					}
					50% {
						transform: scale3d(1.1, 1.1, 1);
					}
				}
				@keyframes fill {
					100% {
						box-shadow: inset 0px 0px 0px 30px #7ac142;
					}
				}
				@keyframes dashtwo {
					0% {
						stroke-dashoffset: 150px;
					}
					100% {
						stroke-dashoffset: 20px;
					}
				}
				.circular-loader2, .circular-loader3{
					width: 200px;
					height: 200px;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%) rotate(-90deg);
					position: absolute;
				}
				.loginpress-install.activated p{
					position: absolute;
					bottom: 15px;
					left: 0;
					text-align: center;
					width: 100%;
					box-sizing: border-box;
				}
				.loginpress-wrong.activated p{
					position: absolute;
					bottom: 15px;
					left: 0;
					text-align: center;
					width: 100%;
					box-sizing: border-box;
					color: #ff0000;
					font-weight: 700;
				}
				.checkmark {
					top: 50%;
					position: absolute;
					left: 50%;
					transform: translate(-50%, -50%);
					width: 140px;
					height: 140px;
				}
				.checkmark.draw:after {
					animation-duration: 800ms;
					animation-delay: 1s;
					animation-timing-function: ease;
					animation-name: checkmark;
					transform: scaleX(-1) rotate(135deg);
					opacity: 0;
					animation-fill-mode: forwards;
				}
				.checkmark:after {
					height: 4em;
					width: 2em;
					transform-origin: left top;
					border-right: 4px solid #00c853;
					border-top: 4px solid #00c853;
					content: '';
					left: 42px;
					top: 70px;
					position: absolute;
				}
				.loginpress-uninstall .checkmark:after{
					border-right: 4px solid #ff0000;
					border-top: 4px solid #ff0000;
				}
				.loginpress-uninstall p, .loginpress-uninstalling p{
					position: absolute;
					bottom: 15px;
					left: 0;
					text-align: center;
					width: 100%;
					box-sizing: border-box;
				}
				@keyframes checkmark {
					0% {
						height: 0;
						width: 0;
						opacity: 1;
					}
					20% {
						height: 0;
						width: 2em;
						opacity: 1;
					}
					40% {
						height: 4em;
						width: 2em;
						opacity: 1;
					}
					100% {
						height: 4em;
						width: 2em;
						opacity: 1;
					}
				}
				.loginpress-extension input[type="checkbox"]{
					display: none;
				}
				.loginpress-extension .loginpress-radio-btn{
						outline: 0;
					display: block;
					width: 36px;
					height: 18px;
					position: relative;
					cursor: pointer;
					-webkit-user-select: none;
					-moz-user-select: none;
					-ms-user-select: none;
					user-select: none;
				}
				.loginpress-extension input[type=checkbox].loginpress-radio-ios + .loginpress-radio-btn {
					background: #fff;
					border-radius: 2em;
					padding: 2px;
					-webkit-transition: all .4s ease;
					transition: all .4s ease;
					border: 2px solid #D2DDF2;
					position: absolute;
					bottom: 20px;
					left: 50%;
					transform: translateX(-50%);
				}
				.loginpress-extension input[type=checkbox].loginpress-radio + .loginpress-radio-btn:after{
					position: relative;
					display: block;
					content: "";
					width: 18px;
					height: 18px;
				}
				.loginpress-extension input[type=checkbox].loginpress-radio-ios + .loginpress-radio-btn:after {
					border-radius: 2em;
					background: #fbfbfb;
					-webkit-transition: left 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), padding 0.3s ease, margin 0.3s ease;
					transition: left 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), padding 0.3s ease, margin 0.3s ease;
					border: 2px solid #D2DDF2;
					box-sizing: border-box;
					left: 0;
				}
				.loginpress-extension input[type=checkbox].loginpress-radio + .loginpress-radio-btn:hover {
					background-color: #e2e4e7;
				}
				.loginpress-extension input[type=checkbox].loginpress-radio-ios + .loginpress-radio-btn:active:after {
					border-width: 9px;
				}
				.loginpress-extension input[type=checkbox].loginpress-radio:checked + .loginpress-radio-btn:after {
					left: 18px;
					border-color: #fff;
					background: #33b3db;
					border-width: 9px;
				}
				.loginpress-extension input[type=checkbox].loginpress-radio:checked + .loginpress-radio-btn{
					background: #07003B;
					border-color: #07003B;
				}
				</style>

			<div class="wrap loginpress-addons-wrap">
				<h2 class="opt-title"><?php esc_html_e( 'Extend the functionality of LoginPress with these awesome Add-ons', 'loginpress' ); ?></h2>
				<div class="tabwrapper">
					<?php $this->show_addon_page(); ?>
				</div>
			</div>
			<?php
		}

		/**
		 * Lite upgrade URL with standard UTM params.
		 *
		 * @version 7.0.0
		 * @param string $utm_content UTM content value (spaces already as +).
		 * @return string
		 */
		private function loginpress_build_lite_upgrade_url( $utm_content ) {
			return add_query_arg(
				array(
					'utm_source'   => 'loginpress-lite',
					'utm_medium'   => 'addons',
					'utm_campaign' => 'pro-upgrade',
					'utm_content'  => $utm_content,
				),
				$this->loginpress_get_lite_upgrade_base_url()
			);
		}

		/**
		 * Sanitize add-on slug for paths, nonces, and install URLs (defense in depth).
		 *
		 * @version 7.0.0
		 * @param mixed $slug Raw slug from option/meta.
		 * @return string Empty string when unusable after sanitization.
		 */
		private function loginpress_sanitize_addon_slug( $slug ) {
			if ( ! is_string( $slug ) && ! is_numeric( $slug ) ) {
				return '';
			}
			$slug = (string) $slug;
			if ( '' === $slug ) {
				return '';
			}
			$slug = sanitize_key( str_replace( '_', '-', $slug ) );
			if ( '' === $slug || false !== strpos( $slug, '..' ) ) {
				return '';
			}
			return $slug;
		}

		/**
		 * Base URL for Lite upgrade marketing links (UTMs appended via add_query_arg).
		 *
		 * @version 7.0.0
		 * @return string
		 */
		private function loginpress_get_lite_upgrade_base_url() {
			return (string) apply_filters( 'loginpress_lite_upgrade_base_url', 'https://loginpress.pro/lite/' );
		}

		/**
		 * Marketing URL for Pro title links when Pro is active (legacy PHP cards).
		 *
		 * @version 7.0.0
		 * @return string
		 */
		private function loginpress_get_pro_title_marketing_url() {
			return (string) apply_filters(
				'loginpress_pro_title_marketing_url',
				'https://wpbrigade.com/wordpress/plugins/loginpress-pro/?utm_source=loginpress-lite&utm_medium=addons-coming-soon&utm_campaign=pro-upgrade'
			);
		}

		/**
		 * WordPress.org download ID for install-plugin flow.
		 *
		 * @version 7.0.0
		 * @param string $addon_slug Short add-on slug (e.g. login-logout-menu).
		 * @return int
		 */
		private function loginpress_get_wporg_addon_id( $addon_slug ) {
			$addon_slug = $this->loginpress_sanitize_addon_slug( $addon_slug );
			if ( '' === $addon_slug ) {
				return 0;
			}
			$response = $this->get_addons();
			if ( ! is_array( $response ) || isset( $response['error_message'] ) ) {
				/**
				 * Fires when the WordPress.org add-on catalog cannot be loaded (install ID lookup skipped).
				 *
				 * @param string $addon_slug Requested add-on slug.
				 * @param mixed  $response   Value returned from get_addons().
				 * @version 7.0.0
				 */
				do_action( 'loginpress_addons_wporg_catalog_unavailable', (string) $addon_slug, $response );
				return 0;
			}
			foreach ( $response as $item ) {
				if ( ! is_object( $item ) || empty( $item->slug ) ) {
					continue;
				}
				if ( 'loginpress-' . $addon_slug === $item->slug || $addon_slug === $item->slug ) {
					return isset( $item->id ) ? (int) $item->id : 0;
				}
			}
			return 0;
		}

		/**
		 * Full URL for core one-click plugin install (matches admin-custom.js GET).
		 *
		 * @version 7.0.0
		 * @param string $addon_slug Short slug.
		 * @param int    $wporg_id   Plugin ID from loginpress_addons.json.
		 * @return string
		 */
		private function loginpress_build_addon_install_url( $addon_slug, $wporg_id ) {
			$addon_slug = $this->loginpress_sanitize_addon_slug( $addon_slug );
			if ( '' === $addon_slug ) {
				return '';
			}
			$nonce_action = 'install-plugin_' . $addon_slug;
			$nonce        = wp_create_nonce( $nonce_action );

			return add_query_arg(
				array(
					'action'   => 'install-plugin',
					'plugin'   => $addon_slug,
					'lgp'      => 1,
					'id'       => $wporg_id,
					'_wpnonce' => $nonce,
				),
				admin_url( 'update.php' )
			);
		}

		/**
		 * Human-friendly add-on title for UI labels (underscores to spaces, trim, collapse whitespace).
		 *
		 * @version 7.0.0
		 * @param mixed $title Raw title from meta.
		 * @return string
		 */
		private function loginpress_normalize_addon_title( $title ) {
			if ( ! is_string( $title ) || '' === $title ) {
				return '';
			}
			$out       = str_replace( '_', ' ', $title );
			$collapsed = preg_replace( '/\s+/u', ' ', $out );
			return trim( is_string( $collapsed ) ? $collapsed : $out );
		}

		/**
		 * Echo notice when Pro license is active.
		 *
		 * @version 7.0.0
		 * @return void
		 */
		private function loginpress_echo_activated_license_notice() {
			$expiration_date = LoginPress_Pro::get_expiration_date();

			if ( 'lifetime' === $expiration_date ) {
				echo esc_html__( 'You have a lifetime license, it will never expire.', 'loginpress' );
				return;
			}

			echo '<div class="main_notice_msg">' . sprintf(
				// translators: License key validity.
				esc_html__( 'Your (%2$s) license key is valid until %1$s.', 'loginpress' ),
				'<strong>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $expiration_date, time() ) ) ) . '</strong>',
				esc_html( LoginPress_Pro::get_license_type() )
			) . '</div>';
		}

		/**
		 * Echo notice when Pro license is expired.
		 *
		 * @version 7.0.0
		 * @return void
		 */
		private function loginpress_echo_expired_license_notice() {
			$expiration_date = LoginPress_Pro::get_expiration_date();
			$license_data    = LoginPress_Pro::get_registration_data();

			if ( ! isset( $license_data['license_data']['error'] ) || 'expired' !== $license_data['license_data']['error'] ) {
				return;
			}

			echo '<div class="main_notice_msg">' . sprintf(
				// translators: License expiration.
				esc_html__( 'Your license key has been expired on %1$s.', 'loginpress' ),
				esc_html( date_i18n( get_option( 'date_format' ), strtotime( $expiration_date, time() ) ) )
			) . '</div>';
		}

		/**
		 * Build React row configs for all non-excluded addons.
		 *
		 * @version 7.0.0
		 * @param bool $is_lite True when LoginPress Pro is not loaded.
		 * @return array<int, array<string, mixed>>
		 */
		private function loginpress_collect_addon_rows( $is_lite ) {
			/**
			 * Filter to exclude certain addons from the Addons page.
			 *
			 * @param array<int, string> $excluded_slugs Array of addon slugs to exclude.
			 * @version 6.1.0
			 */
			$excluded_slugs = apply_filters( 'loginpress_excluded_addons', array() );
			$rows           = array();

			if ( empty( $this->addons_array ) || ! is_array( $this->addons_array ) ) {
				return $rows;
			}

			foreach ( $this->addons_array as $addon_key => $addon ) {
				$row = $this->loginpress_maybe_build_addon_row( $addon_key, $addon, $excluded_slugs, $is_lite );
				if ( ! empty( $row ) ) {
					$rows[] = $row;
				}
			}

			return $rows;
		}

		/**
		 * Build one React row when the addon entry is valid and not excluded.
		 *
		 * @version 7.0.0
		 * @param string|int         $addon_key      Option key.
		 * @param mixed              $addon          Raw addon entry.
		 * @param array<int, string> $excluded_slugs Excluded slugs.
		 * @param bool               $is_lite        Lite mode flag.
		 * @return array<string, mixed>|null
		 */
		private function loginpress_maybe_build_addon_row( $addon_key, $addon, array $excluded_slugs, $is_lite ) {
			if ( ! is_array( $addon ) ) {
				return null;
			}

			$slug = $this->loginpress_sanitize_addon_slug( isset( $addon['slug'] ) ? $addon['slug'] : $addon_key );
			if ( '' === $slug || in_array( $slug, $excluded_slugs, true ) ) {
				return null;
			}

			$addon['slug'] = $slug;
			return $this->loginpress_get_addon_row_config( $addon, $is_lite );
		}

		/**
		 * Map one addon option entry to a React row config.
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $addon   Add-on entry from loginpress_pro_addons.
		 * @param bool                 $is_lite True when LoginPress Pro is not loaded.
		 * @return array<string, mixed>|null
		 */
		private function loginpress_get_addon_row_config( array $addon, $is_lite ) {
			$slug = $this->loginpress_sanitize_addon_slug( isset( $addon['slug'] ) ? $addon['slug'] : '' );
			if ( '' === $slug || empty( $this->addons_meta[ $slug ] ) ) {
				return null;
			}

			$title       = $this->loginpress_normalize_addon_title( $this->addons_meta[ $slug ]['title'] ?? '' );
			$utm_content = str_replace( ' ', '+', $title );
			$is_free     = ! empty( $addon['is_free'] );
			$plugin_file = $slug . '/' . $slug . '.php';

			$row = array(
				'slug'         => $slug,
				'title'        => $title,
				'excerpt'      => $this->addons_meta[ $slug ]['excerpt'] ?? '',
				'thumbUrl'     => ( defined( 'LOGINPRESS_DIR_URL' ) ? LOGINPRESS_DIR_URL : '' ) . 'img/addons/' . $slug . '.svg',
				'isFree'       => $is_free,
				'titleLinkUrl' => $is_lite
					? $this->loginpress_build_lite_upgrade_url( $utm_content )
					: $this->loginpress_get_pro_title_marketing_url(),
				'rowState'     => 'missing',
				'nextAction'   => 'upgrade',
				'nonce'        => null,
				'installUrl'   => null,
				'upgradeUrl'   => null,
				'wordpressId'  => $this->loginpress_get_wporg_addon_id( $slug ),
			);

			if ( $is_lite && ! $is_free ) {
				$row['rowState']   = 'pro_upgrade_only';
				$row['nextAction'] = 'upgrade';
				$row['upgradeUrl'] = $this->loginpress_build_lite_upgrade_url( $utm_content );
				return $row;
			}

			if ( $is_free ) {
				return $this->loginpress_apply_free_plugin_row_state( $row, $slug, $plugin_file );
			}

			return $this->loginpress_apply_pro_paid_row_state( $row, $addon, $slug );
		}

		/**
		 * Set row state for a free WP.org plugin (active / inactive / missing).
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $row         Base row config.
		 * @param string               $slug        Sanitized addon slug.
		 * @param string               $plugin_file Plugin basename path.
		 * @return array<string, mixed>
		 */
		private function loginpress_apply_free_plugin_row_state( array $row, $slug, $plugin_file ) {
			if ( is_plugin_active( $plugin_file ) ) {
				$row['rowState']   = 'active';
				$row['nextAction'] = 'deactivate';
				$row['nonce']      = wp_create_nonce( 'uninstall_' . $slug );
				return $row;
			}

			if ( array_key_exists( $plugin_file, $this->plugins_list ) ) {
				$row['rowState']   = 'installed_inactive';
				$row['nextAction'] = 'activate';
				$row['nonce']      = wp_create_nonce( 'install-plugin_' . $slug );
				return $row;
			}

			$row['rowState']   = 'missing';
			$row['nextAction'] = 'install';
			$row['nonce']      = wp_create_nonce( 'install-plugin_' . $slug );
			$row['installUrl'] = $this->loginpress_build_addon_install_url( $slug, (int) $row['wordpressId'] );
			return $row;
		}

		/**
		 * Set row state for a Pro-bundled (paid) addon.
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $row   Base row config.
		 * @param array<string, mixed> $addon Addon option entry.
		 * @param string               $slug  Sanitized addon slug.
		 * @return array<string, mixed>
		 */
		private function loginpress_apply_pro_paid_row_state( array $row, array $addon, $slug ) {
			if ( true === $addon['is_active'] ) {
				$row['rowState']   = 'active';
				$row['nextAction'] = 'deactivate';
				$row['nonce']      = wp_create_nonce( 'uninstall_' . $slug );
				return $row;
			}

			$row['rowState']   = 'installed_inactive';
			$row['nextAction'] = 'activate';
			$row['nonce']      = wp_create_nonce( 'install-plugin_' . $slug );
			return $row;
		}

		/**
		 * Render Pro addon cards wrapper (activated and inactive license share the same cards).
		 *
		 * @version 7.0.0
		 * @param array<int, string> $excluded_slugs Addon slugs to skip.
		 * @return void
		 */
		private function loginpress_render_pro_addon_cards( array $excluded_slugs ) {
			echo '<div class="addon_cards_wraper">';

			// handle the case where the addons array is not set. since 6.3.0.
			if ( ! empty( $this->addons_array ) && is_array( $this->addons_array ) ) {
				foreach ( $this->addons_array as $addon ) {
					if ( ! is_array( $addon ) || empty( $addon['slug'] ) ) {
						continue;
					}
					if ( in_array( $addon['slug'], $excluded_slugs, true ) ) {
						continue;
					}
					$this->addon_card( $addon );
				}
			}

			echo '</div>';
		}

		/**
		 * Render Lite addon cards wrapper (preserves free-path skip semantics).
		 *
		 * @version 7.0.0
		 * @param array<int, string> $excluded_slugs Addon slugs to skip.
		 * @return void
		 */
		private function loginpress_render_lite_addon_cards( array $excluded_slugs ) {
			echo '<div class="addon_cards_wraper">';

			if ( isset( $this->addons_array ) && is_array( $this->addons_array ) && ! empty( $this->addons_array ) ) {
				foreach ( $this->addons_array as $addon ) {
					if ( is_array( $addon ) && ! empty( $addon['slug'] ) && in_array( $addon['slug'], $excluded_slugs, true ) ) {
						continue;
					}
					$this->addon_card_free( $addon );
				}
			}

			echo '</div>';
		}
	}
}
