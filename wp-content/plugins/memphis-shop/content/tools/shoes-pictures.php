<?php
/**
 * Puts the shoes-and-slippers pictures on the site:
 *  - the homepage picture (theme assets/images/hero.webp)
 *  - one tile per shop category, matched by the category's name (Greek or English)
 *   npx wp-env run cli wp eval-file wp-content/plugins/memphis-shop/content/tools/shoes-pictures.php
 * A category that has its own thumbnail set in WordPress keeps showing that instead.
 */

$src   = dirname( __DIR__ ) . '/images';
$theme = get_stylesheet_directory();
$dest  = $theme . '/assets/images';
if ( ! is_dir( $dest ) && ! wp_mkdir_p( $dest ) ) {
	WP_CLI::error( "Cannot write to $dest" );
}

copy( "$src/hero.webp", "$dest/hero.webp" );
WP_CLI::log( 'HOMEPAGE  hero.webp replaced (shoes and slippers)' );

// Update the homepage picture's description, wherever the template keeps it.
foreach ( array( 'templates/front-page.html', 'templates/home.html', 'templates/index.html' ) as $rel ) {
	$file = "$theme/$rel";
	if ( ! file_exists( $file ) ) {
		continue;
	}
	$html = file_get_contents( $file );
	$new  = preg_replace( '/(\[memphis_image name="hero" alt=")[^"]*(")/u', '$1Ανδρικά παπούτσια, γυναικείες μπαλαρίνες και παντόφλες σε χαλί$2', $html, -1, $n );
	if ( $n ) {
		file_put_contents( $file, $new );
		WP_CLI::log( "HOMEPAGE  picture description updated in $rel" );
	}
}

$has = static function ( string $name, array $words ): bool {
	foreach ( $words as $w ) {
		if ( false !== mb_stripos( $name, $w ) ) {
			return true;
		}
	}
	return false;
};

$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
$done  = 0;
foreach ( $terms as $term ) {
	$name     = $term->name . ' ' . urldecode( $term->slug );
	$shoes    = $has( $name, array( 'παπούτσ', 'παπουτσ', 'shoe', 'papoutsi' ) );
	$slippers = $has( $name, array( 'παντόφλ', 'παντοφλ', 'slipper', 'pantofl' ) );
	$women    = $has( $name, array( 'γυναικ', 'women', 'woman', 'gynaik', 'ladies' ) );
	$men      = ! $women && ( $has( $name, array( 'ανδρ', 'andr' ) ) || preg_match( '/\bmen|\bmens|\bman\b/i', $name ) );

	$tile = null;
	if ( $shoes && $men ) {
		$tile = 'mens-shoes';
	} elseif ( $shoes && $women ) {
		$tile = 'womens-shoes';
	} elseif ( $slippers && $men ) {
		$tile = 'mens-slippers';
	} elseif ( $slippers && $women ) {
		$tile = 'womens-slippers';
	}
	if ( ! $tile ) {
		if ( 'uncategorized' !== $term->slug ) {
			WP_CLI::log( "SKIPPED   \"{$term->name}\": not one of the four shoe/slipper categories" );
		}
		continue;
	}
	// Same file name the theme looks for (it runs the name through sanitize_file_name, which drops the % of Greek slugs).
	copy( "$src/tile-$tile.webp", $dest . '/' . sanitize_file_name( 'category-' . $term->slug ) . '.webp' );
	$own = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	WP_CLI::log( "TILE      \"{$term->name}\" → $tile" . ( $own ? '  (note: it has its own thumbnail set, which is shown instead)' : '' ) );
	$done++;
}

WP_CLI::success( "$done category tile(s) and the homepage picture updated. Refresh the homepage (Ctrl + F5)." );
