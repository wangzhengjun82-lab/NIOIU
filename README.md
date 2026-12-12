# NIOIU · Tenkinoko

本仓库包含 WordPress 站点代码，唯一随仓库提供的主题为 [Tenkinoko 2.0.0](wp-content/themes/tenkinoko/)。主题使用经典 PHP 模板，样式、脚本、字体和插画可直接加载，无需构建。

## 安装与更新

1. 已有站点更新前备份数据库和媒体库，保留本机的 `wp-config.php`、`.htaccess`、上传目录及插件配置。仓库不包含数据库和上传文件。
2. 全新安装时，从 `wp-config-sample.php` 创建本机配置并填写数据库连接和密钥。在加载 `wp-settings.php` 前加入以下定义，让安装程序选中仓库内的主题。

   ```php
   define( 'WP_DEFAULT_THEME', 'tenkinoko' );
   ```

3. 在「外观 → 主题」确认 Tenkinoko 已启用。在「设置 → 阅读」选择静态首页，将两个不同的已发布页面分别指定为主页和文章页（NEWS）。首页的「浏览文章」读取文章页的固定链接。
4. 在「外观 → 菜单」设置主导航（`primary`），加入首页及 NEWS。可在「外观 → 小工具」配置内页侧栏。升级 WordPress 后如需保持单主题部署，检查是否新增了随附主题。

## 目录

| 路径 | 用途 |
| --- | --- |
| `wp-admin/`、`wp-includes/` 和根目录 WordPress 文件 | WordPress 核心，按官方版本维护 |
| `wp-content/plugins/`、`wp-content/languages/` | 插件及语言包 |
| `wp-content/themes/tenkinoko/` | 正式主题，含主题声明、入口模板和公共函数 |
| `tenkinoko/inc/`、`tenkinoko/template-parts/` | 资源注册、查询辅助函数、导航、列表、阅读及特色图组件 |
| `tenkinoko/assets/` | 页面样式、导航与阅读脚本、晴雨交互、字体和图像 |

首页使用 `front-page.php`。NEWS、归档及搜索结果共用 `template-parts/collection.php`，文章、页面及附件共用 `template-parts/reading.php`。修改前可查阅[设计说明、特色图片规则和素材许可](wp-content/themes/tenkinoko/DESIGN.md)。电影画面的公开使用授权尚未核实，公开上线前需确认授权或替换。

## 验证更新

- 对主题 PHP 文件执行 `php -l`，对 `assets/js/` 下的脚本执行 `node --check`，检查 PHP 注册的资源及 CSS 中的相对路径。
- 在桌面、平板与手机上打开首页，切换晴雨并从导航和「浏览文章」进入 NEWS。验证有图和无图文章、大图查看与关闭、评论、独立页面、归档、搜索及 404。
- 检查浏览器控制台和网络请求。将截图、调试输出及本地备份放在站点目录之外。
