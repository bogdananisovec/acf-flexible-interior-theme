<?php
/**
 * Template Name: Портфолио
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main page-portfolio__main">
		<?php
		while ( have_posts() ) :
			the_post();

			design_interera_render_flexible_sections( 'page_sections', 'page-portfolio' );

		endwhile;
		?>
	</main>

<?php
get_footer();
