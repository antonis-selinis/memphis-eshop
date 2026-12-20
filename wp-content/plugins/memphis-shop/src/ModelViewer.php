<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * 3D view for products that have a scanned model.
 * Meta `_memphis_model_glb` (attachment ID, required) and `_memphis_model_usdz` (attachment ID, optional, iPhone AR).
 */
final class ModelViewer {

	public const META_GLB  = '_memphis_model_glb';
	public const META_USDZ = '_memphis_model_usdz';

	public static function register(): void {
		add_filter( 'upload_mimes', array( self::class, 'upload_mimes' ) );
		add_filter( 'wp_check_filetype_and_ext', array( self::class, 'check_filetype' ), 10, 3 );
		add_action( 'woocommerce_before_single_product_summary', array( self::class, 'output' ), 25 );
		add_action( 'woocommerce_product_options_general_product_data', array( self::class, 'admin_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save_fields' ) );
	}

	public static function upload_mimes( array $mimes ): array {
		$mimes['glb']  = 'model/gltf-binary';
		$mimes['usdz'] = 'model/vnd.usdz+zip';
		return $mimes;
	}

	/** WordPress sniffs file contents; .glb/.usdz have no sniffable type, so trust the extension for these two only. */
	public static function check_filetype( $data, $file, $filename ) {
		$ext = strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		if ( 'glb' === $ext || 'usdz' === $ext ) {
			$mimes = self::upload_mimes( array() );
			return array( 'ext' => $ext, 'type' => $mimes[ $ext ], 'proper_filename' => false );
		}
		return $data;
	}

	public static function has_model( int $product_id ): bool {
		return (bool) self::glb_url( $product_id );
	}

	public static function render( int $product_id ): string {
		$glb = self::glb_url( $product_id );
		if ( ! $glb ) {
			return '';
		}
		$usdz_id = (int) get_post_meta( $product_id, self::META_USDZ, true );
		$usdz    = $usdz_id ? wp_get_attachment_url( $usdz_id ) : null;
		self::enqueue();
		return self::build_html( $glb, $usdz ?: null, get_the_title( $product_id ) );
	}

	public static function build_html( string $glb_url, ?string $usdz_url, string $alt ): string {
		$ios  = $usdz_url ? ' ios-src="' . esc_url( $usdz_url ) . '"' : '';
		$html = '<div class="memphis-3d">';
		$html .= '<button type="button" class="memphis-3d__toggle" aria-pressed="false" data-label-photos="' . esc_attr( __( 'Φωτογραφίες', 'memphis' ) ) . '" data-label-3d="' . esc_attr( __( 'Προβολή 3D', 'memphis' ) ) . '">' . esc_html( __( 'Προβολή 3D', 'memphis' ) ) . '</button>';
		$html .= '<model-viewer class="memphis-3d__viewer" hidden src="' . esc_url( $glb_url ) . '"' . $ios . ' alt="' . esc_attr( $alt ) . '" camera-controls touch-action="pan-y" ar ar-modes="webxr scene-viewer quick-look" shadow-intensity="1">';
		$html .= '<button slot="ar-button" class="memphis-3d__ar">' . esc_html( __( 'Δείτε την στον χώρο σας', 'memphis' ) ) . '</button>';
		$html .= '</model-viewer></div>';
		return $html;
	}

	public static function output(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			echo self::render( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in build_html.
		}
	}

	private static function glb_url( int $product_id ): ?string {
		$id = (int) get_post_meta( $product_id, self::META_GLB, true );
		$url = $id ? wp_get_attachment_url( $id ) : false;
		return $url ?: null;
	}

	private static function enqueue(): void {
		wp_enqueue_script( 'memphis-model-viewer', MEMPHIS_SHOP_URL . 'assets/vendor/model-viewer.min.js', array(), '4', array( 'in_footer' => true ) );
		wp_script_add_data( 'memphis-model-viewer', 'type', 'module' );
		wp_enqueue_script( 'memphis-model-viewer-toggle', MEMPHIS_SHOP_URL . 'assets/model-viewer-toggle.js', array(), '1', array( 'in_footer' => true ) );
	}

	public static function admin_fields(): void {
		global $post;
		echo '<div class="options_group">';
		foreach ( array( self::META_GLB => __( 'Μοντέλο 3D (.glb)', 'memphis' ), self::META_USDZ => __( 'Μοντέλο για iPhone AR (.usdz, προαιρετικό)', 'memphis' ) ) as $key => $label ) {
			woocommerce_wp_text_input( array(
				'id'          => $key,
				'label'       => $label,
				'type'        => 'number',
				'value'       => get_post_meta( $post->ID, $key, true ),
				'desc_tip'    => true,
				'description' => __( 'ID του αρχείου στη Βιβλιοθήκη πολυμέσων.', 'memphis' ),
			) );
		}
		echo '</div>';
	}

	public static function save_fields( \WC_Product $product ): void {
		foreach ( array( self::META_GLB, self::META_USDZ ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies the product form nonce.
			$value = isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0;
			$value ? $product->update_meta_data( $key, $value ) : $product->delete_meta_data( $key );
		}
	}
}
