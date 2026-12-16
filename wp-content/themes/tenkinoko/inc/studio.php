<?php
/**
 * Versioned, site-local theme preferences. Only differences are persisted.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

const TENKINOKO_STUDIO_VERSION = 3;

function tenkinoko_studio_schema() {
	require_once __DIR__ . '/studio-schema.php';
	return tenkinoko_build_studio_schema();
}

/** Defaults needed by the original templates. A stock visit needs no editor schema. */
function tenkinoko_template_defaults() {
	static $defaults;
	if ( ! isset( $defaults ) ) {
		$defaults = array(
			'motion'         => true,
			'page_on'        => true,
			'rain'           => true,
			'morning'        => 6,
			'evening'        => 18,
			'per_page'       => 10,
			'excerpt'        => 28,
			'cover'          => true,
			'minutes'        => true,
			'speed'          => 350,
			'enter'          => __( '浏览文章', 'tenkinoko' ),
			'caption'        => __( '最新动态', 'tenkinoko' ),
			'search_title'   => __( '站内搜索', 'tenkinoko' ),
			'lost_title'     => __( '雨水淹没了这条路。', 'tenkinoko' ),
			'lost_note'      => __( '找不到这个页面。试试搜索，或回到首页。', 'tenkinoko' ),
			'description'    => '',
			'alt'            => '',
		);
		foreach ( array( 'desk_', 'phone_' ) as $p ) {
			$defaults[ $p . 'background' ] = 0;
			$defaults[ $p . 'show_quote' ] = true;
			$defaults[ $p . 'title' ]      = __( "此刻，\n{weather}。", 'tenkinoko' );
			$defaults[ $p . 'sun_text' ]   = __( '天晴了', 'tenkinoko' );
			$defaults[ $p . 'rain_text' ]  = __( '下雨了', 'tenkinoko' );
		}
	}
	return $defaults;
}

function tenkinoko_defaults() {
	static $defaults;
	if ( ! isset( $defaults ) ) {
		$defaults = array_map( static function ( $field ) {
			return $field['default'];
		}, tenkinoko_studio_schema()['fields'] );
	}
	return $defaults;
}

function tenkinoko_studio_error( $field ) {
	/* translators: %s: setting name */
	return new WP_Error( 'invalid_setting', sprintf( __( '请检查设置项「%s」。', 'tenkinoko' ), $field ) );
}

/** Accept a single local WOFF2 face with a consistent header and bounded size. */
function tenkinoko_is_font( $path ) {
	if ( ! is_file( $path ) || ! is_readable( $path ) || filesize( $path ) < 49 || filesize( $path ) > 12 * MB_IN_BYTES ) {
		return false;
	}
	$head = unpack( 'a4magic/a4flavor/Nlength/ntables/nreserved/Nexpanded/Ncompressed', file_get_contents( $path, false, null, 0, 24 ) );
	return 'wOF2' === $head['magic'] && in_array( $head['flavor'], array( 'OTTO', "\x00\x01\x00\x00" ), true )
		&& filesize( $path ) === $head['length'] && ! $head['reserved'] && $head['tables'] > 0
		&& $head['expanded'] > 0 && $head['expanded'] <= 64 * MB_IN_BYTES
		&& $head['compressed'] > 0 && $head['compressed'] <= $head['length'] - 48;
}

/** Validate referenced files as well as their database metadata. */
function tenkinoko_studio_media( $id, $type ) {
	static $cache = array();
	$key = $type . $id;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$cache[ $key ] = false;
	if ( ! $id || 'attachment' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'inherit' ), true ) ) {
		return false;
	}
	$path = realpath( (string) get_attached_file( $id ) );
	$root = realpath( wp_get_upload_dir()['basedir'] );
	$url  = esc_url_raw( wp_get_attachment_url( $id ), array( 'http', 'https' ) );
	if ( ! $path || ! $root || 0 !== strpos( $path, $root . DIRECTORY_SEPARATOR ) || ! is_readable( $path ) || ! $url ) {
		return false;
	}
	$mime = get_post_mime_type( $id );
	if ( 'font' === $type ) {
		if ( 'font/woff2' !== $mime || 'woff2' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) || ! tenkinoko_is_font( $path ) ) {
			return false;
		}
	} elseif ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif' ), true ) || wp_get_image_mime( $path ) !== $mime ) {
		return false;
	}
	$cache[ $key ] = array( 'url' => $url, 'name' => wp_basename( $path ) );
	return $cache[ $key ];
}

/** Only current fields may cross the legacy import boundary. */
function tenkinoko_migrate_studio( $config ) {
	if ( ! is_array( $config ) || ! is_array( $config['values'] ?? null ) ) {
		return tenkinoko_studio_error( __( '配置格式', 'tenkinoko' ) );
	}
	$version = $config['version'] ?? null;
	$values  = $config['values'];
	if ( TENKINOKO_STUDIO_VERSION === $version ) {
		return $values;
	}
	if ( ! in_array( $version, array( 1, 2 ), true ) ) {
		return tenkinoko_studio_error( __( '配置版本', 'tenkinoko' ) );
	}
	if ( 1 === $version ) {
		foreach ( array( 'background_id' => 'background', 'headline' => 'title' ) as $old => $suffix ) {
			if ( array_key_exists( $old, $values ) ) {
				$values[ 'desk_' . $suffix ]  = $values[ $old ];
				$values[ 'phone_' . $suffix ] = $values[ $old ];
				unset( $values[ $old ] );
			}
		}
		if ( array_key_exists( 'primary_color', $values ) ) {
			$values['color_primary'] = $values['primary_color'];
			unset( $values['primary_color'] );
		}
	}
	$fields = tenkinoko_studio_schema()['fields'];
	$values = array_intersect_key( $values, $fields );
	foreach ( $values as $key => $value ) {
		if ( str_ends_with( $key, '_family' ) && is_string( $value ) && ! isset( $fields[ $key ]['choices'][ $value ] ) ) {
			unset( $values[ $key ] );
		}
	}
	return $values;
}

function tenkinoko_validate_studio( $input, $strict = true ) {
	$fields = tenkinoko_studio_schema()['fields'];
	if ( ! is_array( $input ) || ( $strict && array_diff_key( $input, $fields ) ) ) {
		return tenkinoko_studio_error( __( '未知字段', 'tenkinoko' ) );
	}
	$out = array();
	foreach ( array_intersect_key( $input, $fields ) as $key => $value ) {
		$f = $fields[ $key ];
		switch ( $f['type'] ) {
			case 'toggle':
				$valid = is_bool( $value );
				break;
			case 'select':
				$valid = is_string( $value ) && isset( $f['choices'][ $value ] );
				break;
			case 'range':
				$valid = ( is_int( $value ) || is_float( $value ) ) && is_finite( $value )
					&& $value >= $f['min'] && $value <= $f['max'];
				if ( $valid ) {
					$steps = ( $value - $f['min'] ) / $f['step'];
					$valid = abs( $steps - round( $steps ) ) < .00001;
					if ( $value && preg_match( '/_(size|height|weight)$/', $key, $match ) ) {
						$valid = $valid && $value >= array( 'size' => 10, 'height' => .8, 'weight' => 100 )[ $match[1] ];
					}
					$value = is_int( $f['step'] ) ? (int) $value : round( $value, 3 );
				}
				break;
			case 'color':
				$valid = is_string( $value ) && 7 === strlen( $value ) && sanitize_hex_color( $value );
				if ( $valid ) {
					$value = strtolower( $value );
				}
				break;
			case 'image':
			case 'font':
				// Public requests resolve files only in the component consuming them.
				$valid = is_int( $value ) && $value >= 0
					&& ( ! $value || ( ! $strict && ! is_admin() ) || tenkinoko_studio_media( $value, $f['type'] ) );
				break;
			default:
				$valid = is_string( $value ) && mb_strlen( $value ) <= ( 'text' === $f['type'] ? 120 : 600 );
				if ( $valid ) {
					$value = 'text' === $f['type'] ? sanitize_text_field( $value ) : sanitize_textarea_field( $value );
					$valid = '' !== $value || '' === $f['default'];
				}
		}
		if ( ! $valid && $strict ) {
			return tenkinoko_studio_error( $key . ' · ' . $f['label'] );
		}
		if ( $valid && $value !== $f['default'] && ! ( 'range' === $f['type'] && (float) $value === (float) $f['default'] ) ) {
			$out[ $key ] = $value;
		}
	}
	$all = $out + tenkinoko_defaults();
	if ( $all['morning'] >= $all['evening'] ) {
		if ( $strict ) {
			return tenkinoko_studio_error( __( '晴天开始时间应早于雨天', 'tenkinoko' ) );
		}
		unset( $out['morning'], $out['evening'] );
	}
	foreach ( $out as $key => $value ) {
		if ( 'upload' === $value && str_ends_with( $key, '_family' ) && empty( $out[ str_replace( '_family', '_file', $key ) ] ) ) {
			if ( $strict ) {
				return tenkinoko_studio_error( $key . ' · ' . __( '请先上传 WOFF2', 'tenkinoko' ) );
			}
			unset( $out[ $key ] );
		}
	}
	return $out;
}

function tenkinoko_stored_studio() {
	return get_option( 'tenkinoko_studio', array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => array() ) );
}

function tenkinoko_changes() {
	static $changes;
	if ( ! isset( $changes ) ) {
		$data    = tenkinoko_migrate_studio( tenkinoko_stored_studio() );
		$changes = is_wp_error( $data ) || ! $data ? array() : tenkinoko_validate_studio( $data, false );
	}
	return $changes;
}

function tenkinoko_setting( $key ) {
	return tenkinoko_changes()[ $key ] ?? tenkinoko_template_defaults()[ $key ] ?? tenkinoko_defaults()[ $key ];
}

function tenkinoko_studio_preview() {
	return defined( 'TENKINOKO_STUDIO_PREVIEW' ) && TENKINOKO_STUDIO_PREVIEW;
}

/** A draft is a single, authenticated front-end POST. No transient, cookie or public URL. */
function tenkinoko_preview_request() {
	if ( is_admin() || ! isset( $_POST['tk_draft'] ) ) {
		return;
	}
	nocache_headers();
	if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['tk_nonce'] ) || ! is_string( $_POST['tk_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tk_nonce'] ) ), 'tk_studio' ) ) {
		wp_die( esc_html__( '预览授权已过期。', 'tenkinoko' ), '', array( 'response' => 403 ) );
	}
	$json = is_string( $_POST['tk_draft'] ) ? wp_unslash( $_POST['tk_draft'] ) : '';
	$data = tenkinoko_validate_studio( strlen( $json ) <= 65536 ? json_decode( $json, true, 5 ) : null );
	if ( is_wp_error( $data ) ) {
		wp_die( esc_html( $data->get_error_message() ), '', array( 'response' => 400 ) );
	}
	define( 'TENKINOKO_STUDIO_PREVIEW', true );
	if ( isset( $_POST['tk_weather'] ) && in_array( $_POST['tk_weather'], array( 'sun', 'rain' ), true ) ) {
		define( 'TENKINOKO_PREVIEW_WEATHER', sanitize_key( wp_unslash( $_POST['tk_weather'] ) ) );
	}
	add_filter( 'pre_option_tenkinoko_studio', static function () use ( $data ) {
		return array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => $data );
	} );
	add_filter( 'redirect_canonical', '__return_false' );
	// The 404 template is a valid preview document, even though its public URL is missing.
	add_action( 'template_redirect', static function () {
		if ( is_404() ) {
			status_header( 200 );
		}
	} );
	show_admin_bar( false );
	add_action( 'wp_head', static function () {
		echo '<meta name="tk-preview" content="ready">';
	} );
}
add_action( 'init', 'tenkinoko_preview_request', 1 );

/** Seed an autoloaded record on activation and when upgrading an active theme. */
function tenkinoko_studio_install() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$stored = get_option( 'tenkinoko_studio' );
	if ( false === $stored ) {
		add_option( 'tenkinoko_studio', array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => array() ), '', true );
		return;
	}
	if ( ! is_array( $stored ) || ! in_array( $stored['version'] ?? null, array( 1, 2 ), true ) ) {
		return;
	}
	$values = tenkinoko_migrate_studio( $stored );
	if ( ! is_wp_error( $values ) ) {
		// Preserve valid preferences. Never delete the attachments they referenced.
		$values = tenkinoko_validate_studio( $values, false );
		update_option( 'tenkinoko_studio', array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => $values ), true );
	}
}
add_action( 'after_switch_theme', 'tenkinoko_studio_install' );

if ( is_admin() ) {
	add_action( 'admin_init', 'tenkinoko_studio_install' );
	require_once __DIR__ . '/studio-admin.php';
} else {
	require_once __DIR__ . '/studio-render.php';
}
