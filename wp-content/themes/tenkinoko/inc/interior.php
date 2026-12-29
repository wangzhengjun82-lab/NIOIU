<?php
/**
 * Front-end assets and template helpers.
 *
 * @package Tenkinoko
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Map the queried template to its rendering capability, independently of the forecast. */
function tenkinoko_weather_scene() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_home() ) {
		return 'news';
	}
	if ( is_singular( 'post' ) ) {
		return 'post';
	}
	if ( is_search() ) {
		return 'search';
	}
	if ( is_404() ) {
		return 'lost';
	}
	return is_archive() || is_singular() ? 'light' : '';
}

function tenkinoko_enqueue_assets() {
	$assets = get_template_directory_uri() . '/assets';
	$path   = get_template_directory() . '/assets';
	$front  = is_front_page();

	wp_enqueue_style( 'tenkinoko-interior', $assets . '/css/interior.css', array(), (string) filemtime( $path . '/css/interior.css' ) );
	wp_enqueue_script( 'tenkinoko-interior-nav', $assets . '/js/interior-nav.js', array(), (string) filemtime( $path . '/js/interior-nav.js' ), true );

	if ( $front ) {
		wp_enqueue_style( 'tenkinoko-front', get_theme_file_uri( 'assets/css/front-page.css' ), array( 'tenkinoko-interior' ), filemtime( get_theme_file_path( 'assets/css/front-page.css' ) ) );
	}
	if ( is_404() ) {
		wp_enqueue_style( 'tenkinoko-404', $assets . '/css/404.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/404.css' ) );
	}
	if ( ! $front && ( is_home() || is_archive() ) ) {
		wp_enqueue_style( 'tenkinoko-news', $assets . '/css/news.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/news.css' ) );
		if ( is_home() || is_category() ) {
			wp_enqueue_script( 'tenkinoko-category-filter', $assets . '/js/category-filter.js', array(), (string) filemtime( $path . '/js/category-filter.js' ), true );
		}
	}
	if ( is_search() ) {
		wp_enqueue_style( 'tenkinoko-search', $assets . '/css/search.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/search.css' ) );
	}

	if ( ! $front && is_singular() ) {
		wp_enqueue_style( 'tenkinoko-reading-style', $assets . '/css/reading.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/reading.css' ) );
		if ( is_singular( 'post' ) ) {
			wp_enqueue_style( 'tenkinoko-post', $assets . '/css/post.css', array( 'tenkinoko-reading-style' ), (string) filemtime( $path . '/css/post.css' ) );
			add_filter( 'render_block_core/image', 'tenkinoko_image_zoom_preference', 10, 2 );
		}
		if ( tenkinoko_show_reading_cover() || tenkinoko_has_post_images() ) {
			wp_enqueue_style( 'tenkinoko-cover', $assets . '/css/cover.css', array( 'tenkinoko-reading-style' ), (string) filemtime( $path . '/css/cover.css' ) );
		}
		if ( ! is_attachment() && ! post_password_required() ) {
			wp_enqueue_script( 'tenkinoko-reading', $assets . '/js/reading.js', array(), (string) filemtime( $path . '/js/reading.js' ), true );
		}
	}
	$scene = tenkinoko_weather_scene();
	if ( $scene && ! $front ) {
		wp_add_inline_style( 'tenkinoko-interior', file_get_contents( $path . '/css/weather-light.css' ) );
	}
	if ( $scene && tenkinoko_weather_controller_needed( $scene ) ) {
		wp_enqueue_script( 'tenkinoko-weather', get_theme_file_uri( 'assets/js/weather.js' ), array(), filemtime( get_theme_file_path( 'assets/js/weather.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( 'news' === $scene || 'post' === $scene ) {
		$handle = is_home() ? 'tenkinoko-news' : 'tenkinoko-post';
		wp_add_inline_style( $handle, file_get_contents( $path . '/css/masthead.css' ) );
	}
	if ( ! $front && is_singular() && ! post_password_required() && ( comments_open() || get_comments_number() ) ) {
		wp_enqueue_style( 'tenkinoko-comments', $assets . '/css/comments.css', array( 'tenkinoko-reading-style' ), (string) filemtime( $path . '/css/comments.css' ) );
		if ( comments_open() && get_comments_number() && get_option( 'thread_comments' ) && ( is_user_logged_in() || ! get_option( 'comment_registration' ) ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'tenkinoko_enqueue_assets' );

/** Reserve the collapsed index before the footer script checks rendered headings. */
function tenkinoko_expect_post_index() {
	$content = get_the_content();
	$count   = preg_match_all( '/<h[2-4]\b/i', $content );
	return $count >= 5 || ( $count >= 3 && mb_strlen( wp_strip_all_tags( $content ), 'UTF-8' ) >= 480 );
}

/** Core renders an explicit opt-out the same as a plain unlinked image. */
function tenkinoko_image_zoom_preference( $html, $block ) {
	if ( false !== ( $block['attrs']['lightbox']['enabled'] ?? null ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$image = new WP_HTML_Tag_Processor( $html );
	if ( $image->next_tag( 'img' ) ) {
		$image->set_attribute( 'data-tk-no-zoom', '' );
		return $image->get_updated_html();
	}
	return $html;
}

/** Posts can have a gallery without a separate featured image. */
function tenkinoko_has_post_images() {
	if ( ! is_singular( 'post' ) || post_password_required() ) {
		return false;
	}
	$content = get_post()->post_content;
	return false !== stripos( $content, '<img' ) || has_block( 'core/gallery', $content )
		|| has_block( 'core/post-featured-image', $content ) || has_shortcode( $content, 'gallery' );
}

/**
 * Share the same ~2x cover on narrow phones, even at 3x DPR. Keep the
 * original WordPress image, attributes, desktop srcset and viewer URL.
 */
function tenkinoko_phone_cover( $html ) {
	if ( ! $html || ! class_exists( 'WP_HTML_Tag_Processor' ) || ! preg_match( '/^\s*<img\s[^>]+>\s*$/i', $html ) ) {
		return $html;
	}
	$image = new WP_HTML_Tag_Processor( $html );
	if ( ! $image->next_tag( 'IMG' ) ) {
		return $html;
	}
	$set = $image->get_attribute( 'srcset' );
	// Use only a candidate actually supplied by WordPress or the site's CDN.
	if ( ! is_string( $set ) || ! preg_match( '/(?:^|,\s*)([^,\s]+) 768w(?:,|$)/', $set, $match ) ) {
		return $html;
	}
	$url = esc_url( $match[1] );
	if ( ! $url ) {
		return $html;
	}
	return '<picture><source media="(max-width:430px) and (min-resolution:2dppx)" srcset="' . $url . '">' . $html . '</picture>';
}

/** Keep the author's in-text placement when a post reuses its NEWS thumbnail. */
function tenkinoko_show_reading_cover() {
	$id = (int) get_post_thumbnail_id();
	if ( ! tenkinoko_setting( 'cover' ) || ! $id || is_attachment() || post_password_required() ) {
		return false;
	}
	if ( ! is_singular( 'post' ) ) {
		return true;
	}

	$content = get_post_field( 'post_content', get_the_ID(), 'raw' );
	if ( has_block( 'core/post-featured-image', $content ) ) {
		return false;
	}
	// The attachment class is stable across WordPress image sizes and CDNs.
	return ! preg_match( '/<img\b[^>]*\bwp-image-' . $id . '\b/i', $content );
}

function tenkinoko_register_interior_sidebar() {
	register_sidebar(
		array(
			'id'            => 'tenkinoko-reading',
			'name'          => __( '内页侧栏', 'tenkinoko' ),
			'description'   => __( '在文章和页面的阅读区旁显示小工具。', 'tenkinoko' ),
			'before_widget' => '<section id="%1$s" class="tk-widget widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2>',
			'after_title'   => '</h2>',
			'show_in_rest'  => true,
		)
	);
}
add_action( 'widgets_init', 'tenkinoko_register_interior_sidebar' );

function tenkinoko_news_permalink() {
	$id = (int) get_option( 'page_for_posts' );
	return $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
}

function tenkinoko_posts_pagination() {
	$args = array(
		'mid_size'  => 1,
		'prev_text' => '← ' . esc_html__( '上一页', 'tenkinoko' ),
		'next_text' => esc_html__( '下一页', 'tenkinoko' ) . ' →',
	);
	if ( is_search() ) {
		$args['screen_reader_text'] = __( '搜索结果分页', 'tenkinoko' );
	}
	the_posts_pagination( $args );
}

function tenkinoko_interior_fallback_menu() {
	?>
	<ul class="tk-menu">
		<li><a class="tk-home-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">TOP</a></li>
		<?php wp_list_pages( array( 'title_li' => '', 'depth' => 2, 'exclude' => (string) get_option( 'page_on_front' ) ) ); ?>
	</ul>
	<?php
}

function tenkinoko_entry_title( $post = 0 ) {
	$title = get_the_title( $post );
	return '' !== $title ? $title : __( '无标题', 'tenkinoko' );
}

function tenkinoko_interior_taxonomies() {
	$type = get_post_type();
	if ( 'post' === $type ) {
		return array( 'category', 'post_tag' );
	}

	return array_keys( get_object_taxonomies( $type, 'objects' ) );
}

function tenkinoko_is_visible_term( $term ) {
	return 'category' !== $term->taxonomy || 'uncategorized' !== $term->slug;
}

function tenkinoko_entry_terms( $taxonomy, $limit = 0 ) {
	$definition = get_taxonomy( $taxonomy );
	$terms      = get_the_terms( get_the_ID(), $taxonomy );

	if ( ! $definition || ! $definition->publicly_queryable || empty( $terms ) || is_wp_error( $terms ) ) {
		return;
	}

	$terms = array_filter( $terms, 'tenkinoko_is_visible_term' );
	if ( $limit ) {
		$terms = array_slice( $terms, 0, $limit );
	}

	foreach ( $terms as $term ) {
		$url = get_term_link( $term );
		if ( ! is_wp_error( $url ) ) {
			printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $term->name ) );
		}
	}
}

/**
 * Estimate the post's reading time from its effective text.
 *
 * Returns 0 when there is no meaningful text (for example an image-only post),
 * which the template uses to hide the reading time.
 */
function tenkinoko_post_minutes() {
	$text = get_post_field( 'post_content', get_the_ID(), 'raw' );
	$text = strip_shortcodes( $text );
	// Drop script/style blocks together with their contents.
	$text = preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $text );
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES, get_bloginfo( 'charset' ) );

	// Count Han/Hiragana/Katakana characters and remaining word-like sequences separately.
	$words = preg_replace( '/[\p{Han}\p{Hiragana}\p{Katakana}]/u', ' ', $text, -1, $characters );
	$words = preg_match_all( '/[\p{L}\p{N}]+/u', $words );

	return (int) ceil( $characters / tenkinoko_setting( 'speed' ) + $words / 220 );
}

/** Choose a composition using the displayed attachment, without generating hard crops. */
function tenkinoko_cover_shape() {
	$meta = wp_get_attachment_metadata( get_post_thumbnail_id() );
	if ( empty( $meta['width'] ) || empty( $meta['height'] ) ) {
		return 'compact';
	}
	$ratio = $meta['width'] / $meta['height'];
	if ( max( $meta['width'], $meta['height'] ) < 480 ) {
		return 'compact';
	}
	if ( $ratio >= 2.35 ) {
		return 'panorama';
	}
	if ( $ratio < 1.25 ) {
		return 'upright';
	}
	return 'landscape';
}
