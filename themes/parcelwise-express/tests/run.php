<?php
/**
 * Runs every tests/*-test.php file in its own PHP process and fails if any fails.
 *
 * Run: php tests/run.php   (or: composer test)
 */

$tests = glob( __DIR__ . '/*-test.php' );
sort( $tests );
$failed = 0;
foreach ( $tests as $test ) {
	echo '# ' . basename( $test ) . "\n";
	passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $test ), $code );
	if ( $code !== 0 ) {
		++$failed;
	}
}
echo $failed ? "{$failed} of " . count( $tests ) . " test files failed\n" : 'all ' . count( $tests ) . " test files passed\n";
exit( $failed ? 1 : 0 );
