<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * Size and colour as buttons instead of dropdowns. WooCommerce's own selects stay in the page
 * (hidden) and remain the source of truth, so price, stock and add-to-cart logic are untouched.
 */
final class VariationButtons {

	public static function register(): void {
		add_filter( 'woocommerce_ajax_variation_threshold', static fn() => 200 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function enqueue(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		wp_enqueue_script( 'memphis-variation-core', MEMPHIS_SHOP_URL . 'assets/variation-buttons-core.js', array(), (string) filemtime( __FILE__ ), array( 'in_footer' => true ) );
		wp_enqueue_script( 'memphis-variation-buttons', MEMPHIS_SHOP_URL . 'assets/variation-buttons.js', array( 'jquery', 'wc-add-to-cart-variation', 'memphis-variation-core' ), (string) filemtime( __FILE__ ), array( 'in_footer' => true ) );
		wp_enqueue_style( 'memphis-variation-buttons', MEMPHIS_SHOP_URL . 'assets/variation-buttons.css', array(), (string) filemtime( __FILE__ ) );
	}
}
