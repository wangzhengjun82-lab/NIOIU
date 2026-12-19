<?php
/**
 * Override only transitions already defined by the active theme.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_motion_head() {
	if ( tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'page_on' ) ) {
		echo '<style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; } :root { view-transition-name: none; }</style>';
	}
}

function tenkinoko_motion_css() {
	$changes = tenkinoko_changes();
	$enabled = tenkinoko_setting( 'motion' );
	$css     = '';

	if ( ! $enabled && is_front_page() ) {
		// Stop the existing copy group and light wash. A disabled rain layer creates no drops.
		$css .= '.sky-stage .sky-copy{animation:none}html[data-weather="sunny"] .sky-stage .weather::before{content:none}';
	}
	if ( is_singular( 'post' ) && ( ! $enabled || ! tenkinoko_setting( 'progress' ) ) ) {
		$css .= 'body.single-post::before{content:none}';
	}
	if ( ! $enabled || ! tenkinoko_setting( 'hover_on' ) ) {
		$css .= 'body.tk-interior :is(.sky-enter,.sky-enter svg,.weather-controls button,.tk-search-arrow,.tk-search-copy h3,.tk-search-hero button,.tk-collection:not(.tk-collection-news) .tk-entry-arrow,.tk-button,.site-search button,.tk-comment-form .submit,.post-password-form input,.tk-post-tools a,.tk-post-tools button,.tk-toc a,.post-navigation strong,.tk-expand-icon),body.tk-interior .tk-collection:not(.tk-collection-news) .tk-entry::before{transition:none}';
	} elseif ( isset( $changes['hover_duration'] ) ) {
		$css .= 'body.tk-interior{--tk-fast:' . $changes['hover_duration'] . 'ms ease}';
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
