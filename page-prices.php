<?php
/**
 * Template Name: Цены дизайна интерьера
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main page-prices__main">
		<?php
		while ( have_posts() ) :
			the_post();

			design_interera_render_flexible_sections( 'page_sections', 'page-prices' );

		endwhile;
		?>
	</main>

<?php
get_footer();
