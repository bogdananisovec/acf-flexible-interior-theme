<?php
/**
 * Get contact method rows for the scroll-video hero form.
 *
 * @param array $rows ACF messenger rows.
 * @return array
 */
function design_interera_home_get_scroll_messengers( $rows ) {
	$rows    = design_interera_home_filter_rows( $rows, array( 'label', 'icon', 'is_selected' ) );
	$methods = array();

	foreach ( $rows as $row ) {
		$label = trim( wp_strip_all_tags( (string) ( $row['label'] ?? '' ) ) );

		if ( '' === $label ) {
			continue;
		}

		$methods[] = array(
			'label'       => $label,
			'icon'        => $row['icon'] ?? '',
			'is_selected' => ! empty( $row['is_selected'] ),
		);
	}

	if ( $methods ) {
		return $methods;
	}

	$fallbacks = array(
		array(
			'label' => 'Звонок',
			'slugs' => array( 'phone', 'tel', 'telefon', 'звонок' ),
		),
		array(
			'label' => 'Макс',
			'slugs' => array( 'max', 'макс' ),
		),
		array(
			'label' => 'Телеграм',
			'slugs' => array( 'telegram', 'tg', 'телеграм' ),
		),
		array(
			'label' => 'Вотсап',
			'slugs' => array( 'whatsapp', 'wa', 'вотсап' ),
		),
	);

	foreach ( $fallbacks as $index => $fallback ) {
		$contact = design_interera_get_contact_by_slug( $fallback['slugs'] );

		$methods[] = array(
			'label'       => $fallback['label'],
			'icon'        => $contact['icon'] ?? '',
			'is_selected' => 0 === $index,
		);
	}

	return $methods;
}

/**
 * Render the scroll-controlled video hero variant.
 *
 * @param array $section        Section data.
 * @param array $global_reviews Global reviews data.
 */
function design_interera_render_home_scroll_video_hero( $section, $global_reviews = array() ) {
	$form          = is_array( $section['scroll_form'] ?? null ) ? $section['scroll_form'] : array();
	$title         = design_interera_home_has_value( $section['scroll_title'] ?? '' ) ? $section['scroll_title'] : 'ДИЗАЙН ИНТЕРЬЕРА';
	$subtitle      = design_interera_home_has_value( $section['scroll_subtitle'] ?? '' ) ? $section['scroll_subtitle'] : "для жизни и бизнеса\n1500 - 4000 ₽/м²";
	$features      = design_interera_home_filter_rows( $section['scroll_features'] ?? array(), array( 'text' ) );
	$form_title    = design_interera_home_has_value( $form['title'] ?? '' ) ? $form['title'] : 'Хотите понять, какие решения подойдут для вашей планировки?';
	$form_subtitle = design_interera_home_has_value( $form['subtitle'] ?? '' ) ? $form['subtitle'] : 'С подбором стиля и примерного бюджета<br>1500–4 000 ₽/м²';
	$form_callout  = design_interera_home_has_value( $form['callout_text'] ?? '' ) ? $form['callout_text'] : 'Позвоните дизайнеру интерьера';
	$phone         = design_interera_home_has_value( $form['phone_placeholder'] ?? '' ) ? $form['phone_placeholder'] : '+7 (999) 999-99-99';
	$button        = design_interera_get_lead_submit_text( design_interera_home_has_value( $form['button_text'] ?? '' ) ? $form['button_text'] : design_interera_get_lead_submit_text() );
	$success       = design_interera_home_has_value( $form['success_message'] ?? '' ) ? $form['success_message'] : 'Спасибо! Мы скоро свяжемся с вами.';
	$privacy       = $form['privacy_text'] ?? '';
	$messengers    = design_interera_home_get_scroll_messengers( $form['messengers'] ?? array() );
	$city          = design_interera_get_local_city( 'nominative' );
	$local_phone   = design_interera_get_local_phone();
	$local_phone_url = design_interera_get_local_phone_url();
	$show_privacy  = ! array_key_exists( 'show_privacy', $form ) || ! empty( $form['show_privacy'] );
	$show_phone    = ! array_key_exists( 'show_phone', $form ) || ! empty( $form['show_phone'] );
	$scroll_actions = design_interera_home_get_selected_form_actions(
		$form,
		array(
			array(
				'type'  => 'call',
				'label' => $local_phone,
			),
		)
	);
	$static_actions = design_interera_home_get_selected_form_actions( $form );
	$frame_base    = get_template_directory_uri() . '/assets/images/hero-scroll';
	$poster        = ! empty( $section['scroll_video_poster'] ) ? wp_get_attachment_image_url( $section['scroll_video_poster'], 'full' ) : $frame_base . '/desktop/frame-0001.webp';
	$static_style  = $poster ? '--hero-static-bg: url(' . esc_url( $poster ) . ');' : '';
	$collapsed     = design_interera_home_has_value( $section['scroll_collapsed_title'] ?? '' ) ? $section['scroll_collapsed_title'] : $form_title;
	$collapse_text = design_interera_home_has_value( $section['scroll_collapse_text'] ?? '' ) ? $section['scroll_collapse_text'] : 'Свернуть';
	$static_title  = design_interera_home_has_value( $section['scroll_static_title'] ?? '' ) ? $section['scroll_static_title'] : $title;
	$static_text   = design_interera_home_has_value( $section['scroll_static_subtitle'] ?? '' ) ? $section['scroll_static_subtitle'] : 'для жизни и бизнеса';
	$static_price  = design_interera_home_has_value( $section['scroll_static_price'] ?? '' ) ? $section['scroll_static_price'] : 'от 1500 - 4 000 ₽/м²';

	if ( 'ДИЗАЙН ИНТЕРЬЕРА' === trim( (string) $title ) ) {
		$title = 'Дизайн интерьера';
	}

	if ( 'для жизни и бизнеса 1500–4 000 ₽/м²' === trim( (string) $subtitle ) || 'для жизни и бизнеса 1500 - 4 000 ₽/м²' === trim( (string) $subtitle ) || "для жизни и бизнеса\n1500 - 4000 ₽/м²" === trim( (string) $subtitle ) ) {
		$subtitle = 'для жизни и бизнеса 1 500 - 4 000 ₽/м²';
	}

	if ( ! $features ) {
		$features = array(
			array( 'text' => '3D-картинка будущего интерьера' ),
			array( 'text' => 'Комплект чертежей для строителей' ),
			array( 'text' => 'Контроль ремонта дизайнером' ),
			array( 'text' => 'До 30% выгоды на мебели и материалах' ),
		);
	}

	$old_default_features = array(
		'Визуализация',
		'Чертежи',
		'Контроль ремонта',
		'До 30% выгода на закупках',
	);
	$current_feature_texts = array_map(
		static function ( $feature ) {
			return trim( (string) ( $feature['text'] ?? '' ) );
		},
		$features
	);
	if ( $current_feature_texts === $old_default_features ) {
		$features = array(
			array( 'text' => '3D-картинка будущего интерьера' ),
			array( 'text' => 'Комплект чертежей для строителей' ),
			array( 'text' => 'Контроль ремонта дизайнером' ),
			array( 'text' => 'До 30% выгоды на мебели и материалах' ),
		);
	}

	$scroll_feature_breaks = array(
		'3D-картинка будущего интерьера'              => array( '3D-картинка', 'будущего интерьера' ),
		'3D-визуализация будущего интерьера'          => array( '3D-картинка', 'будущего интерьера' ),
		'Комплект чертежей для строителей'            => array( 'Комплект чертежей', 'для строителей' ),
		'Полный комплект чертежей для строителей'     => array( 'Комплект чертежей', 'для строителей' ),
		'Контроль ремонта дизайнером'                 => array( 'Контроль ремонта', 'дизайнером' ),
		'До 30% выгоды на мебели и материалах'        => array( 'До 30% выгоды', 'на мебели и материалах' ),
	);
	?>
	<div
		class="hero-scroll hero-scroll--pending"
		data-hero-scroll
		data-frame-base="<?php echo esc_url( $frame_base ); ?>"
		data-frame-count="274"
		data-frame-ext="webp"
		data-scroll-distance="9000"
	>
		<canvas class="hero-scroll__canvas" aria-hidden="true"></canvas>
		<?php if ( $poster ) : ?>
			<img class="hero-scroll__poster" src="<?php echo esc_url( $poster ); ?>" alt="" decoding="async" fetchpriority="high">
		<?php endif; ?>
		<div class="hero-scroll__shade" aria-hidden="true"></div>

		<div class="hero-scroll__intro">
			<?php design_interera_home_the_text( 'h1', 'hero-scroll__title', $title ); ?>
			<?php design_interera_home_the_text( 'div', 'hero-scroll__subtitle', $subtitle ); ?>
		</div>

		<?php
		$stinger_one = design_interera_home_has_value( $section['scroll_stinger_1'] ?? '' ) ? $section['scroll_stinger_1'] : 'ОТ ДИЗАЙН ЦЕНТРА';
		$stinger_two = design_interera_home_has_value( $section['scroll_stinger_2'] ?? '' ) ? $section['scroll_stinger_2'] : 'ЭТО...';
		?>
		<div class="hero-scroll__stingers" aria-hidden="true">
			<span class="hero-scroll__stinger" data-hero-scroll-stinger="0"><?php echo esc_html( $stinger_one ); ?></span>
			<span class="hero-scroll__stinger" data-hero-scroll-stinger="1"><?php echo esc_html( $stinger_two ); ?></span>
		</div>

		<div class="hero-scroll__feature-stage" aria-hidden="true">
			<?php foreach ( $features as $index => $feature ) : ?>
				<span class="hero-scroll__feature-word" data-hero-scroll-word="<?php echo esc_attr( $index ); ?>">
					<?php
					$feature_text = trim( (string) ( $feature['text'] ?? '' ) );
					if ( isset( $scroll_feature_breaks[ $feature_text ] ) ) {
						$feature_lines = array_map(
							static function ( $feature_line ) {
								return '<span class="hero-scroll__feature-line">' . esc_html( $feature_line ) . '</span>';
							},
							$scroll_feature_breaks[ $feature_text ]
						);
						echo wp_kses_post( implode( '', $feature_lines ) );
					} else {
						echo esc_html( $feature_text );
					}
					?>
				</span>
			<?php endforeach; ?>
		</div>

		<ul class="hero-scroll__features" aria-label="<?php esc_attr_e( 'Преимущества', 'design-interera' ); ?>">
			<?php foreach ( $features as $index => $feature ) : ?>
				<?php if ( design_interera_home_has_value( $feature['text'] ?? '' ) ) : ?>
					<li class="hero-scroll__feature" data-hero-scroll-feature="<?php echo esc_attr( $index ); ?>">
						<span><?php echo esc_html( $feature['text'] ); ?></span>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>

		<div class="hero-scroll__form-panel">
			<div class="hero-scroll__form-card">
				<?php design_interera_home_the_text( 'h2', 'hero-scroll__form-title', $form_title ); ?>
				<?php design_interera_home_the_text( 'div', 'hero-scroll__form-subtitle', $form_subtitle ); ?>

				<form class="hero-scroll__form hero-scroll__contact custom-form" method="post" data-lead-form data-success-message="<?php echo esc_attr( $success ); ?>">
					<input type="hidden" name="form_context" value="hero_scroll">
					<input type="hidden" name="source_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
					<input type="hidden" name="source_url" value="<?php echo esc_url( design_interera_get_current_url() ); ?>">
					<input type="hidden" name="city" value="<?php echo esc_attr( $city ); ?>">
					<?php if ( ! $show_privacy ) : ?>
						<input type="hidden" name="privacy_optional" value="1">
					<?php endif; ?>
					<input class="hero-scroll__website" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
					<div class="hero-scroll__field hero-scroll__location">
						<svg width="24" height="30" viewBox="0 0 24 30" aria-hidden="true" focusable="false"><path d="M12 0C5.4 0 0 5.4 0 12c0 8.7 12 18 12 18s12-9.3 12-18C24 5.4 18.6 0 12 0Zm0 17a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z" fill="currentColor" /></svg>
						<span><?php echo esc_html( 'г. ' . $city ); ?></span>
					</div>
					<div class="hero-scroll__messengers hero-scroll__callout"><?php echo esc_html( $form_callout ); ?></div>
					<?php design_interera_the_form_actions( $scroll_actions, 'hero-scroll__submit hero-scroll__phone button btn', true ); ?>
					<?php if ( $show_privacy ) : ?>
						<?php design_interera_home_the_privacy_checkbox( $privacy, 'hero-scroll__privacy' ); ?>
					<?php endif; ?>
				</form>

				<?php if ( false ) : ?>
				<form class="hero-scroll__form custom-form" method="post" data-lead-form data-success-message="<?php echo esc_attr( $success ); ?>">
					<input type="hidden" name="form_context" value="hero_scroll">
					<input type="hidden" name="source_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
					<input type="hidden" name="source_url" value="<?php echo esc_url( design_interera_get_current_url() ); ?>">
					<input class="hero-scroll__website" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">

					<label class="hero-scroll__field">
						<span class="screen-reader-text"><?php esc_html_e( 'Телефон', 'design-interera' ); ?></span>
						<input class="hero-scroll__input" type="tel" name="phone" placeholder="<?php echo esc_attr( $phone ); ?>" required>
					</label>

					<?php if ( $messengers ) : ?>
						<fieldset class="hero-scroll__messengers">
							<span class="hero-scroll__messengers-title"><?php esc_html_e( 'Выберите удобный способ связи:', 'design-interera' ); ?></span>
							<?php foreach ( $messengers as $index => $messenger ) : ?>
								<?php
								$messenger_label      = trim( (string) $messenger['label'] );
								$is_phone_messenger   = 'Звонок' === $messenger_label;
								$is_whatsapp_messenger = in_array( mb_strtolower( $messenger_label ), array( 'вотсап', 'whatsapp', 'ватсап' ), true );
								?>
								<label class="hero-scroll__messenger">
									<input class="hero-scroll__messenger-input" type="radio" name="messenger" value="<?php echo esc_attr( sanitize_title( $messenger['label'] ) ); ?>" <?php checked( ! empty( $messenger['is_selected'] ) || 0 === $index ); ?>>
									<?php if ( $is_phone_messenger ) : ?>
										<svg class="hero-scroll__messenger-icon hero-scroll__messenger-icon--phone" width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
											<path fill-rule="evenodd" clip-rule="evenodd" d="M27.1037 13.1986H24.6714C23.181 13.1986 21.9438 12.1267 21.7891 10.7508H14.2109C14.0562 12.1267 12.819 13.1986 11.3286 13.1986H8.89631C7.2935 13.1986 6 11.9674 6 10.4611V9.05613C6 7.37598 7.46221 6 9.2478 6H26.7522C28.5378 6 30 7.37598 30 9.05613V10.4611C30 11.9674 28.6924 13.1986 27.1037 13.1986Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M25.7682 30.0003H10.2181C8.27782 30.0003 6.70312 28.3636 6.70312 26.3649V23.0335C6.70312 22.9756 6.71718 22.9032 6.75936 22.8597L11.8349 16.1247C11.8912 16.0522 11.9755 16.0088 12.0599 16.0088H24.2075C24.2919 16.0088 24.3762 16.0522 24.4325 16.1247L29.2409 22.8597C29.269 22.9177 29.2971 22.9756 29.2971 23.0335V26.3649C29.2971 28.3636 27.7084 30.0003 25.7682 30.0003ZM17.9931 28.3347C15.139 28.3347 12.8191 25.9448 12.8191 23.0046C12.8191 20.0643 15.139 17.66 17.9931 17.66C20.8472 17.66 23.1812 20.0643 23.1812 23.0046C23.1812 25.9448 20.8472 28.3347 17.9931 28.3347Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M12.7197 15.4289V13.9371C12.7197 13.4446 13.0993 13.0391 13.5774 13.0391H14.899C15.377 13.0391 15.7566 13.4446 15.7566 13.9226V15.4289H12.7197Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M20.2266 15.4289V13.9371C20.2266 13.4446 20.6202 13.0391 21.0983 13.0391H22.4199C22.8979 13.0391 23.2775 13.4446 23.2775 13.9226V15.4289H20.2266Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M17.9931 24.568C17.1635 24.568 16.4746 23.8583 16.4746 23.0037C16.4746 22.1347 17.1635 21.4395 17.9931 21.4395C18.8366 21.4395 19.5115 22.1347 19.5115 23.0037C19.5115 23.8583 18.8366 24.568 17.9931 24.568Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M17.9932 20.6865C17.4589 20.6865 17.0371 20.2375 17.0371 19.6871C17.0371 19.1367 17.4589 18.7021 17.9932 18.7021C18.5274 18.7021 18.9633 19.1367 18.9633 19.6871C18.9633 20.2375 18.5274 20.6865 17.9932 20.6865Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M20.7753 22.3378C20.4379 22.3378 20.1145 22.1495 19.9458 21.8454C19.8192 21.6136 19.777 21.3384 19.8473 21.0922C19.9176 20.8315 20.0723 20.6142 20.2973 20.4839C20.4379 20.397 20.6066 20.3535 20.7753 20.3535C21.1268 20.3535 21.4361 20.5418 21.6189 20.846C21.7454 21.0777 21.7735 21.3529 21.7173 21.5991C21.647 21.8599 21.4783 22.0771 21.2674 22.2075C21.1127 22.2944 20.944 22.3378 20.7753 22.3378Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M20.7753 25.655C20.6066 25.655 20.4379 25.5971 20.2973 25.5102C20.0723 25.3798 19.9176 25.1626 19.8473 24.9164C19.777 24.6556 19.8192 24.3949 19.9458 24.1632C20.1145 23.8445 20.4379 23.6562 20.7753 23.6562C20.944 23.6562 21.1127 23.7142 21.2533 23.8011C21.7173 24.0618 21.886 24.6846 21.6189 25.1481C21.4361 25.4668 21.1268 25.655 20.7753 25.655Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M17.9932 27.3056C17.4589 27.3056 17.0371 26.8566 17.0371 26.3062C17.0371 25.7558 17.4589 25.3213 17.9932 25.3213C18.5274 25.3213 18.9633 25.7558 18.9633 26.3062C18.9633 26.8566 18.5274 27.3056 17.9932 27.3056Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M15.2243 25.655C14.8728 25.655 14.5494 25.4668 14.3807 25.1481C14.1136 24.6846 14.2682 24.0618 14.7322 23.8011C14.8869 23.7142 15.0415 23.6562 15.2102 23.6562C15.5617 23.6562 15.8851 23.8445 16.0538 24.1632C16.321 24.6267 16.1663 25.2495 15.7023 25.5102C15.5477 25.5971 15.393 25.655 15.2243 25.655Z" fill="white" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M15.2079 22.3378C15.0392 22.3378 14.8845 22.2944 14.7299 22.2075C14.5049 22.0771 14.3503 21.8599 14.28 21.5991C14.2097 21.3529 14.2518 21.0777 14.3784 20.846C14.5471 20.5418 14.8705 20.3535 15.222 20.3535C15.3907 20.3535 15.5453 20.397 15.7 20.4839C15.925 20.6142 16.0796 20.8315 16.1499 21.0922C16.2202 21.3384 16.178 21.6136 16.0515 21.8454C15.8828 22.1495 15.5594 22.3378 15.2079 22.3378Z" fill="white" />
										</svg>
									<?php elseif ( $is_whatsapp_messenger && empty( $messenger['icon'] ) ) : ?>
										<svg class="hero-scroll__messenger-icon hero-scroll__messenger-icon--whatsapp" width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
											<circle cx="18" cy="18" r="14" fill="#55D66B" />
											<path d="M24.5 20.92c-.35-.18-2.08-1.02-2.4-1.14-.32-.12-.55-.18-.78.18-.23.35-.9 1.14-1.1 1.37-.2.23-.41.26-.76.09-.35-.18-1.48-.55-2.82-1.74-1.04-.93-1.75-2.08-1.95-2.43-.2-.35-.02-.54.15-.72.16-.16.35-.41.53-.61.18-.2.23-.35.35-.58.12-.23.06-.44-.03-.61-.09-.18-.78-1.89-1.08-2.58-.28-.68-.57-.58-.78-.59h-.67c-.23 0-.61.09-.93.44-.32.35-1.22 1.19-1.22 2.9s1.25 3.37 1.42 3.6c.18.23 2.46 3.76 5.96 5.27.83.36 1.48.57 1.99.73.84.27 1.6.23 2.2.14.67-.1 2.08-.85 2.37-1.66.29-.82.29-1.52.2-1.66-.09-.15-.32-.23-.67-.4Z" fill="white" />
										</svg>
									<?php elseif ( ! empty( $messenger['icon'] ) ) : ?>
										<?php design_interera_the_image( $messenger['icon'], 'thumbnail', array( 'class' => 'hero-scroll__messenger-icon', 'alt' => '' ) ); ?>
									<?php endif; ?>
									<span class="hero-scroll__messenger-label"><?php echo esc_html( $messenger['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</fieldset>
					<?php endif; ?>

					<?php design_interera_home_the_privacy_checkbox( $privacy, 'hero-scroll__privacy' ); ?>

					<button class="hero-scroll__submit button btn" type="submit">
						<?php echo esc_html( $button ); ?>
					</button>
				</form>
				<?php endif; ?>
			</div>
		</div>

		<?php design_interera_home_the_global_reviews( $global_reviews, 'hero-scroll__reviews' ); ?>
	</div>
	<div class="hero-static" data-hero-static style="<?php echo esc_attr( $static_style ); ?>">
		<div class="hero-static__shade" aria-hidden="true"></div>
		<div class="hero-static__inner">
			<div class="hero-static__content">
				<?php design_interera_home_the_text( 'h1', 'hero-static__title', $static_title ); ?>
				<?php design_interera_home_the_text( 'div', 'hero-static__subtitle', $static_text ); ?>
				<?php if ( design_interera_home_has_value( $static_price ) ) : ?>
					<div class="hero-static__price"><?php echo esc_html( $static_price ); ?></div>
				<?php endif; ?>
			</div>
			<div class="hero-static__cta" data-hero-static-panel>
				<button class="hero-static__collapsed" type="button" data-hero-static-open aria-expanded="false">
					<span><?php echo wp_kses_post( design_interera_home_format_text( $collapsed ) ); ?></span>
					<span class="hero-static__arrow" aria-hidden="true"><svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M5.00033 7.91663L5.00033 2.08329M7.91699 4.99996L5.00033 2.08329L2.08366 4.99996" stroke="#B86F53" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
</svg></span>
				</button>
				<div class="hero-static__form-wrap" data-hero-static-form>
					<?php design_interera_home_the_text( 'h2', 'hero-static__form-title', $form_title ); ?>
					<?php design_interera_home_the_text( 'div', 'hero-static__form-subtitle', $form_subtitle ); ?>
					<form class="hero-static__form custom-form" method="post" data-lead-form data-success-message="<?php echo esc_attr( $success ); ?>">
						<input type="hidden" name="form_context" value="hero_static">
						<input type="hidden" name="source_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
						<input type="hidden" name="source_url" value="<?php echo esc_url( design_interera_get_current_url() ); ?>">
						<input class="hero-static__website" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
						<?php if ( $show_phone ) : ?>
							<input class="hero-static__input" type="tel" name="phone" placeholder="<?php echo esc_attr( $phone ); ?>" required>
						<?php endif; ?>
						<?php if ( false ) : ?>
							<fieldset class="hero-static__messengers">
								<span class="hero-static__messengers-title"><?php esc_html_e( 'Выберите удобный способ связи:', 'design-interera' ); ?></span>
								<?php foreach ( $messengers as $index => $messenger ) : ?>
									<?php $is_phone_messenger = isset( $messenger['label'] ) && 'Звонок' === trim( (string) $messenger['label'] ); ?>
									<label class="hero-static__messenger">
										<input class="hero-static__messenger-input" type="radio" name="messenger" value="<?php echo esc_attr( sanitize_title( $messenger['label'] ) ); ?>" <?php checked( ! empty( $messenger['is_selected'] ) || 0 === $index ); ?>>
										<?php if ( $is_phone_messenger ) : ?>
											<svg class="hero-static__messenger-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
											<path fill-rule="evenodd" clip-rule="evenodd" d="M21.1037 7.19855H18.6714C17.181 7.19855 15.9438 6.12673 15.7891 4.75075H8.2109C8.05624 6.12673 6.81898 7.19855 5.32865 7.19855H2.89631C1.2935 7.19855 0 5.96741 0 4.46107V3.05613C0 1.37598 1.46221 0 3.2478 0H20.7522C22.5378 0 24 1.37598 24 3.05613V4.46107C24 5.96741 22.6924 7.19855 21.1037 7.19855Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M19.7682 24H4.21806C2.27782 24 0.703125 22.3633 0.703125 20.3645V17.0332C0.703125 16.9752 0.717185 16.9028 0.759364 16.8594L5.83494 10.1243C5.89117 10.0519 5.97553 10.0084 6.05989 10.0084H18.2075C18.2919 10.0084 18.3762 10.0519 18.4325 10.1243L23.2409 16.8594C23.269 16.9173 23.2971 16.9752 23.2971 17.0332V20.3645C23.2971 22.3633 21.7084 24 19.7682 24ZM11.9931 22.3343C9.13898 22.3343 6.81912 19.9445 6.81912 17.0042C6.81912 14.0639 9.13898 11.6596 11.9931 11.6596C14.8472 11.6596 17.1812 14.0639 17.1812 17.0042C17.1812 19.9445 14.8472 22.3343 11.9931 22.3343Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M6.72266 9.42905V7.93719C6.72266 7.44474 7.10227 7.03918 7.5803 7.03918H8.90192C9.37995 7.03918 9.75956 7.44474 9.75956 7.92271V9.42905H6.72266Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M14.2266 9.42905V7.93719C14.2266 7.44474 14.6202 7.03918 15.0983 7.03918H16.4199C16.8979 7.03918 17.2775 7.44474 17.2775 7.92271V9.42905H14.2266Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M11.995 18.5685C11.1655 18.5685 10.4766 17.8588 10.4766 17.0042C10.4766 16.1352 11.1655 15.4399 11.995 15.4399C12.8386 15.4399 13.5135 16.1352 13.5135 17.0042C13.5135 17.8588 12.8386 18.5685 11.995 18.5685Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M11.9951 14.6867C11.4609 14.6867 11.0391 14.2377 11.0391 13.6873C11.0391 13.1369 11.4609 12.7024 11.9951 12.7024C12.5294 12.7024 12.9652 13.1369 12.9652 13.6873C12.9652 14.2377 12.5294 14.6867 11.9951 14.6867Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M14.7743 16.3379C14.4369 16.3379 14.1135 16.1497 13.9448 15.8455C13.8182 15.6137 13.7761 15.3386 13.8464 15.0923C13.9167 14.8316 14.0713 14.6143 14.2963 14.484C14.4369 14.3971 14.6056 14.3536 14.7743 14.3536C15.1258 14.3536 15.4351 14.5419 15.6179 14.8461C15.7444 15.0778 15.7726 15.353 15.7163 15.5993C15.646 15.86 15.4773 16.0772 15.2664 16.2076C15.1117 16.2945 14.943 16.3379 14.7743 16.3379Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M14.7743 19.6548C14.6056 19.6548 14.4369 19.5969 14.2963 19.51C14.0713 19.3796 13.9167 19.1623 13.8464 18.9161C13.7761 18.6554 13.8182 18.3947 13.9448 18.1629C14.1135 17.8443 14.4369 17.656 14.7743 17.656C14.943 17.656 15.1117 17.7139 15.2523 17.8008C15.7163 18.0616 15.885 18.6844 15.6179 19.1479C15.4351 19.4665 15.1258 19.6548 14.7743 19.6548Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M11.9951 21.306C11.4609 21.306 11.0391 20.857 11.0391 20.3066C11.0391 19.7562 11.4609 19.3217 11.9951 19.3217C12.5294 19.3217 12.9652 19.7562 12.9652 20.3066C12.9652 20.857 12.5294 21.306 11.9951 21.306Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M9.22429 19.6548C8.8728 19.6548 8.54943 19.4665 8.38071 19.1479C8.11357 18.6844 8.26823 18.0616 8.7322 17.8008C8.88686 17.7139 9.04152 17.656 9.21023 17.656C9.56173 17.656 9.8851 17.8443 10.0538 18.1629C10.321 18.6264 10.1663 19.2492 9.70233 19.51C9.54767 19.5969 9.39301 19.6548 9.22429 19.6548Z" fill="#3A322D" />
											<path fill-rule="evenodd" clip-rule="evenodd" d="M9.2079 16.3379C9.03919 16.3379 8.88453 16.2945 8.72987 16.2076C8.50492 16.0772 8.35026 15.86 8.27996 15.5993C8.20966 15.353 8.25184 15.0778 8.37838 14.8461C8.54709 14.5419 8.87047 14.3536 9.22196 14.3536C9.39068 14.3536 9.54534 14.3971 9.69999 14.484C9.92495 14.6143 10.0796 14.8316 10.1499 15.0923C10.2202 15.3386 10.178 15.6137 10.0515 15.8455C9.88277 16.1497 9.5594 16.3379 9.2079 16.3379Z" fill="#3A322D" />
											</svg>
										<?php elseif ( ! empty( $messenger['icon'] ) ) : ?>
											<?php design_interera_the_image( $messenger['icon'], 'thumbnail', array( 'class' => 'hero-static__messenger-icon', 'alt' => '' ) ); ?>
										<?php endif; ?>
										<span class="hero-static__messenger-label"><?php echo esc_html( $messenger['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</fieldset>
						<?php endif; ?>
						<?php if ( ! $show_privacy ) : ?>
							<input type="hidden" name="privacy_optional" value="1">
						<?php endif; ?>
						<?php design_interera_the_form_actions( $static_actions, 'hero-static__submit button btn', true ); ?>
						<?php if ( $show_privacy ) : ?>
							<?php design_interera_home_the_privacy_checkbox( $privacy, 'hero-static__privacy' ); ?>
						<?php endif; ?>
					</form>
					<button class="hero-static__collapse" type="button" data-hero-static-close>
						<span><?php echo esc_html( $collapse_text ); ?></span>
						<span class="hero-static__collapse-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
  <rect width="19.7647" height="19.7647" rx="9.88235" fill="#F7F1E8" />
  <path d="M13.6562 13.6548L6.11378 6.11231" stroke="#B86F53" stroke-width="1.5" stroke-linecap="round" />
  <path d="M6.11328 13.6592L13.6558 6.11671" stroke="#B86F53" stroke-width="1.5" stroke-linecap="round" />
</svg></span>
					</button>
				</div>
			</div>
			<?php if ( $features ) : ?>
				<div class="hero-static__features-wrap">
					<ul class="hero-static__features">
						<?php foreach ( $features as $index => $feature ) : ?>
							<?php if ( design_interera_home_has_value( $feature['text'] ?? '' ) ) : ?>
								<li class="hero-static__feature">
									<span class="hero-static__feature-icon" aria-hidden="true">
										<?php if ( ! empty( $feature['icon'] ) ) : ?>
											<?php design_interera_the_image( $feature['icon'], 'thumbnail', array( 'class' => 'hero-static__feature-img', 'alt' => '' ) ); ?>
										<?php else : ?>
											<svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
												<path d="M16 4.5L26 10.25V21.75L16 27.5L6 21.75V10.25L16 4.5Z" stroke="#D8C8B3" stroke-width="1.4"/>
												<path d="M11 16.3L14.3 19.6L21.5 12.4" stroke="#D8C8B3" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
											</svg>
										<?php endif; ?>
									</span>
									<span class="hero-static__feature-text"><?php echo esc_html( $feature['text'] ); ?></span>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php design_interera_home_the_global_reviews( $global_reviews, 'hero-static__reviews' ); ?>
	</div>
	<?php
}
