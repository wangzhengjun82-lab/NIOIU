<?php
/**
 * Single source of truth for controls, validation and theme defaults.
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

function tenkinoko_build_studio_schema() {
	static $schema;
	if ( isset( $schema ) ) {
		return $schema;
	}

	$native = tenkinoko_template_defaults();
	$groups = array();
	$fields = array();
	$group  = '';
	$section = static function ( $tab, $id, $title, $hint = '', $device = '' ) use ( &$groups, &$group ) {
		$group         = $id;
		$groups[ $id ] = compact( 'tab', 'title', 'hint', 'device' );
	};
	$add = static function ( $key, $label, $type, $default, $extra = array() ) use ( &$fields, &$group ) {
		$fields[ $key ] = compact( 'group', 'label', 'type', 'default' ) + $extra;
	};
	$range = static function ( $key, $label, $default, $min, $max, $unit = '', $step = 1 ) use ( $add ) {
		$add( $key, $label, 'range', $default, compact( 'min', 'max', 'step', 'unit' ) );
	};
	$select = static function ( $key, $label, $default, $choices ) use ( $add ) {
		$add( $key, $label, 'select', $default, compact( 'choices' ) );
	};
	$type = static function ( $prefix, $size, $weight, $height, $tracking ) use ( $range, $select, $add ) {
		$select(
			$prefix . 'family', __( '字体', 'tenkinoko' ), 'auto',
			array(
				'auto'   => __( '沿用主题', 'tenkinoko' ),
				'sans'   => __( '系统黑体', 'tenkinoko' ),
				'serif'  => __( '系统宋体 / 明朝体', 'tenkinoko' ),
				'song'   => __( '内置 TK Song · 思源宋体子集', 'tenkinoko' ),
				'upload' => __( '本地 WOFF2', 'tenkinoko' ),
			)
		);
		$add( $prefix . 'file', __( '字体文件', 'tenkinoko' ), 'font', 0 );
		$range( $prefix . 'size', __( '字号', 'tenkinoko' ), $size, 0, 144, 'px' );
		$range( $prefix . 'weight', __( '字重', 'tenkinoko' ), $weight, 0, 900, '', 10 );
		$range( $prefix . 'height', __( '行高', 'tenkinoko' ), $height, 0, 3, '', .01 );
		$range( $prefix . 'spacing', __( '字间距', 'tenkinoko' ), $tracking, -.1, .5, 'em', .001 );
	};
	$type_note = __( '字号、字重和行高的 0 表示沿用主题。内置字体仅含部分字形，缺字自动使用系统字体。', 'tenkinoko' );
	foreach ( array( 'desk', 'phone' ) as $device ) {
		$p = $device . '_';
		$section( 'home', $p . 'figure', __( '人物', 'tenkinoko' ), __( '原图为合成画面。更换人物或背景、调整人物时自动切换至补绘的空景与独立人物层。透明 PNG 或 WebP 效果最佳。', 'tenkinoko' ), $device );
		$add( $p . 'visible', __( '显示人物', 'tenkinoko' ), 'toggle', $native[ $p . 'visible' ] );
		$add( $p . 'figure', __( '人物图片', 'tenkinoko' ), 'image', $native[ $p . 'figure' ] );
		$range( $p . 'scale', __( '人物比例', 'tenkinoko' ), 100, 10, 300, '%' );
		$range( $p . 'x', __( '水平中心', 'tenkinoko' ), 'desk' === $device ? 55 : 66, 0, 100, '%' );
		$range( $p . 'y', __( '底部偏移', 'tenkinoko' ), 0, -50, 100, '%' );
		$select( $p . 'layer', __( '人物层级', 'tenkinoko' ), 'back', array(
			'back' => __( '遮罩下方', 'tenkinoko' ), 'mid' => __( '遮罩上方', 'tenkinoko' ), 'front' => __( '台词上方', 'tenkinoko' ),
		) );

		$section( 'home', $p . 'scene', __( '背景', 'tenkinoko' ), __( '默认取景会跟随屏幕比例。雨天保留原来的冷色调与明暗变化。遮罩叠加在原有渐变上。', 'tenkinoko' ), $device );
		$add( $p . 'background', __( '背景图片', 'tenkinoko' ), 'image', $native[ $p . 'background' ] );
		$select( $p . 'fit', __( '填充方式', 'tenkinoko' ), 'cover', array(
			'cover' => __( '铺满裁切', 'tenkinoko' ), 'contain' => __( '完整显示', 'tenkinoko' ), 'fill' => __( '拉伸', 'tenkinoko' ),
		) );
		$range( $p . 'focus_x', __( '水平焦点', 'tenkinoko' ), 'desk' === $device ? 48 : 51, 0, 100, '%' );
		$range( $p . 'focus_y', __( '垂直焦点', 'tenkinoko' ), 'desk' === $device ? 65 : 50, 0, 100, '%' );
		$range( $p . 'brightness', __( '亮度', 'tenkinoko' ), 100, 0, 200, '%' );
		$range( $p . 'saturation', __( '饱和度', 'tenkinoko' ), 118, 0, 250, '%' );
		$range( $p . 'blur', __( '模糊', 'tenkinoko' ), 0, 0, 24, 'px' );
		$add( $p . 'veil', __( '遮罩颜色', 'tenkinoko' ), 'color', '#09283e' );
		$range( $p . 'veil_alpha', __( '遮罩不透明度', 'tenkinoko' ), 0, 0, 100, '%' );

		$section( 'home', $p . 'quote', __( '台词', 'tenkinoko' ), __( '回车手动换行。{weather} 会随晴雨替换为“天晴了”或“下雨了”。入场时间在动画效果中调整。', 'tenkinoko' ), $device );
		$add( $p . 'show_quote', __( '显示台词', 'tenkinoko' ), 'toggle', $native[ $p . 'show_quote' ] );
		$add( $p . 'title', __( '主台词', 'tenkinoko' ), 'textarea', $native[ $p . 'title' ] );
		$add( $p . 'subtitle', __( '副台词', 'tenkinoko' ), 'textarea', $native[ $p . 'subtitle' ] );
		$add( $p . 'quote_color', __( '台词颜色', 'tenkinoko' ), 'color', '#ffffff' );
		$range( $p . 'opacity', __( '文字不透明度', 'tenkinoko' ), 100, 0, 100, '%' );
		$select( $p . 'align', __( '对齐方式', 'tenkinoko' ), 'left', array(
			'left' => __( '居左', 'tenkinoko' ), 'center' => __( '居中', 'tenkinoko' ), 'right' => __( '居右', 'tenkinoko' ),
		) );
		$range( $p . 'quote_x', __( '水平偏移', 'tenkinoko' ), 0, -80, 80, 'vw' );
		$range( $p . 'quote_y', __( '垂直偏移', 'tenkinoko' ), 0, -80, 80, 'vh' );
		$type( $p . 'quote_', 0, 560, 1.29, .065 );
		$range( $p . 'sub_size', __( '副台词字号', 'tenkinoko' ), 20, 10, 80, 'px' );
	}
	$section( 'colors', 'palette', __( '主题配色', 'tenkinoko' ), __( '默认色保留各页面与天气的局部配色。修改后统一应用相应颜色。', 'tenkinoko' ) );
	foreach ( array(
		'primary'   => array( __( '主题主色', 'tenkinoko' ), '#106b80' ),
		'accent'    => array( __( '主题辅助色', 'tenkinoko' ), '#ffda85' ),
		'paper'     => array( __( '页面背景', 'tenkinoko' ), '#fffefa' ),
		'sheet'     => array( __( '内容区域', 'tenkinoko' ), '#ffffff' ),
		'ink'       => array( __( '正文', 'tenkinoko' ), '#163447' ),
		'heading'   => array( __( '标题', 'tenkinoko' ), '#163447' ),
		'muted'     => array( __( '次要文字', 'tenkinoko' ), '#516976' ),
		'link'      => array( __( '链接', 'tenkinoko' ), '#106b80' ),
		'hover'     => array( __( '链接悬停', 'tenkinoko' ), '#164361' ),
		'rule'      => array( __( '边框', 'tenkinoko' ), '#d5e1e2' ),
		'button'    => array( __( '按钮背景', 'tenkinoko' ), '#106b80' ),
		'selection' => array( __( '文字选中背景', 'tenkinoko' ), '#ffda85' ),
	) as $key => $pair ) {
		$add( 'color_' . $key, $pair[0], 'color', $pair[1] );
	}

	foreach ( array(
		'body'    => array( __( '全局正文', 'tenkinoko' ), 16, 400, 1.6, 0 ),
		'heading' => array( __( '页面与内容标题', 'tenkinoko' ), 0, 0, 0, 0 ),
		'reading' => array( __( '文章阅读', 'tenkinoko' ), 0, 450, 1.95, .018 ),
		'nav'     => array( __( '导航', 'tenkinoko' ), 0, 600, 0, .11 ),
	) as $key => $values ) {
		$section( 'fonts', $key, array_shift( $values ), $type_note );
		$type( $key . '_', ...$values );
	}

	$section( 'motion', 'playback', __( '播放策略', 'tenkinoko' ), __( '遵循访客的“减少动态效果”偏好。会话模式按浏览器标签页记录，预览不写入播放记录。', 'tenkinoko' ) );
	$add( 'motion', __( '启用全站动画', 'tenkinoko' ), 'toggle', $native['motion'] );
	$select( 'play', __( '首页入场', 'tenkinoko' ), $native['play'], array(
		'always' => __( '每次进入', 'tenkinoko' ), 'once' => __( '每次会话一次', 'tenkinoko' ), 'off' => __( '关闭', 'tenkinoko' ),
	) );
	$add( 'rain', __( '雨滴动画', 'tenkinoko' ), 'toggle', $native['rain'] );
	$add( 'progress', __( '文章阅读进度条', 'tenkinoko' ), 'toggle', true );
	$effects = array(
		'sky'     => __( '默认使用原有晴天光效。调整时间或距离后，背景图片也会淡入。', 'tenkinoko' ),
		'actor'   => __( '启用后使用独立人物层。请在首页设置中选择人物与位置。', 'tenkinoko' ),
		'lines'   => __( '主台词、副台词与文章入口一起入场。', 'tenkinoko' ),
		'curtain' => __( '一层页面底色向上淡出。可调整帘幕向上移动的距离。', 'tenkinoko' ),
		'page'    => __( '支持跨文档视图过渡的浏览器会在站内跳转时播放。请在前台导航中查看。', 'tenkinoko' ),
		'hover'   => __( '调整按钮和链接的过渡。位移作用于箭头。', 'tenkinoko' ),
		'reveal'  => __( '列表条目和文章段落进入视口时淡入。', 'tenkinoko' ),
	);
	foreach ( array(
		'sky'     => array( __( '首页背景入场', 'tenkinoko' ), true, 1200, 0 ),
		'actor'   => array( __( '首页人物入场', 'tenkinoko' ), $native['actor_on'], 850, 28 ),
		'lines'   => array( __( '首页台词入场', 'tenkinoko' ), true, 750, 12 ),
		'curtain' => array( __( '首页帘幕揭开', 'tenkinoko' ), false, 900, 100 ),
		'page'    => array( __( '页面切换', 'tenkinoko' ), $native['page_on'], 240, 0 ),
		'hover'   => array( __( '元素悬停', 'tenkinoko' ), true, 160, 6 ),
		'reveal'  => array( __( '滚动显示', 'tenkinoko' ), false, 560, 16 ),
	) as $key => list( $title, $enabled, $duration, $distance ) ) {
		$section( 'motion', $key, $title, $effects[ $key ] );
		$p = $key . '_';
		$add( $p . 'on', __( '启用效果', 'tenkinoko' ), 'toggle', $enabled );
		$range( $p . 'duration', __( '持续时间', 'tenkinoko' ), $duration, 50, 4000, 'ms', 10 );
		$range( $p . 'delay', __( '延迟', 'tenkinoko' ), 0, 0, 3000, 'ms', 10 );
		$select( $p . 'ease', __( '缓动曲线', 'tenkinoko' ), 'hover' === $key ? 'ease' : 'ease-out', array(
			'ease-out' => __( '减速', 'tenkinoko' ), 'ease-in-out' => __( '先加速后减速', 'tenkinoko' ),
			'ease' => __( '自然', 'tenkinoko' ), 'linear' => __( '匀速', 'tenkinoko' ),
		) );
		if ( 'curtain' === $key ) {
			$range( 'curtain_distance', __( '帘幕行程', 'tenkinoko' ), 100, 20, 100, '%' );
		} else {
			$range( $p . 'distance', __( '位移距离', 'tenkinoko' ), $distance, 0, 120, 'px' );
		}
		if ( 'reveal' === $key ) {
			$triggers = array( 'once' => __( '首次进入视口', 'tenkinoko' ), 'repeat' => __( '每次进入视口', 'tenkinoko' ) );
		} elseif ( 'page' === $key ) {
			$triggers = array( 'all' => __( '站内导航与历史记录', 'tenkinoko' ), 'links' => __( '仅普通导航', 'tenkinoko' ) );
		} elseif ( 'hover' === $key ) {
			$triggers = array( 'both' => __( '悬停与键盘焦点', 'tenkinoko' ), 'pointer' => __( '仅精确指针悬停', 'tenkinoko' ) );
		} else {
			$triggers = array( 'start' => __( '渲染时', 'tenkinoko' ), 'load' => __( '资源加载完毕', 'tenkinoko' ) );
		}
		$select( $p . 'trigger', __( '触发方式', 'tenkinoko' ), $native[ $p . 'trigger' ] ?? array_key_first( $triggers ), $triggers );
	}
	$section( 'pages', 'news', __( 'NEWS 与列表', 'tenkinoko' ) );
	$add( 'enter', __( '首页入口文字', 'tenkinoko' ), 'text', $native['enter'] );
	$add( 'caption', __( 'NEWS 副标题', 'tenkinoko' ), 'text', $native['caption'] );
	$range( 'per_page', __( 'NEWS 每页文章数', 'tenkinoko' ), $native['per_page'], 1, 50 );
	$range( 'excerpt', __( '自动摘要长度', 'tenkinoko' ), $native['excerpt'], 5, 200 );
	$section( 'pages', 'article', __( '文章阅读', 'tenkinoko' ) );
	$add( 'cover', __( '显示独立特色图片', 'tenkinoko' ), 'toggle', $native['cover'] );
	$add( 'minutes', __( '显示预计阅读时间', 'tenkinoko' ), 'toggle', $native['minutes'] );
	$range( 'speed', __( '中文阅读速度', 'tenkinoko' ), $native['speed'], 100, 1000, __( '字/分', 'tenkinoko' ), 10 );
	$section( 'pages', 'search', __( '搜索与 404', 'tenkinoko' ) );
	$add( 'search_title', __( '搜索页标题', 'tenkinoko' ), 'text', $native['search_title'] );
	$add( 'lost_title', __( '404 标题', 'tenkinoko' ), 'text', $native['lost_title'] );
	$add( 'lost_note', __( '404 提示', 'tenkinoko' ), 'text', $native['lost_note'] );
	$section( 'advanced', 'weather', __( '自动天气', 'tenkinoko' ), __( '使用访客设备的本地时间，手动切换的优先级更高。晴天开始时间必须早于雨天。', 'tenkinoko' ) );
	$range( 'morning', __( '晴天开始', 'tenkinoko' ), $native['morning'], 0, 22, ':00' );
	$range( 'evening', __( '雨天开始', 'tenkinoko' ), $native['evening'], 1, 23, ':00' );
	$section( 'advanced', 'sharing', __( '首页分享', 'tenkinoko' ), __( '留空时使用站点副标题及图片替代文字。社交卡片默认使用桌面背景。', 'tenkinoko' ) );
	$add( 'description', __( '页面描述', 'tenkinoko' ), 'textarea', $native['description'] );
	$add( 'alt', __( '画面说明', 'tenkinoko' ), 'text', $native['alt'] );

	$schema = compact( 'groups', 'fields' );
	return $schema;
}
