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
				'upload' => __( '本地 WOFF2', 'tenkinoko' ),
			)
		);
		$add( $prefix . 'file', __( '字体文件', 'tenkinoko' ), 'font', 0 );
		$range( $prefix . 'size', __( '字号', 'tenkinoko' ), $size, 0, 144, 'px' );
		$range( $prefix . 'weight', __( '字重', 'tenkinoko' ), $weight, 0, 900, '', 10 );
		$range( $prefix . 'height', __( '行高', 'tenkinoko' ), $height, 0, 3, '', .01 );
		$range( $prefix . 'spacing', __( '字间距', 'tenkinoko' ), $tracking, -.1, .5, 'em', .001 );
	};
	$type_note = __( '字号、字重和行高的 0 表示沿用主题。默认采用当前页面的系统字体栈，本地字体缺字时自动回退。', 'tenkinoko' );
	foreach ( array( 'desk', 'phone' ) as $device ) {
		$p = $device . '_';
		$section( 'home', $p . 'scene', __( '首页主图', 'tenkinoko' ), __( '人物和天空在同一张图片中。更换整图或调整裁切焦点可以改变人物构图。焦点只在有裁切或留白的方向生效，拉伸时无效。', 'tenkinoko' ), $device );
		$add( $p . 'background', __( '晴天人物与背景', 'tenkinoko' ), 'image', $native[ $p . 'background' ] );
		$select( $p . 'fit', __( '填充方式', 'tenkinoko' ), 'cover', array(
			'cover' => __( '铺满裁切', 'tenkinoko' ), 'contain' => __( '完整显示', 'tenkinoko' ), 'fill' => __( '拉伸', 'tenkinoko' ),
		) );
		$range( $p . 'focus_x', __( '水平焦点', 'tenkinoko' ), 'desk' === $device ? 48 : 51, 0, 100, '%' );
		$range( $p . 'focus_y', __( '垂直焦点', 'tenkinoko' ), 'desk' === $device ? 65 : 50, 0, 100, '%' );
		$section( 'home', $p . 'weather', __( '天气色调', 'tenkinoko' ), __( '晴天沿用原图色调。雨天使用独立插画，可按需叠加淡色雨幕。', 'tenkinoko' ), $device );
		$range( $p . 'saturation', __( '晴天饱和度', 'tenkinoko' ), 118, 0, 250, '%' );
		$range( $p . 'brightness', __( '晴天亮度', 'tenkinoko' ), 100, 0, 200, '%' );
		$add( $p . 'rain_tint', __( '雨幕颜色', 'tenkinoko' ), 'color', '#18577e' );
		$range( $p . 'rain_opacity', __( '雨幕不透明度', 'tenkinoko' ), 0, 0, 100, '%' );

		$section( 'home', $p . 'quote', __( '天气台词', 'tenkinoko' ), __( '回车换行。标题中的 {weather} 随天气替换为对应短句。删除占位符可显示固定文字。', 'tenkinoko' ), $device );
		$add( $p . 'show_quote', __( '显示标题', 'tenkinoko' ), 'toggle', $native[ $p . 'show_quote' ] );
		$add( $p . 'title', __( '标题', 'tenkinoko' ), 'textarea', $native[ $p . 'title' ] );
		$add( $p . 'sun_text', __( '晴天短句', 'tenkinoko' ), 'text', $native[ $p . 'sun_text' ] );
		$add( $p . 'rain_text', __( '雨天短句', 'tenkinoko' ), 'text', $native[ $p . 'rain_text' ] );
		$add( $p . 'cloudy_text', __( '阴天短句', 'tenkinoko' ), 'text', $native[ $p . 'cloudy_text' ] );
		$add( $p . 'snowy_text', __( '雪天短句', 'tenkinoko' ), 'text', $native[ $p . 'snowy_text' ] );
		$add( $p . 'quote_color', __( '台词颜色', 'tenkinoko' ), 'color', '#ffffff' );
		$range( $p . 'opacity', __( '文字不透明度', 'tenkinoko' ), 100, 0, 100, '%' );
		$select( $p . 'align', __( '对齐方式', 'tenkinoko' ), 'left', array(
			'left' => __( '居左', 'tenkinoko' ), 'center' => __( '居中', 'tenkinoko' ), 'right' => __( '居右', 'tenkinoko' ),
		) );
		$type( $p . 'quote_', 0, 560, 1.29, .065 );
	}
	$section( 'colors', 'palette', __( '主题配色', 'tenkinoko' ), __( '默认色保留各页面与天气的局部配色。修改后统一应用相应颜色。', 'tenkinoko' ) );
	foreach ( array(
		'primary'   => array( __( '主题主色', 'tenkinoko' ), '#106b80' ),
		'accent'    => array( __( '主题辅助色', 'tenkinoko' ), '#ffda85' ),
		'paper'     => array( __( '页面背景', 'tenkinoko' ), '#fffefa' ),
		'sheet'     => array( __( '菜单与输入框底色', 'tenkinoko' ), '#ffffff' ),
		'ink'       => array( __( '正文', 'tenkinoko' ), '#163447' ),
		'heading'   => array( __( '内页标题', 'tenkinoko' ), '#163447' ),
		'muted'     => array( __( '次要文字', 'tenkinoko' ), '#516976' ),
		'link'      => array( __( '链接', 'tenkinoko' ), '#106b80' ),
		'hover'     => array( __( '链接悬停', 'tenkinoko' ), '#164361' ),
		'rule'      => array( __( '边框', 'tenkinoko' ), '#d5e1e2' ),
		'button'    => array( __( '表单与返回按钮', 'tenkinoko' ), '#106b80' ),
	) as $key => $pair ) {
		$add( 'color_' . $key, $pair[0], 'color', $pair[1] );
	}

	foreach ( array(
		'body'    => array( __( '全局正文', 'tenkinoko' ), 16, 400, 1.6, 0 ),
		'heading' => array( __( '页面与内容标题', 'tenkinoko' ), 0, 0, 0, 0 ),
		'reading' => array( __( '文章阅读', 'tenkinoko' ), 0, 450, 1.85, .018 ),
		'nav'     => array( __( '导航', 'tenkinoko' ), 0, 600, 0, .11 ),
	) as $key => $values ) {
		$section( 'fonts', $key, array_shift( $values ), $type_note );
		$type( $key . '_', ...$values );
	}

	$section( 'motion', 'effects', __( '动态效果', 'tenkinoko' ), __( '首页入场和雨雪粒子遵循系统的“减少动态效果”偏好。', 'tenkinoko' ) );
	$add( 'motion', __( '启用主题动效', 'tenkinoko' ), 'toggle', $native['motion'] );
	$add( 'progress', __( '文章阅读进度条', 'tenkinoko' ), 'toggle', true );
	$labels = tenkinoko_weather_labels();
	$section( 'weather', 'weather', __( '天气运行模式', 'tenkinoko' ), __( '默认天气用于固定模式、未覆盖的时段和实时识别失败时。强制天气会暂时停用访客切换，不清除已保存的偏好。', 'tenkinoko' ) );
	$select( 'weather_mode', __( '运行模式', 'tenkinoko' ), $native['weather_mode'], array( 'fixed' => __( '固定天气', 'tenkinoko' ), 'schedule' => __( '时段天气', 'tenkinoko' ), 'live' => __( '实时天气', 'tenkinoko' ) ) );
	$select( 'weather_default', __( '默认天气', 'tenkinoko' ), $native['weather_default'], $labels );
	$select( 'weather_lock', __( '强制天气', 'tenkinoko' ), $native['weather_lock'], array( 'off' => __( '不强制', 'tenkinoko' ) ) + $labels );
	$add( 'weather_manual', __( '允许访客手动切换', 'tenkinoko' ), 'toggle', $native['weather_manual'] );

	/* translators: %s: WordPress site time zone. */
	$section( 'weather', 'schedule', __( '天气时段', 'tenkinoko' ), sprintf( __( '网站时区 %s。按开始时间生效，结束时间不计入。结束早于开始表示跨午夜。空白时段沿用默认天气。', 'tenkinoko' ), wp_timezone_string() ) );
	$add( 'weather_schedule_snow', __( '允许雪天参与时段', 'tenkinoko' ), 'toggle', $native['weather_schedule_snow'] );
	$add( 'weather_schedule', __( '每日时段', 'tenkinoko' ), 'schedule', $native['weather_schedule'] );

	$section( 'weather', 'snow', __( '智能雪天', 'tenkinoko' ), __( '全站雪天活动优先于强制天气和手动偏好。智能识别仅在当地正在降雪时覆盖基础模式。关闭识别后，实时模式遇到降雪使用默认天气。', 'tenkinoko' ) );
	$add( 'weather_smart_snow', __( '智能雪天识别', 'tenkinoko' ), 'toggle', $native['weather_smart_snow'] );
	$add( 'weather_event', __( '全站雪天活动', 'tenkinoko' ), 'toggle', $native['weather_event'] );

	$section( 'weather', 'particles', __( '全站天气粒子', 'tenkinoko' ), __( '强度控制雨雪的密度和透明度。内页仅在页首显示。智能适配会按实际表现调整数量、分辨率和帧率。', 'tenkinoko' ) );
	$select( 'weather_quality', __( '动画性能等级', 'tenkinoko' ), $native['weather_quality'], array( 'auto' => __( '自动适配', 'tenkinoko' ), 'eco' => __( '节能模式', 'tenkinoko' ), 'high' => __( '高画质模式', 'tenkinoko' ) ) );
	$add( 'rain', __( '启用雨雪粒子', 'tenkinoko' ), 'toggle', $native['rain'] );
	$add( 'particle_adaptive', __( '智能性能适配', 'tenkinoko' ), 'toggle', $native['particle_adaptive'] );
	foreach ( array( 'home' => __( '首页', 'tenkinoko' ), 'news' => __( 'NEWS 页首', 'tenkinoko' ), 'post' => __( '文章页首', 'tenkinoko' ) ) as $scene => $label ) {
		$prefix = 'particle_' . $scene . '_';
		$add( $prefix . 'enabled', $label, 'toggle', $native[ $prefix . 'enabled' ] );
		/* translators: %s: page name */
		$range( $prefix . 'intensity', sprintf( __( '%s强度', 'tenkinoko' ), $label ), $native[ $prefix . 'intensity' ], 0, 100, '%' );
	}
	foreach ( tenkinoko_particle_settings() as $mode => $params ) {
		$prefix = 'particle_' . $mode . '_';
		$range( $prefix . 'count', __( '粒子数量', 'tenkinoko' ), $params['count'], 0, 300 );
		$range( $prefix . 'speed', __( '下落速度', 'tenkinoko' ), $params['speed'], 20, 200, '%' );
		$range( $prefix . 'scale', __( '粒子大小', 'tenkinoko' ), $params['scale'], 30, 200, '%' );
		$range( $prefix . 'opacity', __( '粒子透明度', 'tenkinoko' ), $params['opacity'], 10, 100, '%' );
		$range( $prefix . 'wind', __( '横向风力', 'tenkinoko' ), $params['wind'], -100, 100, '%' );
		$range( $prefix . 'mobile', __( '移动端数量比例', 'tenkinoko' ), $params['mobile'], 10, 100, '%' );
	}
	$section( 'weather', 'light_weather', __( '轻量天气氛围', 'tenkinoko' ), __( '仅调整搜索页、404 和普通页面的局部色彩。保留原插画和自定义配色，不添加动态效果。', 'tenkinoko' ) );
	$add( 'weather_light', __( '启用轻量配色', 'tenkinoko' ), 'toggle', $native['weather_light'] );

	$section( 'motion', 'navigation', __( '页面过渡', 'tenkinoko' ), __( '在支持跨文档过渡的浏览器中，通过站内链接和浏览器前进、后退查看。缓存恢复时的光带只在首页和 NEWS 之间出现。', 'tenkinoko' ) );
	$add( 'page_on', __( '站内页面过渡', 'tenkinoko' ), 'toggle', $native['page_on'] );
	$range( 'page_duration', __( '首页与 NEWS 光影淡出', 'tenkinoko' ), 160, 50, 4000, 'ms', 10 );
	$range( 'history_duration', __( '缓存恢复光带', 'tenkinoko' ), 320, 50, 4000, 'ms', 10 );
	$section( 'motion', 'interaction', __( '悬停与焦点', 'tenkinoko' ), __( '快速过渡时长用于表单按钮、搜索结果和文章工具。首页箭头和封面图标保留各自的时长。', 'tenkinoko' ) );
	$add( 'hover_on', __( '交互过渡', 'tenkinoko' ), 'toggle', true );
	$range( 'hover_duration', __( '快速过渡时长', 'tenkinoko' ), 160, 50, 4000, 'ms', 10 );

	$section( 'pages', 'news', __( 'NEWS 与列表', 'tenkinoko' ), __( '首页入口需要已发布的文章列表页。NEWS 副标题只在页面标题为 NEWS 时显示。手写摘要不受自动摘要长度影响。', 'tenkinoko' ) );
	$add( 'enter', __( '首页入口文字', 'tenkinoko' ), 'text', $native['enter'] );
	$add( 'caption', __( 'NEWS 副标题', 'tenkinoko' ), 'text', $native['caption'] );
	$range( 'per_page', __( 'NEWS 每页文章数', 'tenkinoko' ), $native['per_page'], 1, 50 );
	$range( 'excerpt', __( '自动摘要长度', 'tenkinoko' ), $native['excerpt'], 5, 200 );
	$section( 'pages', 'article', __( '文章阅读', 'tenkinoko' ) );
	$add( 'cover', __( '显示独立特色图片', 'tenkinoko' ), 'toggle', $native['cover'] );
	$add( 'minutes', __( '显示预计阅读时间', 'tenkinoko' ), 'toggle', $native['minutes'] );
	$range( 'speed', __( '中日文阅读速度', 'tenkinoko' ), $native['speed'], 100, 1000, __( '字/分', 'tenkinoko' ), 10 );
	$section( 'pages', 'search', __( '搜索与 404', 'tenkinoko' ) );
	$add( 'search_title', __( '搜索页标题', 'tenkinoko' ), 'text', $native['search_title'] );
	$add( 'lost_title', __( '404 标题', 'tenkinoko' ), 'text', $native['lost_title'] );
	$add( 'lost_note', __( '404 提示', 'tenkinoko' ), 'text', $native['lost_note'] );
	$section( 'advanced', 'sharing', __( '首页分享', 'tenkinoko' ), __( '画面说明由两端共用，留空时采用桌面主图的替代文字。社交卡片使用桌面主图，页面描述默认取站点副标题。', 'tenkinoko' ) );
	$add( 'description', __( '页面描述', 'tenkinoko' ), 'textarea', $native['description'] );
	$add( 'alt', __( '画面说明', 'tenkinoko' ), 'text', $native['alt'] );

	$schema = compact( 'groups', 'fields' );
	return $schema;
}
