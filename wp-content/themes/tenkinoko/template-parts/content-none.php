<div class="tk-empty">
	<?php if ( is_search() ) : ?>
		<h2><?php esc_html_e( '没有找到匹配的内容', 'tenkinoko' ); ?></h2>
		<p><?php esc_html_e( '可以换一个关键词，或用更短的词再试一次。', 'tenkinoko' ); ?></p>
	<?php else : ?>
		<h2><?php esc_html_e( '这里还没有文章', 'tenkinoko' ); ?></h2>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/return-links' ); ?>
</div>
