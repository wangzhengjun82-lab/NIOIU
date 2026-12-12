<?php
/**
 * 个人站首页。
 *
 * @package Tenkinoko
 */

$hero_image  = get_template_directory_uri() . '/assets/images/top/sky-hina-rooftop.jpg';
$site_name   = trim( get_bloginfo( 'name' ) ) ?: '个人站';
$description = get_bloginfo( 'description' ) ?: '这里是我的个人网站，欢迎浏览最近发布的文章。';
$hero_alt    = '天野阳菜背对镜头站在天台上，望向穿过云层的阳光。';
$news_url    = tenkinoko_news_permalink();

add_filter(
	'document_title_parts',
	static function ( $parts ) use ( $site_name ) {
		$parts['title'] = $site_name;
		return $parts;
	}
);
add_action(
	'wp_head',
	static function () use ( $description, $site_name, $hero_alt, $hero_image ) {
		?>
	<meta name="description" content="<?php echo esc_attr( $description ); ?>">
	<meta property="og:type" content="website">
	<meta property="og:url" content="<?php echo esc_url( home_url( '/' ) ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $site_name ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
	<meta property="og:image" content="<?php echo esc_url( $hero_image ); ?>">
	<meta property="og:image:width" content="1920">
	<meta property="og:image:height" content="1080">
	<meta property="og:image:alt" content="<?php echo esc_attr( $hero_alt ); ?>">
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo esc_attr( $site_name ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( $description ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( $hero_image ); ?>">
	<meta name="twitter:image:alt" content="<?php echo esc_attr( $hero_alt ); ?>">
		<?php
	}
);
$latest = get_posts( array( 'numberposts' => 3, 'post_status' => 'publish' ) );
get_header();
?>
<main id="content" class="sky-content tk-frame" tabindex="-1">
	<div class="sky-copy">
		<p class="kicker" lang="en">Weathering with You</p>
		<h1>此刻，<br><b>天晴了</b><span>。</span></h1>
		<a class="sky-enter" href="<?php echo esc_url( $news_url ?: '#journal' ); ?>">浏览文章
			<svg aria-hidden="true" width="40" height="16" viewBox="0 0 40 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M0 9h38l-9-7"/></svg>
		</a>
	</div>
	<div class="sky-foot">
		<a href="#journal" aria-label="向下浏览最新文章"><span aria-hidden="true"></span>SCROLL</a>
		<button hidden type="button" class="weather-switch" aria-label="切换晴天与雨天" aria-pressed="false">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
				<g class="sun"><circle cx="12" cy="12" r="5"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2"/></g>
				<path class="rain" d="M6 15a4 4 0 0 1 0-8 6 6 0 0 1 12 1 3.5 3.5 0 1 1 0 7M9 13l-3 7m8-7-4 9m8-6-2 5"/>
			</svg>
			<span>晴天</span>
		</button>
	</div>
</main>
</div>
<section class="journal tk-frame" id="journal">
	<header><h2>最新文章</h2><?php if ( $news_url ) : ?><a class="tk-path" href="<?php echo esc_url( $news_url ); ?>">全部文章 →</a><?php endif; ?></header>
	<?php
	foreach ( $latest as $post ) {
		setup_postdata( $post );
		get_template_part( 'template-parts/content', 'list' );
	}
	wp_reset_postdata();
	if ( ! $latest ) {
		get_template_part( 'template-parts/content', 'none' );
	}
	?>
</section>
<?php get_footer(); ?>
