<?php
/**
 * Override only transitions already defined by the active theme.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_motion_head() {
	if ( tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'page_on' ) ) {
		// History navigation can abandon the incoming transition before pagereveal,
		// when the footer navigation script cannot have observed it yet.
		wp_print_inline_script_tag( 'document.activeViewTransition?.ready.catch(e=>{if(e.name!=="InvalidStateError"&&e.name!=="AbortError")throw e;});' );
		echo '<style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; } :root { view-transition-name: none; }</style>';
	}
}

function tenkinoko_motion_css() {
	$changes = tenkinoko_changes();
	$enabled = tenkinoko_setting( 'motion' );
	$css     = '';

	if ( ! $enabled && is_front_page() ) {
		$css .= '.sky-stage .sky-copy{animation:none}';
	}
	if ( is_singular( 'post' ) && ( ! $enabled || ! tenkinoko_setting( 'progress' ) ) ) {
		$css .= 'body.single-post::before{content:none}';
	}
	if ( $enabled && tenkinoko_setting( 'hover_on' ) && isset( $changes['hover_duration'] ) ) {
		$css .= 'body.tk-interact{--tk-feedback:' . $changes['hover_duration'] . 'ms}';
	}
	if ( $enabled && tenkinoko_setting( 'page_on' ) ) {
		if ( isset( $changes['page_duration'] ) ) {
			$css .= '::view-transition-group(tk-rooftop),::view-transition-group(tk-news){animation-duration:' . $changes['page_duration'] . 'ms}';
		}
		if ( isset( $changes['history_duration'] ) ) {
			$css .= ':root:active-view-transition-type(tk-restored)::view-transition-group(tk-news),:root:active-view-transition-type(tk-restored)::view-transition-group(tk-rooftop){animation-duration:' . $changes['history_duration'] . 'ms}';
		}
	}
	return $css ? '@media(prefers-reduced-motion:no-preference){' . $css . '}' : '';
}
