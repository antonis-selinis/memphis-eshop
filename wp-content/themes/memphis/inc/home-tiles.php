<?php
/**
 * Home page category tiles ("Βρείτε το ζευγάρι σας"): title, pictures and names, in Greek and English.
 * Edited in wp-admin › Αρχική σελίδα. Each tile still links to its shop category.
 * Picture order: one chosen in wp-admin › the category's own thumbnail › the illustration that ships with the theme.
 */

defined( 'ABSPATH' ) || exit;

const MEMPHIS_TILES_OPTION = 'memphis_tiles';

function memphis_tiles_defaults(): array {
	$tile = static fn( string $el, string $en ): array => array( 'image' => 0, 'label' => array( 'el' => $el, 'en' => $en ) );
	return array(
		'heading' => array( 'el' => 'Βρείτε το ζευγάρι σας', 'en' => 'Find your pair' ),
		'tiles'   => array(
			'men-shoes'      => $tile( 'Ανδρικά παπούτσια', "Men's shoes" ),
			'women-shoes'    => $tile( 'Γυναικεία παπούτσια', "Women's shoes" ),
			'men-slippers'   => $tile( 'Ανδρικές παντόφλες', "Men's slippers" ),
			'women-slippers' => $tile( 'Γυναικείες παντόφλες', "Women's slippers" ),
		),
	);
}

function memphis_tiles_settings(): array {
	$saved = get_option( MEMPHIS_TILES_OPTION );
	return is_array( $saved ) && isset( $saved['heading'], $saved['tiles'] ) ? $saved : memphis_tiles_defaults();
}

/** Greek or English; an empty English box falls back to the Greek. */
function memphis_tiles_text( array $pair, bool $en ): string {
	return ( $en && '' !== ( $pair['en'] ?? '' ) ) ? $pair['en'] : ( $pair['el'] ?? '' );
}

function memphis_tiles_from_form( array $form ): array {
	$defaults = memphis_tiles_defaults();
	// Both boxes empty: today's wording. Greek given, English empty: English shows the Greek.
	$pair = static function ( array $src, string $key, array $default ): array {
		$el = sanitize_text_field( $src[ $key . '_el' ] ?? '' );
		$en = sanitize_text_field( $src[ $key . '_en' ] ?? '' );
		if ( '' === $el && '' === $en ) {
			return $default;
		}
		return array( 'el' => '' !== $el ? $el : $default['el'], 'en' => $en );
	};

	$out = array( 'heading' => $pair( $form, 'heading', $defaults['heading'] ), 'tiles' => array() );
	foreach ( $defaults['tiles'] as $slug => $default ) {
		$in = (array) ( $form['tiles'][ $slug ] ?? array() );
		$out['tiles'][ $slug ] = array(
			'image' => absint( $in['image'] ?? 0 ),
			'label' => $pair( $in, 'label', $default['label'] ),
		);
	}
	return $out;
}

/* The shortcode, replacing the one in functions.php. */
add_action( 'init', static function () {
	remove_shortcode( 'memphis_category_tiles' );
	add_shortcode( 'memphis_category_tiles', 'memphis_category_tiles_html' );
}, 20 );

function memphis_category_tiles_html( $atts = array() ): string {
	$en = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$s  = memphis_tiles_settings();

	$html = '';
	foreach ( $s['tiles'] as $slug => $tile ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $tile['image'] ) {
			$img = wp_get_attachment_image( $tile['image'], 'woocommerce_thumbnail', false, array( 'alt' => '' ) );
		} elseif ( $thumb ) {
			$img = wp_get_attachment_image( $thumb, 'woocommerce_thumbnail', false, array( 'alt' => '' ) );
		} else {
			$img = memphis_theme_image( 'category-' . $slug, '', 600, 600 );
		}
		$html .= sprintf(
			'<a class="memphis-tile" href="%s">%s<span class="memphis-tile__name">%s</span></a>',
			esc_url( get_term_link( $term ) ),
			$img,
			esc_html( memphis_tiles_text( $tile['label'], $en ) )
		);
	}
	$heading = memphis_tiles_text( $s['heading'], $en );
	// data-no-translation: the English comes from wp-admin, so TranslatePress must not translate it again.
	return '<div class="memphis-tiles-section" data-no-translation>'
		. ( '' !== $heading ? '<h2 class="wp-block-heading memphis-tiles__heading">' . esc_html( $heading ) . '</h2>' : '' )
		. '<div class="memphis-tiles">' . $html . '</div></div>';
}

/** Saves the tiles part of the Αρχική σελίδα form (called by the page in inc/carousel.php). */
function memphis_tiles_save( array $form ): void {
	update_option( MEMPHIS_TILES_OPTION, memphis_tiles_from_form( $form ) );
}

/** The tiles part of the Αρχική σελίδα form. Uses that page's picture picker (.mc-picker). */
function memphis_tiles_admin_html(): string {
	$s     = memphis_tiles_settings();
	$names = array( 'men-shoes' => 'Ανδρικά παπούτσια', 'women-shoes' => 'Γυναικεία παπούτσια', 'men-slippers' => 'Ανδρικές παντόφλες', 'women-slippers' => 'Γυναικείες παντόφλες' );
	$box   = static fn( string $name, string $value ): string => sprintf( '<input type="text" name="%s" value="%s" class="regular-text">', esc_attr( $name ), esc_attr( $value ) );

	$html  = '<h2>Κατηγορίες (Βρείτε το ζευγάρι σας)</h2><p>Κάθε πλακίδιο οδηγεί στην κατηγορία του. Χωρίς φωτογραφία εμφανίζεται η εικόνα της κατηγορίας ή του θέματος.</p>';
	$html .= '<table class="form-table" role="presentation"><tr><th scope="row">Τίτλος ενότητας</th>'
		. '<td><span class="mc-lang">ΕΛ</span>' . $box( 'tiles[heading_el]', $s['heading']['el'] ) . '</td>'
		. '<td><span class="mc-lang">EN</span>' . $box( 'tiles[heading_en]', $s['heading']['en'] ) . '</td></tr></table>';
	foreach ( $s['tiles'] as $slug => $tile ) {
		$id    = (int) $tile['image'];
		$thumb = $id ? wp_get_attachment_image( $id, 'thumbnail' ) : '';
		$n     = "tiles[tiles][$slug]";
		$html .= '<div class="mc-slide postbox"><div class="inside"><p class="mc-tools"><strong>' . esc_html( $names[ $slug ] ?? $slug ) . '</strong></p><table class="form-table" role="presentation">'
			. sprintf(
				'<tr><th scope="row">Φωτογραφία</th><td colspan="2"><div class="mc-picker"><input type="hidden" name="%s[image]" value="%d"><span class="mc-thumb">%s</span> <button type="button" class="button mc-pick">Επιλογή φωτογραφίας</button> <button type="button" class="button-link mc-clear"%s>Αφαίρεση</button></div></td></tr>',
				esc_attr( $n ), $id, $thumb, $id ? '' : ' hidden'
			)
			. '<tr><th scope="row">Όνομα</th><td><span class="mc-lang">ΕΛ</span>' . $box( "{$n}[label_el]", $tile['label']['el'] ) . '</td>'
			. '<td><span class="mc-lang">EN</span>' . $box( "{$n}[label_en]", $tile['label']['en'] ) . '</td></tr>'
			. '</table></div></div>';
	}
	return $html;
}
