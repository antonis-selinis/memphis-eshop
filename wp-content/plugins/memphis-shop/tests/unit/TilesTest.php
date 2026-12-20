<?php
// Home page category tiles settings (theme inc/home-tiles.php); stubs let it load without WordPress.
foreach ( array( 'add_action', 'add_filter', 'add_shortcode', 'remove_shortcode', 'register_block_type' ) as $f ) {
	if ( ! function_exists( $f ) ) { eval( "function $f( ...\$a ) {}" ); }
}
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['memphis_test_options'][ $k ] ?? $d; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'absint' ) ) { function absint( $n ) { return abs( (int) $n ); } }
require_once dirname( __DIR__, 4 ) . '/themes/memphis/inc/home-tiles.php';

return array(
	'defaults: today\'s title and the four category names in both languages' => function () {
		$GLOBALS['memphis_test_options'] = array();
		$t = memphis_tiles_settings();
		memphis_assert_same( array( 'el' => 'Βρείτε το ζευγάρι σας', 'en' => 'Find your pair' ), $t['heading'] );
		memphis_assert_same( array( 'men-shoes', 'women-shoes', 'men-slippers', 'women-slippers' ), array_keys( $t['tiles'] ) );
		memphis_assert_same( array( 'el' => 'Γυναικείες παντόφλες', 'en' => "Women's slippers" ), $t['tiles']['women-slippers']['label'] );
		memphis_assert_same( 0, $t['tiles']['men-shoes']['image'] );
	},
	'form: picture and names are saved per tile' => function () {
		$t = memphis_tiles_from_form( array( 'tiles' => array( 'men-shoes' => array( 'image' => '31', 'label_el' => 'Ανδρικά', 'label_en' => 'Men' ) ) ) );
		memphis_assert_same( 31, $t['tiles']['men-shoes']['image'] );
		memphis_assert_same( array( 'el' => 'Ανδρικά', 'en' => 'Men' ), $t['tiles']['men-shoes']['label'] );
	},
	'form: empty name keeps today\'s wording' => function () {
		$t = memphis_tiles_from_form( array( 'tiles' => array( 'women-shoes' => array( 'label_el' => '', 'label_en' => '' ) ) ) );
		memphis_assert_same( array( 'el' => 'Γυναικεία παπούτσια', 'en' => "Women's shoes" ), $t['tiles']['women-shoes']['label'] );
	},
	'form: Greek changed and English left empty shows the Greek in English too' => function () {
		$t = memphis_tiles_from_form( array( 'heading_el' => 'Κατηγορίες', 'heading_en' => '' ) );
		memphis_assert_same( array( 'el' => 'Κατηγορίες', 'en' => '' ), $t['heading'] );
		memphis_assert_same( 'Κατηγορίες', memphis_tiles_text( $t['heading'], true ) );
	},
	'form: unknown tiles are ignored and all four always exist' => function () {
		$t = memphis_tiles_from_form( array( 'tiles' => array( 'hats' => array( 'image' => '5' ) ) ) );
		memphis_assert_same( array( 'men-shoes', 'women-shoes', 'men-slippers', 'women-slippers' ), array_keys( $t['tiles'] ) );
	},
	'form: HTML is stripped from names' => function () {
		$t = memphis_tiles_from_form( array( 'tiles' => array( 'men-slippers' => array( 'label_el' => '<i>Νέες</i>' ) ) ) );
		memphis_assert_same( 'Νέες', $t['tiles']['men-slippers']['label']['el'] );
	},
	'saved tiles are read back' => function () {
		$GLOBALS['memphis_test_options'] = array( 'memphis_tiles' => memphis_tiles_from_form( array( 'tiles' => array( 'men-shoes' => array( 'image' => '7' ) ) ) ) );
		memphis_assert_same( 7, memphis_tiles_settings()['tiles']['men-shoes']['image'] );
	},
);
