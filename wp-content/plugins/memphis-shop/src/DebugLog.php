<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * LOCAL DEVELOPMENT ONLY (does nothing unless WP_ENVIRONMENT_TYPE is "local").
 * Writes wp-content/uploads/memphis-debug.log: every outgoing HTTP request WordPress makes
 * (time, URL, result) and, per page, how long each loading stage took. Used to find slow pages.
 */
final class DebugLog {

	private static array $start = array();
	private static array $marks = array();

	public static function register(): void {
		if ( ! function_exists( 'wp_get_environment_type' ) || 'local' !== wp_get_environment_type() ) {
			return;
		}
		self::$marks['plugins_loaded'] = timer_float();
		foreach ( array( 'init', 'wp_loaded', 'template_redirect', 'wp_head', 'wp_footer' ) as $hook ) {
			add_action( $hook, static function () use ( $hook ) { self::$marks[ $hook ] = timer_float(); }, PHP_INT_MAX );
		}
		add_filter( 'pre_http_request', static function ( $pre, $args, $url ) {
			self::$start[ $url ] = microtime( true );
			return $pre;
		}, 1, 3 );
		add_action( 'http_api_debug', static function ( $response, $context, $class, $args, $url ) {
			$took   = isset( self::$start[ $url ] ) ? microtime( true ) - self::$start[ $url ] : -1;
			$result = is_wp_error( $response ) ? 'ERROR ' . $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $response );
			self::write( sprintf( '  outgoing %.2fs %s -> %s', $took, $url, $result ) );
		}, 10, 5 );
		add_action( 'shutdown', static function () {
			if ( defined( 'WP_CLI' ) && WP_CLI ) {
				return;
			}
			$stages = array();
			foreach ( self::$marks as $hook => $t ) {
				$stages[] = sprintf( '%s %.2f', $hook, $t );
			}
			self::write( sprintf( 'page %.2fs %s | %s', timer_float(), $_SERVER['REQUEST_URI'] ?? '', implode( ', ', $stages ) ) );
		} );
	}

	private static function write( string $line ): void {
		@file_put_contents( WP_CONTENT_DIR . '/uploads/memphis-debug.log', gmdate( 'H:i:s ' ) . $line . "\n", FILE_APPEND );
	}
}
