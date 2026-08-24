<?php
/**
 * Archive template for client reviews.
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main reviews-archive">
		<section class="reviews reviews-archive__section">
			<div class="container">
				<div class="reviews__wrapper">
					<header class="reviews__intro">
						<div class="reviews__intro-content">
							<?php the_archive_title( '<h1 class="reviews__title">', '</h1>' ); ?>
							<?php the_archive_description( '<div class="reviews__text">', '</div>' ); ?>
						</div>
					</header>

					<?php if ( have_posts() ) : ?>
						<div class="reviews__items reviews__items--archive">
							<?php
							$review_index = 0;

							while ( have_posts() ) :
								the_post();

								design_interera_home_the_review_card( get_post(), $review_index, 'reviews' );
								$review_index++;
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
