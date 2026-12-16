<?php
/** Adapt the existing CSS and cross-document transitions without a runtime on default pages. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_home_motion() {
	return tenkinoko_setting( 'motion' ) && 'off' !== tenkinoko_setting( 'play' );
}

function tenkinoko_motion_head() {
	if ( ! tenkinoko_setting( 'motion' ) ) {
		return;
	}
	if ( tenkinoko_setting( 'page_on' ) ) {
		echo '<style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; }</style>';
		if ( 'links' === tenkinoko_setting( 'page_trigger' ) ) {
			echo '<script>addEventListener("pageswap",e=>{if(e.activation?.navigationType==="traverse")e.viewTransition?.skipTransition()})</script>';
		}
	}
	if ( ! is_front_page() || ! tenkinoko_home_motion() ) {
		return;
	}
	if ( 'once' === tenkinoko_setting( 'play' ) && ! tenkinoko_studio_preview() ) {
		?>
		<script>
		try {
			if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
				const key = 'tk:played:' + <?php echo wp_json_encode( home_url( '/' ) ); ?>;
				if (sessionStorage.getItem(key)) document.documentElement.classList.add('tk-skip-intro');
				else sessionStorage.setItem(key, '1');
			}
		} catch { /* Storage unavailable. Play normally. */ }
		</script>
		<?php
	}
	if ( in_array( 'load', array_intersect_key( tenkinoko_changes(), array_flip( array( 'sky_trigger', 'actor_trigger', 'lines_trigger', 'curtain_trigger' ) ) ), true ) ) {
		echo '<script>document.documentElement.classList.add("tk-loading");addEventListener("load",()=>document.documentElement.classList.remove("tk-loading"),{once:true})</script>';
	}
}

function tenkinoko_timing( $key ) {
	return tenkinoko_setting( $key . '_duration' ) . 'ms ' . tenkinoko_setting( $key . '_ease' ) . ' ' . tenkinoko_setting( $key . '_delay' ) . 'ms';
}

function tenkinoko_custom_motion( $key ) {
	$changes = tenkinoko_changes();
	foreach ( array( 'duration', 'delay', 'ease', 'distance' ) as $suffix ) {
		if ( isset( $changes[ $key . '_' . $suffix ] ) ) {
			return true;
		}
	}
	return false;
}

function tenkinoko_intro_css() {
	$css   = '';
	$light = 'body:not(.is-raining) .sky-stage .weather::before';
	$parts = array(
		'sky'     => '.sky-stage .sky-image',
		'lines'   => '.sky-stage .sky-copy',
		'actor'   => '.sky-stage .sky-actor',
		'curtain' => '.sky-stage::before',
	);
	if ( ! tenkinoko_home_motion() ) {
		return "$light{content:none}.sky-stage .sky-copy{animation:none}";
	}
	if ( 'once' === tenkinoko_setting( 'play' ) ) {
		$css .= '.tk-skip-intro .sky-stage :is(.sky-copy,.sky-image,.sky-actor){animation:none!important}.tk-skip-intro .sky-stage::before,.tk-skip-intro .sky-stage .weather::before{content:none!important}';
	}
	foreach ( $parts as $key => $selector ) {
		if ( ! tenkinoko_setting( $key . '_on' ) ) {
			if ( 'sky' === $key ) {
				$css .= "$light{content:none}";
			} elseif ( 'lines' === $key ) {
				$css .= "$selector{animation:none}";
			}
			continue;
		}
		$timing   = tenkinoko_timing( $key );
		$distance = tenkinoko_setting( $key . '_distance' );
		if ( 'sky' === $key && tenkinoko_custom_motion( 'sky' ) ) {
			$css .= "$light{animation:clearing $timing both}";
			$css .= "@keyframes tk-scene-in{from{opacity:.65;transform:translateY({$distance}px)}}$selector{animation:tk-scene-in $timing both}";
		} elseif ( 'curtain' === $key ) {
			$css .= "@keyframes tk-unveil{to{transform:translateY(-{$distance}%);opacity:0}}$selector{content:'';position:absolute;inset:0;z-index:5;background:var(--tk-paper);pointer-events:none;animation:tk-unveil $timing both}";
		} elseif ( 'actor' === $key || ( 'lines' === $key && tenkinoko_custom_motion( 'lines' ) ) ) {
			$css .= "@keyframes tk-$key{from{opacity:0;transform:translateY({$distance}px)}}$selector{animation:tk-$key $timing both}";
		}
		if ( 'load' === tenkinoko_setting( $key . '_trigger' ) ) {
			$css .= ".tk-loading $selector{animation-play-state:paused!important}";
			if ( 'sky' === $key ) {
				$css .= ".tk-loading $light{animation-play-state:paused!important}";
			}
		}
	}
	return $css;
}

function tenkinoko_motion_css() {
	$css = '';
	$hover = 'body.tk-interior :is(.sky-enter,.sky-enter svg,.weather-controls button,.tk-search-arrow,.tk-search-copy h3,.tk-search-hero button,.tk-entry-arrow,.tk-button,.site-search button,.tk-comment-form .submit,.post-password-form input,.tk-post-tools a,.tk-post-tools button,.tk-toc a,.post-navigation strong,.tk-expand-icon),body.tk-interior .tk-collection:not(.tk-collection-news) .tk-entry::before';
	$arrows = 'body.tk-interior :is(.sky-enter:is(:hover,:focus-visible) svg,.tk-entry:is(:hover,:focus-within) .tk-entry-arrow,.tk-search-card:is(:hover,:focus-within) .tk-search-arrow)';
	if ( ! tenkinoko_setting( 'motion' ) || ! tenkinoko_setting( 'hover_on' ) ) {
		$css .= "$hover{transition:none!important}$arrows,body.tk-interior .sky-enter:active{transform:none!important}";
	} else {
		if ( tenkinoko_custom_motion( 'hover' ) ) {
			$duration = tenkinoko_setting( 'hover_duration' );
			$delay    = tenkinoko_setting( 'hover_delay' );
			$ease     = tenkinoko_setting( 'hover_ease' );
			$distance = tenkinoko_setting( 'hover_distance' );
			$css     .= "$hover{transition-duration:{$duration}ms!important;transition-timing-function:$ease!important;transition-delay:{$delay}ms!important}$arrows{transform:translateX({$distance}px)!important}";
		}
		if ( 'pointer' === tenkinoko_setting( 'hover_trigger' ) ) {
			$css .= '@media(any-hover:none),(pointer:coarse){' . "$hover{transition:none!important}$arrows{transform:none!important}}";
			$css .= 'body.tk-interior :is(.tk-entry,.tk-search-card,.sky-enter):focus-within:not(:hover) :is(.tk-search-arrow,.tk-entry-arrow,svg){transform:none!important;transition:none!important}';
		}
	}
	if ( is_singular( 'post' ) && ( ! tenkinoko_setting( 'motion' ) || ! tenkinoko_setting( 'progress' ) ) ) {
		$css .= 'body.single-post::before{content:none}';
	}
	if ( is_front_page() ) {
		$css .= tenkinoko_intro_css();
	}
	if ( tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'page_on' ) && tenkinoko_custom_motion( 'page' ) ) {
		$time = tenkinoko_timing( 'page' );
		$dist = tenkinoko_setting( 'page_distance' );
		$css .= '@keyframes tk-leave{to{opacity:0;transform:translateX(-' . $dist . 'px)}}';
		$css .= '::view-transition-old(root),::view-transition-old(tk-rooftop),::view-transition-old(tk-news){animation:tk-leave ' . $time . ' both}';
		$css .= '::view-transition-group(*),::view-transition-new(root){animation-duration:' . tenkinoko_setting( 'page_duration' ) . 'ms!important;animation-delay:' . tenkinoko_setting( 'page_delay' ) . 'ms!important;animation-timing-function:' . tenkinoko_setting( 'page_ease' ) . '!important}';
	}
	if ( tenkinoko_setting( 'motion' ) && tenkinoko_setting( 'reveal_on' ) && ! is_front_page() ) {
		wp_enqueue_script( 'tk-reveal', get_theme_file_uri( 'assets/js/reveal.js' ), array(), filemtime( get_theme_file_path( 'assets/js/reveal.js' ) ), true );
		$css .= '@keyframes tk-scroll-in{from{opacity:.1;transform:translateY(' . tenkinoko_setting( 'reveal_distance' ) . 'px)}}.tk-revealed{animation:tk-scroll-in ' . tenkinoko_timing( 'reveal' ) . ' backwards}';
	}
	return $css ? '@media(prefers-reduced-motion:no-preference){' . $css . '}' : '';
}
