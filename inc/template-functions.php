<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package design-interera
 */

function design_interera_body_classes( $classes ) {
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	return $classes;
}
add_filter( 'body_class', 'design_interera_body_classes' );

/**
 * Get an ACF option value with a safe fallback.
 *
 * @param string $field_name ACF field name.
 * @param mixed  $default    Default value.
 * @return mixed
 */
function design_interera_get_option( $field_name, $default = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $default;
	}

	$value = get_field( $field_name, 'option' );

	return null !== $value && false !== $value && '' !== $value ? $value : $default;
}

/**
 * Get active contacts from the universal contacts list.
 *
 * @return array
 */
function design_interera_get_contacts() {
	$contacts = design_interera_get_option( 'social_links', array() );

	if ( ! is_array( $contacts ) ) {
		return array();
	}

	return array_values(
		array_filter(
			$contacts,
			static function ( $contact ) {
				return is_array( $contact ) && ( ! isset( $contact['is_active'] ) || $contact['is_active'] );
			}
		)
	);
}

/**
 * Normalize text for loose contact matching.
 *
 * @param string $value Text value.
 * @return string
 */
function design_interera_normalize_contact_key( $value ) {
	$value = trim( wp_strip_all_tags( (string) $value ) );
	$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );
	$value = str_replace( 'ё', 'е', $value );

	return preg_replace( '/[\s_\-]+/u', '', $value );
}

/**
 * Get a contact item by slug.
 *
 * @param string|array $slugs Contact slug or list of slugs.
 * @return array
 */
function design_interera_get_contact_by_slug( $slugs ) {
	$normalized_slugs = array();

	foreach ( (array) $slugs as $slug ) {
		$normalized_slugs[] = sanitize_key( $slug );
		$normalized_slugs[] = design_interera_normalize_contact_key( $slug );
	}

	$normalized_slugs = array_filter( array_unique( $normalized_slugs ) );

	foreach ( design_interera_get_contacts() as $contact ) {
		$values = array(
			$contact['social_id'] ?? '',
			$contact['admin_title'] ?? '',
			$contact['label'] ?? '',
		);

		if ( ! empty( $contact['url'] ) ) {
			$values[] = design_interera_get_link_url( $contact['url'] );
		}

		foreach ( $values as $value ) {
			$contact_keys = array_filter(
				array(
					sanitize_key( $value ),
					design_interera_normalize_contact_key( $value ),
				)
			);

			if ( array_intersect( $contact_keys, $normalized_slugs ) ) {
				return $contact;
			}
		}
	}

	return array();
}

/**
 * Get first active contact whose link looks like an email.
 *
 * @return array
 */
function design_interera_get_email_contact() {
	$contact = design_interera_get_contact_by_slug( array( 'email', 'mail', 'pochta', 'почта', 'емейл', 'e-mail' ) );

	if ( $contact ) {
		return $contact;
	}

	foreach ( design_interera_get_contacts() as $contact ) {
		$url   = ! empty( $contact['url'] ) ? design_interera_get_link_url( $contact['url'] ) : '';
		$label = $contact['label'] ?? '';

		if ( 0 === strpos( (string) $url, 'mailto:' ) || false !== strpos( (string) $url, '@' ) || false !== strpos( (string) $label, '@' ) ) {
			return $contact;
		}
	}

	return array();
}

/**
 * Get first active contact whose link looks like a phone.
 *
 * @return array
 */
function design_interera_get_phone_contact() {
	$contact = design_interera_get_contact_by_slug( array( 'phone', 'telefon', 'tel', 'телефон' ) );

	if ( $contact ) {
		return $contact;
	}

	foreach ( design_interera_get_contacts() as $contact ) {
		$url = ! empty( $contact['url'] ) ? design_interera_get_link_url( $contact['url'] ) : '';

		if ( 0 === strpos( (string) $url, 'tel:' ) ) {
			return $contact;
		}
	}

	return array();
}

/**
 * Get localized city value by grammatical case.
 *
 * @param string $case City case.
 * @return string
 */
function design_interera_get_local_city( $case = 'nominative' ) {
	$case = sanitize_key( $case );

	$allowed_cases = array(
		'nominative',
		'genitive',
		'dative',
		'accusative',
		'instrumental',
		'prepositional',
	);

	if ( ! in_array( $case, $allowed_cases, true ) ) {
		$case = 'nominative';
	}

	$value = design_interera_get_option( 'local_city_' . $case, '' );

	if ( '' === trim( (string) $value ) && 'nominative' !== $case ) {
		$value = design_interera_get_option( 'local_city_nominative', '' );
	}

	return trim( (string) $value );
}

/**
 * Get localized address for shortcodes.
 *
 * @return string
 */
function design_interera_get_local_address() {
	$address = design_interera_get_option( 'local_shortcode_address', '' );

	if ( '' === trim( (string) $address ) ) {
		$address = design_interera_get_option( 'site_address', '' );
	}

	return trim( (string) $address );
}

/**
 * Get localized phone label for shortcodes.
 *
 * @return string
 */
function design_interera_get_local_phone() {
	$phone = design_interera_get_option( 'local_shortcode_phone', '' );

	if ( '' !== trim( (string) $phone ) ) {
		return trim( (string) $phone );
	}

	$contact = design_interera_get_phone_contact();

	if ( ! empty( $contact['label'] ) ) {
		return trim( (string) $contact['label'] );
	}

	if ( ! empty( $contact['url'] ) ) {
		return preg_replace( '/^tel:/', '', design_interera_get_link_url( $contact['url'] ) );
	}

	return '';
}

/**
 * Get localized phone URL for shortcodes.
 *
 * @return string
 */
function design_interera_get_local_phone_url() {
	$phone_url = design_interera_get_option( 'local_shortcode_phone_url', '' );

	if ( '' !== trim( (string) $phone_url ) ) {
		return trim( (string) $phone_url );
	}

	$contact = design_interera_get_phone_contact();

	if ( ! empty( $contact['url'] ) ) {
		$url = design_interera_get_link_url( $contact['url'] );

		if ( $url ) {
			return $url;
		}
	}

	$phone_digits = preg_replace( '/\D+/', '', design_interera_get_local_phone() );

	if ( ! $phone_digits ) {
		return '';
	}

	if ( 11 === strlen( $phone_digits ) && '8' === $phone_digits[0] ) {
		$phone_digits = '7' . substr( $phone_digits, 1 );
	}

	return 'tel:+' . $phone_digits;
}

/**
 * Render submit actions that create a lead for the selected messenger.
 *
 * @param string $button_classes Additional button classes.
 */
function design_interera_the_messenger_submit_actions( $button_classes = 'button' ) {
	$button_classes   = trim( (string) $button_classes );
	$telegram_contact = design_interera_get_contact_by_slug( array( 'telegram', 'tg', 'телеграм' ) );
	$max_contact      = design_interera_get_contact_by_slug( array( 'max', 'макс' ) );
	$telegram_icon    = design_interera_get_option( 'form_button_icon_telegram', $telegram_contact['icon'] ?? '' );
	$max_icon         = design_interera_get_option( 'form_button_icon_max', $max_contact['icon'] ?? '' );
	?>
	<div class="messenger-submit-actions">
		<button class="<?php echo esc_attr( $button_classes ); ?> messenger-submit messenger-submit--telegram" type="submit" name="messenger" value="telegram">
			<?php if ( $telegram_icon ) : ?>
				<?php design_interera_the_image( $telegram_icon, 'thumbnail', array( 'class' => 'messenger-submit__icon', 'alt' => '' ) ); ?>
			<?php else : ?>
				<svg class="messenger-submit__icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="12" fill="#2AABEE" />
					<path d="M18.7 6.2 16.6 17c-.2.8-.7 1-1.4.6l-3.2-2.4-1.5 1.5c-.2.2-.3.3-.7.3l.2-3.3 6-5.4c.3-.2-.1-.4-.4-.2l-7.4 4.7L5 11.7c-.7-.2-.7-.7.1-1l12.6-4.9c.6-.2 1.1.1 1 .4Z" fill="#fff" />
				</svg>
			<?php endif; ?>
			<span><?php esc_html_e( 'Получить результат в Telegram', 'design-interera' ); ?></span>
		</button>
		<button class="<?php echo esc_attr( $button_classes ); ?> messenger-submit messenger-submit--max" type="submit" name="messenger" value="max">
			<?php if ( $max_icon ) : ?>
				<?php design_interera_the_image( $max_icon, 'thumbnail', array( 'class' => 'messenger-submit__icon', 'alt' => '' ) ); ?>
			<?php else : ?>
				<img class="messenger-submit__icon" src="<?php echo esc_url( content_url( '/uploads/2026/07/frame-1055.svg' ) ); ?>" alt="" loading="lazy">
			<?php endif; ?>
			<span><?php esc_html_e( 'Получить результат в MAX', 'design-interera' ); ?></span>
		</button>
	</div>
	<?php
}

/**
 * Render configured form actions.
 *
 * @param array  $actions        Configured actions.
 * @param string $button_classes        Additional button classes.
 * @param bool   $direct_messenger_links Render Telegram/MAX as direct messenger-entry links.
 */
function design_interera_the_form_actions( $actions, $button_classes = 'button', $direct_messenger_links = false ) {
	if ( ! is_array( $actions ) || ! $actions ) {
		design_interera_the_messenger_submit_actions( $button_classes );
		return;
	}

	$phone_url = design_interera_get_local_phone_url();
	$is_light_call_button = false === strpos( $button_classes, 'hero-scroll__' );
	$contacts  = array(
		'call'     => design_interera_get_phone_contact(),
		'telegram' => design_interera_get_contact_by_slug( array( 'telegram', 'tg', 'телеграм' ) ),
		'max'      => design_interera_get_contact_by_slug( array( 'max', 'макс' ) ),
	);
	$icons     = array(
		'call'     => design_interera_get_option( $is_light_call_button ? 'form_button_icon_phone_light' : 'form_button_icon_phone_color' ),
		'telegram' => design_interera_get_option( 'form_button_icon_telegram', $contacts['telegram']['icon'] ?? '' ),
		'max'      => design_interera_get_option( 'form_button_icon_max', $contacts['max']['icon'] ?? '' ),
	);
	$defaults  = array(
		'submit'   => __( 'Отправить', 'design-interera' ),
		'call'     => __( 'Позвонить в 1 клик', 'design-interera' ),
		'telegram' => __( 'Подобрать дизайнера в Telegram', 'design-interera' ),
		'max'      => __( 'Подобрать дизайнера в MAX', 'design-interera' ),
	);
	?>
	<div class="messenger-submit-actions form-submit-actions">
		<?php foreach ( $actions as $action ) : ?>
			<?php
			$type = sanitize_key( $action['type'] ?? '' );

			if ( ! isset( $defaults[ $type ] ) ) {
				continue;
			}

			$label = design_interera_home_has_value( $action['label'] ?? '' ) ? $action['label'] : $defaults[ $type ];
			$icon  = $icons[ $type ] ?? ( $contacts[ $type ]['icon'] ?? '' );
			?>
			<?php if ( 'call' === $type ) : ?>
				<?php if ( $phone_url ) : ?>
					<a class="<?php echo esc_attr( trim( $button_classes . ' messenger-submit messenger-submit--call' ) ); ?>" href="<?php echo esc_url( $phone_url ); ?>">
						<?php if ( $icon ) : ?>
							<?php design_interera_the_image( $icon, 'thumbnail', array( 'class' => 'messenger-submit__icon messenger-submit__icon--phone', 'alt' => '' ) ); ?>
						<?php else : ?>
							<svg class="messenger-submit__icon messenger-submit__icon--phone" width="20" height="19" viewBox="0 0 20 19" fill="none" aria-hidden="true" focusable="false">
								<path d="M18.8333 19C16.5185 19 14.2315 18.5208 11.9722 17.5623C9.71296 16.6039 7.65741 15.2447 5.80556 13.4847C3.9537 11.7248 2.52333 9.77198 1.51444 7.62639C0.505555 5.4808 0.000740741 3.30811 0 1.10833C0 0.791667 0.111111 0.527778 0.333333 0.316667C0.555556 0.105556 0.833334 0 1.16667 0H5.66667C5.92593 0 6.15741 0.0837407 6.36111 0.251222C6.56482 0.418704 6.68519 0.616444 6.72222 0.844444L7.44444 4.53889C7.48148 4.82037 7.47222 5.05787 7.41667 5.25139C7.36111 5.44491 7.25926 5.61204 7.11111 5.75278L4.41667 8.33889C4.78704 8.98981 5.22667 9.61857 5.73556 10.2252C6.24444 10.8318 6.80482 11.4169 7.41667 11.9806C7.99074 12.5259 8.59259 13.0319 9.22222 13.4984C9.85185 13.965 10.5185 14.3914 11.2222 14.7778L13.8333 12.2972C14 12.1389 14.2178 12.0203 14.4867 11.9415C14.7556 11.8627 15.0193 11.8405 15.2778 11.875L19.1111 12.6139C19.3704 12.6843 19.5833 12.812 19.75 12.9971C19.9167 13.1821 20 13.3887 20 13.6167V17.8917C20 18.2083 19.8889 18.4722 19.6667 18.6833C19.4444 18.8944 19.1667 19 18.8333 19Z" fill="currentColor" />
							</svg>
						<?php endif; ?>
						<span><?php echo esc_html( $label ); ?></span>
					</a>
				<?php endif; ?>
			<?php elseif ( 'submit' === $type ) : ?>
				<button class="<?php echo esc_attr( trim( $button_classes . ' messenger-submit messenger-submit--submit' ) ); ?>" type="submit">
					<span><?php echo esc_html( $label ); ?></span>
				</button>
			<?php elseif ( $direct_messenger_links && in_array( $type, array( 'telegram', 'max' ), true ) ) : ?>
				<?php $messenger_url = design_interera_get_link_url( $contacts[ $type ]['url'] ?? '' ); ?>
				<?php if ( $messenger_url ) : ?>
					<a class="<?php echo esc_attr( trim( $button_classes . ' messenger-submit messenger-submit--' . $type ) ); ?>" href="<?php echo esc_url( $messenger_url ); ?>" data-lead-messenger-link="<?php echo esc_attr( $type ); ?>">
						<?php if ( $icon ) : ?>
							<?php design_interera_the_image( $icon, 'thumbnail', array( 'class' => 'messenger-submit__icon', 'alt' => '' ) ); ?>
						<?php endif; ?>
						<span><?php echo esc_html( $label ); ?></span>
					</a>
				<?php endif; ?>
			<?php else : ?>
				<button class="<?php echo esc_attr( trim( $button_classes . ' messenger-submit messenger-submit--' . $type ) ); ?>" type="submit" name="messenger" value="<?php echo esc_attr( $type ); ?>">
					<?php if ( $icon ) : ?>
						<?php design_interera_the_image( $icon, 'thumbnail', array( 'class' => 'messenger-submit__icon', 'alt' => '' ) ); ?>
					<?php endif; ?>
					<span><?php echo esc_html( $label ); ?></span>
				</button>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Shortcode: [city case="genitive"].
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function design_interera_city_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'case' => 'nominative',
		),
		(array) $atts,
		'city'
	);

	return esc_html( design_interera_get_local_city( $atts['case'] ) );
}
add_shortcode( 'city', 'design_interera_city_shortcode' );

/**
 * Register city case alias shortcodes.
 */
function design_interera_register_city_case_shortcodes() {
	$cases = array( 'nominative', 'genitive', 'dative', 'accusative', 'instrumental', 'prepositional' );

	foreach ( $cases as $case ) {
		add_shortcode(
			'city_' . $case,
			static function () use ( $case ) {
				return esc_html( design_interera_get_local_city( $case ) );
			}
		);
	}
}
design_interera_register_city_case_shortcodes();

/**
 * Shortcode: [address].
 *
 * @return string
 */
function design_interera_address_shortcode() {
	return wp_kses_post( design_interera_get_local_address() );
}
add_shortcode( 'address', 'design_interera_address_shortcode' );

/**
 * Shortcode: [phone].
 *
 * @return string
 */
function design_interera_phone_shortcode() {
	return esc_html( design_interera_get_local_phone() );
}
add_shortcode( 'phone', 'design_interera_phone_shortcode' );

/**
 * Shortcode: [phone_url].
 *
 * @return string
 */
function design_interera_phone_url_shortcode() {
	return esc_url( design_interera_get_local_phone_url() );
}
add_shortcode( 'phone_url', 'design_interera_phone_url_shortcode' );

/**
 * Shortcode: [phone_link text="Позвонить"].
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function design_interera_phone_link_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'text'  => '',
			'class' => '',
		),
		(array) $atts,
		'phone_link'
	);

	$url   = design_interera_get_local_phone_url();
	$label = '' !== trim( (string) $atts['text'] ) ? $atts['text'] : design_interera_get_local_phone();

	if ( ! $url || ! $label ) {
		return '';
	}

	$class = sanitize_html_class( $atts['class'] );

	return sprintf(
		'<a%1$s href="%2$s">%3$s</a>',
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		esc_url( $url ),
		esc_html( $label )
	);
}
add_shortcode( 'phone_link', 'design_interera_phone_link_shortcode' );

/**
 * Apply project shortcodes to text values.
 *
 * @param string $text Raw text.
 * @return string
 */
function design_interera_apply_dynamic_shortcodes( $text ) {
	if ( '' === trim( (string) $text ) || ! has_shortcode( (string) $text, 'city' ) && false === strpos( (string) $text, '[' ) ) {
		return (string) $text;
	}

	return do_shortcode( (string) $text );
}

/**
 * Get stable CSS modifier from contact data.
 *
 * @param array $contact Contact data.
 * @return string
 */
function design_interera_get_contact_css_modifier( $contact ) {
	if ( empty( $contact ) || ! is_array( $contact ) ) {
		return '';
	}

	$raw_key = $contact['social_id'] ?? '';

	if ( '' === $raw_key && ! empty( $contact['admin_title'] ) ) {
		$raw_key = $contact['admin_title'];
	}

	if ( '' === $raw_key && ! empty( $contact['label'] ) ) {
		$raw_key = $contact['label'];
	}

	if ( '' === $raw_key ) {
		return '';
	}

	return sanitize_html_class( design_interera_normalize_contact_key( $raw_key ) );
}

/**
 * Get URL from an ACF link field or plain URL.
 *
 * @param mixed $link Link value.
 * @return string
 */
function design_interera_get_link_url( $link ) {
	if ( is_array( $link ) && ! empty( $link['url'] ) ) {
		return (string) $link['url'];
	}

	if ( is_string( $link ) ) {
		return $link;
	}

	return '';
}

/**
 * Get target from an ACF link field.
 *
 * @param mixed $link Link value.
 * @return string
 */
function design_interera_get_link_target( $link ) {
	if ( is_array( $link ) && ! empty( $link['target'] ) ) {
		return (string) $link['target'];
	}

	return '';
}

/**
 * Get current request URL.
 *
 * @return string
 */
function design_interera_get_current_url() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	if ( '' === $host ) {
		return home_url( '/' );
	}

	$scheme = is_ssl() ? 'https://' : 'http://';

	return esc_url_raw( $scheme . $host . $uri );
}

/**
 * Render an attachment image by ID.
 *
 * @param int    $image_id Attachment ID.
 * @param string $size     Image size.
 * @param array  $attrs    Image attributes.
 */
function design_interera_the_image( $image_id, $size = 'full', $attrs = array() ) {
	$image_url = '';

	if ( is_array( $image_id ) ) {
		if ( ! empty( $image_id['ID'] ) ) {
			$image_id = $image_id['ID'];
		} elseif ( ! empty( $image_id['id'] ) ) {
			$image_id = $image_id['id'];
		} elseif ( ! empty( $image_id['url'] ) ) {
			$image_url = $image_id['url'];
			$image_id  = 0;
		}
	}

	$image_id = absint( $image_id );

	if ( ! $image_id ) {
		if ( $image_url ) {
			$attr = '';

			foreach ( $attrs as $name => $value ) {
				$attr .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
			}

			echo '<img src="' . esc_url( $image_url ) . '"' . $attr . '>';
		}

		return;
	}

	echo wp_get_attachment_image( $image_id, $size, false, $attrs );
}

/**
 * Get a global button by button_id.
 *
 * @param string $button_id Button slug.
 * @return array
 */
function design_interera_get_global_button( $button_id ) {
	$button_id = sanitize_key( $button_id );
	$buttons   = design_interera_get_option( 'global_buttons', array() );

	if ( ! $button_id || ! is_array( $buttons ) ) {
		return array();
	}

	foreach ( $buttons as $button ) {
		if ( ! is_array( $button ) || empty( $button['button_id'] ) ) {
			continue;
		}

		if ( $button_id === sanitize_key( $button['button_id'] ) ) {
			return $button;
		}
	}

	return array();
}

/**
 * Build URL for a global button.
 *
 * @param array $button Button data.
 * @return string
 */
function design_interera_get_global_button_url( $button ) {
	if ( empty( $button['type'] ) ) {
		return '#';
	}

	switch ( $button['type'] ) {
		case 'link':
			return ! empty( $button['url'] ) ? (string) $button['url'] : '#';

		case 'anchor':
			return ! empty( $button['anchor'] ) ? (string) $button['anchor'] : '#';

		case 'phone':
			$phone = ! empty( $button['phone'] ) ? $button['phone'] : '';
			if ( ! $phone ) {
				$phone_contact = design_interera_get_phone_contact();
				$phone         = ! empty( $phone_contact['url'] ) ? design_interera_get_link_url( $phone_contact['url'] ) : '';
			}
			return $phone ? 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) : '#';

		case 'email':
		case 'copy_email':
			$email = ! empty( $button['email'] ) ? $button['email'] : '';
			if ( ! $email ) {
				$email_contact = design_interera_get_email_contact();
				$email         = ! empty( $email_contact['url'] ) ? design_interera_get_link_url( $email_contact['url'] ) : '';
			}
			$email = preg_replace( '/^mailto:/', '', (string) $email );
			return $email ? 'mailto:' . sanitize_email( $email ) : '#';

		case 'messenger':
			if ( empty( $button['messenger_id'] ) ) {
				return '#';
			}
			$contact = design_interera_get_contact_by_slug( $button['messenger_id'] );
			return ! empty( $contact['url'] ) ? design_interera_get_link_url( $contact['url'] ) : '#';

		case 'modal':
			return ! empty( $button['modal_id'] ) ? '#' . ltrim( (string) $button['modal_id'], '#' ) : '#';
	}

	return '#';
}

/**
 * Render a global button.
 *
 * @param string $button_id     Button slug.
 * @param string $fallback_text Optional text override.
 * @param string $class_name    CSS class.
 */
function design_interera_the_global_button( $button_id, $fallback_text = '', $class_name = 'button' ) {
	$button = design_interera_get_global_button( $button_id );

	if ( empty( $button ) || ( isset( $button['is_active'] ) && ! $button['is_active'] ) ) {
		return;
	}

	$text = $fallback_text ? $fallback_text : ( $button['text'] ?? '' );
	$text = design_interera_apply_dynamic_shortcodes( $text );

	if ( '' === $text ) {
		return;
	}

	$url    = design_interera_get_global_button_url( $button );
	$target = ! empty( $button['target_blank'] ) ? '_blank' : '';
	$rel    = ! empty( $button['rel'] ) ? $button['rel'] : ( '_blank' === $target ? 'noopener' : '' );
	$class  = trim( $class_name . ' ' . ( $button['css_class'] ?? '' ) );
	?>
	<a
		class="<?php echo esc_attr( $class ); ?>"
		href="<?php echo esc_url( $url ); ?>"
		<?php if ( $target ) : ?>
			target="<?php echo esc_attr( $target ); ?>"
		<?php endif; ?>
		<?php if ( $rel ) : ?>
			rel="<?php echo esc_attr( $rel ); ?>"
		<?php endif; ?>
		<?php if ( ! empty( $button['aria_label'] ) ) : ?>
			aria-label="<?php echo esc_attr( $button['aria_label'] ); ?>"
		<?php endif; ?>
		<?php if ( ! empty( $button['analytics_label'] ) ) : ?>
			data-analytics-label="<?php echo esc_attr( $button['analytics_label'] ); ?>"
		<?php endif; ?>
	>
		<?php echo esc_html( $text ); ?>
	</a>
	<?php
}

/**
 * Render a contact link with optional icon.
 *
 * @param array  $contact    Contact data.
 * @param string $class_name CSS class.
 * @param bool   $show_label Whether to show label text.
 */
function design_interera_the_contact_link( $contact, $class_name = 'contact-link', $show_label = true ) {
	if ( empty( $contact ) || ! is_array( $contact ) ) {
		return;
	}

	$url = ! empty( $contact['url'] ) ? design_interera_get_link_url( $contact['url'] ) : '';

	if ( ! $url ) {
		return;
	}

	$target = ! empty( $contact['url'] ) ? design_interera_get_link_target( $contact['url'] ) : '';
	$label  = ! empty( $contact['label'] ) ? $contact['label'] : ( $contact['admin_title'] ?? '' );
	$modifier = design_interera_get_contact_css_modifier( $contact );
	$classes  = $class_name;
	$lead_messenger = in_array( $modifier, array( 'telegram', 'tg' ), true ) ? 'telegram' : ( 'max' === $modifier ? 'max' : '' );

	if ( $modifier ) {
		$classes .= ' ' . $class_name . '--' . $modifier;
	}
	?>
	<a
		class="<?php echo esc_attr( $classes ); ?>"
		href="<?php echo esc_url( $url ); ?>"
		<?php if ( $target ) : ?>
			target="<?php echo esc_attr( $target ); ?>"
			rel="noopener"
		<?php endif; ?>
		<?php if ( $label ) : ?>
			aria-label="<?php echo esc_attr( $label ); ?>"
		<?php endif; ?>
		<?php if ( $lead_messenger ) : ?>
			data-lead-messenger-link="<?php echo esc_attr( $lead_messenger ); ?>"
		<?php endif; ?>
	>
		<?php
		if ( ! empty( $contact['icon'] ) ) {
			design_interera_the_image(
				$contact['icon'],
				'thumbnail',
				array(
					'class' => $class_name . '__icon',
					'alt'   => '',
				)
			);
		}
		?>
		<?php if ( $show_label && $label ) : ?>
			<span class="<?php echo esc_attr( $class_name . '__label' ); ?>"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
	</a>
	<?php
}
