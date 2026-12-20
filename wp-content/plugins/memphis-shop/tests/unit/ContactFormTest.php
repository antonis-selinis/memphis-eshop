<?php
// Contact form (theme inc/contact-form.php); stubs let it load without WordPress.
foreach ( array( 'add_action', 'add_filter', 'add_shortcode' ) as $f ) {
	if ( ! function_exists( $f ) ) { eval( "function $f( ...\$a ) {}" ); }
}
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'sanitize_textarea_field' ) ) { function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); } }
if ( ! function_exists( 'sanitize_email' ) ) { function sanitize_email( $s ) { return trim( (string) $s ); } }
if ( ! function_exists( 'is_email' ) ) { function is_email( $s ) { return false !== filter_var( $s, FILTER_VALIDATE_EMAIL ) ? $s : false; } }
require_once dirname( __DIR__, 4 ) . '/themes/memphis/inc/contact-form.php';

$ok = array( 'cf_name' => 'Μαρία', 'cf_email' => 'maria@example.com', 'cf_reason' => 'size', 'cf_message' => 'Τι νούμερο να πάρω;', 'cf_consent' => '1' );

return array(
	'contact reasons: Greek and English labels, "other" last' => function () {
		$r = memphis_cf_reasons();
		memphis_assert_same( array( 'el' => 'Νούμερο & μέγεθος', 'en' => 'Size & fit' ), $r['size'] );
		memphis_assert_same( 'other', array_key_last( $r ) );
	},
	'contact form: a complete message has no errors' => function () use ( $ok ) {
		memphis_assert_same( array(), memphis_cf_validate( $ok )['errors'] );
	},
	'contact form: missing name, bad email, no reason, no consent are each reported' => function () use ( $ok ) {
		$e = memphis_cf_validate( array_merge( $ok, array( 'cf_name' => ' ', 'cf_email' => 'maria@', 'cf_reason' => 'hack', 'cf_consent' => '' ) ) )['errors'];
		memphis_assert_same( array( 'cf_name', 'cf_email', 'cf_reason', 'cf_consent' ), array_keys( $e ) );
	},
	'contact form: a message that is too short is refused' => function () use ( $ok ) {
		memphis_assert_true( isset( memphis_cf_validate( array_merge( $ok, array( 'cf_message' => 'γεια' ) ) )['errors']['cf_message'] ), 'short message accepted' );
	},
	'contact form: order number only for order and return reasons' => function () use ( $ok ) {
		memphis_assert_same( '1234', memphis_cf_validate( array_merge( $ok, array( 'cf_reason' => 'order', 'cf_order' => '#1234' ) ) )['data']['order'] );
		memphis_assert_same( '', memphis_cf_validate( array_merge( $ok, array( 'cf_order' => '1234' ) ) )['data']['order'] );
	},
	'contact form: e-mail to the shop names the reason in the subject' => function () use ( $ok ) {
		$m = memphis_cf_mail( memphis_cf_validate( $ok )['data'] );
		memphis_assert_same( '[Memphis] Νούμερο & μέγεθος — Μαρία', $m['subject'] );
		memphis_assert_true( false !== strpos( $m['body'], 'Τι νούμερο να πάρω;' ) && false !== strpos( $m['body'], 'maria@example.com' ), 'body missing details' );
		memphis_assert_same( 'Reply-To: Μαρία <maria@example.com>', $m['headers'][0] );
	},
	'contact form: line breaks cannot be smuggled into the e-mail headers' => function () use ( $ok ) {
		$m = memphis_cf_mail( memphis_cf_validate( array_merge( $ok, array( 'cf_name' => "Eve\r\nBcc: x@y.z" ) ) )['data'] );
		memphis_assert_true( false === strpos( $m['headers'][0], "\n" ) && false === strpos( $m['subject'], "\n" ), 'newline in header' );
	},
);
