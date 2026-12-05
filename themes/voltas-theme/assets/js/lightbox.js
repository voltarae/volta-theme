/**
 * Accessible lightbox for Image and Gallery blocks with the "v-lightbox" class.
 *
 * - Each image becomes a real <button> ("Enlarge image: <alt>"), so it is reachable by
 *   keyboard and announced properly. Without JavaScript the images stay plain images.
 * - The viewer is a native <dialog>: focus moves in and is kept there, Escape closes it,
 *   the page behind is inert, and focus returns to the button that opened it.
 * - Next/previous buttons and arrow keys; "Image 2 of 8" and the caption are announced.
 * - Respects reduced motion (no fade).
 */
( function () {
	'use strict';

	var t = window.voltaLightbox || {};
	var dialog = null;
	var parts = {};
	var items = [];
	var index = 0;
	var opener = null;

	function fullSrc( img ) {
		var link = img.closest( 'a' );
		if ( link && /\.(jpe?g|png|gif|webp|avif)(\?|$)/i.test( link.href ) ) {
			return link.href;
		}
		var best = img.currentSrc || img.src;
		var bestW = 0;
		( img.getAttribute( 'srcset' ) || '' ).split( ',' ).forEach( function ( part ) {
			var bits = part.trim().split( /\s+/ );
			var w = parseInt( bits[ 1 ], 10 ) || 0;
			if ( bits[ 0 ] && w > bestW ) {
				bestW = w;
				best = bits[ 0 ];
			}
		} );
		return best;
	}

	function captionFor( img ) {
		var fig = img.closest( 'figure' );
		var cap = fig && fig.querySelector( 'figcaption' );
		return cap ? cap.textContent.trim() : '';
	}

	function build() {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'v-lightbox';
		dialog.setAttribute( 'aria-label', t.viewer || 'Image viewer' );
		dialog.innerHTML =
			'<div class="v-lightbox__frame">' +
				'<figure class="v-lightbox__figure"><img class="v-lightbox__img" alt=""><figcaption class="v-lightbox__caption"></figcaption></figure>' +
				'<p class="v-lightbox__count" aria-live="polite"></p>' +
				'<button type="button" class="v-lightbox__btn v-lightbox__prev"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg></button>' +
				'<button type="button" class="v-lightbox__btn v-lightbox__next"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8.6 18.6 10 20l8-8-8-8-1.4 1.4 6.6 6.6z"/></svg></button>' +
				'<button type="button" class="v-lightbox__btn v-lightbox__close"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 6.4 17.6 5 12 10.6 6.4 5 5 6.4 10.6 12 5 17.6 6.4 19 12 13.4 17.6 19 19 17.6 13.4 12z"/></svg></button>' +
			'</div>';
		document.body.appendChild( dialog );
		parts = {
			img: dialog.querySelector( '.v-lightbox__img' ),
			caption: dialog.querySelector( '.v-lightbox__caption' ),
			count: dialog.querySelector( '.v-lightbox__count' ),
			prev: dialog.querySelector( '.v-lightbox__prev' ),
			next: dialog.querySelector( '.v-lightbox__next' ),
			close: dialog.querySelector( '.v-lightbox__close' ),
		};
		parts.prev.setAttribute( 'aria-label', t.prev || 'Previous image' );
		parts.next.setAttribute( 'aria-label', t.next || 'Next image' );
		parts.close.setAttribute( 'aria-label', t.close || 'Close' );
		parts.prev.addEventListener( 'click', function () { show( index - 1 ); } );
		parts.next.addEventListener( 'click', function () { show( index + 1 ); } );
		parts.close.addEventListener( 'click', function () { dialog.close(); } );
		dialog.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowLeft' ) {
				e.preventDefault();
				show( index - 1 );
			} else if ( e.key === 'ArrowRight' ) {
				e.preventDefault();
				show( index + 1 );
			}
		} );
		// Click on the dark backdrop closes.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			document.documentElement.classList.remove( 'v-lightbox-open' );
			if ( opener ) {
				opener.focus();
			}
		} );
	}

	function show( i ) {
		var n = items.length;
		index = ( i + n ) % n;
		var item = items[ index ];
		parts.img.src = item.src;
		parts.img.alt = item.alt;
		parts.caption.textContent = item.caption;
		parts.caption.hidden = ! item.caption;
		parts.count.textContent = n > 1 ? ( t.image || 'Image' ) + ' ' + ( index + 1 ) + ' ' + ( t.of || 'of' ) + ' ' + n : '';
		parts.prev.hidden = n < 2;
		parts.next.hidden = n < 2;
	}

	function open( group, i, trigger ) {
		if ( ! dialog ) {
			build();
		}
		items = group;
		opener = trigger;
		show( i );
		document.documentElement.classList.add( 'v-lightbox-open' );
		dialog.showModal();
		parts.close.focus();
	}

	function setup( block ) {
		var imgs = Array.prototype.slice.call( block.querySelectorAll( 'img' ) );
		if ( ! imgs.length || typeof HTMLDialogElement === 'undefined' ) {
			return;
		}
		var group = imgs.map( function ( img ) {
			return { src: fullSrc( img ), alt: img.getAttribute( 'alt' ) || '', caption: captionFor( img ) };
		} );
		imgs.forEach( function ( img, i ) {
			var link = img.closest( 'a' );
			var label = ( t.enlarge || 'Enlarge image' ) + ( img.alt ? ': ' + img.alt : ' ' + ( i + 1 ) + ( imgs.length > 1 ? ' ' + ( t.of || 'of' ) + ' ' + imgs.length : '' ) );
			var trigger;
			if ( link && block.contains( link ) ) {
				// Image already linked to its file: use the link, add the dialog behaviour.
				trigger = link;
				trigger.setAttribute( 'aria-label', label );
				trigger.setAttribute( 'aria-haspopup', 'dialog' );
			} else {
				trigger = document.createElement( 'button' );
				trigger.type = 'button';
				trigger.className = 'v-lightbox-trigger';
				trigger.setAttribute( 'aria-label', label );
				trigger.setAttribute( 'aria-haspopup', 'dialog' );
				img.parentNode.insertBefore( trigger, img );
				trigger.appendChild( img );
			}
			trigger.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				open( group, i, trigger );
			} );
		} );
	}

	function boot() {
		document.querySelectorAll( '.v-lightbox.wp-block-gallery, .wp-block-image.v-lightbox, figure.v-lightbox' ).forEach( function ( block ) {
			// Galleries hold image blocks: only set up the outer gallery once.
			if ( block.parentElement && block.parentElement.closest( '.wp-block-gallery.v-lightbox' ) ) {
				return;
			}
			if ( block.tagName !== 'DIALOG' ) {
				setup( block );
			}
		} );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
