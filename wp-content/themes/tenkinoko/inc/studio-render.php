<?php
/**
 * Compile validated differences, preserving the native cascade for untouched values.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_body_classes() {
	$classes = array( 'tk-interior' );
	if ( ! tenkinoko_setting( 'motion' ) || ! tenkinoko_setting( 'rain' ) ) {
		$classes[] = 'tk-dry';
	}
	if ( tenkinoko_studio_preview() ) {
		$classes[] = 'tk-preview';
	}
	return $classes;
}

/** The responsive picture always contains one complete composition. */
function tenkinoko_scene( $device ) {
	static $scenes = array();
	if ( ! isset( $scenes[ $device ] ) ) {
		$id   = tenkinoko_setting( $device . '_background' );
		$file = $id ? tenkinoko_studio_media( $id, 'image' ) : false;
		$scenes[ $device ] = array(
			'id'    => $file ? $id : 0,
			'image' => $file ? $file['url'] : get_theme_file_uri( 'assets/images/top/sky-hina-rooftop.jpg' ),
		);
	}
	return $scenes[ $device ];
}

function tenkinoko_scene_alt( $sharing = false ) {
	$alt = tenkinoko_setting( 'alt' );
	if ( '' !== $alt ) {
		return $alt;
	}
	$id = tenkinoko_scene( 'desk' )['id'];
	if ( $id ) {
		return get_post_meta( $id, '_wp_attachment_image_alt', true );
	}
	return $sharing ? __( '天野阳菜背对镜头站在天台上，望向穿过云层的阳光。', 'tenkinoko' ) : __( '天野阳菜站在天台上，望向穿过云层的阳光。', 'tenkinoko' );
}

function tenkinoko_render_scene() {
	$desk  = tenkinoko_scene( 'desk' )['image'];
	$phone = tenkinoko_scene( 'phone' )['image'];
	if ( $desk !== $phone ) {
		printf( '<picture><source media="(max-width:600px)" srcset="%s">', esc_url( $phone ) );
	}
	printf( '<img class="sky-image" src="%s" alt="%s" width="1920" height="1080" fetchpriority="high">', esc_url( $desk ), esc_attr( tenkinoko_scene_alt() ) );
	if ( $desk !== $phone ) {
		echo '</picture>';
	}
	echo '<div class="weather" aria-hidden="true"></div>';
}

/** Keep the original weather selectors, line breaks and highlighted full stop. */
function tenkinoko_print_quote( $device ) {
	$p    = $device . '_';
	$text = tenkinoko_setting( $p . 'title' );
	$stop = str_ends_with( $text, '。' );
	if ( $stop ) {
		$text = substr( $text, 0, -strlen( '。' ) );
	}
	foreach ( explode( "\n", $text ) as $line => $content ) {
		if ( $line ) {
			echo '<br>';
		}
		foreach ( explode( '{weather}', $content ) as $index => $part ) {
			if ( $index ) {
				printf( '<b class="sun">%s</b><b class="rain">%s</b>', esc_html( tenkinoko_setting( $p . 'sun_text' ) ), esc_html( tenkinoko_setting( $p . 'rain_text' ) ) );
			}
			echo esc_html( $part );
		}
	}
	if ( $stop ) {
		echo '<span>。</span>';
	}
}

function tenkinoko_has_two_quotes() {
	foreach ( array( 'title', 'sun_text', 'rain_text' ) as $key ) {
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
	echo '<h1>';
	if ( tenkinoko_has_two_quotes() ) {
		foreach ( array( 'desk', 'phone' ) as $device ) {
			printf( '<span class="tk-quote tk-quote-%s">', esc_attr( $device ) );
			tenkinoko_print_quote( $device );
			echo '</span>';
		}
	} else {
		tenkinoko_print_quote( 'desk' );
	}
	echo '</h1>';
}

function tenkinoko_font_url( $id ) {
	$url = tenkinoko_studio_media( $id, 'font' )['url'];
	return 'url("' . str_replace( array( '"', '<', '>', '\\' ), array( '%22', '%3C', '%3E', '%5C' ), $url ) . '")';
}

function tenkinoko_type_css( $prefix, $selector, &$faces ) {
	$changes = tenkinoko_changes();
	$family  = tenkinoko_setting( $prefix . 'family' );
	$rules   = '';
	if ( 'upload' === $family && ! tenkinoko_studio_media( tenkinoko_setting( $prefix . 'file' ), 'font' ) ) {
		$family = 'auto';
	}
	if ( 'auto' !== $family ) {
		$stack = 'sans' === $family ? 'var(--tk-sans)' : 'var(--tk-serif)';
		if ( 'upload' === $family ) {
			$id = tenkinoko_setting( $prefix . 'file' );
			$faces[ $id ] = '@font-face{font-family:TKLocal' . $id . ';font-display:swap;src:' . tenkinoko_font_url( $id ) . ' format("woff2");font-weight:100 900}';
			$stack = 'TKLocal' . $id . ',' . $stack;
		}
		$rules .= "font-family:$stack;";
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
	$vars = '';
	$css  = '';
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
		$css .= "$body :is(.tk-nav,.tk-site-foot,.tk-main,.sky-content) a:not(.tk-button):is(:hover,:focus-visible){color:var(--tk-hover)}";
	}
	if ( isset( $changes['color_button'] ) ) {
		$css .= "$body :is(.tk-button,.site-search button,.tk-comment-form .submit,.post-password-form input[type=submit]):not(:hover,:active){background:var(--tk-button);border-color:var(--tk-button)}";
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
		// The built-in placeholder depicts the default JPEG only.
		$image .= 'background:none;';
	}
	if ( isset( $c[ $p . 'fit' ] ) ) {
		$image .= 'object-fit:' . $get( 'fit' ) . ';';
	}
	if ( isset( $c[ $p . 'focus_x' ] ) || isset( $c[ $p . 'focus_y' ] ) ) {
		$image .= '--roof-focus:' . $get( 'focus_x' ) . '% ' . $get( 'focus_y' ) . '%;';
	}
	if ( isset( $c[ $p . 'brightness' ] ) || isset( $c[ $p . 'saturation' ] ) ) {
		$css .= 'body:not(.is-raining) .sky-image{filter:saturate(' . $get( 'saturation' ) . '%) brightness(' . $get( 'brightness' ) . '%)}';
	}
	if ( isset( $c[ $p . 'rain_brightness' ] ) || isset( $c[ $p . 'rain_saturation' ] ) ) {
		$css .= '.is-raining .sky-image{filter:saturate(' . $get( 'rain_saturation' ) . '%) brightness(' . $get( 'rain_brightness' ) . '%)}';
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
	$media = 'desk' === $device ? '@media not all and (max-width:600px)' : '@media(max-width:600px)';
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
