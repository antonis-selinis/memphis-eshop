<?php
// Size guide pop-up on product pages (theme inc/size-guide.php); stubs let it load without WordPress.
foreach ( array( 'add_action', 'add_filter', 'add_shortcode' ) as $f ) {
	if ( ! function_exists( $f ) ) { eval( "function $f( ...\$a ) {}" ); }
}
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['memphis_test_options'][ $k ] ?? $d; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
foreach ( array( 'esc_html', 'esc_url', 'esc_attr' ) as $f ) {
	if ( ! function_exists( $f ) ) { eval( "function $f( \$s ) { return htmlspecialchars( (string) \$s ); }" ); }
}
if ( ! function_exists( 'get_posts' ) ) { function get_posts( $a ) { return array(); } }
if ( ! function_exists( 'absint' ) ) { function absint( $n ) { return abs( (int) $n ); } }
require_once dirname( __DIR__, 4 ) . '/themes/memphis/inc/size-guide.php';

return array(
	'size guide defaults: four tables in both languages, women\'s shoes start at 35' => function () {
		$GLOBALS['memphis_test_options'] = array();
		$s = memphis_sg_settings();
		memphis_assert_same( array( 'women-shoes', 'men-shoes', 'women-slippers', 'men-slippers' ), array_keys( $s['tables'] ) );
		memphis_assert_same( array( 'el' => 'Ανδρικές παντόφλες', 'en' => "Men's slippers" ), $s['tables']['men-slippers']['label'] );
		memphis_assert_same( array( '35', '22.5' ), memphis_sg_rows( $s['tables']['women-shoes']['rows'] )[0] );
		memphis_assert_same( 0, $s['pdf'] );
	},
	'size guide rows: "EU | cm" lines, comma decimals become dots, bad lines skipped' => function () {
		memphis_assert_same(
			array( array( '40', '25.5' ), array( '41', '26' ) ),
			memphis_sg_rows( "40 | 25,5\nnonsense\n\n41|26\n" )
		);
	},
	'size guide form: rows are tidied when saved' => function () {
		$s = memphis_sg_from_form( array( 'tables' => array( 'men-shoes' => array( 'rows' => "42 | 27,0\nxx\n43|27.5" ) ) ) );
		memphis_assert_same( "42 | 27.0\n43 | 27.5", $s['tables']['men-shoes']['rows'] );
	},
	'size guide form: empty title or table keeps today\'s' => function () {
		$d = memphis_sg_defaults();
		$s = memphis_sg_from_form( array( 'tables' => array( 'women-slippers' => array( 'label_el' => '', 'rows' => '' ) ) ) );
		memphis_assert_same( $d['tables']['women-slippers'], $s['tables']['women-slippers'] );
	},
	'size guide form: PDF number, intro text and unknown tables' => function () {
		$s = memphis_sg_from_form( array( 'pdf' => '307', 'intro_el' => '<b>Γεια</b>', 'tables' => array( 'hats' => array( 'rows' => '1 | 2' ) ) ) );
		memphis_assert_same( 307, $s['pdf'] );
		memphis_assert_same( 'Γεια', $s['intro']['el'] );
		memphis_assert_same( false, isset( $s['tables']['hats'] ) );
	},
	'size guide opens the table of the product\'s own category' => function () {
		memphis_assert_same( 'men-slippers', memphis_sg_open_slug( array( 'slippers', 'men-slippers' ) ) );
		memphis_assert_same( '', memphis_sg_open_slug( array( 'sale' ) ) );
	},
	'size guide text: empty English falls back to Greek' => function () {
		memphis_assert_same( 'Γεια', memphis_sg_text( array( 'el' => 'Γεια', 'en' => '' ), true ) );
		memphis_assert_same( 'Hi', memphis_sg_text( array( 'el' => 'Γεια', 'en' => 'Hi' ), true ) );
	},
	'size guide tables-only part has the tables but no intro or steps' => function () {
		$GLOBALS['memphis_test_options'] = array();
		$h = memphis_sg_content( '', 'tables' );
		memphis_assert_true( false !== strpos( $h, '<table>' ), 'tables missing' );
		memphis_assert_true( false === strpos( $h, 'msg-intro' ) && false === strpos( $h, 'msg-steps' ), 'intro or steps shown' );
		memphis_assert_true( false !== strpos( memphis_sg_content(), 'msg-steps' ), 'full guide lost its steps' );
	},
);
