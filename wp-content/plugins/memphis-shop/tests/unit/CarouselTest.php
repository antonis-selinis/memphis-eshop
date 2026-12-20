<?php
// Carousel settings logic lives in the theme (inc/carousel.php); stubs let it load without WordPress.
foreach ( array( 'add_action', 'add_filter', 'register_block_type' ) as $f ) {
	if ( ! function_exists( $f ) ) { eval( "function $f( ...\$a ) {}" ); }
}
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['memphis_test_options'][ $k ] ?? $d; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'absint' ) ) { function absint( $n ) { return abs( (int) $n ); } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { $u = trim( (string) $u ); return preg_match( '#^(https?://|/)#', $u ) ? $u : ''; } }
require_once dirname( __DIR__, 4 ) . '/themes/memphis/inc/carousel.php';

$slide = fn( array $o = array() ) => array_merge( array(
	'image' => '12', 'link' => '/product-category/women/',
	'eyebrow_el' => 'Νέα συλλογή', 'eyebrow_en' => 'New collection',
	'title_el' => 'Χειμώνας', 'title_en' => 'Winter',
	'button_el' => 'Δείτε', 'button_en' => 'View',
), $o );

return array(
	'nothing saved: defaults keep today\'s carousel' => function () {
		$GLOBALS['memphis_test_options'] = array();
		$c = memphis_carousel_settings();
		memphis_assert_same( 'Άνεση σε κάθε βήμα', $c['intro']['title']['el'] );
		memphis_assert_same( 'Comfort in every step', $c['intro']['title']['en'] );
		memphis_assert_same( 0, $c['intro']['image'] );
		memphis_assert_same( array(), $c['slides'] );
		memphis_assert_same( true, $c['products'] );
	},
	'text falls back to Greek when the English box is empty' => function () {
		memphis_assert_same( 'Χειμώνας', memphis_carousel_text( array( 'el' => 'Χειμώνας', 'en' => '' ), true ) );
		memphis_assert_same( 'Winter', memphis_carousel_text( array( 'el' => 'Χειμώνας', 'en' => 'Winter' ), true ) );
		memphis_assert_same( 'Χειμώνας', memphis_carousel_text( array( 'el' => 'Χειμώνας', 'en' => 'Winter' ), false ) );
	},
	'form: a slide keeps picture, link and both languages' => function () use ( $slide ) {
		$c = memphis_carousel_from_form( array( 'slides' => array( $slide() ), 'products' => '1' ) );
		memphis_assert_same( 1, count( $c['slides'] ) );
		memphis_assert_same( 12, $c['slides'][0]['image'] );
		memphis_assert_same( '/product-category/women/', $c['slides'][0]['link'] );
		memphis_assert_same( array( 'el' => 'Χειμώνας', 'en' => 'Winter' ), $c['slides'][0]['title'] );
		memphis_assert_same( true, $c['products'] );
	},
	'form: a slide without a picture is dropped' => function () use ( $slide ) {
		$c = memphis_carousel_from_form( array( 'slides' => array( $slide( array( 'image' => '' ) ), $slide() ) ) );
		memphis_assert_same( 1, count( $c['slides'] ) );
	},
	'form: unchecked box turns the product slides off' => function () {
		memphis_assert_same( false, memphis_carousel_from_form( array() )['products'] );
	},
	'form: at most 8 own slides, in the order given' => function () use ( $slide ) {
		$many = array();
		for ( $i = 1; $i <= 10; $i++ ) { $many[] = $slide( array( 'title_el' => "Slide $i" ) ); }
		$c = memphis_carousel_from_form( array( 'slides' => $many ) );
		memphis_assert_same( 8, count( $c['slides'] ) );
		memphis_assert_same( 'Slide 1', $c['slides'][0]['title']['el'] );
		memphis_assert_same( 'Slide 8', $c['slides'][7]['title']['el'] );
	},
	'form: a link that is not a web address is removed' => function () use ( $slide ) {
		$c = memphis_carousel_from_form( array( 'slides' => array( $slide( array( 'link' => 'javascript:alert(1)' ) ) ) ) );
		memphis_assert_same( '', $c['slides'][0]['link'] );
	},
	'form: HTML in text boxes is stripped' => function () use ( $slide ) {
		$c = memphis_carousel_from_form( array( 'slides' => array( $slide( array( 'title_el' => '<b>Νέα</b>' ) ) ) ) );
		memphis_assert_same( 'Νέα', $c['slides'][0]['title']['el'] );
	},
	'form: empty intro text boxes keep today\'s wording' => function () {
		$c = memphis_carousel_from_form( array( 'intro' => array( 'title_el' => '', 'title_en' => '' ) ) );
		memphis_assert_same( 'Άνεση σε κάθε βήμα', $c['intro']['title']['el'] );
	},
	'form: intro picture and link are saved' => function () {
		$c = memphis_carousel_from_form( array( 'intro' => array( 'image' => '44', 'link' => 'https://example.gr/sale/' ) ) );
		memphis_assert_same( 44, $c['intro']['image'] );
		memphis_assert_same( 'https://example.gr/sale/', $c['intro']['link'] );
	},
	'saved settings are read back' => function () use ( $slide ) {
		$GLOBALS['memphis_test_options'] = array( 'memphis_carousel' => memphis_carousel_from_form( array( 'slides' => array( $slide() ) ) ) );
		$c = memphis_carousel_settings();
		memphis_assert_same( 1, count( $c['slides'] ) );
		memphis_assert_same( false, $c['products'] );
	},
);
