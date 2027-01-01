<?php
/**
 * Footer template.
 *
 * @package Parcelwise_Express
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</div><!-- #content -->

	<footer class="pxe-footer" role="contentinfo">
		<div class="pxe-container pxe-footer-top">
			<div class="pxe-footer-about">
				<div class="pxe-brand">
					<span class="pxe-mark" aria-hidden="true">
						<svg width="34" height="34" viewBox="0 0 48 48" role="img" focusable="false">
							<rect width="48" height="48" rx="13" fill="#16A34A"></rect>
							<path d="M24 10.5 36.5 17.5V30.5L24 37.5 11.5 30.5V17.5Z" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linejoin="round"></path>
							<path d="M11.5 17.5 24 24.5 36.5 17.5M24 24.5V37.5" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linejoin="round"></path>
						</svg>
					</span>
					<span class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></span>
				</div>
				<?php $parcelwise_express_tagline = get_bloginfo( 'description', 'display' ); ?>
				<p class="pxe-footer-tagline"><?php echo $parcelwise_express_tagline ? esc_html( $parcelwise_express_tagline ) : esc_html__( 'Fast, reliable delivery across Jamaica and beyond.', 'parcelwise-express' ); ?></p>
				<?php
				if ( is_active_sidebar( 'footer-1' ) ) {
					dynamic_sidebar( 'footer-1' );
				}
				?>
			</div>

			<div class="pxe-footer-col">
				<h3 class="widget-title"><?php esc_html_e( 'Menu', 'parcelwise-express' ); ?></h3>
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'pxe-footer-menu',
							'depth'          => 1,
						)
					);
				} elseif ( has_nav_menu( 'primary' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'pxe-footer-menu',
							'depth'          => 1,
						)
					);
				} elseif ( is_active_sidebar( 'footer-2' ) ) {
					dynamic_sidebar( 'footer-2' );
				}
				?>
			</div>

			<div class="pxe-footer-col">
				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<?php dynamic_sidebar( 'footer-3' ); ?>
				<?php else : ?>
					<h3 class="widget-title"><?php esc_html_e( 'Accepted payments', 'parcelwise-express' ); ?></h3>
					<ul class="pxe-pay">
						<li>Visa</li>
						<li>Mastercard</li>
						<li>PayPal</li>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<div class="pxe-footer-bottom pxe-container">
			<span>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> &middot; <?php esc_html_e( 'Designed and Developed by Tajé Pierre André Thomas', 'parcelwise-express' ); ?></span>
		</div>
	</footer>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
