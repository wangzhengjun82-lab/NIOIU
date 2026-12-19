<!DOCTYPE html>
<html <?php language_attributes(); ?><?php if ( is_front_page() ) : ?> data-weather="<?php echo esc_attr( tenkinoko_initial_weather() ); ?>"<?php endif; ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php tenkinoko_motion_head(); ?>
	<?php tenkinoko_weather_head(); ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( tenkinoko_body_classes() ); ?> id="top">
<?php wp_body_open(); ?>
<?php if ( in_array( tenkinoko_weather_scene(), array( 'news', 'post' ), true ) ) : ?>
	<?php wp_print_inline_script_tag( 'tenkinokoWeather.mountInterior();' ); ?>
<?php endif; ?>
<?php if ( is_front_page() ) : ?>
<div class="sky-stage">
	<?php tenkinoko_render_scene(); ?>
<?php endif; ?>
<?php get_template_part( 'template-parts/interior-header' ); ?>
