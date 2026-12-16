<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php // Opt in before the first render, even when external styles are still loading. ?>
	<style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; }</style>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'tk-interior' ); ?> id="top" data-morning="6" data-evening="18">
<?php wp_body_open(); ?>
<?php if ( is_front_page() || is_home() || is_search() || is_singular( 'post' ) ) : ?>
	<?php // Select the sky before the browser requests the masthead artwork. ?>
	<script>
		(() => {
			const body = document.body;
			const key = 'tenkinoko:weather:' + <?php echo wp_json_encode( home_url( '/' ) ); ?>;
			body.dataset.weatherKey = key;
			try {
				const choice = localStorage.getItem(key);
				if (choice === 'rain' || choice === 'sun') body.dataset.weatherChoice = choice;
			} catch { /* Storage can be disabled. The local clock still works. */ }
			const hour = new Date().getHours();
			const { weatherChoice, morning, evening } = body.dataset;
			body.classList.toggle('is-raining', weatherChoice ? weatherChoice === 'rain' : hour < morning || hour >= evening);
		})();
	</script>
<?php endif; ?>
<?php if ( is_front_page() ) : ?>
<div class="sky-stage">
	<img class="sky-image" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/top/sky-hina-rooftop.jpg' ) ); ?>" alt="天野阳菜站在天台上，望向穿过云层的阳光。" width="1920" height="1080" fetchpriority="high">
	<div class="weather" aria-hidden="true"></div>
<?php endif; ?>
<?php get_template_part( 'template-parts/interior-header' ); ?>
