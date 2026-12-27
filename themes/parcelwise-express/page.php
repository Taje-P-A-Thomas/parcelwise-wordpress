<?php
/**
 * Page template.
 *
 * @package Parcelwise_Express
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="pxe-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'pxe-page-article' ); ?>>
			<div class="entry-content">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<div class="pxe-container page-links">' . esc_html__( 'Pages:', 'parcelwise-express' ),
				'after'  => '</div>',
			)
		);
		?>
			</div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			echo '<div class="pxe-container">';
			comments_template();
			echo '</div>';
		}
	endwhile;
	?>
</main>
<?php
get_footer();
