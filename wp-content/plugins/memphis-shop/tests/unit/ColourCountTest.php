<?php
require_once dirname( __DIR__, 2 ) . '/src/ColourCount.php';
use Memphis\ColourCount;

$v = fn( $colour, $in_stock = true ) => array( 'colour' => $colour, 'in_stock' => $in_stock );

return array(
	'counts each in-stock colour once, in order' => function () use ( $v ) {
		$list = array( $v( 'mpez' ), $v( 'mpez' ), $v( 'mavro' ), $v( 'mporntό' ), $v( 'mavro' ) );
		memphis_assert_same( array( 'mpez', 'mavro', 'mporntό' ), ColourCount::available_colours( $list ) );
	},
	'a colour sold out in every size is left out' => function () use ( $v ) {
		$list = array( $v( 'mpez' ), $v( 'gkri', false ), $v( 'gkri', false ) );
		memphis_assert_same( array( 'mpez' ), ColourCount::available_colours( $list ) );
	},
	'a colour with one size left still counts' => function () use ( $v ) {
		$list = array( $v( 'gkri', false ), $v( 'gkri', true ) );
		memphis_assert_same( array( 'gkri' ), ColourCount::available_colours( $list ) );
	},
	'variations without a colour are ignored' => function () use ( $v ) {
		memphis_assert_same( array( 'mpez' ), ColourCount::available_colours( array( $v( '' ), $v( 'mpez' ) ) ) );
	},
	'known Greek colour names get a dot colour' => function () {
		memphis_assert_same( '#7A2E2E', ColourCount::hex_for( 'Μπορντό' ) );
		memphis_assert_same( '#1F1F1F', ColourCount::hex_for( 'μαύρο' ) );
		memphis_assert_same( '#D8C3A5', ColourCount::hex_for( 'Beige' ) );
	},
	'unknown colour names get no dot colour' => function () {
		memphis_assert_same( null, ColourCount::hex_for( 'Λεοπάρ' ) );
	},
	'colour attributes are recognised by name, Greek or English' => function () {
		foreach ( array( 'pa_colour', 'pa_color', 'Χρώμα', 'χρωμα', 'Colour', 'color', 'pa_xroma', 'pa_chroma', 'Χρώματα' ) as $name ) {
			memphis_assert_same( true, ColourCount::is_colour_attribute( $name ), $name );
		}
	},
	'other attributes are not colours' => function () {
		foreach ( array( 'pa_size', 'Μέγεθος', 'Νούμερο', 'material' ) as $name ) {
			memphis_assert_same( false, ColourCount::is_colour_attribute( $name ), $name );
		}
	},
);

