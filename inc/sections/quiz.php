<?php
/**
 * Render hero quiz option cards.
 *
 * @param array $options Option rows.
 */
function design_interera_home_the_quiz_options( $options, $group_name = 'hero_quiz_option' ) {
	$options = design_interera_home_filter_rows( $options, array( 'label', 'image' ) );

	if ( ! $options ) {
		return;
	}
	?>
	<div class="hero__quiz-options">
		<?php foreach ( $options as $option ) : ?>
			<label class="hero__quiz-option<?php echo ! empty( $option['is_selected'] ) ? ' hero__quiz-option--selected' : ''; ?>">
				<input class="hero__quiz-option-input" type="radio" name="<?php echo esc_attr( $group_name ); ?>" value="<?php echo esc_attr( sanitize_title( $option['label'] ?? '' ) ); ?>" <?php checked( ! empty( $option['is_selected'] ) ); ?>>
				<?php if ( ! empty( $option['image'] ) ) : ?>
					<span class="hero__quiz-option-image">
						<?php design_interera_the_image( $option['image'], 'medium', array( 'class' => 'hero__quiz-option-img' ) ); ?>
					</span>
				<?php endif; ?>
				<?php design_interera_home_the_text( 'span', 'hero__quiz-option-label', $option['label'] ?? '', false ); ?>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Normalize a quiz messenger label to the CRM channel value.
 *
 * @param string $label Messenger label.
 * @return string
 */
function design_interera_home_get_quiz_messenger_value( $label ) {
	$label = trim( wp_strip_all_tags( (string) $label ) );
	$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $label, 'UTF-8' ) : strtolower( $label );

	if ( preg_match( '/(звон|телефон|phone|call)/u', $lower ) ) {
		return 'phone';
	}

	if ( false !== strpos( $lower, 'telegram' ) || false !== strpos( $lower, 'телеграм' ) || 'tg' === $lower ) {
		return 'telegram';
	}

	if ( 'max' === $lower || 'макс' === $lower || false !== strpos( $lower, ' max' ) ) {
		return 'max';
	}

	if ( false !== strpos( $lower, 'whatsapp' ) || false !== strpos( $lower, 'вотсап' ) || false !== strpos( $lower, 'ватсап' ) ) {
		return 'whatsapp';
	}

	return sanitize_title( $label );
}

/**
 * Render final quiz messenger choices.
 *
 * @param array $messengers Messenger rows.
 */
function design_interera_home_the_quiz_messengers( $messengers, $group_name = 'hero_quiz_messenger' ) {
	$messengers = design_interera_home_filter_rows( $messengers, array( 'label', 'icon', 'is_selected' ) );

	if ( ! $messengers ) {
		return;
	}
	?>
	<div class="hero__quiz-messengers">
		<?php foreach ( $messengers as $messenger ) : ?>
			<label class="hero__quiz-messenger<?php echo ! empty( $messenger['is_selected'] ) ? ' hero__quiz-messenger--selected' : ''; ?>">
				<input class="hero__quiz-messenger-input" type="radio" name="<?php echo esc_attr( $group_name ); ?>" value="<?php echo esc_attr( design_interera_home_get_quiz_messenger_value( $messenger['label'] ?? '' ) ); ?>" <?php checked( ! empty( $messenger['is_selected'] ) ); ?>>
				<?php if ( ! empty( $messenger['icon'] ) ) : ?>
					<?php design_interera_the_image( $messenger['icon'], 'thumbnail', array( 'class' => 'hero__quiz-messenger-icon' ) ); ?>
				<?php endif; ?>
				<?php design_interera_home_the_text( 'span', 'hero__quiz-messenger-label', $messenger['label'] ?? '', false ); ?>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Convert legacy quiz messenger rows to the shared form actions.
 *
 * @param array $messengers Messenger rows from the quiz final step.
 * @return array
 */
function design_interera_home_get_quiz_form_actions( $messengers ) {
	$messengers = design_interera_home_filter_rows( $messengers, array( 'label', 'icon', 'is_selected' ) );
	$actions    = array();

	foreach ( $messengers as $messenger ) {
		$label      = trim( (string) ( $messenger['label'] ?? '' ) );
		$label_key  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $label, 'UTF-8' ) : strtolower( $label );
		$action_type = '';

		if ( preg_match( '/(звон|телефон|phone|call)/u', $label_key ) ) {
			$action_type = 'call';
		} elseif ( false !== strpos( $label_key, 'telegram' ) || false !== strpos( $label_key, 'телеграм' ) ) {
			$action_type = 'telegram';
		} elseif ( 'max' === $label_key || 'макс' === $label_key || false !== strpos( $label_key, ' max' ) ) {
			$action_type = 'max';
		}

		if ( ! $action_type ) {
			continue;
		}

		$actions[] = array(
			'type'  => $action_type,
			'label' => $label,
		);
	}

	return $actions;
}

/**
 * Get hero variant-specific field value with legacy fallback.
 *
 * @param array  $section       Section data.
 * @param string $variant_field Variant-specific field name.
 * @param string $fallback      Legacy field name.
 * @return mixed
 */
function design_interera_home_get_variant_field( $section, $variant_field, $fallback ) {
	if ( design_interera_home_has_value( $section[ $variant_field ] ?? '' ) ) {
		return $section[ $variant_field ];
	}

	return $section[ $fallback ] ?? '';
}

/**
 * Get hero variant-specific boolean with legacy fallback.
 *
 * @param array  $section       Section data.
 * @param string $variant_field Variant-specific field name.
 * @param string $fallback      Legacy field name.
 * @return bool
 */
function design_interera_home_get_variant_bool( $section, $variant_field, $fallback ) {
	if ( array_key_exists( $variant_field, $section ) ) {
		return ! empty( $section[ $variant_field ] );
	}

	if ( array_key_exists( $fallback, $section ) ) {
		return ! empty( $section[ $fallback ] );
	}

	return true;
}

/**
 * Render image or video attachment for hero designer media.
 *
 * @param int|array $attachment Attachment ID or ACF value.
 * @param string    $class      CSS class.
 */
function design_interera_home_the_designer_media( $attachment, $class = 'hero__designer-img' ) {
	if ( is_array( $attachment ) ) {
		$attachment = $attachment['ID'] ?? ( $attachment['id'] ?? 0 );
	}

	$attachment = absint( $attachment );

	if ( ! $attachment ) {
		return;
	}

	$mime = (string) get_post_mime_type( $attachment );

	if ( 0 === strpos( $mime, 'video/' ) ) {
		$url = wp_get_attachment_url( $attachment );

		if ( ! $url ) {
			return;
		}

		printf(
			'<video class="%1$s" src="%2$s" autoplay muted loop playsinline preload="metadata"></video>',
			esc_attr( $class ),
			esc_url( $url )
		);
		return;
	}

	design_interera_the_image( $attachment, 'large', array( 'class' => $class ) );
}

/**
 * Render designer value cards title with fixed line breaks from the design.
 *
 * @param string $title Title text.
 */
function design_interera_home_the_designer_value_cards_title( $title ) {
	if ( ! design_interera_home_has_value( $title ) ) {
		return;
	}

	$plain_title = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $title ) ) );

	if ( 'От дизайнера зависит не только внешний вид интерьера' !== $plain_title ) {
		design_interera_home_the_text( 'h2', 'cards-grid__title', $title );
		return;
	}
	?>
	<h2 class="cards-grid__title">
		<?php echo esc_html( 'От дизайнера зависит' ); ?><br>
		<?php echo esc_html( 'не только' ); ?> <span><?php echo esc_html( 'внешний' ); ?></span><br>
		<span><?php echo esc_html( 'вид интерьера' ); ?></span>
	</h2>
	<?php
}

/**
 * Render hero quiz steps.
 *
 * @param array $steps Step rows.
 */
function design_interera_home_the_quiz_steps( $steps, $section = array() ) {
	$steps             = design_interera_home_filter_rows( $steps, array( 'step_label', 'question', 'progress', 'options', 'text', 'phone_placeholder', 'messengers', 'button_text', 'back_button_text' ) );
	$legacy_final_step = array();

	if ( $steps ) {
		$last_step_index      = count( $steps ) - 1;
		$last_step            = $steps[ $last_step_index ];
		$last_step_messengers = design_interera_home_filter_rows( $last_step['messengers'] ?? array(), array( 'label', 'icon', 'is_selected' ) );
		$has_last_step_options = ! empty( design_interera_home_filter_rows( $last_step['options'] ?? array(), array( 'label', 'image', 'is_selected' ) ) );
		$is_legacy_final_step  = design_interera_home_has_value( $last_step['phone_placeholder'] ?? '' )
			|| ! empty( $last_step_messengers )
			|| ( ! $has_last_step_options && (
				design_interera_home_has_value( $last_step['text'] ?? '' )
				|| design_interera_home_has_value( $last_step['button_text'] ?? '' )
				|| design_interera_home_has_value( $last_step['step_label'] ?? '' )
				|| design_interera_home_has_value( $last_step['question'] ?? '' )
			) );

		if ( $is_legacy_final_step ) {
			$legacy_final_step                = $last_step;
			$legacy_final_step['messengers'] = $last_step_messengers;
			array_splice( $steps, $last_step_index, 1 );
		}
	}

	$final_step_label = design_interera_home_has_value( $section['quiz_final_step_label'] ?? '' ) ? $section['quiz_final_step_label'] : ( $legacy_final_step['step_label'] ?? '' );
	$final_progress   = design_interera_home_has_value( $section['quiz_final_progress'] ?? '' ) ? $section['quiz_final_progress'] : ( $legacy_final_step['progress'] ?? '' );
	$final_question   = design_interera_home_has_value( $section['quiz_final_question'] ?? '' ) ? $section['quiz_final_question'] : ( $legacy_final_step['question'] ?? '' );
	$final_text       = design_interera_home_has_value( $section['quiz_final_text'] ?? '' ) ? $section['quiz_final_text'] : ( $legacy_final_step['text'] ?? '' );
	$final_phone      = design_interera_home_has_value( $section['quiz_final_phone_placeholder'] ?? '' ) ? $section['quiz_final_phone_placeholder'] : ( $legacy_final_step['phone_placeholder'] ?? '' );
	$final_button     = design_interera_home_has_value( $section['quiz_final_button_text'] ?? '' ) ? $section['quiz_final_button_text'] : ( $legacy_final_step['button_text'] ?? '' );
	$final_messengers = design_interera_home_filter_rows( $section['quiz_final_messengers'] ?? array(), array( 'label', 'icon', 'is_selected' ) );

	if ( ! $final_messengers && ! empty( $legacy_final_step['messengers'] ) ) {
		$final_messengers = $legacy_final_step['messengers'];
	}

	$show_final_privacy   = ! array_key_exists( 'quiz_final_show_privacy', $section ) || ! empty( $section['quiz_final_show_privacy'] );
	$final_privacy_text   = $section['quiz_final_privacy_text'] ?? '';

	$has_final_step = design_interera_home_has_value( $final_step_label )
		|| design_interera_home_has_value( $final_question )
		|| design_interera_home_has_value( $final_text )
		|| design_interera_home_has_value( $final_phone )
		|| ! empty( $final_messengers )
		|| design_interera_home_has_value( $final_button );

	if ( ! $steps && ! $has_final_step ) {
		return;
	}

	$final_button = design_interera_home_has_value( $final_button ) ? $final_button : __( 'Отправить', 'design-interera' );
	?>
	<div class="hero__quiz-steps">
		<?php foreach ( $steps as $index => $step ) : ?>
			<div class="hero__quiz-step hero__quiz-step--<?php echo esc_attr( (string) ( $index + 1 ) ); ?><?php echo 0 === $index ? ' hero__quiz-step--active' : ''; ?>">
				<?php design_interera_home_the_text( 'h2', 'hero__quiz-question', $step['question'] ?? '' ); ?>
				<?php design_interera_home_the_text( 'div', 'hero__quiz-step-label', $step['step_label'] ?? '', false ); ?>

				<?php if ( isset( $step['progress'] ) && '' !== (string) $step['progress'] ) : ?>
					<div class="hero__quiz-progress" aria-hidden="true">
						<span class="hero__quiz-progress-bar" style="width: <?php echo esc_attr( min( 100, max( 0, (int) $step['progress'] ) ) ); ?>%;"></span>
					</div>
				<?php endif; ?>

				<?php design_interera_home_the_quiz_options( $step['options'] ?? array(), 'hero_quiz_option_' . ( $index + 1 ) ); ?>

				<div class="hero__quiz-actions">
					<?php if ( design_interera_home_has_value( $step['back_button_text'] ?? '' ) ) : ?>
						<button class="hero__quiz-back button" type="button" data-hero-quiz-back>
							<?php echo esc_html( $step['back_button_text'] ); ?>
						</button>
					<?php endif; ?>
					<?php if ( design_interera_home_has_value( $step['button_text'] ?? '' ) ) : ?>
						<button class="hero__quiz-button button" type="button" data-hero-quiz-next>
							<?php echo esc_html( $step['button_text'] ); ?>
						</button>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>

		<?php if ( $has_final_step ) : ?>
			<div class="hero__quiz-step hero__quiz-step--final">
				<form class="hero__quiz-form custom-form" method="post" data-lead-form>
					<input type="hidden" name="form_context" value="hero_quiz">
					<input type="hidden" name="source_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
					<input type="hidden" name="source_url" value="<?php echo esc_url( design_interera_get_current_url() ); ?>">
					<input class="hero__quiz-website" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">

					<?php design_interera_home_the_text( 'div', 'hero__quiz-step-label', $final_step_label, false ); ?>

					<?php if ( '' !== (string) $final_progress ) : ?>
						<div class="hero__quiz-progress" aria-hidden="true">
							<span class="hero__quiz-progress-bar" style="width: <?php echo esc_attr( min( 100, max( 0, (int) $final_progress ) ) ); ?>%;"></span>
						</div>
					<?php endif; ?>

					<?php design_interera_home_the_text( 'h2', 'hero__quiz-question', $final_question ); ?>

					<?php if ( design_interera_home_has_value( $final_text ) || design_interera_home_has_value( $final_phone ) ) : ?>
						<div class="hero__quiz-final-card">
							<?php design_interera_home_the_text( 'div', 'hero__quiz-step-text', $final_text ); ?>

							<?php if ( design_interera_home_has_value( $final_phone ) ) : ?>
								<input class="hero__quiz-phone" type="tel" name="phone" placeholder="<?php echo esc_attr( $final_phone ); ?>" required>
							<?php endif; ?>

						</div>
					<?php endif; ?>

					<?php design_interera_home_the_quiz_messengers( $final_messengers, 'messenger' ); ?>

					<?php if ( ! $show_final_privacy ) : ?>
						<input type="hidden" name="privacy_optional" value="1">
					<?php else : ?>
						<?php design_interera_home_the_privacy_checkbox( $final_privacy_text, 'hero__quiz-privacy' ); ?>
					<?php endif; ?>

					<button class="hero__quiz-submit site-modal__submit button" type="submit"><?php echo esc_html( $final_button ); ?></button>
				</form>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
