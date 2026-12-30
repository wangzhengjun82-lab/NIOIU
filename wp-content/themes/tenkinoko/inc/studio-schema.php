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
		$section( 'home', $p . 'scene', __( '首页主图', 'tenkinoko' ), __( '按天气分别取景。手机竖屏未选图时沿用同天气桌面自选图或内置竖图。焦点仅在有裁切或留白的方向生效。', 'tenkinoko' ), $device );
		foreach ( tenkinoko_weather_labels() as $mode => $name ) {
			$prefix = tenkinoko_scene_prefix( $device, $mode );
			$add( $prefix . 'background', $name . __( '主图', 'tenkinoko' ), 'image', 0, array( 'stock' => tenkinoko_scene_stock( $mode, $device ) ) );
			$range( $prefix . 'focus_x', __( '水平焦点', 'tenkinoko' ), 'desk' === $device ? 48 : 51, 0, 100, '%' );
			$range( $prefix . 'focus_y', __( '垂直焦点', 'tenkinoko' ), 'desk' === $device ? 65 : 50, 0, 100, '%' );
		}
		$select( $p . 'fit', __( '全部天气填充方式', 'tenkinoko' ), 'cover', array(
			'cover' => __( '铺满裁切', 'tenkinoko' ), 'contain' => __( '完整显示', 'tenkinoko' ), 'fill' => __( '拉伸', 'tenkinoko' ),
		) );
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
	$section( 'home', 'home_footer', __( '首页页脚', 'tenkinoko' ), __( '桌面和手机共用。备案号显示在首页主图下方，点击可访问工信部备案网站。留空隐藏。', 'tenkinoko' ) );
	$add( 'icp_number', __( 'ICP备案号', 'tenkinoko' ), 'text', '' );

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

	$section( 'weather', 'particles', __( '全站天气粒子', 'tenkinoko' ), __( '默认仅首页飘落雨雪。NEWS 和文章页首随天气切换插画与配色，可分别开启普通天气粒子。节日页首不飘落雨雪，NEWS 入场动画在「节日主题」设置。', 'tenkinoko' ) );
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

	$section( 'holidays', 'holiday_calendar', __( '节日开关与日历', 'tenkinoko' ), __( '北京时间逐年循环。优先顺序为个人生日、春节、圣诞节、站长公开生日、网站周年。总开关也控制个人生日。', 'tenkinoko' ) );
	$add( 'holidays_enabled', __( '启用节日主题', 'tenkinoko' ), 'toggle', $native['holidays_enabled'] );
	$add( 'christmas_enabled', __( '启用圣诞节', 'tenkinoko' ), 'toggle', $native['christmas_enabled'] );
	$add( 'christmas_start', __( '圣诞节开始', 'tenkinoko' ), 'monthday', '12-24' );
	$add( 'christmas_end', __( '圣诞节结束', 'tenkinoko' ), 'monthday', '12-25' );
	$add( 'spring_enabled', __( '启用春节', 'tenkinoko' ), 'toggle', $native['spring_enabled'] );
	$add( 'spring_start', __( '春节开始 · 农历', 'tenkinoko' ), 'monthday', '01-01', array( 'lunar' => true ) );
	$add( 'spring_end', __( '春节结束 · 农历', 'tenkinoko' ), 'monthday', '01-15', array( 'lunar' => true ) );

	$section( 'holidays', 'christmas_quote', __( '圣诞节 · 首页台词', 'tenkinoko' ), __( '仅在圣诞主题生效时替换天气台词，回车换行。沿用首页的标题开关和排版。', 'tenkinoko' ) );
	$add( 'christmas_title', __( '圣诞台词', 'tenkinoko' ), 'textarea', __( "此刻，\n圣诞快乐。", 'tenkinoko' ) );

	$section( 'holidays', 'christmas_art', __( '圣诞节 · 场景插画', 'tenkinoko' ), __( 'NEWS 的彩球和文章页的松枝呼应首页。搜索与 404 分别使用雪花放大镜和礼物小火车。清空自选图可恢复内置插画。', 'tenkinoko' ) );
	foreach ( tenkinoko_holiday_scenes() as $scene => $label ) {
		foreach ( array( 'desk' => __( '桌面', 'tenkinoko' ), 'phone' => __( '手机', 'tenkinoko' ) ) as $device => $device_label ) {
			$add( "christmas_{$scene}_{$device}", $label . ' · ' . $device_label, 'image', 0, array( 'stock' => tenkinoko_holiday_stock( 'christmas', $scene, $device ) ) );
		}
	}
	$section( 'holidays', 'christmas_palette', __( '圣诞节 · 配色与飘雪', 'tenkinoko' ), __( '圣诞节首页固定雪天，沿用首页雨雪开关和强度。NEWS 彩球插画可淡入一次，文章、搜索和 404 插画保持静止。', 'tenkinoko' ) );
	$add( 'christmas_pine', __( '松绿 · 按钮与强调色', 'tenkinoko' ), 'color', '#115347' );
	$add( 'christmas_gold', __( '暖金 · 高亮', 'tenkinoko' ), 'color', '#ffda91' );
	$add( 'christmas_white', __( '雪白 · 文字', 'tenkinoko' ), 'color', '#fffdf5' );
	$range( 'christmas_flakes', __( '首页雪花数量上限', 'tenkinoko' ), 76, 0, 300 );
	$add( 'christmas_intro', __( 'NEWS 插画淡入一次', 'tenkinoko' ), 'toggle', false );

	$section( 'holidays', 'spring_quote', __( '春节 · 首页台词', 'tenkinoko' ), __( '默认从正月初一到十五，闰月不重复。公历 1901-02-19 至 2100-12-31 本地换算，超出范围跳过春节。台词可换行，沿用首页显示开关。', 'tenkinoko' ) );
	$add( 'spring_title', __( '春节台词', 'tenkinoko' ), 'textarea', __( "此刻，\n新年快乐。", 'tenkinoko' ) );
	$section( 'holidays', 'spring_art', __( '春节 · 场景插画', 'tenkinoko' ), __( '首页和 NEWS 左侧留白，文章页中间留白。搜索与 404 分别使用梅花放大镜和兔灯。清空自选图可恢复内置插画。', 'tenkinoko' ) );
	foreach ( tenkinoko_holiday_scenes() as $scene => $label ) {
		foreach ( array( 'desk' => __( '桌面', 'tenkinoko' ), 'phone' => __( '手机', 'tenkinoko' ) ) as $device => $device_label ) {
			$add( "spring_{$scene}_{$device}", $label . ' · ' . $device_label, 'image', 0, array( 'stock' => tenkinoko_holiday_stock( 'spring', $scene, $device ) ) );
		}
	}
	$section( 'holidays', 'spring_palette', __( '春节 · 配色', 'tenkinoko' ), __( '春节期间保留插画原色，暂停天气显示。节日结束后恢复常规天气和访客偏好。', 'tenkinoko' ) );
	$add( 'spring_red', __( '朱红 · 按钮与强调色', 'tenkinoko' ), 'color', '#b42b32' );
	$add( 'spring_gold', __( '淡金 · 高亮', 'tenkinoko' ), 'color', '#ffda8a' );
	$add( 'spring_white', __( '暖白 · 按钮文字', 'tenkinoko' ), 'color', '#fffaf1' );
	$section( 'holidays', 'spring_motion', __( '春节 · 节日动效', 'tenkinoko' ), __( '红包仅在首页飘落，手机自动减量。速度和大小以 100% 为原始效果。不透明度越低，红包越淡。关闭主题动效或开启减少动态效果时暂停。', 'tenkinoko' ) );
	$add( 'spring_packets_enabled', __( '首页飘落红包', 'tenkinoko' ), 'toggle', true );
	$range( 'spring_packet_count', __( '红包数量上限', 'tenkinoko' ), 12, 0, 24 );
	$range( 'spring_packet_speed', __( '红包飘落速度', 'tenkinoko' ), 100, 25, 200, '%' );
	$range( 'spring_packet_scale', __( '红包大小', 'tenkinoko' ), 100, 50, 180, '%' );
	$range( 'spring_packet_opacity', __( '红包不透明度', 'tenkinoko' ), 100, 0, 100, '%' );
	$add( 'spring_intro', __( 'NEWS 插画淡入一次', 'tenkinoko' ), 'toggle', true );

	$section( 'holidays', 'birthday_public', __( '生日 · 站长公开生日', 'tenkinoko' ), __( '全站展示会公开生日月日。个人生日请到「用户 → 个人资料」设置，仅本人可见。公历闰日及农历三十只在有这一天的年份生效，农历闰月不重复。', 'tenkinoko' ) );
	$select( 'birthday_calendar', __( '生日历法', 'tenkinoko' ), 'solar', array( 'solar' => __( '公历', 'tenkinoko' ), 'lunar' => __( '农历', 'tenkinoko' ) ) );
	$add( 'birthday_date', __( '站长生日（月-日）', 'tenkinoko' ), 'monthday', '' );
	$add( 'birthday_enabled', __( '全站展示站长生日', 'tenkinoko' ), 'toggle', false );
	$section( 'holidays', 'birthday_quote', __( '生日 · 首页台词', 'tenkinoko' ), __( '站长生日与个人生日共用这句祝福。', 'tenkinoko' ) );
	$add( 'birthday_title', __( '生日台词', 'tenkinoko' ), 'textarea', __( "此刻，\n生日快乐。", 'tenkinoko' ) );
	$section( 'holidays', 'birthday_art', __( '生日 · 场景插画', 'tenkinoko' ), __( '首页是生日蛋糕，NEWS 是礼物，文章页两侧点缀星星和彩带。搜索与 404 分别使用星星放大镜和气球礼盒。清空自选图可恢复内置插画。', 'tenkinoko' ) );
	foreach ( tenkinoko_holiday_scenes() as $scene => $label ) {
		foreach ( array( 'desk' => __( '桌面', 'tenkinoko' ), 'phone' => __( '手机', 'tenkinoko' ) ) as $device => $device_label ) {
			$add( "birthday_{$scene}_{$device}", $label . ' · ' . $device_label, 'image', 0, array( 'stock' => tenkinoko_holiday_stock( 'birthday', $scene, $device ) ) );
		}
	}
	$section( 'holidays', 'birthday_palette', __( '生日 · 配色', 'tenkinoko' ), __( '生日场景暂停天气显示，不改变原有天气偏好。', 'tenkinoko' ) );
	$add( 'birthday_ink', __( '墨蓝 · 按钮与标题', 'tenkinoko' ), 'color', '#1e385b' );
	$add( 'birthday_rose', __( '莓果粉 · 高亮', 'tenkinoko' ), 'color', '#ad4261' );
	$add( 'birthday_cream', __( '奶油白 · 按钮文字', 'tenkinoko' ), 'color', '#fffaf3' );
	$section( 'holidays', 'birthday_motion', __( '生日 · 节日动效', 'tenkinoko' ), __( '首页只飘落蛋糕上的糖霜星星，手机自动减量。文章页保持静止。', 'tenkinoko' ) );
	$add( 'birthday_stars_enabled', __( '首页糖霜星星', 'tenkinoko' ), 'toggle', true );
	$range( 'birthday_star_count', __( '星星数量上限', 'tenkinoko' ), 16, 0, 32 );
	$range( 'birthday_star_speed', __( '星星飘落速度', 'tenkinoko' ), 100, 25, 200, '%' );
	$range( 'birthday_star_scale', __( '星星大小', 'tenkinoko' ), 100, 50, 180, '%' );
	$range( 'birthday_star_opacity', __( '星星不透明度', 'tenkinoko' ), 100, 0, 100, '%' );
	$add( 'birthday_intro', __( 'NEWS 插画淡入一次', 'tenkinoko' ), 'toggle', true );

	$section( 'holidays', 'anniversary_calendar', __( '网站周年 · 日期与展示', 'tenkinoko' ), __( '开启节日总开关和网站周年后，每年公历当天按北京时间全站展示。2 月 29 日仅在闰年生效。', 'tenkinoko' ) );
	$add( 'anniversary_date', __( '周年日期（月-日）', 'tenkinoko' ), 'monthday', '' );
	$add( 'anniversary_enabled', __( '启用网站周年', 'tenkinoko' ), 'toggle', $native['anniversary_enabled'] );
	$section( 'holidays', 'anniversary_quote', __( '网站周年 · 首页台词', 'tenkinoko' ) );
	$add( 'anniversary_title', __( '周年台词', 'tenkinoko' ), 'textarea', __( "此刻，\n周年快乐。", 'tenkinoko' ) );
	$section( 'holidays', 'anniversary_art', __( '网站周年 · 场景插画', 'tenkinoko' ), __( '首页使用周年题字，其他页面沿用内置蛋糕系列插画。', 'tenkinoko' ) );
	foreach ( tenkinoko_holiday_scenes() as $scene => $label ) {
		foreach ( array( 'desk' => __( '桌面', 'tenkinoko' ), 'phone' => __( '手机', 'tenkinoko' ) ) as $device => $device_label ) {
			$add( "anniversary_{$scene}_{$device}", $label . ' · ' . $device_label, 'image', 0, array( 'stock' => tenkinoko_holiday_stock( 'anniversary', $scene, $device ) ) );
		}
	}
	$section( 'holidays', 'anniversary_palette', __( '网站周年 · 配色', 'tenkinoko' ) );
	$add( 'anniversary_ink', __( '墨蓝 · 按钮与标题', 'tenkinoko' ), 'color', '#1e385b' );
	$add( 'anniversary_rose', __( '莓果粉 · 高亮', 'tenkinoko' ), 'color', '#ad4261' );
	$add( 'anniversary_cream', __( '奶油白 · 按钮文字', 'tenkinoko' ), 'color', '#fffaf3' );

	$section( 'avatars', 'avatar_pool', __( '本地头像库', 'tenkinoko' ) );
	$section( 'avatars', 'avatar_settings', __( '分配与默认头像', 'tenkinoko' ), __( '从已启用的头像中选择。站长优先于文章作者。关闭自动分配时，新访客使用默认头像。已有评论保留原头像。', 'tenkinoko' ) );
	$add( 'avatar_library', __( '自动分配本地头像', 'tenkinoko' ), 'toggle', true );
	$add( 'avatar_default', __( '默认本地头像', 'tenkinoko' ), 'image', 0 );
	$add( 'avatar_owner', __( '站长头像', 'tenkinoko' ), 'image', 0 );
	$add( 'avatar_author', __( '文章作者头像', 'tenkinoko' ), 'image', 0 );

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
