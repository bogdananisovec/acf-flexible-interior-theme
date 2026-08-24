<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package design-interera
 */

?>

	<footer id="colophon" class="site-footer">
		<?php
		$footer_logo     = design_interera_get_option( 'footer_logo' );
		$site_logo       = design_interera_get_option( 'site_logo' );
		$company_name    = design_interera_get_option( 'company_name', get_bloginfo( 'name' ) );
		$company_tagline = design_interera_get_option( 'company_tagline', get_bloginfo( 'description' ) );
		$site_address    = design_interera_get_option( 'site_address' );
		$work_hours      = design_interera_get_option( 'work_hours' );
		$question_title  = design_interera_get_option( 'header_question_title', __( 'Задать вопрос дизайнеру', 'design-interera' ) );
		$question_text   = design_interera_get_option( 'header_question_text', __( 'Среднее время ответа - 3 минуты', 'design-interera' ) );
		$ratings         = design_interera_get_option( 'rating_sources', array() );
		$phone_contact   = design_interera_get_phone_contact();
		$email_contact   = design_interera_get_email_contact();
		$privacy_link    = design_interera_get_option( 'footer_privacy' );
		$consent_link    = design_interera_get_option( 'footer_copyright' );
		$social_contacts = array_filter(
			design_interera_get_contacts(),
			static function ( $contact ) {
				return ! empty( $contact['url'] ) && design_interera_get_link_url( $contact['url'] );
			}
		);
		$footer_main_items = has_nav_menu( 'footer-main' ) ? wp_get_nav_menu_items( get_nav_menu_locations()['footer-main'] ) : array();
		$footer_main_tree  = array();
		$footer_columns    = array(
			'design'   => array(),
			'services' => array(),
			'ideas'    => array(),
			'contacts' => array(),
		);

		$footer_menus = array(
			'footer-design'   => esc_html__( 'Дизайн интерьера помещений', 'design-interera' ),
			'footer-services' => esc_html__( 'Услуги дизайнера интерьера', 'design-interera' ),
			'footer-ideas'    => esc_html__( 'Идеи и статьи по дизайну интерьера', 'design-interera' ),
		);

		if ( $footer_main_items ) {
			foreach ( $footer_main_items as $footer_item ) {
				$parent_id = absint( $footer_item->menu_item_parent );

				if ( ! $parent_id ) {
					$footer_main_tree[ $footer_item->ID ] = array(
						'item'     => $footer_item,
						'children' => array(),
					);
					continue;
				}

				if ( isset( $footer_main_tree[ $parent_id ] ) ) {
					$footer_main_tree[ $parent_id ]['children'][] = $footer_item;
				}
			}

			foreach ( $footer_main_tree as $footer_column ) {
				$footer_title = mb_strtolower( $footer_column['item']->title );

				if ( false !== mb_stripos( $footer_title, 'контакт' ) ) {
					$footer_columns['contacts'][] = $footer_column;
				} elseif ( false !== mb_stripos( $footer_title, 'помещен' ) ) {
					$footer_columns['design'][] = $footer_column;
				} elseif ( false !== mb_stripos( $footer_title, 'услуг' ) || false !== mb_stripos( $footer_title, 'цен' ) || false !== mb_stripos( $footer_title, 'стоимост' ) ) {
					$footer_columns['services'][] = $footer_column;
				} else {
					$footer_columns['ideas'][] = $footer_column;
				}
			}
		}

		$rating_star_svg  = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M6.99965 11.7285L3.60648 13.8687C3.45658 13.9686 3.29986 14.0114 3.13634 13.9971C2.97281 13.9829 2.82972 13.9258 2.70708 13.8259C2.58443 13.726 2.48904 13.6013 2.42091 13.4518C2.35277 13.3023 2.33915 13.1345 2.38003 12.9484L3.27942 8.90338L0.274623 6.18528C0.138351 6.05686 0.0533171 5.91047 0.0195216 5.7461C-0.0142739 5.58173 -0.00418977 5.42136 0.049774 5.26498C0.103738 5.1086 0.185501 4.98018 0.295064 4.87974C0.404627 4.77929 0.554526 4.71508 0.744762 4.68711L4.71028 4.32327L6.24334 0.513656C6.31148 0.342438 6.41722 0.214023 6.56058 0.128414C6.70394 0.0428046 6.8503 0 6.99965 0C7.14901 0 7.29536 0.0428046 7.43872 0.128414C7.58208 0.214023 7.68783 0.342438 7.75596 0.513656L9.28902 4.32327L13.2545 4.68711C13.4453 4.71565 13.5952 4.77986 13.7042 4.87974C13.8133 4.97961 13.895 5.10803 13.9495 5.26498C14.004 5.42193 14.0144 5.58259 13.9806 5.74696C13.9468 5.91133 13.8615 6.05744 13.7247 6.18528L10.7199 8.90338L11.6193 12.9484C11.6602 13.1339 11.6465 13.3017 11.5784 13.4518C11.5103 13.6019 11.4149 13.7266 11.2922 13.8259C11.1696 13.9252 11.0265 13.9823 10.863 13.9971C10.6994 14.012 10.5427 13.9692 10.3928 13.8687L6.99965 11.7285Z" fill="#FFCC00" /></svg>';
		$rating_arrow_svg = '<svg width="7" height="10" viewBox="0 0 7 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M1 9L5 5L1 1" stroke="#fff" stroke-width="2" stroke-linecap="round" /></svg>';
		?>

		<div class="site-footer__inner">
			<div class="site-footer__top">
				<div class="site-footer__brand site-footer__brand--top">
					<a class="site-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<?php design_interera_the_image( $footer_logo ? $footer_logo : $site_logo, 'thumbnail', array( 'class' => 'site-footer__logo-img', 'alt' => $company_name ) ); ?>
					</a>
					<div>
						<?php if ( $company_name ) : ?>
							<p class="site-footer__company"><?php echo esc_html( $company_name ); ?></p>
						<?php endif; ?>
						<?php if ( $company_tagline ) : ?>
							<p class="site-footer__tagline"><?php echo wp_kses_post( $company_tagline ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( is_array( $ratings ) && $ratings ) : ?>
					<div class="site-footer__ratings">
						<?php foreach ( array_slice( $ratings, 0, 2 ) as $rating ) : ?>
							<?php
							if ( isset( $rating['is_active'] ) && ! $rating['is_active'] ) {
								continue;
							}

							$rating_url = ! empty( $rating['link'] ) ? $rating['link'] : '';
							$rating_tag = $rating_url ? 'a' : 'div';
							?>
							<<?php echo tag_escape( $rating_tag ); ?> class="site-footer__rating" <?php echo $rating_url ? 'href="' . esc_url( $rating_url ) . '"' : ''; ?>>
								<?php if ( ! empty( $rating['icon'] ) ) : ?>
									<?php design_interera_the_image( $rating['icon'], 'thumbnail', array( 'class' => 'site-footer__rating-icon', 'alt' => '' ) ); ?>
								<?php endif; ?>
								<span class="site-footer__rating-stars" aria-hidden="true"><?php echo str_repeat( $rating_star_svg, 5 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<?php if ( ! empty( $rating['rating'] ) ) : ?>
									<span class="site-footer__rating-value"><?php echo esc_html( $rating['rating'] ); ?></span>
								<?php endif; ?>
								<span class="site-footer__rating-arrow"><?php echo $rating_arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							</<?php echo tag_escape( $rating_tag ); ?>>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="site-footer__designer-contact">
					<div class="site-footer__question">
						<?php if ( $question_title ) : ?>
							<strong><?php echo esc_html( $question_title ); ?></strong>
						<?php endif; ?>
						<?php if ( $question_text ) : ?>
							<span><?php echo wp_kses_post( $question_text ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( $social_contacts ) : ?>
						<div class="site-footer__messengers">
							<?php foreach ( $social_contacts as $social_contact ) : ?>
								<?php design_interera_the_contact_link( $social_contact, 'site-footer__messenger', false ); ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $phone_contact ) : ?>
					<?php
					$phone_url   = ! empty( $phone_contact['url'] ) ? design_interera_get_link_url( $phone_contact['url'] ) : '';
					$phone_label = ! empty( $phone_contact['label'] ) ? $phone_contact['label'] : ( $phone_contact['admin_title'] ?? '' );
					?>
					<a class="site-footer__phone" href="<?php echo esc_url( $phone_url ); ?>">
						<?php if ( ! empty( $phone_contact['icon'] ) ) : ?>
							<?php design_interera_the_image( $phone_contact['icon'], 'thumbnail', array( 'class' => 'site-footer__phone-icon', 'alt' => '' ) ); ?>
						<?php endif; ?>
						<span>
							<?php if ( $phone_label ) : ?>
								<strong><?php echo esc_html( $phone_label ); ?></strong>
							<?php endif; ?>
							<?php if ( $work_hours ) : ?>
								<small><?php echo esc_html( $work_hours ); ?></small>
							<?php endif; ?>
						</span>
					</a>
				<?php endif; ?>

				<?php if ( $email_contact ) : ?>
					<?php
					$email_value = ! empty( $email_contact['url'] ) ? design_interera_get_link_url( $email_contact['url'] ) : '';
					$email_value = preg_replace( '/^mailto:/', '', (string) $email_value );
					?>
					<div class="site-footer__email">
						<?php design_interera_the_contact_link( $email_contact, 'site-footer__email-link' ); ?>
						<button class="site-footer__copy-email" type="button" data-copy-value="<?php echo esc_attr( $email_value ); ?>">
							<?php
							if ( ! empty( $email_contact['icon'] ) ) {
								design_interera_the_image(
									$email_contact['icon'],
									'thumbnail',
									array(
										'class' => 'site-footer__copy-email-icon',
										'alt'   => '',
									)
								);
							}
							?>
							<?php esc_html_e( 'Скопировать почту', 'design-interera' ); ?>
						</button>
					</div>
				<?php endif; ?>

				<?php design_interera_the_global_button( 'consultation', '', 'site-footer__button' ); ?>
			</div>

			<?php if ( $footer_main_tree ) : ?>
				<div class="site-footer__menus site-footer__menus--main">
					<?php foreach ( $footer_columns as $column_key => $column_items ) : ?>
						<?php if ( ! $column_items ) : ?>
							<?php continue; ?>
						<?php endif; ?>
						<div class="site-footer__column site-footer__column--<?php echo esc_attr( $column_key ); ?>">
							<?php foreach ( $column_items as $footer_column ) : ?>
								<?php
								$footer_item        = $footer_column['item'];
								$footer_title       = $footer_item->title;
								$is_contacts_column = 'contacts' === $column_key;
								?>
								<div class="site-footer__menu<?php echo $is_contacts_column ? ' site-footer__menu--contacts' : ''; ?>">
									<a class="site-footer__title" href="<?php echo esc_url( $footer_item->url ); ?>"><?php echo esc_html( $footer_title ); ?></a>
									<?php if ( $footer_column['children'] ) : ?>
										<ul class="site-footer__menu-list">
											<?php foreach ( $footer_column['children'] as $footer_child ) : ?>
												<li><a href="<?php echo esc_url( $footer_child->url ); ?>"><?php echo esc_html( $footer_child->title ); ?></a></li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
									<?php if ( $is_contacts_column ) : ?>
										<?php if ( $site_address ) : ?>
											<div class="site-footer__address">
												<h3 class="site-footer__subtitle"><?php esc_html_e( 'Адрес', 'design-interera' ); ?></h3>
												<p><?php echo wp_kses_post( $site_address ); ?></p>
											</div>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="site-footer__menus">
					<?php foreach ( $footer_menus as $location => $title ) : ?>
						<?php if ( has_nav_menu( $location ) ) : ?>
							<div class="site-footer__menu">
								<h2 class="site-footer__title"><?php echo esc_html( $title ); ?></h2>
								<?php
								wp_nav_menu(
									array(
										'theme_location' => $location,
										'container'      => false,
										'menu_class'     => 'site-footer__menu-list',
										'fallback_cb'    => false,
										'depth'          => 1,
									)
								);
								?>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="site-footer__bottom">
				<div class="site-footer__legal">
					<?php if ( $privacy_link ) : ?>
						<a href="<?php echo esc_url( design_interera_get_link_url( $privacy_link ) ); ?>" <?php echo design_interera_get_link_target( $privacy_link ) ? 'target="' . esc_attr( design_interera_get_link_target( $privacy_link ) ) . '" rel="noopener"' : ''; ?>>
							<?php echo esc_html( is_array( $privacy_link ) && ! empty( $privacy_link['title'] ) ? $privacy_link['title'] : __( 'Политика конфиденциальности', 'design-interera' ) ); ?>
						</a>
					<?php endif; ?>

					<?php if ( $consent_link ) : ?>
						<a href="<?php echo esc_url( design_interera_get_link_url( $consent_link ) ); ?>" <?php echo design_interera_get_link_target( $consent_link ) ? 'target="' . esc_attr( design_interera_get_link_target( $consent_link ) ) . '" rel="noopener"' : ''; ?>>
							<?php echo esc_html( is_array( $consent_link ) && ! empty( $consent_link['title'] ) ? $consent_link['title'] : __( 'Согласие на обработку персональных данных', 'design-interera' ) ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</footer><!-- #colophon -->
</div><!-- #page -->

<?php design_interera_the_site_modals(); ?>
<?php wp_footer(); ?>

</body>
</html>
