<?php
/**
 * Optional, content-addressed styles. Keep the registered handles and cascade.
 *
 * @package Tenkinoko
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tenkinoko_built_style_url( $src, $handle ) {
	if ( 0 !== strpos( $handle, 'tenkinoko-' ) || is_admin() || is_child_theme()
		|| is_customize_preview() || ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) {
		return $src;
	}

	$base = get_template_directory_uri() . '/assets/';
	if ( 0 !== strpos( $src, $base ) ) {
		return $src;
	}

	$path = explode( '?', substr( $src, strlen( $base ) ), 2 )[0];
	if ( ! preg_match( '~^(css/[\w-]+|fonts/article-serif/display)\.css$~D', $path ) ) {
		return $src;
	}

	static $manifest = null;
	$dir = get_template_directory() . '/assets/';
	if ( null === $manifest ) {
		$file     = $dir . 'css-manifest.json';
		$manifest = is_readable( $file ) ? (array) json_decode( file_get_contents( $file ), true ) : array();
	}

	$entry = $manifest[ $path ] ?? array();
	if ( empty( $entry['source'] ) || ! is_readable( $dir . $path )
		|| hash_file( 'sha256', $dir . $path ) !== $entry['source'] ) {
		return $src;
	}

	$variant = 'full';
	if ( 'css/news.css' === $path && ! is_search() ) {
		if ( is_home() ) {
			$variant = 'news';
		} elseif ( is_archive() ) {
			$variant = 'archive';
		}
	} elseif ( is_singular( 'post' ) ) {
		if ( 'css/reading.css' === $path ) {
			$variant = 'article';
		} elseif ( 'css/cover.css' === $path && isset( $entry['template'] ) ) {
			$template = get_template_directory() . '/template-parts/reading.php';
			if ( is_readable( $template ) && hash_file( 'sha256', $template ) === $entry['template'] ) {
				$variant = 'viewer';
			}
		}
	}

	$digest = $entry[ $variant ] ?? '';
	if ( ! is_string( $digest ) || ! preg_match( '/^[a-f0-9]{16}$/D', $digest ) ) {
		return $src;
	}
	$built = substr( $path, 0, -4 ) . '.' . $digest . '.min.css';
	return is_readable( $dir . $built ) ? $base . $built . substr( $src, strlen( $base . $path ) ) : $src;
}
add_filter( 'style_loader_src', 'tenkinoko_built_style_url', 10, 2 );
