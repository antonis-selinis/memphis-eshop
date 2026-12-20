<?php
$id  = (int) $args[0];
$url = wp_get_attachment_url( $id );
if ( ! $url ) { echo "PDF upload failed\n"; return; }
$page = get_page_by_path( 'size-guide' );
if ( ! $page ) {
foreach ( get_pages( array( 'post_status' => 'publish,draft' ) ) as $p ) {
if ( preg_match( '/size guide|μεγεθ/iu', $p->post_title ) ) { $page = $p; break; }
}
}
$btn = '<!-- wp:paragraph --><p class="memphis-size-pdf">'
. '[trp_language language="el"]<a class="wp-element-button" href="' . esc_url( $url ) . '" download>Κατεβάστε τον οδηγό μεγεθών (PDF)</a>[/trp_language]'
. '[trp_language language="en_US"]<a class="wp-element-button" href="' . esc_url( $url ) . '" download>Download the size guide (PDF)</a>[/trp_language]'
. '</p><!-- /wp:paragraph -->';
if ( $page ) {
$content = preg_replace( '#\s*<!-- wp:paragraph --><p class="memphis-size-pdf">.*?<!-- /wp:paragraph -->#s', '', $page->post_content );
wp_update_post( array( 'ID' => $page->ID, 'post_content' => trim( $content ) . "\n\n" . $btn ) );
echo "Added to page: " . get_permalink( $page->ID ) . "\n";
} else {
$pid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Οδηγός μεγεθών', 'post_name' => 'size-guide', 'post_content' => $btn ) );
echo "Created new page: " . get_permalink( $pid ) . "\n";
}
