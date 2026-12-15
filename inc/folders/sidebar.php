<?php
/**
 * Folder System — Sidebar
 *
 * Renders the left folder-tree sidebar on:
 *   - upload.php (Media Library — list view and grid view)
 *   - the list screen of every post type in roci_get_folder_registry() (pages,
 *     posts and any child CPT registered via roci_register_folder_type())
 *
 * NOT rendered inside the modal media picker; the existing toolbar dropdown
 * in dist/js/folders/media-folder-filter.js remains the only filter mechanism there.
 *
 * Includes a pre_get_posts hook that handles ?roci_no_folder=1, the
 * "Unassigned Files" sentinel used by the sidebar's virtual entry.
 * Grid-view unassigned filtering is handled in filters.php via the
 * ajax_query_attachments_args filter.
 *
 * 1.15.0 (8.23.3) — the list screen's own query args survive a folder click,
 * and core's status tabs survive a folder:
 *   - every sidebar link (folders, "All {type}", "Unassigned {type}", and the
 *     tree the create-folder refresh rebuilds from the "All" link) keeps the
 *     current list's args: roci_folder_list_args() (post_status, orderby,
 *     order, s, author, m, cat, post_format, mode, all_posts, show_sticky;
 *     on the Media Library mode, s, orderby, order, m, attachment-filter,
 *     post_mime_type). paged is dropped: a new folder starts at page 1.
 *   - "All {type}" is active only with no folder filter AND no narrowing core
 *     view (a status tab, Mine, Sticky): it no longer lights up on Drafts.
 *   - roci_folder_status_views() (views_edit-{type}) adds the active folder
 *     (or roci_no_folder) to core's status tabs, and marks core's "All" tab
 *     current with a folder applied (core marks it only on a bare request).
 *
 * File:    inc/folders/sidebar.php
 * Version: 1.15.0
 * Updated: 2026-12-15
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;


// ============================================================
// SIDEBAR — EARLY COLLAPSE STATE (admin_head inline script)
// ============================================================

/**
 * Output a tiny inline script in <head> that reads the localStorage
 * collapsed key and immediately applies 'roci-sidebar-is-collapsed' to
 * <html> — before first paint — so the sidebar renders at the saved
 * width with no visible flicker.
 */
function roci_sidebar_early_state_script() {

	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	if ( 'upload' === $screen->base ) {
		$key = 'roci_sidebar_collapsed_media';
	} else {
		$screen_key = null;
		foreach ( roci_get_folder_registry() as $post_type => $taxonomy ) {
			if ( 'edit-' . $post_type === $screen->id ) {
				$screen_key = ( 'page' === $post_type ) ? 'pages' : $post_type;
				break;
			}
		}
		if ( null === $screen_key ) {
			return;
		}
		$key = 'roci_sidebar_collapsed_' . $screen_key;
	}
	?>
	<script>
	( function () {
		try {
			if ( localStorage.getItem( <?php echo wp_json_encode( $key ); ?> ) === '1' ) {
				document.documentElement.classList.add( 'roci-sidebar-is-collapsed' );
			}
		} catch ( e ) {}
	} )();
	</script>
	<?php
}
add_action( 'admin_head', 'roci_sidebar_early_state_script' );


// ============================================================
// SIDEBAR — "UNASSIGNED" PRE_GET_POSTS HOOK (LIST VIEW)
// ============================================================

/**
 * Apply a NOT EXISTS tax_query when ?roci_no_folder=1 is in the request.
 *
 * Covers both upload.php (Media Library) and edit.php?post_type=page
 * (Pages list). The AJAX / grid-view counterpart lives in
 * roci_media_folder_modal_ajax_filter() in filters.php.
 *
 * @param WP_Query $query  The main admin query.
 */
function roci_pre_get_posts_no_folder( $query ) {

	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( empty( $_GET['roci_no_folder'] ) ) {
		return;
	}

	global $pagenow;

	if ( 'upload.php' === $pagenow ) {
		$query->set( 'tax_query', array(
			array(
				'taxonomy' => 'roci_media_folder',
				'operator' => 'NOT EXISTS',
			),
		) );
	} elseif ( 'edit.php' === $pagenow ) {
		$pt_raw  = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
		$cpt_tax = roci_get_folder_taxonomy_for_post_type( $pt_raw );
		if ( $cpt_tax ) {
			$query->set( 'tax_query', array(
				array(
					'taxonomy' => $cpt_tax,
					'operator' => 'NOT EXISTS',
				),
			) );
		}
	}
}
add_action( 'pre_get_posts', 'roci_pre_get_posts_no_folder' );


// ============================================================
// SIDEBAR — THE LIST'S OWN QUERY ARGS (1.15.0)
// ============================================================

/**
 * roci_folder_list_args()
 *
 * (internal) The current list screen's own query args, to carry onto every
 * sidebar link: the status tab, sort, search and core's filters. Never a
 * folder key, roci_no_folder or paged (a new folder starts at page 1).
 *
 * @param  bool $is_upload True on the Media Library (upload.php).
 * @return array<string,string> key => sanitised value, non-empty only.
 */
function roci_folder_list_args( $is_upload = false ) {

	$keep = $is_upload
		? array( 'mode', 's', 'orderby', 'order', 'm', 'attachment-filter', 'post_mime_type' )
		: array( 'post_status', 'orderby', 'order', 's', 'author', 'm', 'cat', 'post_format', 'mode', 'all_posts', 'show_sticky' );

	$args = array();
	foreach ( $keep as $key ) {
		if ( ! isset( $_GET[ $key ] ) || ! is_scalar( $_GET[ $key ] ) ) {
			continue;
		}
		$value = sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) );
		if ( '' !== $value ) {
			$args[ $key ] = $value;
		}
	}
	return $args;
}

/**
 * roci_folder_list_base_url()
 *
 * (internal) A list screen's base URL plus roci_folder_list_args(), values
 * URL-encoded (add_query_arg() does not encode). Escape it on output.
 *
 * @param  string $base      admin_url( 'edit.php…' ) or admin_url( 'upload.php' ).
 * @param  bool   $is_upload True on the Media Library.
 * @return string
 */
function roci_folder_list_base_url( $base, $is_upload = false ) {
	$args = roci_folder_list_args( $is_upload );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $base ) : $base;
}

/**
 * roci_folder_list_is_narrowed()
 *
 * (internal) True when one of core's views other than "All" is showing: a
 * status tab (post_status other than all), Mine (author) or Sticky. The
 * sidebar's "All {type}" is then not the active entry. Never on the Media
 * Library, which has no status tabs.
 *
 * @param  bool $is_upload
 * @return bool
 */
function roci_folder_list_is_narrowed( $is_upload = false ) {
	if ( $is_upload ) {
		return false;
	}
	$args   = roci_folder_list_args( false );
	$status = isset( $args['post_status'] ) ? $args['post_status'] : '';
	return ( '' !== $status && 'all' !== $status ) || isset( $args['author'] ) || isset( $args['show_sticky'] );
}


// ============================================================
// SIDEBAR — CORE'S STATUS TABS KEEP THE FOLDER (1.15.0)
// ============================================================

/**
 * Hook roci_folder_status_views() on the list screen of a folder post type.
 * Runs on load-edit.php, before the list table prints its views.
 */
function roci_folder_register_status_views() {
	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
	if ( roci_get_folder_taxonomy_for_post_type( $post_type ) ) {
		add_filter( 'views_edit-' . $post_type, 'roci_folder_status_views' );
	}
}
add_action( 'load-edit.php', 'roci_folder_register_status_views' );

/**
 * roci_folder_status_views()
 *
 * views_edit-{type}: with a folder (or Unassigned) applied, every core view
 * link (All / Published / Drafts / …) keeps it, so switching tabs stays in
 * the folder. Core marks its "All" tab current only on a bare request, so
 * with a folder and no other current view it is marked here. Without a
 * folder the views are returned untouched.
 *
 * @param  array $views view key => link HTML.
 * @return array
 */
function roci_folder_status_views( $views ) {

	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
	$taxonomy  = roci_get_folder_taxonomy_for_post_type( $post_type );
	if ( ! $taxonomy || ! is_array( $views ) ) {
		return $views;
	}

	if ( ! empty( $_GET['roci_no_folder'] ) ) {
		$folder = array( 'roci_no_folder' => '1' );
	} elseif ( ! empty( $_GET[ $taxonomy ] ) && is_scalar( $_GET[ $taxonomy ] ) ) {
		$folder = array( $taxonomy => sanitize_text_field( wp_unslash( (string) $_GET[ $taxonomy ] ) ) );
	} else {
		return $views;
	}

	$has_current = false;
	foreach ( $views as $key => $html ) {
		$html = (string) $html;
		if ( preg_match( '/<a\b[^>]*\bclass=(["\'])[^"\']*\bcurrent\b/', $html ) ) {
			$has_current = true;
		}
		$views[ $key ] = roci_folder_view_link_add_args( $html, $folder );
	}

	if ( ! $has_current && isset( $views['all'] ) && ! roci_folder_list_is_narrowed( false ) ) {
		$views['all'] = roci_folder_view_link_mark_current( (string) $views['all'] );
	}

	return $views;
}

/**
 * (internal) Add query args to the href of a view link's <a>.
 *
 * @param  string               $html
 * @param  array<string,string> $args
 * @return string
 */
function roci_folder_view_link_add_args( $html, $args ) {
	return preg_replace_callback(
		'/(<a\b[^>]*?\bhref=)(["\'])(.*?)\2/',
		function ( $m ) use ( $args ) {
			$url = add_query_arg( array_map( 'rawurlencode', $args ), html_entity_decode( $m[3], ENT_QUOTES ) );
			return $m[1] . $m[2] . esc_url( $url ) . $m[2];
		},
		$html,
		1
	);
}

/**
 * (internal) Mark a view link current the way core does: class="current"
 * and aria-current="page" on its <a>.
 *
 * @param  string $html
 * @return string
 */
function roci_folder_view_link_mark_current( $html ) {
	return preg_replace_callback(
		'/<a\b[^>]*>/',
		function ( $m ) {
			$tag = $m[0];
			if ( preg_match( '/\bclass=(["\'])/', $tag ) ) {
				$tag = preg_replace( '/\bclass=(["\'])/', 'class=$1current ', $tag, 1 );
			} else {
				$tag = '<a class="current"' . substr( $tag, 2 );
			}
			if ( false === strpos( $tag, 'aria-current' ) ) {
				$tag = '<a aria-current="page"' . substr( $tag, 2 );
			}
			return $tag;
		},
		$html,
		1
	);
}


// ============================================================
// SIDEBAR — RECURSIVE TREE RENDERER
// ============================================================

/**
 * Recursively render one level of the folder tree as <li> items.
 *
 * Each item emits a .roci-item-row div containing:
 *   - A chevron <button> (parents) or a gap spacer (leaf nodes)
 *   - A dashicons folder icon
 *   - An anchor linking to the filtered list view
 *
 * Children are nested as a hidden .roci-folder-children <ul>.
 * JavaScript in folders-sidebar.js handles toggle and grid-view filtering.
 *
 * @param array  $children       Map of parent_id => WP_Term[].
 * @param int    $active_term_id Currently filtered term ID (0 = none).
 * @param int    $parent_id      Term ID of the level currently being rendered.
 * @param string $folder_url_key Query var name used in filter links.
 * @param string $base_url       Base admin URL without folder query vars.
 * @param string $taxonomy       Folder taxonomy slug — passed to roci_get_folder_count().
 */
function roci_render_sidebar_tree_level( $children, $active_term_id, $parent_id, $folder_url_key, $base_url, $taxonomy ) {

	if ( empty( $children[ $parent_id ] ) ) {
		return;
	}

	foreach ( $children[ $parent_id ] as $term ) {

		$has_children = ! empty( $children[ $term->term_id ] );
		$is_active    = ( $active_term_id === $term->term_id );

		$li_class = 'roci-folder-item';
		if ( $has_children ) {
			$li_class .= ' has-children';
		}
		if ( $is_active ) {
			$li_class .= ' is-active';
		}

		$link = add_query_arg( $folder_url_key, $term->term_id, $base_url );
		?>
		<li class="<?php echo esc_attr( $li_class ); ?>" data-term="<?php echo esc_attr( $term->term_id ); ?>" draggable="true" data-parent="<?php echo esc_attr( $term->parent ); ?>">
			<div class="roci-item-row">
				<?php if ( $has_children ) : ?>
				<button class="roci-chevron" type="button"
				        aria-label="<?php esc_attr_e( 'Toggle subfauxlders', 'rocinante' ); ?>">
					<span class="dashicons dashicons-arrow-right" aria-hidden="true"></span>
				</button>
				<?php else : ?>
				<span class="roci-chevron-gap" aria-hidden="true"></span>
				<?php endif; ?>
				<span class="dashicons dashicons-menu roci-folder-drag-handle" aria-hidden="true"></span>
				<span class="dashicons dashicons-category roci-folder-icon" aria-hidden="true"></span>
				<a class="roci-folder-link" href="<?php echo esc_url( $link ); ?>">
					<?php echo esc_html( roci_folder_display_name( $term ) ); ?>
					<span class="roci-folder-count">(<?php echo roci_get_folder_count( $term, $taxonomy ); ?>)</span>
				</a>
			</div>
			<?php if ( $has_children ) : ?>
			<ul class="roci-folder-children" role="group">
				<?php roci_render_sidebar_tree_level( $children, $active_term_id, $term->term_id, $folder_url_key, $base_url, $taxonomy ); ?>
			</ul>
			<?php endif; ?>
		</li>
		<?php
	}
}


// ============================================================
// SIDEBAR — TREE INNER HTML (shared by page render + AJAX refresh)
// ============================================================

/**
 * Return the inner HTML for <ul class="roci-folder-tree"> as a string.
 *
 * Returns ONLY the real folder <li> items via roci_render_sidebar_tree_level().
 * Virtual entries (All Files, Unassigned Files) and the toolbar are rendered
 * as fixed chrome directly in roci_render_folders_sidebar_html() so they sit
 * above the scroll boundary and do not scroll with the folder list.
 *
 * Called by both roci_render_folders_sidebar_html() for the initial page
 * render and by the AJAX create-folder handler so JS can replace the tree
 * contents without rebuilding nodes client-side.
 *
 * @param string $taxonomy        Folder taxonomy slug.
 * @param string $folder_url_key  Query var used in filter links.
 * @param string $base_url        Base admin URL (without folder params).
 * @param int    $active_term_id  Currently active term (0 = none / All Files).
 * @param bool   $is_unassigned   Whether the "Unassigned Files" entry is active (unused; kept for signature compat).
 * @return string
 */
function roci_get_folder_tree_html( $taxonomy, $folder_url_key, $base_url, $active_term_id = 0, $is_unassigned = false ) {

	roci_maybe_initialize_folder_order();

	$terms = get_terms( array_merge( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
	), roci_get_folder_order_query_args() ) );

	if ( is_wp_error( $terms ) ) {
		$terms = array();
	}

	$children = array();
	foreach ( $terms as $term ) {
		$children[ $term->parent ][] = $term;
	}

	ob_start();
	roci_render_sidebar_tree_level( $children, $active_term_id, 0, $folder_url_key, $base_url, $taxonomy );
	return ob_get_clean();
}


// ============================================================
// SIDEBAR — MAIN RENDERER
// ============================================================

/**
 * Render the full sidebar including the virtual "All Files" and
 * "Unassigned Files" entries and the nested folder tree.
 *
 * @param string $taxonomy        Folder taxonomy slug.
 * @param string $folder_url_key  Query var name used in filter links.
 * @param string $base_url        Base admin URL (without folder params).
 */
function roci_render_folders_sidebar_html( $taxonomy, $folder_url_key, $base_url ) {

	// Resolve the active term ID from the current request.
	// roci_translate_folder_query_var() runs at admin_init priority 1 and
	// may have already converted a numeric ID to a slug, so handle both.
	$active_term_id = 0;
	$is_unassigned  = ! empty( $_GET['roci_no_folder'] );

	if ( ! $is_unassigned && ! empty( $_GET[ $folder_url_key ] ) ) {
		$val = sanitize_text_field( wp_unslash( $_GET[ $folder_url_key ] ) );
		if ( is_numeric( $val ) ) {
			$active_term_id = absint( $val );
		} else {
			$t = get_term_by( 'slug', $val, $taxonomy );
			if ( $t ) {
				$active_term_id = $t->term_id;
			}
		}
	}

	$is_upload      = ( 'roci_media_folder' === $taxonomy );
	$is_all_active  = ( ! $is_unassigned && 0 === $active_term_id && ! roci_folder_list_is_narrowed( $is_upload ) );
	$unassigned_url = add_query_arg( 'roci_no_folder', '1', $base_url );

	// Derive human-readable labels from the post type's label, or fall back
	// to "Files" for the Media Library (roci_media_folder is not in the CPT registry).
	$cpt_post_type = roci_get_post_type_for_folder_taxonomy( $taxonomy );
	if ( $cpt_post_type ) {
		$pt_obj    = get_post_type_object( $cpt_post_type );
		$pt_plural = $pt_obj ? $pt_obj->labels->name : ucfirst( $cpt_post_type ) . 's';
		/* translators: %s: post-type plural label, e.g. "Pages", "Posts" */
		$label_all        = sprintf( __( 'All %s',        'rocinante' ), $pt_plural );
		$label_unassigned = sprintf( __( 'Unassigned %s', 'rocinante' ), $pt_plural );
	} else {
		$label_all        = __( 'All Files',        'rocinante' );
		$label_unassigned = __( 'Unassigned Files', 'rocinante' );
	}

	?>
	<aside id="roci-folders-sidebar"
	       class="roci-folders-sidebar"
	       data-taxonomy="<?php echo esc_attr( $taxonomy ); ?>"
	       data-folder-key="<?php echo esc_attr( $folder_url_key ); ?>"
	       aria-label="<?php esc_attr_e( 'Fauxlders', 'rocinante' ); ?>">

		<div class="roci-sidebar-header">
			<span class="roci-sidebar-header-title" aria-hidden="true">
				<?php esc_html_e( 'Fauxlders', 'rocinante' ); ?>
			</span>
			<button type="button"
			        class="button button-small roci-sidebar-new-folder-btn"
			        id="roci-new-folder-btn"
			        aria-label="<?php esc_attr_e( 'Create new fauxlder', 'rocinante' ); ?>">
				<?php esc_html_e( '+ New Fauxlder', 'rocinante' ); ?>
			</button>
			<button type="button"
			        id="roci-sidebar-toggle"
			        class="roci-sidebar-toggle"
			        aria-label="<?php esc_attr_e( 'Collapse fauxlder sidebar', 'rocinante' ); ?>"
			        aria-expanded="true">
				<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
			</button>
		</div>

		<div class="roci-folders-search-container">
			<div class="roci-folder-search">
				<span class="roci-folder-search__icon dashicons dashicons-search" aria-hidden="true"></span>
				<input type="text"
				       class="roci-folder-search__input"
				       placeholder="<?php esc_attr_e( 'Search Fauxlders', 'rocinante' ); ?>"
				       aria-label="<?php esc_attr_e( 'Search Fauxlders', 'rocinante' ); ?>">
			</div>
		</div>

		<div class="roci-folders-content-container">

			<ul class="roci-folder-virtuals">
				<li class="roci-folder-item roci-item-virtual<?php echo $is_all_active ? ' is-active' : ''; ?>"
				    data-term="__all__"
				    role="treeitem">
					<div class="roci-item-row">
						<span class="roci-chevron-gap" aria-hidden="true"></span>
						<a href="<?php echo esc_url( $base_url ); ?>">
							<?php echo esc_html( $label_all ); ?>
							<span class="roci-folder-count">(<?php echo roci_get_all_count( $taxonomy ); ?>)</span>
						</a>
					</div>
				</li>
				<li class="roci-folder-item roci-item-virtual<?php echo $is_unassigned ? ' is-active' : ''; ?>"
				    data-term="__unassigned__"
				    role="treeitem">
					<div class="roci-item-row">
						<span class="roci-chevron-gap" aria-hidden="true"></span>
						<a href="<?php echo esc_url( $unassigned_url ); ?>">
							<?php echo esc_html( $label_unassigned ); ?>
							<span class="roci-folder-count">(<?php echo roci_get_unassigned_count( $taxonomy ); ?>)</span>
						</a>
					</div>
				</li>
			</ul>

			<div class="roci-sidebar-icon-row" role="presentation">
				<div class="roci-sidebar-actions" role="toolbar" aria-label="<?php esc_attr_e( 'Fauxlder actions', 'rocinante' ); ?>">
					<button type="button"
					        class="roci-action-toggle roci-action-organize"
					        aria-pressed="false"
					        data-action="organize"
					        title="<?php esc_attr_e( 'Toggle organize mode (drag to reorder)', 'rocinante' ); ?>">
						<span class="dashicons dashicons-move" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Toggle organize mode', 'rocinante' ); ?></span>
					</button>
				</div>
			</div>

			<ul class="roci-folder-tree" role="tree">
				<?php echo roci_get_folder_tree_html( $taxonomy, $folder_url_key, $base_url, $active_term_id, $is_unassigned ); ?>
			</ul>

		</div>

		<div class="roci-sidebar-resize-handle" aria-hidden="true"></div>

	</aside>
	<?php
}


// ============================================================
// SIDEBAR — SCREEN GATE + RENDER HOOK
// ============================================================

/**
 * Render the sidebar on eligible admin screens.
 *
 * Hooked to admin_footer so it lands after the modal HTML from create.php
 * and after WP's page markup. CSS positions the sidebar as a fixed overlay
 * between the admin nav and the content area.
 *
 * The media picker modal is loaded via JavaScript (no full page request)
 * so this hook never fires inside it — no additional exclusion is needed.
 */
function roci_maybe_render_sidebar() {

	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	if ( 'upload' === $screen->base ) {
		// Keep the list's own args, mode included, so folder links don't flip the
		// user back to grid view or drop a search / sort (1.15.0).
		$base = roci_folder_list_base_url( admin_url( 'upload.php' ), true );
		roci_render_folders_sidebar_html( 'roci_media_folder', 'roci_media_folder', $base );
	} else {
		foreach ( roci_get_folder_registry() as $post_type => $taxonomy ) {
			if ( 'edit-' . $post_type !== $screen->id ) {
				continue;
			}
			$base_url = ( 'post' === $post_type )
				? admin_url( 'edit.php' )
				: admin_url( 'edit.php?post_type=' . $post_type );
			// 1.15.0: keep the current status tab, sort, search and filters.
			$base_url = roci_folder_list_base_url( $base_url, false );
			roci_render_folders_sidebar_html( $taxonomy, $taxonomy, $base_url );
			break;
		}
	}
}
add_action( 'admin_footer', 'roci_maybe_render_sidebar' );


// ============================================================
// SIDEBAR — ENQUEUE ASSETS
// ============================================================

/**
 * Enqueue folders-sidebar.js on the Media Library and Pages list screens.
 *
 * @param string $hook_suffix  Current admin page hook suffix (unused — screen
 *                             is detected via get_current_screen() for clarity).
 */
function roci_enqueue_sidebar_assets( $hook_suffix ) {

	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	if ( 'upload' === $screen->base ) {
		$screen_key       = 'media';
		$filter_select_id = null; // Media uses its own dedicated dropdown, not a CPT filter.
	} else {
		$screen_key       = null;
		$filter_select_id = null;
		foreach ( roci_get_folder_registry() as $post_type => $taxonomy ) {
			if ( 'edit-' . $post_type === $screen->id ) {
				$screen_key       = ( 'page' === $post_type ) ? 'pages' : $post_type;
				$filter_select_id = 'roci-' . str_replace( '_', '-', $post_type ) . '-folder-filter';
				break;
			}
		}
		if ( null === $screen_key ) {
			return;
		}
	}

	// Sidebar CSS is already loaded on upload.php by roci_enqueue_media_folder_js();
	// enqueue it here too so list-screen post-type views get it as well.
	// WordPress deduplicates by handle, so no double-load occurs on upload.php.
	wp_enqueue_style(
		'roci-admin-folders',
		get_template_directory_uri() . '/dist/css/admin-folders.css',
		array( 'wp-admin' ),
		roci_asset_version( 'dist/css/admin-folders.css' )
	);

	wp_enqueue_script(
		'roci-folders-sidebar',
		get_template_directory_uri() . '/dist/js/folders/folders-sidebar.js',
		array(),
		roci_asset_version( 'dist/js/folders/folders-sidebar.js' ),
		true
	);

	$localize = array( 'screenKey' => $screen_key );
	if ( $filter_select_id ) {
		$localize['filterSelectId'] = $filter_select_id;
	}

	wp_localize_script( 'roci-folders-sidebar', 'rociSidebar', $localize );
}
add_action( 'admin_enqueue_scripts', 'roci_enqueue_sidebar_assets' );
