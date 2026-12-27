<?php
/**
 * The theme's own files hang together:
 *  - style.css has the theme header, and its Version matches the version
 *    constant in functions.php (which busts browser caches on update);
 *  - every file the code loads or links by path exists (require/include,
 *    get_template_directory(_uri)() . '/...', the theme's *_DIR / *_URI
 *    constants, add_editor_style() and get_template_part());
 *  - theme.json is valid, and every block opened in a template, template
 *    part or pattern is closed, and every template part it uses exists.
 *
 * Run: php tests/theme-files-test.php
 */

$root    = dirname( __DIR__ );
$skip    = '#/(vendor|tests|node_modules|dist)/#';
$fails   = array();
$checked = 0;

function theme_files_fail( $msg ) {
	$GLOBALS['fails'][] = $msg;
}

// 1. Theme header and version.
$style = (string) file_get_contents( $root . '/style.css' );
if ( ! preg_match( '/^\s*Theme Name:\s*(.+)$/mi', $style ) ) {
	theme_files_fail( 'style.css has no "Theme Name:" header' );
}
if ( ! preg_match( '/^\s*Version:\s*([0-9][0-9.]*)\s*$/mi', $style, $m ) ) {
	theme_files_fail( 'style.css has no "Version:" header' );
} else {
	$version   = $m[1];
	$functions = (string) file_get_contents( $root . '/functions.php' );
	if ( preg_match( "/define\\(\\s*'[A-Z_]+_VERSION',\\s*'([^']+)'\\s*\\)/", $functions, $c ) ) {
		++$checked;
		if ( $c[1] !== $version ) {
			theme_files_fail( "style.css says version {$version} but functions.php says {$c[1]}" );
		}
	}
}
if ( ! file_exists( $root . '/functions.php' ) ) {
	theme_files_fail( 'functions.php is missing' );
}
if ( ! file_exists( $root . '/index.php' ) && ! file_exists( $root . '/templates/index.html' ) ) {
	theme_files_fail( 'the theme has neither index.php nor templates/index.html' );
}

// 2. Files referenced by path.
$patterns = array(
	// require/include __DIR__ . '/x' (relative to the file) or THEME_DIR . '/x' (relative to the theme).
	"#\\b(?:require|include)(?:_once)?\\s*\\(?\\s*(__DIR__|[A-Z_]+_DIR)\\s*\\.\\s*'([^']+)'#",
	// get_template_directory() . '/x', get_template_directory_uri() . '/x', THEME_URI . '/x'.
	"#(get_template_directory(?:_uri)?\\(\\s*\\)|get_stylesheet_directory(?:_uri)?\\(\\s*\\)|[A-Z_]+_(?:URI|DIR))\\s*\\.\\s*'(/[^'?]+\\.[a-z0-9]+)'#",
	// add_editor_style( 'x' ).
	"#add_editor_style\\(\\s*()'([^']+)'#",
);
$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $files as $file ) {
	$path = $file->getPathname();
	$rel  = substr( $path, strlen( $root ) + 1 );
	if ( substr( $path, -4 ) !== '.php' || preg_match( $skip, '/' . $rel ) ) {
		continue;
	}
	$code = (string) file_get_contents( $path );
	foreach ( $patterns as $re ) {
		if ( ! preg_match_all( $re, $code, $found, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $found as $m ) {
			$target = ( '__DIR__' === $m[1] ? dirname( $path ) : $root ) . '/' . ltrim( $m[2], '/' );
			++$checked;
			if ( ! file_exists( $target ) ) {
				theme_files_fail( "{$rel} refers to {$m[2]}, which does not exist" );
			}
		}
	}
	if ( preg_match_all( "#get_template_part\\(\\s*'([^']+)'(?:\\s*,\\s*'([^']+)')?#", $code, $found, PREG_SET_ORDER ) ) {
		foreach ( $found as $m ) {
			++$checked;
			$base = $root . '/' . $m[1];
			if ( ! file_exists( $base . '.php' ) && ! ( isset( $m[2] ) && file_exists( $base . '-' . $m[2] . '.php' ) ) ) {
				theme_files_fail( "{$rel} loads template part {$m[1]}, which does not exist" );
			}
		}
	}
}

// 3. theme.json, and the block markup in templates, template parts and patterns.
if ( file_exists( $root . '/theme.json' ) ) {
	++$checked;
	if ( ! is_array( json_decode( (string) file_get_contents( $root . '/theme.json' ), true ) ) ) {
		theme_files_fail( 'theme.json is not valid JSON' );
	}
}
$markup = array_merge( (array) glob( $root . '/templates/*.html' ), (array) glob( $root . '/parts/*.html' ), (array) glob( $root . '/patterns/*.php' ) );
foreach ( $markup as $tpl ) {
	++$checked;
	$name  = basename( dirname( $tpl ) ) . '/' . basename( $tpl );
	$html  = (string) file_get_contents( $tpl );
	$stack = array();
	preg_match_all( '#<!--\s+(/?)wp:([a-z0-9/-]+)(\s+\{.*?\})?\s*(/?)-->#s', $html, $found, PREG_SET_ORDER );
	foreach ( $found as $m ) {
		if ( '/' === $m[4] ) {
			continue; // A self-closing block.
		}
		if ( '' === $m[1] ) {
			$stack[] = $m[2];
		} elseif ( end( $stack ) === $m[2] ) {
			array_pop( $stack );
		} else {
			theme_files_fail( "{$name} closes wp:{$m[2]} where wp:" . end( $stack ) . ' is open' );
			break;
		}
	}
	if ( $stack ) {
		theme_files_fail( "{$name} leaves wp:" . implode( ', wp:', $stack ) . ' open' );
	}
	if ( preg_match_all( '#<!-- wp:template-part \{"slug":"([a-z0-9-]+)"#', $html, $parts ) ) {
		foreach ( $parts[1] as $slug ) {
			if ( ! file_exists( $root . '/parts/' . $slug . '.html' ) ) {
				theme_files_fail( "{$name} uses template part {$slug}, which does not exist" );
			}
		}
	}
}

if ( $fails ) {
	fwrite( STDERR, "Problems:\n  " . implode( "\n  ", $fails ) . "\n" );
	exit( 1 );
}
echo "ok - theme header, version and all {$checked} files referenced by path check out\n";
