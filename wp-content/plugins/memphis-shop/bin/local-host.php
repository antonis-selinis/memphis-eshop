<?php
/**
 * LOCAL DEVELOPMENT ONLY - wp-env runs this after every start (see .wp-env.json, afterStart).
 * Makes the local site answer on whatever address it was opened with: localhost:8888 on this PC,
 * 192.168.137.1:8888 from a phone on the PC's hotspot, or the PC's LAN IP from another device.
 * wp-env writes WP_HOME / WP_SITEURL as fixed "http://localhost:8888"; this rewrites them in
 * wp-config.php as an expression. Never run this on the live shop.
 */
$memphis_expr = "'http://' . ( \$_SERVER['HTTP_HOST'] ?? 'localhost:8888' )";
foreach ( array( 'WP_HOME', 'WP_SITEURL' ) as $memphis_const ) {
	WP_CLI::runcommand( 'config set ' . $memphis_const . ' ' . escapeshellarg( $memphis_expr ) . ' --raw --quiet' );
}
WP_CLI::success( 'Local site now answers on any address it is opened with (e.g. http://192.168.137.1:8888 from the hotspot).' );
