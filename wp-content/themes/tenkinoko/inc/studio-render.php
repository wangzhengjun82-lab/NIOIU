<?php
/**
 * Compile validated differences, preserving the native cascade for untouched values.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_body_classes() {
	$classes = array( 'tk-interior' );
	if ( tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'hover_on' ) ) {
		$classes[] = 'tk-interact';
	}
	if ( is_front_page() && 'rainy' === tenkinoko_initial_weather() && ! tenkinoko_active_holiday( 'home' ) ) {
		$classes[] = 'is-raining';
	}
	if ( ! tenkinoko_setting( 'motion' ) || ! tenkinoko_setting( 'rain' ) ) {
		$classes[] = 'tk-dry';
	}
	if ( tenkinoko_studio_preview() ) {
		$classes[] = 'tk-preview';
	}
	return $classes;
}

/** The responsive picture always contains one complete composition. */
function tenkinoko_scene( $device, $mode = 'sunny' ) {
	static $scenes = array();
	$key = tenkinoko_scene_prefix( $device, $mode ) . 'background';
	if ( ! isset( $scenes[ $key ] ) ) {
		$id   = tenkinoko_setting( $key );
		$file = $id ? tenkinoko_studio_media( $id, 'image' ) : false;
		if ( ! $file && 'phone' === $device ) {
			$desktop = tenkinoko_scene( 'desk', $mode );
			if ( $desktop['id'] ) {
				$scenes[ $key ] = $desktop;
				return $desktop;
			}
		}
		$scenes[ $key ] = array(
			'id'    => $file ? $id : 0,
			'image' => $file ? $file['url'] : tenkinoko_scene_stock( $mode, $device ),
		);
	}
	return $scenes[ $key ];
}

function tenkinoko_scene_alt( $sharing = false, $weather = 'sunny' ) {
	$alt = tenkinoko_setting( 'alt' );
	if ( '' !== $alt ) {
		return $alt;
	}
	$id = tenkinoko_scene( 'desk', $weather )['id'];
	if ( $id ) {
		return get_post_meta( $id, '_wp_attachment_image_alt', true );
	}
	$descriptions = array(
		'rainy'  => __( '天野阳菜站在天台上，远处是深色雨云。', 'tenkinoko' ),
		'cloudy' => __( '天野阳菜站在天台上，望向层叠的灰蓝色云海。', 'tenkinoko' ),
		'snowy'  => __( '天野阳菜站在冬日的天台上，栏杆和草木覆着积雪。', 'tenkinoko' ),
	);
	if ( isset( $descriptions[ $weather ] ) ) {
		return $descriptions[ $weather ];
	}
	return $sharing ? __( '天野阳菜背对镜头站在天台上，望向穿过云层的阳光。', 'tenkinoko' ) : __( '天野阳菜站在天台上，望向穿过云层的阳光。', 'tenkinoko' );
}

/** Keep the original weather selectors, line breaks and highlighted full stop. */
function tenkinoko_print_quote( $device, $title = null ) {
	$p    = $device . '_';
	$text = $title ?? tenkinoko_setting( $p . 'title' );
	$stop = str_ends_with( $text, '。' );
	if ( $stop ) {
		$text = substr( $text, 0, -strlen( '。' ) );
	}
	foreach ( explode( "\n", $text ) as $line => $content ) {
		if ( $line ) {
			echo '<br>';
		}
		$parts = null === $title ? explode( '{weather}', $content ) : array( $content );
		foreach ( $parts as $index => $part ) {
			if ( $index ) {
				foreach ( tenkinoko_weather_labels() as $weather => $label ) {
					// Existing quote fields and icon classes use the original short names.
					$weather = array( 'sunny' => 'sun', 'rainy' => 'rain' )[ $weather ] ?? $weather;
					printf( '<b class="%s">%s</b>', esc_attr( $weather ), esc_html( tenkinoko_setting( $p . $weather . '_text' ) ) );
				}
			}
			echo esc_html( $part );
		}
	}
	if ( $stop ) {
		echo '<span>。</span>';
	}
}

function tenkinoko_has_two_quotes() {
	foreach ( array( 'title', 'sun_text', 'rain_text', 'cloudy_text', 'snowy_text' ) as $key ) {
		if ( tenkinoko_setting( 'desk_' . $key ) !== tenkinoko_setting( 'phone_' . $key ) ) {
			return true;
		}
	}
	return false;
}

function tenkinoko_render_quote() {
	if ( ! tenkinoko_setting( 'desk_show_quote' ) && ! tenkinoko_setting( 'phone_show_quote' ) ) {
		return;
	}
	// All enabled titles travel in cacheable HTML. The same attribute that commits the
	// decoded scene selects the visible title, even on an ordinary snowy day.
	$calendar = tenkinoko_holiday_config( 'home' );
	echo '<h1>';
	if ( $calendar ) {
		foreach ( $calendar['rules'] as $rule ) {
			printf( '<span class="tk-quote tk-quote-holiday tk-quote-%s">', esc_attr( $rule['id'] ) );
			tenkinoko_print_quote( 'desk', tenkinoko_setting( $rule['id'] . '_title' ) );
			echo '</span>';
		}
		echo '<span class="tk-quote tk-quote-weather">';
	}
	if ( tenkinoko_has_two_quotes() ) {
		foreach ( array( 'desk', 'phone' ) as $device ) {
			printf( '<span class="tk-quote tk-quote-%s">', esc_attr( $device ) );
			tenkinoko_print_quote( $device );
			echo '</span>';
		}
	} else {
		tenkinoko_print_quote( 'desk' );
	}
	if ( $calendar ) {
		echo '</span>';
	}
	echo '</h1>';
}

function tenkinoko_type_css( $prefix, $selector, &$faces ) {
	$changes = tenkinoko_changes();
	$family  = tenkinoko_setting( $prefix . 'family' );
	$rules   = '';
	if ( 'upload' === $family ) {
		$id   = tenkinoko_setting( $prefix . 'file' );
		$file = tenkinoko_studio_media( $id, 'font' );
		if ( $file ) {
			$url = str_replace( array( '"', '<', '>', '\\' ), array( '%22', '%3C', '%3E', '%5C' ), $file['url'] );
			$faces[ $id ] = '@font-face{font-family:TKLocal' . $id . ';font-display:swap;src:url("' . $url . '") format("woff2");font-weight:100 900}';
			$rules .= "font-family:TKLocal$id,var(--tk-serif);";
		}
	} elseif ( 'auto' !== $family ) {
		$rules .= 'sans' === $family ? 'font-family:var(--tk-sans);' : 'font-family:var(--tk-serif);';
	}
	foreach ( array( 'size' => 'font-size', 'height' => 'line-height', 'weight' => 'font-weight', 'spacing' => 'letter-spacing' ) as $suffix => $prop ) {
		$key = $prefix . $suffix;
		if ( isset( $changes[ $key ] ) && ( $changes[ $key ] || 'spacing' === $suffix ) ) {
			$rules .= $prop . ':' . $changes[ $key ] . tenkinoko_studio_schema()['fields'][ $key ]['unit'] . ';';
		}
	}
	return $rules ? "$selector{{$rules}}" : '';
}

function tenkinoko_palette_css() {
	$changes = tenkinoko_changes();
	$vars    = '';
	foreach ( array( 'primary' => 'tk-blue', 'accent' => 'sun', 'paper' => 'tk-paper', 'sheet' => 'tk-sheet', 'ink' => 'tk-ink', 'rule' => 'tk-rule', 'muted' => 'tk-muted', 'heading' => 'tk-heading', 'link' => 'tk-link', 'hover' => 'tk-hover', 'button' => 'tk-button' ) as $key => $name ) {
		if ( isset( $changes[ 'color_' . $key ] ) ) {
			$vars .= '--' . $name . ':' . $changes[ 'color_' . $key ] . ';';
		}
	}
	if ( ! $vars ) {
		return '';
	}
	$body = 'html:root body.tk-interior';
	$css  = "$body,$body.blog.is-raining{{$vars}}";
	if ( isset( $changes['color_primary'] ) ) {
		$css .= "$body :is(.tk-site-head,.tk-post-intro){--tk-blue:inherit;}";
	}
	if ( isset( $changes['color_heading'] ) ) {
		$css .= "$body .tk-main :is(h1,h2,h3,h4,h5,h6,.tk-title-mark),$body .tk-entry h2 a,$body .post-navigation strong{color:var(--tk-heading)}";
	}
	if ( isset( $changes['color_ink'] ) ) {
		$css .= "$body.blog{--news-copy:var(--tk-ink)}";
	}
	if ( isset( $changes['color_muted'] ) ) {
		$css .= "$body .tk-post-intro .tk-byline{color:var(--tk-muted)}";
	}
	if ( isset( $changes['color_rule'] ) ) {
		$css .= "$body,$body .tk-comment-form{--tk-field-border:var(--tk-rule)}";
	}
	if ( isset( $changes['color_link'] ) ) {
		$css .= "$body :is(.tk-nav,.tk-site-foot,.tk-main,.sky-content) a:not(.tk-button,.sky-enter){color:var(--tk-link)}";
	}
	if ( isset( $changes['color_hover'] ) ) {
		$link = "$body :is(.tk-nav,.tk-site-foot,.tk-main,.sky-content) a:not(.tk-button)";
		$hover = str_replace( 'html:root', 'html:root:not(.tk-touch)', $link );
		$css  .= "$link:focus-visible{color:var(--tk-hover)}@media(hover:hover) and (pointer:fine){{$hover}:hover{color:var(--tk-hover)}}";
	}
	if ( isset( $changes['color_button'] ) ) {
		$button = "$body :is(.tk-button,.site-search button,.tk-comment-form .submit,.post-password-form input[type=submit])";
		$paint  = '{background:var(--tk-button);border-color:var(--tk-button)}';
		$css   .= "$button:not(:hover,:active)$paint";
		$css   .= "@media(hover:none),(pointer:coarse){{$button}:not(:active)$paint}";
	}
	return $css;
}

function tenkinoko_scene_css( $device, &$faces ) {
	$p   = $device . '_';
	$c   = tenkinoko_changes();
	$get = static function ( $key ) use ( $p ) {
		return tenkinoko_setting( $p . $key );
	};
	$css   = '';
	$image = '';
	if ( tenkinoko_scene( $device )['id'] || 'cover' !== $get( 'fit' ) ) {
		// The built-in placeholder depicts the stock sunny composition only.
		$image .= 'background:none;';
	}
	if ( isset( $c[ $p . 'fit' ] ) ) {
		$image .= 'object-fit:' . $get( 'fit' ) . ';';
	}
	// Scope the crop to the picture itself. Both compositions coexist during a dissolve.
	foreach ( array_keys( tenkinoko_weather_labels() ) as $mode ) {
		$prefix = tenkinoko_scene_prefix( $device, $mode );
		if ( isset( $c[ $prefix . 'focus_x' ] ) || isset( $c[ $prefix . 'focus_y' ] ) ) {
			$focus = tenkinoko_setting( $prefix . 'focus_x' ) . '% ' . tenkinoko_setting( $prefix . 'focus_y' ) . '%';
			$css  .= ".sky-stage [data-sky=$mode] .sky-image{--roof-focus:$focus}";
		}
	}
	if ( isset( $c[ $p . 'brightness' ] ) || isset( $c[ $p . 'saturation' ] ) ) {
		$css .= '.sky-stage [data-sky="sunny"] .sky-image{filter:saturate(' . $get( 'saturation' ) . '%) brightness(' . $get( 'brightness' ) . '%)}';
	}
	if ( isset( $c[ $p . 'rain_tint' ] ) || isset( $c[ $p . 'rain_opacity' ] ) ) {
		$css .= '.is-raining .weather{background:' . $get( 'rain_tint' ) . sprintf( '%02x', round( 255 * $get( 'rain_opacity' ) / 100 ) ) . '}';
	}
	if ( $image ) {
		$css .= ".sky-stage .sky-image{{$image}}";
	}
	$selector = 'html body.tk-interior .sky-copy h1';
	if ( ! $get( 'show_quote' ) ) {
		$css .= "$selector{display:none}";
	} else {
		if ( tenkinoko_has_two_quotes() ) {
			$other = 'desk' === $device ? 'phone' : 'desk';
			$css  .= ".sky-copy h1 .tk-quote-$other{display:none}";
		}
		$css .= tenkinoko_type_css( $p . 'quote_', $selector, $faces );
		$rules = '';
		if ( isset( $c[ $p . 'quote_color' ] ) ) {
			$rules .= 'color:' . $get( 'quote_color' ) . ';';
		}
		if ( isset( $c[ $p . 'opacity' ] ) ) {
			$rules .= 'opacity:' . ( $get( 'opacity' ) / 100 ) . ';';
		}
		if ( isset( $c[ $p . 'align' ] ) ) {
			$rules .= 'text-align:' . $get( 'align' ) . ';';
		}
		if ( $rules ) {
			$css .= "$selector{{$rules}}";
		}
	}
	if ( ! $css ) {
		return '';
	}
	$media = ( 'desk' === $device ? '@media not all and ' : '@media ' ) . TENKINOKO_PHONE_SCENE;
	return $media . '{' . $css . '}';
}

require_once __DIR__ . '/studio-motion.php';

function tenkinoko_studio_styles() {
	$c = tenkinoko_changes();
	if ( ! $c ) {
		return;
	}
	$faces = array();
	$css   = tenkinoko_palette_css();
	$css  .= tenkinoko_type_css( 'body_', 'html body.tk-interior', $faces );
	$css  .= tenkinoko_type_css( 'nav_', 'html body.tk-interior .tk-nav a,html body.tk-interior .tk-site-search summary', $faces );
	if ( isset( $c['nav_size'] ) ) {
		$css .= '@media(max-width:760px){html body.tk-interior .tk-site-search summary{font-size:0}}';
	}
	if ( is_front_page() ) {
		if ( tenkinoko_has_two_quotes() ) {
			$css .= '.sky-copy h1 .tk-quote{color:inherit}';
		}
		$css .= tenkinoko_scene_css( 'desk', $faces ) . tenkinoko_scene_css( 'phone', $faces );
	} else {
		$css .= tenkinoko_type_css( 'heading_', 'html:root body.tk-interior .tk-main :is(h1,h2,h3,h4,h5,h6)', $faces );
		if ( is_singular() ) {
			$css .= tenkinoko_type_css( 'reading_', 'html body.tk-interior .tk-prose', $faces );
		}
	}
	$css = implode( '', $faces ) . $css . tenkinoko_motion_css();
	if ( $css ) {
		wp_register_style( 'tk-preferences', false, array( 'tenkinoko-interior' ), TENKINOKO_VERSION );
		wp_enqueue_style( 'tk-preferences' );
		wp_add_inline_style( 'tk-preferences', $css );
	}
}
add_action( 'wp_enqueue_scripts', 'tenkinoko_studio_styles', 20 );
