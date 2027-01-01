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
tk_check( '' === $defaults['icp_number'] && 'home' === $schema['groups'][ $schema['fields']['icp_number']['group'] ]['tab'], 'ICP must be optional and shared on the homepage' );
tk_check( array() === tenkinoko_validate_studio( array( 'icp_number' => '  ' ) ), 'Empty ICP left an override' );
tk_check( array( 'icp_number' => '示例ICP备00000000号-1' ) === tenkinoko_validate_studio( array( 'icp_number' => ' <b>示例ICP备00000000号-1</b> ' ) ), 'ICP is plain text' );
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'icp_number' => str_repeat( 'A', 121 ) ) ) ), 'Oversized ICP value' );
tk_check( isset( $schema['groups']['avatar_pool'] ) && ! isset( $schema['groups']['avatar_packs'] ), 'Local library panel missing' );
foreach ( array( 10, 11 ) as $version ) {
	$legacy_portraits = array( 'avatar_default' => 81, 'avatar_library' => false, 'avatar_owner' => 17 );
	$old_values       = $legacy_portraits;
	foreach ( array_keys( tenkinoko_avatar_catalog() ) as $series ) {
		$old_values[ 'avatar_pack_' . $series ] = false;
		tk_check( ! isset( $schema['fields'][ 'avatar_pack_' . $series ] ), 'Series still exposed in Studio' );
	}
	tk_check( $legacy_portraits === tenkinoko_migrate_studio( array( 'version' => $version, 'values' => $old_values ) ), 'Legacy portrait slots changed' );
}
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'avatar_pack_voices' => true ) ) ), 'Unexpected legacy field on current schema' );
tk_check( ! tenkinoko_avatar_local_url( 'https://secure.gravatar.com/avatar/no' ), 'Remote avatar accepted' );
tk_check( '' === tenkinoko_avatar_legacy( 'comment:1', $old_values ), 'Disabled legacy pack selected' );
tk_check( ! isset( $schema['fields']['weather_light'] ) && ! array_key_exists( 'weather_light', $defaults ), 'Obsolete weather toggle' );
foreach ( array( true, false ) as $enabled ) {
	$interior = array( 'weather_light' => $enabled, 'weather_default' => 'rainy', 'color_paper' => '#ffeedd' );
	$import   = tenkinoko_studio_import( array( 'theme' => 'tenkinoko', 'version' => 10, 'values' => $interior ) );
	unset( $interior['weather_light'] );
	tk_check( ! is_wp_error( $import ) && $import['migrated'] && $import['values'] === $interior + $defaults, 'Weather colour migration changed unrelated fields' );
}
tk_check( ! $defaults['holidays_enabled'] && ! $defaults['christmas_enabled'] && ! $defaults['spring_enabled'], 'Unexpected public holiday activation' );
tk_check( ! $defaults['birthday_enabled'] && '' === $defaults['birthday_date'], 'Birthday must be opt-in' );
tk_check( ! $defaults['anniversary_enabled'] && '' === $defaults['anniversary_date'], 'Anniversary must be opt-in' );
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'anniversary_enabled' => true ) ) ), 'Missing anniversary date' );
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'anniversary_date' => '02-30', 'birthday_calendar' => 'lunar' ) ) ), 'Anniversary is always solar' );
tk_check( ! is_wp_error( tenkinoko_validate_studio( array( 'anniversary_enabled' => true, 'anniversary_date' => '02-29' ) ) ), 'Leap-day anniversary' );
foreach ( tenkinoko_holiday_scenes() as $scene => $label ) {
	foreach ( array( 'desk', 'phone' ) as $device ) {
		$art = tenkinoko_holiday_stock( 'anniversary', $scene, $device );
		$birthday = tenkinoko_holiday_stock( 'birthday', $scene, $device );
		tk_check( 'home' === $scene ? str_ends_with( $art, '/anniversary/home.webp' ) : $art === $birthday, "Unexpected anniversary art for $scene $device" );
	}
}
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'birthday_enabled' => true ) ) ), 'Missing public birthday' );
tk_check( is_wp_error( tenkinoko_validate_studio( array( 'birthday_date' => '02-30' ) ) ), 'Invalid solar birthday' );
tk_check( ! is_wp_error( tenkinoko_validate_studio( array( 'birthday_date' => '02-30', 'birthday_calendar' => 'lunar' ) ) ), 'Valid lunar birthday' );
tk_check( ! is_wp_error( tenkinoko_validate_studio( array( 'birthday_date' => '02-29' ) ) ), 'Solar leap day' );
tk_check( $defaults['spring_packets_enabled'] && 12 === $defaults['spring_packet_count'], 'Spring envelope defaults' );
foreach ( array( -1, 1.5, 25, 'bad' ) as $count ) {
	tk_check( is_wp_error( tenkinoko_validate_studio( array( 'spring_packet_count' => $count ) ) ), 'Invalid envelope limit accepted' );
}
tk_check( ! is_wp_error( tenkinoko_validate_studio( array( 'spring_packet_count' => 0, 'spring_packets_enabled' => false ) ) ), 'Cannot disable envelopes' );
tk_check( ! array_intersect_key( $defaults, array_flip( array( 'spring_weather', 'spring_count' ) ) ), 'Spring must not override the weather' );
foreach ( array( 'speed' => array( 25, 200 ), 'scale' => array( 50, 180 ), 'opacity' => array( 0, 100 ) ) as $name => list( $min, $max ) ) {
	$key = 'spring_packet_' . $name;
	tk_check( 100 === $defaults[ $key ], 'Expected unchanged appearance for ' . $key );
	foreach ( array( $min, $max ) as $value ) {
		tk_check( ! is_wp_error( tenkinoko_validate_studio( array( $key => $value ) ) ), 'Valid limit rejected for ' . $key );
	}
	foreach ( array( $min - 1, $max + 1, $min + .5, 'bad' ) as $value ) {
		tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => $value ) ) ), 'Invalid limit accepted for ' . $key );
	}
}
$prior_spring = array( 'spring_weather' => 'snowy', 'spring_count' => 250, 'spring_packet_count' => 7, 'spring_intro' => false, 'weather_default' => 'rainy' );
$migrated_spring = tenkinoko_studio_import( array( 'version' => 8, 'theme' => 'tenkinoko', 'values' => $prior_spring ) );
tk_check( ! is_wp_error( $migrated_spring ) && $migrated_spring['migrated'], 'Spring upgrade failed' );
unset( $prior_spring['spring_weather'], $prior_spring['spring_count'] );
tk_check( $migrated_spring['values'] == $prior_spring + $defaults, 'Spring upgrade changed unrelated settings' );
$calendar = array( 'preview' => false, 'start' => '12-24', 'end' => '01-02' );
foreach ( array(
	'2026-12-23 15:59:59' => false,
	'2026-12-23 16:00:00' => true,
	'2026-12-31 16:00:00' => true,
	'2027-01-02 15:59:59' => true,
	'2027-01-02 16:00:00' => false,
) as $utc => $active ) {
	tk_check( tenkinoko_holiday_today( $calendar, strtotime( "$utc UTC" ) ) === $active, "Christmas boundary at $utc UTC" );
}
$calendar['end'] = $calendar['start'];
tk_check( tenkinoko_holiday_today( $calendar, strtotime( '2026-12-24 12:00 UTC' ) ), 'One-day Christmas' );
tk_check( ! tenkinoko_holiday_today( $calendar, strtotime( '2026-12-24 16:00 UTC' ) ), 'One-day Christmas expired' );
$spring = array( 'preview' => false, 'lunar' => true, 'start' => $defaults['spring_start'], 'end' => $defaults['spring_end'] );
foreach ( array(
	'1901-02-18 15:59:59' => false,
	'1901-02-18 16:00:00' => true,
	'2026-02-16 16:00:00' => true,
	'2026-03-03 15:59:59' => true,
	'2026-03-03 16:00:00' => false,
	'2027-02-05 15:59:59' => false,
	'2027-02-05 16:00:00' => true,
	'2027-02-20 15:59:59' => true,
	'2027-02-20 16:00:00' => false,
	'2101-01-28 16:00:00' => false,
) as $utc => $active ) {
	tk_check( tenkinoko_holiday_today( $spring, strtotime( "$utc UTC" ) ) === $active, "Spring boundary at $utc UTC" );
}
foreach ( array( '2023-03-22' => '02-01', '2025-07-25' => '06-01', '2033-12-22' => '11-01' ) as $day => $md ) {
	$date = tenkinoko_lunar_date( strtotime( "$day UTC" ) );
	tk_check( $date['leap'] && $md === $date['date'], "Leap date $day" );
	$rule = array_merge( $spring, array( 'start' => $md, 'end' => $md ) );
	tk_check( ! tenkinoko_holiday_today( $rule, strtotime( "$day UTC" ) ), "Repeated lunar event $day" );
}
$cross = array_merge( $spring, array( 'start' => '12-28', 'end' => '01-02' ) );
foreach ( array( '2027-02-05' => true, '2027-02-06' => true, '2027-02-07' => true, '2027-02-08' => false ) as $day => $active ) {
	tk_check( tenkinoko_holiday_today( $cross, strtotime( "$day UTC" ) ) === $active, "Lunar rollover $day" );
}
tk_check( null === tenkinoko_lunar_date( strtotime( '1901-02-18 UTC' ) ), 'Before first supported lunar year' );
tk_check( '12-01' === tenkinoko_lunar_date( strtotime( '2100-12-31 UTC' ) )['date'], 'Last supported day' );
tk_check( null === tenkinoko_lunar_date( strtotime( '2101-01-01 UTC' ) ), 'Beyond last published year' );
tk_check( ! is_wp_error( tenkinoko_validate_studio( array( 'spring_end' => '02-30' ) ) ), 'Lunar February can have 30 days' );
tk_check( array( 'christmas_end' => '12-27' ) === tenkinoko_migrate_studio( array( 'version' => 7, 'values' => array( 'christmas_end' => '12-27' ) ) ), 'Lost v7 setting' );
tk_check( is_readable( get_theme_file_path( TENKINOKO_DEFAULT_IMAGE ) ), 'Missing default home and Studio preview image.' );
tk_check( array() === tenkinoko_validate_studio( $defaults ), 'Defaults must not create overrides.' );
foreach ( $schema['fields'] as $key => $field ) {
	tk_check( isset( $schema['groups'][ $field['group'] ] ), "Unbound field $key" );
	tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => array( array() ) ) ) ), "Accepted nested value for $key" );
	$test = array();
	switch ( $field['type'] ) {
		case 'monthday':
			foreach ( array( empty( $field['lunar'] ) ? '02-30' : '02-31', '13-01', '00-01', '12-00', '12-1', '2027-12-25', '12-25x', 1225 ) as $bad ) {
				tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => $bad ) ) ), "Invalid date accepted for $key" );
			}
			$test = array( '02-29', '01-02' );
			break;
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
		$sample = array( $key => $value );
		if ( 'birthday_enabled' === $key ) {
			$sample['birthday_date'] = '06-08';
		} elseif ( 'anniversary_enabled' === $key ) {
			$sample['anniversary_date'] = '09-18';
		}
		$result = tenkinoko_validate_studio( $sample );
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

// v5 shared the crop across weathers, but never shared the sunny attachment.
$crop = array( 'phone_focus_x' => 0, 'desk_focus_y' => 81, 'desk_background' => 1 );
$split = tenkinoko_migrate_studio( array( 'version' => 5, 'values' => $crop ) );
foreach ( array_keys( tenkinoko_weather_labels() ) as $weather ) {
	foreach ( array( 'desk', 'phone' ) as $device ) {
		$prefix = tenkinoko_scene_prefix( $device, $weather );
		$key    = $prefix . 'background';
		tk_check( 'image' === $schema['fields'][ $key ]['type'] && 0 === $defaults[ $key ], "Missing image control $key" );
		tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => -1 ) ) ), "Invalid ID for $key" );
		tk_check( 'desk_background' === $key || ! isset( $split[ $key ] ), "Unexpected shared attachment $key" );
		tk_check( 'desk' === $device ? 81 === $split[ $prefix . 'focus_y' ] : 0 === $split[ $prefix . 'focus_x' ], "Lost legacy focus $prefix" );
	}
}
tk_check( $crop === tenkinoko_migrate_studio( array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => $crop ) ), 'Independent crop changed' );
$framing = array( 'phone_rainy_focus_x' => 71, 'phone_cloudy_focus_x' => 12, 'desk_snowy_focus_y' => 97 );
tk_check( $framing === tenkinoko_validate_studio( $framing ), 'Independent focus validation' );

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
	tk_check( ( 'home' === $scene ) === $defaults[ $enabled ] && $strength === $defaults[ $intensity ], "Unexpected initial atmosphere on $scene" );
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
