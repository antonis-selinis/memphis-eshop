<?php
require_once dirname( __DIR__, 2 ) . '/src/ColourCount.php';
require_once dirname( __DIR__, 2 ) . '/src/DefaultColour.php';
use Memphis\DefaultColour;

return array(
	'first colour shown on the page is picked' => function () {
		memphis_assert_same( 'mavro', DefaultColour::pick( array( 'mavro', 'mple', 'mpornto' ), array( 'mple', 'mavro', 'mpornto' ) ) );
	},
	'a colour sold out in every size is skipped' => function () {
		memphis_assert_same( 'mple', DefaultColour::pick( array( 'mavro', 'mple' ), array( 'mple' ) ) );
	},
	'nothing in stock: nothing picked' => function () {
		memphis_assert_same( '', DefaultColour::pick( array( 'mavro', 'mple' ), array() ) );
	},
	'a colour the shop already chose as default is kept' => function () {
		memphis_assert_same( array( 'pa_colour' => 'mple' ), DefaultColour::with_colour( array( 'pa_colour' => 'mple' ), 'pa_colour', 'mavro' ) );
	},
	'the colour is added next to other defaults' => function () {
		memphis_assert_same( array( 'pa_size' => '40', 'pa_colour' => 'mavro' ), DefaultColour::with_colour( array( 'pa_size' => '40' ), 'pa_colour', 'mavro' ) );
		memphis_assert_same( array(), DefaultColour::with_colour( array(), 'pa_colour', '' ) );
	},
	'the colour shown on the shop card comes first' => function () {
		memphis_assert_same( array( 'mple', 'kafe' ), DefaultColour::card_first( array( 'kafe', 'mple' ), 'mple' ) );
		memphis_assert_same( array( 'kafe', 'mple' ), DefaultColour::card_first( array( 'kafe', 'mple' ), '' ) );
	},
);
