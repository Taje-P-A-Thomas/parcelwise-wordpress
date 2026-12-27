<?php
/**
 * Every PHP file of the site code must stop at once when it is opened
 * directly (outside WordPress), so a visitor who guesses its address sees
 * nothing and nothing runs.
 *
 * Run: php tests/direct-access-test.php
 */

$root    = dirname( __DIR__ );
$skip    = '#/(vendor|tests|node_modules|ipsum|neve|patterns)/#';
$checked = 0;
$failed  = array();

$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $files as $file ) {
	$path = $file->getPathname();
	$rel  = substr( $path, strlen( $root ) );
	if ( substr( $path, -4 ) !== '.php' || preg_match( $skip, $rel ) ) {
		continue;
	}
	$cmd    = escapeshellarg( PHP_BINARY ) . ' -n ' . escapeshellarg( $path ) . ' 2>&1';
	$output = array();
	exec( $cmd, $output, $code );
	++$checked;
	if ( $code !== 0 || trim( implode( "\n", $output ) ) !== '' ) {
		$failed[] = ltrim( $rel, '/' ) . ' (exit ' . $code . '): ' . substr( implode( ' ', $output ), 0, 160 );
	}
}

if ( $checked === 0 ) {
	fwrite( STDERR, "No PHP files found.\n" );
	exit( 1 );
}
if ( $failed ) {
	fwrite( STDERR, "These files run when opened directly:\n  " . implode( "\n  ", $failed ) . "\n" );
	exit( 1 );
}
echo "ok - {$checked} PHP files stop when opened directly\n";
