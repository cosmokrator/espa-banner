/**
 * Banner for ESPA - front-end behaviour (no dependencies).
 *
 * - Close button and Escape key (when focus is inside the banner).
 * - Remembers the choice in sessionStorage (until the browser closes) or
 *   localStorage (for a number of days). No cookies are used.
 * - Keeps the focused element visible (WCAG 2.4.11): scroll padding for top and
 *   bottom positions, and scrolling the element out from under the banner.
 */
( function () {
	'use strict';

	var STORAGE_KEY = 'espaBannerDismissed';

	function remember( banner ) {
		var days = parseInt( banner.getAttribute( 'data-espa-dismiss-days' ), 10 ) || 0;
		var value = { v: banner.getAttribute( 'data-espa-version' ) };

		try {
			// Keep only one entry, so an older choice in the other storage cannot override this one.
			if ( days > 0 ) {
				value.u = Date.now() + days * 86400000;
				window.sessionStorage.removeItem( STORAGE_KEY );
				window.localStorage.setItem( STORAGE_KEY, JSON.stringify( value ) );
			} else {
				window.localStorage.removeItem( STORAGE_KEY );
				window.sessionStorage.setItem( STORAGE_KEY, JSON.stringify( value ) );
			}
		} catch ( e ) {
			// Storage can be blocked; the banner is still hidden on this page.
		}
	}

	function focusTarget() {
		var target = document.querySelector( 'main, [role="main"], #main, #content' ) || document.body;

		if ( ! target.hasAttribute( 'tabindex' ) ) {
			target.setAttribute( 'tabindex', '-1' );
			target.addEventListener(
				'blur',
				function () {
					target.removeAttribute( 'tabindex' );
				},
				{ once: true }
			);
		}

		return target;
	}

	function init() {
		var banner = document.getElementById( 'espa-banner' );

		if ( ! banner || banner.hidden ) {
			return;
		}

		var root = document.documentElement;
		var isTop = /\bespa-banner--top-/.test( banner.className );
		var isBottom = /\bespa-banner--bottom-/.test( banner.className );
		var property = isTop ? 'scrollPaddingTop' : 'scrollPaddingBottom';
		var cssProperty = isTop ? 'scroll-padding-top' : 'scroll-padding-bottom';
		var basePadding = 0;
		var originalInline = root.style[ property ];

		if ( isTop || isBottom ) {
			basePadding = parseFloat( window.getComputedStyle( root ).getPropertyValue( cssProperty ) ) || 0;
		}

		function updateScrollPadding() {
			if ( ( ! isTop && ! isBottom ) || banner.hidden ) {
				return;
			}
			var rect = banner.getBoundingClientRect();
			var top = rect.top;
			var bottom = rect.bottom;
			var button = banner.querySelector( '.espa-banner__close' );

			// The close button sits outside the box, so include it.
			if ( button ) {
				top = Math.min( top, button.getBoundingClientRect().top );
				bottom = Math.max( bottom, button.getBoundingClientRect().bottom );
			}

			var covered = isTop ? bottom : window.innerHeight - top;
			root.style[ property ] = Math.ceil( basePadding + Math.max( 0, covered ) + 8 ) + 'px';
		}

		function resetScrollPadding() {
			if ( isTop || isBottom ) {
				root.style[ property ] = originalInline;
			}
		}

		/*
		 * When keyboard focus lands on an element hidden behind the banner (for example with the
		 * middle positions, where scroll padding cannot help), scroll the page so it is visible.
		 */
		function revealFocused( event ) {
			var target = event.target;

			if ( banner.hidden || ! target || ! target.getBoundingClientRect || banner.contains( target ) ) {
				return;
			}

			var box = banner.getBoundingClientRect();
			var boxTop = box.top;
			var boxBottom = box.bottom;
			var button = banner.querySelector( '.espa-banner__close' );
			if ( button ) {
				boxTop = Math.min( boxTop, button.getBoundingClientRect().top );
				boxBottom = Math.max( boxBottom, button.getBoundingClientRect().bottom );
			}

			var el = target.getBoundingClientRect();
			var overlapX = Math.min( el.right, box.right ) - Math.max( el.left, box.left );
			var overlapY = Math.min( el.bottom, boxBottom ) - Math.max( el.top, boxTop );
			if ( overlapX <= 0 || overlapY <= 0 || overlapX * overlapY < ( el.width * el.height ) / 2 ) {
				return;
			}

			var gap = 8;
			var options = [
				el.bottom - boxTop + gap, // Move the element above the banner.
				el.top - boxBottom - gap, // Move the element below the banner.
			].filter( function ( dy ) {
				return el.top - dy >= 0 && el.bottom - dy <= window.innerHeight;
			} );

			if ( options.length ) {
				options.sort( function ( a, b ) {
					return Math.abs( a ) - Math.abs( b );
				} );
				window.scrollBy( 0, options[ 0 ] );
			}
		}

		updateScrollPadding();

		var observer = null;
		if ( 'ResizeObserver' in window ) {
			observer = new window.ResizeObserver( updateScrollPadding );
			observer.observe( banner );
		}
		window.addEventListener( 'resize', updateScrollPadding );
		document.addEventListener( 'focusin', revealFocused );

		var closeButton = banner.querySelector( '.espa-banner__close' );
		if ( ! closeButton ) {
			return;
		}

		function dismiss( moveFocus ) {
			remember( banner );
			banner.hidden = true;
			resetScrollPadding();
			window.removeEventListener( 'resize', updateScrollPadding );
			document.removeEventListener( 'focusin', revealFocused );
			if ( observer ) {
				observer.disconnect();
			}

			// The focused element disappeared: move focus to the main content.
			if ( moveFocus ) {
				focusTarget().focus( { preventScroll: true } );
			}
		}

		closeButton.addEventListener( 'click', function () {
			dismiss( true );
		} );

		banner.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key || 'Esc' === event.key ) {
				event.preventDefault();
				dismiss( true );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
