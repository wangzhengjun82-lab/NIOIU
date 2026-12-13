<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php // Opt in before the first render, even when external styles are still loading. ?>
	<style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; }</style>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'tk-interior' ); ?> id="top">
<?php wp_body_open(); ?>
<?php if ( is_front_page() ) : ?>
<div class="sky-stage">
	<img class="sky-image" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/top/sky-hina-rooftop.jpg' ) ); ?>" alt="天野阳菜站在天台上，望向穿过云层的阳光。" width="1920" height="1080" fetchpriority="high">
	<div class="weather" aria-hidden="true"></div>
<?php endif; ?>
<?php get_template_part( 'template-parts/interior-header' ); ?>
