/**
 * Forms editor — adding, moving and removing fields and reply variants (admin)
 *
 * Enqueued only by Theme Settings → Forms and a form's own screen
 * (inc/forms/forms-screens.php). A new row is a copy of a <template> printed
 * there, with __n__ replaced by the next number. A row keeps its number for good;
 * the order is the order on the page.
 *
 * FOCUS AND WORDS  a new row takes the focus; a moved one keeps it on the button
 * that moved it (the other one at either end); a removed one gives it to its
 * neighbour, scrolled into view (1.0.1). Each is said in #roci-fe-live.
 *
 * File:    dist/js/forms-editor.js
 * Version: 1.0.1
 * Updated: 2026-12-23
 */
( function () {
    'use strict';

    var words = window.rociFormsEditor || {};

    // ------------------------------------------------------------------ Copy
    document.addEventListener( 'click', function ( event ) {
        var button = event.target.closest( '[data-roci-copy]' );

        if ( ! button || ! navigator.clipboard ) {
            return;
        }
        navigator.clipboard.writeText( button.getAttribute( 'data-roci-copy' ) ).then( function () {
            var text = button.firstChild,
                old  = text.nodeValue;

            if ( button.dataset.busy ) {
                return;
            }
            button.dataset.busy = '1';
            text.nodeValue = words.copied;
            say( words.copied );
            setTimeout( function () {
                text.nodeValue = old;
                delete button.dataset.busy;
            }, 1500 );
        } );
    } );

    var form = document.getElementById( 'roci-form-editor' ),
        live = document.getElementById( 'roci-fe-live' );

    function say( text ) {
        if ( live ) {
            live.textContent = '';
            setTimeout( function () { live.textContent = text; }, 50 );
        }
    }

    if ( ! form ) {
        return;
    }

    var fields   = document.getElementById( 'roci-fe-fields' ),
        variants = document.getElementById( 'roci-fe-variants' ),
        dirty    = form.hasAttribute( 'data-unsaved' ),
        next     = { field: 0, variant: 0 };

    function rows( list ) {
        return Array.prototype.slice.call( list.children );
    }

    function control( row, key ) {
        return row.querySelector( '[data-key="' + key + '"]' );
    }

    function fieldName( row ) {
        return control( row, 'label' ).value.trim() || words.unnamed;
    }

    function fill( text, values ) {
        values.forEach( function ( value, i ) {
            text = text.split( '%' + ( i + 1 ) + '$s' ).join( value ).split( '%' + ( i + 1 ) + '$d' ).join( value );
        } );
        return text.split( '%s' ).join( values[ 0 ] ).split( '%d' ).join( values[ 0 ] );
    }

    // ---------------------------------------------------------- What follows
    function setName( row, name ) {
        row.querySelectorAll( '[data-roci-name]' ).forEach( function ( el ) {
            el.textContent = name;
        } );
    }

    /** The rules of roci_form_parse_options(): a value typed, or the text itself. */
    function answers( row ) {
        var box  = control( row, 'options' ),
            list = [];

        ( box ? box.value : '' ).split( '\n' ).forEach( function ( line ) {
            var at = line.indexOf( '|' ),
                text;

            if ( ! line.trim() ) {
                return;
            }
            text = ( at < 0 ? line : line.slice( at + 1 ) ).trim();
            list.push( { value: at < 0 ? text : line.slice( 0, at ).trim(), label: text } );
        } );

        if ( ! list.length && 'checkbox' === row.dataset.type ) {
            list.push( { value: '1', label: words.ticked } );
        }
        return list;
    }

    function refreshVariant( row, choices ) {
        var select = control( row, 'field' ),
            chosen = select.value,
            box    = row.querySelector( '[data-roci-answers]' ),
            ticked = [].map.call( box.querySelectorAll( 'input:checked' ), function ( input ) { return input.value; } ),
            list   = [],
            field;

        select.textContent = '';
        select.add( new Option( words.choose, '' ) );
        choices.forEach( function ( choice ) {
            select.add( new Option( fieldName( choice ), choice.dataset.rociField ) );
        } );
        select.value = chosen;
        if ( select.selectedIndex < 0 ) {
            select.value = '';
        }

        field = choices.filter( function ( choice ) { return choice.dataset.rociField === select.value; } )[ 0 ];
        list  = field ? answers( field ) : [];

        // A ticked answer that is gone stays, so that it is taken out on purpose.
        ticked.forEach( function ( value ) {
            if ( ! list.some( function ( item ) { return item.value === value; } ) ) {
                list.push( { value: value, label: fill( words.gone, [ value ] ) } );
            }
        } );

        box.textContent = '';
        if ( ! list.length ) {
            box.appendChild( document.createElement( 'p' ) ).className = 'roci-fe-note';
            box.firstChild.textContent = words.noField;
        }
        list.forEach( function ( item ) {
            var label = document.createElement( 'label' ),
                input = document.createElement( 'input' );

            input.type    = 'checkbox';
            input.name    = box.dataset.name;
            input.value   = item.value;
            input.checked = ticked.indexOf( item.value ) >= 0;
            label.appendChild( input );
            label.appendChild( document.createTextNode( ' ' + item.label ) );
            box.appendChild( label );
        } );
    }

    function refresh() {
        var choices = rows( fields ).filter( function ( row ) {
                return [ 'select', 'radio', 'checkbox' ].indexOf( row.dataset.type ) >= 0;
            } ),
            tags = document.getElementById( 'roci-fe-field-tags' );

        rows( variants ).forEach( function ( row, i ) {
            setName( row, fill( words.variant, [ i + 1 ] ) );
            refreshVariant( row, choices );
        } );

        tags.textContent = '';
        rows( fields ).forEach( function ( row ) {
            var id     = control( row, 'id' ).value.trim(),
                source = control( row, 'source' ),
                item, code, button, hidden;

            if ( ! id || 'textarea' === row.dataset.type || 'url' === row.dataset.type || ( source && 'page_title' !== source.value ) ) {
                return;
            }
            item   = document.createElement( 'li' );
            code   = document.createElement( 'code' );
            button = document.createElement( 'button' );
            hidden = document.createElement( 'span' );
            code.textContent   = '{field:' + id + '}';
            button.type        = 'button';
            button.className   = 'button button-small';
            button.textContent = words.copy;
            button.setAttribute( 'data-roci-copy', code.textContent );
            hidden.className   = 'screen-reader-text';
            hidden.textContent = ' ' + code.textContent;
            button.appendChild( hidden );
            item.appendChild( code );
            item.appendChild( document.createTextNode( ' ' ) );
            item.appendChild( button );
            item.appendChild( document.createTextNode( ' ' + fieldName( row ) ) );
            tags.appendChild( item );
        } );
    }

    // ------------------------------------------------------- Add, move, remove
    function add( list, template, kind ) {
        var holder = document.createElement( 'div' ),
            row;

        next[ kind ]++;
        holder.innerHTML = document.getElementById( 'roci-fe-tpl-' + template ).innerHTML.split( '__n__' ).join( next[ kind ] );
        row = holder.querySelector( 'fieldset' );
        list.appendChild( row );
        dirty = true;
        refresh();
        return row;
    }

    function rowName( row ) {
        return row.dataset.rociField ? fieldName( row ) : row.querySelector( '[data-roci-name]' ).textContent.trim();
    }

    function move( row, up, button ) {
        var list  = row.parentNode,
            other = up ? row.previousElementSibling : row.nextElementSibling,
            all, at;

        if ( other ) {
            list.insertBefore( up ? row : other, up ? other : row );
            dirty = true;
            refresh();
        }

        all = rows( list );
        at  = all.indexOf( row );
        // At an end the same button would do nothing more: offer the other one.
        if ( up ? 0 === at : at === all.length - 1 ) {
            button = row.querySelector( '[data-roci-do="' + ( up ? 'down' : 'up' ) + '"]' );
        }
        button.focus();
        say( fill( words.moved, [ rowName( row ), at + 1, all.length ] ) );
    }

    function remove( row ) {
        var target,
            list  = row.parentNode,
            name  = rowName( row ),
            near  = row.nextElementSibling || row.previousElementSibling,
            saved = row.querySelector( 'input[name$="[orig]"]' );

        if ( saved && saved.value && ! window.confirm( fill( words.sureRemove, [ name ] ) ) ) {
            return;
        }

        list.removeChild( row );
        dirty = true;
        refresh();
        target = near ? near.querySelector( 'legend' ) : document.getElementById( list === fields ? 'roci-fe-add' : 'roci-fe-add-variant' );
        target.focus( { preventScroll: true } );
        target.scrollIntoView( { block: 'center' } );
        say( fill( words.removed, [ name ] ) );
    }

    document.getElementById( 'roci-fe-add-button' ).addEventListener( 'click', function () {
        var row = add( fields, document.getElementById( 'roci-fe-add' ).value, 'field' );

        setName( row, fieldName( row ) );
        control( row, 'label' ).focus();
        say( fill( words.added, [ row.querySelector( 'legend' ).textContent.trim().replace( /\s+/g, ' ' ) ] ) );
    } );

    document.getElementById( 'roci-fe-add-variant' ).addEventListener( 'click', function () {
        var row = add( variants, 'variant', 'variant' );

        control( row, 'field' ).focus();
        say( fill( words.added, [ rowName( row ) ] ) );
    } );

    form.addEventListener( 'click', function ( event ) {
        var button = event.target.closest( '[data-roci-do]' ),
            row    = button && button.closest( '.roci-fe-row' );

        if ( row ) {
            if ( 'remove' === button.dataset.rociDo ) {
                remove( row );
            } else {
                move( row, 'up' === button.dataset.rociDo, button );
            }
        }
    } );

    form.addEventListener( 'input', function ( event ) {
        var row = event.target.closest( '[data-roci-field]' );

        dirty = true;
        if ( row && 'label' === event.target.dataset.key ) {
            setName( row, fieldName( row ) );
        }
    } );

    form.addEventListener( 'change', function ( event ) {
        if ( [ 'label', 'options', 'id', 'source', 'field' ].indexOf( event.target.dataset.key ) >= 0 ) {
            refresh();
        }
    } );

    // ------------------------------------------------------- Errors, leaving
    document.addEventListener( 'click', function ( event ) {
        var link   = event.target.closest( '#roci-fe-summary a' ),
            target = link && document.getElementById( link.getAttribute( 'href' ).slice( 1 ) ),
            box    = target && target.closest( 'details' );

        if ( target ) {
            event.preventDefault();
            if ( box ) {
                box.open = true;
            }
            target.focus();
            target.scrollIntoView( { block: 'center' } );
        }
    } );

    window.addEventListener( 'beforeunload', function ( event ) {
        if ( dirty ) {
            event.preventDefault();
            event.returnValue = '';
        }
    } );
    form.addEventListener( 'submit', function () {
        dirty = false;
    } );

    rows( fields ).forEach( function ( row ) {
        next.field = Math.max( next.field, +row.dataset.rociField );
    } );
    rows( variants ).forEach( function ( row ) {
        next.variant = Math.max( next.variant, +row.dataset.rociVariant );
    } );
    refresh();

    if ( document.getElementById( 'roci-fe-summary' ) ) {
        document.getElementById( 'roci-fe-summary' ).focus();
    }
}() );
