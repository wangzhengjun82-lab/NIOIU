<?php
/** Read the local city database on weather requests and when checking Studio status. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_dbip_path() {
	$file = defined( 'TENKINOKO_DBIP_DB' ) ? TENKINOKO_DBIP_DB : get_option( 'tenkinoko_dbip_mmdb', '' );
	return is_string( $file ) && '' !== $file && ! wp_is_stream( $file ) ? $file : '';
}

function tenkinoko_city_reader( $file ) {
	if ( ! is_string( $file ) || '' === $file || wp_is_stream( $file ) || ! is_file( $file ) || ! is_readable( $file ) ) {
		return null;
	}
	if ( ! class_exists( 'MaxMind\Db\Reader' ) ) {
		$dir = dirname( __DIR__ ) . '/lib/maxmind-db/src/MaxMind/Db/';
		foreach ( array( 'InvalidDatabaseException', 'UnsupportedPlatformException', 'Metadata', 'Util', 'Decoder' ) as $class ) {
			if ( ! class_exists( 'MaxMind\Db\Reader\\' . $class ) ) {
				require_once $dir . 'Reader/' . $class . '.php';
			}
		}
		require_once $dir . 'Reader.php';
	}
	return new MaxMind\Db\Reader( $file );
}

/** Only the release month is exposed to Studio, never the path or visitor location. */
function tenkinoko_dbip_month( $file ) {
	try {
		$reader = tenkinoko_city_reader( $file );
		if ( ! $reader ) {
			return '';
		}
		try {
			$meta = $reader->metadata();
			return 'DBIP-City-Lite' === $meta->databaseType ? gmdate( 'Y-m', $meta->buildEpoch ) : '';
		} finally {
			$reader->close();
		}
	} catch ( Throwable $e ) {
		return '';
	}
}
