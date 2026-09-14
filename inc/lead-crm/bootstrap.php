<?php
/**
 * Optional lead CRM and messenger bridge.
 *
 * Disable the whole integration by removing the require line for this file.
 *
 * @package design-interera
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DESIGN_INTERERA_LEAD_CRM_OPTION = 'design_interera_lead_crm_settings';
const DESIGN_INTERERA_LEAD_CRM_LOG_OPTION = 'design_interera_lead_crm_webhook_log';
const DESIGN_INTERERA_LEAD_CRM_POLLING_OFFSET_OPTION = 'design_interera_lead_crm_polling_offset';
const DESIGN_INTERERA_LEAD_CRM_VERSION = 'lead-crm-messengers-2026-07-31-1';
const DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE = 'lead_manager';

/**
 * Lead statuses used by the CRM UI.
 *
 * @return array
 */
function design_interera_lead_crm_get_statuses() {
	return array(
		'new'       => __( 'Новая', 'design-interera' ),
		'in_work'   => __( 'В работе', 'design-interera' ),
		'qualified' => __( 'Квалифицирован', 'design-interera' ),
		'bad_fit'   => __( 'Нецелевой', 'design-interera' ),
		'sale'      => __( 'Продажа', 'design-interera' ),
		'closed'    => __( 'Закрыта', 'design-interera' ),
		'spam'      => __( 'Спам', 'design-interera' ),
	);
}

/**
 * Capabilities required by the lead CRM.
 *
 * @return array
 */
function design_interera_lead_crm_get_caps() {
	return array(
		'read',
		'level_0',
		'edit_posts',
		'read_design_lead',
		'read_private_design_leads',
		'edit_design_lead',
		'edit_design_leads',
		'edit_private_design_leads',
		'edit_published_design_leads',
		'edit_others_design_leads',
	);
}

/**
 * Check whether a user has the lead manager role.
 *
 * @param WP_User|int|null $user User object, ID or null for current user.
 * @return bool
 */
function design_interera_lead_crm_user_is_manager( $user = null ) {
	if ( null === $user ) {
		$user = wp_get_current_user();
	} elseif ( is_numeric( $user ) ) {
		$user = get_user_by( 'id', (int) $user );
	}

	return $user instanceof WP_User
		&& in_array( DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE, (array) $user->roles, true );
}

/**
 * Make lead CPT use isolated capabilities.
 *
 * @param array  $args      Post type args.
 * @param string $post_type Post type.
 * @return array
 */
function design_interera_lead_crm_post_type_args( $args, $post_type ) {
	if ( 'design_lead' !== $post_type ) {
		return $args;
	}

	$args['capability_type'] = array( 'design_lead', 'design_leads' );
	$args['map_meta_cap']    = true;
	$args['capabilities']    = array(
		'edit_post'              => 'edit_design_lead',
		'read_post'              => 'read_design_lead',
		'delete_post'            => 'delete_design_lead',
		'edit_posts'             => 'edit_design_leads',
		'edit_others_posts'      => 'edit_others_design_leads',
		'delete_posts'           => 'delete_design_leads',
		'publish_posts'          => 'publish_design_leads',
		'read_private_posts'     => 'read_private_design_leads',
		'delete_private_posts'   => 'delete_private_design_leads',
		'delete_published_posts' => 'delete_published_design_leads',
		'delete_others_posts'    => 'delete_others_design_leads',
		'edit_private_posts'     => 'edit_private_design_leads',
		'edit_published_posts'   => 'edit_published_design_leads',
		'create_posts'           => 'do_not_allow',
	);

	return $args;
}
add_filter( 'register_post_type_args', 'design_interera_lead_crm_post_type_args', 10, 2 );

/**
 * Install/update CRM role and capabilities.
 */
function design_interera_lead_crm_register_roles() {
	$caps = array_fill_keys( design_interera_lead_crm_get_caps(), true );
	add_role( DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE, __( 'Менеджер заявок', 'design-interera' ), $caps );

	$manager_role = get_role( DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE );
	if ( $manager_role ) {
		foreach ( design_interera_lead_crm_get_caps() as $cap ) {
			$manager_role->add_cap( $cap );
		}
	}

	$manager_users = get_users(
		array(
			'role'   => DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE,
			'fields' => array( 'ID' ),
		)
	);
	foreach ( $manager_users as $manager_user ) {
		$user = get_user_by( 'id', (int) $manager_user->ID );
		if ( ! $user ) {
			continue;
		}
		foreach ( design_interera_lead_crm_get_caps() as $cap ) {
			$user->add_cap( $cap );
		}
	}

	$admin_role = get_role( 'administrator' );
	if ( $admin_role ) {
		foreach ( design_interera_lead_crm_get_caps() as $cap ) {
			$admin_role->add_cap( $cap );
		}
		foreach ( array( 'delete_design_lead', 'delete_design_leads', 'delete_private_design_leads', 'delete_published_design_leads', 'delete_others_design_leads', 'publish_design_leads', 'edit_published_design_leads' ) as $cap ) {
			$admin_role->add_cap( $cap );
		}
	}
}
add_action( 'init', 'design_interera_lead_crm_register_roles', 20 );

/**
 * Map lead capabilities for restricted managers before admin list checks run.
 *
 * @param string[] $caps    Primitive caps required by WordPress.
 * @param string   $cap     Requested capability.
 * @param int      $user_id User ID.
 * @param array    $args    Additional args.
 * @return string[]
 */
function design_interera_lead_crm_map_manager_caps( $caps, $cap, $user_id, $args ) {
	if ( ! design_interera_lead_crm_user_is_manager( $user_id ) ) {
		return $caps;
	}

	if ( in_array( $cap, design_interera_lead_crm_get_caps(), true ) ) {
		return array( 'exist' );
	}

	return $caps;
}
add_filter( 'map_meta_cap', 'design_interera_lead_crm_map_manager_caps', 10, 4 );

/**
 * Guarantee lead managers have lead caps on lead admin screens only.
 *
 * @param array $allcaps User capabilities.
 * @param array $caps    Required primitive caps.
 * @param array $args    Capability check args.
 * @param WP_User $user  User object.
 * @return array
 */
function design_interera_lead_crm_manager_lead_caps( $allcaps, $caps, $args, $user ) {
	if ( ! is_admin() || ! $user instanceof WP_User ) {
		return $allcaps;
	}

	if ( ! design_interera_lead_crm_user_is_manager( $user ) || ! empty( $allcaps['manage_options'] ) ) {
		return $allcaps;
	}

	$is_lead_request = false;
	if ( isset( $_GET['post_type'] ) && 'design_lead' === sanitize_key( wp_unslash( $_GET['post_type'] ) ) ) {
		$is_lead_request = true;
	}

	if ( isset( $_GET['post'] ) ) {
		$post_id = absint( wp_unslash( $_GET['post'] ) );
		if ( $post_id && 'design_lead' === get_post_type( $post_id ) ) {
			$is_lead_request = true;
		}
	}

	if ( ! $is_lead_request ) {
		return $allcaps;
	}

	foreach ( design_interera_lead_crm_get_caps() as $cap ) {
		$allcaps[ $cap ] = true;
	}

	return $allcaps;
}
add_filter( 'user_has_cap', 'design_interera_lead_crm_manager_lead_caps', 10, 4 );

/**
 * Check if current user is a restricted lead manager.
 *
 * @return bool
 */
function design_interera_lead_crm_is_restricted_manager() {
	$user = wp_get_current_user();

	return design_interera_lead_crm_user_is_manager( $user )
		&& ! current_user_can( 'manage_options' );
}

/**
 * Add a compact webhook diagnostic event.
 *
 * @param string $event Event name.
 * @param array  $data  Event data.
 */
function design_interera_lead_crm_log_webhook_event( $event, $data = array() ) {
	$log = get_option( DESIGN_INTERERA_LEAD_CRM_LOG_OPTION, array() );
	$log = is_array( $log ) ? $log : array();

	$log[] = array(
		'time'  => current_time( 'mysql' ),
		'event' => sanitize_key( $event ),
		'data'  => array_map( 'sanitize_text_field', is_array( $data ) ? $data : array() ),
	);

	if ( count( $log ) > 30 ) {
		$log = array_slice( $log, -30 );
	}

	update_option( DESIGN_INTERERA_LEAD_CRM_LOG_OPTION, $log, false );
}

/**
 * Get CRM settings.
 *
 * @return array
 */
function design_interera_lead_crm_get_settings() {
	$defaults = array(
		'enabled'                        => '1',
		'site_key'                       => '',
		'telegram_enabled'               => '',
		'telegram_bot_token'             => '',
		'telegram_bot_username'          => '',
		'telegram_manager_chat'          => '',
		'telegram_webhook_key'           => '',
		'telegram_polling'               => '',
		'telegram_redirect_after_submit' => '1',
		'max_enabled'                    => '',
		'max_bot_token'                  => '',
		'max_bot_username'               => '',
		'max_webhook_secret'              => '',
		'max_webhook_url'                 => 'https://relay.example.com',
	);

	$settings = get_option( DESIGN_INTERERA_LEAD_CRM_OPTION, array() );
	$settings = is_array( $settings ) ? $settings : array();

	return array_merge( $defaults, $settings );
}

/**
 * Check whether CRM module is enabled.
 *
 * @return bool
 */
function design_interera_lead_crm_is_enabled() {
	$settings = design_interera_lead_crm_get_settings();

	return ! empty( $settings['enabled'] );
}

/**
 * Check whether Telegram bridge is configured enough to show public links.
 *
 * @return bool
 */
function design_interera_lead_crm_telegram_is_ready() {
	$settings = design_interera_lead_crm_get_settings();

	return design_interera_lead_crm_is_enabled()
		&& ! empty( $settings['telegram_enabled'] )
		&& '' !== trim( (string) $settings['telegram_bot_username'] );
}

/**
 * Normalize a Telegram bot username.
 *
 * @param string $username Bot username.
 * @return string
 */
function design_interera_lead_crm_normalize_bot_username( $username ) {
	$username = trim( (string) $username );
	$username = ltrim( $username, '@' );

	return preg_replace( '/[^A-Za-z0-9_]/', '', $username );
}

/**
 * Ensure a lead has a secret public binding token.
 *
 * @param int $lead_id Lead post ID.
 * @return string
 */
function design_interera_lead_crm_ensure_token( $lead_id ) {
	$token = get_post_meta( $lead_id, '_lead_crm_token', true );

	if ( is_string( $token ) && preg_match( '/^[a-z0-9]{24,64}$/i', $token ) ) {
		return $token;
	}

	$token = wp_generate_password( 32, false, false );
	$token = strtolower( preg_replace( '/[^a-z0-9]/i', '', $token ) );
	$token = substr( $token, 0, 32 );

	update_post_meta( $lead_id, '_lead_crm_token', $token );

	return $token;
}

/**
 * Build Telegram /start payload for a lead.
 *
 * @param int $lead_id Lead post ID.
 * @return string
 */
function design_interera_lead_crm_get_start_payload( $lead_id ) {
	$settings = design_interera_lead_crm_get_settings();
	$site_key = sanitize_key( $settings['site_key'] ?? '' );
	$token    = design_interera_lead_crm_ensure_token( $lead_id );
	$payload  = ( '' !== $site_key ? $site_key . '_' : '' ) . 'l' . (int) $lead_id . '_' . $token;

	update_post_meta( $lead_id, '_lead_crm_start_payload', $payload );

	return $payload;
}

/**
 * Build Telegram deep link for the lead.
 *
 * @param int $lead_id Lead post ID.
 * @return string
 */
function design_interera_lead_crm_get_telegram_url( $lead_id ) {
	if ( ! design_interera_lead_crm_telegram_is_ready() ) {
		return '';
	}

	$settings = design_interera_lead_crm_get_settings();
	$username = design_interera_lead_crm_normalize_bot_username( $settings['telegram_bot_username'] );

	if ( '' === $username ) {
		return '';
	}

	return 'https://t.me/' . rawurlencode( $username ) . '?start=' . rawurlencode( design_interera_lead_crm_get_start_payload( $lead_id ) );
}

/**
 * Add CRM meta right after each normal site lead is created.
 *
 * @param int   $lead_id Lead post ID.
 * @param array $data    Lead data.
 */
function design_interera_lead_crm_after_lead_created( $lead_id, $data ) {
	if ( ! design_interera_lead_crm_is_enabled() ) {
		return;
	}

	design_interera_lead_crm_ensure_token( $lead_id );
	$requested = rawurldecode( sanitize_text_field( $data['messenger'] ?? '' ) );
	$requested = function_exists( 'mb_strtolower' ) ? mb_strtolower( $requested ) : strtolower( $requested );

	if ( false !== strpos( $requested, 'макс' ) || preg_match( '/(^|\W)max(\W|$)/i', $requested ) ) {
		$requested = 'max';
	} elseif ( false !== strpos( $requested, 'телеграм' ) || false !== strpos( $requested, 'telegram' ) || 'tg' === $requested ) {
		$requested = 'telegram';
	} else {
		$requested = sanitize_key( $requested );
	}

	update_post_meta( $lead_id, '_lead_crm_channel_requested', $requested );
}
add_action( 'design_interera_after_lead_created', 'design_interera_lead_crm_after_lead_created', 10, 2 );

/**
 * Add Telegram URL to the existing AJAX response.
 *
 * @param array $response Response data.
 * @param int   $lead_id  Lead post ID.
 * @return array
 */
function design_interera_lead_crm_success_response( $response, $lead_id ) {
	$telegram_url = design_interera_lead_crm_get_telegram_url( $lead_id );

	if ( $telegram_url ) {
		$response['messengers'] = array(
			'telegram' => array(
				'label' => esc_html__( 'Рассчитать стоимость в Telegram', 'design-interera' ),
				'url'   => $telegram_url,
			),
		);
	}

	$response['preferred_messenger'] = sanitize_key( get_post_meta( $lead_id, '_lead_crm_channel_requested', true ) );

	return $response;
}
add_filter( 'design_interera_lead_success_response', 'design_interera_lead_crm_success_response', 10, 2 );

/**
 * Add a message to the lead history.
 *
 * @param int    $lead_id Lead post ID.
 * @param string $author  Message author: lead, manager, bot, system.
 * @param string $text    Message text.
 * @param array  $extra   Extra normalized payload.
 */
function design_interera_lead_crm_add_message( $lead_id, $author, $text, $extra = array() ) {
	$text = trim( wp_strip_all_tags( (string) $text ) );

	if ( '' === $text ) {
		return;
	}

	$messages = get_post_meta( $lead_id, '_lead_crm_messages', true );
	$messages = is_array( $messages ) ? $messages : array();

	$messages[] = array_merge(
		array(
			'time'   => current_time( 'mysql' ),
			'author' => sanitize_key( $author ),
			'text'   => $text,
		),
		is_array( $extra ) ? $extra : array()
	);

	update_post_meta( $lead_id, '_lead_crm_messages', $messages );
}

/**
 * Send a Telegram API request.
 *
 * @param string $method API method.
 * @param array  $body   Request body.
 * @return array|WP_Error
 */
function design_interera_lead_crm_telegram_request( $method, $body ) {
	$settings = design_interera_lead_crm_get_settings();
	$token    = preg_replace( '/[^0-9A-Za-z:_-]/', '', trim( (string) $settings['telegram_bot_token'] ) );
	$method   = preg_replace( '/[^A-Za-z]/', '', (string) $method );

	if ( '' === $token || '' === $method ) {
		return new WP_Error( 'telegram_token_missing', __( 'Не указан Telegram bot token.', 'design-interera' ) );
	}

	$response = wp_remote_post(
		'https://api.telegram.org/bot' . $token . '/' . $method,
		array(
			'timeout' => 12,
			'body'    => $body,
		)
	);

	if ( is_wp_error( $response ) ) {
		design_interera_lead_crm_log_webhook_event(
			'telegram_api_request_error',
			array(
				'method'  => $method,
				'message' => $response->get_error_message(),
			)
		);
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$json = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $code < 200 || $code >= 300 || empty( $json['ok'] ) ) {
		design_interera_lead_crm_log_webhook_event(
			'telegram_api_response_error',
			array(
				'method' => $method,
				'code'   => $code,
				'body'   => mb_substr( wp_remote_retrieve_body( $response ), 0, 180 ),
			)
		);
		return new WP_Error( 'telegram_api_error', __( 'Telegram API вернул ошибку.', 'design-interera' ), $json );
	}

	return $json;
}

/**
 * Send a Telegram API request without blocking the webhook response.
 *
 * @param string $method API method.
 * @param array  $body   Request body.
 */
function design_interera_lead_crm_telegram_request_async( $method, $body ) {
	$settings = design_interera_lead_crm_get_settings();
	$token    = preg_replace( '/[^0-9A-Za-z:_-]/', '', trim( (string) $settings['telegram_bot_token'] ) );
	$method   = preg_replace( '/[^A-Za-z]/', '', (string) $method );

	if ( '' === $token || '' === $method ) {
		return;
	}

	wp_remote_post(
		'https://api.telegram.org/bot' . $token . '/' . $method,
		array(
			'blocking' => false,
			'timeout'  => 0.01,
			'body'     => $body,
		)
	);
}

/**
 * Queue a Telegram message outside the webhook request.
 *
 * @param string $chat_id Telegram chat ID.
 * @param string $text    Message text.
 */
function design_interera_lead_crm_queue_telegram_message( $chat_id, $text ) {
	$chat_id = trim( (string) $chat_id );
	$text    = trim( (string) $text );

	if ( '' === $chat_id || '' === $text ) {
		return;
	}

	wp_schedule_single_event(
		time() + 5,
		'design_interera_lead_crm_send_telegram_message',
		array(
			$chat_id,
			$text,
		)
	);
}

/**
 * Send a queued Telegram message.
 *
 * @param string $chat_id Telegram chat ID.
 * @param string $text    Message text.
 */
function design_interera_lead_crm_send_queued_telegram_message( $chat_id, $text ) {
	design_interera_lead_crm_telegram_request(
		'sendMessage',
		array(
			'chat_id' => $chat_id,
			'text'    => $text,
		)
	);
}
add_action( 'design_interera_lead_crm_send_telegram_message', 'design_interera_lead_crm_send_queued_telegram_message', 10, 2 );

/**
 * Find lead by Telegram /start payload.
 *
 * @param string $payload Telegram start payload.
 * @return int
 */
function design_interera_lead_crm_find_lead_by_payload( $payload ) {
	if ( ! preg_match( '/^(?:[a-z0-9-]+_)?l(\d+)_([a-z0-9]{24,64})$/i', (string) $payload, $matches ) ) {
		design_interera_lead_crm_log_webhook_event( 'payload_invalid', array( 'payload' => mb_substr( (string) $payload, 0, 80 ) ) );
		return 0;
	}

	$lead_id = (int) $matches[1];
	$lead    = get_post( $lead_id );

	if ( ! $lead || 'design_lead' !== $lead->post_type ) {
		design_interera_lead_crm_log_webhook_event( 'payload_lead_missing', array( 'lead_id' => $lead_id ) );
		return 0;
	}

	$token   = get_post_meta( $lead_id, '_lead_crm_token', true );
	$stored_payload = get_post_meta( $lead_id, '_lead_crm_start_payload', true );

	if (
		hash_equals( (string) $token, (string) $matches[2] )
		|| hash_equals( (string) $stored_payload, (string) $payload )
	) {
		return $lead_id;
	}

	design_interera_lead_crm_log_webhook_event(
		'payload_token_mismatch',
		array(
			'lead_id'          => $lead_id,
			'has_stored_token' => '' === (string) $token ? '0' : '1',
			'has_payload'      => '' === (string) $stored_payload ? '0' : '1',
			'stored_prefix'    => mb_substr( (string) $token, 0, 8 ),
			'payload_prefix'   => mb_substr( (string) $matches[2], 0, 8 ),
		)
	);

	return 0;
}

/**
 * Find a linked lead by Telegram chat ID.
 *
 * @param string $chat_id Telegram chat ID.
 * @return int
 */
function design_interera_lead_crm_find_lead_by_telegram_chat( $chat_id ) {
	global $wpdb;

	$chat_id = sanitize_text_field( (string) $chat_id );

	if ( '' === $chat_id ) {
		return 0;
	}

	$lead_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT p.ID
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
			WHERE p.post_type = %s
				AND p.post_status NOT IN ('trash', 'auto-draft')
				AND pm.meta_key = %s
				AND pm.meta_value = %s
			ORDER BY pm.meta_id DESC
			LIMIT 1",
			'design_lead',
			'_lead_crm_telegram_chat_id',
			$chat_id
		)
	);

	return $lead_id ? (int) $lead_id : 0;
}

/**
 * Bind Telegram user to a lead.
 *
 * @param int   $lead_id Lead post ID.
 * @param array $message Telegram message.
 */
function design_interera_lead_crm_bind_telegram_user( $lead_id, $message ) {
	$chat = $message['chat'] ?? array();
	$from = $message['from'] ?? array();

	update_post_meta( $lead_id, '_lead_crm_channel', 'telegram' );
	update_post_meta( $lead_id, '_lead_crm_telegram_chat_id', sanitize_text_field( (string) ( $chat['id'] ?? '' ) ) );
	update_post_meta( $lead_id, '_lead_crm_telegram_user_id', sanitize_text_field( (string) ( $from['id'] ?? '' ) ) );
	update_post_meta( $lead_id, '_lead_crm_telegram_username', sanitize_text_field( (string) ( $from['username'] ?? '' ) ) );
	update_post_meta( $lead_id, '_lead_crm_telegram_name', sanitize_text_field( trim( (string) ( $from['first_name'] ?? '' ) . ' ' . (string) ( $from['last_name'] ?? '' ) ) ) );
	update_post_meta( $lead_id, '_lead_crm_linked_at', current_time( 'mysql' ) );

	design_interera_lead_crm_add_message( $lead_id, 'system', __( 'Telegram-пользователь привязан к заявке.', 'design-interera' ) );
}

/**
 * Build a short lead summary for a user chat.
 *
 * @param int $lead_id Lead post ID.
 * @return string
 */
function design_interera_lead_crm_build_user_summary( $lead_id, $channel = 'Telegram' ) {
	$data = get_post_meta( $lead_id, '_lead_data', true );
	$data = is_array( $data ) ? $data : array();

	$lines = array(
		sprintf( 'Заявка №%d принята', $lead_id ),
		'',
		'Спасибо. Мы получили ваш запрос и уже передали его менеджеру.',
		sprintf( 'Скоро ответим здесь, в %s.', sanitize_text_field( $channel ) ),
	);

	$name  = ! empty( $data['name'] ) && is_scalar( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
	$phone = ! empty( $data['phone'] ) && is_scalar( $data['phone'] ) ? sanitize_text_field( $data['phone'] ) : '';

	if ( $name || $phone ) {
		$lines[] = '';
	}

	if ( $name ) {
		$lines[] = 'Имя: ' . $name;
	}

	if ( $phone ) {
		$lines[] = 'Телефон: ' . $phone;
	}

	return implode( "\n", $lines );
}

/**
 * Process one Telegram message and return text that should be sent back to user.
 *
 * @param array  $message Telegram message.
 * @param string $source  webhook or polling.
 * @return array
 */
function design_interera_lead_crm_process_telegram_message( $message, $source = 'webhook' ) {
	if ( empty( $message['chat']['id'] ) || ! isset( $message['text'] ) ) {
		design_interera_lead_crm_log_webhook_event( $source . '_no_message' );
		return array();
	}

	$text    = trim( (string) $message['text'] );
	$chat_id = (string) $message['chat']['id'];

	design_interera_lead_crm_log_webhook_event(
		$source . '_received',
		array(
			'chat_id' => $chat_id,
			'text'    => mb_substr( $text, 0, 160 ),
		)
	);

	if ( preg_match( '/^\/start\s+(.+)$/', $text, $matches ) ) {
		$lead_id = design_interera_lead_crm_find_lead_by_payload( trim( $matches[1] ) );

		if ( $lead_id ) {
			design_interera_lead_crm_bind_telegram_user( $lead_id, $message );
			design_interera_lead_crm_log_webhook_event( $source . '_bound', array( 'lead_id' => $lead_id, 'chat_id' => $chat_id ) );

			return array(
				'chat_id' => $chat_id,
				'text'    => design_interera_lead_crm_build_user_summary( $lead_id ),
			);
		}

		design_interera_lead_crm_log_webhook_event( $source . '_lead_not_found', array( 'chat_id' => $chat_id ) );

		return array(
			'chat_id' => $chat_id,
			'text'    => __( 'Не удалось найти заявку. Оставьте заявку на сайте еще раз.', 'design-interera' ),
		);
	}

	if ( preg_match( '/^\/start(?:@\w+)?$/', $text ) ) {
		design_interera_lead_crm_log_webhook_event( $source . '_start_without_payload', array( 'chat_id' => $chat_id ) );

		return array(
			'chat_id' => $chat_id,
			'text'    => __( 'Откройте бота по ссылке после отправки заявки на сайте, чтобы привязать Telegram к заявке.', 'design-interera' ),
		);
	}

	$lead_id = design_interera_lead_crm_find_lead_by_telegram_chat( $chat_id );

	if ( $lead_id ) {
		design_interera_lead_crm_add_message( $lead_id, 'lead', $text, array( 'channel' => 'telegram' ) );
		design_interera_lead_crm_log_webhook_event( $source . '_message_saved', array( 'lead_id' => $lead_id, 'chat_id' => $chat_id ) );
	} else {
		design_interera_lead_crm_log_webhook_event( $source . '_message_without_lead', array( 'chat_id' => $chat_id ) );
	}

	return array();
}

/**
 * Handle Telegram webhook updates.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function design_interera_lead_crm_handle_telegram_webhook( WP_REST_Request $request ) {
	$response_base = array(
		'ok'      => true,
		'version' => DESIGN_INTERERA_LEAD_CRM_VERSION,
	);
	$settings = design_interera_lead_crm_get_settings();

	if ( ! design_interera_lead_crm_is_enabled() || empty( $settings['telegram_enabled'] ) ) {
		design_interera_lead_crm_log_webhook_event( 'disabled' );
		return new WP_REST_Response( array_merge( $response_base, array( 'disabled' => true ) ), 200 );
	}

	$configured_key = trim( (string) $settings['telegram_webhook_key'] );
	$request_key    = (string) $request->get_param( 'key' );

	if ( '' !== $configured_key && ! hash_equals( $configured_key, $request_key ) ) {
		design_interera_lead_crm_log_webhook_event( 'bad_key' );
		return new WP_REST_Response( array( 'ok' => false ), 403 );
	}

	$update  = json_decode( $request->get_body(), true );
	$message = is_array( $update ) ? ( $update['message'] ?? array() ) : array();

	if ( empty( $message['chat']['id'] ) || ! isset( $message['text'] ) ) {
		design_interera_lead_crm_log_webhook_event( 'no_message', array( 'body_length' => strlen( $request->get_body() ) ) );
		return new WP_REST_Response( $response_base, 200 );
	}

	$reply = design_interera_lead_crm_process_telegram_message( $message, 'webhook' );

	if ( ! empty( $reply['chat_id'] ) && ! empty( $reply['text'] ) ) {
		return new WP_REST_Response(
			array(
				'method'  => 'sendMessage',
				'chat_id' => $reply['chat_id'],
				'text'    => $reply['text'],
			),
			200
		);
	}

	return new WP_REST_Response( $response_base, 200 );
}

/**
 * Render Telegram webhook diagnostics.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function design_interera_lead_crm_handle_telegram_diagnostics( WP_REST_Request $request ) {
	$settings       = design_interera_lead_crm_get_settings();
	$configured_key = trim( (string) $settings['telegram_webhook_key'] );
	$request_key    = (string) $request->get_param( 'key' );

	if ( '' !== $configured_key && ! hash_equals( $configured_key, $request_key ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 403 );
	}

	return new WP_REST_Response(
		array(
			'ok'               => true,
			'version'          => DESIGN_INTERERA_LEAD_CRM_VERSION,
			'enabled'          => design_interera_lead_crm_is_enabled(),
			'telegram_enabled' => ! empty( $settings['telegram_enabled'] ),
			'polling_enabled'  => ! empty( $settings['telegram_polling'] ),
			'polling_offset'   => (int) get_option( DESIGN_INTERERA_LEAD_CRM_POLLING_OFFSET_OPTION, 0 ),
			'log'              => get_option( DESIGN_INTERERA_LEAD_CRM_LOG_OPTION, array() ),
		),
		200
	);
}

/**
 * Register Telegram webhook route.
 */
function design_interera_lead_crm_register_rest_routes() {
	register_rest_route(
		'design-interera/v1',
		'/telegram-webhook',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => 'design_interera_lead_crm_handle_telegram_webhook',
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'GET',
				'callback'            => 'design_interera_lead_crm_handle_telegram_diagnostics',
				'permission_callback' => '__return_true',
			),
		)
	);
}
add_action( 'rest_api_init', 'design_interera_lead_crm_register_rest_routes' );

/**
 * Add custom cron interval for Telegram polling.
 *
 * @param array $schedules Cron schedules.
 * @return array
 */
function design_interera_lead_crm_add_cron_interval( $schedules ) {
	$schedules['design_interera_lead_crm_minute'] = array(
		'interval' => 60,
		'display'  => esc_html__( 'Раз в минуту', 'design-interera' ),
	);

	return $schedules;
}
add_filter( 'cron_schedules', 'design_interera_lead_crm_add_cron_interval' );

/**
 * Ensure polling cron is scheduled when polling mode is enabled.
 */
function design_interera_lead_crm_maybe_schedule_polling() {
	$settings = design_interera_lead_crm_get_settings();

	if (
		design_interera_lead_crm_is_enabled()
		&& ! empty( $settings['telegram_enabled'] )
		&& ! empty( $settings['telegram_polling'] )
		&& ! wp_next_scheduled( 'design_interera_lead_crm_poll_telegram' )
	) {
		wp_schedule_event( time() + 60, 'design_interera_lead_crm_minute', 'design_interera_lead_crm_poll_telegram' );
	}
}
add_action( 'init', 'design_interera_lead_crm_maybe_schedule_polling' );

/**
 * Poll Telegram updates when inbound webhook is unavailable.
 */
function design_interera_lead_crm_poll_telegram_updates() {
	$settings = design_interera_lead_crm_get_settings();

	if ( ! design_interera_lead_crm_is_enabled() || empty( $settings['telegram_enabled'] ) || empty( $settings['telegram_polling'] ) ) {
		return;
	}

	$offset = (int) get_option( DESIGN_INTERERA_LEAD_CRM_POLLING_OFFSET_OPTION, 0 );
	$result = design_interera_lead_crm_telegram_request(
		'getUpdates',
		array(
			'offset'  => $offset > 0 ? $offset : '',
			'limit'   => 20,
			'timeout' => 0,
		)
	);

	if ( is_wp_error( $result ) ) {
		design_interera_lead_crm_log_webhook_event( 'polling_error', array( 'message' => $result->get_error_message() ) );
		return;
	}

	if ( empty( $result['result'] ) || ! is_array( $result['result'] ) ) {
		design_interera_lead_crm_log_webhook_event( 'polling_empty' );
		return;
	}

	foreach ( $result['result'] as $update ) {
		if ( ! empty( $update['update_id'] ) ) {
			$offset = max( $offset, (int) $update['update_id'] + 1 );
		}

		$message = is_array( $update ) ? ( $update['message'] ?? array() ) : array();
		$reply   = design_interera_lead_crm_process_telegram_message( $message, 'polling' );

		if ( ! empty( $reply['chat_id'] ) && ! empty( $reply['text'] ) ) {
			$send_result = design_interera_lead_crm_telegram_request(
				'sendMessage',
				array(
					'chat_id' => $reply['chat_id'],
					'text'    => $reply['text'],
				)
			);

			if ( is_wp_error( $send_result ) ) {
				design_interera_lead_crm_log_webhook_event( 'polling_send_error', array( 'message' => $send_result->get_error_message() ) );
			}
		}
	}

	update_option( DESIGN_INTERERA_LEAD_CRM_POLLING_OFFSET_OPTION, $offset, false );
}
add_action( 'design_interera_lead_crm_poll_telegram', 'design_interera_lead_crm_poll_telegram_updates' );

/**
 * Run Telegram polling manually from settings page.
 */
function design_interera_lead_crm_poll_now() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'design-interera' ) );
	}

	check_admin_referer( 'design_interera_lead_crm_poll_now' );
	design_interera_lead_crm_poll_telegram_updates();

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=design_lead&page=design-interera-lead-crm' ) );
	exit;
}
add_action( 'admin_post_design_interera_lead_crm_poll_now', 'design_interera_lead_crm_poll_now' );

/**
 * Delete Telegram webhook manually before using polling.
 */
function design_interera_lead_crm_delete_webhook_now() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'design-interera' ) );
	}

	check_admin_referer( 'design_interera_lead_crm_delete_webhook_now' );

	$result = design_interera_lead_crm_telegram_request( 'deleteWebhook', array() );

	if ( is_wp_error( $result ) ) {
		design_interera_lead_crm_log_webhook_event( 'delete_webhook_error', array( 'message' => $result->get_error_message() ) );
	} else {
		design_interera_lead_crm_log_webhook_event( 'delete_webhook_ok' );
	}

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=design_lead&page=design-interera-lead-crm' ) );
	exit;
}
add_action( 'admin_post_design_interera_lead_crm_delete_webhook_now', 'design_interera_lead_crm_delete_webhook_now' );

/**
 * Replace the base lead list with a CRM-friendly table.
 */
function design_interera_lead_crm_setup_admin_list() {
	remove_filter( 'manage_design_lead_posts_columns', 'design_interera_lead_admin_columns' );
	remove_action( 'manage_design_lead_posts_custom_column', 'design_interera_render_lead_admin_column', 10 );
}
add_action( 'admin_init', 'design_interera_lead_crm_setup_admin_list' );

/**
 * Get the public admin title for a lead.
 *
 * @param int $lead_id Lead post ID.
 * @return string
 */
function design_interera_lead_crm_get_admin_title( $lead_id ) {
	return sprintf( __( 'Заявка #%d', 'design-interera' ), (int) $lead_id );
}

/**
 * Normalize legacy lead titles that previously contained phone numbers.
 */
function design_interera_lead_crm_normalize_legacy_titles() {
	if ( get_option( 'design_interera_lead_crm_titles_normalized_20260728' ) ) {
		return;
	}

	$lead_ids = get_posts(
		array(
			'post_type'      => 'design_lead',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	foreach ( $lead_ids as $lead_id ) {
		$lead_id = (int) $lead_id;
		$title   = design_interera_lead_crm_get_admin_title( $lead_id );

		if ( $title === get_the_title( $lead_id ) ) {
			continue;
		}

		wp_update_post(
			array(
				'ID'         => $lead_id,
				'post_title' => $title,
			)
		);
	}

	update_option( 'design_interera_lead_crm_titles_normalized_20260728', '1', false );
}
add_action( 'admin_init', 'design_interera_lead_crm_normalize_legacy_titles', 30 );

/**
 * Hide technical WordPress post state labels for lead rows.
 *
 * @param string[] $post_states Post states.
 * @param WP_Post  $post        Post object.
 * @return string[]
 */
function design_interera_lead_crm_hide_private_state( $post_states, $post ) {
	if ( $post instanceof WP_Post && 'design_lead' === $post->post_type ) {
		unset( $post_states['private'] );
		unset( $post_states['pending'] );
	}

	return $post_states;
}
add_filter( 'display_post_states', 'design_interera_lead_crm_hide_private_state', 10, 2 );

/**
 * CRM columns.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function design_interera_lead_crm_columns( $columns ) {
	return array(
		'cb'                => $columns['cb'] ?? '',
		'title'             => __( 'Заявка', 'design-interera' ),
		'lead_crm_status'   => __( 'Статус', 'design-interera' ),
		'lead_crm_contact'  => __( 'Контакт', 'design-interera' ),
		'lead_crm_telegram' => __( 'Мессенджер', 'design-interera' ),
		'lead_crm_manager'  => __( 'Ответственный', 'design-interera' ),
		'lead_crm_last_msg' => __( 'Последнее сообщение', 'design-interera' ),
		'date'              => $columns['date'] ?? __( 'Дата', 'design-interera' ),
	);
}
add_filter( 'manage_design_lead_posts_columns', 'design_interera_lead_crm_columns', 50 );

/**
 * Render CRM columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Lead ID.
 */
function design_interera_lead_crm_render_column( $column, $post_id ) {
	if ( 'lead_crm_status' === $column ) {
		$status = get_post_meta( $post_id, '_lead_status', true ) ?: 'new';
		printf(
			'<span class="lead-crm-status lead-crm-status--%1$s">%2$s</span>',
			esc_attr( sanitize_html_class( $status ) ),
			esc_html( design_interera_lead_crm_get_statuses()[ $status ] ?? $status )
		);
		return;
	}

	if ( 'lead_crm_contact' === $column ) {
		$name  = design_interera_lead_crm_get_lead_name( $post_id );
		$phone = get_post_meta( $post_id, '_lead_phone', true );
		$email = get_post_meta( $post_id, '_lead_email', true );
		echo $name ? '<strong>' . esc_html( $name ) . '</strong><br>' : '';
		echo $phone ? '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a><br>' : '';
		echo $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '';
		if ( ! $name && ! $phone && ! $email ) {
			echo '&mdash;';
		}
		return;
	}

	if ( 'lead_crm_telegram' === $column ) {
		$channel = get_post_meta( $post_id, '_lead_crm_channel', true );
		$is_max  = 'max' === $channel;
		$chat    = get_post_meta( $post_id, $is_max ? '_lead_crm_max_chat_id' : '_lead_crm_telegram_chat_id', true );
		$user    = get_post_meta( $post_id, $is_max ? '_lead_crm_max_username' : '_lead_crm_telegram_username', true );
		if ( $chat ) {
			echo '<strong>' . esc_html( $is_max ? 'MAX' : 'Telegram' ) . '</strong><br>';
			echo '<span class="lead-crm-pill lead-crm-pill--ok">' . esc_html__( 'Привязан', 'design-interera' ) . '</span><br>';
			echo esc_html( $user ? '@' . $user : $chat );
		} elseif ( design_interera_lead_crm_get_telegram_url( $post_id ) || design_interera_lead_crm_get_max_url( $post_id ) ) {
			echo '<span class="lead-crm-pill lead-crm-pill--wait">' . esc_html__( 'Ждёт подключения', 'design-interera' ) . '</span>';
		} else {
			echo '&mdash;';
		}
		return;
	}

	if ( 'lead_crm_manager' === $column ) {
		$manager_id = (int) get_post_meta( $post_id, '_lead_crm_manager_id', true );
		$manager    = $manager_id ? get_userdata( $manager_id ) : null;
		echo esc_html( $manager ? $manager->display_name : __( 'Не назначен', 'design-interera' ) );
		return;
	}

	if ( 'lead_crm_last_msg' === $column ) {
		$message = design_interera_lead_crm_get_last_message( $post_id );
		if ( ! $message ) {
			echo '&mdash;';
			return;
		}
		printf(
			'<small>%1$s / %2$s</small><br>%3$s',
			esc_html( $message['time'] ?? '' ),
			esc_html( $message['author'] ?? '' ),
			esc_html( wp_trim_words( $message['text'] ?? '', 12 ) )
		);
	}
}
add_action( 'manage_design_lead_posts_custom_column', 'design_interera_lead_crm_render_column', 50, 2 );

/**
 * Register sortable CRM columns.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function design_interera_lead_crm_sortable_columns( $columns ) {
	$columns['lead_crm_status']  = 'lead_crm_status';
	$columns['lead_crm_manager'] = 'lead_crm_manager';

	return $columns;
}
add_filter( 'manage_edit-design_lead_sortable_columns', 'design_interera_lead_crm_sortable_columns' );

/**
 * Apply admin filters and sorting.
 *
 * @param WP_Query $query Query object.
 */
function design_interera_lead_crm_admin_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'design_lead' !== $query->get( 'post_type' ) ) {
		return;
	}

	$meta_query = array();

	if ( isset( $_GET['lead_crm_status'] ) && '' !== $_GET['lead_crm_status'] ) {
		$meta_query[] = array(
			'key'   => '_lead_status',
			'value' => sanitize_key( wp_unslash( $_GET['lead_crm_status'] ) ),
		);
	}

	if ( isset( $_GET['lead_crm_manager'] ) && '' !== $_GET['lead_crm_manager'] ) {
		$meta_query[] = array(
			'key'   => '_lead_crm_manager_id',
			'value' => (string) absint( $_GET['lead_crm_manager'] ),
		);
	}

	if ( isset( $_GET['lead_crm_telegram'] ) && '' !== $_GET['lead_crm_telegram'] ) {
		if ( 'linked' === $_GET['lead_crm_telegram'] ) {
			$meta_query[] = array(
				'key'     => '_lead_crm_telegram_chat_id',
				'compare' => 'EXISTS',
			);
		} elseif ( 'waiting' === $_GET['lead_crm_telegram'] ) {
			$meta_query[] = array(
				'key'     => '_lead_crm_telegram_chat_id',
				'compare' => 'NOT EXISTS',
			);
		}
	}

	if ( $meta_query ) {
		$query->set( 'meta_query', $meta_query );
	}

	if ( 'lead_crm_status' === $query->get( 'orderby' ) ) {
		$query->set( 'meta_key', '_lead_status' );
		$query->set( 'orderby', 'meta_value' );
	}

	if ( 'lead_crm_manager' === $query->get( 'orderby' ) ) {
		$query->set( 'meta_key', '_lead_crm_manager_id' );
		$query->set( 'orderby', 'meta_value_num' );
	}
}
add_action( 'pre_get_posts', 'design_interera_lead_crm_admin_query' );

/**
 * Render filters above lead list.
 *
 * @param string $post_type Post type.
 */
function design_interera_lead_crm_admin_filters( $post_type ) {
	if ( 'design_lead' !== $post_type ) {
		return;
	}

	$current_status   = isset( $_GET['lead_crm_status'] ) ? sanitize_key( wp_unslash( $_GET['lead_crm_status'] ) ) : '';
	$current_manager  = isset( $_GET['lead_crm_manager'] ) ? absint( $_GET['lead_crm_manager'] ) : 0;
	$current_telegram = isset( $_GET['lead_crm_telegram'] ) ? sanitize_key( wp_unslash( $_GET['lead_crm_telegram'] ) ) : '';
	?>
	<select name="lead_crm_status">
		<option value=""><?php esc_html_e( 'Все статусы', 'design-interera' ); ?></option>
		<?php foreach ( design_interera_lead_crm_get_statuses() as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_status, $value ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<select name="lead_crm_manager">
		<option value=""><?php esc_html_e( 'Все менеджеры', 'design-interera' ); ?></option>
		<?php foreach ( design_interera_lead_crm_get_manager_users() as $manager ) : ?>
			<option value="<?php echo esc_attr( $manager->ID ); ?>" <?php selected( $current_manager, $manager->ID ); ?>><?php echo esc_html( $manager->display_name ); ?></option>
		<?php endforeach; ?>
	</select>
	<select name="lead_crm_telegram">
		<option value=""><?php esc_html_e( 'Любой Telegram', 'design-interera' ); ?></option>
		<option value="linked" <?php selected( $current_telegram, 'linked' ); ?>><?php esc_html_e( 'Telegram привязан', 'design-interera' ); ?></option>
		<option value="waiting" <?php selected( $current_telegram, 'waiting' ); ?>><?php esc_html_e( 'Ждёт Telegram', 'design-interera' ); ?></option>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'design_interera_lead_crm_admin_filters' );

/**
 * Redirect restricted managers to the leads list and block other wp-admin screens.
 */
function design_interera_lead_crm_restrict_manager_admin() {
	if ( ! design_interera_lead_crm_is_restricted_manager() ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	$allowed_ids = array( 'edit-design_lead', 'design_lead' );
	if ( in_array( $screen->id, $allowed_ids, true ) ) {
		return;
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=design_lead' ) );
	exit;
}
add_action( 'current_screen', 'design_interera_lead_crm_restrict_manager_admin' );

/**
 * Hide unrelated menu items for restricted managers.
 */
function design_interera_lead_crm_cleanup_manager_menu() {
	if ( ! design_interera_lead_crm_is_restricted_manager() ) {
		return;
	}

	global $menu;
	foreach ( $menu as $item ) {
		if ( empty( $item[2] ) || 'edit.php?post_type=design_lead' === $item[2] ) {
			continue;
		}
		remove_menu_page( $item[2] );
	}
}
add_action( 'admin_menu', 'design_interera_lead_crm_cleanup_manager_menu', 999 );

/**
 * Send restricted managers to leads after login.
 *
 * @param string  $redirect_to           Redirect URL.
 * @param string  $requested_redirect_to Requested URL.
 * @param WP_User $user                  User.
 * @return string
 */
function design_interera_lead_crm_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
	if ( $user instanceof WP_User && in_array( DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE, (array) $user->roles, true ) && ! user_can( $user, 'manage_options' ) ) {
		return admin_url( 'edit.php?post_type=design_lead' );
	}

	return $redirect_to;
}
add_filter( 'login_redirect', 'design_interera_lead_crm_login_redirect', 10, 3 );

/**
 * Get users who may be assigned to leads.
 *
 * @return WP_User[]
 */
function design_interera_lead_crm_get_manager_users() {
	return get_users(
		array(
			'role__in' => array( 'administrator', DESIGN_INTERERA_LEAD_CRM_MANAGER_ROLE ),
			'orderby'  => 'display_name',
			'order'    => 'ASC',
			'fields'   => array( 'ID', 'display_name' ),
		)
	);
}

/**
 * Get a lead name from raw saved data.
 *
 * @param int $post_id Lead ID.
 * @return string
 */
function design_interera_lead_crm_get_lead_name( $post_id ) {
	$data = get_post_meta( $post_id, '_lead_data', true );
	$data = is_array( $data ) ? $data : array();

	foreach ( array( 'name', 'your-name', 'client_name', 'fio' ) as $key ) {
		if ( ! empty( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
			return sanitize_text_field( $data[ $key ] );
		}
	}

	foreach ( $data as $key => $value ) {
		if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
			continue;
		}
		if ( false !== strpos( (string) $key, 'name' ) || false !== strpos( (string) $key, 'имя' ) ) {
			return sanitize_text_field( $value );
		}
	}

	return '';
}

/**
 * Get the latest CRM message.
 *
 * @param int $post_id Lead ID.
 * @return array|null
 */
function design_interera_lead_crm_get_last_message( $post_id ) {
	$messages = get_post_meta( $post_id, '_lead_crm_messages', true );
	$messages = is_array( $messages ) ? array_values( $messages ) : array();

	return $messages ? end( $messages ) : null;
}

/**
 * Enqueue CRM admin assets.
 *
 * @param string $hook Current admin hook.
 */
function design_interera_lead_crm_enqueue_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'design_lead' !== $screen->post_type ) {
		return;
	}

	$css_path = get_template_directory() . '/assets/css/lead-crm-admin.css';
	$js_path  = get_template_directory() . '/assets/js/lead-crm-admin.js';

	wp_enqueue_style(
		'design-interera-lead-crm-admin',
		get_template_directory_uri() . '/assets/css/lead-crm-admin.css',
		array(),
		file_exists( $css_path ) ? filemtime( $css_path ) : _S_VERSION
	);

	if ( 'post.php' === $hook ) {
		wp_enqueue_script(
			'design-interera-lead-crm-admin',
			get_template_directory_uri() . '/assets/js/lead-crm-admin.js',
			array(),
			file_exists( $js_path ) ? filemtime( $js_path ) : _S_VERSION,
			true
		);

		wp_localize_script(
			'design-interera-lead-crm-admin',
			'designIntereraLeadCrmAdmin',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'design_interera_lead_crm_messages' ),
				'interval' => 4000,
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'design_interera_lead_crm_enqueue_admin_assets' );

/**
 * Add CRM settings under Leads.
 */
function design_interera_lead_crm_add_settings_page() {
	add_submenu_page(
		'edit.php?post_type=design_lead',
		esc_html__( 'Lead CRM', 'design-interera' ),
		esc_html__( 'Lead CRM', 'design-interera' ),
		'manage_options',
		'design-interera-lead-crm',
		'design_interera_lead_crm_render_settings_page'
	);
}
add_action( 'admin_menu', 'design_interera_lead_crm_add_settings_page' );

/**
 * Register CRM settings.
 */
function design_interera_lead_crm_register_settings() {
	register_setting(
		'design_interera_lead_crm',
		DESIGN_INTERERA_LEAD_CRM_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'design_interera_lead_crm_sanitize_settings',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'design_interera_lead_crm_register_settings' );

/**
 * Sanitize CRM settings.
 *
 * @param array $settings Raw settings.
 * @return array
 */
function design_interera_lead_crm_sanitize_settings( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();

	return array(
		'enabled'                        => empty( $settings['enabled'] ) ? '' : '1',
		'site_key'                       => sanitize_key( $settings['site_key'] ?? '' ),
		'telegram_enabled'               => empty( $settings['telegram_enabled'] ) ? '' : '1',
		'telegram_bot_token'             => sanitize_text_field( $settings['telegram_bot_token'] ?? '' ),
		'telegram_bot_username'          => design_interera_lead_crm_normalize_bot_username( $settings['telegram_bot_username'] ?? '' ),
		'telegram_manager_chat'          => sanitize_text_field( $settings['telegram_manager_chat'] ?? '' ),
		'telegram_webhook_key'           => sanitize_text_field( $settings['telegram_webhook_key'] ?? '' ),
		'telegram_polling'               => empty( $settings['telegram_polling'] ) ? '' : '1',
		'telegram_redirect_after_submit' => empty( $settings['telegram_redirect_after_submit'] ) ? '0' : '1',
		'max_enabled'                    => empty( $settings['max_enabled'] ) ? '' : '1',
		'max_bot_token'                  => sanitize_text_field( $settings['max_bot_token'] ?? '' ),
		'max_bot_username'               => preg_replace( '/[^A-Za-z0-9_]/', '', ltrim( sanitize_text_field( $settings['max_bot_username'] ?? '' ), '@' ) ),
		'max_webhook_secret'              => preg_replace( '/[^A-Za-z0-9-]/', '', sanitize_text_field( $settings['max_webhook_secret'] ?? '' ) ),
		'max_webhook_url'                 => esc_url_raw( $settings['max_webhook_url'] ?? '' ),
	);
}

/**
 * Render CRM settings page.
 */
function design_interera_lead_crm_render_settings_page() {
	$settings    = design_interera_lead_crm_get_settings();
	$webhook_url = rest_url( 'design-interera/v1/telegram-webhook' );
	$webhook_log = get_option( DESIGN_INTERERA_LEAD_CRM_LOG_OPTION, array() );
	$webhook_log = is_array( $webhook_log ) ? array_reverse( $webhook_log ) : array();

	if ( '' !== trim( (string) $settings['telegram_webhook_key'] ) ) {
		$webhook_url = add_query_arg( 'key', rawurlencode( $settings['telegram_webhook_key'] ), $webhook_url );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Lead CRM и Telegram', 'design-interera' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'design_interera_lead_crm' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Модуль', 'design-interera' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>>
							<?php esc_html_e( 'Включить Lead CRM', 'design-interera' ); ?>
						</label>
					</td>
				</tr>
		<tr>
					<th scope="row"><?php esc_html_e( 'Telegram', 'design-interera' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_enabled]" value="1" <?php checked( ! empty( $settings['telegram_enabled'] ) ); ?>>
							<?php esc_html_e( 'Показывать Telegram-связку для заявок', 'design-interera' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'MAX', 'design-interera' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[max_enabled]" value="1" <?php checked( ! empty( $settings['max_enabled'] ) ); ?>>
							<?php esc_html_e( 'Показывать MAX для заявок', 'design-interera' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-max-token"><?php esc_html_e( 'MAX bot token', 'design-interera' ); ?></label></th>
					<td><input class="regular-text" id="lead-crm-max-token" type="password" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[max_bot_token]" value="<?php echo esc_attr( $settings['max_bot_token'] ); ?>" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-max-username"><?php esc_html_e( 'MAX bot username', 'design-interera' ); ?></label></th>
					<td><input class="regular-text" id="lead-crm-max-username" type="text" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[max_bot_username]" value="<?php echo esc_attr( $settings['max_bot_username'] ); ?>" placeholder="se13769167_bot"></td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-max-secret"><?php esc_html_e( 'MAX webhook secret', 'design-interera' ); ?></label></th>
					<td>
						<input class="regular-text" id="lead-crm-max-secret" type="text" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[max_webhook_secret]" value="<?php echo esc_attr( $settings['max_webhook_secret'] ); ?>">
						<p class="description"><?php esc_html_e( 'Длинная случайная строка для проверки заголовка X-Max-Bot-Api-Secret.', 'design-interera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-max-webhook-url"><?php esc_html_e( 'MAX webhook URL', 'design-interera' ); ?></label></th>
					<td>
						<input class="large-text" id="lead-crm-max-webhook-url" type="url" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[max_webhook_url]" value="<?php echo esc_attr( $settings['max_webhook_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'Для общей сети сайтов используйте endpoint /max вашего Cloudflare Worker.', 'design-interera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-site-key"><?php esc_html_e( 'Ключ сайта', 'design-interera' ); ?></label></th>
					<td>
						<input class="regular-text" id="lead-crm-site-key" type="text" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[site_key]" value="<?php echo esc_attr( $settings['site_key'] ); ?>" placeholder="main">
						<p class="description"><?php esc_html_e( 'Короткий ключ для одного бота и Worker на нескольких сайтах: main, krasnodar, krasnoyarsk, ekaterinburg, yaroslavl. Он попадет в Telegram start-ссылку.', 'design-interera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-bot-token"><?php esc_html_e( 'Bot token', 'design-interera' ); ?></label></th>
					<td><input class="regular-text" id="lead-crm-bot-token" type="password" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_bot_token]" value="<?php echo esc_attr( $settings['telegram_bot_token'] ); ?>" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-bot-username"><?php esc_html_e( 'Bot username', 'design-interera' ); ?></label></th>
					<td><input class="regular-text" id="lead-crm-bot-username" type="text" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_bot_username]" value="<?php echo esc_attr( $settings['telegram_bot_username'] ); ?>" placeholder="my_bot"></td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-manager-chat"><?php esc_html_e( 'Chat ID менеджера', 'design-interera' ); ?></label></th>
					<td><input class="regular-text" id="lead-crm-manager-chat" type="text" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_manager_chat]" value="<?php echo esc_attr( $settings['telegram_manager_chat'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="lead-crm-webhook-key"><?php esc_html_e( 'Webhook key', 'design-interera' ); ?></label></th>
					<td>
						<input class="regular-text" id="lead-crm-webhook-key" type="text" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_webhook_key]" value="<?php echo esc_attr( $settings['telegram_webhook_key'] ); ?>">
						<p class="description"><?php esc_html_e( 'Любая длинная случайная строка. Она защищает публичный webhook URL.', 'design-interera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Polling', 'design-interera' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_polling]" value="1" <?php checked( ! empty( $settings['telegram_polling'] ) ); ?>>
							<?php esc_html_e( 'Забирать сообщения через getUpdates вместо входящего webhook', 'design-interera' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Не включайте вместе с Worker/webhook. Это запасной режим, когда webhook недоступен; ответы будут приходить с задержкой до минуты.', 'design-interera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'После отправки формы', 'design-interera' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( DESIGN_INTERERA_LEAD_CRM_OPTION ); ?>[telegram_redirect_after_submit]" value="1" <?php checked( '0' !== (string) $settings['telegram_redirect_after_submit'] ); ?>>
							<?php esc_html_e( 'Сразу открывать Telegram вместо окна успешной отправки', 'design-interera' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Если Telegram-ссылка создана, пользователь после отправки заявки сразу перейдет к боту.', 'design-interera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Webhook URL', 'design-interera' ); ?></th>
					<td><code><?php echo esc_html( $webhook_url ); ?></code></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<div style="display:flex;gap:12px;align-items:center;margin:16px 0 24px;">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="design_interera_lead_crm_setup_max_webhook">
				<?php wp_nonce_field( 'design_interera_lead_crm_setup_max_webhook' ); ?>
				<?php submit_button( esc_html__( 'Настроить webhook MAX', 'design-interera' ), 'primary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="design_interera_lead_crm_poll_now">
				<?php wp_nonce_field( 'design_interera_lead_crm_poll_now' ); ?>
				<?php submit_button( esc_html__( 'Проверить Telegram сейчас', 'design-interera' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="design_interera_lead_crm_delete_webhook_now">
				<?php wp_nonce_field( 'design_interera_lead_crm_delete_webhook_now' ); ?>
				<?php submit_button( esc_html__( 'Отключить webhook Telegram', 'design-interera' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<h2><?php esc_html_e( 'Последние события Telegram и MAX webhook', 'design-interera' ); ?></h2>
		<?php if ( $webhook_log ) : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Время', 'design-interera' ); ?></th>
						<th><?php esc_html_e( 'Событие', 'design-interera' ); ?></th>
						<th><?php esc_html_e( 'Данные', 'design-interera' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $webhook_log as $event ) : ?>
						<tr>
							<td><?php echo esc_html( $event['time'] ?? '' ); ?></td>
							<td><code><?php echo esc_html( $event['event'] ?? '' ); ?></code></td>
							<td><code><?php echo esc_html( wp_json_encode( $event['data'] ?? array(), JSON_UNESCAPED_UNICODE ) ); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'Событий пока нет.', 'design-interera' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Add CRM metabox.
 */
function design_interera_lead_crm_add_metaboxes() {
	remove_meta_box( 'design-interera-lead-status', 'design_lead', 'side' );
	remove_meta_box( 'submitdiv', 'design_lead', 'side' );

	add_meta_box(
		'design-interera-lead-crm-state',
		esc_html__( 'CRM', 'design-interera' ),
		'design_interera_lead_crm_render_state_metabox',
		'design_lead',
		'side',
		'high'
	);

	add_meta_box(
		'design-interera-lead-crm-data',
		esc_html__( 'Данные заявки', 'design-interera' ),
		'design_interera_lead_crm_render_data_metabox',
		'design_lead',
		'normal',
		'high'
	);

	add_meta_box(
		'design-interera-lead-crm',
		esc_html__( 'Переписка и мессенджер', 'design-interera' ),
		'design_interera_lead_crm_render_metabox',
		'design_lead',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_design_lead', 'design_interera_lead_crm_add_metaboxes' );

/**
 * Render status and manager sidebox.
 *
 * @param WP_Post $post Lead post.
 */
function design_interera_lead_crm_render_state_metabox( $post ) {
	$status     = get_post_meta( $post->ID, '_lead_status', true ) ?: 'new';
	$manager_id = (int) get_post_meta( $post->ID, '_lead_crm_manager_id', true );
	$manager    = $manager_id ? get_user_by( 'id', $manager_id ) : null;

	wp_nonce_field( 'design_interera_lead_crm_save_state', 'design_interera_lead_crm_state_nonce' );
	?>
	<p>
		<label for="design-interera-lead-crm-status"><strong><?php esc_html_e( 'Статус', 'design-interera' ); ?></strong></label>
		<select id="design-interera-lead-crm-status" name="design_interera_lead_crm_status" class="widefat">
			<?php foreach ( design_interera_lead_crm_get_statuses() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php if ( ! design_interera_lead_crm_is_restricted_manager() ) : ?>
		<p>
			<strong><?php esc_html_e( 'Ответственный', 'design-interera' ); ?></strong>
			<label class="screen-reader-text" for="design-interera-lead-crm-manager"><?php esc_html_e( 'Ответственный', 'design-interera' ); ?></label>
			<select id="design-interera-lead-crm-manager" name="design_interera_lead_crm_manager_id" class="widefat">
				<option value="0"><?php esc_html_e( 'Не назначен', 'design-interera' ); ?></option>
				<?php foreach ( design_interera_lead_crm_get_manager_users() as $manager_option ) : ?>
					<option value="<?php echo esc_attr( $manager_option->ID ); ?>" <?php selected( $manager_id, $manager_option->ID ); ?>><?php echo esc_html( $manager_option->display_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
	<?php endif; ?>
	<p>
		<button type="submit" name="save" class="button button-primary button-large"><?php esc_html_e( 'Сохранить заявку', 'design-interera' ); ?></button>
	</p>
	<?php
}

/**
 * Render normalized lead data.
 *
 * @param WP_Post $post Lead post.
 */
function design_interera_lead_crm_render_data_metabox( $post ) {
	$data = get_post_meta( $post->ID, '_lead_data', true );
	$data = is_array( $data ) ? $data : array();
	$source_url   = get_post_meta( $post->ID, '_lead_source_url', true );
	$source_title = get_post_meta( $post->ID, '_lead_source_title', true );
	$form_context = get_post_meta( $post->ID, '_lead_form_context', true );
	$ip           = get_post_meta( $post->ID, '_lead_ip', true );
	$name         = design_interera_lead_crm_get_lead_name( $post->ID );
	$phone        = get_post_meta( $post->ID, '_lead_phone', true );
	$email        = get_post_meta( $post->ID, '_lead_email', true );
	$messenger    = $data['messenger'] ?? get_post_meta( $post->ID, '_lead_crm_channel_requested', true );
	$quiz_answers = array();

	foreach ( $data as $key => $value ) {
		if ( preg_match( '/^quiz_answer_(\d+)$/', (string) $key, $matches ) && is_scalar( $value ) && '' !== trim( (string) $value ) ) {
			$quiz_answers[ (int) $matches[1] ] = trim( (string) $value );
		}
	}

	ksort( $quiz_answers );
	?>
	<div class="lead-crm-lead-card">
		<div class="lead-crm-lead-card__head">
			<div>
				<span class="lead-crm-eyebrow"><?php esc_html_e( 'Заявка', 'design-interera' ); ?></span>
				<h3><?php echo esc_html( design_interera_lead_crm_get_admin_title( $post->ID ) ); ?></h3>
			</div>
			<span class="lead-crm-lead-card__id">#<?php echo esc_html( (string) $post->ID ); ?></span>
		</div>

		<div class="lead-crm-details-grid">
			<?php if ( $name || $phone || $email || $messenger ) : ?>
			<section class="lead-crm-card lead-crm-card--contact">
				<span class="lead-crm-card__icon" aria-hidden="true">☎</span>
				<h3><?php esc_html_e( 'Контакт клиента', 'design-interera' ); ?></h3>
				<dl class="lead-crm-fields">
					<?php if ( $name ) : ?>
					<div>
						<dt><?php esc_html_e( 'Имя', 'design-interera' ); ?></dt>
						<dd><?php echo esc_html( $name ); ?></dd>
					</div>
					<?php endif; ?>
					<?php if ( $phone ) : ?>
					<div>
						<dt><?php esc_html_e( 'Телефон', 'design-interera' ); ?></dt>
						<dd>
							<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
						</dd>
					</div>
					<?php endif; ?>
					<?php if ( $email ) : ?>
					<div>
						<dt><?php esc_html_e( 'Email', 'design-interera' ); ?></dt>
						<dd>
							<a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
						</dd>
					</div>
					<?php endif; ?>
					<?php if ( $messenger ) : ?>
					<div>
						<dt><?php esc_html_e( 'Мессенджер', 'design-interera' ); ?></dt>
						<dd><?php echo esc_html( $messenger ); ?></dd>
					</div>
					<?php endif; ?>
				</dl>
			</section>
			<?php endif; ?>

			<section class="lead-crm-card lead-crm-card--source">
				<span class="lead-crm-card__icon" aria-hidden="true">⌂</span>
				<h3><?php esc_html_e( 'Откуда пришла заявка', 'design-interera' ); ?></h3>
				<dl class="lead-crm-fields">
					<?php if ( $form_context ) : ?><div>
						<dt><?php esc_html_e( 'Форма', 'design-interera' ); ?></dt>
						<dd><?php echo esc_html( $form_context ); ?></dd>
					</div><?php endif; ?>
					<?php if ( $source_url ) : ?><div>
						<dt><?php esc_html_e( 'Страница', 'design-interera' ); ?></dt>
						<dd>
							<a href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $source_title ?: $source_url ); ?></a>
						</dd>
					</div><?php endif; ?>
					<?php if ( $ip ) : ?>
						<div>
							<dt>IP</dt>
							<dd><?php echo esc_html( $ip ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
			</section>
		</div>

		<?php if ( $quiz_answers ) : ?>
			<section class="lead-crm-card lead-crm-card--answers">
				<h3><?php esc_html_e( 'Ответы квиза', 'design-interera' ); ?></h3>
				<div class="lead-crm-answer-list">
					<?php foreach ( $quiz_answers as $number => $answer ) : ?>
						<div class="lead-crm-answer">
							<strong><?php echo esc_html( sprintf( __( 'Вопрос %d', 'design-interera' ), $number ) ); ?></strong>
							<p><?php echo esc_html( $answer ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render CRM thread messages.
 *
 * @param array $messages Lead messages.
 * @return string
 */
function design_interera_lead_crm_render_thread_messages( $messages ) {
	$messages = is_array( $messages ) ? $messages : array();

	ob_start();
	?>
	<?php if ( $messages ) : ?>
		<?php foreach ( $messages as $message ) : ?>
			<div class="lead-crm-message lead-crm-message--<?php echo esc_attr( sanitize_html_class( $message['author'] ?? 'system' ) ); ?>">
				<small><?php echo esc_html( ( $message['time'] ?? '' ) . ' / ' . ( $message['author'] ?? '' ) ); ?></small>
				<p><?php echo esc_html( $message['text'] ?? '' ); ?></p>
			</div>
		<?php endforeach; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'История пока пустая.', 'design-interera' ); ?></p>
	<?php endif; ?>
	<?php
	return trim( ob_get_clean() );
}

/**
 * AJAX endpoint for live CRM thread updates.
 */
function design_interera_lead_crm_ajax_get_messages() {
	check_ajax_referer( 'design_interera_lead_crm_messages', 'nonce' );

	$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;

	if ( ! $lead_id || ! current_user_can( 'edit_post', $lead_id ) ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Нет доступа к заявке.', 'design-interera' ),
			),
			403
		);
	}

	$messages = get_post_meta( $lead_id, '_lead_crm_messages', true );
	$messages = is_array( $messages ) ? array_values( $messages ) : array();

	wp_send_json_success(
		array(
			'html'  => design_interera_lead_crm_render_thread_messages( $messages ),
			'count' => count( $messages ),
		)
	);
}
add_action( 'wp_ajax_design_interera_lead_crm_get_messages', 'design_interera_lead_crm_ajax_get_messages' );

/**
 * AJAX endpoint for manager replies.
 */
function design_interera_lead_crm_ajax_send_reply() {
	check_ajax_referer( 'design_interera_lead_crm_messages', 'nonce' );

	$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
	$reply   = isset( $_POST['reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reply'] ) ) : '';

	if ( ! $lead_id || ! current_user_can( 'edit_post', $lead_id ) ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Нет доступа к заявке.', 'design-interera' ),
			),
			403
		);
	}

	if ( '' === $reply ) {
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Введите текст ответа.', 'design-interera' ),
			),
			422
		);
	}

	$result = design_interera_lead_crm_send_channel_message( $lead_id, $reply );
	$error  = is_wp_error( $result ) ? $result->get_error_message() : '';
	update_post_meta( $lead_id, '_lead_crm_last_send_error', $error );
	if ( '' === $error ) {
		design_interera_lead_crm_add_message( $lead_id, 'manager', $reply, array( 'channel' => get_post_meta( $lead_id, '_lead_crm_channel', true ) ) );
	}

	$messages = get_post_meta( $lead_id, '_lead_crm_messages', true );
	$messages = is_array( $messages ) ? array_values( $messages ) : array();

	wp_send_json_success(
		array(
			'html'    => design_interera_lead_crm_render_thread_messages( $messages ),
			'count'   => count( $messages ),
			'message' => $error
				? sprintf( esc_html__( 'Ответ сохранен, но Telegram не принял сообщение: %s', 'design-interera' ), $error )
				: esc_html__( 'Ответ отправлен.', 'design-interera' ),
			'error'   => $error,
		)
	);
}
add_action( 'wp_ajax_design_interera_lead_crm_send_reply', 'design_interera_lead_crm_ajax_send_reply' );

/**
 * Render CRM metabox.
 *
 * @param WP_Post $post Lead post.
 */
function design_interera_lead_crm_render_metabox( $post ) {
	$telegram_chat = get_post_meta( $post->ID, '_lead_crm_telegram_chat_id', true );
	$telegram_user = get_post_meta( $post->ID, '_lead_crm_telegram_username', true );
	$telegram_name = get_post_meta( $post->ID, '_lead_crm_telegram_name', true );
	$messages      = get_post_meta( $post->ID, '_lead_crm_messages', true );
	$messages      = is_array( $messages ) ? $messages : array();
	$telegram_url  = design_interera_lead_crm_get_telegram_url( $post->ID );
	$max_chat      = get_post_meta( $post->ID, '_lead_crm_max_chat_id', true );
	$max_user      = get_post_meta( $post->ID, '_lead_crm_max_username', true );
	$max_name      = get_post_meta( $post->ID, '_lead_crm_max_name', true );
	$max_url       = design_interera_lead_crm_get_max_url( $post->ID );
	$channel       = get_post_meta( $post->ID, '_lead_crm_channel', true );

	wp_nonce_field( 'design_interera_lead_crm_save', 'design_interera_lead_crm_nonce' );
	?>
	<div class="lead-crm-telegram-head">
		<div>
			<strong><?php esc_html_e( 'Telegram', 'design-interera' ); ?></strong><br>
			<?php
			if ( $telegram_chat ) {
				echo esc_html( trim( ( $telegram_user ? '@' . $telegram_user : '' ) . ' ' . ( $telegram_name ? '(' . $telegram_name . ')' : '' ) ) ?: $telegram_chat );
			} elseif ( $telegram_url ) {
				printf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $telegram_url ), esc_html__( 'Ссылка для запуска бота', 'design-interera' ) );
			} else {
				esc_html_e( 'не подключен', 'design-interera' );
			}
			?>
		</div>
		<?php if ( $telegram_chat ) : ?>
			<span class="lead-crm-pill lead-crm-pill--ok"><?php esc_html_e( 'Чат привязан', 'design-interera' ); ?></span>
		<?php endif; ?>
	</div>
	<div class="lead-crm-telegram-head">
		<div>
			<strong><?php esc_html_e( 'MAX', 'design-interera' ); ?></strong><br>
			<?php
			if ( $max_chat ) {
				echo esc_html( trim( ( $max_user ? '@' . $max_user : '' ) . ' ' . ( $max_name ? '(' . $max_name . ')' : '' ) ) ?: $max_chat );
			} elseif ( $max_url ) {
				printf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $max_url ), esc_html__( 'Ссылка для запуска MAX', 'design-interera' ) );
			} else {
				esc_html_e( 'не подключен', 'design-interera' );
			}
			?>
		</div>
		<?php if ( $max_chat ) : ?>
			<span class="lead-crm-pill lead-crm-pill--ok"><?php esc_html_e( 'Чат привязан', 'design-interera' ); ?></span>
		<?php endif; ?>
	</div>
	<div class="lead-crm-thread" data-lead-crm-thread data-lead-id="<?php echo esc_attr( $post->ID ); ?>" data-message-count="<?php echo esc_attr( count( $messages ) ); ?>">
		<?php echo design_interera_lead_crm_render_thread_messages( $messages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<p>
		<label for="lead-crm-reply"><strong><?php esc_html_e( 'Ответ менеджера', 'design-interera' ); ?></strong></label>
		<textarea id="lead-crm-reply" name="design_interera_lead_crm_reply" rows="4" class="widefat"></textarea>
	</p>
	<p class="lead-crm-reply-actions">
		<button class="button button-primary" type="button" data-lead-crm-send-reply><?php esc_html_e( 'Отправить ответ', 'design-interera' ); ?></button>
		<span class="lead-crm-reply-status" data-lead-crm-reply-status aria-live="polite"></span>
	</p>
	<p class="description"><?php echo esc_html( sprintf( __( 'Сообщение уйдет в %s, если пользователь привязал чат к заявке.', 'design-interera' ), 'max' === $channel ? 'MAX' : 'Telegram' ) ); ?></p>
	<?php
	$last_error = get_post_meta( $post->ID, '_lead_crm_last_send_error', true );
	if ( $last_error ) :
		?>
		<p class="notice notice-error inline"><strong><?php esc_html_e( 'Последняя ошибка отправки:', 'design-interera' ); ?></strong> <?php echo esc_html( $last_error ); ?></p>
	<?php endif; ?>
	<?php
}

/**
 * Save and send manager replies.
 *
 * @param int $post_id Lead post ID.
 */
function design_interera_lead_crm_save_metabox( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['design_interera_lead_crm_state_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['design_interera_lead_crm_state_nonce'] ) ), 'design_interera_lead_crm_save_state' ) ) {
		$status   = isset( $_POST['design_interera_lead_crm_status'] ) ? sanitize_key( wp_unslash( $_POST['design_interera_lead_crm_status'] ) ) : 'new';
		$statuses = array_keys( design_interera_lead_crm_get_statuses() );
		update_post_meta( $post_id, '_lead_status', in_array( $status, $statuses, true ) ? $status : 'new' );

		if ( ! design_interera_lead_crm_is_restricted_manager() ) {
			update_post_meta( $post_id, '_lead_crm_manager_id', isset( $_POST['design_interera_lead_crm_manager_id'] ) ? absint( $_POST['design_interera_lead_crm_manager_id'] ) : 0 );
		}
	}

	if ( ! isset( $_POST['design_interera_lead_crm_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['design_interera_lead_crm_nonce'] ) ), 'design_interera_lead_crm_save' ) ) {
		return;
	}

	$reply = isset( $_POST['design_interera_lead_crm_reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['design_interera_lead_crm_reply'] ) ) : '';
	$reply = trim( $reply );

	if ( '' === $reply ) {
		return;
	}

	$result = design_interera_lead_crm_send_channel_message( $post_id, $reply );
	update_post_meta( $post_id, '_lead_crm_last_send_error', is_wp_error( $result ) ? $result->get_error_message() : '' );
	if ( ! is_wp_error( $result ) ) {
		design_interera_lead_crm_add_message( $post_id, 'manager', $reply, array( 'channel' => get_post_meta( $post_id, '_lead_crm_channel', true ) ) );
	}
}
add_action( 'save_post_design_lead', 'design_interera_lead_crm_save_metabox' );

/**
 * Enqueue optional frontend enhancements for Telegram action in success modal.
 */
function design_interera_lead_crm_enqueue_assets() {
	if ( is_admin() || ! design_interera_lead_crm_is_enabled() ) {
		return;
	}

	$settings = design_interera_lead_crm_get_settings();
	$css_path = get_template_directory() . '/assets/css/lead-crm.css';
	$js_path  = get_template_directory() . '/assets/js/lead-crm.js';

	wp_enqueue_style(
		'design-interera-lead-crm',
		get_template_directory_uri() . '/assets/css/lead-crm.css',
		array( 'design-interera-layout' ),
		file_exists( $css_path ) ? filemtime( $css_path ) : _S_VERSION
	);

	wp_enqueue_script(
		'design-interera-lead-crm',
		get_template_directory_uri() . '/assets/js/lead-crm.js',
		array( 'design-interera-modal' ),
		file_exists( $js_path ) ? filemtime( $js_path ) : _S_VERSION,
		true
	);

	wp_localize_script(
		'design-interera-lead-crm',
		'designIntereraLeadCrm',
		array(
			'redirectAfterSubmit' => ( design_interera_lead_crm_telegram_is_ready() || design_interera_lead_crm_max_is_ready() ) && '0' !== (string) $settings['telegram_redirect_after_submit'],
		)
	);
}
add_action( 'wp_enqueue_scripts', 'design_interera_lead_crm_enqueue_assets', 30 );

require_once get_template_directory() . '/inc/lead-crm/max.php';
