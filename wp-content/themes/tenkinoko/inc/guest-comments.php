<?php
/** Guest comments on standard posts. Keep the site's discussion settings intact. */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/guest-identity.php';

function tenkinoko_guest_form( $args ) {
	$args['class_form']          .= ' tk-guest-form';
	$args['class_container']      = 'comment-respond tk-guest-reply';
	$args['comment_notes_before'] = '<p class="comment-notes" id="tk-guest-note">' . esc_html__( '无需邮箱，评论审核后公开。', 'tenkinoko' ) . '</p>';
	$args['comment_field']        = sprintf(
		'<p class="comment-form-comment"><label class="screen-reader-text" for="comment">%1$s</label><textarea id="comment" name="comment" aria-describedby="tk-guest-note" rows="4" required maxlength="2000" placeholder="%2$s" data-link-error="%3$s" data-empty-error="%4$s"></textarea></p>',
		esc_html__( '评论内容', 'tenkinoko' ),
		esc_attr__( '写下你的想法……', 'tenkinoko' ),
		esc_attr__( '每条评论最多附一个链接。', 'tenkinoko' ),
		esc_attr__( '请先写下评论内容。', 'tenkinoko' )
	);
	return $args;
}

/** Preserve extra fields added by plugins, including verification challenges. */
function tenkinoko_guest_fields( $fields ) {
	unset( $fields['email'], $fields['url'], $fields['cookies'] );
	$fields['author'] = sprintf(
		'<p class="comment-form-author"><label class="screen-reader-text" for="author">%1$s</label><input id="author" name="author" type="text" autocomplete="nickname" maxlength="30" placeholder="%2$s" data-link-error="%3$s"></p>',
		esc_html__( '昵称（选填）', 'tenkinoko' ),
		esc_attr__( '昵称（选填，留空自动分配六位过路人编号）', 'tenkinoko' ),
		esc_attr__( '请从昵称中移除网址。', 'tenkinoko' )
	);
	$fields[ isset( $fields['guard'] ) ? 'tk_guard' : 'guard' ] = wp_nonce_field( 'tk_guest_' . get_the_ID(), 'tk_guest_key', false, false )
		. '<div hidden><input name="contact_website" type="text" tabindex="-1" autocomplete="off" value=""></div>';
	return $fields;
}

function tenkinoko_comment_feedback() {
	?>
	<p class="tk-submit-status" role="status" tabindex="-1"></p>
	<?php if ( '' === (string) get_post_field( 'post_password', get_the_ID(), 'raw' ) ) : ?>
		<div class="tk-draft" hidden
			data-reply="<?php esc_attr_e( '未发表的草稿', 'tenkinoko' ); ?>"
			data-check="<?php esc_attr_e( '回复对象已改变，请核对草稿后再提交。', 'tenkinoko' ); ?>"
			data-root="<?php esc_attr_e( '有一份未发表的评论', 'tenkinoko' ); ?>"
			data-missing="<?php esc_attr_e( '原回复不在本页。可查看草稿并复制内容。', 'tenkinoko' ); ?>"
			data-clear="<?php esc_attr_e( '本页草稿已清除。', 'tenkinoko' ); ?>">
			<span></span>
			<button type="button" data-restore><?php esc_html_e( '恢复草稿', 'tenkinoko' ); ?></button>
			<button type="button" data-discard><?php esc_html_e( '清除草稿', 'tenkinoko' ); ?></button>
			<details hidden><summary><?php esc_html_e( '查看草稿', 'tenkinoko' ); ?></summary><p></p></details>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * A one-time browser reference, never the text or identity of the commenter.
 * Only acknowledge an actual core result on a native comment/guest redirect.
 */
function tenkinoko_draft_receipt( $location, $comment ) {
	if ( empty( $_POST['tk_attempt'] ) || ! is_string( $_POST['tk_attempt'] )
		|| ! preg_match( '/^[a-f0-9]{24}$/D', $_POST['tk_attempt'] )
		|| ! in_array( (string) $comment->comment_approved, array( '0', '1' ), true )
		|| ! in_array( wp_parse_url( $location, PHP_URL_FRAGMENT ), array( 'comment-' . $comment->comment_ID, 'tk-received' ), true )
		|| wp_parse_url( $location, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return $location;
	}
	return add_query_arg( 'tk_ack', $_POST['tk_attempt'], $location );
}
add_filter( 'comment_post_redirect', 'tenkinoko_draft_receipt', 20, 2 );

function tenkinoko_guest_error( $message, $status = 400 ) {
	wp_die( esc_html( $message ), esc_html__( '评论未提交', 'tenkinoko' ), array( 'response' => $status, 'back_link' => true ) );
}

function tenkinoko_guest_submission( $post_id ) {
	if ( is_user_logged_in() || 'post' !== get_post_type( $post_id ) || get_option( 'comment_registration' ) ) {
		return;
	}

	$key = isset( $_POST['tk_guest_key'] ) && is_string( $_POST['tk_guest_key'] ) ? sanitize_text_field( wp_unslash( $_POST['tk_guest_key'] ) ) : '';
	if ( ! wp_verify_nonce( $key, 'tk_guest_' . $post_id ) ) {
		tenkinoko_guest_error( __( '评论表单已过期，请刷新文章后重试。', 'tenkinoko' ), 403 );
	}
	if ( ! empty( $_POST['contact_website'] ) || ! empty( $_POST['url'] ) ) {
		tenkinoko_guest_error( __( '评论未通过验证。', 'tenkinoko' ), 403 );
	}

	// Only this verified submission may omit the normally required name and email.
	add_filter( 'pre_option_require_name_email', '__return_zero' );
	add_filter( 'preprocess_comment', 'tenkinoko_guest_data', 1 );
	add_filter( 'pre_comment_approved', 'tenkinoko_guest_moderation', 99 );
	add_filter( 'comment_post_redirect', 'tenkinoko_guest_receipt', 10, 2 );

	// Core checks IP OR email. A blank email would throttle unrelated visitors together.
	remove_action( 'check_comment_flood', 'check_comment_flood_db' );
	add_filter( 'wp_is_comment_flood', 'tenkinoko_guest_flood', 10, 4 );
}
add_action( 'pre_comment_on_post', 'tenkinoko_guest_submission' );

function tenkinoko_guest_data( $data ) {
	remove_filter( 'preprocess_comment', 'tenkinoko_guest_data', 1 );
	remove_filter( 'pre_option_require_name_email', '__return_zero' );
	$name = sanitize_text_field( wp_unslash( $data['comment_author'] ) );
	$text = wp_unslash( $data['comment_content'] );
	if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
		tenkinoko_guest_error( __( '请先写下评论内容。', 'tenkinoko' ) );
	}
	if ( mb_strlen( $name, 'UTF-8' ) > 30 || mb_strlen( $text, 'UTF-8' ) > 2000 ) {
		tenkinoko_guest_error( __( '昵称最多 30 字，评论最多 2000 字。', 'tenkinoko' ) );
	}
	if ( preg_match( '~https?://|www\.~i', $name ) || preg_match_all( '~https?://(?:www\.)?|www\.~i', $text ) > 1 ) {
		tenkinoko_guest_error( __( '昵称中请勿放入网址，每条评论最多附一个链接。', 'tenkinoko' ) );
	}
	$identity                     = new Tenkinoko_Guest_Identity();
	$data['comment_author']       = wp_slash( $identity->prepare( $data['comment_post_ID'], $name ) );
	$data['comment_author_email'] = '';
	$data['comment_author_url']   = '';
	return $data;
}

function tenkinoko_guest_flood( $blocked, $ip, $email, $date ) {
	global $wpdb;
	if ( $blocked ) {
		return true;
	}
	$now    = mysql2date( 'U', $date, false );
	$recent = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT comment_date_gmt FROM $wpdb->comments
			WHERE comment_author_IP = %s AND comment_date_gmt >= %s
			ORDER BY comment_date_gmt DESC LIMIT 5",
			$ip,
			gmdate( 'Y-m-d H:i:s', $now - 10 * MINUTE_IN_SECONDS )
		)
	);
	if ( count( $recent ) >= 5 ) {
		add_filter( 'comment_flood_message', static function () {
			return __( '这个网络最近的留言较多，请在 10 分钟后重试。', 'tenkinoko' );
		} );
		return true;
	}
	return $recent && apply_filters( 'comment_flood_filter', false, mysql2date( 'U', $recent[0], false ), $now );
}

function tenkinoko_guest_moderation( $status ) {
	// Never promote a spam, trash or error verdict to the moderation queue.
	return in_array( $status, array( 1, '1', true ), true ) ? 0 : $status;
}

function tenkinoko_guest_receipt( $location, $comment ) {
	if ( '0' !== $comment->comment_approved ) {
		return $location;
	}
	$id = $comment->comment_post_ID;
	return add_query_arg( 'tk_received', wp_create_nonce( 'tk_received_' . $id ), get_permalink( $id ) ) . '#tk-received';
}

add_action( 'admin_init', static function () {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'Tenkinoko · 访客评论', '<p>' . esc_html__( '访客发表评论时，本站在当前浏览器保存一个随机身份 Cookie，用于再次评论时沿用过路人编号和本地头像。Cookie 自最近一次成功提交起有效一年，仅随评论提交发送。服务器保存令牌摘要、编号、头像引用和有效期。清除 Cookie 后可获得新身份，已发表的评论不会改变。', 'tenkinoko' ) . '</p>' );
	}
} );
