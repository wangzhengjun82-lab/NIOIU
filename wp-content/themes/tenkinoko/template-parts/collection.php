<?php
/** Main query used by NEWS, archives, search and the fallback template. */
$is_news      = is_home();
$is_search    = is_search();
$show_filter  = $is_news || is_category();
$result_count = $GLOBALS['wp_query']->found_posts;

if ( $is_news ) {
	$title = single_post_title( '', false ) ?: __( 'NEWS', 'tenkinoko' );
} elseif ( $is_search ) {
	$title = __( '搜索结果', 'tenkinoko' );
} elseif ( is_archive() ) {
	$title = is_category() || is_tag() ? single_term_title( '', false ) : get_the_archive_title();
} else {
	$title = __( '站内内容', 'tenkinoko' );
}
$show_mark = $is_news && 'news' === strtolower( trim( wp_strip_all_tags( $title ) ) );
?>
<section class="tk-collection<?php if ( $is_news ) { echo ' tk-collection-news'; } ?>">
	<header class="tk-collection-head tk-opening">
		<?php if ( $is_news ) : ?>
			<img class="tk-news-sky" alt="" width="2172" height="724" fetchpriority="high"
				src="<?php echo esc_url( get_theme_file_uri( 'assets/images/interior/news-sky-fish.webp' ) ); ?>"
				srcset="<?php echo esc_url( get_theme_file_uri( 'assets/images/interior/news-sky-fish-small.webp' ) ); ?> 1440w,
					<?php echo esc_url( get_theme_file_uri( 'assets/images/interior/news-sky-fish.webp' ) ); ?> 2172w"
				sizes="(max-width: 720px) 720px, 100vw">
		<?php elseif ( is_author() ) : ?>
			<span class="tk-monogram" aria-hidden="true"><?php echo esc_html( wp_html_excerpt( get_queried_object()->display_name, 1 ) ); ?></span>
		<?php endif; ?>
		<div>
			<?php if ( $show_mark ) : ?>
				<h1 class="tk-title-mark"><span>NEWS</span></h1>
				<p class="tk-title-caption kicker"><?php esc_html_e( '最新动态', 'tenkinoko' ); ?></p>
			<?php else : ?>
				<h1><?php echo wp_kses_post( $title ); ?></h1>
			<?php endif; ?>
			<?php if ( is_archive() ) : ?>
				<?php the_archive_description( '<div class="tk-archive-description">', '</div>' ); ?>
			<?php elseif ( $is_search && '' !== get_search_query( false ) ) : ?>
				<p class="tk-query"><?php echo esc_html( sprintf( __( '关键词「%s」', 'tenkinoko' ), get_search_query( false ) ) ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $is_search ) : ?>
		<div class="tk-search-again"><?php get_search_form(); ?></div>
	<?php endif; ?>
	<div class="tk-collection-toolbar">
		<?php if ( $show_filter ) : ?>
			<?php get_template_part( 'template-parts/category-filter' ); ?>
		<?php endif; ?>
		<p class="tk-collection-total">
			<strong><?php echo esc_html( number_format_i18n( $result_count ) ); ?></strong>
			<?php echo esc_html( $is_news ? __( '篇文章', 'tenkinoko' ) : __( '条结果', 'tenkinoko' ) ); ?>
		</p>
	</div>

	<?php if ( have_posts() ) : ?>
		<div class="tk-entries">
			<?php
			while ( have_posts() ) {
				the_post();
				get_template_part( 'template-parts/content', 'list' );
			}
			?>
		</div>
		<?php
		the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => '← ' . esc_html__( '上一页', 'tenkinoko' ),
				'next_text' => esc_html__( '下一页', 'tenkinoko' ) . ' →',
			)
		);
		?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</section>
