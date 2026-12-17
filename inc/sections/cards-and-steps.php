<?php
/**
 * Render benefits section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_benefits( $section ) {
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'number', 'title', 'text', 'icon', 'value', 'caption', 'list' ) );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="benefits__content numbered-section__content">
			<?php design_interera_home_the_text( 'h2', 'benefits__title numbered-section__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'benefits__text numbered-section__intro', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'benefits__button numbered-section__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="benefits__items numbered-section__items">
			<?php foreach ( $items as $item ) : ?>
				<?php $has_item_heading = design_interera_home_has_value( $item['number'] ?? '' ) || design_interera_home_has_value( $item['title'] ?? '' ); ?>
				<div class="benefits__item numbered-section__item">
					<?php if ( ! empty( $item['icon'] ) ) : ?>
						<div class="benefits__icon">
							<?php design_interera_the_image( $item['icon'], 'thumbnail', array( 'class' => 'benefits__icon-img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php if ( $has_item_heading ) : ?>
						<div class="numbered-section__item-heading">
							<?php design_interera_home_the_text( 'span', 'benefits__number numbered-section__number', $item['number'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'strong', 'benefits__value', $item['value'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'h3', 'benefits__item-title numbered-section__item-title', $item['title'] ?? '' ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! $has_item_heading ) : ?>
						<?php design_interera_home_the_text( 'strong', 'benefits__value', $item['value'] ?? '', false ); ?>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'div', 'benefits__item-text numbered-section__item-text', $item['text'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'benefits__caption', $item['caption'] ?? '' ); ?>
					<?php if ( design_interera_home_has_value( $item['list'] ?? '' ) ) : ?>
						<div class="benefits__list">
							<?php echo design_interera_home_format_text( $item['list'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render cards grid section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_cards_grid( $section ) {
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'eyebrow', 'title', 'text', 'list_layout', 'list_items', 'image', 'icon', 'link', 'button_text', 'item_class' ) );

	if ( ! $has_intro && ! $items ) {
		return;
	}

	$items_classes = array( 'cards-grid__items' );

	if ( ! empty( $section['columns'] ) ) {
		$items_classes[] = 'cards-grid__items--columns-' . sanitize_html_class( $section['columns'] );
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="cards-grid__content">
			<?php if ( 'designer_value_cards' === ( $section['acf_fc_layout'] ?? '' ) ) : ?>
				<?php design_interera_home_the_designer_value_cards_title( $section['title'] ?? '' ); ?>
			<?php else : ?>
				<?php design_interera_home_the_text( 'h2', 'cards-grid__title', $section['title'] ?? '' ); ?>
			<?php endif; ?>
			<?php design_interera_home_the_text( 'div', 'cards-grid__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'cards-grid__text', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'cards-grid__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="<?php echo esc_attr( implode( ' ', $items_classes ) ); ?>">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$item_classes = array( 'cards-grid__item' );

				if ( ! empty( $item['item_class'] ) ) {
					$item_classes[] = sanitize_html_class( $item['item_class'] );
				}
				?>
				<article class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>">
					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="cards-grid__image">
							<?php design_interera_the_image( $item['image'], 'medium_large', array( 'class' => 'cards-grid__img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $item['icon'] ) ) : ?>
						<div class="cards-grid__icon">
							<?php design_interera_the_image( $item['icon'], 'thumbnail', array( 'class' => 'cards-grid__icon-img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'span', 'cards-grid__eyebrow', $item['eyebrow'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'h3', 'cards-grid__item-title', $item['title'] ?? '' ); ?>
					<?php
					$list_items = design_interera_home_filter_rows( $item['list_items'] ?? array(), array( 'text' ) );
					$list_layout = ! empty( $item['list_layout'] ) ? sanitize_html_class( $item['list_layout'] ) : 'column';
					?>
					<?php if ( $list_items ) : ?>
						<ul class="<?php echo esc_attr( 'cards-grid__item-list cards-grid__item-list--' . $list_layout ); ?>">
							<?php foreach ( $list_items as $list_item ) : ?>
								<li class="cards-grid__item-list-item"><?php echo design_interera_home_format_text( $list_item['text'] ?? '', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<?php design_interera_home_the_text( 'div', 'cards-grid__item-text', $item['text'] ?? '' ); ?>
					<?php endif; ?>
					<?php design_interera_home_the_link( $item['link'] ?? '', design_interera_home_has_value( $item['button_text'] ?? '' ) ? $item['button_text'] : ( is_array( $item['link'] ?? '' ) && ! empty( $item['link']['title'] ) ? $item['link']['title'] : __( 'Подробнее', 'design-interera' ) ), 'cards-grid__link' ); ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render before-after points list.
 *
 * @param string $title List title.
 * @param array  $items Repeater rows.
 * @param string $type  List type.
 */
function design_interera_home_the_before_after_points( $title, $items, $type ) {
	$items = design_interera_home_filter_rows( $items, array( 'text' ) );

	if ( ! $items ) {
		return;
	}

	$type = sanitize_html_class( $type );
	?>
	<div class="<?php echo esc_attr( 'before-after__points before-after__points--' . $type ); ?>">
		<?php design_interera_home_the_text( 'h4', 'before-after__points-title', $title, false ); ?>

		<?php if ( $items ) : ?>
			<ul class="before-after__points-list">
				<?php foreach ( $items as $item ) : ?>
					<li class="before-after__points-item">
						<?php echo design_interera_home_format_text( $item['text'] ?? '', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render before-after section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_before_after( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'before_image', 'after_image', 'text', 'before_list_title', 'before_list', 'after_list_title', 'after_list', 'button_id', 'button_text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'before-after__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<div class="before-after__items">
			<?php foreach ( $items as $item ) : ?>
				<article class="before-after__item">
					<?php
					$before_list = design_interera_home_filter_rows( $item['before_list'] ?? array(), array( 'text' ) );
					$after_list  = design_interera_home_filter_rows( $item['after_list'] ?? array(), array( 'text' ) );
					$has_aside   = design_interera_home_has_value( $item['title'] ?? '' )
						|| design_interera_home_has_value( $item['text'] ?? '' )
						|| $before_list
						|| $after_list
						|| ! empty( $item['button_id'] );
					?>

					<?php if ( $has_aside ) : ?>
						<div class="before-after__aside">
							<?php design_interera_home_the_text( 'h3', 'before-after__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_before_after_points( $item['before_list_title'] ?? '', $before_list, 'before' ); ?>
							<?php design_interera_home_the_before_after_points( $item['after_list_title'] ?? '', $after_list, 'after' ); ?>
							<?php design_interera_home_the_text( 'div', 'before-after__text', $item['text'] ?? '' ); ?>
							<?php design_interera_home_the_button( $item['button_id'] ?? '', $item['button_text'] ?? '', 'before-after__button button' ); ?>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $item['before_image'] ) && ! empty( $item['after_image'] ) ) : ?>
						<div class="before-after__images">
							<div class="before-after__compare" style="--before-after-position: 50%;">
								<div class="before-after__image before-after__image--after">
									<?php design_interera_the_image( $item['after_image'], 'large', array( 'class' => 'before-after__img' ) ); ?>
								</div>
								<div class="before-after__image before-after__image--before">
									<?php design_interera_the_image( $item['before_image'], 'large', array( 'class' => 'before-after__img' ) ); ?>
								</div>
								<div class="before-after__divider" aria-hidden="true">
									<span class="before-after__handle"></span>
								</div>
								<input class="before-after__range" type="range" min="0" max="100" value="50" autocomplete="off" aria-label="<?php esc_attr_e( 'Сравнить до и после', 'design-interera' ); ?>">
							</div>
						</div>
					<?php elseif ( ! empty( $item['before_image'] ) || ! empty( $item['after_image'] ) ) : ?>
						<div class="before-after__images">
							<div class="before-after__image">
								<?php design_interera_the_image( ! empty( $item['after_image'] ) ? $item['after_image'] : $item['before_image'], 'large', array( 'class' => 'before-after__img' ) ); ?>
							</div>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render people section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_people( $section ) {
	$has_intro = design_interera_home_has_value( $section['pretitle'] ?? '' ) || design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['description'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'name', 'position', 'photo', 'experience', 'metrics', 'text', 'button_id', 'button_text' ) );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="people__content">
			<?php design_interera_home_the_text( 'p', 'people__pretitle', $section['pretitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'h2', 'people__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'people__description', $section['description'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'people__text', $section['text'] ?? '' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="people__items">
			<?php foreach ( $items as $item ) : ?>
				<article class="people__item">
					<?php if ( ! empty( $item['photo'] ) ) : ?>
						<div class="people__image">
							<?php design_interera_the_image( $item['photo'], 'medium_large', array( 'class' => 'people__img' ) ); ?>
						</div>
					<?php endif; ?>
					<div class="people__item-content">
						<?php design_interera_home_the_text( 'p', 'people__position', $item['position'] ?? '', false ); ?>
						<?php design_interera_home_the_text( 'h3', 'people__name', $item['name'] ?? '' ); ?>
						<?php design_interera_home_the_button( $item['button_id'] ?? '', $item['button_text'] ?? '', 'people__button button' ); ?>

						<?php $metrics = design_interera_home_filter_rows( $item['metrics'] ?? array(), array( 'label', 'value' ) ); ?>
						<?php if ( $metrics ) : ?>
							<dl class="people__metrics">
								<?php foreach ( $metrics as $metric ) : ?>
									<div class="people__metric">
										<?php design_interera_home_the_text( 'dt', 'people__metric-label', $metric['label'] ?? '', false ); ?>
										<?php design_interera_home_the_text( 'dd', 'people__metric-value', $metric['value'] ?? '', false ); ?>
									</div>
								<?php endforeach; ?>
							</dl>
						<?php else : ?>
							<?php design_interera_home_the_text( 'p', 'people__experience', $item['experience'] ?? '', false ); ?>
						<?php endif; ?>

						<?php design_interera_home_the_text( 'div', 'people__item-text', $item['text'] ?? '' ); ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render steps section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_steps( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'number', 'title', 'text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['subtitle'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && empty( $section['button_id'] ) && empty( $section['secondary_button_id'] ) && ! $items ) {
		return;
	}

	$columns = array(
		array(),
		array(),
	);

	foreach ( $items as $index => $item ) {
		$columns[ $index % 2 ][] = array(
			'index' => $index,
			'item'  => $item,
		);
	}
	?>
	<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] ) || ! empty( $section['secondary_button_id'] ) ) : ?>
		<div class="steps__content numbered-section__content">
			<?php design_interera_home_the_text( 'h2', 'steps__title numbered-section__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'steps__subtitle numbered-section__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'steps__intro-text numbered-section__intro', $section['text'] ?? '' ); ?>
			<?php if ( ! empty( $section['button_id'] ) || ! empty( $section['secondary_button_id'] ) ) : ?>
				<div class="steps__buttons numbered-section__buttons">
					<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'steps__button numbered-section__button button' ); ?>
					<?php design_interera_home_the_button( $section['secondary_button_id'] ?? '', $section['secondary_button_text'] ?? '', 'steps__button steps__button--secondary numbered-section__button button' ); ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="steps__items numbered-section__items">
			<?php foreach ( $columns as $column_items ) : ?>
				<?php if ( $column_items ) : ?>
					<div class="steps__column numbered-section__column">
						<?php foreach ( $column_items as $column_item ) : ?>
							<?php
							$index     = $column_item['index'];
							$item      = $column_item['item'];
							$has_text  = design_interera_home_has_value( $item['text'] ?? '' );
							$has_heading = design_interera_home_has_value( $item['number'] ?? '' ) || design_interera_home_has_value( $item['title'] ?? '' );
							$text_id   = $has_text ? wp_unique_id( 'steps-text-' ) : '';
							?>
							<div class="steps__item numbered-section__item" style="--steps-item-order: <?php echo esc_attr( $index ); ?>;">
								<?php if ( $has_heading ) : ?>
									<div class="numbered-section__item-heading">
										<?php design_interera_home_the_text( 'span', 'steps__number numbered-section__number', $item['number'] ?? '', false ); ?>
										<?php design_interera_home_the_text( 'h3', 'steps__item-title numbered-section__item-title', $item['title'] ?? '' ); ?>
									</div>
								<?php endif; ?>

								<?php if ( $has_text ) : ?>
									<div class="steps__text numbered-section__item-text" id="<?php echo esc_attr( $text_id ); ?>">
										<?php echo design_interera_home_format_text( $item['text'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
									<button class="steps__toggle numbered-section__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $text_id ); ?>">
										<span class="steps__toggle-open"><?php esc_html_e( 'Что входит +', 'design-interera' ); ?></span>
										<span class="steps__toggle-close"><?php esc_html_e( 'Свернуть -', 'design-interera' ); ?></span>
									</button>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}
