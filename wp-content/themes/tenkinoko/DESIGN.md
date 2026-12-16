# 雨过天晴

Tenkinoko 2.0 为经典 WordPress 主题。首页由 front-page.php 渲染，天台画面独占入口，文章列表与页脚从内页开始显示。「浏览文章」仅在文章页已发布时显示。文章索引读取后台「设置 → 阅读」指定的文章页，菜单使用 primary。页眉与页脚不展示站名或标志，保留后台站点标识设置和标题元数据。内页页脚提供 RSS 订阅与已发布的隐私政策链接，文章、归档及搜索页底部可返回 NEWS 或首页。404 的返回首页入口位于主内容区。没有数据库迁移。

## 画面与交互

[人物资料](https://makotoshinkai.fandom.com/wiki/Hina_Amano)的检索片段提到阳菜给帆高食物，也喜欢看人们在晴天时的快乐。结合[故事梗概](https://en.wikipedia.org/wiki/Weathering_with_You#Plot)中短暂放晴的代价、雨中的重逢，我把天气选择留给读者。天台保留云的阴影，雨景也可以安心阅读。原图里光束与人物在画宽约 56% 处上下呼应，手机裁切让这条线落在标题右侧。

[新海诚访谈](https://www.animationscoop.com/interview-makoto-shinkai-director-weathering-with-you/)讨论雨落在不同表面的表现。[色彩设计与摄影团队访谈](https://www.eizoglobal.com/solutions/casestudies/creative-work/cwfilms/index.html)谈到各镜头内颜色的比例和明度。站点从天台暗云取深青方向，以 #163447 写正文，用 #106b80 区分可操作的信息，#ffda85 呼应穿云光束，#fffefa 接近受光的纸。色值为网页可读性调整后的设计选择。

NEWS 的白色标题落在雨云下，视角从首页人物身后移到天台栏杆前，云隙里的光落在城市上。原桥景保留在标签与作者归档。文章单页以居中的标题、署名与浅色云景引入正文。文章日期通往按月归档。搜索用燕子与落日，404 则回到雨后的水岸。页内目录由阅读脚本按标题数量及正文长度生成。

首页、NEWS、搜索页和普通文章单页默认按访客设备的本地时间显示天气，每天 06:00 转晴，18:00 转雨。时段由 `header.php` 中的 `data-morning` 和 `data-evening` 设置。在首页手动选择后，浏览器通过 `localStorage` 为本站保存晴雨偏好，跨页、刷新、重新打开和同一浏览器的标签页都沿用选择。首页点击「恢复自动」即可清除偏好并按当前时间重新判断。浏览器禁用存储时，手动选择只在当前页面生效。减少动态效果时首页保留静态切换，内页均用静态插画。

## 素材清单与使用范围

- assets/images/top/sky-hina-rooftop.jpg 为委托方指定的主题原图，文件保持原样。assets/images/interior/news-sunbreak.webp、lost-waterfront.webp、lost-waterfront-wide.webp 来自同一仓库 main 的 663770e。原主题说明将电影图像权利归于「天気の子」製作委員会，注明仅供本地学习。未取得或验证这些文件的公开传播许可，公开上线前应确认授权或替换。文章正文与媒体库图片沿用作者设置。
- assets/images/interior/hill.webp 与 hill-small.webp 由本次内置 image_gen 生成的同一张街景转码，分别用于大屏和窄屏。无第三方图片输入。适用生成服务条款。后附完整提示词。
- assets/images/interior/daybreak.svg（仅作评论头像底图）、swallows.svg、首页按钮与天气图标为本次手绘矢量，随主题代码使用 GPL-2.0-or-later。
- 文章正文优先使用设备自带的 Georgia、Songti SC、SimSun 和 Noto Serif SC。标题延续原有系统衬线字体回退顺序。主题不请求 Web 字体，具体字形取决于设备安装的字体。
- 首页素材源自 [Pil0tXia 壁纸集](https://www.pil0txia.com/post/2020-10-01_tenki-no-ko-4k-hdr-wallpaper/) 中的 `WEATHERING WITH YOU_002512.602.webp`，经委托方指定移除左侧人物。原帧仅临时下载对照，站点不外链。评论头像仍由 WordPress 原生设置控制。

## 搜索页插画

搜索页右侧的弧形画框展示河岸与飞燕，插画和页首底色随首页的天气设置变化。河岸插画用内置 imagegen 生成燕子与落日，再以晴景为底图生成暮雨版。两种尺寸分别为 1008 × 672 和 480 × 320。

- 晴景为 `assets/images/interior/search-riverside-sun.webp` 与 `search-riverside-sun-small.webp`。
- 雨景为 `assets/images/interior/search-riverside-rain.webp` 与 `search-riverside-rain-small.webp`。
- 有特色图片时展示文章封面。没有可公开展示的封面时，按文章 ID 选取装饰图。游鱼、街景、电车、日光与雨景分别取自主题的 `news-sky-fish`、`hill`、`news-train`、`news-sunlight` 与 `news-rain` 插画，沿用各自的使用范围。`assets/images/search/` 保存 280 × 175 和 536 × 335 两档 WebP 缩略图。
- 空状态使用手绘纸飞机 `assets/images/interior/search-flight.svg`。重新搜索链接将焦点送回页首输入框，分类入口读取站内现有分类。

**晴景生成提示词**

Use case: illustration-story. Original bitmap artwork for the right side of a Chinese WordPress journal search masthead. An original hand-painted dusk over a quiet urban riverside after a sunny day: two recognizable dark teal swallows with forked tails flying over a broad river, soft golden sun just above a distant neighborhood, a subtle river reflection and thin layered clouds. Painterly Japanese animation background with gouache and watercolor edges, restrained and airy, readable at a very small size. Cool pale teal and mist blue at the left, ivory clouds, warm apricot sun at the right, deep teal detail. Wide landscape 3:2, full bleed. Concentrate the two birds and sun together at about 68% from left in the central horizontal band, with quiet low-contrast sky and water in the left third, clear framing and no foreground figures. No lettering, UI, border, branding, or watermark.

**雨景编辑提示词**

Use case: lighting-weather. Use the provided sunny watercolor riverside as the edit target for the rain version of the same WordPress search artwork. Lock the exact camera, 3:2 framing, horizon height, bridge, distant riverside rooftops, river perspective and reflections, and the scale, silhouettes, and positions of both fork-tailed swallows. Change weather and lighting only: a gentle visible evening shower with fine diagonal streaks, soft layered slate-blue clouds where the sun was, a cool muted blue-gray and teal atmosphere, small ripples on the river, distant existing window lights softly amber and reflected in the water. Maintain luminous watercolor and gouache texture, with a soft pale region on the left to blend into the site background. The birds must remain clearly readable at small size; keep the sky luminous enough to read the rain and birds, no dramatic thunderstorm. No wording, logos, borders, people, or additions.

## NEWS 云隙下的城市

以本地首页去掉左侧人物后的图片为参考，用 image_gen 生成从天台向外看的新画面。保留雨云、淡粉色光晕、铁栏和野花，右侧光束引向城里亮起的屋顶，左侧暗云留给标题。公开使用前需确认参考素材的授权范围。

- `assets/images/interior/news-sunlight.webp`（2172 × 724）和 `news-sunlight-small.webp`（1440 × 480）来自同一张图。仅用于 NEWS。
- 雨天版 `news-drizzle.webp` 和 `news-drizzle-small.webp` 由 image_gen 参考晴天城市图与首页天台图生成，尺寸与晴天版一致。用青灰雨幕、淡粉云隙和零星窗灯表现暮雨。手机上将取景中心向右移，保留塔和近处的湿栏杆。旧版 `news-rain.webp` 与 `news-rain-small.webp` 留作备选。
- 桌面页首高度为视口宽度的 25%，限制在 240 至 460 像素。宽度不超过 680 像素时改为 48%，限制在 184 至 224 像素。用最小高度容纳换行标题。

## 原 NEWS 雨后电车（已停用）

首页的视线从天台向上，NEWS 则沿着桥面平移。插画由 image_gen 根据文字生成，未输入第三方图片。两种尺寸来自同一张原图，保留备选。

- `assets/images/interior/news-train.webp`（2172 × 724）
- `assets/images/interior/news-train-small.webp`（1440 × 480）

## 原 NEWS 晴空游鱼（已停用）

[制作方的故事简介](https://www.cwfilms.jp/products/article/tenkinoko.html)与[电影场景报道](https://mantan-web.jp/article/20190330dog00m200023000c.html)提供了雨停后城市重新亮起的创作参考。插画由内置 image_gen 根据下方文字生成，无第三方图片输入，适用生成服务条款。两种 WebP 均保留备选。

- `assets/images/interior/news-sky-fish.webp`（2172 × 724）
- `assets/images/interior/news-sky-fish-small.webp`（1440 × 480）

A single fully painted ultra-panoramic 3:1 horizontal anime feature film background, edge-to-edge artwork, 3072x1024. An original cinematic Japanese summer afternoon above Tokyo, an extraordinary fleeting moment as a shower clears. Elevated view out across the immensely vast Tokyo skyline. A luminous translucent school of tiny silver-blue rain fish emerges in the sky on the RIGHT, swimming upward through the shafts of light like shards of a puddle suspended in air. One elegant koi made entirely of clear water, with a recognizable silhouette, transparent fins and glittering glints, leaps toward upper right at x=72%, y=46%, length around 17% of the picture width, trailing many small water droplets and just a few smaller water fish. Airy, graceful, magical and understated. NO solid orange fish. Incredible billowing sunlit white cumulus towers with pale peach fringes curve around an intensely clear turquoise-blue sky opening on right. Iridescent sunbeams from the upper right graze the wet rooftops and the distant spire of Tokyo Skytree, fine intricate miniature city just along the bottom quarter. Left third is a quiet mid-deep petrol blue cloud bank in shade with very little detail, blue skies opening to the right. Cool periwinkle shadows, warm apricot glints. Fresh, dazzling, a sense of human hope and summer air, gorgeously hand-painted luminous Japanese anime scenery, sharp cel-painted edges plus delicate atmospheric perspective. Focal elements all inside the middle horizontal band (y=30–70%). No human figures, no rooftop foreground, no bridge, no text, logos, borders, letterbox or typography.

## 街景生成提示词

Ultra wide 3:1 panoramic anime background painting, a quiet Tokyo hillside neighborhood after a summer shower. Cinematic Japanese hand-painted anime film background art, exquisite delicate architectural linework, wet blue sloping street reflecting warm sun, hydrangea flowers, the small red roof of a distant shrine, glistening cables catching light, a utility pole on far right, vast luminous billowing ivory cumulus, turquoise sky and lavender-blue cloud shadows, streaks of apricot sunlight, glowing mist over distant buildings. Horizon halfway down. Strongest details on right half, luminous airy negative space on left fading into light. No text, no characters, no logos, no graphic overlay. Designed for a panoramic journal masthead.

## 访客评论

普通文章开放访客评论时，只需填写评论，昵称留空显示为「过路人」。访客评论审核后公开，在 WordPress 后台「评论 → 待审」处理。管理员通知仍沿用「设置 → 讨论」。登录用户、独立页面与已关闭评论的文章沿用原流程。没有修改数据库中的姓名与邮箱必填选项。

主题在 `inc/guest-comments.php` 验证文章表单、隐藏诱饵字段和内容长度。昵称最多 30 字，评论最多 2000 字，最多一个带 HTTP、HTTPS 或 www 前缀的网址。保留重复检查、禁用词和垃圾判定。访客限流按 WordPress 获取的来源 IP 计算，默认间隔 15 秒，10 分钟内最多 5 条。共享网络可能共享额度。站点使用反向代理时应检查来源 IP 是否正确。启用整页缓存时注意定期刷新评论表单，避免验证值过期。

## 特色图片

在文章或页面编辑器的「特色图片」中设置图片，媒体库的替代文字和图注会随图展示。未设置时文章直接进入正文，受密码保护的内容在未解锁时隐藏封面。

- 普通文章保留 NEWS 缩略图。正文已有同一附件（图片带 WordPress 的 wp-image-ID 类）或特色图片区块时，不再另加封面。独立封面居中排在署名与正文之间，宽度不超过正文栏，高度不超过视口的 40% 和 360 像素，保留原始比例。
- 独立页面的图片长边小于 480 像素时保留小图。其余图片按宽高比排版，宽高比达到 2.35 时采用全景，低于 1.25 时用竖图或方图布局，其余横图与标题分栏。无强制裁切。图片尺寸取自媒体库元数据，未写入新尺寸或修改附件。
- 列表在 680 像素及以下把竖图与日期排在同一列，横图排在标题上方。独立页面在 760 像素及以下按标题、图片、正文排列。
- 点击特色图片打开大图，按钮 1:1 切换到原尺寸，Esc 关闭。禁用 JavaScript 时保留通往媒体文件的普通链接。
- 文章标题的 `post-clouds.webp` 与 `post-clouds-small.webp` 由 image_gen 根据文字生成，未输入第三方图片。两侧的水彩云层围出明亮的标题区，底部淡入纸色。窄屏保持云景比例，多行标题可向下延伸。
- 文章雨天页首 `post-raindrops.webp` 和 `post-raindrops-small.webp` 由 image_gen 参考 NEWS 青灰暮雨版生成。屋顶天线、灰蓝雨幕和电线下的水滴留在两侧。`weather.js` 用 `body.is-raining` 切换静态背景，晴天与雨天共用同一标题布局。原绣球花版 `post-rain.webp` 和 `post-rain-small.webp` 留作备选。
- assets/images/interior/roofline.svg 是独立页面封面使用的城市天际线和飞鸟，随主题代码使用 GPL-2.0-or-later。
