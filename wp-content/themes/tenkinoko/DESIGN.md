# 雨过天晴

Tenkinoko 2.1.0 是经典 WordPress 主题。首页显示天台、导航、搜索和天气切换。文章列表与页脚从内页开始显示。主导航使用 `primary`，页眉和页脚不展示站名或标志，保留后台站点标识设置和标题元数据。内页页脚提供 RSS 订阅和已发布的隐私政策链接，404 的返回首页入口位于主内容区。

在「设置 → 阅读」指定已发布的文章页后，首页才会显示「浏览文章」。文章页标题为 NEWS 时显示副标题。在「外观 → 主题设置」可调整文案、画面、配色、排版、动效和天气，详见[设置清单与配置迁移](../../../tools/tenkinoko-studio/README.md)。

## 画面与交互

[人物资料](https://makotoshinkai.fandom.com/wiki/Hina_Amano)的检索片段提到阳菜给帆高食物，也喜欢看人们在晴天时的快乐。结合[故事梗概](https://en.wikipedia.org/wiki/Weathering_with_You#Plot)中短暂放晴的代价、雨中的重逢，我把天气选择留给读者。天台保留云的阴影，雨景也可以安心阅读。原图里光束与人物在画宽约 56% 处上下呼应，手机裁切让这条线落在标题右侧。

[新海诚访谈](https://www.animationscoop.com/interview-makoto-shinkai-director-weathering-with-you/)讨论雨落在不同表面的表现。[色彩设计与摄影团队访谈](https://www.eizoglobal.com/solutions/casestudies/creative-work/cwfilms/index.html)谈到各镜头内颜色的比例和明度。站点从天台暗云取深青方向，以 #163447 写正文，用 #106b80 区分可操作的信息，#ffda85 呼应穿云光束，#fffefa 接近受光的纸。色值为网页可读性调整后的设计选择。

首页的晴、雨、阴、雪各用一张 16:9 的 WebP。桌面和手机可分别替换晴天主图、调整四景共用的焦点和标题，宽度不超过 600 px 时使用手机设置。默认使用系统字体，文章正文优先使用 Georgia、Songti SC、SimSun 和 Noto Serif SC。只有在设置面板选用本地 WOFF2 后才会加载自定义字体。

首页默认晴天。原按钮按晴、雨、阴、雪循环，手动偏好保存七天，旁边的恢复按钮可清除偏好。首页、NEWS 和普通文章共享天气策略。默认只有首页持续绘制雨雪，NEWS 与文章页首通过插画、配色及短暂过渡表现天气。Studio 可单独为两个普通页首开启粒子。节日 NEWS 可入场一次，文章页首保持静止。开启减少动态效果时使用静态画面。固定、时段和实时模式共用同一状态。按网站时区调度，支持跨午夜。活动和强制天气优先，其次是访客偏好、智能雪天、当前模式和默认天气。内页配色自动跟随天气，文章仅调整页首过渡。归档和独立页不发起天气查询。自动识别、雪天活动和测试数据见[天气系统交付报告](../../../tools/tenkinoko-weather/README.md)。

- NEWS 的白色标题落在雨云下，晴、雨、阴、雪各有一张天台城市图。页首最小高度为视口宽度的 25%，限制在 240 至 460 像素。宽度不超过 680 像素时改为 48%，限制在 184 至 224 像素。长标题可撑高页首。
- 分类归档使用街景，标签和作者归档使用桥景，日期归档与 404 使用水岸。普通文章以居中的标题、署名与云景引入正文，日期通往按月归档，页内目录按标题数量及正文长度生成。
- 搜索页使用斜切画面，默认保留原有配色，轻量模式只微调色彩。结果优先显示匹配的摘要，其次取正文中关键词附近的片段。没有特色图片时省略缩略图，受密码保护且未解锁的内容不显示摘要和图片。无结果时可返回输入框重新搜索，或进入已发布的 NEWS。

## 素材清单与使用范围

以下图片路径均相对于 `assets/images/`。电影相关画面仅供本地学习与预览，公开上线前需确认授权或替换。文章正文和媒体库图片沿用作者设置。

| 文件 | 用途和来源 |
| --- | --- |
| `top/sky-hina-rooftop.jpg` | 委托方指定的首页原图，源自 [Pil0tXia 壁纸集](https://www.pil0txia.com/post/2020-10-01_tenki-no-ko-4k-hdr-wallpaper/) 的 `WEATHERING WITH YOU_002512.602.webp`，按要求移除了左侧人物。站点不外链原帧。 |
| `weather/sunny.webp`、`rainy.webp`、`cloudy.webp`、`snowy.webp` 及各自的 `-small.webp` | 以委托方的晴天 JPG 和雨、阴、雪 PNG 为来源。雨雪图清除了空中粒子，积雪保留在前景表面。 |
| `interior/news-sunbreak.webp`、`interior/lost-waterfront.webp`、`interior/lost-waterfront-wide.webp` | 归档和 404，来自本仓库 `663770e`。原主题说明把电影图像权利归于「天気の子」製作委員会。 |
| `interior/news-sunlight.webp`、`interior/news-drizzle.webp` 及各自的 `-small.webp` | NEWS 晴雨图，尺寸为 2172 × 724 和 1440 × 480。晴天图由 image_gen 参考首页天台图生成，雨天图参考晴天城市图与首页天台图生成。需确认参考素材的授权范围。 |
| `interior/hill.webp`、`interior/hill-small.webp` | 归档和阅读页街景，由 image_gen 根据下方提示词生成后转码，无第三方图片输入。 |
| `search/search-light.webp`、`search/search-light-small.webp` | 晴天搜索页使用列车驶过海上桥梁的插画，宽度不超过 700 px 时使用小图。 |
| `search/search-{rainy,cloudy,snowy}`、`interior/lost-{sunny,rainy,snowy}` | 搜索页和 404 页的六幅天气插画，各有大小两档 WebP。阴天 404 沿用原河岸图。 |
| `holidays/christmas/{news,post}`、`holidays/{christmas,spring,birthday}/{search,lost}` | 参考站长选定的各节日首页分别生成的八幅 AI 插画。节日内页宽度不超过 720 px 时选用 `-phone.webp`，其余使用桌面图。 |
| `interior/daybreak.svg`、`interior/roofline.svg` | 评论头像底图与页面封面装饰。与首页按钮和天气图标同为手绘矢量，随主题代码使用 GPL-2.0-or-later。头像由 WordPress 原生设置控制。 |

文章页的晴雨图见下方「特色图片」。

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
- 文章雨天页首 `post-raindrops.webp` 和 `post-raindrops-small.webp` 由 image_gen 参考 NEWS 青灰暮雨版生成。屋顶天线、灰蓝雨幕和电线下的水滴留在两侧。`masthead.js` 用 `body.is-raining` 切换静态背景，晴天与雨天共用同一标题布局。
