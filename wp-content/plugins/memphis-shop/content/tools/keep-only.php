<?php
/**
 * Moves every product whose name does NOT contain the given word to the Trash.
 *   List only:  npx wp-env run cli wp eval-file wp-content/plugins/memphis-shop/content/tools/keep-only.php Caprice
 *   Do it:      npx wp-env run cli wp eval-file wp-content/plugins/memphis-shop/content/tools/keep-only.php Caprice delete
 * Trashed products can be restored from Products › Trash.
 */

$keep   = isset( $args[0] ) ? trim( $args[0] ) : '';
$delete = isset( $args[1] ) && 'delete' === $args[1];
if ( '' === $keep ) {
	WP_CLI::error( 'Give the word to keep, e.g. Caprice' );
}

$ids = get_posts( array(
	'post_type'      => 'product',
	'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
	'posts_per_page' => -1,
	'fields'         => 'ids',
) );

$kept = 0;
$gone = array();
foreach ( $ids as $id ) {
	$title = get_the_title( $id );
	if ( false !== mb_stripos( $title, $keep ) ) {
		$kept++;
		WP_CLI::log( "KEEP   #$id  $title" );
		continue;
	}
	$gone[] = $id;
	WP_CLI::log( ( $delete ? 'TRASH  ' : 'WOULD TRASH  ' ) . "#$id  $title" );
	if ( $delete ) {
		$product = wc_get_product( $id );
		foreach ( $product ? $product->get_children() : array() as $child ) {
			wp_trash_post( $child );
		}
		wp_trash_post( $id );
	}
}

if ( 0 === $kept ) {
	WP_CLI::warning( "No product name contains \"$keep\". Nothing would be kept, so check the word." );
}
WP_CLI::success( sprintf(
	$delete ? '%d kept, %d moved to the Trash.' : '%d would be kept, %d would be trashed. Add "delete" to the command to do it.',
	$kept,
	count( $gone )
) );
