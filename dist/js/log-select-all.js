/**
 * Select all in this view — the 404 log's bulk actions on every page (admin)
 *
 * Enqueued by roci_404_select_all_script() (inc/404-log/decisions-admin.php) on
 * Insights → 404 log. Once every row on the page is ticked, the line printed by
 * Roci_404_Log_Table::select_all() shows; choosing it switches on the hidden
 * field roci_all, and the server then asks, with the number, before it does
 * anything. Without this script a bulk action takes the ticked rows only.
 *
 * File:    dist/js/log-select-all.js
 * Version: 1.0.0
 * Updated: 2026-12-29
 */
( function () {
    'use strict';

    var line  = document.getElementById( 'roci-404-all' ),
        form  = line && line.closest( 'form' ),
        table = form && form.querySelector( '.wp-list-table' ),
        flag  = line && line.querySelector( '[name="roci_all"]' );

    if ( ! table ) {
        return;
    }
    table.parentNode.insertBefore( line, table );

    function part( name ) {
        return line.querySelector( '[data-roci-all="' + name + '"]' );
    }

    function say( text ) {
        if ( window.wp && window.wp.a11y ) {
            window.wp.a11y.speak( text );
        }
    }

    function boxes() {
        return Array.prototype.slice.call( form.querySelectorAll( 'input[name="url_hash[]"]' ) );
    }

    /** Whether the whole view is chosen, or only this page. */
    function whole( on ) {
        flag.disabled = ! on;
        part( 'page' ).hidden = part( 'pick' ).hidden = on;
        part( 'view' ).hidden = part( 'clear' ).hidden = ! on;
    }

    function update() {
        var all = boxes(),
            on  = all.length > 0 && all.every( function ( box ) {
                return box.checked;
            } );

        if ( ! on ) {
            whole( false );
            line.hidden = true;
        } else if ( line.hidden ) {
            whole( false );
            line.hidden = false;
            say( part( 'page' ).textContent + ' ' + part( 'pick' ).textContent );
        }
    }

    // After core's own handler, which ticks the rows without an event of their own.
    form.addEventListener( 'click', function () {
        setTimeout( update, 0 );
    } );

    part( 'pick' ).addEventListener( 'click', function () {
        whole( true );
        part( 'clear' ).focus();
        say( part( 'view' ).textContent );
    } );

    part( 'clear' ).addEventListener( 'click', function () {
        var top = table.querySelector( 'thead .check-column input' );

        Array.prototype.forEach.call( table.querySelectorAll( '.check-column input[type="checkbox"]' ), function ( box ) {
            box.checked = false;
        } );
        update();
        if ( top ) {
            top.focus();
        }
    } );

    window.addEventListener( 'pageshow', update ); // Back, or a reload that kept the ticks.
}() );
