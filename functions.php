<?php
/**
 * design-interera functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package design-interera
 */

if ( ! defined( '_S_VERSION' ) ) {
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Set up theme defaults and WordPress feature support.
 */
function design_interera_setup() {
	load_theme_textdomain( 'design-interera', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );

	register_nav_menus(
		array(
			'menu-1'          => esc_html__( 'Основное меню', 'design-interera' ),
			'footer-main'     => esc_html__( 'Футер: основное меню колонками', 'design-interera' ),
			'footer-design'   => esc_html__( 'Футер: дизайн помещений', 'design-interera' ),
			'footer-services' => esc_html__( 'Футер: услуги и цены', 'design-interera' ),
			'footer-ideas'    => esc_html__( 'Футер: идеи и статьи', 'design-interera' ),
			'footer-legal'    => esc_html__( 'Футер: служебные ссылки', 'design-interera' ),
		)
	);

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

}
add_action( 'after_setup_theme', 'design_interera_setup' );

/**
 * Set the default content width.
 */
function design_interera_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'design_interera_content_width', 640 );
}
add_action( 'after_setup_theme', 'design_interera_content_width', 0 );

/**
 * Check whether the current page has rows in a flexible ACF field.
 *
 * @param string $field_name Flexible content field name.
 * @return bool
 */
function design_interera_page_has_flexible_rows( $field_name ) {
	if ( ! is_singular( 'page' ) || ! function_exists( 'get_field' ) ) {
		return false;
	}

	$page_id = (int) get_queried_object_id();

	if ( ! $page_id ) {
		return false;
	}

	$sections = get_field( $field_name, $page_id );

	return is_array( $sections ) && ! empty( $sections );
}

/**
 * Check whether the current request should use the home flexible sections.
 *
 * @return bool
 */
function design_interera_is_home_sections_page() {
	return is_front_page() || is_page_template( 'page-home-acf.php' ) || design_interera_page_has_flexible_rows( 'home_sections' );
}

/**
 * Add a stable body class for page copies that render home sections.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function design_interera_home_sections_body_class( $classes ) {
	if ( design_interera_is_home_sections_page() ) {
		$classes[] = 'home-sections-page';
	}

	return $classes;
}
add_filter( 'body_class', 'design_interera_home_sections_body_class' );

/**
 * Check whether the current front page uses the scroll-video hero variant.
 *
 * @return bool
 */
function design_interera_has_scroll_video_hero() {
	if ( ! design_interera_is_home_sections_page() || ! function_exists( 'get_field' ) ) {
		return false;
	}

	$page_id = is_front_page() ? (int) get_option( 'page_on_front' ) : (int) get_queried_object_id();

	if ( ! $page_id ) {
		$page_id = (int) get_queried_object_id();
	}

	if ( ! $page_id ) {
		return false;
	}

	$sections = get_field( 'home_sections', $page_id );

	if ( ! is_array( $sections ) ) {
		$sections = get_field( 'page_sections', $page_id );
	}

	if ( ! is_array( $sections ) ) {
		return false;
	}

	foreach ( $sections as $section ) {
		if ( is_array( $section ) && 'hero' === ( $section['acf_fc_layout'] ?? '' ) && 'scroll_video' === ( $section['variant'] ?? '' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Get frontend lead form submit text.
 *
 * @param string $fallback Original button text from ACF.
 * @return string
 */
function design_interera_get_lead_submit_text( $fallback = '' ) {
	return apply_filters(
		'design_interera_lead_submit_text',
		__( 'Получить результат в Telegram', 'design-interera' ),
		$fallback
	);
}

/**
 * Enqueue scripts and styles.
 */
function design_interera_scripts() {
	$navigation_path    = get_template_directory() . '/js/navigation.js';
	$navigation_version = file_exists( $navigation_path ) ? filemtime( $navigation_path ) : _S_VERSION;
	$layout_path        = get_template_directory() . '/assets/css/layout.css';
	$layout_version     = file_exists( $layout_path ) ? filemtime( $layout_path ) : _S_VERSION;
	$hero_scroll_style_path = get_template_directory() . '/assets/css/hero-scroll.css';
	$hero_static_style_path = get_template_directory() . '/assets/css/hero-static.css';
	$is_home_sections_page  = design_interera_is_home_sections_page();

	wp_enqueue_style( 'design-interera-fonts', get_template_directory_uri() . '/assets/fonts/stylesheet.css', array(), _S_VERSION );
	wp_enqueue_style( 'design-interera-style', get_stylesheet_uri(), array( 'design-interera-fonts' ), _S_VERSION );
	if ( $is_home_sections_page ) {
		wp_enqueue_style(
			'design-interera-hero-scroll',
			get_template_directory_uri() . '/assets/css/hero-scroll.css',
			array( 'design-interera-style' ),
			file_exists( $hero_scroll_style_path ) ? filemtime( $hero_scroll_style_path ) : _S_VERSION
		);
		wp_enqueue_style(
			'design-interera-hero-static',
			get_template_directory_uri() . '/assets/css/hero-static.css',
			array( 'design-interera-hero-scroll' ),
			file_exists( $hero_static_style_path ) ? filemtime( $hero_static_style_path ) : _S_VERSION
		);
	}
	wp_enqueue_style(
		'design-interera-layout',
		get_template_directory_uri() . '/assets/css/layout.css',
		$is_home_sections_page ? array( 'design-interera-style', 'design-interera-hero-scroll', 'design-interera-hero-static' ) : array( 'design-interera-style' ),
		$layout_version
	);

	wp_enqueue_script( 'design-interera-navigation', get_template_directory_uri() . '/js/navigation.js', array(), $navigation_version, true );
	wp_enqueue_script( 'design-interera-modal', get_template_directory_uri() . '/assets/js/modal.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'design-interera-interactions', get_template_directory_uri() . '/assets/js/interactions.js', array(), _S_VERSION, true );
	wp_localize_script(
		'design-interera-modal',
		'designIntereraLeads',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'design_interera_submit_lead' ),
			'error'   => esc_html__( 'Не удалось отправить заявку. Попробуйте позже.', 'design-interera' ),
		)
	);

	if ( is_singular( 'design_object' ) ) {
		wp_enqueue_style( 'design-interera-glightbox', get_template_directory_uri() . '/assets/vendor/glightbox/glightbox.min.css', array(), '3.3.1' );
		wp_enqueue_script( 'design-interera-glightbox', get_template_directory_uri() . '/assets/vendor/glightbox/glightbox.min.js', array(), '3.3.1', true );
		wp_enqueue_script( 'design-interera-object-lightbox', get_template_directory_uri() . '/assets/js/object-lightbox.js', array( 'design-interera-glightbox' ), _S_VERSION, true );
	}

	$animations_style_path  = get_template_directory() . '/assets/css/site-animations.css';
	$animations_script_path = get_template_directory() . '/assets/js/site-animations.js';

	/*
	 * Site-wide animation layer (GSAP + ScrollTrigger + site-animations.js/css).
	 * Fully optional: comment out or delete the four wp_enqueue_* calls below
	 * to disable every animation. The static site stays visually correct and
	 * functional without them — no template or layout dependency. The villa
	 * preloader runs on the front page only (gated by the "home" body class).
	 */
	wp_enqueue_style(
		'design-interera-site-animations',
		get_template_directory_uri() . '/assets/css/site-animations.css',
		array( 'design-interera-layout' ),
			file_exists( $animations_style_path ) ? filemtime( $animations_style_path ) : _S_VERSION
	);
	wp_enqueue_script(
		'design-interera-gsap',
		get_template_directory_uri() . '/assets/vendor/gsap/gsap.min.js',
		array(),
		'3.12.5',
		true
	);
	wp_enqueue_script(
		'design-interera-gsap-scrolltrigger',
		get_template_directory_uri() . '/assets/vendor/gsap/ScrollTrigger.min.js',
		array( 'design-interera-gsap' ),
		'3.12.5',
		true
	);
	wp_enqueue_script(
		'design-interera-gsap-scrollto',
		get_template_directory_uri() . '/assets/vendor/gsap/ScrollToPlugin.min.js',
		array( 'design-interera-gsap' ),
		'3.12.5',
		true
	);
	wp_enqueue_script(
		'design-interera-site-animations',
		get_template_directory_uri() . '/assets/js/site-animations.js',
		array( 'design-interera-gsap', 'design-interera-gsap-scrolltrigger', 'design-interera-gsap-scrollto' ),
		file_exists( $animations_script_path ) ? filemtime( $animations_script_path ) : _S_VERSION,
		true
	);

	if ( $is_home_sections_page ) {
		$hero_quiz_path = get_template_directory() . '/assets/js/hero-quiz.js';
		wp_enqueue_script(
			'design-interera-hero-quiz',
			get_template_directory_uri() . '/assets/js/hero-quiz.js',
			array(),
			file_exists( $hero_quiz_path ) ? filemtime( $hero_quiz_path ) : _S_VERSION,
			true
		);

	}

	if ( $is_home_sections_page ) {
		$hero_scroll_script_path = get_template_directory() . '/assets/js/hero-scroll.js';
		$lenis_style_path        = get_template_directory() . '/assets/vendor/lenis/lenis.css';
		$lenis_script_path       = get_template_directory() . '/assets/vendor/lenis/lenis.min.js';
		$smooth_scroll_path      = get_template_directory() . '/assets/js/smooth-scroll.js';

		wp_enqueue_style(
			'design-interera-lenis',
			get_template_directory_uri() . '/assets/vendor/lenis/lenis.css',
			array(),
			file_exists( $lenis_style_path ) ? filemtime( $lenis_style_path ) : '1.3.25'
		);
		wp_enqueue_script(
			'design-interera-lenis',
			get_template_directory_uri() . '/assets/vendor/lenis/lenis.min.js',
			array(),
			file_exists( $lenis_script_path ) ? filemtime( $lenis_script_path ) : '1.3.25',
			true
		);
		wp_enqueue_script(
			'design-interera-smooth-scroll',
			get_template_directory_uri() . '/assets/js/smooth-scroll.js',
			array( 'design-interera-lenis', 'design-interera-gsap', 'design-interera-gsap-scrolltrigger' ),
			file_exists( $smooth_scroll_path ) ? filemtime( $smooth_scroll_path ) : _S_VERSION,
			true
		);
		wp_enqueue_script(
			'design-interera-hero-scroll',
			get_template_directory_uri() . '/assets/js/hero-scroll.js',
			array( 'design-interera-gsap', 'design-interera-gsap-scrolltrigger', 'design-interera-modal' ),
			file_exists( $hero_scroll_script_path ) ? filemtime( $hero_scroll_script_path ) : _S_VERSION,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'design_interera_scripts' );

/**
 * Page-transition veil: when arriving via an internal link (flag set by
 * site-animations.js on click), a cream overlay is present from the very
 * first paint and fades out via pure CSS — no white flash between pages.
 * Part of the removable animation layer; delete together with it.
 */
function design_interera_transition_veil_boot() {
	?>
	<style id="design-interera-hero-scroll-boot">html:not(.video-scroll-viewed):not(.hero-scroll-js-timeout):not(.sa-intro-active) body.home-sections-page .hero--video-entry{opacity:0!important;visibility:hidden!important}html:not(.video-scroll-viewed):not(.hero-scroll-js-timeout) body.home-sections-page:has(.hero--video-entry) .site-header{opacity:0!important;pointer-events:none!important;visibility:hidden!important}html.video-scroll-viewed body.home-sections-page .hero--video-entry,html.hero-scroll-js-timeout body.home-sections-page .hero--video-entry,html.sa-intro-active body.home-sections-page .hero--video-entry{opacity:1!important;visibility:visible!important}html.video-scroll-viewed body.home-sections-page .site-header,html.hero-scroll-js-timeout body.home-sections-page .site-header{opacity:1!important;pointer-events:auto!important;visibility:visible!important}</style>
	<script>try{var h=document.documentElement;h.classList.add('js');var v=false;if(window.sessionStorage){v=sessionStorage.getItem('videoScrollViewed')==='1';}if(v){h.classList.add('video-scroll-viewed');}else{h.classList.add('hero-scroll-js-pending');window.setTimeout(function(){h.classList.remove('hero-scroll-js-pending');h.classList.add('hero-scroll-js-timeout');},2500);}if(window.sessionStorage&&sessionStorage.getItem('sa-nav')==='1'){sessionStorage.removeItem('sa-nav');h.classList.add('sa-arriving');}}catch(e){document.documentElement.classList.add('js','hero-scroll-js-pending');}</script>
	<?php
}
add_action( 'wp_head', 'design_interera_transition_veil_boot', 0 );

/**
 * Preload the scroll-video hero poster (the LCP element of the first screen)
 * so the first frame paints as early as possible on slow connections.
 */
function design_interera_scroll_video_poster_preload() {
	if ( ! function_exists( 'get_field' ) || ! design_interera_has_scroll_video_hero() ) {
		return;
	}

	$page_id = is_front_page() ? (int) get_option( 'page_on_front' ) : (int) get_queried_object_id();

	if ( ! $page_id ) {
		return;
	}

	$sections = get_field( 'home_sections', $page_id );

	if ( ! is_array( $sections ) ) {
		$sections = get_field( 'page_sections', $page_id );
	}

	if ( ! is_array( $sections ) ) {
		return;
	}

	$poster = '';

	foreach ( $sections as $section ) {
		if ( is_array( $section ) && 'hero' === ( $section['acf_fc_layout'] ?? '' ) && 'scroll_video' === ( $section['variant'] ?? '' ) ) {
			$poster = ! empty( $section['scroll_video_poster'] )
				? wp_get_attachment_image_url( $section['scroll_video_poster'], 'full' )
				: get_template_directory_uri() . '/assets/images/hero-scroll/desktop/frame-0001.webp';
			break;
		}
	}

	if ( $poster ) {
		echo '<link rel="preload" as="image" href="' . esc_url( $poster ) . '" fetchpriority="high">' . "\n";
	}
}
add_action( 'wp_head', 'design_interera_scroll_video_poster_preload', 1 );

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Global modal windows.
 */
require get_template_directory() . '/inc/modals.php';

/**
 * Lead capture and notifications.
 */
require get_template_directory() . '/inc/leads.php';

/**
 * Optional Lead CRM and messenger bridge.
 *
 * Remove this require to disable CRM, Telegram deep links, webhook and
 * manager replies without touching the base lead form flow.
 */
require get_template_directory() . '/inc/lead-crm/bootstrap.php';

/**
 * Custom post types and taxonomies.
 */
require get_template_directory() . '/inc/post-types.php';

/**
 * Flexible page section renderers.
 */
require get_template_directory() . '/inc/home-sections.php';

/**
 * Admin-only theme helpers.
 */
require get_template_directory() . '/inc/admin.php';
