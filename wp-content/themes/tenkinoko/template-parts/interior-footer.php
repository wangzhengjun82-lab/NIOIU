</main>
<footer class="tk-site-foot">
	<nav class="tk-frame tk-foot-inner" aria-label="<?php esc_attr_e( '页脚导航', 'tenkinoko' ); ?>">
		<a href="<?php echo esc_url( get_feed_link() ); ?>" rel="alternate" type="application/rss+xml"><?php esc_html_e( 'RSS 订阅', 'tenkinoko' ); ?></a>
		<?php the_privacy_policy_link(); ?>
		<?php tenkinoko_weather_credits(); ?>
		<?php if ( ! is_404() ) : ?>
			<div class="tk-foot-return">
				<?php $news_url = tenkinoko_news_permalink(); ?>
				<?php if ( ! is_home() && $news_url ) : ?>
					<a href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( 'NEWS', 'tenkinoko' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php esc_html_e( '返回首页', 'tenkinoko' ); ?></a>
			</div>
		<?php endif; ?>
	</nav>
</footer>
