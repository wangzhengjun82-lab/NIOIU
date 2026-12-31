<?php
/**
 * Plugin Name: Tenkinoko 创作工具
 * Description: 为文章和页面提供食材清单、教程步骤卡、提示、图文对照、信息摘要、折叠问答、前后对比滑块与食谱结构化数据。
 * Version: 1.3.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Text Domain: tenkinoko-creator
 */

namespace Tenkinoko\Creator;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/interactions.php';
require_once __DIR__ . '/recipe.php';

const CATEGORY = 'tenkinoko-creator';
const PRESETS  = array( 'pair' => 'core/columns', 'faq' => 'core/details' );
const STYLES   = array( 'ingredients', 'steps', 'note', 'summary', 'pair', 'faq' );

function is_writing( $post_type ) {
	return in_array( $post_type, array( 'post', 'page' ), true );
}

add_filter( 'block_categories_all', static function ( $categories, $context ) {
	if ( is_writing( $context->post->post_type ?? '' ) ) {
		array_unshift( $categories, array( 'slug' => CATEGORY, 'title' => 'Tenkinoko 创作工具' ) );
	}
	return $categories;
}, 10, 2 );

add_action( 'init', static function () {
	foreach ( STYLES as $name ) {
		$file = "css/$name.css";
		wp_register_style( "tkc-$name", plugins_url( $file, __FILE__ ), array(), filemtime( __DIR__ . "/$file" ) );
	}
	// The editor reads the same block metadata as the REST API. No build or remote assets.
	foreach ( array( 'ingredients', 'steps', 'step', 'summary', 'note', 'compare' ) as $name ) {
		register_block_type( __DIR__ . "/$name" );
	}
} );

add_action( 'enqueue_block_editor_assets', static function () {
	if ( is_writing( get_current_screen()->post_type ?? '' ) ) {
		wp_enqueue_script(
			'tkc-editor',
			plugins_url( 'editor.js', __FILE__ ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-data', 'wp-a11y', 'wp-dom-ready', 'wp-rich-text', 'wp-editor' ),
			filemtime( __DIR__ . '/editor.js' ),
			true
		);
	}
} );

add_action( 'enqueue_block_assets', static function () {
	if ( ! is_admin() || ! is_writing( get_current_screen()->post_type ?? '' ) ) {
		return;
	}
	foreach ( STYLES as $name ) {
		wp_enqueue_style( "tkc-$name" );
	}
	wp_enqueue_style( 'tkc-compare', plugins_url( 'css/compare.css', __FILE__ ), array(), filemtime( __DIR__ . '/css/compare.css' ) );
	wp_enqueue_style( 'tkc-editor', plugins_url( 'css/editor.css', __FILE__ ), array(), filemtime( __DIR__ . '/css/editor.css' ) );
} );

// Enqueue at render time, including nested and synced blocks, even on classic themes
// that enqueue all registered block styles at the start of every page.
foreach ( STYLES as $name ) {
	$type = PRESETS[ $name ] ?? "tenkinoko/$name";
	add_filter( "render_block_$type", static function ( $html, $block ) use ( $name ) {
		if ( '' === trim( $html ) || ( isset( PRESETS[ $name ] ) &&
			! in_array( "tkc-$name", wp_parse_list( $block['attrs']['className'] ?? '' ), true ) ) ) {
			return $html;
		}
		if ( ! is_admin() && ! is_feed() ) {
			wp_enqueue_style( "tkc-$name" );
		}
		// Keep form controls out of post_content. They are stripped by KSES for
		// authors, and the original list should remain readable without the plugin.
		if ( 'ingredients' === $name && ! is_feed() ) {
			$label = '<label class="tkc-item">';
			$html = str_replace( $label, $label . '<input type="checkbox" autocomplete="off">', $html );
			if ( interactive_view() ) {
				return prepare_servings( $html, $block['attrs'] ?? array() );
			}
		}
		return $html;
	}, 10, 2 );
}
