<?php
use Memphis\ModelViewer;

class ModelViewerIntegrationTest extends WP_UnitTestCase {

	public function test_glb_upload_allowed(): void {
		$mimes = get_allowed_mime_types( self::factory()->user->create_and_get( array( 'role' => 'administrator' ) ) );
		$this->assertSame( 'model/gltf-binary', $mimes['glb'] );
		$this->assertSame( 'model/vnd.usdz+zip', $mimes['usdz'] );
	}

	public function test_render_empty_without_model(): void {
		$product = new WC_Product_Simple();
		$product->save();
		$this->assertSame( '', ModelViewer::render( $product->get_id() ) );
		$this->assertFalse( wp_script_is( 'memphis-model-viewer', 'enqueued' ) );
	}

	public function test_render_with_model(): void {
		$product = new WC_Product_Simple();
		$product->save();
		$attachment = self::factory()->attachment->create( array( 'post_mime_type' => 'model/gltf-binary', 'file' => 'cube.glb' ) );
		update_post_meta( $product->get_id(), ModelViewer::META_GLB, $attachment );
		$html = ModelViewer::render( $product->get_id() );
		$this->assertStringContainsString( '<model-viewer', $html );
		$this->assertStringContainsString( 'cube.glb', $html );
		$this->assertTrue( wp_script_is( 'memphis-model-viewer', 'enqueued' ) );
	}
}
