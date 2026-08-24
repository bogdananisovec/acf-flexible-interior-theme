<?php
/**
 * Archive template for design objects.
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main objects-archive">
		<section class="objects objects-archive__section">
			<div class="container">
				<div class="objects__wrapper">
					<header class="objects__intro">
						<?php the_archive_title( '<h1 class="objects__title">', '</h1>' ); ?>
						<?php the_archive_description( '<div class="objects__text">', '</div>' ); ?>
					</header>

					<?php if ( have_posts() ) : ?>
						<div class="objects__items">
							<?php
							while ( have_posts() ) :
								the_post();

								design_interera_home_the_object_card( get_post() );
							endwhile;
							?>
						</div>

						<?php the_posts_navigation(); ?>
					<?php else : ?>
						<?php get_template_part( 'template-parts/content', 'none' ); ?>
					<?php endif; ?>
				</div>
			</div>
		</section>
	</main>

<?php
get_footer();
