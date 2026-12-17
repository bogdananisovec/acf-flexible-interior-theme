<?php
/**
 * Render tariffs section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_tariffs( $section ) {
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || design_interera_home_has_value( $section['left_title'] ?? '' ) || design_interera_home_has_value( $section['left_text'] ?? '' ) || ! empty( $section['left_image'] );
	$items     = design_interera_home_filter_rows(
		$section['items'] ?? array(),
		array(
			'top_text',
			'title',
			'subtitle',
			'text',
			'badge',
			'availability_label',
			'availability_text',
			'availability_button_text',
			'availability_status',
			'price_label',
			'price',
			'features_title',
			'features',
			'features_more_text',
			'suitable_title',
			'suitable_items',
			'portfolio_text',
			'portfolio_link',
			'button_id',
			'button_text',
			'note',
			'footer_label',
			'is_highlighted',
			'background_image',
		)
	);

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="tariffs__content">
			<?php design_interera_home_the_text( 'h2', 'tariffs__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'tariffs__subtitle-main', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'tariffs__text', $section['text'] ?? '' ); ?>
			<?php if ( ! empty( $section['left_image'] ) ) : ?>
				<div class="tariffs__intro-image">
					<?php design_interera_the_image( $section['left_image'], 'medium_large', array( 'class' => 'tariffs__intro-img' ) ); ?>
				</div>
			<?php endif; ?>
			<?php design_interera_home_the_text( 'h3', 'tariffs__left-title', $section['left_title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'tariffs__left-text', $section['left_text'] ?? '' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="tariffs__items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$is_highlighted      = ! empty( $item['is_highlighted'] );
				$background_image_id = ! empty( $item['background_image'] ) ? absint( $item['background_image'] ) : 0;
				$background_image    = $background_image_id ? wp_get_attachment_image_url( $background_image_id, 'large' ) : '';
				$availability_label  = design_interera_home_has_value( $item['availability_label'] ?? '' ) ? $item['availability_label'] : __( 'Доступность:', 'design-interera' );
				$availability_status = ! empty( $item['availability_status'] ) ? sanitize_html_class( $item['availability_status'] ) : 'neutral';
				$price_label         = design_interera_home_has_value( $item['price_label'] ?? '' ) ? $item['price_label'] : __( 'Стоимость', 'design-interera' );
				$item_style          = $is_highlighted && $background_image ? ' style="background-image: url(' . esc_url( $background_image ) . ');"' : '';
				?>
				<article class="tariffs__item<?php echo $is_highlighted ? ' tariffs__item--highlighted' : ''; ?> tariffs__item--availability-<?php echo esc_attr( $availability_status ); ?>"<?php echo $item_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<?php design_interera_home_the_text( 'span', 'tariffs__badge', $item['badge'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'h3', 'tariffs__item-title', $item['title'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__subtitle', $item['subtitle'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__item-text', $item['text'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__top-text', $item['top_text'] ?? '' ); ?>

					<?php if ( design_interera_home_has_value( $item['availability_text'] ?? '' ) || design_interera_home_has_value( $item['availability_button_text'] ?? '' ) ) : ?>
						<div class="tariffs__availability">
							<?php if ( design_interera_home_has_value( $item['availability_text'] ?? '' ) ) : ?>
								<p class="tariffs__availability-text">
									<span class="tariffs__availability-label"><?php echo esc_html( $availability_label ); ?></span>
									<span class="tariffs__availability-value"><?php echo wp_kses_post( $item['availability_text'] ); ?></span>
								</p>
							<?php endif; ?>
							<?php if ( ! empty( $item['button_id'] ) ) : ?>
								<?php design_interera_home_the_button( $item['button_id'], $item['availability_button_text'] ?: ( $item['button_text'] ?? '' ), 'tariffs__availability-button' ); ?>
							<?php else : ?>
								<?php design_interera_home_the_text( 'span', 'tariffs__availability-button', $item['availability_button_text'] ?? '', false ); ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( design_interera_home_has_value( $item['price'] ?? '' ) ) : ?>
						<div class="tariffs__price-row">
							<span class="tariffs__price-label"><?php echo esc_html( $price_label ); ?></span>
							<?php design_interera_home_the_text( 'span', 'tariffs__price', $item['price'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $item['features'] ) ) : ?>
						<div class="tariffs__features-group">
							<?php design_interera_home_the_text( 'h4', 'tariffs__features-title', design_interera_home_has_value( $item['features_title'] ?? '' ) ? $item['features_title'] : __( 'Что входит', 'design-interera' ), false ); ?>
							<?php design_interera_home_the_limited_text_list( $item['features'] ?? array(), 'tariffs__features' ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'span', 'tariffs__features-more', $item['features_more_text'] ?? '', false ); ?>
					<?php if ( ! empty( $item['suitable_items'] ) ) : ?>
						<div class="tariffs__suitable">
							<?php design_interera_home_the_text( 'h4', 'tariffs__suitable-title', design_interera_home_has_value( $item['suitable_title'] ?? '' ) ? $item['suitable_title'] : __( 'Подходит:', 'design-interera' ), false ); ?>
							<?php design_interera_home_the_text_list( $item['suitable_items'] ?? array(), 'tariffs__suitable-list' ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__note', $item['note'] ?? '' ); ?>
					<?php
					$portfolio_url    = design_interera_get_link_url( $item['portfolio_link'] ?? '' );
					$portfolio_target = design_interera_get_link_target( $item['portfolio_link'] ?? '' );
					?>
					<?php if ( $portfolio_url && design_interera_home_has_value( $item['portfolio_text'] ?? '' ) ) : ?>
						<div class="tariffs__portfolio">
							<a
								class="tariffs__portfolio-link"
								href="<?php echo esc_url( $portfolio_url ); ?>"
								<?php if ( $portfolio_target ) : ?>
									target="<?php echo esc_attr( $portfolio_target ); ?>"
									rel="noopener"
								<?php endif; ?>
							>
								<span><?php echo design_interera_home_format_text( design_interera_home_has_value( $item['footer_label'] ?? '' ) ? $item['footer_label'] : ( $item['portfolio_text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							</a>
						</div>
					<?php elseif ( ! empty( $item['button_id'] ) && ! design_interera_home_has_value( $item['availability_button_text'] ?? '' ) ) : ?>
						<?php design_interera_home_the_button( $item['button_id'] ?? '', $item['button_text'] ?? '', 'tariffs__button button' ); ?>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}
