<?php
/**
 * Custom post types and taxonomies.
 *
 * @package design-interera
 */

/**
 * Register design objects post type.
 */
function design_interera_register_design_objects() {
	$labels = array(
		'name'                  => esc_html__( 'Объекты', 'design-interera' ),
		'singular_name'         => esc_html__( 'Объект', 'design-interera' ),
		'menu_name'             => esc_html__( 'Объекты', 'design-interera' ),
		'name_admin_bar'        => esc_html__( 'Объект', 'design-interera' ),
		'add_new'               => esc_html__( 'Добавить объект', 'design-interera' ),
		'add_new_item'          => esc_html__( 'Добавить объект', 'design-interera' ),
		'new_item'              => esc_html__( 'Новый объект', 'design-interera' ),
		'edit_item'             => esc_html__( 'Редактировать объект', 'design-interera' ),
		'view_item'             => esc_html__( 'Смотреть объект', 'design-interera' ),
		'all_items'             => esc_html__( 'Все объекты', 'design-interera' ),
		'search_items'          => esc_html__( 'Искать объекты', 'design-interera' ),
		'not_found'             => esc_html__( 'Объекты не найдены', 'design-interera' ),
		'not_found_in_trash'    => esc_html__( 'В корзине объектов нет', 'design-interera' ),
		'featured_image'        => esc_html__( 'Изображение объекта', 'design-interera' ),
		'set_featured_image'    => esc_html__( 'Задать изображение объекта', 'design-interera' ),
		'remove_featured_image' => esc_html__( 'Удалить изображение объекта', 'design-interera' ),
	);

	register_post_type(
		'design_object',
		array(
			'labels'             => $labels,
			'public'             => true,
			'has_archive'        => false,
			'menu_icon'          => 'dashicons-building',
			'menu_position'      => 21,
			'rewrite'            => array(
				'slug'       => 'portfolio',
				'with_front' => false,
			),
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
			'show_in_rest'       => true,
			'publicly_queryable' => true,
		)
	);

	register_taxonomy(
		'design_object_type',
		array( 'design_object' ),
		array(
			'labels'            => array(
				'name'          => esc_html__( 'Типы объектов', 'design-interera' ),
				'singular_name' => esc_html__( 'Тип объекта', 'design-interera' ),
				'menu_name'     => esc_html__( 'Типы объектов', 'design-interera' ),
				'add_new_item'  => esc_html__( 'Добавить тип объекта', 'design-interera' ),
				'edit_item'     => esc_html__( 'Редактировать тип объекта', 'design-interera' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'object-type',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'design_interera_register_design_objects' );

/**
 * Register client reviews post type.
 */
function design_interera_register_client_reviews() {
	$labels = array(
		'name'                  => esc_html__( 'Отзывы', 'design-interera' ),
		'singular_name'         => esc_html__( 'Отзыв', 'design-interera' ),
		'menu_name'             => esc_html__( 'Отзывы', 'design-interera' ),
		'name_admin_bar'        => esc_html__( 'Отзыв', 'design-interera' ),
		'add_new'               => esc_html__( 'Добавить отзыв', 'design-interera' ),
		'add_new_item'          => esc_html__( 'Добавить отзыв', 'design-interera' ),
		'new_item'              => esc_html__( 'Новый отзыв', 'design-interera' ),
		'edit_item'             => esc_html__( 'Редактировать отзыв', 'design-interera' ),
		'view_item'             => esc_html__( 'Смотреть отзыв', 'design-interera' ),
		'all_items'             => esc_html__( 'Все отзывы', 'design-interera' ),
		'search_items'          => esc_html__( 'Искать отзывы', 'design-interera' ),
		'not_found'             => esc_html__( 'Отзывы не найдены', 'design-interera' ),
		'not_found_in_trash'    => esc_html__( 'В корзине отзывов нет', 'design-interera' ),
		'featured_image'        => esc_html__( 'Изображение отзыва', 'design-interera' ),
		'set_featured_image'    => esc_html__( 'Задать изображение отзыва', 'design-interera' ),
		'remove_featured_image' => esc_html__( 'Удалить изображение отзыва', 'design-interera' ),
	);

	register_post_type(
		'client_review',
		array(
			'labels'             => $labels,
			'public'             => true,
			'has_archive'        => true,
			'menu_icon'          => 'dashicons-format-quote',
			'menu_position'      => 22,
			'rewrite'            => array(
				'slug'       => 'reviews',
				'with_front' => false,
			),
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
			'show_in_rest'       => true,
			'publicly_queryable' => true,
		)
	);
}
add_action( 'init', 'design_interera_register_client_reviews' );

/**
 * Register lead requests post type.
 */
function design_interera_register_leads() {
	$labels = array(
		'name'               => esc_html__( 'Заявки', 'design-interera' ),
		'singular_name'      => esc_html__( 'Заявка', 'design-interera' ),
		'menu_name'          => esc_html__( 'Заявки', 'design-interera' ),
		'name_admin_bar'     => esc_html__( 'Заявка', 'design-interera' ),
		'add_new'            => esc_html__( 'Добавить заявку', 'design-interera' ),
		'add_new_item'       => esc_html__( 'Добавить заявку', 'design-interera' ),
		'new_item'           => esc_html__( 'Новая заявка', 'design-interera' ),
		'edit_item'          => esc_html__( 'Редактировать заявку', 'design-interera' ),
		'view_item'          => esc_html__( 'Смотреть заявку', 'design-interera' ),
		'all_items'          => esc_html__( 'Все заявки', 'design-interera' ),
		'search_items'       => esc_html__( 'Искать заявки', 'design-interera' ),
		'not_found'          => esc_html__( 'Заявки не найдены', 'design-interera' ),
		'not_found_in_trash' => esc_html__( 'В корзине заявок нет', 'design-interera' ),
	);

	register_post_type(
		'design_lead',
		array(
			'labels'              => $labels,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'capability_type'     => array( 'design_lead', 'design_leads' ),
			'capabilities'        => array(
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
			),
			'map_meta_cap'        => true,
			'menu_icon'           => 'dashicons-email-alt2',
			'menu_position'       => 23,
			'supports'            => array( 'title' ),
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'show_in_rest'        => false,
		)
	);
}
add_action( 'init', 'design_interera_register_leads' );
