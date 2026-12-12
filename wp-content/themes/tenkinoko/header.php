<?php
/**
 * 站点头部：左侧竖排导航 + 右侧内容区
 *
 * @package Tenkinoko
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( is_front_page() ) : ?>
	<script>
	// Decide before first paint, including when returning before the opening has finished.
	(function () {
		const home = new URL(<?php echo wp_json_encode( home_url( '/' ) ); ?>);
		const key = 'tenkinoko:intro:' + home.pathname;
		const navigation = performance.getEntriesByType('navigation')[0];
		const referrer = document.referrer && new URL(document.referrer);
		let returning = navigation?.type === 'back_forward' ||
			(referrer && referrer.origin === home.origin && referrer.pathname.startsWith(home.pathname));
		try {
			returning = returning || sessionStorage.getItem(key) === 'seen';
			sessionStorage.setItem(key, 'seen');
		} catch {
			// Referrer and history navigation still work when storage is unavailable.
		}

		function showFinalScene() {
			document.documentElement.classList.add('tk-home-settled');
		}
		if (returning && navigation?.type !== 'reload') showFinalScene();

		window.addEventListener('pagehide', function (event) {
			if (event.persisted) {
				showFinalScene();
			}
		});
		window.addEventListener('pageshow', function (event) {
			if (event.persisted) showFinalScene();
		});
	})();
	</script>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( is_front_page() ? 'op' : 'tk-interior' ); ?>>
<?php wp_body_open(); ?>
<?php
if ( ! is_front_page() ) {
	get_template_part( 'template-parts/interior-header' );
	return;
}
?>

<button type="button" class="tk-nav-toggle" id="tk-nav-toggle" aria-expanded="false" aria-controls="tk-menu" aria-label="<?php esc_attr_e( '打开菜单', 'tenkinoko' ); ?>" data-close-label="<?php esc_attr_e( '关闭菜单', 'tenkinoko' ); ?>">&#9776;</button>

<div id="wrapper">

	<div class="menu" id="tk-menu">
		<ul class="bg">
			<li></li>
			<li></li>
			<li></li>
		</ul>
		<div>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'btns',
					'fallback_cb'    => 'tenkinoko_fallback_menu',
					'depth'          => 1,
				)
			);
			?>
			<div class="sub">
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">TOP</a></li>
				</ul>
				<span class="tk-sitename"><?php bloginfo( 'name' ); ?></span>
			</div>
			<footer class="footer">
				<small>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></small>
			</footer>
		</div>
	</div>

	<div class="main">
