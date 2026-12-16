<?php
$news_url   = tenkinoko_news_permalink();
$categories = array_filter( get_categories(), 'tenkinoko_is_visible_term' );

if ( ! $categories ) {
	return;
}
?>
<nav class="tk-filters" aria-label="<?php esc_attr_e( '按分类浏览', 'tenkinoko' ); ?>">
	<span class="tk-filter-label"><?php esc_html_e( '分类', 'tenkinoko' ); ?></span>
	<ul id="tk-category-list">
		<?php if ( $news_url ) : ?>
			<li><a href="<?php echo esc_url( $news_url ); ?>"<?php if ( is_home() ) { echo ' aria-current="page"'; } ?>><?php esc_html_e( '全部', 'tenkinoko' ); ?></a></li>
		<?php endif; ?>
		<?php foreach ( $categories as $category ) : ?>
			<li>
				<a href="<?php echo esc_url( get_category_link( $category ) ); ?>"<?php if ( is_category( $category->term_id ) ) { echo ' aria-current="page"'; } ?>>
					<?php echo esc_html( $category->name ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<button class="tk-filter-toggle" type="button" hidden aria-expanded="false" aria-controls="tk-category-list">
		<span><?php esc_html_e( '更多分类', 'tenkinoko' ); ?></span>
		<span><?php esc_html_e( '收起分类', 'tenkinoko' ); ?></span>
	</button>
</nav>
