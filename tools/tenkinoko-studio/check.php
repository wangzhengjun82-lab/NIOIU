<?php
/**
 * Run from a local WordPress installation with Tenkinoko active.
 * No setting writes, uploads, account changes or external test packages.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
require dirname( __DIR__, 2 ) . '/wp-load.php';
if ( ! function_exists( 'tenkinoko_studio_schema' ) ) {
	fwrite( STDERR, "Activate Tenkinoko first.\n" );
	exit( 1 );
}
require_once get_template_directory() . '/inc/studio-admin.php';

function tk_check( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

$schema   = tenkinoko_studio_schema();
$defaults = tenkinoko_defaults();
tk_check( is_readable( get_theme_file_path( TENKINOKO_DEFAULT_IMAGE ) ), 'Missing default home and Studio preview image.' );
tk_check( array() === tenkinoko_validate_studio( $defaults ), 'Defaults must not create overrides.' );
foreach ( $schema['fields'] as $key => $field ) {
	tk_check( isset( $schema['groups'][ $field['group'] ] ), "Unbound field $key" );
	tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => array( array() ) ) ) ), "Accepted nested value for $key" );
	$test = array();
	switch ( $field['type'] ) {
		case 'range':
			foreach ( array( $field['min'] - 1, $field['max'] + 1, $field['min'] + $field['step'] / 2, INF ) as $bad ) {
				tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => $bad ) ) ), "Invalid range for $key" );
			}
			$test = array( $field['default'] === $field['max'] ? $field['min'] : $field['max'] );
			break;
		case 'schedule':
			$test = array( array() );
			break;
		case 'toggle':
			$test = array( ! $field['default'] );
			break;
		case 'select':
			$test = array_diff( array_keys( $field['choices'] ), array( 'upload', $field['default'] ) );
			break;
		case 'color':
			$test = array( '#b82566' );
			break;
		case 'font':
		case 'image':
			tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => -1 ) ) ), "Accepted invalid file for $key" );
			break;
		default:
			$test = array( '雨あがり · Afternoon' );
	}
	foreach ( $test as $value ) {
		$result = tenkinoko_validate_studio( array( $key => $value ) );
		tk_check( ! is_wp_error( $result ) && $result[ $key ] == $value, "Failed valid alternative for $key" );
	}
}
foreach ( array(
	array( 'desk_title' => '<script>alert(1)</script>' ),
	array( 'desk_fit' => 'url(https://invalid.example/)' ),
	array( 'morning' => 19, 'evening' => 18 ),
	array( 'color_primary' => '#123456;' ),
	array( 'nav_family' => 'upload' ),
	array( 'page_on' => 'false' ),
	array( 'unexpected' => 'field' ),
	array( 'desk_focus_x' => '35' ),
) as $bad ) {
	tk_check( is_wp_error( tenkinoko_validate_studio( $bad ) ), 'Accepted ' . wp_json_encode( $bad ) );
}

$old = array(
	'theme'   => 'tenkinoko',
	'version' => 1,
	'values'  => array( 'headline' => 'Clouds', 'primary_color' => '#103a43', 'background_id' => 1 ),
);
$migrated = tenkinoko_studio_import( $old );
tk_check( 'Clouds' === $migrated['values']['phone_title'] && 'Clouds' === $migrated['values']['desk_title'], 'v1 device split failed' );
tk_check( '#103a43' === $migrated['values']['color_primary'] && 2 === count( $migrated['skipped'] ), 'v1 unsafe attachment migration' );
foreach ( array( array( 'version' => 999 ), array( 'theme' => 'other' ), array( 'values' => 'bad' ), array( 'media' => array( 1 => 'bad' ) ) ) as $invalid ) {
	tk_check( is_wp_error( tenkinoko_studio_import( $invalid + $old ) ), 'Invalid import accepted' );
}
tk_check( ! array_intersect( array( 'morning', 'evening' ), array_keys( $defaults ) ), 'Obsolete daylight controls' );
$row = array( 'start' => '21:17', 'end' => '04:01', 'weather' => 'snowy' );
tk_check( tenkinoko_valid_schedule( array( $row, array( 'start' => '04:01', 'end' => '21:17', 'weather' => 'cloudy' ) ) ), 'Adjacent overnight ranges' );
foreach ( array(
	array( $row, array( 'start' => '04:00', 'end' => '05:00', 'weather' => 'rainy' ) ),
	array( array( 'end' => '21:17' ) + $row ),
	array( array( 'end' => '24:01' ) + $row ),
	array( array( 'weather' => 'stormy' ) + $row ),
	array( $row + array( 'script' => 'x' ) ),
	array( 'bad' => $row ),
) as $rows ) {
	tk_check( is_wp_error( tenkinoko_validate_studio( array( 'weather_schedule' => $rows ) ) ), 'Invalid schedule accepted' );
}
foreach ( array( 'snow' => 'fixed', 'auto' => 'live' ) as $old_mode => $new_mode ) {
	$old = array( 'weather_mode' => $old_mode, 'weather_default' => 'rain', 'morning' => 7, 'evening' => 20 );
	$new = tenkinoko_migrate_studio( array( 'version' => 4, 'values' => $old ) );
	tk_check( $new['weather_mode'] === $new_mode && $new['weather_smart_snow'] && 'rainy' === $new['weather_default'], 'v4 weather policy' );
	tk_check( ! isset( $new['morning'] ) && ! isset( $new['evening'] ) && $new['weather_schedule'][1] === array( 'start' => '20:00', 'end' => '07:00', 'weather' => 'rainy' ), 'v4 daylight transfer' );
}
$motion = array_filter( $schema['fields'], static function ( $field ) use ( $schema ) {
	return 'motion' === $schema['groups'][ $field['group'] ]['tab'] || 'particles' === $field['group'];
} );
$expected = array( 'motion', 'progress', 'weather_quality', 'rain', 'particle_adaptive' );
foreach ( array( 'home' => 100, 'news' => 55, 'post' => 30 ) as $scene => $strength ) {
	$enabled    = "particle_{$scene}_enabled";
	$intensity  = "particle_{$scene}_intensity";
	$expected[] = $enabled;
	$expected[] = $intensity;
	tk_check( true === $defaults[ $enabled ] && $strength === $defaults[ $intensity ], "Unexpected initial atmosphere on $scene" );
	tk_check( is_wp_error( tenkinoko_validate_studio( array( $enabled => 1 ) ) ), "Numeric switch for $scene" );
	tk_check( is_wp_error( tenkinoko_validate_studio( array( $intensity => 10.000001 ) ) ), "Fractional intensity for $scene" );
}
foreach ( array( 'rain', 'snowy' ) as $mode ) {
	foreach ( array( 'count', 'speed', 'scale', 'opacity', 'wind', 'mobile' ) as $name ) {
		$key = "particle_{$mode}_{$name}";
		$expected[] = $key;
		foreach ( array( '50', true, null, 50.000001 ) as $invalid ) {
			tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => $invalid ) ) ), "Non-integer particle value for $key" );
		}
	}
}
$expected = array_merge( $expected, array( 'page_on', 'page_duration', 'history_duration', 'hover_on', 'hover_duration' ) );
tk_check( array_keys( $motion ) === $expected, 'Unexpected motion control' );
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'particle_adaptive' => 1 ) ) ), 'Numeric adaptive flag' );
$prior = tenkinoko_studio_import( array( 'theme' => 'tenkinoko', 'version' => 4, 'values' => array( 'rain' => false, 'weather_quality' => 'high' ) ) );
tk_check( ! $prior['values']['rain'] && $prior['values']['particle_adaptive'] && 'high' === $prior['values']['weather_quality'], 'Legacy motion settings' );
tk_check( tenkinoko_particle_settings( $prior['values'] ) === tenkinoko_particle_settings(), 'Old v4 particle defaults' );
tk_check( ! array_diff_key( tenkinoko_template_defaults(), $defaults ), 'Unbound template default' );
$legacy = array(
	'theme'   => 'tenkinoko',
	'version' => 2,
	'values'  => array( 'unknown_component' => 73, 'nav_family' => 'unavailable', 'desk_title' => 'Sky', 'page_duration' => 330 ),
);
$draft = tenkinoko_studio_import( $legacy );
tk_check( ! is_wp_error( $draft ) && $draft['migrated'], 'v2 migration failed' );
tk_check( $draft['values'] === array( 'desk_title' => 'Sky', 'page_duration' => 330 ) + $defaults, 'Unexpected legacy value' );
$legacy['version'] = TENKINOKO_STUDIO_VERSION;
tk_check( is_wp_error( tenkinoko_studio_import( $legacy ) ), 'Accepted invalid current configuration' );
tk_check( ! tenkinoko_is_font( __FILE__ ), 'Accepted non-font' );
printf( "PASS: %d fields, %d groups, native motion allowlist, negative checks and migration.\n", count( $defaults ), count( $schema['groups'] ) );
