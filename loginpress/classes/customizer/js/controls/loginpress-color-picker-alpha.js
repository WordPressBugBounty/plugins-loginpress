/**
 * Color picker customize control.
 *
 * @since 6.0.0
 */

( function ( $, api ) {
	/**
	 * A colorpicker control.
	 *
	 * @class    wp.customize.AlphaColorControl
	 * @augments wp.customize.Control
	 */
	api.AlphaColorControl = api.Control.extend(
		/** @lends wp.customize.AlphaColorControl.prototype */        {
			ready: function () {
				let isHueSlider = ( this.params.mode === 'hue' ),
				picker      = this.container.find( '.color-picker-customize' ),
				color       = picker.val().replaceAll( /\s+/g, '' );
				picker.val( this.setting() ).wpColorPicker(
					{
						change: ( event, ui ) => {
							let current = ( isHueSlider ? ui.color.h() : picker.iris( 'color' ) );
							// It is only updated if they are different values.
							if ( color !== current.replaceAll( /\s+/g, '' ) ) {
								this.setting.set( current );
							}
						},
						clear: ( event ) => {
							// Set setting because not change if empty.
							if ( ! this.setting.get() ) {
								this.setting.set( ' ' );
							}
							this.setting.set( '' );
						}
					}
				);

				if ( picker.hasClass( 'wp-color-picker' ) ) {
					// Collapse color picker when hitting Esc instead of collapsing the current section.
					this.container.on(
						'keydown',
						( event ) => {
							if ( 27 === event.which ) { // Esc.
								let pickerContainer = this.container.find( '.wp-picker-container' );
								if ( pickerContainer.hasClass( 'wp-picker-active' ) ) {
									picker.wpColorPicker( 'close' );
									this.container.find( '.wp-color-result' ).focus();
									event.stopPropagation(); // Prevent section from being collapsed.
								}
							}
						}
					);
				}
			}
		}
	);

	// Register the new Control Constructor.
	api.controlConstructor.alpha_color = api.AlphaColorControl;

} )( jQuery, wp.customize );
