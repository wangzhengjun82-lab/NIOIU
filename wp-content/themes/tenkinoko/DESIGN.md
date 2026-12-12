# 雨过天晴

Tenkinoko 2.0 为经典 WordPress 主题。首页由 front-page.php 渲染，天台画面独占入口，文章列表与页脚从内页开始显示。「浏览文章」仅在文章页已发布时显示。文章索引读取后台「设置 → 阅读」指定的文章页，菜单使用 primary。页眉与页脚不展示站名或标志，保留后台站点标识设置和标题元数据。内页页脚提供 RSS 订阅与已发布的隐私政策链接，文章、归档及搜索页底部可返回 NEWS 或首页。404 的返回首页入口位于主内容区。没有数据库迁移。

## 画面与交互

[人物资料](https://makotoshinkai.fandom.com/wiki/Hina_Amano)的检索片段提到阳菜给帆高食物，也喜欢看人们在晴天时的快乐。结合[故事梗概](https://en.wikipedia.org/wiki/Weathering_with_You#Plot)中短暂放晴的代价、雨中的重逢，我把天气选择留给读者。天台保留云的阴影，雨景也可以安心阅读。原图里光束与人物在画宽约 56% 处上下呼应，手机裁切让这条线落在标题右侧。

[新海诚访谈](https://www.animationscoop.com/interview-makoto-shinkai-director-weathering-with-you/)讨论雨落在不同表面的表现。[色彩设计与摄影团队访谈](https://www.eizoglobal.com/solutions/casestudies/creative-work/cwfilms/index.html)谈到各镜头内颜色的比例和明度。站点从天台暗云取深青方向，以 #163447 写正文，用 #106b80 区分可操作的信息，#ffda85 呼应穿云光束，#fffefa 接近受光的纸。色值为网页可读性调整后的设计选择。

NEWS 的白色标题落在雨云下，透明的鱼群向右游入阳光，东京天际线接向按日期排列的文章。原桥景保留在标签与作者归档。阅读页沿坡道由暖光过渡到正文，设置特色图后让位给作者的图片。文章日期通往按月归档。搜索用燕子与落日，404 则回到雨后的水岸。页内目录由阅读脚本按标题数量及正文长度生成。天气默认晴，选择雨景才建立雨丝。减少动态效果模式保留静态天气切换。

## 素材清单与使用范围

- assets/images/top/sky-hina-rooftop.jpg 为委托方指定的主题原图，文件保持原样。assets/images/interior/news-sunbreak.webp、lost-waterfront.webp、lost-waterfront-wide.webp 来自同一仓库 main 的 663770e。原主题说明将电影图像权利归于「天気の子」製作委員会，注明仅供本地学习。未取得或验证这些文件的公开传播许可，公开上线前应确认授权或替换。文章正文与媒体库图片沿用作者设置。
- assets/images/interior/hill.webp 与 hill-small.webp 由本次内置 image_gen 生成的同一张街景转码，分别用于大屏和窄屏。无第三方图片输入。适用生成服务条款。后附完整提示词。
- assets/images/interior/daybreak.svg（仅作评论头像底图）、swallows.svg、首页按钮与天气图标为本次手绘矢量，随主题代码使用 GPL-2.0-or-later。
- [TK Song 字体来源](assets/fonts/article-serif/SOURCE.txt)与 [SIL OFL 许可](assets/fonts/article-serif/LICENSE.txt)随字体保留。display.css 加载 part-0.woff2，并内嵌用 subset-font 2.9.0 提取的标题常用字，其余字由设备字体补充。
- 本次未从资料站下载或外链图片。评论头像仍由 WordPress 原生设置控制。

## NEWS 晴空游鱼

[制作方的故事简介](https://www.cwfilms.jp/products/article/tenkinoko.html)与[电影场景报道](https://mantan-web.jp/article/20190330dog00m200023000c.html)提供了雨停后城市重新亮起的创作参考。插画由内置 image_gen 根据下方文字生成，无第三方图片输入，适用生成服务条款。两种 WebP 均由同一张原图导出，仅在 NEWS 使用。

- `assets/images/interior/news-sky-fish.webp`（2172 × 724）
- `assets/images/interior/news-sky-fish-small.webp`（1440 × 480）

A single fully painted ultra-panoramic 3:1 horizontal anime feature film background, edge-to-edge artwork, 3072x1024. An original cinematic Japanese summer afternoon above Tokyo, an extraordinary fleeting moment as a shower clears. Elevated view out across the immensely vast Tokyo skyline. A luminous translucent school of tiny silver-blue rain fish emerges in the sky on the RIGHT, swimming upward through the shafts of light like shards of a puddle suspended in air. One elegant koi made entirely of clear water, with a recognizable silhouette, transparent fins and glittering glints, leaps toward upper right at x=72%, y=46%, length around 17% of the picture width, trailing many small water droplets and just a few smaller water fish. Airy, graceful, magical and understated. NO solid orange fish. Incredible billowing sunlit white cumulus towers with pale peach fringes curve around an intensely clear turquoise-blue sky opening on right. Iridescent sunbeams from the upper right graze the wet rooftops and the distant spire of Tokyo Skytree, fine intricate miniature city just along the bottom quarter. Left third is a quiet mid-deep petrol blue cloud bank in shade with very little detail, blue skies opening to the right. Cool periwinkle shadows, warm apricot glints. Fresh, dazzling, a sense of human hope and summer air, gorgeously hand-painted luminous Japanese anime scenery, sharp cel-painted edges plus delicate atmospheric perspective. Focal elements all inside the middle horizontal band (y=30–70%). No human figures, no rooftop foreground, no bridge, no text, logos, borders, letterbox or typography.

## 街景生成提示词

Ultra wide 3:1 panoramic anime background painting, a quiet Tokyo hillside neighborhood after a summer shower. Cinematic Japanese hand-painted anime film background art, exquisite delicate architectural linework, wet blue sloping street reflecting warm sun, hydrangea flowers, the small red roof of a distant shrine, glistening cables catching light, a utility pole on far right, vast luminous billowing ivory cumulus, turquoise sky and lavender-blue cloud shadows, streaks of apricot sunlight, glowing mist over distant buildings. Horizon halfway down. Strongest details on right half, luminous airy negative space on left fading into light. No text, no characters, no logos, no graphic overlay. Designed for a panoramic journal masthead.

## 特色图片

在文章或页面编辑器的「特色图片」中设置图片，媒体库的替代文字和图注会随图展示。未设置时保留原有街景，受密码保护的内容在未解锁时隐藏封面。

- 图片长边小于 480 像素时保留小图。其余图片按宽高比排版，宽高比达到 2.35 时采用全景，低于 1.25 时用竖图或方图布局，其余横图与标题分栏。无强制裁切。图片尺寸取自媒体库元数据，未写入新尺寸或修改附件。
- 列表在 680 像素及以下把竖图与日期排在同一列，横图排在标题上方。详情在 760 像素及以下按标题、图片、正文排列。
- 点击特色图片打开大图，按钮 1:1 切换到原尺寸，Esc 关闭。禁用 JavaScript 时保留通往媒体文件的普通链接。
- assets/images/interior/roofline.svg 是本次为标题区绘制的城市天际线和飞鸟，随主题代码使用 GPL-2.0-or-later。
