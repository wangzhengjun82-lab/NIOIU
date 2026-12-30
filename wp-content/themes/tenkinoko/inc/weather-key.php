<?php
/** Open-Meteo credentials are separate from Studio drafts and exports. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_meteo_server_key() {
	return defined( 'TENKINOKO_OPEN_METEO_KEY' ) && is_string( TENKINOKO_OPEN_METEO_KEY )
		? trim( TENKINOKO_OPEN_METEO_KEY ) : '';
}

function tenkinoko_meteo_storage_key() {
	return hash_hmac( 'sha256', 'tenkinoko/open-meteo/v1/' . get_current_blog_id(), wp_salt( 'auth' ), true );
}

/** An empty key selects the free endpoint. An unreadable key must not silently do so. */
function tenkinoko_meteo_key() {
	$server = tenkinoko_meteo_server_key();
	if ( '' !== $server ) {
		return $server;
	}
	$stored = get_option( 'tenkinoko_open_meteo_key' );
	if ( false === $stored ) {
		return '';
	}
	$raw = is_string( $stored ) ? base64_decode( $stored, true ) : false;
	if ( ! $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return false;
	}
	return sodium_crypto_secretbox_open(
		substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
		substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
		tenkinoko_meteo_storage_key()
	);
}
