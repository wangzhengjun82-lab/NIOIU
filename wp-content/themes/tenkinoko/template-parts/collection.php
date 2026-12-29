<?php
/** Main query used by NEWS, archives and the fallback template. */
$is_news      = is_home();
$show_filter  = $is_news || is_category();
$result_count = $GLOBALS['wp_query']->found_posts;

if ( $is_news ) {
	require_once get_template_directory() . '/inc/news.php';
	$title = single_post_title( '', false ) ?: __( 'NEWS', 'tenkinoko' );
} elseif ( is_archive() ) {
	$title = is_category() || is_tag() ? single_term_title( '', false ) : get_the_archive_title();
} else {
	$title = __( '站内内容', 'tenkinoko' );
}
$show_mark = $is_news && 'news' === strtolower( trim( wp_strip_all_tags( $title ) ) );
$animate   = $is_news && tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'hover_on' );
?>
<section class="tk-collection<?php if ( $is_news ) { echo ' tk-collection-news'; } ?>"<?php if ( $animate ) { echo ' data-news-motion'; } ?>>
	<header class="tk-collection-head">
		<?php if ( $is_news ) : ?>
			<span class="tk-news-sky" aria-hidden="true"><span class="tk-sky-fade" hidden></span></span>
		<?php elseif ( is_author() ) : ?>
			<span class="tk-monogram" aria-hidden="true"><?php echo esc_html( wp_html_excerpt( get_queried_object()->display_name, 1 ) ); ?></span>
		<?php endif; ?>
		<div>
			<?php if ( $show_mark ) : ?>
				<h1 class="tk-title-mark">NEWS</h1>
				<?php if ( '' !== trim( tenkinoko_setting( 'caption' ) ) ) : ?>
					<p class="tk-title-caption"><?php echo esc_html( tenkinoko_setting( 'caption' ) ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<h1><?php echo wp_kses_post( $title ); ?></h1>
			<?php endif; ?>
			<?php if ( is_archive() ) : ?>
				<?php the_archive_description( '<div class="tk-archive-description">', '</div>' ); ?>
			<?php endif; ?>
		</div>
	</header>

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
				get_template_part( 'template-parts/content', $is_news ? 'news' : 'list' );
			}
			?>
		</div>
		<?php
		if ( $is_news ) {
			tenkinoko_news_pagination();
		} else {
			tenkinoko_posts_pagination();
		}
		?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</section>
