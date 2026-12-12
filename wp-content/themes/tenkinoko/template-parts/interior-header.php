<a class="tk-skip" href="#content"><?php esc_html_e( '跳到主要内容', 'tenkinoko' ); ?></a>
<header class="tk-site-head" data-search-progress="<?php esc_attr_e( '搜索中…', 'tenkinoko' ); ?>">
	<div class="tk-frame tk-site-bar">
		<?php if ( ! is_front_page() ) : ?>
			<div class="tk-site-identity">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a class="tk-wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<span class="tk-sunmark" aria-hidden="true"></span>
						<span><?php echo esc_html( get_bloginfo( 'name' ) ?: __( '个人站', 'tenkinoko' ) ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<nav class="tk-nav" aria-label="<?php esc_attr_e( '主导航', 'tenkinoko' ); ?>"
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
