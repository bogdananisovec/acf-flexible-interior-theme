<?php
/**
 * Render hero section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_hero( $section ) {
	$variant             = $section['variant'] ?? '';
	$form                = $section['form'] ?? array();
	$has_form            = design_interera_home_has_form( $form );
	$reviews_field       = 'show_global_reviews';
	$title_field         = 'title';
	$text_field          = 'text';

	if ( 'designer' === $variant ) {
		$reviews_field = 'designer_show_global_reviews';
		$title_field   = 'designer_title';
		$text_field    = 'designer_text';
	} elseif ( 'quiz' === $variant ) {
		$reviews_field = 'quiz_show_global_reviews';
		$title_field   = 'quiz_title';
		$text_field    = 'quiz_text';
	} elseif ( 'scroll_video' === $variant ) {
		$reviews_field = 'scroll_show_global_reviews';
	}

	$hero_title          = design_interera_home_get_variant_field( $section, $title_field, 'title' );
	$hero_text           = design_interera_home_get_variant_field( $section, $text_field, 'text' );
	$show_global_reviews = in_array( $variant, array( 'cover', 'designer', 'quiz', 'scroll_video' ), true ) && design_interera_home_get_variant_bool( $section, $reviews_field, 'show_global_reviews' );
	$global_reviews      = $show_global_reviews ? design_interera_home_get_global_reviews() : array();
	$is_scroll_video     = 'scroll_video' === $variant;
	$has_content = design_interera_home_has_value( $section['eyebrow'] ?? '' )
		|| design_interera_home_has_value( $hero_title )
		|| design_interera_home_has_value( $hero_text )
		|| $is_scroll_video
		|| ! empty( $section['button_id'] )
		|| design_interera_home_has_value( $section['features'] ?? array() )
		|| design_interera_home_has_value( $section['quiz_steps'] ?? array() )
		|| design_interera_home_has_value( $section['quiz_info_items'] ?? array() )
		|| design_interera_home_has_value( $section['quiz_final_question'] ?? '' )
		|| design_interera_home_has_value( $section['quiz_final_text'] ?? '' )
		|| design_interera_home_has_value( $section['quiz_final_phone_placeholder'] ?? '' )
		|| design_interera_home_has_value( $section['quiz_final_messengers'] ?? array() )
		|| design_interera_home_has_value( $section['quiz_final_button_text'] ?? '' )
		|| design_interera_home_has_value( $section['quiz_trust_text'] ?? '' )
		|| design_interera_home_has_value( $section['quiz_trust_badges'] ?? array() )
		|| $has_form;
	$has_media   = ! empty( $section['background_image'] ) || ! empty( $section['designer_image'] ) || $global_reviews || design_interera_home_has_value( $section['cards'] ?? array() );

	if ( ! $has_content && ! $has_media ) {
		return;
	}

	if ( $is_scroll_video ) {
		design_interera_render_home_scroll_video_hero( $section, $global_reviews );
		return;
	}

	if ( 'cover' === $variant ) {
		$cover_image = ! empty( $section['background_image'] ) ? $section['background_image'] : 0;
		$side_image  = empty( $cover_image ) && ! empty( $section['designer_image'] ) ? $section['designer_image'] : 0;
		$group_cover_actions = is_page_template( 'page-design-rooms.php' );
		$share_contacts = array_filter(
			array(
				design_interera_get_contact_by_slug( array( 'telegram', 'tg', 'телеграм' ) ),
				design_interera_get_contact_by_slug( array( 'max', 'макс' ) ),
				design_interera_get_contact_by_slug( array( 'vk', 'vkontakte', 'вконтакте' ) ),
			)
		);

		if ( $side_image ) {
			$global_reviews = array();
		}

		$render_article_share = null;
		if ( $side_image && $share_contacts ) {
			$share_url   = get_permalink();
			$share_title = get_the_title();

			$render_article_share = static function ( $share_links_id, $extra_class = '' ) use ( $share_contacts, $share_url, $share_title ) {
				?>
				<div class="hero__share<?php echo $extra_class ? ' ' . esc_attr( $extra_class ) : ''; ?>">
					<button
						class="hero__share-title"
						type="button"
						data-native-share
						data-share-url="<?php echo esc_url( $share_url ); ?>"
						data-share-title="<?php echo esc_attr( $share_title ); ?>"
						aria-controls="<?php echo esc_attr( $share_links_id ); ?>"
						aria-expanded="false"
					>
						<?php esc_html_e( 'Поделиться', 'design-interera' ); ?>
					</button>
					<div class="hero__share-links" id="<?php echo esc_attr( $share_links_id ); ?>">
						<?php foreach ( $share_contacts as $contact ) : ?>
							<?php
							$modifier    = design_interera_get_contact_css_modifier( $contact );
							$label       = ! empty( $contact['label'] ) ? $contact['label'] : ( $contact['admin_title'] ?? '' );
							$contact_key = design_interera_normalize_contact_key(
								implode(
									' ',
									array(
										$contact['social_id'] ?? '',
										$contact['admin_title'] ?? '',
										$contact['label'] ?? '',
										design_interera_get_link_url( $contact['url'] ?? '' ),
										$modifier,
									)
								)
							);
							$link_url    = '';

							if ( str_contains( $contact_key, 'telegram' ) || str_contains( $contact_key, 'телеграм' ) || str_contains( $contact_key, 'tme' ) || 'tg' === $modifier ) {
								$modifier = 'tg';
								$link_url = add_query_arg(
									array(
										'url'  => $share_url,
										'text' => $share_title,
									),
									'https://t.me/share/url'
								);
							} elseif ( str_contains( $contact_key, 'vkontakte' ) || str_contains( $contact_key, 'вконтакте' ) || str_contains( $contact_key, 'vkcom' ) || 'vk' === $modifier ) {
								$modifier = 'vk';
								$link_url = add_query_arg(
									array(
										'url'   => $share_url,
										'title' => $share_title,
									),
									'https://vk.com/share.php'
								);
							} elseif ( str_contains( $contact_key, 'max' ) || str_contains( $contact_key, 'макс' ) ) {
								$modifier = 'max';
								$link_url = add_query_arg( 'text', trim( $share_title . ' ' . $share_url ), 'https://max.ru/:share' );
							}

							if ( ! $link_url ) {
								continue;
							}
							?>
							<a
								class="hero__share-link hero__share-link--<?php echo esc_attr( sanitize_html_class( $modifier ) ); ?>"
								href="<?php echo esc_url( $link_url ); ?>"
								target="_blank"
								rel="noopener noreferrer"
								<?php if ( $label ) : ?>
									aria-label="<?php echo esc_attr( sprintf( __( 'Поделиться в %s', 'design-interera' ), $label ) ); ?>"
								<?php endif; ?>
							>
								<?php if ( ! empty( $contact['icon'] ) ) : ?>
									<?php design_interera_the_image( $contact['icon'], 'thumbnail', array( 'class' => 'hero__share-link__icon', 'alt' => '' ) ); ?>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
				<?php
			};
		}
		?>
		<?php if ( $group_cover_actions ) : ?>
			<?php design_interera_home_the_breadcrumbs(); ?>
		<?php endif; ?>
		<?php if ( $cover_image ) : ?>
			<div class="hero__background">
				<?php design_interera_the_image( $cover_image, 'full', array( 'class' => 'hero__background-img' ) ); ?>
			</div>
		<?php endif; ?>

		<div class="hero__main">
			<?php if ( $has_content ) : ?>
				<div class="hero__content">
					<?php if ( ! $group_cover_actions ) : ?>
						<?php design_interera_home_the_breadcrumbs(); ?>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'h1', 'hero__title', $hero_title ); ?>
					<?php design_interera_home_the_text( 'div', 'hero__subtitle', $section['eyebrow'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'hero__text', $hero_text ); ?>
					<?php design_interera_home_the_text_list( $section['features'] ?? array(), 'hero__features' ); ?>
					<?php if ( $group_cover_actions && ( ! empty( $section['button_id'] ) || $global_reviews ) ) : ?>
						<div class="hero__actions">
							<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'hero__button button' ); ?>
							<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
						</div>
					<?php else : ?>
						<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'hero__button button' ); ?>
					<?php endif; ?>
					<?php if ( is_callable( $render_article_share ) ) : ?>
						<?php $render_article_share( 'hero-share-links-' . get_the_ID() . '-desktop', 'hero__share--desktop' ); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $side_image ) : ?>
				<div class="hero__article-media">
					<?php design_interera_the_image( $side_image, 'large', array( 'class' => 'hero__article-img' ) ); ?>
					<?php if ( design_interera_home_has_value( $section['designer_name'] ?? '' ) || design_interera_home_has_value( $section['designer_position'] ?? '' ) ) : ?>
						<div class="hero__article-caption">
							<?php design_interera_home_the_text( 'p', 'hero__article-name', $section['designer_name'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'p', 'hero__article-position', $section['designer_position'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( is_callable( $render_article_share ) ) : ?>
				<?php $render_article_share( 'hero-share-links-' . get_the_ID() . '-mobile', 'hero__share--mobile' ); ?>
			<?php endif; ?>

			<?php if ( ! $group_cover_actions && ! is_singular( 'post' ) ) : ?>
				<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
			<?php endif; ?>
		</div>
		<?php
		return;
	}

	if ( 'quiz' === $variant ) {
		?>
		<div class="hero__main">
			<?php if ( $has_content || $global_reviews ) : ?>
				<div class="hero__content">
					<?php design_interera_home_the_text( 'p', 'hero__eyebrow', $section['eyebrow'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'h1', 'hero__title', $hero_title ); ?>

					<?php if ( design_interera_home_has_value( $hero_text ) || design_interera_home_has_value( $section['quiz_info_text'] ?? '' ) || design_interera_home_has_value( $section['quiz_info_items'] ?? array() ) ) : ?>
						<div class="hero__quiz-head">
							<?php design_interera_home_the_text( 'div', 'hero__text', design_interera_home_compact_lines( $hero_text ) ); ?>
							<?php if ( design_interera_home_has_value( $section['quiz_info_text'] ?? '' ) || design_interera_home_has_value( $section['quiz_info_items'] ?? array() ) ) : ?>
								<div class="hero__quiz-info">
									<button class="hero__quiz-info-trigger" type="button" aria-label="<?php esc_attr_e( 'Подсказка', 'design-interera' ); ?>">
										<span class="hero__quiz-info-icon" aria-hidden="true">
											<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
												<g clip-path="url(#hero-quiz-info-icon-clip)">
													<path d="M11.3333 18H12.6667V10.6667H11.3333V18ZM12.5787 8.53333C12.7404 8.376 12.8213 8.18089 12.8213 7.948C12.8213 7.71511 12.7422 7.52044 12.584 7.364C12.4258 7.20755 12.2311 7.12889 12 7.128C11.7689 7.12711 11.5742 7.20578 11.416 7.364C11.2578 7.52222 11.1791 7.71733 11.18 7.94933C11.1809 8.18133 11.2613 8.376 11.4213 8.53333C11.5813 8.69067 11.7742 8.76933 12 8.76933C12.2258 8.76933 12.4187 8.69067 12.5787 8.53333ZM12.0053 24C10.3449 24 8.78444 23.6853 7.324 23.056C5.86356 22.4258 4.59289 21.5707 3.512 20.4907C2.43111 19.4107 1.57556 18.1413 0.945333 16.6827C0.315111 15.224 0 13.6644 0 12.004C0 10.3436 0.315111 8.78355 0.945333 7.324C1.57467 5.86355 2.42844 4.59289 3.50667 3.512C4.58489 2.43111 5.85467 1.57556 7.316 0.945333C8.77733 0.315111 10.3373 0 11.996 0C13.6547 0 15.2147 0.315111 16.676 0.945333C18.1364 1.57467 19.4071 2.42889 20.488 3.508C21.5689 4.58711 22.4244 5.85689 23.0547 7.31733C23.6849 8.77778 24 10.3373 24 11.996C24 13.6547 23.6853 15.2147 23.056 16.676C22.4267 18.1373 21.5716 19.408 20.4907 20.488C19.4098 21.568 18.1404 22.4236 16.6827 23.0547C15.2249 23.6858 13.6667 24.0009 12.0053 24ZM12 22.6667C14.9778 22.6667 17.5 21.6333 19.5667 19.5667C21.6333 17.5 22.6667 14.9778 22.6667 12C22.6667 9.02222 21.6333 6.5 19.5667 4.43333C17.5 2.36667 14.9778 1.33333 12 1.33333C9.02222 1.33333 6.5 2.36667 4.43333 4.43333C2.36667 6.5 1.33333 9.02222 1.33333 12C1.33333 14.9778 2.36667 17.5 4.43333 19.5667C6.5 21.6333 9.02222 22.6667 12 22.6667Z" fill="#8D9772" />
												</g>
												<defs>
													<clipPath id="hero-quiz-info-icon-clip">
														<rect width="24" height="24" fill="white" />
													</clipPath>
												</defs>
											</svg>
										</span>
									</button>
									<span class="hero__quiz-info-text">
										<button class="hero__quiz-info-close" type="button">
											<?php esc_html_e( 'Закрыть', 'design-interera' ); ?>
										</button>
										<?php echo design_interera_home_format_text( $section['quiz_info_text'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php if ( ! empty( $section['quiz_info_items'] ) && is_array( $section['quiz_info_items'] ) ) : ?>
											<span class="hero__quiz-info-list">
												<?php foreach ( $section['quiz_info_items'] as $item ) : ?>
													<?php design_interera_home_the_text( 'span', 'hero__quiz-info-item', $item['text'] ?? '', false ); ?>
												<?php endforeach; ?>
											</span>
										<?php endif; ?>
									</span>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php design_interera_home_the_quiz_steps( $section['quiz_steps'] ?? array(), $section ); ?>

					<?php if ( design_interera_home_has_value( $section['quiz_trust_text'] ?? '' ) || design_interera_home_has_value( $section['quiz_trust_badges'] ?? array() ) || $global_reviews ) : ?>
						<div class="hero__quiz-footer">
							<?php if ( design_interera_home_has_value( $section['quiz_trust_badges'] ?? array() ) || design_interera_home_has_value( $section['quiz_trust_text'] ?? '' ) ) : ?>
								<div class="hero__quiz-trust">
									<?php if ( ! empty( $section['quiz_trust_badges'] ) && is_array( $section['quiz_trust_badges'] ) ) : ?>
										<div class="hero__quiz-trust-badges">
											<?php foreach ( $section['quiz_trust_badges'] as $badge ) : ?>
												<?php design_interera_home_the_text( 'span', 'hero__quiz-trust-badge', $badge['text'] ?? '', false ); ?>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
									<?php design_interera_home_the_text( 'div', 'hero__quiz-trust-text', $section['quiz_trust_text'] ?? '' ); ?>
								</div>
							<?php endif; ?>

							<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $section['background_image'] ) ) : ?>
				<div class="hero__image">
					<?php design_interera_the_image( $section['background_image'], 'full', array( 'class' => 'hero__img' ) ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return;
	}

	if ( 'designer' === $variant ) {
		?>
		<?php if ( $has_content || ! empty( $section['designer_image'] ) || $global_reviews ) : ?>
			<div class="hero__main">
				<?php if ( $has_content ) : ?>
					<div class="hero__content">
						<?php design_interera_home_the_text( 'p', 'hero__eyebrow', $section['eyebrow'] ?? '' ); ?>
						<?php design_interera_home_the_text( 'h1', 'hero__title', $hero_title ); ?>
						<?php design_interera_home_the_text( 'div', 'hero__text', design_interera_home_compact_lines( $hero_text ) ); ?>
						<?php design_interera_home_the_text_list( $section['features'] ?? array(), 'hero__features' ); ?>
						<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'hero__button button' ); ?>
						<?php if ( $global_reviews ) : ?>
							<div class="hero__reviews-mobile">
								<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $section['designer_image'] ) ) : ?>
					<div class="hero__designer">
						<?php design_interera_home_the_designer_media( $section['designer_image'], 'hero__designer-img' ); ?>
						<?php if ( design_interera_home_has_value( $section['designer_name'] ?? '' ) || design_interera_home_has_value( $section['designer_position'] ?? '' ) ) : ?>
							<div class="hero__designer-caption">
								<?php design_interera_home_the_text( 'p', 'hero__designer-name', $section['designer_name'] ?? '', false ); ?>
								<?php design_interera_home_the_text( 'p', 'hero__designer-position', $section['designer_position'] ?? '', false ); ?>
							</div>
						<?php endif; ?>
						<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
					</div>
				<?php elseif ( $global_reviews ) : ?>
					<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( design_interera_home_has_value( $section['cards'] ?? array() ) ) : ?>
			<div class="hero__cards-panel">
				<?php design_interera_home_the_cards( $section['cards'] ?? array(), 'hero' ); ?>
			</div>
		<?php endif; ?>
		<?php
		return;
	}
	?>
	<?php if ( $has_content ) : ?>
		<div class="hero__content">
			<?php design_interera_home_the_text( 'p', 'hero__eyebrow', $section['eyebrow'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'h1', 'hero__title', $hero_title ); ?>
			<?php design_interera_home_the_text( 'div', 'hero__text', design_interera_home_compact_lines( $hero_text ) ); ?>
			<?php design_interera_home_the_text_list( $section['features'] ?? array(), 'hero__features' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'hero__button button' ); ?>

			<?php if ( $has_form ) : ?>
				<?php design_interera_home_the_custom_form( $form, 'hero' ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_media ) : ?>
		<div class="hero__media">
			<?php if ( ! empty( $section['background_image'] ) ) : ?>
				<div class="hero__image">
					<?php design_interera_the_image( $section['background_image'], 'large', array( 'class' => 'hero__img' ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $section['designer_image'] ) ) : ?>
				<div class="hero__designer">
					<?php design_interera_home_the_designer_media( $section['designer_image'], 'hero__designer-img' ); ?>
					<?php if ( design_interera_home_has_value( $section['designer_name'] ?? '' ) || design_interera_home_has_value( $section['designer_position'] ?? '' ) ) : ?>
						<div class="hero__designer-caption">
							<?php design_interera_home_the_text( 'p', 'hero__designer-name', $section['designer_name'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'p', 'hero__designer-position', $section['designer_position'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
				</div>
			<?php elseif ( $global_reviews ) : ?>
				<?php design_interera_home_the_global_reviews( $global_reviews, 'hero__reviews' ); ?>
			<?php endif; ?>

			<?php design_interera_home_the_cards( $section['cards'] ?? array(), 'hero' ); ?>
		</div>
	<?php endif; ?>
	<?php
}
