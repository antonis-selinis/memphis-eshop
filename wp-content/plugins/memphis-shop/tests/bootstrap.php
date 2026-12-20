<?php
// Runs inside wp-env's tests-cli container, which sets WP_TESTS_DIR (/wordpress-phpunit).
$memphis_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/wordpress-phpunit';
require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $memphis_tests_dir . '/includes/functions.php';

tests_add_filter( 'muplugins_loaded', static function () {
	require WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';
	require WP_PLUGIN_DIR . '/memphis-shop/memphis-shop.php';
} );
tests_add_filter( 'setup_theme', static function () {
	WC_Install::install();
} );

require $memphis_tests_dir . '/includes/bootstrap.php';
