</main>
<footer class="tk-site-foot">
	<div class="tk-frame tk-foot-inner">
		<div class="tk-foot-sign">
			<span class="tk-sunmark" aria-hidden="true"></span>
			<small>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ?: __( '个人站', 'tenkinoko' ) ); ?></small>
		</div>
		<nav aria-label="<?php esc_attr_e( '页脚导航', 'tenkinoko' ); ?>">
			<?php the_privacy_policy_link(); ?>
			<?php if ( is_home() || is_404() ) : ?>
				<a href="https://www.pil0txia.com/post/2020-10-01_tenki-no-ko-4k-hdr-wallpaper/"><?php esc_html_e( '《天气之子》剧照 · Pil0tXia', 'tenkinoko' ); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( '返回首页', 'tenkinoko' ); ?> <span aria-hidden="true">↗</span></a>
		</nav>
	</div>
</footer>
