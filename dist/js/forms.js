/**
 * Forms — Front-end JS (ENHANCEMENT ONLY)
 *
 * Drives template-parts/form.php. Every form works without this file: it
 * posts to its own page, validates and confirms on the server, and the part's
 * autofocus puts focus on the error summary or the success message. This
 * script only:
 *
 *   1. marks the submission as coming from a browser that ran JavaScript
 *      (roci_js = 1) — so a missing Turnstile token reads as "complete the
 *      check", not as a no-JS visitor (who is held instead);
 *   2. moves focus to [data-roci-focus] (the error summary or the success
 *      message) where the browser did not honour autofocus;
 *   3. makes each error-summary link FOCUS its field, not just scroll to it;
 *   4. SUBMITS IN THE BACKGROUND (1.1.0, El Rocinante 8.0.1): fetch() to
 *      POST roci/v1/form/{id} (inc/forms/forms-rest.php — the same server
 *      pipeline as the page POST), then draws the result IN PLACE, with the
 *      part's own classes and ids:
 *        errors   the summary (first in the form), each field's message above
 *                 its control, aria-invalid + aria-describedby (help + error)
 *                 set on the control and cleared from fixed ones; the values
 *                 stay as typed; Turnstile is reset; focus → the summary
 *        success  the form is replaced by the success message (the part's
 *                 "sent" markup); focus → the message
 *      Focus moves without the browser's own scroll (preventScroll), then ONE
 *      scroll of ours, only when needed (1.1.1): on success the view lands on
 *      the START OF THE FORM'S SECTION (a [data-roci-form-anchor] ancestor
 *      when a child sets one, else closest( 'section' ), else the message), so
 *      the section's prompt, heading and intro stay above the message; on
 *      errors, on the summary. Every scroll clears the sticky / fixed header
 *      (headerOffset(): html's scroll-padding-top when set, else the measured
 *      header + admin bar) plus 24px. Smooth unless reduced motion. No reload,
 *      so no page transition runs.
 *   5. while sending: the button is disabled (and aria-disabled), its label
 *      reads "Sending…", the form is aria-busy and a polite status line says
 *      "Sending…" for screen readers; a second submit is ignored.
 *   6. reCAPTCHA v3 (1.2.0, El Rocinante 8.14.0): on a form with the hidden
 *      input[data-roci-recaptcha], makes the token at submit time
 *      (grecaptcha.execute with the input's site key and action) before the
 *      background send AND before the page POST (no fetch, or the fetch
 *      failed — a fresh token then). Turnstile forms are untouched: their
 *      widget fills cf-turnstile-response itself.
 *   7. timing (1.3.0, El Rocinante 8.15.0): on submit, adds roci_elapsed_ms —
 *      the milliseconds since this script made the form interactive — to
 *      every path (background and page POST). Measured here, never printed by
 *      the server, so a cached page stays correct. The server flags a
 *      submission sent faster than roci_forms_min_seconds (3 s).
 *   8. (1.4.0, El Rocinante 8.24.0) each error-summary line is the reply's
 *      `lines` entry, "{Label}: {message}", built by the server
 *      (roci_form_summary_line()), so the background submit and the page POST
 *      say exactly the same; and as the visitor fixes a field, the field
 *      drops its error state (aria-invalid, its message, the error id in
 *      aria-describedby, --invalid) once it looks valid by the server's rules
 *      (looksValid()). This script writes NO message of its own: every
 *      string comes from PHP (rociForms, from roci_form_strings()).
 *   9. (1.4.1, El Rocinante 8.24.1) sets form.noValidate = true at start, so
 *      every error is the site's own. Since 1.4.2 (8.24.2) the part prints
 *      novalidate again (the no-JS visitor gets the server's summary, not a
 *      browser pop-up), so this line is a harmless belt-and-braces.
 *  10. (1.4.2, El Rocinante 8.24.2) a web-address field is type="text"
 *      inputmode="url" (type="url" refused "example.com"); looksValid()
 *      recognises it by inputmode as well as by type.
 *
 *  11. (1.5.0, El Rocinante 8.32.0) after a background success, fires
 *      roci:form-sent on document, detail { form, lead } (1.5.1, 8.32.1:
 *      lead is the reply's own flag, true only for a submission that passed
 *      and was stored). No field value. Used by form-events.js; nothing
 *      listens otherwise.
 *
 *  12. (1.6.0, El Rocinante 8.33.0) radio and checkbox fields. A group is the
 *      part's fieldset[data-roci-group]: its message goes above the options,
 *      aria-describedby on the fieldset, aria-invalid on the fieldset (radio)
 *      or on each box (checkbox), and it clears once something is chosen. A
 *      phone number, a number and a date clear by the server's rules.
 *
 *  13. (1.7.0, El Rocinante 8.34.0) a form in a popup (dialog.roci-popup, opened
 *      by popups.js): results scroll the popup, never the page behind it, and
 *      its Turnstile widget (.roci-turnstile-later) is created when the popup
 *      opens, or at once when popups.js is not running. And after a page POST
 *      focus STAYS on the summary: the address's fragment names the form, which
 *      cannot take focus, so Chrome drops focus once the page has loaded; a
 *      focus lost that way is put back (holdFocus()).
 *
 *  14. (1.7.1, El Rocinante 8.34.1) once a page-POST success is shown, takes
 *      roci_sent, roci_v, roci_ok and roci_at out of the address
 *      (cleanAddress()), so a reload shows the form again. Every other
 *      parameter and the fragment stay. The address as it arrived is kept in
 *      window.rociFormQuery for form-events.js, which may run later.
 *
 *  15. (1.8.0, El Rocinante 8.39.0) fields shown only when an earlier choice has a given
 *      answer: [data-roci-show-if], the server's rule. This script only draws it; the
 *      server decides again on every send (roci_form_field_shown()).
 *        - a field that is not shown is hidden and its controls are disabled, so the
 *          browser does not send them; what was typed stays, and is there again when
 *          the field comes back;
 *        - asked in form order, on load, on every change and on pageshow (a browser
 *          that goes back fills the form in again); a field whose own condition field
 *          is hidden is hidden too, with "is not" as well;
 *        - ⚠ hidden at once, but DISABLED ONLY FROM THE FIRST pageshow ON: a browser that
 *          goes back does not fill in a disabled control, and what was typed was lost;
 *        - fields are found by name inside their own form, so popups and second copies
 *          of a form answer for themselves;
 *        - ONE change listener per form, added once: a send replaces no control;
 *        - after a visitor's change, [data-roci-rules-status] says what appeared or
 *          went, once they have stopped for STATUS_WAIT_MS. Focus never moves;
 *        - a field with an error from the server is shown whatever the rule in the page
 *          says: the page may be an old copy from a cache;
 *        - a summary link to a hidden field goes to the field that decides.
 *
 * FALLBACK — THE PAGE POST, UNCHANGED: no fetch / FormData / endpoint, a
 * form without its root id or roci_form_id input, a network failure, or a
 * reply that is not the endpoint's JSON (a 5xx, a firewall page, a 404) → the
 * form is submitted the old way (form.submit()), which posts, reloads and
 * lands on #roci-form-{id}. A control without the part's
 * roci-form-{id}-{field} id still gets its message — in the summary only.
 *
 * Config: window.rociForms = { endpoint, sending, errorPrefix, headerSelector }
 * (wp_localize_script in the parent's functions.php; sending and errorPrefix
 * from roci_form_strings() since 8.24.0; headerSelector through
 * the roci_forms_header_selector filter). Registered in the footer and
 * enqueued only by the form part. Hand-written, no dependencies. Scoped to
 * .roci-form.
 *
 * NO-JS FRAGMENT LANDING is the site's own header offset, not this file's:
 * html { scroll-padding-top } or scroll-margin-top on the target. The parent
 * deliberately sets neither on html — scroll-padding and scroll-margin ADD UP,
 * and children already offset #main-content and their sections with
 * scroll-margin-top.
 *
 * File:    dist/js/forms.js
 * Version: 1.8.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

( function () {
  'use strict';

  var cfg = window.rociForms || {};

  var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

  function each( list, fn ) {
    Array.prototype.forEach.call( list, fn );
  }

  function el( tag, className, text ) {
    var node = document.createElement( tag );
    if ( className ) {
      node.className = className;
    }
    if ( text ) {
      node.textContent = text;
    }
    return node;
  }

  // Room left between the header (or the viewport top) and what scrolls in.
  var BREATHING = 24;

  function viewHeight() {
    return window.innerHeight || document.documentElement.clientHeight;
  }

  function scrollTop() {
    return window.pageYOffset || document.documentElement.scrollTop || 0;
  }

  // What covers the top of the viewport (1.1.1). The site's own
  // html { scroll-padding-top } when it sets one — the same offset its anchor
  // jumps and focus use (it already includes the admin bar where the site
  // added it). Otherwise MEASURED: the header (rociForms.headerSelector,
  // default "#site-header, .site-header") when it is fixed or sticky, plus a
  // fixed admin bar.
  function headerOffset() {
    var root = document.documentElement;
    var pad  = String( window.getComputedStyle( root ).getPropertyValue( 'scroll-padding-top' ) || '' ).trim();
    var n    = parseFloat( pad );

    if ( pad && 'auto' !== pad && ! isNaN( n ) && n > 0 ) {
      return /%$/.test( pad ) ? n / 100 * viewHeight() : n;
    }

    var offset = 0;
    var header = document.querySelector( cfg.headerSelector || '#site-header, .site-header' );
    if ( header ) {
      var position = window.getComputedStyle( header ).position;
      if ( 'fixed' === position || 'sticky' === position ) {
        offset += header.getBoundingClientRect().height;
      }
    }
    var bar = document.getElementById( 'wpadminbar' );
    if ( bar && 'fixed' === window.getComputedStyle( bar ).position ) {
      offset += bar.getBoundingClientRect().height;
    }
    return offset;
  }

  // Bring `anchor`'s top into view below the header, with `must` (the thing
  // that has to be read: the summary, the success message) fully on screen.
  // Only when needed: the anchor's top is above the viewport or under the
  // header, or `must` runs off the bottom. If the anchor is so tall that
  // `must` would still end below the fold, `must` becomes the anchor.
  function revealBelowHeader( anchor, must ) {
    // 1.7.0: in an open popup the popup scrolls, under its own bar.
    var popup = openPopupOf( must );
    if ( popup ) {
      var bar   = popup.querySelector( '.roci-popup__bar' );
      var above = popup.getBoundingClientRect().top + ( bar ? bar.offsetHeight : 0 );
      var rect  = must.getBoundingClientRect();
      if ( rect.top < above || rect.bottom > popup.getBoundingClientRect().bottom ) {
        popup.scrollTop += rect.top - above - BREATHING;
      }
      return;
    }

    var offset = headerOffset();
    var view   = viewHeight();
    var top    = anchor.getBoundingClientRect().top;
    var mRect  = must.getBoundingClientRect();

    if ( top >= offset && top < view && mRect.bottom <= view ) {
      return; // Already in view, clear of the header.
    }

    if ( anchor !== must && mRect.bottom - top + offset + BREATHING > view ) {
      top = mRect.top;
    }

    var y = Math.max( 0, scrollTop() + top - offset - BREATHING );
    try {
      window.scrollTo( { top: y, behavior: reduceMotion ? 'auto' : 'smooth' } );
    } catch ( e ) {
      window.scrollTo( 0, y );
    }
  }

  // 1.7.0. The modal popup a node sits in, or null.
  function openPopupOf( node ) {
    return document.documentElement.classList.contains( 'roci-popups-ready' ) && node.closest ? node.closest( 'dialog.roci-popup[open]' ) : null;
  }

  // 1.7.0. Keep the focus this script gave on load until the visitor does
  // something: the browser's jump to the fragment drops it. Checked after load
  // too: a window in the background gets no blur event.
  function holdFocus( target ) {
    var events  = [ 'pointerdown', 'keydown', 'wheel', 'touchstart' ];
    var stopped = false;

    function stop() {
      stopped = true;
      target.removeEventListener( 'blur', back );
      events.forEach( function ( name ) {
        document.removeEventListener( name, stop, true );
      } );
    }

    function back() {
      window.setTimeout( function () {
        var now = document.activeElement;
        if ( ! stopped && target.isConnected && ( ! now || now === document.body ) ) {
          focusQuietly( target );
        }
      }, 0 );
    }

    target.addEventListener( 'blur', back );
    events.forEach( function ( name ) {
      document.addEventListener( name, stop, true );
    } );
    window.addEventListener( 'load', function () {
      if ( ! stopped ) {
        window.setTimeout( back, 0 );
        window.setTimeout( back, 250 );
      }
      window.setTimeout( stop, 2000 );
    } );
  }

  // Focus without the browser's own jump (one scroll only: ours).
  function focusQuietly( target ) {
    try {
      target.focus( { preventScroll: true } );
    } catch ( e ) {
      target.focus();
    }
  }

  // Where the view lands after a success: a child's [data-roci-form-anchor]
  // ancestor, else the form's <section> (eyebrow, heading and intro stay above
  // the message), else the message itself.
  function successAnchor( node, message ) {
    var anchor = node.parentNode && node.parentNode.closest ? node.parentNode.closest( '[data-roci-form-anchor]' ) : null;
    if ( ! anchor && node.closest ) {
      anchor = node.closest( 'section' );
    }
    return anchor || message;
  }

  // Summary links focus their field (page-rendered and drawn summaries alike).
  function bindSummaryLinks( root ) {
    each( root.querySelectorAll( '.roci-form__errors-list a[href^="#"]' ), function ( link ) {
      if ( link.getAttribute( 'data-roci-bound' ) ) {
        return;
      }
      link.setAttribute( 'data-roci-bound', '1' );
      link.addEventListener( 'click', function ( event ) {
        var field = document.getElementById( link.getAttribute( 'href' ).slice( 1 ) );
        if ( field && root.rociRules ) {
          field = root.rociRules.reach( field ); // 1.8.0
        }
        if ( field ) {
          event.preventDefault();
          field.focus();
        }
      } );
    } );
  }

  // ------------------------------------------------------------------ rules --

  // 1.8.0. How long a visitor has to leave the form alone before the change is said:
  // arrow keys in a radio group or a select change it at every step.
  var STATUS_WAIT_MS = 500;

  // The controls of one field, by name: [] when this form has no such field.
  function controlsOf( root, fieldId ) {
    var name = 'roci_fields[' + fieldId + ']';
    return Array.prototype.filter.call( root.elements, function ( control ) {
      return control.name === name || control.name === name + '[]';
    } );
  }

  function answersOf( controls ) {
    return controls.filter( function ( control ) {
      return ( 'radio' !== control.type && 'checkbox' !== control.type ) || control.checked;
    } ).map( function ( control ) {
      return control.value;
    } ).filter( function ( value ) {
      return '' !== value;
    } );
  }

  function ruledBox( node ) {
    return node && node.closest ? node.closest( '[data-roci-show-if]' ) : null;
  }

  function bindRules( root ) {
    var items  = [];
    var status = root.querySelector( '[data-roci-rules-status]' );
    var timer  = 0;
    var filled = 'complete' === document.readyState; // The browser has filled the form in.

    each( root.querySelectorAll( '[data-roci-show-if]' ), function ( box ) {
      var rule;
      try {
        rule = JSON.parse( box.getAttribute( 'data-roci-show-if' ) );
      } catch ( e ) {}
      if ( ! rule || ! rule.field || ! ( rule.is || rule.is_not ) ) {
        return;
      }

      // The note is for a page without this script.
      each( box.querySelectorAll( '.roci-form__rule' ), function ( note ) {
        each( root.querySelectorAll( '[aria-describedby~="' + note.id + '"]' ), function ( node ) {
          var ids = node.getAttribute( 'aria-describedby' ).split( /\s+/ ).filter( function ( id ) {
            return id && id !== note.id;
          } );
          if ( ids.length ) {
            node.setAttribute( 'aria-describedby', ids.join( ' ' ) );
          } else {
            node.removeAttribute( 'aria-describedby' );
          }
        } );
        note.parentNode.removeChild( note );
      } );

      items.push( { box: box, rule: rule, forced: false, said: false } );
    } );

    if ( ! items.length ) {
      return;
    }

    function holds( item ) {
      var controls = controlsOf( root, item.rule.field );
      if ( ! controls.length ) {
        return true; // Not in the page, so nobody could answer it.
      }
      var decider = ruledBox( controls[ 0 ] );
      if ( decider && decider.hidden ) {
        return false;
      }
      var hit = answersOf( controls ).some( function ( value ) {
        return ( item.rule.is || item.rule.is_not ).indexOf( value ) >= 0;
      } );
      return item.rule.is ? hit : ! hit;
    }

    function draw( item ) {
      var on = item.forced || holds( item );
      item.box.hidden = ! on;
      each( item.box.querySelectorAll( 'input, select, textarea' ), function ( control ) {
        control.disabled = filled && ! on;
      } );
    }

    // Without a word: on load, and when the server's answer is drawn.
    function quietly() {
      window.clearTimeout( timer );
      timer = 0;
      items.forEach( function ( item ) {
        draw( item );
        item.said = item.box.hidden;
      } );
    }

    // What is different from the last time it was said.
    function say() {
      var text = [];
      timer = 0;
      [ [ false, 'data-roci-shown' ], [ true, 'data-roci-hidden' ] ].forEach( function ( kind ) {
        var names = items.filter( function ( item ) {
          return item.said !== item.box.hidden && kind[ 0 ] === item.box.hidden;
        } ).map( function ( item ) {
          return item.box.getAttribute( 'data-roci-name' );
        } );
        if ( names.length ) {
          text.push( ( root.getAttribute( kind[ 1 ] ) || '' ).split( '%s' ).join( names.join( ', ' ) ) );
        }
      } );
      items.forEach( function ( item ) {
        item.said = item.box.hidden;
      } );
      if ( status && text.length ) {
        status.textContent = text.join( ' ' );
      }
    }

    // Whether a field's rule looks at `name`, itself or through the field it looks at.
    function follows( item, name ) {
      return items.some( function ( other ) {
        var up = 0 <= items.indexOf( other ) && items.indexOf( other ) < items.indexOf( item );
        return up && controlsOf( root, item.rule.field ).some( function ( control ) {
          return other.box.contains( control );
        } ) && follows( other, name );
      } ) || 'roci_fields[' + item.rule.field + ']' === name.replace( /\[\]$/, '' );
    }

    root.addEventListener( 'change', function ( event ) {
      var name = event.target && event.target.name ? event.target.name : '';
      items.forEach( function ( item ) {
        if ( item.forced && follows( item, name ) ) {
          item.forced = false;
        }
        draw( item );
      } );
      window.clearTimeout( timer );
      timer = window.setTimeout( say, STATUS_WAIT_MS );
    } );

    // The first pageshow comes after everything has loaded; a change the visitor made
    // before that is still to be said.
    window.addEventListener( 'pageshow', function () {
      filled = true;
      if ( timer ) {
        items.forEach( draw );
      } else {
        quietly();
      }
    } );

    root.rociRules = {
      // Show the fields the server has something to say about.
      force: function ( fieldIds ) {
        items.forEach( function ( item ) {
          item.forced = false;
          item.forced = fieldIds.some( function ( fieldId ) {
            return controlsOf( root, fieldId ).some( function ( control ) {
              return item.box.contains( control );
            } );
          } ) && ! holds( item );
          draw( item );
        } );
        quietly();
      },
      // The control itself, or, while it is hidden, the one that decides about it.
      reach: function ( control ) {
        for ( var i = 0; i <= items.length; i++ ) {
          var box  = ruledBox( control );
          var item = box && box.hidden ? items.filter( function ( one ) {
            return one.box === box;
          } )[ 0 ] : null;
          if ( ! item ) {
            break;
          }
          var controls = controlsOf( root, item.rule.field );
          control = controls.filter( function ( one ) {
            return one.checked;
          } )[ 0 ] || controls[ 0 ];
        }
        return control;
      }
    };

    // Errors the page came with (a page POST).
    root.rociRules.force( items.filter( function ( item ) {
      return item.box.classList.contains( 'roci-form__field--invalid' );
    } ).map( function ( item ) {
      return ( item.box.querySelector( '[name^="roci_fields["]' ).name.match( /^roci_fields\[([^\]]*)\]/ ) || [] )[ 1 ];
    } ) );
  }

  // ---------------------------------------------------------------- sending --

  function statusLine( root ) {
    var line = root.querySelector( '[data-roci-status]' );
    if ( ! line ) {
      line = el( 'span', 'screen-reader-text' );
      line.setAttribute( 'role', 'status' );
      line.setAttribute( 'data-roci-status', '' );
      var actions = root.querySelector( '.roci-form__actions' ) || root;
      actions.appendChild( line );
    }
    return line;
  }

  function setSending( root, on ) {
    var button = root.querySelector( 'button[type="submit"]' );

    if ( on ) {
      root.setAttribute( 'data-roci-sending', '1' );
      root.setAttribute( 'aria-busy', 'true' );
    } else {
      root.removeAttribute( 'data-roci-sending' );
      root.removeAttribute( 'aria-busy' );
    }

    if ( button ) {
      if ( on ) {
        if ( ! button.hasAttribute( 'data-roci-label' ) ) {
          button.setAttribute( 'data-roci-label', button.textContent );
        }
        if ( cfg.sending ) {
          button.textContent = cfg.sending;
        }
        button.disabled = true;
        button.setAttribute( 'aria-disabled', 'true' );
      } else {
        if ( button.hasAttribute( 'data-roci-label' ) ) {
          button.textContent = button.getAttribute( 'data-roci-label' );
          button.removeAttribute( 'data-roci-label' );
        }
        button.disabled = false;
        button.removeAttribute( 'aria-disabled' );
      }
    }

    if ( cfg.sending ) {
      statusLine( root ).textContent = on ? cfg.sending : '';
    }
  }

  // ----------------------------------------------------------------- errors --

  // 1.6.0. The radio / checkbox group a control belongs to, or null.
  function groupOf( control ) {
    return control.closest ? control.closest( '[data-roci-group]' ) : null;
  }

  // A group's state: aria-invalid belongs on the fieldset of a radio group
  // (role="radiogroup"), and on each box of a checkbox group.
  function markGroup( group, on ) {
    var targets = 'radiogroup' === group.getAttribute( 'role' ) ? [ group ] : group.querySelectorAll( 'input' );
    each( targets, function ( node ) {
      if ( on ) {
        node.setAttribute( 'aria-invalid', 'true' );
      } else {
        node.removeAttribute( 'aria-invalid' );
      }
    } );
  }

  // Drop a removed message's id from the group's description.
  function undescribe( group ) {
    var ids = ( group.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function ( id ) {
      return id && ! /-error$/.test( id );
    } );
    if ( ids.length ) {
      group.setAttribute( 'aria-describedby', ids.join( ' ' ) );
    } else {
      group.removeAttribute( 'aria-describedby' );
    }
  }

  function clearErrors( root ) {
    each( root.querySelectorAll( '[data-roci-group]' ), function ( group ) {
      markGroup( group, false );
      undescribe( group );
    } );

    var old = root.querySelector( '.roci-form__errors' );
    if ( old ) {
      old.parentNode.removeChild( old );
    }
    each( root.querySelectorAll( '.roci-form__error' ), function ( node ) {
      node.parentNode.removeChild( node );
    } );
    each( root.querySelectorAll( '.roci-form__field--invalid' ), function ( node ) {
      node.classList.remove( 'roci-form__field--invalid' );
    } );
    each( root.querySelectorAll( '[aria-invalid]' ), function ( control ) {
      control.removeAttribute( 'aria-invalid' );
      var ids = ( control.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function ( id ) {
        return id && id !== control.id + '-error';
      } );
      if ( ids.length ) {
        control.setAttribute( 'aria-describedby', ids.join( ' ' ) );
      } else {
        control.removeAttribute( 'aria-describedby' );
      }
    } );
    root.classList.remove( 'roci-form--has-errors' );
  }

  function showErrors( root, reply ) {
    clearErrors( root );

    var errors = reply.errors || {};
    var notes  = reply.notes || [];

    if ( root.rociRules ) {
      root.rociRules.force( Object.keys( errors ) );
    }

    var list   = el( 'ul', 'roci-form__errors-list' );

    // 1.4.0: each summary line is the server's own ("{Label}: {message}",
    // roci_form_summary_line()), so it matches the page POST word for word.
    var lines = reply.lines || {};

    Object.keys( errors ).forEach( function ( fieldId ) {
      var message = String( errors[ fieldId ] );
      var line    = lines[ fieldId ] ? String( lines[ fieldId ] ) : message;
      var control = document.getElementById( root.id + '-' + fieldId );
      var item    = el( 'li' );

      if ( control ) {
        var field = control.closest( '.roci-form__field' );
        if ( field ) {
          field.classList.add( 'roci-form__field--invalid' );
        }

        // The part's order: label · help · error · control.
        var error = el( 'p', 'roci-form__error' );
        error.id = control.id + '-error';
        if ( cfg.errorPrefix ) {
          error.appendChild( el( 'span', 'screen-reader-text', cfg.errorPrefix + ' ' ) );
        }
        error.appendChild( document.createTextNode( message ) );
        // 1.6.0: a choice's message goes above its options, not inside one.
        var group = groupOf( control );
        var box   = control.closest( '.roci-form__options' ) || control;
        box.parentNode.insertBefore( error, box );

        if ( group ) {
          markGroup( group, true );
        } else {
          control.setAttribute( 'aria-invalid', 'true' );
        }
        var ids = [];
        if ( document.getElementById( control.id + '-help' ) ) {
          ids.push( control.id + '-help' );
        }
        ids.push( error.id );
        ( group || control ).setAttribute( 'aria-describedby', ids.join( ' ' ) );

        var link = el( 'a', '', line );
        link.href = '#' + control.id;
        item.appendChild( link );
      } else {
        item.textContent = line;
      }

      list.appendChild( item );
    } );

    notes.forEach( function ( note ) {
      list.appendChild( el( 'li', '', String( note ) ) );
    } );

    var summary = el( 'div', 'roci-form__errors' );
    summary.id = root.id + '-errors';
    summary.setAttribute( 'tabindex', '-1' );
    summary.setAttribute( 'data-roci-focus', '' );
    summary.appendChild( el( 'h2', 'roci-form__errors-title', reply.summary || '' ) );
    summary.appendChild( list );

    root.insertBefore( summary, root.firstChild );
    root.classList.add( 'roci-form--has-errors' );
    bindSummaryLinks( root );

    // A token is single-use: a fresh check for the next attempt.
    var widget = root.querySelector( '.cf-turnstile' );
    if ( widget && window.turnstile && 'function' === typeof window.turnstile.reset ) {
      try {
        window.turnstile.reset( widget );
      } catch ( e ) {}
    }

    focusQuietly( summary );
    revealBelowHeader( summary, summary );
  }

  // ------------------------------------------------------- fixed in place --

  // 1.4.0 (El Rocinante 8.24.0). Whether a control now LOOKS valid, by the
  // server's own rules (roci_validate_form()): required and empty, over its
  // maxlength, an email without name@domain.tld, a web address without a dot
  // in its host, a select on its empty prompt. Only used to CLEAR an error the
  // server reported; this script never writes a message of its own, and the
  // server checks everything again on the next send.
  function looksValid( control ) {
    var value    = String( control.value || '' ).trim();
    // required is the attribute the part prints (8.24.2 dropped the redundant
    // aria-required); aria-required is still honoured for a child's group.
    var required = control.required || 'true' === control.getAttribute( 'aria-required' );

    if ( 'checkbox' === control.type ) {
      return control.checked || ! required;
    }
    if ( '' === value ) {
      return ! required;
    }
    if ( 'tel' === control.type ) {
      var digits = value.replace( /\D/g, '' ).length;
      return /^\+?[0-9 ().-]+$/.test( value ) && digits >= 7 && digits <= 15;
    }
    if ( 'number' === control.type || 'date' === control.type ) {
      // min, max and step: the browser reads them the way the server does.
      return ! control.validity || control.validity.valid;
    }
    if ( control.maxLength > 0 && value.length > control.maxLength ) {
      return false;
    }
    if ( 'email' === control.type ) {
      return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( value );
    }
    if ( 'url' === control.type || 'url' === control.getAttribute( 'inputmode' ) ) {
      var host = value.replace( /^https?:\/\//i, '' ).split( /[\/?#]/ )[ 0 ];
      return /^[^\s.]+(\.[^\s.]+)+$/.test( host );
    }
    return true;
  }

  // An invalid control that now looks valid loses its error state: the
  // aria-invalid, its message above it, the error id in aria-describedby
  // (the help id stays) and the field's --invalid class. The summary stays
  // as it was until the next send.
  function clearFieldError( control ) {
    if ( 'true' !== control.getAttribute( 'aria-invalid' ) || ! looksValid( control ) ) {
      return;
    }

    control.removeAttribute( 'aria-invalid' );

    var error = document.getElementById( control.id + '-error' );
    if ( error && error.parentNode ) {
      error.parentNode.removeChild( error );
    }

    var ids = ( control.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function ( id ) {
      return id && id !== control.id + '-error' && document.getElementById( id );
    } );
    if ( ids.length ) {
      control.setAttribute( 'aria-describedby', ids.join( ' ' ) );
    } else {
      control.removeAttribute( 'aria-describedby' );
    }

    var field = control.closest ? control.closest( '.roci-form__field' ) : null;
    if ( field ) {
      field.classList.remove( 'roci-form__field--invalid' );
    }
  }

  // 1.6.0: a group in error is fixed once something in it is chosen.
  function clearGroupError( group ) {
    var field = group.closest( '.roci-form__field' );
    if ( ! field || ! field.classList.contains( 'roci-form__field--invalid' ) || ! group.querySelector( 'input:checked' ) ) {
      return;
    }
    each( group.querySelectorAll( '.roci-form__error' ), function ( error ) {
      error.parentNode.removeChild( error );
    } );
    markGroup( group, false );
    undescribe( group );
    field.classList.remove( 'roci-form__field--invalid' );
  }

  function bindFixes( root ) {
    function onEdit( event ) {
      var control = event.target;
      var group   = control ? groupOf( control ) : null;
      if ( group ) {
        clearGroupError( group );
        return;
      }
      if ( control && control.id && control.getAttribute && control.getAttribute( 'aria-invalid' ) ) {
        clearFieldError( control );
      }
    }
    root.addEventListener( 'input', onEdit );
    root.addEventListener( 'change', onEdit );
  }

  // ---------------------------------------------------------------- success --

  function showSuccess( root, reply ) {
    var sent = el( 'div', root.className );
    sent.classList.remove( 'roci-form--has-errors' );
    sent.classList.add( 'roci-form--sent' );
    sent.id = root.id;

    var classes = reply.classes && reply.classes.success && reply.classes.success.length ? reply.classes.success : [ 'roci-form__success' ];
    var message = el( 'p', classes.join( ' ' ), reply.message || '' );
    message.id = root.id + '-success';
    message.setAttribute( 'tabindex', '-1' );
    message.setAttribute( 'data-roci-focus', '' );
    sent.appendChild( message );

    root.parentNode.replaceChild( sent, root );
    focusQuietly( message );
    revealBelowHeader( successAnchor( sent, message ), message );
  }

  // 1.5.0. A listener's error must never reach the submit's catch, which would
  // send the form a second time.
  function announceSent( formId, lead ) {
    try {
      document.dispatchEvent( new CustomEvent( 'roci:form-sent', { detail: { form: formId, lead: lead } } ) );
    } catch ( e ) {}
  }

  // ----------------------------------------------------------------- submit --

  function canFetch( root ) {
    return !! ( window.fetch && window.FormData && cfg.endpoint && root.id && root.querySelector( 'input[name="roci_form_id"]' ) );
  }

  // The page POST, exactly as without JavaScript. submit() fires no submit
  // event, so this handler does not run again.
  function nativeSubmit( root ) {
    root.setAttribute( 'data-roci-native', '1' );
    HTMLFormElement.prototype.submit.call( root );
  }

  // -------------------------------------------------------------- reCAPTCHA --

  // 1.2.0 (El Rocinante 8.14.0). A reCAPTCHA v3 form carries a hidden
  // roci_recaptcha_token input with data-roci-recaptcha (the site key) and
  // data-roci-recaptcha-action. A token lives two minutes, so it is made at
  // SUBMIT time — grecaptcha.execute( key, { action } ) — written into the
  // input, and then `next` sends the form. Any other form (Turnstile, or no
  // check) has no such input: `next` runs at once, exactly as before.
  // reCAPTCHA still loading → wait for it (up to TOKEN_WAIT_MS); not loaded,
  // failed or too slow → send without a token, and the server answers with
  // its "could not run" message.
  var TOKEN_WAIT_MS = 8000;

  function withToken( root, next ) {
    var field = root.querySelector( 'input[data-roci-recaptcha]' );
    if ( ! field ) {
      next();
      return;
    }

    var done    = false;
    var started = Date.now();

    function finish( token ) {
      if ( done ) {
        return;
      }
      done = true;
      field.value = token || '';
      next();
    }

    window.setTimeout( function () {
      finish( '' );
    }, TOKEN_WAIT_MS );

    ( function run() {
      var g = window.grecaptcha;
      if ( ! g || 'function' !== typeof g.ready || 'function' !== typeof g.execute ) {
        if ( Date.now() - started < TOKEN_WAIT_MS ) {
          window.setTimeout( run, 100 );
        }
        return;
      }
      try {
        g.ready( function () {
          g.execute( field.getAttribute( 'data-roci-recaptcha' ), {
            action: field.getAttribute( 'data-roci-recaptcha-action' )
          } ).then( finish, function () {
            finish( '' );
          } );
        } );
      } catch ( e ) {
        finish( '' );
      }
    } )();
  }

  function backgroundSubmit( root ) {
    var formId = root.querySelector( 'input[name="roci_form_id"]' ).value;

    setSending( root, true );

    withToken( root, function () {
      var data = new FormData( root );

      data.set( 'roci_js', '1' );
      data.set( 'roci_source', window.location.href.split( '#' )[ 0 ] );

      window.fetch( cfg.endpoint + encodeURIComponent( formId ), {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' }
      } ).then( function ( response ) {
        return response.json();
      } ).then( function ( reply ) {
        if ( reply && true === reply.ok ) {
          showSuccess( root, reply );
          announceSent( formId, true === reply.lead );
          return;
        }
        if ( reply && false === reply.ok && ( reply.errors || reply.notes ) ) {
          setSending( root, false );
          showErrors( root, reply );
          return;
        }
        throw new Error( 'roci-forms: unexpected reply' );
      } ).catch( function () {
        // A fresh token for the page POST: the one just sent may be spent.
        withToken( root, function () {
          nativeSubmit( root );
        } );
      } );
    } );
  }

  // -------------------------------------------------------------- Turnstile --

  // 1.7.0. Create the widgets that waited in a popup. Cloudflare's script may
  // still be loading, so ask again for a while.
  function startTurnstile( scope ) {
    each( scope.querySelectorAll( '.roci-turnstile-later' ), function ( box ) {
      if ( box.getAttribute( 'data-roci-started' ) ) {
        return;
      }
      box.setAttribute( 'data-roci-started', '1' );

      var tries = 0;
      ( function run() {
        if ( ! window.turnstile || 'function' !== typeof window.turnstile.render ) {
          if ( ++tries < 150 ) {
            window.setTimeout( run, 100 );
          } else {
            box.removeAttribute( 'data-roci-started' ); // The next opening tries again.
          }
          return;
        }
        window.turnstile.render( box, { sitekey: box.getAttribute( 'data-sitekey' ), action: box.getAttribute( 'data-action' ) } );
        box.className = 'cf-turnstile'; // What showErrors() resets.
      } )();
    } );
  }

  // ----------------------------------------------------------------- timing --

  // 1.3.0 (El Rocinante 8.15.0). How long the visitor had the form before
  // sending it: ms from init (the form became interactive) to the submit, on
  // the browser's monotonic clock. Sent as roci_elapsed_ms in an input this
  // script adds, so the page markup carries no time and stays cacheable; a page
  // served from cache is timed from when THIS visitor loaded it. The server
  // flags (never blocks) under roci_forms_min_seconds.
  function now() {
    return window.performance && 'function' === typeof window.performance.now ? window.performance.now() : Date.now();
  }

  function stampElapsed( root, readyAt ) {
    var input = root.querySelector( 'input[name="roci_elapsed_ms"]' );
    if ( ! input ) {
      input = document.createElement( 'input' );
      input.type = 'hidden';
      input.name = 'roci_elapsed_ms';
      root.appendChild( input );
    }
    input.value = String( Math.max( 0, Math.round( now() - readyAt ) ) );
  }

  // ---------------------------------------------------------------- address --

  function cleanAddress() {
    var query = window.location.search;
    if ( ! /[?&]roci_sent=/.test( query ) || ! window.history || ! window.history.replaceState ) {
      return;
    }
    window.rociFormQuery = query;
    var rest = query.slice( 1 ).split( '&' ).filter( function ( pair ) {
      return ! /^roci_(sent|v|ok|at)(=|$)/.test( pair );
    } ).join( '&' );
    try {
      window.history.replaceState( window.history.state, '', window.location.pathname + ( rest ? '?' + rest : '' ) + window.location.hash );
    } catch ( e ) {}
  }

  // ------------------------------------------------------------------- init --

  function init() {
    var readyAt = now();

    // 1.7.0: a popup's widget, when it opens; without popups.js, now.
    document.addEventListener( 'roci:popup-open', function ( event ) {
      startTurnstile( event.target );
    } );
    window.addEventListener( 'load', function () {
      var ready = document.documentElement.classList.contains( 'roci-popups-ready' );
      startTurnstile( ready ? document.querySelector( 'dialog.roci-popup[open]' ) || document.createElement( 'i' ) : document );
    } );

    each( document.querySelectorAll( '.roci-form' ), function ( root ) {

      // 1. JavaScript ran.
      var js = root.querySelector( 'input[name="roci_js"]' );
      if ( js ) {
        js.value = '1';
      }

      // 2. Focus the summary or the success message, once (a no-JS reply
      // rendered by the page, where autofocus was not honoured).
      var target = root.querySelector( '[data-roci-focus]' );
      if ( target ) {
        holdFocus( target );
        if ( document.activeElement !== target ) {
          target.focus();
        }
      }

      // 3. Summary links focus their field.
      bindSummaryLinks( root );

      if ( 'FORM' !== root.tagName ) {
        return;
      }

      // 1.4.1: the browser's own checks off, so every error is the site's
      // summary and field messages, never a browser pop-up. Since 8.24.2 the
      // markup carries novalidate too, so this is belt-and-braces.
      root.noValidate = true;

      // 1.4.0: a fixed field drops its error state as the visitor fixes it.
      bindFixes( root );

      // 1.8.0: fields shown only with some answers.
      bindRules( root );

      // 4 + 5. Submit in the background; one submit per round trip.
      root.addEventListener( 'submit', function ( event ) {
        if ( root.getAttribute( 'data-roci-native' ) ) {
          return;
        }
        if ( root.getAttribute( 'data-roci-sending' ) ) {
          event.preventDefault();
          return;
        }

        // 1.3.0: the time the visitor had the form, for every path below.
        stampElapsed( root, readyAt );

        if ( canFetch( root ) ) {
          event.preventDefault();
          backgroundSubmit( root );
          return;
        }

        // No fetch, reCAPTCHA form (1.2.0): hold the POST until the token is
        // made, then send it the page way.
        if ( root.querySelector( 'input[data-roci-recaptcha]' ) ) {
          event.preventDefault();
          setSending( root, true );
          withToken( root, function () {
            nativeSubmit( root );
          } );
          return;
        }

        // No fetch: the page POST, with the button disabled after this tick
        // (so the submission itself is not cancelled).
        root.setAttribute( 'data-roci-sending', '1' );
        var button = root.querySelector( 'button[type="submit"]' );
        if ( button ) {
          window.setTimeout( function () {
            button.disabled = true;
            button.setAttribute( 'aria-disabled', 'true' );
          }, 0 );
        }
      } );

      // Back / forward cache: a page restored from it keeps the disabled
      // button, so re-arm the form.
      window.addEventListener( 'pageshow', function ( event ) {
        if ( ! event.persisted ) {
          return;
        }
        root.removeAttribute( 'data-roci-native' );
        setSending( root, false );
      } );
    } );

    cleanAddress();
  }

  if ( 'loading' === document.readyState ) {
    document.addEventListener( 'DOMContentLoaded', init );
  } else {
    init();
  }
} )();
