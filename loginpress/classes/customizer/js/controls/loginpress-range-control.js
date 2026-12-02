/**
 * Script run inside a Customizer control sidebar
 *
 * Allows the number field to be cleared while typing. Empty commits as 0.
 * Values above max are clamped; values may go down to 0 (no under-min clamp).
 *
 * @version 7.0.0
 */
( function ( $ ) {
	wp.customize.bind(
		'ready',
		function () {
			rangeSlider();
		}
	);

	/**
	 * Bind LoginPress range slider + number field sync.
	 *
	 * @return {void}
	 */
	function rangeSlider() {
		$( '.loginpress-range-slider' ).each(
			function () {
				var $slider = $( this );
				var $range = $slider.find( '.loginpress-range-slider_range' );
				var $value = $slider.find( '.loginpress-range-slider_val' );
				var $reset = $slider.find( '.loginpress-range-reset' );
				var updatingFromText = false;

				// Typed values (and empty → 0) must not be clamped by HTML min.
				$range.attr( 'min', 0 );

				// Initialize text input from range value.
				$value.val( $range.val() );

				/**
				 * Max attribute for this control (Infinity if missing).
				 *
				 * @return {number} Maximum allowed value.
				 */
				function getMax() {
					var max = parseFloat( $range.attr( 'max' ) );
					return Number.isNaN( max ) ? Infinity : max;
				}

				/**
				 * Push a numeric value to the range (live Customizer update).
				 *
				 * @param {number}  num        Value to apply.
				 * @param {boolean} updateText Whether to rewrite the text field.
				 * @return {void}
				 */
				function applyNumericValue( num, updateText ) {
					var max = getMax();

					if ( num > max ) {
						num = max;
						updateText = true;
					}
					if ( num < 0 ) {
						num = 0;
						updateText = true;
					}

					updatingFromText = true;
					$range.val( num ).trigger( 'input' ).trigger( 'change' );
					updatingFromText = false;

					if ( updateText ) {
						$value.val( String( num ) );
					}
				}

				// Update range when typing manually (live preview).
				$value.on(
					'input',
					function () {
						var raw = $( this ).val();

						// Empty → 0 on range / setting; keep the field empty while editing.
						if ( '' === raw ) {
							updatingFromText = true;
							$range.val( 0 ).trigger( 'input' ).trigger( 'change' );
							updatingFromText = false;
							return;
						}

						// Ignore incomplete / non-numeric fragments (e.g. ".", "-").
						if ( ! /^-?\d*\.?\d+$/.test( raw ) ) {
							return;
						}

						var num = parseFloat( raw );
						if ( Number.isNaN( num ) ) {
							return;
						}

						applyNumericValue( num, num > getMax() || num < 0 );
					}
				);

				// Normalize display after leaving the field.
				$value.on(
					'blur',
					function () {
						var raw = $( this ).val();

						if ( '' === raw ) {
							$value.val( '0' );
							return;
						}

						var num = parseFloat( raw );
						if ( Number.isNaN( num ) ) {
							$value.val( $range.val() );
							return;
						}

						applyNumericValue( num, true );
					}
				);

				// Update text when the slider moves (not while typing).
				$range.on(
					'input change',
					function () {
						if ( updatingFromText ) {
							return;
						}
						$value.val( this.value );
					}
				);

				// Reset to default value.
				$reset.on(
					'click',
					function () {
						var defaultValue = $range.data( 'default-value' );

						$range
							.val( defaultValue )
							.trigger( 'input' )
							.trigger( 'change' );
					}
				);
			}
		);
	}
}( jQuery ) );
