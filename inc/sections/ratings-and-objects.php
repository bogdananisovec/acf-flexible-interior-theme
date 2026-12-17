<?php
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
