<?php
/**
 * Recipe JSON-LD is derived from the article at render time. No saved scripts,
 * parallel copy of the recipe, post meta or frontend JavaScript.
 */

namespace Tenkinoko\Creator;

defined( 'ABSPATH' ) || exit;

function recipe_text( $html ) {
	$text = wp_strip_all_tags( preg_replace( '#<br\s*/?>#i', ' ', field_text( $html ) ) );
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
}

function recipe_duration( $value ) {
	$seconds = duration_seconds( $value );
	if ( ! $seconds ) {
		return '';
	}
	$hours = intdiv( $seconds, 3600 );
	$mins  = intdiv( $seconds % 3600, 60 );
	$secs  = $seconds % 60;
	return 'PT' . ( $hours ? $hours . 'H' : '' ) . ( $mins ? $mins . 'M' : '' ) . ( $secs ? $secs . 'S' : '' );
}

function recipe_facts( $fields, $servings ) {
	$facts = array();
	foreach ( is_array( $fields ) ? $fields : array() as $field ) {
		$key   = field_text( $field['label'] ?? '' );
		$value = field_text( $field['value'] ?? '' );
		if ( '' !== $key && '' !== $value ) {
			// Repeated labels are ambiguous. Do not silently pick one.
			$facts[ $key ] = array_key_exists( $key, $facts ) ? '' : $value;
		}
	}
	$yield = $servings ?: ( $facts['份量'] ?? '' );
	$data  = array();
	if ( preg_match( '/^([1-9]\d{0,3})\s*(人份|人|份)?$/uD', $yield, $match ) ) {
		$data['recipeYield'] = $match[1];
		if ( preg_match( '/^([1-9]\d{0,3})\s*(千卡|大卡|kcal)$/iuD', $facts['每份热量'] ?? '', $energy ) ) {
			$data['nutrition'] = array( '@type' => 'NutritionInformation', 'calories' => $energy[1] . ' calories' );
		}
	} elseif ( preg_match( '/^[1-9]\d{0,3}\s*(个|块|杯|盘|碗|片|条|只)$/uD', $yield ) ) {
		$data['recipeYield'] = $yield;
	}
	$prep  = recipe_duration( $facts['准备时间'] ?? '' );
	$cook  = recipe_duration( $facts['烹饪时间'] ?? '' );
	$total = recipe_duration( $facts['总用时'] ?? $facts['总时间'] ?? '' );
	if ( $prep && $cook ) {
		$data['prepTime'] = $prep;
		$data['cookTime'] = $cook;
	}
	if ( $total ) {
		$data['totalTime'] = $total;
	}
	foreach ( array( '菜系' => 'recipeCuisine', '食谱分类' => 'recipeCategory', '简介' => 'description' ) as $key => $property ) {
		if ( ! empty( $facts[ $key ] ) ) {
			$data[ $property ] = $facts[ $key ];
		}
	}
	return $data;
}

function recipe_ingredients( $groups ) {
	$lines = array();
	foreach ( is_array( $groups ) ? $groups : array() as $group ) {
		if ( ! is_array( $group['items'] ?? null ) ) {
			continue;
		}
		foreach ( $group['items'] as $item ) {
			$name = field_text( $item['name'] ?? '' );
			if ( '' === $name ) {
				continue;
			}
			$parts   = array( $name, field_text( $item['quantity'] ?? '' ), field_text( $item['unit'] ?? '' ) );
			$note    = field_text( $item['note'] ?? '' );
			$lines[] = implode( ' ', array_filter( $parts, 'strlen' ) ) . ( '' !== $note ? '（' . $note . '）' : '' );
		}
	}
	return $lines;
}

// Only use images actually present in the rendered content. A forged block
// attribute must not turn an arbitrary attachment ID into a public URL.
function recipe_images( $html ) {
	$images = array();
	$tags   = new \WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'img' ) ) {
		if ( preg_match( '/(?:^|\s)wp-image-([1-9]\d*)(?:\s|$)/', field_text( $tags->get_attribute( 'class' ) ), $m ) ) {
			$url = field_text( $tags->get_attribute( 'src' ) );
			if ( preg_match( '#^https?://#i', $url ) ) {
				$images[ (int) $m[1] ] = esc_url_raw( $url, array( 'http', 'https' ) );
			}
		}
	}
	return $images;
}

// Post filters and block visibility can remove content after parsing. Never
// recover that text from the raw post when it is absent from the reader's copy.
function recipe_matches( $block, $visible ) {
	$source = $block['innerHTML'];
	$text   = recipe_text( $source );
	if ( '' === $text ) {
		return false;
	}
	return false !== strpos( $visible, $text ) || false !== strpos( $visible, recipe_text( wptexturize( $source ) ) );
}

function recipe_instructions( $steps, $images, $visible ) {
	$instructions = array();
	foreach ( $steps as $step ) {
		if ( 'tenkinoko/step' !== $step['blockName'] || false === ( $step['attrs']['metadata']['blockVisibility'] ?? true ) ) {
			continue;
		}
		if ( ! recipe_matches( $step, $visible ) ) {
			return array();
		}
		// The rich-text description lives in the saved paragraph, not in the
		// block comment. Keep the title, timer and photo caption out of it.
		$name = field_text( $step['attrs']['heading'] ?? '' );
		preg_match( '#<p\b[^>]*>(.*?)</p>#is', $step['innerHTML'], $match );
		$text = recipe_text( $match[1] ?? '' );
		if ( '' === $name && '' === $text ) {
			return array();
		}
		$entry = array( '@type' => 'HowToStep', 'text' => '' !== $text ? $text : $name );
		if ( '' !== $name && '' !== $text ) {
			$entry['name'] = $name;
		}
		foreach ( $step['innerBlocks'] as $child ) {
			$id = $child['attrs']['id'] ?? 0;
			if ( 'core/image' === $child['blockName'] && is_int( $id ) && ! empty( $images[ $id ] ) ) {
				$entry['image'] = $images[ $id ];
				break;
			}
		}
		$instructions[] = $entry;
	}
	return $instructions;
}

// Keep reading order across groups and columns. Never follow references into
// other posts, query loops or synced patterns.
function recipe_blocks( $blocks ) {
	foreach ( $blocks as $block ) {
		$type = $block['blockName'];
		if ( ! $type || false === ( $block['attrs']['metadata']['blockVisibility'] ?? true )
			|| in_array( $type, array( 'core/query', 'core/post-template', 'core/block' ), true ) ) {
			continue;
		}
		yield $block;
		if ( 'tenkinoko/steps' !== $type && $block['innerBlocks'] ) {
			yield from recipe_blocks( $block['innerBlocks'] );
		}
	}
}

function recipe_data( $post, $html ) {
	$images  = recipe_images( $html );
	$visible = recipe_text( $html );
	$recipes = array();
	$summary = array();
	$pending = null;
	$intro   = '';
	foreach ( recipe_blocks( parse_blocks( $post->post_content ) ) as $block ) {
		$type  = $block['blockName'];
		$attrs = $block['attrs'];
		if ( 'core/paragraph' === $type && ! $pending && ! $recipes && '' === $intro && recipe_matches( $block, $visible ) ) {
			$intro = recipe_text( $block['innerHTML'] );
		}
		if ( 'tenkinoko/ingredients' === $type ) {
			// Any new list ends the preceding recipe, even if it opted out.
			$pending = null;
			$id      = $attrs['recipeImageId'] ?? 0;
			if ( true === ( $attrs['recipeEnabled'] ?? false ) && is_int( $id ) && recipe_matches( $block, $visible ) ) {
				$image = -1 === $id ? get_the_post_thumbnail_url( $post, 'full' ) : ( $images[ $id ] ?? '' );
				$name  = field_text( $attrs['recipeName'] ?? '' ) ?: recipe_text( $post->post_title );
				$items = recipe_ingredients( $attrs['groups'] ?? array() );
				if ( $items && $image && $name ) {
					$pending = array(
						'@context'         => 'https://schema.org',
						'@type'            => 'Recipe',
						'name'             => $name,
						'image'            => array( $image ),
						'recipeIngredient' => $items,
					) + recipe_facts( $summary, field_text( $attrs['servings'] ?? '' ) );
					if ( ! isset( $pending['description'] ) && $intro ) {
						$pending['description'] = $intro;
					}
				}
			}
			$intro = '';
		}
		$summary = 'tenkinoko/summary' === $type && recipe_matches( $block, $visible ) ? ( $attrs['fields'] ?? array() ) : array();
		if ( ! $pending || 'tenkinoko/steps' !== $type ) {
			continue;
		}
		$steps = recipe_instructions( $block['innerBlocks'], $images, $visible );
		if ( $steps ) {
			$pending['recipeInstructions'] = $steps;
			if ( 'post' === $post->post_type ) {
				$author = field_text( get_the_author_meta( 'display_name', $post->post_author ) );
				if ( $author && ! is_email( $author ) ) {
					$pending['author'] = array( '@type' => 'Person', 'name' => $author );
				}
				if ( 'publish' === $post->post_status ) {
					$pending['datePublished'] = get_the_date( 'Y-m-d', $post );
				}
			}
			$recipes[] = $pending;
		}
		$pending = null;
	}
	return $recipes;
}

function recipe_script( $recipes ) {
	if ( ! $recipes ) {
		return '';
	}
	$json = wp_json_encode( 1 === count( $recipes ) ? $recipes[0] : $recipes,
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	return $json ? '<script type="application/ld+json" id="tkc-recipe">' . $json . "</script>\n" : '';
}

// Inspect only the main, fully rendered article. Output outside the prose so
// that reading tools, copy/paste and excerpt generation never include JSON.
add_filter( 'the_content', static function ( $html ) {
	static $queued = false;
	if ( $queued || ! interactive_view() || ! is_singular( array( 'post', 'page' ) )
		|| ! is_main_query() || ! in_the_loop() || is_front_page() || is_embed()
		|| get_the_ID() !== get_queried_object_id() || false === strpos( $html, 'tkc-ingredients' ) ) {
		return $html;
	}
	$post = get_post();
	if ( ! $post || '' !== $post->post_password || false !== strpos( $post->post_content, '<!--nextpage-->' )
		|| false === strpos( $post->post_content, '"recipeEnabled"' )
		|| ! ( 'publish' === $post->post_status || ( is_preview() && current_user_can( 'edit_post', $post->ID ) ) )
		|| ! apply_filters( 'tkc_output_recipe', true, $post ) ) {
		return $html;
	}
	$script = recipe_script( recipe_data( $post, $html ) );
	if ( $script ) {
		$queued = true;
		add_action( 'wp_footer', static function () use ( $script ) {
			echo $script; // JSON_HEX_TAG prevents markup from escaping the data script.
		} );
	}
	return $html;
}, 99 );
