<?php
/**
 * Public rules are independent of the date. Only a private, uncached page
 * may include the signed-in visitor's birthday status, never their date.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_holiday_scenes() {
	return array(
		'home' => __( '首页', 'tenkinoko' ), 'news' => 'NEWS', 'post' => __( '文章', 'tenkinoko' ),
		'search' => __( '搜索页首', 'tenkinoko' ), 'lost' => __( '404 背景', 'tenkinoko' ),
	);
}

function tenkinoko_holiday_stock( $holiday, $scene, $device ) {
	if ( 'anniversary' === $holiday && 'home' !== $scene ) {
		$holiday = 'birthday';
	}
	// The flat background lets CSS separate the two bands of the same original
	// on small screens. Both bands share the responsive picture's single URL.
	if ( 'christmas' !== $holiday && 'home' === $scene ) {
		$device = 'desk';
	}
	$path = 'assets/images/holidays/' . $holiday . '/' . $scene . ( 'phone' === $device ? '-phone' : '' ) . '.webp';
	if ( is_readable( get_theme_file_path( $path ) ) ) {
		if ( 'christmas' === $holiday && in_array( $scene, array( 'news', 'post' ), true ) ) {
			return add_query_arg( 'ver', filemtime( get_theme_file_path( $path ) ), get_theme_file_uri( $path ) );
		}
		return get_theme_file_uri( $path );
	}
	// Keep a missing seasonal file from breaking the existing masthead.
	if ( 'search' === $scene || 'lost' === $scene ) {
		$base = 'search' === $scene ? 'search/search-light' : 'interior/lost-waterfront';
		$variant = 'search' === $scene ? ( 'phone' === $device ? '-small' : '' ) : ( 'phone' === $device ? '' : '-wide' );
		return get_theme_file_uri( 'assets/images/' . $base . $variant . '.webp' );
	}
	if ( 'christmas' !== $holiday ) {
		$base = 'news' === $scene ? 'news-sunlight' : 'post-clouds';
		return 'home' === $scene ? tenkinoko_scene_stock( 'sunny', $device )
			: get_theme_file_uri( 'assets/images/interior/' . $base . ( 'phone' === $device ? '-small' : '' ) . '.webp' );
	}
	return 'home' === $scene ? tenkinoko_scene_stock( 'snowy', $device )
		: get_theme_file_uri( 'assets/images/interior/' . $scene . '-snow' . ( 'phone' === $device ? '-small' : '' ) . '.webp' );
}

/** The first matching rule wins. A Studio preview contains just the requested scene. */
function tenkinoko_holiday_config( $scene ) {
	static $cache = array();
	if ( ! isset( tenkinoko_holiday_scenes()[ $scene ] ) ) {
		return null;
	}
	if ( array_key_exists( $scene, $cache ) ) {
		return $cache[ $scene ];
	}
	$preview = tenkinoko_studio_preview();
	$rules   = array();
	$personal = null;
	if ( $preview ? defined( 'TENKINOKO_PREVIEW_HOLIDAY' ) : tenkinoko_setting( 'holidays_enabled' ) ) {
		$personal = $preview ? null : tenkinoko_birthday_status();
		foreach ( array( 'spring', 'christmas', 'birthday', 'anniversary' ) as $id ) {
			$private = 'birthday' === $id && $personal;
			if ( $preview ? TENKINOKO_PREVIEW_HOLIDAY === $id : ( $private || tenkinoko_setting( $id . '_enabled' ) ) ) {
				$rules[] = tenkinoko_holiday_rule( $id, $scene, $preview );
			}
		}
	}
	$calendar = $rules ? array( 'rules' => $rules ) : null;
	if ( $personal ) {
		$calendar['personal'] = $personal;
		$calendar['check'] = admin_url( 'admin-ajax.php?action=tenkinoko_birthday_today', 'relative' );
	}
	if ( ! $preview && in_array( true, array_column( $rules, 'lunar' ), true ) ) {
		require_once __DIR__ . '/lunar.php';
		$calendar['years'] = TENKINOKO_LUNAR_YEARS;
	}
	$cache[ $scene ] = $calendar;
	return $calendar;
}

function tenkinoko_holiday_rule( $id, $scene, $preview ) {
	$spring      = 'spring' === $id;
	$birthday    = 'birthday' === $id;
	$anniversary = 'anniversary' === $id;
	$cake        = $birthday || $anniversary;
	$art         = array();
	foreach ( array( 'desk', 'phone' ) as $device ) {
		$media = tenkinoko_setting( "{$id}_{$scene}_{$device}" );
		$image = $media ? tenkinoko_studio_media( $media, 'image' ) : false;
		$stock = tenkinoko_holiday_stock( $id, $scene, $device );
		$art[ $device ] = $image ? $image['url'] : $stock;
		if ( $image ) {
			$art['stock'][ $device ] = $stock;
		}
	}
	if ( 'home' === $scene ) {
		$snow = 'assets/js/christmas-snow.mjs';
		if ( 'christmas' === $id && is_readable( get_theme_file_path( $snow ) ) ) {
			$art['snowStyle'] = add_query_arg( 'ver', filemtime( get_theme_file_path( $snow ) ), get_theme_file_uri( $snow ) );
		}
		if ( $cake ) {
			// Share the preset, never the site owner's birthday overrides.
			$settings = $anniversary ? tenkinoko_defaults() : tenkinoko_changes() + tenkinoko_defaults();
			$stars = 'assets/js/birthday-stars.mjs';
			if ( tenkinoko_setting( 'motion' ) && $settings['birthday_stars_enabled'] && $settings['birthday_star_count']
				&& $settings['birthday_star_opacity'] && is_readable( get_theme_file_path( $stars ) ) ) {
				$art['stars'] = array( 'url' => add_query_arg( 'ver', filemtime( get_theme_file_path( $stars ) ), get_theme_file_uri( $stars ) ) );
				foreach ( array( 'count', 'speed', 'scale', 'opacity' ) as $key ) {
					$art['stars'][ $key ] = $settings[ 'birthday_star_' . $key ];
				}
			}
			if ( $anniversary ) {
				$art['alt'] = isset( $art['stock'] ) ? __( '网站周年插画', 'tenkinoko' ) : __( '星星、礼物和周年蛋糕，上方写着 Happy Anniversary。', 'tenkinoko' );
			} else {
				$art['alt'] = isset( $art['stock'] ) ? __( '生日首页插画', 'tenkinoko' ) : __( '生日蛋糕上点缀着彩色星星，旁边放着礼物，上方写着 Happy Birthday。', 'tenkinoko' );
			}
		} elseif ( $spring ) {
			$packets = 'assets/js/spring-packets.mjs';
			$count   = tenkinoko_setting( 'spring_packet_count' );
			$opacity = tenkinoko_setting( 'spring_packet_opacity' );
			if ( $count && $opacity && tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'spring_packets_enabled' ) && is_readable( get_theme_file_path( $packets ) ) ) {
				$art['packets'] = array(
					'url'     => add_query_arg( 'ver', filemtime( get_theme_file_path( $packets ) ), get_theme_file_uri( $packets ) ),
					'count'   => $count,
					'speed'   => tenkinoko_setting( 'spring_packet_speed' ),
					'scale'   => tenkinoko_setting( 'spring_packet_scale' ),
					'opacity' => $opacity,
				);
			}
			$art['alt'] = isset( $art['stock'] ) ? __( '春节首页插画', 'tenkinoko' ) : __( '米色背景上，红梅与灯笼围绕着新年团聚的家人，写有 Chinese New Year。', 'tenkinoko' );
		} else {
			$art['alt'] = isset( $art['stock'] ) ? __( '圣诞节首页插画', 'tenkinoko' ) : __( '米白底上的蓝色圣诞树、粉色壁炉与礼物，上方写着 Merry Christmas。', 'tenkinoko' );
		}
	}
	$file   = $cake ? 'assets/css/birthday.css' : "assets/css/{$id}.css";
	$colors = array();
	$palette = $cake ? array( 'ink', 'rose', 'cream' ) : array( $spring ? 'red' : 'pine', 'gold', 'white' );
	foreach ( $palette as $key ) {
		$colors[ $key ] = tenkinoko_setting( $id . '_' . $key );
	}
	$public_date = $cake && tenkinoko_setting( $id . '_enabled' ) ? tenkinoko_setting( $id . '_date' ) : '';
	$rule = array(
		'id'      => $id,
		'preview' => $preview,
		'lunar'   => $spring || ( $birthday && $public_date && 'lunar' === tenkinoko_setting( 'birthday_calendar' ) ),
		'start'   => $cake ? $public_date : tenkinoko_setting( $id . '_start' ),
		'end'     => $cake ? $public_date : tenkinoko_setting( $id . '_end' ),
		'intro'   => 'news' === $scene && tenkinoko_setting( 'motion' ) && ( $anniversary || tenkinoko_setting( $id . '_intro' ) ),
		'art'     => $art,
		'css'     => add_query_arg( 'ver', filemtime( get_theme_file_path( $file ) ), get_theme_file_uri( $file ) ),
		'colors'  => $colors,
	);
	if ( 'christmas' === $id ) {
		$rule['weather'] = 'snowy';
		$rule['count']   = tenkinoko_setting( 'christmas_flakes' );
	}
	return $rule;
}

function tenkinoko_holiday_today( $rule, $timestamp = null ) {
	if ( ! $rule || $rule['preview'] ) {
		return (bool) $rule;
	}
	if ( empty( $rule['start'] ) ) {
		return false;
	}
	$local = ( $timestamp ?? time() ) + 8 * HOUR_IN_SECONDS;
	$day   = gmdate( 'm-d', $local );
	if ( ! empty( $rule['lunar'] ) ) {
		require_once __DIR__ . '/lunar.php';
		$lunar = tenkinoko_lunar_date( $local );
		if ( ! $lunar || $lunar['leap'] ) {
			return false;
		}
		$day = $lunar['date'];
	}
	return $rule['start'] <= $rule['end']
		? $day >= $rule['start'] && $day <= $rule['end']
		: $day >= $rule['start'] || $day <= $rule['end'];
}

/** Server date for sharing metadata and the no-script fallback. */
function tenkinoko_active_holiday( $scene ) {
	static $now;
	$now ??= time();
	$calendar = tenkinoko_holiday_config( $scene );
	if ( ! empty( $calendar['personal']['active'] ) ) {
		foreach ( $calendar['rules'] as $rule ) {
			if ( 'birthday' === $rule['id'] ) {
				return $rule;
			}
		}
	}
	foreach ( $calendar['rules'] ?? array() as $rule ) {
		if ( tenkinoko_holiday_today( $rule, $now ) ) {
			return $rule;
		}
	}
	return null;
}

function tenkinoko_scene_attributes() {
	$rule = tenkinoko_active_holiday( tenkinoko_weather_scene() );
	if ( $rule ) {
		printf( ' data-holiday="%s"', esc_attr( $rule['id'] ) );
		if ( isset( $rule['weather'] ) ) {
			printf( ' data-weather="%s"', esc_attr( $rule['weather'] ) );
		}
		if ( isset( $rule['art']['stock']['desk'] ) ) {
			echo ' data-holiday-upload';
		}
	} elseif ( is_front_page() ) {
		printf( ' data-weather="%s"', esc_attr( tenkinoko_initial_weather() ) );
	}
}

function tenkinoko_holiday_noscript( $rule, $scene ) {
	printf( '<noscript><link rel="stylesheet" href="%s">', esc_url( $rule['css'] ) );
	$css = ':root{';
	foreach ( $rule['colors'] as $key => $color ) {
		$css .= '--holiday-' . $key . ':' . $color . ';';
	}
	$css .= '}';
	if ( 'home' !== $scene ) {
		$targets = array(
			'news'   => array( '.tk-news-sky', '--news-art' ),
			'post'   => array( '.single-post .tk-site-head::before', '--post-sky' ),
			'search' => array( 'body.tk-interior.search', '--search-art' ),
			'lost'   => array( 'body.tk-interior.error404', '--lost-art' ),
		);
		list( $selector, $property ) = $targets[ $scene ];
		$format   = ':root[data-holiday] ' . $selector . '{' . $property . ':url("%s")}';
		$css     .= sprintf( $format, esc_url_raw( $rule['art']['desk'] ) );
		$css     .= '@media(max-width:720px){' . sprintf( $format, esc_url_raw( $rule['art']['phone'] ) ) . '}';
	}
	// Values above are validated hex colors and local, URL-escaped image paths.
	echo '<style>' . str_replace( '<', '%3C', $css ) . '</style>';
	echo '</noscript>';
}
