<?php
/**
 * LoginPress Welcome Screen (onboarding).
 *
 * @package LoginPress
 * @since 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Welcome_Screen' ) ) {

	/**
	 * Welcome screen registration, redirects, assets, and AJAX.
	 */
	class LoginPress_Welcome_Screen {

		/**
		 * Internal (non-settings) plugin state, stored as a key => value array.
		 *
		 * @since 7.0.0
		 */
		public const META_OPTION = 'loginpress_meta';

		/**
		 * Key in META_OPTION holding the plugin version the welcome flow was last finished or skipped on.
		 *
		 * @since 7.0.0
		 */
		public const WELCOME_VERSION_KEY = 'welcome_version';

		/**
		 * Admin page slug.
		 */
		public const PAGE_SLUG = 'loginpress-welcome';

		/**
		 * LoginPress settings admin URL.
		 */
		private const SETTINGS_ADMIN_URL = 'admin.php?page=loginpress-settings';

		/**
		 * Boot hooks.
		 *
		 * @return void
		 */
		public function loginpress_welcome_init() {
			add_action( 'admin_menu', array( $this, 'loginpress_register_welcome_page' ) );
			add_action( 'admin_init', array( __CLASS__, 'loginpress_maybe_handle_welcome_skip' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'loginpress_enqueue_welcome_assets' ) );
			add_action( 'wp_ajax_loginpress_welcome_complete', array( $this, 'loginpress_ajax_welcome_complete' ) );
		}

		/**
		 * Whether Pro upgrade CTAs should be hidden on the welcome screen.
		 *
		 * Licensed Pro users still go through welcome on fresh install / upgrade;
		 * this only suppresses "Upgrade to Pro" / feature upsell UI.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		public static function loginpress_should_hide_welcome_pro_upsell() {
			return class_exists( 'LoginPress_Pro' )
				&& is_callable( array( 'LoginPress_Pro', 'is_activated' ) )
				&& LoginPress_Pro::is_activated();
		}

		/**
		 * Alias of loginpress_should_hide_welcome_pro_upsell().
		 *
		 * Previously also skipped the welcome redirect for licensed Pro; that
		 * behavior was removed so Pro users complete welcome at least once.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		public static function loginpress_should_bypass_welcome() {
			return self::loginpress_should_hide_welcome_pro_upsell();
		}

		/**
		 * Read a value from the loginpress_meta option.
		 *
		 * @since 7.0.0
		 * @param string $key      Meta key.
		 * @param mixed  $fallback Value returned when the key is not set.
		 * @return mixed
		 */
		public static function loginpress_get_meta( $key, $fallback = '' ) {
			$meta = get_option( self::META_OPTION, array() );

			return ( is_array( $meta ) && isset( $meta[ $key ] ) ) ? $meta[ $key ] : $fallback;
		}

		/**
		 * Write a value into the loginpress_meta option, keeping other keys.
		 *
		 * @since 7.0.0
		 * @param string $key   Meta key.
		 * @param mixed  $value Value to store.
		 * @return bool Whether the option was updated.
		 */
		public static function loginpress_update_meta( $key, $value ) {
			$meta = get_option( self::META_OPTION, array() );

			if ( ! is_array( $meta ) ) {
				$meta = array();
			}

			$meta[ $key ] = $value;

			return update_option( self::META_OPTION, $meta, false );
		}

		/**
		 * Reduce a version string to major.minor (e.g. "7.1.3" and "7.1.0-beta" both become "7.1").
		 *
		 * @since 7.0.0
		 * @param string $version Version string.
		 * @return string Major.minor, or an empty string when unparseable.
		 */
		public static function loginpress_get_major_minor_version( $version ) {
			return preg_match( '/^(\d+)\.(\d+)/', (string) $version, $matches ) ? $matches[1] . '.' . $matches[2] : '';
		}

		/**
		 * Whether the welcome onboarding flow has been completed for this release.
		 *
		 * Same for Core and Pro. Completed means the version stored on finish/skip
		 * shares the current plugin major.minor, so the welcome screen shows again
		 * once after each major/minor update (7.1 → 7.2) but not after patches (7.1.0 → 7.1.1).
		 *
		 * @return bool
		 */
		public static function loginpress_is_welcome_completed() {
			$seen = self::loginpress_get_major_minor_version( self::loginpress_get_meta( self::WELCOME_VERSION_KEY ) );

			if ( '' === $seen ) {
				return false;
			}

			return version_compare( $seen, self::loginpress_get_major_minor_version( LOGINPRESS_VERSION ), '>=' );
		}

		/**
		 * Record the welcome flow as finished/skipped for the current plugin version.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public static function loginpress_mark_welcome_completed() {
			if ( ! self::loginpress_is_welcome_completed() ) {
				self::loginpress_update_meta( self::WELCOME_VERSION_KEY, LOGINPRESS_VERSION );
			}
		}

		/**
		 * Whether the user has opted in via SDK.
		 *
		 * @return bool
		 */
		public static function loginpress_is_opted_in() {
			return 'yes' === get_option( '_loginpress_optin' );
		}

		/**
		 * Stored SDK opt-in decision: '' (never decided), 'yes', 'no', 'skip', or 'legacy' (no consent required).
		 *
		 * @since 7.0.0
		 * @return string
		 */
		public static function loginpress_get_optin_decision() {
			if ( function_exists( 'wpb_sdk_get_optin_decision' ) ) {
				return (string) wpb_sdk_get_optin_decision( 'loginpress' );
			}

			return (string) get_option( '_loginpress_optin', '' );
		}

		/**
		 * Whether the opt-in checkbox should render on the welcome screen.
		 *
		 * Visible when the user has never decided or previously skipped the
		 * opt-in form, so skipped users get another (optional) chance on every
		 * welcome visit — after an upgrade or via plugin links. Hidden once
		 * opted in ('yes') or explicitly opted out ('no').
		 *
		 * @return bool
		 */
		public static function loginpress_should_show_welcome_optin_checkbox() {
			return in_array( self::loginpress_get_optin_decision(), array( '', 'skip' ), true );
		}

		/**
		 * Register hidden admin page for the welcome screen.
		 *
		 * @return void
		 */
		public function loginpress_register_welcome_page() {
			add_submenu_page(
				'LoginPress',
				__( 'Welcome', 'loginpress' ),
				__( 'Welcome', 'loginpress' ),
				'manage_options',
				self::PAGE_SLUG,
				array( $this, 'loginpress_render_welcome_page' )
			);
		}

		/**
		 * Render welcome screen shell (React mounts into root).
		 *
		 * @return void
		 */
		public function loginpress_render_welcome_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'loginpress' ) );
			}

			include_once LOGINPRESS_DIR_PATH . 'include/loginpress-welcome-screen.php';
		}

		/**
		 * Pre-React skeleton markup for the welcome screen.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public static function loginpress_render_welcome_skeleton_markup() {
			$feature_count = 6;
			?>
			<div class="loginpress-welcome loginpress-welcome-skeleton" aria-hidden="true">
				<span class="screen-reader-text">
					<?php echo esc_html__( 'Loading welcome screen…', 'loginpress' ); ?>
				</span>
				<header class="loginpress-welcome-skeleton__hero">
					<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__eyebrow"></div>
					<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__title"></div>
					<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__title loginpress-welcome-skeleton__title--short"></div>
				</header>
				<div class="loginpress-welcome-skeleton__banner">
					<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__banner-icon"></div>
					<div class="loginpress-welcome-skeleton__banner-text">
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div>
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line loginpress-welcome-skeleton__line--short"></div>
					</div>
				</div>
				<ul class="loginpress-welcome-skeleton__feature-grid">
					<?php for ( $i = 0; $i < $feature_count; $i++ ) : ?>
						<li>
							<div class="loginpress-welcome-skeleton__feature-card">
								<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__feature-icon"></div>
								<div class="loginpress-welcome-skeleton__feature-copy">
									<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div>
									<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line loginpress-welcome-skeleton__line--short"></div>
								</div>
								<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__badge"></div>
							</div>
						</li>
					<?php endfor; ?>
				</ul>
				<section class="loginpress-welcome-skeleton__cta">
					<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__cta-media"></div>
					<div class="loginpress-welcome-skeleton__cta-content">
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__heading"></div>
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div>
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line loginpress-welcome-skeleton__line--short"></div>
						<ul class="loginpress-welcome-skeleton__checklist">
							<li><div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div></li>
							<li><div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div></li>
							<li><div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div></li>
						</ul>
						<div class="loginpress-welcome-skeleton__cta-actions">
							<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__button"></div>
							<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__link"></div>
						</div>
					</div>
				</section>
				<div class="loginpress-welcome-skeleton__testimonials">
					<?php for ( $i = 0; $i < 2; $i++ ) : ?>
						<div class="loginpress-welcome-skeleton__testimonial">
							<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__stars"></div>
							<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div>
							<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line"></div>
							<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line loginpress-welcome-skeleton__line--short"></div>
							<div class="loginpress-welcome-skeleton__testimonial-footer">
								<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__avatar"></div>
								<div class="loginpress-welcome-skeleton__author">
									<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line loginpress-welcome-skeleton__line--tiny"></div>
									<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__line loginpress-welcome-skeleton__line--tiny-short"></div>
								</div>
							</div>
						</div>
					<?php endfor; ?>
				</div>
				<footer class="loginpress-welcome-skeleton__footer">
					<div class="loginpress-welcome-skeleton__actions">
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__button loginpress-welcome-skeleton__button--wide"></div>
						<div class="loginpress-welcome-skeleton__bone loginpress-welcome-skeleton__button loginpress-welcome-skeleton__button--wide"></div>
					</div>
					<p class="loginpress-welcome-skeleton__fallback">
						<a href="<?php echo esc_url( self::loginpress_get_welcome_skip_url() ); ?>">
							<?php esc_html_e( 'Continue to Settings', 'loginpress' ); ?>
						</a>
					</p>
				</footer>
			</div>
			<?php
		}

		/**
		 * Pages that should trigger welcome / opt-in redirects.
		 *
		 * @return string[]
		 */
		public static function loginpress_get_welcome_guarded_page_slugs() {
			return array( 'loginpress-dashboard', 'loginpress-settings', 'loginpress', 'abw' );
		}

		/**
		 * Handle admin redirects for welcome and opt-in flows.
		 *
		 * @return void
		 */
		public static function loginpress_maybe_redirect_welcome() {
			if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin routing.
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

			if ( self::PAGE_SLUG === $page ) {
				return;
			}

			if ( 'loginpress-optin' === $page && ! self::loginpress_is_welcome_completed() ) {
				wp_safe_redirect( self::loginpress_get_welcome_page_url() );
				exit;
			}

			if ( $page && in_array( $page, self::loginpress_get_welcome_guarded_page_slugs(), true ) ) {
				if ( ! self::loginpress_is_welcome_completed() ) {
					$page_redirect    = 'loginpress' === $page ? 'loginpress' : 'loginpress-dashboard';
					$welcome_redirect = add_query_arg(
						'redirect-page',
						rawurlencode( $page_redirect ),
						self::loginpress_get_welcome_page_url()
					);
					wp_safe_redirect( $welcome_redirect );
					exit;
				}

				if ( ! get_option( '_loginpress_optin' ) ) {
					$page_redirect = 'loginpress' === $page ? 'loginpress' : 'loginpress-dashboard';
					wp_safe_redirect(
						admin_url(
							'admin.php?page=loginpress-optin&redirect-page=' . rawurlencode( $page_redirect )
						)
					);
					exit;
				}
			}

			if (
				self::loginpress_is_opted_in()
				&& 'loginpress-optin' === $page
			) {
				wp_safe_redirect( admin_url( self::SETTINGS_ADMIN_URL ) );
				exit;
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Welcome screen admin URL.
		 *
		 * @return string
		 */
		public static function loginpress_get_welcome_page_url() {
			return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		}

		/**
		 * Nonce-protected URL to skip welcome when JS/AJAX is unavailable.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		public static function loginpress_get_welcome_skip_url() {
			return wp_nonce_url(
				add_query_arg( 'loginpress_skip_welcome', '1', self::loginpress_get_welcome_page_url() ),
				'loginpress_skip_welcome'
			);
		}

		/**
		 * Mark welcome complete and redirect when the skip link is used.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public static function loginpress_maybe_handle_welcome_skip() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified below with check_admin_referer().
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

			if ( self::PAGE_SLUG !== $page || empty( $_GET['loginpress_skip_welcome'] ) ) {
				return;
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			check_admin_referer( 'loginpress_skip_welcome' );

			self::loginpress_mark_welcome_completed();

			wp_safe_redirect( admin_url( self::SETTINGS_ADMIN_URL ) );
			exit;
		}

		/**
		 * YouTube walkthrough video ID for the welcome CTA block.
		 */
		private const WELCOME_VIDEO_ID = 'GMAwsHomJlE';

		/**
		 * Customizer admin entry (redirects to WP Customizer).
		 *
		 * @return string
		 */
		public static function loginpress_get_welcome_customizer_url() {
			return admin_url( 'admin.php?page=loginpress' );
		}

		/**
		 * YouTube watch URL for the welcome walkthrough.
		 *
		 * @return string
		 */
		public static function loginpress_get_welcome_video_watch_url() {
			return 'https://loginpress.pro/doc/loginpress-customizer/?utm_source=loginpress-lite&utm_medium=welcome-screen&utm_campaign=pro-upgrade&utm_content=Guided+Setup';
		}

		/**
		 * YouTube embed URL for the welcome walkthrough.
		 *
		 * @return string
		 */
		public static function loginpress_get_welcome_video_embed_url() {
			return 'https://www.youtube.com/embed/' . self::WELCOME_VIDEO_ID . '?rel=0&autoplay=1';
		}

		/**
		 * YouTube thumbnail URL for the welcome walkthrough.
		 *
		 * @return string
		 */
		public static function loginpress_get_welcome_video_thumbnail_url() {
			return 'https://img.youtube.com/vi/' . self::WELCOME_VIDEO_ID . '/maxresdefault.jpg';
		}

		/**
		 * Load JSON data from the welcome screen data directory.
		 *
		 * @param string $filename JSON file name.
		 * @return array<int, array<string, string>>
		 */
		private static function loginpress_load_welcome_json_data( $filename ) {
			$json_path = LOGINPRESS_DIR_PATH . 'include/data/' . $filename;

			if ( ! is_readable( $json_path ) ) {
				return array();
			}

			$contents = file_get_contents( $json_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( false === $contents ) {
				return array();
			}

			$data = json_decode( $contents, true );
			return is_array( $data ) ? $data : array();
		}

		/**
		 * Load welcome features from JSON.
		 *
		 * @return array<int, array<string, string>>
		 */
		public static function loginpress_get_welcome_features() {
			$features = self::loginpress_load_welcome_json_data( 'welcome-features.json' );

			if ( empty( $features ) ) {
				return array();
			}

			foreach ( $features as $index => $feature ) {
				if ( empty( $feature['icon'] ) ) {
					continue;
				}

				if ( '<' !== $feature['icon'][0] ) {
					$features[ $index ]['iconUrl'] = LOGINPRESS_DIR_URL . ltrim( $feature['icon'], '/' );
				}
			}

			return $features;
		}

		/**
		 * Load welcome testimonials from JSON.
		 *
		 * @return array<int, array<string, string>>
		 */
		public static function loginpress_get_welcome_testimonials() {
			$testimonials = self::loginpress_load_welcome_json_data( 'welcome-testimonials.json' );

			if ( empty( $testimonials ) ) {
				return array();
			}

			// Quotes and titles are verbatim customer reviews, shown as written (not translated).
			foreach ( $testimonials as $index => $testimonial ) {
				if ( ! empty( $testimonial['avatar'] ) ) {
					$testimonials[ $index ]['avatarUrl'] = LOGINPRESS_DIR_URL . ltrim( $testimonial['avatar'], '/' );
				}
			}

			return $testimonials;
		}

		/**
		 * Build config passed to the React bundle.
		 *
		 * @return array<string, mixed>
		 */
		public static function loginpress_get_welcome_react_config() {
			$user       = wp_get_current_user();
			$first_name = empty( $user->user_firstname ) ? $user->display_name : $user->user_firstname;

			return array(
				'firstName'         => $first_name,
				'hideProUpsell'     => self::loginpress_should_hide_welcome_pro_upsell(),
				'showOptinCheckbox' => self::loginpress_should_show_welcome_optin_checkbox(),
				'isReviewMode'      => self::loginpress_is_welcome_completed() || self::loginpress_is_opted_in(),
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'nonce'             => wp_create_nonce( 'loginpress_welcome_screen' ),
				'optinNonce'        => wp_create_nonce( 'loginpress_optin_page_nonce' ),
				'settingsUrl'       => admin_url( self::SETTINGS_ADMIN_URL ),
				'skipUrl'           => self::loginpress_get_welcome_skip_url(),
				'optinUrl'          => admin_url( 'admin.php?page=loginpress-optin&redirect-page=loginpress-dashboard' ),
				'customizerUrl'     => self::loginpress_get_welcome_customizer_url(),
				'upgradeUrl'        => 'https://loginpress.pro/pricing/?utm_source=loginpress-lite&utm_medium=welcome-screen&utm_campaign=pro-upgrade&utm_content=Upgrade+to+Pro+CTA',
				'featureLinkUrl'    => 'https://loginpress.pro/pricing/?utm_source=loginpress-lite&utm_medium=welcome-screen&utm_campaign=pro-upgrade&utm_content=Feature+Cards',
				'videoWatchUrl'     => self::loginpress_get_welcome_video_watch_url(),
				'videoEmbedUrl'     => self::loginpress_get_welcome_video_embed_url(),
				'videoThumbnailUrl' => self::loginpress_get_welcome_video_thumbnail_url(),
				'features'          => self::loginpress_get_welcome_features(),
				'testimonials'      => self::loginpress_get_welcome_testimonials(),
				'checklist'         => self::loginpress_get_welcome_checklist_items(),
			);
		}

		/**
		 * CTA checklist items.
		 *
		 * @return string[]
		 */
		private static function loginpress_get_welcome_checklist_items() {
			return array(
				__( '12 pre-designed templates', 'loginpress' ),
				__( 'Live preview while you edit', 'loginpress' ),
				__( 'Works with any theme', 'loginpress' ),
			);
		}

		/**
		 * Enqueue welcome React bundle.
		 *
		 * @param string $hook Current admin hook.
		 * @return void
		 */
		public function loginpress_enqueue_welcome_assets( $hook ) {
			if ( 'admin_page_' . self::PAGE_SLUG !== $hook ) {
				return;
			}

			$asset_file = LOGINPRESS_DIR_PATH . 'build/welcome.asset.php';
			$asset      = file_exists( $asset_file )
				? require $asset_file
				: array(
					'dependencies' => array( 'wp-element', 'wp-i18n', 'wp-api-fetch' ),
					'version'      => LOGINPRESS_VERSION,
				);

			wp_enqueue_script(
				'loginpress-welcome',
				LOGINPRESS_DIR_URL . 'build/welcome.js',
				$asset['dependencies'],
				$asset['version'],
				true
			);

			wp_enqueue_style(
				'loginpress-welcome',
				LOGINPRESS_DIR_URL . 'build/welcome.css',
				array(),
				$asset['version']
			);
			wp_style_add_data( 'loginpress-welcome', 'rtl', 'replace' );

			wp_set_script_translations( 'loginpress-welcome', 'loginpress', LOGINPRESS_DIR_PATH . 'languages' );

			wp_localize_script(
				'loginpress-welcome',
				'loginpressWelcomeData',
				self::loginpress_get_welcome_react_config()
			);

			loginpress_enqueue_style_asset( 'loginpress_style', 'css/style.css' );
		}

		/**
		 * AJAX: mark welcome complete and return redirect target.
		 *
		 * @return void
		 */
		public function loginpress_ajax_welcome_complete() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error(
					array( 'message' => __( 'Permission denied.', 'loginpress' ) ),
					403
				);
			}

			check_ajax_referer( 'loginpress_welcome_screen', 'nonce' );

			$show_checkbox = self::loginpress_should_show_welcome_optin_checkbox();

			self::loginpress_mark_welcome_completed();

			// Send to the opt-in form only once: users who already skipped it go straight to Settings.
			if ( $show_checkbox && empty( $_POST['opt_in'] ) && '' === self::loginpress_get_optin_decision() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				wp_send_json_success(
					array(
						'redirect' => admin_url( 'admin.php?page=loginpress-optin&redirect-page=loginpress-dashboard' ),
					)
				);
			}

			wp_send_json_success(
				array(
					'redirect' => admin_url( self::SETTINGS_ADMIN_URL ),
				)
			);
		}
	}
}
