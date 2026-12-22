/**
 * Popups — opens and closes the page's popups (roci-popups)
 *
 * Enhances template-parts/popup.php, printed by inc/popups/popups.php. Each is
 * a native <dialog>; showModal() gives the focus trap, the inert page behind,
 * Esc and the top layer. This script adds:
 *
 *   - the triggers: a link to #popup-{slug} on this page, any element with
 *     data-roci-popup="{slug}", and an old Popup Maker trigger (popmake-{id})
 *     when rociPopups.old maps it. A link gets role="button",
 *     aria-haspopup="dialog" and the Space key; without this script it stays
 *     a link that jumps to the popup
 *   - one popup at a time; focus back to what opened it (Safari does not focus
 *     a clicked button, so the browser's own return is not enough)
 *   - closing on a press outside, only when press AND release are both outside
 *     (selecting text never closes it); off with data-roci-popup-static
 *   - the page behind does not scroll
 *   - opening on load: the address ends in #popup-{slug}, the server printed it
 *     open (a form in it was posted), or an editor's preview
 *   - PHONES: iOS lays its keyboard over the page without telling CSS, dvh
 *     included. While a popup is open, --roci-popup-vh and --roci-popup-bottom
 *     follow visualViewport, and the focused field is kept in view
 *
 * html.roci-popups-ready switches the CSS from "a section of the page" to
 * "a modal". It is set only when showModal() exists.
 *
 * Fires roci:popup-open on the dialog (bubbles; detail { slug }), after it
 * opened; forms.js creates a form's Turnstile widget then.
 *
 * Hand-written, no dependencies.
 *
 * File:    dist/js/popups.js
 * Version: 1.0.0
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */
( function () {
  'use strict';

  var cfg     = window.rociPopups || {};
  var html    = document.documentElement;
  var current = null; // the open dialog
  var opener  = null; // what gets focus back

  if ( ! window.HTMLDialogElement || ! window.HTMLDialogElement.prototype.showModal ) {
    return;
  }

  function each( list, fn ) {
    Array.prototype.forEach.call( list, fn );
  }

  function dialogFor( slug ) {
    var node = slug ? document.getElementById( 'popup-' + String( slug ).toLowerCase() ) : null;
    return node && 'DIALOG' === node.tagName ? node : null;
  }

  // The slug in a link to a popup of THIS page, or ''.
  function linkSlug( link ) {
    var match = /^#popup-([a-z0-9_-]+)$/i.exec( link.hash || '' );
    return match && link.host === window.location.host && link.pathname === window.location.pathname ? match[ 1 ] : '';
  }

  function oldSlug( node ) {
    var match = /(?:^|\s)popmake-(\d+)(?:\s|$)/.exec( node.getAttribute( 'class' ) || '' ) || /#popmake-(\d+)$/.exec( node.getAttribute( 'href' ) || '' );
    return match && cfg.old && cfg.old[ match[ 1 ] ] || '';
  }

  var TRIGGERS = 'a[href*="#popup-"], [data-roci-popup], [class*="popmake-"], a[href*="#popmake-"]';

  function slugOf( node ) {
    return node.getAttribute( 'data-roci-popup' ) || ( node.hash && linkSlug( node ) ) || oldSlug( node );
  }

  // ------------------------------------------------------------- the phone --

  var vv = window.visualViewport;

  function showField() {
    var field = document.activeElement;
    if ( ! current || ! field || ! current.contains( field ) || ! /^(INPUT|SELECT|TEXTAREA)$/.test( field.tagName ) ) {
      return;
    }
    var box  = current.getBoundingClientRect();
    var bar  = current.querySelector( '.roci-popup__bar' );
    var rect = field.getBoundingClientRect();
    if ( rect.top < box.top + ( bar ? bar.offsetHeight : 0 ) || rect.bottom > box.bottom ) {
      field.scrollIntoView( { block: 'center' } );
    }
  }

  function fit() {
    if ( ! current ) {
      return;
    }
    var bar = current.querySelector( '.roci-popup__bar' );
    if ( bar ) {
      current.style.setProperty( 'scroll-padding-top', bar.offsetHeight + 16 + 'px' );
    }
    if ( ! vv || Math.abs( vv.scale - 1 ) > 0.01 ) {
      return; // Zoomed in by hand: leave the layout alone.
    }
    var covered = Math.max( 0, html.clientHeight - vv.height - vv.offsetTop );
    if ( covered > 1 ) {
      current.style.setProperty( '--roci-popup-vh', vv.height + 'px' );
      current.style.setProperty( '--roci-popup-bottom', covered + 'px' );
    } else {
      current.style.removeProperty( '--roci-popup-vh' );
      current.style.removeProperty( '--roci-popup-bottom' );
    }
    showField();
  }

  if ( vv ) {
    vv.addEventListener( 'resize', fit );
    vv.addEventListener( 'scroll', fit );
  }

  // --------------------------------------------------------- open and close --

  function lock( on ) {
    if ( on ) {
      // The scrollbar's room, so the page does not shift sideways.
      var bar = window.innerWidth - html.clientWidth;
      html.style.paddingRight = bar > 0 ? bar + 'px' : '';
    } else {
      html.style.paddingRight = '';
    }
    html.classList.toggle( 'roci-popup-open', on );
  }

  function openPopup( dialog, from ) {
    if ( dialog === current ) {
      return;
    }
    if ( current ) {
      // From inside another popup: that one closes, and focus will go back to
      // what opened IT (this trigger is about to be hidden).
      var first = current;
      from      = first.contains( from ) ? opener : from;
      current   = null;
      first.close();
    }

    dialog.removeAttribute( 'open' );
    lock( true );
    current = dialog;
    opener  = from || null;
    dialog.showModal();
    fit();
    dialog.dispatchEvent( new CustomEvent( 'roci:popup-open', { bubbles: true, detail: { slug: dialog.id.slice( 6 ) } } ) );
  }

  function onClose( event ) {
    if ( event.target !== current ) {
      return; // Another one has already taken over.
    }
    current = null;
    lock( false );
    if ( opener && opener.isConnected ) {
      opener.focus( { preventScroll: ! opener.hasAttribute( 'data-roci-popup-far' ) } );
      opener.removeAttribute( 'data-roci-popup-far' );
    }
    opener = null;

    // Opened by the address: drop the fragment, so a reload stays closed.
    if ( window.location.hash === '#' + event.target.id ) {
      window.history.replaceState( window.history.state, '', window.location.pathname + window.location.search );
    }
  }

  function outside( dialog, event ) {
    var box = dialog.getBoundingClientRect();
    return event.target === dialog && ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom );
  }

  function bind( dialog ) {
    var pressed = false;

    dialog.addEventListener( 'close', onClose );
    dialog.addEventListener( 'pointerdown', function ( event ) {
      pressed = outside( dialog, event );
    } );
    dialog.addEventListener( 'click', function ( event ) {
      if ( event.target.closest( '[data-roci-popup-close]' ) ) {
        dialog.close();
        return;
      }
      if ( pressed && outside( dialog, event ) && ! dialog.hasAttribute( 'data-roci-popup-static' ) ) {
        dialog.close();
      }
      pressed = false;
    } );
    dialog.addEventListener( 'focusin', showField );
  }

  // --------------------------------------------------------------- triggers --

  function onClick( event ) {
    var node = event.target.closest ? event.target.closest( TRIGGERS ) : null;
    var link = event.target.closest ? event.target.closest( 'a[href^="#"]' ) : null;

    if ( event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
      return;
    }

    var dialog = node ? dialogFor( slugOf( node ) ) : null;
    if ( dialog ) {
      event.preventDefault();
      openPopup( dialog, node );
      return;
    }

    // A link inside a popup to a place on the page behind: close, then go.
    if ( current && link && current.contains( link ) && link.hash.length > 1 ) {
      var place = document.getElementById( decodeURIComponent( link.hash.slice( 1 ) ) );
      if ( place && ! current.contains( place ) ) {
        opener = null;
        current.close();
      }
    }
  }

  function onKey( event ) {
    var node = event.target;
    if ( ' ' === event.key && node.matches && node.matches( 'a[role="button"]' ) && node.matches( TRIGGERS ) && dialogFor( slugOf( node ) ) ) {
      event.preventDefault();
      node.click();
    }
  }

  function dress( node ) {
    var slug = slugOf( node );
    if ( dialogFor( slug ) ) {
      node.setAttribute( 'aria-haspopup', 'dialog' );
      if ( 'A' === node.tagName && ! node.hasAttribute( 'role' ) ) {
        node.setAttribute( 'role', 'button' );
      }
      return;
    }
    if ( cfg.missing && ( node.hasAttribute( 'data-roci-popup' ) || ( node.hash && linkSlug( node ) ) ) ) {
      var note = document.createElement( 'span' );
      note.setAttribute( 'data-roci-popup-missing', '' );
      note.style.cssText = 'display:inline-block;margin:4px;padding:4px 8px;font:14px/1.4 sans-serif;color:#000;background:#ffd54a;text-transform:none;letter-spacing:0';
      note.textContent = cfg.missing;
      node.insertAdjacentElement( 'afterend', note );
    }
  }

  // ------------------------------------------------------------------- init --

  function init() {
    html.classList.add( 'roci-popups-ready' );

    var dialogs = document.querySelectorAll( 'dialog.roci-popup' );
    each( dialogs, bind );
    each( document.querySelectorAll( TRIGGERS ), dress );
    document.addEventListener( 'click', onClick );
    document.addEventListener( 'keydown', onKey );

    var hash  = /^#popup-([a-z0-9_-]+)$/i.exec( window.location.hash );
    var first = document.querySelector( 'dialog.roci-popup[data-roci-popup-preview]' ) || document.querySelector( 'dialog.roci-popup[open]' ) || ( hash && dialogFor( hash[ 1 ] ) );
    if ( first ) {
      var from = Array.prototype.filter.call( document.querySelectorAll( TRIGGERS ), function ( node ) {
        return ! first.contains( node ) && dialogFor( slugOf( node ) ) === first;
      } )[ 0 ];
      if ( from ) {
        from.setAttribute( 'data-roci-popup-far', '' ); // The page is not at the button: let focus scroll to it.
      }
      openPopup( first, from );
    }
  }

  if ( 'loading' === document.readyState ) {
    document.addEventListener( 'DOMContentLoaded', init );
  } else {
    init();
  }
} )();
