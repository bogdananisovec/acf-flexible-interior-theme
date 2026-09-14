<?php
/**
 * Global modal renderers.
 *
 * @package design-interera
 */

/**
 * Render all configured site modals.
 */
function design_interera_the_site_modals() {
	$modals = design_interera_get_option( 'site_modals', array() );

	if ( ! is_array( $modals ) || ! $modals ) {
		return;
	}

	foreach ( $modals as $modal ) {
		design_interera_the_site_modal( $modal );
	}
}

/**
 * Render one configured modal.
 *
 * @param array $modal Modal data.
 */
function design_interera_the_site_modal( $modal ) {
	if ( ! is_array( $modal ) || empty( $modal['is_active'] ) || empty( $modal['modal_id'] ) ) {
		return;
	}

	$modal_id          = sanitize_title( $modal['modal_id'] );
	$title             = $modal['title'] ?? '';
	$subtitle          = $modal['subtitle'] ?? '';
	$phone_label       = $modal['phone_label'] ?? '';
	$phone_placeholder = design_interera_home_has_value( $modal['phone_placeholder'] ?? '' ) ? $modal['phone_placeholder'] : '+7 (999) 999-99-99';
	$show_phone        = ! array_key_exists( 'show_phone', $modal ) || ! empty( $modal['show_phone'] );
	$messenger_label   = $modal['messenger_label'] ?? '';
	$messengers        = design_interera_get_modal_messengers( $modal['messengers'] ?? array() );
	$show_privacy      = ! array_key_exists( 'show_privacy', $modal ) || ! empty( $modal['show_privacy'] );
	$privacy_text      = $modal['privacy_text'] ?? '';
	$submit_text       = design_interera_home_has_value( $modal['submit_text'] ?? '' ) ? $modal['submit_text'] : __( 'Отправить', 'design-interera' );
	$extra_class       = ! empty( $modal['css_class'] ) ? sanitize_html_class( $modal['css_class'] ) : '';

	if ( ! design_interera_home_has_value( $title ) && ! design_interera_home_has_value( $phone_label ) && ! $messengers ) {
		return;
	}
	?>
	<div class="site-modal <?php echo esc_attr( $extra_class ); ?>" id="<?php echo esc_attr( $modal_id ); ?>" aria-hidden="true">
		<div class="site-modal__overlay" data-modal-close></div>
		<div class="site-modal__dialog" role="dialog" aria-modal="true" <?php echo $title ? 'aria-labelledby="' . esc_attr( $modal_id . '-title' ) . '"' : ''; ?>>
			<button class="site-modal__close" type="button" aria-label="<?php esc_attr_e( 'Закрыть окно', 'design-interera' ); ?>" data-modal-close>
				<span aria-hidden="true"></span>
			</button>

			<?php design_interera_home_the_text( 'h2', 'site-modal__title', $title ); ?>
			<?php design_interera_home_the_text( 'div', 'site-modal__subtitle', $subtitle ); ?>

			<form class="site-modal__form" method="post" action="" data-lead-form>
				<input type="hidden" name="modal_id" value="<?php echo esc_attr( $modal_id ); ?>">
				<input type="hidden" name="form_context" value="<?php echo esc_attr( 'modal:' . $modal_id ); ?>">
				<input type="hidden" name="source_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
				<input type="hidden" name="source_url" value="<?php echo esc_url( design_interera_get_current_url() ); ?>">
				<?php if ( ! $show_privacy ) : ?>
					<input type="hidden" name="privacy_optional" value="1">
				<?php endif; ?>
				<input class="site-modal__website" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">

				<?php if ( $show_phone && ( design_interera_home_has_value( $phone_label ) || design_interera_home_has_value( $phone_placeholder ) ) ) : ?>
					<div class="site-modal__step">
						<?php design_interera_home_the_text( 'span', 'site-modal__step-label', $phone_label ); ?>
						<input
							class="site-modal__input"
							type="tel"
							name="phone"
							placeholder="<?php echo esc_attr( $phone_placeholder ); ?>"
							required
						>
					</div>
				<?php endif; ?>

				<?php if ( $messengers ) : ?>
					<div class="site-modal__step">
						<?php design_interera_home_the_text( 'span', 'site-modal__step-label', $messenger_label ); ?>
						<div class="site-modal__messengers">
							<?php foreach ( $messengers as $index => $messenger ) : ?>
								<label class="site-modal__messenger<?php echo ! empty( $messenger['selected'] ) ? ' site-modal__messenger--selected' : ''; ?>">
									<input
										class="site-modal__messenger-input"
										type="radio"
										name="messenger"
										value="<?php echo esc_attr( $messenger['value'] ); ?>"
										<?php checked( ! empty( $messenger['selected'] ) || 0 === $index ); ?>
									>
									<?php if ( ! empty( $messenger['icon'] ) ) : ?>
										<?php design_interera_the_image( $messenger['icon'], 'thumbnail', array( 'class' => 'site-modal__messenger-icon', 'alt' => '' ) ); ?>
									<?php endif; ?>
									<span class="site-modal__messenger-label"><?php echo esc_html( $messenger['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $show_privacy ) : ?>
					<?php design_interera_home_the_privacy_checkbox( $privacy_text ); ?>
				<?php endif; ?>

				<button class="site-modal__submit button" type="submit"><?php echo esc_html( $submit_text ); ?></button>
			</form>
		</div>
	</div>
	<?php
}

/**
 * Normalize modal messenger rows and optionally inherit contact icons.
 *
 * @param mixed $rows Repeater rows.
 * @return array
 */
function design_interera_get_modal_messengers( $rows ) {
	if ( ! is_array( $rows ) || ! $rows ) {
		return array();
	}

	$items = array();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$contact = ! empty( $row['contact_id'] ) ? design_interera_get_contact_by_slug( $row['contact_id'] ) : array();
		$label   = $row['label'] ?? ( $contact['label'] ?? ( $contact['admin_title'] ?? '' ) );
		$value   = $row['value'] ?? ( $row['contact_id'] ?? '' );
		$icon    = ! empty( $row['icon'] ) ? $row['icon'] : ( $contact['icon'] ?? '' );

		if ( ! design_interera_home_has_value( $label ) && ! $icon ) {
			continue;
		}

		$items[] = array(
			'label'    => $label,
			'value'    => $value ? $value : sanitize_title( $label ),
			'icon'     => $icon,
			'selected' => ! empty( $row['selected'] ),
		);
	}

	return $items;
}
