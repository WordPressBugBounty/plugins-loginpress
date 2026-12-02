<?php
/**
 * LoginPress Settings API Forms Trait
 *
 * Form display and navigation methods for LoginPress_Settings_API.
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

if ( ! trait_exists( 'LoginPress_Settings_API_Forms_Trait' ) ) {
	/**
	 * LoginPress Settings API Forms Trait
	 *
	 * Handles settings forms, navigation, and related UI.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     7.0.0
	 */
	trait LoginPress_Settings_API_Forms_Trait {
		/**
		 * Get field description for display.
		 *
		 * @version 7.0.0
		 * @param array<string, mixed> $args settings field args.
		 * @return string The field description.
		 */
		public function get_field_description( $args ) {
			if ( ! empty( $args['desc'] ) ) {
				$desc = sprintf( '<p class="description">%s</p>', $args['desc'] );
			} else {
				$desc = '';
			}

			return $desc;
		}

		/**
		 * Show navigation tabs.
		 *
		 * @since 1.0.9
		 * @version 7.0.0
		 * @return void
		 */
		public function show_navigation() {

			$html = '<div class="loginpress-tabs-main"><span class="tabs-toggle">Menu</span><ul class="nav-tab-wrapper loginpress-tabs-wrapper">';

			foreach ( $this->settings_sections as $tab ) {
				if ( 'loginpress_premium' !== $tab['id'] ) {
					$sub_title = isset( $tab['sub-title'] ) ? $tab['sub-title'] : '';
					$html     .= sprintf( '<li class="settings-tabs-list"><a href="#%1$s" class="nav-tab" id="%1$s-tab">%2$s<span>%3$s</span></a></li>', $tab['id'], esc_html( $tab['title'] ), esc_html( $sub_title ) );
				}
				if ( 'loginpress_premium' === $tab['id'] ) {
					$html .= sprintf( '<a href="%1$s" class="loginpress-premium" target="_blank"><span class="dashicons dashicons-star-filled"></span>%2$s</a>', esc_url( 'https://loginpress.pro/pricing/?utm_source=loginpress-lite&utm_medium=settings-tab&utm_campaign=pro-upgrade&utm_content=Upgrade+to+Pro+for+More+Features+CTA' ), esc_html( $tab['title'] ) );
				}
			}

			$html .= '</ul></div>';

			echo wp_kses( $html, $this->loginpress_allowed_html_settings() );
		}

		/**
		 * Add "NEW" tag to any tab.
		 *
		 * @since 4.0.0
		 * @version 7.0.0
		 * @param int $time Time in seconds.
		 * @return string The html output.
		 */
		public function loginpress_new_tag( $time = null ) {
			// Check if $time is set and is a valid timestamp.
			if ( is_null( $time ) || ! is_numeric( $time ) ) {
				return '';
			}
			// Compare the provided time with the current time.
			if ( time() <= $time ) {
				return '<strong class="loginpress-new-tag">New</strong>';
			}

			return '';
		}


		/**
		 * Show forms.
		 *
		 * @since 1.0.9
		 * @version 7.0.0
		 * @return void
		 */
		public function show_forms() {
			?>

			<div class="metabox-holder loginpress-settings">
				<?php foreach ( $this->settings_sections as $form ) : ?>
					<div id="<?php echo esc_attr( $form['id'] ); ?>" class="group" style="display: none;">
						<form method="post" action="options.php">
							<?php
							$remove_submit = array( 'loginpress_autologin', 'loginpress_login_redirects', 'loginpress_register_fields' );
							do_action( 'wsa_form_top_' . $form['id'], $form );
							settings_fields( $form['id'] );
							$this->do_settings_sections( $form['id'] );
							do_action( 'wsa_form_bottom_' . $form['id'], $form );
							if ( isset( $this->settings_fields[ $form['id'] ] ) ) :
								if ( ! in_array( $form['id'], $remove_submit, true ) ) : // Remove submit button from Autologin & Redirects tab.
									?>
								<div>
									<?php submit_button(); ?>
								</div>
								<?php endif; ?>
							<?php endif; ?>
						</form>
						<?php
						/**
						 * Add Autologin Addon Action Hook.
						 *
						 * @since 1.0.9
						 * @version 1.0.23
						 * @return string
						 */
						if ( 'loginpress_autologin' === $form['id'] ) :
							do_action( 'loginpress_autologin_script' );
						endif;
						/**
						 * Add Login Redirects Addon Action Hook.
						 *
						 * @since 1.0.23
						 * @return string
						 */
						if ( 'loginpress_login_redirects' === $form['id'] ) :
							do_action( 'loginpress_login_redirect_script' );
						endif;
						/**
						 * Add Limit Login Attempts Addon Action Hook.
						 *
						 * @since 1.0.23
						 * @return string
						 */
						if ( 'loginpress_limit_login_attempts' === $form['id'] ) :
							do_action( 'loginpress_limit_login_attempts_log_script' );
							do_action( 'loginpress_limit_login_attempts_whitelist_script' );
							do_action( 'loginpress_limit_login_attempts_blacklist_script' );
						endif;
						/**
						 * Add Register Custom Fields Addon Action Hook.
						 *
						 * @since 1.1.3
						 * @return string
						 */
						if ( 'loginpress_register_fields' === $form['id'] ) :
							do_action( 'loginpress_register_fields_script' );
						endif;
						/**
						 * Add Social Login Addon Action Hook.
						 *
						 * @since 1.1.6
						 * @return string
						 */
						if ( 'loginpress_social_logins' === $form['id'] ) :
							do_action( 'loginpress_social_login_help_tab_script' );
						endif;
						?>
					</div>
				<?php endforeach; ?>

			</div>

			<?php
			$this->script();
		}

		/**
		 * Tabulable JavaScript codes & Initiate Color Picker.
		 *
		 * This code uses local-storage for displaying active tabs.
		 */
		/**
		 * Enqueue scripts.
		 *
		 * @since 1.0.9
		 * @version 7.0.0
		 * @return void
		 */
		public function script() {
			?>

			<script>
				jQuery(document).ready(function($) {

					let searchParams = new URLSearchParams(window.location.search);
					if(searchParams.has('tab')){
						localStorage.setItem("activetab", '#loginpress_' + searchParams.get('tab'));
					}
					// Switches option sections.
					$('.group').hide();
					var activetab = '';
					if (typeof(localStorage) != 'undefined' ) {
						activetab = localStorage.getItem("activetab");
					}
					if ( activetab != '' && $(activetab).length ) {
						$(activetab).fadeIn();
					} else {
						$('.group:first').fadeIn();
					}
					$('.group .collapsed').each(function(){
					$(this).find('input:checked').parent().parent().parent().nextAll().each(
						function(){
							if ($(this).hasClass('last')) {
								$(this).removeClass('hidden');
								return false;
							}
							$(this).filter('.hidden').removeClass('hidden');
						});
					});

					if ( activetab != '' && $( activetab + '-tab' ).length ) {
						$( activetab + '-tab' ).addClass('nav-tab-active');
					} else {
						$('.nav-tab-wrapper a:first').addClass('nav-tab-active');
					}
					$('.nav-tab-wrapper a:not(".loginpress-premium")').click(function(evt) {
						$('.nav-tab-wrapper a').removeClass('nav-tab-active');
						$(this).addClass('nav-tab-active').blur();
						var clicked_group = $(this).attr('href');
						if (typeof(localStorage) != 'undefined' ) {
							localStorage.setItem("activetab", $(this).attr('href'));
						}
						$('.group').hide();
						$(clicked_group).fadeIn();
						evt.preventDefault();
					});

					$('.wpsa-browse').on('click', function (event) {
						event.preventDefault();

						var self = $(this);

						// Create the media frame.
						var file_frame = wp.media.frames.file_frame = wp.media({
							title: self.data('uploader_title'),
							button: {
								text: self.data('uploader_button_text'),
							},
							multiple: false
						});

						file_frame.on('select', function () {
							attachment = file_frame.state().get('selection').first().toJSON();
							self.prev('.wpsa-url').val(attachment.url).change();
						});

						// Finally, open the modal.
						file_frame.open();
					});
				});
			</script>
			<?php
			$this->loginpress_style_fix();
		}

		/**
		 * Fix styles.
		 *
		 * @since 1.0.9
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_style_fix() {

			global $wp_version;

			if ( version_compare( $wp_version, '3.8', '<=' ) ) :
				?>
				<style type="text/css">
					/** WordPress 3.8 Fix **/
					.form-table th { padding: 20px 10px; }
					#wpbody-content .metabox-holder { padding-top: 5px; }
				</style>
				<?php
			endif;
		}

		/**
		 * Backward-compat alias for loginpress_style_fix().
		 *
		 * @deprecated 7.0.0 Use loginpress_style_fix().
		 * @return void
		 */
		public function _style_fix() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
			$this->loginpress_style_fix();
		}



		/**
		 * Echo section description HTML registered during admin_init().
		 *
		 * WordPress expects a callable; the previous approach passed the HTML string as the
		 * callback, which do_settings_sections() skipped because is_callable() was false.
		 *
		 * @since 6.2.0
		 * @version 7.0.0
		 * @param array<string, mixed> $section Section data from WordPress.
		 * @return void
		 */
		public function render_section_description_markup( $section ) {
			$id = isset( $section['id'] ) ? $section['id'] : '';
			if ( $id && isset( $this->section_description_markup[ $id ] ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup sanitized with wp_kses() when stored.
				echo $this->section_description_markup[ $id ];
			}
		}

		/**
		 * Prints out all settings sections added to a particular settings page.
		 *
		 * @since 1.1.0
		 * @version 7.0.0
		 * @param string $page The slug name of the page who's settings sections you want to output.
		 * @return void
		 */
		public function do_settings_sections( $page ) {
			global $wp_settings_sections, $wp_settings_fields;

			if ( ! isset( $wp_settings_sections ) || ! isset( $wp_settings_sections[ $page ] ) ) {
				return;
			}

			foreach ( (array) $wp_settings_sections[ $page ] as $section ) {
				echo '<h3>' . esc_html( $section['title'] ) . "</h3>\n";
				if ( ! empty( $section['callback'] ) && is_callable( $section['callback'] ) ) {
					call_user_func( $section['callback'], $section );
				}
				if ( ! isset( $wp_settings_fields ) || ! isset( $wp_settings_fields[ $page ] ) || ! isset( $wp_settings_fields[ $page ][ $section['id'] ] ) ) {
					continue;
				}
				echo '<table class="form-table">';
				do_settings_fields( $page, $section['id'] );
				echo '</table>';
			}
		}
	}
}
