# Tenkinoko CSS 构建与复测

主题可以直接加载源文件。生产构建是可选步骤，使用 Node.js 20 或更新版本，在仓库根目录执行以下命令。

```sh
npm ci --prefix tools/tenkinoko-css --ignore-scripts
npm test --prefix tools/tenkinoko-css
npm run build --prefix tools/tenkinoko-css
```

构建工具读取当前工作区的 `assets/css/*.css` 和 `assets/fonts/article-serif/display.css`，在源文件旁生成带 16 位内容哈希的 `.min.css` 和 `.min.css.gz`，因此相对路径不变。最后以重命名方式发布 `assets/css-manifest.json`。源文件、主题头部的 `style.css` 和 WordPress 核心文件不会被生成器覆盖。单次构建结束后再启动下一次构建。

## 部署与回退

- 部署主题源文件、构建产物和清单。构建产物由 Git 忽略，在部署所用的源码版本上生成。保持源文件字节一致，包括换行格式。先同步新资源，再发布清单。无需将 Node.js 或依赖目录部署到生产服务器。
- 保留上一版本的哈希文件，直到旧 HTML 缓存和回滚窗口都已失效。工具不会自动删除历史资源。
- 原有 enqueue 条件、句柄、依赖、媒体类型和版本参数不变。`inc/styles.php` 只在主题前台替换本主题资源的 URL。源文件哈希变化、产物缺失、没有清单、子主题、自定义预览或 `SCRIPT_DEBUG` 开启时使用原路径。调试单页时可在开发环境使用 WordPress 的 `SCRIPT_DEBUG`。要整体停用构建版本，可将清单移出资源目录并清理页面缓存。
- Apache 上的 `assets/.htaccess` 仅给哈希 CSS 设置一年不可变缓存。启用 `mod_headers`、`mod_rewrite` 和允许对应目录指令时，可向明确接受 gzip 的客户端发送预压缩文件。服务器禁止目录配置时，请将等效规则放入站点配置，或不部署这份目录规则。其他服务器仍可直接发送标准 CSS。不要重复压缩已编码的响应。
- 新增样式或修改页面模板时，检查 `compile.mjs` 里的选择器分组。只有整个选择器列表都符合排除条件时才跳过规则。保留通用、混合及动态规则。旧版图文封面模板继续使用完整样式。文章模板和构建时不一致时也使用完整封面样式。

## 发布检查

1. 访问首页、NEWS、归档、搜索、带封面和无封面文章、404。确认 Network 中的 CSS 没有重复请求或错误。变更一份本地开发 CSS 后应只有该文件恢复源路径，重新构建后应切换到新哈希。
2. 对同一 URL 分别发送 `Accept-Encoding: gzip` 和 `Accept-Encoding: identity`，检查解码内容、`Vary`、`Cache-Control`、`Content-Type`。以正常导航复访并检查缓存。
3. 分别测试普通动画和减少动态效果，检查天气切换、键盘导航、搜索、封面、目录、评论区和页面过渡。不要根据单次 Coverage 删除规则。
4. 参见[性能审计](AUDIT.md)和[测量样本](samples.json)。本次数据对应审计时的本地工作区，其他站点内容、媒体、主题源文件或浏览器版本会影响结果。
