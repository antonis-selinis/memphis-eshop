<?php
// Plain-PHP unit tests for logic that needs no WordPress. Run: php tests/unit/run.php
// Each *Test.php file returns array<string name, callable>. A test throws on failure.
define( 'ABSPATH', __DIR__ );
function memphis_assert_same( $expected, $actual, string $msg = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $msg . "\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) );
	}
}
function memphis_assert_true( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		throw new RuntimeException( $msg );
	}
}
$failed = 0; $passed = 0;
foreach ( glob( __DIR__ . '/*Test.php' ) as $file ) {
	foreach ( require $file as $name => $fn ) {
		try { $fn(); $passed++; echo "PASS $name\n"; }
		catch ( Throwable $e ) { $failed++; echo "FAIL $name: " . $e->getMessage() . "\n"; }
	}
}
echo "\n$passed passed, $failed failed\n";
exit( $failed ? 1 : 0 );
