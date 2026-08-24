<?php
/**
 * The template for displaying all pages
 *
 * This is the template that displays all pages by default.
 * Please note that this is the WordPress construct of pages
 * and that other 'pages' on your WordPress site may use a
 * different template.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package design-interera
 */

get_header();

$has_home_sections = function_exists( 'design_interera_page_has_flexible_rows' ) && design_interera_page_has_flexible_rows( 'home_sections' );
$has_page_sections = function_exists( 'design_interera_page_has_flexible_rows' ) && design_interera_page_has_flexible_rows( 'page_sections' );
$main_classes      = $has_home_sections ? 'site-main page-home__main' : 'site-main';
?>

	<main id="primary" class="<?php echo esc_attr( $main_classes ); ?>">

		<?php
		while ( have_posts() ) :
			the_post();

			if ( $has_home_sections && function_exists( 'design_interera_render_home_sections' ) ) {
				design_interera_render_home_sections();
			} elseif ( $has_page_sections && function_exists( 'design_interera_render_flexible_sections' ) ) {
				design_interera_render_flexible_sections();
			} else {
				get_template_part( 'template-parts/content', 'page' );
			}

		endwhile; // End of the loop.
		?>

	</main><!-- #main -->

<?php
get_footer();
