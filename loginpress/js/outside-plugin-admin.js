/**
 * This file will work outside of the plugin context
 * @param {jQuery} $ - jQuery object
 * @since 6.1.1
 */
(function ($) {

    // Make admin menu upgrade and integrations links open in a new tab
    $( document ).ready( function () {
        $( '.loginpress-sidebar-upgrade-pro a, .loginpress-sidebar-integrations a' ).attr( 'target', '_blank' ).attr( 'rel', 'noopener noreferrer' );
    } );
})( jQuery );