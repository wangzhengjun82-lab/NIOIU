<?php
/** Run with PHP CLI on a local Tenkinoko installation. All writes use a connection-local temporary table. */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$cases = array( 'sources', 'live', 'snow', 'fixed', 'schedule', 'lock', 'event', 'failure', 'budget', 'studio', 'meteo' );
if ( getenv( 'TK_DBIP_TEST_FILE' ) ) {
	$cases[] = 'dbip';
}
if ( ! isset( $argv[1] ) ) {
	foreach ( $cases as $case ) {
		$job = proc_open( array( PHP_BINARY, __FILE__, $case ), array( STDIN, STDOUT, STDERR ), $pipes );
		if ( ! is_resource( $job ) || 0 !== proc_close( $job ) ) {
			exit( 1 );
		}
	}
	exit;
}
$case = $argv[1];
if ( ! in_array( $case, $cases, true ) ) {
	exit( 2 );
}
function wx_expect( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

define( 'TENKINOKO_CF_PROXIES', array( '203.0.113.0/24', '2001:db8::/33' ) );
define( 'DOING_AJAX', true );
require dirname( __DIR__, 2 ) . '/wp-load.php';
wx_expect( function_exists( 'tenkinoko_weather_labels' ) && ! wp_using_ext_object_cache(), 'Use a local Tenkinoko test site without a shared external object cache.' );
require_once get_template_directory() . '/inc/weather-service.php';

global $wpdb;
$original = $wpdb->options;
wx_expect( false !== $wpdb->query( "CREATE TEMPORARY TABLE tk_weather_acceptance LIKE $original" ), 'Could not create temporary options table.' );
$wpdb->query( "INSERT INTO tk_weather_acceptance SELECT * FROM $original WHERE option_name IN ('template','stylesheet','siteurl','home')" );
$wpdb->options = 'tk_weather_acceptance';
wp_cache_flush_runtime();
$settings = array( 'weather_mode' => 'live', 'weather_default' => 'cloudy' );
if ( in_array( $case, array( 'fixed', 'schedule' ), true ) ) {
	$settings['weather_mode'] = $case;
}
if ( 'snow' === $case ) {
	$settings['weather_mode'] = 'fixed';
	$settings['weather_smart_snow'] = true;
}
if ( 'lock' === $case || 'event' === $case ) {
	$settings['weather_lock'] = 'rainy';
}
if ( 'event' === $case ) {
	$settings['weather_event'] = true;
}
update_option( 'tenkinoko_studio', array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => $settings ), true );
$_SERVER['REMOTE_ADDR']  = '192.0.2.9';
$_SERVER['MM_LATITUDE']  = '35.67';
$_SERVER['MM_LONGITUDE'] = '139.71';

$calls = 0;
$code  = 73;
$age   = 0;
$busy  = false;
$expected_key = tenkinoko_meteo_server_key();
add_filter( 'pre_http_request', static function ( $pre, $args, $url ) use ( &$calls, &$code, &$age, &$busy, &$expected_key ) {
	++$calls;
	$paid = '' !== $expected_key;
	wx_expect( ( $paid ? 'customer-api.open-meteo.com' : 'api.open-meteo.com' ) === wp_parse_url( $url, PHP_URL_HOST ), 'Unexpected upstream' );
	parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $query );
	if ( $paid ) {
		wx_expect( ( $query['apikey'] ?? null ) === $expected_key, 'Subscription key missing' );
		unset( $query['apikey'] );
	}
	wx_expect( array_keys( $query ) === array( 'latitude', 'longitude', 'current', 'timeformat' ) && 'weather_code' === $query['current'], 'Unexpected upstream parameters' );
	wx_expect( 2.5 === $args['timeout'] && 0 === $args['redirection'], 'Missing upstream bounds' );
	if ( $busy ) {
		$busy = false;
		wx_expect( null === tenkinoko_weather_observation( tenkinoko_weather_location() ), 'Second lookup while first is in flight' );
	}
	if ( 'timeout' === $code ) {
		return new WP_Error( 'http_request_failed', 'timeout' );
	}
	$body = 'json' === $code ? '{' : wp_json_encode( array( 'current' => array( 'time' => time() - $age, 'weather_code' => $code ) ) );
	return array( 'response' => array( 'code' => 'quota' === $code ? 429 : 200 ), 'body' => $body, 'headers' => array() );
}, 10, 3 );

function wx_response() {
	$response = rest_do_request( new WP_REST_Request( 'POST', '/tenkinoko/v1/weather' ) );
	wx_expect( 200 === $response->get_status() && str_contains( $response->get_headers()['Cache-Control'], 'no-store' ), 'REST cache policy' );
	$data = $response->get_data();
	wx_expect( array_keys( $data ) === array( 'weather', 'observed' ), 'Response contains personal data' );
	return $data;
}

switch ( $case ) {
	case 'dbip':
		$file = getenv( 'TK_DBIP_TEST_FILE' );
		wx_expect( (bool) tenkinoko_dbip_month( $file ), 'Expected a readable DB-IP City Lite file' );
		update_option( 'tenkinoko_dbip_mmdb', $file, false );
		unset( $_SERVER['MM_LATITUDE'], $_SERVER['MM_LONGITUDE'] );
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '8.8.8.8';
		foreach ( array( '127.0.0.1', '::1', '10.0.0.1', '192.168.1.1' ) as $ip ) {
			$_SERVER['REMOTE_ADDR'] = $ip;
			wx_expect( null === tenkinoko_weather_location(), 'Local or spoofed location accepted' );
		}
		$reader = tenkinoko_city_reader( $file );
		foreach ( array( '8.8.8.8', '2001:4860:4860::8888' ) as $ip ) {
			$_SERVER['REMOTE_ADDR'] = $ip;
			$place = $reader->get( $ip )['location'];
			$area = tenkinoko_weather_region( $place['latitude'], $place['longitude'] );
			wx_expect( $area && $area === tenkinoko_weather_location() && $area === tenkinoko_weather_location(), 'IP lookup or region cache' );
			wx_expect( ! str_contains( wp_json_encode( $wpdb->get_results( 'SELECT * FROM tk_weather_acceptance' ) ), $ip ), 'Full address persisted' );
		}
		$reader->close();
		wx_expect( wx_response()['observed'] && 1 === $calls, 'DB-IP to mocked forecast' );
		wx_expect( str_contains( tenkinoko_weather_privacy(), 'https://db-ip.com/' ), 'Missing location credit' );
		break;
	case 'sources':
		foreach ( array( 'sunny' => array( 0, 1 ), 'cloudy' => array( 2, 3, 45, 48 ), 'rainy' => array( 51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 68, 69, 80, 81, 82, 83, 84, 95, 96, 97, 99 ), 'snowy' => array( 71, 73, 75, 77, 85, 86 ) ) as $mode => $codes ) {
			foreach ( $codes as $value ) {
				wx_expect( tenkinoko_weather_wmo( $value ) === $mode, 'WMO ' . $value );
			}
		}
		foreach ( array( null, '71', 999, array(), true ) as $unknown ) {
			wx_expect( null === tenkinoko_weather_wmo( $unknown ), 'Unknown WMO' );
		}
		unset( $_SERVER['MM_LATITUDE'], $_SERVER['MM_LONGITUDE'] );
		$_SERVER['HTTP_CF_IPLATITUDE']  = '-36.78';
		$_SERVER['HTTP_CF_IPLONGITUDE'] = '0.04';
		wx_expect( null === tenkinoko_weather_location(), 'Location headers from direct client' );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		wx_expect( array( -36.8, 0.0 ) === tenkinoko_weather_location(), 'Trusted edge rounding' );
		wx_expect( tenkinoko_weather_edge( '2001:db8:7fff::1', TENKINOKO_CF_PROXIES ) && ! tenkinoko_weather_edge( '2001:db8:8000::1', TENKINOKO_CF_PROXIES ), 'IPv6 prefix boundary' );
		wx_expect( null === tenkinoko_weather_region( 'NaN', 0 ) && null === tenkinoko_weather_region( 45, 181 ), 'Coordinate bounds' );
		break;
	case 'live':
		$busy = true;
		wx_expect( wx_response() === array( 'weather' => 'snowy', 'observed' => true ), 'Snow forecast' );
		$_SERVER['REMOTE_ADDR'] = '192.0.2.8';
		$_SERVER['MM_LATITUDE'] = '35.69';
		wx_expect( 'snowy' === wx_response()['weather'] && 1 === $calls, 'Regional cache/in-flight deduplication' );
		$key = 'tk_wx_' . md5( '35.7,139.7' );
		$ttl = (int) get_option( '_transient_timeout_' . $key ) - time();
		wx_expect( $ttl >= 1195 && $ttl <= 1200, 'Positive TTL' );
		break;
	case 'snow':
		$code = 66;
		wx_expect( wx_response() === array( 'weather' => 'rainy', 'observed' => true ), 'Raw freezing rain observation' );
		$_SERVER['MM_LATITUDE'] = '44.9';
		$code = 86;
		wx_expect( 'snowy' === wx_response()['weather'] && 2 === $calls, 'Current snow shower in smart snow' );
		break;
	case 'fixed':
	case 'schedule':
	case 'lock':
	case 'event':
		if ( 'schedule' === $case ) {
			$rules = tenkinoko_weather_offsets( new DateTimeZone( 'America/New_York' ) );
			wx_expect( count( $rules ) >= 5 && -300 === $rules[0][2] && -240 === $rules[1][2], 'Seasonal UTC offsets' );
			foreach ( array_slice( $rules, 1 ) as $i => $window ) {
				wx_expect( $window[0] === $rules[ $i ][1], 'Discontinuous time zone table' );
			}
			wx_expect( ! tenkinoko_weather_offsets( new DateTimeZone( '+05:45' ) ), 'Unexpected transitions for fixed offset' );
		}
		wx_expect( wx_response() === array( 'weather' => 'event' === $case ? 'snowy' : ( 'lock' === $case ? 'rainy' : 'cloudy' ), 'observed' => false ) && 0 === $calls, 'Unnecessary lookup' );
		break;
	case 'failure':
		foreach ( array( 'timeout', 'json', 'quota', 999, 71 ) as $i => $code ) {
			$_SERVER['MM_LATITUDE'] = (string) ( 10 + $i );
			$age = 4 === $i ? 7200 : 0;
			wx_expect( wx_response() === array( 'weather' => 'cloudy', 'observed' => false ), 'Failure fallback' );
			wx_response();
			wx_expect( $calls === $i + 1, 'Negative cache' );
		}
		break;
	case 'budget':
		$slots = array();
		for ( $lat = 0; $lat < 90 && count( $slots ) < 7; ++$lat ) {
			$slot = substr( md5( $lat . ',139.7' ), 0, 2 );
			if ( isset( $slots[ $slot ] ) ) {
				continue;
			}
			$slots[ $slot ] = true;
			$_SERVER['MM_LATITUDE'] = (string) $lat;
			$result = wx_response();
			wx_expect( $result['observed'] === ( count( $slots ) <= 6 ), 'Site-wide request budget' );
		}
		wx_expect( 6 === $calls, 'More than six upstream requests' );
		break;
	case 'meteo':
	case 'studio':
		require_once get_template_directory() . '/inc/studio-admin.php';
		$user = new WP_User();
		$user->ID = 1;
		$GLOBALS['current_user'] = $user; // CLI fixture with no login cookie or persistent account.
		add_filter( 'wp_die_ajax_handler', static fn() => static function () { throw new RuntimeException( 'json-complete' ); } );
		$draft = array( 'weather_mode' => 'schedule', 'weather_schedule' => array( array( 'start' => '19:15', 'end' => '05:43', 'weather' => 'cloudy' ) ), 'weather_default' => 'rainy', 'weather_smart_snow' => true, 'weather_event' => true, 'weather_manual' => false, 'weather_quality' => 'eco' ) + tenkinoko_defaults();
		$_POST = wp_slash( array( 'op' => 'save', 'json' => wp_json_encode( $draft ), 'revision' => tenkinoko_studio_revision(), 'nonce' => wp_create_nonce( 'tk_studio' ) ) );
		$save = static function () {
			$_REQUEST = $_POST;
			ob_start();
			try {
				tenkinoko_studio_ajax();
			} catch ( RuntimeException $e ) {
				wx_expect( 'json-complete' === $e->getMessage(), $e->getMessage() );
			}
			return json_decode( ob_get_clean(), true );
		};
		wx_expect( ! $save()['success'], 'Missing capability accepted' );
		$user->allcaps['edit_theme_options'] = true;
		$nonce = $_POST['nonce'];
		$_POST['nonce'] = 'expired';
		wx_expect( ! $save()['success'], 'Invalid nonce accepted' );
		$_POST['nonce'] = $nonce;
		if ( 'meteo' === $case ) {
			$_POST = array( 'op' => 'meteo-save', 'api_key' => 'dummy-key-42', 'nonce' => $nonce );
			wx_expect( ! $save()['success'], 'edit_theme_options alone must not change credentials' );
			$user->allcaps['manage_options'] = true;
			$_POST['nonce'] = 'expired';
			wx_expect( ! $save()['success'], 'Expired nonce accepted for key management' );
			$_POST['nonce'] = $nonce;
			if ( '' !== $expected_key ) {
				wx_expect( 'server' === tenkinoko_studio_meteo_status() && ! $save()['success'], 'Server key is not protected' );
				break;
			}
			$revision = tenkinoko_studio_revision();
			$expected_key = $_POST['api_key'];
			$result = $save();
			wx_expect( $result['success'] && 'saved' === $result['data'], 'Expected only a save status' );
			wp_cache_flush_runtime();
			$stored = get_option( 'tenkinoko_open_meteo_key' );
			wx_expect( ! str_contains( $stored, $expected_key ) && ! isset( wp_load_alloptions()['tenkinoko_open_meteo_key'] ), 'Unprotected key storage' );
			wx_expect( tenkinoko_meteo_key() === $expected_key && tenkinoko_studio_revision() === $revision, 'Key roundtrip or draft isolation' );
			wx_expect( 'snowy' === tenkinoko_weather_observation( array( 30, 110 ) ) && 1 === $calls, 'Commercial endpoint check' );
			foreach ( array( '', 'bad key', array( 'not-string' ), str_repeat( 'a', 513 ), 'https://example.org' ) as $invalid ) {
				$_POST['api_key'] = $invalid;
				wx_expect( ! $save()['success'] && tenkinoko_meteo_key() === $expected_key, 'Invalid key replaced the current key' );
			}
			update_option( 'tenkinoko_open_meteo_key', base64_encode( random_bytes( 72 ) ), false );
			wx_expect( 'invalid' === tenkinoko_studio_meteo_status() && null === tenkinoko_weather_observation( array( 33, 115 ) ) && 1 === $calls, 'Bad key silently downgraded' );
			$_POST = array( 'op' => 'meteo-delete', 'nonce' => $nonce );
			wx_expect( $save()['success'] && 'empty' === tenkinoko_studio_meteo_status(), 'Delete failed' );
			$expected_key = '';
			wx_expect( 'snowy' === tenkinoko_weather_observation( array( 34, 116 ) ) && 2 === $calls, 'Free endpoint after explicit deletion' );
			if ( ! defined( 'TENKINOKO_OPEN_METEO_KEY' ) ) {
				update_option( 'tenkinoko_open_meteo_key', $stored, false );
				$expected_key = 'server-dummy';
				define( 'TENKINOKO_OPEN_METEO_KEY', $expected_key );
				wx_expect( ! $save()['success'] && 'server' === tenkinoko_studio_meteo_status() && tenkinoko_meteo_key() === $expected_key, 'Server priority' );
				wx_expect( 'snowy' === tenkinoko_weather_observation( array( 31, 118 ) ) && 3 === $calls, 'Server endpoint' );
			}
			break;
		}
		$_POST['json'] = wp_slash( wp_json_encode( array( 'weather_schedule' => array_merge( $draft['weather_schedule'], $draft['weather_schedule'] ) ) + $draft ) );
		wx_expect( ! $save()['success'], 'Overlapping schedule saved' );
		$_POST['json'] = wp_slash( wp_json_encode( $draft ) );
		$saved = $save();
		wx_expect( $saved['success'], 'Valid Studio save failed: ' . ( is_string( $saved['data'] ) ? $saved['data'] : '' ) );
		wp_cache_flush_runtime();
		wx_expect( tenkinoko_stored_studio()['values'] + tenkinoko_defaults() === $draft, 'Studio database roundtrip' );
		wx_expect( ! $save()['success'], 'Stale Studio revision accepted' );
		$rain = array( 'particle_rain_count' => 0, 'particle_rain_speed' => 20, 'particle_rain_scale' => 200, 'particle_rain_opacity' => 10, 'particle_rain_wind' => -100, 'particle_rain_mobile' => 100 );
		$snow = array( 'particle_snowy_count' => 300, 'particle_snowy_speed' => 200, 'particle_snowy_scale' => 30, 'particle_snowy_opacity' => 100, 'particle_snowy_wind' => 100, 'particle_snowy_mobile' => 10 );
		$scenes = array( 'particle_home_enabled' => false, 'particle_home_intensity' => 87, 'particle_news_enabled' => false, 'particle_news_intensity' => 0, 'particle_post_enabled' => false, 'particle_post_intensity' => 100 );
		foreach ( array( $rain, $rain + $snow, $rain + $snow + $scenes, $snow, array() ) as $overrides ) {
			$next = $overrides + array( 'particle_adaptive' => false ) + $draft;
			$_POST['revision'] = tenkinoko_studio_revision();
			$_POST['json'] = wp_slash( wp_json_encode( $next ) );
			$result = $save();
			wx_expect( $result['success'] && $next == $result['data']['values'], 'Independent rain/snow save and reset' );
			wp_cache_flush_runtime();
			$stored = tenkinoko_stored_studio()['values'];
			wx_expect( $stored === tenkinoko_validate_studio( $next ), 'Unexpected persisted overrides' );
			wx_expect( tenkinoko_particle_settings( $next ) === tenkinoko_particle_settings( $stored ), 'Particle defaults diverged' );
		}
		$_POST['revision'] = tenkinoko_studio_revision();
		$_POST['json'] = wp_slash( wp_json_encode( array( 'particle_rain_count' => 301 ) + $draft ) );
		wx_expect( ! $save()['success'] && tenkinoko_studio_revision() === $_POST['revision'], 'Invalid particle save changed settings' );
		$legacy = tenkinoko_migrate_studio( array( 'version' => 3, 'values' => array( 'desk_rain_brightness' => 55, 'desk_rain_tint' => '#5588aa', 'morning' => 7 ) ) );
		wx_expect( ! isset( $legacy['desk_rain_brightness'] ) && 27 === $legacy['desk_rain_opacity'] && '07:00' === $legacy['weather_schedule'][0]['start'], 'v3 weather migration' );
		$legacy = tenkinoko_migrate_studio( array( 'version' => 3, 'values' => array( 'desk_rain_tint' => '#18577e', 'desk_rain_opacity' => 27 ) ) );
		wx_expect( ! isset( $legacy['desk_rain_opacity'] ), 'Old stock rain veil should be transparent' );
		break;
}
echo "PASS $case\n";
