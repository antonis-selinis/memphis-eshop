<?php
use Memphis\PaymentRules;

class PaymentRulesIntegrationTest extends WP_UnitTestCase {

	public function test_filter_is_hooked(): void {
		$this->assertNotFalse( has_filter( 'woocommerce_available_payment_gateways', array( PaymentRules::class, 'filter_gateways' ) ) );
	}

	public function test_last_variation_cannot_be_oversold(): void {
		$product = new WC_Product_Simple();
		$product->set_regular_price( '20' );
		$product->set_manage_stock( true );
		$product->set_stock_quantity( 1 );
		$product->save();

		$a = wc_create_order();
		$a->add_product( $product, 1 );
		$a->calculate_totals();
		wc_reduce_stock_levels( $a->get_id() );

		$product = wc_get_product( $product->get_id() );
		$this->assertSame( 0, $product->get_stock_quantity() );
		$this->assertFalse( $product->is_in_stock() );
		$this->assertFalse( $product->has_enough_stock( 1 ), 'a second buyer must be refused' );
	}
}
