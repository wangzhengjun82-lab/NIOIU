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
echo "PASS zero padding, database collision retry, expiry, nickname, spam and moderation.\n";
