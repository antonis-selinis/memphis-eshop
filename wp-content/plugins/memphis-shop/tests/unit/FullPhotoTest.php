<?php
require_once dirname( __DIR__, 2 ) . '/src/FullPhoto.php';
use Memphis\FullPhoto;

return array(
	'full-photo product: cards use the uncropped photo' => function () {
		memphis_assert_same( 'woocommerce_single', FullPhoto::card_size( 'woocommerce_thumbnail', true ) );
	},
	'other products keep the square card photo' => function () {
		memphis_assert_same( 'woocommerce_thumbnail', FullPhoto::card_size( 'woocommerce_thumbnail', false ) );
	},
	'full-photo product gets its own class, others unchanged' => function () {
		memphis_assert_same( array( 'product', 'memphis-full-photo' ), FullPhoto::classes( array( 'product' ), true ) );
		memphis_assert_same( array( 'product' ), FullPhoto::classes( array( 'product' ), false ) );
	},
);
