<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * Products with real-scene photos (not the cream cut-out style): wp-admin › Product › General ›
 * "Ολόκληρη φωτογραφία". Their cards show the whole photo, uncropped, inside the rounded card
 * (on the card's soft background), and the product page shows the photo with rounded corners.
 * Self-registering: dropping this file into src/ is enough.
 */
final class FullPhoto {

	public const META = '_memphis_full_photo';

	public static function card_size( string $size, bool $full ): string {
		return $full ? 'woocommerce_single' : $size;
	}

	public static function classes( array $classes, bool $full ): array {
		if ( $full ) {
			$classes[] = 'memphis-full-photo';
		}
		return $classes;
	}

	public static function is_full( $product ): bool {
		return $product instanceof \WC_Product && 'yes' === $product->get_meta( self::META );
	}

	public static function register(): void {
		add_filter( 'single_product_archive_thumbnail_size', static function ( $size ) {
			global $product;
			return self::card_size( (string) $size, self::is_full( $product ) );
		} );
		add_filter( 'woocommerce_post_class', static fn( $classes, $product ) => self::classes( (array) $classes, self::is_full( $product ) ), 10, 2 );
		add_action( 'wp_head', static function () {
			echo '<style id="memphis-full-photo">'
				. '.woocommerce ul.products li.product.memphis-full-photo a img{aspect-ratio:1/1;width:100%;height:auto;object-fit:contain;background:var(--wp--preset--color--tint,#efe6da)}'
				. '.memphis-full-photo .woocommerce-product-gallery__image img,.memphis-full-photo .woo-variation-gallery-wrapper img{border-radius:22px}'
				. '</style>';
		} );
		// Checkbox in wp-admin › Product › General.
		add_action( 'woocommerce_product_options_general_product_data', static function () {
			woocommerce_wp_checkbox( array(
				'id'          => self::META,
				'label'       => 'Ολόκληρη φωτογραφία',
				'description' => 'Για φωτογραφίες με φόντο (όχι αποκομμένες): εμφανίζονται ολόκληρες, χωρίς περικοπή.',
			) );
		} );
		add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
			$product->update_meta_data( self::META, isset( $_POST[ self::META ] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce checks the nonce
		} );
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'plugins_loaded', array( FullPhoto::class, 'register' ), 20 );
}
