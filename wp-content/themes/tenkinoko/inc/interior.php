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
	return tenkinoko_setting( 'weather_light' ) && ( is_search() || is_404() || is_page() ) ? 'light' : '';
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
		}
		if ( tenkinoko_show_reading_cover() ) {
			wp_enqueue_style( 'tenkinoko-cover', $assets . '/css/cover.css', array( 'tenkinoko-reading-style' ), (string) filemtime( $path . '/css/cover.css' ) );
		}
		if ( ! is_attachment() && ! post_password_required() ) {
			wp_enqueue_script( 'tenkinoko-reading', $assets . '/js/reading.js', array(), (string) filemtime( $path . '/js/reading.js' ), true );
		}
	}
	$scene = tenkinoko_weather_scene();
	if ( 'light' === $scene ) {
		wp_add_inline_style( 'tenkinoko-interior', file_get_contents( $path . '/css/weather-light.css' ) );
	} elseif ( $scene ) {
		wp_enqueue_script( 'tenkinoko-weather', get_theme_file_uri( 'assets/js/weather.js' ), array(), filemtime( get_theme_file_path( 'assets/js/weather.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( 'news' === $scene || 'post' === $scene ) {
		$handle = is_home() ? 'tenkinoko-news' : 'tenkinoko-post';
		wp_add_inline_style( $handle, file_get_contents( $path . '/css/masthead.css' ) );
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'tenkinoko_enqueue_assets' );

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
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">TOP</a></li>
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

/** Estimate the whole post, counting Han characters and space-separated words. */
function tenkinoko_post_minutes() {
	$text  = wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', get_the_ID(), 'raw' ) ) );
	$text  = html_entity_decode( $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
	$words = preg_replace( '/[\p{Han}\p{Hiragana}\p{Katakana}]/u', ' ', $text, -1, $characters );
	return (int) ceil( $characters / tenkinoko_setting( 'speed' ) + preg_match_all( '/[\p{L}\p{N}]+/u', $words ) / 220 );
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
