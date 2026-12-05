/**
 * Slider block: accessible carousel (WAI-ARIA Authoring Practices "carousel" pattern).
 *
 * Without JavaScript the slides are a horizontal, keyboard-scrollable strip.
 * With it: previous/next buttons, optional dots, "n of N" slide labels, a polite live
 * region, off-screen slides made inert, swipe/scroll sync, and optional autoplay that
 * has a visible pause button, stops on hover/focus, and never runs for reduced motion.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var uid = 0;

	function button( cls, label, html ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = cls;
		b.setAttribute( 'aria-label', label );
		b.innerHTML = html;
		return b;
	}

	var ICONS = {
		prev: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg>',
		next: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8.6 18.6 10 20l8-8-8-8-1.4 1.4 6.6 6.6z"/></svg>',
		pause: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 5h4v14H7zm6 0h4v14h-4z"/></svg>',
		play: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z"/></svg>',
	};

	function perViewNow( root ) {
		var wanted = parseInt( root.getAttribute( 'data-per-view' ), 10 ) || 1;
		var w = window.innerWidth;
		if ( w < 600 ) {
			return 1;
		}
		if ( w < 1024 ) {
			return Math.min( wanted, 2 );
		}
		return wanted;
	}

	function init( root ) {
		var track = root.querySelector( '.v-slider__track' );
		if ( ! track || root.classList.contains( 'is-ready' ) ) {
			return;
		}
		var slides = Array.prototype.slice.call( track.children ).filter( function ( n ) {
			return n.classList.contains( 'v-slide' );
		} );
		if ( slides.length < 2 ) {
			return;
		}
		uid++;
		var id = 'v-slider-' + uid;
		var current = 0;
		var timer = null;
		var autoplay = parseInt( root.getAttribute( 'data-autoplay' ), 10 ) || 0;
		var playing = false;
		var userPaused = false;
		var t = window.voltaSlider || {};

		track.id = id + '-track';
		track.setAttribute( 'aria-live', 'polite' );
		// The track scrolls, so it stays focusable (keyboard users can then use the arrow keys on it).
		track.setAttribute( 'tabindex', '0' );

		slides.forEach( function ( slide, i ) {
			slide.setAttribute( 'role', 'group' );
			slide.setAttribute( 'aria-roledescription', 'slide' );
			slide.setAttribute( 'aria-label', ( i + 1 ) + ' ' + ( t.of || 'of' ) + ' ' + slides.length );
		} );

		/* Controls go before the slides so keyboard users meet them first (APG). */
		var controls = document.createElement( 'div' );
		controls.className = 'v-slider__controls';

		var pauseBtn = null;
		if ( autoplay ) {
			pauseBtn = button( 'v-slider__btn v-slider__pause', t.stop || 'Stop slide show', ICONS.pause );
			pauseBtn.addEventListener( 'click', function () {
				if ( playing ) {
					userPaused = true;
					stop();
				} else {
					userPaused = false;
					start();
				}
			} );
			controls.appendChild( pauseBtn );
		}

		var prev = button( 'v-slider__btn v-slider__prev', t.prev || 'Previous slide', ICONS.prev );
		var next = button( 'v-slider__btn v-slider__next', t.next || 'Next slide', ICONS.next );
		prev.setAttribute( 'aria-controls', track.id );
		next.setAttribute( 'aria-controls', track.id );
		prev.addEventListener( 'click', function () { go( current - 1, true ); } );
		next.addEventListener( 'click', function () { go( current + 1, true ); } );
		controls.appendChild( prev );
		controls.appendChild( next );

		var dots = [];
		if ( root.getAttribute( 'data-dots' ) !== '0' ) {
			var dotWrap = document.createElement( 'div' );
			dotWrap.className = 'v-slider__dots';
			slides.forEach( function ( slide, i ) {
				var d = button( 'v-slider__dot', ( t.goTo || 'Go to slide' ) + ' ' + ( i + 1 ), '' );
				d.setAttribute( 'aria-controls', track.id );
				d.addEventListener( 'click', function () { go( i, true ); } );
				dots.push( d );
				dotWrap.appendChild( d );
			} );
			controls.appendChild( dotWrap );
		}

		root.insertBefore( controls, track );
		root.classList.add( 'is-ready' );

		function maxIndex() {
			return Math.max( 0, slides.length - perViewNow( root ) );
		}

		function update() {
			var pv = perViewNow( root );
			slides.forEach( function ( slide, i ) {
				var visible = i >= current && i < current + pv;
				slide.classList.toggle( 'is-active', visible );
				if ( visible ) {
					slide.removeAttribute( 'inert' );
					slide.removeAttribute( 'aria-hidden' );
				} else {
					slide.setAttribute( 'inert', '' );
					slide.setAttribute( 'aria-hidden', 'true' );
				}
			} );
			dots.forEach( function ( d, i ) {
				var on = i >= current && i < current + pv;
				if ( on ) {
					d.setAttribute( 'aria-current', 'true' );
				} else {
					d.removeAttribute( 'aria-current' );
				}
				d.hidden = i > maxIndex() && pv > 1 && ! on;
			} );
		}

		var scrolling = false;
		function go( index, fromUser ) {
			var max = maxIndex();
			if ( index < 0 ) {
				index = max;
			} else if ( index > max ) {
				index = 0;
			}
			current = index;
			scrolling = true;
			track.scrollTo( {
				left: slides[ index ].offsetLeft - track.offsetLeft,
				behavior: reduceMotion && reduceMotion.matches ? 'auto' : 'smooth',
			} );
			window.setTimeout( function () { scrolling = false; }, 600 );
			update();
			if ( fromUser && playing ) {
				// Restart the clock after a manual move.
				stop();
				start();
			}
		}

		/* Keep in step with swipes and trackpad scrolling. */
		var settle = null;
		track.addEventListener( 'scroll', function () {
			if ( scrolling ) {
				return;
			}
			window.clearTimeout( settle );
			settle = window.setTimeout( function () {
				var left = track.scrollLeft;
				var best = 0;
				slides.forEach( function ( slide, i ) {
					if ( Math.abs( slide.offsetLeft - track.offsetLeft - left ) < Math.abs( slides[ best ].offsetLeft - track.offsetLeft - left ) ) {
						best = i;
					}
				} );
				if ( best !== current ) {
					current = Math.min( best, maxIndex() );
					update();
				}
			}, 120 );
		}, { passive: true } );

		/* Arrow keys while focus is anywhere in the slider. */
		root.addEventListener( 'keydown', function ( e ) {
			if ( e.target.closest( 'input, textarea, select, [contenteditable]' ) ) {
				return;
			}
			if ( e.key === 'ArrowLeft' ) {
				e.preventDefault();
				go( current - 1, true );
			} else if ( e.key === 'ArrowRight' ) {
				e.preventDefault();
				go( current + 1, true );
			}
		} );

		/* Autoplay. */
		function setPauseButton() {
			if ( ! pauseBtn ) {
				return;
			}
			pauseBtn.setAttribute( 'aria-label', playing ? ( t.stop || 'Stop slide show' ) : ( t.start || 'Start slide show' ) );
			pauseBtn.innerHTML = playing ? ICONS.pause : ICONS.play;
		}
		function start() {
			if ( ! autoplay || ( reduceMotion && reduceMotion.matches ) ) {
				playing = false;
				setPauseButton();
				return;
			}
			window.clearInterval( timer );
			timer = window.setInterval( function () { go( current + 1, false ); }, autoplay * 1000 );
			playing = true;
			// While rotating, don't announce every slide (APG).
			track.setAttribute( 'aria-live', 'off' );
			setPauseButton();
		}
		function stop() {
			window.clearInterval( timer );
			playing = false;
			track.setAttribute( 'aria-live', 'polite' );
			setPauseButton();
		}
		if ( autoplay ) {
			root.addEventListener( 'mouseenter', function () { if ( playing ) { stop(); root.dataset.hoverPaused = '1'; } } );
			root.addEventListener( 'mouseleave', function () { if ( root.dataset.hoverPaused && ! userPaused && ! root.contains( document.activeElement ) ) { delete root.dataset.hoverPaused; start(); } } );
			root.addEventListener( 'focusin', function ( e ) {
				// Any keyboard focus inside stops rotation for good, except the pause button itself.
				if ( e.target !== pauseBtn && playing ) {
					userPaused = true;
					stop();
				}
			} );
			if ( reduceMotion && reduceMotion.addEventListener ) {
				reduceMotion.addEventListener( 'change', function () { if ( reduceMotion.matches ) { stop(); } } );
			}
			start();
		}

		window.addEventListener( 'resize', function () {
			current = Math.min( current, maxIndex() );
			update();
		} );
		update();
	}

	function boot() {
		document.querySelectorAll( '.v-slider' ).forEach( init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
