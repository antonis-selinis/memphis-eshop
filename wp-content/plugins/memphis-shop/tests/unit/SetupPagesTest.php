<?php
require_once dirname( __DIR__, 2 ) . '/src/Setup.php';
use Memphis\Setup;

return array(
	'config lists the six shop pages with the footer slugs' => function () {
		$slugs = array_keys( Setup::load_config()['pages'] );
		memphis_assert_same( array( 'oroi-chrisis', 'politiki-aporritou', 'politiki-cookies', 'epistrofes', 'odigos-megethon', 'epikoinonia' ), $slugs );
	},
	'returns page states the 14-day withdrawal right' => function () {
		$page = Setup::load_config()['pages']['epistrofes'];
		memphis_assert_same( 'Επιστροφές & αλλαγές', $page['title'] );
		memphis_assert_true( str_contains( $page['content'], '14 ημερών' ), 'mentions 14 days' );
	},
	'terms page is the one WooCommerce asks customers to accept' => function () {
		memphis_assert_same( 'oroi-chrisis', Setup::load_config()['terms_page'] );
	},
);
