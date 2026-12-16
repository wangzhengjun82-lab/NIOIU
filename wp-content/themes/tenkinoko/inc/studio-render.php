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
	if ( 'repeat' === tenkinoko_setting( 'reveal_trigger' ) ) {
		$classes[] = 'tk-replay';
	}
	if ( tenkinoko_studio_preview() ) {
		$classes[] = 'tk-preview';
	}
	return $classes;
}

function tenkinoko_scene( $device ) {
	static $scenes = array();
	if ( isset( $scenes[ $device ] ) ) {
		return $scenes[ $device ];
	}
	$p       = $device . '_';
	$changes = tenkinoko_changes();
	$visible = tenkinoko_setting( $p . 'visible' );
	$figure  = tenkinoko_setting( $p . 'figure' );
	$bg      = tenkinoko_setting( $p . 'background' );
	if ( $figure && ! tenkinoko_studio_media( $figure, 'image' ) ) {
		$figure = 0;
	}
	if ( $bg && ! tenkinoko_studio_media( $bg, 'image' ) ) {
		$bg = 0;
	}
	$split   = ! $visible || $figure || $bg || ( tenkinoko_home_motion() && tenkinoko_setting( 'actor_on' ) );
	foreach ( array( 'x', 'y', 'scale', 'layer', 'blur', 'brightness', 'saturation', 'fit', 'focus_x', 'focus_y' ) as $prop ) {
		$split = $split || isset( $changes[ $p . $prop ] );
	}
	$image = $bg ? tenkinoko_studio_media( $bg, 'image' )['url'] : get_theme_file_uri( 'assets/images/top/' . ( $split ? 'rooftop-empty.webp' : 'sky-hina-rooftop.jpg' ) );
	$actor = $split && $visible;
	$scenes[ $device ] = compact( 'image', 'actor', 'figure', 'split', 'bg' );
	return $scenes[ $device ];
}

function tenkinoko_scene_alt( $device ) {
	$scene = tenkinoko_scene( $device );
	return tenkinoko_setting( 'alt' ) ?: ( $scene['bg'] ? get_post_meta( $scene['bg'], '_wp_attachment_image_alt', true )
		: ( $scene['split'] ? __( '云层间的阳光照亮天台。', 'tenkinoko' ) : __( '天野阳菜站在天台上，望向穿过云层的阳光。', 'tenkinoko' ) ) );
}

function tenkinoko_render_scene() {
	$desk  = tenkinoko_scene( 'desk' );
	$phone = tenkinoko_scene( 'phone' );
	$pair  = $desk['image'] !== $phone['image'];
	if ( $pair ) {
		printf( '<picture><source media="(max-width:600px)" srcset="%s">', esc_url( $phone['image'] ) );
	}
	printf( '<img class="sky-image" src="%s" alt="%s" width="1920" height="1080" fetchpriority="high">', esc_url( $desk['image'] ), esc_attr( tenkinoko_scene_alt( 'desk' ) ) );
	if ( $pair ) {
		echo '</picture>';
	}
	foreach ( array( 'desk' => $desk, 'phone' => $phone ) as $device => $scene ) {
		if ( $scene['actor'] ) {
			printf( '<div class="sky-actor for-%s%s" aria-hidden="true"></div>', esc_attr( $device ), $scene['figure'] ? '' : ' is-original' );
		}
	}
	echo '<div class="weather" aria-hidden="true"></div>';
}

function tenkinoko_quote_text( $text ) {
	$weather = '<b class="sun">' . esc_html__( '天晴了', 'tenkinoko' ) . '</b><b class="rain">' . esc_html__( '下雨了', 'tenkinoko' ) . '</b>';
	return str_replace( array( "\n", '{weather}' ), array( '<br>', $weather ), esc_html( $text ) );
}

function tenkinoko_has_two_quotes() {
	foreach ( array( 'show_quote', 'title', 'subtitle' ) as $key ) {
		if ( tenkinoko_setting( 'desk_' . $key ) !== tenkinoko_setting( 'phone_' . $key ) ) {
			return true;
		}
	}
	return false;
}

function tenkinoko_render_quote() {
	$pair = tenkinoko_has_two_quotes();
	foreach ( $pair ? array( 'desk', 'phone' ) : array( 'desk' ) as $device ) {
		if ( ! tenkinoko_setting( $device . '_show_quote' ) ) {
			continue;
		}
		$title = tenkinoko_quote_text( tenkinoko_setting( $device . '_title' ) );
		$sub   = tenkinoko_setting( $device . '_subtitle' );
		echo $pair ? '<h1 class="for-' . esc_attr( $device ) . '">' : '<h1>';
		// All text is escaped before introducing the fixed weather tags.
		echo preg_replace( '/。$/u', '<span>。</span>', $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $sub ) {
			echo '<span class="sky-sub">' . tenkinoko_quote_text( $sub ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</h1>';
	}
}

function tenkinoko_css_url( $id, $type ) {
	$url = tenkinoko_studio_media( $id, $type )['url'];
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
		if ( 'song' === $family ) {
			$stack = '"TK Song",' . $stack;
			wp_enqueue_style( 'tk-song', get_theme_file_uri( 'assets/fonts/article-serif/song.css' ), array(), TENKINOKO_VERSION );
		} elseif ( 'upload' === $family ) {
			$id = tenkinoko_setting( $prefix . 'file' );
			$faces[ $id ] = '@font-face{font-family:TKLocal' . $id . ';font-display:swap;src:' . tenkinoko_css_url( $id, 'font' ) . ' format("woff2");font-weight:100 900}';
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
	foreach ( array( 'primary' => 'tk-blue', 'accent' => 'sun', 'paper' => 'tk-paper', 'sheet' => 'tk-sheet', 'ink' => 'tk-ink', 'rule' => 'tk-rule', 'muted' => 'tk-muted', 'heading' => 'tk-heading', 'link' => 'tk-link', 'hover' => 'tk-hover', 'button' => 'tk-button', 'selection' => 'tk-selection' ) as $key => $name ) {
		if ( isset( $changes[ 'color_' . $key ] ) ) {
			$vars .= '--' . $name . ':' . $changes[ 'color_' . $key ] . ';';
		}
	}
	if ( ! $vars ) {
		return '';
	}
	$body = 'html:root body.tk-interior';
	$css  = "$body,$body.blog.is-raining{{$vars}}";
	if ( isset( $changes['color_paper'] ) && is_404() ) {
		$paper = $changes['color_paper'];
		$css  .= "$body.error404{--lost-top:{$paper}f5;--lost-base:{$paper}99}";
	}
	if ( isset( $changes['color_primary'] ) ) {
		$css .= "$body :is(.tk-site-head,.tk-post-intro){--tk-blue:inherit;}$body .tk-search-hero{--shore:var(--tk-blue)}$body .sky-enter{color:var(--tk-blue)}";
	}
	if ( isset( $changes['color_heading'] ) ) {
		$css .= "$body :is(h1,h2,h3,h4,h5,h6,.tk-title-mark),$body .tk-entry h2 a,$body .post-navigation strong{color:var(--tk-heading)}";
	}
	if ( isset( $changes['color_ink'] ) ) {
		$css .= "$body{--news-copy:var(--tk-ink)}";
	}
	if ( isset( $changes['color_muted'] ) ) {
		$css .= "$body .tk-post-intro .tk-byline{color:var(--tk-muted)}";
	}
	if ( isset( $changes['color_sheet'] ) ) {
		$css .= "$body :is(.tk-prose,.tk-entry,.tk-search-card,.tk-empty,.tk-lost-actions,.tk-guest-reply){background:var(--tk-sheet)}";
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
		$css .= "$body :is(.tk-button,.site-search button,.tk-comment-form .submit,.tk-prose .wp-block-button__link:not(.has-background),.sky-enter,.post-password-form input[type=submit]):not(:hover,:active){background:var(--tk-button);border-color:var(--tk-button);color:white}";
	}
	if ( isset( $changes['color_selection'] ) ) {
		$css .= "$body ::selection{background:var(--tk-selection);color:var(--tk-ink)}";
	}
	return $css;
}

function tenkinoko_scene_css( $device, &$faces ) {
	$p      = $device . '_';
	$c      = tenkinoko_changes();
	$scene  = tenkinoko_scene( $device );
	$get    = static function ( $key ) use ( $p ) {
		return tenkinoko_setting( $p . $key );
	};
	$css    = '';
	$image  = '';
	if ( $scene['split'] ) {
		$image .= 'background:none;';
	}
	if ( isset( $c[ $p . 'fit' ] ) ) {
		$image .= 'object-fit:' . $get( 'fit' ) . ';';
	}
	if ( isset( $c[ $p . 'focus_x' ] ) || isset( $c[ $p . 'focus_y' ] ) ) {
		$image .= '--roof-focus:' . $get( 'focus_x' ) . '% ' . $get( 'focus_y' ) . '%;';
	}
	if ( isset( $c[ $p . 'brightness' ] ) || isset( $c[ $p . 'saturation' ] ) || $get( 'blur' ) ) {
		$filter = 'saturate(' . $get( 'saturation' ) . '%) brightness(' . $get( 'brightness' ) . '%) blur(' . $get( 'blur' ) . 'px)';
		$image .= "filter:$filter;";
		$css   .= ".is-raining .sky-stage .sky-image{filter:$filter saturate(.474576) brightness(.66)}";
	}
	if ( $image ) {
		$css .= ".sky-stage .sky-image{{$image}}";
	}
	if ( $get( 'veil_alpha' ) ) {
		$css .= '.sky-stage::after{background-color:' . $get( 'veil' ) . sprintf( '%02x', round( 2.55 * $get( 'veil_alpha' ) ) ) . '}';
	}
	if ( $scene['actor'] ) {
		$z = array( 'back' => -2, 'mid' => 0, 'front' => 2 );
		$css .= '.sky-actor{--actor-x:' . $get( 'x' ) . '%;--actor-y:' . $get( 'y' ) . '%;--actor-z:' . $z[ $get( 'layer' ) ] . ';--actor-scale:' . ( $get( 'scale' ) / 100 ) . ';';
		$css .= $scene['figure'] ? '--actor-image:' . tenkinoko_css_url( $scene['figure'], 'image' ) . ';}' : '}';
	}
	$selector = 'html:root body.tk-interior .sky-copy h1';
	$css     .= tenkinoko_type_css( $p . 'quote_', $selector, $faces );
	$quote    = '';
	if ( isset( $c[ $p . 'quote_color' ] ) ) {
		$quote .= 'color:' . $get( 'quote_color' ) . ';';
	}
	if ( $get( 'quote_x' ) || $get( 'quote_y' ) ) {
		$quote .= 'translate:' . $get( 'quote_x' ) . 'vw ' . $get( 'quote_y' ) . 'vh;';
	}
	if ( 100 !== $get( 'opacity' ) ) {
		$quote .= 'opacity:' . ( $get( 'opacity' ) / 100 ) . ';';
	}
	if ( 'left' !== $get( 'align' ) ) {
		$quote .= 'text-align:' . $get( 'align' ) . ';';
	}
	if ( $quote ) {
		$css .= "$selector{{$quote}}";
	}
	if ( $get( 'subtitle' ) ) {
		$css .= ".sky-copy h1 .sky-sub{font-size:" . $get( 'sub_size' ) . 'px}';
	}
	if ( ! $css ) {
		return '';
	}
	return ( 'desk' === $device ? '@media not all and (max-width:600px)' : '@media(max-width:600px)' ) . '{' . $css . '}';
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
		if ( tenkinoko_has_two_quotes() || tenkinoko_scene( 'desk' )['split'] || tenkinoko_scene( 'phone' )['split']
			|| tenkinoko_setting( 'desk_subtitle' ) || isset( $c['desk_quote_x'] ) || isset( $c['phone_quote_x'] ) ) {
			wp_enqueue_style( 'tenkinoko-scene', get_theme_file_uri( 'assets/css/scene.css' ), array( 'tenkinoko-front' ), filemtime( get_theme_file_path( 'assets/css/scene.css' ) ) );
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
