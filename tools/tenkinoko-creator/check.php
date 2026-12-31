<?php
/** Run with PHP CLI and the creator plugin active. No posts or options are saved. */
namespace Tenkinoko\Creator\Tests;

use function Tenkinoko\Creator\duration_seconds;
use function Tenkinoko\Creator\quantity_ratio;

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
echo "PASS: quantities, durations, static fallbacks, opt-outs and on-demand assets.\n";
