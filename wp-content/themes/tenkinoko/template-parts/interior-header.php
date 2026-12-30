<a class="tk-skip" href="#content"><?php esc_html_e( '跳到主要内容', 'tenkinoko' ); ?></a>
<header class="tk-site-head" data-search-progress="<?php esc_attr_e( '搜索中…', 'tenkinoko' ); ?>">
	<?php if ( is_singular( 'post' ) ) : ?>
		<span class="tk-post-sky" aria-hidden="true">
			<span class="tk-sky-fade" hidden></span>
			<?php if ( wp_script_is( 'comment-reply', 'enqueued' ) && tenkinoko_weather_controller_needed( 'post' ) ) : ?>
				<?php // Reserve an empty slot before comment-reply observes inserted nodes. ?>
				<canvas hidden width="0" height="0" data-weather-canvas></canvas>
			<?php endif; ?>
		</span>
	<?php endif; ?>
	<div class="tk-frame tk-site-bar">
		<nav class="tk-nav" aria-label="<?php esc_attr_e( '主导航', 'tenkinoko' ); ?>"
			data-menu-label="<?php esc_attr_e( '菜单', 'tenkinoko' ); ?>"
			data-submenu-label="<?php esc_attr_e( '子菜单', 'tenkinoko' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'tk-menu',
					'fallback_cb'    => 'tenkinoko_interior_fallback_menu',
				)
			);
			?>
		</nav>
		<details class="tk-site-search">
			<summary>
				<span class="tk-search-icon" aria-hidden="true"></span>
				<?php esc_html_e( '搜索', 'tenkinoko' ); ?>
			</summary>
			<div class="tk-search-panel"><?php get_search_form(); ?></div>
		</details>
	</div>
</header>
<?php if ( ! is_front_page() ) : ?>
<main id="content" class="tk-frame tk-main" tabindex="-1">
<?php endif; ?>
