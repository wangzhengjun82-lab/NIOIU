<?php
/**
 * Resources and data helpers for secondary pages.
 *
 * @package Tenkinoko
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tenkinoko_enqueue_interior_assets() {
	$assets = get_template_directory_uri() . '/assets';
	$path   = get_template_directory() . '/assets';

	wp_enqueue_style( 'tenkinoko-interior', $assets . '/css/interior.css', array(), (string) filemtime( $path . '/css/interior.css' ) );
	wp_enqueue_script( 'tenkinoko-interior-nav', $assets . '/js/interior-nav.js', array(), (string) filemtime( $path . '/js/interior-nav.js' ), true );

	if ( ! is_front_page() && ( is_home() || is_archive() ) ) {
		wp_enqueue_style( 'tenkinoko-news', $assets . '/css/news.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/news.css' ) );
	}
	if ( ! is_front_page() && ( is_home() || is_category() ) ) {
		wp_enqueue_script( 'tenkinoko-category-filter', $assets . '/js/category-filter.js', array(), (string) filemtime( $path . '/js/category-filter.js' ), true );
	}
	if ( is_search() ) {
		wp_enqueue_style( 'tenkinoko-search', $assets . '/css/search.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/search.css' ) );
	}

	if ( ! is_front_page() && is_singular() ) {
		wp_enqueue_style( 'tenkinoko-reading-style', $assets . '/css/reading.css', array( 'tenkinoko-interior' ), (string) filemtime( $path . '/css/reading.css' ) );
	}
	if ( is_singular( 'post' ) && ! is_front_page() ) {
		wp_enqueue_style( 'tenkinoko-post', $assets . '/css/post.css', array( 'tenkinoko-reading-style' ), (string) filemtime( $path . '/css/post.css' ) );
	}

	if ( ! is_front_page() && is_singular() && ! is_attachment() && ! post_password_required() ) {
		if ( tenkinoko_show_reading_cover() ) {
			wp_enqueue_style( 'tenkinoko-cover', $assets . '/css/cover.css', array( 'tenkinoko-reading-style' ), (string) filemtime( $path . '/css/cover.css' ) );
		}
		wp_enqueue_script( 'tenkinoko-reading', $assets . '/js/reading.js', array(), (string) filemtime( $path . '/js/reading.js' ), true );
	}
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
