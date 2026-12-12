<?php
$clauses = array();
foreach ( tenkinoko_interior_taxonomies() as $taxonomy ) {
	if ( ! is_taxonomy_viewable( $taxonomy ) ) {
		continue;
	}

	$terms = get_the_terms( get_the_ID(), $taxonomy );
	if ( is_array( $terms ) && $terms ) {
		if ( 'category' === $taxonomy ) {
			$terms = array_filter( $terms, static function ( $term ) {
				return $term->term_id !== (int) get_option( 'default_category' );
			} );
		}

		if ( $terms ) {
			$clauses[] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => wp_list_pluck( $terms, 'term_id' ),
				'include_children' => false,
			);
		}
	}
}

if ( ! $clauses ) {
	return;
}

$related = get_posts(
	array(
		'post_type'           => get_post_type(),
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'post__not_in'        => array( get_the_ID() ),
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'tax_query'           => array_merge( array( 'relation' => 'OR' ), $clauses ),
	)
);

if ( ! $related ) {
	return;
}
?>
<section class="tk-related">
	<h2><?php esc_html_e( '相关阅读', 'tenkinoko' ); ?></h2>
	<ul>
		<?php foreach ( $related as $item ) : ?>
			<li>
				<a href="<?php echo esc_url( get_permalink( $item ) ); ?>">
					<span><?php echo esc_html( tenkinoko_entry_title( $item ) ); ?></span>
					<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $item ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d', $item ) ); ?></time>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
