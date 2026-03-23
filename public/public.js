
( function ( $ ) {
	'use strict';

	$( document ).on( 'click', '.wpem-rsvp-submit', function () {
		var $btn     = $( this );
		var eventId  = $btn.data( 'event' );
		var nonce    = $btn.data( 'nonce' );
		var $wrap    = $( '.wpem-rsvp-wrap[data-event="' + eventId + '"]' );
		var $msgBox  = $( '#wpem-rsvp-msg-' + eventId );
		var name     = $wrap.find( '.wpem-rsvp-name' ).val().trim();
		var email    = $wrap.find( '.wpem-rsvp-email' ).val().trim();

		// validacion client
		if ( ! name ) {
			showMsg( $msgBox, wpemVars.i18n.error || 'Please enter your name.', 'error' );
			return;
		}
		if ( ! isValidEmail( email ) ) {
			showMsg( $msgBox, 'Please enter a valid email address.', 'error' );
			return;
		}

		$btn.prop( 'disabled', true ).text( wpemVars.i18n.submitting );

		$.ajax( {
			url:    wpemVars.ajaxUrl,
			type:   'POST',
			data:   {
				action:   'wpem_rsvp',
				nonce:    nonce,
				event_id: eventId,
				name:     name,
				email:    email,
			},
			success: function ( response ) {
				if ( response.success ) {
					showMsg( $msgBox, response.data.message, 'success' );
					$wrap.find( '.wpem-rsvp-form-fields' ).fadeOut( 200 );
				} else {
					showMsg( $msgBox, response.data.message, 'error' );
					$btn.prop( 'disabled', false ).text( $btn.data( 'original-text' ) || 'Confirm RSVP' );
				}
			},
			error: function () {
				showMsg( $msgBox, wpemVars.i18n.error, 'error' );
				$btn.prop( 'disabled', false );
			},
		} );
	} );

	// Store original button
	$( '.wpem-rsvp-submit' ).each( function () {
		$( this ).data( 'original-text', $( this ).text() );
	} );

	function showMsg( $el, message, type ) {
		$el
			.removeClass( 'wpem-rsvp-msg--success wpem-rsvp-msg--error' )
			.addClass( 'wpem-rsvp-msg wpem-rsvp-msg--' + type )
			.text( message )
			.show();
	}

	function isValidEmail( email ) {
		return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email );
	}

} )( jQuery );
