<?php
/**
 * Native comments list and form.
 *
 * @package Tenkinoko
 */

if ( post_password_required() || ( ! comments_open() && ! have_comments() ) ) {
	return;
}
?>
<section class="tk-comments" aria-labelledby="tk-comments-title" id="comments">
	<h2 id="tk-comments-title">
		<?php
		$count = get_comments_number();
		if ( have_comments() ) {
			/* translators: %s: number of comments. */
			printf( esc_html__( '%s 条评论', 'tenkinoko' ), esc_html( number_format_i18n( $count ) ) );
		} else {
			esc_html_e( '评论', 'tenkinoko' );
		}
		?>
	</h2>
	<?php if ( have_comments() ) : ?>
		<ol class="tk-comment-list">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 40 ) ); ?>
		</ol>
		<?php
		the_comments_pagination(
			array(
				'prev_text' => '← ' . esc_html__( '上一页', 'tenkinoko' ),
				'next_text' => esc_html__( '下一页', 'tenkinoko' ) . ' →',
			)
		);
		?>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<?php
		comment_form(
			array(
				'class_form'         => 'tk-comment-form',
				'title_reply'        => __( '留下评论', 'tenkinoko' ),
				'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title">',
				'title_reply_after'  => '</h3>',
				'label_submit'       => __( '提交评论', 'tenkinoko' ),
			)
		);
		?>
	<?php else : ?>
		<p class="tk-comments-closed"><?php esc_html_e( '评论已关闭。', 'tenkinoko' ); ?></p>
	<?php endif; ?>
</section>
