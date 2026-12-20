<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * "Added to cart" message: names the size (and colour) the customer picked, e.g.
 * «Memphis 586» (Νούμερο 42, Μαύρο) προστέθηκε στο καλάθι σας.
 * Self-registering: dropping this file into src/ is enough.
 */
final class CartMessage {

	public static function is_size_attribute( string $name ): bool {
		return (bool) preg_match( '/size|μέγεθ|μεγεθ|νούμερ|νουμερ/iu', $name );
	}

	/** $name is the quoted product name WooCommerce puts in the message. */
	public static function label( string $name, string $size, string $colour, bool $en ): string {
		$parts = array();
		if ( '' !== $size ) {
			$parts[] = ( $en ? 'size ' : 'Νούμερο ' ) . $size;
		}
		if ( '' !== $colour ) {
			$parts[] = $colour;
		}
		return $parts ? $name . ' (' . implode( ', ', $parts ) . ')' : $name;
	}

	public static function register(): void {
		add_filter( 'woocommerce_add_to_cart_item_name_in_quotes', array( self::class, 'filter' ), 10, 2 );
	}

	public static function filter( $name, $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return $name;
		}
		$en   = function_exists( 'memphis_is_en' ) && memphis_is_en();
		$size = $colour = '';
		foreach ( $product->get_attributes() as $attribute ) {
			$key    = 'attribute_' . sanitize_title( $attribute->get_name() );
			$picked = isset( $_REQUEST[ $key ] ) ? wc_clean( wp_unslash( $_REQUEST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only, same data WooCommerce just used
			if ( '' === $picked ) {
				continue;
			}
			$label = $picked;
			if ( $attribute->is_taxonomy() ) {
				$term  = get_term_by( 'slug', $picked, $attribute->get_name() );
				$label = $term ? $term->name : $picked;
			}
			$aname = $attribute->get_name() . ' ' . wc_attribute_label( $attribute->get_name(), $product );
			if ( self::is_size_attribute( $aname ) ) {
				$size = $label;
			} elseif ( ColourCount::is_colour_attribute( $attribute->get_name() ) || ColourCount::is_colour_attribute( wc_attribute_label( $attribute->get_name(), $product ) ) ) {
				$colour = function_exists( 'memphis_en' ) ? memphis_en( $label ) : $label;
			}
		}
		return self::label( (string) $name, $size, $colour, $en );
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'plugins_loaded', array( CartMessage::class, 'register' ), 20 );
}
