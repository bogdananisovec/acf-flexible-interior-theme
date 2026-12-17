<?php
/**
 * Lead capture, notifications and admin tracking.
 *
 * @package design-interera
 */

/**
 * Register AJAX handlers for public lead forms.
 */
function design_interera_register_lead_ajax_handlers() {
	add_action( 'wp_ajax_design_interera_submit_lead', 'design_interera_handle_lead_submission' );
	add_action( 'wp_ajax_nopriv_design_interera_submit_lead', 'design_interera_handle_lead_submission' );
}
add_action( 'init', 'design_interera_register_lead_ajax_handlers' );

/**
 * Handle AJAX lead submission.
 */
function design_interera_handle_lead_submission() {
	check_ajax_referer( 'design_interera_submit_lead', 'nonce' );

	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Заявка не отправлена.', 'design-interera' ),
			),
			400
		);
	}

	$raw_data = wp_unslash( $_POST );
	unset( $raw_data['action'], $raw_data['nonce'], $raw_data['website'] );

	$form_data = design_interera_sanitize_lead_data( $raw_data );
	$has_messenger_contact = in_array( $form_data['messenger'] ?? '', array( 'telegram', 'max' ), true );
	$is_messenger_entry = ! empty( $form_data['messenger_entry'] )
		&& $has_messenger_contact;
	$is_privacy_optional = ! empty( $form_data['privacy_optional'] );

	if ( ! $is_messenger_entry && ! $is_privacy_optional && empty( $form_data['privacy'] ) ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Подтвердите согласие на обработку персональных данных.', 'design-interera' ),
			),
			422
		);
	}

	if ( ! $is_messenger_entry && ! $has_messenger_contact && ! design_interera_lead_has_contact_data( $form_data ) ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Заполните телефон или email.', 'design-interera' ),
			),
			422
		);
	}

	$lead_id = design_interera_create_lead( $form_data );

	if ( is_wp_error( $lead_id ) ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Не удалось сохранить заявку. Попробуйте позже.', 'design-interera' ),
			),
			500
		);
	}

	$email_sent    = design_interera_send_lead_email( $lead_id, $form_data );

	update_post_meta( $lead_id, '_lead_email_sent', $email_sent ? '1' : '0' );

	$success_message = ! empty( $form_data['success_message'] )
		? $form_data['success_message']
		: design_interera_get_option( 'leads_success_message', esc_html__( 'Спасибо! Мы скоро свяжемся с вами.', 'design-interera' ) );

	wp_send_json_success(
		apply_filters(
			'design_interera_lead_success_response',
			array(
				'message' => $success_message,
				'lead_id' => $lead_id,
			),
			$lead_id,
			$form_data
		)
	);
}

/**
 * Sanitize lead form data recursively.
 *
 * @param array $data Raw form data.
 * @return array
 */
function design_interera_sanitize_lead_data( $data ) {
	$clean = array();

	foreach ( (array) $data as $key => $value ) {
		$key = sanitize_key( $key );

		if ( '' === $key ) {
			continue;
		}

		if ( is_array( $value ) ) {
			$clean[ $key ] = array_map( 'sanitize_text_field', array_map( 'wp_unslash', $value ) );
			continue;
		}

		if ( in_array( $key, array( 'source_url', 'source_title' ), true ) ) {
			$clean[ $key ] = sanitize_text_field( $value );
			continue;
		}

		$clean[ $key ] = sanitize_textarea_field( $value );
	}

	return $clean;
}

/**
 * Check whether a lead has at least one direct contact value.
 *
 * @param array $data Lead data.
 * @return bool
 */
function design_interera_lead_has_contact_data( $data ) {
	foreach ( array( 'phone', 'tel', 'email', 'mail' ) as $key ) {
		if ( ! empty( $data[ $key ] ) ) {
			return true;
		}
	}

	foreach ( $data as $key => $value ) {
		if ( ! is_scalar( $value ) ) {
			continue;
		}

		$value = trim( (string) $value );

		if ( '' === $value ) {
			continue;
		}

		if ( false !== strpos( $key, 'phone' ) || false !== strpos( $key, 'tel' ) || false !== strpos( $key, 'email' ) || false !== strpos( $value, '@' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Create a lead post in admin.
 *
 * @param array $data Lead data.
 * @return int|WP_Error
 */
function design_interera_create_lead( $data ) {
	$phone        = design_interera_get_lead_value_by_keys( $data, array( 'phone', 'tel' ) );
	$email        = design_interera_get_lead_value_by_keys( $data, array( 'email', 'mail' ) );
	$form_context = $data['form_context'] ?? ( $data['modal_id'] ?? '' );

	$lead_id = wp_insert_post(
		array(
			'post_type'    => 'design_lead',
			'post_status'  => 'private',
			'post_title'   => esc_html__( 'Новая заявка', 'design-interera' ),
			'post_content' => design_interera_format_lead_content( $data ),
		),
		true
	);

	if ( is_wp_error( $lead_id ) ) {
		return $lead_id;
	}

	wp_update_post(
		array(
			'ID'         => $lead_id,
			'post_title' => sprintf( esc_html__( 'Заявка #%d', 'design-interera' ), $lead_id ),
		)
	);

	update_post_meta( $lead_id, '_lead_status', 'new' );
	update_post_meta( $lead_id, '_lead_phone', $phone );
	update_post_meta( $lead_id, '_lead_email', $email );
	update_post_meta( $lead_id, '_lead_form_context', sanitize_text_field( $form_context ) );
	update_post_meta( $lead_id, '_lead_source_url', esc_url_raw( $data['source_url'] ?? '' ) );
	update_post_meta( $lead_id, '_lead_source_title', sanitize_text_field( $data['source_title'] ?? '' ) );
	update_post_meta( $lead_id, '_lead_data', $data );
	update_post_meta( $lead_id, '_lead_user_agent', isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
	update_post_meta( $lead_id, '_lead_ip', design_interera_get_lead_ip() );

	/**
	 * Fires after a lead has been created and normalized.
	 *
	 * @param int   $lead_id Lead post ID.
	 * @param array $data    Sanitized lead data.
	 */
	do_action( 'design_interera_after_lead_created', $lead_id, $data );

	return $lead_id;
}

/**
 * Find first lead value by possible field names.
 *
 * @param array $data Lead data.
 * @param array $keys Possible key fragments.
 * @return string
 */
function design_interera_get_lead_value_by_keys( $data, $keys ) {
	foreach ( $keys as $key ) {
		if ( ! empty( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
			return sanitize_text_field( $data[ $key ] );
		}
	}

	foreach ( $data as $field_key => $value ) {
		if ( ! is_scalar( $value ) ) {
			continue;
		}

		foreach ( $keys as $key ) {
			if ( false !== strpos( (string) $field_key, $key ) && '' !== trim( (string) $value ) ) {
				return sanitize_text_field( $value );
			}
		}
	}

	return '';
}

/**
 * Get visitor IP with minimal normalization.
 *
 * @return string
 */
function design_interera_get_lead_ip() {
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	$ip = is_string( $ip ) ? $ip : '';

	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Format lead content for the admin editor.
 *
 * @param array $data Lead data.
 * @return string
 */
function design_interera_format_lead_content( $data ) {
	$lines = array();

	foreach ( $data as $key => $value ) {
		if ( in_array( $key, array( 'success_message' ), true ) ) {
			continue;
		}

		$label = design_interera_format_lead_label( $key );

		if ( is_array( $value ) ) {
			$value = implode( ', ', array_map( 'sanitize_text_field', $value ) );
		}

		$value = trim( (string) $value );

		if ( '' === $value ) {
			continue;
		}

		$lines[] = $label . ': ' . $value;
	}

	return implode( "\n", $lines );
}

/**
 * Format machine field name into readable label.
 *
 * @param string $key Field key.
 * @return string
 */
function design_interera_format_lead_label( $key ) {
	$labels = array(
		'phone'        => esc_html__( 'Телефон', 'design-interera' ),
		'tel'          => esc_html__( 'Телефон', 'design-interera' ),
		'email'        => esc_html__( 'Email', 'design-interera' ),
		'name'         => esc_html__( 'Имя', 'design-interera' ),
		'messenger'    => esc_html__( 'Мессенджер', 'design-interera' ),
		'modal_id'     => esc_html__( 'Модальное окно', 'design-interera' ),
		'form_context' => esc_html__( 'Форма', 'design-interera' ),
		'source_url'   => esc_html__( 'Страница', 'design-interera' ),
		'source_title' => esc_html__( 'Заголовок страницы', 'design-interera' ),
	);

	if ( isset( $labels[ $key ] ) ) {
		return $labels[ $key ];
	}

	return ucwords( str_replace( '_', ' ', $key ) );
}

/**
 * Send lead to configured emails.
 *
 * @param int   $lead_id Lead post ID.
 * @param array $data    Lead data.
 * @return bool
 */
function design_interera_send_lead_email( $lead_id, $data ) {
	if ( ! design_interera_get_option( 'leads_email_enabled', true ) ) {
		return false;
	}

	$recipients = design_interera_get_lead_email_recipients();

	if ( ! $recipients ) {
		return false;
	}

	$subject = design_interera_get_option( 'leads_email_subject', esc_html__( 'Новая заявка с сайта', 'design-interera' ) );
	$message = design_interera_build_lead_email_notification( $lead_id );
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	return wp_mail( $recipients, $subject, $message, $headers );
}

/**
 * Parse email recipients from options.
 *
 * @return array
 */
function design_interera_get_lead_email_recipients() {
	$raw = design_interera_get_option( 'leads_email_to', '' );
	$raw = '' !== trim( (string) $raw ) ? $raw : get_option( 'admin_email' );
	$rows = preg_split( '/[\s,;]+/', (string) $raw );

	if ( ! is_array( $rows ) ) {
		return array();
	}

	return array_values( array_filter( array_map( 'sanitize_email', $rows ), 'is_email' ) );
}

/**
 * Build short email notification without full lead data.
 *
 * @param int $lead_id Lead post ID.
 * @return string
 */
function design_interera_build_lead_email_notification( $lead_id ) {
	$lines = array(
		sprintf( 'Поступила новая заявка #%d.', (int) $lead_id ),
		'',
		'Все данные заявки доступны в CRM.',
	);

	$edit_link = get_edit_post_link( $lead_id, '' );

	if ( $edit_link ) {
		$lines[] = '';
		$lines[] = 'Открыть заявку: ' . $edit_link;
	}

	return implode( "\n", $lines );
}

/**
 * Send lead to Telegram.
 *
 * @param int   $lead_id Lead post ID.
 * @param array $data    Lead data.
 * @return bool
 */
function design_interera_send_lead_telegram( $lead_id, $data ) {
	if ( ! design_interera_get_option( 'leads_telegram_enabled', false ) ) {
		return false;
	}

	$token   = trim( (string) design_interera_get_option( 'leads_telegram_bot_token', '' ) );
	$chat_id = trim( (string) design_interera_get_option( 'leads_telegram_chat_id', '' ) );

	if ( '' === $token || '' === $chat_id ) {
		return false;
	}

	$response = wp_remote_post(
		esc_url_raw( 'https://api.telegram.org/bot' . $token . '/sendMessage' ),
		array(
			'timeout' => 10,
			'body'    => array(
				'chat_id' => $chat_id,
				'text'    => design_interera_build_lead_message( $lead_id, $data ),
			),
		)
	);

	return ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) >= 200 && wp_remote_retrieve_response_code( $response ) < 300;
}

/**
 * Build readable lead notification message.
 *
 * @param int   $lead_id Lead post ID.
 * @param array $data    Lead data.
 * @return string
 */
function design_interera_build_lead_message( $lead_id, $data ) {
	$lines = array(
		sprintf( 'Новая заявка #%d', $lead_id ),
		'',
	);

	foreach ( $data as $key => $value ) {
		if ( in_array( $key, array( 'success_message' ), true ) ) {
			continue;
		}

		if ( is_array( $value ) ) {
			$value = implode( ', ', array_map( 'sanitize_text_field', $value ) );
		}

		$value = trim( (string) $value );

		if ( '' === $value ) {
			continue;
		}

		$lines[] = design_interera_format_lead_label( $key ) . ': ' . $value;
	}

	$edit_link = get_edit_post_link( $lead_id, '' );

	if ( $edit_link ) {
		$lines[] = '';
		$lines[] = 'Админка: ' . $edit_link;
	}

	return implode( "\n", $lines );
}

/**
 * Add lead admin columns.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function design_interera_lead_admin_columns( $columns ) {
	return array(
		'cb'            => $columns['cb'] ?? '',
		'title'         => esc_html__( 'Заявка', 'design-interera' ),
		'lead_status'   => esc_html__( 'Статус', 'design-interera' ),
		'lead_phone'    => esc_html__( 'Телефон', 'design-interera' ),
		'lead_email'    => esc_html__( 'Email', 'design-interera' ),
		'lead_form'     => esc_html__( 'Форма', 'design-interera' ),
		'lead_source'   => esc_html__( 'Страница', 'design-interera' ),
		'lead_delivery' => esc_html__( 'Отправка', 'design-interera' ),
		'date'          => $columns['date'] ?? esc_html__( 'Дата', 'design-interera' ),
	);
}
add_filter( 'manage_design_lead_posts_columns', 'design_interera_lead_admin_columns' );

/**
 * Read the asynchronous CRM result at display time. A bot link alone is not a delivery.
 */
function design_interera_telegram_delivery_label( $post_id ) {
	if ( get_post_meta( $post_id, '_lead_crm_manager_card_message_id', true )
		|| get_post_meta( $post_id, '_lead_telegram_sent', true ) ) {
		return __( 'Telegram: да', 'design-interera' );
	}
	if ( get_post_meta( $post_id, '_lead_crm_topic_error', true ) ) {
		return __( 'Telegram: ошибка', 'design-interera' );
	}
	return __( 'Telegram: нет подтверждения', 'design-interera' );
}

/**
 * Render lead admin columns.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 */
function design_interera_render_lead_admin_column( $column, $post_id ) {
	if ( 'lead_status' === $column ) {
		$status = get_post_meta( $post_id, '_lead_status', true );
		$labels = array(
			'new'     => __( 'Новая', 'design-interera' ),
			'in_work' => __( 'В работе', 'design-interera' ),
			'closed'  => __( 'Закрыта', 'design-interera' ),
			'spam'    => __( 'Спам', 'design-interera' ),
		);
		echo esc_html( $labels[ $status ] ?? $status );
		return;
	}

	if ( 'lead_phone' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_lead_phone', true ) ?: '—' );
		return;
	}

	if ( 'lead_email' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_lead_email', true ) ?: '—' );
		return;
	}

	if ( 'lead_form' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_lead_form_context', true ) ?: '—' );
		return;
	}

	if ( 'lead_source' === $column ) {
		$url   = get_post_meta( $post_id, '_lead_source_url', true );
		$title = get_post_meta( $post_id, '_lead_source_title', true );

		if ( $url ) {
			printf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $url ), esc_html( $title ? $title : $url ) );
			return;
		}

		echo '—';
		return;
	}

	if ( 'lead_delivery' === $column ) {
		$email    = get_post_meta( $post_id, '_lead_email_sent', true ) ? __( 'Email: да', 'design-interera' ) : __( 'Email: нет', 'design-interera' );
		$telegram = design_interera_telegram_delivery_label( $post_id );
		echo esc_html( $email . ', ' . $telegram );
	}
}
add_action( 'manage_design_lead_posts_custom_column', 'design_interera_render_lead_admin_column', 10, 2 );

/**
 * Add lead details metabox.
 */
function design_interera_add_lead_metaboxes() {
	add_meta_box(
		'design-interera-lead-status',
		esc_html__( 'Статус заявки', 'design-interera' ),
		'design_interera_render_lead_status_metabox',
		'design_lead',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes_design_lead', 'design_interera_add_lead_metaboxes' );

/**
 * Render lead status metabox.
 *
 * @param WP_Post $post Lead post.
 */
function design_interera_render_lead_status_metabox( $post ) {
	$status = get_post_meta( $post->ID, '_lead_status', true );
	$status = $status ? $status : 'new';
	$options = array(
		'new'      => esc_html__( 'Новая', 'design-interera' ),
		'in_work'  => esc_html__( 'В работе', 'design-interera' ),
		'closed'   => esc_html__( 'Закрыта', 'design-interera' ),
		'spam'     => esc_html__( 'Спам', 'design-interera' ),
	);

	wp_nonce_field( 'design_interera_save_lead_status', 'design_interera_lead_status_nonce' );
	?>
	<p>
		<label class="screen-reader-text" for="design-interera-lead-status">
			<?php esc_html_e( 'Статус заявки', 'design-interera' ); ?>
		</label>
		<select id="design-interera-lead-status" name="design_interera_lead_status" style="width: 100%;">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php
}

/**
 * Save lead status.
 *
 * @param int $post_id Lead post ID.
 */
function design_interera_save_lead_status( $post_id ) {
	if ( ! isset( $_POST['design_interera_lead_status_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['design_interera_lead_status_nonce'] ) ), 'design_interera_save_lead_status' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$status = isset( $_POST['design_interera_lead_status'] ) ? sanitize_key( wp_unslash( $_POST['design_interera_lead_status'] ) ) : 'new';
	$allowed = array( 'new', 'in_work', 'closed', 'spam' );

	update_post_meta( $post_id, '_lead_status', in_array( $status, $allowed, true ) ? $status : 'new' );
}
add_action( 'save_post_design_lead', 'design_interera_save_lead_status' );
