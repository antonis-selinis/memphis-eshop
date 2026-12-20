<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * Product page: the colour shown on the shop card (else the first colour on the page) that still has stock is picked
 * when the page opens, so its photos show straight away. The customer then only picks a size.
 * A default colour set by hand on the product (Variations › Default form values) is kept.
 * Self-registering: dropping this file into src/ is enough.
 */
final class DefaultColour {

	/** First of $ordered (display order) that is in $available; '' if none. */
	public static function pick( array $ordered, array $available ): string {
		foreach ( $ordered as $value ) {
			if ( in_array( (string) $value, $available, true ) ) {
				return (string) $value;
			}
		}
		return '';
	}

	/** $ordered with $card (the colour in the shop card's photo) moved to the front. */
	public static function card_first( array $ordered, string $card ): array {
		if ( '' === $card || ! in_array( $card, $ordered, true ) ) {
			return $ordered;
		}
		return array_values( array_merge( array( $card ), array_diff( $ordered, array( $card ) ) ) );
	}

	/** $defaults with $key => $colour added, unless a colour is already set or there is none. */
	public static function with_colour( array $defaults, string $key, string $colour ): array {
		if ( '' !== $colour && empty( $defaults[ $key ] ) ) {
			$defaults[ $key ] = $colour;
		}
		return $defaults;
	}

	public static function register(): void {
		add_filter( 'woocommerce_product_get_default_attributes', array( self::class, 'filter' ), 10, 2 );
	}

	public static function filter( $defaults, $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $defaults;                      // never saved into the product, only shown
		}
		if ( ! $product instanceof \WC_Product_Variable || ! is_array( $defaults ) ) {
			return $defaults;
		}
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute->get_variation() || ! ( ColourCount::is_colour_attribute( $attribute->get_name() ) || ColourCount::is_colour_attribute( wc_attribute_label( $attribute->get_name(), $product ) ) ) ) {
				continue;
			}
			$key     = sanitize_title( $attribute->get_name() );
			$ordered = $attribute->is_taxonomy()
				? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'slugs' ) )
				: $attribute->get_options();
			$rows = array();
			$card = '';
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( $variation && 'publish' === $variation->get_status() ) {
					$c      = (string) ( $variation->get_attributes()[ $key ] ?? '' );
					$rows[] = array( 'colour' => $c, 'in_stock' => $variation->is_in_stock() );
					if ( '' === $card && $variation->get_image_id() && (int) $variation->get_image_id() === (int) $product->get_image_id() ) {
						$card = $c;            // the colour whose photo the shop card shows
					}
				}
			}
			$ordered = self::card_first( array_map( 'strval', $ordered ), $card );
			return self::with_colour( $defaults, $key, self::pick( $ordered, ColourCount::available_colours( $rows ) ) );
		}
		return $defaults;
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'plugins_loaded', array( DefaultColour::class, 'register' ), 20 );
}
