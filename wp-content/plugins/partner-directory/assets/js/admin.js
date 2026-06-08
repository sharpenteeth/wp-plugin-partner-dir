( function ( $ ) {
	'use strict';

	$( function () {
		var frame;

		$( '#partner_logo_upload' ).on( 'click', function ( event ) {
			event.preventDefault();

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: 'Select Partner Logo',
				button: { text: 'Use this logo' },
				multiple: false,
				library: { type: 'image' },
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				$( '#partner_logo_id' ).val( attachment.id );
				$( '.partner-directory-logo-preview' ).html(
					'<img src="' + attachment.url + '" alt="" />'
				);
				$( '#partner_logo_remove' ).prop( 'disabled', false );
			} );

			frame.open();
		} );

		$( '#partner_logo_remove' ).on( 'click', function ( event ) {
			event.preventDefault();
			$( '#partner_logo_id' ).val( '' );
			$( '.partner-directory-logo-preview' ).empty();
			$( this ).prop( 'disabled', true );
		} );
	} );
}( jQuery ) );
