<?php
$lead       = ! empty( $args['lead'] );
$protected  = post_password_required();
$thumbnail  = $protected ? '' : get_the_post_thumbnail(
	get_the_ID(),
	$lead ? 'large' : 'medium',
	array(
		'alt'   => '',
		'sizes' => $lead ? '(max-width: 640px) 90vw, (max-width: 1300px) 40vw, 515px' : '(max-width: 640px) 68px, 114px',
	)
);
$excerpt = $protected ? '' : html_entity_decode( wp_strip_all_tags( get_the_excerpt(), true ), ENT_QUOTES, get_bloginfo( 'charset' ) );
$layout  = $lead ? 'tk-entry tk-entry-lead' : 'tk-entry tk-entry-row';
if ( $lead && ! $thumbnail ) {
	$layout .= ' tk-entry-lead-text';
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $layout ); ?>>
	<?php if ( $lead && $thumbnail ) : ?>
		<div class="tk-lead-art" aria-hidden="true"><?php echo $thumbnail; // Core attachment markup. ?></div>
	<?php endif; ?>

	<div class="tk-entry-date">
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time>
		<?php if ( is_home() && is_sticky() ) : ?>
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
			<?php foreach ( tenkinoko_interior_taxonomies() as $taxonomy ) { tenkinoko_entry_terms( $taxonomy, 3 ); } ?>
		</div>
	</div>

	<?php if ( ! $lead && $thumbnail ) : ?>
		<div class="tk-entry-thumb" aria-hidden="true"><?php echo $thumbnail; // Core attachment markup. ?></div>
	<?php endif; ?>
</article>
