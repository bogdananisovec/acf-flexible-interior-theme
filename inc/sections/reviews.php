<?php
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
