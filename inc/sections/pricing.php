<?php
/**
 * Render price calculator section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_calculator( $section ) {
	$fields = design_interera_home_filter_rows( $section['fields'] ?? array(), array( 'label', 'name', 'placeholder', 'options' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $fields && empty( $section['button_id'] ) ) {
		return;
	}
	?>
	<div class="calculator__content">
		<?php design_interera_home_the_text( 'h2', 'calculator__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'calculator__text', $section['text'] ?? '' ); ?>
	</div>

	<?php if ( $fields || ! empty( $section['button_id'] ) ) : ?>
		<form class="calculator__form" method="post">
			<?php if ( $fields ) : ?>
			<div class="calculator__fields">
			<?php foreach ( $fields as $field ) : ?>
				<?php
				$type        = sanitize_key( $field['type'] ?? 'text' );
				$type        = in_array( $type, array( 'text', 'number', 'select', 'radio', 'checkbox' ), true ) ? $type : 'text';
				$name        = ! empty( $field['name'] ) ? sanitize_key( $field['name'] ) : sanitize_key( $field['label'] ?? '' );
				$field_id    = sanitize_html_class( 'calculator-field-' . $name );
				$options     = design_interera_home_parse_form_options( $field['options'] ?? '' );
				$placeholder = $field['placeholder'] ?? '';
				?>
				<?php if ( ! $name ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<div class="calculator__field calculator__field--<?php echo esc_attr( $type ); ?>">
					<?php if ( design_interera_home_has_value( $field['label'] ?? '' ) ) : ?>
						<label class="calculator__label" for="<?php echo esc_attr( $field_id ); ?>">
							<?php echo design_interera_home_format_text( $field['label'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</label>
					<?php endif; ?>
					<?php if ( 'select' === $type && $options ) : ?>
						<select class="calculator__control" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>">
							<?php if ( design_interera_home_has_value( $placeholder ) ) : ?>
								<option value=""><?php echo esc_html( $placeholder ); ?></option>
							<?php endif; ?>
							<?php foreach ( $options as $option ) : ?>
								<option value="<?php echo esc_attr( $option['value'] ); ?>"><?php echo esc_html( $option['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( in_array( $type, array( 'radio', 'checkbox' ), true ) && $options ) : ?>
						<div class="calculator__choices calculator__choices--<?php echo esc_attr( $type ); ?>">
							<?php foreach ( $options as $option_index => $option ) : ?>
								<?php $choice_id = sanitize_html_class( $field_id . '-' . $option_index ); ?>
								<label class="calculator__choice" for="<?php echo esc_attr( $choice_id ); ?>">
									<input
										class="calculator__choice-input"
										id="<?php echo esc_attr( $choice_id ); ?>"
										type="<?php echo esc_attr( $type ); ?>"
										name="<?php echo esc_attr( 'checkbox' === $type ? $name . '[]' : $name ); ?>"
										value="<?php echo esc_attr( $option['value'] ); ?>"
										<?php checked( 'radio' === $type && 0 === $option_index ); ?>
									>
									<span class="calculator__choice-label"><?php echo esc_html( $option['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<input class="calculator__control" id="<?php echo esc_attr( $field_id ); ?>" type="<?php echo esc_attr( 'number' === $type ? 'number' : 'text' ); ?>" name="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php design_interera_home_the_privacy_checkbox( '', 'calculator__privacy' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'calculator__button button' ); ?>
		</form>
	<?php endif; ?>

	<?php design_interera_home_the_text( 'div', 'calculator__note', $section['note'] ?? '' ); ?>
	<?php
}

/**
 * Render loss/risk table section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_loss_table( $section ) {
	$rows    = design_interera_home_filter_rows( $section['rows'] ?? array(), array( 'title', 'value', 'text', 'solution', 'icon' ) );
	$summary = design_interera_home_filter_rows( $section['summary_items'] ?? array(), array( 'title', 'value', 'text', 'icon' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $rows && ! $summary ) {
		return;
	}
	?>
	<div class="loss-table__content">
		<?php design_interera_home_the_text( 'h2', 'loss-table__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'loss-table__text', $section['text'] ?? '' ); ?>
	</div>

	<?php if ( $rows || $summary || design_interera_home_has_value( $section['cta_title'] ?? '' ) || design_interera_home_has_value( $section['cta_text'] ?? '' ) || ! empty( $section['button_id'] ) ) : ?>
	<div class="loss-table__panel">
	<?php if ( $rows ) : ?>
		<div class="loss-table__table">
			<div class="loss-table__head">
				<?php design_interera_home_the_text( 'span', 'loss-table__head-cell', design_interera_home_has_value( $section['error_heading'] ?? '' ) ? $section['error_heading'] : __( 'Типовые ошибки без проекта', 'design-interera' ), false ); ?>
				<?php design_interera_home_the_text( 'span', 'loss-table__head-cell', design_interera_home_has_value( $section['cost_heading'] ?? '' ) ? $section['cost_heading'] : __( 'Стоимость исправления', 'design-interera' ), false ); ?>
				<?php design_interera_home_the_text( 'span', 'loss-table__head-cell', design_interera_home_has_value( $section['solution_heading'] ?? '' ) ? $section['solution_heading'] : __( 'Как проект помогает избежать', 'design-interera' ), false ); ?>
			</div>
			<div class="loss-table__rows">
			<?php foreach ( $rows as $row ) : ?>
				<div class="loss-table__row">
					<div class="loss-table__error">
						<?php if ( ! empty( $row['icon'] ) ) : ?>
							<div class="loss-table__icon">
								<?php design_interera_the_image( $row['icon'], 'thumbnail', array( 'class' => 'loss-table__icon-img' ) ); ?>
							</div>
						<?php endif; ?>
						<div>
							<?php design_interera_home_the_text( 'h3', 'loss-table__row-title', $row['title'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'div', 'loss-table__row-text', $row['text'] ?? '' ); ?>
						</div>
					</div>
					<?php design_interera_home_the_text( 'strong', 'loss-table__row-value', $row['value'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'div', 'loss-table__row-solution', $row['solution'] ?? '', false ); ?>
				</div>
			<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $summary ) : ?>
		<div class="loss-table__summary">
			<?php foreach ( $summary as $item ) : ?>
				<div class="loss-table__summary-item">
					<?php if ( ! empty( $item['icon'] ) ) : ?>
						<?php design_interera_the_image( $item['icon'], 'thumbnail', array( 'class' => 'loss-table__summary-icon' ) ); ?>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'strong', 'loss-table__summary-value', $item['value'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'span', 'loss-table__summary-title', $item['title'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'div', 'loss-table__summary-text', $item['text'] ?? '' ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( design_interera_home_has_value( $section['cta_title'] ?? '' ) || design_interera_home_has_value( $section['cta_text'] ?? '' ) || ! empty( $section['button_id'] ) ) : ?>
		<div class="loss-table__cta">
			<?php if ( ! empty( $section['cta_icon'] ) ) : ?>
				<?php design_interera_the_image( $section['cta_icon'], 'thumbnail', array( 'class' => 'loss-table__cta-icon' ) ); ?>
			<?php endif; ?>
			<div class="loss-table__cta-content">
				<?php design_interera_home_the_text( 'h3', 'loss-table__cta-title', $section['cta_title'] ?? '', false ); ?>
				<?php design_interera_home_the_text( 'div', 'loss-table__cta-text', $section['cta_text'] ?? '' ); ?>
			</div>
			<div class="loss-table__cta-action">
				<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'loss-table__button button' ); ?>
				<?php design_interera_home_the_text( 'div', 'loss-table__button-note', $section['button_note'] ?? '', false ); ?>
			</div>
		</div>
	<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php
}

/**
 * Render SEO accordion section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_seo_accordion( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'content', 'links' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}

	$layout   = $section['acf_fc_layout'] ?? '';
	$is_open = false;

	if ( 'note_block' !== $layout ) {
		foreach ( $items as $item ) {
			if ( ! empty( $item['is_open'] ) ) {
				$is_open = true;
				break;
			}
		}
	}
	?>
	<div class="seo-accordion__items">
		<div class="seo-accordion__item<?php echo $is_open ? ' seo-accordion__item--active' : ''; ?>">
			<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) ) : ?>
				<h2 class="seo-accordion__item-title">
					<button class="seo-accordion__button" type="button" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
						<span><?php echo design_interera_home_format_heading( $section['title'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="seo-accordion__control" aria-hidden="true">
							<span class="seo-accordion__control-open"><?php esc_html_e( 'Развернуть', 'design-interera' ); ?></span>
							<span class="seo-accordion__control-close"><?php esc_html_e( 'Свернуть', 'design-interera' ); ?></span>
							<span class="seo-accordion__icon"></span>
						</span>
					</button>
				</h2>
			<?php endif; ?>

			<div class="seo-accordion__content">
				<?php foreach ( $items as $item ) : ?>
					<?php design_interera_home_the_text( 'h3', 'seo-accordion__subtitle', $item['title'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'seo-accordion__text', $item['content'] ?? '', false ); ?>
					<?php design_interera_home_the_link_list( $item['links'] ?? array(), 'seo-accordion' ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Render a compact repair price list.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_repair_prices( $section ) {
	$rows = design_interera_home_filter_rows( $section['rows'] ?? array(), array( 'label', 'value' ) );

	ob_start();
	design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'repair-prices__button button' );
	$button = trim( ob_get_clean() );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $rows && '' === $button ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'repair-prices__title', $section['title'] ?? '' ); ?>
	<?php if ( $rows || '' !== $button ) : ?>
		<div class="repair-prices__content">
			<?php if ( $rows ) : ?>
				<div class="repair-prices__panel">
					<div class="repair-prices__rows">
						<?php foreach ( $rows as $row ) : ?>
							<div class="repair-prices__row">
								<?php design_interera_home_the_text( 'span', 'repair-prices__label', $row['label'] ?? '', false ); ?>
								<?php design_interera_home_the_text( 'span', 'repair-prices__value', $row['value'] ?? '', false ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $button ) : ?>
				<?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render the project example lead form.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_project_example_form( $section ) {
	$form = is_array( $section['form'] ?? null ) ? $section['form'] : array();

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && empty( $section['image'] ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! design_interera_home_has_form( $form ) ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'project-example-form__title', $section['title'] ?? '' ); ?>
	<div class="project-example-form__body">
		<?php if ( ! empty( $section['image'] ) ) : ?>
			<div class="project-example-form__image">
				<?php design_interera_the_image( $section['image'], 'large', array( 'class' => 'project-example-form__img' ) ); ?>
			</div>
		<?php endif; ?>

		<div class="project-example-form__content">
			<?php design_interera_home_the_text( 'div', 'project-example-form__text', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_custom_form( $form, 'project-example-form' ); ?>
		</div>
	</div>
	<?php
}
