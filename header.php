<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package design-interera
 */

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
$site_logo       = design_interera_get_option( 'site_logo' );
$company_name    = design_interera_get_option( 'company_name', get_bloginfo( 'name' ) );
$company_tagline = design_interera_get_option( 'company_tagline', get_bloginfo( 'description' ) );
$work_hours      = design_interera_get_option( 'work_hours' );
$question_title  = design_interera_get_option( 'header_question_title', __( 'Задать вопрос дизайнеру', 'design-interera' ) );
$question_text   = design_interera_get_option( 'header_question_text', __( 'Среднее время ответа - 3 минуты', 'design-interera' ) );
$ratings         = design_interera_get_option( 'rating_sources', array() );
$site_address    = design_interera_get_option( 'site_address' );
$privacy_link    = design_interera_get_option( 'footer_privacy' );
$consent_link    = design_interera_get_option( 'footer_copyright' );
$phone_contact   = design_interera_get_phone_contact();
$email_contact   = design_interera_get_email_contact();
$header_contacts = array_filter(
	design_interera_get_contacts(),
	static function ( $contact ) {
		return ! empty( $contact['url'] ) && design_interera_get_link_url( $contact['url'] );
	}
);

$rating_star_svg  = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M6.99965 11.7285L3.60648 13.8687C3.45658 13.9686 3.29986 14.0114 3.13634 13.9971C2.97281 13.9829 2.82972 13.9258 2.70708 13.8259C2.58443 13.726 2.48904 13.6013 2.42091 13.4518C2.35277 13.3023 2.33915 13.1345 2.38003 12.9484L3.27942 8.90338L0.274623 6.18528C0.138351 6.05686 0.0533171 5.91047 0.0195216 5.7461C-0.0142739 5.58173 -0.00418977 5.42136 0.049774 5.26498C0.103738 5.1086 0.185501 4.98018 0.295064 4.87974C0.404627 4.77929 0.554526 4.71508 0.744762 4.68711L4.71028 4.32327L6.24334 0.513656C6.31148 0.342438 6.41722 0.214023 6.56058 0.128414C6.70394 0.0428046 6.8503 0 6.99965 0C7.14901 0 7.29536 0.0428046 7.43872 0.128414C7.58208 0.214023 7.68783 0.342438 7.75596 0.513656L9.28902 4.32327L13.2545 4.68711C13.4453 4.71565 13.5952 4.77986 13.7042 4.87974C13.8133 4.97961 13.895 5.10803 13.9495 5.26498C14.004 5.42193 14.0144 5.58259 13.9806 5.74696C13.9468 5.91133 13.8615 6.05744 13.7247 6.18528L10.7199 8.90338L11.6193 12.9484C11.6602 13.1339 11.6465 13.3017 11.5784 13.4518C11.5103 13.6019 11.4149 13.7266 11.2922 13.8259C11.1696 13.9252 11.0265 13.9823 10.863 13.9971C10.6994 14.012 10.5427 13.9692 10.3928 13.8687L6.99965 11.7285Z" fill="#FFCC00" /></svg>';
$rating_arrow_svg = '<svg width="7" height="10" viewBox="0 0 7 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M1 9L5 5L1 1" stroke="#3A322D" stroke-width="2" stroke-linecap="round" /></svg>';
?>
<div id="page" class="site">
	<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'design-interera' ); ?></a>

	<header id="masthead" class="site-header">
		<div class="site-header__top">
			<div class="site-header__brand site-branding">
				<a class="site-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php
					if ( $site_logo ) {
						design_interera_the_image(
							$site_logo,
							'thumbnail',
							array(
								'class' => 'site-header__logo-img',
								'alt'   => $company_name,
							)
						);
					} else {
						the_custom_logo();
					}
					?>
				</a>
				<a class="site-header__brand-text site-header__brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php if ( is_front_page() && is_home() ) : ?>
						<h1 class="site-title"><?php echo esc_html( $company_name ); ?></h1>
					<?php else : ?>
						<p class="site-title"><?php echo esc_html( $company_name ); ?></p>
					<?php endif; ?>

					<?php if ( $company_tagline ) : ?>
						<p class="site-description"><?php echo wp_kses_post( $company_tagline ); ?></p>
					<?php endif; ?>
				</a>
			</div>

			<div class="site-header__info">
				<?php if ( is_array( $ratings ) && $ratings ) : ?>
					<div class="site-header__ratings">
						<?php foreach ( array_slice( $ratings, 0, 2 ) as $rating ) : ?>
							<?php
							if ( isset( $rating['is_active'] ) && ! $rating['is_active'] ) {
								continue;
							}

							$rating_url = ! empty( $rating['link'] ) ? $rating['link'] : '';
							$rating_tag = $rating_url ? 'a' : 'div';
							?>
							<<?php echo tag_escape( $rating_tag ); ?>
								class="site-header__rating"
								<?php if ( $rating_url ) : ?>
									href="<?php echo esc_url( $rating_url ); ?>"
								<?php endif; ?>
							>
								<?php
								if ( ! empty( $rating['icon'] ) ) {
									design_interera_the_image(
										$rating['icon'],
										'thumbnail',
										array(
											'class' => 'site-header__rating-icon',
											'alt'   => '',
										)
									);
								}
								?>
								<span class="site-header__rating-stars" aria-hidden="true">
									<?php echo str_repeat( $rating_star_svg, 5 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<?php if ( ! empty( $rating['rating'] ) ) : ?>
									<span class="site-header__rating-value"><?php echo esc_html( $rating['rating'] ); ?></span>
								<?php endif; ?>
								<span class="site-header__rating-arrow">
									<?php echo $rating_arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</<?php echo tag_escape( $rating_tag ); ?>>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $phone_contact ) : ?>
					<div class="site-header__phone">
						<?php
						$phone_url    = ! empty( $phone_contact['url'] ) ? design_interera_get_link_url( $phone_contact['url'] ) : '';
						$phone_target = ! empty( $phone_contact['url'] ) ? design_interera_get_link_target( $phone_contact['url'] ) : '';
						$phone_label  = ! empty( $phone_contact['label'] ) ? $phone_contact['label'] : ( $phone_contact['admin_title'] ?? '' );
						?>
						<a
							class="site-header__phone-link site-header__phone-link--<?php echo esc_attr( design_interera_get_contact_css_modifier( $phone_contact ) ); ?>"
							href="<?php echo esc_url( $phone_url ); ?>"
							aria-label="<?php echo esc_attr( wp_strip_all_tags( $phone_label ) ); ?>"
							<?php if ( $phone_target ) : ?>
								target="<?php echo esc_attr( $phone_target ); ?>"
								rel="noopener"
							<?php endif; ?>
						>
							<?php if ( ! empty( $phone_contact['icon'] ) ) : ?>
								<span class="site-header__phone-icon">
									<?php design_interera_the_image( $phone_contact['icon'], 'thumbnail', array( 'class' => 'site-header__phone-img', 'alt' => '' ) ); ?>
								</span>
							<?php endif; ?>

							<span class="site-header__phone-content">
								<?php if ( $phone_label ) : ?>
									<span class="site-header__phone-label"><?php echo esc_html( $phone_label ); ?></span>
								<?php endif; ?>

								<?php if ( $work_hours ) : ?>
									<span class="site-header__work-hours"><?php echo esc_html( $work_hours ); ?></span>
								<?php endif; ?>
							</span>
						</a>
					</div>
				<?php endif; ?>

				<div class="site-header__designer-contact">
					<div class="site-header__question">
						<?php if ( $question_title ) : ?>
							<strong><?php echo esc_html( $question_title ); ?></strong>
						<?php endif; ?>
						<?php if ( $question_text ) : ?>
							<span><?php echo wp_kses_post( $question_text ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( $header_contacts ) : ?>
						<div class="site-header__messengers">
							<?php foreach ( $header_contacts as $header_contact ) : ?>
								<?php design_interera_the_contact_link( $header_contact, 'site-header__messenger', false ); ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $email_contact ) : ?>
					<?php
					$email_value = ! empty( $email_contact['url'] ) ? design_interera_get_link_url( $email_contact['url'] ) : '';
					$email_value = preg_replace( '/^mailto:/', '', (string) $email_value );
					?>
					<div class="site-header__email">
						<?php design_interera_the_contact_link( $email_contact, 'site-header__email-link' ); ?>
						<button class="site-header__copy-email" type="button" data-copy-value="<?php echo esc_attr( $email_value ); ?>">
							<?php
							if ( ! empty( $email_contact['icon'] ) ) {
								design_interera_the_image(
									$email_contact['icon'],
									'thumbnail',
									array(
										'class' => 'site-header__copy-email-icon',
										'alt'   => '',
									)
								);
							}
							?>
							<?php esc_html_e( 'Скопировать почту', 'design-interera' ); ?>
						</button>
					</div>
				<?php endif; ?>
			</div>

			<?php design_interera_the_global_button( 'consultation', '', 'site-header__button' ); ?>
		</div>

		<nav id="site-navigation" class="main-navigation site-header__nav">
			<button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false">
				<span class="menu-toggle__line" aria-hidden="true"></span>
				<span class="menu-toggle__line" aria-hidden="true"></span>
				<span class="menu-toggle__line" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Меню', 'design-interera' ); ?></span>
			</button>
			<div class="site-header__mobile-menu">
				<?php if ( is_array( $ratings ) && $ratings ) : ?>
					<div class="site-header__mobile-ratings">
						<?php foreach ( array_slice( $ratings, 0, 2 ) as $rating ) : ?>
							<?php
							if ( isset( $rating['is_active'] ) && ! $rating['is_active'] ) {
								continue;
							}

							$rating_url = ! empty( $rating['link'] ) ? $rating['link'] : '';
							$rating_tag = $rating_url ? 'a' : 'div';
							?>
							<<?php echo tag_escape( $rating_tag ); ?>
								class="site-header__mobile-rating"
								<?php if ( $rating_url ) : ?>
									href="<?php echo esc_url( $rating_url ); ?>"
								<?php endif; ?>
							>
								<?php
								if ( ! empty( $rating['icon'] ) ) {
									design_interera_the_image(
										$rating['icon'],
										'thumbnail',
										array(
											'class' => 'site-header__mobile-rating-icon',
											'alt'   => '',
										)
									);
								}
								?>
								<span class="site-header__mobile-rating-stars" aria-hidden="true">
									<?php echo str_repeat( $rating_star_svg, 5 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<?php if ( ! empty( $rating['rating'] ) ) : ?>
									<span class="site-header__mobile-rating-value"><?php echo esc_html( $rating['rating'] ); ?></span>
								<?php endif; ?>
								<span class="site-header__mobile-rating-arrow">
									<?php echo $rating_arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</<?php echo tag_escape( $rating_tag ); ?>>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'menu-1',
					'menu_id'        => 'primary-menu',
					'container'      => false,
				)
			);
			?>
				<div class="site-header__mobile-contacts">
					<?php if ( $phone_contact ) : ?>
						<div class="site-header__mobile-card site-header__mobile-card--phone">
							<?php if ( ! empty( $phone_contact['icon'] ) ) : ?>
								<span class="site-header__mobile-card-icon">
									<?php design_interera_the_image( $phone_contact['icon'], 'thumbnail', array( 'class' => 'site-header__mobile-card-img', 'alt' => '' ) ); ?>
								</span>
							<?php endif; ?>
							<div class="site-header__mobile-card-content">
								<?php design_interera_the_contact_link( $phone_contact, 'site-header__mobile-phone', true ); ?>
								<?php if ( $work_hours ) : ?>
									<span class="site-header__mobile-work-hours"><?php echo esc_html( $work_hours ); ?></span>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( $question_title || $question_text || $header_contacts ) : ?>
						<div class="site-header__mobile-card site-header__mobile-card--question">
							<div class="site-header__mobile-card-content">
								<?php if ( $question_title ) : ?>
									<strong><?php echo esc_html( $question_title ); ?></strong>
								<?php endif; ?>
								<?php if ( $question_text ) : ?>
									<span><?php echo wp_kses_post( $question_text ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $header_contacts ) : ?>
								<div class="site-header__mobile-messengers">
									<?php foreach ( $header_contacts as $header_contact ) : ?>
										<?php design_interera_the_contact_link( $header_contact, 'site-header__mobile-messenger', false ); ?>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $site_address ) : ?>
						<div class="site-header__mobile-card site-header__mobile-card--address">
							<strong><?php esc_html_e( 'Адрес', 'design-interera' ); ?></strong>
							<div><?php echo design_interera_home_format_text( $site_address ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						</div>
					<?php endif; ?>

					<?php if ( $header_contacts ) : ?>
						<div class="site-header__mobile-card site-header__mobile-card--socials">
							<strong><?php esc_html_e( 'Соцсети', 'design-interera' ); ?></strong>
							<div class="site-header__mobile-socials">
								<?php foreach ( $header_contacts as $header_contact ) : ?>
									<?php design_interera_the_contact_link( $header_contact, 'site-header__mobile-social', true ); ?>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<div class="site-header__mobile-legal">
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
		</nav><!-- #site-navigation -->
	</header><!-- #masthead -->
