<?php
/** One search result. The title link covers the row except for its category links. */
$pattern   = $args['pattern'];
$protected = post_password_required();
$post_type = get_post_type_object( get_post_type() );
$title     = tenkinoko_search_plain_text( tenkinoko_entry_title() );
$snippet   = $protected ? '' : tenkinoko_search_snippet( $pattern );
$thumbnail = $protected ? '' : get_the_post_thumbnail(
	get_the_ID(),
	'medium',
	array(
		'alt'     => '',
		'loading' => 0 === (int) $GLOBALS['wp_query']->current_post ? 'eager' : 'lazy',
		'sizes'   => '(max-width: 700px) 26vw, (max-width: 1050px) 18vw, 184px',
	)
);
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'tk-search-card' ); ?>>
	<div class="tk-search-meta">
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time>
		<?php if ( has_category() ) : ?>
			<?php tenkinoko_entry_terms( 'category', 2 ); ?>
		<?php elseif ( $post_type ) : ?>
			<span><?php echo esc_html( $post_type->labels->singular_name ); ?></span>
		<?php endif; ?>
	</div>
	<div class="tk-search-copy">
		<h3><a href="<?php the_permalink(); ?>"><?php echo tenkinoko_search_highlight( $title, $pattern ); // Escaped by the helper. ?></a></h3>
		<?php if ( '' !== $snippet ) : ?>
			<p><?php echo tenkinoko_search_highlight( $snippet, $pattern ); // Escaped by the helper. ?></p>
		<?php endif; ?>
	</div>
	<?php if ( $thumbnail ) : ?>
		<div class="tk-search-thumb" aria-hidden="true">
			<?php echo $thumbnail; // WordPress attachment markup. ?>
		</div>
	<?php endif; ?>
	<span class="tk-search-arrow" aria-hidden="true"></span>
</article>
