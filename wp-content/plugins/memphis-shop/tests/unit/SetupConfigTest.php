<?php
require_once dirname( __DIR__, 2 ) . '/src/Setup.php';
use Memphis\Setup;

return array(
	'config has the four categories in order' => function () {
		$c = Setup::load_config();
		memphis_assert_same( array( 'women', 'men', 'kids', 'classics' ), array_keys( $c['categories'] ) );
		memphis_assert_same( 'Γυναικεία', $c['categories']['women'] );
	},
	'config shipping methods in checkout order' => function () {
		$c = Setup::load_config();
		memphis_assert_same( array( 'ACS', 'ΕΛΤΑ Courier', 'Γενική Ταχυδρομική' ), $c['flat_rate_methods'] );
		memphis_assert_same( 'Παραλαβή από το κατάστημα', $c['pickup_title'] );
	},
	'config sizes are strings 28 to 46' => function () {
		$c = Setup::load_config();
		memphis_assert_same( array_map( 'strval', range( 28, 46 ) ), $c['sizes'] );
	},
	'load_config rejects a file missing a key' => function () {
		$tmp = tempnam( sys_get_temp_dir(), 'cfg' );
		file_put_contents( $tmp, json_encode( array( 'categories' => array() ) ) );
		try { Setup::load_config( $tmp ); } catch ( InvalidArgumentException $e ) {
			memphis_assert_true( str_contains( $e->getMessage(), 'sizes' ), 'message names the missing key' );
			return;
		}
		throw new RuntimeException( 'no exception' );
	},
);
