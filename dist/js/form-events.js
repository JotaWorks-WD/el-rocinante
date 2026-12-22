/**
 * Form events — one generate_lead event per sent form (roci-form-events)
 *
 * Enqueued by inc/form-events.php (its header has the whole contract), only
 * with the flag and a Google tag. Config: window.rociFormEvents =
 * { target: 'ga' | 'gtm', forms: { id: label }, gravity: '1' | '' }.
 *
 * Signals:
 *   roci-forms     the roci:form-sent event from forms.js (background submit)
 *                  with lead true; or, after a page POST, the
 *                  ?roci_sent={id}&roci_ok={token} page of a form this tab has
 *                  just submitted. The token is made here per submit, posted as
 *                  roci_lead_token, kept in sessionStorage (roci_lead_form) and
 *                  dropped by the next page, so a reloaded, shared or hand-made
 *                  address sends nothing. The server decides what is a lead and
 *                  returns the token only for one (1.0.1, El Rocinante 8.32.1):
 *                  a blocked, held or flagged send shows the same success and
 *                  sends no event
 *   Gravity Forms  a [data-roci-form-event] marker in the page, now or added
 *                  later; or ?roci_lead={form id}.{one-time id}.{name}
 * forms.js takes the roci-forms parameters out of the address and leaves them in
 * window.rociFormQuery; that is read first (1.0.2, El Rocinante 8.34.1).
 * Each one-time id is sent once per tab (sessionStorage roci_lead_seen).
 *
 * No field value is ever read.
 * Hand-written, no dependencies.
 *
 * File:    dist/js/form-events.js
 * Version: 1.0.2
 * Updated: 2026-12-22
 *
 * @package ElRocinante
 */
( function () {
  'use strict';

  var cfg = window.rociFormEvents;
  if ( ! cfg || ! cfg.target ) {
    return;
  }

  // Gravity Forms' hidden AJAX frame is not a page the visitor sees.
  try {
    if ( window.frameElement && 0 === String( window.frameElement.id ).indexOf( 'gform_ajax_frame' ) ) {
      return;
    }
  } catch ( e ) {}

  // ---------------------------------------------------------------- storage --
  // Blocked storage only costs the page-POST match and the once-per-tab check.

  function read( key ) {
    try {
      return window.sessionStorage.getItem( key ) || '';
    } catch ( e ) {
      return '';
    }
  }

  function write( key, value ) {
    try {
      if ( value ) {
        window.sessionStorage.setItem( key, value );
      } else {
        window.sessionStorage.removeItem( key );
      }
    } catch ( e ) {}
  }

  var seen = read( 'roci_lead_seen' ).split( ',' ).filter( Boolean );

  function firstTime( token ) {
    if ( ! token || -1 !== seen.indexOf( token ) ) {
      return false;
    }
    seen = seen.concat( token ).slice( -20 );
    write( 'roci_lead_seen', seen.join( ',' ) );
    return true;
  }

  // ------------------------------------------------------------------- send --

  function send( system, id, name ) {
    var params = {
      form_id: String( id ),
      form_name: String( name || id ),
      form_system: system,
      page_path: window.location.pathname
    };

    if ( 'ga' === cfg.target ) {
      if ( 'function' === typeof window.gtag ) {
        window.gtag( 'event', 'generate_lead', params );
      }
      return;
    }

    params.event = 'generate_lead';
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push( params );
  }

  // ------------------------------------------------------------- roci-forms --

  function sendRoci( id ) {
    send( 'roci', id, cfg.forms && cfg.forms[ id ] );
  }

  // 32 hex characters, new for every submit. It identifies nobody.
  function newToken() {
    var bytes = new Uint8Array( 16 );
    window.crypto.getRandomValues( bytes );
    return Array.prototype.map.call( bytes, function ( b ) {
      return ( '0' + b.toString( 16 ) ).slice( -2 );
    } ).join( '' );
  }

  document.addEventListener( 'submit', function ( event ) {
    var form = event.target;
    if ( ! form || ! form.classList || ! form.classList.contains( 'roci-form' ) ) {
      return;
    }
    var id = form.querySelector( 'input[name="roci_form_id"]' );
    if ( ! id ) {
      return;
    }
    var token = newToken();
    var input = form.querySelector( 'input[name="roci_lead_token"]' );
    if ( ! input ) {
      input = document.createElement( 'input' );
      input.type = 'hidden';
      input.name = 'roci_lead_token';
      form.appendChild( input );
    }
    input.value = token;
    write( 'roci_lead_form', id.value + '.' + token );
  }, true );

  document.addEventListener( 'roci:form-sent', function ( event ) {
    var detail = event.detail || {};
    write( 'roci_lead_form', '' );
    if ( detail.form && true === detail.lead ) {
      sendRoci( detail.form );
    }
  } );

  function afterPagePost( query ) {
    var pending = read( 'roci_lead_form' );
    write( 'roci_lead_form', '' );
    var id = query.get( 'roci_sent' );
    var ok = query.get( 'roci_ok' );
    if ( pending && id && ok && pending === id + '.' + ok ) {
      sendRoci( id );
    }
  }

  // ---------------------------------------------------------- Gravity Forms --

  function sendMarker( marker ) {
    if ( firstTime( marker.getAttribute( 'data-roci-form-event' ) ) ) {
      send( 'gravity', marker.getAttribute( 'data-form-id' ), marker.getAttribute( 'data-form-name' ) );
    }
  }

  function scan( node ) {
    if ( 1 !== node.nodeType ) {
      return;
    }
    if ( node.hasAttribute( 'data-roci-form-event' ) ) {
      sendMarker( node );
    }
    Array.prototype.forEach.call( node.querySelectorAll( '[data-roci-form-event]' ), sendMarker );
  }

  function afterRedirect( query ) {
    var parts = /^(\d+)\.([a-f0-9]{16})\.([\s\S]*)$/.exec( query.get( 'roci_lead' ) || '' );
    if ( ! parts ) {
      return;
    }
    if ( firstTime( parts[ 2 ] ) ) {
      send( 'gravity', parts[ 1 ], parts[ 3 ] );
    }

    // Take the parameter out of the address; every other byte stays.
    var search = window.location.search.slice( 1 ).split( '&' ).filter( function ( pair ) {
      return 0 !== pair.indexOf( 'roci_lead=' );
    } ).join( '&' );
    window.history.replaceState( window.history.state, '', window.location.pathname + ( search ? '?' + search : '' ) + window.location.hash );
  }

  // ------------------------------------------------------------------- init --

  function init() {
    if ( window.URLSearchParams ) {
      afterPagePost( new window.URLSearchParams( window.rociFormQuery || window.location.search ) );
      afterRedirect( new window.URLSearchParams( window.location.search ) );
    }

    if ( ! cfg.gravity ) {
      return;
    }

    scan( document.body );
    if ( window.MutationObserver ) {
      new window.MutationObserver( function ( changes ) {
        changes.forEach( function ( change ) {
          Array.prototype.forEach.call( change.addedNodes, scan );
        } );
      } ).observe( document.body, { childList: true, subtree: true } );
    }
  }

  if ( 'loading' === document.readyState ) {
    document.addEventListener( 'DOMContentLoaded', init );
  } else {
    init();
  }
} )();
