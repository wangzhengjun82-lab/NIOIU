<?php
/**
 * Versioned, site-local theme preferences. Only differences are persisted.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

const TENKINOKO_STUDIO_VERSION = 12;
const TENKINOKO_PHONE_SCENE = '(max-width:600px) and (orientation:portrait)';
const TENKINOKO_IMAGE_TYPES    = array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif' );
const TENKINOKO_DEFAULT_IMAGE  = 'assets/images/weather/sunny.webp';

function tenkinoko_weather_labels() {
	return array( 'sunny' => __( '晴天', 'tenkinoko' ), 'rainy' => __( '雨天', 'tenkinoko' ), 'cloudy' => __( '阴天', 'tenkinoko' ), 'snowy' => __( '雪天', 'tenkinoko' ) );
}

// Sunny keeps the original media and focus keys, including in exported files.
function tenkinoko_scene_prefix( $device, $mode ) {
	return $device . '_' . ( 'sunny' === $mode ? '' : $mode . '_' );
}

function tenkinoko_scene_stock( $mode, $device ) {
	return get_theme_file_uri( 'assets/images/weather/' . $mode . ( 'phone' === $device ? '-phone' : '' ) . '.webp' );
}

/** Share the same defaults between Studio and the schema-free front end. */
function tenkinoko_particle_settings( $values = array() ) {
	$settings = array(
		'rain'  => array( 'count' => 45, 'speed' => 100, 'scale' => 100, 'opacity' => 38, 'wind' => -25, 'mobile' => 55 ),
		'snowy' => array( 'count' => 32, 'speed' => 100, 'scale' => 100, 'opacity' => 60, 'wind' => 5, 'mobile' => 55 ),
	);
	foreach ( $settings as $mode => $params ) {
		foreach ( $params as $name => $default ) {
			$settings[ $mode ][ $name ] = $values[ "particle_{$mode}_{$name}" ] ?? $default;
		}
	}
	return $settings;
}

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
			'particle_adaptive' => true,
			'particle_home_enabled' => true,
			'particle_home_intensity' => 100,
			'particle_news_enabled' => false,
			'particle_news_intensity' => 55,
			'particle_post_enabled' => false,
			'particle_post_intensity' => 30,
			'weather_mode'   => 'fixed',
			'weather_default' => 'sunny',
			'weather_lock'    => 'off',
			'weather_smart_snow' => false,
			'weather_schedule_snow' => false,
			'holidays_enabled' => false,
			'christmas_enabled' => false,
			'spring_enabled' => false,
			'birthday_enabled' => false,
			'anniversary_enabled' => false,
			'weather_schedule' => array(
				array( 'start' => '06:00', 'end' => '16:00', 'weather' => 'sunny' ),
				array( 'start' => '16:00', 'end' => '19:00', 'weather' => 'cloudy' ),
				array( 'start' => '19:00', 'end' => '06:00', 'weather' => 'rainy' ),
			),
			'weather_event'  => false,
			'weather_manual' => true,
			'weather_quality' => 'auto',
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
		foreach ( array( 'desk', 'phone' ) as $device ) {
			$p = $device . '_';
			foreach ( array_keys( tenkinoko_weather_labels() ) as $mode ) {
				$defaults[ tenkinoko_scene_prefix( $device, $mode ) . 'background' ] = 0;
			}
			$defaults[ $p . 'show_quote' ] = true;
			$defaults[ $p . 'title' ]      = __( "此刻，\n{weather}。", 'tenkinoko' );
			$defaults[ $p . 'sun_text' ]   = __( '天晴了', 'tenkinoko' );
			$defaults[ $p . 'rain_text' ]  = __( '下雨了', 'tenkinoko' );
			$defaults[ $p . 'cloudy_text' ] = __( '天阴了', 'tenkinoko' );
			$defaults[ $p . 'snowy_text' ]  = __( '下雪了', 'tenkinoko' );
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
	} elseif ( ! in_array( $mime, TENKINOKO_IMAGE_TYPES, true ) || wp_get_image_mime( $path ) !== $mime ) {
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
	if ( is_int( $version ) && $version < 12 ) {
		foreach ( array_keys( tenkinoko_avatar_catalog() ) as $series ) {
			unset( $values[ 'avatar_pack_' . $series ] );
		}
	}
	if ( is_int( $version ) && $version <= 10 ) {
		// Interior colours now follow the existing weather state automatically.
		unset( $values['weather_light'] );
	}
	if ( 8 === $version ) {
		// Spring now owns its artwork and animation without a weather override.
		unset( $values['spring_weather'], $values['spring_count'] );
		return $values;
	}
	if ( in_array( $version, array( TENKINOKO_STUDIO_VERSION, 11, 10, 9, 7, 6 ), true ) ) {
		return $values;
	}
	// Prior focus overrides applied to all four pictures. Split them in memory
	// so the first edit to any one of the four cannot move the other three.
	foreach ( array( 'desk', 'phone' ) as $device ) {
		foreach ( array( 'focus_x', 'focus_y' ) as $key ) {
			if ( isset( $values[ $device . '_' . $key ] ) ) {
				foreach ( array( 'rainy', 'cloudy', 'snowy' ) as $mode ) {
					$values[ tenkinoko_scene_prefix( $device, $mode ) . $key ] ??= $values[ $device . '_' . $key ];
				}
			}
		}
	}
	if ( 5 === $version ) {
		return $values;
	}
	if ( ! in_array( $version, array( 1, 2, 3, 4 ), true ) ) {
		return tenkinoko_studio_error( __( '配置版本', 'tenkinoko' ) );
	}
	// Keep the previous base policy. A custom daylight pair becomes an editable
	// schedule, without silently changing the running mode or enabling extra pages.
	if ( isset( $values['morning'] ) || isset( $values['evening'] ) ) {
		$start = $values['morning'] ?? 6;
		$end   = $values['evening'] ?? 18;
		if ( is_int( $start ) && is_int( $end ) && 0 <= $start && $start < $end && $end <= 23 ) {
			$start = sprintf( '%02d:00', $start );
			$end   = sprintf( '%02d:00', $end );
			$values['weather_schedule'] = array(
				array( 'start' => $start, 'end' => $end, 'weather' => 'sunny' ),
				array( 'start' => $end, 'end' => $start, 'weather' => 'rainy' ),
			);
		}
	}
	unset( $values['morning'], $values['evening'] );
	if ( in_array( $values['weather_mode'] ?? '', array( 'snow', 'auto' ), true ) ) {
		$values['weather_smart_snow'] = true;
		$values['weather_mode']       = 'auto' === $values['weather_mode'] ? 'live' : 'fixed';
	}
	if ( in_array( $values['weather_default'] ?? '', array( 'sun', 'rain' ), true ) ) {
		$values['weather_default'] = 'sun' === $values['weather_default'] ? 'sunny' : 'rainy';
	}
	if ( 4 === $version ) {
		return $values;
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
	// The new rain artwork supplies its own grade. Keep explicitly chosen veil colours.
	foreach ( array( 'desk_', 'phone_' ) as $p ) {
		unset( $values[ $p . 'rain_brightness' ], $values[ $p . 'rain_saturation' ] );
		$tint = $values[ $p . 'rain_tint' ] ?? '#18577e';
		if ( '#18577e' === $tint && in_array( $values[ $p . 'rain_opacity' ] ?? null, array( 27, 27.0 ), true ) ) {
			unset( $values[ $p . 'rain_opacity' ] );
		} elseif ( '#18577e' !== $tint && ! isset( $values[ $p . 'rain_opacity' ] ) ) {
			$values[ $p . 'rain_opacity' ] = 27;
		}
	}
	if ( 3 === $version ) {
		return $values;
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

/** Split wrapping ranges at midnight, then reject intersections. End points are exclusive. */
function tenkinoko_valid_schedule( $rows ) {
	if ( ! is_array( $rows ) || array_values( $rows ) !== $rows || count( $rows ) > 1440 ) {
		return false;
	}
	$labels = tenkinoko_weather_labels();
	$parts  = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) || 3 !== count( $row ) || ! is_string( $row['weather'] ?? null ) || ! isset( $labels[ $row['weather'] ] ) ) {
			return false;
		}
		foreach ( array( 'start', 'end' ) as $key ) {
			if ( ! is_string( $row[ $key ] ?? null ) || ! preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $row[ $key ] ) ) {
				return false;
			}
		}
		$start = $row['start'];
		$end   = $row['end'];
		if ( $start === $end ) {
			return false;
		}
		$parts[] = array( $start, $end > $start ? $end : '24:00' );
		if ( $start > $end && '00:00' !== $end ) {
			$parts[] = array( '00:00', $end );
		}
	}
	sort( $parts );
	$cursor = '00:00';
	foreach ( $parts as list( $start, $end ) ) {
		if ( $start < $cursor ) {
			return false;
		}
		$cursor = $end;
	}
	return true;
}

function tenkinoko_valid_monthday( $value, $lunar ) {
	if ( ! is_string( $value ) || ! preg_match( '/^([0-9]{2})-([0-9]{2})$/D', $value, $parts ) ) {
		return false;
	}
	$month = (int) $parts[1];
	$day   = (int) $parts[2];
	return $lunar ? ( $month >= 1 && $month <= 12 && $day >= 1 && $day <= 30 ) : checkdate( $month, $day, 2000 );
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
			case 'monthday':
				$lunar = 'birthday_date' === $key ? 'lunar' === ( $input['birthday_calendar'] ?? '' ) : ! empty( $f['lunar'] );
				$valid = ( in_array( $key, array( 'birthday_date', 'anniversary_date' ), true ) && '' === $value ) || tenkinoko_valid_monthday( $value, $lunar );
				break;
			case 'schedule':
				$valid = tenkinoko_valid_schedule( $value );
				if ( ! $valid && $strict ) {
					return tenkinoko_studio_error( __( '天气时段需使用有效的小时和分钟，起止不能相同，时段不能重叠', 'tenkinoko' ) );
				}
				if ( ! $valid ) {
					$value = array(); // Fall back to the administrator's default, never a partial schedule.
					$valid = true;
				}
				break;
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
					$valid = 'particles' === $f['group'] ? (float) $steps === round( $steps ) : abs( $steps - round( $steps ) ) < .00001;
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
				if ( $valid && $value && 'image' === $f['type'] && ( $strict || is_admin() ) ) {
					$valid = tenkinoko_avatar_valid_slot( $key, $value );
				}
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
	if ( ! empty( $out['anniversary_enabled'] ) && empty( $out['anniversary_date'] ) ) {
		if ( $strict ) {
			return tenkinoko_studio_error( __( '请先填写网站周年日期', 'tenkinoko' ) );
		}
		unset( $out['anniversary_enabled'] );
	}
	if ( ! empty( $out['birthday_enabled'] ) && empty( $out['birthday_date'] ) ) {
		if ( $strict ) {
			return tenkinoko_studio_error( __( '请先填写公开的站长生日', 'tenkinoko' ) );
		}
		unset( $out['birthday_enabled'] );
	}
	$all = $out + tenkinoko_defaults();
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
	if ( in_array( $_POST['tk_holiday'] ?? '', array( 'christmas', 'spring', 'birthday', 'anniversary' ), true ) ) {
		if ( 'anniversary' === $_POST['tk_holiday'] && ! current_user_can( 'manage_options' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		define( 'TENKINOKO_PREVIEW_HOLIDAY', sanitize_key( wp_unslash( $_POST['tk_holiday'] ) ) );
	}
	if ( isset( $_POST['tk_weather'] ) && is_string( $_POST['tk_weather'] ) && isset( tenkinoko_weather_labels()[ $_POST['tk_weather'] ] ) ) {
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

/** Seed a new installation. Existing versions are persisted only on explicit save. */
function tenkinoko_studio_install() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$stored = get_option( 'tenkinoko_studio' );
	if ( false === $stored ) {
		add_option( 'tenkinoko_studio', array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => array() ), '', true );
	}
}
add_action( 'after_switch_theme', 'tenkinoko_studio_install' );

if ( is_admin() ) {
	add_action( 'admin_init', 'tenkinoko_studio_install' );
	require_once __DIR__ . '/studio-admin.php';
} else {
	require_once __DIR__ . '/studio-render.php';
}
