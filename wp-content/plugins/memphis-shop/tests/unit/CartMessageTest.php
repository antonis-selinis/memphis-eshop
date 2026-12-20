<?php
require_once dirname( __DIR__, 2 ) . '/src/ColourCount.php';
require_once dirname( __DIR__, 2 ) . '/src/CartMessage.php';
use Memphis\CartMessage;

return array(
	'added-to-cart message names the size, in Greek' => function () {
		memphis_assert_same( '“Memphis 586” (Νούμερο 42)', CartMessage::label( '“Memphis 586”', '42', '', false ) );
	},
	'added-to-cart message names size and colour, in English' => function () {
		memphis_assert_same( '“Memphis 586” (size 42, Black)', CartMessage::label( '“Memphis 586”', '42', 'Black', true ) );
	},
	'nothing picked: message unchanged' => function () {
		memphis_assert_same( '“Memphis 586”', CartMessage::label( '“Memphis 586”', '', '', false ) );
	},
	'size attribute is recognised in Greek or English' => function () {
		memphis_assert_true( CartMessage::is_size_attribute( 'pa_size' ) && CartMessage::is_size_attribute( 'Μέγεθος' ) && ! CartMessage::is_size_attribute( 'pa_colour' ), 'size detection' );
	},
);
