<?php
/** Presentation helpers loaded only for the main posts index. */
defined( 'ABSPATH' ) || exit;

/**
 * Core selects excerpt blocks first. Omit fallback media text from classic
 * HTML and decode entities before WordPress counts Chinese characters.
 */
function tenkinoko_news_plain_excerpt( $html ) {
	$html = preg_replace( '~<(pre|video|audio|iframe|figure|object)\b[^>]*>.*?</\1\s*>~is', ' ', $html ) ?? $html;
	$text = wp_strip_all_tags( preg_replace( '~<br\s*/?>~i', ' ', $html ) );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );
	return trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) );
}

function tenkinoko_news_excerpt() {
	// Do not run a post's full block tree or replace third-party excerpt filters.
	if ( '' === trim( get_post()->post_excerpt ) ) {
		add_filter( 'the_content', 'tenkinoko_news_plain_excerpt', PHP_INT_MAX );
		try {
			$text = get_the_excerpt();
		} finally {
			remove_filter( 'the_content', 'tenkinoko_news_plain_excerpt', PHP_INT_MAX );
		}
	} else {
		$text = get_the_excerpt();
	}
	$text = tenkinoko_news_plain_excerpt( strip_shortcodes( $text ) );
	// The line clamp does the final visual trim, without a second character limit.
	return preg_replace( '/(?:…\s*){2,}$/u', '…', $text );
}

/** Cap the responsive set for small editorial images. */
function tenkinoko_news_srcset_limit( $width ) {
	return min( $width, 1024 );
}

function tenkinoko_news_thumbnail( $shape ) {
	// At 1x on small phones prefer the medium file over a jump from 300w to 768w.
	$portrait = in_array( $shape, array( 'compact', 'upright' ), true );
	$sizes    = $portrait
		? '(max-width: 680px) min(66vw, 270px), (max-width: 850px) 27vw, 230px'
		: '(max-width: 430px) and (max-resolution: 1dppx) 300px, (max-width: 680px) 89vw, (max-width: 1112px) 27vw, 300px';
	$first    = 0 === $GLOBALS['wp_query']->current_post;
	// Keep the highest priority for the sky. Only the first entry loads eagerly.
	$attrs    = array(
		'sizes'         => $sizes,
		'loading'       => $first ? 'eager' : 'lazy',
		'decoding'      => 'async',
		'fetchpriority' => $first ? 'auto' : 'low',
	);
	add_filter( 'max_srcset_image_width', 'tenkinoko_news_srcset_limit' );
	try {
		$image = get_the_post_thumbnail( get_the_ID(), 'medium_large', $attrs );
		return $portrait ? $image : tenkinoko_phone_cover( $image );
	} finally {
		remove_filter( 'max_srcset_image_width', 'tenkinoko_news_srcset_limit' );
	}
}

/** Retain the native query, canonical page URLs and current-page semantics. */
function tenkinoko_news_pagination() {
	the_posts_pagination(
		array(
			'mid_size'  => 1,
			'prev_text' => '<span aria-hidden="true">←</span><span class="tk-page-label">' . esc_html__( '上一页', 'tenkinoko' ) . '</span>',
			'next_text' => '<span class="tk-page-label">' . esc_html__( '下一页', 'tenkinoko' ) . '</span><span aria-hidden="true">→</span>',
		)
	);
}
