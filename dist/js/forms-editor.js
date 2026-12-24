/**
 * Forms editor — adding, moving and removing fields and reply variants (admin)
 *
 * Enqueued only by the list of forms and a form's own screen
 * (inc/forms/forms-screens.php). A new row is a copy of a <template> printed
 * there, with __n__ replaced by the next number. A row keeps its number for good;
 * the order is the order on the page.
 *
 * OPTIONS (1.1.0) are rows too, one box each, inside their field. A variant names an
 * answer by its box ("o3"), so it follows the box while its text changes; "x:Text"
 * is an answer whose box is gone.
 *
 * RULES (1.2.0), "Show this field only when…", name the deciding field by its row and
 * the answers by their boxes, like a variant. Only the choice fields above a field are
 * offered; a chosen one that was removed or moved below stays, "no longer available",
 * until a person chooses something else.
 *
 * FOCUS AND WORDS  a new row takes the focus; a moved one keeps it on the button
 * that moved it (the other one at either end); a removed one gives it to its
 * neighbour, scrolled into view (1.0.1). Each is said in #roci-fe-live.
 *
 * File:    dist/js/forms-editor.js
 * Version: 1.2.0
 * Updated: 2026-12-24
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

    function optionText( option ) {
        return control( option, 'option' ).value.trim();
    }

    /** Each option's box, as roci_form_validate() expects it. */
    function answers( row ) {
        var list = [];

        rows( row.querySelector( '[data-roci-options]' ) || document.createElement( 'div' ) ).forEach( function ( option ) {
            if ( optionText( option ) ) {
                list.push( { value: 'o' + option.dataset.rociOption, label: optionText( option ) } );
            }
        } );

        if ( ! list.length && 'checkbox' === row.dataset.type ) {
            list.push( { value: '1', label: words.ticked } );
        }
        return list;
    }

    function rowOf( choices, number ) {
        return choices.filter( function ( choice ) { return choice.dataset.rociField === number; } )[ 0 ];
    }

    function refreshVariant( row, choices ) {
        var select = control( row, 'field' ),
            chosen = select.value,
            box    = row.querySelector( '[data-roci-answers]' );

        select.textContent = '';
        select.add( new Option( words.choose, '' ) );
        choices.forEach( function ( choice ) {
            select.add( new Option( fieldName( choice ), choice.dataset.rociField ) );
        } );
        select.value = chosen;
        if ( select.selectedIndex < 0 ) {
            select.value = '';
        }

        refreshAnswers( box, rowOf( choices, select.value ), select.value, 'decider' in box.dataset && box.dataset.decider !== chosen, true );
    }

    /** A field's rule. `above`: the choice fields before it. */
    function refreshRule( row, above ) {
        var select = control( row, 'rule_field' ),
            box, chosen, was, there, option;

        if ( ! select ) {
            return;
        }
        box    = row.querySelector( '[data-roci-rule] [data-roci-answers]' );
        chosen = select.value;
        was    = select.options[ select.selectedIndex ];
        if ( ! ( 'decider' in box.dataset ) ) {
            box.dataset.decider = chosen; // Before a gone field is replaced, the boxes are its own.
        }

        select.textContent = '';
        select.add( new Option( words.always, '' ) );
        above.forEach( function ( choice ) {
            select.add( new Option( fieldName( choice ), choice.dataset.rociField ) );
        } );
        if ( chosen && ! rowOf( above, chosen ) ) {
            there  = rowOf( rows( fields ), chosen );
            option = new Option( there || ! was.dataset.gone ? fill( words.goneField, [ there ? fieldName( there ) : was.text ] ) : was.text, chosen );
            option.dataset.gone = '1';
            select.add( option );
        }
        select.value = chosen;
        row.querySelector( '[data-roci-rule-more]' ).hidden = ! chosen;

        // Its answers stay as they are while the field is gone: it may be moved back.
        if ( ! chosen || rowOf( above, chosen ) ) {
            refreshAnswers( box, rowOf( above, chosen ), chosen, box.dataset.decider !== chosen, false );
        }
    }

    /**
     * The answers to tick. `other`: another field was chosen than the last time;
     * `keep`: its answers stay then, to be taken out by hand.
     */
    function refreshAnswers( box, field, chosen, other, keep ) {
        var ticked = [].map.call( box.querySelectorAll( 'input:checked' ), function ( input ) {
                return { value: input.value, label: input.dataset.text || input.parentNode.textContent.trim() };
            } ),
            list   = field ? answers( field ) : [],
            picked = [];

        box.dataset.decider = chosen;

        // A ticked answer that is gone stays, so that it is taken out on purpose.
        // Another field's boxes have the same numbers, so there only the text counts.
        ticked.forEach( function ( old ) {
            var text = 0 === old.value.indexOf( 'x:' ) ? old.value.slice( 2 ) : old.label,
                same = list.filter( function ( item ) { return ! other && item.value === old.value; } )[ 0 ]
                    || list.filter( function ( item ) { return item.label === text; } )[ 0 ];

            if ( ! same && other && ! keep ) {
                return;
            }
            if ( ! same ) {
                same = { value: 'x:' + text, label: fill( words.gone, [ text ] ), text: text };
                list.push( same );
            }
            picked.push( same.value );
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
            input.checked = picked.indexOf( item.value ) >= 0;
            input.dataset.text = item.text || item.label;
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
        rows( fields ).forEach( function ( row, i, all ) {
            refreshRule( row, choices.filter( function ( choice ) { return all.indexOf( choice ) < i; } ) );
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

    function addOption( field, text ) {
        var list   = field.querySelector( '[data-roci-options]' ),
            holder = document.createElement( 'div' ),
            number = rows( list ).reduce( function ( top, option ) { return Math.max( top, +option.dataset.rociOption ); }, +list.dataset.top || 0 ) + 1,
            option;

        // A number is never used twice, or a variant could follow the wrong box.
        list.dataset.top = number;
        holder.innerHTML = document.getElementById( 'roci-fe-tpl-option' ).innerHTML.split( '__n__' ).join( field.dataset.rociField ).split( '__o__' ).join( number );
        option = holder.firstElementChild;
        control( option, 'option' ).value = text;
        list.appendChild( option );
        nameOption( option );
        dirty = true;
        return option;
    }

    function nameOption( option ) {
        option.querySelectorAll( '[data-roci-option-name]' ).forEach( function ( el ) {
            el.textContent = optionText( option ) || words.option;
        } );
    }

    function paste( field, open ) {
        var button = field.querySelector( '[data-roci-do="paste"]' ),
            panel  = field.querySelector( '.roci-fe-paste' );

        panel.hidden = ! open;
        button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
        ( open ? panel.querySelector( 'textarea' ) : button ).focus();
    }

    function pasteAdd( field ) {
        var box   = field.querySelector( '.roci-fe-paste textarea' ),
            lines = box.value.split( /\r\n|\r|\n/ ).map( function ( line ) { return line.trim(); } ).filter( Boolean ),
            added;

        if ( ! lines.length ) {
            box.focus();
            return;
        }
        // The empty boxes a new field starts with make room.
        rows( field.querySelector( '[data-roci-options]' ) ).forEach( function ( option ) {
            if ( ! optionText( option ) && ! option.querySelector( 'input[name$="[name]"]' ).value ) {
                field.querySelector( '[data-roci-options]' ).dataset.top = Math.max( +field.querySelector( '[data-roci-options]' ).dataset.top || 0, +option.dataset.rociOption );
                option.remove();
            }
        } );
        added = lines.map( function ( line ) { return addOption( field, line ); } );
        box.value = '';
        paste( field, false );
        refresh();
        control( added[ 0 ], 'option' ).focus();
        say( 1 === added.length ? words.pasted1 : fill( words.pasted, [ added.length ] ) );
    }

    function rowName( row ) {
        if ( row.dataset.rociOption ) {
            return optionText( row ) || words.option;
        }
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

        if ( row.dataset.rociOption ) {
            list.dataset.top = Math.max( +list.dataset.top || 0, +row.dataset.rociOption );
        }
        list.removeChild( row );
        dirty = true;
        refresh();
        target = row.dataset.rociOption
            ? ( near ? control( near, 'option' ) : list.parentNode.querySelector( '[data-roci-do="add-option"]' ) )
            : near ? near.querySelector( 'legend' ) : document.getElementById( list === fields ? 'roci-fe-add' : 'roci-fe-add-variant' );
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
            row    = button && button.closest( '.roci-fe-opt, .roci-fe-row' ),
            option;

        if ( ! row ) {
            return;
        }
        switch ( button.dataset.rociDo ) {
            case 'remove':
                remove( row );
                break;
            case 'add-option':
                option = addOption( row, '' );
                control( option, 'option' ).focus();
                say( fill( words.added, [ words.option ] ) );
                break;
            case 'paste':
                paste( row, 'true' !== button.getAttribute( 'aria-expanded' ) );
                break;
            case 'paste-add':
                pasteAdd( row );
                break;
            case 'paste-cancel':
                paste( row, false );
                break;
            default:
                move( row, 'up' === button.dataset.rociDo, button );
        }
    } );

    form.addEventListener( 'input', function ( event ) {
        var row = event.target.closest( '[data-roci-field]' );

        dirty = true;
        if ( row && 'label' === event.target.dataset.key ) {
            setName( row, fieldName( row ) );
        }
        if ( 'option' === event.target.dataset.key ) {
            nameOption( event.target.closest( '.roci-fe-opt' ) );
        }
    } );

    form.addEventListener( 'change', function ( event ) {
        if ( [ 'label', 'option', 'id', 'source', 'field', 'rule_field' ].indexOf( event.target.dataset.key ) >= 0 ) {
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
