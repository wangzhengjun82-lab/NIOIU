<?php
/**
 * Tenkinoko 主题函数与初始化
 *
 * @package Tenkinoko
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/interior.php';

if ( ! defined( 'TENKINOKO_VERSION' ) ) {
	define( 'TENKINOKO_VERSION', '1.0.0' );
}

/**
 * 主题初始化设置
 */
function tenkinoko_setup() {
	// 让 WordPress 管理 <title> 标签
	add_theme_support( 'title-tag' );

	// 特色图片
	add_theme_support( 'post-thumbnails' );

	// 自定义 Logo
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 120,
			'width'       => 120,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// HTML5 语义化输出
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);

	// RSS 自动链接
	add_theme_support( 'automatic-feed-links' );

	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	// 注册导航菜单
	register_nav_menus(
		array(
			'primary' => __( '主导航', 'tenkinoko' ),
		)
	);
}
add_action( 'after_setup_theme', 'tenkinoko_setup' );

/**
 * 引入样式与脚本
 */
function tenkinoko_enqueue_assets() {
	if ( ! is_front_page() ) {
		tenkinoko_enqueue_interior_assets();
		return;
	}

	$theme_version = wp_get_theme()->get( 'Version' );
	$theme_uri     = get_template_directory_uri();

	// 本地化字体（Amiri / Cardo / Noto Serif JP）
	wp_enqueue_style( 'tenkinoko-font-amiri', $theme_uri . '/assets/fonts/amiri.css', array(), null );
	wp_enqueue_style( 'tenkinoko-font-cardo', $theme_uri . '/assets/fonts/cardo-noto.css', array(), null );

	// Only the front-page request reaches this branch.
	wp_enqueue_style( 'tenkinoko-article-serif', $theme_uri . '/assets/fonts/article-serif/faces.css', array(), $theme_version );
	wp_enqueue_style(
		'tenkinoko-front-page',
		$theme_uri . '/assets/css/front-page.css',
		array( 'tenkinoko-article-serif' ),
		(string) filemtime( get_template_directory() . '/assets/css/front-page.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'tenkinoko_enqueue_assets' );

/**
 * 文章摘要长度（字数）
 */
function tenkinoko_excerpt_length( $length ) {
	return 28;
}
add_filter( 'excerpt_length', 'tenkinoko_excerpt_length' );

/**
 * 摘要末尾省略号
 */
function tenkinoko_excerpt_more( $more ) {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'tenkinoko_excerpt_more' );

/**
 * Pingback 头（有 pingback 时）
 */
function tenkinoko_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">' . "\n", esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'tenkinoko_pingback_header' );

/**
 * 未设置菜单时的兜底菜单（显示所有页面）
 */
function tenkinoko_fallback_menu() {
	echo '<ul class="btns">';

	printf(
		'<li class="%s"><a href="%s">%s</a></li>',
		is_front_page() ? 'current-menu-item' : '',
		esc_url( home_url( '/' ) ),
		esc_html__( 'TOP', 'tenkinoko' )
	);

	wp_list_pages(
		array(
			'title_li' => '',
			'depth'    => 1,
		)
	);

	echo '</ul>';
}

/**
 * NEWS 文章列表每页 10 篇
 */
function tenkinoko_posts_per_page( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_home() ) {
		$query->set( 'posts_per_page', 10 );
	}
}
add_action( 'pre_get_posts', 'tenkinoko_posts_per_page' );
