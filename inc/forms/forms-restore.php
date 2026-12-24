<?php
/**
 * Forms — a submission restored from the trash comes back as it was
 *
 * A submission has TWO statuses. WordPress's own (post_status) is "publish" for every one,
 * and only that one changes in the trash. New, Read, Held or Spam is _roci_form_status, which
 * the trash never touches; nor does it touch the notes or the Handled mark.
 *
 * Since WordPress 5.6 a restored post becomes a draft. A draft submission is in the list but
 * not in the counts, and cannot be sent again or marked as handled. So one that is restored is
 * published again. "publish", not the status WordPress noted when it was trashed: that is
 * "draft" for one that had this fault before and was trashed a second time.
 *
 * REPAIR  nothing makes a draft submission on purpose, so every draft is one that was restored
 *   before 8.42.1. The daily roci_forms_cleanup repairs ROCI_SUBMISSIONS_BATCH a run,
 *   wp roci forms repair-restored all of them. Straight to the row, as the search text is
 *   (forms-search.php): the text stays as it is and no cache of a page is purged.
 *
 * File:    inc/forms/forms-restore.php
 * Version: 1.0.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

/** One submission or many: core restores each through this filter. */
function roci_submission_untrash_status( $status, $post_id ) {
    return 'roci_submission' === get_post_type( $post_id ) ? 'publish' : $status;
}
add_filter( 'wp_untrash_post_status', 'roci_submission_untrash_status', 10, 2 );

/**
 * roci_submission_restored()
 *
 * On untrashed_post, and after a repair: a submission without a status of ours is Read, and
 * the numbers are counted again.
 *
 * @param int $post_id
 */
function roci_submission_restored( $post_id ) {
    if ( 'roci_submission' !== get_post_type( $post_id ) ) {
        return;
    }
    if ( ! array_key_exists( (string) get_post_meta( $post_id, '_roci_form_status', true ), roci_submission_statuses() ) ) {
        update_post_meta( $post_id, '_roci_form_status', 'read' );
    }
    roci_submission_counts_clear();
}
add_action( 'untrashed_post', 'roci_submission_restored' );

/**
 * roci_submissions_to_repair()
 *
 * How many submissions an earlier restore left as a draft.
 *
 * @return int
 */
function roci_submissions_to_repair() {
    global $wpdb;

    return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'roci_submission' AND post_status = 'draft'" );
}

/**
 * roci_submissions_repair_batch()
 *
 * Repair the next ones.
 *
 * @param  int $after Only IDs above this one, so one that fails does not stop the others.
 * @return array{done: int, failed: int, last: int} last 0: there were none.
 */
function roci_submissions_repair_batch( $after = 0 ) {
    global $wpdb;

    $ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'roci_submission' AND post_status = 'draft' AND ID > %d ORDER BY ID LIMIT %d",
        $after,
        ROCI_SUBMISSIONS_BATCH
    ) ) );
    $out = array( 'done' => 0, 'failed' => 0, 'last' => $ids ? end( $ids ) : 0 );

    foreach ( $ids as $id ) {
        if ( false === $wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $id ), array( '%s' ), array( '%d' ) ) ) {
            $out['failed']++;
            continue;
        }
        wp_cache_delete( $id, 'posts' );
        roci_submission_restored( $id );
        $out['done']++;
    }
    if ( $out['done'] ) {
        wp_cache_set_posts_last_changed();
    }

    return $out;
}

/** Once a day, before the old submissions are deleted. */
function roci_submissions_repair_daily() {
    if ( roci_forms_enabled() ) {
        roci_submissions_repair_batch();
    }
}
add_action( 'roci_forms_cleanup', 'roci_submissions_repair_daily', 5 );
