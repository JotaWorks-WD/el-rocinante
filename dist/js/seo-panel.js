/**
 * SEO panel — the previews and the SEO Health tab of the SEO Settings box (admin)
 *
 * Enqueued on the edit screen of every post type with the box, in both editors
 * (inc/metabox/metabox-seo-health.php), with window.rociSeoPanel before it.
 *
 * ONE STATE. input() is the saved post with what is on the screen over it. The previews,
 * the counters and the checklist are all drawn from it, so they cannot disagree.
 *
 * ⚠ checks() REPEATS roci_seo_health_checks() (inc/metabox/seo-health-rules.php). The
 *   limits and texts come from there; the logic is here again, because the tab answers
 *   while someone types. Change the two together: the harness compares them.
 *
 * IMAGES come from the editor's VALUE (featured_media, #_thumbnail_id, the OG field's
 * input), never from a picture in the sidebar, which is only there while its panel is
 * open. An image the page did not start with is read once over REST.
 *
 * THE SLUG has two inputs, the Page Slug field and the editor's own. Each change to one
 * is written to the other, so what is saved is the last change. A slug the editor only
 * proposes from the title is shown in the checklist and not written into the field.
 *
 * Everything is written as text, never as HTML.
 *
 * File:    dist/js/seo-panel.js
 * Version: 1.1.0
 * Updated: 2026-12-24
 */
( function () {
    'use strict';

    var data = window.rociSeoPanel;

    if ( ! data ) {
        return;
    }

    var config = data.config,
        max    = config.limits,
        base   = data.input,
        icons  = { pass: '✅', note: 'ℹ️', fail: '❌', warn: '⚠️', skip: '—' };

    // ------------------------------------------------------------------ Text

    function format( text, values ) {
        return text.replace( /%(\d)\$s/g, function ( all, n ) {
            return String( values[ n - 1 ] );
        } );
    }

    function say( key ) {
        return format( config.text[ key ], Array.prototype.slice.call( arguments, 1 ) );
    }

    function tidy( text ) {
        return String( text || '' ).replace( /\s+/g, ' ' ).trim();
    }

    function fold( text ) {
        return String( text || '' ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /./gu, function ( letter ) {
            return Object.prototype.hasOwnProperty.call( config.letters, letter ) ? config.letters[ letter ] : letter;
        } );
    }

    function words( text ) {
        return fold( text ).split( /[^\p{L}\p{N}]+/u ).filter( Boolean );
    }

    function slugWords( text ) {
        return fold( text ).split( /[^a-z0-9]+/ ).filter( Boolean );
    }

    function unique( list ) {
        return list.filter( function ( item, at ) {
            return list.indexOf( item ) === at;
        } );
    }

    function length( text ) {
        return Array.from( text ).length;
    }

    /** Close to sanitize_title(); the server has the last word. */
    function slugify( text ) {
        return fold( text ).replace( /&[a-z0-9#]+;/g, '' ).replace( /[\s.\/\u2013\u2014]+/g, '-' ).replace( /[^a-z0-9_-]/g, '' ).replace( /-+/g, '-' ).replace( /^-|-$/g, '' );
    }

    function fileOf( url ) {
        return String( url ).split( /[?#]/ )[ 0 ].split( '/' ).pop();
    }

    // ------------------------------------------------------------------ The rules

    // Mirrors roci_schema_json_node_types() (inc/schema/schema-tokens.php).
    function schemaTypes( value ) {
        var types = [],
            nodes = Array.isArray( value ) ? value.slice() : [ value ],
            node, graph;

        while ( nodes.length ) {
            node = nodes.shift();
            if ( ! node || typeof node !== 'object' || Array.isArray( node ) ) {
                continue;
            }
            [].concat( node[ '@type' ] || [] ).forEach( function ( type ) {
                if ( typeof type === 'string' && type ) {
                    types.push( type );
                }
            } );
            graph = node[ '@graph' ];
            if ( graph && typeof graph === 'object' ) {
                nodes = nodes.concat( graph );
            }
        }

        return unique( types );
    }

    function checks( now ) {
        var rows = [], section = '',
            query = tidy( now.query ), title = tidy( now.title ), desc = tidy( now.desc ),
            titleSeen = title || tidy( now.title_printed ),
            descSeen  = desc || tidy( now.desc_default ),
            slug = String( now.slug || '' ),
            safe = { 'image/jpeg': 'JPEG', 'image/png': 'PNG' },
            hidden = now.robots.toLowerCase().indexOf( 'noindex' ) !== -1,
            phrase, list, from, absent, found, wanted, need, count, clean, auto, schema, parsed, error, twice, og, featured, webp;

        function add( key, verdict, note, label ) {
            rows.push( { section: section, key: key, label: label || config.label[ key ], verdict: verdict, note: note || '' } );
        }
        function missing( text ) {
            var hay = ' ' + words( text ).join( ' ' );
            return list.filter( function ( word ) {
                return hay.indexOf( ' ' + word ) === -1;
            } );
        }

        if ( hidden ) {
            add( 'noindex', 'warn', say( now.public ? 'noindex_page' : 'noindex_site' ) );
        }

        // ---- The query
        section = 'query';
        phrase  = words( query );
        list    = unique( phrase );

        if ( ! list.length ) {
            add( 'query', 'skip', say( 'query_none' ) );
        } else {
            add( 'query', 'pass', say( 'quoted', query ) );

            from   = title ? '' : ' ' + say( 'in_fallback', titleSeen );
            absent = missing( titleSeen );
            if ( ( ' ' + words( titleSeen ).join( ' ' ) ).indexOf( ' ' + phrase.join( ' ' ) ) !== -1 ) {
                add( 'query_title', 'pass', say( 'phrase' ) + from );
            } else if ( ! absent.length ) {
                add( 'query_title', 'note', say( 'not_together' ) + from );
            } else {
                add( 'query_title', 'fail', say( 'some_words', list.length - absent.length, list.length, absent.join( ', ' ) ) + from );
            }

            from   = desc ? '' : ' ' + say( 'in_fallback', descSeen );
            absent = missing( descSeen );
            if ( ! descSeen ) {
                add( 'query_desc', 'skip', say( 'nothing_prints' ) );
            } else if ( ! absent.length ) {
                add( 'query_desc', 'pass', say( 'all_words' ) + from );
            } else {
                found = list.length - absent.length;
                add( 'query_desc', found * 2 >= list.length ? 'note' : 'fail', say( 'some_words', found, list.length, absent.join( ', ' ) ) + from );
            }

            wanted = unique( slugWords( query ) ).filter( function ( word ) {
                return config.common.indexOf( word ) === -1;
            } );
            absent = wanted.filter( function ( word ) {
                return slugWords( slug ).indexOf( word ) === -1;
            } );
            found = wanted.length - absent.length;
            need  = Math.ceil( wanted.length / 2 );
            if ( now.front ) {
                add( 'query_slug', 'skip', say( 'front_no_slug' ) );
            } else if ( ! slug ) {
                add( 'query_slug', 'skip', say( 'no_slug' ) );
            } else if ( ! wanted.length ) {
                add( 'query_slug', 'skip', say( 'slug_common' ) );
            } else if ( absent.length ) {
                add( 'query_slug', found >= need ? 'pass' : 'fail', say( 'slug_missing', found, wanted.length, slug, need, absent.join( ', ' ) ) );
            } else {
                add( 'query_slug', 'pass', say( 'slug_words', found, wanted.length, slug, need ) );
            }
        }

        // ---- Meta tags
        section = 'meta';
        count   = length( titleSeen );
        add( 'title', title ? 'pass' : 'note', title ? say( 'length', count ) : say( 'title_fallback', titleSeen ) );
        if ( count > max.title_max ) {
            add( 'title_length', title ? 'fail' : 'note', say( 'title_long', count, max.title_max ) );
        } else if ( count >= max.title_min ) {
            add( 'title_length', 'pass', say( 'good_length', count ) );
        } else {
            add( 'title_length', 'note', say( count >= max.title_low ? 'title_room' : 'title_short', count, max.title_min, max.title_max ) );
        }

        count = length( desc );
        if ( desc ) {
            add( 'desc', 'pass', say( 'length', count ) );
            if ( count > max.desc_max ) {
                add( 'desc_length', 'fail', say( 'desc_long', count, max.desc_max ) );
            } else if ( count >= max.desc_min ) {
                add( 'desc_length', 'pass', say( 'good_length', count ) );
            } else {
                add( 'desc_length', 'note', say( 'desc_short', count, max.desc_min, max.desc_max ) );
            }
        } else {
            add( 'desc', descSeen ? 'note' : 'fail', descSeen ? say( 'desc_fallback', descSeen ) : say( 'desc_none' ) );
            add( 'desc_length', 'skip', say( 'desc_unset' ) );
        }
        add( 'canonical', 'note', now.canonical ? say( 'canonical_own', now.canonical ) : say( 'canonical_page' ) );

        // ---- Slug
        section = 'slug';
        if ( ! slug ) {
            add( 'slug', 'skip', say( 'no_slug' ) );
        } else {
            clean = /^[a-z0-9-]+$/.test( slug );
            auto  = /^(page-)?[0-9]+$/.test( slug );
            add( 'slug', clean ? 'pass' : 'fail', clean ? ( now.slug_made ? say( 'slug_new', slug ) : slug ) : say( 'slug_odd', slug ) );
            add( 'slug_auto', auto ? 'fail' : 'pass', auto ? say( 'slug_auto' ) : '' );
        }

        // ---- Schema. {{home}} is not JSON on its own, so it is filled in first.
        section = 'schema';
        schema  = String( now.schema || '' ).trim();
        if ( ! schema ) {
            add( 'schema', 'note', say( 'schema_own' ) );
            add( 'schema_valid', 'skip', say( 'schema_none' ) );
        } else {
            add( 'schema', 'pass', say( 'schema_set' ) );
            error = '';
            try {
                parsed = JSON.parse( schema.split( '{{home}}' ).join( data.home ) );
            } catch ( e ) {
                error = e.message || 'JSON';
            }
            if ( error ) {
                add( 'schema_valid', 'fail', say( 'schema_bad', error ) );
            } else {
                add( 'schema_valid', 'pass', say( 'schema_ok' ) );
                twice = schemaTypes( parsed ).filter( function ( type ) {
                    return Object.prototype.hasOwnProperty.call( now.theme_nodes, type );
                } );
                twice.forEach( function ( type ) {
                    add( 'schema_repeat', 'fail', say( 'schema_remove', now.theme_nodes[ type ], type ), say( 'schema_twice', type ) );
                } );
                if ( ! twice.length ) {
                    add( 'schema_repeat', 'pass', say( 'schema_unique' ) );
                }
            }
        }

        // ---- Images. A picture still being read, or gone, is not judged.
        function state( image ) {
            return image.wait ? say( 'image_wait' ) : ( image.file ? '' : say( 'image_unread', image.id ) );
        }

        section  = 'og';
        og       = now.og;
        featured = now.has_featured ? now.featured : null;
        if ( ! og ) {
            if ( featured && ! state( featured ) ) {
                add( 'og', 'note', say( 'og_featured', featured.file ) );
            } else if ( featured && featured.wait ) {
                add( 'og', 'skip', say( 'image_wait' ) );
            } else if ( now.og_default ) {
                add( 'og', 'note', say( 'og_default', fileOf( now.og_default ) ) );
            } else {
                add( 'og', 'fail', say( 'og_none' ) );
            }
            add( 'og_size', 'skip', say( 'image_unset' ) );
            add( 'og_format', 'skip', say( 'image_unset' ) );
        } else if ( state( og ) ) {
            add( 'og', 'skip', state( og ) );
        } else {
            add( 'og', 'pass', og.file );
            if ( ! og.width || ! og.height ) {
                add( 'og_size', 'skip', say( 'size_unknown' ) );
            } else {
                add( 'og_size', og.width >= max.og_width && og.height >= max.og_height ? 'pass' : 'fail', say( 'og_size', og.width, og.height, max.og_width, max.og_height ) );
            }
            if ( Object.prototype.hasOwnProperty.call( safe, og.mime ) ) {
                add( 'og_format', 'pass', say( 'format_ok', safe[ og.mime ] ) );
            } else if ( og.mime === 'image/webp' ) {
                add( 'og_format', 'pass', say( 'format_webp' ) );
            } else {
                add( 'og_format', 'fail', say( 'format_bad', og.mime ) );
            }
        }

        section = 'featured';
        if ( ! now.has_featured ) {
            add( 'featured', 'skip', say( 'featured_no' ) );
        } else if ( ! featured ) {
            if ( hidden ) {
                add( 'featured', 'skip', say( 'featured_hidden' ) );
            } else {
                add( 'featured', now.need_featured ? 'fail' : 'note', say( now.need_featured ? 'featured_none' : 'featured_free' ) );
            }
            add( 'featured_webp', 'skip', say( 'image_unset' ) );
            add( 'featured_size', 'skip', say( 'image_unset' ) );
        } else if ( state( featured ) ) {
            add( 'featured', 'skip', state( featured ) );
        } else {
            add( 'featured', 'pass', featured.file );
            webp = featured.mime === 'image/webp';
            add( 'featured_webp', webp ? 'pass' : 'fail', webp ? say( 'webp' ) : say( 'not_webp', featured.mime ) );
            if ( ! featured.width ) {
                add( 'featured_size', 'skip', say( 'size_unknown' ) );
            } else if ( featured.width >= max.feat_width ) {
                add( 'featured_size', 'pass', say( 'featured_size', featured.width, featured.height ) );
            } else {
                add( 'featured_size', 'note', say( 'featured_small', featured.width, featured.height, max.feat_width ) );
            }
        }

        return rows;
    }

    // ------------------------------------------------------------------ The screen

    var live   = { title: data.title, slug: base.slug, made: base.slug_made, og: base.og ? base.og.id : 0, featured: base.featured ? base.featured.id : 0 },
        images = {};

    [ base.og, base.featured ].forEach( function ( image ) {
        if ( image ) {
            images[ image.id ] = image;
        }
    } );

    function byId( id ) {
        return document.getElementById( id );
    }

    function field( id, saved ) {
        var el = byId( id );
        return el ? el.value : saved;
    }

    /** An image by ID: known, or on its way. */
    function image( id ) {
        if ( ! id ) {
            return null;
        }
        if ( ! images[ id ] ) {
            images[ id ] = { id: id, file: '', url: '', mime: '', width: 0, height: 0, wait: true };
            window.fetch( data.media + id, { headers: { 'X-WP-Nonce': data.nonce }, credentials: 'same-origin' } ).then( function ( answer ) {
                return answer.ok ? answer.json() : null;
            } ).catch( function () {
                return null;
            } ).then( function ( found ) {
                var size = found && found.media_details || {};
                images[ id ] = {
                    id: id,
                    file: found ? fileOf( found.source_url ) : '',
                    url: found ? found.source_url : '',
                    mime: found ? found.mime_type : '',
                    width: size.width || 0,
                    height: size.height || 0
                };
                draw();
            } );
        }
        return images[ id ];
    }

    function input() {
        var now = {}, key;

        for ( key in base ) {
            now[ key ] = base[ key ];
        }
        now.query         = field( 'roci_target_query', base.query );
        now.title         = field( 'roci_meta_title', base.title );
        now.title_printed = data.pattern.split( '{{title}}' ).join( live.title );
        now.desc          = field( 'roci_meta_description', base.desc );
        now.canonical     = field( 'roci_canonical', base.canonical ).trim();
        now.schema        = field( 'roci_schema_json', base.schema );
        now.robots        = base.public ? field( 'roci_robots', base.robots ) || 'index, follow' : base.robots;
        now.slug          = live.slug || slugify( live.title );
        now.slug_made     = !! now.slug && ( live.made || ! live.slug );
        now.og            = image( live.og );
        now.featured      = image( live.featured );

        return now;
    }

    // ------------------------------------------------------------------ Drawing

    function text( id, value ) {
        var el = byId( id );
        if ( el ) {
            el.textContent = value;
        }
    }

    function part( tag, name, value ) {
        var el = document.createElement( tag );
        el.className = name;
        if ( value ) {
            el.textContent = value;
        }
        return el;
    }

    function drawImage( wrapId, sourceId, shown ) {
        var wrap = byId( wrapId ), picture;
        if ( wrap && wrap.getAttribute( 'data-url' ) !== shown.url ) {
            wrap.setAttribute( 'data-url', shown.url );
            wrap.textContent = '';
            if ( shown.url ) {
                picture     = document.createElement( 'img' );
                picture.src = shown.url;
                picture.alt = '';
                wrap.appendChild( picture );
            } else {
                wrap.appendChild( part( 'span', '', data.preview.no_image ) );
            }
        }
        text( sourceId, shown.source );
    }

    /** The counters take their colour from the checklist's own verdict. */
    function drawCount( id, shown, limit, key, rows ) {
        var el  = byId( id ),
            row = rows.filter( function ( one ) {
                return one.key === key;
            } )[ 0 ];
        if ( el ) {
            el.textContent = format( data.preview.count, [ length( shown ), limit ] );
            el.className   = 'roci-char-count ' + ( { pass: 'good', fail: 'over' }[ row.verdict ] || 'low' );
        }
    }

    function drawHealth( rows ) {
        var panel = byId( 'roci-health-panel' ), all = document.createDocumentFragment(), section = '';

        if ( ! panel ) {
            return;
        }
        rows.forEach( function ( row ) {
            var item = part( 'div', 'roci-health-item' ), body = document.createElement( 'div' );

            if ( row.section !== section ) {
                section = row.section;
                all.appendChild( part( 'div', 'roci-health-section', config.section[ section ] ) );
            }
            item.setAttribute( 'data-check', row.key );
            item.setAttribute( 'data-verdict', row.verdict );
            item.appendChild( part( 'span', 'roci-health-icon', icons[ row.verdict ] ) );
            body.appendChild( part( 'div', 'roci-health-label roci-health-' + ( row.verdict === 'note' ? 'note-row' : row.verdict ), row.label ) );
            if ( row.note ) {
                body.appendChild( part( 'div', 'roci-health-note', row.note ) );
            }
            item.appendChild( body );
            all.appendChild( item );
        } );
        panel.textContent = '';
        panel.appendChild( all );
    }

    function draw() {
        var now   = input(),
            rows  = checks( now ),
            title = tidy( now.title ) || tidy( now.title_printed ),
            desc  = tidy( now.desc ) || tidy( now.desc_default ) || data.preview.desc,
            share = {
                title: tidy( field( 'roci_og_title', '' ) ) || title || data.preview.title,
                desc: tidy( field( 'roci_og_description', '' ) ) || desc
            },
            shown = now.og && now.og.url ? { url: now.og.url, source: data.preview.og }
                : now.featured && now.featured.url ? { url: now.featured.url, source: data.preview.featured }
                : now.og_default ? { url: now.og_default, source: data.preview.default }
                : { url: '', source: data.preview.no_image };

        text( 'roci-preview-gtitle', title || data.preview.title );
        text( 'roci-preview-gdesc', desc );
        text( 'roci-preview-url', window.location.hostname );
        drawCount( 'roci-title-count', title, max.title_max, 'title_length', rows );
        drawCount( 'roci-desc-count', tidy( now.desc ), max.desc_max, 'desc_length', rows );
        drawImage( 'roci-google-img-wrap', 'roci-google-img-source', shown );
        [ 'fb', 'tw' ].forEach( function ( name ) {
            text( 'roci-' + name + '-title', share.title );
            text( 'roci-' + name + '-desc', share.desc );
            text( 'roci-' + name + '-domain', window.location.hostname );
            drawImage( 'roci-' + name + '-image-wrap', 'roci-' + name + '-img-source', shown );
        } );
        drawHealth( rows );
    }

    // ------------------------------------------------------------------ What changes it

    function bindTabs() {
        var tabs = document.querySelectorAll( '.roci-preview-tab' );

        tabs.forEach( function ( tab ) {
            tab.addEventListener( 'click', function () {
                var panel = byId( 'roci-tab-' + tab.dataset.tab );
                tabs.forEach( function ( other ) {
                    other.classList.toggle( 'active', other === tab );
                } );
                document.querySelectorAll( '.roci-preview-panel' ).forEach( function ( other ) {
                    other.classList.toggle( 'active', other === panel );
                } );
            } );
        } );
    }

    function watch( el, options, then ) {
        if ( el ) {
            new MutationObserver( then ).observe( el, options );
        }
    }

    function bindOgImage() {
        var el = document.querySelector( 'input[name="roci_og_image"]' );

        function read() {
            var id = parseInt( el.value, 10 ) || 0;
            if ( id !== live.og ) {
                live.og = id;
                draw();
            }
        }

        if ( el ) {
            // Meta Box sets the value of a hidden input, which is also its attribute.
            watch( el, { attributes: true, attributeFilter: [ 'value' ] }, read );
            if ( window.jQuery ) {
                window.jQuery( el ).on( 'change', read );
            }
        }
    }

    /** The two slug inputs. own.set() writes to the editor's own slug. */
    function bindSlug( own ) {
        var el = byId( 'roci_slug' );

        if ( ! el ) {
            return;
        }
        el.addEventListener( 'input', function () {
            // Emptied means "leave the slug alone": back to the saved one.
            live.slug = slugify( el.value ) || own.saved();
            live.made = false;
            own.set( live.slug );
            draw();
        } );
        el.addEventListener( 'change', function () {
            el.value = live.slug;
        } );
    }

    /** The editor's own slug changed: the field follows. */
    function slugFromEditor( slug ) {
        var el = byId( 'roci_slug' );

        live.slug = slug;
        live.made = false;
        if ( el ) {
            el.value = slug;
        }
    }

    function bindBlock( wp ) {
        var editor = wp.data.select( 'core/editor' ), slug, ready = false;

        function attribute( name ) {
            return editor.getEditedPostAttribute( name );
        }

        bindSlug( {
            saved: function () {
                return editor.getCurrentPostAttribute( 'slug' ) || '';
            },
            set: function ( value ) {
                slug = value;
                wp.data.dispatch( 'core/editor' ).editPost( { slug: value }, { undoIgnore: true } );
            }
        } );

        function read() {
            var now = { slug: attribute( 'slug' ), title: attribute( 'title' ), featured: attribute( 'featured_media' ) },
                changed = false;

            if ( now.slug === undefined && now.title === undefined ) {
                return; // The editor has not loaded the post yet.
            }
            if ( now.slug !== undefined && ( ! ready || now.slug !== slug ) ) {
                slug    = now.slug;
                changed = true;
                slugFromEditor( slug );
            }
            ready = true;
            if ( now.title !== undefined && now.title !== live.title ) {
                live.title = now.title;
                changed    = true;
            }
            if ( now.featured !== undefined && ( now.featured || 0 ) !== live.featured ) {
                live.featured = now.featured || 0;
                changed       = true;
            }
            if ( changed ) {
                draw();
            }
        }

        wp.data.subscribe( read );
        read();
    }

    function bindClassic() {
        var title = byId( 'title' ), own = byId( 'post_name' ), box = byId( 'edit-slug-box' ),
            saved = own ? own.value : ( base.slug_made ? '' : base.slug ),
            slug  = saved;

        function proposed() {
            var full = byId( 'editable-post-name-full' );
            return full ? full.textContent : '';
        }

        bindSlug( {
            saved: function () {
                return saved;
            },
            set: function ( value ) {
                slug = value;
                if ( own ) {
                    own.value = value;
                }
            }
        } );

        if ( title ) {
            title.addEventListener( 'input', function () {
                live.title = title.value;
                if ( live.made ) {
                    live.slug = ''; // A new slug is made from the new title.
                }
                draw();
            } );
        }
        if ( own ) {
            own.addEventListener( 'input', function () {
                slug = own.value;
                slugFromEditor( slugify( slug ) );
                draw();
            } );
        }
        // "OK" beside the permalink fills #post_name and draws the box again. Before a
        // slug is chosen the box only proposes one, from the title.
        watch( box, { childList: true, subtree: true, characterData: true }, function () {
            if ( own && own.value !== slug ) {
                slug = own.value;
                slugFromEditor( proposed() || slugify( slug ) );
                draw();
            } else if ( ! slug && proposed() && proposed() !== live.slug ) {
                live.slug = proposed();
                live.made = true;
                draw();
            }
        } );

        // WordPress draws the whole box again for each new featured image.
        watch( byId( 'postimagediv' ), { childList: true, subtree: true, attributes: true, attributeFilter: [ 'value' ] }, function () {
            var el = byId( '_thumbnail_id' ),
                id = el ? Math.max( 0, parseInt( el.value, 10 ) || 0 ) : live.featured;
            if ( id !== live.featured ) {
                live.featured = id;
                draw();
            }
        } );
    }

    function start() {
        [ 'roci_target_query', 'roci_meta_title', 'roci_meta_description', 'roci_canonical', 'roci_schema_json', 'roci_og_title', 'roci_og_description', 'roci_robots' ].forEach( function ( id ) {
            var el = byId( id );
            if ( el ) {
                el.addEventListener( 'input', draw );
                el.addEventListener( 'change', draw );
            }
        } );
        bindTabs();
        bindOgImage();
        if ( data.block && window.wp && window.wp.data && window.wp.data.select( 'core/editor' ) ) {
            bindBlock( window.wp );
        } else {
            bindClassic();
        }
        draw();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', start );
    } else {
        start();
    }
}() );
