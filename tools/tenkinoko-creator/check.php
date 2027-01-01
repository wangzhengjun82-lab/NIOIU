<?php
/** Run with PHP CLI and the creator plugin active. No posts or options are saved. */
namespace Tenkinoko\Creator\Tests;

use function Tenkinoko\Creator\duration_seconds;
use function Tenkinoko\Creator\quantity_ratio;
use function Tenkinoko\Creator\recipe_data;
use function Tenkinoko\Creator\recipe_facts;
use function Tenkinoko\Creator\recipe_script;

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'DISABLE_WP_CRON', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
require dirname( __DIR__, 2 ) . '/wp-load.php';

function expect( $result, $label ) {
	if ( ! $result ) {
		throw new \RuntimeException( $label );
	}
}

expect( function_exists( 'Tenkinoko\Creator\duration_seconds' ), 'Activate Tenkinoko Creator first.' );
foreach ( array(
	'45 秒' => 45, '1 分 5 秒' => 65, '1小时20分钟' => 4800, '2.5 min' => 150,
	'24 小时' => 86400, '24小时1秒' => 0, '0 秒' => 0, '8–10 分钟' => 0,
	'约 3 分钟' => 0, '1 分钟 65 秒' => 0, '-2 分钟' => 0, '3分钟后' => 0,
) as $input => $seconds ) {
	expect( duration_seconds( $input ) === $seconds, $input );
}
foreach ( array(
	'.75' => array( 75, 100 ), '半' => array( 1, 2 ), '1 1/2' => array( 3, 2 ),
	'2¼' => array( 9, 4 ), '适量' => null, '1/0' => null, '2克' => null, '1e5' => null,
) as $input => $value ) {
	expect( quantity_ratio( $input ) === $value, $input );
}

function fixture( $name, $attrs, $body ) {
	$block = 'tenkinoko/' . $name;
	return do_blocks( get_comment_delimited_block_content( $block, $attrs, $body ) );
}

$step = '<li class="tkc-step"><span class="tkc-time">1 分钟</span></li>';
$list = '<section class="tkc-ingredients"><span class="tkc-serves">2 份</span>'
	. '<label class="tkc-item"><span class="tkc-amount"> 少许</span></label>'
	. '<label class="tkc-item"><span class="tkc-amount"> 1/2–1 杯</span></label></section>';
$attrs = array(
	'servings' => '2 份',
	'groups'   => array( array( 'items' => array(
		array( 'name' => '盐', 'quantity' => '少许' ),
		array( 'name' => '水', 'quantity' => '1/2–1', 'unit' => '杯' ),
	) ) ),
);
$off = fixture( 'ingredients', $attrs + array( 'allowScaling' => false ), $list );
expect( 2 === substr_count( $off, 'type="checkbox"' ), 'Native checkboxes without scaling' );
expect( false === strpos( $off, 'data-tkc-base' ), 'Scaling disabled' );
fixture( 'step', array( 'duration' => '1 分钟', 'allowTimer' => false ), $step );
fixture( 'step', array( 'duration' => '约 10 分钟' ), $step );
fixture( 'ingredients', array( 'servings' => '2–4 人' ) + $attrs, $list );
foreach ( array( 'tkc-servings', 'tkc-timer' ) as $handle ) {
	expect( ! wp_script_is( $handle ) && ! wp_style_is( $handle ), 'Unused assets: ' . $handle );
}
$enabled = fixture( 'ingredients', $attrs, $list );
expect( 1 === substr_count( $enabled, 'data-tkc-ratios=' ), 'Skip non-numeric rows' );
expect( false !== strpos( $enabled, '[[1,2],[1,1]]' ), 'Both endpoints of the range' );
expect( wp_script_is( 'tkc-servings' ) && ! wp_script_is( 'tkc-timer' ), 'Independent scripts' );
$enabled = fixture( 'step', array( 'duration' => '1 分钟' ), $step );
expect( false !== strpos( $enabled, 'data-tkc-seconds="60"' ) && wp_script_is( 'tkc-timer' ), 'Legacy step' );

$faq = '<details class="wp-block-details tkc-faq"><summary>问题</summary><p>回答</p></details>';
do_blocks( get_comment_delimited_block_content( 'core/details', array( 'className' => 'another-tkc-faq' ), '<details><summary>Other</summary></details>' ) );
expect( ! wp_style_is( 'tkc-faq' ), 'Leave unrelated disclosures alone' );
$answer = do_blocks( get_comment_delimited_block_content( 'core/details', array( 'className' => 'custom tkc-faq' ), $faq ) );
expect( wp_style_is( 'tkc-faq' ) && ! wp_script_is( 'tkc-faq' ) && false !== strpos( $answer, '<summary>问题</summary>' ), 'Native FAQ' );

$before = '<figure class="tkc-before"><img src="/a.jpg" alt="原图"/><figcaption>之前</figcaption></figure>';
$after  = '<figure class="tkc-after"><img src="/b.jpg" alt="成图"/><figcaption>之后</figcaption></figure>';
$pair   = '<div class="tkc-compare" data-tkc-position="45">' . $before . $after . '</div>';
fixture( 'compare', array(), $before );
fixture( 'compare', array(), $after );
fixture( 'compare', array(), str_replace( '/b.jpg', '', $pair ) );
expect( ! wp_script_is( 'tkc-compare' ) && ! wp_style_is( 'tkc-compare' ), 'No slider for an incomplete pair' );
$view = fixture( 'compare', array(), wp_kses_post( $pair ) );
expect( wp_script_is( 'tkc-compare' ) && wp_style_is( 'tkc-compare' ), 'Complete comparison assets' );
expect( 2 === substr_count( $view, '<figcaption>' ) && false !== strpos( $view, 'data-tkc-position="45"' )
	&& false === strpos( $view, '<input' ), 'Labelled figures survive author KSES without controls' );
echo "PASS: quantities, durations, native FAQ, comparisons, static fallbacks, opt-outs and on-demand assets.\n";

$facts = array(
	array( 'label' => '准备时间', 'value' => '5 分钟' ),
	array( 'label' => '烹饪时间', 'value' => '1 小时 3 分 5 秒' ),
	array( 'label' => '每份热量', 'value' => '230 kcal' ),
	array( 'label' => '菜系', 'value' => '川菜' ),
);
$data = recipe_facts( $facts, '2 人份' );
expect( 'PT5M' === $data['prepTime'] && 'PT1H3M5S' === $data['cookTime'], 'Paired ISO durations' );
expect( '2' === $data['recipeYield'] && '230 calories' === $data['nutrition']['calories'], 'Explicit calories per serving' );
expect( ! isset( recipe_facts( $facts, '8 个' )['nutrition'] ), 'Items do not imply servings' );
$facts[1]['value'] = '约半小时';
$facts[] = array( 'label' => '总用时', 'value' => '90 分钟' );
$data = recipe_facts( $facts, '少许' );
expect( 'PT1H30M' === $data['totalTime'] && ! isset( $data['cookTime'] ) && ! isset( $data['prepTime'] ), 'Ambiguous duration' );

// Run core's parser and renderer with an in-memory page, never a real attachment.
$page = new \WP_Post( (object) array( 'post_title' => '冰柠檬水', 'post_type' => 'page' ) );
$photo = '<img class="wp-image-712" src="https://example.test/lemon.jpg" alt="冰柠檬水"/>';
$options = array(
	'recipeEnabled' => true, 'recipeImageId' => 712, 'servings' => '2 份',
	'groups' => array( array( 'items' => array( array( 'name' => '水', 'quantity' => '1/2', 'unit' => '杯' ) ) ) ),
);
$body = '<section class="tkc-ingredients"><span class="tkc-serves">2 份</span><label class="tkc-item">水<span class="tkc-amount"> 1/2 杯</span></label></section>';
$card = get_comment_delimited_block_content( 'tenkinoko/steps', array(),
	'<ol>' . get_comment_delimited_block_content( 'tenkinoko/step', array( 'heading' => '搅拌' ),
		'<li><strong>搅拌</strong><p class="tkc-description">放入<strong>冰块</strong> &amp; 柠檬片。</p></li>' ) . '</ol>' );
$make = static function ( $attrs ) use ( $body ) {
	return get_comment_delimited_block_content( 'tenkinoko/ingredients', $attrs, $body );
};
$page->post_content = $photo . $make( $options ) . $card;
$html = do_blocks( $page->post_content );
$recipes = recipe_data( $page, $html );
expect( 1 === count( $recipes ) && '冰柠檬水' === $recipes[0]['name'] && '水 1/2 杯' === $recipes[0]['recipeIngredient'][0], 'One recipe with original amounts' );
expect( '放入冰块 & 柠檬片。' === $recipes[0]['recipeInstructions'][0]['text'], 'Plain step text' );
expect( ! recipe_data( $page, str_replace( '冰块', '', $html ) ), 'Do not recover hidden steps' );
expect( ! recipe_data( $page, str_replace( 'wp-image-712', 'wp-image-7', $html ) ), 'Do not probe unrelated attachments' );
$off = $make( array( 'recipeEnabled' => false ) + $options );
$page->post_content = $photo . $make( $options ) . $off . $card;
expect( ! recipe_data( $page, do_blocks( $page->post_content ) ), 'No pairing across another list' );
$recipes[0]['name'] = '</script><b>Test</b> & "Lemon"';
$json = recipe_script( $recipes );
expect( 1 === substr_count( $json, '</script>' ) && false === strpos( $json, '<b>' ), 'JSON script escaping' );
preg_match( '#<script[^>]*>(.*)</script>#s', $json, $match );
expect( $recipes[0] === json_decode( $match[1], true ), 'JSON round trip' );
echo "PASS: Recipe, HowToStep, durations, visibility, pairing, nutrition and JSON safety.\n";
