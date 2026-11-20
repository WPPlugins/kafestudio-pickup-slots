/**
 * Réglages : ajouter ou retirer des plages d'ouverture et des fermetures,
 * recopier les horaires du lundi sur toute la semaine.
 */
( function () {
	'use strict';

	var counter = Date.now();

	function refresh( row ) {
		var periods = row.querySelector( '.ksps-periods' );
		row.classList.toggle( 'is-closed', ! periods.children.length );
	}

	/** values : valeurs des champs de la plage, dans l'ordre (début, fin, champs ajoutés). */
	function addPeriod( schedule, row, values ) {
		var tpl = schedule.querySelector( '.ksps-period-template' );
		var html = tpl.innerHTML.split( '__d__' ).join( row.getAttribute( 'data-day' ) ).split( '__i__' ).join( String( counter++ ) );
		var holder = document.createElement( 'div' );
		holder.innerHTML = html.trim();
		var period = holder.firstElementChild;
		var inputs = period.querySelectorAll( 'input' );
		if ( values ) {
			inputs.forEach( function ( input, k ) {
				input.value = values[ k ] || '';
			} );
		}
		row.querySelector( '.ksps-periods' ).appendChild( period );
		refresh( row );
		return period;
	}

	document.querySelectorAll( '.ksps-week tbody tr' ).forEach( refresh );

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( t.closest( '.ksps-add-period' ) ) {
			e.preventDefault();
			var row = t.closest( 'tr' );
			var period = addPeriod( t.closest( '.ksps-schedule' ), row );
			period.querySelector( 'input' ).focus();
		} else if ( t.closest( '.ksps-remove-period' ) ) {
			e.preventDefault();
			var r = t.closest( 'tr' );
			t.closest( '.ksps-period' ).remove();
			refresh( r );
		} else if ( t.closest( '.ksps-copy-monday' ) ) {
			e.preventDefault();
			if ( window.kspsAdmin && ! window.confirm( window.kspsAdmin.confirmCopy ) ) {
				return;
			}
			var schedule = t.closest( '.ksps-schedule' );
			var monday = schedule.querySelector( 'tr[data-day="1"]' );
			var values = [];
			monday.querySelectorAll( '.ksps-period' ).forEach( function ( p ) {
				values.push( Array.prototype.map.call( p.querySelectorAll( 'input' ), function ( i ) { return i.value; } ) );
			} );
			schedule.querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
				if ( row === monday ) {
					return;
				}
				row.querySelector( '.ksps-periods' ).innerHTML = '';
				values.forEach( function ( v ) {
					addPeriod( schedule, row, v );
				} );
				refresh( row );
			} );
		} else if ( t.closest( '.ksps-add-closure' ) ) {
			e.preventDefault();
			var tpl = document.querySelector( '.ksps-closure-template' );
			var body = document.querySelector( '.ksps-closures tbody' );
			var tmp = document.createElement( 'tbody' );
			tmp.innerHTML = tpl.innerHTML.split( '__i__' ).join( String( counter++ ) ).trim();
			var tr = tmp.firstElementChild;
			body.appendChild( tr );
			tr.querySelector( 'input' ).focus();
		} else if ( t.closest( '.ksps-remove-row' ) ) {
			e.preventDefault();
			t.closest( 'tr' ).remove();
		}
	} );

	// Fermeture d'un seul jour : la date de fin reprend la date de début.
	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.matches( '.ksps-closures input[name$="[from]"]' ) ) {
			var to = t.closest( 'tr' ).querySelector( 'input[name$="[to]"]' );
			if ( to && ( ! to.value || to.value < t.value ) ) {
				to.value = t.value;
			}
		}
	} );
} )();
