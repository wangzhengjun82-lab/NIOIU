<?php
/** One native dialog serves the cover and eligible images in a post. */
$post_viewer = is_singular( 'post' );
?>
<dialog class="tk-viewer" aria-label="<?php echo esc_attr( $post_viewer ? __( '查看图片', 'tenkinoko' ) : __( '特色图片', 'tenkinoko' ) ); ?>"
	<?php if ( $post_viewer ) : ?>
		data-loading="<?php esc_attr_e( '正在加载图片…', 'tenkinoko' ); ?>"
		data-failed="<?php esc_attr_e( '图片加载失败，请切换到其他图片。', 'tenkinoko' ); ?>"
		data-enlarge="<?php esc_attr_e( '放大查看图片', 'tenkinoko' ); ?>"
		<?php if ( tenkinoko_setting( 'motion' ) ) { echo 'data-motion'; } ?>
	<?php endif; ?>>
	<form method="dialog">
		<?php if ( $post_viewer ) : ?>
			<button type="button" data-previous aria-label="<?php esc_attr_e( '上一张', 'tenkinoko' ); ?>" hidden>‹</button>
			<button type="button" data-next aria-label="<?php esc_attr_e( '下一张', 'tenkinoko' ); ?>" hidden>›</button>
		<?php endif; ?>
		<button type="button" class="tk-original" aria-pressed="false" aria-label="<?php esc_attr_e( '按原始尺寸查看', 'tenkinoko' ); ?>" hidden>1:1</button>
		<button autofocus aria-label="<?php esc_attr_e( '关闭大图', 'tenkinoko' ); ?>">×</button>
	</form>
	<div class="tk-viewer-canvas" tabindex="0"></div>
	<?php if ( $post_viewer ) : ?>
		<div class="tk-viewer-caption" role="status"></div>
	<?php endif; ?>
</dialog>
