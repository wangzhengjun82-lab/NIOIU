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
tk_check( array() === tenkinoko_validate_studio( $defaults ), 'Defaults must not create overrides.' );
foreach ( $schema['fields'] as $key => $field ) {
	tk_check( isset( $schema['groups'][ $field['group'] ] ), "Unbound field $key" );
	tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => array() ) ) ), "Accepted nested value for $key" );
	$test = array();
	switch ( $field['type'] ) {
		case 'range':
			foreach ( array( $field['min'] - 1, $field['max'] + 1, $field['min'] + $field['step'] / 2, INF ) as $bad ) {
				tk_check( is_wp_error( tenkinoko_validate_studio( array( $key => $bad ) ) ), "Invalid range for $key" );
			}
			$test = array( 'morning' === $key ? 5 : ( $field['default'] === $field['max'] ? $field['min'] : $field['max'] ) );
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
$motion = array_filter( $schema['fields'], static function ( $field ) use ( $schema ) {
	return 'motion' === $schema['groups'][ $field['group'] ]['tab'];
} );
tk_check( array_keys( $motion ) === array( 'motion', 'rain', 'progress', 'page_on', 'page_duration', 'history_duration', 'hover_on', 'hover_duration' ), 'Unexpected motion control' );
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
