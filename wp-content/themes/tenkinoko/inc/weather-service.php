<?php
/** Anonymous, read-only weather lookup. Never called from an HTML template. */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/weather-key.php';

function tenkinoko_weather_region( $lat, $lon ) {
	if ( ! is_numeric( $lat ) || ! is_numeric( $lon ) || ! is_finite( (float) $lat ) || ! is_finite( (float) $lon )
		|| abs( (float) $lat ) > 90 || abs( (float) $lon ) > 180 ) {
		return null;
	}
	return array( round( (float) $lat, 1 ), round( (float) $lon, 1 ) );
}

/** Compare the socket peer with the site's explicitly configured edge networks. */
function tenkinoko_weather_edge( $peer, $ranges ) {
	$addr = inet_pton( $peer );
	if ( ! $addr || ! is_array( $ranges ) ) {
		return false;
	}
	foreach ( $ranges as $range ) {
		$parts = is_string( $range ) ? explode( '/', $range, 2 ) : array();
		if ( 2 !== count( $parts ) || ! filter_var( $parts[0], FILTER_VALIDATE_IP ) || ! ctype_digit( $parts[1] ) ) {
			continue;
		}
		$net  = inet_pton( $parts[0] );
		$bits = (int) $parts[1];
		if ( strlen( $net ) !== strlen( $addr ) || $bits < 1 || $bits > strlen( $addr ) * 8 ) {
			continue;
		}
		$bytes = intdiv( $bits, 8 );
		$tail  = $bits % 8;
		if ( substr( $addr, 0, $bytes ) === substr( $net, 0, $bytes ) &&
			( ! $tail || ( ord( $addr[ $bytes ] ) >> ( 8 - $tail ) ) === ( ord( $net[ $bytes ] ) >> ( 8 - $tail ) ) ) ) {
			return true;
		}
	}
	return false;
}

function tenkinoko_weather_location() {
	$peer = $_SERVER['REMOTE_ADDR'] ?? '';
	if ( ! filter_var( $peer, FILTER_VALIDATE_IP ) ) {
		return null;
	}
	if ( defined( 'TENKINOKO_CF_PROXIES' ) && tenkinoko_weather_edge( $peer, TENKINOKO_CF_PROXIES ) ) {
		return tenkinoko_weather_region( $_SERVER['HTTP_CF_IPLATITUDE'] ?? null, $_SERVER['HTTP_CF_IPLONGITUDE'] ?? null );
	}
	// mod_maxminddb/FastCGI server variables. HTTP_* and forwarding headers are never substitutes.
	$region = tenkinoko_weather_region( $_SERVER['MM_LATITUDE'] ?? $_SERVER['REDIRECT_MM_LATITUDE'] ?? null, $_SERVER['MM_LONGITUDE'] ?? $_SERVER['REDIRECT_MM_LONGITUDE'] ?? null );
	if ( $region || ! filter_var( $peer, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return $region;
	}
	$file = tenkinoko_dbip_path();
	if ( '' === $file && defined( 'TENKINOKO_GEOLITE_DB' ) ) {
		$file = TENKINOKO_GEOLITE_DB;
	}
	if ( ! is_string( $file ) || '' === $file || wp_is_stream( $file ) || ! is_readable( $file ) ) {
		return null;
	}
	$addr   = inet_pton( $peer );
	$prefix = substr( $addr, 0, 4 === strlen( $addr ) ? 3 : 7 );
	$key    = 'tk_geo_' . hash_hmac( 'sha256', $file . '|' . filemtime( $file ) . '|' . $prefix, wp_salt() );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return is_array( $cached ) ? $cached : null;
	}
	try {
		$reader = tenkinoko_city_reader( $file );
		if ( ! $reader ) {
			return null;
		}
		try {
			$city   = $reader->get( $peer )['location'] ?? array();
			$region = tenkinoko_weather_region( $city['latitude'] ?? null, $city['longitude'] ?? null );
		} finally {
			$reader->close();
		}
	} catch ( Throwable $e ) {
		$region = null;
	}
	set_transient( $key, $region ?? 'none', $region ? 6 * HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $region;
}

function tenkinoko_weather_wmo( $code ) {
	if ( in_array( $code, array( 0, 1 ), true ) ) {
		return 'sunny';
	}
	if ( in_array( $code, array( 2, 3, 45, 48 ), true ) ) {
		return 'cloudy';
	}
	if ( in_array( $code, array( 71, 73, 75, 77, 85, 86 ), true ) ) {
		return 'snowy';
	}
	// Freezing drizzle/rain, mixed rain and snow, and thunderstorms use rain.
	if ( in_array( $code, array( 51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 68, 69, 80, 81, 82, 83, 84, 95, 96, 97, 99 ), true ) ) {
		return 'rainy';
	}
	return null;
}

/** Acquire an expiring slot across PHP workers. The SQL fallback has a bounded set of non-autoloaded names. */
function tenkinoko_weather_claim( $slot, $seconds ) {
	if ( wp_using_ext_object_cache() ) {
		return wp_cache_add( $slot, 1, 'tenkinoko_weather', $seconds );
	}
	global $wpdb;
	$key = 'tk_wx_lock_' . $slot;
	$now = time();
	if ( $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->options SET option_value = %s WHERE option_name = %s AND CAST(option_value AS UNSIGNED) <= %d", (string) ( $now + $seconds ), $key, $now ) ) ) {
		return true;
	}
	return 1 === $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $wpdb->options (option_name, option_value, autoload) VALUES (%s, %s, 'off')", $key, (string) ( $now + $seconds ) ) );
}

function tenkinoko_weather_observation( $region ) {
	$tile   = implode( ',', $region );
	$key    = 'tk_wx_' . md5( $tile );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		if ( 'sun' === $cached || 'rain' === $cached ) {
			return 'sun' === $cached ? 'sunny' : 'rainy';
		}
		return 'none' === $cached ? null : $cached;
	}
	// A colliding or busy tile immediately falls back. Visitors never wait on another worker.
	$slot = hexdec( substr( md5( $tile ), 0, 2 ) );
	if ( ! tenkinoko_weather_claim( 'area_' . $slot, 10 ) ) {
		return null;
	}
	// Six shared upstream requests per rolling minute, including failures.
	for ( $i = 0; $i < 6; ++$i ) {
		if ( tenkinoko_weather_claim( 'budget_' . ( ( $slot + $i ) % 6 ), MINUTE_IN_SECONDS ) ) {
			break;
		}
	}
	if ( 6 === $i ) {
		return null;
	}
	$api_key = tenkinoko_meteo_key();
	if ( false === $api_key ) {
		return null;
	}
	$args = array( 'latitude' => $region[0], 'longitude' => $region[1], 'current' => 'weather_code', 'timeformat' => 'unixtime' );
	$host = 'api.open-meteo.com';
	if ( '' !== $api_key ) {
		$host           = 'customer-api.open-meteo.com';
		$args['apikey'] = $api_key;
	}
	$response = wp_safe_remote_get( 'https://' . $host . '/v1/forecast?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ), array(
		'timeout' => 2.5, 'redirection' => 0, 'limit_response_size' => 8192,
	) );
	$weather = null;
	if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
		$body    = json_decode( wp_remote_retrieve_body( $response ), true, 8 );
		$current = $body['current'] ?? array();
		$time    = $current['time'] ?? null;
		if ( is_int( $time ) && $time >= time() - HOUR_IN_SECONDS && $time <= time() + 15 * MINUTE_IN_SECONDS ) {
			$weather = tenkinoko_weather_wmo( $current['weather_code'] ?? null );
		}
	}
	set_transient( $key, $weather ?? 'none', ( $weather ? 20 : 2 ) * MINUTE_IN_SECONDS );
	return $weather;
}

function tenkinoko_weather_response() {
	$observed = null;
	if ( tenkinoko_needs_observation() ) {
		$region   = tenkinoko_weather_location();
		$observed = $region ? tenkinoko_weather_observation( $region ) : null;
	}
	// Return the observation, never substitute the scheduled or default scene for real snow.
	$weather = $observed ?? tenkinoko_initial_weather();
	return new WP_REST_Response( array( 'weather' => $weather, 'observed' => null !== $observed ), 200, array( 'Cache-Control' => 'private, no-store, max-age=0' ) );
}
