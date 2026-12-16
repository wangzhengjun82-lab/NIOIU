<?php
/**
 * Missing page with local navigation and search.
 *
 * @package Tenkinoko
 */

$theme_url = get_template_directory_uri();
$news_url  = tenkinoko_news_permalink();

wp_enqueue_style(
	'tenkinoko-404',
	$theme_url . '/assets/css/404.css',
	array( 'tenkinoko-interior' ),
	(string) filemtime( get_template_directory() . '/assets/css/404.css' )
);

get_header();
?>
<section class="tk-lost" aria-labelledby="tk-lost-title">
	<header class="tk-lost-intro">
		<h1 id="tk-lost-title">
			<span class="tk-title-mark"><span>404</span></span>
			<span class="tk-title-caption"><?php echo esc_html( tenkinoko_setting( 'lost_title' ) ); ?></span>
		</h1>
		<p><?php echo esc_html( tenkinoko_setting( 'lost_note' ) ); ?></p>
	</header>

	<div class="tk-lost-actions">
		<nav aria-label="<?php esc_attr_e( '页面导航', 'tenkinoko' ); ?>">
			<a class="tk-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( '返回首页', 'tenkinoko' ); ?></a>
			<?php if ( $news_url ) : ?>
				<a class="tk-lost-news" href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( '浏览 NEWS', 'tenkinoko' ); ?> <span aria-hidden="true">↗</span></a>
			<?php endif; ?>
		</nav>
		<?php get_search_form(); ?>
	</div>
</section>
<?php get_footer(); ?>
