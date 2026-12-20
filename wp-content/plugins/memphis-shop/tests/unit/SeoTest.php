<?php
// SEO helpers (theme inc/seo.php); stubs let it load without WordPress.
foreach ( array( 'add_action', 'add_filter', 'add_options_page' ) as $f ) {
	if ( ! function_exists( $f ) ) { eval( "function $f( ...\$a ) {}" ); }
}
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['memphis_test_options'][ $k ] ?? $d; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { $u = trim( (string) $u ); return preg_match( '#^https?://#', $u ) ? $u : ''; } }
if ( ! function_exists( 'strip_shortcodes' ) ) { function strip_shortcodes( $s ) { return preg_replace( '/\[[^\]]*\]/', '', $s ); } }
require_once dirname( __DIR__, 4 ) . '/themes/memphis/inc/seo.php';

$week = array(
	1 => array( '09:00–14:00', '17:00–21:00' ), 2 => array( '09:00–14:00' ), 3 => array( '09:00–14:00', '17:00–21:00' ),
	4 => array( '09:00–14:00' ), 5 => array( '09:00–14:00', '17:00–21:00' ), 6 => array( '09:00–14:30' ), 7 => array(),
);

return array(
	'opening hours become schema.org specs, grouped by identical times' => function () use ( $week ) {
		$spec = memphis_seo_hours_spec( $week );
		$find = function ( $days, $opens, $closes ) use ( $spec ) {
			foreach ( $spec as $s ) {
				if ( $s['dayOfWeek'] === $days && $s['opens'] === $opens && $s['closes'] === $closes ) { return true; }
			}
			return false;
		};
		memphis_assert_true( $find( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), '09:00', '14:00' ), 'weekday mornings' );
		memphis_assert_true( $find( array( 'Monday', 'Wednesday', 'Friday' ), '17:00', '21:00' ), 'Mon/Wed/Fri evenings' );
		memphis_assert_true( $find( array( 'Saturday' ), '09:00', '14:30' ), 'Saturday' );
		memphis_assert_same( 3, count( $spec ) );
	},
	'closed every day gives no specs' => function () {
		memphis_assert_same( array(), memphis_seo_hours_spec( array_fill( 1, 7, array() ) ) );
	},
	'description: tags, shortcodes and extra spaces removed' => function () {
		memphis_assert_same( 'Ανδρική παντόφλα Memphis, κλειστή μπροστά.', memphis_seo_description( "<p>Ανδρική  παντόφλα [gallery] <b>Memphis</b>,\n κλειστή μπροστά.</p>" ) );
	},
	'description: long text cut at a word, with an ellipsis, max 155 characters' => function () {
		$text = str_repeat( 'Ζεστή άνετη παντόφλα ', 20 );
		$d    = memphis_seo_description( $text );
		memphis_assert_true( mb_strlen( $d ) <= 155, 'length ' . mb_strlen( $d ) );
		memphis_assert_true( str_ends_with( $d, '…' ), 'ends with an ellipsis' );
		memphis_assert_true( str_starts_with( trim( $text ) . ' ', mb_substr( $d, 0, -1 ) . ' ' ), 'cut at a whole word, no trailing space' );
	},
	'local business: shoe store with only the details that are filled in' => function () use ( $week ) {
		$b = memphis_seo_local_business( array( 'name' => 'Memphis', 'street' => 'Κύπρου 10', 'postcode' => '41222', 'phone' => '+30 2410 000000', 'email' => '' ), $week, 'https://memphis-slippers.gr/' );
		memphis_assert_same( 'ShoeStore', $b['@type'] );
		memphis_assert_same( 'Memphis', $b['name'] );
		memphis_assert_same( 'Λάρισα', $b['address']['addressLocality'] );
		memphis_assert_same( 'GR', $b['address']['addressCountry'] );
		memphis_assert_same( 'Κύπρου 10', $b['address']['streetAddress'] );
		memphis_assert_same( '+30 2410 000000', $b['telephone'] );
		memphis_assert_true( ! isset( $b['email'] ), 'empty email left out' );
		memphis_assert_same( 3, count( $b['openingHoursSpecification'] ) );
	},
	'local business: no street given leaves streetAddress out' => function () use ( $week ) {
		$b = memphis_seo_local_business( array( 'name' => 'Memphis' ), $week, 'https://x.gr/' );
		memphis_assert_true( ! isset( $b['address']['streetAddress'] ), 'no street' );
	},
	'shop info form: fields are cleaned, bad web address dropped' => function () {
		$i = memphis_seo_info_from_form( array( 'name' => ' <b>Memphis</b> ', 'phone' => '2410 000000', 'facebook' => 'javascript:x', 'description_el' => 'Παπούτσια', 'description_en' => 'Shoes' ) );
		memphis_assert_same( 'Memphis', $i['name'] );
		memphis_assert_same( '', $i['facebook'] );
		memphis_assert_same( array( 'el' => 'Παπούτσια', 'en' => 'Shoes' ), $i['description'] );
	},
	'shop info: defaults until saved' => function () {
		$GLOBALS['memphis_test_options'] = array();
		$i = memphis_seo_info();
		memphis_assert_same( 'Memphis', $i['name'] );
		memphis_assert_true( '' !== $i['description']['el'] && '' !== $i['description']['en'], 'home page descriptions set' );
	},
);
