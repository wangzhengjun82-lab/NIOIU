<?php
/**
 * Local, cacheable portraits for the front end and Studio.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_avatar_catalog() {
	static $catalog;
	if ( ! isset( $catalog ) ) {
		$file    = get_theme_file_path( 'assets/images/avatars/catalog.php' );
		$catalog = is_readable( $file ) ? require $file : array();
	}
	return $catalog;
}

function tenkinoko_avatar_file( $slug = 'default' ) {
	$path = 'assets/images/avatars/' . $slug . '.webp';
	return is_readable( get_theme_file_path( $path ) ) ? get_theme_file_uri( $path ) : '';
}

function tenkinoko_avatar_local_url( $url ) {
	if ( ! is_string( $url ) || ! $url ) {
		return false;
	}
	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		return true;
	}
	$host = wp_parse_url( $url, PHP_URL_HOST );
	return $host && in_array( $host, array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( site_url(), PHP_URL_HOST ) ), true );
}

/** Use only validated local attachments. Reuse a thumbnail for both 44 and 88 px. */
function tenkinoko_avatar_media( $id ) {
	static $urls = array();
	if ( ! $id ) {
		return '';
	}
	if ( ! isset( $urls[ $id ] ) ) {
		$urls[ $id ] = '';
		$file        = tenkinoko_studio_media( $id, 'image' );
		if ( $file ) {
			$url = wp_get_attachment_image_url( $id, 'thumbnail' ) ?: $file['url'];
			if ( tenkinoko_avatar_local_url( $url ) ) {
				$urls[ $id ] = $url;
			}
		}
	}
	return $urls[ $id ];
}

function tenkinoko_avatar_default() {
	$custom = tenkinoko_avatar_media( tenkinoko_changes()['avatar_default'] ?? 0 );
	return $custom ?: ( tenkinoko_avatar_file() ?: get_theme_file_uri( 'assets/images/interior/daybreak.svg' ) );
}

/** Only the three existing avatar slots may point to dedicated portraits. */
function tenkinoko_avatar_slots() {
	return array( 'avatar_default', 'avatar_owner', 'avatar_author' );
}

function tenkinoko_avatar_status( $id ) {
	return (string) get_post_meta( $id, '_tenkinoko_avatar', true );
}

function tenkinoko_avatar_valid_slot( $key, $id ) {
	$status = tenkinoko_avatar_status( $id );
	if ( ! in_array( $key, tenkinoko_avatar_slots(), true ) ) {
		return '' === $status;
	}
	// A pre-existing image shared with a post stays in the normal media library.
	$existing = tenkinoko_stored_studio()['values'][ $key ] ?? 0;
	return ( 'enabled' === $status || ( '' === $status && $existing === $id ) ) && tenkinoko_avatar_media( $id );
}

/** Reproduce the old choice only while pinning historical identities. */
function tenkinoko_avatar_legacy( $identity, $settings ) {
	$seed = hash_hmac( 'sha256', $identity, wp_salt( 'auth' ), true );
	$best = '';
	$slug = '';
	foreach ( tenkinoko_avatar_catalog() as $series => $group ) {
		if ( ! ( $settings[ 'avatar_pack_' . $series ] ?? true ) ) {
			continue;
		}
		foreach ( $group['portraits'] as $id => $name ) {
			$candidate = $series . '/' . $id;
			$score     = hash( 'sha256', $seed . $candidate );
			if ( strcmp( $score, $best ) > 0 ) {
				$best = $score;
				$slug = $candidate;
			}
		}
	}
	return $slug;
}

function tenkinoko_avatar_role( $user_id, $settings ) {
	if ( ! $user_id || ( empty( $settings['avatar_owner'] ) && empty( $settings['avatar_author'] ) ) ) {
		return 0;
	}
	$user = get_userdata( $user_id );
	foreach ( array( 'avatar_owner' => 'manage_options', 'avatar_author' => 'publish_posts' ) as $key => $cap ) {
		if ( $user && ! empty( $settings[ $key ] ) && user_can( $user, $cap ) && tenkinoko_avatar_media( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}
	}
	return 0;
}

function tenkinoko_avatar_binding_key() {
	return '_tenkinoko_avatar_' . get_current_blog_id();
}

/** Numeric IDs are stable even when new uploads change the available pool. */
function tenkinoko_avatar_binding( $user_id, $comment, $legacy = false ) {
	global $wpdb;
	$settings = tenkinoko_changes();
	$default  = ! empty( $settings['avatar_default'] ) ? $settings['avatar_default'] : 'default';
	$role     = tenkinoko_avatar_role( $user_id, $settings );
	if ( $role ) {
		return $role;
	}
	if ( ! $legacy && $user_id && $comment ) {
		$pin = get_user_meta( $user_id, tenkinoko_avatar_binding_key(), true );
		// The enabled pool applies only to new identities. Keep retired and legacy pins.
		if ( $pin ) {
			return $pin;
		}
	}
	if ( ! ( $settings['avatar_library'] ?? true ) ) {
		return $default;
	}
	if ( $legacy ) {
		$identity = 'user:' . $user_id;
		if ( ! $user_id && $comment ) {
			$email    = strtolower( trim( $comment->comment_author_email ) );
			$identity = $email ? 'guest:' . $email : 'comment:' . $comment->comment_ID;
		}
		return tenkinoko_avatar_legacy( $identity, tenkinoko_stored_studio()['values'] ) ?: $default;
	}
	// Allocation happens once on insertion, never on every comment render.
	$pool = "FROM $wpdb->posts p INNER JOIN $wpdb->postmeta m ON p.ID=m.post_id
		WHERE p.post_type='attachment' AND p.post_status='inherit' AND m.meta_key='_tenkinoko_avatar' AND m.meta_value='enabled'";
	// A dedicated owner/author portrait should not identify an unrelated visitor.
	$reserved = array_diff( array_filter( array( $settings['avatar_owner'] ?? 0, $settings['avatar_author'] ?? 0 ) ), array( $default ) );
	if ( $reserved ) {
		$pool .= ' AND p.ID NOT IN (' . implode( ',', array_map( 'absint', $reserved ) ) . ')';
	}
	$count = (int) $wpdb->get_var( "SELECT COUNT(*) $pool" );
	if ( ! $count ) {
		return $default;
	}
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT p.ID $pool ORDER BY p.ID LIMIT 1 OFFSET %d", wp_rand( 0, $count - 1 ) ) );
	return $id ? (int) $id : $default;
}

function tenkinoko_avatar_pin_comment( $id, $comment ) {
	if ( ! is_avatar_comment_type( $comment->comment_type ) || ! get_option( 'tenkinoko_avatar_ready' )
		|| metadata_exists( 'comment', $id, '_tenkinoko_avatar_id' ) ) {
		return;
	}
	$result = tenkinoko_avatar_write( static function () use ( $id, $comment ) {
		$user_id = (int) $comment->user_id;
		$pin     = tenkinoko_avatar_binding( $user_id, $comment );
		// An existing account joining this site may have missed its user_register hook.
		if ( $user_id && ! metadata_exists( 'user', $user_id, tenkinoko_avatar_binding_key() ) ) {
			add_user_meta( $user_id, tenkinoko_avatar_binding_key(), $pin, true );
		}
		return add_comment_meta( $id, '_tenkinoko_avatar_id', $pin, true );
	} );
	if ( is_wp_error( $result ) ) {
		// A busy allocator must not replace a registered user's existing portrait.
		$pin = $comment->user_id ? get_user_meta( $comment->user_id, tenkinoko_avatar_binding_key(), true ) : '';
		add_comment_meta( $id, '_tenkinoko_avatar_id', $pin ?: 'default', true );
	}
}
add_action( 'wp_insert_comment', 'tenkinoko_avatar_pin_comment', 10, 2 );

function tenkinoko_avatar_pin_user( $id ) {
	if ( get_option( 'tenkinoko_avatar_ready' ) ) {
		$result = tenkinoko_avatar_write( static function () use ( $id ) {
			return add_user_meta( $id, tenkinoko_avatar_binding_key(), tenkinoko_avatar_binding( $id, null ), true );
		} );
		if ( is_wp_error( $result ) ) {
			add_user_meta( $id, tenkinoko_avatar_binding_key(), 'default', true );
		}
	}
}
add_action( 'user_register', 'tenkinoko_avatar_pin_user' );

function tenkinoko_avatar_resolve( $subject ) {
	$comment = $subject instanceof WP_Comment ? $subject : null;
	if ( $comment ) {
		$pin     = get_comment_meta( $comment->comment_ID, '_tenkinoko_avatar_id', true );
		$user_id = (int) $comment->user_id;
	} else {
		$user_id = $subject instanceof WP_User ? $subject->ID : ( $subject instanceof WP_Post ? (int) $subject->post_author : 0 );
		if ( is_numeric( $subject ) ) {
			$user_id = absint( $subject );
		}
		if ( ! $user_id ) {
			return '';
		}
		$pin = tenkinoko_avatar_role( $user_id, tenkinoko_changes() ) ?: get_user_meta( $user_id, tenkinoko_avatar_binding_key(), true );
	}
	if ( ! $pin && ! get_option( 'tenkinoko_avatar_ready' ) ) {
		$pin = tenkinoko_avatar_binding( $user_id, $comment, true );
	}
	if ( is_numeric( $pin ) ) {
		return tenkinoko_avatar_media( (int) $pin );
	}
	if ( 'default' === $pin || ( is_string( $pin ) && preg_match( '~^[a-z0-9-]+/[a-z0-9-]+$~D', $pin ) ) ) {
		return tenkinoko_avatar_file( $pin );
	}
	return '';
}


function tenkinoko_avatar_data( $args, $subject ) {
	if ( is_object( $subject ) && isset( $subject->comment_ID ) ) {
		$subject = get_comment( $subject );
		if ( ! $subject || ! is_avatar_comment_type( get_comment_type( $subject ) ) ) {
			$args['url'] = false;
			return $args;
		}
	}
	// Respect a local provider or an explicit suppression by another plugin.
	if ( isset( $args['url'] ) && ( ! $args['url'] || tenkinoko_avatar_local_url( $args['url'] ) ) ) {
		return $args;
	}
	$url = $args['force_default'] ? '' : tenkinoko_avatar_resolve( $subject );
	$args['found_avatar'] = (bool) $url;
	$args['url'] = $url ?: tenkinoko_avatar_default();
	return $args;
}

function tenkinoko_avatar_hints( $urls, $relation ) {
	if ( ! in_array( $relation, array( 'preconnect', 'dns-prefetch' ), true ) ) {
		return $urls;
	}
	return array_filter( $urls, static function ( $item ) {
		$url  = is_array( $item ) ? ( $item['href'] ?? '' ) : $item;
		$host = wp_parse_url( $url, PHP_URL_HOST ) ?: $url;
		return ! preg_match( '/(^|\.)gravatar\.(com|net)\.?$/i', $host );
	} );
}

function tenkinoko_register_avatars() {
	add_filter( 'pre_get_avatar_data', 'tenkinoko_avatar_data', 99, 2 );
	add_filter( 'wp_resource_hints', 'tenkinoko_avatar_hints', 99, 2 );
}
tenkinoko_register_avatars();
require_once __DIR__ . '/avatar-library.php';
