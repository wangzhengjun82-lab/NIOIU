<form role="search" method="get" class="site-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label><span class="screen-reader-text">搜索站内内容</span>
		<input type="search" name="s" placeholder="搜索文章…" value="<?php echo esc_attr( get_search_query( false ) ); ?>">
	</label>
	<button type="submit">搜索</button>
</form>
