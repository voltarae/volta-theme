/**
 * Volta's Theme: editor scripts (no build step; plain wp.* globals).
 *
 * - Slider and Slide blocks
 * - Responsive controls (hide per screen size, stacking) on layout blocks
 * - Lightbox switch on Image and Gallery blocks
 * - Section shapes (dividers) on Group and Cover blocks
 *
 * Every saved setting is a class name or a data attribute, so content keeps working
 * (and stays readable) even if the theme is switched off.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	/* ---------------------------------------------------------------
	 * Slider
	 * ------------------------------------------------------------ */

	var SLIDE_TEMPLATE = [
		[ 'core/heading', { level: 2, placeholder: __( 'Slide heading', 'voltas-theme' ) } ],
		[ 'core/paragraph', { placeholder: __( 'Slide text, or replace these with an image or a cover.', 'voltas-theme' ) } ],
	];

	wp.blocks.registerBlockType( 'voltas-theme/slider', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps( {
				className: 'v-slider is-editing',
				style: { '--v-per-view': a.perView },
			} );
			var inner = be.useInnerBlocksProps(
				{ className: 'v-slider__track' },
				{
					allowedBlocks: [ 'voltas-theme/slide' ],
					template: [ [ 'voltas-theme/slide', {}, SLIDE_TEMPLATE ], [ 'voltas-theme/slide', {}, SLIDE_TEMPLATE ], [ 'voltas-theme/slide', {}, SLIDE_TEMPLATE ] ],
					orientation: 'horizontal',
					renderAppender: be.InnerBlocks.ButtonBlockAppender,
				}
			);
			return el(
				Fragment,
				null,
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Slider', 'voltas-theme' ) },
						el( c.TextControl, {
							label: __( 'Name for screen readers', 'voltas-theme' ),
							help: __( 'Says what the slides are, e.g. "Client testimonials". Required for accessibility.', 'voltas-theme' ),
							value: a.label,
							onChange: function ( v ) { set( { label: v } ); },
						} ),
						el( c.RangeControl, {
							label: __( 'Slides shown at once (large screens)', 'voltas-theme' ),
							help: __( 'Phones always show one; tablets at most two.', 'voltas-theme' ),
							min: 1,
							max: 4,
							value: a.perView,
							onChange: function ( v ) { set( { perView: v || 1 } ); },
						} ),
						el( c.ToggleControl, {
							label: __( 'Show slide dots', 'voltas-theme' ),
							checked: a.showDots,
							onChange: function ( v ) { set( { showDots: v } ); },
						} ),
						el( c.ToggleControl, {
							label: __( 'Play automatically', 'voltas-theme' ),
							help: __( 'Off is best for accessibility. When on, a pause button is always shown, it stops on hover or keyboard focus, and it never plays for visitors who ask for reduced motion.', 'voltas-theme' ),
							checked: a.autoplay,
							onChange: function ( v ) { set( { autoplay: v } ); },
						} ),
						a.autoplay && el( c.RangeControl, {
							label: __( 'Seconds per slide', 'voltas-theme' ),
							min: 5,
							max: 15,
							value: a.interval,
							onChange: function ( v ) { set( { interval: v || 7 } ); },
						} )
					)
				),
				el(
					'section',
					blockProps,
					! a.label && el( 'p', { className: 'v-slider__notice' }, __( 'Give this slider a name for screen readers in the block settings.', 'voltas-theme' ) ),
					el( 'div', inner )
				)
			);
		},
		save: function ( props ) {
			var a = props.attributes;
			var blockProps = be.useBlockProps.save( {
				className: 'v-slider',
				'aria-roledescription': 'carousel',
				'aria-label': a.label || 'Slideshow',
				'data-per-view': a.perView,
				'data-autoplay': a.autoplay ? a.interval : undefined,
				'data-dots': a.showDots ? '1' : '0',
				style: { '--v-per-view': a.perView },
			} );
			return el(
				'section',
				blockProps,
				el( 'div', be.useInnerBlocksProps.save( { className: 'v-slider__track', tabIndex: 0 } ) )
			);
		},
	} );

	wp.blocks.registerBlockType( 'voltas-theme/slide', {
		edit: function () {
			var blockProps = be.useBlockProps( { className: 'v-slide' } );
			var inner = be.useInnerBlocksProps( blockProps, { template: SLIDE_TEMPLATE } );
			return el( 'div', inner );
		},
		save: function () {
			return el( 'div', be.useInnerBlocksProps.save( be.useBlockProps.save( { className: 'v-slide' } ) ) );
		},
	} );

	/* ---------------------------------------------------------------
	 * Class name helpers
	 * ------------------------------------------------------------ */

	function hasClass( className, token ) {
		return ( ' ' + ( className || '' ) + ' ' ).indexOf( ' ' + token + ' ' ) !== -1;
	}

	function setClass( className, token, on ) {
		var list = ( className || '' ).split( /\s+/ ).filter( function ( t ) {
			return t && t !== token;
		} );
		if ( on ) {
			list.push( token );
		}
		return list.join( ' ' ) || undefined;
	}

	function swapClass( className, tokens, chosen ) {
		var out = className;
		tokens.forEach( function ( t ) {
			out = setClass( out, t, false );
		} );
		return chosen ? setClass( out, chosen, true ) : out;
	}

	/* ---------------------------------------------------------------
	 * Responsive controls
	 * ------------------------------------------------------------ */

	var RESPONSIVE = [
		'core/group', 'core/columns', 'core/column', 'core/cover', 'core/image', 'core/gallery',
		'core/buttons', 'core/button', 'core/heading', 'core/paragraph', 'core/media-text',
		'core/spacer', 'core/separator', 'core/list', 'core/details', 'voltas-theme/slider',
	];

	var withResponsive = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( RESPONSIVE.indexOf( props.name ) === -1 ) {
				return el( BlockEdit, props );
			}
			var cls = props.attributes.className;
			var set = function ( next ) {
				props.setAttributes( { className: next } );
			};
			var toggle = function ( token, label ) {
				return el( c.ToggleControl, {
					label: label,
					checked: hasClass( cls, token ),
					onChange: function ( on ) { set( setClass( cls, token, on ) ); },
				} );
			};
			var extra = [];
			if ( props.name === 'core/columns' ) {
				var stack = hasClass( cls, 'v-stack-tablet' ) ? 'v-stack-tablet' : '';
				extra.push(
					el( c.SelectControl, {
						key: 'stack',
						label: __( 'Put columns under each other on', 'voltas-theme' ),
						value: stack,
						options: [
							{ label: __( 'Phones (WordPress default)', 'voltas-theme' ), value: '' },
							{ label: __( 'Tablets and phones', 'voltas-theme' ), value: 'v-stack-tablet' },
						],
						help: __( 'To never stack, turn off "Stack on mobile" in the Columns settings.', 'voltas-theme' ),
						onChange: function ( v ) { set( swapClass( cls, [ 'v-stack-tablet' ], v ) ); },
					} ),
					el( c.ToggleControl, {
						key: 'rev',
						label: __( 'Reverse the order when stacked', 'voltas-theme' ),
						help: __( 'Only visual: screen readers and keyboards still follow the editor order, so use it for image-and-text pairs, not for steps.', 'voltas-theme' ),
						checked: hasClass( cls, 'v-stack-reverse' ),
						onChange: function ( on ) { set( setClass( cls, 'v-stack-reverse', on ) ); },
					} )
				);
			}
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Responsive', 'voltas-theme' ), initialOpen: false },
						toggle( 'v-hide-phone', __( 'Hide on phones (under 600px)', 'voltas-theme' ) ),
						toggle( 'v-hide-tablet', __( 'Hide on tablets (600–1023px)', 'voltas-theme' ) ),
						toggle( 'v-hide-desktop', __( 'Hide on desktops (1024px and up)', 'voltas-theme' ) ),
						el( 'p', { className: 'components-base-control__help' }, __( 'Hidden blocks are hidden from screen readers too at that size, so only hide things people can also find elsewhere.', 'voltas-theme' ) ),
						extra
					)
				)
			);
		};
	}, 'withVoltaResponsive' );

	wp.hooks.addFilter( 'editor.BlockEdit', 'voltas-theme/responsive', withResponsive );

	/* ---------------------------------------------------------------
	 * Lightbox switch on Image and Gallery
	 * ------------------------------------------------------------ */

	var withLightbox = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( props.name !== 'core/gallery' && props.name !== 'core/image' ) {
				return el( BlockEdit, props );
			}
			var cls = props.attributes.className;
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Lightbox', 'voltas-theme' ) },
						el( c.ToggleControl, {
							label: __( 'Enlarge images on click (accessible lightbox)', 'voltas-theme' ),
							help: props.name === 'core/gallery'
								? __( 'Opens a full-size viewer with next/previous, keyboard arrows, Escape to close, and each image\'s alt text and caption. Set the gallery\'s "Link to" to None.', 'voltas-theme' )
								: __( 'Set "Link to" to None. Don\'t also turn on WordPress\'s own "Expand on click".', 'voltas-theme' ),
							checked: hasClass( cls, 'v-lightbox' ),
							onChange: function ( on ) { props.setAttributes( { className: setClass( cls, 'v-lightbox', on ) } ); },
						} )
					)
				)
			);
		};
	}, 'withVoltaLightbox' );

	wp.hooks.addFilter( 'editor.BlockEdit', 'voltas-theme/lightbox', withLightbox );
	/* ---------------------------------------------------------------
	 * Section shapes (dividers) on Group and Cover
	 * ------------------------------------------------------------ */

	var cfg = window.voltaEditor || {};
	var SHAPES = [
		{ label: __( 'None', 'voltas-theme' ), value: '' },
		{ label: __( 'Wave', 'voltas-theme' ), value: 'wave' },
		{ label: __( 'Layered waves', 'voltas-theme' ), value: 'layers' },
		{ label: __( 'Curve', 'voltas-theme' ), value: 'curve' },
		{ label: __( 'Arch', 'voltas-theme' ), value: 'arch' },
		{ label: __( 'Slant', 'voltas-theme' ), value: 'slant' },
		{ label: __( 'Arrow', 'voltas-theme' ), value: 'triangle' },
		{ label: __( 'Zigzag', 'voltas-theme' ), value: 'zigzag' },
	];
	var SHAPE_COLORS = [
		{ label: __( 'Base (page background)', 'voltas-theme' ), value: '' },
		{ label: __( 'Surface (light sections)', 'voltas-theme' ), value: 'surface' },
		{ label: __( 'Primary', 'voltas-theme' ), value: 'primary' },
		{ label: __( 'Secondary', 'voltas-theme' ), value: 'secondary' },
		{ label: __( 'Accent', 'voltas-theme' ), value: 'accent' },
		{ label: __( 'Contrast', 'voltas-theme' ), value: 'contrast' },
	];

	function current( cls, prefix, list ) {
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].value && hasClass( cls, prefix + list[ i ].value ) ) {
				return list[ i ].value;
			}
		}
		return '';
	}

	function tokens( prefix, list ) {
		return list.filter( function ( o ) { return o.value; } ).map( function ( o ) { return prefix + o.value; } );
	}

	var withDividers = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( ! cfg.dividers || ( props.name !== 'core/group' && props.name !== 'core/cover' ) ) {
				return el( BlockEdit, props );
			}
			var cls = props.attributes.className;
			var set = function ( next ) {
				props.setAttributes( { className: next } );
			};
			var pick = function ( key, label, prefix, list, help ) {
				return el( c.SelectControl, {
					key: key,
					label: label,
					help: help,
					value: current( cls, prefix, list ),
					options: list,
					onChange: function ( v ) { set( swapClass( cls, tokens( prefix, list ), v ? prefix + v : '' ) ); },
				} );
			};
			var top = current( cls, 'v-div-top-', SHAPES );
			var bottom = current( cls, 'v-div-bottom-', SHAPES );
			var size = hasClass( cls, 'v-div-sm' ) ? 'v-div-sm' : ( hasClass( cls, 'v-div-lg' ) ? 'v-div-lg' : '' );
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Section shapes', 'voltas-theme' ), initialOpen: !! ( top || bottom ) },
						el( 'p', { className: 'components-base-control__help' }, __( 'A shaped edge where this section meets the one above or below. Give the section a background colour first, then pick the colour of its neighbour so they blend.', 'voltas-theme' ) ),
						pick( 'top', __( 'Top edge', 'voltas-theme' ), 'v-div-top-', SHAPES ),
						top && pick( 'topc', __( 'Colour of the section above', 'voltas-theme' ), 'v-div-c-top-', SHAPE_COLORS ),
						pick( 'bottom', __( 'Bottom edge', 'voltas-theme' ), 'v-div-bottom-', SHAPES ),
						bottom && pick( 'bottomc', __( 'Colour of the section below', 'voltas-theme' ), 'v-div-c-bottom-', SHAPE_COLORS ),
						( top || bottom ) && el( c.SelectControl, {
							key: 'size',
							label: __( 'Height', 'voltas-theme' ),
							value: size,
							options: [
								{ label: __( 'Small', 'voltas-theme' ), value: 'v-div-sm' },
								{ label: __( 'Medium', 'voltas-theme' ), value: '' },
								{ label: __( 'Large', 'voltas-theme' ), value: 'v-div-lg' },
							],
							onChange: function ( v ) { set( swapClass( cls, [ 'v-div-sm', 'v-div-lg' ], v ) ); },
						} ),
						( top || bottom ) && el( c.ToggleControl, {
							key: 'flip',
							label: __( 'Mirror left to right', 'voltas-theme' ),
							checked: hasClass( cls, 'v-div-flip' ),
							onChange: function ( on ) { set( setClass( cls, 'v-div-flip', on ) ); },
						} )
					)
				)
			);
		};
	}, 'withVoltaDividers' );

	wp.hooks.addFilter( 'editor.BlockEdit', 'voltas-theme/dividers', withDividers );
}( window.wp ) );
