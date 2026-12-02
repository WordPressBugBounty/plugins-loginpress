(function ($) {
	/**
	 * This file handling some LIVE to the LoginPress Customizer live preview.
	 */
	/**
	 * loginpress_manage_customizer_controls
	 *
	 * @param [array/string] controller controller name.
	 * @param boolean action    Turn on/off the customizer control.
	 * @return string           CSS code.
	 */
	function loginpress_manage_customizer_controls( controller, action ) {

		if ( Array.isArray( controller ) ) {
			controller.forEach(
				function ( item, index ) {
					if ( 'on' === action ) {
							$( '#customize-control-loginpress_customization-' + item ).fadeIn().css( 'display', 'list-item' );
					} else {
						$( '#customize-control-loginpress_customization-' + item ).fadeOut().css( 'display', 'none' );
					}
				}
			);
		} else if ( 'on' === action ) {
			$( '#customize-control-loginpress_customization-' + controller ).fadeIn().css( 'display', 'list-item' );
		} else {
			$( '#customize-control-loginpress_customization-' + controller ).fadeOut().css( 'display', 'none' );
		}
	}

	/**
	 * Read video-background Customizer settings.
	 *
	 * @return {{ displayBgVideo: boolean, selectedMedium: string, proOk: boolean }}
	 */
	function loginpress_read_video_medium_settings() {
		let displayBgVideo = false;
		let selectedMedium = '';
		const proOk = globalThis.loginpress_script !== undefined && !! loginpress_script.video_mediums_supported;
		try {
			if ( wp.customize?.( 'loginpress_customization[loginpress_display_bg_video]' ) ) {
				displayBgVideo = wp.customize( 'loginpress_customization[loginpress_display_bg_video]' ).get();
			}
		} catch ( e ) {}
		try {
			if ( wp.customize?.( 'loginpress_customization[bg_video_medium]' ) ) {
				selectedMedium = wp.customize( 'loginpress_customization[bg_video_medium]' ).get() || '';
			}
		} catch ( err ) {}
		return { displayBgVideo, selectedMedium, proOk };
	}

	/**
	 * Cache jQuery handles for video-medium Customizer controls.
	 *
	 * @return {Object} Control element map.
	 */
	function loginpress_get_video_medium_controls() {
		return {
			$medium: $( '#customize-control-loginpress_customization-bg_video_medium' ),
			$yt: $( '#customize-control-loginpress_customization-yt_video_id' ),
			$vimeo: $( '#customize-control-loginpress_customization-vimeo_video_id' ),
			$dailymotion: $( '#customize-control-loginpress_customization-dailymotion_video_id' ),
			$bgVideo: $( '#customize-control-loginpress_customization-background_video' ),
			$bgObj: $( '#customize-control-loginpress_customization-background_video_object' ),
			$bgPos: $( '#customize-control-loginpress_customization-video_obj_position' ),
			$bgMuted: $( '#customize-control-loginpress_customization-background_video_muted' ),
		};
	}

	/**
	 * Hide all video-medium-dependent Customizer controls.
	 *
	 * @param {Object} controls Control element map.
	 * @return {void}
	 */
	function loginpress_hide_video_medium_controls( controls ) {
		controls.$yt.css( 'display', 'none' );
		controls.$vimeo.css( 'display', 'none' );
		controls.$dailymotion.css( 'display', 'none' );
		controls.$bgVideo.css( 'display', 'none' );
		controls.$bgObj.css( 'display', 'none' );
		controls.$bgPos.css( 'display', 'none' );
		controls.$bgMuted.css( 'display', 'none' );
	}

	/**
	 * Show media-library video controls (and object-fit when a video exists).
	 *
	 * @param {Object}  controls Control element map.
	 * @param {boolean} requireVideo Whether object controls need an uploaded video.
	 * @return {void}
	 */
	function loginpress_show_media_video_controls( controls, requireVideo ) {
		controls.$bgVideo.css( 'display', 'list-item' );
		if ( requireVideo && $( '#customize-control-loginpress_customization-background_video video' ).length === 0 ) {
			return;
		}
		controls.$bgObj.css( 'display', 'list-item' );
		controls.$bgPos.css( 'display', 'list-item' );
		controls.$bgMuted.css( 'display', 'list-item' );
	}

	/**
	 * Show the controls that match the selected video medium.
	 *
	 * @param {Object} controls Control element map.
	 * @param {string} selectedMedium Selected medium key.
	 * @param {boolean} proOk Whether Pro video mediums are supported.
	 * @return {void}
	 */
	function loginpress_show_video_medium_controls( controls, selectedMedium, proOk ) {
		if ( selectedMedium === 'youtube' ) {
			controls.$yt.css( 'display', 'list-item' );
			return;
		}
		if ( selectedMedium === 'vimeo' && proOk ) {
			controls.$vimeo.css( 'display', 'list-item' );
			return;
		}
		if ( selectedMedium === 'dailymotion' && proOk ) {
			controls.$dailymotion.css( 'display', 'list-item' );
			return;
		}
		if ( selectedMedium === 'media' ) {
			loginpress_show_media_video_controls( controls, true );
			return;
		}
		loginpress_show_media_video_controls( controls, false );
	}

	/**
	 * Single source of truth for video background control visibility (YouTube, Vimeo, Dailymotion, media).
	 * Requires both Free and Pro >= 7.0.0 for Vimeo/Dailymotion controls.
	 */
	function sync_video_medium_controls() {
		const { displayBgVideo, selectedMedium, proOk } = loginpress_read_video_medium_settings();
		const controls = loginpress_get_video_medium_controls();

		loginpress_hide_video_medium_controls( controls );

		if ( ! displayBgVideo ) {
			controls.$medium.css( 'display', 'none' );
			return;
		}

		controls.$medium.css( 'display', 'block' );
		loginpress_show_video_medium_controls( controls, selectedMedium, proOk );
	}

	/**
	 * Focus or expand the LoginPress customizer panel once registered.
	 *
	 * @param {'focus'|'expand'} mode Panel action.
	 * @return {void}
	 */
	function loginpress_open_panel( mode ) {
		wp.customize.panel( 'loginpress_panel', function ( panel ) {
			if ( ! panel ) {
				return;
			}
			if ( 'focus' === mode && typeof panel.focus === 'function' ) {
				panel.focus();
			} else if ( typeof panel.expand === 'function' ) {
				panel.expand();
			}
		} );
	}

	/**
	 * Expand a customizer section once registered.
	 *
	 * @param {string} sectionId Section id.
	 * @return {void}
	 */
	function loginpress_expand_section( sectionId ) {
		if ( ! sectionId ) {
			return;
		}
		wp.customize.section( sectionId, function ( section ) {
			if ( section && typeof section.expand === 'function' ) {
				section.expand();
			}
		} );
	}

	wp.customize.bind(
		'ready',
		function () {
			// Hook into your custom panel
			wp.customize.panel(
				'loginpress_panel',
				function (panel) {

					panel.expanded.bind(
						function (isExpanded) {
							if (isExpanded) {
								const currentUrl = globalThis.location.href;

								// Check if already focused to the right panel (autofocus param present)
								const alreadyFocused = currentUrl.includes( 'autofocus%5Bpanel%5D=loginpress_panel' )
								|| currentUrl.includes( 'autofocus[panel]=loginpress_panel' )
								|| currentUrl.includes( 'autofocus=loginpress_panel' );

								if ( ! alreadyFocused) {
									// Get return parameter from current URL if it exists, otherwise use default
									const urlParams = new URLSearchParams( globalThis.location.search );
									let returnParam = urlParams.get( 'return' );

									// If no return param, use default admin dashboard
									if ( ! returnParam) {
										returnParam = '/wp-admin/index.php';
									}

									// Encode the return parameter
									const encodedReturn = encodeURIComponent( returnParam );

									// Use custom login URL only if WPS Hide Login or similar plugin is active
									// Otherwise use default to avoid conflicts with other plugins like ASE
									const loginUrl = (globalThis.loginpress_script !== undefined
									&& loginpress_script.use_custom_login_url
									&& loginpress_script.login_url)
										? loginpress_script.login_url
										: globalThis.location.origin + '/wp-login.php';

									// Keep a section or control deep link, e.g. autofocus[section]=section_error.
									let autofocusChild = '';
									[ 'section', 'control' ].forEach(
										function ( type ) {
											const target = urlParams.get( 'autofocus[' + type + ']' );
											if ( target ) {
												autofocusChild += '&autofocus%5B' + type + '%5D=' + encodeURIComponent( target );
											}
										}
									);

									// Not focused yet, redirect to your plugin page which does the redirect properly
									globalThis.location.href = globalThis.location.origin + '/wp-admin/customize.php?url=' + encodeURIComponent( loginUrl ) + '&autofocus%5Bpanel%5D=loginpress_panel' + autofocusChild + '&return=' + encodedReturn;
								}
							}

						}
					);

				}
			);

		}
	);
	let get_theme;
	let loginpress_bg;
	let customizer_bg;
	let change_theme;

	/**
	 * Update a spacing Customizer setting from a value object.
	 *
	 * @param {string} settingName Setting id.
	 * @param {Object} value Spacing value object.
	 * @return {void}
	 */
	function updateSpacingControl(settingName, value) {
		if (
		! Number.isNaN( Number( value.top ) ) &&
		! Number.isNaN( Number( value.right ) ) &&
		! Number.isNaN( Number( value.bottom ) ) &&
		! Number.isNaN( Number( value.left ) ) &&
		value.unit !== undefined
		) {
			let combinedValue = `${value.top}${value.unit} ${value.right}${value.unit} ${value.bottom}${value.unit} ${value.left}${value.unit}`;
			wp.customize( settingName ).set( combinedValue );
		} else {
			wp.customize( settingName ).set( '0px 0px 0px 0px' );
		}
	}

	/**
	 * Parse a CSS shorthand spacing string into control values.
	 *
	 * @param {string} cssValue Combined spacing value.
	 * @return {{top: number, right: number, bottom: number, left: number, unit: string}}
	 */
	function parseCssSpacing(cssValue) {
		let parsed = {
			top: 0,
			right: 0,
			bottom: 0,
			left: 0,
			unit: 'px'
		};
		if ( ! cssValue || typeof cssValue !== 'string' ) {
			return parsed;
		}

		let matches = cssValue.match( /(-?\d+(?:\.\d+)?)(px|%|em|rem)?/g );
		if ( ! matches ) {
			return parsed;
		}

		let nums = [];
		let unit = 'px';
		matches.forEach(
			function ( token ) {
				let parts = token.match( /(-?\d+(?:\.\d+)?)(px|%|em|rem)?/ );
				if ( ! parts ) {
					return;
				}
				nums.push( Number.parseFloat( parts[1] ) );
				if ( parts[2] ) {
					unit = parts[2];
				}
			}
		);

		parsed.top    = nums[0] || 0;
		parsed.right  = nums.length > 1 ? nums[1] : parsed.top;
		parsed.bottom = nums.length > 2 ? nums[2] : parsed.top;
		parsed.left   = nums.length > 3 ? nums[3] : parsed.right;
		parsed.unit   = unit;
		return parsed;
	}

	/**
	 * Fill spacing inputs from the persisted CSS shorthand setting.
	 *
	 * @param {jQuery} $controlWrapper Spacing control wrapper.
	 * @param {string} settingName Setting id.
	 * @return {void}
	 */
	function hydrateSpacingInputs($controlWrapper, settingName) {
		let setting = wp.customize( settingName );
		if ( ! setting ) {
			return;
		}

		let parsed = parseCssSpacing( setting.get() );
		$controlWrapper.find( 'input[id*="_top"]' ).val( parsed.top );
		$controlWrapper.find( 'input[id*="_right"]' ).val( parsed.right );
		$controlWrapper.find( 'input[id*="_bottom"]' ).val( parsed.bottom );
		$controlWrapper.find( 'input[id*="_left"]' ).val( parsed.left );
		$controlWrapper.find( 'select[id*="_unit"]' ).val( parsed.unit );
	}

	// Wait until the customizer is ready
	wp.customize.bind(
		'ready',
		function () {
			let highestValue = 0;
			let value        = {
				top: 0,
				left: 0,
				right: 0,
				bottom: 0,
				unit: 'px',
				lock: 0
			}

			// Centralized function to handle value updates
			function updateValues($controlWrapper, settingName, type, inputvalue=false) {
				// Get the current values from the inputs
				let top    = Number.parseFloat( $controlWrapper.find( 'input[id*="_top"]' ).val() ) || 0;
				let left   = Number.parseFloat( $controlWrapper.find( 'input[id*="_left"]' ).val() ) || 0;
				let right  = Number.parseFloat( $controlWrapper.find( 'input[id*="_right"]' ).val() ) || 0;
				let bottom = Number.parseFloat( $controlWrapper.find( 'input[id*="_bottom"]' ).val() ) || 0;
				let unit   = $controlWrapper.find( 'select[id*="_unit"]' ).val() || 'px';
				let lock   = $controlWrapper.find( 'input[type="checkbox"][id*="_lock"]' ).is( ':checked' ) ? 1 : 0;

				// Update the value object
				value  = {
					top: top,
					left: left,
					right: right,
					bottom: bottom,
					unit: unit,
					lock: lock
				};
				top    = Number.isNaN( Number( top ) ) ? 0 : top;
				left   = Number.isNaN( Number( left ) ) ? 0 : left;
				right  = Number.isNaN( Number( right ) ) ? 0 : right;
				bottom = Number.isNaN( Number( bottom ) ) ? 0 : bottom;

				// If lock is enabled, sync all fields to the highest value
				if (type) {
					highestValue = Math.max( Number.parseFloat( top ) || 0, Number.parseFloat( left ) || 0, Number.parseFloat( right ) || 0, Number.parseFloat( bottom ) || 0 );
					if (highestValue) {
						value.top    = value.left = value.right = value.bottom = highestValue;
						highestValue = Number.isNaN( Number( highestValue ) ) ? 0 : highestValue;
						$controlWrapper.find( 'input[type="number"]' ).each(
							function () {
								$( this ).val( highestValue );  // Set the highest value to all related inputs
							}
						);
					}
				} else if (lock === 1) {
					value.top  = value.left = value.right = value.bottom = inputvalue;
					inputvalue = Number.isNaN( Number( inputvalue ) ) ? 0 : inputvalue;
					$controlWrapper.find( 'input[type="number"]' ).each(
						function () {
							$( this ).val( inputvalue );
						}
					);
				}

				// Update the setting in the Customizer
				updateSpacingControl( settingName, value );
			}

			// Handle updates for a specific control
			function bindControlEvents($controlWrapper, settingName) {
				hydrateSpacingInputs( $controlWrapper, settingName );

				// Listen for input changes in individual padding/margin fields
				$controlWrapper.find( 'input[type="number"]' ).on(
					'input change keyup',
					function () {
						// Get the current input value
						let inputVal = $( this ).val();

						// Allow only numbers and one decimal point
						let sanitizedVal = inputVal.replace( /^(0|[1-9]\d*)(\.\d?)?$/g, '$&' ); // Match numbers with an optional decimal point

						// Set the sanitized value back to the input
						$( this ).val( sanitizedVal );
						updateValues( $controlWrapper, settingName, false, Number.parseFloat( $( this ).val() ) );
					}
				);

				// Handle changes in the unit dropdown
				$controlWrapper.find( 'select[id*="_unit"]' ).on(
					'change',
					function () {
						updateValues( $controlWrapper, settingName, true );
					}
				);

				// Handle the lock toggle
				$controlWrapper.find( 'input[type="checkbox"][id*="_lock"]' ).on(
					'change',
					function () {
						updateValues( $controlWrapper, settingName, true );
					}
				);
			}
			if ($( '.customize-control-loginpress-spacing [data-loginpresstarget="customize-control-loginpress_customization-customize_form_padding"]' ).length > 0) {
				// Bind control events for padding
				bindControlEvents( $( '.customize-control-loginpress-spacing [data-loginpresstarget="customize-control-loginpress_customization-customize_form_padding"]' ), 'loginpress_customization[customize_form_padding]' );
			}
			if ($( '.customize-control-loginpress-spacing [data-loginpresstarget="customize-control-loginpress_customization-textfield_margin"]' ).length > 0) {
				// Bind control events for margin
				bindControlEvents( $( '.customize-control-loginpress-spacing [data-loginpresstarget="customize-control-loginpress_customization-textfield_margin"]' ), 'loginpress_customization[textfield_margin]' );
			}
			// Function to update padding inputs based on margin input
			function updatePaddingFromMargin($marginControlWrapper, marginControlTarget) {
				// Get the value of the margin input
				let marginValue = $marginControlWrapper.find( 'input[type="text"]' ).val() || '';
				let unitValue   = $marginControlWrapper.find( 'input[type="text"]' ).val().match( /[a-zA-Z%]+/ ) || ['px']; // Get the unit (defaults to 'px' if not found)
				let values      = marginValue.split( ' ' );

				// Ensure we have 4 values and set default to '0' if not
				let top    = values[0] ? Number.parseFloat( values[0] ) || 0 : 0;
				let right  = values[1] ? Number.parseFloat( values[1] ) || 0 : 0;
				let bottom = values[2] ? Number.parseFloat( values[2] ) || 0 : 0;
				let left   = values[3] ? Number.parseFloat( values[3] ) || 0 : 0;
				top        = Number.isNaN( Number( top ) ) ? 0 : top;
				left       = Number.isNaN( Number( left ) ) ? 0 : left;
				right      = Number.isNaN( Number( right ) ) ? 0 : right;
				bottom     = Number.isNaN( Number( bottom ) ) ? 0 : bottom;

				// Update the corresponding padding inputs
				$( '.customize-control-loginpress-spacing [data-loginpresstarget="' + marginControlTarget + '"] input[type="number"][id*="_top"]' ).val( top );
				$( '.customize-control-loginpress-spacing [data-loginpresstarget="' + marginControlTarget + '"] input[type="number"][id*="_right"]' ).val( right );
				$( '.customize-control-loginpress-spacing [data-loginpresstarget="' + marginControlTarget + '"] input[type="number"][id*="_bottom"]' ).val( bottom );
				$( '.customize-control-loginpress-spacing [data-loginpresstarget="' + marginControlTarget + '"] input[type="number"][id*="_left"]' ).val( left );
				$( '.customize-control-loginpress-spacing [data-loginpresstarget="' + marginControlTarget + '"] select[id*="_unit"]' ).val( unitValue );
			}
			if ($( '#customize-control-loginpress_customization-customize_form_padding' ).length > 0) {
				updatePaddingFromMargin( $( '#customize-control-loginpress_customization-customize_form_padding' ), 'customize-control-loginpress_customization-customize_form_padding' );
			}
			if ($( '#customize-control-loginpress_customization-textfield_margin' ).length > 0) {
				updatePaddingFromMargin( $( '#customize-control-loginpress_customization-textfield_margin' ), 'customize-control-loginpress_customization-textfield_margin' );
			}
		}
	);

	jQuery( document ).ready(
		function ($) {

			// Update gallery default thumbnail on load. @since 3.0.4
			get_theme             = jQuery( '.customize-control-checkbox-multiple input[type="radio"]:checked' ).val();
			let defaultThumbnails = jQuery( '.customize-control-checkbox-multiple input[type="radio"]:checked' ).next( 'label' ).find( 'img' ).attr( 'src' );
			$( '.loginpress_gallery_thumbnails:first-child' ).find( 'img' ).attr( {'src': defaultThumbnails,'title': defaultThumbnails} );

			/**
			 * Presets Settings
		 *
			 * @param  {[type]} ) {               checkbox_values [checkbox value]
			 * @return {[type]}   [description]
			 * @since 1.0.9
			 * @version 1.1.3
			 */
			jQuery( '.customize-control-checkbox-multiple input[type="radio"]' ).on(
				'change',
				function () {

					const checkbox_values = jQuery( this )
					.parents( '.customize-control' )
					.find( 'input[type="radio"]:checked' )
					.val();

					jQuery( this )
					.parents( '.customize-control' )
					.find( 'input[type="hidden"]' )
					.val( checkbox_values )
					.delay( 500 )
					.trigger( 'change' );

					// Update gallery default thumbnail on presets change. @since 1.1.3
					let defaultThumbnails = jQuery( this ).next( 'label' ).find( 'img' ).attr( 'src' );
					$( '.loginpress_gallery_thumbnails:first-child' ).find( 'img' ).attr( {'src': defaultThumbnails,'title': defaultThumbnails} );
					// if theme is not Company remove label controls.
					if (checkbox_values === 'default2') {
							$( '#customize-control-loginpress_customization-textfield_label_color,#customize-control-loginpress_customization-customize_form_label' ).hide();
					} else {
						$( '#customize-control-loginpress_customization-textfield_label_color,#customize-control-loginpress_customization-customize_form_label' ).show();
					}
					if (checkbox_values === 'default18') {
						loginpress_manage_customizer_controls( ['setting_logo', 'customize_logo_width', 'customize_logo_height', 'customize_logo_width_mobile', 'customize_logo_height_mobile'], 'off' );
					} else {
						loginpress_manage_customizer_controls( ['setting_logo', 'customize_logo_width', 'customize_logo_height', 'customize_logo_width_mobile', 'customize_logo_height_mobile'], 'on' );
					}
				}
			);
		}
	); // jQuery( document ).ready

	/**
	 * [loginpress_find find CSS classes in WordPress customizer]
	 *
	 * @param  {String} [finder='#loginpress-customize'] [find class in customizer]
	 * @return {[type]}                                  [iframe content finder]
	 * @since 1.1.0
	 * @version 1.1.3
	 */
	function loginpress_find( finder = '#loginpress-customize' ) {

		let customizer_finder = $( '#customize-preview iframe' ).contents().find( finder );
		return customizer_finder;
	}
	// function for change LoginPress background-image in real time...
	function loginpress_background_img( setting, target ) {
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {
						if (get_theme === 'minimalist' || change_theme === 'minimalist') {
							if (target === '.login-action-lostpassword #login') {
								target = "#lostpasswordform";
							}
						}
						if ( loginPressVal === '' ) {
							loginpress_find( target ).css( '--backgrond-desktop-image', 'none' );
						} else {
							loginpress_find( target ).css( '--backgrond-desktop-image', 'url(' + loginPressVal + ')' );
						}
					}
				);
			}
		);
	}

	// function for change LoginPress CSS in real time...
	function loginpress_css_property( setting, target, property, em = false ) {
		// Update the login logo width in real time...
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {
						if (get_theme === 'minimalist' || change_theme === 'minimalist') {
							if (target === '#loginform, #login') {
								target = "#loginform";
							}

							if (target === '.login-action-lostpassword #login') {
								target = "#lostpasswordform";
							}
						}
						if ( loginPressVal === '' ) {
							loginpress_find( target ).css( property, em );
						} else {
							loginpress_find( target ).css( property, loginPressVal );
						}
					}
				);
			}
		);
	} // finish loginpress_css_property();
	let wp_logo_height = '84';
	// function for change LoginPress CSS in real time...
	function loginpress_new_css_property( setting, target, property, suffix ) {
		// Update the login logo width in real time...
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {
						if ((get_theme === 'minimalist' || change_theme === 'minimalist') && property != 'max-width') {
							if (target === '#login') {
								target = "#loginform";
							}
						}
						if ( loginPressVal === '' ) {
							loginpress_find( target ).css( property, '' );
						} else {
							loginpress_find( target ).each(
								function () {
									this.style.setProperty( property, loginPressVal + suffix, 'important' );
								}
							);
							if ( property === 'height' ) {
								wp_logo_height = loginPressVal;
							}
						}
					}
				);
			}
		);
	} // finish loginpress_new_css_property();

	// Declare Variable values for button shadow and button Opacity. Since 1.1.3

	let loginpress_button_shadow_opacity = 'rgba(0,0,0,1)',
	loginpress_button_shadow             = 0,
	loginpress_button_inset_shadow       = '';
	$( globalThis ).on(
		'load',
		function () {
			loginpress_button_shadow_opacity = 'rgba(0,0,0,' + (Number.parseInt( $( '#customize-control-loginpress_customization-textfield_shadow_opacity' ).find( '.loginpress-range-slider_val' ).val() ) / 100) + ')';
			loginpress_button_shadow         = $( '#customize-control-loginpress_customization-textfield_shadow' ).find( '.loginpress-range-slider_val' ).val();
			if ($( '#customize-control-loginpress_customization-textfield_inset_shadow' ).find( '.loginpress-radio.loginpress-radio-ios' ).is( ':checked' )) {
				loginpress_button_inset_shadow = ' inset';
			}
			loginpress_find( '#loginform input[type="text"], #loginform input[type="password"]' ).css( 'box-shadow', '0 0 ' + loginpress_button_shadow + 'px ' + loginpress_button_shadow_opacity + loginpress_button_inset_shadow );
			// if theme is not Company remove label controls.
			let checkbox_values = $( '#customize-control-customize_presets_settings input[type=radio]:checked' ).val();
			if (checkbox_values === 'default2') {
				$( '#customize-control-loginpress_customization-textfield_label_color,#customize-control-loginpress_customization-customize_form_label' ).hide();
			} else {
				$( '#customize-control-loginpress_customization-textfield_label_color,#customize-control-loginpress_customization-customize_form_label' ).show();
			}
		}
	);

	// function for change LoginPress Button Shadow in real time... since 1.1.3
	function loginpress_shadow_property( setting, target, property, suffix ) {
		// Update the login logo width in real time...
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if (get_theme === 'minimalist' || change_theme === 'minimalist') {
							if (target === '#login') {
								target = "#loginform";
							}
						}
						if ( loginPressVal === '' ) {
							loginpress_find( target ).css( property, '' );
						} else {
							loginpress_button_shadow = loginPressVal;
							loginpress_find( target ).css( property, '0 0 ' + loginPressVal + 'px ' + loginpress_button_shadow_opacity + loginpress_button_inset_shadow );
						}
					}
				);
			}
		);
	} // finish loginpress_css_property();

	// function for change LoginPress CSS in real time...
	function loginpress_shadow_opacity_property( setting, target, property, suffix ) {
		// Update the login logo width in real time...
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {
						if (get_theme === 'minimalist' || change_theme === 'minimalist') {
							if (target === '#login') {
								target = "#loginform";
							}
						}
						if ( loginPressVal !== '' ) {
							loginpress_button_shadow_opacity = 'rgba(0,0,0,' + (loginPressVal / 100) + ')';
							loginpress_find( target ).css( property, '0 0 ' + loginpress_button_shadow + 'px ' + loginpress_button_shadow_opacity + loginpress_button_inset_shadow );
						}
					}
				);
			}
		);
	} // finish loginpress_css_property();

	wp.customize(
		'loginpress_customization[textfield_inset_shadow]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {
					if ( loginPressVal ) {
						loginpress_button_inset_shadow = ' inset';
					} else {
						loginpress_button_inset_shadow = '';
					}
					loginpress_find( '#loginform input[type="text"], #loginform input[type="password"]' ).css( 'box-shadow', '0 0 ' + loginpress_button_shadow + 'px ' + loginpress_button_shadow_opacity + loginpress_button_inset_shadow );
				}
			);
		}
	);

	// controls for add and remove background video in version 1.1.22
	wp.customize(
		'loginpress_customization[background_video]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {
					if ( loginPressVal ) {
							$.ajax(
								{
									url     : loginpress_script.ajaxurl,
									type    : 'post',
									data    : {
										'src'      : loginPressVal,
										'action'   : 'loginpress_video_url',
										'security' : loginpress_script.attachment_nonce
									},
									success : function ( response ) {
										let videoExtensions = ['mp4', 'webm', 'ogg']; // Add more if needed

										let urlParts      = response.split( '.' );
										let fileExtension = urlParts[urlParts.length - 1].toLowerCase();

										if ( ! videoExtensions.includes( fileExtension )) {
											// Handle the case where the URL doesn't point to a video
											$( "#customize-control-loginpress_customization-background_video .remove-button" ).trigger( 'click' );
											$( '#customize-control-loginpress_customization-background_video_object, #customize-control-loginpress_customization-video_obj_position,#customize-control-loginpress_customization-background_video_muted' ).hide();
											$( '#customize-control-loginpress_customization-background_video_error' ).show();
										} else {
											$( '#customize-control-loginpress_customization-background_video_error' ).hide();
											let video;
											if (loginpress_find( '#loginpress_video-background' ).length > 0) {
												video = loginpress_find( '#loginpress_video-background' )[0];
												video.pause();
												loginpress_find( '#loginpress_video-background source' )[0].setAttribute( 'src', response );
												video.style.display = "block";
												video.load();
												video.play();
											} else if (change_theme === 'default8' || change_theme === 'default3' || change_theme === 'default5') {
												$( '<div id="loginpress_video-background-wrapper"><video autoplay loop muted id="loginpress_video-background" playsinline><source src="' + response + '"></video></div>' ).appendTo( loginpress_find( 'body' ) );
											} else {
												$( '<div id="loginpress_video-background-wrapper"><video autoplay loop id="loginpress_video-background" playsinline muted><source src="' + response + '"></video></div>' ).appendTo( loginpress_find( '#login' ) );
												video = loginpress_find( '#loginpress_video-background' )[0];
												video.load();
												video.play();
											}
										}
									}, // !success.
									error : function () {
									}
								}
							);  // ! $.ajax().

							$( '#customize-control-loginpress_customization-background_video_object' ).fadeIn().css( 'display', 'list-item' );
							$( '#customize-control-loginpress_customization-video_obj_position' ).fadeIn().css( 'display', 'list-item' );
							$( '#customize-control-loginpress_customization-background_video_muted' ).fadeIn().css( 'display', 'list-item' );

					} else if ( loginpress_find( '#loginpress_video-background' ).length > 0 ) {
						const video = loginpress_find( '#loginpress_video-background' )[0];
						video.remove();
						$( '#loginpress_video-background-wrapper' ).remove();

						$( '#customize-control-loginpress_customization-background_video_object' ).fadeOut().css( 'display', 'none' );
						$( '#customize-control-loginpress_customization-video_obj_position' ).fadeOut().css( 'display', 'none' );
						$( '#customize-control-loginpress_customization-background_video_muted' ).fadeOut().css( 'display', 'none' );
					}
				}
			);
		}
	);

		// Control for mute background video
	wp.customize(
		'loginpress_customization[background_video_muted]',
		function ( value ) {
			value.bind(
				function () {
					if (loginpress_find( '#loginpress_video-background' ).length > 0) {
							const video = loginpress_find( '#loginpress_video-background' )[0];
						if (video.muted) {
							video.muted = false;
						} else {
							video.muted = true;
						}
					}
				}
			);
		}
	);

	// function for change LoginPress attribute in real time...
	function loginpress_attr_property( setting, target, property ) {
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if ( loginPressVal === '' ) {
								loginpress_find( target ).attr( property, '' );
						} else {
							loginpress_find( target ).attr( property, loginPressVal );
						}
					}
				);
			}
		);
	}

	/**
	 * loginpress_footer_date_change LoginPress (Date) Change Footer year on live preview.
	 *
	 * @param  id       [ID of Section]
	 * @param  target   [Value of section]
	 * @param  output   [output with added year]
	 * @since 1.5.5
	 *
	 * @return string   [CSS property]
	 */
	function loginpress_footer_date_change( id, target, output ) {
		wp.customize(
			id,
			function (value) {
				value.bind(
					function (loginPressVal ) {

						if (loginPressVal === '') {
								loginpress_find( target ).html( '' );
						} else {
							loginpress_find( target ).html( output );
						}
					}
				);
			}
		);
	}

	// function for change LoginPress input fields in real time...
	function loginpress_input_property( setting, property ) {
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if ( loginPressVal === '' ) {
								loginpress_find( '.login input[type="text"]' ).css( property, '' );
								loginpress_find( '.login input[type="password"]' ).css( property, '' );
						} else {
							loginpress_find( '.login input[type="text"]' ).css( property, loginPressVal );
							loginpress_find( '.login input[type="password"]' ).css( property, loginPressVal );
						}
					}
				);
			}
		);
	} // finish loginpress_input_property();

	// function for change LoginPress input fields in real time...
	function loginpress_new_input_property( setting, property, suffix ) {
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if ( loginPressVal === '' ) {
								loginpress_find( '.login input[type="text"]' ).css( property, '' );
								loginpress_find( '.login input[type="password"]' ).css( property, '' );
						} else {
							loginpress_find( '.login input[type="text"]' ).css( property, loginPressVal + suffix );
							loginpress_find( '.login input[type="password"]' ).css( property, loginPressVal + suffix );
						}
					}
				);
			}
		);
	} // finish loginpress_input_property();

	// function for change LoginPress error and welcome messages in real time...
	/**
	 * [loginpress_text_message LoginPress (Error + Welcome) Message live Control.]
	 *
	 * @param  id       [Unique ID of the section. ]
	 * @param  target   [CSS Property]
	 * @return string   [CSS property]
	 */
	function loginpress_text_message( id, target ) {
		wp.customize(
			id,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if ( loginPressVal === '' ) {
								loginpress_find( target ).html( '' );
								loginpress_find( target ).css( 'display', 'none' );
						} else {
							loginpress_find( target ).html( loginPressVal );
							loginpress_find( target ).css( 'display', 'block' );
						}
					}
				);
			}
		);
	}

	/**
	 * loginpress_change_form_label LoginPress (Label) Text live Control.
	 *
	 * @param  id       [Unique ID of the section. ]
	 * @param  target   [CSS Property]
	 * @since 1.1.3
	 * @return string   [CSS property]
	 */
	function loginpress_change_form_label( id, target ) {
		wp.customize(
			id,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if ( loginPressVal === '' ) {
								loginpress_find( target ).html( '' );
						} else {
							loginpress_find( target ).html( loginPressVal );
						}
					}
				);
			}
		);
	}

	/**
	 * Change the LoginPress Presets Theme.
	 *
	 * @param  {[type]} value [Customized value from user.]
	 * @return {[type]}       [Theme ID]
	 */
	wp.customize(
		'customize_presets_settings',
		function (value) {
			value.bind(
				function (loginPressVal) {
					change_theme = loginPressVal;
					get_theme    = change_theme;
				}
			);
		}
	);

	/**
	 * Toggle a list of Customizer controls' visibility.
	 *
	 * @param {string[]} controlIds Control id suffixes after loginpress_customization-.
	 * @param {boolean} show Whether to show the controls.
	 * @return {void}
	 */
	function loginpress_toggle_controls( controlIds, show ) {
		controlIds.forEach(
			function ( id ) {
				let $el = $( '#customize-control-loginpress_customization-' + id );
				if ( show ) {
					$el.fadeIn().css( 'display', 'list-item' );
				} else {
					$el.fadeOut().css( 'display', 'none' );
				}
			}
		);
	}

	/**
	 * Apply footer display_text setting live preview.
	 *
	 * @param {boolean} loginPressVal Setting value.
	 * @return {void}
	 */
	function loginpress_apply_footer_display( loginPressVal ) {
		const footerControls = [
			'login_footer_text',
			'login_footer_text_decoration',
			'login_footer_color',
			'login_footer_color_hover',
			'login_footer_font_size',
			'login_footer_bg_color',
		];
		if ( ! loginPressVal ) {
			$( '#customize-preview iframe' ).contents().find( '.login #nav' ).css( 'display', 'none' );
			loginpress_toggle_controls( footerControls, false );
			return;
		}
		let navDisplay = ( get_theme === 'minimalist' || change_theme === 'minimalist' ) ? 'flex' : 'block';
		$( '#customize-preview iframe' ).contents().find( '.login #nav' ).css( 'display', navDisplay );
		loginpress_toggle_controls( footerControls, true );
	}

	/**
	 * Apply back_display_text setting live preview.
	 *
	 * @param {boolean} loginPressVal Setting value.
	 * @return {void}
	 */
	function loginpress_apply_back_display( loginPressVal ) {
		const backControls = [
			'login_back_text_decoration',
			'login_back_color',
			'login_back_color_hover',
			'login_back_font_size',
			'login_back_bg_color',
		];
		if ( ! loginPressVal ) {
			$( '#customize-preview iframe' ).contents().find( '.login #backtoblog' ).css( 'display', 'none' );
			loginpress_toggle_controls( backControls, false );
			return;
		}
		if ( loginpress_find( '.login' ).find( '#backtoblog' ).length === 0 ) {
			loginpress_find( '.login' ).append( '<p id="backtoblog"></p>' );
		}
		$( '#customize-preview iframe' ).contents().find( '.login #backtoblog' ).css( 'display', 'block' );
		loginpress_toggle_controls( backControls, true );
	}

	/**
	 * Hide object-fit related video controls.
	 *
	 * @return {void}
	 */
	function loginpress_hide_video_object_controls() {
		$( '#customize-control-loginpress_customization-background_video_object' ).fadeIn().css( 'display', 'none' );
		$( '#customize-control-loginpress_customization-video_obj_position' ).fadeIn().css( 'display', 'none' );
		$( '#customize-control-loginpress_customization-background_video_muted' ).fadeIn().css( 'display', 'none' );
	}

	/**
	 * Show object-fit related video controls.
	 *
	 * @return {void}
	 */
	function loginpress_show_video_object_controls() {
		$( '#customize-control-loginpress_customization-background_video_object' ).fadeIn().css( 'display', 'list-item' );
		$( '#customize-control-loginpress_customization-video_obj_position' ).fadeIn().css( 'display', 'list-item' );
		$( '#customize-control-loginpress_customization-background_video_muted' ).fadeIn().css( 'display', 'list-item' );
	}

	/**
	 * Selected bg_video_medium radio value.
	 *
	 * @return {string}
	 */
	function loginpress_selected_video_medium() {
		return $( '#customize-control-loginpress_customization-bg_video_medium input[type="radio"]:checked' ).val();
	}

	/**
	 * Apply loginpress_display_bg_video = true preview.
	 *
	 * @return {void}
	 */
	function loginpress_enable_bg_video_preview() {
		let video_id;
		let vimeo_id;
		let dailymotionVideoId;
		let medium = loginpress_selected_video_medium();
		let $controlVideo = $( '#customize-control-loginpress_customization-background_video video' );

		$( '#customize-control-loginpress_customization-bg_video_medium' ).fadeIn().css( 'display', 'block' );

		if ( 'media' === medium ) {
			loginpress_show_video_object_controls();
			if ( $controlVideo.length > 0 ) {
				loginpress_html_video_structure( $controlVideo.html() );
			}
		} else if ( 'youtube' === medium ) {
			loginpress_hide_video_object_controls();
			video_id = $( '#customize-control-loginpress_customization-yt_video_id input[type="text"]' ).val();
			if ( video_id && video_id.length > 0 ) {
				loginpress_youtube_video_structure( video_id );
			}
		} else if ( 'vimeo' === medium ) {
			loginpress_hide_video_object_controls();
			vimeo_id = $( '#customize-control-loginpress_customization-vimeo_video_id input[type="text"]' ).val();
			if ( vimeo_id && vimeo_id.length > 0 && typeof loginpress_vimeo_video_structure === 'function' ) {
				loginpress_vimeo_video_structure( vimeo_id );
			}
		} else if ( 'dailymotion' === medium ) {
			loginpress_hide_video_object_controls();
			dailymotionVideoId = $( '#customize-control-loginpress_customization-dailymotion_video_id input[type="text"]' ).val();
			if ( dailymotionVideoId && dailymotionVideoId.length > 0 && typeof loginpress_dailymotion_video_structure === 'function' ) {
				loginpress_dailymotion_video_structure( dailymotionVideoId );
			}
		}

		sync_video_medium_controls();
	}

	/**
	 * Apply bg_video_medium setting live preview.
	 *
	 * @param {string} loginPressVal Medium id.
	 * @return {void}
	 */
	function loginpress_apply_bg_video_medium( loginPressVal ) {
		let $controlVideo = $( '#customize-control-loginpress_customization-background_video video' );

		if ( 'media' === loginPressVal ) {
			sync_video_medium_controls();
			// Rebuild from the media control — preview may only have YouTube/Vimeo/DM wrappers.
			if ( $controlVideo.length > 0 ) {
				loginpress_html_video_structure( $controlVideo.html() );
			} else {
				$( '#customize-preview iframe' ).contents()
					.find( '#loginpress_video-background-container, #loginpress_video-background-wrapper, #loginpress_video-background' )
					.remove();
			}
			return;
		}

		sync_video_medium_controls();

		if ( 'youtube' === loginPressVal ) {
			let video_id = $( '#customize-control-loginpress_customization-yt_video_id input[type="text"]' ).val();
			if ( video_id && video_id.length > 0 ) {
				loginpress_youtube_video_structure( video_id );
			}
		} else if ( 'vimeo' === loginPressVal ) {
			let vimeo_video_id = $( '#customize-control-loginpress_customization-vimeo_video_id input[type="text"]' ).val();
			if ( vimeo_video_id && vimeo_video_id.length > 0 && typeof loginpress_vimeo_video_structure === 'function' ) {
				loginpress_vimeo_video_structure( vimeo_video_id );
			}
		} else if ( 'dailymotion' === loginPressVal ) {
			let dm_video_id = $( '#customize-control-loginpress_customization-dailymotion_video_id input[type="text"]' ).val();
			if ( dm_video_id && dm_video_id.length > 0 && typeof loginpress_dailymotion_video_structure === 'function' ) {
				loginpress_dailymotion_video_structure( dm_video_id );
			}
		}
	}

	// function for change LoginPress CSS in real time...
	function loginpress_display_control(setting) {
		wp.customize(
			setting,
			function (value) {
				value.bind(
					function ( loginPressVal ) {
						if ( 'loginpress_customization[footer_display_text]' === setting ) {
							loginpress_apply_footer_display( loginPressVal );
						}

						if ( 'loginpress_customization[back_display_text]' === setting ) {
							loginpress_apply_back_display( loginPressVal );
						}

						if ( 'loginpress_customization[lp_random_bg_img_check]' === setting ) {
							if ( ! loginPressVal ) {
								$( '#customize-control-loginpress_customization-lp_random_bg_img_upload' ).fadeOut().css( 'display', 'none' );
							} else {
								$( '#customize-control-loginpress_customization-lp_random_bg_img_upload' ).fadeIn().css( 'display', 'list-item' );
							}
						}

						if ( 'loginpress_customization[loginpress_display_bg_video]' === setting ) {
							if ( ! loginPressVal ) {
								$( '#customize-preview iframe' ).contents().find( '.login #loginpress_video-background' ).css( 'display', 'none' );
								$( '#customize-preview iframe' ).contents().find( '.login #loginpress_video-background-wrapper' ).css( 'display', 'none' );
								sync_video_medium_controls();
							} else {
								loginpress_enable_bg_video_preview();
							}
						}

						if ( 'loginpress_customization[bg_video_medium]' === setting ) {
							loginpress_apply_bg_video_medium( loginPressVal );
						}
					}
				);
			}
		);
	}

	wp.customize(
		'loginpress_customization[bg_video_medium]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === 'youtube' ) {
						if ( $( '.yt_video_not_found' ).length === 0 ) {
							$( '#customize-control-loginpress_customization-yt_video_id' ).append( $( "<span class='yt_video_not_found'>" + loginpress_script.translated_strings['wrong_yt_id'] + "</span>" ) );
							$( '#customize-control-loginpress_customization-yt_video_id .customize-control-title' ).append( $( '<span class="loginpress_customizer_loader"><img src="' + loginpress_script.preset_loader + '" /></span>' ) );
							$( '.yt_video_not_found' ).hide();
							$( '.loginpress_customizer_loader' ).hide();
						}
						$( '#customize-control-loginpress_customization-background_video_object' ).fadeOut().css( 'display', 'none' );
						$( '#customize-control-loginpress_customization-video_obj_position' ).fadeOut().css( 'display', 'none' );
						$( '#customize-control-loginpress_customization-background_video_muted' ).fadeOut().css( 'display', 'none' );
					}
				}
			);

		}
	);

	wp.customize(
		'loginpress_customization[yt_video_id]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					if ( loginPressVal ) {
							$.ajax(
								{
									url     : loginpress_script.ajaxurl,
									type    : 'post',
									data    : {
										'src'      : loginPressVal,
										'action'   : 'loginpress_youtube_video_url',
										'security' : loginpress_script.attachment_nonce
									},
									beforeSend: function () {
										$( ".loginpress_customizer_loader" ).show();
										$( '.yt_video_not_found' ).hide();
										$( "#_customize-input-loginpress_customization[yt_video_id]" ).attr( "disabled", "disabled" );
									},
									success : function ( response ) {
										$( "#_customize-input-loginpress_customization[yt_video_id]" ).removeAttr( "disabled", "disabled" );
										$( ".loginpress_customizer_loader" ).hide();
										if ( response !== '0' ) {
											$( '#customize-control-loginpress_customization-yt_video_id input' ).css( 'margin-top', '10px' );
											$( '#customize-control-loginpress_customization-yt_video_id .customize-control-description' ).fadeIn();
											$( '#customize-preview iframe' ).contents().find( '.login #loginpress_video-background-wrapper' ).css( 'display', 'block' );
											loginpress_youtube_video_structure( loginPressVal );
											$( '.yt_video_not_found' ).hide();
										} else if ( response === '0' ) {
											$( '#customize-control-loginpress_customization-yt_video_id .customize-control-description' ).fadeOut();
											$( '#customize-preview iframe' ).contents().find( '.login #loginpress_video-background-wrapper' ).css( 'display', 'none' );
											$( '.yt_video_not_found' ).show();
										}
										$( '#customize-control-loginpress_customization-background_video_object' ).fadeIn().css( 'display', 'none' );
										$( '#customize-control-loginpress_customization-video_obj_position' ).fadeIn().css( 'display', 'none' );
										$( '#customize-control-loginpress_customization-background_video_muted' ).fadeIn().css( 'display', 'none' );
									}, // !success.
									error : function () {
									}
								}
							);  // ! $.ajax().

							$( '#customize-control-loginpress_customization-background_video_object' ).fadeIn().css( 'display', 'none' );
							$( '#customize-control-loginpress_customization-video_obj_position' ).fadeIn().css( 'display', 'none' );
							$( '#customize-control-loginpress_customization-background_video_muted' ).fadeIn().css( 'display', 'none' );

					}
				}
			);
		}
	);

	function loginpress_external_video_preview_css() {
		return 'body.login.loginpress-external-video-bg,' +
			'body.login.loginpress-external-video-bg::after,' +
			'body.login.loginpress-external-video-bg #login::after{background-image:none!important;}' +
			'div#loginpress_video-background-wrapper{background-image:none!important;}';
	}

	function loginpress_apply_external_video_preview() {
		let $doc = $( '#customize-preview iframe' ).contents();
		$doc.find( 'body' ).addClass( 'loginpress-external-video-bg' );
		let $head = $doc.find( 'head' );
		if ( $head.length ) {
			$head.find( '#loginpress-external-video-bg-style' ).remove();
			$head.append( '<style id="loginpress-external-video-bg-style">' + loginpress_external_video_preview_css() + '</style>' );
		}
	}

	function loginpress_youtube_player_script( video_id ) {
		return '<script>let tv,loginpressYtId="' + video_id + '",loginpressYtVars={autoplay:1,autohide:1,modestbranding:1,rel:0,controls:0,disablekb:1,fs:0,iv_load_policy:3,cc_load_policy:0,playsinline:1,loop:1,playlist:"' + video_id + '"};function onYouTubePlayerAPIReady(){tv=new YT.Player("loginpress_video-background-wrapper",{videoId:loginpressYtId,playerVars:loginpressYtVars,events:{onReady:loginpressYtOnReady}});}function loginpressYtOnReady(e){e.target.mute();e.target.playVideo();}let tag=document.createElement("script");tag.src="https://www.youtube.com/player_api";let firstScriptTag=document.getElementsByTagName("script")[0];firstScriptTag.parentNode.insertBefore(tag,firstScriptTag);</script>';
	}

	function loginpress_youtube_wrapper_html( video_id ) {
		return '<div id="loginpress_video-background-wrapper" data-ytvideo="' + video_id + '">' + loginpress_youtube_player_script( video_id ) + '</div>';
	}

	function loginpress_youtube_video_structure( video_id ) {
		loginpress_apply_external_video_preview();
		$( '#customize-preview iframe' ).contents().find( '.login' ).find( 'div#loginpress_video-background-wrapper' ).css( 'display', 'none' );
		if ($( '#customize-preview iframe' ).contents().find( '.login' ).find( 'iframe#loginpress_video-background-wrapper[data-ytvideo]' ).length === 0) {
			$( '#customize-preview iframe' ).contents().find( '.login' ).find( 'div#loginpress_video-background-wrapper:not([data-ytvideo])' ).hide();
			if ( $( '#customize_presets_settingsdefault6' ).is( ':checked' ) || $( '#customize_presets_settingsdefault10' ).is( ':checked' ) || $( '#customize_presets_settingsdefault17' ).is( ':checked' )) {
				$( '#customize-preview iframe' ).contents().find( '#login' ).append( loginpress_youtube_wrapper_html( video_id ) );
			} else if ( $( '#customize_presets_settingsdefault17' ).is( ':checked' ) || $( '#customize_presets_settingsdefault18' ).is( ':checked' ) ) {
				if ($( '#customize-preview iframe' ).contents().find( '.login' ).find( '#loginpress_video-background-wrapper' ).length === 0) {
					$( '#customize-preview iframe' ).contents().find( '.login' ).append( loginpress_youtube_wrapper_html( video_id ) );
				}
			} else {
				$( '#customize-preview iframe' ).contents().find( '.login' ).append( loginpress_youtube_wrapper_html( video_id ) );
			}
		} else {
			$( '#customize-preview iframe' ).contents().find( '.login' ).find( '#loginpress_video-background-wrapper' ).show();
			$( '#customize-preview iframe' ).contents().find( '.login' ).append( '<script>tv.loadVideoById("' + video_id + '")</script>' )
		}
	}

	function loginpress_html_video_structure( video ) {
		loginpress_apply_external_video_preview();

		let $doc = $( '#customize-preview iframe' ).contents();
		// Clear prior media / YouTube / Vimeo / Dailymotion layers so Media can replace them.
		$doc.find( '#loginpress_video-background-container, #loginpress_video-background-wrapper, #loginpress_video-background' ).remove();

		let muted_video = '';
		if ( $( '[data-customize-setting-link="loginpress_customization[background_video_muted]"]' ).is( ':checked' ) ) {
			muted_video = ' muted ';
		}

		let markup = '<div id="loginpress_video-background-wrapper"><video autoplay loop id="loginpress_video-background"' + muted_video + ' playsinline>\n' + video + '</video></div>\n';
		if ( $( '#customize_presets_settingsdefault6' ).is( ':checked' ) || $( '#customize_presets_settingsdefault10' ).is( ':checked' ) || $( '#customize_presets_settingsdefault17' ).is( ':checked' ) ) {
			$doc.find( '#login' ).append( markup );
		} else {
			$doc.find( '.login' ).append( markup );
		}

		let videoEl = $doc.find( '#loginpress_video-background' )[0];
		if ( videoEl ) {
			videoEl.load();
			let playPromise = videoEl.play();
			if ( playPromise && typeof playPromise.catch === 'function' ) {
				playPromise.catch( function () {} );
			}
		}
	}

	// function for change LoginPress error and welcome messages in real time...
	function loginpress_footer_text_message( errorlog, target ) {
		wp.customize(
			errorlog,
			function (value) {
				value.bind(
					function (loginPressVal) {

						if ( loginPressVal === '' ) {
								loginpress_find( target ).html( '' );
							if ( errorlog === 'loginpress_customization[login_footer_copy_right]' ) {
								loginpress_find( target ).css( 'display', 'none' );
							}
						} else {
							loginpress_find( target ).html( loginPressVal );
							if ( errorlog === 'loginpress_customization[login_footer_copy_right]' ) {
								loginpress_find( target ).css( 'display', 'block' );
							}
						}
					}
				);
			}
		);
	}

	$( globalThis ).on(
		'load',
		function () {

			if ($( '[data-customize-setting-link="loginpress_customization[setting_form_display_bg]"]' ).is( ':checked' )) {
				loginpress_find( '#login' ).addClass( 'login_transparent' );
			}

		}
	);

	// Update the login logo width in real time... // v1.2.2
	wp.customize(
		'loginpress_customization[setting_form_display_bg]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {
					if ( loginPressVal ) {
						loginpress_find( '#login' ).addClass( 'login_transparent' );
						$( '#customize-control-loginpress_customization-form_background_color' ).fadeOut().hide();
						$( '#customize-control-loginpress_customization-setting_form_background' ).fadeOut().hide();
					} else {
						loginpress_find( '#login' ).removeClass( 'login_transparent' );

						$( '#customize-control-loginpress_customization-form_background_color' ).fadeIn().show();
						$( '#customize-control-loginpress_customization-setting_form_background' ).fadeIn().show();
					}
				}
			);
		}
	);

	/**
	 * [loginpress_customizer_bg LoginPress Customizer Background Image Control that Retrive the Image URL w.r.t theme]
	 *
	 * @param  {[string]} customizer_bg [Preset Option]
	 * @return {[URL]} loginpress_bg   [Image URL]
	 * @version 1.4.0
	 */
	function loginpress_customizer_bg(customizer_bg) {
		const pluginUrl = loginpress_script.plugin_url;
		const bgMap = {
			minimalist: pluginUrl + '/loginpress/img/minimalist.jpg',
			default2: pluginUrl + '/loginpress/img/bg2.jpg',
			default3: pluginUrl + '/loginpress-pro/assets/img/bg3.jpg',
			default4: pluginUrl + '/loginpress-pro/assets/img/bg4.jpg',
			default5: pluginUrl + '/loginpress-pro/assets/img/bg5.jpg',
			default6: pluginUrl + '/loginpress-pro/assets/img/bg6.jpg',
			default7: pluginUrl + '/loginpress-pro/assets/img/bg7.jpg',
			default8: pluginUrl + '/loginpress-pro/assets/img/bg8.jpg',
			default9: pluginUrl + '/loginpress-pro/assets/img/bg9.jpg',
			default10: pluginUrl + '/loginpress-pro/assets/img/bg10.jpg',
			default11: pluginUrl + '/loginpress-pro/assets/img/bg11.jpg',
			default12: pluginUrl + '/loginpress-pro/assets/img/bg12.jpg',
			default13: pluginUrl + '/loginpress-pro/assets/img/bg13.jpg',
			default14: pluginUrl + '/loginpress-pro/assets/img/bg14.jpg',
			default15: pluginUrl + '/loginpress-pro/assets/img/bg15.jpg',
			default16: pluginUrl + '/loginpress-pro/assets/img/bg16.jpg',
			default17: pluginUrl + '/loginpress-pro/assets/img/bg17.jpg',
			default18: pluginUrl + '/loginpress-pro/assets/img/bg18.jpg',
		};

		if ( 'default1' === customizer_bg && loginpress_script.filter_bg.length > 0 ) {
			loginpress_bg = 'url(' + loginpress_script.filter_bg + ')';
		} else if ( 'default1' === customizer_bg ) {
			loginpress_bg = 'url(' + pluginUrl + '/loginpress/img/bg-default.jpg)';
		} else if ( bgMap[ customizer_bg ] ) {
			loginpress_bg = 'url(' + bgMap[ customizer_bg ] + ')';
		}
	}

	// Enable / Disable LoginPress Background.
	wp.customize(
		'loginpress_customization[loginpress_display_bg]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					// Check the theme id.
					customizer_bg = change_theme || loginpress_script.login_theme;

					// Set custom style on customizer.
					if ( loginpress_find().length === 0 ) {
							$( "<style type='text/css' id='loginpress-customize'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( ! loginPressVal ) { // Set conditions on behalf on themes.
						loginpress_find( 'body.login' ).css( '--background-desktop-image', 'none' );
						loginpress_find( 'body.login' ).css( '--background-mobile-image', 'none' );
						// Turn Off the Dependencies controls.
						loginpress_manage_customizer_controls( ['gallery_background', 'setting_background', 'background_repeat_radio', 'background_position', 'background_image_size', 'mobile_background'], 'off' );

					} else {
						if ( localStorage.loginpress_bg ) {

							const loginpress_bg_ = 'url(' + localStorage.loginpress_bg + ')';

							loginpress_find( 'body.login' ).css( '--background-desktop-image', loginpress_bg_ );

						} else if ( loginpress_script.loginpress_bg_url ) {

							loginpress_find( 'body.login' ).css( '--background-desktop-image', 'url(' + loginpress_script.loginpress_bg_url + ')' );

						} else {

							/**
							 * [loginpress_customizer_bg Retrive the Image URL w.r.t theme]
							*
							 * @param  {[string]} customizer_bg [Preset Option]
							 * @return {[URL]} loginpress_bg   [Image URL]
							 */
							loginpress_customizer_bg( customizer_bg );
							if ( $( '#loginpress-gallery .image-select:checked' ).length > 0 && $( '#loginpress-gallery .image-select:checked' ).parent( '.loginpress_gallery_thumbnails' ).index() != 0 ) {
								loginpress_bg = $( '#loginpress-gallery .image-select:checked' ).val();
								loginpress_bg = 'url(' + loginpress_bg + ')';
							}

								loginpress_find( 'body.login' ).css( '--background-desktop-image', loginpress_bg );

							// Display Gallery Control.
							$( '#customize-control-loginpress_customization-gallery_background' ).fadeIn().css( 'display', 'list-item' );
							if ( $( '#customize-control-loginpress_customization-setting_background .attachment-media-view-image' ).length > 0  ) {
								$( '#customize-control-loginpress_customization-gallery_background' ).css( 'display', 'none' );
							}
						}

						// Turn On the Dependencies controls.
						loginpress_manage_customizer_controls( ['gallery_background', 'setting_background', 'background_repeat_radio', 'background_position', 'background_image_size', 'mobile_background'], 'on' );
						if ( $( '#customize-control-loginpress_customization-setting_background .attachment-thumb' ).length > 0 ) {
							$( '#customize-control-loginpress_customization-gallery_background' ).hide();
						}
					} // endif; conditions on behalf on themes.
				}
			);
		}
	);

	// Change LoginPress Custom Background that choosen by user.
	wp.customize(
		'loginpress_customization[setting_background]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					let settingBg;
					let mobileBg;
					customizer_bg = change_theme || loginpress_script.login_theme;

					if ( loginpress_find().length === 0 ) {
							$( "<style type='text/css' id='loginpress-customize'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( loginPressVal === '' ) {

						if ( localStorage.loginpress_bg ) {
							localStorage.removeItem( "loginpress_bg" );
						}

						/**
						 * [loginpress_customizer_bg Retrive the Image URL w.r.t theme]
						*
						 * @param  {[string]} customizer_bg [Preset Option]
						 * @return {[URL]} loginpress_bg   [Image URL]
						 */
						loginpress_customizer_bg( customizer_bg );
						if ( $( '#loginpress-gallery .image-select:checked' ).length > 0 && $( '#loginpress-gallery .image-select:checked' ).parent( '.loginpress_gallery_thumbnails' ).index() != 0 ) { // when remove custom background, set selected gallery bg
							loginpress_bg = $( '#loginpress-gallery .image-select:checked' ).val();
							loginpress_bg = 'url(' + loginpress_bg + ')';
						}
						loginpress_find( 'body.login' ).css( '--background-desktop-image', loginpress_bg );
						loginpress_find( 'body.login' ).addClass( get_theme );
						// Check if both setting_background and mobile_background are empty, then update mobile background
						settingBg = wp.customize( 'loginpress_customization[setting_background]' ).get();
						mobileBg  = wp.customize( 'loginpress_customization[mobile_background]' ).get();
						if ( ( ! settingBg || settingBg === '') && ( ! mobileBg || mobileBg === '') ) {
							loginpress_find( 'body.login' ).css( '--background-mobile-image', loginpress_bg );
						}

						// Display the Gallery Control.
						$( '#customize-control-loginpress_customization-gallery_background' ).fadeIn().css( 'display', 'list-item' );

					} else {

						localStorage.setItem( "loginpress_bg", loginPressVal );

						loginpress_find( 'body.login' ).css( '--background-desktop-image', 'url(' + loginPressVal + ')' );
						loginpress_find( 'body.login' ).addClass( get_theme );

						// Check if both setting_background and mobile_background are empty, then update mobile background
						settingBg = wp.customize( 'loginpress_customization[setting_background]' ).get();
						mobileBg  = wp.customize( 'loginpress_customization[mobile_background]' ).get();
						if ( ( ! settingBg || settingBg === '') && ( ! mobileBg || mobileBg === '') ) {
							loginpress_find( 'body.login' ).css( '--background-mobile-image', 'url(' + loginPressVal + ')' );
						}

						// Disable the Gallery Control.
						$( '#customize-control-loginpress_customization-gallery_background' ).fadeOut().css( 'display', 'none' );
					}
				}
			);
		}
	);

	// Change LoginPress Mobile Background Image.
	wp.customize(
		'loginpress_customization[mobile_background]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					let settingBg;
					let mobileBgValue;
					customizer_bg = change_theme || loginpress_script.login_theme;

					if ( loginPressVal === '' ) {

						if ( localStorage.loginpress_bg ) {
							localStorage.removeItem( "loginpress_bg" );
						}

						/**
						 * [loginpress_customizer_bg Retrive the Image URL w.r.t theme]
						*
						 * @param  {[string]} customizer_bg [Preset Option]
						 * @return {[URL]} loginpress_bg   [Image URL]
						 */
						loginpress_customizer_bg( customizer_bg );
						if ( $( '#loginpress-gallery .image-select:checked' ).length > 0 && $( '#loginpress-gallery .image-select:checked' ).parent( '.loginpress_gallery_thumbnails' ).index() != 0 ) { // when remove custom background, set selected gallery bg
							loginpress_bg = $( '#loginpress-gallery .image-select:checked' ).val();
							loginpress_bg = 'url(' + loginpress_bg + ')';
						}

						// Get setting_background value, if it exists use it, otherwise use loginpress_bg
						settingBg     = wp.customize( 'loginpress_customization[setting_background]' ).get();
						mobileBgValue = ( settingBg && settingBg != '' ) ? 'url(' + settingBg + ')' : loginpress_bg;
						loginpress_find( 'body.login' ).css( '--background-mobile-image', mobileBgValue );

						// Display the Gallery Control.
						$( '#customize-control-loginpress_customization-gallery_background' ).fadeIn().css( 'display', 'list-item' );

					} else {

						localStorage.setItem( "loginpress_bg", loginPressVal );

						// Get setting_background value, if it exists use it, otherwise use loginPressVal
						settingBg     = wp.customize( 'loginpress_customization[setting_background]' ).get();
						mobileBgValue = ( loginPressVal && loginPressVal != '' ) ? 'url(' + loginPressVal + ')' : 'url(' + settingBg + ')';
						loginpress_find( 'body.login' ).css( '--background-mobile-image', mobileBgValue );

						// Disable the Gallery Control.
						$( '#customize-control-loginpress_customization-gallery_background' ).fadeOut().css( 'display', 'none' );
					}
				}
			);
		}
	);

	// Change LoginPress Background Image that choosen from Gallery.
	wp.customize(
		'loginpress_customization[gallery_background]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					// Check the theme id.
					customizer_bg = change_theme || loginpress_script.login_theme;

					// Set custom style on customizer.
					if ( loginpress_find().length === 0 ) {
							$( "<style type='text/css' id='loginpress-customize'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( loginpress_script.plugin_url + '/loginpress/img/gallery/img-1.jpg' === loginPressVal ) {

						/**
						 * [loginpress_customizer_bg Retrive the Image URL w.r.t theme]
						*
						 * @param  {[string]} customizer_bg [Preset Option]
						 * @return {[URL]} loginpress_bg   [Image URL]
						 */
						loginpress_customizer_bg( customizer_bg );
						loginpress_find( 'body.login' ).css( '--background-desktop-image', loginpress_bg );

					} else {
						loginpress_find( 'body.login' ).css( '--background-desktop-image', 'url(' + loginPressVal + ')' );
					}
				}
			);
		}
	);

	loginpress_display_control( 'loginpress_customization[footer_display_text]' );
	loginpress_display_control( 'loginpress_customization[back_display_text]' );
	loginpress_display_control( 'loginpress_customization[loginpress_display_bg_video]' );
	loginpress_display_control( 'loginpress_customization[bg_video_medium]' );
	loginpress_display_control( 'loginpress_customization[lp_random_bg_img_check]' );

	// Update the WordPress login logo in real time...
	wp.customize(
		'loginpress_customization[setting_logo]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginpress_find( '#login h1 a' ).css( 'background-image', 'url(' + loginpress_script.admin_url + '/images/wordpress-logo.svg)' );
					} else {
						loginpress_find( '#login h1 a' ).css( 'background-image', 'url(' + loginPressVal + ')' );
						loginpress_find( '.login h1 a.bb-login-title:has(.bs-cs-login-title)' ).css( 'text-indent', '-10000px' );
						if (wp_logo_height === 84) {
							loginpress_find( '.login h1 a.bb-login-title:has(.bs-cs-login-title)' ).css( 'height', wp_logo_height + 'px' );
						}
					}
				}
			);
		}
	);

	// Enable / Disabe WordPress login logo in real time... since 1.1.3
	wp.customize(
		'loginpress_customization[setting_logo_display]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal ) {
							loginpress_find( '#login h1' ).fadeOut();
							$( '#customize-control-loginpress_customization-setting_logo_display' ).nextAll().hide();
							$( '#customize-control-loginpress_customization-customize_login_page_title' ).show();
							$( '#customize-control-loginpress_customization-login_favicon' ).show();
							$( '#customize-control-loginpress_customization-login_page_meta_group' ).show();

					} else {
						loginpress_find( '#login h1' ).fadeIn();
						$( '#customize-control-loginpress_customization-setting_logo_display' ).nextAll().show();
					}
				}
			);
		}
	);

	/**
	 * [loginpress_new_css_property Apply Live JS on WordPress Login Page Logo]
	 *
	 * @param  {[type]} loginpress_customization [Section ID]
	 * @param  {[type]} login                    [Targeted CSS]
	 * @param  {[type]} width                    [Property]
	 * @param  {[type]} px                       [Unit]
	 * @version 6.2.0
	 */

	/**
	 * Sync body.login CSS variables for logo and form width (matches style-login.php).
	 *
	 * @since 6.2.0
	 * @return {void}
	 */
	function loginpress_refresh_layout_css_vars() {
		let $body = loginpress_find( 'body.login' );
		if ( ! $body.length ) {
			return;
		}
		let body = $body[0];
		function getInt( id ) {
			try {
				let v = wp.customize( 'loginpress_customization[' + id + ']' ).get();
				let n = Number.parseInt( v, 10 );
				return Number.isNaN( n ) ? 0 : n;
			} catch ( err ) {
				return 0;
			}
		}
		function setVar( name, pxValue ) {
			if ( pxValue > 0 ) {
				body.style.setProperty( name, pxValue + 'px' );
			} else {
				body.style.removeProperty( name );
			}
		}
		let dw   = getInt( 'customize_logo_width' );
		let dh   = getInt( 'customize_logo_height' );
		let mw   = getInt( 'customize_logo_width_mobile' );
		let mh   = getInt( 'customize_logo_height_mobile' );
		let fw   = getInt( 'customize_form_width' );
		let fwm  = getInt( 'customize_form_width_mobile' );
		// Match style-login.php: applied form width never goes below 200px.
		if ( fw > 0 && fw < 200 ) {
			fw = 200;
		}
		if ( fwm > 0 && fwm < 200 ) {
			fwm = 200;
		}
		let effW = mw > 0 ? mw : dw;
		let effH = mh > 0 ? mh : dh;
		let effF = fwm > 0 ? fwm : fw;
		setVar( '--loginpress-logo-w', dw );
		setVar( '--loginpress-logo-h', dh );
		setVar( '--loginpress-logo-w-sm', effW );
		setVar( '--loginpress-logo-h-sm', effH );
		setVar( '--loginpress-form-mw', fw );
		setVar( '--loginpress-form-mw-sm', effF );
	}

	wp.customize.bind(
		'ready',
		function () {
			loginpress_refresh_layout_css_vars();
			let layoutVarIds = [
				'customize_logo_width',
				'customize_logo_height',
				'customize_logo_width_mobile',
				'customize_logo_height_mobile',
				'customize_form_width',
				'customize_form_width_mobile',
			];
			layoutVarIds.forEach(
				function ( id ) {
					wp.customize(
						'loginpress_customization[' + id + ']',
						function ( value ) {
							value.bind(
								function () {
									loginpress_refresh_layout_css_vars();
								}
							);
						}
					);
				}
			);
			$( '#customize-preview iframe' ).on(
				'load',
				function () {
					loginpress_refresh_layout_css_vars();
				}
			);
		}
	);

	loginpress_new_css_property( 'loginpress_customization[customize_logo_padding]', '#login h1 a', 'margin-bottom', 'px' );
	loginpress_new_css_property( 'loginpress_customization[visibility_icon_color]', '.wp-core-ui #login input[type=checkbox]', 'border-color', '' );
	loginpress_new_css_property( 'loginpress_customization[visibility_icon_color]', '.wp-core-ui #login .dashicons-visibility', 'color', '' );

	loginpress_attr_property( 'loginpress_customization[customize_logo_hover]', '#login h1 a', 'href' );
	loginpress_attr_property( 'loginpress_customization[customize_logo_hover_title]', '#login h1 a', 'title' );

	/**
	 * Whether a value is a color loginpress_sanitize_color() keeps.
	 * Keep in sync with include/loginpress-utilities.php.
	 *
	 * @param {string} color Color value.
	 * @return {boolean}
	 */
	function loginpress_is_valid_color( color ) {
		var args = '[a-z0-9.,%\\s\\/+-]+';

		if ( typeof color !== 'string' ) {
			return false;
		}
		color = color.trim();

		return /^var\(\s*--[a-z0-9_-]+\s*(?:,\s*[#a-z0-9.,%\s\/+-]+)?\)$/i.test( color )
			|| /^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test( color )
			|| new RegExp( '^(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\\(\\s*' + args + '\\)$', 'i' ).test( color )
			|| new RegExp( '^color-mix\\((?:[#a-z0-9.,%\\s\\/+-]|\\(' + args + '\\))+\\)$', 'i' ).test( color )
			|| ( /^[a-z]{3,20}$/i.test( color ) && typeof CSS !== 'undefined' && CSS.supports( 'color', color ) );
	}

	/**
	 * Which surfaces Body Text Color reaches for the current preset. Mirrors css/style-login.php;
	 * keep the preset lists in sync.
	 *
	 * @param {Function} get Reads a loginpress_customization value.
	 * @return {Object}
	 */
	function loginpress_text_surfaces( get ) {
		var light_card = [ 'default1', 'default3', 'default4', 'default6', 'default7', 'default8', 'default10', 'default17' ];
		var light_form = light_card.concat( [ 'minimalist' ] );
		var light_lang = [ 'default3', 'default4', 'default6', 'default7', 'default8', 'default10', 'default17' ];
		var light_page = [ 'default3', 'default6', 'default8', 'default10', 'default17' ];
		var fixed_card = [ 'default6', 'default17' ];
		var preset     = wp.customize( 'customize_presets_settings' ) ? wp.customize( 'customize_presets_settings' ).get() : '';
		preset         = preset || 'default1';
		var page_light = light_page.indexOf( preset ) !== -1;
		var fixed      = fixed_card.indexOf( preset ) !== -1;
		// The form's own background. A transparent form shows what is behind it, so it only counts
		// where that is the (dark) page: not on a light page, nor on a fixed light card.
		var has_surface = true === get( 'setting_form_display_bg' )
			? ! page_light && ! fixed
			: !! ( get( 'form_background_color' ) || get( 'setting_form_background' ) );
		// On a fixed light card the form color paints the form only; the links stay on the card.
		var card_surface   = has_surface && ! fixed;
		var labels_on_page = has_surface || light_form.indexOf( preset ) === -1;
		var links_on_page  = card_surface || light_card.indexOf( preset ) === -1;

		return {
			preset: preset,
			page_light: page_light,
			has_surface: has_surface,
			labels_on_page: labels_on_page,
			links_on_page: links_on_page,
			lang_on_page: card_surface || light_lang.indexOf( preset ) === -1,
			// The dark area labels and inherited text sit on: the whole #login, or only the form.
			scope: links_on_page ? 'body.login #login' : 'body.login #loginform'
		};
	}

	/**
	 * Body text color CSS for the preview. Mirrors the fallbacks in css/style-login.php,
	 * plus label selectors that outweigh a label color the preview printed before it was cleared.
	 *
	 * @return {string}
	 */
	function loginpress_body_text_css() {
		var get = function ( key ) {
			var setting = wp.customize( 'loginpress_customization[' + key + ']' );
			return setting ? setting.get() : '';
		};
		var color = get( 'body_text_color' );

		if ( ! color || ! loginpress_is_valid_color( color ) ) {
			return '';
		}

		var surf          = loginpress_text_surfaces( get );
		var preset        = surf.preset;
		var page_light    = surf.page_light;
		var has_surface   = surf.has_surface;
		var labels_on_page = surf.labels_on_page;
		var links_on_page = surf.links_on_page;
		var selectors     = [];
		var card          = [];
		var extra         = '';

		if ( ! page_light ) {
			selectors.push( 'body.login' );
		}
		if ( surf.lang_on_page ) {
			selectors.push( 'body.login #language-switcher label' );
		}
		if ( labels_on_page ) {
			selectors.push(
				surf.scope,
				surf.scope + ' label',
				'body.login form:not(#language-switcher) label:not([for="rememberme"]):not([for="pw-weak"])'
			);
			if ( ! get( 'remember_me_label_size' ) ) {
				selectors.push( 'body.login form .forgetmenot label' );
			}
		} else {
			card.push( 'body.login #login' );
		}
		if ( links_on_page ) {
			if ( ! get( 'login_footer_color' ) ) {
				selectors.push( 'body.login #nav', 'body.login #nav a' );
			}
			if ( ! get( 'login_back_color' ) ) {
				selectors.push( 'body.login #backtoblog a', 'body.login .privacy-policy-page-link > a.privacy-policy-link' );
			}
		}
		if ( ! get( 'copyright_text_color' ) && get( 'copyright_background_color' ) ) {
			selectors.push( 'body.login .copyRight' );
		} else if ( ! get( 'copyright_text_color' ) ) {
			extra = ':where(body.login .copyRight){color: #3c434a}';
		}
		// With Copyright on, "Powered by" sits on the preset's strip and keeps the preset's colors
		// (the free presets' strip is light #efefef). Without it, it sits on the page.
		var copyright_on  = !! get( 'login_copy_right_display' );
		var love_on_strip = copyright_on && ! get( 'copyright_background_color' );
		var love_on_light = [ 'default6', 'default10', 'default17' ].indexOf( preset ) !== -1
			|| ( 'left' === get( 'show_love_position' ) && [ 'default3', 'default8' ].indexOf( preset ) !== -1 );
		if ( ! get( 'show_love_text_color' ) ) {
			if ( copyright_on ? ! love_on_strip : ! love_on_light ) {
				selectors.push( 'body.login .loginpress-show-love', 'body.login .loginpress-show-love a' );
			} else if ( love_on_strip && [ 'default1', 'minimalist' ].indexOf( preset ) !== -1 ) {
				extra += ':where(body.login .loginpress-show-love){color: #222}:where(body.login .loginpress-show-love a){color: #263466}';
			}
		}
		if ( ! get( 'message_text_color' ) && ! get( 'message_background_color' ) ) {
			card.push( 'body.login .message', 'body.login .success', 'body.login .custom-message' );
		}
		if ( ! get( 'error_text_color' ) && ! get( 'error_background_color' ) ) {
			card.push( 'body.login #login_error', 'body.login .notice-error' );
		}
		if ( ! get( 'warning_text_color' ) && ! get( 'warning_background_color' ) ) {
			card.push( 'body.login .notice-warning' );
		}

		return ( selectors.length ? selectors.join( ', ' ) + '{color: ' + color + '}' : '' )
			+ ( card.length ? card.join( ', ' ) + '{color: #3c434a}' : '' )
			+ extra;
	}

	// Live Body text color change. Also re-run when a setting it falls back from changes or is cleared.
	[
		'body_text_color', 'textfield_label_color', 'remember_me_label_size', 'login_footer_color', 'login_back_color',
		'copyright_text_color', 'copyright_background_color', 'login_copy_right_display', 'show_love_text_color', 'show_love_position', 'setting_form_display_bg',
		'form_background_color', 'setting_form_background', 'message_text_color', 'message_background_color',
		'error_text_color', 'error_background_color', 'warning_text_color', 'warning_background_color'
	].forEach(
		function ( key ) {
			wp.customize(
				'loginpress_customization[' + key + ']',
				function ( value ) {
					value.bind(
						function () {
							if ( loginpress_find( '#loginpress-iframe-body-text' ).length === 0 ) {
								$( "<style type='text/css' id='loginpress-iframe-body-text'></style>" ).appendTo( loginpress_find( 'head' ) );
							}

							loginpress_find( '#loginpress-iframe-body-text' ).text( loginpress_body_text_css() );
						}
					);
				}
			);
		}
	);

	// Live Background color change.
	wp.customize(
		'loginpress_customization[setting_background_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					customizer_bg = change_theme || loginpress_script.login_theme;

					if ( loginpress_find( '#loginpress-iframe-bgColor' ).length === 0 ) {
							$( "<style type='text/css' id='loginpress-iframe-bgColor'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( loginPressVal === '' ) {

						if ( 'default6' === customizer_bg || 'default10' === customizer_bg ) {
							loginpress_find( '#loginpress-iframe-bgColor' ).html( "#login::after{background-color: #f1f1f1}" );
						} else if ( 'default17' === customizer_bg ) {
							loginpress_find( '#login' ).css( "background-color" , "'#f1f1f1'" );
						} else if ( 'default8' === customizer_bg ) {
							loginpress_find( '#loginpress-iframe-bgColor' ).html( "body.login::after{background-color: #f1f1f1}" );
						} else {
							loginpress_find( 'body.login' ).css( "background-color", "#f1f1f1" );
						}
					} else if ( 'default6' === customizer_bg || 'default10' === customizer_bg ) {
						loginpress_find( '#loginpress-iframe-bgColor' ).html( "#login::after{background-color: " + loginPressVal + "}" );
					} else if ( 'default17' === customizer_bg ) {
						loginpress_find( '#login' ).css( "background-color" , loginPressVal );
					} else if ( 'default8' === customizer_bg ) {
						loginpress_find( '#loginpress-iframe-bgColor' ).html( "body.login::after{background-color: " + loginPressVal + "}" );
					} else {
						loginpress_find( 'body.login' ).css( "background-color", loginPressVal );
					}
				}
			);
		}
	);

	// Live Background Repeat change.
	wp.customize(
		'loginpress_customization[background_repeat_radio]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					customizer_bg = change_theme || loginpress_script.login_theme;

					if ( loginpress_find( '#loginpress-scbg-repeat' ).length === 0 ) {
						$( "<style type='text/css' id='loginpress-scbg-repeat'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( loginPressVal != '' ) {

						if ( 'default6' === customizer_bg || 'default10' === customizer_bg ) {
							loginpress_find( '#loginpress-scbg-repeat' ).html( "#login::after{background-repeat: " + loginPressVal + "}" );
						} else if ( 'default17' === customizer_bg ) {
							loginpress_find( '#login' ).css( "background-repeat" , loginPressVal );
						} else if ( 'default8' === customizer_bg ) {
							loginpress_find( '#loginpress-scbg-repeat' ).html( "body.login::after{background-repeat: " + loginPressVal + "}" );
						} else {
							loginpress_find( 'body.login' ).css( "background-repeat", loginPressVal );
						}

					}
				}
			);
		}
	);

	// Live Background Image Size Change.
	wp.customize(
		'loginpress_customization[background_image_size]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					customizer_bg = change_theme || loginpress_script.login_theme;

					if ( loginpress_find( '#loginpress-scbg-size' ).length === 0 ) {
							$( "<style type='text/css' id='loginpress-scbg-size'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( loginPressVal != '' ) {

						if ( 'default6' === customizer_bg || 'default10' === customizer_bg ) {
							loginpress_find( '#loginpress-scbg-size' ).html( "#login::after{background-size: " + loginPressVal + "}" );
						} else if ( 'default17' === customizer_bg ) {
							loginpress_find( '#login' ).css( "background-size" , loginPressVal );
						} else if ( 'default8' === customizer_bg ) {
							loginpress_find( '#loginpress-scbg-size' ).html( "body.login::after{background-size: " + loginPressVal + "}" );
						} else {
							loginpress_find( 'body.login' ).css( "background-size", loginPressVal );
						}

					}
				}
			);
		}
	);

	// Live Background Position Change.
	// @version 1.1.21
	wp.customize(
		'loginpress_customization[background_position]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					customizer_bg = change_theme || loginpress_script.login_theme;
					loginPressVal = loginPressVal.replaceAll( "-", " " );

					if ( loginpress_find( '#loginpress-scbg-position' ).length === 0 ) {
							$( "<style type='text/css' id='loginpress-scbg-position'></style>" ).appendTo( loginpress_find( 'head' ) );
					}

					if ( loginPressVal != '' ) {

						if ( 'default6' === customizer_bg || 'default10' === customizer_bg ) {
							loginpress_find( '#loginpress-scbg-position' ).html( "#login::after{background-position: " + loginPressVal + "}" );
						} else if ( 'default17' === customizer_bg ) {
							loginpress_find( '#login' ).css( "background-position" , loginPressVal );
						} else if ( 'default8' === customizer_bg ) {
							loginpress_find( '#loginpress-scbg-position' ).html( "body.login::after{background-position: " + loginPressVal + "}" );
						} else {
							loginpress_find( 'body.login' ).css( "background-position", loginPressVal );
						}

					}
				}
			);
		}
	);

	loginpress_background_img( 'loginpress_customization[setting_form_background]', '#loginform' );

	loginpress_new_css_property( 'loginpress_customization[customize_form_height]', '#loginform', 'min-height', 'px' );
	loginpress_css_property( 'loginpress_customization[customize_form_padding]', '#loginform', 'padding' );
	loginpress_css_property( 'loginpress_customization[customize_form_border]', '#loginform', 'border' );

	loginpress_new_input_property( 'loginpress_customization[textfield_width]', 'width', '%' );
	loginpress_input_property( 'loginpress_customization[textfield_margin]', 'margin' );
	loginpress_input_property( 'loginpress_customization[textfield_background_color]', 'background' );
	loginpress_input_property( 'loginpress_customization[textfield_color]', 'color' );

	loginpress_css_property( 'loginpress_customization[form_background_color]', '#loginform, #login', 'background-color', '#FFF' );
	// Cleared: drop the inline color so the label falls back like on the front end (Body Text Color or the preset).
	loginpress_css_property( 'loginpress_customization[textfield_label_color]', '.login form:not(#language-switcher) label:not([for="rememberme"]):not([for="pw-weak"])', 'color', '' );
	loginpress_css_property( 'loginpress_customization[remember_me_label_size]', '.login label[for="rememberme"]', 'color', '' );

	loginpress_css_property( 'loginpress_customization[background_video_object]', 'body.login #loginpress_video-background', 'object-fit', 'contain' );
	loginpress_css_property( 'loginpress_customization[video_obj_position]', 'body.login #loginpress_video-background', 'object-position', '50% 50%' );

	loginpress_new_css_property( 'loginpress_customization[textfield_radius]', '#loginform input[type="text"], #loginform input[type="password"], #registerform input[type="text"], #registerform input[type="password"], #registerform input[type="number"], #registerform input[type="email"], #lostpasswordform input[type="text"]', 'border-radius', 'px' );

	loginpress_shadow_property( 'loginpress_customization[textfield_shadow]', '#loginform input[type="text"], #loginform input[type="password"], #registerform input[type="text"], #registerform input[type="password"], #registerform input[type="number"], #registerform input[type="email"], #lostpasswordform input[type="text"]', 'box-shadow', 'px' );
	loginpress_shadow_opacity_property( 'loginpress_customization[textfield_shadow_opacity]', '#loginform input[type="text"], #loginform input[type="password"], #registerform input[type="text"], #registerform input[type="password"], #registerform input[type="number"], #registerform input[type="email"], #lostpasswordform input[type="text"]', 'box-shadow', 'px' );

	loginpress_background_img( 'loginpress_customization[forget_form_background]', '.login-action-lostpassword #login' );
	loginpress_css_property( 'loginpress_customization[forget_form_background_color]', '.login-action-lostpassword #login', 'background-color' );

	loginpress_new_css_property( 'loginpress_customization[customize_form_radius]', '#login', 'border-radius', 'px' );
	loginpress_shadow_property( 'loginpress_customization[customize_form_shadow]', '#login', 'box-shadow', 'px' );
	loginpress_shadow_opacity_property( 'loginpress_customization[customize_form_opacity]', '#login', 'box-shadow', 'px' );

	// Buttons starts.
	// Update the login form button background in real time...
	let loginPressBtnClr;
	let loginPressBtnHvr;
	wp.customize(
		'loginpress_customization[custom_button_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {

							loginPressBtnClr = undefined;
							loginpress_find( '.wp-core-ui #login  .button-primary' ).css( 'background', '' );
							loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
								'mouseover',
								function () {
									if ( loginPressBtnHvr !== undefined || loginPressBtnHvr === null ) {
										$( this ).css( 'background', loginPressBtnHvr );
									} else {
										$( this ).css( 'background', '' );
									}
								}
							).on(
								'mouseleave',
								function () {
									$( this ).css( 'background', '' );
								}
							);

					} else {

						loginpress_find( '.wp-core-ui #login .button-primary' ).css( 'background', loginPressVal );
						loginPressBtnClr = loginPressVal;

						loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
							'mouseover',
							function () {
								if ( loginPressBtnHvr !== undefined || loginPressBtnHvr === null ) {
											$( this ).css( 'background', loginPressBtnHvr );
								} else {
											$( this ).css( 'background', '' );
								}
							}
						).on(
							'mouseleave',
							function () {
								$( this ).css( 'background', loginPressVal );
							}
						);
					}
				}
			);
		}
	);

	let loginPressBtnBrdrClr;
	// Update the login form button border-color in real time...
	wp.customize(
		'loginpress_customization[button_border_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginpress_find( '.wp-core-ui #login  .button-primary' ).css( 'border-color', '' );
					} else {
						loginpress_find( '.wp-core-ui #login  .button-primary' ).css( 'border-color', loginPressVal );
						loginPressBtnBrdrClr = loginPressVal;
					}
				}
			);
		}
	);

	// Update the login form button border-color in real time...
	wp.customize(
		'loginpress_customization[button_hover_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginPressBtnHvr = undefined;
							loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
								'mouseover',
								function () {
									$( this ).css( 'background', '' );
								}
							).on(
								'mouseleave',
								function () {
									if ( loginPressBtnClr !== undefined || loginPressBtnClr === null ) {
												$( this ).css( 'background', loginPressBtnClr );
									} else {
											$( this ).css( 'background', '' );
									}
								}
							);
					} else {
						loginPressBtnHvr = loginPressVal;
						loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
							'mouseover',
							function () {
								$( this ).css( 'background', loginPressVal );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressBtnClr !== undefined || loginPressBtnClr === null ) {
											$( this ).css( 'background', loginPressBtnClr );
								} else {
											$( this ).css( 'background', '' );
								}
							}
						);
					}
				}
			);
		}
	);

	// Update the login form button border-color in real time...
	wp.customize(
		'loginpress_customization[button_hover_border]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginpress_find( '.wp-core-ui #login  .button-primary' ).css( 'border-color', '' );
					} else {
						loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
							'mouseover',
							function () {
								$( this ).css( 'border-color', loginPressVal );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressBtnBrdrClr !== undefined || loginPressBtnBrdrClr === null ) {
											$( this ).css( 'border-color', loginPressBtnBrdrClr );
								} else {
											$( this ).css( 'border-color', '' );
								}
							}
						);
					}
				}
			);
		}
	);

	let loginPressBtnTxtClr;
	let loginPressBtnTxtHvr;
	// Update the login form button text color on hover in real time...
	wp.customize(
		'loginpress_customization[button_hover_text_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginPressBtnTxtHvr = undefined;
							loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
								'mouseover',
								function () {
									$( this ).css( 'color', loginPressVal );
								}
							).on(
								'mouseleave',
								function () {
									if ( loginPressBtnTxtClr !== undefined || loginPressBtnTxtClr === null ) {
												$( this ).css( 'color', loginPressBtnTxtClr );
									} else {
											$( this ).css( 'color', '' );
									}
								}
							);
					} else {
						loginPressBtnTxtHvr = loginPressVal;
						loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
							'mouseover',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressBtnTxtClr !== undefined || loginPressBtnTxtClr === null ) {
											$( this ).css( 'color', loginPressBtnTxtClr );
								} else {
											$( this ).css( 'color', '' );
								}
							}
						);
					}
				}
			);
		}
	);

	// Update the login form button border-color in real time...
	wp.customize(
		'loginpress_customization[custom_button_shadow]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginpress_find( '.wp-core-ui #login .button-primary' ).css( 'box-shadow', '' );
					} else {
						loginpress_find( '.wp-core-ui #login .button-primary' ).css( 'box-shadow', loginPressVal );
					}
				}
			);
		}
	);

	// Update the login form button text color in real time...
	wp.customize(
		'loginpress_customization[button_text_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginPressBtnTxtClr = undefined;
							loginpress_find( '.wp-core-ui #login .button-primary' ).css( 'color', '' );
					} else {
						loginpress_find( '.wp-core-ui #login .button-primary' ).css( 'color', loginPressVal );

						loginpress_find( '.wp-core-ui #login  .button-primary' ).on(
							'mouseover',
							function () {
								if ( loginPressBtnTxtHvr !== undefined || loginPressBtnTxtHvr === null ) {
											$( this ).css( 'color', loginPressBtnTxtHvr );
								} else {
											$( this ).css( 'color', '' );
								}
							}
						).on(
							'mouseleave',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						);
						loginPressBtnTxtClr = loginPressVal;
					}
				}
			);
		}
	);

	/**
	 * WordPress Login Form Label Change.
	 *
	 * @since 1.1.3
	 */
	loginpress_change_form_label( 'loginpress_customization[form_username_label]', '.login label[for="user_login"] span' );
	loginpress_change_form_label( 'loginpress_customization[form_password_label]', '.login label[for="user_pass"] span' );

	/**
	 * WordPress Login Page Footer Message.
	 */
	loginpress_css_property( 'loginpress_customization[login_footer_text_decoration]', '.login #nav a', 'text-decoration' );

	/**
	 * Update the footer text of the lost password.
	 *
	 * @since 3.0.0
	 */
	wp.customize(
		'loginpress_customization[login_footer_text]',
		function (value) {
			value.bind(
				function () {
					if (loginpress_find( '.wp-login-lost-password' ).length === 0) {
						loginpress_change_form_label( 'loginpress_customization[login_footer_text]', '.login #nav a:last-child' );
					} else {
						loginpress_change_form_label( 'loginpress_customization[login_footer_text]', '.wp-login-lost-password' );
					}
				}
			);

		}
	);

	let loginPressFtrClr;
	let loginPressFtrHvr;
	// Update the login form button border-color in real time...
	wp.customize(
		'loginpress_customization[login_footer_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					if ( loginPressVal === '' ) {
							loginPressFtrHvr = '';
							loginPressFtrClr = '';
							loginpress_find( '.login #nav a, .login #nav' ).css( 'color', '' );
							loginpress_find( '.login #nav a, .login #nav' ).on(
								'mouseover',
								function () {
									if ( loginPressFtrHvr !== undefined || loginPressFtrHvr === null ) {
										$( this ).css( 'color', loginPressFtrHvr );
									} else {
										$( this ).css( 'color', '' );
									}
								}
							).on(
								'mouseleave',
								function () {
									$( this ).css( 'color', '' );
								}
							);
					} else {
						loginPressFtrClr = loginPressVal;
						loginpress_find( '.login #nav a, .login #nav' ).css( 'color', loginPressVal );
						loginpress_find( '.login #nav a, .login #nav' ).on(
							'mouseover',
							function () {
								if ( loginPressFtrHvr !== undefined || loginPressFtrHvr === null ) {
											$( this ).css( 'color', loginPressFtrHvr );
								} else {
											$( this ).css( 'color', '' );
								}
							}
						).on(
							'mouseleave',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						);
					}
				}
			);
		}
	);

	// Update the login form button border-color in real time...
	wp.customize(
		'loginpress_customization[login_footer_color_hover]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					if ( loginPressVal === '' ) {
						loginPressFtrClr = '';
							loginpress_find( '.login #nav a' ).css( 'color', '' );
							loginpress_find( '.login #nav a' ).on(
								'mouseover',
								function () {
									$( this ).css( 'color', '' );
								}
							).on(
								'mouseleave',
								function () {
									if ( loginPressFtrClr !== undefined || loginPressFtrClr === null ) {
												$( this ).css( 'color', loginPressFtrClr );
									} else {
											$( this ).css( 'color', '' );
									}
								}
							);
					} else {
						loginPressFtrHvr = loginPressVal;
						loginpress_find( '.login #nav a' ).on(
							'mouseover',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressFtrClr !== undefined || loginPressFtrClr === null ) {
											$( this ).css( 'color', loginPressFtrClr );
								} else {
											$( this ).css( 'color', '' );
								}
							}
						);
					}
				}
			);
		}
	);

	loginpress_new_css_property( 'loginpress_customization[login_footer_font_size]', '.login #nav a.wp-login-register', 'font-size', 'px' );
	loginpress_new_css_property( 'loginpress_customization[login_footer_font_size]', '.login #nav a.wp-login-lost-password', 'font-size', 'px' );
	loginpress_new_css_property( 'loginpress_customization[customize_form_label]', '.login form:not(#language-switcher) label:not([for="rememberme"]):not([for="pw-weak"])', 'font-size', 'px' );
	loginpress_new_css_property( 'loginpress_customization[remember_me_font_size]', '.login form .forgetmenot label', 'font-size', 'px' );
	loginpress_css_property( 'loginpress_customization[login_footer_bg_color]', '.login #nav', 'background-color', 'transparent' );
	loginpress_css_property( 'loginpress_customization[back_display_text]', '.login #backtoblog', 'display' );
	loginpress_css_property( 'loginpress_customization[login_back_text_decoration]', '.login #backtoblog a', 'text-decoration' );

	let loginPressFtrBackClr;
	let loginPressFtrBackHvr;
	/**
	 * Change LoginPress 'Back to Blog(link)' color live.
	 */
	wp.customize(
		'loginpress_customization[login_back_color]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {

					if ( loginPressVal === '' ) {
							loginPressFtrBackClr = '';
						loginpress_find( '.login #backtoblog a' ).css( 'color', '' );
						loginpress_find( '.login #backtoblog a' ).on(
							'mouseover',
							function () {
								if ( loginPressFtrBackHvr !== undefined || loginPressFtrBackHvr === null ) {
									$( this ).css( 'color', loginPressFtrBackHvr );
								} else {
									$( this ).css( 'color', '' );
								}
							}
						).on(
							'mouseleave',
							function () {
								$( this ).css( 'color', '' );
							}
						);
					} else {
						loginPressFtrBackClr = loginPressVal;
						loginpress_find( '.login #backtoblog a' ).css( 'color', loginPressVal );
						loginpress_find( '.login #backtoblog a' ).on(
							'mouseover',
							function () {
								if ( loginPressFtrBackHvr !== undefined || loginPressFtrBackHvr === null ) {
									$( this ).css( 'color', loginPressFtrBackHvr );
								} else {
									$( this ).css( 'color', '' );
								}
							}
						).on(
							'mouseleave',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						);
					}
				}
			);
		}
	);

	/**
	 * Change LoginPress 'Button' CSS. Since 1.1.3
	 */
	loginpress_new_css_property( 'loginpress_customization[login_button_size]', '.login form p input[type="submit"]', 'width', '%' );
	loginpress_new_css_property( 'loginpress_customization[login_button_top]', '.wp-core-ui .button-group.button-large .button, .wp-core-ui .button.button-large', 'padding-top', 'px' );
	loginpress_new_css_property( 'loginpress_customization[login_button_bottom]', '.wp-core-ui .button-group.button-large .button, .wp-core-ui .button.button-large', 'padding-bottom', 'px' );
	loginpress_new_css_property( 'loginpress_customization[login_button_radius]', '.login form p input[type="submit"]', 'border-radius', 'px' );
	loginpress_shadow_property( 'loginpress_customization[login_button_shadow]', '.login form p input[type="submit"]', 'box-shadow', 'px' );
	loginpress_shadow_opacity_property( 'loginpress_customization[login_button_shadow_opacity]', '.login form p input[type="submit"]', 'box-shadow', 'px' );
	loginpress_css_property_imp( 'loginpress_customization[login_button_text_size]', '.login form p input[type="submit"]', 'font-size', 'px' );

	/**
	 * function for change LoginPress CSS in real time with !important...
	 *
	 * @param  string setting  [Name of the setting]
	 * @param  string target   [Targeted CSS class/ID]
	 * @param  string property [CSS property]
	 * @param  string suffix   [unit value]
	 *
	 * @return string          [CSS property in real time]
	 * @since 1.4.6
	 */
	function loginpress_css_property_imp( setting, target, property, suffix ) {
		// Update the login logo width in real time...
		wp.customize(
			setting,
			function ( value ) {
				value.bind(
					function ( loginPressVal ) {

						if ( loginPressVal === '' ) {
							loginpress_find( target ).css( property, '' );
						} else {
							loginpress_find( target ).each(
								function () {
									this.style.setProperty( property, loginPressVal + suffix, 'important' );
								}
							);
						}
					}
				);
			}
		);
	}

	/**
	 * Change LoginPress 'Back to Blog(link)' hover color live.
	 */
	wp.customize(
		'loginpress_customization[login_back_color_hover]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {

					if ( loginPressVal === '' ) {

							loginPressFtrBackHvr = '';
							loginpress_find( '.login #backtoblog a' ).css( 'color', '' );
							loginpress_find( '.login #backtoblog a' ).on(
								'mouseover',
								function () {
									$( this ).css( 'color', '' );
								}
							).on(
								'mouseleave',
								function () {
									if ( loginPressFtrBackClr !== undefined || loginPressFtrBackClr === null ) {
												$( this ).css( 'color', loginPressFtrBackClr );
									} else {
											$( this ).css( 'color', '' );
									}
								}
							);

					} else {

						loginPressFtrBackHvr = loginPressVal;
						loginpress_find( '.login #backtoblog a' ).on(
							'mouseover',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressFtrBackClr !== undefined || loginPressFtrBackClr === null ) {
											$( this ).css( 'color', loginPressFtrBackClr );
								} else {
											$( this ).css( 'color', '' );
								}
							}
						);

					}
				}
			);
		}
	);

	/**
	 * WordPress Login Page Footer Style.
	 *
	 * @version 6.2.0
	 */
	loginpress_new_css_property( 'loginpress_customization[login_back_font_size]', '.login #backtoblog a', 'font-size', 'px' );
	loginpress_css_property( 'loginpress_customization[login_back_font_size]', '.login #backtoblog a', 'font-size' );
	loginpress_css_property( 'loginpress_customization[login_back_bg_color]', '.login #backtoblog', 'background-color', 'transparent' );
	loginpress_css_property( 'loginpress_customization[show_love_text_color]', '.loginpress-show-love, .loginpress-show-love a', 'color', '' );
	loginpress_footer_text_message( 'loginpress_customization[login_footer_copy_right]', '.copyRight' );

	/**
	* WordPress Login Page Error Messages.
	*/
	loginpress_text_message( 'loginpress_customization[incorrect_username]', '#login_error' );
	loginpress_text_message( 'loginpress_customization[incorrect_password]', '#login_error' );
	loginpress_text_message( 'loginpress_customization[empty_username]', '#login_error' );
	loginpress_text_message( 'loginpress_customization[empty_password]', '#login_error' );
	loginpress_text_message( 'loginpress_customization[invalid_email]', '#login_error' );
	loginpress_text_message( 'loginpress_customization[empty_email]', '#login_error' );
	loginpress_text_message( 'loginpress_customization[invalidcombo_message]', '#login_error' );

	/**
	 * WordPress Login Page Welcome Messages.
	 */
	loginpress_text_message( 'loginpress_customization[lostpwd_welcome_message]', '.login-action-lostpassword .custom-message' );
	loginpress_text_message( 'loginpress_customization[welcome_message]', '.login-action-login .custom-message' );
	loginpress_text_message( 'loginpress_customization[register_welcome_message]', '.login-action-register .custom-message' );
	loginpress_text_message( 'loginpress_customization[logout_message]', '.login .message, .login .success, .login .custom-message' );

	/**
	* WordPress Login Page Welcome Messages Style.
	*/
	loginpress_css_property( 'loginpress_customization[message_background_border]', '.login .message, .login .success, .login .custom-message', 'border', '' );
	loginpress_css_property( 'loginpress_customization[message_background_color]', '.login .message, .login .success, .login .custom-message', 'background-color' );
	loginpress_css_property( 'loginpress_customization[message_text_color]', '.login .message, .login .success, .login .custom-message, .login .message a, .login .success a, .login .custom-message a', 'color', '' );

	/**
	 * WordPress Login Page Error and Warning Messages Style.
	 */
	loginpress_css_property( 'loginpress_customization[error_background_color]', '.login #login_error, .login .notice-error', 'background-color', '' );
	loginpress_css_property( 'loginpress_customization[error_text_color]', '.login #login_error, .login .notice-error, .login #login_error a, .login .notice-error a', 'color', '' );
	loginpress_css_property( 'loginpress_customization[error_border_color]', '.login #login_error, .login .notice-error', 'border-inline-start-color', '' );
	loginpress_css_property( 'loginpress_customization[warning_border_color]', '.login .notice-warning', 'border-inline-start-color', '' );

	// Info / welcome border color. Like css/style-login.php, "Message Field Border" (a full border) wins over it.
	var loginpress_message_border_color = function () {
		setTimeout(
			function () {
				var border = wp.customize( 'loginpress_customization[message_background_border]' ).get();
				var color  = wp.customize( 'loginpress_customization[message_border_color]' ).get();

				loginpress_find( '.login .message, .login .success, .login .custom-message' ).css(
					'border-inline-start-color',
					! border && color && loginpress_is_valid_color( color ) ? color : ''
				);
			}
		);
	};
	[ 'message_border_color', 'message_background_border' ].forEach(
		function ( key ) {
			wp.customize(
				'loginpress_customization[' + key + ']',
				function ( value ) {
					value.bind( loginpress_message_border_color );
				}
			);
		}
	);
	loginpress_css_property( 'loginpress_customization[warning_background_color]', '.login .notice-warning', 'background-color', '' );
	loginpress_css_property( 'loginpress_customization[warning_text_color]', '.login .notice-warning, .login .notice-warning a', 'color', '' );

	/**
	 * Show sample error and warning boxes in the preview while the Error Messages
	 * section is open: the preview hides core errors, so the colors above would
	 * have nothing to style. The samples are only added to the preview iframe.
	 *
	 * @param {boolean} show Whether to show the samples.
	 */
	function loginpress_message_samples( show ) {
		var strings = ( globalThis.loginpress_script && loginpress_script.translated_strings ) || {};
		var form    = loginpress_find( '#login form' ).first();
		var samples = '';
		var get     = function ( key ) {
			return wp.customize( 'loginpress_customization[' + key + ']' ).get();
		};

		loginpress_find( '.loginpress-preview-sample' ).remove();

		if ( ! show || ! form.length ) {
			return;
		}

		if ( loginpress_find( '#login_error, .notice-error' ).length === 0 && strings.sample_error ) {
			samples += '<div id="login_error" class="notice notice-error loginpress-preview-sample"><p>' + strings.sample_error + '</p></div>';
		}
		if ( loginpress_find( '.notice-warning' ).length === 0 && strings.sample_warning ) {
			samples += '<div class="notice notice-warning loginpress-preview-sample"><p>' + strings.sample_warning + '</p></div>';
		}
		form.before( samples );

		// Unpublished colors are applied inline, as the bindings above do.
		var error   = loginpress_find( '.loginpress-preview-sample.notice-error' );
		var warning = loginpress_find( '.loginpress-preview-sample.notice-warning' );
		if ( get( 'error_background_color' ) ) {
			error.css( 'background-color', get( 'error_background_color' ) );
		}
		if ( get( 'error_text_color' ) ) {
			error.add( error.find( 'a' ) ).css( 'color', get( 'error_text_color' ) );
		}
		if ( get( 'error_border_color' ) ) {
			error.css( 'border-inline-start-color', get( 'error_border_color' ) );
		}
		if ( get( 'warning_background_color' ) ) {
			warning.css( 'background-color', get( 'warning_background_color' ) );
		}
		if ( get( 'warning_text_color' ) ) {
			warning.add( warning.find( 'a' ) ).css( 'color', get( 'warning_text_color' ) );
		}
		if ( get( 'warning_border_color' ) ) {
			warning.css( 'border-inline-start-color', get( 'warning_border_color' ) );
		}
	}

	/**
	 * Resolve a CSS color to [ r, g, b, a ] through the browser, or null.
	 * Colors the browser does not return as rgb()/rgba() (e.g. var()) are skipped.
	 *
	 * @param {string} color CSS color.
	 * @return {Array|null}
	 */
	function loginpress_color_rgba( color ) {
		var probe = document.createElement( 'span' );
		var parts;

		probe.style.color = color;
		if ( ! probe.style.color ) {
			return null;
		}
		document.body.appendChild( probe );
		parts = getComputedStyle( probe ).color.match( /^rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?\)$/ );
		probe.remove();

		return parts ? [ +parts[1], +parts[2], +parts[3], parts[4] === undefined ? 1 : +parts[4] ] : null;
	}

	/**
	 * WCAG contrast ratio of a text color on a background color, or null when unknown.
	 * A see-through background is blended over white, the default card color.
	 *
	 * @param {string} text       Text color.
	 * @param {string} background Background color.
	 * @return {number|null}
	 */
	function loginpress_contrast_ratio( text, background ) {
		var fg = loginpress_color_rgba( text );
		var bg = loginpress_color_rgba( background );
		var luminance = function ( rgb ) {
			var c = rgb.map(
				function ( v ) {
					v /= 255;
					return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
				}
			);
			return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
		};
		var blend = function ( top, under ) {
			return [ 0, 1, 2 ].map(
				function ( i ) {
					return top[ i ] * top[3] + under[ i ] * ( 1 - top[3] );
				}
			);
		};

		if ( ! fg || ! bg ) {
			return null;
		}
		bg = blend( bg, [ 255, 255, 255 ] );
		fg = blend( fg, bg );

		var light = Math.max( luminance( fg ), luminance( bg ) );
		var dark  = Math.min( luminance( fg ), luminance( bg ) );

		return ( light + 0.05 ) / ( dark + 0.05 );
	}

	/**
	 * Warn on the message color controls when a box's text and background fail WCAG AA.
	 * Text and background fall back the way css/style-login.php prints them.
	 */
	function loginpress_message_contrast() {
		var raw = function ( key ) {
			var setting = wp.customize( 'loginpress_customization[' + key + ']' );
			return setting ? setting.get() : '';
		};
		var get = function ( key ) {
			var val = raw( key );
			return val && loginpress_is_valid_color( val ) ? val : '';
		};
		// Text color a box inherits (from #login) when it has its own background and no text color.
		var surf_m    = loginpress_text_surfaces( raw );
		var on_page   = surf_m.labels_on_page && surf_m.links_on_page;
		var inherited = get( 'body_text_color' ) && on_page ? get( 'body_text_color' ) : '#3c434a';
		var strings   = ( globalThis.loginpress_script && loginpress_script.translated_strings ) || {};
		var boxes     = [
			[ 'message_text_color', 'message_background_color' ],
			[ 'error_text_color', 'error_background_color' ],
			[ 'warning_text_color', 'warning_background_color' ]
		];

		boxes.forEach(
			function ( keys ) {
				var text  = get( keys[0] );
				var bg    = get( keys[1] );
				// Nothing set: the default box colors, which pass.
				var ratio = ( text || bg ) ? loginpress_contrast_ratio( text || inherited, bg || '#fff' ) : null;
				var low   = null !== ratio && ratio < 4.5;

				keys.forEach(
					function ( key ) {
						var control = wp.customize.control( 'loginpress_customization[' + key + ']' );
						if ( ! control ) {
							return;
						}
						if ( low && strings.low_contrast ) {
							control.notifications.add(
								new wp.customize.Notification(
									'loginpress_low_contrast',
									{
										type: 'warning',
										message: strings.low_contrast.replace( '%s', ( Math.floor( ratio * 100 ) / 100 ).toString() )
									}
								)
							);
						} else {
							control.notifications.remove( 'loginpress_low_contrast' );
						}
					}
				);
			}
		);
	}

	wp.customize.bind(
		'ready',
		function () {
			[
				'message_text_color', 'message_background_color', 'error_text_color', 'error_background_color',
				'warning_text_color', 'warning_background_color', 'body_text_color', 'form_background_color',
				'setting_form_background', 'setting_form_display_bg'
			].forEach(
				function ( key ) {
					var setting = wp.customize( 'loginpress_customization[' + key + ']' );
					if ( setting ) {
						setting.bind( loginpress_message_contrast );
					}
				}
			);
			loginpress_message_contrast();
		}
	);

	wp.customize.section(
		'section_error',
		function ( section ) {
			// Deferred: during a refresh the old iframe stays in the DOM until the new one loads.
			var refresh_samples = function () {
				setTimeout(
					function () {
						loginpress_message_samples( section.expanded() );
					},
					300
				);
			};
			var watch_iframe    = function ( iframe ) {
				iframe.addEventListener( 'load', refresh_samples );
				if ( iframe.contentDocument && 'complete' === iframe.contentDocument.readyState ) {
					refresh_samples();
				}
			};
			var container       = document.getElementById( 'customize-preview' );

			section.expanded.bind( loginpress_message_samples );
			// The section can open (deep link) before the preview loads, and a full preview
			// refresh swaps the iframe. The previewer's 'ready' event doesn't fire for the
			// login page preview, so watch the iframes directly.
			if ( container ) {
				container.querySelectorAll( 'iframe' ).forEach( watch_iframe );
				new MutationObserver(
					function ( mutations ) {
						mutations.forEach(
							function ( mutation ) {
								mutation.addedNodes.forEach(
									function ( node ) {
										if ( 'IFRAME' === node.nodeName ) {
											watch_iframe( node );
										}
									}
								);
							}
						);
					}
				).observe( container, { childList: true } );
			}
		}
	);

	/**
	 * Enable / Disable LoginPress Footer link.
	 */
	wp.customize(
		'loginpress_customization[loginpress_show_love]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {

					if ( ! loginPressVal ) {

							loginpress_find( '.loginpress-show-love' ).fadeOut().hide();
							$( '#customize-control-loginpress_customization-loginpress_show_love' ).nextAll().hide();

					} else {

						if (loginpress_find( '.loginpress-show-love' ).length === 0) {
							$( '<div class="loginpress-show-love">Powered by: <a href="https://wpbrigade.com" target="_blank">LoginPress</a></div>' ).insertBefore( $( '#customize-preview iframe' ).contents().find( '.footer-wrapper' ) );
						}

						loginpress_find( '.loginpress-show-love' ).fadeIn().show();
						$( '#customize-control-loginpress_customization-loginpress_show_love' ).nextAll().show();
					}
				}
			);
		}
	);

	/**
	 * Set position of Footer link.
	 */
	wp.customize(
		'loginpress_customization[show_love_position]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {
					if ( loginPressVal === 'left' ) {
							loginpress_find( '.loginpress-show-love' ).addClass( 'love-position' );
					} else {
						loginpress_find( '.loginpress-show-love' ).removeClass( 'love-position' );
					}
				}
			);
		}
	);

	let loginPressShowLoveClr;
	wp.customize(
		'loginpress_customization[show_love_text_color]',
		function ( value ) {
			value.bind(
				function ( v ) {
					loginPressShowLoveClr = ( v && v !== '' ) ? v : '#263466';
				}
			);
		}
	);
	/**
	 * Change Show some Love – LoginPress link hover color live.
	 */
	wp.customize(
		'loginpress_customization[show_love_link_hover_color]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {
					if ( loginPressVal === '' ) {
						loginpress_find( '.loginpress-show-love a' ).off( 'mouseover mouseleave' );
						loginpress_find( '.loginpress-show-love a' ).on(
							'mouseover',
							function () {
								$( this ).css( 'color', '' );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressShowLoveClr !== undefined && loginPressShowLoveClr !== null && loginPressShowLoveClr !== '' ) {
									$( this ).css( 'color', loginPressShowLoveClr );
								} else {
									$( this ).css( 'color', '#263466' );
								}
							}
						);
					} else {
						loginpress_find( '.loginpress-show-love a' ).off( 'mouseover mouseleave' ).on(
							'mouseover',
							function () {
								$( this ).css( 'color', loginPressVal );
							}
						).on(
							'mouseleave',
							function () {
								if ( loginPressShowLoveClr !== undefined && loginPressShowLoveClr !== null && loginPressShowLoveClr !== '' ) {
									$( this ).css( 'color', loginPressShowLoveClr );
								} else {
									$( this ).css( 'color', '#263466' );
								}
							}
						);
					}
				}
			);
		}
	);

	let footerBgClr;

	// Update the form footer background color...

	wp.customize(
		'loginpress_customization[copyright_background_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							// Drop the inline color so the preset's strip background shows, as on the front end.
							loginpress_find( '.footer-cont .copyRight' ).css( 'background-color', '' );
							footerBgClr = '';
					} else {
						footerBgClr = loginPressVal;
						loginpress_find( '.footer-cont .copyRight' ).css( 'background-color', footerBgClr );
					}
				}
			);
		}
	);

	let footerTextClr;
	wp.customize(
		'loginpress_customization[copyright_text_color]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal === '' ) {
							loginpress_find( '.footer-cont .copyRight' ).css( 'color', '' );
							footerTextClr = loginPressVal;
					} else {
						footerTextClr = loginPressVal;
						loginpress_find( '.footer-cont .copyRight' ).css( 'color', footerTextClr );
					}
				}
			);
		}
	);

	wp.customize(
		'loginpress_customization[login_footer_copy_right]',
		function (value) {
			value.bind(
				function (loginPressVal) {
					if ( loginPressVal !== '' ) {
						let date     = new Date().getFullYear();
						let s        = $( '[id="_customize-input-loginpress_customization[login_footer_copy_right]"]' ).val();
						const result = s.replaceAll( '$YEAR$', date );
						loginpress_footer_date_change( 'loginpress_customization[login_footer_copy_right]', '.copyRight', result );
					}
				}
			);
		}
	);

	/**
	 * Set position of Footer link.
	 */
	wp.customize(
		'loginpress_customization[login_copy_right_display]',
		function ( value ) {
			value.bind(
				function ( loginPressVal ) {
					if ( loginPressVal ) {

						if ( loginpress_find( '.copyRight' ).length === 0 ) {
							let s        = $( '[id="_customize-input-loginpress_customization[login_footer_copy_right]"]' ).val();
							let date     = new Date().getFullYear();
							const result = s.replaceAll( '$YEAR$', date );
							loginpress_find( '.footer-cont' ).append( '<div class="copyRight">' + $( '[id="_customize-input-loginpress_customization[login_footer_copy_right]"]' ).val() + '</div>' );
							loginpress_find( '.footer-cont .copyRight' ).html( result );
						}

						$( '#customize-control-loginpress_customization-login_footer_copy_right' ).show();
						$( '#customize-control-loginpress_customization-copyright_background_color' ).show();
						$( '#customize-control-loginpress_customization-copyright_text_color' ).show();
						loginpress_find( '.copyRight' ).css( 'background-color', footerBgClr );
						loginpress_find( '.copyRight' ).css( 'color', footerTextClr );
						loginpress_find( '.footer-wrapper' ).show();

					} else {

						loginpress_find( '.copyRight' ).remove();
						$( '#customize-control-loginpress_customization-login_footer_copy_right' ).hide();
						$( '#customize-control-loginpress_customization-copyright_background_color' ).hide();
						$( '#customize-control-loginpress_customization-copyright_text_color' ).hide();
						loginpress_find( '.footer-wrapper' ).hide();

					}
				}
			);
		}
	);

	/**
	 * Change LoginPress Google reCaptcha size in real time...
	 *
	 * @version 3.0.0
	 */
	wp.customize(
		'loginpress_customization[recaptcha_size]',
		function (value) {
			value.bind(
				function (loginPressVal) {

					if (loginPressVal === '') {
						loginpress_find( '.loginpress_recaptcha_wrapper .g-recaptcha' ).css( 'transform', '' );
					} else {
						loginpress_find( '.loginpress_recaptcha_wrapper .g-recaptcha' ).css( 'transform', 'scale(' + loginPressVal + ')' );
						if (loginpress_find( '.loginpress_recaptcha_wrapper' )) {
							let reCaptchaWidth = 304;
							// Get the containing element's width
							let containerWidth = loginpress_find( '.loginpress_recaptcha_wrapper' )[0].clientWidth;
							// Only scale the reCAPTCHA if it won't fit inside the container
							if (reCaptchaWidth > containerWidth && loginpress_find( '.g-recaptcha' )[0].getBoundingClientRect().width > loginpress_find( '.g-recaptcha' )[0].parentElement.clientWidth) {
								// Calculate the scale
								let captchaScale = containerWidth / reCaptchaWidth;
								// Apply the transformation with !important flag
								loginpress_find( '.g-recaptcha' )[0].style.setProperty( 'transform', 'scale(' + captchaScale + ')', 'important' );
							}
						}
					}
				}
			);
		}
	);

	/**
	 * Bind default18 logo/yeti focus animations.
	 *
	 * @return {void}
	 */
	function loginpress_bind_default18_logo_animation() {
		loginpress_manage_customizer_controls( ['setting_logo', 'customize_logo_width', 'customize_logo_height', 'customize_logo_width_mobile', 'customize_logo_height_mobile'], 'off' );
		loginpress_find( '#loginform #user_login' ).on(
			'focus',
			function () {
				loginpress_find( '.login h1 a' ).attr( 'data-state', 'uifocus' );
				loginpress_find( '.login h1 a' ).addClass( 'watchdown' );
			}
		);
		loginpress_find( '#loginform #user_login' ).on(
			'blur',
			function () {
				loginpress_find( '.login h1 a' ).attr( 'data-state', 'uiblur' );
				loginpress_find( '.login h1 a' ).removeClass( 'watchdown' ).addClass( 'watchup' );
				setTimeout(
					function () {
						loginpress_find( '.login h1 a' ).removeClass( 'watchup' );
					},
					800
				);
			}
		);
		loginpress_find( '#loginform #user_pass' ).on(
			'focus',
			function () {
				loginpress_find( '.login h1 a' ).attr( 'data-state', 'pwfocus' );
				setTimeout(
					function () {
						loginpress_find( '.login h1 a' ).addClass( 'yeti-hide' );
					},
					800
				);
			}
		);
		loginpress_find( '#loginform #user_pass' ).on(
			'blur',
			function () {
				loginpress_find( '.login h1 a' ).attr( 'data-state', 'pwblur' );
				loginpress_find( '.login h1 a' ).removeClass( 'yeti-hide' ).addClass( 'yeti-seak' );
				setTimeout(
					function () {
						loginpress_find( '.login h1 a' ).removeClass( 'yeti-seak' );
					},
					500
				);
			}
		);
	}

	/**
	 * Initialize footer/back/copyright control visibility on load.
	 *
	 * @return {void}
	 */
	function loginpress_init_link_control_visibility() {
		const footerIds = [
			'login_footer_text',
			'login_footer_text_decoration',
			'login_footer_color',
			'login_footer_color_hover',
			'login_footer_font_size',
			'login_footer_bg_color',
		];
		const footerShow = $( '#customize-control-loginpress_customization-footer_display_text input[type="checkbox"]' ).is( ':checked' );
		footerIds.forEach(
			function ( id ) {
				$( '#customize-control-loginpress_customization-' + id ).css( 'display', footerShow ? 'list-item' : 'none' );
			}
		);

		if ( $( '#customize-control-loginpress_customization-back_display_text input[type="checkbox"]' ).is( ':checked' ) ) {
			if ( loginpress_find( '.login' ).find( '#backtoblog' ).length === 0 ) {
				loginpress_find( '.login' ).append( '<p id="backtoblog"></p>' );
			}
			$( '#customize-preview iframe' ).contents().find( '.login #backtoblog' ).css( 'display', 'block' );
			[
				'login_back_text_decoration',
				'login_back_color',
				'login_back_color_hover',
				'login_back_font_size',
				'login_back_bg_color',
			].forEach(
				function ( id ) {
					$( '#customize-control-loginpress_customization-' + id ).fadeIn().css( 'display', 'list-item' );
				}
			);
		} else {
			[
				'login_back_text_decoration',
				'login_back_color',
				'login_back_color_hover',
				'login_back_font_size',
				'login_back_bg_color',
				'copyright_background_color',
			].forEach(
				function ( id ) {
					$( '#customize-control-loginpress_customization-' + id ).css( 'display', 'none' );
				}
			);
		}

		const copyShow = $( '#customize-control-loginpress_customization-login_copy_right_display input[type="checkbox"]' ).is( ':checked' );
		[
			'login_footer_copy_right',
			'copyright_background_color',
			'copyright_text_color',
		].forEach(
			function ( id ) {
				$( '#customize-control-loginpress_customization-' + id ).css( 'display', copyShow ? 'list-item' : 'none' );
			}
		);

		$( '#customize-control-loginpress_customization-lp_random_bg_img_upload' ).css(
			'display',
			$( '#customize-control-loginpress_customization-lp_random_bg_img_check input[type="checkbox"]' ).is( ':checked' ) ? 'list-item' : 'none'
		);
	}

	/**
	 * @since 1.0.9
	 * @version 1.0.12
	 */
	$( globalThis ).on(
		'load',
		function () {

			if ($( '#customize-control-loginpress_customization-setting_logo_display input[type="checkbox"]' ).is( ":checked" )) {
				$( '#customize-control-loginpress_customization-setting_logo_display' ).nextAll().hide();
			} else {
				$( '#customize-control-loginpress_customization-setting_logo_display' ).nextAll().show();
			}

			if ( $( '#customize-control-loginpress_customization-loginpress_show_love input[type="checkbox"]' ).is( ":checked" ) ) {
				$( '#customize-control-loginpress_customization-loginpress_show_love' ).nextAll().show();
			} else {
				$( '#customize-control-loginpress_customization-loginpress_show_love' ).nextAll().hide();
			}

			if ( $( '#customize-control-loginpress_customization-loginpress_display_bg input[type="checkbox"]' ).is( ":checked" ) ) {
				$( '#customize-control-loginpress_customization-loginpress_display_bg' ).nextUntil( '#customize-control-loginpress_customization-bg_video_group' ).show();
				$( '#customize-control-loginpress_customization-mobile_background' ).show();
				if ( $( '#customize-control-loginpress_customization-setting_background .attachment-thumb' ).length > 0 ) {
					$( '#customize-control-loginpress_customization-gallery_background' ).hide();
				}
			} else {
				$( '#customize-control-loginpress_customization-loginpress_display_bg' ).nextUntil( '#customize-control-loginpress_customization-random_bg_group' ).hide();
				$( '#customize-control-loginpress_customization-mobile_background' ).hide();
			}

			if ( $( '#customize-control-loginpress_customization-setting_background .attachment-media-view-image' ).length > 0  ) {
				$( '#customize-control-loginpress_customization-gallery_background' ).css( 'display', 'none' );
			}

			if ( $( '#customize-control-loginpress_customization-setting_form_display_bg input[type="checkbox"]' ).is( ":checked" ) ) {
				$( '#customize-control-loginpress_customization-form_background_color' ).css( 'display', 'none' );
				$( '#customize-control-loginpress_customization-setting_form_background' ).css( 'display', 'none' );
			} else {
				$( '#customize-control-loginpress_customization-form_background_color' ).css( 'display', 'list-item' );
				$( '#customize-control-loginpress_customization-setting_form_background' ).css( 'display', 'list-item' );
			}

			loginpress_init_link_control_visibility();

			sync_video_medium_controls();
			$( "<style type='text/css' id='loginpress-customize'></style>" ).appendTo( loginpress_find( 'head' ) );
			$( "<style type='text/css' id='loginpress-iframe-bgColor'></style>" ).appendTo( loginpress_find( 'head' ) );
			$( "<style type='text/css' id='loginpress-scbg-position'></style>" ).appendTo( loginpress_find( 'head' ) );
			$( "<style type='text/css' id='loginpress-scbg-size'></style>" ).appendTo( loginpress_find( 'head' ) );
			$( "<style type='text/css' id='loginpress-scbg-repeat'></style>" ).appendTo( loginpress_find( 'head' ) );
			// Fix Firefox focus issue.
			let loginpressParams      = new URLSearchParams( globalThis.location.search );
			let loginpressOpenSection = loginpressParams.get( 'loginpress_open_section' ) || loginpressParams.get( 'autofocus[section]' );
			let loginpressOpenControl = loginpressParams.get( 'autofocus[control]' );
			// A section or control deep link wins over focusing the bare panel, which would collapse it.
			if ( loginpressOpenControl && wp.customize.control( loginpressOpenControl ) ) {
				loginpress_open_panel( 'expand' );
				wp.customize.control( loginpressOpenControl ).focus();
			} else if ( loginpressOpenSection ) {
				loginpress_open_panel( 'expand' );
				loginpress_expand_section( loginpressOpenSection );
			} else if ( loginpress_script.autoFocusPanel && ! navigator.userAgent.toLowerCase().includes( 'firefox' ) ) { // Auto Focus on LoginPress Panel // 1.2.0
				loginpress_open_panel( 'focus' );
			}

			if ( 'v2-robot' != loginpress_script.recaptchaType ) { // Disabled reCaptcha Size Option in customizer. // 1.2.1 - 2.1.2 Pro
				$( "#customize-control-loginpress_customization-recaptcha_size select" ).attr( 'disabled', 'disabled' );
			}

			if ( $( '#customize_presets_settingsdefault18' ).is( ':checked' ) ) {
				loginpress_bind_default18_logo_animation();
			} else {
				// Disable toggle fix for Display Logo
				loginpress_manage_customizer_controls( ['customize_login_page_title'], 'on' );
			}
		}
	);
})( jQuery );
