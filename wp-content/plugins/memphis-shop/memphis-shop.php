<?php
/**
 * Plugin Name: Memphis Shop
 * Description: Shop behaviour for Memphis Slippers: setup command, payment rules, 3D viewer, variation buttons.
 * Version: 0.1.0
 * Requires PHP: 8.2
 * Text Domain: memphis
 */

defined( 'ABSPATH' ) || exit;

define( 'MEMPHIS_SHOP_DIR', __DIR__ );
define( 'MEMPHIS_SHOP_URL', plugin_dir_url( __FILE__ ) );

foreach ( glob( __DIR__ . '/src/*.php' ) as $memphis_file ) {
	require_once $memphis_file;
}

add_action( 'plugins_loaded', static function () {
	load_plugin_textdomain( 'memphis', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	foreach ( array( 'DebugLog', 'Setup', 'Demo', 'PaymentRules', 'ModelViewer', 'VariationButtons' ) as $memphis_class ) {
		$fqcn = 'Memphis\\' . $memphis_class;
		if ( class_exists( $fqcn ) && method_exists( $fqcn, 'register' ) ) {
			$fqcn::register();
		}
	}
} );
