<?php
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function __( $s, $d = null ) { return $s; }
require_once dirname( __DIR__, 2 ) . '/src/ModelViewer.php';
use Memphis\ModelViewer;

return array(
	'viewer html has model, controls and 3D button' => function () {
		$html = ModelViewer::build_html( 'https://x.test/a.glb', null, 'Παντόφλα' );
		memphis_assert_true( str_contains( $html, '<model-viewer' ), 'model-viewer tag' );
		memphis_assert_true( str_contains( $html, 'src="https://x.test/a.glb"' ), 'src' );
		memphis_assert_true( str_contains( $html, 'camera-controls' ), 'camera-controls' );
		memphis_assert_true( str_contains( $html, 'touch-action="pan-y"' ), 'touch-action' );
		memphis_assert_true( str_contains( $html, 'alt="Παντόφλα"' ), 'alt text' );
		memphis_assert_true( (bool) preg_match( '#<button[^>]*>.*Προβολή 3D.*</button>#s', $html ), '3D button' );
	},
	'viewer starts hidden' => function () {
		$html = ModelViewer::build_html( 'https://x.test/a.glb', null, 'a' );
		memphis_assert_true( (bool) preg_match( '#<model-viewer[^>]*hidden#', $html ), 'hidden until toggled' );
	},
	'ar modes always present' => function () {
		$html = ModelViewer::build_html( 'https://x.test/a.glb', null, 'a' );
		memphis_assert_true( str_contains( $html, 'ar ar-modes="webxr scene-viewer quick-look"' ), 'ar modes' );
	},
	'ios-src only with usdz' => function () {
		memphis_assert_true( ! str_contains( ModelViewer::build_html( 'https://x.test/a.glb', null, 'a' ), 'ios-src' ), 'no ios-src without usdz' );
		memphis_assert_true( str_contains( ModelViewer::build_html( 'https://x.test/a.glb', 'https://x.test/a.usdz', 'a' ), 'ios-src="https://x.test/a.usdz"' ), 'ios-src with usdz' );
	},
	'glb and usdz mimes added' => function () {
		$m = ModelViewer::upload_mimes( array( 'jpg' => 'image/jpeg' ) );
		memphis_assert_same( 'model/gltf-binary', $m['glb'] );
		memphis_assert_same( 'model/vnd.usdz+zip', $m['usdz'] );
		memphis_assert_same( 'image/jpeg', $m['jpg'] );
	},
);
