<?php
$is_news    = is_home();
$lead       = ! empty( $args['lead'] );
$protected  = post_password_required();
$sizes      = $is_news ? '(max-width: 760px) 21vw, 162px' : '(max-width: 640px) 68px, 114px';
$thumbnail  = $protected ? '' : get_the_post_thumbnail(
	get_the_ID(),
	$lead ? 'large' : 'medium',
	array(
		'alt'   => '',
		'sizes' => $lead ? '(max-width: 760px) 90vw, (max-width: 1380px) 46vw, 630px' : $sizes,
	)
);
$excerpt = $protected ? '' : html_entity_decode( wp_strip_all_tags( get_the_excerpt(), true ), ENT_QUOTES, get_bloginfo( 'charset' ) );
$layout  = $lead ? 'tk-entry tk-entry-lead' : 'tk-entry tk-entry-row';
if ( $lead && $protected ) {
	$layout .= ' tk-entry-lead-text';
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $layout ); ?>>
	<?php if ( $lead && ! $protected ) : ?>
		<a class="tk-lead-art" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( $thumbnail ) : ?>
				<?php echo $thumbnail; // Core attachment markup. ?>
			<?php else : ?>
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/interior/crossing.svg' ); ?>" width="960" height="544" alt="" fetchpriority="high">
			<?php endif; ?>
		</a>
	<?php endif; ?>

	<div class="tk-entry-date">
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time>
		<?php if ( $is_news && is_sticky() ) : ?>
			<span class="tk-sticky"><?php esc_html_e( '置顶', 'tenkinoko' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="tk-entry-copy">
		<h2><a href="<?php the_permalink(); ?>"><?php echo esc_html( tenkinoko_entry_title() ); ?> <span class="tk-entry-arrow" aria-hidden="true">↗</span></a></h2>
		<?php if ( ! $protected && '' !== trim( $excerpt ) ) : ?>
			<p class="tk-excerpt"><?php echo esc_html( wp_html_excerpt( $excerpt, $lead ? 200 : 125, '…' ) ); ?></p>
		<?php endif; ?>
		<div class="tk-entry-meta">
			<?php if ( post_type_supports( get_post_type(), 'author' ) ) : ?>
				<?php the_author_posts_link(); ?>
			<?php endif; ?>
			<?php if ( ! $is_news || ! $protected ) : ?>
				<?php foreach ( tenkinoko_interior_taxonomies() as $taxonomy ) { tenkinoko_entry_terms( $taxonomy, 3 ); } ?>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! $lead && $thumbnail ) : ?>
		<?php if ( $is_news ) : ?>
			<a class="tk-entry-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo $thumbnail; // Core attachment markup. ?></a>
		<?php else : ?>
			<div class="tk-entry-thumb" aria-hidden="true"><?php echo $thumbnail; // Core attachment markup. ?></div>
		<?php endif; ?>
	<?php endif; ?>
</article>
