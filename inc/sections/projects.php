<?php
/**
 * Render objects section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_objects( $section ) {
	$objects       = design_interera_home_get_objects( $section );
	$has_intro     = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$items_id      = wp_unique_id( 'objects-items-' );
	$use_load_more = 'portfolio_objects' !== ( $section['acf_fc_layout'] ?? '' );

	if ( ! $has_intro && ! $objects ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="objects__intro">
			<?php design_interera_home_the_text( 'h2', 'objects__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'objects__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'objects__text', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'objects__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $section['show_filters'] ) ) : ?>
		<div class="objects__filters" aria-hidden="true"></div>
	<?php endif; ?>

	<?php if ( $objects ) : ?>
		<div class="objects__items" id="<?php echo esc_attr( $items_id ); ?>">
			<?php foreach ( $objects as $index => $object ) : ?>
				<?php design_interera_home_the_object_card( $object, $use_load_more && $index >= 6 ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $use_load_more && count( $objects ) > 6 ) : ?>
			<button class="objects__load-more" type="button" data-objects-load-more aria-controls="<?php echo esc_attr( $items_id ); ?>">
				<?php esc_html_e( 'Загрузить ещё', 'design-interera' ); ?>
			</button>
		<?php endif; ?>
	<?php endif; ?>
	<?php
}

/**
 * Render responsibility tabs and slider section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_responsibility( $section ) {
	$items       = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'nav_title', 'image', 'slide_title', 'slide_text', 'result_title', 'result_text' ) );
	$has_intro   = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$total_items = count( $items );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<div class="responsibility__header">
		<?php if ( $has_intro ) : ?>
			<div class="responsibility__intro">
				<?php design_interera_home_the_text( 'h2', 'responsibility__title', $section['title'] ?? '' ); ?>
				<?php design_interera_home_the_text( 'div', 'responsibility__text', $section['text'] ?? '', false ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $items ) : ?>
			<div class="responsibility__tabs" role="tablist">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$tab_title = design_interera_home_has_value( $item['nav_title'] ?? '' ) ? $item['nav_title'] : ( $item['slide_title'] ?? '' );

					if ( ! design_interera_home_has_value( $tab_title ) ) {
						continue;
					}
					?>
					<button class="responsibility__tab<?php echo 0 === $index ? ' responsibility__tab--active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>">
						<?php echo design_interera_home_format_text( $tab_title, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $items ) : ?>
		<div class="responsibility__slider" data-responsibility-total="<?php echo esc_attr( $total_items ); ?>">
			<div class="responsibility__counter" aria-hidden="true">
				<span class="responsibility__counter-current">01</span>
				<span class="responsibility__counter-line"></span>
				<span class="responsibility__counter-total"><?php echo esc_html( sprintf( '%02d', $total_items ) ); ?></span>
			</div>

			<div class="responsibility__slides">
				<?php foreach ( $items as $index => $item ) : ?>
					<div class="responsibility__slide<?php echo 0 === $index ? ' responsibility__slide--active' : ''; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
						<?php if ( ! empty( $item['image'] ) ) : ?>
							<div class="responsibility__image">
								<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'responsibility__img' ) ); ?>
							</div>
						<?php endif; ?>

						<div class="responsibility__content">
							<?php design_interera_home_the_text( 'h3', 'responsibility__slide-title', $item['slide_title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'responsibility__slide-text', $item['slide_text'] ?? '', false ); ?>
							<?php if ( design_interera_home_has_value( $item['result_title'] ?? '' ) || design_interera_home_has_value( $item['result_text'] ?? '' ) ) : ?>
								<div class="responsibility__result">
									<?php design_interera_home_the_text( 'h4', 'responsibility__result-title', $item['result_title'] ?? '', false ); ?>
									<?php design_interera_home_the_text( 'div', 'responsibility__result-text', $item['result_text'] ?? '' ); ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $total_items > 1 ) : ?>
				<div class="responsibility__controls">
					<button class="responsibility__control responsibility__control--prev" type="button" aria-label="<?php esc_attr_e( 'Предыдущий слайд', 'design-interera' ); ?>">
						<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
					</button>
					<button class="responsibility__control responsibility__control--next" type="button" aria-label="<?php esc_attr_e( 'Следующий слайд', 'design-interera' ); ?>">
						<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render completion result section as tabs.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_completion_result( $section ) {
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'nav_title', 'text', 'image' ) );
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$total     = count( $items );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<div class="completion-result__header">
		<?php design_interera_home_the_text( 'h2', 'completion-result__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'completion-result__text', $section['text'] ?? '', false ); ?>
	</div>

	<?php if ( $items ) : ?>
		<div class="completion-result__body responsibility__slider" data-responsibility-total="<?php echo esc_attr( $total ); ?>">
			<div class="completion-result__tabs responsibility__tabs" role="tablist">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$tab_number = sprintf( '%02d', $index + 1 );
					$tab_title  = design_interera_home_has_value( $item['nav_title'] ?? '' ) ? trim( wp_strip_all_tags( $item['nav_title'] ) ) : trim( wp_strip_all_tags( $item['title'] ?? '' ) );

					if ( preg_match( '/^([0-9]{1,2})[\s.\-]+(.+)$/u', $tab_title, $tab_parts ) ) {
						$tab_number = str_pad( $tab_parts[1], 2, '0', STR_PAD_LEFT );
						$tab_title  = trim( $tab_parts[2] );
					}
					?>
					<button class="completion-result__tab responsibility__tab<?php echo 0 === $index ? ' responsibility__tab--active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>">
						<span class="completion-result__tab-number"><?php echo esc_html( $tab_number ); ?></span>
						<span class="completion-result__tab-label"><?php echo esc_html( $tab_title ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="completion-result__slides responsibility__slides">
				<?php foreach ( $items as $index => $item ) : ?>
					<div class="completion-result__slide responsibility__slide<?php echo 0 === $index ? ' responsibility__slide--active' : ''; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
						<?php if ( ! empty( $item['image'] ) ) : ?>
							<div class="completion-result__image">
								<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'completion-result__img' ) ); ?>
							</div>
						<?php endif; ?>
						<div class="completion-result__content">
							<?php design_interera_home_the_text( 'h3', 'completion-result__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'completion-result__item-text', $item['text'] ?? '', false ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render completed project view section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_completed_project_view( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'image', 'title', 'subtitle', 'text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'completed-project-view__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<div class="completed-project-view__items">
			<?php foreach ( $items as $index => $item ) : ?>
				<article class="completed-project-view__item<?php echo 1 === $index % 2 ? ' completed-project-view__item--reverse' : ''; ?>">
					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="completed-project-view__image">
							<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'completed-project-view__img' ) ); ?>
						</div>
					<?php endif; ?>

					<?php if ( design_interera_home_has_value( $item['title'] ?? '' ) || design_interera_home_has_value( $item['subtitle'] ?? '' ) || design_interera_home_has_value( $item['text'] ?? '' ) ) : ?>
						<div class="completed-project-view__content">
							<?php design_interera_home_the_text( 'h3', 'completed-project-view__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'completed-project-view__subtitle', $item['subtitle'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'completed-project-view__text', $item['text'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}
