/* global tkStudio, wp, ajaxurl */
(() => {
	'use strict';
	const { __, sprintf } = wp.i18n;
	const { fields, groups, pages, media, nonce } = tkStudio;
	const root = document.querySelector('#tk-studio');
	const defaults = Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field.default]));
	const keys = Object.keys(fields);
	const tabs = {
		home: [__('首页设置', 'tenkinoko'), 'admin-home', __('按设备调整主图取景、晴雨色调与标题。移动端适用于宽度不超过 600 px 的屏幕。', 'tenkinoko')],
		colors: [__('全局配色', 'tenkinoko'), 'art', __('用颜色选择器或六位 HEX 值编辑全站用色。', 'tenkinoko')],
		fonts: [__('字体排版', 'tenkinoko'), 'editor-textcolor', __('设置阅读层次与中英日文字体回退。首页台词可在首页设置中单独调整。', 'tenkinoko')],
		motion: [__('动画效果', 'tenkinoko'), 'controls-play', __('控制雨滴、阅读进度、页面过渡和交互反馈。', 'tenkinoko')],
		pages: [__('页面设置', 'tenkinoko'), 'admin-page', __('调整 NEWS、文章、搜索与 404 页的内容。', 'tenkinoko')],
		advanced: [__('高级设置', 'tenkinoko'), 'admin-settings', __('选择自动天气的时段和分享时展示的内容。', 'tenkinoko')],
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
	const changed = (a, b) => keys.some(key => a[key] !== b[key]);
	const groupKeys = id => keys.filter(key => fields[key].group === id);
	const tabKeys = tab => keys.filter(key => groups[fields[key].group].tab === tab);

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
		draft = history.pop();
		last = '';
		sync();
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
		notice(__('已保存，网站正在使用这份配置。', 'tenkinoko'));
	}), 'saved', 'ts-primary');
	top.append(brand, status, undo, discard, toggle, save);
	const layout = el('div', 'ts-layout');
	const nav = el('nav', 'ts-nav');
	nav.setAttribute('aria-label', __('设置分类', 'tenkinoko'));
	for (const [key, [name, glyph]] of Object.entries(tabs)) {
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
	const editor = el('div', 'ts-editor');
	const fontLink = button(__('调整首页台词字体', 'tenkinoko'), () => {
		openTab('home');
		const card = cards.get(device + '_quote');
		card.open = true;
		card.scrollIntoView({block:'start'});
	}, 'arrow-right-alt', 'ts-plain');
	main.append(head, intro, switcher, editor, fontLink);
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
		dirty = changed(draft, saved);
		const count = keys.filter(key => draft[key] !== saved[key]).length;
		status.textContent = dirty ? sprintf(__('%d 项未保存', 'tenkinoko'), count) : __('已同步', 'tenkinoko');
		status.classList.toggle('is-dirty', dirty);
		save.disabled = !dirty || busy || tkStudio.readOnly;
		discard.disabled = !dirty || busy;
		undo.disabled = !history.length || busy;
		for (const [key, link] of links) link.classList.toggle('has-change', tabKeys(key).some(k => draft[k] !== saved[k]));
		for (const [key, control] of controls) {
			control.restore.disabled = draft[key] === defaults[key];
			if (/_(sun|rain)_text$/.test(key)) control.row.hidden = !draft[key.replace(/(sun|rain)_text$/, 'title')].includes('{weather}');
			if (/_focus_[xy]$/.test(key)) control.row.hidden = draft[key.replace(/focus_[xy]$/, 'fit')] === 'fill';
			if (key === 'speed') control.row.hidden = !draft.minutes;
			if (key === 'page_duration' || key === 'history_duration') control.row.hidden = !draft.page_on;
			if (key === 'hover_duration') control.row.hidden = !draft.hover_on;
			if (fields[key].type === 'font') control.row.hidden = draft[key.replace(/file$/, 'family')] !== 'upload';
		}
	}
	function sync() {
		for (const [key, control] of controls) control.write(draft[key]);
		update();
		refresh();
	}
	function replace(next, key = '') {
		if (!changed(next, draft)) return;
		const time = performance.now();
		if (!key || key !== last || time - lastTime > 650) {
			history.push(draft);
			if (history.length > 60) history.shift();
		}
		last = key;
		lastTime = time;
		draft = {...next};
		if (key) {
			update();
			refresh();
		} else sync();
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
		form.set(op === 'font' ? 'font' : 'json', payload);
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

	function buildField(key) {
		const f = fields[key], id = 'ts-' + key;
		const row = el('div', 'ts-row ts-' + f.type);
		const label = el('label', '', f.label);
		const box = el('div', 'ts-box');
		const restore = button(__('恢复默认', 'tenkinoko') + ' · ' + f.label, () => reset([key]), 'image-rotate', 'ts-restore', true);
		const set = value => replace({...draft, [key]:value}, key);
		let node, write;
		if (f.type === 'image' || f.type === 'font') {
			const pic = el('img', 'ts-thumb');
			pic.alt = '';
			const name = el('span', 'ts-filename');
			if (f.type === 'image') {
				let dialog;

				node = button(__('选择图片', 'tenkinoko'), () => {
					if (dialog) { dialog.open(); return; }
					dialog = wp.media({title:f.label, multiple:false, library:{type:['image/jpeg','image/png','image/webp','image/avif']}});
					dialog.on('select', () => {
						const file = dialog.state().get('selection').first().toJSON();
						if (!['image/jpeg','image/png','image/webp','image/avif'].includes(file.mime)) return notice(__('请使用 PNG、JPEG、WebP 或 AVIF。', 'tenkinoko'), true);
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
				name.textContent = media[value]?.name || (f.type === 'font' ? __('仅上传已获授权的字体', 'tenkinoko') : __('主题原图', 'tenkinoko'));
				if (f.type === 'image') {
					pic.src = media[value]?.url || tkStudio.original;

				}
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
			node.setAttribute('role', 'switch');
			node.onchange = () => set(node.checked);
			box.append(node);
			write = value => { node.checked = value; };
		} else {
			if (f.type === 'select') node = options(f.choices);
			else {
				node = f.type === 'textarea' ? el('textarea') : input('text', f.label);
				node.maxLength = f.type === 'textarea' ? 600 : 120;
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

	function buildCard(id) {
		const group = groups[id];
		const card = el('details', 'ts-card');
		const summary = el('summary');
		summary.append(el('strong', '', group.title), icon('arrow-down-alt2'));
		const body = el('div', 'ts-card-body');
		if (group.hint) body.append(el('p', 'ts-note', group.hint));
		const list = groupKeys(id);
		const grid = el('div', id === 'palette' ? 'ts-palette' : '');
		for (const key of list) grid.append(buildField(key));
		const actions = el('div', 'ts-actions');
		actions.append(button(__('恢复本组默认值', 'tenkinoko'), () => reset(list), 'image-rotate', 'ts-plain'));
		body.append(grid, actions);
		card.append(summary, body);
		cards.set(id, card);
		return card;
	}
	function openTab(key) {
		active = key;
		for (const [id, link] of links) {
			if (id === key) link.setAttribute('aria-current', 'page');
			else link.removeAttribute('aria-current');
		}
		heading.textContent = tabs[key][0];
		intro.textContent = tabs[key][2];
		switcher.hidden = key !== 'home';
		fontLink.hidden = key !== 'fonts';
		resetTab.hidden = key === 'config';
		editor.replaceChildren();
		if (key === 'config') editor.append(configPanel());
		for (const [id, group] of Object.entries(groups)) {
			if (group.tab !== key || (group.device && group.device !== device)) continue;
			if (!cards.has(id)) {
				const card = buildCard(id);
				card.open = !editor.children.length;
			}
			editor.append(cards.get(id));
		}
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
		block(__('导入配置', 'tenkinoko'), __('支持 v1 至 v3。旧配置只保留当前主题支持的设置，跨站或失效媒体回退到默认素材。', 'tenkinoko'), button(__('选择 JSON', 'tenkinoko'), () => file.click(), 'upload'));
		block(__('恢复出厂设置', 'tenkinoko'), __('会重置所有分类。媒体库文件将保留，保存前可以撤销。', 'tenkinoko'), button(__('恢复全部默认', 'tenkinoko'), () => reset(keys), 'image-rotate', 'ts-danger'));
		return panel;
	}

	/* Each render is a fresh same-origin POST. Keep the last good frame until the next is ready. */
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
		if (preview.hidden) return;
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
				frame.style.visibility = '';
				state.textContent = __('仅自己可见', 'tenkinoko');
			};
			const form = el('form');
			form.method = 'post';
			form.action = url.href;
			form.target = frame.name;
			for (const [key, value] of Object.entries({tk_nonce:nonce, tk_draft:JSON.stringify(draft), tk_weather:current?.contentDocument?.body?.dataset.weatherChoice || ''})) {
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
	openTab('home');
	showPreview(root.clientWidth >= 1050);
	if (tkStudio.readOnly) notice(__('存储版本不兼容。为保护原配置，已停用保存。', 'tenkinoko'), true);
	if (tkStudio.recovered) notice(__('部分已保存的设置失效，已回退至默认值。请核对媒体。', 'tenkinoko'), true);
})();
