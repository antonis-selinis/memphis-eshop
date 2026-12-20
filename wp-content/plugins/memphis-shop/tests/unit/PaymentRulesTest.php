<?php
require_once dirname( __DIR__, 2 ) . '/src/PaymentRules.php';
use Memphis\PaymentRules;

$gateways = array( 'cod' => 'COD', 'everypay' => 'Card' );

return array(
	'no rule allows all' => function () use ( $gateways ) {
		memphis_assert_same( $gateways, PaymentRules::apply( $gateways, 'ACS', array() ) );
	},
	'rule restricts to listed gateways' => function () use ( $gateways ) {
		memphis_assert_same( array( 'everypay' => 'Card' ), PaymentRules::apply( $gateways, 'BOX NOW', array( 'BOX NOW' => array( 'everypay' ) ) ) );
	},
	'pickup rule keeps only cod' => function () use ( $gateways ) {
		memphis_assert_same( array( 'cod' => 'COD' ), PaymentRules::apply( $gateways, 'Παραλαβή από το κατάστημα', array( 'Παραλαβή από το κατάστημα' => array( 'cod' ) ) ) );
	},
	'no shipping chosen yet allows all' => function () use ( $gateways ) {
		memphis_assert_same( $gateways, PaymentRules::apply( $gateways, null, array( 'BOX NOW' => array( 'everypay' ) ) ) );
	},
	'allowed_for returns null when no rule' => function () {
		memphis_assert_same( null, PaymentRules::allowed_for( 'ACS', array() ) );
		memphis_assert_same( array( 'cod' ), PaymentRules::allowed_for( 'ACS', array( 'ACS' => array( 'cod' ) ) ) );
	},
	'rule naming an inactive gateway leaves none rather than all' => function () use ( $gateways ) {
		memphis_assert_same( array(), PaymentRules::apply( $gateways, 'ACS', array( 'ACS' => array( 'iris_only' ) ) ) );
	},
);
