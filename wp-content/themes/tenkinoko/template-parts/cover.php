<?php
/** The link works independently of the enhanced image viewer. */
$full_url = get_the_post_thumbnail_url( null, 'full' );
$caption  = get_the_post_thumbnail_caption();
?>
<figure class="tk-reading-cover">
	<?php if ( $full_url ) : ?>
		<a class="tk-enlarge" href="<?php echo esc_url( $full_url ); ?>">
			<span class="screen-reader-text"><?php esc_html_e( '放大查看特色图片', 'tenkinoko' ); ?></span>
			<?php echo $args['image']; // WordPress thumbnail markup. ?>
			<span class="tk-expand-icon" aria-hidden="true">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
					<path d="M4 10V4h6m4 0h6v6m0 4v6h-6m-4 0H4v-6"/>
				</svg>
			</span>
		</a>
	<?php else : ?>
		<?php echo $args['image']; // WordPress thumbnail markup. ?>
	<?php endif; ?>
	<?php if ( $caption ) : ?><figcaption><?php echo wp_kses_post( $caption ); ?></figcaption><?php endif; ?>
</figure>
<?php if ( $full_url ) : ?>
	<?php get_template_part( 'template-parts/viewer' ); ?>
<?php endif; ?>
