<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php tenkinoko_motion_head(); ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( tenkinoko_body_classes() ); ?> id="top" data-morning="<?php echo (int) tenkinoko_setting( 'morning' ); ?>" data-evening="<?php echo (int) tenkinoko_setting( 'evening' ); ?>">
<?php wp_body_open(); ?>
<?php if ( is_front_page() || is_home() || is_search() || is_singular( 'post' ) ) : ?>
	<?php // Select the sky before the browser requests the masthead artwork. ?>
	<script>
		(() => {
			const body = document.body;
			const key = 'tenkinoko:weather:' + <?php echo wp_json_encode( home_url( '/' ) ); ?>;
			body.dataset.weatherKey = key;
			<?php if ( tenkinoko_studio_preview() ) : ?>
			<?php if ( defined( 'TENKINOKO_PREVIEW_WEATHER' ) ) : ?>
			body.dataset.weatherChoice = <?php echo wp_json_encode( TENKINOKO_PREVIEW_WEATHER ); ?>;
			<?php endif; ?>
			<?php else : ?>
			try {
				const choice = localStorage.getItem(key);
				if (choice === 'rain' || choice === 'sun') body.dataset.weatherChoice = choice;
			} catch { /* Storage can be disabled. The local clock still works. */ }
			<?php endif; ?>
			const hour = new Date().getHours();
			const { weatherChoice, morning, evening } = body.dataset;
			body.classList.toggle('is-raining', weatherChoice ? weatherChoice === 'rain' : hour < morning || hour >= evening);
		})();
	</script>
<?php endif; ?>
<?php if ( is_front_page() ) : ?>
<div class="sky-stage">
	<?php tenkinoko_render_scene(); ?>
<?php endif; ?>
<?php get_template_part( 'template-parts/interior-header' ); ?>
