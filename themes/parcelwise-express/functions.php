<?php
/**
 * Parcelwise Express functions and definitions.
 *
 * A bespoke theme base for Parcelwise Couriers. Standards-compliant so every
 * plugin (the Parcelwise hub, WooCommerce if present, GenerateBlocks, etc.)
 * keeps working: it fires wp_head()/wp_footer(), renders the_content(),
 * registers menus and widget areas, and adds WooCommerce support.
 *
 * @package Parcelwise_Express
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PARCELWISE_EXPRESS_VERSION', '1.0.3' );

if ( ! function_exists( 'parcelwise_express_setup' ) ) :
	function parcelwise_express_setup() {
		load_theme_textdomain( 'parcelwise-express', get_template_directory() . '/languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 360,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);
		add_theme_support( 'customize-selective-refresh-widgets' );

		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );

		// WooCommerce (harmless if the plugin is not active).
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'primary' => __( 'Primary Menu', 'parcelwise-express' ),
				'footer'  => __( 'Footer Menu', 'parcelwise-express' ),
			)
		);

		add_editor_style( 'style.css' );
	}
endif;
add_action( 'after_setup_theme', 'parcelwise_express_setup' );

function parcelwise_express_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'parcelwise_express_content_width', 1180 );
}
add_action( 'after_setup_theme', 'parcelwise_express_content_width', 0 );

/**
 * Widget areas.
 */
function parcelwise_express_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'parcelwise-express' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Blog sidebar.', 'parcelwise-express' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);
	for ( $i = 1; $i <= 3; $i++ ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'Footer %d', 'parcelwise-express' ), $i ),
				'id'            => 'footer-' . $i,
				'description'   => __( 'Footer widget column.', 'parcelwise-express' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h3 class="widget-title">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'parcelwise_express_widgets_init' );

/**
 * Enqueue styles and scripts.
 */
function parcelwise_express_assets() {
	// Google Fonts: Poppins (display) + Inter (body) — matches the brand plugin.
	// phpcs:disable WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URLs carry no version; adding ?ver would only defeat caching.
	wp_enqueue_style(
		'parcelwise-express-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap',
		array(),
		null
	);
	// phpcs:enable WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'parcelwise-express-style', get_stylesheet_uri(), array(), PARCELWISE_EXPRESS_VERSION );

	wp_enqueue_script(
		'parcelwise-express-nav',
		get_template_directory_uri() . '/assets/navigation.js',
		array(),
		PARCELWISE_EXPRESS_VERSION,
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'parcelwise_express_assets' );

/**
 * Inline SVG favicon (green parcel cube) — no media upload needed.
 */
function parcelwise_express_favicon() {
	if ( function_exists( 'get_site_icon_url' ) && get_site_icon_url() ) {
		return;
	} // respect a Site Icon if one is set.
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">'
	. '<rect width="48" height="48" rx="12" fill="#16A34A"/>'
	. '<path d="M24 10.5 36.5 17.5V30.5L24 37.5 11.5 30.5V17.5Z" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linejoin="round"/>'
	. '<path d="M11.5 17.5 24 24.5 36.5 17.5M24 24.5V37.5" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linejoin="round"/>'
	. '</svg>';
	echo '<link rel="icon" href="data:image/svg+xml,' . rawurlencode( $svg ) . '">' . "\n";
}
add_action( 'wp_head', 'parcelwise_express_favicon', 2 );

/**
 * WooCommerce: swap the default content wrappers for the theme's container.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

function parcelwise_express_wc_wrapper_start() {
	echo '<div class="pxe-main"><div class="pxe-container"><main id="main" class="site-main pxe-woocommerce">';
}
add_action( 'woocommerce_before_main_content', 'parcelwise_express_wc_wrapper_start', 10 );

function parcelwise_express_wc_wrapper_end() {
	echo '</main></div></div>';
}
add_action( 'woocommerce_after_main_content', 'parcelwise_express_wc_wrapper_end', 10 );

/**
 * Fallback menu when no primary menu is assigned.
 */
function parcelwise_express_primary_menu_fallback() {
	echo '<ul><li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'parcelwise-express' ) . '</a></li></ul>';
}

/**
 * Body classes keyed to template.
 */
function parcelwise_express_body_classes( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'pxe-front';
	}
	if ( is_page() ) {
		$classes[] = 'pxe-page';
	}
	if ( is_singular( 'post' ) ) {
		$classes[] = 'pxe-single';
	}
	if ( is_archive() || is_home() || is_search() ) {
		$classes[] = 'pxe-archive';
	}
	return $classes;
}
add_filter( 'body_class', 'parcelwise_express_body_classes' );
