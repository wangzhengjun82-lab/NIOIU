<?php
/** Search the journal using the WordPress main query. */
require_once get_theme_file_path( 'inc/search.php' );

$keywords      = preg_replace( '/^\s+|\s+$/u', '', get_search_query( false ) );
$display_query = mb_strlen( $keywords, 'UTF-8' ) > 40 ? mb_substr( $keywords, 0, 40, 'UTF-8' ) . '…' : $keywords;
$results       = $GLOBALS['wp_query'];
$total         = (int) $results->found_posts;
$current_page  = max( 1, (int) get_query_var( 'paged' ) );
$total_pages   = (int) $results->max_num_pages;
$has_hits      = '' !== $keywords && $results->post_count > 0;

get_header();
?>
<div class="tk-search-page">
	<header class="tk-search-hero">
		<div class="tk-search-intro">
			<h1><?php echo esc_html( tenkinoko_setting( 'search_title' ) ); ?></h1>
			<?php
			get_search_form(
				array(
					'aria_label' => __( '重新搜索站内内容', 'tenkinoko' ),
					'input_id'   => 'tk-search-keywords',
				)
			);
			?>
		</div>
		<div class="tk-search-landscape" aria-hidden="true"></div>
	</header>

	<section class="tk-search-results" aria-labelledby="tk-search-results-title">
		<header class="tk-search-summary">
			<h2 id="tk-search-results-title">
				<?php if ( '' !== $keywords ) : ?>
					<span class="tk-search-query">「<bdi><?php echo esc_html( $display_query ); ?></bdi>」</span><span><?php esc_html_e( '的搜索结果', 'tenkinoko' ); ?></span>
				<?php else : ?>
					<?php esc_html_e( '搜索结果', 'tenkinoko' ); ?>
				<?php endif; ?>
			</h2>
			<?php if ( '' !== $keywords ) : ?>
				<p>
					<span><?php
					/* translators: %s: Number of matches. */
					printf( esc_html__( '共 %s 条', 'tenkinoko' ), '<strong>' . esc_html( number_format_i18n( $total ) ) . '</strong>' );
					?></span>
					<?php if ( $total_pages > 1 ) : ?>
						<span><?php
						/* translators: 1: Current page, 2: Total pages. */
						printf( esc_html__( '第 %1$s / %2$s 页', 'tenkinoko' ), esc_html( number_format_i18n( $current_page ) ), esc_html( number_format_i18n( $total_pages ) ) );
						?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</header>

		<?php if ( $has_hits ) : ?>
			<?php $pattern = tenkinoko_search_pattern( $results ); ?>
			<div class="tk-search-list">
				<?php
				while ( have_posts() ) {
					the_post();
					get_template_part( 'template-parts/content', 'search', array( 'pattern' => $pattern ) );
				}
				?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'mid_size'           => 1,
					'screen_reader_text' => __( '搜索结果分页', 'tenkinoko' ),
					'prev_text'          => '← ' . esc_html__( '上一页', 'tenkinoko' ),
					'next_text'          => esc_html__( '下一页', 'tenkinoko' ) . ' →',
				)
			);
			?>
		<?php else : ?>
			<div class="tk-search-empty">
				<?php if ( '' !== $keywords ) : ?>
					<h3><?php esc_html_e( '没有找到相关内容', 'tenkinoko' ); ?></h3>
					<p><?php esc_html_e( '试试更短的关键词，或换一个说法。', 'tenkinoko' ); ?></p>
				<?php else : ?>
					<h3><?php esc_html_e( '请输入关键词', 'tenkinoko' ); ?></h3>
					<p><?php esc_html_e( '可搜索文章标题、摘要或正文。', 'tenkinoko' ); ?></p>
				<?php endif; ?>
				<div class="tk-search-actions">
					<a href="#tk-search-keywords"><?php echo '' === $keywords ? esc_html__( '输入关键词', 'tenkinoko' ) : esc_html__( '重新搜索', 'tenkinoko' ); ?><span aria-hidden="true">↑</span></a>
					<?php $news_url = tenkinoko_news_permalink(); ?>
					<?php if ( $news_url ) : ?>
						<a href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( '浏览 NEWS', 'tenkinoko' ); ?><span aria-hidden="true">→</span></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</section>
</div>
<?php get_footer(); ?>
