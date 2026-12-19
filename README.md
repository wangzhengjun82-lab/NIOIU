# NIOIU · Tenkinoko

本仓库包含 WordPress 站点代码，唯一随仓库提供的主题为 [Tenkinoko 2.1.0](wp-content/themes/tenkinoko/)。主题使用经典 PHP 模板和系统字体，可直接加载源 CSS、脚本和插画。[CSS 构建](tools/tenkinoko-css/README.md#构建)是可选的生产优化。

## 安装与更新

1. 已有站点更新前备份数据库和媒体库，保留本机的 `wp-config.php`、`.htaccess`、上传目录及插件配置。仓库不包含数据库和上传文件。
2. 全新安装时，从 `wp-config-sample.php` 创建本机配置并填写数据库连接和密钥。在加载 `wp-settings.php` 前加入以下定义，让安装程序选中仓库内的主题。

   ```php
   define( 'WP_DEFAULT_THEME', 'tenkinoko' );
   ```

3. 在「外观 → 主题」确认 Tenkinoko 已启用。在「设置 → 阅读」选择静态首页，将两个不同的已发布页面分别指定为主页和文章页（NEWS）。首页的「浏览文章」读取文章页的固定链接。
4. 在「外观 → 菜单」设置主导航（`primary`），加入首页及 NEWS。可在「外观 → 小工具」配置内页侧栏。升级 WordPress 后如需保持单主题部署，检查是否新增了随附主题。
5. 在「外观 → 主题设置」预览首页、配色、排版、天气和动效，保存后对访客生效。自选主图和 WOFF2 字体保存在媒体库。迁移站点前请阅读[主题设置与配置导入说明](tools/tenkinoko-studio/README.md)，导出的 JSON 不含媒体文件。

## 目录

| 路径 | 用途 |
| --- | --- |
| `wp-admin/`、`wp-includes/` 和根目录 WordPress 文件 | WordPress 核心，按官方版本维护 |
| `wp-content/plugins/`、`wp-content/languages/` | 插件及语言包 |
| `wp-content/themes/tenkinoko/` | 正式主题，含主题声明、入口模板和公共函数 |
| `tenkinoko/inc/`、`tenkinoko/template-parts/` | 资源注册、设置校验与渲染、导航、列表、阅读和评论 |
| `tenkinoko/assets/` | 前台样式、脚本、图像和主题设置面板资源 |
| `tools/` | CSS 构建和主题设置检查工具，无需部署到主题目录 |

首页使用 `front-page.php`。NEWS 和归档共用 `template-parts/collection.php`，搜索使用 `search.php` 和 `template-parts/content-search.php`，文章、页面及附件共用 `template-parts/reading.php`。修改前可查阅[设计说明、特色图片规则和素材许可](wp-content/themes/tenkinoko/DESIGN.md)。电影画面的公开使用授权尚未核实，公开上线前需确认授权或替换。

## 验证更新

- 对主题 PHP 文件执行 `php -l`，对 `assets/js/` 和 `assets/studio/` 下的脚本执行 `node --check`。在已启用主题的本地 WordPress 上运行 `php tools/tenkinoko-studio/check.php`。安装 CSS 工具依赖后运行 `npm test --prefix tools/tenkinoko-css`，检查样式和图片引用。
- 在桌面、平板与手机上打开首页，切换晴、雨、阴、雪并从导航和「浏览文章」进入 NEWS。验证有图和无图文章、大图查看与关闭、评论、独立页面、归档、搜索及 404。全站天气的设置、服务接入和性能对比见[天气系统交付说明](tools/tenkinoko-weather/README.md)。
- 检查浏览器控制台和网络请求。将截图、调试输出及本地备份放在站点目录之外。
