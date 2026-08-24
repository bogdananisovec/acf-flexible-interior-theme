<?php
/**
 * The template for displaying 404 pages.
 *
 * @package design-interera
 */

get_header();
?>

	<main id="primary" class="site-main">
		<section class="error-404 page-error">
			<div class="container">
				<div class="error-404__wrapper">
					<div class="error-404__content">
						<p class="error-404__eyebrow"><?php esc_html_e( 'Страница не найдена', 'design-interera' ); ?></p>
						<h1 class="error-404__title"><?php esc_html_e( '404', 'design-interera' ); ?></h1>
						<span class="error-404__stamp" aria-hidden="true"><?php esc_html_e( 'Лист утерян', 'design-interera' ); ?></span>
						<p class="error-404__text">
							<?php esc_html_e( 'Похоже, страница была удалена, перемещена или ссылка набрана с ошибкой. Вернитесь на главную или воспользуйтесь поиском по сайту.', 'design-interera' ); ?>
						</p>

						<div class="error-404__actions">
							<a class="error-404__button button" href="<?php echo esc_url( home_url( '/' ) ); ?>">
								<?php esc_html_e( 'Вернуться на главную', 'design-interera' ); ?>
							</a>
							<?php
							$portfolio_url = get_post_type_archive_link( 'design_object' );

							if ( $portfolio_url ) :
								?>
								<a class="error-404__link" href="<?php echo esc_url( $portfolio_url ); ?>">
									<?php esc_html_e( 'Смотреть портфолио', 'design-interera' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>

					<div class="error-404__panel">
						<h2 class="error-404__panel-title"><?php esc_html_e( 'Найти нужную страницу', 'design-interera' ); ?></h2>
						<?php get_search_form(); ?>

						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'menu-1',
								'menu_class'     => 'error-404__menu',
								'container'      => false,
								'depth'          => 1,
								'fallback_cb'    => false,
							)
						);
						?>
					</div>
				</div>
			</div>
		</section>
	</main><!-- #main -->

<?php
get_footer();
