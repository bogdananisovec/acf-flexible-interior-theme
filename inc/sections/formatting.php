<?php
/**
 * Check whether a value has renderable content.
 *
 * @param mixed $value Value to check.
 * @return bool
 */
function design_interera_home_has_value( $value ) {
	if ( is_array( $value ) ) {
		return ! empty( array_filter( $value, 'design_interera_home_has_value' ) );
	}

	return '' !== trim( wp_strip_all_tags( (string) $value ) );
}

/**
 * Format an ACF text field with allowed HTML and line breaks.
 *
 * @param string $text           Text value.
 * @param bool   $preserve_lines Whether to convert new lines to br tags.
 * @return string
 */
function design_interera_home_format_text( $text, $preserve_lines = true ) {
	$text = trim( (string) $text );

	if ( '' === $text ) {
		return '';
	}

	$text = design_interera_apply_dynamic_shortcodes( $text );

	if ( $preserve_lines ) {
		$text = preg_replace( '/<br\s*\/?>[ \t]*(?:\r\n|\r|\n)?/i', "\n", $text );
		$text = preg_replace( "/[ \t]*\r\n|[ \t]*\r|[ \t]*\n/", "\n", $text );
		$text = nl2br( $text );
		$block_tags = '(?:address|article|aside|blockquote|div|dl|dt|dd|fieldset|figcaption|figure|footer|form|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|table|tbody|td|tfoot|th|thead|tr|ul)';
		$text = preg_replace( '#(</?' . $block_tags . '[^>]*>)(?:\s*<br\s*/?>)+#i', '$1', $text );
		$text = preg_replace( '#(?:<br\s*/?>\s*)+(</?' . $block_tags . '[^>]*>)#i', '$1', $text );
	}

	return wp_kses_post( $text );
}

/**
 * Get the shared privacy text for lead forms.
 *
 * @param string $custom_text Optional form-specific text.
 * @return string
 */
function design_interera_home_get_privacy_text( $custom_text = '' ) {
	if ( design_interera_home_has_value( $custom_text ) ) {
		return $custom_text;
	}

	$modals = design_interera_get_option( 'site_modals', array() );

	if ( is_array( $modals ) ) {
		foreach ( $modals as $modal ) {
			if ( is_array( $modal ) && design_interera_home_has_value( $modal['privacy_text'] ?? '' ) ) {
				return $modal['privacy_text'];
			}
		}
	}

	$consent_link = design_interera_get_option( 'footer_copyright' );
	$privacy_link = design_interera_get_option( 'footer_privacy' );
	$consent_url  = design_interera_get_link_url( $consent_link );
	$privacy_url  = design_interera_get_link_url( $privacy_link );

	if ( $consent_url && $privacy_url ) {
		return sprintf(
			'Я согласен (-на) на обработку моих персональных данных в соответствии с <a href="%1$s">Согласием на обработку персональных данных</a> и <a href="%2$s">Политикой конфиденциальности</a>',
			esc_url( $consent_url ),
			esc_url( $privacy_url )
		);
	}

	return 'Я согласен (-на) на обработку моих персональных данных в соответствии с Согласием на обработку персональных данных и Политикой конфиденциальности';
}

/**
 * Render required privacy consent checkbox.
 *
 * @param string $text       Consent text.
 * @param string $class_name Additional class.
 */
function design_interera_home_the_privacy_checkbox( $text = '', $class_name = '' ) {
	$text = design_interera_home_get_privacy_text( $text );

	if ( ! design_interera_home_has_value( $text ) ) {
		return;
	}

	$classes = trim( 'site-modal__privacy ' . $class_name );
	?>
	<label class="<?php echo esc_attr( $classes ); ?>">
		<input type="checkbox" name="privacy" value="1" checked required>
		<span><?php echo design_interera_home_format_text( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	</label>
	<?php
}

/**
 * Format heading text without duplicated line breaks.
 *
 * @param string $text Text value.
 * @return string
 */
function design_interera_home_format_heading( $text ) {
	$text = trim( (string) $text );

	if ( '' === $text ) {
		return '';
	}

	$text = design_interera_apply_dynamic_shortcodes( $text );
	$text = preg_replace( '/<br\s*\/?>/i', "\n", $text );
	$text = preg_replace( "/[ \t]*\r\n|[ \t]*\r|[ \t]*\n/", "\n", $text );
	$text = preg_replace( "/\n{2,}/", "\n", $text );
	$text = nl2br( trim( $text ) );

	return wp_kses_post( $text );
}

/**
 * Render a text element if it has content.
 *
 * @param string $tag            HTML tag.
 * @param string $class_name     CSS class.
 * @param string $text           Text value.
 * @param bool   $preserve_lines Whether to convert new lines to br tags.
 */
function design_interera_home_the_text( $tag, $class_name, $text, $preserve_lines = true ) {
	if ( ! design_interera_home_has_value( $text ) ) {
		return;
	}

	$formatted_text = preg_match( '/^h[1-6]$/i', (string) $tag ) ? design_interera_home_format_heading( $text ) : design_interera_home_format_text( $text, $preserve_lines );

	printf(
		'<%1$s class="%2$s">%3$s</%1$s>',
		tag_escape( $tag ),
		esc_attr( $class_name ),
		$formatted_text
	);
}

/**
 * Render breadcrumbs for inner page hero sections.
 *
 * Yoast breadcrumbs are used when the plugin exposes them. The fallback keeps
 * the section usable before SEO plugins are configured.
 *
 * @param string $class_name CSS class.
 */
function design_interera_home_the_breadcrumbs( $class_name = 'hero__breadcrumbs' ) {
	if ( is_front_page() ) {
		return;
	}

	if ( function_exists( 'yoast_breadcrumb' ) ) {
		yoast_breadcrumb( '<nav class="' . esc_attr( $class_name ) . '" aria-label="' . esc_attr__( 'Хлебные крошки', 'design-interera' ) . '">', '</nav>' );
		return;
	}

	$items = array(
		array(
			'title' => __( 'Главная', 'design-interera' ),
			'url'   => home_url( '/' ),
		),
	);

	$current_post = get_queried_object();

	if ( $current_post instanceof WP_Post ) {
		$ancestor_ids = array_reverse( get_post_ancestors( $current_post ) );

		foreach ( $ancestor_ids as $ancestor_id ) {
			$items[] = array(
				'title' => get_the_title( $ancestor_id ),
				'url'   => get_permalink( $ancestor_id ),
			);
		}

		$items[] = array(
			'title' => get_the_title( $current_post ),
			'url'   => '',
		);
	}

	if ( count( $items ) < 2 ) {
		return;
	}
	?>
	<nav class="<?php echo esc_attr( $class_name ); ?>" aria-label="<?php esc_attr_e( 'Хлебные крошки', 'design-interera' ); ?>">
		<ol class="<?php echo esc_attr( $class_name . '-list' ); ?>">
			<?php foreach ( $items as $index => $item ) : ?>
				<li class="<?php echo esc_attr( $class_name . '-item' ); ?>">
					<?php if ( ! empty( $item['url'] ) && $index < count( $items ) - 1 ) : ?>
						<a class="<?php echo esc_attr( $class_name . '-link' ); ?>" href="<?php echo esc_url( $item['url'] ); ?>">
							<?php echo esc_html( $item['title'] ); ?>
						</a>
					<?php else : ?>
						<span class="<?php echo esc_attr( $class_name . '-current' ); ?>">
							<?php echo esc_html( $item['title'] ); ?>
						</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

/**
 * Collapse empty lines for compact hero subtitles.
 *
 * @param string $text Text value.
 * @return string
 */
function design_interera_home_compact_lines( $text ) {
	$text = preg_replace( '/<br\s*\/?>/i', "\n", (string) $text );
	$lines = preg_split( "/\r\n|\r|\n/", $text );

	if ( ! is_array( $lines ) ) {
		return trim( $text );
	}

	$lines = array_filter(
		array_map( 'trim', $lines ),
		static function ( $line ) {
			return '' !== $line;
		}
	);

	return implode( "\n", $lines );
}

/**
 * Render a repeater list of text rows.
 *
 * @param array  $items      Repeater rows.
 * @param string $class_name BEM block class.
 * @param string $field_name Row field name.
 */
function design_interera_home_the_text_list( $items, $class_name, $field_name = 'text' ) {
	if ( ! is_array( $items ) || ! $items ) {
		return;
	}

	$list_items = array();

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) || empty( $item[ $field_name ] ) || ! design_interera_home_has_value( $item[ $field_name ] ) ) {
			continue;
		}

		$list_items[] = $item[ $field_name ];
	}

	if ( ! $list_items ) {
		return;
	}
	?>
	<ul class="<?php echo esc_attr( $class_name ); ?>">
		<?php foreach ( $list_items as $item_text ) : ?>
			<li class="<?php echo esc_attr( $class_name . '-item' ); ?>"><?php echo design_interera_home_format_text( $item_text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Render a repeater list with optional client-side collapse.
 *
 * @param array  $items       Repeater rows.
 * @param string $class_name  BEM block class.
 * @param string $field_name  Row field name.
 * @param int    $limit       Visible items limit.
 */
function design_interera_home_the_limited_text_list( $items, $class_name, $field_name = 'text', $limit = 5 ) {
	if ( ! is_array( $items ) || ! $items ) {
		return;
	}

	$list_items = array();

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) || empty( $item[ $field_name ] ) || ! design_interera_home_has_value( $item[ $field_name ] ) ) {
			continue;
		}

		$list_items[] = $item[ $field_name ];
	}

	if ( ! $list_items ) {
		return;
	}

	$has_toggle = count( $list_items ) > $limit;
	?>
	<ul class="<?php echo esc_attr( $class_name ); ?>"<?php echo $has_toggle ? ' data-tariffs-limited-list data-visible-limit="' . esc_attr( (string) $limit ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php foreach ( $list_items as $item_text ) : ?>
			<li class="<?php echo esc_attr( $class_name . '-item' ); ?>"><?php echo design_interera_home_format_text( $item_text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $has_toggle ) : ?>
		<button class="tariffs__features-more" type="button" data-tariffs-list-toggle hidden aria-expanded="false">
			<span class="tariffs__features-more-text" data-show-text="<?php echo esc_attr_x( 'Смотреть все пункты', 'tariffs list toggle', 'design-interera' ); ?>" data-hide-text="<?php echo esc_attr_x( 'Свернуть', 'tariffs list toggle', 'design-interera' ); ?>"><?php echo esc_html_x( 'Смотреть все пункты', 'tariffs list toggle', 'design-interera' ); ?></span>
		</button>
	<?php endif; ?>
	<?php
}

/**
 * Render plain text lines as a BEM list.
 *
 * @param string $text       Text with line breaks.
 * @param string $class_name BEM block class.
 */
function design_interera_home_the_lines_list( $text, $class_name ) {
	$text = trim( (string) $text );

	if ( '' === $text ) {
		return;
	}

	$text  = preg_replace( '/<br\s*\/?>/i', "\n", $text );
	$lines = preg_split( "/\r\n|\r|\n/", $text );

	if ( ! is_array( $lines ) ) {
		return;
	}

	$lines = array_filter(
		array_map( 'trim', $lines ),
		static function ( $line ) {
			return '' !== $line;
		}
	);

	if ( ! $lines ) {
		return;
	}
	?>
	<ul class="<?php echo esc_attr( $class_name ); ?>">
		<?php foreach ( $lines as $line ) : ?>
			<li class="<?php echo esc_attr( $class_name . '-item' ); ?>"><?php echo design_interera_home_format_text( $line, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Render a local ACF link.
 *
 * @param mixed  $link       ACF link or URL.
 * @param string $text       Link text.
 * @param string $class_name CSS class.
 */
function design_interera_home_the_link( $link, $text, $class_name ) {
	$url = design_interera_get_link_url( $link );

	if ( ! $url || ! design_interera_home_has_value( $text ) ) {
		return;
	}

	$target = design_interera_get_link_target( $link );
	?>
	<a
		class="<?php echo esc_attr( $class_name ); ?>"
		href="<?php echo esc_url( $url ); ?>"
		<?php if ( $target ) : ?>
			target="<?php echo esc_attr( $target ); ?>"
			rel="noopener"
		<?php endif; ?>
	>
		<?php echo esc_html( $text ); ?>
	</a>
	<?php
}
