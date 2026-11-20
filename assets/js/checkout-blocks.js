/**
 * Tunnel de paiement en blocs : choix du lieu, du jour et de l'heure.
 *
 * Écrit sans étape de compilation (wp.element.createElement). Les créneaux viennent
 * de l'API Store (panier → extensions['kafestudio-pickup-slots']), recalculés par le
 * serveur à chaque changement du panier, du mode de livraison ou de l'adresse.
 * Le même composant est placé dans trois zones ; seul celui de la zone indiquée
 * par le serveur s'affiche.
 */
( function () {
	'use strict';

	var NS = 'kafestudio-pickup-slots';
	var wc = window.wc || {};
	if ( ! wc.blocksCheckout || ! window.wp || ! window.wp.element || ! window.wp.data ) {
		return;
	}
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var settings = ( wc.wcSettings && wc.wcSettings.getSetting( NS + '_data', {} ) ) || {};
	var i18n = settings.i18n || {};

	var PARENTS = {
		shipping: 'woocommerce/checkout-shipping-methods-block',
		pickup: 'woocommerce/checkout-pickup-options-block',
		contact: 'woocommerce/checkout-contact-information-block',
	};

	function find( list, test ) {
		for ( var i = 0; i < ( list || [] ).length; i++ ) {
			if ( test( list[ i ] ) ) {
				return list[ i ];
			}
		}
		return null;
	}

	function Picker( props ) {
		var area = props.area;
		var errorId = 'ksps-slot-' + area;

		var payload = useSelect( function ( select ) {
			var cart = select( 'wc/store/cart' ).getCartData();
			return cart && cart.extensions ? cart.extensions[ NS ] : null;
		}, [] );
		var error = useSelect( function ( select ) {
			return select( 'wc/store/validation' ).getValidationError( errorId );
		}, [ errorId ] );
		var checkout = useDispatch( 'wc/store/checkout' );
		var validation = useDispatch( 'wc/store/validation' );

		var state = useState( { location: '', date: '', start: '' } );
		var choice = state[ 0 ];
		var setChoice = state[ 1 ];

		// Zone réellement affichée : l'onglet « Retrait » du tunnel (prefersCollection) ou
		// la liste des modes de livraison. L'ancien « Retrait en boutique » (local_pickup)
		// est dans l'un ou l'autre selon que le retrait des blocs est activé ou non : seul
		// le navigateur le sait. Sans livraison, le serveur indique « contact ».
		var collect = useSelect( function ( select ) {
			var store = select( 'wc/store/checkout' );
			return store && store.prefersCollection ? !! store.prefersCollection() : null;
		}, [] );
		var target = ! payload || 'contact' === payload.area || null === collect ? ( payload ? payload.area : '' ) : ( collect ? 'pickup' : 'shipping' );
		var active = !! ( payload && payload.mode && target === area );
		var locations = active ? payload.locations || [] : [];
		var loc = find( locations, function ( l ) { return l.id === choice.location; } ) || locations[ 0 ] || null;
		var day = loc ? find( loc.days, function ( d ) { return d.date === choice.date; } ) || loc.days[ 0 ] || null : null;
		var slot = day ? find( day.slots, function ( s ) { return s.start === choice.start; } ) : null;
		var value = { location: loc ? loc.id : '', date: day ? day.date : '', start: slot ? slot.start : '' };
		var missing = active && payload.required && ! value.start;
		var message = payload && 'delivery' === payload.mode ? i18n.chooseDeliv : i18n.choosePickup;

		useEffect( function () {
			if ( active ) {
				checkout.setExtensionData( NS, value );
			}
		}, [ active, value.location, value.date, value.start ] );

		useEffect( function () {
			if ( missing ) {
				var errors = {};
				errors[ errorId ] = { message: message, hidden: true };
				validation.setValidationErrors( errors );
			} else {
				validation.clearValidationError( errorId );
			}
			return function () {
				validation.clearValidationError( errorId );
			};
		}, [ missing, message ] );

		if ( ! active ) {
			return null;
		}

		var children = [ el( 'p', { className: 'ksps-picker__title', key: 'title' }, payload.title, payload.required ? null : ' ' + ( i18n.optional || '' ) ) ];
		( payload.notices || [] ).forEach( function ( n, i ) {
			children.push( el( 'p', { className: 'ksps-picker__notice', key: 'notice' + i }, n ) );
		} );

		if ( ! loc || ! loc.days.length ) {
			children.push( el( 'p', { className: 'ksps-picker__empty', key: 'empty' }, i18n.none ) );
			return el( 'div', { className: 'ksps-picker ksps-picker--blocks' }, children );
		}

		if ( locations.length > 1 ) {
			children.push(
				el( 'div', { className: 'ksps-picker__field', key: 'loc' },
					el( 'label', { htmlFor: 'ksps-location-' + area }, payload.placeLabel ),
					el( 'select', {
						id: 'ksps-location-' + area,
						className: 'ksps-location',
						value: loc.id,
						onChange: function ( e ) { setChoice( { location: e.target.value, date: '', start: '' } ); },
					}, locations.map( function ( l ) { return el( 'option', { key: l.id, value: l.id }, l.name ); } ) )
				)
			);
		}
		if ( loc.address ) {
			children.push( el( 'p', { className: 'ksps-picker__address', key: 'address' }, loc.address ) );
		}
		children.push(
			el( 'div', { className: 'ksps-picker__field', key: 'day' },
				el( 'label', { htmlFor: 'ksps-date-' + area }, i18n.day ),
				el( 'select', {
					id: 'ksps-date-' + area,
					className: 'ksps-date',
					value: day ? day.date : '',
					onChange: function ( e ) { setChoice( { location: loc.id, date: e.target.value, start: '' } ); },
				}, loc.days.map( function ( d ) { return el( 'option', { key: d.date, value: d.date }, d.label ); } ) )
			)
		);
		children.push(
			el( 'div', { className: 'ksps-picker__field', key: 'time' },
				el( 'span', { className: 'ksps-picker__label', id: 'ksps-times-' + area }, i18n.time ),
				el( 'div', { className: 'ksps-times', role: 'radiogroup', 'aria-labelledby': 'ksps-times-' + area },
					( day ? day.slots : [] ).map( function ( s ) {
						return el( 'label', { className: 'ksps-time', key: s.start },
							el( 'input', {
								type: 'radio',
								name: 'ksps-start-' + area,
								value: s.start,
								checked: value.start === s.start,
								onChange: function () { setChoice( { location: loc.id, date: day.date, start: s.start } ); },
							} ),
							el( 'span', null, s.label )
						);
					} )
				)
			)
		);
		if ( error && ! error.hidden ) {
			children.push( el( 'p', { className: 'ksps-picker__error', role: 'alert', key: 'error' }, error.message ) );
		}
		return el( 'div', { className: 'ksps-picker ksps-picker--blocks' + ( error && ! error.hidden ? ' has-error' : '' ) }, children );
	}

	Object.keys( PARENTS ).forEach( function ( area ) {
		wc.blocksCheckout.registerCheckoutBlock( {
			metadata: { name: NS + '/slot-picker-' + area, parent: [ PARENTS[ area ] ] },
			component: function () {
				return el( Picker, { area: area } );
			},
			force: true,
		} );
	} );
} )();
