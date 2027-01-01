<?php
/** Browser-scoped guest portraits. The visible number is never a credential. */
defined( 'ABSPATH' ) || exit;

/** Called on first verified use or during local deployment, never during public page rendering. */
function tenkinoko_guest_install() {
	global $wpdb;
	if ( '1' === (string) get_option( 'tenkinoko_guest_schema' ) ) {
		return true;
	}
	$table = $wpdb->prefix . 'tenkinoko_guests';
	$sql   = "CREATE TABLE IF NOT EXISTS $table (
		token_hash binary(64) NOT NULL,
		guest_number mediumint unsigned DEFAULT NULL,
		avatar_id bigint unsigned DEFAULT NULL,
		expires bigint unsigned NOT NULL,
		PRIMARY KEY (token_hash),
		UNIQUE KEY guest_number (guest_number)
	) " . $wpdb->get_charset_collate();
	if ( false === $wpdb->query( $sql ) ) {
		return false;
	}
	$keys = $wpdb->get_col( "SHOW INDEX FROM $table WHERE Non_unique = 0", 4 );
	if ( array_diff( array( 'token_hash', 'guest_number' ), $keys ) ) {
		return false;
	}
	update_option( 'tenkinoko_guest_schema', '1', false );
	return true;
}

final class Tenkinoko_Guest_Identity {
	private $table;
	private $post_id;
	private $token;
	private $digest;
	private $known = false;
	private $number;
	private $avatar;
	private $anonymous;
	private $author;

	public static function cookie_name() {
		return 'tk_guest_' . COOKIEHASH . '_' . get_current_blog_id();
	}

	public static function label( $number ) {
		return sprintf( '过路人 %06d', $number );
	}

	/** Only invoked by the theme's nonce-checked, logged-out comment form. */
	public function prepare( $post_id, $nickname ) {
		global $wpdb;
		$this->table     = $wpdb->prefix . 'tenkinoko_guests';
		$this->post_id   = (int) $post_id;
		$this->anonymous = '' === $nickname;
		$key             = self::cookie_name();
		$token           = $_COOKIE[ $key ] ?? '';
		if ( ! tenkinoko_guest_install() ) {
			tenkinoko_guest_error( __( '暂时无法保存匿名身份，请稍后重试。', 'tenkinoko' ), 503 );
		}
		if ( is_string( $token ) && preg_match( '/^[0-9a-f]{64}$/D', $token ) ) {
			$digest = hash( 'sha256', $token );
			$row    = $wpdb->get_row( $wpdb->prepare(
				"SELECT guest_number, avatar_id FROM $this->table WHERE token_hash=%s AND expires>%d", $digest, time()
			) );
			if ( $row ) {
				$this->token  = $token;
				$this->known  = true;
				$this->number = null === $row->guest_number ? null : (int) $row->guest_number;
				$this->avatar = $row->avatar_id;
			}
		}
		// Do not let an arbitrary client-supplied token create a new identity.
		if ( ! $this->known ) {
			$this->token = bin2hex( random_bytes( 32 ) );
		}
		$this->digest = hash( 'sha256', $this->token );
		if ( preg_match( '/^过路人\s+[0-9]{6}$/uD', $nickname )
			&& ( null === $this->number || self::label( $this->number ) !== $nickname ) ) {
			tenkinoko_guest_error( __( '六位过路人编号由系统分配。请留空昵称或换一个昵称。', 'tenkinoko' ) );
		}
		// Give core the returning author's actual name for duplicate and spam checks.
		$this->author = $this->anonymous ? self::label( $this->number ?? random_int( 0, 999999 ) ) : $nickname;
		add_filter( 'pre_comment_approved', array( $this, 'reserve' ), PHP_INT_MAX, 2 );
		return $this->author;
	}

	/** The database arbitrates number collisions, including concurrent first anonymous posts. */
	private function allocate() {
		global $wpdb;
		if ( ! $this->known ) {
			$ok = $wpdb->insert( $this->table, array( 'token_hash' => $this->digest, 'expires' => time() + YEAR_IN_SECONDS ), array( '%s', '%d' ) );
			if ( ! $ok ) {
				return false;
			}
		}
		if ( ! $this->anonymous || null !== $this->number ) {
			return true;
		}
		for ( $i = 0; $i < 64; $i++ ) {
			$candidate = $i ? random_int( 0, 999999 ) : (int) substr( $this->author, -6 );
			$changed = $wpdb->query( $wpdb->prepare(
				"UPDATE IGNORE $this->table SET guest_number=%d WHERE token_hash=%s AND guest_number IS NULL",
				$candidate, $this->digest
			) );
			if ( false === $changed ) {
				break;
			}
			$assigned = $changed ? $candidate : $wpdb->get_var( $wpdb->prepare(
				"SELECT guest_number FROM $this->table WHERE token_hash=%s", $this->digest
			) );
			if ( null !== $assigned ) {
				$this->number = (int) $assigned;
				return true;
			}
		}
		if ( ! $this->known ) {
			$wpdb->delete( $this->table, array( 'token_hash' => $this->digest ), array( '%s' ) );
		}
		return false;
	}

	public function reserve( $status, $data ) {
		if ( (int) $data['comment_post_ID'] !== $this->post_id || ! empty( $data['user_id'] ) ) {
			return $status;
		}
		remove_filter( 'pre_comment_approved', array( $this, 'reserve' ), PHP_INT_MAX );
		// Core has now rejected duplicates and floods. Keep all moderation decisions.
		if ( ! in_array( $status, array( 0, '0', 1, '1', false, true ), true ) ) {
			return $status;
		}
		if ( ! $this->allocate() ) {
			return new WP_Error( 'tk_guest_unavailable', __( '暂时无法分配匿名身份，请稍后重试。', 'tenkinoko' ), 503 );
		}
		if ( $this->anonymous && self::label( $this->number ) !== $this->author ) {
			add_filter( 'pre_comment_author_name', array( $this, 'correct_number' ), 1 );
		}
		add_action( 'wp_insert_comment', array( $this, 'persist' ), 5, 2 );
		return $status;
	}

	public function correct_number( $name ) {
		remove_filter( 'pre_comment_author_name', array( $this, 'correct_number' ), 1 );
		return $name === wp_slash( $this->author ) ? wp_slash( self::label( $this->number ) ) : $name;
	}

	/** NULL means unassigned. Zero pins the built-in default, including on later comments. */
	public function persist( $id, $comment ) {
		global $wpdb;
		if ( $comment->user_id || (int) $comment->comment_post_ID !== $this->post_id ) {
			return;
		}
		remove_action( 'wp_insert_comment', array( $this, 'persist' ), 5 );
		if ( ! in_array( (string) $comment->comment_approved, array( '0', '1' ), true ) ) {
			return;
		}
		$expires = time() + YEAR_IN_SECONDS;
		if ( null === $this->avatar ) {
			$this->avatar = tenkinoko_avatar_write( function () use ( $comment ) {
				return $this->pin_once( (int) tenkinoko_avatar_binding( 0, $comment ) );
			} );
			if ( is_wp_error( $this->avatar ) ) {
				// No attachment is allocated outside the lock.
				$this->avatar = $this->pin_once( 0 );
			}
		}
		// The guest row now protects the attachment. A returning guest never
		// needs the allocation lock, even when Studio is busy.
		$wpdb->update( $this->table, array( 'expires' => $expires ), array( 'token_hash' => $this->digest ), array( '%d' ), array( '%s' ) );
		add_comment_meta( $id, '_tenkinoko_avatar_id', $this->avatar ?: 'default', true );
		// No personalized markup or visitor cookies on cacheable GET requests.
		setcookie( self::cookie_name(), $this->token, array(
			'expires'  => $expires,
			'path'     => wp_parse_url( site_url( '/wp-comments-post.php' ), PHP_URL_PATH ),
			'secure'   => is_ssl() || 'https' === wp_parse_url( site_url(), PHP_URL_SCHEME ),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
	}

	/** Concurrent first submissions must all use the first successful assignment. */
	private function pin_once( $avatar ) {
		global $wpdb;
		$changed = $wpdb->query( $wpdb->prepare(
			"UPDATE $this->table SET avatar_id=%d WHERE token_hash=%s AND avatar_id IS NULL", $avatar, $this->digest
		) );
		return $changed ? $avatar : $wpdb->get_var( $wpdb->prepare(
			"SELECT avatar_id FROM $this->table WHERE token_hash=%s", $this->digest
		) );
	}
}
