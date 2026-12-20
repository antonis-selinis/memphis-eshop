<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * Demo products for local testing and the end-to-end tests: `wp memphis seed-demo`.
 * Never run on the live shop.
 */
final class Demo {

	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'memphis seed-demo', static function () {
				// WP-CLI's default 128 MB is not enough for WooCommerce plus resizing the demo pictures.
				ini_set( 'memory_limit', '512M' ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed
				self::seed();
				\WP_CLI::success( 'Demo products created.' );
			} );
		}
	}

	public static function seed(): void {
		foreach ( array( 'Μπεζ', 'Μπορντό' ) as $colour ) {
			if ( ! term_exists( $colour, 'pa_colour' ) ) {
				wp_insert_term( $colour, 'pa_colour' );
			}
		}
		$beige    = self::import_file( 'pantofla-test-mpez.jpg', 'Μπεζ παντόφλα με γούνινο γείσο' );
		$burgundy = self::import_file( 'pantofla-test-mpornto.jpg', 'Μπορντό παντόφλα με γούνινο γείσο' );
		self::variable_product( 'pantofla-test', 'Παντόφλα Test', 'women', null, array( 'Μπεζ' => $beige, 'Μπορντό' => $burgundy ) );
		$glb  = self::import_file( 'sample-cube.glb', '' );
		$rust = self::import_file( 'pantofla-3d.jpg', 'Κεραμιδί παντόφλα' );
		self::variable_product( 'pantofla-3d', 'Παντόφλα 3D', 'classics', $glb, array( 'Μπεζ' => $rust, 'Μπορντό' => $rust ) );
	}

	/** @param array<string,int> $images colour name => attachment ID; the first is the main photo */
	private static function variable_product( string $slug, string $title, string $category, ?int $glb, array $images ): void {
		$existing = get_page_by_path( $slug, OBJECT, 'product' );
		if ( $existing ) {
			wp_delete_post( $existing->ID, true );
		}
		$sizes   = array( '36', '37', '38', '39', '40', '41', '42', '43' );
		$colours = array( 'Μπεζ', 'Μπορντό' );

		$product = new \WC_Product_Variable();
		$product->set_name( $title );
		$product->set_slug( $slug );
		$product->set_status( 'publish' );
		$product->set_featured( true );
		$product->set_category_ids( array( get_term_by( 'slug', $category, 'product_cat' )->term_id ) );
		$attrs = array();
		foreach ( array( 'pa_size' => $sizes, 'pa_colour' => $colours ) as $tax => $values ) {
			$a = new \WC_Product_Attribute();
			$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
			$a->set_name( $tax );
			$a->set_options( array_map( fn( $v ) => get_term_by( 'name', $v, $tax )->term_id, $values ) );
			$a->set_visible( true );
			$a->set_variation( true );
			$attrs[] = $a;
		}
		$product->set_attributes( $attrs );
		$product->set_image_id( reset( $images ) );
		$product->set_gallery_image_ids( array_values( array_unique( array_slice( array_values( $images ), 1 ) ) ) );
		$id = $product->save();
		if ( $glb ) {
			update_post_meta( $id, ModelViewer::META_GLB, $glb );
		}

		foreach ( $colours as $colour ) {
			foreach ( $sizes as $size ) {
				$v = new \WC_Product_Variation();
				$v->set_parent_id( $id );
				$v->set_attributes( array(
					'pa_size'   => get_term_by( 'name', $size, 'pa_size' )->slug,
					'pa_colour' => get_term_by( 'name', $colour, 'pa_colour' )->slug,
				) );
				$v->set_regular_price( '24.90' );
				$v->set_image_id( $images[ $colour ] );
				$v->set_manage_stock( true );
				$v->set_stock_quantity( '40' === $size && 'Μπεζ' === $colour ? 0 : 5 );
				$v->save();
			}
		}
		\WC_Product_Variable::sync( $id );
	}

	private static function import_file( string $file, string $alt ): int {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( $file );
		copy( dirname( __DIR__ ) . '/demo/' . $file, $tmp );
		$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0 );
		if ( is_wp_error( $id ) ) {
			\WP_CLI::error( $file . ': ' . $id->get_error_message() );
		}
		if ( $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}
		return (int) $id;
	}
}
