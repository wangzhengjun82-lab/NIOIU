<?php $news_url = tenkinoko_news_permalink(); ?>
<div class="tk-return-links">
	<a class="tk-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( '返回首页', 'tenkinoko' ); ?> <span aria-hidden="true">↗</span></a>
	<?php if ( $news_url && ! is_home() ) : ?>
		<a class="tk-text-link" href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( '浏览 NEWS', 'tenkinoko' ); ?> <span aria-hidden="true">→</span></a>
	<?php endif; ?>
</div>
