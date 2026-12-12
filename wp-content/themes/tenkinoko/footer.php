<?php
/**
 * 站点页脚
 *
 * @package Tenkinoko
 */
?>
<?php if ( is_front_page() ) : ?>
	</div><!-- .main -->
</div><!-- #wrapper -->
<?php else : ?>
	<?php get_template_part( 'template-parts/interior-footer' ); ?>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
