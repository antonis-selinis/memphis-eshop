<?php
// Opening hours logic lives in the theme (inc/hours.php); these stubs let it load without WordPress.
if ( ! function_exists( 'add_shortcode' ) ) { function add_shortcode( ...$a ) {} }
if ( ! function_exists( 'add_action' ) ) { function add_action( ...$a ) {} }
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['memphis_test_options'][ $k ] ?? $d; } }
require_once dirname( __DIR__, 4 ) . '/themes/memphis/inc/hours.php';

$day = fn( $am_from = '', $am_to = '', $pm_from = '', $pm_to = '', $closed = false ) =>
	array( 'am_from' => $am_from, 'am_to' => $am_to, 'pm_from' => $pm_from, 'pm_to' => $pm_to, 'closed' => $closed ? '1' : '' );
$week = function ( array $over = array() ) use ( $day ) {
	$w = array();
	for ( $n = 1; $n <= 7; $n++ ) { $w[ $n ] = $over[ $n ] ?? $day( '09:00', '14:00' ); }
	return $w;
};

return array(
	'defaults are the current shop hours, opening 09:00, Sunday closed' => function () {
		$h = memphis_hours_defaults();
		memphis_assert_same( array( '09:00–14:00', '17:00–21:00' ), $h[1] );
		memphis_assert_same( array( '09:00–14:00' ), $h[2] );
		memphis_assert_same( array( '09:00–14:30' ), $h[6] );
		memphis_assert_same( array(), $h[7] );
	},
	'nothing saved yet uses the defaults' => function () {
		$GLOBALS['memphis_test_options'] = array();
		memphis_assert_same( memphis_hours_defaults(), memphis_hours() );
	},
	'saved hours are used' => function () {
		$saved = memphis_hours_defaults();
		$saved[6] = array( '10:00–13:00' );
		$GLOBALS['memphis_test_options'] = array( 'memphis_opening_hours' => $saved );
		memphis_assert_same( array( '10:00–13:00' ), memphis_hours()[6] );
	},
	'a broken saved value falls back to the defaults' => function () {
		$GLOBALS['memphis_test_options'] = array( 'memphis_opening_hours' => 'garbage' );
		memphis_assert_same( memphis_hours_defaults(), memphis_hours() );
	},
	'form: morning and afternoon become two ranges' => function () use ( $week, $day ) {
		list( $h, $errors ) = memphis_hours_from_form( $week( array( 1 => $day( '09:00', '14:00', '17:00', '21:00' ) ) ) );
		memphis_assert_same( array(), $errors );
		memphis_assert_same( array( '09:00–14:00', '17:00–21:00' ), $h[1] );
		memphis_assert_same( array( '09:00–14:00' ), $h[2] );
	},
	'form: closed day has no ranges even if times are filled' => function () use ( $week, $day ) {
		list( $h ) = memphis_hours_from_form( $week( array( 7 => $day( '09:00', '14:00', '', '', true ) ) ) );
		memphis_assert_same( array(), $h[7] );
	},
	'form: a day with no times at all counts as closed' => function () use ( $week, $day ) {
		list( $h, $errors ) = memphis_hours_from_form( $week( array( 7 => $day() ) ) );
		memphis_assert_same( array(), $h[7] );
		memphis_assert_same( array(), $errors );
	},
	'form: closing before opening is an error naming the day' => function () use ( $week, $day ) {
		list( , $errors ) = memphis_hours_from_form( $week( array( 3 => $day( '14:00', '09:00' ) ) ) );
		memphis_assert_true( 1 === count( $errors ) && str_contains( $errors[0], 'Τετάρτη' ), 'one error for Wednesday' );
	},
	'form: only one end of a range is an error' => function () use ( $week, $day ) {
		list( , $errors ) = memphis_hours_from_form( $week( array( 2 => $day( '09:00', '' ) ) ) );
		memphis_assert_same( 1, count( $errors ) );
	},
	'form: afternoon must start after the morning ends' => function () use ( $week, $day ) {
		list( , $errors ) = memphis_hours_from_form( $week( array( 1 => $day( '09:00', '14:00', '13:00', '21:00' ) ) ) );
		memphis_assert_same( 1, count( $errors ) );
	},
	'form: times without a leading zero are accepted' => function () use ( $week, $day ) {
		list( $h, $errors ) = memphis_hours_from_form( $week( array( 1 => $day( '9:00', '14:00' ) ) ) );
		memphis_assert_same( array(), $errors );
		memphis_assert_same( array( '09:00–14:00' ), $h[1] );
	},
	'split turns a saved range back into its two times' => function () {
		memphis_assert_same( array( '09:00', '14:30' ), memphis_hours_split( '09:00–14:30' ) );
		memphis_assert_same( array( '', '' ), memphis_hours_split( '' ) );
	},
);
