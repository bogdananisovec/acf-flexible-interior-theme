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

require_once __DIR__ . '/sections/formatting.php';
require_once __DIR__ . '/sections/ratings-and-objects.php';
require_once __DIR__ . '/sections/forms.php';
require_once __DIR__ . '/sections/quiz.php';
require_once __DIR__ . '/sections/scroll-hero.php';
require_once __DIR__ . '/sections/hero.php';
require_once __DIR__ . '/sections/cards-and-steps.php';
require_once __DIR__ . '/sections/tariffs.php';
require_once __DIR__ . '/sections/reviews.php';
require_once __DIR__ . '/sections/projects.php';
require_once __DIR__ . '/sections/articles.php';
require_once __DIR__ . '/sections/calls-to-action.php';
require_once __DIR__ . '/sections/pricing.php';
require_once __DIR__ . '/sections/contacts.php';
require_once __DIR__ . '/sections/lists.php';
