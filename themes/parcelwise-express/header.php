<?php
/**
 * Header template.
 *
 * @package Parcelwise_Express
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'parcelwise-express' ); ?></a>

<div id="page">
	<header class="pxe-header" role="banner">
		<div class="pxe-container pxe-header-inner">
			<div class="pxe-brand">
				<a class="pxe-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="pxe-mark" aria-hidden="true">
						<svg width="40" height="40" viewBox="0 0 48 48" role="img" focusable="false">
							<rect width="48" height="48" rx="13" fill="#16A34A"></rect>
							<path d="M24 10.5 36.5 17.5V30.5L24 37.5 11.5 30.5V17.5Z" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linejoin="round"></path>
							<path d="M11.5 17.5 24 24.5 36.5 17.5M24 24.5V37.5" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linejoin="round"></path>
						</svg>
					</span>
					<span class="site-title"><?php bloginfo( 'name' ); ?></span>
				</a>
			</div>

			<button class="pxe-menu-toggle" aria-controls="pxe-primary-nav" aria-expanded="false">
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'parcelwise-express' ); ?></span>
				<span aria-hidden="true"></span>
			</button>

			<nav id="pxe-primary-nav" class="pxe-nav" role="navigation" aria-label="<?php esc_attr_e( 'Primary', 'parcelwise-express' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'pxe-menu',
						'fallback_cb'    => 'parcelwise_express_primary_menu_fallback',
						'depth'          => 2,
					)
				);
				?>
			</nav>

			<div class="pxe-header-actions">
				<button class="pxe-search-toggle" aria-controls="pxe-search-panel" aria-expanded="false" aria-label="<?php esc_attr_e( 'Search', 'parcelwise-express' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"></circle><line x1="16.5" y1="16.5" x2="21" y2="21" stroke="currentColor" stroke-width="2" stroke-linecap="round"></line></svg>
				</button>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<a class="pxe-header-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'parcelwise-express' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<div id="pxe-search-panel" class="pxe-search-panel" hidden>
			<div class="pxe-container"><?php get_search_form(); ?></div>
		</div>
	</header>

	<div id="content">
