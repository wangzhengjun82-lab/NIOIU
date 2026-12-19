<?php
/**
 * Appearance screen and authenticated JSON operations.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_studio_menu() {
	$title = __( '主题设置', 'tenkinoko' );
	$hook  = add_theme_page( $title, $title, 'edit_theme_options', 'tenkinoko-studio', 'tenkinoko_studio_page' );
	add_action( 'load-' . $hook, static function () {
		add_action( 'admin_enqueue_scripts', 'tenkinoko_studio_assets' );
	} );
}
add_action( 'admin_menu', 'tenkinoko_studio_menu' );

function tenkinoko_studio_page() {
	?>
	<div class="wrap">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Tenkinoko 主题设置', 'tenkinoko' ); ?></h1>
		<hr class="wp-header-end">
		<div id="tk-studio"><p role="status"><?php esc_html_e( '正在载入主题设置…', 'tenkinoko' ); ?></p></div>
	</div>
	<?php
}

function tenkinoko_studio_media_list( $values, $export = false ) {
	$media  = array();
	$fields = tenkinoko_studio_schema()['fields'];
	foreach ( $values as $key => $value ) {
		$type = $fields[ $key ]['type'];
		if ( $value && in_array( $type, array( 'image', 'font' ), true ) && ! isset( $media[ $value ] ) ) {
			if ( $export ) {
				$media[ $value ] = hash_file( 'sha256', get_attached_file( $value ) );
			} else {
				$file = tenkinoko_studio_media( $value, $type );
				if ( 'image' === $type ) {
					$file['url'] = wp_get_attachment_image_url( $value, 'medium' ) ?: $file['url'];
				}
				$media[ $value ] = $file;
			}
		}
	}
	return $media;
}

function tenkinoko_studio_revision() {
	return hash( 'sha256', wp_json_encode( tenkinoko_stored_studio() ) );
}

function tenkinoko_studio_assets() {
	$dir = get_template_directory() . '/assets/studio/';
	$url = get_template_directory_uri() . '/assets/studio/';
	wp_enqueue_media();
	wp_enqueue_style( 'tk-studio', $url . 'studio.css', array( 'dashicons' ), filemtime( $dir . 'studio.css' ) );
	wp_enqueue_script( 'tk-schedule', get_theme_file_uri( 'assets/js/weather-schedule.js' ), array(), filemtime( get_theme_file_path( 'assets/js/weather-schedule.js' ) ), true );
	wp_enqueue_script( 'tk-studio', $url . 'studio.js', array( 'wp-i18n', 'tk-schedule' ), filemtime( $dir . 'studio.js' ), true );
	wp_set_script_translations( 'tk-studio', 'tenkinoko', get_template_directory() . '/languages' );

	$pages = array( 'home' => home_url( '/' ), 'news' => tenkinoko_news_permalink() );
	$posts = get_posts( array( 'numberposts' => 1, 'has_password' => false ) );
	if ( $posts ) {
		$pages['post'] = get_permalink( $posts[0] );
	}
	$pages['search'] = add_query_arg( 's', '雨', home_url( '/' ) );
	$pages['lost']   = add_query_arg( 'p', 2147483647, home_url( '/' ) );
	$stored          = tenkinoko_migrate_studio( tenkinoko_stored_studio() );
	$changes         = tenkinoko_changes();
	$data            = array(
		'nonce'      => wp_create_nonce( 'tk_studio' ),
		'revision'   => tenkinoko_studio_revision(),
		'version'    => TENKINOKO_STUDIO_VERSION,
		'pages'      => array_filter( $pages ),
		'original'   => get_theme_file_uri( TENKINOKO_DEFAULT_IMAGE ),
		'particles'  => tenkinoko_particle_module_url(),
		'imageTypes' => TENKINOKO_IMAGE_TYPES,
		'media'      => tenkinoko_studio_media_list( $changes ),
		'values'     => $changes + tenkinoko_defaults(),
		'readOnly'   => is_wp_error( $stored ),
		'recovered'  => ! is_wp_error( $stored ) && is_wp_error( tenkinoko_validate_studio( $stored ) ),
	) + tenkinoko_studio_schema();
	wp_add_inline_script( 'tk-studio', 'window.tkStudio = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

/** Do not broaden upload capabilities on any other request. */
function tenkinoko_studio_font_upload() {
	if ( ! current_user_can( 'upload_files' ) || empty( $_FILES['font']['tmp_name'] ) ) {
		wp_send_json_error( __( '无法上传字体。', 'tenkinoko' ), 403 );
	}
	$file = $_FILES['font'];
	if ( ! is_string( $file['name'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] )
		|| ! preg_match( '/\.woff2$/iD', $file['name'] ) || ! tenkinoko_is_font( $file['tmp_name'] ) ) {
		wp_send_json_error( __( '请上传 12 MB 以内的有效单字体 WOFF2 文件。', 'tenkinoko' ), 400 );
	}
	$mimes = array( 'woff2' => 'font/woff2' );
	add_filter( 'upload_mimes', static function ( $allowed ) use ( $mimes ) {
		return $mimes + $allowed;
	} );
	$id = media_handle_upload( 'font', 0, array(), array( 'test_form' => false, 'mimes' => $mimes ) );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( $id->get_error_message(), 400 );
	}
	wp_send_json_success( array( 'id' => $id, 'file' => tenkinoko_studio_media( $id, 'font' ) ) );
}

function tenkinoko_studio_import( $config ) {
	if ( ! is_array( $config ) || 'tenkinoko' !== ( $config['theme'] ?? null )
		|| array_diff_key( $config, array_flip( array( 'theme', 'version', 'site', 'media', 'values' ) ) )
		|| ! is_array( $config['media'] ?? array() ) ) {
		return tenkinoko_studio_error( __( 'Tenkinoko JSON 文件', 'tenkinoko' ) );
	}
	$fields = tenkinoko_studio_schema()['fields'];
	if ( ( isset( $config['site'] ) && ! is_string( $config['site'] ) ) || count( $config['media'] ?? array() ) > count( $fields ) ) {
		return tenkinoko_studio_error( __( '媒体清单', 'tenkinoko' ) );
	}
	foreach ( $config['media'] ?? array() as $id => $hash ) {
		if ( ! is_int( $id ) || $id < 1 || ! is_string( $hash ) || ! preg_match( '/^[0-9a-f]{64}$/D', $hash ) ) {
			return tenkinoko_studio_error( __( '附件指纹', 'tenkinoko' ) );
		}
	}
	$values = tenkinoko_migrate_studio( $config );
	if ( is_wp_error( $values ) ) {
		return $values;
	}
	$skipped = array();
	$hashes  = array();
	foreach ( $values as $key => $id ) {
		$type = $fields[ $key ]['type'] ?? '';
		if ( ! in_array( $type, array( 'font', 'image' ), true ) || 0 === $id ) {
			continue;
		}
		if ( ! is_int( $id ) || $id < 1 ) {
			return tenkinoko_studio_error( $key );
		}
		if ( ( $config['site'] ?? '' ) === home_url( '/' ) && tenkinoko_studio_media( $id, $type ) ) {
			$hashes[ $id ] = $hashes[ $id ] ?? hash_file( 'sha256', get_attached_file( $id ) );
			if ( $hashes[ $id ] && ( $config['media'][ $id ] ?? '' ) === $hashes[ $id ] ) {
				continue;
			}
		}
		$skipped[] = $key;
		unset( $values[ $key ] );
		if ( 'font' === $type ) {
			$family = str_replace( '_file', '_family', $key );
			if ( 'upload' === ( $values[ $family ] ?? '' ) ) {
				unset( $values[ $family ] );
			}
		}
	}
	$values = tenkinoko_validate_studio( $values );
	if ( is_wp_error( $values ) ) {
		return $values;
	}
	return array(
		'values'  => $values + tenkinoko_defaults(),
		'media'   => tenkinoko_studio_media_list( $values ),
		'skipped' => $skipped,
		'migrated' => TENKINOKO_STUDIO_VERSION !== $config['version'],
	);
}

function tenkinoko_studio_ajax() {
	if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['nonce'] ) || ! is_string( $_POST['nonce'] )
		|| ! check_ajax_referer( 'tk_studio', 'nonce', false ) ) {
		wp_send_json_error( __( '权限不足或登录已过期，请刷新页面。', 'tenkinoko' ), 403 );
	}
	$op = isset( $_POST['op'] ) && is_string( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	if ( 'font' === $op ) {
		tenkinoko_studio_font_upload();
	}
	$raw = isset( $_POST['json'] ) && is_string( $_POST['json'] ) ? wp_unslash( $_POST['json'] ) : '';
	$doc = strlen( $raw ) <= 65536 ? json_decode( $raw, true, 8 ) : null;
	if ( ! is_array( $doc ) || ! $doc ) {
		wp_send_json_error( __( 'JSON 为空、格式错误或超过 64 KB。', 'tenkinoko' ), 400 );
	}
	if ( 'import' === $op ) {
		$draft = tenkinoko_studio_import( $doc );
		if ( is_wp_error( $draft ) ) {
			wp_send_json_error( $draft->get_error_message(), 400 );
		}
		wp_send_json_success( $draft );
	}
	$values = tenkinoko_validate_studio( $doc );
	if ( is_wp_error( $values ) ) {
		wp_send_json_error( $values->get_error_message(), 400 );
	}
	$config = array( 'version' => TENKINOKO_STUDIO_VERSION, 'values' => $values );
	if ( 'export' === $op ) {
		$config['values'] = (object) $values;
		wp_send_json_success( $config + array(
			'theme' => 'tenkinoko', 'site' => home_url( '/' ), 'media' => tenkinoko_studio_media_list( $values, true ),
		) );
	}
	if ( 'save' !== $op || array_diff_key( tenkinoko_defaults(), $doc ) ) {
		wp_send_json_error( __( '请求不完整。', 'tenkinoko' ), 400 );
	}
	if ( ( $_POST['revision'] ?? '' ) !== tenkinoko_studio_revision() || is_wp_error( tenkinoko_migrate_studio( tenkinoko_stored_studio() ) ) ) {
		wp_send_json_error( __( '已保存的配置或版本有变动。请先导出草稿，再刷新页面。', 'tenkinoko' ), 409 );
	}
	if ( ! update_option( 'tenkinoko_studio', $config, true ) && $config !== tenkinoko_stored_studio() ) {
		wp_send_json_error( __( '保存失败，草稿仍然保留。', 'tenkinoko' ), 500 );
	}
	wp_send_json_success( array( 'values' => $values + tenkinoko_defaults(), 'revision' => tenkinoko_studio_revision() ) );
}
add_action( 'wp_ajax_tenkinoko_studio', 'tenkinoko_studio_ajax' );
