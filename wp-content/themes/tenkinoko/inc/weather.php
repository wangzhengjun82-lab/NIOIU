<?php
/** Page-cache-safe weather configuration and first paint. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_forced_weather() {
	$lock = tenkinoko_setting( 'weather_lock' );
	return tenkinoko_setting( 'weather_event' ) ? 'snowy' : ( 'off' === $lock ? '' : $lock );
}

function tenkinoko_initial_weather() {
	return tenkinoko_forced_weather() ?: tenkinoko_setting( 'weather_default' );
}

function tenkinoko_needs_observation() {
	$mode = tenkinoko_setting( 'weather_mode' );
	if ( tenkinoko_forced_weather() || ( 'fixed' === $mode && 'snowy' === tenkinoko_setting( 'weather_default' ) ) ) {
		return false;
	}
	return 'live' === $mode || tenkinoko_setting( 'weather_smart_snow' );
}

function tenkinoko_weather_scenes() {
	static $scenes;
	if ( isset( $scenes ) ) {
		return $scenes;
	}
	$scenes = array();
	foreach ( array_keys( tenkinoko_weather_labels() ) as $mode ) {
		$base = 'assets/images/weather/' . $mode;
		$scenes[ $mode ] = array(
			'desk'  => get_theme_file_uri( $base . '.webp' ),
			'phone' => get_theme_file_uri( $base . '-small.webp' ),
			'alt'   => tenkinoko_scene_alt( false, $mode ),
		);
	}
	foreach ( array( 'desk', 'phone' ) as $device ) {
		$custom = tenkinoko_scene( $device );
		if ( $custom['id'] ) {
			$scenes['sunny'][ $device ] = $custom['image'];
		}
	}
	return $scenes;
}

function tenkinoko_particle_module_url() {
	$file = 'assets/js/weather-particles.mjs';
	return add_query_arg( 'ver', filemtime( get_theme_file_path( $file ) ), get_theme_file_uri( $file ) );
}

/** Cacheable UTC minute ranges avoid cold Intl setup before the hero preload.
 * The browser can still handle cached pages outside these calendar years.
 */
function tenkinoko_weather_offsets( DateTimeZone $zone ) {
	$year  = (int) gmdate( 'Y' );
	$start = gmmktime( 0, 0, 0, 1, 1, $year );
	$end   = gmmktime( 0, 0, 0, 1, 1, $year + 2 );
	$rules = $zone->getTransitions( $start, $end );
	$spans = array();
	foreach ( $rules ?: array() as $i => $rule ) {
		$until   = $rules[ $i + 1 ]['ts'] ?? $end;
		$spans[] = array( intdiv( $rule['ts'], 60 ), intdiv( $until, 60 ), intdiv( $rule['offset'], 60 ) );
	}
	return $spans;
}

function tenkinoko_weather_head() {
	$scene = tenkinoko_weather_scene();
	if ( ! $scene ) {
		return;
	}
	$forced = tenkinoko_forced_weather();
	$mode   = tenkinoko_setting( 'weather_mode' );
	$config = array(
		'key'      => 'tenkinoko:weather:' . home_url( '/' ),
		'manual'   => ! $forced && tenkinoko_setting( 'weather_manual' ),
		'preview'  => tenkinoko_studio_preview(),
		'draft'    => defined( 'TENKINOKO_PREVIEW_WEATHER' ) ? TENKINOKO_PREVIEW_WEATHER : null,
		'labels'   => tenkinoko_weather_labels(),
		'scene'    => $scene,
		'base'     => tenkinoko_initial_weather(),
		'forced'   => $forced,
		'policy'   => $mode,
		'smart'    => tenkinoko_setting( 'weather_smart_snow' ),
		'endpoint' => ! tenkinoko_studio_preview() && tenkinoko_needs_observation() ? rest_url( 'tenkinoko/v1/weather' ) : '',
	);
	if ( ! $forced && 'schedule' === $mode ) {
		$config['zone']      = wp_timezone_string();
		$config['offsets']   = tenkinoko_weather_offsets( wp_timezone() );
		$config['schedule']  = tenkinoko_setting( 'weather_schedule' );
		$config['allowSnow'] = tenkinoko_setting( 'weather_schedule_snow' );
	}
	if ( 'light' !== $scene ) {
		$intensity = tenkinoko_setting( "particle_{$scene}_intensity" );
		$enabled   = $intensity && tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'rain' ) && tenkinoko_setting( "particle_{$scene}_enabled" );

		$config += array(
			'intensity' => $intensity,
			'motion'    => tenkinoko_setting( 'motion' ),
			'quality'   => tenkinoko_setting( 'weather_quality' ),
			'particles' => ( $enabled || $config['preview'] ) ? tenkinoko_particle_module_url() : '',
			'adaptive'  => tenkinoko_setting( 'particle_adaptive' ),
			'effects'   => $enabled ? tenkinoko_particle_settings( tenkinoko_changes() ) : null,
		);
		if ( 'home' === $scene ) {
			$config['scenes']    = tenkinoko_weather_scenes();
			$config['stockSun']  = array( get_theme_file_uri( TENKINOKO_DEFAULT_IMAGE ), get_theme_file_uri( 'assets/images/weather/sunny-small.webp' ) );
			$config['resetText'] = 'fixed' === $mode && ! $config['smart'] ? __( '恢复默认', 'tenkinoko' ) : __( '恢复自动', 'tenkinoko' );
		} else {
			$config['masthead'] = array(
				'base'  => get_template_directory_uri() . '/assets/images/interior/',
				'files' => is_home()
					? array( 'sunny' => 'news-sunlight', 'rainy' => 'news-drizzle', 'cloudy' => 'news-overcast', 'snowy' => 'news-snow' )
					: array( 'sunny' => 'post-clouds', 'rainy' => 'post-raindrops', 'cloudy' => 'post-overcast', 'snowy' => 'post-snow' ),
				'small' => is_home()
					? '(max-width: 1440px) and (max-resolution: 1dppx), (max-width: 720px) and (max-resolution: 2dppx)'
					: '(max-width: 960px)',
			);
		}
	}
	$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	$files = array();
	if ( isset( $config['schedule'] ) ) {
		$files[] = 'weather-schedule';
	}
	if ( $config['endpoint'] ) {
		$files[] = 'weather-live';
	}
	$files[] = 'weather-start';
	if ( 'light' !== $scene ) {
		$files[] = 'home' === $scene ? 'weather-home' : 'masthead';
	}
	$script = '';
	foreach ( $files as $file ) {
		$script .= file_get_contents( __DIR__ . '/../assets/js/' . $file . '.js' ) . "\n";
	}
	wp_print_inline_script_tag( 'window.tenkinokoWeather=' . $json . ";\n" . $script );
}

function tenkinoko_render_scene() {
	$mode  = tenkinoko_initial_weather();
	$scene = tenkinoko_weather_scenes()[ $mode ];
	?>
	<div class="sky-backdrop"><noscript><picture data-sky="<?php echo esc_attr( $mode ); ?>">
		<source media="(max-width:600px)" srcset="<?php echo esc_url( $scene['phone'] ); ?>">
		<img class="sky-image" src="<?php echo esc_url( $scene['desk'] ); ?>" alt="<?php echo esc_attr( $scene['alt'] ); ?>" width="1920" height="1080" fetchpriority="high" loading="eager">
	</picture></noscript></div>
	<?php
	wp_print_inline_script_tag( 'tenkinokoWeather.mount(document.currentScript.previousElementSibling);' );
	echo '<div class="weather" aria-hidden="true"></div>';
}

// Only the read-only REST request loads the location and upstream code.
add_action( 'rest_api_init', static function () {
	register_rest_route( 'tenkinoko/v1', '/weather', array(
		'methods'             => 'POST',
		'permission_callback' => static function () {
			$origin = get_http_origin();
			return 'cross-site' !== ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '' ) && ( ! $origin || is_allowed_http_origin( $origin ) );
		},
		'callback'            => static function () {
			require_once __DIR__ . '/weather-service.php';
			return tenkinoko_weather_response();
		},
	) );
} );

function tenkinoko_weather_privacy() {
	$manual = tenkinoko_setting( 'weather_manual' ) ? __( '手动天气偏好保存在当前浏览器中，有效期为七天。使用天气按钮旁的恢复选项即可清除。', 'tenkinoko' ) : __( '本站当前关闭访客手动切换。浏览器中已有的天气偏好在此期间会被忽略。', 'tenkinoko' );
	$text   = '<h2>' . esc_html__( '网站天气', 'tenkinoko' ) . '</h2><p>' . esc_html( $manual ) . '</p>';
	if ( tenkinoko_needs_observation() ) {
		$text .= '<p>' . esc_html__( '自动识别使用站点 GeoIP 或可信边缘代理提供的近似位置。服务器仅向 Open-Meteo 发送按 0.1 度取整的区域坐标。主题不记录完整访客 IP，不请求设备定位权限。区域天气缓存二十分钟。浏览器在本站页面之间复用十分钟内的天气结果，失败时两分钟后重试。浏览器不保存坐标。', 'tenkinoko' )
			. ' ' . esc_html__( '主题将天气代码归入四种场景。', 'tenkinoko' ) . ' <a href="https://open-meteo.com/en/terms">' . esc_html__( 'Open-Meteo 数据与隐私条款', 'tenkinoko' )
			. '</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>';
	}
	return $text;
}

add_action( 'admin_init', static function () {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'Tenkinoko', tenkinoko_weather_privacy() );
	}
} );
