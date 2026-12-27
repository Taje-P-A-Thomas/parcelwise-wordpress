<?php
/**
 * 404 template.
 *
 * @package Parcelwise_Express
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="pxe-main">
	<div class="pxe-container pxe-read" style="text-align:center;padding-block:40px;">
		<span class="pxe-eyebrow"><?php esc_html_e( 'Error 404', 'parcelwise-express' ); ?></span>
		<h1><?php esc_html_e( 'This page has wandered off.', 'parcelwise-express' ); ?></h1>
		<p><?php esc_html_e( 'The page you were looking for is not here. Try a search or head back home.', 'parcelwise-express' ); ?></p>
		<?php get_search_form(); ?>
		<p style="margin-top:1.4em;"><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'parcelwise-express' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
