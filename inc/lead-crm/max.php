<?php
/**
 * MAX bridge for the optional lead CRM.
 *
 * @package design-interera
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DESIGN_INTERERA_LEAD_CRM_MAX_API = 'https://platform-api2.max.ru';

function design_interera_lead_crm_max_is_ready() {
	$settings = design_interera_lead_crm_get_settings();

	return design_interera_lead_crm_is_enabled()
		&& ! empty( $settings['max_enabled'] )
		&& '' !== trim( (string) $settings['max_bot_token'] )
		&& '' !== trim( (string) $settings['max_bot_username'] );
}

function design_interera_lead_crm_normalize_max_username( $username ) {
	$username = ltrim( trim( (string) $username ), '@' );

	return preg_replace( '/[^A-Za-z0-9_]/', '', $username );
}

function design_interera_lead_crm_get_max_url( $lead_id ) {
	if ( ! design_interera_lead_crm_max_is_ready() ) {
		return '';
	}

	$settings = design_interera_lead_crm_get_settings();
	$username = design_interera_lead_crm_normalize_max_username( $settings['max_bot_username'] );

	return 'https://max.ru/' . rawurlencode( $username ) . '?start=' . rawurlencode( design_interera_lead_crm_get_start_payload( $lead_id ) );
}

function design_interera_lead_crm_max_success_response( $response, $lead_id ) {
	$max_url = design_interera_lead_crm_get_max_url( $lead_id );

	if ( $max_url ) {
		$response['messengers']        = isset( $response['messengers'] ) && is_array( $response['messengers'] ) ? $response['messengers'] : array();
		$response['messengers']['max'] = array(
			'label' => esc_html__( 'Получить результат в MAX', 'design-interera' ),
			'url'   => $max_url,
		);
	}

	return $response;
}
add_filter( 'design_interera_lead_success_response', 'design_interera_lead_crm_max_success_response', 20, 2 );

function design_interera_lead_crm_max_request( $method, $path, $body = null ) {
	$settings = design_interera_lead_crm_get_settings();
	$token    = trim( (string) $settings['max_bot_token'] );

	if ( '' === $token ) {
		return new WP_Error( 'max_token_missing', __( 'Не указан токен MAX.', 'design-interera' ) );
	}

	$args = array(
		'method'  => strtoupper( $method ),
		'timeout' => 15,
		'headers' => array(
			'Authorization' => $token,
			'Content-Type'  => 'application/json; charset=utf-8',
		),
	);

	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body, JSON_UNESCAPED_UNICODE );
	}

	$webhook_url = esc_url_raw( (string) ( $settings['max_webhook_url'] ?? '' ) );
	$api_base    = DESIGN_INTERERA_LEAD_CRM_MAX_API;

	if ( $webhook_url && preg_match( '#^https://[^/]+/max/?$#i', $webhook_url ) ) {
		$api_base = preg_replace( '#/max/?$#i', '/max-api', $webhook_url );
	}

	$response = wp_remote_request( $api_base . $path, $args );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$raw  = wp_remote_retrieve_body( $response );
	$json = json_decode( $raw, true );

	if ( $code < 200 || $code >= 300 ) {
		return new WP_Error(
			'max_api_error',
			__( 'MAX API вернул ошибку.', 'design-interera' ),
			array(
				'code' => $code,
				'body' => is_array( $json ) ? $json : mb_substr( (string) $raw, 0, 2000 ),
			)
		);
	}

	return is_array( $json ) ? $json : array( 'success' => true );
}

function design_interera_lead_crm_max_send_message( $chat_id, $text ) {
	return design_interera_lead_crm_max_request(
		'POST',
		'/messages?chat_id=' . rawurlencode( (string) $chat_id ),
		array(
			'text'   => (string) $text,
			'notify' => true,
		)
	);
}

function design_interera_lead_crm_find_lead_by_max_chat( $chat_id ) {
	global $wpdb;

	$chat_id = sanitize_text_field( (string) $chat_id );
	if ( '' === $chat_id ) {
		return 0;
	}

	$lead_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
			WHERE p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft')
			AND pm.meta_key = %s AND pm.meta_value = %s
			ORDER BY pm.meta_id DESC LIMIT 1",
			'design_lead',
			'_lead_crm_max_chat_id',
			$chat_id
		)
	);

	return $lead_id ? (int) $lead_id : 0;
}

function design_interera_lead_crm_bind_max_user( $lead_id, $update ) {
	$user    = isset( $update['user'] ) && is_array( $update['user'] ) ? $update['user'] : array();
	$chat_id = sanitize_text_field( (string) ( $update['chat_id'] ?? ( $user['user_id'] ?? '' ) ) );

	if ( ! $lead_id || '' === $chat_id ) {
		return false;
	}

	update_post_meta( $lead_id, '_lead_crm_channel', 'max' );
	update_post_meta( $lead_id, '_lead_crm_max_chat_id', $chat_id );
	update_post_meta( $lead_id, '_lead_crm_max_user_id', sanitize_text_field( (string) ( $user['user_id'] ?? '' ) ) );
	update_post_meta( $lead_id, '_lead_crm_max_username', sanitize_text_field( (string) ( $user['username'] ?? '' ) ) );
	update_post_meta( $lead_id, '_lead_crm_max_name', sanitize_text_field( (string) ( $user['name'] ?? '' ) ) );
	update_post_meta( $lead_id, '_lead_crm_linked_at', current_time( 'mysql' ) );

	design_interera_lead_crm_add_message( $lead_id, 'system', __( 'MAX-пользователь привязан к заявке.', 'design-interera' ), array( 'channel' => 'max' ) );

	return true;
}

function design_interera_lead_crm_max_message_data( $update ) {
	$message   = isset( $update['message'] ) && is_array( $update['message'] ) ? $update['message'] : array();
	$body      = isset( $message['body'] ) && is_array( $message['body'] ) ? $message['body'] : array();
	$recipient = isset( $message['recipient'] ) && is_array( $message['recipient'] ) ? $message['recipient'] : array();
	$sender    = isset( $message['sender'] ) && is_array( $message['sender'] ) ? $message['sender'] : array();
	$chat_id   = $update['chat_id'] ?? ( $recipient['chat_id'] ?? ( $recipient['user_id'] ?? '' ) );

	return array(
		'chat_id' => sanitize_text_field( (string) $chat_id ),
		'text'    => sanitize_textarea_field( (string) ( $body['text'] ?? '' ) ),
		'user'    => $sender,
	);
}

function design_interera_lead_crm_handle_max_webhook( WP_REST_Request $request ) {
	$settings = design_interera_lead_crm_get_settings();
	$secret   = trim( (string) $settings['max_webhook_secret'] );

	if ( ! design_interera_lead_crm_max_is_ready() ) {
		design_interera_lead_crm_log_webhook_event( 'max_disabled', array() );
		return new WP_REST_Response( array( 'ok' => true, 'disabled' => true ), 200 );
	}

	if ( '' !== $secret ) {
		$request_secret = (string) $request->get_header( 'x-max-bot-api-secret' );
		if ( '' === $request_secret || ! hash_equals( $secret, $request_secret ) ) {
			design_interera_lead_crm_log_webhook_event(
				'max_bad_secret',
				array( 'header_present' => '' !== $request_secret ? '1' : '0' )
			);
			return new WP_REST_Response( array( 'ok' => false ), 403 );
		}
	}

	$update = json_decode( $request->get_body(), true );
	if ( ! is_array( $update ) ) {
		design_interera_lead_crm_log_webhook_event( 'max_bad_json', array() );
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}

	$type = sanitize_key( $update['update_type'] ?? '' );
	design_interera_lead_crm_log_webhook_event(
		'max_received',
		array(
			'type'        => $type,
			'chat_id'     => sanitize_text_field( (string) ( $update['chat_id'] ?? '' ) ),
			'has_payload' => ! empty( $update['payload'] ) ? '1' : '0',
		)
	);

	if ( 'bot_started' === $type ) {
		$payload = trim( (string) ( $update['payload'] ?? '' ) );
		$lead_id = design_interera_lead_crm_find_lead_by_payload( $payload );
		$chat_id = sanitize_text_field( (string) ( $update['chat_id'] ?? ( $update['user']['user_id'] ?? '' ) ) );

		if ( $lead_id && $chat_id && design_interera_lead_crm_bind_max_user( $lead_id, $update ) ) {
			design_interera_lead_crm_log_webhook_event( 'max_bound', array( 'lead_id' => $lead_id, 'chat_id' => $chat_id ) );
			$sent = design_interera_lead_crm_max_send_message( $chat_id, design_interera_lead_crm_build_user_summary( $lead_id, 'MAX' ) );
			if ( is_wp_error( $sent ) ) {
				design_interera_lead_crm_log_webhook_event( 'max_send_error', array( 'message' => $sent->get_error_message() ) );
			}
		} else {
			design_interera_lead_crm_log_webhook_event(
				'max_lead_not_found',
				array(
					'chat_id'        => $chat_id,
					'payload_prefix' => mb_substr( $payload, 0, 32 ),
				)
			);
		}
	} elseif ( in_array( $type, array( 'message_created', 'message_callback' ), true ) ) {
		$data    = design_interera_lead_crm_max_message_data( $update );
		$lead_id = design_interera_lead_crm_find_lead_by_max_chat( $data['chat_id'] );
		if ( $lead_id && '' !== trim( $data['text'] ) ) {
			design_interera_lead_crm_add_message( $lead_id, 'lead', $data['text'], array( 'channel' => 'max' ) );
			design_interera_lead_crm_log_webhook_event( 'max_message_saved', array( 'lead_id' => $lead_id, 'chat_id' => $data['chat_id'] ) );
		} elseif ( ! $lead_id ) {
			design_interera_lead_crm_log_webhook_event( 'max_message_without_lead', array( 'chat_id' => $data['chat_id'] ) );
		}
	}

	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

function design_interera_lead_crm_register_max_route() {
	register_rest_route(
		'design-interera/v1',
		'/max-webhook',
		array(
			'methods'             => 'POST',
			'callback'            => 'design_interera_lead_crm_handle_max_webhook',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'design_interera_lead_crm_register_max_route' );

function design_interera_lead_crm_setup_max_webhook() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'design-interera' ) );
	}
	check_admin_referer( 'design_interera_lead_crm_setup_max_webhook' );

	$settings = design_interera_lead_crm_get_settings();
	$url      = esc_url_raw( $settings['max_webhook_url'] ?? '' );
	$url      = $url ?: rest_url( 'design-interera/v1/max-webhook' );
	$result   = design_interera_lead_crm_max_request(
		'POST',
		'/subscriptions',
		array(
			'url'          => $url,
			'update_types' => array( 'bot_started', 'message_created' ),
			'secret'       => (string) $settings['max_webhook_secret'],
		)
	);

	if ( is_wp_error( $result ) ) {
		$error_data = $result->get_error_data();
		design_interera_lead_crm_log_webhook_event(
			'max_webhook_setup_error',
			array(
				'message' => $result->get_error_message(),
				'details' => is_scalar( $error_data )
					? (string) $error_data
					: wp_json_encode( $error_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			)
		);
		$key = 'max_webhook_error';
	} else {
		design_interera_lead_crm_log_webhook_event( 'max_webhook_ready', $result );
		$key = 'max_webhook_ready';
	}

	wp_safe_redirect(
		add_query_arg(
			$key,
			'1',
			admin_url( 'edit.php?post_type=design_lead&page=design-interera-lead-crm' )
		)
	);
	exit;
}
add_action( 'admin_post_design_interera_lead_crm_setup_max_webhook', 'design_interera_lead_crm_setup_max_webhook' );

function design_interera_lead_crm_send_channel_message( $lead_id, $text ) {
	$channel = get_post_meta( $lead_id, '_lead_crm_channel', true );

	if ( 'max' === $channel ) {
		$chat_id = get_post_meta( $lead_id, '_lead_crm_max_chat_id', true );
		return $chat_id ? design_interera_lead_crm_max_send_message( $chat_id, $text ) : new WP_Error( 'max_not_linked', __( 'MAX-чат не привязан.', 'design-interera' ) );
	}

	$chat_id = get_post_meta( $lead_id, '_lead_crm_telegram_chat_id', true );
	return $chat_id
		? design_interera_lead_crm_telegram_request( 'sendMessage', array( 'chat_id' => $chat_id, 'text' => $text ) )
		: new WP_Error( 'messenger_not_linked', __( 'Чат не привязан.', 'design-interera' ) );
}
