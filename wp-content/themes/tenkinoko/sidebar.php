<?php
if ( is_front_page() || ! is_active_sidebar( 'tenkinoko-reading' ) ) {
	return;
}
?>
<aside class="tk-sidebar" aria-label="<?php esc_attr_e( '侧栏', 'tenkinoko' ); ?>">
	<?php dynamic_sidebar( 'tenkinoko-reading' ); ?>
</aside>
