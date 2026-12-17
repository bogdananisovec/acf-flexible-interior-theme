<?php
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
