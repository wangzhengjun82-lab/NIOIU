<?php
/** Studio-only management of local portrait attachments. */
defined( 'ABSPATH' ) || exit;

/** Do not claim a legacy attachment also serving as ordinary post or site artwork. */
function tenkinoko_avatar_shared( $id ) {
	global $wpdb;
	$post = get_post( $id );
	if ( ! $post || $post->post_parent || (int) get_option( 'site_icon' ) === $id || (int) get_theme_mod( 'custom_logo' ) === $id ) {
		return true;
	}
	foreach ( tenkinoko_changes() as $key => $value ) {
		if ( $value === $id && ! in_array( $key, tenkinoko_avatar_slots(), true ) && 'image' === ( tenkinoko_studio_schema()['fields'][ $key ]['type'] ?? '' ) ) {
			return true;
		}
	}
	$file = wp_basename( get_attached_file( $id ) );
	$like = '%' . $wpdb->esc_like( pathinfo( $file, PATHINFO_FILENAME ) ) . '%';
	return $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_thumbnail_id' AND meta_value=%s LIMIT 1", $id ) )
		|| $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE ID!=%d AND (post_content LIKE %s OR post_content REGEXP %s) LIMIT 1",
			$id, $like, '(wp-image-|"id":[[:space:]]*)' . $id . '([^0-9]|$)' ) );
}

/** Pin historical choices in resumable batches before allowing pool mutations. */
function tenkinoko_prepare_avatars() {
	global $wpdb;
	if ( get_option( 'tenkinoko_avatar_ready' ) ) {
		return true;
	}
	if ( ! tenkinoko_avatar_admin() ) {
		return false;
	}
	foreach ( tenkinoko_avatar_slots() as $key ) {
		$id = tenkinoko_changes()[ $key ] ?? 0;
		if ( $id && ! tenkinoko_avatar_status( $id ) && tenkinoko_avatar_media( $id ) && ! tenkinoko_avatar_shared( $id ) ) {
			add_post_meta( $id, '_tenkinoko_avatar', 'enabled', true );
			add_post_meta( $id, '_tenkinoko_avatar_hash', hash_file( 'sha256', get_attached_file( $id ) ), true );
		}
	}
	$key = tenkinoko_avatar_binding_key();
	$users = $wpdb->get_col( $wpdb->prepare( "SELECT u.ID FROM $wpdb->users u WHERE NOT EXISTS
		(SELECT 1 FROM $wpdb->usermeta m WHERE m.user_id=u.ID AND m.meta_key=%s) LIMIT 100", $key ) );
	if ( $wpdb->last_error ) {
		throw new RuntimeException( __( '无法核对用户头像。', 'tenkinoko' ) );
	}
	foreach ( $users as $id ) {
		if ( ! add_user_meta( $id, $key, tenkinoko_avatar_binding( (int) $id, null, true ), true ) && ! metadata_exists( 'user', $id, $key ) ) {
			throw new RuntimeException( __( '保留用户头像失败，请重试。', 'tenkinoko' ) );
		}
	}
	$comments = $wpdb->get_col( "SELECT c.comment_ID FROM $wpdb->comments c WHERE c.comment_type IN ('comment','') AND NOT EXISTS
		(SELECT 1 FROM $wpdb->commentmeta m WHERE m.comment_id=c.comment_ID AND m.meta_key='_tenkinoko_avatar_id') LIMIT 100" );
	if ( $wpdb->last_error ) {
		throw new RuntimeException( __( '无法核对评论头像。', 'tenkinoko' ) );
	}
	foreach ( $comments as $id ) {
		$comment = get_comment( $id );
		if ( $comment ) {
			if ( ! add_comment_meta( $id, '_tenkinoko_avatar_id', tenkinoko_avatar_binding( (int) $comment->user_id, $comment, true ), true ) && ! metadata_exists( 'comment', $id, '_tenkinoko_avatar_id' ) ) {
				throw new RuntimeException( __( '保留评论头像失败，请重试。', 'tenkinoko' ) );
			}
		}
	}
	if ( count( $users ) < 100 && count( $comments ) < 100 ) {
		update_option( 'tenkinoko_avatar_ready', 1, true );
		return true;
	}
	return false;
}

/** Aggregate all statuses, including pending, spam and trashed comments, for one page only. */
function tenkinoko_avatar_references( $ids ) {
	global $wpdb;
	if ( ! $ids ) {
		return array();
	}
	$list = implode( ',', array_map( 'absint', $ids ) );
	$refs = array_fill_keys( $ids, array( 'comments' => 0, 'users' => 0, 'guests' => 0, 'slots' => array() ) );
	foreach ( array( 'comments' => array( $wpdb->commentmeta, '_tenkinoko_avatar_id' ), 'users' => array( $wpdb->usermeta, tenkinoko_avatar_binding_key() ) ) as $kind => $source ) {
		list( $table, $key ) = $source;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_value AS id, COUNT(*) AS n FROM $table WHERE meta_key=%s AND meta_value IN ($list) GROUP BY meta_value", $key ) );
		if ( $wpdb->last_error ) {
			throw new RuntimeException( __( '无法核对头像引用，请稍后重试。', 'tenkinoko' ) );
		}
		foreach ( $rows as $row ) {
			if ( isset( $refs[ $row->id ] ) ) {
				$refs[ $row->id ][ $kind ] = (int) $row->n;
			}
		}
	}
	// A guest can return even after their last comment was deleted. The table
	// is created on first use and may also exist before its schema flag is set.
	$table = $wpdb->prefix . 'tenkinoko_guests';
	$installed = '1' === (string) get_option( 'tenkinoko_guest_schema' );
	if ( ! $installed ) {
		$installed = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}
	if ( $installed ) {
		$rows = $wpdb->get_results( "SELECT avatar_id, COUNT(*) AS n FROM $table WHERE avatar_id IN ($list) GROUP BY avatar_id" );
		foreach ( $rows as $row ) {
			$refs[ $row->avatar_id ]['guests'] = (int) $row->n;
		}
	}
	if ( $wpdb->last_error ) {
		throw new RuntimeException( __( '无法核对匿名头像引用，请稍后重试。', 'tenkinoko' ) );
	}
	$values = tenkinoko_stored_studio()['values'] ?? array();
	foreach ( tenkinoko_avatar_slots() as $key ) {
		$id = $values[ $key ] ?? 0;
		if ( isset( $refs[ $id ] ) ) {
			$refs[ $id ]['slots'][] = $key;
		}
	}
	return $refs;
}

function tenkinoko_avatar_page( $page, $only_enabled ) {
	global $wpdb;
	$size = 9;
	$where = "FROM $wpdb->posts p INNER JOIN $wpdb->postmeta m ON m.post_id=p.ID
		WHERE p.post_type='attachment' AND p.post_status='inherit' AND m.meta_key='_tenkinoko_avatar'";
	$stats = $wpdb->get_row( "SELECT COUNT(*) AS total, SUM(m.meta_value='enabled') AS active $where" );
	$total = (int) $stats->total;
	$active = (int) $stats->active;
	$pages = max( 1, (int) ceil( ( $only_enabled ? $active : $total ) / $size ) );
	$page  = min( $pages, max( 1, $page ) );
	if ( $only_enabled ) {
		$where .= " AND m.meta_value='enabled'";
	}
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID $where ORDER BY p.ID DESC LIMIT %d OFFSET %d", $size, ( $page - 1 ) * $size ) );
	_prime_post_caches( $ids, false, true );
	$refs = tenkinoko_avatar_references( $ids );
	$items = array();
	foreach ( $ids as $id ) {
		$items[] = array(
			'id'      => (int) $id,
			'name'    => get_post_field( 'post_title', $id, 'raw' ),
			'url'     => tenkinoko_avatar_media( $id ),
			'enabled' => 'enabled' === tenkinoko_avatar_status( $id ),
		) + $refs[ $id ];
	}
	return compact( 'items', 'total', 'active', 'page', 'pages' );
}

/** Accept only the square PNG produced by the local cropper. The original never leaves the browser. */
function tenkinoko_upload_avatar() {
	global $wpdb;
	$file = $_FILES['portrait'] ?? null;
	if ( ! is_array( $file ) || ! is_string( $file['tmp_name'] ?? null ) || ! is_string( $file['name'] ?? null )
		|| UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		throw new RuntimeException( __( '没有收到有效的头像文件。', 'tenkinoko' ) );
	}
	$path = $file['tmp_name'];
	if ( ! filesize( $path ) || filesize( $path ) > min( MB_IN_BYTES, wp_max_upload_size() ) ) {
		throw new RuntimeException( __( '裁切后的图片不能超过 1 MB。', 'tenkinoko' ) );
	}
	$type = wp_check_filetype_and_ext( $path, $file['name'], array( 'png' => 'image/png' ) );
	$size = wp_getimagesize( $path );
	if ( 'image/png' !== $type['type'] || ! empty( $type['proper_filename'] ) || 'image/png' !== wp_get_image_mime( $path )
		|| ! $size || 256 !== $size[0] || 256 !== $size[1] || "\x00\x00\x00\x00IEND\xae\x42\x60\x82" !== file_get_contents( $path, false, null, -12 ) ) {
		throw new RuntimeException( __( '请上传已裁切的 256 × 256 PNG 头像。', 'tenkinoko' ) );
	}
	$hash = hash_file( 'sha256', $path );
	$duplicate = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_tenkinoko_avatar_hash' AND meta_value=%s LIMIT 1", $hash ) );
	if ( $duplicate ) {
		throw new RuntimeException( __( '头像库已有相同图片，已跳过。', 'tenkinoko' ) );
	}
	$name = sanitize_text_field( pathinfo( wp_basename( $file['name'] ), PATHINFO_FILENAME ) );
	$_FILES['portrait']['name'] = 'portrait-' . substr( $hash, 0, 16 ) . '.png';
	// media_handle_upload passes through the normal upload policy and metadata pipeline.
	add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 100 );
	try {
		$id = media_handle_upload( 'portrait', 0, array(
			'post_title' => $name ?: __( '头像', 'tenkinoko' ),
			'meta_input' => array( '_tenkinoko_avatar' => 'enabled', '_tenkinoko_avatar_hash' => $hash ),
		), array( 'test_form' => false, 'mimes' => array( 'png' => 'image/png' ) ) );
	} finally {
		remove_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 100 );
	}
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	return $id;
}

function tenkinoko_avatar_update( $op, $id ) {
	if ( ! $id || 'attachment' !== get_post_type( $id ) || ! tenkinoko_avatar_status( $id ) || 'inherit' !== get_post_field( 'post_status', $id, 'raw' ) ) {
		throw new RuntimeException( __( '此图片不属于本地头像库。', 'tenkinoko' ) );
	}
	$refs = tenkinoko_avatar_references( array( $id ) )[ $id ];
	$used = $refs['comments'] || $refs['users'] || $refs['guests'] || $refs['slots'];
	if ( 'delete' === $op && ( $used || tenkinoko_avatar_shared( $id ) ) ) {
		throw new RuntimeException( __( '头像仍被引用，不能删除。可停用以保留历史显示。', 'tenkinoko' ) );
	}
	if ( 'disable' === $op && $refs['slots'] ) {
		throw new RuntimeException( __( '请先更换默认或专属头像并保存设置。', 'tenkinoko' ) );
	}
	if ( 'enable' === $op || 'disable' === $op ) {
		$status = 'enable' === $op ? 'enabled' : 'disabled';
		update_post_meta( $id, '_tenkinoko_avatar', $status );
		if ( tenkinoko_avatar_status( $id ) !== $status ) {
			throw new RuntimeException( __( '头像状态未保存。', 'tenkinoko' ) );
		}
		return array();
	}
	if ( 'replace' === $op ) {
		// Never mutate a shared file in place. A configured role switches on explicit Studio save.
		$new = tenkinoko_upload_avatar();
		if ( ! $refs['slots'] ) {
			update_post_meta( $id, '_tenkinoko_avatar', 'disabled' );
		}
		return array( 'replacement' => $new, 'roles' => $refs['slots'] );
	}
	if ( 'delete' === $op ) {
		remove_filter( 'pre_delete_attachment', 'tenkinoko_protect_avatar', 10 );
		try {
			$deleted = wp_delete_attachment( $id, true );
		} finally {
			add_filter( 'pre_delete_attachment', 'tenkinoko_protect_avatar', 10, 2 );
		}
		if ( ! $deleted ) {
			throw new RuntimeException( __( '删除失败，请刷新头像库。', 'tenkinoko' ) );
		}
		return array();
	}
	throw new RuntimeException( __( '未知头像操作。', 'tenkinoko' ) );
}

function tenkinoko_avatar_ajax() {
	if ( ! tenkinoko_avatar_admin() || ! is_string( $_POST['nonce'] ?? null ) || ! check_ajax_referer( 'tk_avatar_library', 'nonce', false ) ) {
		wp_send_json_error( __( '权限不足或登录已过期，请刷新页面。', 'tenkinoko' ), 403 );
	}
	$op = is_string( $_POST['op'] ?? null ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	$id = filter_input( INPUT_POST, 'id', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$page = filter_input( INPUT_POST, 'page', FILTER_VALIDATE_INT ) ?: 1;
	if ( 'delete' === $op && ! current_user_can( 'delete_posts' ) ) {
		wp_send_json_error( __( '没有删除权限。', 'tenkinoko' ), 403 );
	}
	try {
		$result = array();
		if ( 'list' !== $op || ! get_option( 'tenkinoko_avatar_ready' ) ) {
			$result = tenkinoko_avatar_write( static function () use ( $op, $id ) {
				if ( ! tenkinoko_prepare_avatars() ) {
					return array( 'preparing' => true );
				}
				if ( 'list' === $op ) {
					return array();
				}
				return 'upload' === $op ? array( 'uploaded' => tenkinoko_upload_avatar() ) : tenkinoko_avatar_update( $op, $id );
			} );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( $result->get_error_message(), 409 );
			}
			if ( isset( $result['preparing'] ) ) {
				wp_send_json_success( $result );
			}
		}
		if ( 'upload' !== $op ) {
			$result += tenkinoko_avatar_page( 'replace' === $op ? 1 : $page, 'list' === $op && '1' === ( $_POST['picker'] ?? '' ) );
		}
		wp_send_json_success( $result );
	} catch ( RuntimeException $error ) {
		wp_send_json_error( $error->getMessage(), 400 );
	}
}
add_action( 'wp_ajax_tenkinoko_avatars', 'tenkinoko_avatar_ajax' );
