<?php
/**
 * Render contacts section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_contacts( $section ) {
	$site_address   = design_interera_get_option( 'site_address' );
	$work_hours     = design_interera_get_option( 'work_hours' );
	$question_title = design_interera_get_option( 'header_question_title' );
	$question_text  = design_interera_get_option( 'header_question_text' );
	$phone_contact  = design_interera_get_phone_contact();
	$email_contact  = design_interera_get_email_contact();
	$extra_cards    = design_interera_home_filter_rows( $section['extra_cards'] ?? array(), array( 'title', 'text', 'icon' ) );
	$socials        = array_filter(
		design_interera_get_contacts(),
		static function ( $contact ) {
			if ( empty( $contact['url'] ) || ! design_interera_get_link_url( $contact['url'] ) ) {
				return false;
			}

			$url = design_interera_get_link_url( $contact['url'] );

			return 0 !== strpos( (string) $url, 'tel:' ) && 0 !== strpos( (string) $url, 'mailto:' );
		}
	);
	$has_content    = design_interera_home_has_value( $section['title'] ?? '' )
		|| design_interera_home_has_value( $section['text'] ?? '' )
		|| design_interera_home_has_value( $site_address )
		|| $phone_contact
		|| $email_contact
		|| $socials
		|| design_interera_home_has_value( $question_title )
		|| design_interera_home_has_value( $question_text )
		|| design_interera_home_has_value( $section['route_text'] ?? '' )
		|| design_interera_home_has_value( $section['schedule_text'] ?? '' )
		|| $extra_cards;
	$has_map        = ! empty( $section['map_image'] ) || design_interera_home_has_value( $section['map_embed'] ?? '' );

	if ( ! $has_content && ! $has_map ) {
		return;
	}
	?>
	<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) ) : ?>
		<div class="contacts__header">
			<?php design_interera_home_the_breadcrumbs(); ?>
			<?php design_interera_home_the_text( 'h1', 'contacts__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'contacts__text', $section['text'] ?? '' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_content ) : ?>
		<div class="contacts__content">

			<?php if ( design_interera_home_has_value( $site_address ) ) : ?>
				<div class="contacts__item">
					<span class="contacts__label"><?php esc_html_e( 'Адрес', 'design-interera' ); ?></span>
					<div class="contacts__value"><?php echo design_interera_home_format_text( $site_address ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>
			<?php endif; ?>

			<?php if ( design_interera_home_has_value( $section['route_text'] ?? '' ) ) : ?>
				<div class="contacts__item contacts__item--route">
					<span class="contacts__label"><?php esc_html_e( 'Как добраться', 'design-interera' ); ?></span>
					<div class="contacts__value"><?php echo design_interera_home_format_text( $section['route_text'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>
			<?php endif; ?>

			<?php if ( design_interera_home_has_value( $section['schedule_text'] ?? '' ) ) : ?>
				<div class="contacts__item contacts__item--schedule">
					<span class="contacts__label"><?php esc_html_e( 'График', 'design-interera' ); ?></span>
					<div class="contacts__value"><?php echo design_interera_home_format_text( $section['schedule_text'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>
			<?php endif; ?>

			<?php if ( design_interera_home_has_value( $question_title ) || design_interera_home_has_value( $question_text ) || $socials ) : ?>
				<div class="contacts__item contacts__item--question">
					<?php design_interera_home_the_text( 'span', 'contacts__label', $question_title ); ?>
					<?php design_interera_home_the_text( 'div', 'contacts__value', $question_text ); ?>
					<?php if ( $socials ) : ?>
						<div class="contacts__socials">
							<?php foreach ( $socials as $social ) : ?>
								<?php design_interera_the_contact_link( $social, 'contacts-social', false ); ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $phone_contact || design_interera_home_has_value( $work_hours ) ) : ?>
				<div class="contacts__item contacts__item--phone">
					<?php if ( $phone_contact ) : ?>
						<?php
						$phone_url      = ! empty( $phone_contact['url'] ) ? design_interera_get_link_url( $phone_contact['url'] ) : '';
						$phone_target   = ! empty( $phone_contact['url'] ) ? design_interera_get_link_target( $phone_contact['url'] ) : '';
						$phone_label    = ! empty( $phone_contact['label'] ) ? $phone_contact['label'] : ( $phone_contact['admin_title'] ?? '' );
						$phone_modifier = design_interera_get_contact_css_modifier( $phone_contact );
						$phone_classes  = 'contacts-phone';

						if ( $phone_modifier ) {
							$phone_classes .= ' contacts-phone--' . sanitize_html_class( $phone_modifier );
						}
						?>
						<?php if ( $phone_url ) : ?>
							<a
								class="<?php echo esc_attr( $phone_classes ); ?>"
								href="<?php echo esc_url( $phone_url ); ?>"
								<?php if ( $phone_target ) : ?>
									target="<?php echo esc_attr( $phone_target ); ?>"
									rel="noopener"
								<?php endif; ?>
								<?php if ( $phone_label ) : ?>
									aria-label="<?php echo esc_attr( $phone_label ); ?>"
								<?php endif; ?>
							>
								<?php if ( ! empty( $phone_contact['icon'] ) ) : ?>
									<span class="contacts-phone__icon-wrap">
										<?php
										design_interera_the_image(
											$phone_contact['icon'],
											'thumbnail',
											array(
												'class' => 'contacts-phone__icon',
												'alt'   => '',
											)
										);
										?>
									</span>
								<?php endif; ?>
								<span class="contacts-phone__content">
									<?php if ( $phone_label ) : ?>
										<span class="contacts-phone__label"><?php echo esc_html( $phone_label ); ?></span>
									<?php endif; ?>
									<?php design_interera_home_the_text( 'span', 'contacts__work-hours', $work_hours ); ?>
								</span>
							</a>
						<?php endif; ?>
					<?php else : ?>
						<?php design_interera_home_the_text( 'span', 'contacts__work-hours', $work_hours ); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $email_contact ) : ?>
				<?php
				$email_url   = ! empty( $email_contact['url'] ) ? design_interera_get_link_url( $email_contact['url'] ) : '';
				$email_value = preg_replace( '/^mailto:/', '', (string) $email_url );
				?>
				<div class="contacts__item contacts__item--email">
					<span class="contacts__label"><?php esc_html_e( 'Email', 'design-interera' ); ?></span>
					<?php design_interera_the_contact_link( $email_contact, 'contacts-email', true ); ?>
					<?php if ( $email_value ) : ?>
						<button class="contacts__copy-email" type="button" data-copy-value="<?php echo esc_attr( $email_value ); ?>">
							<?php
							if ( ! empty( $email_contact['icon'] ) ) {
								design_interera_the_image(
									$email_contact['icon'],
									'thumbnail',
									array(
										'class' => 'contacts__copy-email-icon',
										'alt'   => '',
									)
								);
							}
							?>
							<?php esc_html_e( 'Скопировать почту', 'design-interera' ); ?>
						</button>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $extra_cards ) : ?>
				<div class="contacts__extra-cards">
					<?php foreach ( $extra_cards as $card ) : ?>
						<article class="contacts__extra-card">
							<?php if ( ! empty( $card['icon'] ) ) : ?>
								<?php design_interera_the_image( $card['icon'], 'thumbnail', array( 'class' => 'contacts__extra-card-icon' ) ); ?>
							<?php endif; ?>
							<?php design_interera_home_the_text( 'h3', 'contacts__extra-card-title', $card['title'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'div', 'contacts__extra-card-text', $card['text'] ?? '' ); ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_map ) : ?>
		<div class="contacts__map">
			<?php if ( ! empty( $section['map_image'] ) ) : ?>
				<?php design_interera_the_image( $section['map_image'], 'large', array( 'class' => 'contacts__map-img' ) ); ?>
			<?php else : ?>
				<?php echo design_interera_home_format_map_embed( $section['map_embed'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Format a map iframe/embed field.
 *
 * @param string $embed Embed code.
 * @return string
 */
function design_interera_home_format_map_embed( $embed ) {
	$embed = trim( (string) $embed );

	if ( '' === $embed ) {
		return '';
	}

	$allowed_html = array(
		'iframe' => array(
			'src'             => true,
			'width'           => true,
			'height'          => true,
			'style'           => true,
			'loading'         => true,
			'allowfullscreen' => true,
			'referrerpolicy'  => true,
			'class'           => true,
			'title'           => true,
		),
	);

	return wp_kses( $embed, $allowed_html );
}
