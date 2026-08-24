<?php
/**
 * Template Name: Дизайн помещений
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main page-design-rooms__main">
		<?php
		while ( have_posts() ) :
			the_post();

			design_interera_render_flexible_sections( 'page_sections', 'page-design-rooms' );

		endwhile;
		?>
	</main>

<?php
get_footer();
