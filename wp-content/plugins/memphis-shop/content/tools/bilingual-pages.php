<?php
/**
 * TranslatePress shows one page per language at /en/..., so each legal page holds both languages,
 * each wrapped in [trp_language], instead of having a separate English page.
 * Uses the text files already unpacked in content/privacy and content/terms.
 *   npx wp-env run cli wp eval-file wp-content/plugins/memphis-shop/content/tools/bilingual-pages.php
 * Safe to run again (for example after you fill in the placeholders in the .html files).
 */

$settings = get_option( 'trp_settings' );
if ( empty( $settings['default-language'] ) || empty( $settings['translation-languages'] ) ) {
	WP_CLI::error( 'TranslatePress settings not found. Is TranslatePress active and set up?' );
}
$greek   = $settings['default-language'];
$english = null;
foreach ( $settings['translation-languages'] as $code ) {
	if ( 0 === strpos( $code, 'en' ) ) {
		$english = $code;
	}
}
if ( ! $english ) {
	WP_CLI::error( 'No English language found in TranslatePress (languages: ' . implode( ', ', $settings['translation-languages'] ) . ').' );
}
WP_CLI::log( "TranslatePress languages: default $greek, English $english" );

$content = dirname( __DIR__ ); // wp-content/plugins/memphis-shop/content
$pages   = array(
	// Greek page slug => [title, Greek file, English file, separate English page to retire, option to point at it]
	'politiki-aporritou' => array( 'Πολιτική απορρήτου', 'privacy/privacy-el.html', 'privacy/privacy-en.html', 'privacy-policy', 'wp_page_for_privacy_policy' ),
	'oroi-chrisis'       => array( 'Όροι χρήσης', 'terms/terms-el.html', 'terms/terms-en.html', 'terms-of-use', 'woocommerce_terms_page_id' ),
);

foreach ( $pages as $slug => list( $title, $el_file, $en_file, $old_en_slug, $option ) ) {
	if ( ! file_exists( "$content/$el_file" ) || ! file_exists( "$content/$en_file" ) ) {
		WP_CLI::warning( "Skipping $slug: $el_file or $en_file is missing." );
		continue;
	}
	$el = trim( file_get_contents( "$content/$el_file" ) );
	$en = trim( str_replace( '/privacy-policy/', '/politiki-aporritou/', file_get_contents( "$content/$en_file" ) ) );
	$body = "[trp_language language=\"$greek\"]\n$el\n[/trp_language]\n\n[trp_language language=\"$english\"]\n$en\n[/trp_language]";

	$page = get_page_by_path( $slug );
	$id   = $page
		? wp_update_post( array( 'ID' => $page->ID, 'post_title' => $title, 'post_content' => $body ), true )
		: wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $body ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "$slug: " . $id->get_error_message() );
		continue;
	}
	update_option( $option, (int) $id );
	WP_CLI::log( "UPDATED  /$slug/ (ID $id): Greek and English in one page" );

	$old = get_page_by_path( $old_en_slug );
	if ( $old && (int) $old->ID !== (int) $id ) {
		wp_trash_post( $old->ID );
		WP_CLI::log( "TRASHED  /$old_en_slug/ (ID {$old->ID}): the separate English page is no longer needed" );
	}
}

WP_CLI::success( "Done. Check /politiki-aporritou/ and /oroi-chrisis/, then the same pages with the EN switch." );
