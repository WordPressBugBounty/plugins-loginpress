(function ($) {
	'use strict';

	/**
	 * True when the event target lives inside the React add-ons root (skip legacy jQuery handlers).
	 *
	 * @param {Event} e Click event.
	 * @return {boolean}
	 */
	function loginpress_addons_event_from_react_root( e ) {
		return !!( e?.target?.closest?.( '#loginpress-addons-root' ) );
	}

	/**
	 * Hide a jQuery element after a delay.
	 *
	 * @param {jQuery} $el Element to hide.
	 * @param {number} delay Delay in ms.
	 * @return {void}
	 */
	function loginpress_hide_after( $el, delay ) {
		setTimeout(
			function () {
				$el.hide();
			},
			delay
		);
	}

	/**
	 * Show a temporary wrong-state message on an add-on card.
	 *
	 * @param {jQuery} addonWrapper Add-on card wrapper.
	 * @return {void}
	 */
	function loginpress_show_addon_error( addonWrapper ) {
		addonWrapper.find( '.loginpress-uninstalling' ).hide();
		addonWrapper.find( '.loginpress-uninstall' ).hide();
		addonWrapper.find( '.loginpress-addon-enable' ).hide();
		addonWrapper.find( '.loginpress-wrong' ).show();
		loginpress_hide_after( addonWrapper.find( '.loginpress-wrong' ), 2000 );
	}

	/**
	 * Download a text blob via msSaveBlob or an anchor click.
	 *
	 * @param {string} content File contents.
	 * @param {string} filename Download filename.
	 * @param {string} mime Mime type / data URI prefix.
	 * @return {void}
	 */
	function loginpress_download_text_file( content, filename, mime ) {
		if ( globalThis.navigator.msSaveOrOpenBlob ) {
			globalThis.navigator.msSaveBlob( new Blob( [ content ] ), filename );
			return;
		}
		$(
			'<a />',
			{
				download: filename,
				href: mime + encodeURIComponent( content ),
			}
		).appendTo( 'body' )
		.click(
			function () {
				$( this ).remove();
			}
		)[0].click();
	}

	/**
	 * Append an import error notice to the import status text.
	 *
	 * @param {number} index Index from jQuery.html callback.
	 * @param {string} currentContent Current HTML.
	 * @return {string}
	 */
	function loginpress_append_import_image_error( index, currentContent ) {
		return currentContent + ' <span style="color: red;">Images could not be imported.</span>';
	}

	/**
	 * Fade out a status text element after a delay.
	 *
	 * @param {string} selector jQuery selector.
	 * @param {number} delay Delay in ms.
	 * @param {Function} [after] Optional callback after fade starts.
	 * @return {void}
	 */
	function loginpress_fade_out_after( selector, delay, after ) {
		setTimeout(
			function () {
				$( selector ).fadeOut();
				if ( typeof after === 'function' ) {
					after();
				}
			},
			delay
		);
	}

$(globalThis).on('load resize', function() {
		$('.toplevel_page_loginpress-dashboard #wpcontent, .loginpress_page_loginpress-settings #wpcontent').css('--container-offset', 0+'px');
		$('.toplevel_page_loginpress-dashboard #wpcontent, .loginpress_page_loginpress-settings #wpcontent').css('--container-height', 0+'px');
		setTimeout(function() {
			if($('.toplevel_page_loginpress-dashboard #wpcontent .loginpress-main-wrapper, .loginpress_page_loginpress-settings #wpcontent .loginpress-main-wrapper').length > 0) {
				$('.toplevel_page_loginpress-dashboard #wpcontent, .loginpress_page_loginpress-settings #wpcontent').css('--container-offset', $('.toplevel_page_loginpress-dashboard #wpcontent .loginpress-main-wrapper, .loginpress_page_loginpress-settings #wpcontent .loginpress-main-wrapper').offset().top+'px');
			}
			$('.toplevel_page_loginpress-dashboard #wpcontent, .loginpress_page_loginpress-settings #wpcontent').css('--container-height', $('.toplevel_page_loginpress-dashboard #wpcontent, .loginpress_page_loginpress-settings #wpcontent').height()+'px');
		}, 50);
	});
	$(
		function () {

			/**
			 * Install LoginPress Add-Ons on one click.
		 *
			 * @since 1.2.2
			 */
			$( document ).on(
				'click',
				'.loginpress-install-pro-addon',
				function (e) {

					if ( loginpress_addons_event_from_react_root( e ) ) {
						return;
					}

					e.preventDefault();
					e.stopPropagation();
					let addonBtn     = $( this );
					let addonWrapper = $( this ).closest( '.loginpress-extension' );
					let nonce        = addonWrapper.find( 'input[name="loginpress_pro_addon_nonce"]' ).val();
					let pluginSlug   = addonWrapper.find( 'input[name="loginpress_pro_addon_slug"]' ).val();
					let pluginID     = addonWrapper.find( 'input[name="loginpress_pro_addon_id"]' ).val();

					$.ajax(
						{
							type: 'GET',
							url : 'update.php',
							data: {
								action  : 'install-plugin',
								plugin  : pluginSlug,
								lgp     : 1,
								id      : pluginID,
								_wpnonce: nonce
							},
							beforeSend: function () {
								addonWrapper.find( '.loginpress-addon-enable' ).show();
							},
						success: function () {
							activateAddon( pluginSlug, nonce, addonWrapper, addonBtn );
						},
						error  : function () {
								loginpress_show_addon_error( addonWrapper );
							}
						}
					);

				}
			);

			/**
			 * Deactivate LoginPress Add-Ons on one click.
		 *
			 * @since 1.2.2
			 */
			$( document ).on(
				'click',
				'.loginpress-uninstall-pro-addon',
				function (e) {

					if ( loginpress_addons_event_from_react_root( e ) ) {
						return;
					}

					e.preventDefault();
					e.stopPropagation();
					let addonBtn     = $( this );
					let addonWrapper = $( this ).closest( '.loginpress-extension' );
					let nonce        = addonWrapper.find( 'input[name="loginpress_pro_addon_nonce"]' ).val();
					let pluginSlug   = addonWrapper.find( 'input[name="loginpress_pro_addon_slug"]' ).val();

					$.ajax(
						{
							type: 'POST',
							url : ajaxurl,
							data: {
								action  : 'loginpress_deactivate_addon',
								slug    : pluginSlug,
								_wpnonce: nonce
							},
							beforeSend: function () {
								addonWrapper.find( '.loginpress-uninstalling' ).show();
							},
							success: function (res) {
								let newNonce = res;

								addonWrapper.find( 'input[name="loginpress_pro_addon_nonce"]' ).val( newNonce );
								addonWrapper.find( '.loginpress-uninstalling' ).hide();
								addonWrapper.find( '.loginpress-uninstall' ).show();
								addonBtn.addClass( 'button button-primary' ).removeClass( 'loginpress-install-pro-addon' ).html( 'Activate' );
					addonBtn.removeClass( 'loginpress-uninstall-pro-addon' ).addClass( 'loginpress-active-pro-addon' );
								loginpress_hide_after( addonWrapper.find( '.loginpress-uninstall' ), 3000 );
						},
						error: function () {
								loginpress_show_addon_error( addonWrapper );
							}
						}
					);

				}
			);

			/**
			 * Activate LoginPress Add-Ons on one click.
		 *
			 * @since 1.2.2
			 */
			$( document ).on(
				'click',
				'.loginpress-active-pro-addon',
				function (e) {

					if ( loginpress_addons_event_from_react_root( e ) ) {
						return;
					}

					e.preventDefault();
					e.stopPropagation();
					let addonBtn     = $( this );
					let addonWrapper = $( this ).closest( '.loginpress-extension' );
					let nonce        = addonWrapper.find( 'input[name="loginpress_pro_addon_nonce"]' ).val();
					let pluginSlug   = addonWrapper.find( 'input[name="loginpress_pro_addon_slug"]' ).val();

					activateAddon( pluginSlug, nonce, addonWrapper, addonBtn );

				}
			);

			/**
			 * Activate LoginPress Add-Ons.
			 *
			 * @param  string pluginSlug
			 * @param  string nonce
			 * @param  string addonWrapper
			 * @param  string addonBtn
			 * @since 1.2.2
			 */
			function activateAddon( pluginSlug, nonce, addonWrapper, addonBtn ) {

				$.ajax(
					{
						url : ajaxurl,
						type: 'POST',
						data: {
							slug  : pluginSlug,
							action: 'loginpress_activate_addon',
							_wpnonce: nonce
						},
						beforeSend: function () {
							addonWrapper.find( '.loginpress-addon-enable' ).show();
						},
						success: function (res) {
							let newNonce = res;

							addonWrapper.find( '.loginpress-addon-enable' ).hide();
							addonWrapper.find( '.loginpress-install' ).show();
							addonBtn.addClass( 'button button-secondary' ).removeClass( 'loginpress-install-pro-addon loginpress-active-pro-addon' ).html( 'Deactivate' );
					addonBtn.removeClass( 'loginpress-active-pro-addon' ).addClass( 'loginpress-uninstall-pro-addon' );
							addonWrapper.find( 'input[name="loginpress_pro_addon_nonce"]' ).val( newNonce );

							loginpress_hide_after( addonWrapper.find( '.loginpress-install' ), 3000 );
					},
					error  : function () {
							loginpress_show_addon_error( addonWrapper );
						}
					}
				);

			}

			// Code to fire when the DOM is ready. 3.0.0
			$( '.wpbrigade-video-link' ).on(
				'click',
				function (e) {
					e.preventDefault();
					let target = $( this ).data( 'video-id' );
					$( '#' + target ).fadeIn();
				}
			);
		$( '.wpbrigade-close-popup' ).on(
			'click',
			function () {
				$( this ).parent().parent().fadeOut();
				$( '.wpbrigade-video-wrapper iframe' ).attr( 'src', 'https://www.youtube.com/embed/GMAwsHomJlE' );
			}
		);

			// Code for Video Popup
			let videoBtn = document.querySelectorAll( '.video a' );
			for ( let btn of videoBtn ) {
				btn.addEventListener(
					'click',
					function (e) {
						e.preventDefault();
						let getLink = this.getAttribute( 'href' );
						document.querySelector( '#loginpress-video' ).setAttribute( 'src', getLink.replace( 'watch?v=', 'embed/' ) + '?autoplay=1' );
						document.querySelector( 'html' ).classList.add( 'loginpress-video-play' );
					}
				);
			}

			function closePop() {
					document.querySelector( '#loginpress-video' ).setAttribute( 'src', '' );
					document.querySelector( 'html' ).classList.remove( 'loginpress-video-play' );
			}
			if (document.querySelector( '.loginpress-cross' )) {
				document.querySelector( '.loginpress-cross' ).addEventListener(
					'click',
					function () {
						closePop();
					}
				);
				document.querySelector( '.loginpress-video-overlay' ).addEventListener(
					'click',
					function () {
						closePop();
					}
				);
			}

			// Remove Disabled attribute from Import Button.
			$( '#loginPressImport' ).on(
				'change',
				function (event) {

					event.preventDefault();
					let loginpressFileImp = $( '#loginPressImport' ).val();
					$( this ).prev( 'span' ).html( loginpressFileImp.split( '\\' ).pop() );
					let loginpressFileExt = loginpressFileImp.substr(
						loginpressFileImp.lastIndexOf( '.' ) + 1
					);

					$( '.loginpress-import' ).attr( "disabled", "disabled" );

					if ( 'json' === loginpressFileExt && loginpressFileImp.split( /[\\/]/g ).pop().substring( 0, 10 ) === 'loginpress' ) {
						$( ".import_setting .wrong-import" ).html( "" );
						$( '.loginpress-import' ).removeAttr( "disabled" );
					} else {
						$( ".import_setting .wrong-import" ).html( "Choose LoginPress settings file only." );
					}
				}
			);

			$( String.raw`#wpb-loginpress_setting\[enable_privacy_policy\]` ).on(
				'click',
				function () {

					let privacy_editor = $( String.raw`#wpb-loginpress_setting\[enable_privacy_policy\]` );
					if (privacy_editor.is( ":checked" )) {
							$( 'tr.privacy_policy' ).show();
					} else {
						$( 'tr.privacy_policy' ).hide();
					}
				}
			); // on click promo checkbox.

			/**
			 * On load of LoginPress settings or Click on Force Rest Password show or hide section
			 *
			 * @since 3.0.0
			 */
			function loginPressForceChangePasswordSettings() {

				if ( $( String.raw`#wpb-loginpress_setting\[enable_password_reset\]` ).is( ":checked" ) ) {
					$( 'tr.roles_for_password_reset' ).show();
					$( 'tr.loginpress_password_reset_time_limit' ).show();

				} else {
					$( 'tr.roles_for_password_reset' ).hide();
					$( 'tr.loginpress_password_reset_time_limit' ).hide();
				}
			}
			$( String.raw`#wpb-loginpress_setting\[enable_password_reset\]` ).on(
				'click',
				function () {
					loginPressForceChangePasswordSettings();
				}
			);

		/**
		 * Show and hide password strength sub-fields.
		 *
		 * @since 4.0.0
		 */
		function LoginpressPasswordStrengthSettings() {
			if ( $( String.raw`#wpb-loginpress_setting\[enable_pass_strength\]` ).is( ":checked" ) ) {
				$( 'tr.minimum_pass_char' ).show();
				$( 'tr.pass_strength' ).show();
				$( 'tr.password_strength_meter' ).show();
				$( 'tr.enable_pass_strength_forms' ).show();
			} else {
				$( 'tr.minimum_pass_char' ).hide();
				$( 'tr.pass_strength' ).hide();
				$( 'tr.password_strength_meter' ).hide();
				$( 'tr.enable_pass_strength_forms' ).hide();
			}
		}

		/**
		 * Show and hide password strength settings and sub-fields.
		 *
		 * @since 4.0.0
		 * @version 7.0.0
		 */
		function LoginpressEnablePasswordStregth() {
			$( 'tr.enable_pass_strength' ).show();

			$( String.raw`#wpb-loginpress_setting\[enable_pass_strength\]` ).off( 'click.loginpressPassStrength' ).on(
				'click.loginpressPassStrength',
				function () {
					LoginpressPasswordStrengthSettings();
				}
			);
			LoginpressPasswordStrengthSettings();
		}

			$( globalThis ).on(
				'load',
				function () {

					$( '#loginpress_login_redirect_roles th.loginpress_user_id' ).text( loginpress_script.localize_translations[0] );

					$( '<tr class="recaptcha-promo-img"><th class="recaptcha-promo" colspan="2"><img src="' + loginpress_script.plugin_url + '/loginpress/img/promo/recaptcha_promo.png"><a class="recaptcha-promo-link" href="https://loginpress.pro/pricing/?utm_source=loginpress-lite&amp;utm_medium=recaptcha-settings&amp;utm_campaign=pro-upgrade" target="_blank"><span>Unlock Premium Feature</span></a></th></tr>' ).insertAfter( $( ".enable_recaptcha_promo" ).closest( 'tr' ) );

					let promotion = $( String.raw`#wpb-loginpress_setting\[enable_recaptcha_promo\]` );
					if (promotion.is( ":checked" )) {
							$( 'tr.recaptcha-promo-img' ).show();
					}

					let privacy_editor = $( String.raw`#wpb-loginpress_setting\[enable_privacy_policy\]` );
					if (privacy_editor.is( ":checked" )) {
						$( 'tr.privacy_policy' ).show();
					}

					loginPressForceChangePasswordSettings();
					LoginpressEnablePasswordStregth();

				}
			); // Window on load.

			$( '.loginpress-log-copy' ).on(
				'click',
				function ( event ) {
					event.preventDefault();

					let $textarea = $( '#loginpress-sysinfo-log' );
					if ( ! $textarea.length ) {
						return;
					}

					let logText = $textarea.val();

					let showCopied = function () {
						$( '.log-copy-text' ).show().delay( 3000 ).fadeOut();
					};

					let fallbackCopy = function () {
						$textarea.trigger( 'focus' ).trigger( 'select' );
						try {
							// Deprecated API kept as fallback when Clipboard API is unavailable (e.g. HTTP).
							document.execCommand( 'copy' ); // NOSONAR
							showCopied();
						} catch ( err ) {
							// Clipboard fallback unavailable in this environment.
						}
					};

					if ( navigator.clipboard?.writeText ) {
						navigator.clipboard.writeText( logText ).then( showCopied ).catch( fallbackCopy );
						return;
					}

					fallbackCopy();
				}
			);

			$( '.loginpress-log-file' ).on(
				'click',
				function (event) {

					event.preventDefault();

					$.ajax(
						{

							url: ajaxurl,
							type: 'POST',
							data: {
								action: 'loginpress_help',
								security: loginpress_script.help_nonce,
							},
							beforeSend: function () {
								$( ".log-file-sniper" ).show();
							},
							success: function (response) {

								$( ".log-file-sniper" ).hide();
								$( ".log-file-text" ).show();

								// Generate timestamp for filename
								let now = new Date();
								let year = now.getFullYear();
								let month = String(now.getMonth() + 1).padStart(2, '0');
								let day = String(now.getDate()).padStart(2, '0');
								let hours = String(now.getHours()).padStart(2, '0');
								let minutes = String(now.getMinutes()).padStart(2, '0');
								let seconds = String(now.getSeconds()).padStart(2, '0');
								let timestamp = year + '-' + month + '-' + day + '_' + hours + '-' + minutes + '-' + seconds;
								let filename = 'loginpress-log-' + timestamp + '.txt';

								loginpress_download_text_file(
									response,
									filename,
									'data:text/plain;charset=utf-8,'
								);
								loginpress_fade_out_after( '.log-file-text', 3000 );
							}
						}
					);

				}
			);

			$( '.loginpress-export' ).on(
				'click',
				function (event) {

					event.preventDefault();

					let dateObj      = new Date();
					let month        = dateObj.getUTCMonth() + 1; // months from 1-12
					let day          = dateObj.getUTCDate();
					let year         = dateObj.getUTCFullYear();
					let newdate      = year + "-" + month + "-" + day;
					let export_nonce = $( '.loginpress_export_nonce' ).val();

					$.ajax(
						{

							url: ajaxurl,
							type: 'POST',
							data: {
								action: 'loginpress_export',
								security: export_nonce,
							},
							beforeSend: function () {
								$( ".export_setting .export-sniper" ).show();
							},
							success: function (response) {

								$( ".export_setting .export-sniper" ).hide();
								$( ".export_setting .export-text" ).show();

								loginpress_download_text_file(
									response,
									'loginpress-export-' + newdate + '.json',
									'data:application/json;charset=utf-8,'
								);
								loginpress_fade_out_after( '.export_setting .export-text', 3000 );
							}
						}
					);
				}
			);

			$( '.loginpress-import' ).on(
				'click',
				function (event) {

					event.preventDefault();

					let file         = $( '#loginPressImport' );
					let import_nonce = $( '.loginpress_import_nonce' ).val();
					let fileObj      = new FormData();
					let content      = file[0].files[0];

					fileObj.append( 'file', content );
					fileObj.append( 'name', content['name'] );
					fileObj.append( 'action', 'loginpress_import' );
					fileObj.append( 'security', import_nonce );

					$.ajax(
						{

							processData: false,
							contentType: false,
							url: ajaxurl,
							type: 'POST',
							data: fileObj, // file and action append into variable fileObj.
							beforeSend: function () {
								$( ".import_setting .import-sniper" ).show();
								$( ".import_setting .wrong-import" ).html( "" );
								$( '.loginpress-import' ).attr( "disabled", "disabled" );
							},
							success: function (response) {
								$( ".import_setting .import-sniper" ).hide();
								if ('error' === response) {
									$( ".import_setting .wrong-import" ).html(
										"JSON File is not Valid."
									);
								} else {
									if (response === '') {
										$( ".import_setting .import-text" ).show();
									} else if (response.data.status === 'error') {
										$( ".import_setting .import-text" )
										.html( loginpress_append_import_image_error )
										.show();
									}

									loginpress_fade_out_after( '.import_setting .import-text', 3000, function () {
										file.val( '' );
									} );
								}

							}
						}
					); // !ajax.
				}
			);
		}
	);
	$( document ).ready(
		function () {

			// run the select code for all selects
			if ($( '[name="loginpress_captcha_settings[captchas_type]"]' ).length > 0) {
					const urlParams   = new URLSearchParams( globalThis.location.search );
					const captchaType = urlParams.get( 'captcha_type' );
				if (captchaType) {
					$( '[name="loginpress_captcha_settings[captchas_type]"]' ).val( captchaType );
				}
			}
			// Only transform selects on LoginPress Settings (admin-custom.js also loads on Help/Users).
			if ( document.body.classList.contains( 'loginpress_page_loginpress-settings' ) ) {
				generate_select( 'select:not(.gfield_select)' );
			}
			$( ".tabs-toggle" ).on(
				"click",
				function () {
					$( this ).toggleClass( "active" ).next( ".loginpress-tabs-wrapper" ).slideToggle();
				}
			)
			$( ".settings-tabs-list" ).on(
				"click",
				function () {
					if (globalThis.matchMedia( '(max-width: 767px)' ).matches === true) {
							$( this ).closest( ".loginpress-tabs-wrapper" ).slideUp();
							$( ".tabs-toggle" ).removeClass( "active" );
					}
				}
			);
			$( document ).on(
				'click',
				'.loginpress-notification-close', function () {

					$( this ).closest( '.loginpress-notification-bar' ).hide();
					// Send AJAX request to mark it as dismissed
					$.post(
						ajaxurl,
						{
							action: 'dismiss_notification',
							security: loginpress_script.help_nonce
						}
					);

				}
			);
			$( '.loginpress-notification-bar' ).addClass( 'loginpress-notification-loaded' );
		}
	)
	$( globalThis ).on(
		'load scroll',
		function () {
			if ($( globalThis ).scrollTop() > 10) {
				$( '.loginpress-notification-bar' ).addClass( 'loginpress-notification-scrolled' );
			} else {
				$( '.loginpress-notification-bar' ).removeClass( 'loginpress-notification-scrolled' );
			}
		}
	);

	/**
	 * Position a styled select list above or below the trigger based on viewport space.
	 *
	 * @param {jQuery} $styledSelect Styled select trigger.
	 * @param {jQuery} $list Options list.
	 * @return {void}
	 */
	function loginpress_position_select_list( $styledSelect, $list ) {
		const maxHeight = 300;
		const wasVisible = $list.is( ':visible' );

		$list.removeClass( 'is-dropup' );

		if ( ! wasVisible ) {
			$list.css( { display: 'block', visibility: 'hidden' } );
		}

		const listHeight = Math.min( $list[0].scrollHeight, maxHeight );
		const triggerRect = $styledSelect[0].getBoundingClientRect();
		const spaceBelow = window.innerHeight - triggerRect.bottom - 8;
		const spaceAbove = triggerRect.top - 8;

		if ( spaceBelow < listHeight && spaceAbove > spaceBelow ) {
			$list.addClass( 'is-dropup' );
		}

		if ( ! wasVisible ) {
			$list.css( { display: 'none', visibility: '' } );
		}
	}

	/**
	 * Close any open styled select menus.
	 *
	 * @return {void}
	 */
	function loginpress_close_styled_selects() {
		$( 'div.styledSelect.active' ).each(
			function () {
				$( this ).removeClass( 'active' ).next( 'ul.options' ).slideUp();
			}
		);
	}

	/**
	 * Wire click handlers for one styled select instance.
	 *
	 * @param {jQuery} $this Original select.
	 * @param {jQuery} $styledSelect Styled select trigger.
	 * @param {jQuery} $list Options list.
	 * @param {jQuery} $listItems Option items.
	 * @return {void}
	 */
	function loginpress_bind_styled_select( $this, $styledSelect, $list, $listItems ) {
		$styledSelect.click(
			function (e) {
				e.stopPropagation();
				if ( $( this ).hasClass( 'active' ) ) {
					loginpress_close_styled_selects();
				} else {
					loginpress_close_styled_selects();
					$( this ).toggleClass( 'active' );
					loginpress_position_select_list( $( this ), $( this ).next( 'ul.options' ) );
					$( this ).next( 'ul.options' ).stop( true ).slideToggle();
				}
			}
		);

		$listItems.click(
			function (e) {
				e.stopPropagation();
				$styledSelect.empty().append( $( '<span class="text-ellipses valueAdded"></span>' ).text( $( this ).text() ) ).removeClass( 'active' );
				let value = $( this ).attr( 'rel' ).toString();
				$( $this ).val( value );
				$( $this ).trigger( 'change' );
				$( 'ul.options' ).slideUp();
				$( this ).addClass( 'active' ).siblings().removeClass( 'active' );
			}
		);

		$( document ).click(
			function () {
				$styledSelect.removeClass( 'active' );
				$list.slideUp();
			}
		);
	}

	function generate_select(selector) {
		$( selector ).each(
			function () {

				// Cache the number of options
				let $this       = $( this ),
				activeValue     = $this.val(),
				classselect     = $this.attr( "class" ),
				numberOfOptions = $( this ).children( "option" ).length;

				// Hides the select element
				$this.addClass( "s-hidden" );

				// Wrap the select element in a div
				$this.wrap( '<div class="select ' + classselect + '"></div>' );

				// Insert a styled div to sit over the top of the hidden select element
				$this.after( '<div class="styledSelect"></div>' );

				// Cache the styled div
				let $styledSelect = $this.next( "div.styledSelect" );

				let getHTML = $this.children( 'option[value="' + $this.val() + '"]' ).text();

				// Show the first select option in the styled div
				$styledSelect.html( '<span class="text-ellipses">' + getHTML + '</span>' );

				// Insert an unordered list after the styled div and also cache the list
				let $list = $( "<ul />", { class: "options" } ).insertAfter( $styledSelect );

				// Insert a list item into the unordered list for each select option
				for (let i = 0; i < numberOfOptions; i++) {
					let Cls = $this.children( "option" ).eq( i ).attr( 'class' );
					if (Cls == undefined) {
						Cls = '';
					}
					if ($this.children( "option" ).eq( i ).val() == activeValue) {
						Cls = Cls + ' active';
						$( '.text-ellipses' ).addClass( 'valueAdded' );
					}
					$(
						"<li />",
						{
							text: $this
							.children( "option" )
							.eq( i )
							.text(),
							rel: $this
							.children( "option" )
							.eq( i )
							.val(),
							class: Cls
						}
					).appendTo( $list );
				}

				// Cache the list items
				let $listItems = $list.children( "li" );

				loginpress_bind_styled_select( $this, $styledSelect, $list, $listItems );

			}
		);
	}
})( jQuery ); // This invokes the function above and allows us to use '$' in place of 'jQuery' in our code.
