<form role="search" method="get" class="site-search" action="<?php echo esc_url( home_url( '/' ) ); ?>"<?php if ( ! empty( $args['aria_label'] ) ) { printf( ' aria-label="%s"', esc_attr( $args['aria_label'] ) ); } ?>>
	<label><span class="screen-reader-text"><?php esc_html_e( '输入搜索关键词', 'tenkinoko' ); ?></span>
		<input type="search" name="s"<?php if ( ! empty( $args['input_id'] ) ) { printf( ' id="%s"', esc_attr( $args['input_id'] ) ); } ?> placeholder="<?php esc_attr_e( '输入关键词…', 'tenkinoko' ); ?>" value="<?php echo esc_attr( get_search_query( false ) ); ?>">
	</label>
	<button type="submit"><?php esc_html_e( '搜索', 'tenkinoko' ); ?></button>
</form>
