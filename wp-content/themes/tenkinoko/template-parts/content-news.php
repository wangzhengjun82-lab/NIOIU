<?php
/** NEWS. One permalink covers the whitespace and picture, with selectable copy above it. */
$protected = post_password_required();
$thumbnail = '';
if ( ! $protected && has_post_thumbnail() ) {
	// Prime the main query's attachments before inspecting the first aspect ratio.
	update_post_thumbnail_cache();
	$shape     = tenkinoko_cover_shape();
	$thumbnail = tenkinoko_news_thumbnail( $shape );
}
$excerpt = $protected ? '' : tenkinoko_news_excerpt();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'tk-entry' ); ?>>
	<?php if ( $thumbnail ) : ?>
		<div class="tk-news-image is-<?php echo esc_attr( $shape ); ?>"><?php echo $thumbnail; // WordPress attachment markup with the author's alt text. ?></div>
	<?php endif; ?>
	<div class="tk-news-copy">
		<div class="tk-entry-meta">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time>
			<?php if ( is_sticky() ) : ?>
				<span class="tk-sticky"><?php esc_html_e( '置顶', 'tenkinoko' ); ?></span>
			<?php endif; ?>
			<?php if ( ! $protected ) : ?>
				<span class="tk-news-categories"><?php tenkinoko_entry_terms( 'category', 3 ); ?></span>
			<?php endif; ?>
			<?php if ( post_type_supports( get_post_type(), 'author' ) ) : ?>
				<?php the_author_posts_link(); ?>
			<?php endif; ?>
			<?php if ( ! $protected ) : ?>
				<span class="tk-news-tags"><?php tenkinoko_entry_terms( 'post_tag', 3 ); ?></span>
			<?php endif; ?>
		</div>
		<h2><a href="<?php the_permalink(); ?>"><span><?php echo esc_html( tenkinoko_entry_title() ); ?></span></a></h2>
		<?php if ( '' !== $excerpt ) : ?>
			<p class="tk-excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>
	</div>
	<svg class="tk-entry-arrow" width="26" height="16" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
		<path d="M1 8h23m-6-6 6 6-6 6"/>
	</svg>
</article>
