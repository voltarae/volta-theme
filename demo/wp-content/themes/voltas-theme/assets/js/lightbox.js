/**
 * Accessible lightbox for Image and Gallery blocks with the "v-lightbox" class.
 *
 * - Each image becomes a real <button>, named from the image's short title ("Enlarge: Star
 *   cookies"), never from its alt text: alt text is the long description and belongs to the
 *   picture itself. The title comes from the Media Library title (added by the theme as
 *   data-v-title), the image's title attribute, or its caption, else "Enlarge image 2 of 8".
 * - The viewer is a native <dialog>: focus moves in and is kept there, Escape closes it,
 *   the page behind is inert, and focus returns to the button that opened it.
 * - Next/previous buttons, arrow keys, Home/End and swiping; "Image 2 of 8" and the title
 *   are announced. The full-size picture shows a loading state and says if it can't load;
 *   the pictures either side are fetched ahead so moving through is quick.
 * - Images linked somewhere other than their own file keep their link and are left alone.
 * - Respects reduced motion (no fade or slide).
 */
( function () {
	'use strict';

	var t = window.voltaLightbox || {};
	var dialog = null;
	var parts = {};
	var items = [];
	var index = 0;
	var opener = null;
	var IMAGE_URL = /\.(jpe?g|png|gif|webp|avif|svg)(\?|#|$)/i;

	function fullSrc( img ) {
		var link = img.closest( 'a' );
		if ( link && IMAGE_URL.test( link.href ) ) {
			return link.href;
		}
		var best = img.getAttribute( 'data-full' ) || img.currentSrc || img.src;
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
		return cap ? cap.textContent.replace( /\s+/g, ' ' ).trim() : '';
	}

	function titleFor( img, caption ) {
		var title = img.getAttribute( 'data-v-title' ) || img.getAttribute( 'title' ) || '';
		title = title.replace( /\s+/g, ' ' ).trim();
		if ( ! title && caption ) {
			title = caption.length > 80 ? caption.slice( 0, 77 ).replace( /\s+\S*$/, '' ) + '…' : caption;
		}
		return title;
	}

	function el( tag, cls, html ) {
		var node = document.createElement( tag );
		node.className = cls;
		if ( html ) {
			node.innerHTML = html;
		}
		return node;
	}

	function build() {
		dialog = el( 'dialog', 'v-lightbox' );
		dialog.setAttribute( 'aria-label', t.viewer || 'Image viewer' );
		dialog.innerHTML =
			'<div class="v-lightbox__frame">' +
				'<div class="v-lightbox__bar">' +
					'<p class="v-lightbox__count" aria-live="polite"></p>' +
					'<button type="button" class="v-lightbox__btn v-lightbox__close"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 6.4 17.6 5 12 10.6 6.4 5 5 6.4 10.6 12 5 17.6 6.4 19 12 13.4 17.6 19 19 17.6 13.4 12z"/></svg></button>' +
				'</div>' +
				'<figure class="v-lightbox__figure">' +
					'<div class="v-lightbox__stage"><img class="v-lightbox__img" alt="" decoding="async"><p class="v-lightbox__status" role="status"></p></div>' +
					'<figcaption class="v-lightbox__caption"><strong class="v-lightbox__title"></strong><span class="v-lightbox__text"></span></figcaption>' +
				'</figure>' +
				'<button type="button" class="v-lightbox__btn v-lightbox__prev"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg></button>' +
				'<button type="button" class="v-lightbox__btn v-lightbox__next"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8.6 18.6 10 20l8-8-8-8-1.4 1.4 6.6 6.6z"/></svg></button>' +
			'</div>';
		document.body.appendChild( dialog );
		parts = {
			stage: dialog.querySelector( '.v-lightbox__stage' ),
			img: dialog.querySelector( '.v-lightbox__img' ),
			status: dialog.querySelector( '.v-lightbox__status' ),
			title: dialog.querySelector( '.v-lightbox__title' ),
			text: dialog.querySelector( '.v-lightbox__text' ),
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

		parts.img.addEventListener( 'load', function () {
			parts.stage.classList.remove( 'is-loading', 'is-broken' );
			parts.status.textContent = '';
		} );
		parts.img.addEventListener( 'error', function () {
			parts.stage.classList.remove( 'is-loading' );
			parts.stage.classList.add( 'is-broken' );
			parts.status.textContent = t.broken || 'This image could not be loaded.';
		} );

		dialog.addEventListener( 'keydown', function ( e ) {
			var keys = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: items.length - 1 };
			if ( Object.prototype.hasOwnProperty.call( keys, e.key ) && items.length > 1 ) {
				e.preventDefault();
				show( keys[ e.key ] );
			}
		} );
		// A click on the dark area around the picture closes.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog || e.target.classList.contains( 'v-lightbox__frame' ) ) {
				dialog.close();
			}
		} );
		// Swipe left or right on touch screens.
		var startX = null;
		var startY = null;
		parts.stage.addEventListener( 'pointerdown', function ( e ) {
			startX = e.clientX;
			startY = e.clientY;
		} );
		parts.stage.addEventListener( 'pointerup', function ( e ) {
			if ( startX === null || items.length < 2 ) {
				return;
			}
			var dx = e.clientX - startX;
			var dy = e.clientY - startY;
			startX = null;
			if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( dy ) ) {
				show( dx < 0 ? index + 1 : index - 1 );
			}
		} );
		dialog.addEventListener( 'close', function () {
			document.documentElement.classList.remove( 'v-lightbox-open' );
			parts.img.removeAttribute( 'src' );
			if ( opener && document.contains( opener ) ) {
				opener.focus();
			}
		} );
	}

	function preload( i ) {
		var item = items[ ( i + items.length ) % items.length ];
		if ( item && ! item.loaded ) {
			item.loaded = true;
			( new Image() ).src = item.src;
		}
	}

	function show( i ) {
		var n = items.length;
		index = ( i + n ) % n;
		var item = items[ index ];
		var counter = n > 1 ? ( t.image || 'Image' ) + ' ' + ( index + 1 ) + ' ' + ( t.of || 'of' ) + ' ' + n : '';

		parts.stage.classList.add( 'is-loading' );
		parts.stage.classList.remove( 'is-broken' );
		parts.status.textContent = '';
		parts.img.alt = item.alt;
		parts.img.src = item.src;
		if ( parts.img.complete && parts.img.naturalWidth ) {
			parts.stage.classList.remove( 'is-loading' );
		}

		// A title made from the caption isn't shown twice: the caption says it in full.
		parts.title.textContent = item.fromCaption ? '' : item.title;
		parts.title.hidden = item.fromCaption || ! item.title;
		parts.text.textContent = item.caption;
		parts.caption.hidden = parts.title.hidden && ! item.caption;
		parts.count.textContent = counter + ( counter && item.title ? ': ' : '' ) + item.title;
		parts.prev.hidden = n < 2;
		parts.next.hidden = n < 2;
		if ( n > 1 ) {
			preload( index + 1 );
			preload( index - 1 );
		}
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
		if ( block.hasAttribute( 'data-v-lightbox-ready' ) || typeof HTMLDialogElement === 'undefined' ) {
			return;
		}
		block.setAttribute( 'data-v-lightbox-ready', '' );
		var imgs = Array.prototype.slice.call( block.querySelectorAll( 'img' ) ).filter( function ( img ) {
			var link = img.closest( 'a' );
			// Leave images that link to a page alone: that link is what the editor meant.
			return ! link || ! block.contains( link ) || IMAGE_URL.test( link.href );
		} );
		if ( ! imgs.length ) {
			return;
		}
		var group = imgs.map( function ( img ) {
			var caption = captionFor( img );
			var own = titleFor( img, '' );
			return { src: fullSrc( img ), alt: img.getAttribute( 'alt' ) || '', caption: caption, title: own || titleFor( img, caption ), fromCaption: ! own && !! caption };
		} );
		imgs.forEach( function ( img, i ) {
			var link = img.closest( 'a' );
			var title = group[ i ].title;
			var label = title
				? ( t.enlargeNamed || 'Enlarge:' ) + ' ' + title
				: ( t.enlarge || 'Enlarge image' ) + ( imgs.length > 1 ? ' ' + ( i + 1 ) + ' ' + ( t.of || 'of' ) + ' ' + imgs.length : '' );
			var trigger;
			if ( link && block.contains( link ) ) {
				trigger = link;
			} else {
				trigger = el( 'button', 'v-lightbox-trigger' );
				trigger.type = 'button';
				img.parentNode.insertBefore( trigger, img );
				trigger.appendChild( img );
			}
			trigger.setAttribute( 'aria-label', label );
			trigger.setAttribute( 'aria-haspopup', 'dialog' );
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
