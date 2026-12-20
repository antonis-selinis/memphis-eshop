<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * On product cards (shop, categories, homepage): "Διαθέσιμο σε 3 χρώματα" with a dot per colour,
 * for any variable product with two or more colours that still have stock.
 * Self-registering: dropping this file into src/ is enough.
 */
final class ColourCount {

	/** Greek and English colour names (lower case, no accents) → dot colour. */
	private const HEX = array(
		'μπεζ' => '#D8C3A5', 'beige' => '#D8C3A5',
		'μπορντο' => '#7A2E2E', 'burgundy' => '#7A2E2E',
		'μαυρο' => '#1F1F1F', 'black' => '#1F1F1F',
		'λευκο' => '#FFFFFF', 'ασπρο' => '#FFFFFF', 'white' => '#FFFFFF',
		'γκρι' => '#8A8580', 'grey' => '#8A8580', 'gray' => '#8A8580',
		'ανθρακι' => '#3C3C3C', 'charcoal' => '#3C3C3C',
		'καφε' => '#6B4A35', 'brown' => '#6B4A35',
		'ταμπα' => '#A0673A', 'tan' => '#A0673A',
		'μπλε' => '#2F4E7A', 'blue' => '#2F4E7A',
		'μπλε σκουρο' => '#1E2D4A', 'navy' => '#1E2D4A',
		'γαλαζιο' => '#8DB4D9', 'light blue' => '#8DB4D9',
		'κοκκινο' => '#B3262E', 'red' => '#B3262E',
		'ροζ' => '#E9B8B0', 'pink' => '#E9B8B0',
		'πρασινο' => '#4F7A4A', 'green' => '#4F7A4A',
		'λαδι' => '#6B6B3A', 'olive' => '#6B6B3A',
		'κιτρινο' => '#F2C14E', 'yellow' => '#F2C14E',
		'πορτοκαλι' => '#E07B39', 'orange' => '#E07B39',
		'μωβ' => '#6E4A7E', 'purple' => '#6E4A7E',
		'λιλα' => '#B9A0CC', 'lilac' => '#B9A0CC',
		'εκρου' => '#F1E8D6', 'ecru' => '#F1E8D6',
		'κρεμ' => '#F3E6CC', 'cream' => '#F3E6CC',
	);

	public static function register(): void {
		// Classic product lists (shortcodes, legacy templates).
		add_action( 'woocommerce_after_shop_loop_item_title', array( self::class, 'output' ), 15 );
		// Block product lists (Product Collection / All Products): add it under each card's price.
		add_filter( 'render_block_woocommerce/product-price', array( self::class, 'after_price_block' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/** Is this attribute (taxonomy name like pa_colour, or a typed-in name like Χρώμα) a colour? */
	public static function is_colour_attribute( string $name ): bool {
		$n = strtr( mb_strtolower( $name, 'UTF-8' ), array( 'ώ' => 'ω', 'ά' => 'α' ) );
		return (bool) preg_match( '/colou?r|χρωμα|xroma|chroma/u', $n );
	}

	/**
	 * @param array<int,array{colour:string,in_stock:bool}> $variations
	 * @return string[] colour slugs with at least one size in stock, in first-seen order
	 */
	public static function available_colours( array $variations ): array {
		$colours = array();
		foreach ( $variations as $v ) {
			if ( '' !== $v['colour'] && $v['in_stock'] && ! in_array( $v['colour'], $colours, true ) ) {
				$colours[] = $v['colour'];
			}
		}
		return $colours;
	}

	public static function hex_for( string $name ): ?string {
		$key = strtr( mb_strtolower( trim( $name ), 'UTF-8' ), array(
			'ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ϊ' => 'ι', 'ΐ' => 'ι',
			'ό' => 'ο', 'ύ' => 'υ', 'ϋ' => 'υ', 'ΰ' => 'υ', 'ώ' => 'ω',
		) );
		return self::HEX[ $key ] ?? null;
	}

	public static function output(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			echo self::markup_for( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in markup_for.
		}
	}

	public static function after_price_block( $content, $parsed_block, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id || ( is_product() && get_queried_object_id() === $id ) ) {
			return $content; // Not in a list, or the product page itself (it has its own colour buttons).
		}
		$product = wc_get_product( $id );
		return $product ? $content . self::markup_for( $product ) : $content;
	}

	public static function markup_for( \WC_Product $product ): string {
		if ( ! $product instanceof \WC_Product_Variable ) {
			return '';
		}
		$attr = null;
		foreach ( $product->get_attributes() as $key => $attribute ) {
			if ( $attribute->get_variation() && ( self::is_colour_attribute( $attribute->get_name() ) || self::is_colour_attribute( wc_attribute_label( $attribute->get_name(), $product ) ) ) ) {
				$attr = $attribute;
				break;
			}
		}
		if ( ! $attr ) {
			return '';
		}
		// Variation attributes are keyed by the sanitised attribute name (e.g. "pa_colour").
		// They are not readable with get_meta(): WooCommerce keeps them out of the meta data.
		$key = sanitize_title( $attr->get_name() );

		$rows = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( $variation && 'publish' === $variation->get_status() ) {
				$rows[] = array(
					'colour'   => (string) ( $variation->get_attributes()[ $key ] ?? '' ),
					'in_stock' => $variation->is_in_stock(),
				);
			}
		}
		$values = self::available_colours( $rows );
		if ( count( $values ) < 2 ) {
			return ''; // One colour (or none) says nothing new on the card.
		}

		$dots = '';
		foreach ( $values as $value ) {
			$name = $value;
			if ( $attr->is_taxonomy() ) {
				$term = get_term_by( 'slug', $value, $attr->get_name() );
				$name = $term ? $term->name : $value;
			}
			$hex   = self::hex_for( $name );
			$dots .= $hex
				? sprintf( '<span class="memphis-colours__dot" style="background:%s" title="%s"></span>', esc_attr( $hex ), esc_attr( $name ) )
				: sprintf( '<span class="memphis-colours__dot memphis-colours__dot--unknown" title="%s"></span>', esc_attr( $name ) );
		}

		$count = count( $values );
		/* translators: %d: number of colours */
		$label = sprintf( _n( 'Διαθέσιμο σε %d χρώμα', 'Διαθέσιμο σε %d χρώματα', $count, 'memphis' ), $count );
		if ( function_exists( 'memphis_is_en' ) && \memphis_is_en() ) {
			$label = sprintf( 'Available in %d colours', $count );
		}
		return sprintf(
			'<div class="memphis-colours"><span class="memphis-colours__dots" aria-hidden="true">%s</span><span class="memphis-colours__label">%s</span></div>',
			$dots,
			esc_html( $label )
		);
	}

	public static function enqueue(): void {
		if ( function_exists( 'WC' ) ) {
			wp_enqueue_style( 'memphis-colour-count', plugins_url( 'assets/colour-count.css', dirname( __FILE__ ) ), array(), '1' );
		}
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'plugins_loaded', array( ColourCount::class, 'register' ), 20 );
}
