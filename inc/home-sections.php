<?php
/**
 * Flexible ACF section renderers.
 *
 * @package design-interera
 */

/**
 * Render all home page sections.
 */
function design_interera_render_home_sections() {
	design_interera_render_flexible_sections( 'home_sections', 'page-home' );
}

/**
 * Render flexible page sections.
 *
 * @param string       $field_name Flexible content field name.
 * @param string       $page_class Unique page class.
 * @param int|string   $post_id    Optional post ID or ACF options identifier.
 */
function design_interera_render_flexible_sections( $field_name = 'page_sections', $page_class = '', $post_id = false ) {
	if ( ! function_exists( 'get_field' ) ) {
		return;
	}

	$sections = get_field( $field_name, $post_id );

	if ( ! is_array( $sections ) || ! $sections ) {
		return;
	}

	$page_class = $page_class ? sanitize_html_class( $page_class ) : design_interera_get_flexible_page_class();

	foreach ( $sections as $section ) {
		design_interera_render_flexible_section( $section, $page_class );
	}
}

/**
 * Get page class for generic flexible pages.
 *
 * @return string
 */
function design_interera_get_flexible_page_class() {
	if ( is_front_page() ) {
		return 'page-home';
	}

	$queried_object = get_queried_object();

	if ( $queried_object instanceof WP_Post && ! empty( $queried_object->post_name ) ) {
		return 'page-' . sanitize_html_class( $queried_object->post_name );
	}

	return 'page-generic';
}

/**
 * Map page-specific ACF layout names to shared renderers.
 *
 * @param string $layout Layout name.
 * @return string
 */
function design_interera_get_flexible_layout_base( $layout ) {
	$aliases = array(
		'anchor_tabs'             => 'anchor_tabs',
		'object_examples'         => 'objects',
		'portfolio_objects'       => 'objects',
		'project_budget_examples' => 'objects',
		'suitable_objects'        => 'cards_grid',
		'designer_value_cards'    => 'cards_grid',
		'designer_work_scope'     => 'cards_grid',
		'process_after_finish'    => 'cards_grid',
		'project_includes'        => 'benefits',
		'cost_factors'            => 'benefits',
		'specialist_directions'   => 'benefits',
		'completion_result'       => 'completion_result',
		'designers_team'          => 'people',
		'design_project_steps'    => 'steps',
		'service_steps'           => 'steps',
		'design_tariffs'          => 'tariffs',
		'project_cost_packages'   => 'tariffs',
		'service_cost_packages'   => 'tariffs',
		'interior_cost_packages'  => 'tariffs',
		'portfolio_cost_packages' => 'tariffs',
		'client_reviews'          => 'reviews',
		'all_reviews'             => 'reviews',
		'project_before_after'    => 'before_after',
		'possible_losses'         => 'loss_table',
		'contact_cta'             => 'cta',
		'page_cta'                => 'cta',
		'style_cta'               => 'image_cta',
		'note_block'              => 'seo_accordion',
		'search_queries_block'    => 'seo_accordion',
		'related_queries_block'   => 'seo_accordion',
	);

	return $aliases[ $layout ] ?? $layout;
}

/**
 * Render anchor tabs built from section IDs on the current page.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_anchor_tabs( $section ) {
	if ( array_key_exists( 'show_anchor_tabs', $section ) && empty( $section['show_anchor_tabs'] ) ) {
		return;
	}

	if ( ! function_exists( 'get_field' ) ) {
		return;
	}

	$post_id       = get_queried_object_id();
	$page_sections = $post_id ? get_field( 'page_sections', $post_id ) : array();

	if ( ! is_array( $page_sections ) || ! $page_sections ) {
		$page_sections = $post_id ? get_field( 'article_sections', $post_id ) : array();
	}

	if ( ! is_array( $page_sections ) || ! $page_sections ) {
		return;
	}

	$tabs = array();

	foreach ( $page_sections as $page_section ) {
		if ( ! is_array( $page_section ) || ! empty( $page_section['hide_section'] ) ) {
			continue;
		}

		$layout = $page_section['acf_fc_layout'] ?? '';

		if ( in_array( $layout, array( 'hero', 'anchor_tabs' ), true ) ) {
			continue;
		}

		if ( 'article_sections' === $layout && ! empty( $page_section['items'] ) && is_array( $page_section['items'] ) ) {
			foreach ( $page_section['items'] as $item ) {
				if ( ! design_interera_home_has_value( $item['anchor_id'] ?? '' ) || ! design_interera_home_has_value( $item['title'] ?? '' ) ) {
					continue;
				}

				$tabs[] = array(
					'id'   => sanitize_title( $item['anchor_id'] ),
					'text' => $item['title'],
				);
			}

			continue;
		}

		if ( ! design_interera_home_has_value( $page_section['section_id'] ?? '' ) || ! design_interera_home_has_value( $page_section['anchor_text'] ?? '' ) ) {
			continue;
		}

		$tabs[] = array(
			'id'   => sanitize_title( $page_section['section_id'] ),
			'text' => $page_section['anchor_text'],
		);
	}

	if ( ! $tabs ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'div', 'anchor-tabs__title', $section['title'] ?? '', false ); ?>
	<nav class="anchor-tabs__nav" aria-label="<?php esc_attr_e( 'Навигация по разделам страницы', 'design-interera' ); ?>">
		<?php foreach ( $tabs as $tab ) : ?>
			<a class="anchor-tabs__link" href="#<?php echo esc_attr( $tab['id'] ); ?>">
				<?php echo esc_html( $tab['text'] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/**
 * Render one flexible section.
 *
 * @param array  $section    ACF flexible content layout data.
 * @param string $page_class Unique page class.
 */
function design_interera_render_flexible_section( $section, $page_class = '' ) {
	if ( ! is_array( $section ) || ! empty( $section['hide_section'] ) || empty( $section['acf_fc_layout'] ) ) {
		return;
	}

	$section = design_interera_maybe_apply_home_section_source( $section );

	if ( 'contact_cta' === ( $section['acf_fc_layout'] ?? '' ) && 'banner' === ( $section['view_type'] ?? '' ) ) {
		$section['acf_fc_layout'] = 'page_cta';
	}

	$layout            = sanitize_html_class( $section['acf_fc_layout'] );
	$base_layout       = design_interera_get_flexible_layout_base( $layout );
	$layout_class      = str_replace( '_', '-', $layout );
	$base_layout_class = str_replace( '_', '-', $base_layout );
	$callback          = 'design_interera_render_home_' . $base_layout;

	if (
		'hero' === $layout
		&& ! is_front_page()
		&& ! ( function_exists( 'design_interera_is_home_sections_page' ) && design_interera_is_home_sections_page() )
		&& 'cover' !== ( $section['variant'] ?? '' )
	) {
		$section['variant'] = 'cover';
	}

	if ( ! function_exists( $callback ) ) {
		return;
	}

	ob_start();
	$callback( $section );
	$content = trim( ob_get_clean() );

	if ( '' === $content ) {
		return;
	}

	$classes = array( $layout_class );
	$is_numbered_section = in_array( $base_layout, array( 'benefits', 'steps' ), true );

	if ( $is_numbered_section ) {
		$classes[] = 'numbered-section';
	}

	if ( $base_layout !== $layout ) {
		$classes[] = sanitize_html_class( $base_layout_class );
	}

	if ( $page_class ) {
		$classes[] = sanitize_html_class( $page_class );
	}

	if ( 'hero' === $layout && ! empty( $section['variant'] ) ) {
		$hero_variant_class = 'scroll_video' === $section['variant'] ? 'video-entry' : $section['variant'];
		$classes[]          = 'hero--' . sanitize_html_class( $hero_variant_class );
	}

	if ( 'hero' === $layout && 'cover' === ( $section['variant'] ?? '' ) && empty( $section['background_image'] ) && ! empty( $section['designer_image'] ) ) {
		$classes[] = 'hero--article-media';
	}

	foreach ( array( 'display_type', 'view_type' ) as $modifier_field ) {
		if ( ! empty( $section[ $modifier_field ] ) ) {
			$classes[] = $layout_class . '--' . sanitize_html_class( $section[ $modifier_field ] );
		}
	}

	if ( ! empty( $section['section_class'] ) ) {
		$extra_classes = preg_split( '/\s+/', (string) $section['section_class'] );

		foreach ( $extra_classes as $extra_class ) {
			$extra_class = sanitize_html_class( $extra_class );

			if ( $extra_class ) {
				$classes[] = $extra_class;
			}
		}
	}
	?>
	<section
		class="<?php echo esc_attr( implode( ' ', array_unique( $classes ) ) ); ?>"
		<?php if ( ! empty( $section['section_id'] ) ) : ?>
			id="<?php echo esc_attr( sanitize_title( $section['section_id'] ) ); ?>"
		<?php endif; ?>
	>
		<div class="container">
			<?php if ( 'all_reviews' === $layout && 'page-reviews' === $page_class ) : ?>
				<?php design_interera_home_the_breadcrumbs(); ?>
			<?php endif; ?>
			<?php
			$wrapper_classes = array( $layout_class . '__wrapper' );

			if ( $base_layout !== $layout ) {
				$wrapper_classes[] = $base_layout_class . '__wrapper';
			}

			if ( $is_numbered_section ) {
				$wrapper_classes[] = 'numbered-section__wrapper';
			}
			?>
			<div class="<?php echo esc_attr( implode( ' ', array_unique( $wrapper_classes ) ) ); ?>">
				<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Apply external section data for flexible page sections.
 *
 * Local sections can override only safe display fields while reusing content
 * from the front page or another selected page.
 *
 * @param array $section Local section data.
 * @return array
 */
function design_interera_maybe_apply_home_section_source( $section ) {
	if ( ! is_array( $section ) || empty( $section['acf_fc_layout'] ) ) {
		return $section;
	}

	$layout      = sanitize_html_class( $section['acf_fc_layout'] );
	$seo_layouts = array( 'note_block', 'search_queries_block', 'related_queries_block' );
	$source_mode = $section['source_mode'] ?? '';

	if ( ! in_array( $source_mode, array( 'home', 'page' ), true ) ) {
		$should_use_seo_fallback = in_array( $layout, $seo_layouts, true )
			&& 'own' !== $source_mode
			&& empty( $section['items'] );

		if ( ! $should_use_seo_fallback ) {
			return $section;
		}

		$source_mode = 'home';
	}

	if ( ! in_array( $source_mode, array( 'home', 'page' ), true ) ) {
		return $section;
	}

	if ( 'hero' === ( $section['acf_fc_layout'] ?? '' ) && ! is_front_page() ) {
		return $section;
	}

	$source_id     = $section['source_section_id'] ?? ( $section['source_home_section_id'] ?? '' );
	$source_layout = in_array( $layout, $seo_layouts, true )
		? $layout
		: design_interera_get_flexible_layout_base( $layout );
	$source_layouts = array( $layout, $source_layout );

	if ( in_array( $layout, array( 'project_cost_packages', 'portfolio_cost_packages', 'service_cost_packages', 'interior_cost_packages' ), true ) ) {
		$source_layouts = array(
			$layout,
			'project_cost_packages',
			'portfolio_cost_packages',
			'service_cost_packages',
			'interior_cost_packages',
			$source_layout,
		);
	}

	if ( 'page' === $source_mode ) {
		$source_page_id = isset( $section['source_page_id'] ) ? (int) $section['source_page_id'] : 0;
		$source_section = $source_page_id
			? design_interera_find_page_section_source( $source_page_id, $source_layouts, $source_id )
			: array();
	} else {
		$source_section = design_interera_find_home_section_source( $source_layout, $source_id );
	}

	if ( ! $source_section ) {
		return $section;
	}

	$merged = $source_section;
	$merged['acf_fc_layout'] = $section['acf_fc_layout'];

	foreach ( array( 'admin_title', 'section_id', 'section_class', 'display_type', 'view_type', 'title', 'subtitle', 'text', 'eyebrow', 'features', 'form', 'background_image', 'side_image', 'button_id', 'button_text', 'secondary_button_id', 'secondary_button_text' ) as $override_key ) {
		if ( array_key_exists( $override_key, $section ) && design_interera_home_has_value( $section[ $override_key ] ) ) {
			$merged[ $override_key ] = $section[ $override_key ];
		}
	}

	$merged['source_mode']            = $section['source_mode'] ?? '';
	$merged['source_home_section_id'] = $section['source_home_section_id'] ?? '';
	$merged['source_section_id']      = $section['source_section_id'] ?? '';
	$merged['source_page_id']         = $section['source_page_id'] ?? '';

	return $merged;
}

/**
 * Find a matching source section on the front page.
 *
 * @param string $layout_name Layout name.
 * @param string $source_id   Optional section_id or admin_title.
 * @return array
 */
function design_interera_find_home_section_source( $layout_name, $source_id = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return array();
	}

	$front_page_id = (int) get_option( 'page_on_front' );

	if ( ! $front_page_id ) {
		return array();
	}

	$home_sections = get_field( 'home_sections', $front_page_id );

	if ( ! is_array( $home_sections ) || ! $home_sections ) {
		return array();
	}

	$source_id      = trim( (string) $source_id );
	$source_id_key  = sanitize_title( $source_id );
	$fallback_match = array();

	foreach ( $home_sections as $home_section ) {
		if ( ! is_array( $home_section ) || ( $home_section['acf_fc_layout'] ?? '' ) !== $layout_name ) {
			continue;
		}

		if ( ! $fallback_match ) {
			$fallback_match = $home_section;
		}

		if ( '' === $source_id ) {
			continue;
		}

		$section_keys = array_filter(
			array(
				$home_section['section_id'] ?? '',
				$home_section['admin_title'] ?? '',
				sanitize_title( $home_section['section_id'] ?? '' ),
				sanitize_title( $home_section['admin_title'] ?? '' ),
			)
		);

		if ( in_array( $source_id, $section_keys, true ) || in_array( $source_id_key, $section_keys, true ) ) {
			return $home_section;
		}
	}

	return $fallback_match;
}

/**
 * Find a matching source section on a selected page.
 *
 * @param int          $page_id      Source page ID.
 * @param string|array $layout_names Layout names to match.
 * @param string       $source_id    Optional section_id, admin_title, or layout name.
 * @return array
 */
function design_interera_find_page_section_source( $page_id, $layout_names, $source_id = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return array();
	}

	$page_id = absint( $page_id );

	if ( ! $page_id ) {
		return array();
	}

	$page_sections = get_field( 'page_sections', $page_id );

	if ( ! is_array( $page_sections ) || ! $page_sections ) {
		return array();
	}

	$layout_names = array_filter( array_unique( array_map( 'sanitize_key', (array) $layout_names ) ) );
	$source_id    = trim( (string) $source_id );
	$source_key   = sanitize_title( $source_id );
	$fallback     = array();
	$base_fallback = array();

	foreach ( $page_sections as $page_section ) {
		if ( ! is_array( $page_section ) ) {
			continue;
		}

		$page_layout      = sanitize_key( $page_section['acf_fc_layout'] ?? '' );
		$page_layout_base = design_interera_get_flexible_layout_base( $page_layout );
		$is_layout_match = in_array( $page_layout, $layout_names, true );
		$is_base_match   = in_array( $page_layout_base, $layout_names, true );

		if ( $layout_names && ! $is_layout_match && ! $is_base_match ) {
			continue;
		}

		if ( ! $fallback && $is_layout_match ) {
			$fallback = $page_section;
		}

		if ( ! $base_fallback && ! $is_layout_match && $is_base_match ) {
			$base_fallback = $page_section;
		}

		if ( '' === $source_id ) {
			continue;
		}

		$section_keys = array_filter(
			array(
				$page_layout,
				$page_layout_base,
				$page_section['section_id'] ?? '',
				$page_section['admin_title'] ?? '',
				sanitize_title( $page_layout ),
				sanitize_title( $page_layout_base ),
				sanitize_title( $page_section['section_id'] ?? '' ),
				sanitize_title( $page_section['admin_title'] ?? '' ),
			)
		);

		if ( in_array( $source_id, $section_keys, true ) || in_array( $source_key, $section_keys, true ) ) {
			return $page_section;
		}
	}

	return $fallback ? $fallback : $base_fallback;
}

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

/**
 * Get a rating source from global settings by source_id.
 *
 * @param string $source_id Rating source slug.
 * @return array
 */
function design_interera_home_get_rating_source( $source_id ) {
	$source_id = sanitize_key( $source_id );
	$sources   = design_interera_get_option( 'rating_sources', array() );

	if ( ! $source_id || ! is_array( $sources ) ) {
		return array();
	}

	foreach ( $sources as $source ) {
		if ( ! is_array( $source ) || empty( $source['source_id'] ) ) {
			continue;
		}

		if ( $source_id === sanitize_key( $source['source_id'] ) && ( ! isset( $source['is_active'] ) || $source['is_active'] ) ) {
			return $source;
		}
	}

	return array();
}

/**
 * Render a rating source.
 *
 * @param array  $rating     Rating source data.
 * @param string $class_name CSS class.
 */
function design_interera_home_the_rating( $rating, $class_name ) {
	if ( ! is_array( $rating ) || ! design_interera_home_has_value( $rating ) ) {
		return;
	}

	$url = ! empty( $rating['link'] ) ? (string) $rating['link'] : '';
	$tag = $url ? 'a' : 'div';
	?>
	<<?php echo tag_escape( $tag ); ?>
		class="<?php echo esc_attr( $class_name ); ?>"
		<?php if ( $url ) : ?>
			href="<?php echo esc_url( $url ); ?>"
		<?php endif; ?>
	>
		<?php
		if ( ! empty( $rating['icon'] ) ) {
			design_interera_the_image(
				$rating['icon'],
				'thumbnail',
				array(
					'class' => $class_name . '-icon',
					'alt'   => '',
				)
			);
		}
		?>
		<?php design_interera_home_the_text( 'span', $class_name . '-value', $rating['rating'] ?? '', false ); ?>
		<?php design_interera_home_the_text( 'span', $class_name . '-reviews', $rating['reviews_count'] ?? '', false ); ?>
	</<?php echo tag_escape( $tag ); ?>>
	<?php
}

/**
 * Get global reviews data from ACF options.
 *
 * @return array
 */
function design_interera_home_get_global_reviews() {
	$reviews = array(
		'count_text'   => design_interera_get_option( 'global_reviews_count_text' ),
		'rating_value' => design_interera_get_option( 'global_reviews_rating_value' ),
		'stars'        => design_interera_get_option( 'global_reviews_stars' ),
		'badge_text'   => design_interera_get_option( 'global_reviews_badge_text' ),
		'avatars'      => design_interera_get_option( 'global_reviews_avatars', array() ),
	);

	return design_interera_home_has_value( $reviews ) ? $reviews : array();
}

/**
 * Render global reviews badge.
 *
 * @param array  $reviews    Global reviews data.
 * @param string $class_name CSS class.
 */
function design_interera_home_the_global_reviews( $reviews, $class_name ) {
	if ( ! is_array( $reviews ) || ! design_interera_home_has_value( $reviews ) ) {
		return;
	}

	$stars_count = isset( $reviews['stars'] ) ? (float) $reviews['stars'] : 0;
	$stars_count = max( 0, min( 5, (int) round( $stars_count ) ) );
	$avatars     = ! empty( $reviews['avatars'] ) && is_array( $reviews['avatars'] ) ? $reviews['avatars'] : array();
	$star_svg    = '<svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M7.49963 12.5662L3.86408 14.8593C3.70348 14.9664 3.53557 15.0122 3.36036 14.9969C3.18515 14.9816 3.03185 14.9205 2.90044 14.8135C2.76904 14.7065 2.66683 14.5729 2.59383 14.4126C2.52083 14.2524 2.50623 14.0727 2.55003 13.8733L3.51367 9.53933L0.294239 6.62708C0.148233 6.4895 0.0571255 6.33265 0.020916 6.15654C-0.0152934 5.98043 -0.00448903 5.8086 0.0533293 5.64105C0.111148 5.4735 0.198751 5.33591 0.31614 5.22829C0.433528 5.12066 0.594135 5.05187 0.797959 5.02191L5.04673 4.63208L6.68929 0.550346C6.7623 0.366898 6.8756 0.229311 7.0292 0.137586C7.18279 0.045862 7.3396 0 7.49963 0C7.65965 0 7.81646 0.045862 7.97006 0.137586C8.12366 0.229311 8.23696 0.366898 8.30996 0.550346L9.95252 4.63208L14.2013 5.02191C14.4057 5.05248 14.5663 5.12128 14.6831 5.22829C14.7999 5.3353 14.8875 5.47289 14.9459 5.64105C15.0043 5.80921 15.0154 5.98135 14.9792 6.15746C14.943 6.33357 14.8516 6.49011 14.705 6.62708L11.4856 9.53933L12.4492 13.8733C12.493 14.072 12.4784 14.2518 12.4054 14.4126C12.3324 14.5735 12.2302 14.7071 12.0988 14.8135C11.9674 14.9199 11.8141 14.981 11.6389 14.9969C11.4637 15.0128 11.2958 14.967 11.1352 14.8593L7.49963 12.5662Z" fill="#FFCC00" /></svg>';
	?>
	<div class="<?php echo esc_attr( $class_name ); ?>">
		<div class="<?php echo esc_attr( $class_name . '-summary' ); ?>">
			<?php design_interera_home_the_text( 'span', $class_name . '-count', $reviews['count_text'] ?? '', false ); ?>
			<?php if ( $stars_count ) : ?>
				<span class="<?php echo esc_attr( $class_name . '-stars' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Рейтинг %s из 5', 'design-interera' ), $stars_count ) ); ?>">
					<?php echo str_repeat( $star_svg, $stars_count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			<?php endif; ?>
		</div>

		<div class="<?php echo esc_attr( $class_name . '-meta' ); ?>">
			<?php design_interera_home_the_text( 'span', $class_name . '-value', $reviews['rating_value'] ?? '', false ); ?>

			<?php if ( $avatars ) : ?>
				<div class="<?php echo esc_attr( $class_name . '-avatars' ); ?>">
					<?php foreach ( $avatars as $avatar ) : ?>
						<?php if ( ! empty( $avatar['photo'] ) ) : ?>
							<?php design_interera_the_image( $avatar['photo'], 'thumbnail', array( 'class' => $class_name . '-avatar' ) ); ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php design_interera_home_the_text( 'span', $class_name . '-badge', $reviews['badge_text'] ?? '', false ); ?>
		</div>
	</div>
	<?php
}

/**
 * Render a global button by id.
 *
 * @param string $button_id     Button ID.
 * @param string $fallback_text Optional text override.
 * @param string $class_name    CSS class.
 */
function design_interera_home_the_button( $button_id, $fallback_text, $class_name ) {
	if ( ! $button_id ) {
		return;
	}

	design_interera_the_global_button( $button_id, $fallback_text, $class_name );
}

/**
 * Get object posts for a home objects section.
 *
 * @param array $section Section data.
 * @return WP_Post[]
 */
function design_interera_home_get_objects( $section ) {
	$source   = $section['source'] ?? 'manual';
	$show_all = 'portfolio_objects' === ( $section['acf_fc_layout'] ?? '' );
	$count    = isset( $section['count'] ) ? absint( $section['count'] ) : 6;
	$count    = $show_all ? -1 : ( $count ? $count : 6 );

	if ( 'manual' === $source && ! empty( $section['objects'] ) && is_array( $section['objects'] ) ) {
		$object_ids = array_filter( array_map( 'absint', $section['objects'] ) );
		if ( ! $show_all ) {
			$object_ids = array_slice( $object_ids, 0, $count );
		}

		if ( ! $object_ids ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => 'design_object',
				'post_status'    => 'publish',
				'post__in'       => $object_ids,
				'orderby'        => 'post__in',
				'posts_per_page' => $count,
				'no_found_rows'  => true,
			)
		);
	}

	$args = array(
		'post_type'      => 'design_object',
		'post_status'    => 'publish',
		'posts_per_page' => $count,
		'orderby'        => 'random' === $source ? 'rand' : 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	);

	if ( ! empty( $section['object_type'] ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'design_object_type',
				'field'    => 'term_id',
				'terms'    => array( absint( $section['object_type'] ) ),
			),
		);
	}

	return get_posts( $args );
}

/**
 * Get object type label.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function design_interera_home_get_object_type_label( $post_id ) {
	$terms = get_the_terms( $post_id, 'design_object_type' );

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}

	return $terms[0]->name;
}

/**
 * Render a design object card.
 *
 * @param WP_Post $object    Post object.
 * @param bool    $is_hidden Whether the card is initially hidden.
 */
function design_interera_home_the_object_card( $object, $is_hidden = false ) {
	if ( ! $object instanceof WP_Post ) {
		return;
	}

	$post_id         = $object->ID;
	$card_image      = function_exists( 'get_field' ) ? get_field( 'object_card_image', $post_id ) : 0;
	$hero_image      = function_exists( 'get_field' ) ? get_field( 'object_hero_image', $post_id ) : 0;
	$image_id        = $card_image ? $card_image : ( $hero_image ? $hero_image : get_post_thumbnail_id( $post_id ) );
	$badge           = function_exists( 'get_field' ) ? get_field( 'object_card_badge', $post_id ) : '';
	$card_text       = function_exists( 'get_field' ) ? get_field( 'object_card_text', $post_id ) : '';
	$area            = function_exists( 'get_field' ) ? get_field( 'object_area', $post_id ) : '';
	$budget          = function_exists( 'get_field' ) ? get_field( 'object_repair_budget', $post_id ) : '';
	$design_duration = function_exists( 'get_field' ) ? get_field( 'object_design_duration', $post_id ) : '';
	$object_type     = design_interera_home_get_object_type_label( $post_id );
	$permalink       = get_permalink( $post_id );
	?>
	<article class="objects__item<?php echo $is_hidden ? ' objects__item--hidden' : ''; ?>"<?php echo $is_hidden ? ' hidden' : ''; ?>>
		<?php if ( $image_id ) : ?>
			<a class="objects__image" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( get_the_title( $post_id ) ); ?>">
				<?php design_interera_the_image( $image_id, 'medium_large', array( 'class' => 'objects__img' ) ); ?>
			</a>
		<?php endif; ?>

		<div class="objects__content">
			<?php design_interera_home_the_text( 'span', 'objects__badge', $badge, false ); ?>

			<h3 class="objects__item-title">
				<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
			</h3>

			<?php design_interera_home_the_text( 'div', 'objects__text', $card_text ); ?>

			<?php if ( design_interera_home_has_value( $object_type ) || design_interera_home_has_value( $area ) || design_interera_home_has_value( $budget ) || design_interera_home_has_value( $design_duration ) ) : ?>
				<dl class="objects__meta">
					<?php if ( design_interera_home_has_value( $object_type ) ) : ?>
						<div class="objects__meta-item">
							<dt><?php esc_html_e( 'Тип объекта', 'design-interera' ); ?></dt>
							<dd><?php echo esc_html( $object_type ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( design_interera_home_has_value( $area ) ) : ?>
						<div class="objects__meta-item">
							<dt><?php esc_html_e( 'Площадь', 'design-interera' ); ?></dt>
							<dd><?php echo esc_html( $area ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( design_interera_home_has_value( $budget ) ) : ?>
						<div class="objects__meta-item">
							<dt><?php esc_html_e( 'Ремонт:', 'design-interera' ); ?></dt>
							<dd><?php echo esc_html( $budget ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( design_interera_home_has_value( $design_duration ) ) : ?>
						<div class="objects__meta-item">
							<dt><?php esc_html_e( 'Проектирование', 'design-interera' ); ?></dt>
							<dd><?php echo esc_html( $design_duration ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
			<?php endif; ?>

			<a class="objects__link" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php esc_attr_e( 'Смотреть проект', 'design-interera' ); ?>">
	<svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
		<path d="M1 6H11M6 11L11 6L6 1" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
	</svg>
</a>
		</div>
	</article>
	<?php
}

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

/**
 * Render benefits section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_benefits( $section ) {
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'number', 'title', 'text', 'icon', 'value', 'caption', 'list' ) );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="benefits__content numbered-section__content">
			<?php design_interera_home_the_text( 'h2', 'benefits__title numbered-section__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'benefits__text numbered-section__intro', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'benefits__button numbered-section__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="benefits__items numbered-section__items">
			<?php foreach ( $items as $item ) : ?>
				<?php $has_item_heading = design_interera_home_has_value( $item['number'] ?? '' ) || design_interera_home_has_value( $item['title'] ?? '' ); ?>
				<div class="benefits__item numbered-section__item">
					<?php if ( ! empty( $item['icon'] ) ) : ?>
						<div class="benefits__icon">
							<?php design_interera_the_image( $item['icon'], 'thumbnail', array( 'class' => 'benefits__icon-img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php if ( $has_item_heading ) : ?>
						<div class="numbered-section__item-heading">
							<?php design_interera_home_the_text( 'span', 'benefits__number numbered-section__number', $item['number'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'strong', 'benefits__value', $item['value'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'h3', 'benefits__item-title numbered-section__item-title', $item['title'] ?? '' ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! $has_item_heading ) : ?>
						<?php design_interera_home_the_text( 'strong', 'benefits__value', $item['value'] ?? '', false ); ?>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'div', 'benefits__item-text numbered-section__item-text', $item['text'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'benefits__caption', $item['caption'] ?? '' ); ?>
					<?php if ( design_interera_home_has_value( $item['list'] ?? '' ) ) : ?>
						<div class="benefits__list">
							<?php echo design_interera_home_format_text( $item['list'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render cards grid section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_cards_grid( $section ) {
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'eyebrow', 'title', 'text', 'list_layout', 'list_items', 'image', 'icon', 'link', 'button_text', 'item_class' ) );

	if ( ! $has_intro && ! $items ) {
		return;
	}

	$items_classes = array( 'cards-grid__items' );

	if ( ! empty( $section['columns'] ) ) {
		$items_classes[] = 'cards-grid__items--columns-' . sanitize_html_class( $section['columns'] );
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="cards-grid__content">
			<?php if ( 'designer_value_cards' === ( $section['acf_fc_layout'] ?? '' ) ) : ?>
				<?php design_interera_home_the_designer_value_cards_title( $section['title'] ?? '' ); ?>
			<?php else : ?>
				<?php design_interera_home_the_text( 'h2', 'cards-grid__title', $section['title'] ?? '' ); ?>
			<?php endif; ?>
			<?php design_interera_home_the_text( 'div', 'cards-grid__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'cards-grid__text', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'cards-grid__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="<?php echo esc_attr( implode( ' ', $items_classes ) ); ?>">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$item_classes = array( 'cards-grid__item' );

				if ( ! empty( $item['item_class'] ) ) {
					$item_classes[] = sanitize_html_class( $item['item_class'] );
				}
				?>
				<article class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>">
					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="cards-grid__image">
							<?php design_interera_the_image( $item['image'], 'medium_large', array( 'class' => 'cards-grid__img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $item['icon'] ) ) : ?>
						<div class="cards-grid__icon">
							<?php design_interera_the_image( $item['icon'], 'thumbnail', array( 'class' => 'cards-grid__icon-img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'span', 'cards-grid__eyebrow', $item['eyebrow'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'h3', 'cards-grid__item-title', $item['title'] ?? '' ); ?>
					<?php
					$list_items = design_interera_home_filter_rows( $item['list_items'] ?? array(), array( 'text' ) );
					$list_layout = ! empty( $item['list_layout'] ) ? sanitize_html_class( $item['list_layout'] ) : 'column';
					?>
					<?php if ( $list_items ) : ?>
						<ul class="<?php echo esc_attr( 'cards-grid__item-list cards-grid__item-list--' . $list_layout ); ?>">
							<?php foreach ( $list_items as $list_item ) : ?>
								<li class="cards-grid__item-list-item"><?php echo design_interera_home_format_text( $list_item['text'] ?? '', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<?php design_interera_home_the_text( 'div', 'cards-grid__item-text', $item['text'] ?? '' ); ?>
					<?php endif; ?>
					<?php design_interera_home_the_link( $item['link'] ?? '', design_interera_home_has_value( $item['button_text'] ?? '' ) ? $item['button_text'] : ( is_array( $item['link'] ?? '' ) && ! empty( $item['link']['title'] ) ? $item['link']['title'] : __( 'Подробнее', 'design-interera' ) ), 'cards-grid__link' ); ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render before-after points list.
 *
 * @param string $title List title.
 * @param array  $items Repeater rows.
 * @param string $type  List type.
 */
function design_interera_home_the_before_after_points( $title, $items, $type ) {
	$items = design_interera_home_filter_rows( $items, array( 'text' ) );

	if ( ! $items ) {
		return;
	}

	$type = sanitize_html_class( $type );
	?>
	<div class="<?php echo esc_attr( 'before-after__points before-after__points--' . $type ); ?>">
		<?php design_interera_home_the_text( 'h4', 'before-after__points-title', $title, false ); ?>

		<?php if ( $items ) : ?>
			<ul class="before-after__points-list">
				<?php foreach ( $items as $item ) : ?>
					<li class="before-after__points-item">
						<?php echo design_interera_home_format_text( $item['text'] ?? '', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render before-after section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_before_after( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'before_image', 'after_image', 'text', 'before_list_title', 'before_list', 'after_list_title', 'after_list', 'button_id', 'button_text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'before-after__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<div class="before-after__items">
			<?php foreach ( $items as $item ) : ?>
				<article class="before-after__item">
					<?php
					$before_list = design_interera_home_filter_rows( $item['before_list'] ?? array(), array( 'text' ) );
					$after_list  = design_interera_home_filter_rows( $item['after_list'] ?? array(), array( 'text' ) );
					$has_aside   = design_interera_home_has_value( $item['title'] ?? '' )
						|| design_interera_home_has_value( $item['text'] ?? '' )
						|| $before_list
						|| $after_list
						|| ! empty( $item['button_id'] );
					?>

					<?php if ( $has_aside ) : ?>
						<div class="before-after__aside">
							<?php design_interera_home_the_text( 'h3', 'before-after__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_before_after_points( $item['before_list_title'] ?? '', $before_list, 'before' ); ?>
							<?php design_interera_home_the_before_after_points( $item['after_list_title'] ?? '', $after_list, 'after' ); ?>
							<?php design_interera_home_the_text( 'div', 'before-after__text', $item['text'] ?? '' ); ?>
							<?php design_interera_home_the_button( $item['button_id'] ?? '', $item['button_text'] ?? '', 'before-after__button button' ); ?>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $item['before_image'] ) && ! empty( $item['after_image'] ) ) : ?>
						<div class="before-after__images">
							<div class="before-after__compare" style="--before-after-position: 50%;">
								<div class="before-after__image before-after__image--after">
									<?php design_interera_the_image( $item['after_image'], 'large', array( 'class' => 'before-after__img' ) ); ?>
								</div>
								<div class="before-after__image before-after__image--before">
									<?php design_interera_the_image( $item['before_image'], 'large', array( 'class' => 'before-after__img' ) ); ?>
								</div>
								<div class="before-after__divider" aria-hidden="true">
									<span class="before-after__handle"></span>
								</div>
								<input class="before-after__range" type="range" min="0" max="100" value="50" autocomplete="off" aria-label="<?php esc_attr_e( 'Сравнить до и после', 'design-interera' ); ?>">
							</div>
						</div>
					<?php elseif ( ! empty( $item['before_image'] ) || ! empty( $item['after_image'] ) ) : ?>
						<div class="before-after__images">
							<div class="before-after__image">
								<?php design_interera_the_image( ! empty( $item['after_image'] ) ? $item['after_image'] : $item['before_image'], 'large', array( 'class' => 'before-after__img' ) ); ?>
							</div>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render people section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_people( $section ) {
	$has_intro = design_interera_home_has_value( $section['pretitle'] ?? '' ) || design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['description'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'name', 'position', 'photo', 'experience', 'metrics', 'text', 'button_id', 'button_text' ) );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="people__content">
			<?php design_interera_home_the_text( 'p', 'people__pretitle', $section['pretitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'h2', 'people__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'people__description', $section['description'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'people__text', $section['text'] ?? '' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="people__items">
			<?php foreach ( $items as $item ) : ?>
				<article class="people__item">
					<?php if ( ! empty( $item['photo'] ) ) : ?>
						<div class="people__image">
							<?php design_interera_the_image( $item['photo'], 'medium_large', array( 'class' => 'people__img' ) ); ?>
						</div>
					<?php endif; ?>
					<div class="people__item-content">
						<?php design_interera_home_the_text( 'p', 'people__position', $item['position'] ?? '', false ); ?>
						<?php design_interera_home_the_text( 'h3', 'people__name', $item['name'] ?? '' ); ?>
						<?php design_interera_home_the_button( $item['button_id'] ?? '', $item['button_text'] ?? '', 'people__button button' ); ?>

						<?php $metrics = design_interera_home_filter_rows( $item['metrics'] ?? array(), array( 'label', 'value' ) ); ?>
						<?php if ( $metrics ) : ?>
							<dl class="people__metrics">
								<?php foreach ( $metrics as $metric ) : ?>
									<div class="people__metric">
										<?php design_interera_home_the_text( 'dt', 'people__metric-label', $metric['label'] ?? '', false ); ?>
										<?php design_interera_home_the_text( 'dd', 'people__metric-value', $metric['value'] ?? '', false ); ?>
									</div>
								<?php endforeach; ?>
							</dl>
						<?php else : ?>
							<?php design_interera_home_the_text( 'p', 'people__experience', $item['experience'] ?? '', false ); ?>
						<?php endif; ?>

						<?php design_interera_home_the_text( 'div', 'people__item-text', $item['text'] ?? '' ); ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render steps section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_steps( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'number', 'title', 'text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['subtitle'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && empty( $section['button_id'] ) && empty( $section['secondary_button_id'] ) && ! $items ) {
		return;
	}

	$columns = array(
		array(),
		array(),
	);

	foreach ( $items as $index => $item ) {
		$columns[ $index % 2 ][] = array(
			'index' => $index,
			'item'  => $item,
		);
	}
	?>
	<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] ) || ! empty( $section['secondary_button_id'] ) ) : ?>
		<div class="steps__content numbered-section__content">
			<?php design_interera_home_the_text( 'h2', 'steps__title numbered-section__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'steps__subtitle numbered-section__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'steps__intro-text numbered-section__intro', $section['text'] ?? '' ); ?>
			<?php if ( ! empty( $section['button_id'] ) || ! empty( $section['secondary_button_id'] ) ) : ?>
				<div class="steps__buttons numbered-section__buttons">
					<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'steps__button numbered-section__button button' ); ?>
					<?php design_interera_home_the_button( $section['secondary_button_id'] ?? '', $section['secondary_button_text'] ?? '', 'steps__button steps__button--secondary numbered-section__button button' ); ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="steps__items numbered-section__items">
			<?php foreach ( $columns as $column_items ) : ?>
				<?php if ( $column_items ) : ?>
					<div class="steps__column numbered-section__column">
						<?php foreach ( $column_items as $column_item ) : ?>
							<?php
							$index     = $column_item['index'];
							$item      = $column_item['item'];
							$has_text  = design_interera_home_has_value( $item['text'] ?? '' );
							$has_heading = design_interera_home_has_value( $item['number'] ?? '' ) || design_interera_home_has_value( $item['title'] ?? '' );
							$text_id   = $has_text ? wp_unique_id( 'steps-text-' ) : '';
							?>
							<div class="steps__item numbered-section__item" style="--steps-item-order: <?php echo esc_attr( $index ); ?>;">
								<?php if ( $has_heading ) : ?>
									<div class="numbered-section__item-heading">
										<?php design_interera_home_the_text( 'span', 'steps__number numbered-section__number', $item['number'] ?? '', false ); ?>
										<?php design_interera_home_the_text( 'h3', 'steps__item-title numbered-section__item-title', $item['title'] ?? '' ); ?>
									</div>
								<?php endif; ?>

								<?php if ( $has_text ) : ?>
									<div class="steps__text numbered-section__item-text" id="<?php echo esc_attr( $text_id ); ?>">
										<?php echo design_interera_home_format_text( $item['text'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
									<button class="steps__toggle numbered-section__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $text_id ); ?>">
										<span class="steps__toggle-open"><?php esc_html_e( 'Что входит +', 'design-interera' ); ?></span>
										<span class="steps__toggle-close"><?php esc_html_e( 'Свернуть -', 'design-interera' ); ?></span>
									</button>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render tariffs section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_tariffs( $section ) {
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || design_interera_home_has_value( $section['left_title'] ?? '' ) || design_interera_home_has_value( $section['left_text'] ?? '' ) || ! empty( $section['left_image'] );
	$items     = design_interera_home_filter_rows(
		$section['items'] ?? array(),
		array(
			'top_text',
			'title',
			'subtitle',
			'text',
			'badge',
			'availability_label',
			'availability_text',
			'availability_button_text',
			'availability_status',
			'price_label',
			'price',
			'features_title',
			'features',
			'features_more_text',
			'suitable_title',
			'suitable_items',
			'portfolio_text',
			'portfolio_link',
			'button_id',
			'button_text',
			'note',
			'footer_label',
			'is_highlighted',
			'background_image',
		)
	);

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="tariffs__content">
			<?php design_interera_home_the_text( 'h2', 'tariffs__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'tariffs__subtitle-main', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'tariffs__text', $section['text'] ?? '' ); ?>
			<?php if ( ! empty( $section['left_image'] ) ) : ?>
				<div class="tariffs__intro-image">
					<?php design_interera_the_image( $section['left_image'], 'medium_large', array( 'class' => 'tariffs__intro-img' ) ); ?>
				</div>
			<?php endif; ?>
			<?php design_interera_home_the_text( 'h3', 'tariffs__left-title', $section['left_title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'tariffs__left-text', $section['left_text'] ?? '' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="tariffs__items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$is_highlighted      = ! empty( $item['is_highlighted'] );
				$background_image_id = ! empty( $item['background_image'] ) ? absint( $item['background_image'] ) : 0;
				$background_image    = $background_image_id ? wp_get_attachment_image_url( $background_image_id, 'large' ) : '';
				$availability_label  = design_interera_home_has_value( $item['availability_label'] ?? '' ) ? $item['availability_label'] : __( 'Доступность:', 'design-interera' );
				$availability_status = ! empty( $item['availability_status'] ) ? sanitize_html_class( $item['availability_status'] ) : 'neutral';
				$price_label         = design_interera_home_has_value( $item['price_label'] ?? '' ) ? $item['price_label'] : __( 'Стоимость', 'design-interera' );
				$item_style          = $is_highlighted && $background_image ? ' style="background-image: url(' . esc_url( $background_image ) . ');"' : '';
				?>
				<article class="tariffs__item<?php echo $is_highlighted ? ' tariffs__item--highlighted' : ''; ?> tariffs__item--availability-<?php echo esc_attr( $availability_status ); ?>"<?php echo $item_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<?php design_interera_home_the_text( 'span', 'tariffs__badge', $item['badge'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'h3', 'tariffs__item-title', $item['title'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__subtitle', $item['subtitle'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__item-text', $item['text'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__top-text', $item['top_text'] ?? '' ); ?>

					<?php if ( design_interera_home_has_value( $item['availability_text'] ?? '' ) || design_interera_home_has_value( $item['availability_button_text'] ?? '' ) ) : ?>
						<div class="tariffs__availability">
							<?php if ( design_interera_home_has_value( $item['availability_text'] ?? '' ) ) : ?>
								<p class="tariffs__availability-text">
									<span class="tariffs__availability-label"><?php echo esc_html( $availability_label ); ?></span>
									<span class="tariffs__availability-value"><?php echo wp_kses_post( $item['availability_text'] ); ?></span>
								</p>
							<?php endif; ?>
							<?php if ( ! empty( $item['button_id'] ) ) : ?>
								<?php design_interera_home_the_button( $item['button_id'], $item['availability_button_text'] ?: ( $item['button_text'] ?? '' ), 'tariffs__availability-button' ); ?>
							<?php else : ?>
								<?php design_interera_home_the_text( 'span', 'tariffs__availability-button', $item['availability_button_text'] ?? '', false ); ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( design_interera_home_has_value( $item['price'] ?? '' ) ) : ?>
						<div class="tariffs__price-row">
							<span class="tariffs__price-label"><?php echo esc_html( $price_label ); ?></span>
							<?php design_interera_home_the_text( 'span', 'tariffs__price', $item['price'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $item['features'] ) ) : ?>
						<div class="tariffs__features-group">
							<?php design_interera_home_the_text( 'h4', 'tariffs__features-title', design_interera_home_has_value( $item['features_title'] ?? '' ) ? $item['features_title'] : __( 'Что входит', 'design-interera' ), false ); ?>
							<?php design_interera_home_the_limited_text_list( $item['features'] ?? array(), 'tariffs__features' ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'span', 'tariffs__features-more', $item['features_more_text'] ?? '', false ); ?>
					<?php if ( ! empty( $item['suitable_items'] ) ) : ?>
						<div class="tariffs__suitable">
							<?php design_interera_home_the_text( 'h4', 'tariffs__suitable-title', design_interera_home_has_value( $item['suitable_title'] ?? '' ) ? $item['suitable_title'] : __( 'Подходит:', 'design-interera' ), false ); ?>
							<?php design_interera_home_the_text_list( $item['suitable_items'] ?? array(), 'tariffs__suitable-list' ); ?>
						</div>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'div', 'tariffs__note', $item['note'] ?? '' ); ?>
					<?php
					$portfolio_url    = design_interera_get_link_url( $item['portfolio_link'] ?? '' );
					$portfolio_target = design_interera_get_link_target( $item['portfolio_link'] ?? '' );
					?>
					<?php if ( $portfolio_url && design_interera_home_has_value( $item['portfolio_text'] ?? '' ) ) : ?>
						<div class="tariffs__portfolio">
							<a
								class="tariffs__portfolio-link"
								href="<?php echo esc_url( $portfolio_url ); ?>"
								<?php if ( $portfolio_target ) : ?>
									target="<?php echo esc_attr( $portfolio_target ); ?>"
									rel="noopener"
								<?php endif; ?>
							>
								<span><?php echo design_interera_home_format_text( design_interera_home_has_value( $item['footer_label'] ?? '' ) ? $item['footer_label'] : ( $item['portfolio_text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							</a>
						</div>
					<?php elseif ( ! empty( $item['button_id'] ) && ! design_interera_home_has_value( $item['availability_button_text'] ?? '' ) ) : ?>
						<?php design_interera_home_the_button( $item['button_id'] ?? '', $item['button_text'] ?? '', 'tariffs__button button' ); ?>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Get client review posts for a section.
 *
 * @param array $section Section data.
 * @return WP_Post[]
 */
function design_interera_home_get_reviews( $section ) {
	$source = $section['source'] ?? 'manual';
	$count  = isset( $section['count'] ) ? absint( $section['count'] ) : 1;
	$count  = $count ? $count : 1;

	if ( 'manual' === $source && ! empty( $section['reviews'] ) && is_array( $section['reviews'] ) ) {
		$review_ids = array_filter( array_map( 'absint', $section['reviews'] ) );
		$review_ids = array_slice( $review_ids, 0, $count );

		if ( ! $review_ids ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => 'client_review',
				'post_status'    => 'publish',
				'post__in'       => $review_ids,
				'orderby'        => 'post__in',
				'posts_per_page' => $count,
				'no_found_rows'  => true,
			)
		);
	}

	$args = array(
		'post_type'      => 'client_review',
		'post_status'    => 'publish',
		'posts_per_page' => 'all' === $source ? -1 : $count,
		'orderby'        => 'random' === $source ? 'rand' : 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	);

	return get_posts( $args );
}

/**
 * Get client review display name.
 *
 * @param int $post_id Review post ID.
 * @return string
 */
function design_interera_home_get_review_name( $post_id ) {
	$name = function_exists( 'get_field' ) ? get_field( 'review_client_name', $post_id ) : '';

	return design_interera_home_has_value( $name ) ? $name : get_the_title( $post_id );
}

/**
 * Get client review date for frontend output.
 *
 * @param int $post_id Review post ID.
 * @return string
 */
function design_interera_home_get_review_date( $post_id ) {
	$date = function_exists( 'get_field' ) ? get_field( 'review_date', $post_id ) : '';

	if ( design_interera_home_has_value( $date ) ) {
		return $date;
	}

	return get_the_date( 'j F Y', $post_id );
}

/**
 * Render before/after images for a client review.
 *
 * @param int    $post_id    Review post ID.
 * @param string $class_name BEM block class.
 */
function design_interera_home_the_review_images( $post_id, $class_name = 'reviews' ) {
	$before_image  = function_exists( 'get_field' ) ? get_field( 'review_before_image', $post_id ) : 0;
	$after_image   = function_exists( 'get_field' ) ? get_field( 'review_after_image', $post_id ) : 0;
	$preview_image = function_exists( 'get_field' ) ? get_field( 'review_preview_image', $post_id ) : 0;
	$fallback      = $preview_image ? $preview_image : ( $after_image ? $after_image : ( $before_image ? $before_image : get_post_thumbnail_id( $post_id ) ) );

	if ( ! $before_image && ! $after_image && ! $fallback ) {
		return;
	}
	?>
	<div class="<?php echo esc_attr( $class_name . '__image' ); ?>">
		<?php if ( $before_image && $after_image ) : ?>
			<div class="<?php echo esc_attr( $class_name . '__compare before-after__compare' ); ?>" style="--before-after-position: 50%;">
				<div class="<?php echo esc_attr( $class_name . '__compare-side ' . $class_name . '__compare-side--after' ); ?>">
					<?php design_interera_the_image( $after_image, 'medium_large', array( 'class' => $class_name . '__img' ) ); ?>
				</div>
				<div class="<?php echo esc_attr( $class_name . '__compare-side ' . $class_name . '__compare-side--before' ); ?>">
					<?php design_interera_the_image( $before_image, 'medium_large', array( 'class' => $class_name . '__img' ) ); ?>
				</div>
				<div class="<?php echo esc_attr( $class_name . '__divider' ); ?>" aria-hidden="true">
					<span class="<?php echo esc_attr( $class_name . '__compare-handle' ); ?>"></span>
				</div>
				<input class="<?php echo esc_attr( $class_name . '__range before-after__range' ); ?>" type="range" min="0" max="100" value="50" autocomplete="off" aria-label="<?php esc_attr_e( 'Сравнить до и после', 'design-interera' ); ?>">
			</div>
		<?php else : ?>
			<?php design_interera_the_image( $fallback, 'medium_large', array( 'class' => $class_name . '__img' ) ); ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render a client review card.
 *
 * @param WP_Post $review     Review post.
 * @param int     $index      Card index.
 * @param string  $class_name BEM block.
 */
function design_interera_home_the_review_card( $review, $index = 0, $class_name = 'reviews' ) {
	if ( ! $review instanceof WP_Post ) {
		return;
	}

	$post_id     = $review->ID;
	$name        = design_interera_home_get_review_name( $post_id );
	$object_meta = function_exists( 'get_field' ) ? get_field( 'review_object_meta', $post_id ) : '';
	$date        = design_interera_home_get_review_date( $post_id );
	$text        = function_exists( 'get_field' ) ? get_field( 'review_text', $post_id ) : '';
	$rating      = function_exists( 'get_field' ) ? get_field( 'review_rating', $post_id ) : '';
	$text        = design_interera_home_has_value( $text ) ? $text : get_the_excerpt( $post_id );
	?>
	<article class="<?php echo esc_attr( $class_name . '__item' ); ?>">
		<?php design_interera_home_the_review_images( $post_id, $class_name ); ?>

		<div class="<?php echo esc_attr( $class_name . '__content' ); ?>">
			<?php design_interera_home_the_text( 'h3', $class_name . '__name', $name, false ); ?>

			<?php if ( design_interera_home_has_value( $object_meta ) || design_interera_home_has_value( $date ) || '' !== (string) $rating ) : ?>
				<div class="<?php echo esc_attr( $class_name . '__meta' ); ?>">
					<?php design_interera_home_the_text( 'span', $class_name . '__project', $object_meta, false ); ?>
					<?php design_interera_home_the_text( 'span', $class_name . '__date', $date ? sprintf( __( 'Дата отзыва: %s', 'design-interera' ), $date ) : '', false ); ?>
					<?php if ( '' !== (string) $rating ) : ?>
						<span class="<?php echo esc_attr( $class_name . '__rating' ); ?>"><?php echo esc_html( $rating ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php design_interera_home_the_text( 'div', $class_name . '__text', $text ); ?>
		</div>
	</article>
	<?php
}

/**
 * Render reviews section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_reviews( $section ) {
	$reviews   = design_interera_home_get_reviews( $section );
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$total     = count( $reviews );
	$is_list   = 'list' === ( $section['display_type'] ?? '' ) || is_page_template( 'page-reviews.php' );

	if ( ! $has_intro && ! $reviews ) {
		return;
	}
	?>
	<?php if ( $has_intro || $reviews ) : ?>
		<div class="reviews__intro">
			<div class="reviews__intro-content">
				<?php design_interera_home_the_text( 'h2', 'reviews__title', $section['title'] ?? '' ); ?>
				<?php design_interera_home_the_text( 'div', 'reviews__subtitle', $section['subtitle'] ?? '' ); ?>
				<?php design_interera_home_the_text( 'div', 'reviews__text', $section['text'] ?? '' ); ?>
				<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'reviews__button button' ); ?>
			</div>

			<?php if ( $reviews && ! $is_list ) : ?>
				<div class="reviews__nav" role="tablist">
					<?php foreach ( $reviews as $index => $review ) : ?>
						<button class="reviews__nav-item<?php echo 0 === $index ? ' reviews__nav-item--active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-reviews-index="<?php echo esc_attr( $index ); ?>">
							<?php echo esc_html( design_interera_home_get_review_name( $review->ID ) ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $reviews ) : ?>
		<?php if ( $is_list ) : ?>
			<div class="reviews__list">
				<?php foreach ( $reviews as $index => $review ) : ?>
					<div class="reviews__list-item">
						<?php design_interera_home_the_review_card( $review, $index, 'reviews' ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="reviews__slider" data-reviews-total="<?php echo esc_attr( $total ); ?>">
			<div class="reviews__counter" aria-hidden="true">
				<span class="reviews__counter-current">01</span>
				<span class="reviews__counter-line"></span>
				<span class="reviews__counter-total"><?php echo esc_html( sprintf( '%02d', $total ) ); ?></span>
			</div>
			<div class="reviews__items">
			<?php foreach ( $reviews as $index => $review ) : ?>
				<div class="reviews__slide<?php echo 0 === $index ? ' reviews__slide--active' : ''; ?>" data-reviews-index="<?php echo esc_attr( $index ); ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
					<?php design_interera_home_the_review_card( $review, $index, 'reviews' ); ?>
				</div>
			<?php endforeach; ?>
			</div>

			<?php if ( $total > 1 ) : ?>
				<div class="reviews__controls">
					<button class="reviews__control reviews__control--prev" type="button" aria-label="<?php esc_attr_e( 'Предыдущий отзыв', 'design-interera' ); ?>">
						<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
					</button>
					<button class="reviews__control reviews__control--next" type="button" aria-label="<?php esc_attr_e( 'Следующий отзыв', 'design-interera' ); ?>">
						<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
	<?php
}

/**
 * Render objects section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_objects( $section ) {
	$objects       = design_interera_home_get_objects( $section );
	$has_intro     = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || ! empty( $section['button_id'] );
	$items_id      = wp_unique_id( 'objects-items-' );
	$use_load_more = 'portfolio_objects' !== ( $section['acf_fc_layout'] ?? '' );

	if ( ! $has_intro && ! $objects ) {
		return;
	}
	?>
	<?php if ( $has_intro ) : ?>
		<div class="objects__intro">
			<?php design_interera_home_the_text( 'h2', 'objects__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'objects__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'objects__text', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'objects__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $section['show_filters'] ) ) : ?>
		<div class="objects__filters" aria-hidden="true"></div>
	<?php endif; ?>

	<?php if ( $objects ) : ?>
		<div class="objects__items" id="<?php echo esc_attr( $items_id ); ?>">
			<?php foreach ( $objects as $index => $object ) : ?>
				<?php design_interera_home_the_object_card( $object, $use_load_more && $index >= 6 ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $use_load_more && count( $objects ) > 6 ) : ?>
			<button class="objects__load-more" type="button" data-objects-load-more aria-controls="<?php echo esc_attr( $items_id ); ?>">
				<?php esc_html_e( 'Загрузить ещё', 'design-interera' ); ?>
			</button>
		<?php endif; ?>
	<?php endif; ?>
	<?php
}

/**
 * Render responsibility tabs and slider section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_responsibility( $section ) {
	$items       = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'nav_title', 'image', 'slide_title', 'slide_text', 'result_title', 'result_text' ) );
	$has_intro   = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$total_items = count( $items );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<div class="responsibility__header">
		<?php if ( $has_intro ) : ?>
			<div class="responsibility__intro">
				<?php design_interera_home_the_text( 'h2', 'responsibility__title', $section['title'] ?? '' ); ?>
				<?php design_interera_home_the_text( 'div', 'responsibility__text', $section['text'] ?? '', false ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $items ) : ?>
			<div class="responsibility__tabs" role="tablist">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$tab_title = design_interera_home_has_value( $item['nav_title'] ?? '' ) ? $item['nav_title'] : ( $item['slide_title'] ?? '' );

					if ( ! design_interera_home_has_value( $tab_title ) ) {
						continue;
					}
					?>
					<button class="responsibility__tab<?php echo 0 === $index ? ' responsibility__tab--active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>">
						<?php echo design_interera_home_format_text( $tab_title, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $items ) : ?>
		<div class="responsibility__slider" data-responsibility-total="<?php echo esc_attr( $total_items ); ?>">
			<div class="responsibility__counter" aria-hidden="true">
				<span class="responsibility__counter-current">01</span>
				<span class="responsibility__counter-line"></span>
				<span class="responsibility__counter-total"><?php echo esc_html( sprintf( '%02d', $total_items ) ); ?></span>
			</div>

			<div class="responsibility__slides">
				<?php foreach ( $items as $index => $item ) : ?>
					<div class="responsibility__slide<?php echo 0 === $index ? ' responsibility__slide--active' : ''; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
						<?php if ( ! empty( $item['image'] ) ) : ?>
							<div class="responsibility__image">
								<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'responsibility__img' ) ); ?>
							</div>
						<?php endif; ?>

						<div class="responsibility__content">
							<?php design_interera_home_the_text( 'h3', 'responsibility__slide-title', $item['slide_title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'responsibility__slide-text', $item['slide_text'] ?? '', false ); ?>
							<?php if ( design_interera_home_has_value( $item['result_title'] ?? '' ) || design_interera_home_has_value( $item['result_text'] ?? '' ) ) : ?>
								<div class="responsibility__result">
									<?php design_interera_home_the_text( 'h4', 'responsibility__result-title', $item['result_title'] ?? '', false ); ?>
									<?php design_interera_home_the_text( 'div', 'responsibility__result-text', $item['result_text'] ?? '' ); ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $total_items > 1 ) : ?>
				<div class="responsibility__controls">
					<button class="responsibility__control responsibility__control--prev" type="button" aria-label="<?php esc_attr_e( 'Предыдущий слайд', 'design-interera' ); ?>">
						<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
					</button>
					<button class="responsibility__control responsibility__control--next" type="button" aria-label="<?php esc_attr_e( 'Следующий слайд', 'design-interera' ); ?>">
						<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render completion result section as tabs.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_completion_result( $section ) {
	$items     = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'nav_title', 'text', 'image' ) );
	$has_intro = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$total     = count( $items );

	if ( ! $has_intro && ! $items ) {
		return;
	}
	?>
	<div class="completion-result__header">
		<?php design_interera_home_the_text( 'h2', 'completion-result__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'completion-result__text', $section['text'] ?? '', false ); ?>
	</div>

	<?php if ( $items ) : ?>
		<div class="completion-result__body responsibility__slider" data-responsibility-total="<?php echo esc_attr( $total ); ?>">
			<div class="completion-result__tabs responsibility__tabs" role="tablist">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$tab_number = sprintf( '%02d', $index + 1 );
					$tab_title  = design_interera_home_has_value( $item['nav_title'] ?? '' ) ? trim( wp_strip_all_tags( $item['nav_title'] ) ) : trim( wp_strip_all_tags( $item['title'] ?? '' ) );

					if ( preg_match( '/^([0-9]{1,2})[\s.\-]+(.+)$/u', $tab_title, $tab_parts ) ) {
						$tab_number = str_pad( $tab_parts[1], 2, '0', STR_PAD_LEFT );
						$tab_title  = trim( $tab_parts[2] );
					}
					?>
					<button class="completion-result__tab responsibility__tab<?php echo 0 === $index ? ' responsibility__tab--active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>">
						<span class="completion-result__tab-number"><?php echo esc_html( $tab_number ); ?></span>
						<span class="completion-result__tab-label"><?php echo esc_html( $tab_title ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="completion-result__slides responsibility__slides">
				<?php foreach ( $items as $index => $item ) : ?>
					<div class="completion-result__slide responsibility__slide<?php echo 0 === $index ? ' responsibility__slide--active' : ''; ?>" data-responsibility-index="<?php echo esc_attr( $index ); ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
						<?php if ( ! empty( $item['image'] ) ) : ?>
							<div class="completion-result__image">
								<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'completion-result__img' ) ); ?>
							</div>
						<?php endif; ?>
						<div class="completion-result__content">
							<?php design_interera_home_the_text( 'h3', 'completion-result__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'completion-result__item-text', $item['text'] ?? '', false ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render completed project view section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_completed_project_view( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'image', 'title', 'subtitle', 'text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'completed-project-view__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<div class="completed-project-view__items">
			<?php foreach ( $items as $index => $item ) : ?>
				<article class="completed-project-view__item<?php echo 1 === $index % 2 ? ' completed-project-view__item--reverse' : ''; ?>">
					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="completed-project-view__image">
							<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'completed-project-view__img' ) ); ?>
						</div>
					<?php endif; ?>

					<?php if ( design_interera_home_has_value( $item['title'] ?? '' ) || design_interera_home_has_value( $item['subtitle'] ?? '' ) || design_interera_home_has_value( $item['text'] ?? '' ) ) : ?>
						<div class="completed-project-view__content">
							<?php design_interera_home_the_text( 'h3', 'completed-project-view__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'completed-project-view__subtitle', $item['subtitle'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'completed-project-view__text', $item['text'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render text-media section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_text_media( $section ) {
	$has_content = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' );
	$has_image   = ! empty( $section['image'] );
	$items       = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'text', 'image' ) );

	if ( ! $has_content && ! $has_image && ! $items ) {
		return;
	}
	?>
	<?php if ( $has_content ) : ?>
		<div class="text-media__content">
			<?php design_interera_home_the_text( 'h2', 'text-media__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'text-media__text', $section['text'] ?? '', false ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_image ) : ?>
		<div class="text-media__image">
			<?php design_interera_the_image( $section['image'], 'large', array( 'class' => 'text-media__img' ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="text-media__items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$image_position = ! empty( $item['image_position'] ) ? sanitize_html_class( $item['image_position'] ) : 'right';
				?>
				<article class="<?php echo esc_attr( 'text-media__item text-media__item--image-' . $image_position ); ?>">
					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="text-media__item-image">
							<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'text-media__item-img' ) ); ?>
						</div>
					<?php endif; ?>
					<?php if ( design_interera_home_has_value( $item['title'] ?? '' ) || design_interera_home_has_value( $item['text'] ?? '' ) ) : ?>
						<div class="text-media__item-content">
							<?php design_interera_home_the_text( 'h3', 'text-media__item-title', $item['title'] ?? '' ); ?>
							<?php design_interera_home_the_text( 'div', 'text-media__item-text', $item['text'] ?? '', false ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render FAQ section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_faq( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'question', 'answer' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'faq__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<div class="faq__items">
			<?php foreach ( $items as $index => $item ) : ?>
				<div class="faq__item<?php echo 0 === $index ? ' faq__item--active' : ''; ?>">
					<?php if ( design_interera_home_has_value( $item['question'] ?? '' ) ) : ?>
						<h3 class="faq__question">
<button class="faq__question-button" type="button" aria-expanded="<?php echo 0 === $index ? 'true' : 'false'; ?>">
	<span><?php echo design_interera_home_format_text( $item['question'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>

	<div class="faq__question-toggle">
		<span class="faq__question-action">
			<?php echo 0 === $index ? 'Свернуть' : 'Развернуть'; ?>
		</span>

		<span class="faq__question-icon" aria-hidden="true"></span>
	</div>
</button>
						</h3>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'div', 'faq__answer', $item['answer'] ?? '' ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render CTA section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_cta( $section ) {
	$form              = $section['form'] ?? array();
	$has_form          = design_interera_home_has_form( $form );
	$has_content       = design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['subtitle'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) || design_interera_home_has_value( $section['features'] ?? '' ) || ! empty( $section['button_id'] );
	$has_media         = ! empty( $section['background_image'] ) || ! empty( $section['side_image'] );
	$is_contact_coffee = 'contact_cta' === ( $section['acf_fc_layout'] ?? '' ) && 'coffee' === ( $section['view_type'] ?? '' );

	if ( ! $has_content && ! $has_media && ! $has_form ) {
		return;
	}
	?>
	<?php if ( $has_content ) : ?>
		<div class="cta__content">
			<?php design_interera_home_the_text( 'h2', 'cta__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'cta__subtitle', $section['subtitle'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'cta__text', $section['text'] ?? '' ); ?>
			<?php if ( ! $has_form ) : ?>
				<?php design_interera_home_the_lines_list( $section['features'] ?? '', 'cta__features' ); ?>
			<?php endif; ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'cta__button button' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $is_contact_coffee && ( $has_form || $has_media ) ) : ?>
		<div class="cta__body">
	<?php endif; ?>

	<?php if ( $has_form ) : ?>
		<div class="cta__form-wrap">
			<?php design_interera_home_the_custom_form( $form, 'cta' ); ?>
			<?php design_interera_home_the_lines_list( $section['features'] ?? '', 'cta__features' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_media ) : ?>
		<div class="cta__image">
			<?php if ( ! empty( $section['background_image'] ) ) : ?>
				<?php design_interera_the_image( $section['background_image'], 'large', array( 'class' => 'cta__img' ) ); ?>
			<?php endif; ?>
			<?php if ( ! empty( $section['side_image'] ) ) : ?>
				<?php design_interera_the_image( $section['side_image'], 'medium_large', array( 'class' => 'cta__side-img' ) ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $is_contact_coffee && ( $has_form || $has_media ) ) : ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render content section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_content( $section ) {
	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['content'] ?? '' ) ) {
		return;
	}
	?>
	<div class="content__content">
		<?php design_interera_home_the_text( 'h2', 'content__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'content__text', $section['content'] ?? '', false ); ?>
	</div>
	<?php
}

/**
 * Render table of contents section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_table_of_contents( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'label', 'link' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'table-of-contents__title', $section['title'] ?? '' ); ?>

	<?php if ( $items ) : ?>
		<ol class="table-of-contents__list">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$link = design_interera_get_link_url( $item['link'] ?? '' );
				$text = $item['label'] ?? '';
				?>
				<?php if ( ! design_interera_home_has_value( $text ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<li class="table-of-contents__item">
					<?php if ( $link ) : ?>
						<a class="table-of-contents__link" href="<?php echo esc_url( $link ); ?>">
							<?php echo design_interera_home_format_text( $text, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php else : ?>
						<span class="table-of-contents__text"><?php echo design_interera_home_format_text( $text, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
	<?php
}

/**
 * Render article sections.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_article_sections( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'anchor_id', 'title', 'text', 'image' ) );
	$content = $section['content'] ?? '';

	if ( ! design_interera_home_has_value( $content ) && ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $items ) {
		return;
	}
	?>
	<?php if ( design_interera_home_has_value( $content ) ) : ?>
		<div class="article-sections__content">
			<?php
			$formatted_content = design_interera_home_format_text( $content );
			// nl2br in format_text turns the structural newlines around block tags into <br>; strip them back out.
			$formatted_content = preg_replace( '#(</?(?:h2|ul|li|pre)[^>]*>)(?:\s*<br\s*/?>)+#i', '$1', $formatted_content );
			$formatted_content = preg_replace( '#(?:<br\s*/?>\s*)+(</?(?:h2|ul|li|pre)[^>]*>)#i', '$1', $formatted_content );
			$formatted_content = preg_replace_callback(
				'#<pre[^>]*>.*?</pre>#is',
				function ( $matches ) {
					return preg_replace( '#<br\s*/?>#i', '', $matches[0] );
				},
				$formatted_content
			);
			echo $formatted_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) || design_interera_home_has_value( $section['text'] ?? '' ) ) : ?>
		<div class="article-sections__intro">
			<?php design_interera_home_the_text( 'h2', 'article-sections__title', $section['title'] ?? '' ); ?>
			<?php design_interera_home_the_text( 'div', 'article-sections__text', $section['text'] ?? '', false ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $items ) : ?>
		<div class="article-sections__items">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$anchor_id = ! empty( $item['anchor_id'] ) ? sanitize_title( $item['anchor_id'] ) : '';
				?>
				<article class="article-sections__item" <?php echo $anchor_id ? 'id="' . esc_attr( $anchor_id ) . '"' : ''; ?>>
					<div class="article-sections__content">
						<?php design_interera_home_the_text( 'h3', 'article-sections__item-title', $item['title'] ?? '' ); ?>
						<?php design_interera_home_the_text( 'div', 'article-sections__item-text', $item['text'] ?? '', false ); ?>
					</div>

					<?php if ( ! empty( $item['image'] ) ) : ?>
						<div class="article-sections__image">
							<?php design_interera_the_image( $item['image'], 'large', array( 'class' => 'article-sections__img' ) ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render simple article section button from an ACF link field.
 *
 * @param array|string $link Link field value.
 * @param string       $text Optional custom button text.
 * @param string       $class Button class.
 */
function design_interera_home_the_article_button( $link, $text = '', $class = '' ) {
	$url = design_interera_get_link_url( $link );

	if ( ! $url ) {
		return;
	}

	$label  = design_interera_home_has_value( $text ) ? $text : ( is_array( $link ) ? ( $link['title'] ?? '' ) : '' );
	$target = is_array( $link ) && ! empty( $link['target'] ) ? $link['target'] : '';

	if ( ! design_interera_home_has_value( $label ) ) {
		$label = __( 'Подробнее', 'design-interera' );
	}
	?>
	<a class="<?php echo esc_attr( trim( $class . ' button' ) ); ?>" href="<?php echo esc_url( $url ); ?>" <?php echo $target ? 'target="' . esc_attr( $target ) . '"' : ''; ?>>
		<?php echo esc_html( $label ); ?>
	</a>
	<?php
}

/**
 * Render article project result section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_project_result( $section ) {
	$results = design_interera_home_filter_rows( $section['results'] ?? array(), array( 'text' ) );

	if (
		! design_interera_home_has_value( $section['title'] ?? '' )
		&& ! design_interera_home_has_value( $section['text'] ?? '' )
		&& ! design_interera_home_has_value( $section['budget_value'] ?? '' )
		&& ! $results
		&& empty( $section['image'] )
	) {
		return;
	}
	?>
	<div class="project-result__content">
		<?php design_interera_home_the_text( 'h2', 'project-result__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'project-result__text', $section['text'] ?? '' ); ?>

		<?php if ( design_interera_home_has_value( $section['budget_label'] ?? '' ) || design_interera_home_has_value( $section['budget_value'] ?? '' ) ) : ?>
			<div class="project-result__budget">
				<?php design_interera_home_the_text( 'p', 'project-result__budget-label', $section['budget_label'] ?? '', false ); ?>
				<?php design_interera_home_the_text( 'p', 'project-result__budget-value', $section['budget_value'] ?? '', false ); ?>
			</div>
		<?php endif; ?>

		<?php if ( design_interera_home_has_value( $section['results_title'] ?? '' ) || $results ) : ?>
			<div class="project-result__results">
				<?php design_interera_home_the_text( 'h3', 'project-result__results-title', $section['results_title'] ?? '' ); ?>

				<?php if ( $results ) : ?>
					<ul class="project-result__list">
						<?php foreach ( $results as $result ) : ?>
							<li class="project-result__item"><?php echo design_interera_home_format_text( $result['text'] ?? '', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'project-result__button button' ); ?>
	</div>

	<?php if ( ! empty( $section['image'] ) ) : ?>
		<div class="project-result__image">
			<?php design_interera_the_image( $section['image'], 'full', array( 'class' => 'project-result__img' ) ); ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render article image CTA section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_image_cta( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'text' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $items && empty( $section['background_image'] ) ) {
		return;
	}
	?>
	<?php if ( ! empty( $section['background_image'] ) ) : ?>
		<div class="image-cta__image">
			<?php design_interera_the_image( $section['background_image'], 'full', array( 'class' => 'image-cta__img' ) ); ?>
		</div>
	<?php endif; ?>

	<div class="image-cta__content">
		<?php design_interera_home_the_text( 'h2', 'image-cta__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'image-cta__text', $section['text'] ?? '' ); ?>

		<?php if ( $items ) : ?>
			<div class="image-cta__items">
				<?php foreach ( $items as $item ) : ?>
					<?php design_interera_home_the_text( 'span', 'image-cta__item', $item['text'] ?? '', false ); ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'image-cta__button button' ); ?>
	</div>
	<?php
}

/**
 * Render article expert CTA section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_expert_cta( $section ) {
	$metrics = design_interera_home_filter_rows( $section['metrics'] ?? array(), array( 'label', 'value' ) );

	if ( empty( $section['photo'] ) && ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['quote'] ?? '' ) && ! $metrics ) {
		return;
	}
	?>
	<?php if ( ! empty( $section['photo'] ) ) : ?>
		<div class="expert-cta__image">
			<?php design_interera_the_image( $section['photo'], 'large', array( 'class' => 'expert-cta__img' ) ); ?>
		</div>
	<?php endif; ?>

	<div class="expert-cta__content">
		<?php design_interera_home_the_text( 'p', 'expert-cta__pretitle', $section['pretitle'] ?? '', false ); ?>
		<?php design_interera_home_the_text( 'h2', 'expert-cta__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'expert-cta__quote', $section['quote'] ?? '' ); ?>

		<?php if ( $metrics || ! empty( $section['button_id'] ) || design_interera_home_has_value( $section['button_text'] ?? '' ) ) : ?>
			<div class="expert-cta__panel">
				<?php if ( $metrics ) : ?>
					<dl class="expert-cta__metrics">
						<?php foreach ( $metrics as $metric ) : ?>
							<div class="expert-cta__metric">
								<?php design_interera_home_the_text( 'dt', 'expert-cta__metric-label', $metric['label'] ?? '', false ); ?>
								<?php design_interera_home_the_text( 'dd', 'expert-cta__metric-value', $metric['value'] ?? '', false ); ?>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>

				<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'expert-cta__button button' ); ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render price calculator section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_calculator( $section ) {
	$fields = design_interera_home_filter_rows( $section['fields'] ?? array(), array( 'label', 'name', 'placeholder', 'options' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $fields && empty( $section['button_id'] ) ) {
		return;
	}
	?>
	<div class="calculator__content">
		<?php design_interera_home_the_text( 'h2', 'calculator__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'calculator__text', $section['text'] ?? '' ); ?>
	</div>

	<?php if ( $fields || ! empty( $section['button_id'] ) ) : ?>
		<form class="calculator__form" method="post">
			<?php if ( $fields ) : ?>
			<div class="calculator__fields">
			<?php foreach ( $fields as $field ) : ?>
				<?php
				$type        = sanitize_key( $field['type'] ?? 'text' );
				$type        = in_array( $type, array( 'text', 'number', 'select', 'radio', 'checkbox' ), true ) ? $type : 'text';
				$name        = ! empty( $field['name'] ) ? sanitize_key( $field['name'] ) : sanitize_key( $field['label'] ?? '' );
				$field_id    = sanitize_html_class( 'calculator-field-' . $name );
				$options     = design_interera_home_parse_form_options( $field['options'] ?? '' );
				$placeholder = $field['placeholder'] ?? '';
				?>
				<?php if ( ! $name ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<div class="calculator__field calculator__field--<?php echo esc_attr( $type ); ?>">
					<?php if ( design_interera_home_has_value( $field['label'] ?? '' ) ) : ?>
						<label class="calculator__label" for="<?php echo esc_attr( $field_id ); ?>">
							<?php echo design_interera_home_format_text( $field['label'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</label>
					<?php endif; ?>
					<?php if ( 'select' === $type && $options ) : ?>
						<select class="calculator__control" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>">
							<?php if ( design_interera_home_has_value( $placeholder ) ) : ?>
								<option value=""><?php echo esc_html( $placeholder ); ?></option>
							<?php endif; ?>
							<?php foreach ( $options as $option ) : ?>
								<option value="<?php echo esc_attr( $option['value'] ); ?>"><?php echo esc_html( $option['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( in_array( $type, array( 'radio', 'checkbox' ), true ) && $options ) : ?>
						<div class="calculator__choices calculator__choices--<?php echo esc_attr( $type ); ?>">
							<?php foreach ( $options as $option_index => $option ) : ?>
								<?php $choice_id = sanitize_html_class( $field_id . '-' . $option_index ); ?>
								<label class="calculator__choice" for="<?php echo esc_attr( $choice_id ); ?>">
									<input
										class="calculator__choice-input"
										id="<?php echo esc_attr( $choice_id ); ?>"
										type="<?php echo esc_attr( $type ); ?>"
										name="<?php echo esc_attr( 'checkbox' === $type ? $name . '[]' : $name ); ?>"
										value="<?php echo esc_attr( $option['value'] ); ?>"
										<?php checked( 'radio' === $type && 0 === $option_index ); ?>
									>
									<span class="calculator__choice-label"><?php echo esc_html( $option['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<input class="calculator__control" id="<?php echo esc_attr( $field_id ); ?>" type="<?php echo esc_attr( 'number' === $type ? 'number' : 'text' ); ?>" name="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php design_interera_home_the_privacy_checkbox( '', 'calculator__privacy' ); ?>
			<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'calculator__button button' ); ?>
		</form>
	<?php endif; ?>

	<?php design_interera_home_the_text( 'div', 'calculator__note', $section['note'] ?? '' ); ?>
	<?php
}

/**
 * Render loss/risk table section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_loss_table( $section ) {
	$rows    = design_interera_home_filter_rows( $section['rows'] ?? array(), array( 'title', 'value', 'text', 'solution', 'icon' ) );
	$summary = design_interera_home_filter_rows( $section['summary_items'] ?? array(), array( 'title', 'value', 'text', 'icon' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! $rows && ! $summary ) {
		return;
	}
	?>
	<div class="loss-table__content">
		<?php design_interera_home_the_text( 'h2', 'loss-table__title', $section['title'] ?? '' ); ?>
		<?php design_interera_home_the_text( 'div', 'loss-table__text', $section['text'] ?? '' ); ?>
	</div>

	<?php if ( $rows || $summary || design_interera_home_has_value( $section['cta_title'] ?? '' ) || design_interera_home_has_value( $section['cta_text'] ?? '' ) || ! empty( $section['button_id'] ) ) : ?>
	<div class="loss-table__panel">
	<?php if ( $rows ) : ?>
		<div class="loss-table__table">
			<div class="loss-table__head">
				<?php design_interera_home_the_text( 'span', 'loss-table__head-cell', design_interera_home_has_value( $section['error_heading'] ?? '' ) ? $section['error_heading'] : __( 'Типовые ошибки без проекта', 'design-interera' ), false ); ?>
				<?php design_interera_home_the_text( 'span', 'loss-table__head-cell', design_interera_home_has_value( $section['cost_heading'] ?? '' ) ? $section['cost_heading'] : __( 'Стоимость исправления', 'design-interera' ), false ); ?>
				<?php design_interera_home_the_text( 'span', 'loss-table__head-cell', design_interera_home_has_value( $section['solution_heading'] ?? '' ) ? $section['solution_heading'] : __( 'Как проект помогает избежать', 'design-interera' ), false ); ?>
			</div>
			<div class="loss-table__rows">
			<?php foreach ( $rows as $row ) : ?>
				<div class="loss-table__row">
					<div class="loss-table__error">
						<?php if ( ! empty( $row['icon'] ) ) : ?>
							<div class="loss-table__icon">
								<?php design_interera_the_image( $row['icon'], 'thumbnail', array( 'class' => 'loss-table__icon-img' ) ); ?>
							</div>
						<?php endif; ?>
						<div>
							<?php design_interera_home_the_text( 'h3', 'loss-table__row-title', $row['title'] ?? '', false ); ?>
							<?php design_interera_home_the_text( 'div', 'loss-table__row-text', $row['text'] ?? '' ); ?>
						</div>
					</div>
					<?php design_interera_home_the_text( 'strong', 'loss-table__row-value', $row['value'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'div', 'loss-table__row-solution', $row['solution'] ?? '', false ); ?>
				</div>
			<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $summary ) : ?>
		<div class="loss-table__summary">
			<?php foreach ( $summary as $item ) : ?>
				<div class="loss-table__summary-item">
					<?php if ( ! empty( $item['icon'] ) ) : ?>
						<?php design_interera_the_image( $item['icon'], 'thumbnail', array( 'class' => 'loss-table__summary-icon' ) ); ?>
					<?php endif; ?>
					<?php design_interera_home_the_text( 'strong', 'loss-table__summary-value', $item['value'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'span', 'loss-table__summary-title', $item['title'] ?? '', false ); ?>
					<?php design_interera_home_the_text( 'div', 'loss-table__summary-text', $item['text'] ?? '' ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( design_interera_home_has_value( $section['cta_title'] ?? '' ) || design_interera_home_has_value( $section['cta_text'] ?? '' ) || ! empty( $section['button_id'] ) ) : ?>
		<div class="loss-table__cta">
			<?php if ( ! empty( $section['cta_icon'] ) ) : ?>
				<?php design_interera_the_image( $section['cta_icon'], 'thumbnail', array( 'class' => 'loss-table__cta-icon' ) ); ?>
			<?php endif; ?>
			<div class="loss-table__cta-content">
				<?php design_interera_home_the_text( 'h3', 'loss-table__cta-title', $section['cta_title'] ?? '', false ); ?>
				<?php design_interera_home_the_text( 'div', 'loss-table__cta-text', $section['cta_text'] ?? '' ); ?>
			</div>
			<div class="loss-table__cta-action">
				<?php design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'loss-table__button button' ); ?>
				<?php design_interera_home_the_text( 'div', 'loss-table__button-note', $section['button_note'] ?? '', false ); ?>
			</div>
		</div>
	<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php
}

/**
 * Render SEO accordion section.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_seo_accordion( $section ) {
	$items = design_interera_home_filter_rows( $section['items'] ?? array(), array( 'title', 'content', 'links' ) );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $items ) {
		return;
	}

	$layout   = $section['acf_fc_layout'] ?? '';
	$is_open = false;

	if ( 'note_block' !== $layout ) {
		foreach ( $items as $item ) {
			if ( ! empty( $item['is_open'] ) ) {
				$is_open = true;
				break;
			}
		}
	}
	?>
	<div class="seo-accordion__items">
		<div class="seo-accordion__item<?php echo $is_open ? ' seo-accordion__item--active' : ''; ?>">
			<?php if ( design_interera_home_has_value( $section['title'] ?? '' ) ) : ?>
				<h2 class="seo-accordion__item-title">
					<button class="seo-accordion__button" type="button" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
						<span><?php echo design_interera_home_format_heading( $section['title'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="seo-accordion__control" aria-hidden="true">
							<span class="seo-accordion__control-open"><?php esc_html_e( 'Развернуть', 'design-interera' ); ?></span>
							<span class="seo-accordion__control-close"><?php esc_html_e( 'Свернуть', 'design-interera' ); ?></span>
							<span class="seo-accordion__icon"></span>
						</span>
					</button>
				</h2>
			<?php endif; ?>

			<div class="seo-accordion__content">
				<?php foreach ( $items as $item ) : ?>
					<?php design_interera_home_the_text( 'h3', 'seo-accordion__subtitle', $item['title'] ?? '' ); ?>
					<?php design_interera_home_the_text( 'div', 'seo-accordion__text', $item['content'] ?? '', false ); ?>
					<?php design_interera_home_the_link_list( $item['links'] ?? array(), 'seo-accordion' ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Render a compact repair price list.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_repair_prices( $section ) {
	$rows = design_interera_home_filter_rows( $section['rows'] ?? array(), array( 'label', 'value' ) );

	ob_start();
	design_interera_home_the_button( $section['button_id'] ?? '', $section['button_text'] ?? '', 'repair-prices__button button' );
	$button = trim( ob_get_clean() );

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && ! $rows && '' === $button ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'repair-prices__title', $section['title'] ?? '' ); ?>
	<?php if ( $rows || '' !== $button ) : ?>
		<div class="repair-prices__content">
			<?php if ( $rows ) : ?>
				<div class="repair-prices__panel">
					<div class="repair-prices__rows">
						<?php foreach ( $rows as $row ) : ?>
							<div class="repair-prices__row">
								<?php design_interera_home_the_text( 'span', 'repair-prices__label', $row['label'] ?? '', false ); ?>
								<?php design_interera_home_the_text( 'span', 'repair-prices__value', $row['value'] ?? '', false ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $button ) : ?>
				<?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Render the project example lead form.
 *
 * @param array $section Section data.
 */
function design_interera_render_home_project_example_form( $section ) {
	$form = is_array( $section['form'] ?? null ) ? $section['form'] : array();

	if ( ! design_interera_home_has_value( $section['title'] ?? '' ) && empty( $section['image'] ) && ! design_interera_home_has_value( $section['text'] ?? '' ) && ! design_interera_home_has_form( $form ) ) {
		return;
	}
	?>
	<?php design_interera_home_the_text( 'h2', 'project-example-form__title', $section['title'] ?? '' ); ?>
	<div class="project-example-form__body">
		<?php if ( ! empty( $section['image'] ) ) : ?>
			<div class="project-example-form__image">
				<?php design_interera_the_image( $section['image'], 'large', array( 'class' => 'project-example-form__img' ) ); ?>
			</div>
		<?php endif; ?>

		<div class="project-example-form__content">
			<?php design_interera_home_the_text( 'div', 'project-example-form__text', $section['text'] ?? '' ); ?>
			<?php design_interera_home_the_custom_form( $form, 'project-example-form' ); ?>
		</div>
	</div>
	<?php
}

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

/**
 * Render card rows shared by hero and other sections.
 *
 * @param array  $cards      Repeater rows.
 * @param string $block_name BEM block.
 */
function design_interera_home_the_cards( $cards, $block_name ) {
	$cards = design_interera_home_filter_rows( $cards, array( 'badge', 'title', 'text', 'points', 'image', 'button_id', 'button_text', 'button_link' ) );

	if ( ! $cards ) {
		return;
	}
	?>
	<div class="<?php echo esc_attr( $block_name . '__cards' ); ?>">
		<?php foreach ( $cards as $card ) : ?>
			<article class="<?php echo esc_attr( $block_name . '__card' ); ?>">
				<?php design_interera_home_the_text( 'span', $block_name . '__card-badge', $card['badge'] ?? '', false ); ?>
				<?php design_interera_home_the_text( 'h3', $block_name . '__card-title', $card['title'] ?? '' ); ?>
				<?php design_interera_home_the_text( 'div', $block_name . '__card-text', $card['text'] ?? '' ); ?>
				<?php design_interera_home_the_text_list( $card['points'] ?? array(), $block_name . '__card-points' ); ?>
				<?php if ( ! empty( $card['image'] ) ) : ?>
					<div class="<?php echo esc_attr( $block_name . '__card-image' ); ?>">
						<?php design_interera_the_image( $card['image'], 'medium', array( 'class' => $block_name . '__card-img' ) ); ?>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $card['button_id'] ) ) : ?>
					<?php design_interera_home_the_button( $card['button_id'], $card['button_text'] ?? '', $block_name . '__card-button button' ); ?>
				<?php else : ?>
					<?php design_interera_home_the_link( $card['button_link'] ?? '', is_array( $card['button_link'] ?? '' ) && ! empty( $card['button_link']['title'] ) ? $card['button_link']['title'] : ( $card['button_text'] ?? '' ), $block_name . '__card-link' ); ?>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Render a list of ACF link rows.
 *
 * @param array  $links      Link rows.
 * @param string $block_name BEM block.
 */
function design_interera_home_the_link_list( $links, $block_name ) {
	$links = design_interera_home_filter_rows( $links, array( 'link', 'text' ) );

	if ( ! $links ) {
		return;
	}
	?>
	<ul class="<?php echo esc_attr( $block_name . '__links' ); ?>">
		<?php foreach ( $links as $item ) : ?>
			<?php
			$link = $item['link'] ?? '';
			$url  = design_interera_get_link_url( $link );
			$text = $item['text'] ?? '';

			if ( ! design_interera_home_has_value( $text ) && is_array( $link ) && ! empty( $link['title'] ) ) {
				$text = $link['title'];
			}
			?>
			<?php if ( ! $url || ! design_interera_home_has_value( $text ) ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<li class="<?php echo esc_attr( $block_name . '__link-item' ); ?>">
				<a class="<?php echo esc_attr( $block_name . '__link' ); ?>" href="<?php echo esc_url( $url ); ?>" <?php echo design_interera_get_link_target( $link ) ? 'target="' . esc_attr( design_interera_get_link_target( $link ) ) . '" rel="noopener"' : ''; ?>>
					<?php echo esc_html( $text ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Filter repeater rows that have renderable fields.
 *
 * @param mixed $rows   Repeater rows.
 * @param array $fields Field names to check.
 * @return array
 */
function design_interera_home_filter_rows( $rows, $fields ) {
	if ( ! is_array( $rows ) || ! $rows ) {
		return array();
	}

	return array_values(
		array_filter(
			$rows,
			static function ( $row ) use ( $fields ) {
				if ( ! is_array( $row ) ) {
					return false;
				}

				foreach ( $fields as $field ) {
					if ( ! empty( $row[ $field ] ) && design_interera_home_has_value( $row[ $field ] ) ) {
						return true;
					}
				}

				return false;
			}
		)
	);
}
