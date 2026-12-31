<?php
/**
 * Enhance the rendered copy only. The original markup stays valid in Gutenberg
 * and is also the fallback for feeds, disabled scripts and plugin removal.
 */

namespace Tenkinoko\Creator;

defined( 'ABSPATH' ) || exit;

function interactive_view() {
	return ! is_admin() && ! is_feed() && ! doing_filter( 'get_the_excerpt' )
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
}

function enqueue_interaction( $feature ) {
	$handle = 'tkc-' . $feature;
	if ( wp_script_is( $handle, 'enqueued' ) ) {
		return;
	}
	$css = "css/$feature.css";
	$js  = "$feature.js";
	wp_enqueue_style( $handle, plugins_url( $css, __FILE__ ), array(), filemtime( __DIR__ . "/$css" ) );
	wp_enqueue_script( $handle, plugins_url( $js, __FILE__ ), array(), filemtime( __DIR__ . "/$js" ),
		array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

function field_text( $value ) {
	return is_string( $value ) ? trim( $value ) : '';
}

// Single-image drafts, excerpts and feeds keep the original, labelled figures.
add_filter( 'render_block_tenkinoko/compare', static function ( $html ) {
	if ( interactive_view() ) {
		$tags = new \WP_HTML_Tag_Processor( $html );
		foreach ( array( 'tkc-before', 'tkc-after' ) as $side ) {
			if ( ! $tags->next_tag( array( 'tag_name' => 'figure', 'class_name' => $side ) )
				|| ! $tags->next_tag( 'img' ) || '' === field_text( $tags->get_attribute( 'src' ) ) ) {
				return $html;
			}
		}
		enqueue_interaction( 'compare' );
	}
	return $html;
} );

// Return numerator and denominator. Keep calculations exact even for 1/3,
// and bound the factors so the browser's integer arithmetic stays precise.
function quantity_ratio( $value ) {
	$value = strtr( trim( $value ), array(
		'半' => ' 1/2', '½' => ' 1/2', '⅓' => ' 1/3', '⅔' => ' 2/3',
		'¼' => ' 1/4', '¾' => ' 3/4', '⅛' => ' 1/8', '⅜' => ' 3/8',
		'⅝' => ' 5/8', '⅞' => ' 7/8',
	) );
	$value = trim( $value );
	if ( preg_match( '~^(?:(\d{1,6})\s+)?(\d{1,6})\s*/\s*([1-9]\d{0,3})$~D', $value, $m ) ) {
		return array( (int) $m[1] * (int) $m[3] + (int) $m[2], (int) $m[3] );
	}
	if ( preg_match( '/^(?:\d{1,6}(?:\.\d{1,4})?|\.\d{1,4})$/D', $value ) ) {
		$parts = explode( '.', $value );
		return array( (int) implode( '', $parts ), 10 ** strlen( $parts[1] ?? '' ) );
	}
	return null;
}

function prepare_servings( $html, $attrs ) {
	$servings = field_text( $attrs['servings'] ?? '' );
	if ( true !== ( $attrs['allowScaling'] ?? true ) || ! is_array( $attrs['groups'] ?? null )
		|| ! preg_match( '/^([1-9]\d{0,2})\s*(人份|人|份|个|杯|碗|盘|块)?$/uD', $servings, $match ) ) {
		return $html;
	}
	$tags = new \WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( array( 'class_name' => 'tkc-serves' ) ) ) {
		return $html;
	}
	$tags->set_attribute( 'data-tkc-base', $match[1] );
	$tags->set_attribute( 'data-tkc-serving-unit', $match[2] ?? '份' );
	$amount_tag = array( 'tag_name' => 'span', 'class_name' => 'tkc-amount' );
	$found      = false;
	foreach ( $attrs['groups'] as $group ) {
		if ( ! is_array( $group['items'] ?? null ) ) {
			continue;
		}
		foreach ( $group['items'] as $item ) {
			$quantity = field_text( $item['quantity'] ?? '' );
			$unit     = field_text( $item['unit'] ?? '' );
			if ( '' === field_text( $item['name'] ?? '' ) || ( '' === $quantity && '' === $unit ) ) {
				continue;
			}
			// Advance for every rendered amount, including non-numeric ones.
			if ( ! $tags->next_tag( $amount_tag ) ) {
				return $html;
			}
			$parts = preg_split( '/[-–—~～至]/u', $quantity, 2 );
			$parts = array_map( __NAMESPACE__ . '\quantity_ratio', $parts );
			if ( in_array( null, $parts, true ) ) {
				continue;
			}
			$tags->set_attribute( 'data-tkc-ratios', wp_json_encode( $parts ) );
			$tags->set_attribute( 'data-tkc-unit', $unit );
			$found = true;
		}
	}
	if ( ! $found || $tags->next_tag( $amount_tag ) ) {
		return $html;
	}
	enqueue_interaction( 'servings' );
	return $tags->get_updated_html();
}

// Interpret only a complete duration with units. Never turn a range, a
// temperature or prose such as “约 10 分钟” into a precise countdown.
function duration_seconds( $text ) {
	$text = strtolower( field_text( $text ) );
	if ( ! preg_match( '/^(?:(\d{1,2}(?:\.\d{1,2})?)\s*(?:小时|时|h))?\s*'
		. '(?:(\d{1,4}(?:\.\d{1,2})?)\s*(?:分钟|分|min|m))?\s*'
		. '(?:(\d{1,5})\s*(?:秒钟|秒|s))?$/uD', $text, $parts ) ) {
		return 0;
	}
	$hours   = (float) ( $parts[1] ?? 0 );
	$minutes = (float) ( $parts[2] ?? 0 );
	$seconds = (int) ( $parts[3] ?? 0 );
	if ( ( $hours && $minutes >= 60 ) || ( ( $hours || $minutes ) && $seconds >= 60 ) ) {
		return 0;
	}
	$total = (int) round( $hours * 3600 + $minutes * 60 + $seconds );
	return $total <= DAY_IN_SECONDS ? $total : 0;
}

add_filter( 'render_block_tenkinoko/step', static function ( $html, $block ) {
	if ( ! interactive_view() || true !== ( $block['attrs']['allowTimer'] ?? true ) ) {
		return $html;
	}
	$seconds = duration_seconds( $block['attrs']['duration'] ?? '' );
	if ( ! $seconds ) {
		return $html;
	}
	$tags = new \WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( array( 'tag_name' => 'span', 'class_name' => 'tkc-time' ) ) ) {
		return $html;
	}
	$tags->set_attribute( 'data-tkc-seconds', $seconds );
	enqueue_interaction( 'timer' );
	return $tags->get_updated_html();
}, 10, 2 );
