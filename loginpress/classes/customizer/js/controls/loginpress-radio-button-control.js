/*
 * Script run inside a Customizer control sidebar
 *
 * Enable / disable the control title by toggeling its .disabled-control-title style class on or off.
 */
( function ( $ ) {
	/**
	 * Bind a toggle control title to its setting value.
	 *
	 * @param {Object} customize Customize API alias.
	 * @param {string} control_name Control setting id.
	 * @return {void}
	 */
	function loginpress_bind_toggle_control_title( customize, control_name ) {
		customize(
			control_name,
			function ( value ) {
				let controlTitle = customize.control( control_name ).container.find( '.customize-control-title' );
				controlTitle.toggleClass( 'disabled-control-title', ! value.get() );
				value.bind(
					function () {
						controlTitle.toggleClass( 'disabled-control-title', ! value.get() );
					}
				);
			}
		);
	}

	wp.customize.bind(
		'ready',
		function () {
			const toggleControls = [
			'#CONTROLNAME01#',
			'#CONTROLNAME02#'
			];
			$.each(
				toggleControls,
				function ( index, control_name ) {
					loginpress_bind_toggle_control_title( wp.customize, control_name );
				}
			);
		}
	);
} )( jQuery );
