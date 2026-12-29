<?php
/**
 * Native threaded discussion and form.
 *
 * @package Tenkinoko
 */

if ( post_password_required() || ( ! comments_open() && ! have_comments() ) ) {
	return;
}

$open        = comments_open();
$can_write   = $open && ( is_user_logged_in() || ! get_option( 'comment_registration' ) );
$post_guest  = $can_write && is_singular( 'post' ) && ! is_user_logged_in();
$allow_draft = $can_write && '' === (string) get_post_field( 'post_password', get_the_ID(), 'raw' );
$count       = get_comments_number();
$received    = $post_guest && isset( $_GET['tk_received'] ) && is_string( $_GET['tk_received'] )
	&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['tk_received'] ) ), 'tk_received_' . get_the_ID() );

if ( $can_write || ( have_comments() && get_option( 'show_avatars' ) ) ) {
	wp_enqueue_script( 'tenkinoko-comments', get_theme_file_uri( 'assets/js/comments.js' ), array(), filemtime( get_theme_file_path( 'assets/js/comments.js' ) ), true );
}
?>
<section class="tk-comments" aria-labelledby="tk-comments-title" id="comments"
	<?php if ( have_comments() && get_option( 'show_avatars' ) ) : ?>
		data-avatar-fallback="<?php echo esc_url( tenkinoko_avatar_default() ); ?>"
	<?php endif; ?>
	data-submit-progress="<?php esc_attr_e( '正在提交…', 'tenkinoko' ); ?>"
	data-posted="<?php esc_attr_e( '评论已发布。', 'tenkinoko' ); ?>"
	data-title="<?php esc_attr_e( '写评论', 'tenkinoko' ); ?>"
	data-uncertain="<?php esc_attr_e( '暂时无法确认提交结果，请先检查评论列表。', 'tenkinoko' ); ?>"
	<?php if ( $allow_draft ) : ?>
		data-draft-key="<?php echo esc_attr( home_url( '/' ) . ':' . get_the_ID() . ':' . get_current_user_id() ); ?>"
	<?php endif; ?>>
	<h2 id="tk-comments-title"><?php esc_html_e( '评论', 'tenkinoko' ); ?>
		<?php if ( $count ) : ?><span><?php echo esc_html( number_format_i18n( $count ) ); ?></span><?php endif; ?>
	</h2>
	<?php if ( $received ) : ?>
		<p id="tk-received" role="status" tabindex="-1"><?php esc_html_e( '已收到你的评论，审核通过后会在这里显示。', 'tenkinoko' ); ?></p>
	<?php endif; ?>

	<?php if ( have_comments() ) : ?>
		<?php require_once __DIR__ . '/inc/class-tenkinoko-comment-walker.php'; ?>
		<ol class="tk-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'         => 'ol',
					'short_ping'    => true,
					'avatar_size'   => 44,
					'walker'        => new Tenkinoko_Comment_Walker( get_post(), $wp_query->comments ),
					/* translators: %s: name of the person being replied to. */
					'reply_to_text' => __( '回复 @%s', 'tenkinoko' ),
				)
			);
			?>
		</ol>
		<?php
		the_comments_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => '<span aria-hidden="true">←</span><span class="tk-page-label">' . esc_html__( '上一页', 'tenkinoko' ) . '</span>',
				'next_text' => '<span class="tk-page-label">' . esc_html__( '下一页', 'tenkinoko' ) . '</span><span aria-hidden="true">→</span>',
			)
		);
		?>
	<?php endif; ?>

	<?php if ( $open ) : ?>
		<?php
		$args = array(
			'class_form'         => 'comment-form tk-comment-form',
			'title_reply'        => __( '写评论', 'tenkinoko' ),
			/* translators: %s: name of the person being replied to. */
			'title_reply_to'     => __( '回复 @%s', 'tenkinoko' ),
			'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title" aria-live="polite">',
			'title_reply_after'  => '</h3>',
			'label_submit'       => __( '发表评论', 'tenkinoko' ),
		);
		// The native reply observer rebinds a fresh shortcut on #commentform on every
		// DOM insertion. Keep its tree handling but bind the shortcut once ourselves.
		if ( $can_write && wp_script_is( 'comment-reply', 'enqueued' ) ) {
			$args['id_form'] = 'tk-commentform';
		}
		if ( $post_guest ) {
			$args = tenkinoko_guest_form( $args );
			add_filter( 'comment_form_default_fields', 'tenkinoko_guest_fields', 9 );
		}
		if ( $can_write ) {
			add_action( 'comment_form_top', 'tenkinoko_comment_feedback' );
		}
		comment_form( $args );
		remove_action( 'comment_form_top', 'tenkinoko_comment_feedback' );
		remove_filter( 'comment_form_default_fields', 'tenkinoko_guest_fields', 9 );
		?>
	<?php else : ?>
		<p class="tk-comments-closed"><?php esc_html_e( '评论已关闭。', 'tenkinoko' ); ?></p>
	<?php endif; ?>
</section>
