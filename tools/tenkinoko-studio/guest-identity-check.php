<?php
/** Run from the local WordPress tree after installing the guest table. All writes are temporary. */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
require dirname( __DIR__, 2 ) . '/wp-load.php';

function tk_guest_check( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

tk_guest_check( '1' === (string) get_option( 'tenkinoko_guest_schema' ), 'Install the guest schema first.' );
$source = $wpdb->prefix . 'tenkinoko_guests';
$prefix = 'tk_check_' . bin2hex( random_bytes( 6 ) ) . '_';
$table  = $prefix . 'tenkinoko_guests';
tk_guest_check( false !== $wpdb->query( "CREATE TEMPORARY TABLE $table LIKE $source" ), 'Temporary table' );

function tk_guest_fixture( $token, $number, $expires ) {
	global $wpdb, $table;
	return $wpdb->insert( $table, array(
		'token_hash'   => hash( 'sha256', $token ),
		'guest_number' => $number,
		'expires'      => $expires,
	) );
}

function tk_guest_attempt( $token, $nickname = '' ) {
	global $wpdb, $prefix;
	$old = $wpdb->prefix;
	$_COOKIE[ Tenkinoko_Guest_Identity::cookie_name() ] = $token;
	$identity = new Tenkinoko_Guest_Identity();
	try {
		$wpdb->prefix = $prefix;
		$label = $identity->prepare( 1, $nickname );
	} finally {
		$wpdb->prefix = $old;
	}
	return array( $identity, $label );
}

foreach ( array( '000000', '083216', '999999' ) as $digits ) {
	$token = bin2hex( random_bytes( 32 ) );
	tk_guest_check( tk_guest_fixture( $token, (int) $digits, time() + 100 ), 'Seed example' );
	list( $identity, $name ) = tk_guest_attempt( $token );
	tk_guest_check( '过路人 ' . $digits === $name, 'Six digits, including leading zeros' );
	remove_filter( 'pre_comment_approved', array( $identity, 'reserve' ), PHP_INT_MAX );
}

// Occupy the provisional number after selection to exercise a real unique-key collision.
list( $identity, $name ) = tk_guest_attempt( '083216' );
$n = (int) substr( $name, -6 );
if ( ! in_array( $n, array( 0, 83216, 999999 ), true ) ) {
	tk_guest_check( tk_guest_fixture( bin2hex( random_bytes( 32 ) ), $n, time() + 100 ), 'Concurrent reservation' );
}
$data = array( 'comment_post_ID' => 1, 'user_id' => 0 );
tk_guest_check( 0 === $identity->reserve( 0, $data ), 'Preserve pending status' );
$actual = apply_filters( 'pre_comment_author_name', $name );
tk_guest_check( $actual !== $name && preg_match( '/^过路人 [0-9]{6}$/D', $actual ), 'Collision retry' );
tk_guest_check( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE guest_number=%d", (int) substr( $actual, -6 ) ) ) === 1, 'New unique number' );

$token = bin2hex( random_bytes( 32 ) );
tk_guest_check( tk_guest_fixture( $token, null, time() - 10 ), 'Expired cookie fixture' );
$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
list( $expired, $name ) = tk_guest_attempt( $token, '听雨' );
tk_guest_check( '听雨' === $name && 0 === $expired->reserve( 0, $data ), 'Preserve supplied nickname' );
tk_guest_check( $count + 1 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ), 'Expired credential replaced' );
list( $blocked ) = tk_guest_attempt( '' );
tk_guest_check( 'spam' === $blocked->reserve( 'spam', $data ) && $count + 1 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ), 'Spam must not consume numbers' );

// Use an unavailable attachment outside the pool. A disabled or missing file
// must never cause a second draw, even when the comment uses a nickname.
$portrait = 1 + (int) $wpdb->get_var( "SELECT MAX(ID) FROM $wpdb->posts" );
$token    = bin2hex( random_bytes( 32 ) );
tk_guest_check( tk_guest_fixture( $token, null, time() + 100 ), 'Returning guest' );
$digest   = hash( 'sha256', $token );
$comment  = (object) array( 'user_id' => 0, 'comment_post_ID' => 1, 'comment_approved' => '0' );
$captured = null;
// Intercept comment metadata instead of inserting anything into the site's real tables.
add_filter( 'add_comment_metadata', static function ( $check, $id, $key, $value ) use ( &$captured ) {
	if ( '_tenkinoko_avatar_id' === $key ) {
		$captured = $value;
	}
	return true;
}, 10, 4 );
add_filter( 'get_post_metadata', static function ( $value, $id, $key ) use ( $portrait ) {
	return $id === $portrait && '_tenkinoko_avatar' === $key ? 'disabled' : $value;
}, 10, 3 );
// Another submission can win the first assignment between prepare() and persist().
list( $racing ) = tk_guest_attempt( $token, '听雨' );
tk_guest_check( 0 === $racing->reserve( 0, $data ), 'Concurrent submission' );
tk_guest_check( $wpdb->update( $table, array( 'avatar_id' => $portrait ), array( 'token_hash' => $digest ) ), 'Concurrent pin' );
$racing->persist( 1, $comment );
tk_guest_check( $portrait === (int) $captured, 'Use the winning assignment' );
foreach ( array( '听雨', '' ) as $nickname ) {
	list( $returning ) = tk_guest_attempt( $token, $nickname );
	tk_guest_check( 0 === $returning->reserve( 0, $data ), 'Returning guest still moderated' );
	$captured = null;
	$returning->persist( 1, $comment );
	$pin = $wpdb->get_var( $wpdb->prepare( "SELECT avatar_id FROM $table WHERE token_hash=%s", $digest ) );
	tk_guest_check( $portrait === (int) $pin && $portrait === (int) $captured, 'Guest and comment retain the same retired portrait' );
}
$default_token = bin2hex( random_bytes( 32 ) );
tk_guest_check( tk_guest_fixture( $default_token, null, time() + 100 ), 'Default guest' );
tk_guest_check( $wpdb->update( $table, array( 'avatar_id' => 0 ), array( 'token_hash' => hash( 'sha256', $default_token ) ) ), 'Pin default' );
list( $returning ) = tk_guest_attempt( $default_token, '听雨' );
tk_guest_check( 0 === $returning->reserve( 0, $data ), 'Default guest still moderated' );
$returning->persist( 1, $comment );
tk_guest_check( 'default' === $captured, 'A zero pin must not draw from the enabled pool' );
$reader = 1 + (int) $wpdb->get_var( "SELECT MAX(ID) FROM $wpdb->users" );
add_filter( 'get_user_metadata', static function ( $value, $id, $key ) use ( $reader, $portrait ) {
	return $id === $reader && tenkinoko_avatar_binding_key() === $key ? (string) $portrait : $value;
}, 10, 3 );
$comment->user_id = $reader;
tk_guest_check( $portrait === (int) tenkinoko_avatar_binding( $reader, $comment ), 'Registered user retains the same retired portrait' );
require_once get_template_directory() . '/inc/avatar-admin.php';
$original_prefix = $wpdb->prefix;
try {
	$wpdb->prefix = $prefix;
	$refs = tenkinoko_avatar_references( array( $portrait ) );
	tk_guest_check( 1 === $refs[ $portrait ]['guests'], 'Returning guest protects a portrait without comment or account references' );
} finally {
	$wpdb->prefix = $original_prefix;
}
echo "PASS zero padding, database collision retry, expiry, nickname, spam, moderation and avatar continuity.\n";
