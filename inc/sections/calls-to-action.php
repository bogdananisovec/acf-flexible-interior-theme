<?php
/**
 * Render article project result section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_project_result( $section ) {
	$results = design_interera_home_filter_rows( $section['results'] ?? array(), array( 'text' ) );

	if (
		! design_interera_home_has_value( $section['title'] ?? '' )
		&& ! design_interera_home_has_value( $section['text'] ?? '' )
		&& ! design_interera_home_has_value( $section['budget_value'] ?? '' )
		&& ! $results
		&& empty( $section['image'] )
	) {
		return;
	}
	?>
	<div class="project-result__content">
		<?php design_interera_home_the_text( 'h2', 'project-result__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'project-result__text', $section['text'] ?? '' ); ?>

		<?php if ( design_interera_home_has_value( $section['budget_label'] ?? '' ) || design_interera_home_has_value( $section['budget_value'] ?? '' ) ) : ?>
			<div class="project-result__budget">
				<?php design_interera_home_the_text( 'p', 'project-result__budget-label', $section['budget_label'] ?? '', false ); ?>
				<?php design_interera_home_the_text( 'p', 'project-result__budget-value', $section['budget_value'] ?? '', false ); ?>
			</div>
		<?php endif; ?>

		<?php if ( design_interera_home_has_value( $section['results_title'] ?? '' ) || $results ) : ?>
			<div class="project-result__results">
				<?php design_interera_home_the_text( 'h3', 'project-result__results-title', $section['results_title'] ?? '' ); ?>

				<?php if ( $results ) : ?>
					<ul class="project-result__list">
						<?php foreach ( $results as $result ) : ?>
							<li class="project-result__item"><?php echo design_interera_home_format_text( $result['text'] ?? '', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'project-result__button button' ); ?>
	</div>

	<?php if ( ! empty( $section['image'] ) ) : ?>
		<div class="project-result__image">
			<?php design_interera_the_image( $section['image'], 'full', array( 'class' => 'project-result__img' ) ); ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render article image CTA section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_image_cta( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $items && empty( $section['background_image'] ) ) {
		return;
	}
	?>
	<?php if ( ! empty( $section['background_image'] ) ) : ?>
		<div class="image-cta__image">
			<?php design_interera_the_image( $section['background_image'], 'full', array( 'class' => 'image-cta__img' ) ); ?>
		</div>
	<?php endif; ?>

	<div class="image-cta__content">
		<?php design_interera_home_the_text( 'h2', 'image-cta__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'image-cta__text', $section['text'] ?? '' ); ?>

		<?php if ( $items ) : ?>
			<div class="image-cta__items">
				<?php foreach ( $items as $item ) : ?>
					<?php design_interera_home_the_text( 'span', 'image-cta__item', $item['text'] ?? '', false ); ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'image-cta__button button' ); ?>
	</div>
	<?php
}

/**
 * Render article expert CTA section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_expert_cta( $section ) {
	$metrics = design_interera_home_filter_rows( $section['metrics'] ?? array(), array( 'label', 'value' ) );

	if ( empty( $section['photo'] ) && ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['quote'] ?? '' ) && ! $metrics ) {
		return;
	}
	?>
	<?php if ( ! empty( $section['photo'] ) ) : ?>
		<div class="expert-cta__image">
			<?php design_interera_the_image( $section['photo'], 'large', array( 'class' => 'expert-cta__img' ) ); ?>
		</div>
	<?php endif; ?>

	<div class="expert-cta__content">
		<?php design_interera_home_the_text( 'p', 'expert-cta__pretitle', $section['pretitle'] ?? '', false ); ?>
		<?php design_interera_home_the_text( 'h2', 'expert-cta__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'expert-cta__quote', $section['quote'] ?? '' ); ?>

		<?php if ( $metrics || ! empty( $section['button_id'] ) || design_interera_home_has_value( $section['button_text'] ?? '' ) ) : ?>
			<div class="expert-cta__panel">
				<?php if ( $metrics ) : ?>
					<dl class="expert-cta__metrics">
						<?php foreach ( $metrics as $metric ) : ?>
							<div class="expert-cta__metric">
								<?php design_interera_home_the_text( 'dt', 'expert-cta__metric-label', $metric['label'] ?? '', false ); ?>
								<?php design_interera_home_the_text( 'dd', 'expert-cta__metric-value', $metric['value'] ?? '', false ); ?>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>

				<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'expert-cta__button button' ); ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
