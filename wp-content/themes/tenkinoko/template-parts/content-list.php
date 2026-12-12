<?php
/** The post title links the entire row. Author and taxonomy links stay independent. */
$is_news   = is_home();
$protected = post_password_required();
$thumbnail = $protected ? '' : get_the_post_thumbnail(
	get_the_ID(),
	'medium',
	array(
		'alt'   => '',
		'sizes' => '(max-width: 640px) 22vw, 144px',
	)
);
$excerpt = $protected ? '' : html_entity_decode( wp_strip_all_tags( get_the_excerpt(), true ), ENT_QUOTES, get_bloginfo( 'charset' ) );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'tk-entry tk-entry-row' ); ?>>
	<div class="tk-entry-date">
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
			<span><?php echo esc_html( get_the_date( 'Y' ) ); ?></span>
			<strong><?php echo esc_html( get_the_date( 'm.d' ) ); ?></strong>
		</time>
		<?php if ( $is_news && is_sticky() ) : ?>
			<span class="tk-sticky"><?php esc_html_e( '置顶', 'tenkinoko' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="tk-entry-copy">
		<div class="tk-entry-meta">
			<?php if ( post_type_supports( get_post_type(), 'author' ) ) : ?>
				<?php the_author_posts_link(); ?>
			<?php endif; ?>
			<?php if ( ! $is_news || ! $protected ) : ?>
				<?php foreach ( tenkinoko_interior_taxonomies() as $taxonomy ) { tenkinoko_entry_terms( $taxonomy, 3 ); } ?>
			<?php endif; ?>
		</div>
		<h2><a href="<?php the_permalink(); ?>"><?php echo esc_html( tenkinoko_entry_title() ); ?></a></h2>
		<?php if ( ! $protected && '' !== trim( $excerpt ) ) : ?>
			<p class="tk-excerpt"><?php echo esc_html( wp_html_excerpt( $excerpt, 125, '…' ) ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( $thumbnail ) : ?>
		<div class="tk-entry-thumb" aria-hidden="true"><?php echo $thumbnail; // Core attachment markup. ?></div>
	<?php endif; ?>
	<span class="tk-entry-arrow" aria-hidden="true">
		<svg width="30" height="18" viewBox="0 0 30 18" fill="none" stroke="currentColor" stroke-width="1.7">
			<path d="M1 9h27m-8-7 8 7-8 7"/>
		</svg>
	</span>
</article>
