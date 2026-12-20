<?php
/**
 * Local testing only: when the site is opened from another device by the computer's address
 * (e.g. http://192.168.1.5:8888), rewrite links and pictures from localhost:8888 to that address.
 * Has no effect on the real website, which is never on localhost.
 */
defined( 'ABSPATH' ) || exit;
add_action( 'template_redirect', static function () {
$host = $_SERVER['HTTP_HOST'] ?? '';
if ( 'localhost:8888' === $host || ! preg_match( '/^(\d{1,3}\.){3}\d{1,3}:8888$/', $host ) ) {
return;
}
ob_start( static fn( $html ) => str_replace(
array( 'http://localhost:8888', 'http:\/\/localhost:8888' ),
array( 'http://' . $host, 'http:\/\/' . $host ),
$html
) );
}, 0 );
