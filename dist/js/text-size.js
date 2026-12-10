/**
 * Text Size — the visitor's text-size button (roci-text-size)
 *
 * Enqueued by inc/text-size.php only on a site that declares roci-text-size.
 * A click on [data-roci-text-size] steps to the next size (100 → 115 → 130 →
 * 100 by default; the steps are the button's labels, in order), sets or
 * removes data-text-size on <html>, saves it in localStorage 'roci-text-size'
 * (which the pre-paint script reads on the next page), sets every button's
 * aria-label to the label for the new size, and announces the size through
 * one polite live region. localStorage may throw (private modes); the cycle
 * still works for the page.
 *
 * File:    dist/js/text-size.js
 * Version: 1.0.0
 * Updated: 2026-12-10
 */
( function () {
	'use strict';

	var root   = document.documentElement;
	var KEY    = 'roci-text-size';
	var STEP   = 'data-roci-text-size-step';
	var status = null;

	function labelFor( button, step ) {
		var labels = button.querySelectorAll( '[' + STEP + ']' );
		for ( var i = 0; i < labels.length; i++ ) {
			if ( labels[ i ].getAttribute( STEP ) === step ) {
				return labels[ i ];
			}
		}
		return null;
	}

	function steps( button ) {
		var out    = [];
		var labels = button.querySelectorAll( '[' + STEP + ']' );
		for ( var i = 0; i < labels.length; i++ ) {
			out.push( labels[ i ].getAttribute( STEP ) );
		}
		return out;
	}

	function current() {
		return root.getAttribute( 'data-text-size' ) || '100';
	}

	function sync( step ) {
		var buttons = document.querySelectorAll( '[data-roci-text-size]' );
		for ( var i = 0; i < buttons.length; i++ ) {
			var label = labelFor( buttons[ i ], step );
			if ( label ) {
				buttons[ i ].setAttribute( 'aria-label', label.textContent );
			}
		}
	}

	function announce( text ) {
		if ( ! status ) {
			return;
		}
		status.textContent = text;
	}

	// The live region exists before the first click, so the first change is
	// announced too.
	if ( document.querySelector( '[data-roci-text-size]' ) && document.body ) {
		status = document.createElement( 'div' );
		status.className = 'screen-reader-text';
		status.setAttribute( 'role', 'status' );
		status.setAttribute( 'aria-live', 'polite' );
		status.setAttribute( 'data-roci-text-size-live', '' );
		document.body.appendChild( status );
		sync( current() );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-roci-text-size]' ) : null;
		if ( ! button ) {
			return;
		}

		var list = steps( button );
		if ( list.length < 2 ) {
			return;
		}
		var at   = list.indexOf( current() );
		var next = list[ ( at + 1 ) % list.length ];

		if ( next === '100' ) {
			root.removeAttribute( 'data-text-size' );
		} else {
			root.setAttribute( 'data-text-size', next );
		}

		try {
			if ( next === '100' ) {
				localStorage.removeItem( KEY );
			} else {
				localStorage.setItem( KEY, next );
			}
		} catch ( e ) {}

		sync( next );

		var label = labelFor( button, next );
		announce( label ? label.getAttribute( 'data-roci-text-size-status' ) : '' );
	} );
}() );
