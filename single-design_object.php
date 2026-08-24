<?php
/**
 * Single template for design objects.
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main object-single">
		<?php
		while ( have_posts() ) :
			the_post();

			$post_id          = get_the_ID();
			$hero_image       = function_exists( 'get_field' ) ? get_field( 'object_hero_image', $post_id ) : 0;
			$hero_title       = function_exists( 'get_field' ) ? get_field( 'object_hero_title', $post_id ) : '';
			$metrics          = function_exists( 'get_field' ) ? get_field( 'object_metrics', $post_id ) : array();
			$gallery_sections = function_exists( 'get_field' ) ? get_field( 'object_gallery_sections', $post_id ) : array();
			?>

			<article id="post-<?php the_ID(); ?>" <?php post_class( 'object-single__article' ); ?>>
				<section class="object-single__hero">
					<div class="container">
						<?php design_interera_home_the_breadcrumbs( 'object-single__breadcrumbs hero__breadcrumbs' ); ?>
						<div class="object-single__hero-wrapper<?php echo $hero_image ? '' : ' object-single__hero-wrapper--plain'; ?>">
							<?php if ( $hero_image ) : ?>
								<?php $hero_image_url = wp_get_attachment_image_url( $hero_image, 'full' ); ?>
								<div class="object-single__hero-image">
									<?php if ( $hero_image_url ) : ?>
										<a class="object-single__hero-link object-lightbox" href="<?php echo esc_url( $hero_image_url ); ?>" data-gallery="object-<?php the_ID(); ?>" data-title="<?php echo esc_attr( get_the_title() ); ?>">
											<?php design_interera_the_image( $hero_image, 'full', array( 'class' => 'object-single__hero-img' ) ); ?>
										</a>
									<?php else : ?>
										<?php design_interera_the_image( $hero_image, 'full', array( 'class' => 'object-single__hero-img' ) ); ?>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<div class="object-single__hero-content">
								<?php if ( design_interera_home_has_value( $hero_title ) ) : ?>
									<h1 class="object-single__title"><?php echo design_interera_home_format_text( $hero_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
								<?php else : ?>
									<h1 class="object-single__title"><?php the_title(); ?></h1>
								<?php endif; ?>

								<?php if ( is_array( $metrics ) && $metrics ) : ?>
									<dl class="object-single__metrics">
										<?php foreach ( $metrics as $metric ) : ?>
											<?php if ( ! is_array( $metric ) || ! design_interera_home_has_value( $metric['label'] ?? '' ) || ! design_interera_home_has_value( $metric['value'] ?? '' ) ) : ?>
												<?php continue; ?>
											<?php endif; ?>
											<div class="object-single__metric">
												<dt><?php echo esc_html( $metric['label'] ); ?></dt>
												<dd><?php echo esc_html( $metric['value'] ); ?></dd>
											</div>
										<?php endforeach; ?>
									</dl>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</section>

				<?php if ( get_the_content() ) : ?>
					<section class="object-single__content-section">
						<div class="container">
							<div class="object-single__content">
								<?php the_content(); ?>
							</div>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( is_array( $gallery_sections ) && $gallery_sections ) : ?>
					<?php foreach ( $gallery_sections as $section ) : ?>
						<?php
						$section_title = is_array( $section ) ? ( $section['title'] ?? '' ) : '';
						$images        = is_array( $section ) && ! empty( $section['images'] ) && is_array( $section['images'] ) ? array_filter( $section['images'] ) : array();
						?>

						<?php if ( ! design_interera_home_has_value( $section_title ) && ! $images ) : ?>
							<?php continue; ?>
						<?php endif; ?>

						<section class="object-gallery">
							<div class="container">
								<div class="object-gallery__wrapper">
									<?php design_interera_home_the_text( 'h2', 'object-gallery__title', $section_title, false ); ?>

									<?php if ( $images ) : ?>
										<div class="object-gallery__items">
											<?php foreach ( $images as $image_id ) : ?>
												<?php
												$image_id  = absint( $image_id );
												$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
												?>
												<div class="object-gallery__item">
													<?php if ( $image_url ) : ?>
														<a class="object-gallery__link object-lightbox" href="<?php echo esc_url( $image_url ); ?>" data-gallery="object-<?php the_ID(); ?>" data-title="<?php echo esc_attr( $section_title ? wp_strip_all_tags( $section_title ) : get_the_title() ); ?>">
															<?php design_interera_the_image( $image_id, 'large', array( 'class' => 'object-gallery__img' ) ); ?>
														</a>
													<?php else : ?>
														<?php design_interera_the_image( $image_id, 'large', array( 'class' => 'object-gallery__img' ) ); ?>
													<?php endif; ?>
												</div>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						</section>
					<?php endforeach; ?>
				<?php endif; ?>

				<?php design_interera_render_flexible_sections( 'object_page_sections', 'page-object', 'option' ); ?>
			</article>

			<?php
		endwhile;
		?>
	</main>

<?php
get_footer();
