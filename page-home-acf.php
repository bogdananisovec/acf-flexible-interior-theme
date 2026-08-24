<?php
/**
 * Template Name: ACF Главная
 * Template Post Type: page
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main page-home__main">
		<?php design_interera_render_home_sections(); ?>
	</main>

<?php
get_footer();
