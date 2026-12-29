/**
 * Redirect panel — create a redirect on its row in the 404 log (admin)
 *
 * Enqueued by roci_redirect_script() (inc/404-log/redirects-admin.php) on
 * Insights → 404 log and Insights → Redirects. Without it, every link here
 * still works: Redirect opens the form above the table, and Delete redirect
 * asks there.
 *
 *   1. SEARCH. Any [data-roci-search] field finds pages and posts by title: an
 *      ARIA combobox (arrows, Enter, Escape). Text that starts with "/" or
 *      "http" is an address and is not searched.
 *   2. THE PANEL. Redirect copies the <template> into a row under its own. A
 *      suggestion only fills in the field. Saving can come back with a button
 *      for the final address, or, only when the address could not be checked,
 *      with a box to tick before saving again.
 *   3. DELETE. Delete redirect asks in a dialog first.
 *
 * FOCUS AND WORDS: the panel takes the focus to the new address, Cancel and
 * Escape give it back to Redirect, and a saved redirect gives it to the link in
 * its row. Results and answers are said in #roci-redirect-live.
 *
 * File:    dist/js/redirect-panel.js
 * Version: 1.0.2
 * Updated: 2026-12-29
 */
( function () {
    'use strict';

    var words = window.rociRedirectPanel || {},
        live  = document.createElement( 'div' ),
        lists = 0,
        open  = null; // The panel on the page: { row, link, hash }.

    live.id = 'roci-redirect-live';
    live.className = 'screen-reader-text';
    live.setAttribute( 'role', 'status' );
    document.body.appendChild( live );

    function say( text ) {
        live.textContent = '';
        setTimeout( function () {
            live.textContent = text;
        }, 50 );
    }

    function make( tag, text ) {
        var node = document.createElement( tag );
        node.textContent = text;
        return node;
    }

    /** Asks admin-ajax. done( data ), or fail( message ). */
    function ask( action, fields, done, fail ) {
        var body = new window.URLSearchParams( fields );

        body.append( 'action', action );
        body.append( 'nonce', words.nonce );
        window.fetch( words.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( response ) {
            return response.json();
        } ).then( function ( json ) {
            if ( json && json.success ) {
                return done.bind( null, json.data );
            }
            return fail.bind( null, json && typeof json.data === 'string' ? json.data : words.failed );
        }, function () {
            return fail.bind( null, words.failed );
        } ).then( function ( next ) {
            next();
        } );
    }

    // ---------------------------------------------------------------- Search

    function search( input ) {
        var list   = document.createElement( 'ul' ),
            timer  = 0,
            turn   = 0,
            active = -1;

        list.id = 'roci-redirect-list-' + ( ++lists );
        list.hidden = true;
        list.setAttribute( 'role', 'listbox' );
        list.setAttribute( 'aria-label', words.results );
        input.parentNode.appendChild( list );

        input.removeAttribute( 'list' ); // The <datalist> is for pages without this script.
        input.setAttribute( 'role', 'combobox' );
        input.setAttribute( 'aria-autocomplete', 'list' );
        input.setAttribute( 'aria-expanded', 'false' );
        input.setAttribute( 'aria-controls', list.id );

        function close() {
            clearTimeout( timer );
            turn++;
            active = -1;
            list.hidden = true;
            list.textContent = '';
            input.setAttribute( 'aria-expanded', 'false' );
            input.removeAttribute( 'aria-activedescendant' );
        }

        function mark( n ) {
            var options = list.children;

            active = ( n + options.length ) % options.length;
            Array.prototype.forEach.call( options, function ( option, i ) {
                option.setAttribute( 'aria-selected', i === active ? 'true' : 'false' );
            } );
            input.setAttribute( 'aria-activedescendant', options[ active ].id );
            if ( options[ active ].scrollIntoView ) {
                options[ active ].scrollIntoView( { block: 'nearest' } );
            }
        }

        function choose( option ) {
            fill( input, option.getAttribute( 'data-path' ) );
            close();
        }

        function show( data ) {
            list.textContent = '';
            data.items.forEach( function ( item, i ) {
                var option = make( 'li', item.title );

                option.id = list.id + '-' + i;
                option.setAttribute( 'role', 'option' );
                option.setAttribute( 'aria-selected', 'false' );
                option.setAttribute( 'data-path', item.path );
                option.appendChild( make( 'span', item.path ) );
                list.appendChild( option );
            } );
            active = -1;
            list.hidden = ! data.items.length;
            input.setAttribute( 'aria-expanded', data.items.length ? 'true' : 'false' );
            input.removeAttribute( 'aria-activedescendant' );
            say( data.say );
        }

        input.addEventListener( 'input', function () {
            var term = input.value.trim(),
                mine;

            close();
            if ( term.length < 2 || /^(\/|https?:)/i.test( term ) ) {
                return;
            }
            mine = turn;
            timer = setTimeout( function () {
                ask( 'roci_redirect_search', { term: term }, function ( data ) {
                    if ( mine === turn ) { // Not an older answer.
                        show( data );
                    }
                }, function ( message ) {
                    if ( mine === turn ) {
                        say( message );
                    }
                } );
            }, 250 );
        } );

        input.addEventListener( 'keydown', function ( event ) {
            if ( list.hidden || event.isComposing ) {
                return;
            }
            if ( event.key === 'ArrowDown' ) {
                mark( active + 1 );
            } else if ( event.key === 'ArrowUp' ) {
                mark( active < 0 ? list.children.length - 1 : active - 1 );
            } else if ( event.key === 'Enter' && active >= 0 ) {
                choose( list.children[ active ] );
            } else if ( event.key === 'Escape' ) {
                close();
            } else {
                return;
            }
            event.preventDefault();
            event.stopPropagation(); // Enter must not save, nor Escape close the panel.
        } );

        list.addEventListener( 'mousedown', function ( event ) {
            event.preventDefault(); // The focus stays in the field.
        } );
        list.addEventListener( 'click', function ( event ) {
            var option = event.target.closest( '[role="option"]' );
            if ( option ) {
                choose( option );
            }
        } );
        input.addEventListener( 'blur', close );
    }

    function fill( input, path ) {
        input.value = path;
        input.focus();
        say( words.chosen.replace( '%s', function () {
            return path;
        } ) );
    }

    // ------------------------------------------------------------- The panel

    function part( selector ) {
        return open.row.querySelector( selector );
    }

    function shut( back ) {
        if ( ! open ) {
            return;
        }
        open.row.remove();
        open.link.setAttribute( 'aria-expanded', 'false' );
        if ( back ) {
            open.link.focus();
        }
        open = null;
    }

    function answer( data ) {
        var box = part( '.roci-redirect-ask' ),
            use = part( '[data-roci-do="use"]' ),
            acc = part( '#roci-rp-accept' );

        acc.checked = false; // Each answer is accepted on its own.
        box.hidden = ! data;
        part( '#roci-rp-target' ).removeAttribute( 'aria-invalid' );
        if ( ! data ) {
            return;
        }
        box.setAttribute( 'data-status', data.status );
        part( '#roci-rp-message' ).textContent = data.message;
        use.hidden = ! data.final;
        use.textContent = data.use || '';
        use.setAttribute( 'data-path', data.final || '' );
        acc.parentNode.hidden = data.status !== 'unsure';
        if ( data.status === 'refused' ) {
            part( '#roci-rp-target' ).setAttribute( 'aria-invalid', 'true' );
        }
        say( data.message );
    }

    function save() {
        var panel  = open,
            box    = part( '#roci-rp-accept' ),
            accept = box.checked && ! box.parentNode.hidden && ! part( '.roci-redirect-ask' ).hidden;

        if ( panel.busy ) {
            return;
        }
        panel.busy = true;
        answer( null );
        part( '.roci-redirect-panel' ).setAttribute( 'aria-busy', 'true' );
        part( '[data-roci-do="save"]' ).setAttribute( 'aria-disabled', 'true' );
        part( '[data-roci-do="save"]' ).textContent = words.checking;
        say( words.checking );

        function ready() {
            panel.busy = false;
            if ( open !== panel ) {
                return false;
            }
            part( '.roci-redirect-panel' ).removeAttribute( 'aria-busy' );
            part( '[data-roci-do="save"]' ).removeAttribute( 'aria-disabled' );
            part( '[data-roci-do="save"]' ).textContent = panel.label;
            return true;
        }

        ask( 'roci_redirect_save', {
            hash: panel.hash,
            target: part( '#roci-rp-target' ).value,
            type: part( '#roci-rp-type' ).value,
            accept: accept ? 'unsure' : '',
            rows: Array.prototype.map.call( document.querySelectorAll( 'input[name="url_hash[]"]' ), function ( box ) {
                return box.value;
            } ).join( ',' )
        }, function ( data ) {
            var here = ready();

            if ( data.status === 'saved' ) {
                saved( data, panel, here );
            } else if ( here ) {
                answer( data );
            }
        }, function ( message ) {
            if ( ready() ) {
                answer( { status: 'refused', message: message } );
            }
        } );
    }

    function saved( data, panel, here ) {
        var link;

        if ( here ) {
            shut( false );
        }
        Object.keys( data.rows ).forEach( function ( hash ) {
            var box = document.querySelector( 'input[name="url_hash[]"][value="' + hash + '"]' ),
                row = box && box.closest( 'tr' ),
                why = row && row.querySelector( '.roci-404-why' );

            if ( ! row ) {
                return;
            }
            row.classList.add( 'roci-404-done' );
            row.querySelector( '.column-kind' ).innerHTML = data.rows[ hash ].kind; // Escaped by the server.
            row.querySelector( '.column-decision' ).innerHTML = data.rows[ hash ].decision;
            if ( why ) {
                why.remove();
            }
            if ( hash === panel.hash ) {
                link = row.querySelector( '.column-decision a' );
            }
        } );
        Object.keys( data.counts ).forEach( function ( view ) {
            var count = document.querySelector( '.subsubsub .' + view + ' .count' );
            if ( count ) {
                count.textContent = '(' + data.counts[ view ] + ')';
            }
        } );
        Array.prototype.forEach.call( document.querySelectorAll( '#toplevel_page_roci-insights .awaiting-mod' ), function ( badge ) {
            badge.outerHTML = data.badge.trim();
        } );
        if ( here && link ) {
            link.focus();
        }
        say( data.message );
    }

    function start( link ) {
        var template = document.getElementById( 'roci-redirect-panel' ),
            above    = link.closest( 'tr' ),
            row      = document.createElement( 'tr' ),
            cell     = document.createElement( 'td' ),
            panel;

        shut( false );
        cell.colSpan = Array.prototype.filter.call( above.children, function ( one ) {
            return ! one.classList.contains( 'hidden' ); // Unticked in Screen Options.
        } ).length;
        cell.className = 'colspanchange'; // Core keeps the number right when a column is ticked or unticked.
        cell.appendChild( template.content.cloneNode( true ) );
        row.className = 'roci-redirect-row no-items'; // no-items: core's phone layout for table rows skips it.
        row.appendChild( cell );
        above.parentNode.insertBefore( row, above.nextSibling );
        link.setAttribute( 'aria-expanded', 'true' );

        panel = open = { row: row, link: link, hash: link.getAttribute( 'data-roci-hash' ), busy: false };
        panel.label = part( '[data-roci-do="save"]' ).textContent;
        search( part( '#roci-rp-target' ) );
        part( '#roci-rp-target' ).addEventListener( 'input', function () {
            answer( null ); // The answer was about another address.
        } );
        part( '#roci-rp-target' ).focus();

        ask( 'roci_redirect_open', { hash: panel.hash }, function ( data ) {
            var list;

            if ( open !== panel ) {
                return;
            }
            part( '#roci-rp-source' ).value = data.source;
            if ( ! data.suggestions.length ) {
                return;
            }
            list = part( '.roci-redirect-suggest ul' );
            data.suggestions.forEach( function ( item ) {
                var line   = document.createElement( 'li' ),
                    button = make( 'button', item.title );

                button.type = 'button';
                button.className = 'button';
                button.setAttribute( 'data-roci-do', 'suggest' );
                button.setAttribute( 'data-path', item.path );
                button.appendChild( make( 'span', item.path + ' (' + item.why + ')' ) );
                line.appendChild( button );
                list.appendChild( line );
            } );
            part( '.roci-redirect-suggest' ).hidden = false;
            say( words.offered.replace( '%d', data.suggestions.length ) );
        }, function ( message ) {
            if ( open === panel ) {
                answer( { status: 'refused', message: message } );
            }
        } );
    }

    document.addEventListener( 'click', function ( event ) {
        var target = event.target.closest ? event.target : event.target.parentNode,
            link   = target.closest( '.roci-404-redirect' ),
            remove = target.closest( '.roci-404-delete' ),
            button = target.closest( '.roci-redirect-row [data-roci-do]' ),
            what   = button && button.getAttribute( 'data-roci-do' );

        if ( event.button || event.ctrlKey || event.metaKey || event.shiftKey ) {
            return; // A new tab gets the page without the panel.
        }
        if ( link && document.getElementById( 'roci-redirect-panel' ) ) {
            event.preventDefault();
            if ( open && open.link === link ) {
                shut( true );
            } else {
                start( link );
            }
        } else if ( remove ) {
            event.preventDefault();
            if ( window.confirm( remove.getAttribute( 'data-roci-ask' ) ) ) {
                window.location.assign( remove.getAttribute( 'data-roci-delete' ) );
            }
        } else if ( what === 'cancel' ) {
            shut( true );
        } else if ( what === 'suggest' ) {
            answer( null );
            fill( part( '#roci-rp-target' ), button.getAttribute( 'data-path' ) );
        } else if ( what === 'use' ) {
            part( '#roci-rp-target' ).value = button.getAttribute( 'data-path' );
            save();
            part( '[data-roci-do="save"]' ).focus();
        } else if ( what === 'save' ) {
            save();
        }
    } );

    document.addEventListener( 'keydown', function ( event ) {
        if ( ! open || ! open.row.contains( event.target ) || event.isComposing ) {
            return;
        }
        if ( event.key === 'Escape' ) {
            event.preventDefault();
            shut( true );
        } else if ( event.key === 'Enter' && event.target.matches( 'input' ) ) {
            event.preventDefault(); // The table's own form must not be sent.
            if ( event.target.type !== 'checkbox' ) {
                save();
            }
        }
    } );

    Array.prototype.forEach.call( document.querySelectorAll( '[data-roci-search]' ), search );
    Array.prototype.forEach.call( document.querySelectorAll( '.roci-404-redirect' ), function ( link ) {
        if ( document.getElementById( 'roci-redirect-panel' ) ) {
            link.setAttribute( 'role', 'button' );
            link.setAttribute( 'aria-expanded', 'false' );
            link.addEventListener( 'keydown', function ( event ) {
                if ( event.key === ' ' ) {
                    event.preventDefault();
                    link.click();
                }
            } );
        }
    } );
}() );
