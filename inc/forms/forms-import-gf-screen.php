<?php
/**
 * Forms — the screen: Forms → Import from Gravity Forms
 *
 * wp-admin only, for those who may edit forms, and in the menu only when there is a
 * Gravity Forms form to read. It shows the dry run of every form, the same report as
 * `wp roci forms import-gf --all --dry-run`, and imports the ticked ones as drafts of
 * the person who presses the button. The work is forms-import-gf.php's.
 *
 * The import runs on the page's load hook and the page then shows its report. There is
 * no redirect: sending it twice makes nothing new, because a form that is already here
 * is left alone.
 *
 * File:    inc/forms/forms-import-gf-screen.php
 * Version: 1.0.0
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** On admin_menu, after the Submissions entry: the last one under Forms. */
function roci_gf_admin_menu() {
    if ( ! roci_forms_can_edit() || ! roci_gf_available() ) {
        return;
    }

    $hook = add_submenu_page( 'roci-forms', __( 'Import from Gravity Forms', 'rocinante' ), __( 'Import from Gravity Forms', 'rocinante' ), roci_forms_editor_capability(), 'roci-forms-import', 'roci_gf_screen' );
    if ( $hook ) {
        add_action( 'load-' . $hook, 'roci_gf_screen_load' );
    }
}
add_action( 'admin_menu', 'roci_gf_admin_menu', 20 );

/**
 * roci_gf_screen_done()
 *
 * (internal) The reports of the import that just ran, for the screen.
 *
 * @param  array|null $set
 * @return array
 */
function roci_gf_screen_done( $set = null ) {
    static $done = array();

    if ( null !== $set ) {
        $done = $set;
    }

    return $done;
}

/** On the page's load hook: check the user, and import what was ticked. */
function roci_gf_screen_load() {
    roci_form_require_access();

    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
        return;
    }
    check_admin_referer( 'roci_gf_import', '_roci_gf_nonce' );

    $done = array();
    foreach ( isset( $_POST['roci_gf'] ) ? array_unique( array_filter( array_map( 'absint', (array) $_POST['roci_gf'] ) ) ) : array() as $id ) {
        foreach ( roci_gf_forms( $id ) as $gf ) {
            $done[ $id ] = roci_gf_import( $gf, array( 'dry' => false ) );
        }
    }
    roci_gf_screen_done( $done );
}

/** The page. */
function roci_gf_screen() {
    $done     = roci_gf_screen_done();
    $reserved = array();
    $reports  = array();
    $new      = 0;

    foreach ( roci_gf_forms() as $id => $gf ) {
        $reports[ $id ] = isset( $done[ $id ] ) ? $done[ $id ] : roci_gf_import( $gf, array( 'reserved' => $reserved ) );
        if ( 'dry' === $reports[ $id ]['result'] ) {
            $reserved[] = $reports[ $id ]['id'];
            $new++;
        }
    }

    roci_forms_admin_style();
    ?>
    <style>
        .roci-gf-rows { margin: 12px 0 0; }
        .roci-gf-rows td { vertical-align: top; }
        .roci-gf-rows ul { list-style: disc; margin: 4px 0 0 18px; }
        .roci-gf-check td:first-child, .roci-gf-skip td:first-child { font-weight: 600; }
    </style>
    <div class="wrap roci-fe">
        <h1><?php esc_html_e( 'Import from Gravity Forms', 'rocinante' ); ?></h1>
        <?php if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) : ?>
            <?php $made = count( wp_list_filter( $done, array( 'result' => 'made' ) ) ); ?>
            <div class="notice notice-<?php echo $made ? 'success' : 'warning'; ?> inline" role="status"><p>
                <?php
                echo esc_html( $made
                    /* translators: %d: number of forms. */
                    ? sprintf( _n( '%d form is imported as a draft. Its report is below.', '%d forms are imported as drafts. Their reports are below.', $made, 'rocinante' ), $made )
                    : __( 'Nothing was imported.', 'rocinante' ) );
                ?>
            </p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'Forms arrive as drafts, so visitors don\'t see them. Read each report first. After importing, check the ids and options in the draft: publishing fixes them. Gravity Forms itself is only read: its forms stay as they are, and entries are never read.', 'rocinante' ); ?></p>

        <?php if ( ! $reports ) : ?>
            <p><?php esc_html_e( 'There is no Gravity Forms form to import.', 'rocinante' ); ?></p>
        <?php else : ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=roci-forms-import' ) ); ?>">
                <?php wp_nonce_field( 'roci_gf_import', '_roci_gf_nonce' ); ?>
                <?php
                foreach ( $reports as $report ) {
                    roci_gf_screen_report( $report );
                }
                ?>
                <p class="roci-fe-note"><?php echo esc_html( roci_gf_closing_line() ); ?></p>
                <?php if ( $new ) : ?>
                    <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Import as drafts', 'rocinante' ); ?></button></p>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

/** (internal) One form's card. */
function roci_gf_screen_report( $report ) {
    $states = roci_gf_states();
    $look   = count( array_filter( $report['rows'], function ( $row ) {
        return 'ok' !== $row['state'];
    } ) );
    ?>
    <section class="roci-fe-card">
        <h2 style="margin-top:0">
            <?php
            /* translators: 1: the form's name, 2: its number in Gravity Forms. */
            echo esc_html( sprintf( __( '%1$s (form %2$d)', 'rocinante' ), $report['title'], $report['gf_id'] ) );
            ?>
        </h2>
        <?php if ( 'dry' === $report['result'] ) : ?>
            <p><label><input type="checkbox" name="roci_gf[]" value="<?php echo esc_attr( $report['gf_id'] ); ?>" checked> <?php esc_html_e( 'Import this form', 'rocinante' ); ?><span class="screen-reader-text">: <?php echo esc_html( $report['title'] ); ?></span></label></p>
        <?php endif; ?>
        <p>
            <?php echo esc_html( ucfirst( roci_gf_result_text( $report ) ) ); ?>
            <?php if ( $report['post_id'] ) : ?>
                <a href="<?php echo esc_url( roci_form_edit_url( $report['post_id'] ) ); ?>"><?php esc_html_e( 'Open it', 'rocinante' ); ?><span class="screen-reader-text">: <?php echo esc_html( $report['title'] ); ?></span></a>
            <?php endif; ?>
        </p>
        <?php if ( 'already' !== $report['result'] ) : ?>
            <p>
                <?php
                echo esc_html( $report['popups']
                    /* translators: %s: names of popups. */
                    ? sprintf( __( 'In Popup Maker popups: %s. They are not changed.', 'rocinante' ), implode( ', ', $report['popups'] ) )
                    : __( 'In no Popup Maker popup.', 'rocinante' ) );
                ?>
            </p>
        <?php endif; ?>
        <?php if ( $report['rows'] ) : ?>
            <details<?php echo 'made' === $report['result'] ? ' open' : ''; ?>>
                <summary>
                    <?php
                    /* translators: 1: number of lines, 2: how many need a look. */
                    echo esc_html( sprintf( __( 'Report: %1$d lines, %2$d to look at', 'rocinante' ), count( $report['rows'] ), $look ) );
                    ?>
                    <span class="screen-reader-text">: <?php echo esc_html( $report['title'] ); ?></span>
                </summary>
                <table class="widefat striped roci-gf-rows">
                    <thead><tr>
                        <th scope="col"><?php esc_html_e( 'Result', 'rocinante' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'In Gravity Forms', 'rocinante' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Here', 'rocinante' ); ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ( $report['rows'] as $row ) : ?>
                            <tr class="roci-gf-<?php echo esc_attr( $row['state'] ); ?>">
                                <td><?php echo esc_html( $states[ $row['state'] ] ); ?></td>
                                <td><?php echo esc_html( $row['from'] ); ?></td>
                                <td>
                                    <?php echo esc_html( $row['to'] ); ?>
                                    <?php if ( $row['notes'] ) : ?>
                                        <ul><?php foreach ( $row['notes'] as $note ) : ?><li><?php echo esc_html( $note ); ?></li><?php endforeach; ?></ul>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    </section>
    <?php
}
