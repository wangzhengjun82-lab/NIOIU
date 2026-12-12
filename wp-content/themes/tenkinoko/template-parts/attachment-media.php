<?php
$id   = get_the_ID();
$file = wp_get_attachment_url( $id );
$mime = (string) get_post_mime_type( $id );

if ( ! $file ) {
	return;
}
?>
<figure class="tk-attachment">
	<?php
	if ( wp_attachment_is_image( $id ) ) {
		echo wp_get_attachment_image( $id, 'large' ); // Core attachment markup.
	} elseif ( 0 === strpos( $mime, 'audio/' ) ) {
		echo wp_audio_shortcode( array( 'src' => $file ) ); // Core player markup.
	} elseif ( 0 === strpos( $mime, 'video/' ) ) {
		echo wp_video_shortcode( array( 'src' => $file ) ); // Core player markup.
	}
	$caption = wp_get_attachment_caption( $id );
	?>
	<?php if ( $caption ) : ?><figcaption><?php echo wp_kses_post( $caption ); ?></figcaption><?php endif; ?>
	<p><a href="<?php echo esc_url( $file ); ?>"><?php esc_html_e( '打开原文件', 'tenkinoko' ); ?> <span aria-hidden="true">↗</span></a></p>
</figure>
