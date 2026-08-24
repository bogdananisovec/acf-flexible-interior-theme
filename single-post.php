<?php
/**
 * Template for displaying article posts.
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main">

		<?php
		while ( have_posts() ) :
			the_post();

			$article_sections = function_exists( 'get_field' ) ? get_field( 'article_sections' ) : array();

			if ( is_array( $article_sections ) && $article_sections ) {
				design_interera_render_flexible_sections( 'article_sections', 'page-article' );
			} else {
				get_template_part( 'template-parts/content', get_post_type() );
			}
		endwhile;
		?>

	</main><!-- #main -->

<?php
get_footer();
