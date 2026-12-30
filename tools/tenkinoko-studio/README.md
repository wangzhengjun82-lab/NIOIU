# Tenkinoko 2.1 主题设置与验收记录

入口为 **外观 → 主题设置**，需要 `edit_theme_options` 权限。设置面板复用前台模板，未修改的选项沿用主题样式。

## 本地头像库

- 管理员须有管理选项、编辑主题设置和上传文件权限。库操作使用独立的登录 AJAX 和 nonce，上传、停用、替换、删除即时生效。默认、站长、作者和自动分配仍使用 Studio 草稿与保存按钮。
- 最多同时选择 24 张，单张上限 10 MB。浏览器逐张裁切为 256 × 256 PNG，上传前可拖动或使用方向键调整构图。原图留在本机。服务端核验格式、尺寸、实际大小和重复内容，用 WordPress 附件 API 入库。头像不生成额外缩略图。
- 附件元数据 `_tenkinoko_avatar` 存储启用状态。普通媒体查询排除该标识，Studio 只按页取专用附件。前台依然通过本地图片 URL 显示头像，媒体库隔离不限制图片文件公开访问。
- 第一次管理时分批固定历史引用，兼容原有系列文件。停用只影响新身份的分配。已绑定的用户及持有有效匿名 Cookie 的访客再次评论时沿用原图，填写昵称也不会改变头像。图片缺失或损坏时显示本地回退图，保留原绑定以便文件恢复后自动显示。
- 评论、注册用户、匿名身份、默认设置或文章仍有引用时禁止永久删除。Studio 仅展示匿名身份引用数量。替换时创建新附件并保留旧引用。更换正在使用的角色图后，须保存设置再停用旧图。
- 本地安装匿名身份表后执行 `php tools/tenkinoko-studio/guest-identity-check.php`。脚本用临时表和模拟元数据检查编号、审核、停用后的连续性及匿名引用统计。
- 备份应同时包含数据库和 uploads 目录。Studio JSON 保存分配设置，不打包头像库文件、评论或用户数据。

## 对应清单

管理员面板共有 10 栏、42 个设置组、234 个字段。配置管理执行操作，不单独存字段。首页画面和台词分别使用 `desk_`、`phone_` 前缀，手机断点为 600 px，平板使用桌面设置。

| 前台元素 | 字段数 | 后台字段及作用 |
| --- | ---: | --- |
| 首页 `.sky-image` | 26 | `background` 从媒体库替换晴天主图。四景共用 `fit`，独立保存图片和 `focus_x / focus_y`，拉伸时不显示焦点控件。 |
| 首页天气色调 | 8 | `brightness / saturation` 调节晴天。`rain_tint / rain_opacity` 配置可选雨幕，默认透明。 |
| 首页页脚 | 1 | 在「首页设置 → 首页页脚」填写「ICP备案号」并保存。`icp_number` 为桌面和手机共用的纯文本，留空隐藏。首页首屏底部为[工信部备案链接](https://beian.miit.gov.cn/)预留约 30 px 和设备安全区。主图沿用原取景，仅收起底边。 |
| 首页 `.sky-copy h1` | 30 | `show_quote / title` 控制标题显示与换行。`{weather}` 对应 `sun_text / rain_text / cloudy_text / snowy_text`，可去掉占位符显示固定标题。`quote_color / opacity / align` 控制文字，`quote_` 加下述 6 个排版后缀控制字体。 |
| 配色 | 11 | `color_` 加 `primary / accent / paper / sheet / ink / heading / muted / link / hover / rule / button`。对应主色、辅助色、页面背景、菜单与输入框、正文、内页标题、次要文字、链接、悬停、边框、表单与返回按钮。只覆盖用户修改过的颜色，首页标题独立设色。 |
| 正文、内页标题、阅读区、导航 | 24 | `body_ / heading_ / reading_ / nav_` 各加 `family / file / size / weight / height / spacing`，依次为字体、文件、字号、字重、行高、字间距。字号、字重、行高为 0 时沿用页面原样式。 |
| 动效与阅读反馈 | 2 | `motion` 总开关，`progress` 文章阅读进度条。 |
| 全站天气粒子 | 21 | `weather_quality` 选择画质档位。保留总开关 `rain` 与智能适配 `particle_adaptive`。`particle_home_`、`particle_news_`、`particle_post_` 各有 `enabled / intensity`，默认仅首页开启，强度分别为 100%、55%、30%。`particle_rain_` 和 `particle_snowy_` 分别保存 `count / speed / scale / opacity / wind / mobile`。见[粒子操作与默认值](../tenkinoko-weather/README.md#全站天气粒子)。 |
| 站内页面过渡 | 3 | `page_on` 控制浏览器跨文档过渡。`page_duration` 为首页与 NEWS 光影淡出（160 ms），`history_duration` 为两页间缓存恢复光带（320 ms）。普通内页光影淡出为 140 ms。开启减少动态效果时不播放这些过渡。 |
| 悬停与焦点 | 2 | `hover_on` 切换原交互过渡。`hover_duration` 修改 `--tk-fast`（160 ms），用于表单、搜索和文章工具。首页箭头等独立时长保持原值。 |
| 首页入口、NEWS 和列表 | 4 | `enter / caption / per_page / excerpt` 对应首页文章入口、NEWS 副标题、每页篇数、自动摘要长度。入口需要已发布的文章列表页，副标题只在页面标题为 NEWS 时显示。 |
| 文章 | 3 | `cover / minutes / speed` 对应独立特色图片、预计阅读时间、中日文每分钟字数。 |
| 搜索、404 | 3 | `search_title / lost_title / lost_note` 对应搜索标题、404 标题与提示。 |
| 天气运行模式、时段、智能雪天 | 8 | `weather_mode / weather_default / weather_lock / weather_manual` 决定基础模式、默认值、锁定和手动权限。`weather_schedule / weather_schedule_snow` 控制时段和雪天参与。`weather_smart_snow / weather_event` 分别控制实际降雪识别和全站活动。内页配色自动跟随天气。见[天气系统报告](../tenkinoko-weather/README.md)。 |
| 节日主题 | 66 | 节日日历、插画、台词、配色和动效。 |
| 本地头像 | 4 | 默认头像、站长头像、文章作者头像和自动分配。头像库直接管理专用附件，独立于设置草稿。 |
| 首页分享 | 2 | `description / alt` 对应分享描述和画面说明，社交卡片取首页默认场景的桌面主图。 |

首页文案入场 `arrive` 和晴天光效 `clearing` 服从动效总开关和系统的减少动态效果偏好。预览中手动选择的天气随草稿保留，不改访客天气偏好。

## 草稿与配置

- 预览使用同源、带权限和 nonce 校验的前台 POST，复用首页、NEWS、公开文章、搜索与 404 模板。支持桌面、平板、手机。预览中拦截链接和提交，真实跨页过渡要在前台测试。粒子参数直接更新高级参数小窗和已打开的首页、NEWS 或文章预览，其他设置在编辑停顿 330 ms 后重新渲染。
- 可以单项、分组、整栏或全部恢复默认，撤销或放弃草稿。导出的是当前草稿。导入和重置经确认后先修改草稿，保存前不改变访客页面。保存时检查原配置指纹，冲突时可先导出草稿再刷新。
- WordPress Options API 的 `tenkinoko_studio` 当前为 v12，只存版本和非默认字段。v1 的 `background_id / headline` 映射至两端，`primary_color` 映射到 `color_primary`。v1、v2 先按当前字段清单过滤，移除不可用的字体选项。v3 升级时移除模拟雨天的饱和度和亮度，保留自定义雨幕、台词和主图。v5 将旧自定义晴雨时间转为可编辑时段，保留原运行方式。旧自动模式启用实时与智能雪天，旧智能雪天模式启用固定与智能雪天。v11 移除独立天气配色开关。v12 移除八组电影分类开关，保留头像用途和已有选择。旧配置在读取时迁移，下次主动保存才更新版本。当前版本拒绝未知字段，未识别版本不会自动改写。
- JSON 最多 64 KB。导出记录站点、附件 ID 和 SHA-256 指纹，不包含媒体文件。导入时只有同站点、类型、ID、文件指纹都匹配才复用，其他引用跳过并提示重新选择。支持本地 JPEG、PNG、WebP、AVIF 与单字体 WOFF2（最多 12 MB，仍受站点上传限制）。默认使用系统字体。上传会创建媒体附件，撤销、迁移和恢复默认均不删除媒体。

无媒体的 v5 导入示例

```json
{
  "theme": "tenkinoko",
  "version": 5,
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
| `functions.php`、`style.css` | 主题入口、文本域、摘要与 NEWS 每页篇数 |
| `inc/interior.php`、`inc/styles.php` | 前台资源加载、构建样式选择、列表分页、封面和阅读时间 |
| `inc/studio.php`、`inc/studio-schema.php` | 配置、默认值、校验、预览与迁移 |
| `inc/studio-admin.php`、`assets/studio/studio.js`、`assets/studio/studio.css` | 设置页、媒体、AJAX、备份和预览控制 |
| `inc/studio-render.php`、`inc/studio-motion.php` | 主图、标题、差异样式与原有动效开关 |
| `header.php`、`front-page.php`、`inc/weather*.php`、`assets/js/weather*` | 四景选择、预览隔离、主图预加载、天气服务和雨雪绘制 |
| `404.php`、`search.php`、`template-parts/collection.php`、`template-parts/reading.php` | 各页内容 |

仓库根目录的 `tools/tenkinoko-studio/check.php` 在已启用主题的本地 WordPress 上执行，不写配置。此文档和检查脚本无需部署到主题。发布时按 [CSS 构建说明](../tenkinoko-css/README.md) 生成产物并清理页面缓存。未构建时主题回退到源 CSS。

```sh
php tools/tenkinoko-studio/check.php
npm ci --prefix tools/tenkinoko-css --ignore-scripts
npm test --prefix tools/tenkinoko-css
npm run build --prefix tools/tenkinoko-css
```

## 本地验收记录

以下记录对比设置面板开发前的快照 `a8bae59` 与面板版本 `4bc356f`，数据采于主题资源清理前。2026-12-16，Windows XAMPP、WordPress 7.1.5、PHP CLI 8.5.13、无头 Microsoft Edge。浏览器测试使用独立会话。涉及写入或重置的步骤只在测试站执行。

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
