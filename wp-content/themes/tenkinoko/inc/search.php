<?php
/** Presentation helpers for the search results. */

/** Build a literal pattern from the terms WordPress matched. */
function tenkinoko_search_pattern( $query ) {
	$prefix = apply_filters( 'wp_query_search_exclusion_prefix', '-' );
	$terms  = array();
	foreach ( (array) $query->get( 'search_terms', array() ) as $term ) {
		if ( '' !== $term && ( ! $prefix || ! str_starts_with( $term, $prefix ) ) ) {
			$terms[] = preg_quote( $term, '~' );
		}
	}
	usort( $terms, static function ( $left, $right ) { return strlen( $right ) <=> strlen( $left ); } );

	return $terms ? '~(' . implode( '|', $terms ) . ')~iu' : '';
}

function tenkinoko_search_plain_text( $html ) {
	// Keep paragraphs, list items and table cells readable after stripping tags.
	$html = preg_replace( '~</(?:p|div|li|h[1-6]|blockquote|figcaption|t[dh]|tr)>|<br\s*/?>~i', ' ', $html );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	return trim( preg_replace( '/\s+/u', ' ', $text ) ?? $text );
}

/** Prefer a matching excerpt, then use nearby text from the published body. */
function tenkinoko_search_snippet( $pattern ) {
	$excerpt = tenkinoko_search_plain_text( get_the_excerpt() );
	$text    = $excerpt;
	$offset  = 0;
	if ( $pattern ) {
		if ( preg_match( $pattern, $excerpt, $match, PREG_OFFSET_CAPTURE ) ) {
			$offset = $match[0][1];
		} else {
			$content = tenkinoko_search_plain_text( strip_shortcodes( get_post_field( 'post_content', get_the_ID(), 'raw' ) ) );
			if ( preg_match( $pattern, $content, $match, PREG_OFFSET_CAPTURE ) ) {
				$text   = $content;
				$offset = $match[0][1];
			}
		}
	}

	$position = mb_strlen( substr( $text, 0, $offset ), 'UTF-8' );
	$start    = max( 0, $position - 24 );
	$snippet  = mb_substr( $text, $start, 126, 'UTF-8' );
	if ( mb_strlen( $snippet, 'UTF-8' ) > 125 ) {
		$snippet = rtrim( mb_substr( $snippet, 0, 125, 'UTF-8' ) ) . '…';
	}
	return $start ? '…' . ltrim( $snippet ) : $snippet;
}

/** Escape every text segment and wrap only literal keyword matches. */
function tenkinoko_search_highlight( $text, $pattern ) {
	if ( ! $pattern ) {
		return esc_html( $text );
	}
	$parts = preg_split( $pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $parts ) {
		return esc_html( $text );
	}
	foreach ( $parts as $index => $part ) {
		$escaped = esc_html( $part );
		$parts[ $index ] = $index % 2 ? '<mark>' . $escaped . '</mark>' : $escaped;
	}
	return implode( '', $parts );
}
