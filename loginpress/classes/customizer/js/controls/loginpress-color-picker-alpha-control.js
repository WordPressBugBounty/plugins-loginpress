/**
 * Overwrite Automattic Iris for enabled Alpha Channel
 *
 * Licensed under the GPLv2 license or later.
 *
 * @since 6.0.0
 */

( function ( $, undef ) {
	let wpColorPickerAlpha = {
		'version': 304
	};

	// Always try to use the last version of this script.
	if ( 'wpColorPickerAlpha' in globalThis && 'version' in globalThis.wpColorPickerAlpha ) {
		let version = Number.parseInt( globalThis.wpColorPickerAlpha.version, 10 );
		if ( ! Number.isNaN( version ) && version >= wpColorPickerAlpha.version ) {
			return;
		}
	}

	// Prevent multiple initiations
	if ( Color.fn.hasOwnProperty( 'to_s' ) ) {
		return;
	}

	// Create new method to replace the `Color.toString()` inside the scripts.
	Color.fn.to_s = function ( type = 'hex' ) {
		if ( this.error ) {
			return '';
		}
		// Change hex to rgba to return the correct color.
		if ( 'hex' === type && this._alpha < 1 ) {
			type = 'rgba';
		}

		let color = '';
		if ( 'hex' === type ) {
			color = this.toString();
		} else if ( 'octohex' === type ) {
			color     = this.toString();
			let alpha = Number.parseInt( 255 * this._alpha, 10 ).toString( 16 );
			if ( alpha.length === 1 ) {
				alpha = `0${alpha}`;
			}
			color += alpha;
		} else {
			color = this.toCSS( type ).replace( /\(\s+/, '(' ).replace( /\s+\)/, ')' );
		}

		return color;
	}

	Color.fn.fromHex = function ( color ) {
		color = color.replace( /^#/, '' ).replace( /^0x/, '' );
		if ( 3 === color.length || 4 === color.length ) {
			let extendedColor = '';
			for ( const char of color ) {
				extendedColor += '' + char;
				extendedColor += '' + char;
			}
			color = extendedColor;
		}

		if ( color.length === 8 ) {
			if ( /^[0-9A-F]{8}$/i.test( color ) ) {
				let alpha = Number.parseInt( color.substring( 6 ), 16 );
				if ( Number.isNaN( alpha ) ) {
					this._error();
				} else {
					this.a( alpha / 255 );
				}
			} else {
				this._error();
			}
			color = color.substring( 0, 6 );
		}

		if ( ! this.error ) {
			this.error = ! /^[0-9A-F]{6}$/i.test( color );
		}

		return this.fromInt( Number.parseInt( color, 16 ) );
	}

	// Register the global variable.
	globalThis.wpColorPickerAlpha = wpColorPickerAlpha;

	// Background image encoded
	let backgroundImage = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAAHnlligAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAHJJREFUeNpi+P///4EDBxiAGMgCCCAGFB5AADGCRBgYDh48CCRZIJS9vT2QBAggFBkmBiSAogxFBiCAoHogAKIKAlBUYTELAiAmEtABEECk20G6BOmuIl0CIMBQ/IEMkO0myiSSraaaBhZcbkUOs0HuBwDplz5uFJ3Z4gAAAABJRU5ErkJggg==';

	/**
	 * Iris
	 */
	$.widget(
		'a8c.iris',
		$.a8c.iris,
		{
			/**
			 * Alpha options
			 *
			 * @since 3.0.0
			 *
			 * @type {Object}
			 */
			alphaOptions: {
				alphaEnabled: false,
			},
			/**
			 * Get the current color or the new color.
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @param {Object|*} The color instance if not defined return the current color.
			 *
			 * @return {string} The element's color.
			 */
			_getColor: function ( color ) {
				if ( color === undef ) {
					color = this._color;
				}

				if ( this.alphaOptions.alphaEnabled ) {
					color = color.to_s( this.alphaOptions.alphaColorType );
					if ( ! this.alphaOptions.alphaColorWithSpace ) {
						color = color.replaceAll( /\s+/g, '' );
					}
					return color;
				}
				return color.toString();
			},
			/**
			 * Create widget
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {void}
			 */
			_create: function () {
				try {
					// Try to get the wpColorPicker alpha options.
					this.alphaOptions = this.element.wpColorPicker( 'instance' ).alphaOptions;
				} catch ( e ) {
					console.warn( 'LoginPress: wpColorPicker instance not available, using defaults' );
				}

				// We make sure there are all options
				$.extend(
					{},
					this.alphaOptions,
					{
						alphaEnabled: false,
						alphaCustomWidth: 130,
						alphaReset: false,
						alphaColorType: 'hex',
						alphaColorWithSpace: false,
						alphaSkipDebounce: false,
						alphaDebounceTimeout: 100,
					}
				);

				this._super();
			},
			/**
			 * Binds event listeners to the Iris.
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {void}
			 */
			_addInputListeners: function ( input ) {
				let callback = ( event ) => {
					let val   = input.val(),
						color = new Color( val ),
						type  = this.alphaOptions.alphaColorType;
					val = val.replace( /^(#|(rgb|hsl)a?)/, '' );

					input.removeClass( 'iris-error' );

					if ( ! color.error ) {
						// let's not do this on keyup for hex shortcodes
						if ( 'hex' !== type || ! ( event.type === 'keyup' && val.match( /^[0-9a-fA-F]{3}$/ ) ) ) {
							// Compare color ( #AARRGGBB )
							if ( color.toIEOctoHex() !== this._color.toIEOctoHex() ) {
								this._setOption( 'color', this._getColor( color ) );
							}
						}
					} else if ( val !== '' ) {
						input.addClass( 'iris-error' );
					}
				};

				input.on( 'change', callback );

				if ( ! this.alphaOptions.alphaSkipDebounce ) {
					input.on( 'keyup', this._debounce( callback, this.alphaOptions.alphaDebounceTimeout ) );
				}

				// If we initialized hidden, show on first focus. The rest is up to you.
				if ( this.options.hide ) {
					input.one(
						'focus',
						() => {
							this.show();
						}
					);
				}
			},
			/**
			 * Init Controls
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {void}
			 */
			_initControls: function () {
				this._super();

				if ( this.alphaOptions.alphaEnabled ) {
					// Create Alpha controls
					let stripAlpha       = this.controls.strip.clone( false, false ),
					stripAlphaSlider = stripAlpha.find( '.iris-slider-offset' ),
					controls         = {
						stripAlpha: stripAlpha,
						stripAlphaSlider: stripAlphaSlider
					};

					stripAlpha.addClass( 'iris-strip-alpha' );
					stripAlphaSlider.addClass( 'iris-slider-offset-alpha' );
					stripAlpha.appendTo( this.picker.find( '.iris-picker-inner' ) );

					// Push new controls
					$.each(
						controls,
						( k, v ) => {
							this.controls[ k ] = v;
						}
					);

					// Create slider
					this.controls.stripAlphaSlider.slider(
						{
							orientation: 'vertical',
							min: 0,
							max: 100,
							step: 1,
							value: Number.parseInt( this._color._alpha * 100 ),
							slide: ( event, ui ) => {
									this.active = 'strip';
									// Update alpha value
									this._color._alpha = Number.parseFloat( ui.value / 100 );
									this._change( event, ui );
							}
						}
					);
				}
			},
			/**
			 * Create the controls sizes
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @param {bool} reset Set to True for recreate the controls sizes.
			 *
			 * @return {void}
			 */
			_dimensions: function ( reset ) {
				this._super( reset );

				if ( this.alphaOptions.alphaEnabled ) {
					let opts     = this.options,
					controls = this.controls,
					square   = controls.square,
					strip    = this.picker.find( '.iris-strip' ),
					innerWidth, squareWidth, stripWidth, stripMargin, totalWidth;

					/**
					 * I use Math.round() to avoid possible size errors,
					 * this function returns the value of a number rounded
					 * to the nearest integer.
					 *
					 * The width to append all widgets,
					 * if border is enabled, 22 is subtracted.
					 * 20 for css left and right property
					 * 2 for css border
					 */
					innerWidth = Math.round( this.picker.outerWidth( true ) - ( opts.border ? 22 : 0 ) );
					// The width of the draggable, aka square.
					squareWidth = Math.round( square.outerWidth() );
					// The width for the sliders
					stripWidth = Math.round( ( innerWidth - squareWidth ) / 2 );
					// The margin for the sliders
					stripMargin = Math.round( stripWidth / 2 );
					// The total width of the elements.
					totalWidth = Math.round( squareWidth + ( stripWidth * 2 ) + ( stripMargin * 2 ) );

					// Check and change if necessary.
					while ( totalWidth > innerWidth ) {
						stripWidth  = Math.round( stripWidth - 2 );
						stripMargin = Math.round( stripMargin - 1 );
						totalWidth  = Math.round( squareWidth + ( stripWidth * 2 ) + ( stripMargin * 2 ) );
					}

					square.css( 'margin', '0' );
					strip.width( stripWidth ).css( 'margin-left', stripMargin + 'px' );
				}
			},
			/**
			 * Callback to update the controls and the current color.
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {void}
			 */
			_change: function () {
				let active   = this.active;

				this._super();

				if ( this.alphaOptions.alphaEnabled ) {
					let controls = this.controls,
					alpha        = Number.parseInt( this._color._alpha * 100 ),
					color        = this._color.toRgb(),
					gradient     = [
						'rgb(' + color.r + ',' + color.g + ',' + color.b + ') 0%',
						'rgba(' + color.r + ',' + color.g + ',' + color.b + ', 0) 100%'
					];

					this.options.color = this._getColor();
					// Generate background slider alpha, only for CSS3.
					controls.stripAlpha.css( { 'background': 'linear-gradient(to bottom, ' + gradient.join( ', ' ) + '), url(' + backgroundImage + ')' } );
					// Update alpha value
					if ( active ) {
						controls.stripAlphaSlider.slider( 'value', alpha );
					}

					if ( ! this._color.error ) {
						this.element.removeClass( 'iris-error' ).val( this.options.color );
					}

					this.picker.find( '.iris-palette-container' ).on(
						'click.palette',
						'.iris-palette',
						( event ) => {
							let color = $( event.currentTarget ).data( 'color' );
							if ( this.alphaOptions.alphaReset ) {
								this._color._alpha = 1;
								color              = this._getColor();
							}
							this._setOption( 'color', color );
						}
					);
				}
			},
			/**
			 * Paint dimensions.
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @param {string} origin  Origin (position).
			 * @param {string} control Type of the control,
			 *
			 * @return {void}
			 */
			_paintDimension: function ( origin, control ) {
				let color    = false;

				// Fix for slider hue opacity.
				if ( this.alphaOptions.alphaEnabled && 'strip' === control ) {
					color       = this._color;
					this._color = new Color( color.toString() );
					this.hue    = this._color.h();
				}

				this._super( origin, control );

				// Restore the color after paint.
				if ( color ) {
					this._color = color;
				}
			},
			/**
			 * To update the options, see original source to view the available options.
			 *
			 * @since 3.0.0
			 *
			 * @param {string} key   The Option name.
			 * @param {mixed} value  The Option value to update.
			 *
			 * @return {void}
			 */
			_setOption: function ( key, value ) {
				if ( 'color' === key && this.alphaOptions.alphaEnabled ) {
					// cast to string in case we have a number
					value    = '' + value;
					let newColor = new Color( value ).setHSpace( this.options.mode );
					// Check if error && Check the color to prevent callbacks with the same color.
					if ( ! newColor.error && this._getColor( newColor ) !== this._getColor() ) {
						this._color        = newColor;
						this.options.color = this._getColor();
						this.active        = 'external';
						this._change();
					}
				} else {
					return this._super( key, value );
				}
			},
			/**
			 * Returns the iris object if no new color is provided. If a new color is provided, it sets the new color.
			 *
			 * @param newColor {string|*} The new color to use. Can be undefined.
			 *
			 * @since 3.0.0
			 *
			 * @return {string} The element's color.
			 */
			color: function ( newColor ) {
				if ( newColor === true ) {
					return this._color.clone();
				}
				if ( newColor === undef ) {
					return this._getColor();
				}
				this.option( 'color', newColor );
			},
		}
	);

	/**
	 * wpColorPicker
	 */
	$.widget(
		'wp.wpColorPicker',
		$.wp.wpColorPicker,
		{
			/**
			 * Alpha options
			 *
			 * @since 3.0.0
			 *
			 * @type {Object}
			 */
			alphaOptions: {
				alphaEnabled: false,
			},
			/**
			 * Get the alpha options.
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {object} The current alpha options.
			 */
			_getAlphaOptions: function () {
				let el  = this.element,
				type    = ( el.data( 'type' ) || this.options.type ),
				color   = ( el.data( 'defaultColor' ) || el.val() ),
				options = {
					alphaEnabled: ( el.data( 'alphaEnabled' ) || false ),
					alphaCustomWidth: 130,
					alphaReset: false,
					alphaColorType: 'rgb',
					alphaColorWithSpace: false,
					alphaSkipDebounce: ( ! ! el.data( 'alphaSkipDebounce' ) || false ),
				};

				if ( options.alphaEnabled ) {
					options.alphaEnabled = ( el.is( 'input' ) && 'full' === type );
				}

				if ( ! options.alphaEnabled ) {
					return options;
				}

				options.alphaColorWithSpace = !! color?.match( /\s/ );

				$.each(
					options,
					function ( name, defaultValue ) {
						let value = ( el.data( name ) || defaultValue );
						switch ( name ) {
							case 'alphaCustomWidth':
								value = ( value ? Number.parseInt( value, 10 ) : 0 );
								value = ( Number.isNaN( Number( value ) ) ? defaultValue : value );
								break;
							case 'alphaColorType':
								if ( ! value.match( /^((octo)?hex|(rgb|hsl)a?)$/ ) ) {
									if ( color?.match( /^#/ ) ) {
										value = 'hex';
									} else if ( color?.match( /^hsla?/ ) ) {
										value = 'hsl';
									} else {
										value = defaultValue;
									}
								}
								break;
							default:
								value = ! ! value;
								break;
						}
						options[ name ] = value;
					}
				);

				return options;
			},
			/**
			 * Create widget
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {void}
			 */
			_create: function () {
				// Return early if Iris support is missing.
				if ( ! $.support.iris ) {
					return;
				}

				// Set the alpha options for the current instance.
				this.alphaOptions = this._getAlphaOptions();

				// Create widget.
				this._super();
			},
			/**
			 * Binds event listeners to the color picker and create options, etc...
			 *
			 * @since 3.0.0
			 * @access private
			 *
			 * @return {void}
			 */
			_addListeners: function () {
				if ( ! this.alphaOptions.alphaEnabled ) {
					return this._super();
				}

				let el           = this.element,
				isDeprecated = this.toggler.is( 'a' );

				this.alphaOptions.defaultWidth = el.width();
				if ( this.alphaOptions.alphaCustomWidth ) {
					el.width( Number.parseInt( this.alphaOptions.defaultWidth + this.alphaOptions.alphaCustomWidth, 10 ) );
				}

				this.toggler.css(
					{
						'position': 'relative',
						'background-image': 'url(' + backgroundImage + ')'
					}
				);

				if ( isDeprecated ) {
					this.toggler.html( '<span class="color-alpha" />' );
				} else {
					this.toggler.append( '<span class="color-alpha" />' );
				}

				this.colorAlpha = this.toggler.find( 'span.color-alpha' ).css(
					{
						'width': '30px',
						'height': '100%',
						'position': 'absolute',
						'top': 0,
						'background-color': el.val(),
					}
				);

				// Define the correct position for ltr or rtl direction.
				if ( 'ltr' === this.colorAlpha.css( 'direction' ) ) {
					this.colorAlpha.css(
						{
							'border-bottom-left-radius': '2px',
							'border-top-left-radius': '2px',
							'left': 0
						}
					);
				} else {
					this.colorAlpha.css(
						{
							'border-bottom-right-radius': '2px',
							'border-top-right-radius': '2px',
							'right': 0
						}
					);
				}

				el.iris(
					{
						/**
						 * @summary Handles the onChange event if one has been defined in the options.
						 *
						 * Handles the onChange event if one has been defined in the options and additionally
						 * sets the background color for the toggler element.
						 *
						 * @since 3.0.0
						 *
						 * @param {Event} event    The event that's being called.
						 * @param {HTMLElement} ui The HTMLElement containing the color picker.
						 *
						 * @returns {void}
						 */
						change: ( event, ui ) => {
							this.colorAlpha.css( { 'background-color': ui.color.to_s( this.alphaOptions.alphaColorType ) } );

							// fire change callback if we have one
							if ( typeof this.options.change === 'function' ) {
								this.options.change.call( el.get( 0 ), event, ui );
							}
						}
					}
				);

				/**
				 * Prevent any clicks inside this widget from leaking to the top and closing it.
				 *
				 * @since 3.0.0
				 *
				 * @param {Event} event The event that's being called.
				 *
				 * @return {void}
				 */
				this.wrap.on(
					'click.wpcolorpicker',
					function ( event ) {
						event.stopPropagation();
					}
				);

				/**
				 * Open or close the color picker depending on the class.
				 *
				 * @since 3.0.0
				 */
				this.toggler.on(
					'click',
					() => {
						if ( this.toggler.hasClass( 'wp-picker-open' ) ) {
							this.close();
						} else {
							this.open();
						}
					}
				);

				/**
				 * Checks if value is empty when changing the color in the color picker.
				 * If so, the background color is cleared.
				 *
				 * @since 3.0.0
				 *
				 * @param {Event} event The event that's being called.
				 *
				 * @return {void}
				 */
				el.on(
					'change',
					( event ) => {
						let val = $( event.currentTarget ).val();

						if ( el.hasClass( 'iris-error' ) || val === '' || val.match( /^(#|(rgb|hsl)a?)$/ ) ) {
							if ( isDeprecated ) {
								this.toggler.removeAttr( 'style' );
							}

							this.colorAlpha.css( 'background-color', '' );

							// fire clear callback if we have one
							if ( typeof this.options.clear === 'function' ) {
								this.options.clear.call( el.get( 0 ), event );
							}
						}
					}
				);

				/**
				 * Enables the user to either clear the color in the color picker or revert back to the default color.
				 *
				 * @since 3.0.0
				 *
				 * @param {Event} event The event that's being called.
				 *
				 * @return {void}
				 */
				this.button.on(
					'click',
					( event ) => {
						if ( $( event.currentTarget ).hasClass( 'wp-picker-default' ) ) {
							el.val( this.options.defaultColor ).change();
						} else if ( $( event.currentTarget ).hasClass( 'wp-picker-clear' ) ) {
							el.val( '' );
							if ( isDeprecated ) {
								this.toggler.removeAttr( 'style' );
							}

							this.colorAlpha.css( 'background-color', '' );

							// fire clear callback if we have one
							if ( typeof this.options.clear === 'function' ) {
								this.options.clear.call( el.get( 0 ), event );
							}

							el.trigger( 'change' );
						}
					}
				);
			},
		}
	);
} )( jQuery );
