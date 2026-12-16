# Tenkinoko 2.1 主题设置与验收记录

入口为 **外观 → 主题设置**，需要 `edit_theme_options` 权限。视觉基线取自设置面板开发前的工作区快照 `a8bae59`，其中已有最新页面、天气、评论和资源改动。分支还包含此前未合入 main 的工作。用 `git diff a8bae59..HEAD -- wp-content/themes/tenkinoko` 可单独审查设置面板。

## 对应清单

面板共有 7 栏、19 个设置组、103 个字段。配置管理执行操作，不单独存字段。首页每个字段分别有 `desk_` 和 `phone_` 前缀，手机断点为 600 px，平板使用桌面设置。

| 前台元素 | 字段数 | 后台字段及作用 |
| --- | ---: | --- |
| 首页 `.sky-image` | 8 | `background` 从媒体库替换整张主图。人物与天空已在同一张 JPEG 中。`fit` 控制填充，`focus_x / focus_y` 调整原有裁切焦点，拉伸时不显示焦点控件。 |
| 首页晴雨色调 | 12 | `brightness / saturation` 与 `rain_brightness / rain_saturation` 分别调节晴雨滤镜。`rain_tint / rain_opacity` 作用于原有雨幕 `.weather`。 |
| 首页 `.sky-copy h1` | 26 | `show_quote / title` 控制标题显示与换行。`{weather}` 使用 `sun_text / rain_text` 替换原来的 `.sun / .rain` 短句，可去掉占位符显示固定标题。`quote_color / opacity / align` 控制文字，`quote_` 加下述 6 个排版后缀控制字体。 |
| 配色 | 11 | `color_` 加 `primary / accent / paper / sheet / ink / heading / muted / link / hover / rule / button`。对应主色、辅助色、页面背景、菜单与输入框、正文、内页标题、次要文字、链接、悬停、边框、表单与返回按钮。只覆盖用户修改过的颜色，首页标题独立设色。 |
| 正文、内页标题、阅读区、导航 | 24 | `body_ / heading_ / reading_ / nav_` 各加 `family / file / size / weight / height / spacing`，依次为字体、文件、字号、字重、行高、字间距。字号、字重、行高为 0 时沿用页面原样式。 |
| 动效与阅读反馈 | 3 | `motion` 总开关，`rain` 首页雨滴，`progress` 文章阅读进度条。关闭雨滴保留晴雨切换和雨天色调。 |
| 站内页面过渡 | 3 | `page_on` 控制浏览器跨文档过渡。`page_duration` 为首页与 NEWS 淡出（240 ms），`history_duration` 为两页间缓存恢复光带（580 ms）。需浏览器支持并满足原有触发条件。 |
| 悬停与焦点 | 2 | `hover_on` 切换原交互过渡。`hover_duration` 修改 `--tk-fast`（160 ms），用于表单、搜索和文章工具。首页箭头等独立时长保持原值。 |
| 首页入口、NEWS 和列表 | 4 | `enter / caption / per_page / excerpt` 对应首页文章入口、NEWS 副标题、每页篇数、自动摘要长度。入口需要已发布的文章列表页，副标题只在页面标题为 NEWS 时显示。 |
| 文章 | 3 | `cover / minutes / speed` 对应独立特色图片、预计阅读时间、中日文每分钟字数。 |
| 搜索、404 | 3 | `search_title / lost_title / lost_note` 对应搜索标题、404 标题与提示。 |
| 自动天气与首页分享 | 4 | `morning / evening` 以访客本地时间切换，默认 6 时与 18 时，手动天气优先。`description / alt` 对应首页分享描述和画面说明，社交卡片取桌面主图。 |

### 本次纠正

- 删除上次面板引入的背景、人物、台词独立入场及帘幕揭开、播放频率、会话标志、滚动显现和额外的时序、触发、位移参数。不新增动画。快照中的整组文案 `arrive` 和晴天光效 `clearing` 保持原样，沿用系统减少动态效果偏好和总开关。
- 删除虚构的人物层、裁切轮廓、补绘空景、附加遮罩与模糊、副台词、额外定位和无对应元素的颜色设置。恢复首页与 404 的原始 CSS。删除上次接回的旧字体索引与五个子集。前台 CSS、图片和字体目录与快照无差异。
- 补齐当前晴雨短句、雨天亮度、饱和度与雨幕、文章进度及缓存恢复过渡等实际功能。预览中手动选择的天气随草稿保留，不改访客天气偏好。

## 草稿与配置

- 预览使用同源、带权限和 nonce 校验的前台 POST，复用首页、NEWS、公开文章、搜索与 404 模板。支持桌面、平板、手机。预览中拦截链接和提交，真实跨页过渡要在前台测试。编辑停顿 330 ms 后重新渲染预览。
- 可以单项、分组、整栏或全部恢复默认，撤销或放弃草稿。导出的是当前草稿。导入和重置经确认后先修改草稿，保存前不改变访客页面。保存时检查原配置指纹，冲突时可先导出草稿再刷新。
- 使用 WordPress Options API 的 `tenkinoko_studio`，v3 只存版本和非默认字段。v1 的 `background_id / headline` 映射至两端，`primary_color` 映射到 `color_primary`。v1、v2 先按当前字段清单过滤，移除不可用的字体选项。旧数据库记录由具备权限的用户进入后台时升级，保留校验通过的值。未识别版本不自动改写。v3 拒绝未知字段。
- JSON 最多 64 KB。导出记录站点、附件 ID 和 SHA-256 指纹，不包含媒体文件。导入时只有同站点、类型、ID、文件指纹都匹配才复用，其他引用跳过并提示重新选择。支持本地 JPEG、PNG、WebP、AVIF 与单字体 WOFF2（最多 12 MB，仍受站点上传限制）。默认使用系统字体。上传会创建媒体附件，撤销、迁移和恢复默认均不删除媒体。

无媒体的 v3 导入示例

```json
{
  "theme": "tenkinoko",
  "version": 3,
  "values": {
    "desk_title": "此刻，\n{weather}。",
    "desk_sun_text": "放晴了",
    "phone_rain_text": "雨还在下",
    "color_accent": "#ffd078"
  }
}
```

## 文件与部署

下列路径以 `wp-content/themes/tenkinoko/` 为基准。

| 文件 | 用途 |
| --- | --- |
| `functions.php`、`style.css` | 2.1.0 入口、文本域、摘要与分页 |
| `inc/studio.php`、`inc/studio-schema.php` | 配置、默认值、校验、预览与迁移 |
| `inc/studio-admin.php`、`assets/studio/studio.js`、`assets/studio/studio.css` | 设置页、媒体、AJAX、备份和预览控制 |
| `inc/studio-render.php`、`inc/studio-motion.php` | 主图、标题、差异样式与原有动效开关 |
| `header.php`、`front-page.php`、`assets/js/weather.js` | 晴雨、预览隔离、主图预加载、标题和分享 |
| `404.php`、`search.php`、`inc/interior.php`、`template-parts/collection.php`、`template-parts/reading.php` | 各页内容、封面及阅读时间 |

仓库根目录的 `tools/tenkinoko-studio/check.php` 在已启用主题的本地 WordPress 上执行，不写配置。此文档和检查脚本无需部署到主题。发布时按 [CSS 构建说明](../tenkinoko-css/README.md) 生成产物并清理页面缓存。未构建时主题回退到源 CSS。

```sh
php tools/tenkinoko-studio/check.php
npm ci --prefix tools/tenkinoko-css --ignore-scripts
npm test --prefix tools/tenkinoko-css
npm run build --prefix tools/tenkinoko-css
```

## 本地验收记录

2026-12-16，Windows XAMPP、WordPress 7.1.5、PHP CLI 8.5.13、无头 Microsoft Edge。浏览器测试使用独立会话。涉及写入或重置的步骤只在测试站执行。

- 103 个字段均设置非默认值，保存、刷新、回读一致，再恢复默认。实测媒体库选图、WOFF2 上传、晴雨切换与编辑、前后台草稿隔离、下载及导入、页面往返、全局关闭和减少动态效果。抽测五类页面的布局、文字、色值、排版、分页、封面与阅读时间。普通仪表盘及访客页没有加载面板资源。
- 验证权限、nonce、过期修订、异常类型、非法颜色和范围、非字体文件、跨站媒体、v1 转换、v2 数据库迁移、v3 未知字段与错误版本。未发现主题脚本未捕获异常。测试环境阻止了 WordPress 原生 Gravatar 请求，负向测试产生预期 4xx。
- 对照快照，分别在晴天、雨天和减少动态效果下截取 1440 × 900、820 × 1180、390 × 844 首屏。五类页面共 30 组，尺寸一致且无横向溢出。23 组逐像素相同，6 组 404 及雨天平板搜索页每组有 8 至 319 个像素相差最多 1/255 色阶。后台另测 1520、1200、820、390、320 px。未覆盖 Safari、Firefox 或实体触屏，未强制验证浏览器确实命中往返缓存。

### 默认前台性能

新浏览器上下文 Resource Timing 统计初始资源数及主题外链传输字节。基线使用快照当时可用的构建文件，完成后按仓库脚本重新构建。NEWS 和搜索的 CSS 变化包含源文件回退切回压缩构建的影响，不能归因于面板优化。

| 页面 | 初始资源数（前后相同） | 主题 CSS 字节 | 主题 JS 字节 |
| --- | ---: | ---: | ---: |
| 首页 | 7 | 6089 → 6089 | 8205 → 8363 |
| NEWS | 10 | 16350 → 6227 | 11375 → 11533 |
| 文章 | 12 | 10639 → 10639 | 15006 → 15164 |
| 搜索 | 8 | 11649 → 5677 | 8205 → 8363 |
| 404 | 6 | 4049 → 4049 | 4621 → 4621 |

默认无字体请求，无额外前台文件请求。加载天气脚本的页面增加 158 字节，用于预览和雨滴开关。自选图片与字体的开销取决于文件本身。

同一数据库下，PHP CLI 加载 WordPress 与模板，每页交替运行 7 次取中位数。快照通过模板路径过滤器载入，未携带未跟踪的哈希构建。新主题已初始化自动加载的空配置。

| 页面 | 查询数（前后相同） | 时间 ms | 峰值内存变化 |
| --- | ---: | ---: | ---: |
| 首页 | 16 | 683.89 → 684.77 | +138 KiB |
| NEWS | 26 | 706.13 → 700.83 | +112 KiB |
| 文章 | 34 | 705.58 → 714.26 | +176 KiB |

小样本包含 PHP 冷启动和本机波动，不能据此推断生产站 TTFB 或 Core Web Vitals。
