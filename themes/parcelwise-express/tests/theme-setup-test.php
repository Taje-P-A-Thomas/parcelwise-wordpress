<?php
/**
 * What functions.php sets up matches what the templates use:
 *  - every menu location (theme_location) and widget area (dynamic_sidebar)
 *    a template asks for is registered;
 *  - the theme's own stylesheet and menu script are loaded with the theme's
 *    version, and the menu script file exists;
 *  - the body classes and the fallback menu come out as expected.
 *
 * Loads functions.php with stand-in WordPress functions, so no WordPress
 * install is needed. Run: php tests/theme-setup-test.php
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t'] = array(
	'hooks'    => array(),
	'menus'    => array(),
	'sidebars' => array(),
	'styles'   => array(),
	'scripts'  => array(),
	'supports' => array(),
	'is'       => array(),
);

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['t']['hooks'][ $hook ][] = $callback;
}
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	add_action( $hook, $callback, $priority, $args );
}
function remove_action( ...$args ) {}
function apply_filters( $hook, $value, ...$args ) {
	return $value;
}
function __( $text, $domain = 'default' ) {
	return $text;
}
function esc_html__( $text, $domain = 'default' ) {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $url ) {
	return $url;
}
function home_url( $path = '/' ) {
	return 'https://example.test' . $path;
}
function get_template_directory() {
	return dirname( __DIR__ );
}
function get_template_directory_uri() {
	return 'https://example.test/wp-content/themes/theme';
}
function get_stylesheet_uri() {
	return get_template_directory_uri() . '/style.css';
}
function load_theme_textdomain( ...$args ) {}
function add_editor_style( ...$args ) {}
function add_theme_support( $feature, ...$args ) {
	$GLOBALS['t']['supports'][] = $feature;
}
function register_nav_menus( $menus ) {
	$GLOBALS['t']['menus'] = array_merge( $GLOBALS['t']['menus'], $menus );
}
function register_sidebar( $args ) {
	$GLOBALS['t']['sidebars'][] = $args['id'];
}
function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['t']['styles'][ $handle ] = array( $src, $ver );
}
function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $footer = false ) {
	$GLOBALS['t']['scripts'][ $handle ] = array( $src, $ver );
}
function get_option( $name, $fallback = false ) {
	return $fallback;
}
function comments_open() {
	return false;
}
function test_is( $name ) {
	return ! empty( $GLOBALS['t']['is'][ $name ] );
}
function is_front_page() {
	return test_is( 'is_front_page' );
}
function is_page( $page = '' ) {
	return test_is( 'is_page' );
}
function is_singular( $type = '' ) {
	return test_is( 'is_singular' );
}
function is_archive() {
	return test_is( 'is_archive' );
}
function is_home() {
	return test_is( 'is_home' );
}
function is_search() {
	return test_is( 'is_search' );
}

$fails = 0;
function check( $ok, $what ) {
	global $fails;
	echo ( $ok ? 'ok' : 'not ok' ) . " - {$what}\n";
	if ( ! $ok ) {
		++$fails;
	}
}

$root = dirname( __DIR__ );
require $root . '/functions.php';

foreach ( array( 'after_setup_theme', 'widgets_init', 'wp_enqueue_scripts' ) as $hook ) {
	foreach ( $GLOBALS['t']['hooks'][ $hook ] ?? array() as $cb ) {
		call_user_func( $cb );
	}
}

// Menu locations and widget areas used by the templates.
$used = array(
	'menus'    => array(),
	'sidebars' => array(),
);
foreach ( glob( $root . '/{,template-parts/}*.php', GLOB_BRACE ) as $file ) {
	$code = file_get_contents( $file );
	preg_match_all( "/'theme_location'\\s*=>\\s*'([a-z0-9_-]+)'/", $code, $m );
	$used['menus'] = array_merge( $used['menus'], $m[1] );
	preg_match_all( "/(?:dynamic_sidebar|is_active_sidebar)\\(\\s*'([a-z0-9_-]+)'/", $code, $m );
	$used['sidebars'] = array_merge( $used['sidebars'], $m[1] );
}
check( count( $used['menus'] ) > 0, 'the templates use menu locations' );
foreach ( array_unique( $used['menus'] ) as $loc ) {
	check( isset( $GLOBALS['t']['menus'][ $loc ] ), "menu location {$loc} is registered" );
}
foreach ( array_unique( $used['sidebars'] ) as $id ) {
	check( in_array( $id, $GLOBALS['t']['sidebars'], true ), "widget area {$id} is registered" );
}
foreach ( array( 'title-tag', 'custom-logo', 'post-thumbnails', 'html5', 'woocommerce' ) as $feature ) {
	check( in_array( $feature, $GLOBALS['t']['supports'], true ), "the theme supports {$feature}" );
}

// Styles and scripts.
preg_match( '/^\s*Version:\s*(\S+)/mi', file_get_contents( $root . '/style.css' ), $v );
$version = $v[1];
$own     = array_filter(
	$GLOBALS['t']['styles'],
	function ( $s ) {
		return get_stylesheet_uri() === $s[0];
	}
);
check( 1 === count( $own ) && $version === reset( $own )[1], "the theme's stylesheet loads with version {$version}" );
check( count( $GLOBALS['t']['scripts'] ) >= 1, 'the menu script is loaded' );
foreach ( $GLOBALS['t']['scripts'] as $handle => $s ) {
	$path = str_replace( get_template_directory_uri(), $root, $s[0] );
	check( file_exists( $path ) && $version === $s[1], "script {$handle} exists and loads with version {$version}" );
}

// Body classes: the front page gets the front class, an archive the archive class.
$filters = $GLOBALS['t']['hooks']['body_class'] ?? array();
check( 1 === count( $filters ), 'the theme adds body classes' );
$GLOBALS['t']['is'] = array( 'is_front_page' => true );
$front              = call_user_func( $filters[0], array( 'base' ) );
$GLOBALS['t']['is'] = array( 'is_search' => true );
$search             = call_user_func( $filters[0], array( 'base' ) );
check( 2 === count( $front ) && 'base' === $front[0] && preg_match( '/-front$/', $front[1] ), 'the front page gets one extra class ending in -front' );
check( 2 === count( $search ) && preg_match( '/-archive$/', $search[1] ), 'search results get the archive class' );

// The fallback menu links home.
$fallback = null;
foreach ( get_defined_functions()['user'] as $fn ) {
	if ( preg_match( '/_primary_menu_fallback$/', $fn ) ) {
		$fallback = $fn;
	}
}
ob_start();
call_user_func( $fallback );
check( false !== strpos( ob_get_clean(), 'href="https://example.test/"' ), 'the fallback menu links to the home page' );

exit( $fails ? 1 : 0 );
