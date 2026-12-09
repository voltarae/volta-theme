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
	// Escape hides an open dropdown without moving the mouse or focus (WCAG 1.4.13).
	// It shows again once the pointer or focus leaves that menu item and comes back.
	nav.querySelectorAll( '.v-menu li' ).forEach( function ( item ) {
		if ( ! item.querySelector( '.sub-menu' ) ) {
			return;
		}
		item.addEventListener( 'mouseleave', function () {
			item.classList.remove( 'v-dismissed' );
		} );
		item.addEventListener( 'focusout', function ( event ) {
			if ( ! item.contains( event.relatedTarget ) ) {
				item.classList.remove( 'v-dismissed' );
			}
		} );
	} );
	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key !== 'Escape' || nav.classList.contains( 'is-open' ) ) {
			return;
		}
		nav.querySelectorAll( '.v-menu li' ).forEach( function ( item ) {
			var sub = item.querySelector( ':scope > .sub-menu' );
			if ( sub && ( item.matches( ':hover' ) || item.contains( document.activeElement ) ) ) {
				item.classList.add( 'v-dismissed' );
				if ( sub.contains( document.activeElement ) ) {
					item.querySelector( ':scope > a' ).focus();
				}
			}
		} );
	} );

	var button = nav.querySelector( '.v-nav__toggle' );
	if ( ! button ) {
		return;
	}

	function setOpen( open ) {
		nav.classList.toggle( 'is-open', open );
		nav.querySelectorAll( '.v-dismissed' ).forEach( function ( item ) {
			item.classList.remove( 'v-dismissed' );
		} );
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
