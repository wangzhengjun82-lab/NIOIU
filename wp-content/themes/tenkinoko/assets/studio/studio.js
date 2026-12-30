/* global tkStudio, wp, ajaxurl */
(() => {
	'use strict';
	const { __, sprintf } = wp.i18n;
	const { fields, groups, pages, media, nonce, imageTypes } = tkStudio;
	const root = document.querySelector('#tk-studio');
	const defaults = Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field.default]));
	const keys = Object.keys(fields);
	const tabs = {
		home: [__('首页设置', 'tenkinoko'), 'admin-home', __('手机取景用于宽度不超过 600 px 的竖屏。横屏和平板使用桌面取景。切换取景天气仅影响预览。', 'tenkinoko')],
		colors: [__('全局配色', 'tenkinoko'), 'art', __('用颜色选择器或六位 HEX 值编辑全站用色。', 'tenkinoko')],
		fonts: [__('字体排版', 'tenkinoko'), 'editor-textcolor', __('设置阅读层次与中英日文字体回退。首页台词可在首页设置中单独调整。', 'tenkinoko')],
		weather: [__('天气设置', 'tenkinoko'), 'cloud', __('内页配色自动跟随天气，文章正文保留原配色。节日生效时采用节日配色。', 'tenkinoko')],
		holidays: [__('节日主题', 'tenkinoko'), 'calendar-alt', __('选择节日可编辑并预览，切换普通主题可对照。预览不受开关和日期限制，保存后访客才会按日历看到已启用的节日。', 'tenkinoko')],
		avatars: [__('本地头像', 'tenkinoko'), 'admin-users', __('头像仅在这里管理，不会混入文章媒体库。停用后已有评论仍显示原头像。', 'tenkinoko')],
		motion: [__('动画效果', 'tenkinoko'), 'controls-play', __('控制主题动效、阅读进度、页面过渡和交互反馈。', 'tenkinoko')],
		pages: [__('页面设置', 'tenkinoko'), 'admin-page', __('调整 NEWS、文章、搜索与 404 页的内容。', 'tenkinoko')],
		advanced: [__('高级设置', 'tenkinoko'), 'admin-settings', __('设置首页分享内容。', 'tenkinoko')],
		config: [__('配置管理', 'tenkinoko'), 'database', __('导出备份，或从已保存的 JSON 文件恢复设置。', 'tenkinoko')]
	};
	const devices = {
		desk: [__('桌面', 'tenkinoko'), 'desktop', 1440, 900],
		tablet: [__('平板', 'tenkinoko'), 'tablet', 820, 1180],
		phone: [__('手机', 'tenkinoko'), 'smartphone', 390, 844]
	};
	const names = {home: __('首页', 'tenkinoko'), news: 'NEWS', post: __('文章', 'tenkinoko'), search: __('搜索', 'tenkinoko'), lost: '404'};
	let saved = {...tkStudio.values}, draft = {...saved}, active = 'home', device = 'desk', viewport = 'desk';
	let busy = false, dirty = false, revision = tkStudio.revision, last = '', lastTime = 0;
	const history = [], controls = new Map(), cards = new Map(), links = new Map();
	const differs = (a, b, key) => a[key] !== b[key] &&
		(key !== 'weather_schedule' || JSON.stringify(a[key]) !== JSON.stringify(b[key]));
	const changed = (a, b) => keys.some(key => differs(a, b, key));
	const groupKeys = id => keys.filter(key => fields[key].group === id);
	const tabKeys = tab => keys.filter(key => groups[fields[key].group].tab === tab);
	const particleKeys = groupKeys('particles').filter(key => /^particle_(rain|snowy)_/.test(key));
	let particleEditor, scheduleEditor, weatherNote, invalidSchedule = false;

	function el(tag, cls = '', text = '') {
		const node = document.createElement(tag);
		if (cls) node.className = cls;
		if (text) node.textContent = text;
		return node;
	}
	function icon(name) {
		const node = el('span', 'dashicons dashicons-' + name);
		node.setAttribute('aria-hidden', 'true');
		return node;
	}
	function button(label, fn, symbol = '', cls = '', compact = false) {
		const b = el('button', cls);
		b.type = 'button';
		if (symbol) b.append(icon(symbol));
		if (compact) {
			b.title = label;
			b.setAttribute('aria-label', label);
		} else b.append(el('span', '', label));
		b.addEventListener('click', fn);
		return b;
	}
	function input(type, label) {
		const node = el('input');
		node.type = type;
		node.setAttribute('aria-label', label);
		return node;
	}
	function options(choices) {
		const node = el('select');
		for (const [key, name] of Object.entries(choices)) node.add(new Option(name, key));
		return node;
	}
	const top = el('header', 'ts-top');
	const brand = el('div', 'ts-brand');
	brand.append(el('span', 'ts-mark'), el('strong', '', 'Tenkinoko'), el('span', 'ts-edition', __('主题设置', 'tenkinoko')));
	const status = el('span', 'ts-status');
	status.setAttribute('role', 'status');
	const undo = button(__('撤销上一步', 'tenkinoko'), () => {
		if (!history.length) return;
		const previous = draft;
		draft = history.pop();
		last = '';
		sync(previous);
	}, 'undo', 'ts-small', true);
	const discard = button(__('放弃修改', 'tenkinoko'), () => {
		if (confirm(__('放弃所有未保存的修改？', 'tenkinoko'))) replace(saved);
	}, '', 'ts-plain');
	const toggle = button(__('实时预览', 'tenkinoko'), () => showPreview(preview.hidden), 'visibility', 'ts-preview-button');
	const save = button(__('保存设置', 'tenkinoko'), () => run(async () => {
		const data = await request('save');
		revision = data.revision;
		saved = {...data.values};
		draft = {...saved};
		history.length = 0;
		last = '';
		sync();
		if (active === 'avatars') avatarLibrary().load();
		notice(__('已保存，网站正在使用这份配置。', 'tenkinoko'));
	}), 'saved', 'ts-primary');
	top.append(brand, status, undo, discard, toggle, save);
	const layout = el('div', 'ts-layout');
	const nav = el('nav', 'ts-nav');
	nav.setAttribute('aria-label', __('设置分类', 'tenkinoko'));
	for (const [key, [name, glyph]] of Object.entries(tabs)) {
		if (key === 'avatars' && !tkStudio.avatarNonce) continue;
		const link = button(name, () => openTab(key), glyph);
		links.set(key, link);
		nav.append(link);
	}
	const main = el('div', 'ts-settings');
	const head = el('div', 'ts-heading');
	const heading = el('h2'), intro = el('p');
	const resetTab = button(__('重置本栏', 'tenkinoko'), () => reset(tabKeys(active)), 'image-rotate', 'ts-plain');
	head.append(heading, resetTab);
	const switcher = el('div', 'ts-segment');
	const composition = options(fields.weather_default.choices);
	composition.setAttribute('aria-label', __('主图取景天气', 'tenkinoko'));
	composition.value = draft.weather_event ? 'snowy' : draft.weather_lock !== 'off' ? draft.weather_lock : draft.weather_default;
	const sceneKeys = () => {
		const prefix = device + '_' + (composition.value === 'sunny' ? '' : composition.value + '_');
		return ['background','focus_x','focus_y'].map(suffix => prefix + suffix);
	};
	composition.onchange = () => {
		update();
		picker.value = 'home';
		refresh(0);
	};
	const framing = el('div', 'ts-framing');
	framing.append(switcher, composition);
	const holidays = {
		christmas: __('预览圣诞节', 'tenkinoko'),
		spring: __('预览春节', 'tenkinoko'),
		birthday: __('预览生日', 'tenkinoko')
	};
	if (tkStudio.canAnniversary) holidays.anniversary = __('预览网站周年', 'tenkinoko');
	const holidayView = options({...holidays, normal:__('对照普通主题', 'tenkinoko')});
	holidayView.setAttribute('aria-label', __('节日预览', 'tenkinoko'));
	const holidayHash = Object.keys(holidays).includes(location.hash.slice(1));
	if (holidayHash) holidayView.value = location.hash.slice(1);
	holidayView.onchange = () => {
		openTab('holidays');
		refresh(0);
	};
	const holidayBar = el('div', 'ts-framing');
	const ordinaryWeather = options(fields.weather_default.choices);
	ordinaryWeather.setAttribute('aria-label', __('普通主题预览天气', 'tenkinoko'));
	ordinaryWeather.value = composition.value;
	ordinaryWeather.onchange = () => refresh(0);
	holidayBar.append(holidayView, ordinaryWeather);
	const editor = el('div', 'ts-editor');
	const fontLink = button(__('调整首页台词字体', 'tenkinoko'), () => {
		openTab('home');
		const card = cards.get(device + '_quote');
		card.open = true;
		card.scrollIntoView({block:'start'});
	}, 'arrow-right-alt', 'ts-plain');
	main.append(head, intro, framing, holidayBar, editor, fontLink);
	const preview = el('aside', 'ts-preview');
	const tools = el('div', 'ts-tools');
	const picker = options(Object.fromEntries(Object.keys(pages).map(k => [k, names[k]])));
	picker.setAttribute('aria-label', __('预览页面', 'tenkinoko'));
	const sizes = el('div', 'ts-segment');
	const canvas = el('div', 'ts-canvas');
	const dims = el('span'), state = el('span');
	const meta = el('div', 'ts-meta');
	meta.append(dims, state);
	const reload = button(__('重新加载预览', 'tenkinoko'), () => refresh(0), 'update', 'ts-small', true);
	const expand = button(__('全屏预览 / 退出全屏', 'tenkinoko'), async () => {
		try {
			if (document.fullscreenElement) await document.exitFullscreen();
			else await preview.requestFullscreen();
		} catch { notice(__('当前浏览器不支持全屏预览。', 'tenkinoko'), true); }
	}, 'fullscreen-alt', 'ts-small', true);
	expand.hidden = !document.fullscreenEnabled;
	document.addEventListener('fullscreenchange', () => expand.setAttribute('aria-pressed', String(!!document.fullscreenElement)));
	tools.append(picker, sizes, reload, expand);
	preview.append(tools, canvas, meta);
	const toast = el('div', 'ts-toast');
	toast.hidden = true;
	toast.setAttribute('role', 'alert');
	layout.append(nav, main, preview);
	root.replaceChildren(top, layout, toast);

	let messageTimer;
	function notice(text, error = false) {
		clearTimeout(messageTimer);
		toast.textContent = text;
		toast.hidden = false;
		toast.classList.toggle('is-error', error);
		messageTimer = setTimeout(() => { toast.hidden = true; }, error ? 9500 : 4200);
	}
	function update() {
		const changes = keys.filter(key => differs(draft, saved, key));
		if (scheduleEditor) {
			invalidSchedule = !scheduleEditor.render();
			const card = cards.get('schedule');
			card.hidden = draft.weather_mode !== 'schedule' && !invalidSchedule;
			if (invalidSchedule) card.open = true;
			const forced = draft.weather_event || draft.weather_lock !== 'off';
			weatherNote.textContent = forced
				? sprintf(__('当前强制显示%s，其他设置将在解除后生效。', 'tenkinoko'), fields.weather_default.choices[draft.weather_event ? 'snowy' : draft.weather_lock])
				: draft.weather_mode === 'fixed' && draft.weather_default === 'snowy' && draft.weather_smart_snow
					? __('固定天气已设为雪天，无需查询当地天气。', 'tenkinoko')
				: draft.weather_mode === 'live' || draft.weather_smart_snow
					? __('实时天气与智能雪天使用访客所在地区的天气数据。无法定位或查询失败时沿用基础天气。草稿预览不查询实况。', 'tenkinoko') : '';
			weatherNote.hidden = !weatherNote.textContent;
		}
		const dirtyTabs = new Set(changes.map(key => groups[fields[key].group].tab));
		dirty = changes.length > 0;
		status.textContent = dirty ? sprintf(__('%d 项未保存', 'tenkinoko'), changes.length) : __('已同步', 'tenkinoko');
		status.classList.toggle('is-dirty', dirty);
		const badDate = keys.some(key => {
			if (fields[key].type !== 'monthday') return false;
			if (key === 'anniversary_date' && !draft[key]) return draft.anniversary_enabled;
			if (key === 'birthday_date' && !draft[key]) return draft.birthday_enabled;
			const lunar = fields[key].lunar || (key === 'birthday_date' && draft.birthday_calendar === 'lunar');
			if (lunar) return !/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|30)$/.test(draft[key]);
			const date = new Date('2000-' + draft[key] + 'T00:00:00Z');
			return !Number.isFinite(date.valueOf()) || date.toISOString().slice(5,10) !== draft[key];
		});
		save.disabled = !dirty || busy || tkStudio.readOnly || invalidSchedule || badDate;
		if (badDate) status.textContent = __('请检查节日日期（月-日）', 'tenkinoko');
		if (invalidSchedule) status.textContent = __('请检查天气时段', 'tenkinoko');
		discard.disabled = !dirty || busy;
		undo.disabled = !history.length || busy;
		for (const [key, link] of links) link.classList.toggle('has-change', dirtyTabs.has(key));
		const selected = sceneKeys();
		for (const [key, control] of controls) {
			control.restore.disabled = draft[key] === defaults[key];
			if (/_(sun|rain|cloudy|snowy)_text$/.test(key)) control.row.hidden = !draft[key.replace(/(sun|rain|cloudy|snowy)_text$/, 'title')].includes('{weather}');
			if (/_background$|_focus_[xy]$/.test(key)) {
				control.row.hidden = !selected.includes(key) || (key.includes('_focus_') && draft[device + '_fit'] === 'fill');
				if (!control.row.hidden && fields[key].type === 'image') control.write(draft[key]);
			}
			if (key === 'speed') control.row.hidden = !draft.minutes;
			if (key === 'weather_manual') control.row.hidden = draft.weather_event || draft.weather_lock !== 'off';
			if (key === 'weather_lock') control.row.hidden = draft.weather_event;
			if (key === 'page_duration' || key === 'history_duration') control.row.hidden = !draft.page_on;
			if (key === 'hover_duration') control.row.hidden = !draft.hover_on;
			if (key.endsWith('_intensity')) control.row.hidden = !draft[key.replace(/_intensity$/, '_enabled')];
			if (fields[key].type === 'font') control.row.hidden = draft[key.replace(/file$/, 'family')] !== 'upload';
		}
	}
	function sync(previous) {
		for (const [key, control] of controls) control.write(draft[key]);
		update();
		previewChanges(previous);
	}
	function replace(next, key = '') {
		// A reset or a configuration import must preserve administrator-only values.
		if (!tkStudio.canAnniversary) {
			for (const name of keys) {
				if (name === 'holidays_enabled' || name.startsWith('anniversary_')) next[name] = saved[name];
			}
		}
		if (!changed(next, draft)) return;
		const time = performance.now();
		if (!key || key !== last || time - lastTime > 650) {
			history.push(draft);
			if (history.length > 60) history.shift();
		}
		last = key;
		lastTime = time;
		const previous = draft;
		draft = {...next};
		if (key) {
			update();
			previewChanges(previous, key);
		} else sync(previous);
	}
	function reset(list) {
		if (list.length > 1 && !confirm(__('将所选设置恢复为主题默认值？保存后才对访客生效。', 'tenkinoko'))) return;
		const next = {...draft};
		for (const key of list) next[key] = defaults[key];
		replace(next);
	}
	window.addEventListener('beforeunload', event => {
		if (!dirty) return;
		event.preventDefault();
		event.returnValue = '';
	});
	async function request(op, payload = JSON.stringify(draft)) {
		const form = new FormData();
		for (const [key, value] of Object.entries({action:'tenkinoko_studio', op, nonce, revision})) form.set(key, value);
		if (op === 'meteo-save') form.set('api_key', payload);
		else if (op !== 'meteo-delete') form.set(op === 'font' ? 'font' : 'json', payload);
		const response = await fetch(ajaxurl, {method:'POST', body:form, credentials:'same-origin'});
		const result = await response.json();
		if (!result.success) throw Error(result.data || __('会话失效，请刷新后重试。', 'tenkinoko'));
		return result.data;
	}
	async function run(fn) {
		if (busy) return;
		busy = true;
		main.inert = true;
		update();
		try { await fn(); }
		catch (e) { notice(e.message, true); }
		finally {
			main.inert = false;
			busy = false;
			update();
		}
	}

	let portraits;
	function avatarLibrary() {
		portraits ??= window.tenkinokoAvatarLibrary({
			root, el, button, input, icon, notice, fields,
			values: () => draft,
			assign(item, slots) {
				media[item.id] = {name:item.name, url:item.url};
				const next = {...draft};
				for (const key of slots) next[key] = item.id;
				replace(next);
			}
		});
		return portraits;
	}
	function buildField(key) {
		const f = fields[key], id = 'ts-' + key;
		const row = el('div', 'ts-row ts-' + f.type);
		const label = el('label', '', f.label);
		const box = el('div', 'ts-box');
		const restore = button(__('恢复默认', 'tenkinoko') + ' · ' + f.label, () => reset([key]), 'image-rotate', 'ts-restore', true);
		const set = value => replace({...draft, [key]:value}, key);
		let node, write;
		if (f.type === 'image' || f.type === 'font') {
			const name = el('span', 'ts-filename');
			let pic;
			if (f.type === 'image') {
				let dialog;
				pic = el('img', 'ts-thumb');
				pic.alt = '';
				node = key.startsWith('avatar_') ? button(__('从头像库选择', 'tenkinoko'), () => avatarLibrary().pick(key), 'admin-users') : button(__('选择图片', 'tenkinoko'), () => {
					if (dialog) { dialog.open(); return; }
					dialog = wp.media({title:f.label, multiple:false, library:{type:imageTypes}});
					dialog.on('select', () => {
						const file = dialog.state().get('selection').first().toJSON();
						if (!imageTypes.includes(file.mime)) return notice(__('请使用 PNG、JPEG、WebP 或 AVIF。', 'tenkinoko'), true);
						media[file.id] = {name:file.filename, url:file.sizes?.medium?.url || file.url};
						replace({...draft, [key]:file.id});
					});
					dialog.open();
				}, 'format-image');
				box.append(pic);
			} else {
				const file = input('file', f.label);
				file.accept = '.woff2';
				file.hidden = true;
				node = button(__('上传 WOFF2', 'tenkinoko'), () => file.click(), 'upload');
				file.onchange = () => run(async () => {
					const font = file.files[0];
					file.value = '';
					if (!font) return;
					if (font.size > 12 * 1024 * 1024 || !/\.woff2$/i.test(font.name)) throw Error(__('请选择不超过 12 MB 的 WOFF2 字体。', 'tenkinoko'));
					if (window.FontFace) {
						try { await new FontFace('TKValidation', await font.arrayBuffer()).load(); }
						catch { throw Error(__('浏览器无法读取此字体。请检查 WOFF2 文件。', 'tenkinoko')); }
					}
					const result = await request('font', font);
					media[result.id] = result.file;
					replace({...draft, [key]:result.id});
					notice(__('字体已加入媒体库。保存设置后用于网站。', 'tenkinoko'));
				});
				box.append(file);
			}
			const stack = el('div', 'ts-upload');
			stack.append(name, node);
			box.append(stack);
			write = value => {
				if (!pic) {
					name.textContent = media[value]?.name || __('仅上传已获授权的字体', 'tenkinoko');
					return;
				}
				if (key.startsWith('avatar_')) {
					const custom = media[value];
					name.textContent = custom?.name || (key === 'avatar_default' ? __('内置头像', 'tenkinoko') : __('未单独指定', 'tenkinoko'));
					pic.classList.add('ts-avatar');
					pic.hidden = !custom && key !== 'avatar_default';
					const src = custom?.url || tkStudio.avatarBase + 'default.webp';
					if (!pic.hidden && pic.getAttribute('src') !== src) pic.src = src;
					return;
				}
				if (['christmas_art','spring_art','birthday_art','anniversary_art'].includes(f.group)) {
					const src = media[value]?.url || f.stock;
					pic.loading = 'lazy';
					name.textContent = media[value]?.name || ({anniversary_art:__('周年插画','tenkinoko'),birthday_art:__('生日插画','tenkinoko'),spring_art:__('春节插画','tenkinoko'),christmas_art:__('圣诞插画','tenkinoko')})[f.group];
					if (pic.getAttribute('src') !== src) pic.src = src;
					return;
				}
				if (key !== sceneKeys()[0]) return;
				const inherited = !value && device === 'phone' && media[draft[key.replace(/^phone_/, 'desk_')]];
				name.textContent = inherited ? __('沿用桌面图', 'tenkinoko') : media[value]?.name || __('主题原图', 'tenkinoko');
				const src = media[value]?.url || inherited?.url || f.stock;
				if (pic.getAttribute('src') !== src) pic.src = src;
			};
		} else if (f.type === 'range') {
			node = input('range', f.label);
			const number = input('number', f.label);
			for (const item of [node, number]) Object.assign(item, {min:f.min, max:f.max, step:f.step});
			const floor = {size:10, weight:100, height:.8}[key.split('_').at(-1)] || 0;
			const normalize = item => {
				let value = item.valueAsNumber;
				if (!Number.isFinite(value)) value = draft[key];
				if (floor && value > 0 && value < floor) value = value < floor/2 ? 0 : floor;
				node.value = value;
				number.value = node.value;
				if (floor) label.lastChild.hidden = node.valueAsNumber !== 0;
				set(node.valueAsNumber);
			};
			node.oninput = () => normalize(node);
			number.onchange = () => normalize(number);
			number.onkeydown = event => { if (event.key === 'Enter') number.blur(); };
			const unit = el('small', '', f.unit);
			if (floor) {
				const help = __('0 表示沿用主题', 'tenkinoko');
				label.title = number.title = node.title = help;
				label.append(el('small', 'ts-auto', __('自动', 'tenkinoko')));
			}
			box.append(node, number, unit);
			write = value => {
				node.value = number.value = value;
				if (floor) label.lastChild.hidden = value !== 0;
			};
		} else if (f.type === 'color') {
			node = input('color', f.label);
			const hex = input('text', f.label + ' HEX');
			hex.maxLength = 7;
			hex.spellcheck = false;
			hex.oninput = () => {
				const value = hex.value.replace(/^#?/, '#').toLowerCase();
				if (/^#[0-9a-f]{6}$/.test(value)) {
					node.value = value;
					set(value);
				}
			};
			hex.onblur = () => {
				if (!/^#?[0-9a-f]{6}$/i.test(hex.value)) notice(__('请输入六位 HEX 颜色值。', 'tenkinoko'), true);
				hex.value = draft[key];
			};
			node.oninput = () => { hex.value = node.value; set(node.value); };
			box.append(node, hex);
			write = value => { node.value = hex.value = value; };
		} else if (f.type === 'toggle') {
			node = input('checkbox', f.label);
			if (key === 'holidays_enabled' && !tkStudio.canAnniversary) node.disabled = true;
			node.setAttribute('role', 'switch');
			node.onchange = () => set(node.checked);
			box.append(node);
			write = value => { node.checked = value; };
		} else {
			if (f.type === 'select') node = options(f.choices);
			else {
				node = f.type === 'textarea' ? el('textarea') : input('text', f.label);
				node.maxLength = f.type === 'textarea' ? 600 : f.type === 'monthday' ? 5 : 120;
				if (f.type === 'monthday') node.placeholder = 'MM-DD';
			}
			node.oninput = () => set(node.value);
			box.append(node);
			write = value => { node.value = value; };
		}
		node.id = id;
		label.htmlFor = id;
		row.append(label, box, restore);
		controls.set(key, {row, write, restore});
		write(draft[key]);
		return row;
	}

	function particleEffects(scene) {
		if (!draft.motion || !draft.rain || !draft['particle_' + scene + '_enabled']) return null;
		const effects = {rain:{}, snowy:{}};
		for (const key of particleKeys) {
			const [, mode, name] = key.split('_');
			effects[mode][name] = draft[key];
		}
		return effects;
	}

	// Keep the current same-origin draft and its decoded artwork while dragging.
	function updateFrameParticles() {
		const scene = current?.dataset.page;
		if (scene && draft['particle_' + scene + '_enabled'] !== undefined) {
			current.contentWindow.tenkinokoWeather?.previewParticles?.(
				particleEffects(scene), draft.particle_adaptive, draft['particle_' + scene + '_intensity'], draft.weather_quality
			);
		}
	}
	function previewChanges(previous, key = '') {
		if (key === 'weather_mode' && draft.weather_mode === 'schedule') cards.get('schedule').open = true;
		particleEditor?.render(key);
		if (key.includes('_focus_') && !pending && applyFocus()) return;
		if (previous && !keys.some(k => fields[k].group !== 'particles' && previous[k] !== draft[k])) {
			updateFrameParticles();
		} else refresh();
	}

	// Move the actual, already decoded picture while dragging. No iframe POST per tick.
	function applyFocus() {
		if (current?.dataset.page !== 'home' || picker.value !== 'home') return false;
		const image = current.contentDocument.querySelector('[data-sky="' + composition.value + '"] .sky-image');
		if (!image) return false;
		const [, x, y] = sceneKeys();
		if (draft[x] === defaults[x] && draft[y] === defaults[y]) {
			image.style.removeProperty('--roof-focus');
			return false;
		}
		image.style.setProperty('--roof-focus', draft[x] + '% ' + draft[y] + '%');
		return true;
	}

	function buildParticles(card, body) {
		const modes = {rain:__('雨滴', 'tenkinoko'), snowy:__('雪花', 'tenkinoko')};
		const reduced = matchMedia('(prefers-reduced-motion: reduce)');
		const strip = el('div', 'ts-particle-strip');
		const toolbar = el('div', 'ts-particle-tools');
		const weather = el('div', 'ts-segment'), screen = el('div', 'ts-segment');
		const sample = el('div', 'ts-particle-sample');
		const message = el('span');
		const panels = {};
		const scenes = ['home', 'news', 'post'];
		const scenePicker = options(Object.fromEntries(scenes.map(id => [id, names[id]])));
		scenePicker.setAttribute('aria-label', __('粒子预览场景', 'tenkinoko'));
		const advanced = el('details', 'ts-particle-advanced');
		const summary = el('summary');
		summary.append(el('strong', '', __('雨雪高级参数', 'tenkinoko')), icon('arrow-down-alt2'));
		advanced.append(summary, el('p', 'ts-note', __('数量为上限，设为 0 可单独停用。风力负值向左，正值向右。', 'tenkinoko')));
		let mode = 'rain', mobile = false, renderer, loading = false, failed = false;
		body.append(buildField('rain'), buildField('weather_quality'), buildField('particle_adaptive'));
		for (const scene of scenes) {
			const prefix = 'particle_' + scene + '_';
			body.append(buildField(prefix + 'enabled'), buildField(prefix + 'intensity'));
		}
		scenePicker.onchange = () => render();
		toolbar.append(weather, scenePicker, screen);
		sample.append(message);
		strip.append(toolbar, sample);
		advanced.append(strip);
		body.append(advanced);

		for (const [id, title] of Object.entries(modes)) {
			const choice = button(title, () => { mode = id; render(); });
			const panel = el('div');
			const list = particleKeys.filter(key => key.startsWith('particle_' + id + '_'));
			for (const key of list) panel.append(buildField(key));
			const actions = el('div', 'ts-actions');
			const label = sprintf(__('恢复%s默认参数', 'tenkinoko'), title);
			actions.append(button(label, () => reset(list), 'image-rotate', 'ts-plain'));
			panel.append(actions);
			panels[id] = {choice, panel};
			weather.append(choice);
			advanced.append(panel);
		}
		const desk = button(__('桌面预览', 'tenkinoko'), () => { mobile = false; render(); }, 'desktop', '', true);
		const phone = button(__('手机预览', 'tenkinoko'), () => { mobile = true; render(); }, 'smartphone', '', true);
		screen.append(desk, phone);

		function render(key = '') {
			const edited = key.split('_')[1];
			if (scenes.includes(edited)) scenePicker.value = edited;
			if (active !== 'weather' || !card.open || !advanced.open || document.hidden) {
				renderer?.setMode('');
				return;
			}
			if (key.endsWith('_mobile')) mobile = true;
			for (const [id, {choice, panel}] of Object.entries(panels)) {
				choice.setAttribute('aria-pressed', String(mode === id));
				panel.hidden = mode !== id;
			}
			desk.setAttribute('aria-pressed', String(!mobile));
			phone.setAttribute('aria-pressed', String(mobile));
			sample.dataset.mode = mode;
			const scene = scenePicker.value;
			const intensity = draft['particle_' + scene + '_intensity'];
			const effects = particleEffects(scene);
			let reason = '';
			if (!effects) reason = __('主题动效或该页面的雨雪粒子已关闭', 'tenkinoko');
			else if (!intensity) reason = __('氛围强度为 0', 'tenkinoko');
			else if (!effects[mode].count) reason = __('粒子数量为 0', 'tenkinoko');
			else if (reduced.matches) reason = __('系统已启用减少动态效果', 'tenkinoko');
			else if (failed) reason = __('无法加载粒子预览', 'tenkinoko');
			message.textContent = reason;
			if (reason) {
				renderer?.setMode('');
			} else if (renderer) {
				renderer.setMode(mode, {scene, intensity, effects, quality:draft.weather_quality, adaptive:draft.particle_adaptive, previewMobile:mobile});
			} else if (!loading) {
				loading = true;
				import(tkStudio.particles).then(module => {
					renderer = module.createPrecipitation(sample);
					render();
				}).catch(() => { failed = true; render(); });
			}
		}
		const resume = () => render();
		card.addEventListener('toggle', resume);
		advanced.addEventListener('toggle', resume);
		reduced.addEventListener('change', resume);
		document.addEventListener('visibilitychange', resume);
		window.addEventListener('pagehide', event => {
			if (!event.persisted) renderer?.destroy();
		});
		return {render};
	}

	function buildSchedule(body) {
		const {minute, time, timeline} = window.tenkinokoSchedule;
		const labels = fields.weather_default.choices;
		const strip = el('div', 'ts-day-strip');
		const marks = el('div', 'ts-day-marks');
		const legend = el('div', 'ts-day-legend');
		const list = el('div', 'ts-periods');
		const note = el('p', 'ts-schedule-status');
		note.setAttribute('role', 'status');
		strip.setAttribute('role', 'img');
		for (const hour of ['00', '06', '12', '18', '24']) marks.append(el('span', '', hour));
		const actions = el('div', 'ts-actions');
		const add = button(__('添加时段', 'tenkinoko'), append, 'plus-alt2');
		actions.append(button(__('恢复默认时段', 'tenkinoko'), () => reset(groupKeys('schedule')), 'image-rotate', 'ts-plain'), add);
		body.append(buildField('weather_schedule_snow'), strip, marks, legend, list, note, actions);
		let previous, gap, split;

		function setRows(rows) {
			// The history stores immutable drafts. Never mutate a saved row.
			replace({...draft, weather_schedule:rows});
		}

		function append() {
			const rows = [...draft.weather_schedule];
			if (gap) {
				const end = rows.length ? gap.end % 1440 : 720;
				rows.push({start:time(gap.start), end:time(end), weather:draft.weather_default === 'snowy' && !draft.weather_schedule_snow ? 'sunny' : draft.weather_default});
			} else if (split) {
				const row = rows[split.index];
				const middle = time((minute(row.start) + Math.floor(split.length / 2)) % 1440);
				rows.splice(split.index, 1, {...row, end:middle}, {...row, start:middle});
			}
			const index = gap ? rows.length - 1 : split.index + 1;
			setRows(rows);
			list.children[index]?.querySelector('input').focus();
		}

		function rowAt(i) {
			const row = el('div', 'ts-period');
			const start = input('time', sprintf(__('时段 %d 开始', 'tenkinoko'), i + 1));
			const end = input('time', sprintf(__('时段 %d 结束', 'tenkinoko'), i + 1));
			const weather = options(labels);
			weather.setAttribute('aria-label', sprintf(__('时段 %d 天气', 'tenkinoko'), i + 1));
			const remove = button(sprintf(__('删除时段 %d', 'tenkinoko'), i + 1),
				() => setRows(draft.weather_schedule.filter((_, index) => i !== index)), 'trash', 'ts-small', true);
			row.append(start, el('span', '', '–'), end, weather, remove);
			for (const [key, field] of Object.entries({start, end, weather})) {
				field.onchange = () => {
					const rows = [...draft.weather_schedule];
					rows[i] = {...rows[i], [key]:field.value};
					setRows(rows);
				};
			}
			list.append(row);
			return row;
		}

		function render() {
			const rows = draft.weather_schedule, allow = draft.weather_schedule_snow;
			if (previous && previous.weather_schedule === rows && previous.weather_schedule_snow === allow &&
				previous.weather_default === draft.weather_default) return !note.classList.contains('has-error');
			previous = draft;
			while (list.children.length > rows.length) list.lastChild.remove();
			split = null;
			rows.forEach((item, i) => {
				const row = list.children[i] || rowAt(i);
				const [start, , end, weather] = row.children;
				start.value = item.start;
				end.value = item.end;
				weather.value = item.weather;
				weather.querySelector('[value=snowy]').disabled = !allow;
				row.classList.toggle('is-inactive', item.weather === 'snowy' && !allow);
				const length = (minute(item.end) - minute(item.start) + 1440) % 1440;
				if (length > (split?.length ?? 1)) split = {length, index:i};
			});
			const {spans, error} = timeline(rows, allow, draft.weather_default);
			note.classList.toggle('has-error', !!error);
			strip.replaceChildren();
			legend.replaceChildren();
			strip.removeAttribute('aria-label');
			if (error) {
				note.textContent = error === 'overlap' ? __('时段重叠，请核对起止时间和跨午夜区间。', 'tenkinoko')
					: __('请填写完整时间，开始和结束不能相同。', 'tenkinoko');
				add.disabled = true;
				return false;
			}
			const titles = [];
			const seen = new Set();
			for (const part of spans) {
				const title = time(part.start) + ' – ' + time(part.end) + ' · ' + labels[part.weather];
				const bar = el('span', 'ts-wx-' + part.weather);
				bar.title = title;
				bar.style.flexGrow = part.end - part.start;
				titles.push(title);
				strip.append(bar);
				if (!seen.has(part.weather)) {
					seen.add(part.weather);
					legend.append(el('span', 'ts-wx-' + part.weather, labels[part.weather]));
				}
			}
			strip.setAttribute('aria-label', titles.join('，'));
			gap = spans.find(part => part.gap);
			add.disabled = !gap && !split;
			note.textContent = !allow && rows.some(r => r.weather === 'snowy')
				? __('已保留雪天时段，关闭期间使用默认天气。', 'tenkinoko')
				: gap ? sprintf(__('未覆盖时段使用%s。', 'tenkinoko'), labels[draft.weather_default])
					: __('已覆盖全天。添加时段会将最长时段一分为二。', 'tenkinoko');
			return true;
		}
		return {render};
	}

	// Keep the key out of the settings object, undo history and preview requests.
	function meteoPanel() {
		const panel = el('section', 'ts-meteo');
		if (tkStudio.dbip != null) {
			const geo = el('div', 'ts-meteo-heading');
			const label = el('a', '', 'DB-IP City Lite');
			label.href = 'https://db-ip.com/db/download/ip-to-city-lite';
			label.target = '_blank';
			label.rel = 'noopener noreferrer';
			const name = el('strong', '', __('IP 定位 · ', 'tenkinoko'));
			name.append(label);
			geo.append(name, el('span', tkStudio.dbip ? 'is-set' : '', tkStudio.dbip ? __('免费本地库', 'tenkinoko') : __('数据库不可用', 'tenkinoko')));
			panel.append(geo, el('p', '', tkStudio.dbip
				? sprintf(__('数据版本 %s。本站在服务器本地查询大致位置，城市库每月发布新版。', 'tenkinoko'), tkStudio.dbip)
				: __('请检查城市库文件及读取权限。', 'tenkinoko')));
		}
		const heading = el('div', 'ts-meteo-heading');
		const state = el('span');
		state.setAttribute('role', 'status');
		const title = el('strong', '', __('天气数据 · Open-Meteo', 'tenkinoko'));
		heading.append(title, state);
		panel.append(heading);
		if (tkStudio.meteo === 'server' || tkStudio.meteo === 'restricted') {
			state.textContent = tkStudio.meteo === 'server' ? __('由服务器配置', 'tenkinoko') : __('仅管理员可修改', 'tenkinoko');
			if (tkStudio.meteo === 'server') panel.append(el('p', '', __('正在使用服务器的 TENKINOKO_OPEN_METEO_KEY，请在服务器上更换。', 'tenkinoko')));
			return panel;
		}
		const field = input('password', __('Open-Meteo 商用 API 密钥', 'tenkinoko'));
		field.id = 'ts-meteo-key';
		field.autocomplete = 'new-password';
		field.spellcheck = false;
		field.autocapitalize = 'none';
		const hint = el('p');
		hint.id = 'ts-meteo-hint';
		field.setAttribute('aria-describedby', hint.id);
		const actions = el('div', 'ts-actions');
		const remove = button(__('删除密钥', 'tenkinoko'), () => {
			if (confirm(__('删除后将恢复免费接口。商用站点请保留有效订阅。确认删除密钥？', 'tenkinoko'))) submit(true);
		}, '', 'ts-danger');
		const store = button(__('保存密钥', 'tenkinoko'), () => submit(false), 'lock', 'ts-primary');
		actions.append(remove, store);
		panel.append(hint, field, actions);
		function render() {
			const empty = tkStudio.meteo === 'empty', invalid = tkStudio.meteo === 'invalid';
			state.textContent = invalid ? __('需要重新填写', 'tenkinoko') : empty ? __('免费订阅', 'tenkinoko') : __('已配置商用密钥', 'tenkinoko');
			state.classList.toggle('is-set', !invalid);
			hint.textContent = invalid ? __('已保存的密钥无法解密。实时查询已暂停，请重新填写。', 'tenkinoko')
				: empty ? __('当前使用免费接口，适用于非商业用途，无需密钥。商用时请在下方填写订阅密钥。', 'tenkinoko')
				: __('密钥单独加密保存，不随主题配置导出。保存时不验证订阅。', 'tenkinoko');
			field.placeholder = empty ? __('Open-Meteo 商用 API 密钥（可选）', 'tenkinoko') : __('输入新密钥可替换，留空保留原值', 'tenkinoko');
			remove.hidden = empty;
			store.disabled = !field.value.trim();
		}
		function submit(clear) {
			run(async () => {
				tkStudio.meteo = await request(clear ? 'meteo-delete' : 'meteo-save', clear ? '' : field.value.trim());
				field.value = '';
				render();
				notice(clear ? __('密钥已删除。', 'tenkinoko') : __('密钥已保存，下次请求上游天气时生效。', 'tenkinoko'));
			});
		}
		field.oninput = () => { store.disabled = !field.value.trim(); };
		field.onkeydown = e => {
			if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); store.click(); }
		};
		render();
		return panel;
	}

	function buildCard(id) {
		const group = groups[id];
		const card = el('details', 'ts-card');
		const summary = el('summary');
		summary.append(el('strong', '', group.title), icon('arrow-down-alt2'));
		const body = el('div', 'ts-card-body');
		if (group.hint) body.append(el('p', 'ts-note', group.hint));
		if (id === 'avatar_pool') {
			body.append(avatarLibrary().panel);
		} else if (id === 'particles') {
			particleEditor = buildParticles(card, body);
		} else if (id === 'schedule') {
			scheduleEditor = buildSchedule(body);
		} else {
			const list = groupKeys(id);
			const grid = el('div', id === 'palette' ? 'ts-palette' : '');
			for (const key of list) {
				grid.append(buildField(key));
			}
			const actions = el('div', 'ts-actions');
			if (id.endsWith('_scene')) {
				actions.append(button(__('恢复当前天气取景', 'tenkinoko'), () => reset(sceneKeys()), 'image-rotate', 'ts-plain'));
			} else actions.append(button(__('恢复本组默认值', 'tenkinoko'), () => reset(list), 'image-rotate', 'ts-plain'));
			body.append(grid, actions);
			if (id === 'weather') {
				weatherNote = el('p', 'ts-weather-note');
				body.append(weatherNote, meteoPanel());
			}
		}
		card.append(summary, body);
		cards.set(id, card);
		return card;
	}
	function openTab(key) {
		const changeScene = (active === 'holidays') !== (key === 'holidays');
		active = key;
		for (const [id, link] of links) {
			if (id === key) link.setAttribute('aria-current', 'page');
			else link.removeAttribute('aria-current');
		}
		heading.textContent = tabs[key][0];
		intro.textContent = tabs[key][2];
		framing.hidden = key !== 'home';
		holidayBar.hidden = key !== 'holidays';
		ordinaryWeather.hidden = holidayView.value !== 'normal';
		if (changeScene) refresh(0);
		fontLink.hidden = key !== 'fonts';
		resetTab.hidden = key === 'config';
		editor.replaceChildren();
		if (key === 'config') editor.append(configPanel());
		for (const [id, group] of Object.entries(groups)) {
			if (group.tab !== key || (group.device && group.device !== device)) continue;
			if (key === 'holidays' && id !== 'holiday_calendar' && !id.startsWith(holidayView.value + '_')) continue;
			if (!cards.has(id)) {
				const card = buildCard(id);
				card.open = !editor.children.length;
			}
			editor.append(cards.get(id));
		}
		if (key === 'avatars') avatarLibrary().load();
		particleEditor?.render();
		update();
		if (root.getBoundingClientRect().top < 0) root.scrollIntoView({block:'start'});
	}

	function configPanel() {
		const panel = el('div', 'ts-config');
		function block(title, note, b) {
			const card = el('section', 'ts-card');
			card.append(el('h3', '', title), el('p', '', note), b);
			panel.append(card);
		}
		block(__('导出配置', 'tenkinoko'), __('包含当前草稿、站点地址与附件指纹，不包含图片或字体文件。', 'tenkinoko'),
			button(__('下载 JSON', 'tenkinoko'), () => run(async () => {
				const data = await request('export');
				const a = el('a');
				a.href = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], {type:'application/json'}));
				a.download = 'tenkinoko-v' + tkStudio.version + '.json';
				a.click();
				setTimeout(() => URL.revokeObjectURL(a.href), 5000);
			}), 'download'));
		const file = input('file', 'JSON');
		file.accept = '.json,application/json';
		file.hidden = true;
		file.onchange = () => run(async () => {
			const item = file.files[0];
			file.value = '';
			if (!item) return;
			if (item.size > 65536) throw Error(__('文件超过 64 KB。', 'tenkinoko'));
			const data = await request('import', await item.text());
			const skip = data.skipped.length ? __('以下媒体无法核验，将使用默认值，请重新选择。', 'tenkinoko') + '\n' + data.skipped.join(', ') + '\n' : '';
			const info = data.migrated ? __('旧配置已按当前字段转换，不适用的选项将被忽略。', 'tenkinoko') + '\n' : '';
			if (!confirm(info + skip + __('将导入的配置载入草稿并替换未保存的修改？', 'tenkinoko'))) return;
			Object.assign(media, data.media);
			replace(data.values);
			notice(__('已载入配置，保存后才对访客生效。', 'tenkinoko'));
		});
		panel.append(file);
		block(__('导入配置', 'tenkinoko'), __('支持 v1 至 v7。旧配置只保留当前主题支持的设置，跨站或失效媒体回退到默认素材。', 'tenkinoko'), button(__('选择 JSON', 'tenkinoko'), () => file.click(), 'upload'));
		block(__('恢复出厂设置', 'tenkinoko'), __('会重置所有分类。媒体库文件将保留，保存前可以撤销。', 'tenkinoko'), button(__('恢复全部默认', 'tenkinoko'), () => reset(keys), 'image-rotate', 'ts-danger'));
		return panel;
	}

	/* Keep the last good frame until a new same-origin POST is ready. */
	let timer, current, pending, sequence = 0;
	function scale() {
		const [,,width,height] = devices[viewport];
		const ratio = Math.min(canvas.clientWidth/width, canvas.clientHeight/height, 1);
		for (const frame of canvas.children) {
			Object.assign(frame.style, {width:width+'px', height:height+'px', transform:'translate(-50%,-50%) scale('+ratio+')'});
		}
		dims.textContent = width + ' × ' + height + ' · ' + Math.round(ratio*100) + '%';
	}
	new ResizeObserver(scale).observe(canvas);
	function refresh(wait = 330) {
		clearTimeout(timer);
		pending?.remove();
		pending = null;
		if (preview.hidden || invalidSchedule) return;
		state.textContent = __('更新中…', 'tenkinoko');
		timer = setTimeout(() => {
			const url = new URL(pages[picker.value], location.href);
			if (url.origin !== location.origin) {
				state.textContent = __('预览需要同源站点。', 'tenkinoko');
				return;
			}
			const frame = el('iframe');
			frame.name = 'tk-draft-' + (++sequence);
			frame.title = __('前台预览', 'tenkinoko');
			frame.style.visibility = 'hidden';
			pending = frame;
			canvas.append(frame);
			scale();
			frame.onload = () => {
				if (frame !== pending || frame.contentDocument?.URL === 'about:blank') return;
				const doc = frame.contentDocument;
				if (!doc?.querySelector('meta[name="tk-preview"]')) {
					frame.remove();
					state.textContent = doc?.querySelector('.wp-die-message')?.textContent || __('无法预览，请检查设置。', 'tenkinoko');
					return;
				}
				doc.addEventListener('click', e => { if (e.target.closest('a')) e.preventDefault(); }, true);
				doc.addEventListener('submit', e => e.preventDefault(), true);
				if (current?.dataset.page === picker.value) frame.contentWindow.scrollTo(0, current.contentWindow.scrollY);
				current?.remove();
				frame.dataset.page = picker.value;
				current = frame;
				pending = null;
				updateFrameParticles();
				frame.style.visibility = '';
				state.textContent = __('仅自己可见', 'tenkinoko');
			};
			const form = el('form');
			form.method = 'post';
			form.action = url.href;
			form.target = frame.name;
			const holiday = active === 'holidays' ? holidayView.value : '';
			const weather = holiday === 'normal' ? ordinaryWeather.value
				: active === 'home' && picker.value === 'home' ? composition.value : current?.contentWindow.tenkinokoWeather?.choice || '';
			for (const [key, value] of Object.entries({tk_nonce:nonce, tk_draft:JSON.stringify(draft), tk_weather:weather, tk_holiday:holiday})) {
				const node = input('hidden', key);
				node.name = key;
				node.value = value;
				form.append(node);
			}
			root.append(form);
			form.submit();
			form.remove();
		}, wait);
	}
	function showPreview(show) {
		preview.hidden = !show;
		layout.classList.toggle('with-preview', show);
		toggle.setAttribute('aria-pressed', String(show));
		if (!show) {
			current?.remove();
			current = null;
		}
		refresh(0);
	}
	function setDevice(value) {
		viewport = value;
		canvas.classList.toggle('is-desktop', value === 'desk');
		for (const node of sizes.children) node.setAttribute('aria-pressed', String(node.dataset.id === value));
		const next = value === 'phone' ? value : 'desk';
		for (const node of switcher.children) node.setAttribute('aria-pressed', String(node.dataset.id === next));
		if (device !== next) {
			const previous = device;
			device = next;
			if (active === 'home') {
				openTab('home');
				for (const part of ['_scene','_weather','_quote']) {
					cards.get(next + part).open = cards.get(previous + part).open;
				}
			}
		}
		scale();
		if (active === 'home' && current?.dataset.page === 'home') {
			for (const image of current.contentDocument.querySelectorAll('.sky-image')) image.style.removeProperty('--roof-focus');
			applyFocus();
		}
	}
	for (const [key, [name, glyph]] of Object.entries(devices)) {
		const b = button(name, () => setDevice(key), glyph, '', true);
		b.dataset.id = key;
		sizes.append(b);
		if (key !== 'tablet') {
			const item = button(name, () => {
				setDevice(key);
				if (picker.value !== 'home') { picker.value = 'home'; refresh(0); }
			}, glyph);
			item.dataset.id = key;
			switcher.append(item);
		}
	}
	picker.onchange = () => refresh(0);
	setDevice('desk');
	openTab(location.hash === '#weather' ? 'weather' : location.hash === '#holidays' || holidayHash ? 'holidays' : 'home');
	showPreview(root.clientWidth >= 1050);
	if (tkStudio.readOnly) notice(__('存储版本不兼容。为保护原配置，已停用保存。', 'tenkinoko'), true);
	if (tkStudio.recovered) notice(__('部分已保存的设置失效，已回退至默认值。请核对媒体。', 'tenkinoko'), true);
})();
