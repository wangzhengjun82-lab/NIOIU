<?php
/**
 * Tenkinoko 主题函数与初始化
 *
 * @package Tenkinoko
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/studio.php';
require_once get_template_directory() . '/inc/styles.php';
require_once get_template_directory() . '/inc/interior.php';
require_once get_template_directory() . '/inc/guest-comments.php';

if ( ! defined( 'TENKINOKO_VERSION' ) ) {
	define( 'TENKINOKO_VERSION', '2.1.0' );
}

/**
 * 主题初始化设置
 */
function tenkinoko_setup() {
	load_theme_textdomain( 'tenkinoko', get_template_directory() . '/languages' );

	// 让 WordPress 管理 <title> 标签
	add_theme_support( 'title-tag' );

	// 特色图片
	add_theme_support( 'post-thumbnails' );

	// 保留 WordPress 后台的站点标志设置，前台导航不输出标志。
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
	tenkinoko_enqueue_interior_assets();
	if ( is_front_page() ) {
		wp_enqueue_style( 'tenkinoko-front', get_theme_file_uri( 'assets/css/front-page.css' ), array( 'tenkinoko-interior' ), filemtime( get_theme_file_path( 'assets/css/front-page.css' ) ) );
	}
	if ( is_front_page() || is_home() || is_search() || is_singular( 'post' ) ) {
		wp_enqueue_script( 'tenkinoko-weather', get_theme_file_uri( 'assets/js/weather.js' ), array(), filemtime( get_theme_file_path( 'assets/js/weather.js' ) ), true );
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'tenkinoko_enqueue_assets' );

/**
 * 文章摘要长度（字数）
 */
function tenkinoko_excerpt_length( $length ) {
	return tenkinoko_setting( 'excerpt' );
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
 * NEWS 文章列表每页篇数
 */
function tenkinoko_posts_per_page( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_home() ) {
		$query->set( 'posts_per_page', tenkinoko_setting( 'per_page' ) );
	}
}
add_action( 'pre_get_posts', 'tenkinoko_posts_per_page' );
