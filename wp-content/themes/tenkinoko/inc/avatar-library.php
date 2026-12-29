<?php
/** Dedicated portraits remain local WordPress attachments. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_avatar_admin() {
	return current_user_can( 'manage_options' ) && current_user_can( 'edit_theme_options' ) && current_user_can( 'upload_files' );
}

/** Serialize assignment and library writes so a deletion cannot slip between choosing and pinning. */
function tenkinoko_avatar_write( $action ) {
	global $wpdb;
	$lock = 'tk-portraits-' . md5( DB_NAME . $wpdb->prefix );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
		return new WP_Error( 'avatar_busy', __( '头像库正忙，请稍后重试。', 'tenkinoko' ) );
	}
	try {
		return $action();
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
}

/** Scope the exclusion to queries that could return attachments, including REST and wp.media. */
function tenkinoko_hide_portraits( $query ) {
	$types = (array) $query->get( 'post_type' );
	if ( ! $query->is_attachment() && ! array_intersect( array( 'attachment', 'any' ), $types ) ) {
		return;
	}
	$before = $query->get( 'meta_query' );
	$filter = array( array( 'key' => '_tenkinoko_avatar', 'compare' => 'NOT EXISTS' ) );
	if ( $before ) {
		$filter[] = $before;
	}
	$query->set( 'meta_query', $filter );
}
add_action( 'pre_get_posts', 'tenkinoko_hide_portraits', 99 );

add_filter( 'wp_count_attachments', static function ( $counts ) {
	global $wpdb;
	$counts = clone $counts;
	$rows = $wpdb->get_results( "SELECT p.post_mime_type AS mime, COUNT(*) AS n FROM $wpdb->posts p
		INNER JOIN $wpdb->postmeta m ON m.post_id=p.ID WHERE m.meta_key='_tenkinoko_avatar'
		AND p.post_type='attachment' AND p.post_status!='trash' GROUP BY p.post_mime_type" );
	foreach ( $rows as $row ) {
		if ( isset( $counts->{$row->mime} ) ) {
			$counts->{$row->mime} = max( 0, $counts->{$row->mime} - $row->n );
		}
	}
	return $counts;
} );

add_filter( 'rest_pre_dispatch', static function ( $result, $server, $request ) {
	if ( preg_match( '~^/wp/v2/media/(\d+)(?:/|$)~', $request->get_route(), $match ) && tenkinoko_avatar_status( (int) $match[1] ) ) {
		return new WP_Error( 'rest_post_invalid_id', __( '找不到媒体。', 'tenkinoko' ), array( 'status' => 404 ) );
	}
	return $result;
}, 10, 3 );

add_filter( 'wp_prepare_attachment_for_js', static function ( $response, $attachment ) {
	return tenkinoko_avatar_status( $attachment->ID ) ? false : $response;
}, 10, 2 );

/** Block direct core editing and destructive actions outside the checked library operation. */
add_filter( 'map_meta_cap', static function ( $caps, $cap, $user_id, $args ) {
	if ( in_array( $cap, array( 'edit_post', 'delete_post' ), true ) && ! empty( $args[0] )
		&& 'attachment' === get_post_type( $args[0] ) && tenkinoko_avatar_status( $args[0] ) ) {
		return array( 'do_not_allow' );
	}
	return $caps;
}, 10, 4 );

function tenkinoko_protect_avatar( $delete, $post ) {
	return 'attachment' === $post->post_type && tenkinoko_avatar_status( $post->ID ) ? false : $delete;
}
add_filter( 'pre_delete_attachment', 'tenkinoko_protect_avatar', 10, 2 );
add_filter( 'pre_trash_post', 'tenkinoko_protect_avatar', 10, 2 );
