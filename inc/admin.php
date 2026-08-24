<?php
/**
 * Admin-only theme helpers.
 *
 * @package design-interera
 */

/**
 * Register global content settings for single object pages.
 */
function design_interera_register_object_page_content_options() {
	if ( ! function_exists( 'acf_add_options_page' ) ) {
		return;
	}

	acf_add_options_page(
		array(
			'page_title' => __( 'Контент на странице объекта', 'design-interera' ),
			'menu_title' => __( 'Контент страницы объекта', 'design-interera' ),
			'menu_slug'  => 'object-page-content',
			'capability' => 'edit_pages',
			'redirect'   => false,
			'icon_url'   => 'dashicons-portfolio',
			'position'   => 31,
		)
	);
}
add_action( 'acf/init', 'design_interera_register_object_page_content_options' );

/**
 * Enqueue ACF editor helpers in the admin.
 *
 * @param string $hook_suffix Current admin page hook.
 */
function design_interera_enqueue_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	wp_enqueue_script(
		'design-interera-admin-acf',
		get_template_directory_uri() . '/assets/js/admin-acf.js',
		array( 'jquery', 'acf-input' ),
		_S_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'design_interera_enqueue_admin_assets' );

/**
 * Add an internal admin note field for pages.
 */
function design_interera_add_page_admin_note_metabox() {
	add_meta_box(
		'design-interera-page-admin-note',
		esc_html__( 'Комментарий админа', 'design-interera' ),
		'design_interera_render_page_admin_note_metabox',
		'page',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes_page', 'design_interera_add_page_admin_note_metabox' );

/**
 * Render the internal admin note metabox.
 *
 * @param WP_Post $post Current post object.
 */
function design_interera_render_page_admin_note_metabox( $post ) {
	$note = get_post_meta( $post->ID, '_design_interera_admin_note', true );

	wp_nonce_field( 'design_interera_save_page_admin_note', 'design_interera_admin_note_nonce' );
	?>
	<p>
		<label class="screen-reader-text" for="design-interera-admin-note">
			<?php esc_html_e( 'Комментарий админа', 'design-interera' ); ?>
		</label>
		<textarea
			id="design-interera-admin-note"
			name="design_interera_admin_note"
			rows="5"
			style="width: 100%;"
			placeholder="<?php esc_attr_e( 'Заметка видна только в админке.', 'design-interera' ); ?>"
		><?php echo esc_textarea( $note ); ?></textarea>
	</p>
	<p class="description">
		<?php esc_html_e( 'Внутренняя заметка. На сайте не выводится.', 'design-interera' ); ?>
	</p>
	<?php
}

/**
 * Save the internal admin note for pages.
 *
 * @param int $post_id Current post ID.
 */
function design_interera_save_page_admin_note( $post_id ) {
	if ( ! isset( $_POST['design_interera_admin_note_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['design_interera_admin_note_nonce'] ) ), 'design_interera_save_page_admin_note' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['design_interera_admin_note'] ) ) {
		$note = sanitize_textarea_field( wp_unslash( $_POST['design_interera_admin_note'] ) );

		if ( '' !== $note ) {
			update_post_meta( $post_id, '_design_interera_admin_note', $note );
			return;
		}
	}

	delete_post_meta( $post_id, '_design_interera_admin_note' );
}
add_action( 'save_post_page', 'design_interera_save_page_admin_note' );

/**
 * Add the internal admin note column to the pages list table.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function design_interera_add_page_admin_note_column( $columns ) {
	$new_columns = array();

	foreach ( $columns as $key => $label ) {
		$new_columns[ $key ] = $label;

		if ( 'title' === $key ) {
			$new_columns['design_interera_admin_note'] = esc_html__( 'Комментарий админа', 'design-interera' );
		}
	}

	return $new_columns;
}
add_filter( 'manage_pages_columns', 'design_interera_add_page_admin_note_column' );

/**
 * Render the internal admin note column.
 *
 * @param string $column_name Current column name.
 * @param int    $post_id     Current post ID.
 */
function design_interera_render_page_admin_note_column( $column_name, $post_id ) {
	if ( 'design_interera_admin_note' !== $column_name ) {
		return;
	}

	$note = get_post_meta( $post_id, '_design_interera_admin_note', true );

	if ( '' === $note ) {
		echo '&mdash;';
		return;
	}

	echo esc_html( wp_trim_words( $note, 18, '...' ) );
}
add_action( 'manage_pages_custom_column', 'design_interera_render_page_admin_note_column', 10, 2 );

/**
 * Add a top-level SEO overview page for editable content.
 */
function design_interera_add_pages_seo_admin_page() {
	add_menu_page(
		esc_html__( 'SEO контента', 'design-interera' ),
		esc_html__( 'SEO контента', 'design-interera' ),
		'edit_pages',
		'design-interera-content-seo',
		'design_interera_render_pages_seo_admin_page',
		'dashicons-search',
		58
	);
}
add_action( 'admin_menu', 'design_interera_add_pages_seo_admin_page' );

/**
 * Render the pages SEO overview page.
 */
function design_interera_render_pages_seo_admin_page() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'design-interera' ) );
	}

	$import_result = array();

	if ( isset( $_POST['design_interera_seo_import_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['design_interera_seo_import_nonce'] ) ), 'design_interera_import_content_seo' ) ) {
		$import_result = design_interera_import_content_seo_csv();
	}

	if ( isset( $_POST['design_interera_pages_seo_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['design_interera_pages_seo_nonce'] ) ), 'design_interera_save_pages_seo' ) ) {
		design_interera_save_pages_seo_admin_page();
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'SEO-данные сохранены.', 'design-interera' ) . '</p></div>';
	}

	$content_items = get_posts(
		array(
			'post_type'   => array( 'page', 'post' ),
			'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
			'numberposts' => -1,
			'orderby'     => 'post_type title',
			'order'       => 'ASC',
		)
	);

	$export_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=design_interera_export_content_seo' ),
		'design_interera_export_content_seo'
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SEO контента', 'design-interera' ); ?></h1>
		<p>
			<?php esc_html_e( 'Здесь собраны H1 из первого hero-блока страниц и записей, а также метатеги Yoast SEO.', 'design-interera' ); ?>
		</p>

		<?php if ( $import_result ) : ?>
			<div class="notice <?php echo empty( $import_result['errors'] ) ? 'notice-success' : 'notice-warning'; ?> is-dismissible">
				<p>
					<?php
					printf(
						esc_html__( 'Импорт завершён. Обновлено: %1$d. Пропущено: %2$d. Ошибок: %3$d.', 'design-interera' ),
						absint( $import_result['updated'] ?? 0 ),
						absint( $import_result['skipped'] ?? 0 ),
						count( $import_result['errors'] ?? array() )
					);
					?>
				</p>
				<?php if ( ! empty( $import_result['errors'] ) ) : ?>
					<ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', $import_result['errors'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div style="display:flex;gap:12px;align-items:center;margin:18px 0;">
			<a class="button button-secondary" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Выгрузить CSV', 'design-interera' ); ?></a>
			<form method="post" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:center;">
				<?php wp_nonce_field( 'design_interera_import_content_seo', 'design_interera_seo_import_nonce' ); ?>
				<input type="file" name="design_interera_seo_csv" accept=".csv,text/csv" required>
				<label><input type="checkbox" name="design_interera_seo_clear_empty" value="1"> <?php esc_html_e( 'Очищать данные пустыми ячейками', 'design-interera' ); ?></label>
				<button class="button button-secondary" type="submit"><?php esc_html_e( 'Загрузить CSV', 'design-interera' ); ?></button>
			</form>
		</div>

		<form method="post">
			<?php wp_nonce_field( 'design_interera_save_pages_seo', 'design_interera_pages_seo_nonce' ); ?>

			<table class="widefat striped">
				<thead>
					<tr>
						<th style="width: 22%;"><?php esc_html_e( 'Материал', 'design-interera' ); ?></th>
						<th style="width: 26%;"><?php esc_html_e( 'H1', 'design-interera' ); ?></th>
						<th style="width: 26%;"><?php esc_html_e( 'Yoast SEO Title', 'design-interera' ); ?></th>
						<th style="width: 26%;"><?php esc_html_e( 'Yoast Meta Description', 'design-interera' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $content_items as $page ) : ?>
						<?php
						$page_h1          = design_interera_get_page_h1( $page->ID );
						$yoast_title      = get_post_meta( $page->ID, '_yoast_wpseo_title', true );
						$yoast_metadesc   = get_post_meta( $page->ID, '_yoast_wpseo_metadesc', true );
						$edit_link        = get_edit_post_link( $page->ID );
						$h1_field_found   = design_interera_get_page_h1_field_name( $page->ID );
						$h1_input_name    = 'design_interera_pages_seo[' . absint( $page->ID ) . '][h1]';
						$title_input_name = 'design_interera_pages_seo[' . absint( $page->ID ) . '][yoast_title]';
						$desc_input_name  = 'design_interera_pages_seo[' . absint( $page->ID ) . '][yoast_metadesc]';
						?>
						<tr>
							<td>
								<strong>
									<?php if ( $edit_link ) : ?>
										<a href="<?php echo esc_url( $edit_link ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( get_the_title( $page ) ); ?>
									<?php endif; ?>
								</strong>
								<br>
								<span class="description"><?php echo esc_html( 'page' === $page->post_type ? __( 'Страница', 'design-interera' ) : __( 'Запись', 'design-interera' ) ); ?>, ID: <?php echo absint( $page->ID ); ?></span>
								<br><code><?php echo esc_html( $page->post_name ); ?></code>
								<?php if ( ! $h1_field_found ) : ?>
									<p class="description"><?php esc_html_e( 'Hero H1 не найден. Поле H1 не будет сохранено.', 'design-interera' ); ?></p>
								<?php endif; ?>
							</td>
							<td>
								<textarea
									name="<?php echo esc_attr( $h1_input_name ); ?>"
									rows="3"
									style="width: 100%;"
									<?php disabled( ! $h1_field_found ); ?>
								><?php echo esc_textarea( $page_h1 ); ?></textarea>
							</td>
							<td>
								<textarea name="<?php echo esc_attr( $title_input_name ); ?>" rows="3" style="width: 100%;"><?php echo esc_textarea( $yoast_title ); ?></textarea>
							</td>
							<td>
								<textarea name="<?php echo esc_attr( $desc_input_name ); ?>" rows="3" style="width: 100%;"><?php echo esc_textarea( $yoast_metadesc ); ?></textarea>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php submit_button( esc_html__( 'Сохранить SEO-данные', 'design-interera' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Save page SEO data from the overview page.
 */
function design_interera_save_pages_seo_admin_page() {
	if ( empty( $_POST['design_interera_pages_seo'] ) || ! is_array( $_POST['design_interera_pages_seo'] ) ) {
		return;
	}

	$pages_data = wp_unslash( $_POST['design_interera_pages_seo'] );

	foreach ( $pages_data as $post_id => $data ) {
		$post_id = absint( $post_id );

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! is_array( $data ) ) {
			continue;
		}

		if ( isset( $data['h1'] ) ) {
			design_interera_update_page_h1( $post_id, wp_kses_post( $data['h1'] ) );
		}

		$yoast_title = isset( $data['yoast_title'] ) ? sanitize_text_field( $data['yoast_title'] ) : '';
		if ( '' !== $yoast_title ) {
			update_post_meta( $post_id, '_yoast_wpseo_title', $yoast_title );
		} else {
			delete_post_meta( $post_id, '_yoast_wpseo_title' );
		}

		$yoast_metadesc = isset( $data['yoast_metadesc'] ) ? sanitize_textarea_field( $data['yoast_metadesc'] ) : '';
		if ( '' !== $yoast_metadesc ) {
			update_post_meta( $post_id, '_yoast_wpseo_metadesc', $yoast_metadesc );
		} else {
			delete_post_meta( $post_id, '_yoast_wpseo_metadesc' );
		}
	}
}

/**
 * Export page and post SEO data to an Excel-compatible CSV file.
 */
function design_interera_export_content_seo_csv() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'design-interera' ) );
	}

	check_admin_referer( 'design_interera_export_content_seo' );

	$items = get_posts(
		array(
			'post_type'   => array( 'page', 'post' ),
			'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
			'numberposts' => -1,
			'orderby'     => 'post_type title',
			'order'       => 'ASC',
		)
	);

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="design-interera-seo-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$output = fopen( 'php://output', 'w' );

	if ( false === $output ) {
		wp_die( esc_html__( 'Не удалось сформировать CSV.', 'design-interera' ) );
	}

	fwrite( $output, "\xEF\xBB\xBF" );
	fputcsv( $output, array( 'post_id', 'post_type', 'status', 'title', 'url', 'slug', 'h1', 'yoast_title', 'yoast_metadesc' ), ';' );

	foreach ( $items as $item ) {
		$row = array(
			$item->ID,
			$item->post_type,
			$item->post_status,
			design_interera_prepare_content_seo_csv_value( get_the_title( $item ) ),
			get_permalink( $item ),
			$item->post_name,
			design_interera_prepare_content_seo_csv_value( design_interera_get_page_h1( $item->ID ) ),
			design_interera_prepare_content_seo_csv_value( get_post_meta( $item->ID, '_yoast_wpseo_title', true ) ),
			design_interera_prepare_content_seo_csv_value( get_post_meta( $item->ID, '_yoast_wpseo_metadesc', true ) ),
		);

		fputcsv( $output, $row, ';' );
	}

	fclose( $output );
	exit;
}
add_action( 'admin_post_design_interera_export_content_seo', 'design_interera_export_content_seo_csv' );

/**
 * Protect spreadsheet cells from being interpreted as formulas.
 *
 * @param mixed $value Cell value.
 * @return string
 */
function design_interera_prepare_content_seo_csv_value( $value ) {
	$value = (string) $value;

	if ( preg_match( '/^[=+\-@]/', $value ) ) {
		return "'" . $value;
	}

	return $value;
}

/**
 * Restore a value protected during CSV export.
 *
 * @param mixed $value Cell value.
 * @return string
 */
function design_interera_restore_content_seo_csv_value( $value ) {
	$value = trim( (string) $value );

	if ( preg_match( "/^'([=+\-@])/", $value ) ) {
		return substr( $value, 1 );
	}

	return $value;
}

/**
 * Import page and post SEO data from CSV.
 *
 * @return array Import counters and errors.
 */
function design_interera_import_content_seo_csv() {
	$result = array(
		'updated' => 0,
		'skipped' => 0,
		'errors'  => array(),
	);

	if ( ! current_user_can( 'edit_pages' ) ) {
		$result['errors'][] = __( 'Недостаточно прав для импорта.', 'design-interera' );
		return $result;
	}

	if ( empty( $_FILES['design_interera_seo_csv']['tmp_name'] ) || UPLOAD_ERR_OK !== (int) ( $_FILES['design_interera_seo_csv']['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
		$result['errors'][] = __( 'CSV-файл не был загружен.', 'design-interera' );
		return $result;
	}

	$file_name = sanitize_file_name( wp_unslash( $_FILES['design_interera_seo_csv']['name'] ?? '' ) );
	$file_size = (int) ( $_FILES['design_interera_seo_csv']['size'] ?? 0 );
	$tmp_name  = (string) $_FILES['design_interera_seo_csv']['tmp_name'];

	if ( 'csv' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) || $file_size > 5 * MB_IN_BYTES || ! is_uploaded_file( $tmp_name ) ) {
		$result['errors'][] = __( 'Разрешён только CSV-файл размером до 5 МБ.', 'design-interera' );
		return $result;
	}

	$handle = fopen( $tmp_name, 'r' );

	if ( false === $handle ) {
		$result['errors'][] = __( 'Не удалось прочитать CSV-файл.', 'design-interera' );
		return $result;
	}

	$first_line = (string) fgets( $handle );
	$delimiter  = substr_count( $first_line, ';' ) >= substr_count( $first_line, ',' ) ? ';' : ',';
	rewind( $handle );
	$headers = fgetcsv( $handle, 0, $delimiter );

	if ( ! is_array( $headers ) ) {
		fclose( $handle );
		$result['errors'][] = __( 'В CSV отсутствует строка заголовков.', 'design-interera' );
		return $result;
	}

	$headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $headers[0] );
	$headers    = array_map( 'sanitize_key', $headers );

	if ( ! in_array( 'post_id', $headers, true ) || ! in_array( 'post_type', $headers, true ) ) {
		fclose( $handle );
		$result['errors'][] = __( 'В CSV обязательны столбцы post_id и post_type.', 'design-interera' );
		return $result;
	}

	$clear_empty = ! empty( $_POST['design_interera_seo_clear_empty'] );
	$line_number = 1;

	while ( false !== ( $values = fgetcsv( $handle, 0, $delimiter ) ) ) {
		$line_number++;

		if ( 1 === count( $values ) && '' === trim( (string) $values[0] ) ) {
			continue;
		}

		$values = array_pad( $values, count( $headers ), '' );
		$row    = array_combine( $headers, array_slice( $values, 0, count( $headers ) ) );
		$post_id = absint( $row['post_id'] ?? 0 );
		$post    = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post' ), true ) || $post->post_type !== sanitize_key( $row['post_type'] ?? '' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			$result['skipped']++;
			$result['errors'][] = sprintf( __( 'Строка %d: материал не найден, тип не совпадает или нет прав.', 'design-interera' ), $line_number );
			continue;
		}

		$row_updated = false;

		foreach ( array( 'h1', 'yoast_title', 'yoast_metadesc' ) as $field ) {
			if ( ! array_key_exists( $field, $row ) ) {
				continue;
			}

			$value = design_interera_restore_content_seo_csv_value( $row[ $field ] );

			if ( '' === $value && ! $clear_empty ) {
				continue;
			}

			if ( 'h1' === $field ) {
				if ( design_interera_get_page_h1_field_name( $post_id ) ) {
					design_interera_update_page_h1( $post_id, wp_kses_post( $value ) );
					$row_updated = true;
				}
				continue;
			}

			$meta_key = 'yoast_title' === $field ? '_yoast_wpseo_title' : '_yoast_wpseo_metadesc';
			$value    = 'yoast_title' === $field ? sanitize_text_field( $value ) : sanitize_textarea_field( $value );

			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $value );
			}

			$row_updated = true;
		}

		if ( $row_updated ) {
			$result['updated']++;
		} else {
			$result['skipped']++;
		}
	}

	fclose( $handle );
	return $result;
}

/**
 * Get the first hero H1 from supported ACF section fields.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function design_interera_get_page_h1( $post_id ) {
	$field_name = design_interera_get_page_h1_field_name( $post_id );

	if ( ! $field_name || ! function_exists( 'get_field' ) ) {
		return '';
	}

	$sections = get_field( $field_name, $post_id );

	if ( ! is_array( $sections ) ) {
		return '';
	}

	foreach ( $sections as $section ) {
		if ( isset( $section['acf_fc_layout'] ) && 'hero' === $section['acf_fc_layout'] ) {
			return isset( $section['title'] ) ? (string) $section['title'] : '';
		}
	}

	return '';
}

/**
 * Update the first hero H1 in supported ACF section fields.
 *
 * @param int    $post_id Page ID.
 * @param string $h1      New H1.
 */
function design_interera_update_page_h1( $post_id, $h1 ) {
	if ( ! function_exists( 'get_field' ) || ! function_exists( 'update_field' ) ) {
		return;
	}

	$field_name = design_interera_get_page_h1_field_name( $post_id );

	if ( ! $field_name ) {
		return;
	}

	$sections = get_field( $field_name, $post_id );

	if ( ! is_array( $sections ) ) {
		return;
	}

	foreach ( $sections as $index => $section ) {
		if ( isset( $section['acf_fc_layout'] ) && 'hero' === $section['acf_fc_layout'] ) {
			$sections[ $index ]['title'] = $h1;
			update_field( $field_name, $sections, $post_id );
			return;
		}
	}
}

/**
 * Find an ACF flexible content field that contains a hero layout.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function design_interera_get_page_h1_field_name( $post_id ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}

	$section_fields = apply_filters(
		'design_interera_page_h1_section_fields',
		array(
			'home_sections',
			'page_sections',
			'article_sections',
		)
	);

	foreach ( $section_fields as $field_name ) {
		$sections = get_field( $field_name, $post_id );

		if ( ! is_array( $sections ) ) {
			continue;
		}

		foreach ( $sections as $section ) {
			if ( isset( $section['acf_fc_layout'] ) && 'hero' === $section['acf_fc_layout'] ) {
				return $field_name;
			}
		}
	}

	return '';
}

/**
 * Get choices for fields that select a global button.
 *
 * @return array
 */
function design_interera_get_global_button_choices() {
	if ( ! function_exists( 'get_field' ) ) {
		return array();
	}

	$buttons = get_field( 'global_buttons', 'option' );

	if ( ! is_array( $buttons ) ) {
		return array();
	}

	$choices = array();

	foreach ( $buttons as $button ) {
		if ( empty( $button['button_id'] ) ) {
			continue;
		}

		if ( isset( $button['is_active'] ) && ! $button['is_active'] ) {
			continue;
		}

		$button_id = sanitize_key( $button['button_id'] );

		if ( '' === $button_id ) {
			continue;
		}

		$label = $button_id;

		if ( ! empty( $button['admin_title'] ) ) {
			$label = sanitize_text_field( $button['admin_title'] );
		} elseif ( ! empty( $button['text'] ) ) {
			$label = sanitize_text_field( $button['text'] );
		}

		$choices[ $button_id ] = sprintf( '%1$s (%2$s)', $label, $button_id );
	}

	return $choices;
}

/**
 * Populate ACF select fields with global button choices.
 *
 * @param array $field ACF field settings.
 * @return array
 */
function design_interera_load_global_button_select_field( $field ) {
	$field['choices'] = design_interera_get_global_button_choices();

	return $field;
}

$design_interera_global_button_select_field_keys = array(
	'field_home_hero_button_id',
	'field_home_hero_card_button_id',
	'field_home_cards_grid_button_id',
	'field_home_before_after_item_button_id',
	'field_home_objects_button_id',
	'field_home_reviews_button_id',
	'field_home_tariffs_item_button_id',
	'field_home_people_item_button_id',
	'field_home_cta_button_id',
	'field_article_hero_button_id',
	'field_article_cta_button_id',
	'field_article_objects_button_id',
	'field_article_people_item_button_id',
	'field_article_project_result_button_id',
	'field_article_image_cta_button_id',
	'field_article_style_cta_button_id',
	'field_article_expert_cta_button_id',
	'field_design_rooms_hero_button_id',
	'field_design_rooms_hero_card_button_id',
	'field_design_rooms_object_examples_button_id',
	'field_design_rooms_objects_button_id',
	'field_design_rooms_suitable_objects_button_id',
	'field_design_rooms_project_includes_button_id',
	'field_design_rooms_process_after_finish_button_id',
	'field_design_rooms_design_project_steps_button_id',
	'field_design_rooms_design_project_steps_secondary_button_id',
	'field_design_rooms_possible_losses_button_id',
	'field_design_rooms_design_tariffs_item_button_id',
	'field_design_rooms_project_cost_packages_item_button_id',
	'field_design_rooms_client_reviews_button_id',
	'field_design_rooms_page_cta_button_id',
	'field_design_rooms_cards_grid_button_id',
	'field_design_rooms_tariffs_item_button_id',
	'field_design_rooms_reviews_button_id',
	'field_design_rooms_cta_button_id',
	'field_services_hero_button_id',
	'field_services_hero_card_button_id',
	'field_services_cards_grid_button_id',
	'field_services_specialist_directions_button_id',
	'field_services_service_steps_button_id',
	'field_services_service_steps_secondary_button_id',
	'field_services_project_before_after_item_button_id',
	'field_services_object_examples_button_id',
	'field_services_design_tariffs_item_button_id',
	'field_services_service_cost_packages_item_button_id',
	'field_services_client_reviews_button_id',
	'field_services_page_cta_button_id',
	'field_services_before_after_item_button_id',
	'field_services_objects_button_id',
	'field_services_tariffs_item_button_id',
	'field_services_people_item_button_id',
	'field_services_reviews_button_id',
	'field_services_cta_button_id',
	'field_prices_hero_button_id',
	'field_prices_hero_card_button_id',
	'field_prices_cta_button_id',
	'field_prices_calculator_button_id',
	'field_prices_loss_table_button_id',
	'field_prices_project_budget_examples_button_id',
	'field_prices_possible_losses_button_id',
	'field_prices_design_tariffs_item_button_id',
	'field_prices_interior_cost_packages_item_button_id',
	'field_prices_client_reviews_button_id',
	'field_prices_page_cta_button_id',
	'field_prices_objects_button_id',
	'field_prices_tariffs_item_button_id',
	'field_prices_reviews_button_id',
	'field_portfolio_hero_button_id',
	'field_portfolio_hero_card_button_id',
	'field_portfolio_portfolio_objects_button_id',
	'field_portfolio_design_tariffs_item_button_id',
	'field_portfolio_portfolio_cost_packages_item_button_id',
	'field_portfolio_page_cta_button_id',
	'field_portfolio_objects_button_id',
	'field_portfolio_tariffs_item_button_id',
	'field_portfolio_cta_button_id',
	'field_contacts_contact_cta_button_id',
	'field_contacts_cta_button_id',
	'field_reviews_page_hero_button_id',
	'field_reviews_page_hero_card_button_id',
	'field_reviews_page_reviews_button_id',
	'field_reviews_page_cta_button_id',
	'field_design_object_content_repair_prices_button_id',
);

foreach ( $design_interera_global_button_select_field_keys as $design_interera_global_button_select_field_key ) {
	add_filter( 'acf/load_field/key=' . $design_interera_global_button_select_field_key, 'design_interera_load_global_button_select_field' );
}

/**
 * Keep inner page hero variants aligned with page designs.
 *
 * @param array $field ACF field settings.
 * @return array
 */
function design_interera_load_inner_hero_variant_field( $field ) {
	$field['choices']       = array(
		'cover' => esc_html__( 'Фоновое изображение с контентом слева', 'design-interera' ),
	);
	$field['default_value'] = 'cover';

	return $field;
}

/**
 * Normalize legacy saved inner hero variants.
 *
 * @param mixed $value ACF field value.
 * @return string
 */
function design_interera_load_inner_hero_variant_value( $value ) {
	return 'cover';
}

/**
 * Hide fixed hero variant field for the services page.
 *
 * @param array $field ACF field settings.
 * @return false
 */
function design_interera_hide_services_hero_variant_field( $field ) {
	return false;
}

/**
 * Hide legacy fields that do not match the services page designer-value block design.
 *
 * @param array $field ACF field settings.
 * @return false
 */
function design_interera_hide_services_designer_value_legacy_field( $field ) {
	return false;
}

/**
 * Keep services page designer-value card columns limited to the page design.
 *
 * @param array $field ACF field settings.
 * @return array
 */
function design_interera_load_services_designer_value_columns_field( $field ) {
	$field['label']         = esc_html__( 'Колонки карточек', 'design-interera' );
	$field['instructions']  = esc_html__( 'Для блока по дизайну: две или три колонки.', 'design-interera' );
	$field['choices']       = array(
		'2' => esc_html__( '2 колонки', 'design-interera' ),
		'3' => esc_html__( '3 колонки', 'design-interera' ),
	);
	$field['default_value'] = '2';
	$field['return_format'] = 'value';

	return $field;
}

$design_interera_inner_hero_variant_field_keys = array(
	'field_design_rooms_hero_variant',
	'field_services_hero_variant',
	'field_prices_hero_variant',
	'field_portfolio_hero_variant',
);

foreach ( $design_interera_inner_hero_variant_field_keys as $design_interera_inner_hero_variant_field_key ) {
	add_filter( 'acf/load_field/key=' . $design_interera_inner_hero_variant_field_key, 'design_interera_load_inner_hero_variant_field' );
	add_filter( 'acf/load_value/key=' . $design_interera_inner_hero_variant_field_key, 'design_interera_load_inner_hero_variant_value' );
}

add_filter( 'acf/prepare_field/key=field_services_hero_variant', 'design_interera_hide_services_hero_variant_field' );
$design_interera_designer_value_columns_field_keys = array(
	'field_services_designer_value_cards_columns',
	'field_design_rooms_suitable_objects_columns',
	'field_design_rooms_process_after_finish_columns',
);

foreach ( $design_interera_designer_value_columns_field_keys as $design_interera_designer_value_columns_field_key ) {
	add_filter( 'acf/load_field/key=' . $design_interera_designer_value_columns_field_key, 'design_interera_load_services_designer_value_columns_field' );
}

$design_interera_services_designer_value_legacy_field_keys = array(
	'field_services_designer_value_cards_button_id',
	'field_services_designer_value_cards_button_text',
	'field_services_designer_value_cards_item_list_layout',
	'field_services_designer_value_cards_item_list_items',
	'field_services_designer_value_cards_item_link',
	'field_services_designer_value_cards_item_eyebrow',
	'field_services_designer_value_cards_item_icon',
	'field_services_designer_value_cards_item_button_text',
	'field_services_designer_value_cards_item_extra_class',
);

foreach ( $design_interera_services_designer_value_legacy_field_keys as $design_interera_services_designer_value_legacy_field_key ) {
	add_filter( 'acf/prepare_field/key=' . $design_interera_services_designer_value_legacy_field_key, 'design_interera_hide_services_designer_value_legacy_field' );
}

$design_interera_services_cost_legacy_field_keys = array(
	'field_services_service_cost_packages_item_top_text',
	'field_services_service_cost_packages_item_note',
	'field_services_service_cost_packages_item_footer_label',
);

foreach ( $design_interera_services_cost_legacy_field_keys as $design_interera_services_cost_legacy_field_key ) {
	add_filter( 'acf/prepare_field/key=' . $design_interera_services_cost_legacy_field_key, 'design_interera_hide_services_designer_value_legacy_field' );
}
