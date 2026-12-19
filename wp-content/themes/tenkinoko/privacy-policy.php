<?php
/**
 * Published privacy policy.
 *
 * @package Tenkinoko
 */

add_filter( 'the_content', static function ( $content ) {
	return is_main_query() && in_the_loop() ? $content . tenkinoko_weather_privacy() : $content;
} );
get_header();
get_template_part( 'template-parts/reading' );
get_footer();
