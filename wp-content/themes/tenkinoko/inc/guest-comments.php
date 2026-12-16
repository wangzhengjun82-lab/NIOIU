<?php
/** Guest comments on standard posts. Keep the site's discussion settings intact. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_guest_form( $args ) {
	if ( ! have_comments() ) {
		$args['title_reply_before'] = '<h3 id="reply-title" class="comment-reply-title screen-reader-text">';
	}
	$args['class_form']          .= ' tk-guest-form';
	$args['class_container']      = 'comment-respond tk-guest-reply';
	$args['label_submit']         = __( '发送评论', 'tenkinoko' );
	$args['comment_notes_before'] = '<p class="comment-notes" id="tk-guest-note">' . esc_html__( '无需邮箱，评论审核后公开。', 'tenkinoko' ) . '</p>';
	$args['comment_field']        = sprintf(
		'<p class="comment-form-comment"><label class="screen-reader-text" for="comment">%1$s</label><textarea id="comment" name="comment" aria-describedby="tk-guest-note" rows="4" required maxlength="2000" placeholder="%2$s" data-link-error="%3$s" data-empty-error="%4$s"></textarea></p>',
		esc_html__( '评论内容', 'tenkinoko' ),
		esc_attr__( '读到这里，你想说些什么？', 'tenkinoko' ),
		esc_attr__( '每条评论最多附一个链接。', 'tenkinoko' ),
		esc_attr__( '请先写下评论内容。', 'tenkinoko' )
	);
	$args['fields']               = array(
		'author' => sprintf(
			'<p class="comment-form-author"><label class="screen-reader-text" for="author">%1$s</label><input id="author" name="author" type="text" autocomplete="nickname" maxlength="30" placeholder="%2$s" data-link-error="%3$s"></p>',
			esc_html__( '昵称（选填）', 'tenkinoko' ),
			esc_attr__( '昵称（选填，默认「过路人」）', 'tenkinoko' ),
			esc_attr__( '请从昵称中移除网址。', 'tenkinoko' )
		),
		'cookies' => '',
		'guard'   => wp_nonce_field( 'tk_guest_' . get_the_ID(), 'tk_guest_key', false, false )
			. '<div hidden><input name="contact_website" type="text" tabindex="-1" autocomplete="off" value=""></div>',
	);
	return $args;
}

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
	$data['comment_author']       = wp_slash( '' === $name ? __( '过路人', 'tenkinoko' ) : $name );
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
