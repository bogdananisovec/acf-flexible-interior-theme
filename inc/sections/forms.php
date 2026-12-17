<?php
/**
 * Parse custom form options from textarea rows.
 *
 * @param string $options Raw options list.
 * @return array
 */
function design_interera_home_parse_form_options( $options ) {
	$rows = preg_split( "/\r\n|\r|\n/", (string) $options );

	if ( ! is_array( $rows ) ) {
		return array();
	}

	$parsed = array();

	foreach ( $rows as $row ) {
		$row = trim( $row );

		if ( '' === $row ) {
			continue;
		}

		$parts  = array_map( 'trim', explode( '|', $row, 2 ) );
		$value  = trim( wp_strip_all_tags( html_entity_decode( $parts[0], ENT_QUOTES, get_bloginfo( 'charset' ) ) ) );
		$label  = trim( wp_strip_all_tags( html_entity_decode( $parts[1] ?? $parts[0], ENT_QUOTES, get_bloginfo( 'charset' ) ) ) );

		if ( '' === $value || '' === $label ) {
			continue;
		}

		$parsed[] = array(
			'value' => $value,
			'label' => $label,
		);
	}

	return $parsed;
}

/**
 * Get valid custom form fields.
 *
 * @param array $fields Raw ACF repeater rows.
 * @return array
 */
function design_interera_home_get_form_fields( $fields ) {
	if ( ! is_array( $fields ) || ! $fields ) {
		return array();
	}

	$allowed_types = array( 'text', 'tel', 'email', 'textarea', 'select', 'checkbox', 'hidden', 'action_submit', 'action_call', 'action_telegram', 'action_max' );
	$valid_fields  = array();

	foreach ( $fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}

		$type = sanitize_key( $field['type'] ?? 'text' );
		$is_action = 0 === strpos( $type, 'action_' );

		if ( ! $is_action && empty( $field['name'] ) ) {
			continue;
		}

		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'text';
		}

		if ( in_array( $type, array( 'select', 'checkbox' ), true ) ) {
			$field['parsed_options'] = design_interera_home_parse_form_options( $field['options'] ?? '' );

			if ( 'select' === $type && empty( $field['parsed_options'] ) ) {
				continue;
			}
		}

		$field['type'] = $type;
		$valid_fields[] = $field;
	}

	return $valid_fields;
}

/**
 * Extract configured actions from custom form rows.
 *
 * @param array $fields Valid form rows.
 * @return array
 */
function design_interera_home_get_form_actions( $fields ) {
	$actions = array();

	foreach ( (array) $fields as $field ) {
		$type = sanitize_key( $field['type'] ?? '' );

		if ( 0 !== strpos( $type, 'action_' ) ) {
			continue;
		}

		$actions[] = array(
			'type'  => substr( $type, 7 ),
			'label' => $field['label'] ?? '',
		);
	}

	return $actions;
}

/**
 * Get actions selected in the dedicated form setting.
 *
 * @param array $form             Form settings.
 * @param array $fallback_actions Existing actions used for backward compatibility.
 * @return array
 */
function design_interera_home_get_selected_form_actions( $form, $fallback_actions = array() ) {
	$action_types = is_array( $form['action_types'] ?? null ) ? $form['action_types'] : array();
	$actions      = array();

	foreach ( $action_types as $action_type ) {
		$action_type = sanitize_key( $action_type );

		if ( ! in_array( $action_type, array( 'submit', 'call', 'telegram', 'max' ), true ) ) {
			continue;
		}

		$actions[] = array(
			'type'  => $action_type,
			'label' => $form[ 'action_' . $action_type . '_text' ] ?? '',
		);
	}

	return $actions ? $actions : $fallback_actions;
}

/**
 * Check whether a custom form has renderable content.
 *
 * @param array $form Form group.
 * @return bool
 */
function design_interera_home_has_form( $form ) {
	if ( ! is_array( $form ) ) {
		return false;
	}

	return design_interera_home_has_value( $form['title'] ?? '' )
		|| design_interera_home_has_value( $form['text'] ?? '' )
		|| design_interera_home_has_value( $form['privacy_text'] ?? '' )
		|| ! empty( $form['submit_text'] )
		|| ! empty( $form['action_types'] )
		|| ! empty( design_interera_home_get_form_fields( $form['fields'] ?? array() ) );
}

/**
 * Render a custom ACF form.
 *
 * @param array  $form       Form group.
 * @param string $block_name BEM block.
 */
function design_interera_home_the_custom_form( $form, $block_name ) {
	if ( ! design_interera_home_has_form( $form ) ) {
		return;
	}

	$show_privacy = ! array_key_exists( 'show_privacy', $form ) || ! empty( $form['show_privacy'] );
	$fields       = design_interera_home_get_form_fields( $form['fields'] ?? array() );
	$actions      = design_interera_home_get_selected_form_actions( $form, design_interera_home_get_form_actions( $fields ) );
	$input_fields = array_values(
		array_filter(
			$fields,
			static function ( $field ) use ( $show_privacy ) {
				if ( 0 === strpos( sanitize_key( $field['type'] ?? '' ), 'action_' ) ) {
					return false;
				}

				return $show_privacy || 'privacy' !== sanitize_key( $field['name'] ?? '' );
			}
		)
	);
	$submit_text  = design_interera_home_has_value( $form['submit_text'] ?? '' ) ? $form['submit_text'] : design_interera_get_lead_submit_text();
	$submit_text  = design_interera_get_lead_submit_text( $submit_text );
	$form_classes = array( $block_name . '__form-form', 'custom-form' );
	$has_privacy_field  = false;

	foreach ( $input_fields as $field ) {
		if ( 'privacy' === sanitize_key( $field['name'] ?? '' ) ) {
			$has_privacy_field = true;
			break;
		}
	}

	if ( ! empty( $form['css_class'] ) ) {
		$extra_classes = preg_split( '/\s+/', (string) $form['css_class'] );

		foreach ( $extra_classes as $extra_class ) {
			$extra_class = sanitize_html_class( $extra_class );

			if ( $extra_class ) {
				$form_classes[] = $extra_class;
			}
		}
	}
	?>
	<div class="<?php echo esc_attr( $block_name . '__form' ); ?>">
		<?php design_interera_home_the_text( 'h2', $block_name . '__form-title', $form['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', $block_name . '__form-text', $form['text'] ?? '' ); ?>

		<?php if ( $fields || design_interera_home_has_value( $form['privacy_text'] ?? '' ) || design_interera_home_has_value( $submit_text ) ) : ?>
			<form
				class="<?php echo esc_attr( implode( ' ', array_unique( $form_classes ) ) ); ?>"
				method="post"
				data-lead-form
				<?php if ( ! empty( $form['success_message'] ) ) : ?>
					data-success-message="<?php echo esc_attr( $form['success_message'] ); ?>"
				<?php endif; ?>
			>
				<input type="hidden" name="form_context" value="<?php echo esc_attr( $block_name ); ?>">
				<input type="hidden" name="source_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
				<input type="hidden" name="source_url" value="<?php echo esc_url( design_interera_get_current_url() ); ?>">
				<?php if ( ! $show_privacy ) : ?>
					<input type="hidden" name="privacy_optional" value="1">
				<?php endif; ?>
				<input class="<?php echo esc_attr( $block_name . '__form-website' ); ?>" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">

				<?php foreach ( $input_fields as $field ) : ?>
					<?php
					$type         = $field['type'];
					$name         = sanitize_key( $field['name'] );
					$label        = $field['label'] ?? '';
					$placeholder  = $field['placeholder'] ?? '';
					$default      = $field['default_value'] ?? '';
					$is_required  = ! empty( $field['required'] );
					$field_id     = sanitize_html_class( $block_name . '-form-' . $name );
					$field_class  = $block_name . '__form-field ' . $block_name . '__form-field--' . $type;
					?>

					<?php if ( 'hidden' === $type ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $default ); ?>">
						<?php continue; ?>
					<?php endif; ?>

					<div class="<?php echo esc_attr( $field_class ); ?>">
						<?php if ( design_interera_home_has_value( $label ) && 'checkbox' !== $type ) : ?>
							<label class="<?php echo esc_attr( $block_name . '__form-label' ); ?>" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
						<?php endif; ?>

						<?php if ( in_array( $type, array( 'text', 'tel', 'email' ), true ) ) : ?>
							<input
								class="<?php echo esc_attr( $block_name . '__form-control' ); ?>"
								id="<?php echo esc_attr( $field_id ); ?>"
								type="<?php echo esc_attr( $type ); ?>"
								name="<?php echo esc_attr( $name ); ?>"
								value="<?php echo esc_attr( $default ); ?>"
								<?php if ( design_interera_home_has_value( $placeholder ) ) : ?>
									placeholder="<?php echo esc_attr( $placeholder ); ?>"
								<?php endif; ?>
								<?php echo $is_required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							>
						<?php elseif ( 'textarea' === $type ) : ?>
							<textarea
								class="<?php echo esc_attr( $block_name . '__form-control' ); ?>"
								id="<?php echo esc_attr( $field_id ); ?>"
								name="<?php echo esc_attr( $name ); ?>"
								<?php if ( design_interera_home_has_value( $placeholder ) ) : ?>
									placeholder="<?php echo esc_attr( $placeholder ); ?>"
								<?php endif; ?>
								<?php echo $is_required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							><?php echo esc_textarea( $default ); ?></textarea>
						<?php elseif ( 'select' === $type ) : ?>
							<select
								class="<?php echo esc_attr( $block_name . '__form-control' ); ?>"
								id="<?php echo esc_attr( $field_id ); ?>"
								name="<?php echo esc_attr( $name ); ?>"
								<?php echo $is_required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							>
								<?php if ( design_interera_home_has_value( $placeholder ) ) : ?>
									<option value=""><?php echo esc_html( $placeholder ); ?></option>
								<?php endif; ?>
								<?php foreach ( $field['parsed_options'] as $option ) : ?>
									<option value="<?php echo esc_attr( $option['value'] ); ?>" <?php selected( $default, $option['value'] ); ?>><?php echo esc_html( $option['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php elseif ( 'checkbox' === $type ) : ?>
							<?php $options = $field['parsed_options'] ?? array(); ?>
							<?php if ( $options ) : ?>
								<?php foreach ( $options as $index => $option ) : ?>
									<?php $checkbox_id = sanitize_html_class( $field_id . '-' . $index ); ?>
									<label class="<?php echo esc_attr( $block_name . '__form-checkbox' ); ?>" for="<?php echo esc_attr( $checkbox_id ); ?>">
										<input
											id="<?php echo esc_attr( $checkbox_id ); ?>"
											type="checkbox"
											name="<?php echo esc_attr( $name ); ?>[]"
											value="<?php echo esc_attr( $option['value'] ); ?>"
											<?php echo $is_required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										>
										<span><?php echo esc_html( $option['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							<?php else : ?>
								<label class="<?php echo esc_attr( $block_name . '__form-checkbox' ); ?>" for="<?php echo esc_attr( $field_id ); ?>">
									<input
										id="<?php echo esc_attr( $field_id ); ?>"
										type="checkbox"
										name="<?php echo esc_attr( $name ); ?>"
										value="<?php echo esc_attr( $default ? $default : '1' ); ?>"
										<?php echo $is_required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									>
									<?php if ( design_interera_home_has_value( $label ) ) : ?>
										<span><?php echo esc_html( $label ); ?></span>
									<?php endif; ?>
								</label>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<?php design_interera_the_form_actions( $actions, $block_name . '__form-submit button' ); ?>

				<?php
				if ( $show_privacy && ! $has_privacy_field ) {
					design_interera_home_the_privacy_checkbox( $form['privacy_text'] ?? '', $block_name . '__form-consent' );
				}
				?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
