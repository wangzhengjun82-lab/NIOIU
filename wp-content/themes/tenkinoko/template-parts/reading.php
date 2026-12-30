<?php
while ( have_posts() ) :
	the_post();
	$is_attachment = is_attachment();
	$is_article    = is_single() && ! $is_attachment;
	$is_post       = is_singular( 'post' );
	$protected     = post_password_required();
	$with_tools    = ! $protected && ! $is_attachment;
	$cover         = '';
	if ( tenkinoko_show_reading_cover() ) {
		$sizes = '(max-width: 760px) calc(100vw - 40px), (max-width: 999px) 92vw, min(56vw, 736px)';
		if ( ! $is_post ) {
			$shape = tenkinoko_cover_shape();
			$sizes = array(
				'landscape' => '(max-width: 760px) 100vw, (max-width: 1600px) 56vw, 896px',
				'panorama'  => '(max-width: 1600px) 100vw, 1600px',
				'upright'   => '(max-width: 760px) 90vw, (max-width: 1100px) 38vw, 420px',
				'compact'   => '(max-width: 760px) 80vw, 380px',
			)[ $shape ];
		}
		$cover = get_the_post_thumbnail(
			get_the_ID(),
			'full',
			array(
				'sizes'         => $sizes,
				'fetchpriority' => 'high',
				'loading'       => 'eager',
			)
		);
		if ( $is_post ) {
			$cover = tenkinoko_phone_cover( $cover );
		}
	}
	$minutes       = $is_post && ! $protected && tenkinoko_setting( 'minutes' ) ? tenkinoko_post_minutes() : 0;
	$parent_id     = wp_get_post_parent_id( get_the_ID() );
	$modified      = get_post_modified_time( 'U', true ) > get_post_time( 'U', true );
	$same_day      = get_the_modified_date( 'Y-m-d' ) === get_the_date( 'Y-m-d' );
	$title         = tenkinoko_entry_title();
	?>
	<?php if ( $is_post && ! $protected && tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'progress' ) ) : ?>
		<div class="tk-reading-progress" aria-hidden="true" hidden></div>
	<?php endif; ?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'tk-reading' ); ?>>
		<?php if ( $is_post ) : ?>
			<div class="tk-post-intro<?php echo preg_match( '/.{32}/us', $title ) ? ' tk-long-title' : ''; ?>">
		<?php elseif ( $cover ) : ?>
			<div class="tk-illustrated tk-cover-<?php echo esc_attr( $shape ); ?>">
		<?php endif; ?>
		<header class="tk-reading-head">
			<?php if ( $parent_id && is_post_publicly_viewable( $parent_id ) ) : ?>
				<a class="tk-path" href="<?php echo esc_url( get_permalink( $parent_id ) ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( get_the_title( $parent_id ) ); ?></a>
			<?php endif; ?>
			<?php if ( $is_post && ! $protected ) : ?>
				<span class="tk-post-category"><?php tenkinoko_entry_terms( 'category' ); ?></span>
			<?php endif; ?>
			<h1><?php echo esc_html( $title ); ?></h1>

			<?php if ( $is_article ) : ?>
				<div class="tk-byline">
					<?php if ( post_type_supports( get_post_type(), 'author' ) ) : ?>
						<span class="tk-byline-author"><?php the_author_posts_link(); ?></span>
					<?php endif; ?>
					<a class="tk-archive-date" href="<?php echo esc_url( get_month_link( get_the_date( 'Y' ), get_the_date( 'm' ) ) ); ?>">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					</a>
					<?php if ( $minutes ) : ?>
						<span class="tk-reading-time">
							<svg aria-hidden="true" width="15" height="15" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.35">
								<circle cx="9" cy="9" r="7.25"/><path d="M9 4.5V9l3 2"/>
							</svg>
							<?php
							/* translators: %s: estimated reading time in minutes. */
							printf( esc_html__( '预计阅读约 %s 分钟', 'tenkinoko' ), esc_html( number_format_i18n( $minutes ) ) );
							?>
						</span>
					<?php elseif ( $modified && ( ! $is_post || $protected ) ) : ?>
						<span><?php esc_html_e( '更新于', 'tenkinoko' ); ?> <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( $same_day ? get_the_modified_time() : get_the_modified_date() ); ?></time></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $is_article && ! $is_post && ! $protected ) : ?>
				<div class="tk-taxonomy">
					<?php foreach ( tenkinoko_interior_taxonomies() as $taxonomy ) { tenkinoko_entry_terms( $taxonomy ); } ?>
				</div>
			<?php endif; ?>
		</header>

		<?php if ( $is_post ) : ?>
			</div>
		<?php endif; ?>
		<?php if ( $cover ) : ?>
			<?php get_template_part( 'template-parts/cover', null, array( 'image' => $cover ) ); ?>
		<?php elseif ( $is_post && tenkinoko_has_post_images() ) : ?>
			<?php get_template_part( 'template-parts/viewer' ); ?>
		<?php endif; ?>
		<?php if ( $cover && ! $is_post ) : ?>
			</div>
		<?php endif; ?>

		<div class="tk-reading-layout"<?php if ( $with_tools ) { echo ' data-reading'; } ?>>
			<?php if ( $with_tools ) : ?>
				<div class="tk-reading-side"<?php if ( $is_post && tenkinoko_expect_post_index() ) { echo ' data-toc-space'; } ?>>
					<details class="tk-toc" data-toc hidden>
						<summary><?php esc_html_e( '本文目录', 'tenkinoko' ); ?></summary>
						<nav aria-label="<?php esc_attr_e( '本文目录', 'tenkinoko' ); ?>"><ol></ol></nav>
					</details>
					<?php get_sidebar(); ?>
				</div>
			<?php endif; ?>
			<div class="tk-prose" data-reading-body
				<?php if ( $is_post && ! $protected ) : ?>
					data-copy-code="<?php esc_attr_e( '复制代码', 'tenkinoko' ); ?>"
					data-copied="<?php esc_attr_e( '已复制', 'tenkinoko' ); ?>"
					data-copy-failed="<?php esc_attr_e( '复制失败，请手动选择', 'tenkinoko' ); ?>"
				<?php endif; ?>>
				<?php
				if ( $is_attachment && ! $protected ) {
					get_template_part( 'template-parts/attachment-media' );
				}
				the_content();
				wp_link_pages(
					array(
						'before' => '<nav class="tk-part-pages" aria-label="' . esc_attr__( '文章分页', 'tenkinoko' ) . '"><span>' . esc_html__( '本文页码', 'tenkinoko' ) . '</span>',
						'after'  => '</nav>',
					)
				);
				?>
			</div>
			<?php if ( $is_post && ! $protected ) : ?>
				<?php get_template_part( 'template-parts/post-tools' ); ?>
			<?php endif; ?>
		</div>

		<?php if ( $is_post && ! $protected ) : ?>
			<footer class="tk-post-notes">
				<div class="tk-taxonomy"><?php tenkinoko_entry_terms( 'post_tag' ); ?></div>
				<?php if ( $modified ) : ?>
					<span><?php esc_html_e( '更新于', 'tenkinoko' ); ?> <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( $same_day ? get_the_modified_time() : get_the_modified_date() ); ?></time></span>
				<?php endif; ?>
			</footer>
		<?php endif; ?>
		<?php edit_post_link( __( '编辑内容', 'tenkinoko' ), '<p class="tk-edit">', '</p>' ); ?>
	</article>

	<?php if ( $is_article && ! $protected ) : ?>
		<div class="tk-reading-end">
			<?php
			the_post_navigation(
				array(
					'prev_text' => '<span aria-hidden="true">←</span> <span>' . esc_html__( '上一篇', 'tenkinoko' ) . '</span><strong>%title</strong>',
					'next_text' => '<span>' . esc_html__( '下一篇', 'tenkinoko' ) . '</span> <span aria-hidden="true">→</span><strong>%title</strong>',
				)
			);
			get_template_part( 'template-parts/related' );
			?>
		</div>
	<?php endif; ?>
	<?php
	if ( ! $protected && ( comments_open() || get_comments_number() ) ) {
		comments_template();
	}
	?>
<?php endwhile; ?>
