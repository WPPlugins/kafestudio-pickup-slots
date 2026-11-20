/**
 * Tunnel de paiement classique : remplit la liste des jours et des heures quand
 * le client change de lieu ou de jour. Le reste est dessiné par le serveur.
 */
( function ( $ ) {
	'use strict';

	function esc( text ) {
		return String( text ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ c ];
		} );
	}

	function data( $picker ) {
		try {
			return JSON.parse( $picker.attr( 'data-ksps' ) || '{}' );
		} catch ( e ) {
			return {};
		}
	}

	function currentLocation( $picker, payload ) {
		var id = $picker.find( '[name="ksps_location"]' ).val();
		var list = payload.locations || [];
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].id === id ) {
				return list[ i ];
			}
		}
		return list[ 0 ];
	}

	function fillTimes( $picker, day ) {
		var html = '';
		( day ? day.slots : [] ).forEach( function ( s ) {
			html += '<label class="ksps-time"><input type="radio" name="ksps_start" value="' + esc( s.start ) + '"><span>' + esc( s.label ) + '</span></label>';
		} );
		$picker.find( '.ksps-times' ).html( html );
	}

	function fillDays( $picker, loc ) {
		var html = '';
		( loc ? loc.days : [] ).forEach( function ( d ) {
			html += '<option value="' + esc( d.date ) + '">' + esc( d.label ) + '</option>';
		} );
		$picker.find( '.ksps-date' ).html( html );
		var $address = $picker.find( '.ksps-picker__address' );
		$address.text( loc && loc.address ? loc.address : '' ).prop( 'hidden', ! ( loc && loc.address ) );
		fillTimes( $picker, loc && loc.days ? loc.days[ 0 ] : null );
	}

	$( document.body ).on( 'change', '.ksps-picker .ksps-location', function () {
		var $picker = $( this ).closest( '.ksps-picker' );
		fillDays( $picker, currentLocation( $picker, data( $picker ) ) );
	} );

	$( document.body ).on( 'change', '.ksps-picker .ksps-date', function () {
		var $picker = $( this ).closest( '.ksps-picker' );
		var loc = currentLocation( $picker, data( $picker ) );
		var date = $( this ).val();
		var day = null;
		( loc ? loc.days : [] ).forEach( function ( d ) {
			if ( d.date === date ) {
				day = d;
			}
		} );
		fillTimes( $picker, day );
	} );
} )( jQuery );
