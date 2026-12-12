<?php
/**
 * Posts index (NEWS).
 *
 * @package Tenkinoko
 */

wp_enqueue_style(
	'tenkinoko-news',
	get_template_directory_uri() . '/assets/css/news.css',
	array( 'tenkinoko-interior' ),
	(string) filemtime( get_template_directory() . '/assets/css/news.css' )
);

get_header();
get_template_part( 'template-parts/collection' );
get_footer();
