<?php
/**
 * Front page template.
 *
 * Renders a static front page's content full-width so page-builder
 * sections (GenerateBlocks) display edge to edge. Falls back to the
 * latest-posts loop when the front page is set to show posts.
 *
 * @package Parcelwise_Express
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( 'posts' === get_option( 'show_on_front' ) ) {
	get_template_part( 'index' );
	get_footer();
	return;
}
?>
<main id="content-main" class="pxe-front-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'pxe-front-article' ); ?>>
			<div class="entry-content">
		<?php the_content(); ?>
			</div>
		</article>
		<?php
	endwhile;
	?>
</main>
<?php
get_footer();
