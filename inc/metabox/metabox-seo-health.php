<?php
/**
 * Metabox — SEO Health Panel
 *
 * Renders a live SEO health checklist in the WordPress admin sidebar.
 * Watches meta title, description, schema, OG image, featured image,
 * and slug fields — updates in real time as the editor types.
 *
 * Includes the live JSON validity check for the per-page schema field.
 * That check is the PRIMARY error surface for a malformed paste: it
 * renders inside the meta box, so it works identically in Gutenberg and
 * the classic editor, and it reports before the save rather than after.
 *
 * v1.2.3: the unused JS variable defaultOgImg is removed. The health panel
 * never read it, so $default_og_image is now unused in this file. The
 * signature is kept: metabox-seo-fields.php passes the same value to this
 * panel and to the preview, which does use it.
 *
 * v1.3.0 (El Rocinante 8.27.0): the Schema section warns, one line per node,
 * when the paste repeats a node the theme already prints for this post
 * (FAQPage with FAQ Items, WebSite, the business node on the front page):
 * roci_schema_parent_nodes() is passed in, and schemaNodeTypes() mirrors
 * roci_schema_json_node_types(). Warn only: the save and the output are
 * unchanged. The JSON error text is now escaped before it is shown.
 *
 * v1.4.0 (El Rocinante 8.29.0): "Meta Title length" aims for 50-60
 * characters (fail above 60, a note below 30; was 70-80). "Query in Slug"
 * is skipped on the static front page (its URL has no slug) and matches
 * words, not the whole phrase: both sides lowercased and accent-folded,
 * hyphens and spaces alike, common words dropped (rociSlugStopwords), and it
 * passes when at least half the query's remaining words (rounded up) are in
 * the slug; the note lists which matched. No pixel-width check existed, so
 * none is kept.
 *
 * File:    inc/metabox/metabox-seo-health.php
 * Version: 1.4.0
 * Updated: 2026-12-21
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

// ============================================================
// SEO HEALTH PANEL
// ============================================================

function roci_seo_health_html( $default_og_image ) {

    // REST ROUTE FOR THE SLUG FETCH (v1.2.1). The panel's JS reads the post's
    // slug over the REST API. It used to hardcode "/wp-json/wp/v2/pages/" (then
    // "posts/") with no nonce, which broke on subdirectory installs and plain
    // permalinks, missed every CPT, and could not read drafts. The route is
    // now built here from rest_url() and the edited post's own type:
    // rest_namespace (default wp/v2) + rest_base (falling back to the type
    // name when rest_base is empty or true). It is sent with an X-WP-Nonce.
    //
    // This markup is built while meta boxes register, before any post is
    // loaded, so the type comes from the edit screen's ?post= ID — the same
    // value the JS reads as postId. A type with show_in_rest false gets no
    // route, and the JS degrades exactly as it does on a failed fetch.
    $roci_rest_route   = '';
    $roci_rest_nonce   = '';
    $roci_parent_nodes = array();
    $roci_is_front     = false;

    if ( is_admin() ) {
        $roci_edit_id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: selects the REST route for the post being edited.

        // DUPLICATE SCHEMA (v1.3.0): the nodes the parent prints for this
        // post, for the live "Schema duplicates a theme node" check below.
        if ( function_exists( 'roci_schema_parent_nodes' ) ) {
            $roci_parent_nodes = roci_schema_parent_nodes( $roci_edit_id );
        }
        // THE STATIC FRONT PAGE (v1.4.0): its URL is the home URL, so its slug
        // is never seen and "Query in Slug" is skipped for it.
        $roci_is_front = $roci_edit_id
            && 'page' === get_option( 'show_on_front' )
            && $roci_edit_id === (int) get_option( 'page_on_front' );

        $roci_edit_type = $roci_edit_id ? get_post_type( $roci_edit_id ) : '';
        $roci_type_obj  = $roci_edit_type ? get_post_type_object( $roci_edit_type ) : null;

        if ( $roci_type_obj && ! empty( $roci_type_obj->show_in_rest ) ) {
            $roci_rest_base  = ( is_string( $roci_type_obj->rest_base ) && '' !== $roci_type_obj->rest_base ) ? $roci_type_obj->rest_base : $roci_type_obj->name;
            $roci_rest_ns    = ( isset( $roci_type_obj->rest_namespace ) && is_string( $roci_type_obj->rest_namespace ) && '' !== $roci_type_obj->rest_namespace ) ? $roci_type_obj->rest_namespace : 'wp/v2';
            $roci_rest_route = rest_url( $roci_rest_ns . '/' . $roci_rest_base . '/' );
            $roci_rest_nonce = wp_create_nonce( 'wp_rest' );
        }
    }

    return array(
        'type' => 'custom_html',
        'std'  => '
        <style>
            #roci-health-panel {
                padding: 4px 0;
            }
            .roci-health-item {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                padding: 8px 0;
                border-bottom: 1px solid #f0f0f0;
                font-size: 13px;
                line-height: 1.4;
            }
            .roci-health-item:last-child { border-bottom: none; }
            .roci-health-icon {
                font-size: 15px;
                flex-shrink: 0;
                margin-top: 1px;
            }
            .roci-health-label { font-weight: 600; color: #1e1e1e; }
            .roci-health-note  { color: #888; font-size: 12px; margin-top: 2px; }
            .roci-health-pass  { color: #00a32a; }
            .roci-health-fail  { color: #d63638; }
            .roci-health-skip  { color: #aaa; }
            .roci-health-info  { color: #2271b1; }
            .roci-health-section {
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #888;
                padding: 12px 0 4px;
            }
        </style>

        <script>
        document.addEventListener("DOMContentLoaded", function() {

            var cachedSlug   = "";
            var slugFetched  = false;
            var slugFetching = false;
            var postId       = new URLSearchParams( window.location.search ).get("post");
            var restRoute    = ' . wp_json_encode( esc_url_raw( $roci_rest_route ) ) . ';
            var restNonce    = ' . wp_json_encode( $roci_rest_nonce ) . ';
            var parentNodes  = ' . wp_json_encode( (object) $roci_parent_nodes ) . ';
            var isFrontPage  = ' . ( $roci_is_front ? 'true' : 'false' ) . ';

            // QUERY IN SLUG (v1.4.0). Words, not the whole phrase: lowercased,
            // accents folded, split on anything that is not a letter or digit
            // (so hyphens and spaces are the same), numbers kept as words.
            var rociSlugStopwords = [ "a", "an", "the", "and", "or", "of", "in", "on", "at", "to", "for", "with", "by", "from",
                "de", "del", "la", "las", "el", "los", "y", "en", "con", "para", "al" ];

            function rociWords( s ) {
                return String( s || "" ).toLowerCase().normalize( "NFD" ).replace( /[\u0300-\u036f]/g, "" )
                    .split( /[^a-z0-9]+/ ).filter( Boolean );
            }

            // The query\'s words minus stopwords (deduped); passes when at least
            // half of them, rounded up, are words of the slug.
            function rociQueryInSlug( query, slug ) {
                var slugWords = rociWords( slug );
                var words     = [];
                rociWords( query ).forEach(function( w ) {
                    if ( rociSlugStopwords.indexOf( w ) === -1 && words.indexOf( w ) === -1 ) words.push( w );
                });
                var matched = words.filter(function( w ) { return slugWords.indexOf( w ) !== -1; });
                var need    = Math.ceil( words.length / 2 );
                return { words: words, matched: matched, need: need, pass: words.length > 0 && matched.length >= need };
            }

            // Mirrors roci_schema_json_node_types() (inc/schema/schema-tokens.php):
            // the top-level object, each object of a top-level array, and each
            // object in a @graph. Nested values are not nodes. Change both together.
            function schemaNodeTypes( data ) {
                var types = [];
                var nodes = Array.isArray( data ) ? data.slice() : [ data ];
                while ( nodes.length ) {
                    var node = nodes.shift();
                    if ( !node || typeof node !== "object" || Array.isArray( node ) ) continue;
                    [].concat( node["@type"] || [] ).forEach(function( t ) {
                        if ( typeof t === "string" && t && types.indexOf( t ) === -1 ) types.push( t );
                    });
                    if ( node["@graph"] && typeof node["@graph"] === "object" ) {
                        nodes = nodes.concat( Array.isArray( node["@graph"] ) ? node["@graph"] : [ node["@graph"] ] );
                    }
                }
                return types;
            }

            function escHtml( s ) {
                return String( s ).replace(/[&<>"]/g, function( c ) {
                    return { "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;" }[ c ];
                });
            }

            // ------------------------------------------------
            // FETCH SLUG VIA REST API
            // The edited post type\'s own route, built server-side from
            // rest_url(), with the REST nonce so drafts can be read.
            // ------------------------------------------------
            function fetchSlug( callback ) {
                // No post ID (the new-post screen): mark the slug as read before
                // calling back, or rociUpdateHealth() re-enters fetchSlug() forever.
                if ( !postId ) { slugFetched = true; callback(""); return; }

                // No REST route (show_in_rest false): degrade as a failed fetch does.
                if ( !restRoute ) { slugFetched = true; callback(""); return; }

                fetch( restRoute + postId, { headers: { "X-WP-Nonce": restNonce } } )
                    .then(function(r) {
                        if ( r.ok ) return r.json();
                        return null;
                    })
                    .then(function(data) {
                        if ( data && data.slug ) {
                            cachedSlug  = data.slug;
                            slugFetched = true;
                            callback( cachedSlug );
                        } else {
                            slugFetched = true;
                            callback("");
                        }
                    })
                    .catch(function() {
                        slugFetched = true;
                        callback("");
                    });
            }

            // ------------------------------------------------
            // MAIN HEALTH UPDATE
            // ------------------------------------------------
            window.rociUpdateHealth = function() {

                var panel = document.getElementById("roci-health-panel");
                if ( !panel ) return;

                // Show loading state if slug not yet fetched
                if ( !slugFetched ) {
                    if ( slugFetching ) return;
                    slugFetching = true;
                    panel.innerHTML = "<div style=\"color:#888;font-size:13px;padding:12px 0;\">Loading SEO Health...</div>";
                    fetchSlug(function() {
                        slugFetching = false;
                        window.rociUpdateHealth();
                    });
                    return;
                }

                // Gather field values
                var query     = (document.getElementById("roci_target_query")     || {}).value || "";
                var title     = (document.getElementById("roci_meta_title")       || {}).value || "";
                var desc      = (document.getElementById("roci_meta_description") || {}).value || "";
                var canonical = (document.getElementById("roci_canonical")        || {}).value || "";
                var schemaEl  = document.getElementById("roci_schema_json");
                var schema    = schemaEl ? schemaEl.value.trim() : "";
                var slug      = cachedSlug;

                // Mirrors roci_expand_schema_tokens() (inc/schema/schema-tokens.php).
                // If the token syntax changes there, change it here too.
                var rociHomeUrl = "' . esc_js( untrailingslashit( home_url() ) ) . '";

                // OG Image data
                var ogData = window.rociCurrentOgImageData || null;

                // Featured Image
                var featImg = document.querySelector(".editor-post-featured-image__preview-image");
                var featUrl = featImg ? featImg.src : "";

                var queryLower = query.toLowerCase();
                var titleLower = title.toLowerCase();
                var descLower  = desc.toLowerCase();

                // ------------------------------------------------
                // BUILD HEALTH ITEMS
                // ------------------------------------------------
                var items = [];

                function item( label, pass, note, type ) {
                    items.push({ label: label, pass: pass, note: note || "", type: type || "check" });
                }
                function section( label ) {
                    items.push({ section: label });
                }
                function info( label, note ) {
                    items.push({ label: label, pass: null, note: note || "", type: "info" });
                }

                // ---- TARGET SEARCH QUERY ----
                section("Target Search Query");
                if ( !query ) {
                    item( "Target Search Query", null, "Not set — query checks below are skipped.", "skip" );
                } else {
                    item( "Target Search Query set", true, "\u201c" + query + "\u201d" );
                    item(
                        "Query in Meta Title",
                        titleLower.indexOf( queryLower ) !== -1,
                        title ? "" : "Meta title not set — using post title"
                    );
                    item(
                        "Query in Meta Description",
                        descLower.indexOf( queryLower ) !== -1,
                        desc ? "" : "Meta description not set"
                    );
                    if ( isFrontPage ) {
                        item( "Query in Slug", null, "Front page: its URL has no slug", "skip" );
                    } else if ( !slug ) {
                        item( "Query in Slug", null, "Could not read slug", "skip" );
                    } else {
                        var qs      = rociQueryInSlug( query, slug );
                        var missing = qs.words.filter(function( w ) { return qs.matched.indexOf( w ) === -1; });
                        if ( !qs.words.length ) {
                            item( "Query in Slug", null, "Only common words in the query: nothing to match", "skip" );
                        } else {
                            item( "Query in Slug", qs.pass,
                                qs.matched.length + " of " + qs.words.length + " words in the slug (need " + qs.need + ")"
                                + ( qs.matched.length ? ": " + escHtml( qs.matched.join( ", " ) ) : "" )
                                + ( missing.length ? ". Not in it: " + escHtml( missing.join( ", " ) ) : "" )
                                + ". Slug: " + escHtml( slug )
                            );
                        }
                    }
                }

                // ---- META TAGS ----
                section("Meta Tags");
                item( "Meta Title set", !!title,
                    title ? title.length + " characters" : "Using post title as fallback"
                );
                // v1.4.0: 50-60 characters (Google shows about 580px, roughly
                // 60 characters). Above 60 fails; below 30 is a note, not a fail.
                if ( !title ) {
                    item( "Meta Title length", null, "Set a meta title to check length", "skip" );
                } else if ( title.length > 60 ) {
                    item( "Meta Title length", false, title.length + " characters: too long, trim to 60" );
                } else if ( title.length < 30 ) {
                    info( "Meta Title length", title.length + " characters: short, aim for 50-60" );
                } else if ( title.length < 50 ) {
                    item( "Meta Title length", true, title.length + " characters: fine (50-60 uses the space best)" );
                } else {
                    item( "Meta Title length", true, title.length + " characters: good length" );
                }
                item( "Meta Description set", !!desc,
                    desc ? desc.length + " characters" : "Using site default as fallback"
                );
                item( "Meta Description length",
                    desc ? ( desc.length >= 150 && desc.length <= 160 ) : null,
                    desc
                        ? ( desc.length < 150 ? "Too short — aim for 150-160" : desc.length > 160 ? "Too long — trim to 160" : "Good length" )
                        : "Set a meta description to check length",
                    desc ? "check" : "skip"
                );

                // Canonical — informational only
                info( "Canonical",
                    canonical ? canonical + " (custom)" : "Using default page URL"
                );

                // ---- SLUG ----
                section("Slug");
                if ( slug ) {
                    var slugClean = /^[a-z0-9-]+$/.test( slug );
                    item( "Slug readable", slugClean,
                        slugClean ? slug : "Contains uppercase or special characters: " + slug
                    );
                    item( "Slug not auto-generated",
                        !slug.match(/^page-\d+$/) && !slug.match(/^\d+$/),
                        slug.match(/^page-\d+$/) ? "Looks auto-generated — set a descriptive slug" : slug
                    );
                } else {
                    item( "Slug", null, "Could not read slug", "skip" );
                }

                // ---- SCHEMA ----
                section("Schema");
                item( "Schema JSON-LD set", !!schema,
                    schema ? "Schema present" : "No schema set for this page"
                );

                /*
                 * VALIDITY — the primary error surface for a bad paste.
                 *
                 * {{home}} IS EXPANDED BEFORE PARSING, and that is the whole
                 * subtlety here: the token is not valid JSON on its own, so
                 * parsing the raw textarea would flag every correctly
                 * tokenized paste as broken — punishing the recommended
                 * form. Same order the server uses: expand, then validate.
                 */
                if ( schema ) {
                    var schemaProbe = schema.split("{{home}}").join( rociHomeUrl );
                    var schemaValid = true;
                    var schemaError = "";
                    var schemaData  = null;

                    try {
                        schemaData = JSON.parse( schemaProbe );
                    } catch ( err ) {
                        schemaValid = false;
                        schemaError = err.message || "Invalid JSON";
                    }

                    item( "Schema JSON-LD valid", schemaValid,
                        schemaValid
                            ? "Parses as valid JSON"
                            : "Will NOT be emitted on the front end — " + escHtml( schemaError )
                    );

                    /*
                     * DUPLICATES (v1.3.0) — a pasted node the theme already
                     * prints for this post (roci_schema_parent_nodes()). One
                     * warning per repeated node; it never blocks a save. No
                     * check on invalid JSON: the line above already says so.
                     */
                    if ( schemaValid ) {
                        var dupes = schemaNodeTypes( schemaData ).filter(function( t ) {
                            return Object.prototype.hasOwnProperty.call( parentNodes, t );
                        });
                        if ( dupes.length ) {
                            dupes.forEach(function( t ) {
                                item( "Duplicate " + escHtml( t ), false,
                                    escHtml( parentNodes[ t ] ) + " Remove the " + escHtml( t ) + " node from this Schema JSON-LD field."
                                );
                            });
                        } else {
                            item( "No duplicate of a theme node", true, "Nothing here repeats what the theme prints" );
                        }
                    }
                } else {
                    item( "Schema JSON-LD valid", null, "No schema to validate", "skip" );
                }

                // ---- OG IMAGE ----
                section("OG Image");
                if ( ogData ) {
                    var ogW    = ogData.width   || 0;
                    var ogH    = ogData.height  || 0;
                    var ogMime = ogData.mime     || "";
                    var ogFile = ogData.filename || ogData.url || "";
                    item( "OG Image set", true, ogFile );
                    item( "OG Image dimensions",
                        ogW >= 1200 && ogH >= 630,
                        ogW && ogH ? ogW + "x" + ogH + "px (min 1200x630)" : "Dimensions unavailable"
                    );
                    item( "OG Image is WebP",
                        ogMime === "image/webp",
                        ogMime === "image/webp" ? "WebP confirmed" : "Format: " + ( ogMime || "unknown" ) + " — WebP recommended"
                    );
                } else {
                    item( "OG Image set", false, "Not set — using featured image or site default as fallback" );
                    item( "OG Image dimensions", null, "Set an OG image to check dimensions", "skip" );
                    item( "OG Image is WebP",    null, "Set an OG image to check format",     "skip" );
                }

                // ---- FEATURED IMAGE ----
                section("Featured Image");
                if ( featUrl ) {
                    var isWebP = featUrl.toLowerCase().indexOf(".webp") !== -1;
                    item( "Featured Image set", true, featUrl.split("/").pop() );
                    item( "Featured Image is WebP", isWebP,
                        isWebP ? "WebP confirmed" : "Not WebP — consider converting for better performance"
                    );
                    item( "Featured Image dimensions", null, "Dimensions require DOM check — V2", "skip" );
                } else {
                    item( "Featured Image set", false, "No featured image set" );
                    item( "Featured Image is WebP",    null, "Set a featured image to check", "skip" );
                    item( "Featured Image dimensions", null, "Set a featured image to check", "skip" );
                }

                // ------------------------------------------------
                // RENDER
                // ------------------------------------------------
                var html = "";
                items.forEach(function(it) {
                    if ( it.section ) {
                        html += "<div class=\"roci-health-section\">" + it.section + "</div>";
                        return;
                    }

                    var icon, cls;
                    if ( it.type === "info" ) {
                        icon = "ℹ️"; cls = "roci-health-info";
                    } else if ( it.type === "skip" || it.pass === null ) {
                        icon = "—"; cls = "roci-health-skip";
                    } else if ( it.pass === true ) {
                        icon = "✅"; cls = "roci-health-pass";
                    } else {
                        icon = "❌"; cls = "roci-health-fail";
                    }

                    html += "<div class=\"roci-health-item\">";
                    html += "<span class=\"roci-health-icon\">" + icon + "</span>";
                    html += "<div>";
                    html += "<div class=\"roci-health-label " + cls + "\">" + it.label + "</div>";
                    if ( it.note ) html += "<div class=\"roci-health-note\">" + it.note + "</div>";
                    html += "</div>";
                    html += "</div>";
                });

                panel.innerHTML = html;
            };

            // ------------------------------------------------
            // WATCH FIELDS FOR CHANGES
            // ------------------------------------------------
            var watchIds = [
                "roci_target_query",
                "roci_meta_title",
                "roci_meta_description",
                "roci_canonical",
                "roci_schema_json"
            ];
            watchIds.forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.addEventListener("input", window.rociUpdateHealth);
            });

            // Re-fetch slug after save
            var saveBtn = document.querySelector(".editor-post-publish-button, .editor-post-save-draft__button");
            if ( saveBtn ) {
                saveBtn.addEventListener("click", function() {
                    slugFetched  = false;
                    slugFetching = false;
                    setTimeout(function() {
                        fetchSlug(function() {
                            window.rociUpdateHealth();
                        });
                    }, 2000 );
                });
            }

            // Also watch for save via keyboard shortcut
            document.addEventListener("keydown", function(e) {
                if ( (e.ctrlKey || e.metaKey) && e.key === "s" ) {
                    slugFetched  = false;
                    slugFetching = false;
                    setTimeout(function() {
                        fetchSlug(function() {
                            window.rociUpdateHealth();
                        });
                    }, 2000 );
                }
            });

            // Initial fetch and render
            fetchSlug(function() {
                window.rociUpdateHealth();
            });

        });
        </script>
        ',
    );
}