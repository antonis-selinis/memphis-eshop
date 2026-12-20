<?php
class VariationButtonsTest extends WP_UnitTestCase {

	public function test_all_variations_are_sent_to_the_page(): void {
		// 19 sizes × several colours exceeds WooCommerce's default of 30, which would switch the
		// form to AJAX and leave the buttons without stock data.
		$this->assertGreaterThanOrEqual( 200, apply_filters( 'woocommerce_ajax_variation_threshold', 30, new WC_Product_Variable() ) );
	}
}
