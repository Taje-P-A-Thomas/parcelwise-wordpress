<?php
/**
 * The dashboard "at a glance" widget: every list it counts is well formed, each group has a
 * colour that means what it says (green done, amber waiting, grey closed; never red), and the
 * colour pills are the AA-contrast pairs.
 *
 * Run: php tests/at-a-glance-test.php
 */

define( 'ABSPATH', __DIR__ );

/** Stand-in for WordPress's add_action: the file only registers hooks when loaded. */
function add_action() {}

$files = glob( dirname( __DIR__ ) . '/mu-plugins/*-at-a-glance.php' );
if ( 1 !== count( $files ) ) {
	fwrite( STDERR, "expected one mu-plugins/*-at-a-glance.php\n" );
	exit( 1 );
}
require $files[0];
$prefix = str_replace( array( '-at-a-glance.php', '-' ), array( '', '_' ), basename( $files[0] ) );

$failed = array();
$count  = 0;
$check  = function ( $label, $ok ) use ( &$failed, &$count ) {
	++$count;
	if ( ! $ok ) {
		$failed[] = $label;
	}
};

$lists = call_user_func( $prefix . '_glance_lists' );
$check( 'there is at least one list', is_array( $lists ) && count( $lists ) > 0 );
foreach ( $lists as $i => $board ) {
	$check( "list {$i} has a post type", ! empty( $board['post_type'] ) && is_string( $board['post_type'] ) );
	$check( "list {$i} has a label", ! empty( $board['label'] ) );
	$check( "list {$i} says where its status lives", isset( $board['meta'] ) && is_string( $board['meta'] ) );
	$check( "list {$i} counts some post statuses", ! empty( $board['statuses'] ) && is_array( $board['statuses'] ) );
	foreach ( $board['groups'] as $j => $group ) {
		$check( "list {$i} group {$j} has a label", ! empty( $group['label'] ) );
		$check( "list {$i} group {$j} colour means something", in_array( $group['tone'], array( 'success', 'pending', 'neutral' ), true ) );
		$check( "list {$i} group {$j} has statuses", ! empty( $group['values'] ) && is_array( $group['values'] ) );
		if ( '' === $board['meta'] ) {
			$check( "list {$i} group {$j} statuses are counted", ! array_diff( $group['values'], $board['statuses'] ) );
		}
	}
}
$pill = $prefix . '_glance_pill';
$check( 'green pill', false !== strpos( $pill( 'success' ), '#d1e7dd;color:#0f5132' ) );
$check( 'amber pill', false !== strpos( $pill( 'pending' ), '#fff3cd;color:#664d03' ) );
$check( 'grey pill', false !== strpos( $pill( 'neutral' ), '#e9ecef;color:#41464b' ) );
$check( 'unknown colour falls back to grey', false !== strpos( $pill( 'red' ), '#e9ecef' ) );

if ( $failed ) {
	fwrite( STDERR, 'not ok - ' . implode( "\nnot ok - ", $failed ) . "\n" );
	exit( 1 );
}
echo "ok - all {$count} dashboard widget checks hold\n";
