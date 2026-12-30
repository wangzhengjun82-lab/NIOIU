<?php
/**
 * 个人站首页。
 *
 * @package Tenkinoko
 */

$initial     = tenkinoko_initial_weather();
$hero_image  = tenkinoko_weather_scenes()[ $initial ]['desk'];
$site_name   = trim( get_bloginfo( 'name' ) ) ?: '个人站';
$description = tenkinoko_setting( 'description' ) ?: get_bloginfo( 'description' ) ?: __( '这里是我的个人网站，欢迎浏览最近发布的文章。', 'tenkinoko' );
$hero_alt    = tenkinoko_scene_alt( true, $initial );
$holiday     = tenkinoko_active_holiday( 'home' );
$festive     = (bool) $holiday;
if ( $festive ) {
	$hero_image = $holiday['art']['desk'];
	$hero_alt   = $holiday['art']['alt'];
}
$news_url    = tenkinoko_news_permalink();
$icp_number  = tenkinoko_setting( 'icp_number' );

add_filter(
	'document_title_parts',
	static function ( $parts ) use ( $site_name ) {
		$parts['title'] = $site_name;
		return $parts;
	}
);
add_action(
	'wp_head',
	static function () use ( $description, $site_name, $hero_alt, $hero_image, $initial, $festive ) {
		?>
	<meta name="description" content="<?php echo esc_attr( $description ); ?>">
	<meta property="og:type" content="website">
	<meta property="og:url" content="<?php echo esc_url( home_url( '/' ) ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $site_name ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
	<meta property="og:image" content="<?php echo esc_url( $hero_image ); ?>">
	<?php if ( ! $festive && ! tenkinoko_scene( 'desk', $initial )['id'] ) : ?>
	<meta property="og:image:width" content="<?php echo 'sunny' === $initial ? 1920 : 1664; ?>">
	<meta property="og:image:height" content="<?php echo 'sunny' === $initial ? 1080 : 936; ?>">
	<?php endif; ?>
	<meta property="og:image:alt" content="<?php echo esc_attr( $hero_alt ); ?>">
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo esc_attr( $site_name ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( $description ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( $hero_image ); ?>">
	<meta name="twitter:image:alt" content="<?php echo esc_attr( $hero_alt ); ?>">
		<?php
	}
);
get_header();
?>
<main id="content" class="sky-content tk-frame" tabindex="-1">
	<div class="sky-copy">
		<?php tenkinoko_render_quote(); ?>
		<?php if ( $news_url ) : ?>
			<a class="sky-enter" href="<?php echo esc_url( $news_url ); ?>"><?php echo esc_html( tenkinoko_setting( 'enter' ) ); ?>
				<svg aria-hidden="true" width="40" height="16" viewBox="0 0 40 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M0 9h38l-9-7"/></svg>
			</a>
		<?php endif; ?>
	</div>
	<div class="weather-controls">
		<?php if ( tenkinoko_setting( 'weather_manual' ) && ! tenkinoko_forced_weather() ) : ?>
		<button hidden type="button" class="weather-switch" aria-label="切换天气">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
				<g class="sun"><circle cx="12" cy="12" r="5"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2"/></g>
				<path class="rain" d="M6 15a4 4 0 0 1 0-8 6 6 0 0 1 12 1 3.5 3.5 0 1 1 0 7M9 13l-3 7m8-7-4 9m8-6-2 5"/>
				<path class="cloudy" d="M6 18a4.5 4.5 0 1 1 .6-9A6 6 0 0 1 18 9.5a4.3 4.3 0 1 1 .4 8.5H6Z"/>
				<path class="snowy" d="M12 2v20M3.3 7l17.4 10M3.3 17 20.7 7M9 4l3 3 3-3M9 20l3-3 3 3M4 10l3.5-.6L7 6M17 18l-.5-3.4L20 14M4 14l3.5.6L7 18M17 6l-.5 3.4L20 10"/>
			</svg>
			<span>晴天</span>
		</button>
		<button hidden type="button" class="weather-auto" title="清除手动天气偏好">恢复默认</button>
		<span class="weather-status" role="status" data-loading="<?php esc_attr_e( '正在加载', 'tenkinoko' ); ?>" data-failed="<?php esc_attr_e( '加载失败，已保留当前天气', 'tenkinoko' ); ?>"></span>
		<?php endif; ?>
		<?php tenkinoko_weather_credits(); ?>
	</div>
</main>
</div>
<?php if ( preg_match( '/\S/u', $icp_number ) ) : ?>
<footer class="sky-icp">
	<a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $icp_number ); ?></a>
</footer>
<?php endif; ?>
<?php get_footer(); ?>
