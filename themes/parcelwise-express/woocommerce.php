<?php
/**
 * WooCommerce wrapper template.
 *
 * Used for all WooCommerce pages (shop, cart, checkout, product, account).
 * The content wrappers are added via hooks in functions.php, so this just
 * frames the page with the site header and footer.
 *
 * @package Parcelwise_Express
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

woocommerce_content();

get_footer();
