<?php
/**
 * 个人站首页。
 *
 * @package Tenkinoko
 */

$hero_image  = get_template_directory_uri() . '/assets/images/top/sky-hina-rooftop.jpg';
$site_name   = trim( get_bloginfo( 'name' ) ) ?: '个人站';
$description = '这里是我的个人网站，欢迎浏览最近发布的文章。';
$hero_alt    = '天野阳菜背对镜头站在天台上，望向穿过云层的阳光。';
$news_id     = (int) get_option( 'page_for_posts' );
$news_url    = $news_id && 'publish' === get_post_status( $news_id ) ? get_permalink( $news_id ) : '';

add_filter(
	'document_title_parts',
	static function ( $parts ) use ( $site_name ) {
		$parts['title'] = $site_name;
		return $parts;
	}
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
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
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>

	<a class="skip-link" href="#content">跳到主要内容</a>
	<header class="site-header frame">
		<a class="wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="wordmark-sun" aria-hidden="true"></span>
			<span><?php echo esc_html( $site_name ); ?></span>
		</a>
		<nav class="site-nav" aria-label="主导航">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'site-nav-list',
					'fallback_cb'    => 'tenkinoko_fallback_menu',
					'depth'          => 1,
				)
			);
			?>
		</nav>
	</header>

	<main id="content" class="hero frame">
		<div class="hero-heading">
			<h1>今天，<span>想看点什么？</span></h1>
		</div>

		<div class="hero-art">
			<img class="hero-sky" src="<?php echo esc_url( $hero_image ); ?>" alt="<?php echo esc_attr( $hero_alt ); ?>" width="1920" height="1080" fetchpriority="high">
		</div>

		<div class="hero-actions">
			<?php if ( $news_url ) : ?>
				<a class="news-link" href="<?php echo esc_url( $news_url ); ?>">
					<span>看最新动态</span>
					<span class="news-arrow" aria-hidden="true">→</span>
				</a>
			<?php endif; ?>
		</div>
	</main>

	<footer class="site-footer frame">
		<small>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?></small>
	</footer>

	<?php wp_footer(); ?>
</body>
</html>
