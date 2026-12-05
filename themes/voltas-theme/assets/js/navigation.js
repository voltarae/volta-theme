/**
 * Mobile menu toggle. No dependencies.
 * Without JavaScript the full menu stays visible, so navigation never breaks.
 */
( function () {
	'use strict';

	document.documentElement.classList.add( 'v-js' );

	var nav = document.getElementById( 'site-navigation' );
	if ( ! nav ) {
		return;
	}
	var button = nav.querySelector( '.v-nav__toggle' );
	if ( ! button ) {
		return;
	}

	function setOpen( open ) {
		nav.classList.toggle( 'is-open', open );
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	button.addEventListener( 'click', function () {
		setOpen( button.getAttribute( 'aria-expanded' ) !== 'true' );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' && nav.classList.contains( 'is-open' ) ) {
			setOpen( false );
			button.focus();
		}
	} );
}() );
