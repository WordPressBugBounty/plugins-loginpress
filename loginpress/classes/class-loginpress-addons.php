<?php
/**
 * LoginPress Addons Class.
 *
 * This is an Add-ons page. Purpose of this page is to show a list of all the add-ons available to extend the functionality of LoginPress.
 * Loads the LoginPress_Addons class and its required trait if not already defined.
 *
 * @package LoginPress
 * @since 1.0.19
 * @version 3.0.5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if the class doesn't already exist and the plugin directory path is defined.
if ( ! class_exists( 'LoginPress_Addons' ) ) :
	if ( defined( 'LOGINPRESS_DIR_PATH' ) ) {
		// Include the trait required by the LoginPress_Addons class.
		require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-addons-trait.php';
	}

	/**
	 * LoginPress Addons Class.
	 *
	 * Handles the display and management of LoginPress addons.
	 *
	 * @package LoginPress
	 * @since 1.0.19
	 * @version 3.0.5
	 */
	class LoginPress_Addons {
		use LoginPress_Addons_Trait;

		/**
		 * Stores a collection of addon data, or false/null if unavailable.
		 *
		 * @var array<string, mixed>|false|null Addons data retrieved from storage or API.
		 */
		private $addons_array;

		/**
		 * Stores addon metadata for display and functionality.
		 *
		 * @var array<string, mixed>|null Addon metadata retrieved from storage.
		 */
		private $addons_meta;

		/**
		 * List of all installed plugins on the site.
		 *
		 * @var array<string, mixed> WordPress plugins list with activation status.
		 */
		protected $plugins_list;

		/**
		 * Class Constructor.
		 *
		 * @since 1.0.19
		 * @return void
		 */
		public function __construct() {
			$this->includes();
			$this->plugins_list = get_plugins();
			$this->addons_array = get_option( 'loginpress_pro_addons' );
		}

		/**
		 * Include the addons meta file.
		 *
		 * @since 1.0.19
		 * @return void
		 */
		private function includes() {
			if ( defined( 'LOGINPRESS_DIR_PATH' ) ) {
				require_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-addons-meta.php';
			}
		}

		/**
		 * Construct addons array.
		 *
		 * @since 3.0.5
		 * @return void
		 */
		public function addons_array_construct() {

			$this->addons_array = get_option( 'loginpress_pro_addons' );
			$this->addons_meta  = LoginPress_Addons_Meta::addons_details();
		}

		/**
		 * License / marketing notices above the add-on cards (shared by PHP and React shells).
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return void
		 */
		public function render_addons_top_notices() {
			if ( ! class_exists( 'LoginPress_Pro' ) ) {
				echo '<div class="main_notice_msg">' . sprintf( esc_html__( 'You need to upgrade to LoginPress Pro to access these add-ons.', 'loginpress' ) ) . '</div>';
				return;
			}

			if ( LoginPress_Pro::is_activated() ) {
				$this->loginpress_echo_activated_license_notice();
				return;
			}

			$this->loginpress_echo_expired_license_notice();
		}


		/**
		 * Structured data for the React Add-Ons screen.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return array<string, mixed>
		 */
		public function get_addons_page_config() {
			$is_lite = ! class_exists( 'LoginPress_Pro' );

			return array(
				'schemaVersion'   => 1,
				'isLite'          => $is_lite,
				'brandingLogoUrl' => LOGINPRESS_DIR_URL . 'img/loginpress-logo-divid-logo.svg',
				'addons'          => $this->loginpress_collect_addon_rows( $is_lite ),
			);
		}


		/**
		 * Render addons page.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @return void HTML of addons management page with cards and controls.
		 */
		public function show_addon_page() {
			$this->render_addons_top_notices();

			/**
			 * Filter to exclude certain addons from the Addons page.
			 *
			 * @param array $excluded_slugs Array of addon slugs to exclude.
			 * @since 6.1.0
			 */
			$excluded_slugs = apply_filters( 'loginpress_excluded_addons', array() );

			if ( class_exists( 'LoginPress_Pro' ) ) {
				$this->loginpress_render_pro_addon_cards( $excluded_slugs );
				return;
			}

			$this->loginpress_render_lite_addon_cards( $excluded_slugs );
		}


		/**
		 * Generate pro addons card.
		 *
		 * @param array<string, mixed> $addon Addon data array containing title, excerpt, slug, and media.
		 * @since 1.0.19
		 * @version 7.0.0
		 * @return void HTML of individual addon card with title, description, and action buttons.
		 */
		public function addon_card( $addon ) {

			$addon_slug = $this->loginpress_sanitize_addon_slug( isset( $addon['slug'] ) ? $addon['slug'] : '' );
			if ( '' === $addon_slug || empty( $this->addons_meta[ $addon_slug ] ) ) {
				return;
			}
			$addon_thumb   = ( defined( 'LOGINPRESS_DIR_URL' ) ? LOGINPRESS_DIR_URL : '' ) . 'img/addons/' . $addon_slug . '.svg';
			$display_title = $this->loginpress_normalize_addon_title( $this->addons_meta[ $addon_slug ]['title'] ?? '' );
			?>

			<div class="loginpress-extension <?php echo esc_attr( true === $addon['is_free'] ? 'loginpress-free-add-ons' : '' ); ?> ">
				<a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $this->loginpress_get_pro_title_marketing_url() ); ?>" class="logoinpress_addons_links">
					<h3>
						<img src=<?php echo esc_url( $addon_thumb ); ?> class="logoinpress_addons_thumbnails" alt="<?php echo esc_attr( $display_title ); ?>"/>
						<span><?php echo esc_html( $display_title ); ?></span>
					</h3>
				</a>
				<?php echo '<p>' . esc_html( $this->addons_meta[ $addon_slug ]['excerpt'] ?? '' ) . '</p>'; ?>
				<p><?php $this->check_addon_status( $addon ); ?></p>
				<p><?php echo $this->ajax_response( $display_title, $addon['slug'] ); //phpcs:ignore ?></p>
				</div>
			<?php
		}

		/**
		 * Ajax workflow.
		 *
		 * @param string $text Display text for the AJAX response message.
		 * @param string $slug Plugin slug identifier for the response.
		 * @since 1.0.19
		 * @version 3.0.5
		 * @return string HTML of AJAX response message with success/error styling.
		 */
		public function ajax_response( $text, $slug ) {

			if ( $this->license_life( $slug ) ) {
				// translators: Something wrong.
				$message = sprintf( esc_html__( '%s Something Wrong.', 'loginpress' ), $text );
			} else {
				// translators: Invalid license key.
				$message = esc_html__( 'Your License Key isn\'t valid', 'loginpress' );
			}

			$html = '<div id="loginpressEnableAddon' . esc_attr( $slug ) . '" class="loginpress-addon-enable" style="display:none;">
				<div class="loginpress-logo-container">
				<img src="' . plugins_url( '../../loginpress/img/loginpress-logo-divid-logo.svg', __FILE__ ) . '" alt="loginpress">
				<svg class="circular-loader" viewBox="25 25 50 50" >
					<circle class="loader-path" cx="50" cy="50" r="18" fill="none" stroke="#F6366A" stroke-width="1" />
				</svg>
				</div>
				<p>' .
					// translators: Activating the plugin.
				sprintf( esc_html__( 'Activating %s...', 'loginpress' ), esc_html( $text ) ) . '</p>
				</div>';
			$html .= '<div id="loginpressActivatedAddon' . esc_attr( $slug ) . '" class="loginpress-install activated" style="display:none">
				<svg class="circular-loader2" viewBox="25 25 50 50" >
					<circle class="loader-path2" cx="50" cy="50" r="18" fill="none" stroke="#00c853" stroke-width="1" />
				</svg>
				<div class="checkmark draw"></div>
				<p>' .
					// translators: Plugin activated.
				sprintf( esc_html__( '%s Activated.', 'loginpress' ), esc_html( $text ) ) . '</p>
				</div>';
			$html .= '<div id="loginpressUninstallingAddon' . esc_attr( $slug ) . '" class="loginpress-uninstalling activated" style="display:none">
				<div class="loginpress-logo-container">
					<img src="' . plugins_url( '../../loginpress/img/loginpress-logo-divid-logo.svg', __FILE__ ) . '" alt="loginpress">
					<svg class="circular-loader" viewBox="25 25 50 50" >
					<circle class="loader-path" cx="50" cy="50" r="18" fill="none" stroke="#F6366A" stroke-width="1" />
					</svg>
				</div>
				<p>' .
					// translators: Deactivating the plugin.
					sprintf( esc_html__( 'Deactivating %s...', 'loginpress' ), esc_html( $text ) ) . '</p>
				</div>';
			$html .= '<div id="loginpressDeactivatedAddon' . esc_attr( $slug ) . '" class="loginpress-uninstall activated" style="display:none">
				<svg class="circular-loader2" viewBox="25 25 50 50" >
					<circle class="loader-path2" cx="50" cy="50" r="18" fill="none" stroke="#ff0000" stroke-width="1" />
				</svg>
				<div class="checkmark draw"></div>
				<p>' .
					// translators: Plugin deactivated.
					sprintf( esc_html__( '%s Deactivated.', 'loginpress' ), esc_html( $text ) ) . '</p>
				</div>';
			$html .= '<div id="loginpressWrongAddon' . esc_attr( $slug ) . '" class="loginpress-wrong activated" style="display:none">
				<svg class="checkmark_login" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
					<circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"></circle>
					<path class="checkmark__check" stroke="#ff0000" fill="none" d="M16 16 36 36 M36 16 16 36"></path>
				</svg>
				<p>' . $message . '</p>
				</div>';

			return $html;
		}

		/**
		 * Render free addons cards.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @param array<string, mixed> $addon Free addon data array containing slug, title, and media.
		 * @return void HTML of free addon card with install/activate buttons.
		 */
		public function addon_card_free( $addon ) {
			$addon_slug = $this->loginpress_sanitize_addon_slug( isset( $addon['slug'] ) ? $addon['slug'] : '' );
			if ( '' === $addon_slug || empty( $this->addons_meta[ $addon_slug ] ) ) {
				return;
			}
			$addon_thumb   = ( defined( 'LOGINPRESS_DIR_URL' ) ? LOGINPRESS_DIR_URL : '' ) . 'img/addons/' . $addon_slug . '.svg';
			$display_title = $this->loginpress_normalize_addon_title( $this->addons_meta[ $addon_slug ]['title'] ?? '' );
			$utm_content   = str_replace( ' ', '+', $display_title );
			$lite_href     = $this->loginpress_build_lite_upgrade_url( $utm_content );
			?>

			<div class="loginpress-extension <?php echo esc_attr( true === $addon['is_free'] ? 'loginpress-free-add-ons' : '' ); ?> ">
				<a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $lite_href ); ?>" class="logoinpress_addons_links">
					<h3>
						<img src=<?php echo esc_url( $addon_thumb ); ?> class="logoinpress_addons_thumbnails" alt="<?php echo esc_attr( $display_title ); ?>"/>
						<span><?php echo esc_html( $display_title ); ?></span>
					</h3>
				</a>
				<?php
				echo '<p>' . esc_html( $this->addons_meta[ $addon_slug ]['excerpt'] ?? '' ) . '</p>';
				$this->check_free_addon_status( $addon );
				echo $this->ajax_response( $display_title, $addon['slug'] ); //phpcs:ignore
				?>
			</div>
			<?php
		}

		/**
		 * Check the license life.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @param array<string> $categories Array of addon categories to check against license.
		 * @return boolean True if addon is licensed, false otherwise.
		 */
		public function is_addon_licensed( $categories ) {

			if ( ! class_exists( 'LoginPress_Pro' ) ) {
				return false;
			}

			$license_id = LoginPress_Pro::get_license_id();

			// License IDs that always grant access.
			if ( in_array( $license_id, array( '5', '6' ), true ) ) {
				return true;
			}

			// Agency-tier licenses require the agency category.
			if ( in_array( $license_id, array( '2', '3', '4', '7', '8', '9', '10' ), true ) ) {
				return in_array( 'loginpress-pro-agency', $categories, true );
			}

			// Free-tier license.
			if ( '1' === $license_id ) {
				return in_array( 'loginpress-free-add-ons', $categories, true );
			}

			return false;
		}

		/**
		 * Get the Add-Ons data.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @return mixed
		 */
		public function get_addons() {
			// Get the transient where the addons are stored on-site.
			$data = get_transient( loginpress_addons_catalog_transient_key() );
			if ( ! empty( $data ) ) {
				return $data;
			}

			return $this->loginpress_load_addons_catalog_from_json();
		}

		/**
		 * Load add-ons catalog from local JSON and cache on success.
		 *
		 * @since 7.0.0
		 * @return mixed Catalog array or error payload.
		 */
		private function loginpress_load_addons_catalog_from_json() {
			$json_data = file_get_contents( plugin_dir_path( __FILE__ ) . '../js/loginpress_addons.json' );

			if ( false === $json_data ) {
				/**
				 * Fires when add-ons JSON cannot be read.
				 *
				 * @param string $reason Error reason.
				 * @since 7.0.0
				 */
				do_action( 'loginpress_addons_catalog_load_error', 'json_read_failed' );
				return array( 'error_message' => esc_html__( 'Something went wrong in loading the Add-Ons, Try again later!', 'loginpress' ) );
			}

			$data = json_decode( $json_data );
			if ( ! empty( $data ) && is_array( $data ) ) {
				set_transient( loginpress_addons_catalog_transient_key(), $data, 7 * DAY_IN_SECONDS );
				return $data;
			}

			/**
			 * Fires when add-ons JSON is present but invalid/empty.
			 *
			 * @param string $reason Error reason.
			 * @since 7.0.0
			 */
			do_action( 'loginpress_addons_catalog_load_error', 'invalid_or_empty_json' );
			return array( 'error_message' => esc_html__( 'Something went wrong in loading the Add-Ons, Try again later!', 'loginpress' ) );
		}

		/**
		 * Convert the slug into an array.
		 *
		 * @param mixed $categories Categories data to convert.
		 * @since 3.0.5
		 * @return array<string> Array of category slugs.
		 */
		public function convert_to_array( $categories ) {

			$category_slugs = array();
			if ( is_array( $categories ) ) {
				foreach ( $categories as $category ) {
					if ( is_object( $category ) && isset( $category->slug ) ) {
						$category_slugs[] = $category->slug;
					}
				}
			}
			return $category_slugs;
		}

		/**
		 * Check the life of the license, Is it legal or not.
		 *
		 * @since 3.0.5
		 * @version 7.0.0
		 * @param string $addon_slug Slug of the addon to check.
		 * @return boolean True if license is valid, false otherwise.
		 */
		public function license_life( $addon_slug ) {

			$response = $this->get_addons();
			if ( is_array( $response ) && ! isset( $response['error_message'] ) ) {
				foreach ( $response as $value ) {

					if ( 'loginpress-' . $addon_slug === $value->slug ) {
						return $this->is_addon_licensed( $this->convert_to_array( $value->categories ) );
					}
				}
			}
			return false;
		}

		/**
		 * Check addon status.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @param array<string, mixed> $addon_data Addon data array containing slug and status.
		 * @return void HTML of addon status indicator and action buttons.
		 */
		public function check_addon_status( $addon_data ) {
			$addon_slug = $this->loginpress_sanitize_addon_slug( $addon_data['slug'] ?? '' );
			if ( '' === $addon_slug ) {
				return;
			}

			if ( $addon_data['is_free'] ) {
				$this->check_free_addon_status( $addon_data );
				return;
			}

			$this->loginpress_echo_pro_addon_action_buttons( $addon_slug, true === $addon_data['is_active'] );
		}

		/**
		 * Echo activate/deactivate controls for a Pro-bundled addon.
		 *
		 * @since 7.0.0
		 * @param string $addon_slug Sanitized slug.
		 * @param bool   $is_active  Whether the addon is currently active.
		 * @return void
		 */
		private function loginpress_echo_pro_addon_action_buttons( $addon_slug, $is_active ) {
			if ( $is_active ) {
				?>
				<input name="loginpress_pro_addon_nonce" type="hidden" value="<?php echo esc_attr( wp_create_nonce( 'uninstall_' . $addon_slug ) ); ?>">
				<input name="loginpress_pro_addon_slug" type="hidden" value="<?php echo esc_attr( $addon_slug ); ?>">
				<button type="button" class="button button-secondary loginpress-uninstall-pro-addon" data-slug="<?php echo esc_attr( $addon_slug ); ?>"><?php esc_html_e( 'Deactivate', 'loginpress' ); ?></button>
				<?php
				return;
			}
			?>
			<input name="loginpress_pro_addon_nonce" type="hidden" value="<?php echo esc_attr( wp_create_nonce( 'install-plugin_' . $addon_slug ) ); ?>">
			<input name="loginpress_pro_addon_slug" type="hidden" value="<?php echo esc_attr( $addon_slug ); ?>">
			<input name="loginpress_pro_addon_id" type="hidden" value="<?php echo esc_attr( $addon_slug ); ?>">
			<button type="button" class="button button-primary loginpress-active-pro-addon" data-slug="<?php echo esc_attr( $addon_slug ); ?>"><?php esc_html_e( 'Activate', 'loginpress' ); ?></button>
			<?php
		}

		/**
		 * Check installation status for free addons.
		 *
		 * @since 3.0.8
		 * @version 7.0.0
		 * @param array<string, mixed> $addon_data Addon data array containing slug and status.
		 * @return void
		 */
		public function check_free_addon_status( $addon_data ) {
			if ( true !== $addon_data['is_free'] ) {
				$utm_content = str_replace( ' ', '+', $this->loginpress_normalize_addon_title( $addon_data['title'] ?? '' ) );
				$upgrade_url = $this->loginpress_build_lite_upgrade_url( $utm_content );
				?>
				<p><a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $upgrade_url ); ?>" class="button button-primary"><?php esc_html_e( 'UPGRADE NOW', 'loginpress' ); ?></a></p>
				<?php
				return;
			}

			$addon_slug = $this->loginpress_sanitize_addon_slug( $addon_data['slug'] ?? '' );
			if ( '' === $addon_slug ) {
				return;
			}

			$plugin_file_path = $addon_slug . '/' . $addon_slug . '.php';
			$this->loginpress_echo_free_plugin_action_buttons( $addon_slug, $plugin_file_path );
		}

		/**
		 * Echo install/activate/deactivate controls for a free WP.org plugin.
		 *
		 * @since 7.0.0
		 * @param string $addon_slug        Sanitized slug.
		 * @param string $plugin_file_path  Plugin basename path.
		 * @return void
		 */
		private function loginpress_echo_free_plugin_action_buttons( $addon_slug, $plugin_file_path ) {
			if ( is_plugin_active( $plugin_file_path ) ) {
				?>
				<input name="loginpress_pro_addon_nonce" type="hidden" value="<?php echo esc_attr( wp_create_nonce( 'uninstall_' . $addon_slug ) ); ?>">
				<input name="loginpress_pro_addon_slug" type="hidden" value="<?php echo esc_attr( $addon_slug ); ?>">
				<button type="button" class="button button-secondary loginpress-uninstall-pro-addon" data-slug="<?php echo esc_attr( $addon_slug ); ?>"><?php esc_html_e( 'Deactivate', 'loginpress' ); ?></button>
				<?php
				return;
			}

			if ( array_key_exists( $plugin_file_path, $this->plugins_list ) ) {
				?>
				<input name="loginpress_pro_addon_nonce" type="hidden" value="<?php echo esc_attr( wp_create_nonce( 'install-plugin_' . $addon_slug ) ); ?>">
				<input name="loginpress_pro_addon_slug" type="hidden" value="<?php echo esc_attr( $addon_slug ); ?>">
				<button type="button" class="button button-primary loginpress-active-pro-addon" data-slug="<?php echo esc_attr( $addon_slug ); ?>"><?php esc_html_e( 'Activate', 'loginpress' ); ?></button>
				<?php
				return;
			}
			?>
			<input name="loginpress_pro_addon_nonce" type="hidden" value="<?php echo esc_attr( wp_create_nonce( 'install-plugin_' . $addon_slug ) ); ?>">
			<input name="loginpress_pro_addon_slug" type="hidden" value="<?php echo esc_attr( $addon_slug ); ?>">
			<button type="button" class="button button-primary loginpress-install-pro-addon" data-slug="<?php echo esc_attr( $addon_slug ); ?>"><?php esc_html_e( 'Install', 'loginpress' ); ?></button>
			<?php
		}
	}

endif;
