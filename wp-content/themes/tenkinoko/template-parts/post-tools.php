<?php
/** In-page actions for public post content. */
?>
<div class="tk-post-tools">
	<button type="button" hidden data-copy-post="<?php echo esc_url( get_permalink() ); ?>"
		data-copied="<?php esc_attr_e( '已复制链接', 'tenkinoko' ); ?>"
		data-manual="<?php esc_attr_e( '请手动复制文章链接', 'tenkinoko' ); ?>">
		<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" aria-hidden="true">
			<path d="M10 13.5a4.6 4.6 0 0 0 6.7 0l3-3a4.6 4.6 0 0 0-6.5-6.5l-1.8 1.8M14 10.5a4.6 4.6 0 0 0-6.7 0l-3 3a4.6 4.6 0 0 0 6.5 6.5l1.8-1.8"/>
		</svg>
		<span><?php esc_html_e( '复制链接', 'tenkinoko' ); ?></span>
	</button>
	<span role="status"></span>
	<a href="#top">
		<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
			<path d="M12 20V4m-7 7 7-7 7 7"/>
		</svg>
		<span><?php esc_html_e( '回到顶部', 'tenkinoko' ); ?></span>
	</a>
</div>
