<?php
/**
 * The 404 page.
 *
 * @package Tenkinoko
 */

$theme_url = get_template_directory_uri();
$scene_url = $theme_url . '/assets/images/interior';
$news_url  = tenkinoko_news_permalink();

wp_enqueue_style(
	'tenkinoko-404',
	$theme_url . '/assets/css/404.css',
	array( 'tenkinoko-interior' ),
	(string) filemtime( get_template_directory() . '/assets/css/404.css' )
);

get_header();
?>
<section class="tk-lost" aria-labelledby="tk-lost-title tk-lost-status">
	<header class="tk-frame tk-lost-intro">
		<h1 id="tk-lost-title">404</h1>
		<div class="tk-lost-message">
			<p class="tk-lost-status" id="tk-lost-status"><?php esc_html_e( '页面未找到', 'tenkinoko' ); ?></p>
			<p class="tk-lost-note"><?php esc_html_e( '你寻找的页面可能已移动，或不再存在。', 'tenkinoko' ); ?></p>
		</div>
	</header>

	<picture class="tk-frame tk-lost-scene">
		<source media="(min-width: 641px)" srcset="<?php echo esc_url( $scene_url . '/lost-waterfront-wide.webp' ); ?>" width="1600" height="900">
		<img src="<?php echo esc_url( $scene_url . '/lost-waterfront.webp' ); ?>" width="1120" height="840" alt="<?php esc_attr_e( '雨幕下，一个人站在水边，望向远处的桥和城市。', 'tenkinoko' ); ?>" fetchpriority="high">
	</picture>

	<div class="tk-frame tk-lost-actions">
		<nav aria-label="<?php esc_attr_e( '页面导航', 'tenkinoko' ); ?>">
			<a class="tk-lost-home" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( '返回首页', 'tenkinoko' ); ?></a>
			<?php if ( $news_url ) : ?>
				<a href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( '浏览 NEWS', 'tenkinoko' ); ?> <span aria-hidden="true">↗</span></a>
			<?php endif; ?>
		</nav>
		<?php get_search_form(); ?>
	</div>
</section>
<?php get_footer(); ?>
