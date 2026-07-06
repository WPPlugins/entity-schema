/**
 * Geo Coordinates Paste Handler
 *
 * Auto-splits pasted "lat, lng" values (e.g. from Google Maps) into
 * the Latitude and Longitude fields.
 *
 * @package Entity_Schema
 */

( function( $ ) {
	'use strict';

	$( document ).on( 'paste', 'input[name$="[latitude]"]', function( e ) {
		var clipboardData = e.originalEvent.clipboardData || window.clipboardData;
		if ( ! clipboardData ) {
			return;
		}

		var pasted = clipboardData.getData( 'text' );
		if ( ! pasted || pasted.indexOf( ',' ) === -1 ) {
			return;
		}

		var parts = pasted.split( ',' );
		if ( parts.length !== 2 ) {
			return;
		}

		var lat = $.trim( parts[0] );
		var lng = $.trim( parts[1] );

		if ( ! lat || ! lng ) {
			return;
		}

		e.preventDefault();

		var $latInput = $( this );
		$latInput.val( lat );

		// Find the sibling longitude field within the same row container.
		var $lngInput = $latInput.closest( '.entisc-field-row, .entisc-inline-fields' )
			.find( 'input[name$="[longitude]"]' );

		if ( $lngInput.length ) {
			$lngInput.val( lng );
		}
	} );
} )( jQuery );
