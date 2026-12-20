<?php
/**
 * Puts the terms of use on the site in Greek and English.
 * Run from the project folder:
 *   npx wp-env run cli wp eval-file wp-content/plugins/memphis-shop/content/terms/install.php
 * Safe to run again: it updates the same two pages.
 */

$el = file_get_contents( __DIR__ . '/terms-el.html' );
$en = file_get_contents( __DIR__ . '/terms-en.html' );

$memphis_page = static function ( string $slug, string $title, string $content ): int {
	$page = get_page_by_path( $slug );
	$data = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
	);
	if ( $page ) {
		$data['ID'] = $page->ID;
		return (int) wp_update_post( $data, true );
	}
	return (int) wp_insert_post( $data, true );
};

$el_id = $memphis_page( 'oroi-chrisis', 'Όροι χρήσης', $el );
$en_id = $memphis_page( 'terms-of-use', 'Terms of use', $en );
update_option( 'woocommerce_terms_page_id', $el_id ); // The page customers accept at checkout.
WP_CLI::log( "Greek page:   ID $el_id  /oroi-chrisis/" );
WP_CLI::log( "English page: ID $en_id  /terms-of-use/" );

if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_save_post_translations' ) ) {
	pll_set_post_language( $el_id, 'el' );
	pll_set_post_language( $en_id, 'en' );
	pll_save_post_translations( array( 'el' => $el_id, 'en' => $en_id ) );
	WP_CLI::success( 'Linked as Greek/English translations in Polylang.' );
} elseif ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
	$type = apply_filters( 'wpml_element_type', 'page' );
	$trid = apply_filters( 'wpml_element_trid', null, $el_id, $type );
	do_action( 'wpml_set_element_language_details', array( 'element_id' => $el_id, 'element_type' => $type, 'trid' => $trid, 'language_code' => 'el', 'source_language_code' => null ) );
	$trid = apply_filters( 'wpml_element_trid', null, $el_id, $type );
	do_action( 'wpml_set_element_language_details', array( 'element_id' => $en_id, 'element_type' => $type, 'trid' => $trid, 'language_code' => 'en', 'source_language_code' => 'el' ) );
	WP_CLI::success( 'Linked as Greek/English translations in WPML.' );
} else {
	WP_CLI::success( 'Both pages saved. No translation plugin is active, so the English page is a separate page at /terms-of-use/.' );
}
