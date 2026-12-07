/**
 * Volta's Theme: Set up and Branding tabs.
 * - Logo pickers using the WordPress media library.
 * - Colour schemes: picking one fills in the colour boxes; changing a colour picks Custom.
 * Without JavaScript the forms still save; only the logo picker needs it.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.voltaSetup || {};

	$( '.volta-media' ).each( function () {
		var box = $( this );
		var id = box.find( '.volta-media__id' );
		var img = box.find( '.volta-media__preview' );
		var clear = box.find( '.volta-media__clear' );
		var frame;
		box.find( '.volta-media__pick' ).on( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( { title: cfg.pick, button: { text: cfg.use }, library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
					id.val( a.id );
					img.attr( 'src', url ).prop( 'hidden', false );
					clear.prop( 'hidden', false );
				} );
			}
			frame.open();
		} );
		clear.on( 'click', function () {
			id.val( '0' );
			img.attr( 'src', '' ).prop( 'hidden', true );
			clear.prop( 'hidden', true );
			box.find( '.volta-media__pick' ).trigger( 'focus' );
		} );
	} );

	// Colour schemes: picking one fills in the colour boxes, and the Custom tile's picture
	// follows the boxes. Changing a colour picks Custom.
	var VARS = { primary: '--p', secondary: '--s', accent: '--a', surface: '--su', base: '--b', contrast: '--c' };
	var filling = false;
	var details = $( '.vw-details' ).has( '.volta-custom-colors' );
	function paintCustom() {
		var mini = $( '#vw-scheme-custom' ).next( 'label' ).find( '.vw-mini' );
		$.each( VARS, function ( slug, name ) {
			var box = $( '#vs-c-' + slug );
			if ( box.length && mini.length ) {
				mini[ 0 ].style.setProperty( name, box.val() );
			}
		} );
	}
	$( 'input[name="scheme"]' ).on( 'change', function () {
		if ( this.value === 'custom' ) {
			details.prop( 'open', true );
			return;
		}
		var colors = this.value === 'theme' ? cfg.theme : ( cfg.schemes || {} )[ this.value ];
		if ( ! colors ) {
			return;
		}
		filling = true;
		$.each( colors, function ( slug, hex ) {
			$( '#vs-c-' + slug ).val( String( hex ).toLowerCase() );
		} );
		filling = false;
		paintCustom();
	} );
	$( '.volta-custom-colors input[type="color"]' ).on( 'input change', function () {
		if ( ! filling ) {
			$( '#vw-scheme-custom' ).prop( 'checked', true );
		}
		paintCustom();
	} );
}( window.jQuery ) );
