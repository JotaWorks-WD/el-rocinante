<?php
/**
 * Forms — WP-CLI: import from Gravity Forms
 *
 * Required by forms-loader.php only under WP-CLI.
 *
 *   wp roci forms import-gf <gf-form-id>|--all [--dry-run] [--force] --user=<login>
 *
 * --dry-run reports and writes nothing. A real run needs --user: a form belongs to
 * someone, and without it WP-CLI is nobody. It prints the same report. A form that is
 * already here is left alone; --force makes another draft and never overwrites one.
 * Everything else is forms-import-gf.php.
 *
 * File:    inc/forms/forms-import-gf-cli.php
 * Version: 1.0.0
 * Updated: 2026-12-23
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * `wp roci forms import-gf`
 *
 * @param array $args
 * @param array $assoc_args
 */
function roci_gf_cli_import( $args, $assoc_args ) {
    $id  = isset( $args[0] ) ? absint( $args[0] ) : 0;
    $all = ! empty( $assoc_args['all'] );
    $dry = ! empty( $assoc_args['dry-run'] );

    if ( ! roci_forms_enabled() ) {
        WP_CLI::error( 'Forms are off: the child theme does not declare roci-forms.' );
    }
    if ( $all === (bool) $id ) {
        WP_CLI::error( 'Give one Gravity Forms form ID, or --all.' );
    }
    if ( ! $dry && ! get_current_user_id() ) {
        WP_CLI::error( 'A form needs an author. Run with --user=<login>, or with --dry-run to see the report only.' );
    }
    if ( ! $dry && ! roci_forms_can_edit() ) {
        WP_CLI::error( 'This user may not edit forms. Run with --user=<login> of an administrator.' );
    }

    $forms = roci_gf_forms( $id );
    if ( ! $forms ) {
        WP_CLI::error( $id ? sprintf( 'There is no Gravity Forms form %d.', $id ) : 'There are no Gravity Forms forms.' );
    }

    $reserved = array();
    $count    = array( 'made' => 0, 'already' => 0, 'dry' => 0, 'other' => 0 );
    foreach ( $forms as $gf ) {
        $report = roci_gf_import( $gf, array( 'dry' => $dry, 'force' => ! empty( $assoc_args['force'] ), 'reserved' => $reserved ) );
        $count[ isset( $count[ $report['result'] ] ) ? $report['result'] : 'other' ]++;
        if ( 'dry' === $report['result'] ) {
            $reserved[] = $report['id'];
        }

        WP_CLI::log( sprintf( 'Form %d "%s": %s', $report['gf_id'], $report['title'], roci_gf_result_text( $report ) ) );
        roci_gf_cli_rows( $report );
        WP_CLI::log( '' );
    }
    WP_CLI::log( roci_gf_closing_line() );

    if ( $count['other'] ) {
        WP_CLI::error( sprintf( '%d not imported. Imported: %d. Already here: %d.', $count['other'], $count['made'] + $count['dry'], $count['already'] ) );
    }
    WP_CLI::success( $dry
        ? sprintf( 'Dry run, nothing was written. To import: %d. Already here: %d.', $count['dry'], $count['already'] )
        : sprintf( 'Imported as drafts: %d. Already here: %d. Check them under Forms before publishing: publishing fixes their ids.', $count['made'], $count['already'] ) );
}

/** (internal) One form's report. */
function roci_gf_cli_rows( $report ) {
    $states = roci_gf_states();

    foreach ( $report['rows'] as $row ) {
        WP_CLI::log( '  [' . $states[ $row['state'] ] . '] ' . $row['from'] . ( '' !== $row['to'] ? ' → ' . $row['to'] : '' ) );
        foreach ( $row['notes'] as $note ) {
            WP_CLI::log( '      - ' . $note );
        }
    }
    if ( 'already' !== $report['result'] ) {
        WP_CLI::log( '  Popup Maker: ' . ( $report['popups'] ? implode( ', ', $report['popups'] ) : 'in no popup' ) );
    }
}

WP_CLI::add_command( 'roci forms import-gf', 'roci_gf_cli_import', array(
    'shortdesc' => 'Import forms from Gravity Forms as drafts. Reads its form settings only, never entries, and changes nothing there.',
    'synopsis'  => array(
        array( 'type' => 'positional', 'name' => 'gf-form-id', 'optional' => true, 'description' => 'The ID of one Gravity Forms form.' ),
        array( 'type' => 'flag', 'name' => 'all', 'optional' => true, 'description' => 'Every form that is not in the trash.' ),
        array( 'type' => 'flag', 'name' => 'dry-run', 'optional' => true, 'description' => 'Print the report and write nothing. Works without --user.' ),
        array( 'type' => 'flag', 'name' => 'force', 'optional' => true, 'description' => 'Make a new draft although the form was imported before. Nothing is overwritten.' ),
    ),
    'longdesc'  => "## EXAMPLES\n\n    wp roci forms import-gf --all --dry-run\n    wp roci forms import-gf 3 --user=<login>",
) );
