<?php
/**
 * Render text-media section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_text_media( $section ) {
	$has_content = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$has_image   = ! empty( $section['image'] );
	$items       = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'text', 'image' ) );

	if ( ! $has_content && ! $has_image && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_content ) : ?>
		<div class="text-media__content">
			<?php design_interera_home_the_text( 'h2', 'text-media__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'text-media__text', $section['text'] ?? '', false ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_image ) : ?>
		<div class="text-media__image">
			<?php design_interera_the_image( $section['image'], 'large', array( 'class' => 'text-media__img' ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="text-media__items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$image_position = ! empty( $item['image_position'] ) ? sanitize_html_class( $item['image_position'] ) : 'right';
				?>
				<article class="<?php echo esc_attr( 'text-media__item text-media__item--image-' . $image_position ); ?>">
					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="text-media__item-image">
							<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'text-media__item-img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php if ( design_interera_home_has_value( $item['title'] ?? '' ) || design_interera_home_has_value( $item['text'] ?? '' ) ) : ?>
						<div class="text-media__item-content">
							<?php design_interera_home_the_text( 'h3', 'text-media__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'text-media__item-text', $item['text'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render FAQ section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_faq( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'question', 'answer' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'faq__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<div class="faq__items">
			<?php foreach ( $items as $index => $item ) : ?>
				<div class="faq__item<?php echo 0 === $index ? ' faq__item--active' : ''; ?>">
					<?php if ( design_interera_home_has_value( $item['question'] ?? '' ) ) : ?>
						<h3 class="faq__question">
<button class="faq__question-button" type="button" aria-expanded="<?php echo 0 === $index ? 'true' : 'false'; ?>">
	<span><?php echo design_interera_home_format_text( $item['question'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>

	<div class="faq__question-toggle">
		<span class="faq__question-action">
			<?php echo 0 === $index ? 'Свернуть' : 'Развернуть'; ?>
		</span>

		<span class="faq__question-icon" aria-hidden="true"></span>
	</div>
</button>
						</h3>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'div', 'faq__answer', $item['answer'] ?? '' ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render CTA section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_cta( $section ) {
	$form              = $section['form'] ?? array();
	$has_form          = design_interera_home_has_form( $form );
	$has_content       = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || design_interera_home_has_value( $section['features'] ?? '' ) || ! empty( $section['button_id'] );
	$has_media         = ! empty( $section['background_image'] ) || ! empty( $section['side_image'] );
	$is_contact_coffee = 'contact_cta' === ( $section['acf_fc_layout'] ?? '' ) && 'coffee' === ( $section['view_type'] ?? '' );

	if ( ! $has_content && ! $has_media && ! $has_form ) {
		return;
	}
	?>
	<?php if ( $has_content ) : ?>
		<div class="cta__content">
			<?php design_interera_home_the_text( 'h2', 'cta__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'cta__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'cta__text', $section['text'] ?? '' ); ?>
			<?php if ( ! $has_form ) : ?>
				<?php design_interera_home_the_lines_list( $section['features'] ?? '', 'cta__features' ); ?>
			<?php endif; ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'cta__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $is_contact_coffee && ( $has_form || $has_media ) ) : ?>
		<div class="cta__body">
	<?php endif; ?>

	<?php if ( $has_form ) : ?>
		<div class="cta__form-wrap">
			<?php design_interera_home_the_custom_form( $form, 'cta' ); ?>
			<?php design_interera_home_the_lines_list( $section['features'] ?? '', 'cta__features' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_media ) : ?>
		<div class="cta__image">
			<?php if ( ! empty( $section['background_image'] ) ) : ?>
				<?php design_interera_the_image( $section['background_image'], 'large', array( 'class' => 'cta__img' ) ); ?>
			<?php endif; ?>
			<?php if ( ! empty( $section['side_image'] ) ) : ?>
				<?php design_interera_the_image( $section['side_image'], 'medium_large', array( 'class' => 'cta__side-img' ) ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $is_contact_coffee && ( $has_form || $has_media ) ) : ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render content section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_content( $section ) {
	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['content'] ?? '' ) ) {
		return;
	}
	?>
	<div class="content__content">
		<?php design_interera_home_the_text( 'h2', 'content__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'content__text', $section['content'] ?? '', false ); ?>
	</div>
	<?php
}

/**
 * Render table of contents section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_table_of_contents( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'label', 'link' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'table-of-contents__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<ol class="table-of-contents__list">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$link = design_interera_get_link_url( $item['link'] ?? '' );
				$text = $item['label'] ?? '';
				?>
				<?php if ( ! design_interera_home_has_value( $text ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<li class="table-of-contents__item">
					<?php if ( $link ) : ?>
						<a class="table-of-contents__link" href="<?php echo esc_url( $link ); ?>">
							<?php echo design_interera_home_format_text( $text, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php else : ?>
						<span class="table-of-contents__text"><?php echo design_interera_home_format_text( $text, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
	<?php
}

/**
 * Render article sections.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_article_sections( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'anchor_id', 'title', 'text', 'image' ) );
	$content = $section['content'] ?? '';

	if ( ! design_interera_home_has_value( $content ) && ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php if ( design_interera_home_has_value( $content ) ) : ?>
		<div class="article-sections__content">
			<?php
			$formatted_content = design_interera_home_format_text( $content );
			// nl2br in format_text turns the structural newlines around block tags into <br>; strip them back out.
			$formatted_content = preg_replace( '#(</?(?:h2|ul|li|pre)[^>]*>)(?:\s*<br\s*/?>)+#i', '$1', $formatted_content );
			$formatted_content = preg_replace( '#(?:<br\s*/?>\s*)+(</?(?:h2|ul|li|pre)[^>]*>)#i', '$1', $formatted_content );
			$formatted_content = preg_replace_callback(
				'#<pre[^>]*>.*?</pre>#is',
				function ( $matches ) {
					return preg_replace( '#<br\s*/?>#i', '', $matches[0] );
				},
				$formatted_content
			);
			echo $formatted_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) ) : ?>
		<div class="article-sections__intro">
			<?php design_interera_home_the_text( 'h2', 'article-sections__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'article-sections__text', $section['text'] ?? '', false ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="article-sections__items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$anchor_id = ! empty( $item['anchor_id'] ) ? sanitize_title( $item['anchor_id'] ) : '';
				?>
				<article class="article-sections__item" <?php echo $anchor_id ? 'id="' . esc_attr( $anchor_id ) . '"' : ''; ?>>
					<div class="article-sections__content">
						<?php design_interera_home_the_text( 'h3', 'article-sections__item-title', $item['title'] ?? '' ); ?>
						<?php design_interera_home_the_text( 'div', 'article-sections__item-text', $item['text'] ?? '', false ); ?>
					</div>

					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="article-sections__image">
							<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'article-sections__img' ) ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render simple article section button from an ACF link field.
 *
 * @param array|string $link Link field value.
 * @param string       $text Optional custom button text.
 * @param string       $class Button class.
 */
function design_interera_home_the_article_button( $link, $text = '', $class = '' ) {
	$url = design_interera_get_link_url( $link );

	if ( ! $url ) {
		return;
	}

	$label  = design_interera_home_has_value( $text ) ? $text : ( is_array( $link ) ? ( $link['title'] ?? '' ) : '' );
	$target = is_array( $link ) && ! empty( $link['target'] ) ? $link['target'] : '';

	if ( ! design_interera_home_has_value( $label ) ) {
		$label = __( 'Подробнее', 'design-interera' );
	}
	?>
	<a class="<?php echo esc_attr( trim( $class . ' button' ) ); ?>" href="<?php echo esc_url( $url ); ?>" <?php echo $target ? 'target="' . esc_attr( $target ) . '"' : ''; ?>>
		<?php echo esc_html( $label ); ?>
	</a>
	<?php
}
