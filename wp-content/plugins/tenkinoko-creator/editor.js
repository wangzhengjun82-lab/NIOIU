/* global wp */
(() => {
	'use strict';
	const { createElement: h, Fragment } = wp.element;
	const { registerBlockType, registerBlockVariation, createBlock } = wp.blocks;
	const { useBlockProps, useInnerBlocksProps, RichText, InspectorControls, BlockControls, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { Button, PanelBody, SelectControl, ToggleControl, ToolbarGroup, ToolbarButton, TextControl, RangeControl } = wp.components;
	const { useSelect, useDispatch } = wp.data;
	const store = 'core/block-editor';
	const str = value => typeof value === 'string' ? value : '';
	const filled = value => str(value).trim().length > 0;
	const list = value => Array.isArray(value) ? value.filter(item => item && typeof item === 'object') : [];
	const patch = (items, index, change) => items.map((item, i) => i === index ? { ...item, ...change } : item);
	const art = {
		ingredients: 'M3 6l1.6 1.6L8 4M3 13l1.6 1.6L8 11M3 20l1.6 1.6L8 18M11 6h10M11 13h10M11 20h10',
		steps: 'M3 5l2-1v6m-2 0h4m-4 6c0-3 5-3 4 0l-4 4h4M11 7h10M11 17h10',
		note: 'M7 17H4V4h16v13h-6l-5 4v-4M8 9h8m-8 4h5',
		summary: 'M3 5h18v14H3zM9 5v14m6-14v14M5 9h1m5 0h1m5 0h1',
		pair: 'M2 5h10v14H2zM2 16l4-5 3 3 3-2m3-5h7m-7 5h7m-7 5h5',
		faq: 'M3 4h18v16H3zM3 12h18M7 8h5m-5 8h7m2-9 1.5 2L19 7',
		compare: 'M12 2v20M9 5H3v14h6m6 0h6V5h-6m-6 5-2 2 2 2m6-4 2 2-2 2',
		photo: 'M3 4h18v16H3zM3 17l6-6 4 4 3-3 5 5M16 8h.1',
		swap: 'M4 8h16l-4-4m4 12H4l4 4',
		up: 'M5 15l7-7 7 7', down: 'M5 9l7 7 7-7', remove: 'M6 6l12 12M6 18L18 6'
	};
	function icon(key) {
		return h('svg', { viewBox:'0 0 24 24', width:24, height:24, fill:'none', 'aria-hidden':true },
			h('path', { d:art[key], fill:'none', stroke:'currentColor', strokeWidth:1.7, strokeLinecap:'round', strokeLinejoin:'round' }));
	}

	// Plain fields are always React text nodes in the saved HTML. Only Gutenberg
	// RichText owns inline markup.
	function field(label, value, change, className, placeholder = label) {
		return h('input', { type:'text', className:'tkc-field ' + className, 'aria-label':label,
			placeholder, value:str(value), onChange:event => change(event.target.value) });
	}
	function add(label, action) {
		return h(Button, { variant:'tertiary', className:'tkc-add', icon:'plus-alt2', onClick:action }, label);
	}
	function actions(items, i, set, label) {
		const move = direction => {
			const next = [...items];
			next.splice(i + direction, 0, ...next.splice(i, 1));
			set(next);
			wp.a11y.speak(label + '已移至第 ' + (i + direction + 1) + ' 位');
		};
		const button = (key, title, onClick, disabled = false) => h(Button, {
			icon:icon(key), label:title + label, size:'small', disabled, onClick, showTooltip:true
		});
		return h('div', { className:'tkc-tools' },
			button('up', '上移', () => move(-1), i === 0),
			button('down', '下移', () => move(1), i === items.length - 1),
			button('remove', '删除', () => {
				set(items.filter((_, k) => k !== i));
				wp.a11y.speak('已删除' + label);
			}));
	}
	const formats = ['core/bold', 'core/italic', 'core/link', 'core/code', 'core/strikethrough'];
	function description({ attributes, setAttributes }, placeholder) {
		return h(RichText, { tagName:'p', className:'tkc-description', value:attributes.description,
			placeholder, 'aria-label':placeholder, allowedFormats:formats,
			onChange:value => setAttributes({ description:value }) });
	}
	function savedDescription(value) {
		return !wp.richText.isEmpty(wp.richText.create({ html:str(value) })) &&
			h(RichText.Content, { tagName:'p', className:'tkc-description', value });
	}

	function ingredientView({ heading, servings, groups }) {
		return h(Fragment, null,
			h('div', { className:'tkc-head' },
				h('strong', null, filled(heading) ? heading : '食材清单'),
				filled(servings) && h('span', { className:'tkc-serves' }, servings)),
			list(groups).map((group, i) => {
				const items = list(group.items).filter(item => filled(item.name));
				if (!items.length) return null;
				return h('div', { key:i, className:'tkc-group' },
					filled(group.title) && h('strong', { className:'tkc-group-name' }, group.title),
					h('ul', null, items.map((item, j) => {
						const amount = [item.quantity, item.unit].filter(filled).join(' ');
						return h('li', { key:j }, h('label', { className:'tkc-item' },
							h('span', { className:'tkc-food' }, item.name,
								filled(item.note) && h('small', null, ' ' + item.note)),
							amount && h('span', { className:'tkc-amount' }, ' ' + amount)));
					})));
			}));
	}
	function interaction(props, key, label, help) {
		return h(InspectorControls, null,
			h(PanelBody, { title:'读者互动' },
				h(ToggleControl, { label, help, checked:props.attributes[key] !== false,
					onChange:value => props.setAttributes({ [key]:value }), __nextHasNoMarginBottom:true })));
	}
	function Ingredients(props) {
		return h(Fragment, null,
			interaction(props, 'allowScaling', '允许调整份量',
				'份量填写“2 人份”或“4 份”等。数量和单位分开填写。支持小数、分数和范围，“适量”等文字保持不变。'),
			props.isSelected && h(InspectorControls, null,
				h(PanelBody, { title:'食谱结构化数据' },
					h(ToggleControl, { label:'标记为食谱', checked:props.attributes.recipeEnabled === true,
						onChange:recipeEnabled => props.setAttributes({ recipeEnabled }),
						help:'将这份清单和后面的第一张教程步骤卡提供给搜索引擎。不改变正文。' }),
					props.attributes.recipeEnabled && h(RecipeSettings, props))),
			h(IngredientList, props));
	}
	// Only subscribe to the full document while the author is configuring a recipe.
	function RecipeSettings({ attributes:a, setAttributes:set, clientId }) {
		const { blocks, title, featured } = useSelect(select => ({
			blocks:select(store).getBlocks(),
			title:select('core/editor').getEditedPostAttribute('title'),
			featured:select('core/editor').getEditedPostAttribute('featured_media')
		}), []);
		const sequence = [], images = new Map();
		const collect = nodes => nodes.forEach(block => {
			if (block.attributes.metadata?.blockVisibility === false || ['core/query','core/post-template','core/block'].includes(block.name)) return;
			sequence.push(block);
			const attr = block.attributes;
			const addImage = media => {
				if (!media?.id || !media.url) return;
				const file = media.url.split('/').pop().split('?')[0];
				images.set(media.id, { label:str(media.alt).trim() || file, url:media.url });
			};
			if (block.name === 'core/image') addImage(attr);
			if (block.name === 'tenkinoko/compare') {
				addImage(attr.before);
				addImage(attr.after);
			}
			collect(block.innerBlocks);
		});
		collect(blocks);
		const index = sequence.findIndex(b => b.clientId === clientId);
		const next = sequence.slice(index + 1).find(b => ['tenkinoko/steps','tenkinoko/ingredients'].includes(b.name));
		const steps = next?.name === 'tenkinoko/steps' ? next.innerBlocks.filter(b => b.attributes.metadata?.blockVisibility !== false) : [];
		const items = list(a.groups).reduce((n, g) => n + list(g.items).filter(i => filled(i.name)).length, 0);
		const options = [{ label:'请选择成品照片', value:'0' }];
		if (featured) options.push({ label:'文章特色图', value:'-1' });
		images.forEach(({label}, id) => options.push({ label, value:String(id) }));
		const photo = options.some(o => o.value === String(a.recipeImageId)) && a.recipeImageId !== 0;
		const issues = [];
		if (index < 0) issues.push('将清单放在可见的文章正文里');
		if (!filled(a.recipeName) && !filled(title)) issues.push('填写菜名或文章标题');
		if (!photo) issues.push('从正文图片或特色图中选择成品照');
		if (!items) issues.push('添加食材');
		if (!steps.length) issues.push('在下一份清单前添加教程步骤卡');
		else if (steps.some(b => !filled(b.attributes.heading) &&
			wp.richText.isEmpty(wp.richText.create({ html:str(b.attributes.description) })))) issues.push('补全空白步骤');
		const selected = images.get(a.recipeImageId);
		const fields = { __next40pxDefaultSize:true };
		return h(Fragment, null,
			h(TextControl, { ...fields, label:'菜名', value:str(a.recipeName), placeholder:str(title) || '默认使用文章标题',
				help:'留空使用文章标题。多道菜请分别填写名称。', onChange:recipeName => set({ recipeName }) }),
			h(SelectControl, { ...fields, label:'成品照片', options,
				value:photo ? String(a.recipeImageId) : '0', onChange:value => set({ recipeImageId:Number(value) }) }),
			selected && h('img', { src:selected.url, alt:selected.label, style:{ width:'100%', height:105, objectFit:'cover', borderRadius:6 } }),
			h('p', null, [items + ' 项食材', steps.length + ' 个步骤', str(a.servings).trim()].filter(Boolean).join(' · ')),
			issues.length ? h(wp.components.Notice, { status:'warning', isDismissible:false }, '暂不输出。请' + issues.join('、') + '。')
				: h('p', { role:'status' }, '已就绪。保存后可在预览页源代码中查找 Recipe。'),
			h('p', null, '清单正上方的「信息摘要」可补充准备时间、烹饪时间、菜系和食谱分类。'));
	}
	function IngredientList({ attributes, setAttributes, isSelected }) {
		const props = useBlockProps({ className:'tkc-ingredients' });
		if (!isSelected) return h('div', props, ingredientView(attributes));
		const groups = list(attributes.groups);
		const set = next => setAttributes({ groups:next });
		return h('div', props,
			h('div', { className:'tkc-head' },
				field('清单标题', attributes.heading, heading => setAttributes({ heading }), 'tkc-heading'),
				field('份量', attributes.servings, servings => setAttributes({ servings }), 'tkc-serves', '份量（选填）')),
			groups.map((group, i) => {
				const items = list(group.items);
				const update = change => set(patch(groups, i, change));
				const setItems = next => update({ items:next });
				return h('div', { className:'tkc-group', key:i },
					h('div', { className:'tkc-edit-group' },
						field('分组名称', group.title, title => update({ title }), 'tkc-group-name', '分组名称（选填）'),
						actions(groups, i, set, '分组 ' + (i + 1))),
					items.map((item, j) => {
						const cell = (key, label) => field(label, item[key],
							value => setItems(patch(items, j, { [key]:value })), key === 'note' ? 'tkc-remark' : 'tkc-' + key);
						return h('div', { key:j, className:'tkc-edit-item' },
							cell('name','食材名称'), cell('quantity','数量'), cell('unit','单位'), cell('note','备注'),
							actions(items, j, setItems, '食材 ' + (str(item.name) || (j + 1))));
					}),
					add('添加食材', () => setItems([...items, {}])));
			}),
			add('添加分组', () => set([...groups, { title:'', items:[{}] }])));
	}
	registerBlockType('tenkinoko/ingredients', {
		icon:icon('ingredients'), edit:Ingredients,
		save:({ attributes }) => h('section', useBlockProps.save({ className:'tkc-ingredients' }), ingredientView(attributes))
	});

	function Summary({ attributes, setAttributes, isSelected }) {
		const props = useBlockProps({ className:'tkc-summary' });
		const fields = list(attributes.fields);
		const set = next => setAttributes({ fields:next });
		if (!isSelected && fields.some(f => filled(f.label) && filled(f.value))) {
			return h('dl', props, summaryView(fields));
		}
		return h('div', { ...props, className:props.className + ' tkc-edit-summary' },
			fields.map((item, i) => h('div', { key:i, className:'tkc-fact' },
				field('字段名称', item.label, label => set(patch(fields, i, { label })), 'tkc-label'),
				field('字段内容', item.value, value => set(patch(fields, i, { value })), 'tkc-value', '填写内容'),
				actions(fields, i, set, '字段 ' + (i + 1)))),
			add('添加字段', () => set([...fields, { label:'', value:'' }])));
	}
	function summaryView(fields) {
		return fields.filter(f => filled(f.label) && filled(f.value)).map((f, i) =>
			h('div', { className:'tkc-fact', key:i }, h('dt', null, f.label), h('dd', null, f.value)));
	}
	registerBlockType('tenkinoko/summary', {
		icon:icon('summary'), edit:Summary,
		save:({ attributes }) => {
			const props = useBlockProps.save({ className:'tkc-summary' });
			const content = summaryView(list(attributes.fields));
			return content.length ? h('dl', props, content) : null;
		}
	});

	const tones = { info:'提示', tip:'技巧', caution:'注意', warning:'警告' };
	const validTone = tone => Object.hasOwn(tones, tone) ? tone : 'info';
	registerBlockType('tenkinoko/note', {
		icon:icon('note'),
		edit(props) {
			const tone = validTone(props.attributes.tone);
			const change = value => props.setAttributes({ tone:value });
			const options = Object.entries(tones).map(([value,label]) => ({ value, label }));
			return h(Fragment, null,
				h(InspectorControls, null, h(PanelBody, { title:'提示样式' },
					h(SelectControl, { label:'提示类型', value:tone, options, onChange:change, __next40pxDefaultSize:true, __nextHasNoMarginBottom:true }))),
				h(BlockControls, null, h(ToolbarGroup, null, options.map(({value,label}) =>
					h(ToolbarButton, { key:value, isPressed:value === tone, onClick:() => change(value) }, label)))),
				h('aside', useBlockProps({ className:'tkc-note tkc-' + tone }),
					h('strong', { className:'tkc-kind' }, tones[tone]), description(props, '写下提示内容…')));
		},
		save({ attributes }) {
			const tone = validTone(attributes.tone);
			return h('aside', useBlockProps.save({ className:'tkc-note tkc-' + tone }),
				h('strong', { className:'tkc-kind' }, tones[tone]), savedDescription(attributes.description));
		}
	});

	// Each step uses native child block movers, duplication and list view. The
	// ordered list provides numbering even when the plugin has been disabled.
	const stepTemplate = [['tenkinoko/step']];
	function Steps({clientId}) {
		const props = useBlockProps({ className:'tkc-steps' });
		const { insertBlock } = useDispatch(store);
		const inner = useInnerBlocksProps({}, { template:stepTemplate, allowedBlocks:['tenkinoko/step'], renderAppender:false });
		return h('div', props, h('ol', inner),
			add('添加步骤', () => insertBlock(createBlock('tenkinoko/step'), undefined, clientId)));
	}
	registerBlockType('tenkinoko/steps', {
		icon:icon('steps'), edit:Steps,
		save:() => h('ol', useInnerBlocksProps.save(useBlockProps.save({ className:'tkc-steps' })))
	});
	function Step(props) {
		return h(Fragment, null,
			interaction(props, 'allowTimer', '显示步骤计时器',
				'用时可填“45 秒”“8 分钟”“1 小时 20 分钟”等，最长 24 小时。模糊时长只显示原文。'),
			h(StepContent, props));
	}
	function StepContent(props) {
		const { attributes:a, setAttributes:set, clientId, isSelected } = props;
		const wrapper = useBlockProps({ className:'tkc-step' });
		const { insertBlock } = useDispatch(store);
		const hasImage = useSelect(select => select(store).getBlockCount(clientId) > 0, [clientId]);
		const inner = useInnerBlocksProps({}, { allowedBlocks:hasImage ? [] : ['core/image'], renderAppender:false });
		return h('li', wrapper,
			h('div', { className:'tkc-head' },
				field('步骤标题', a.heading, heading => set({ heading }), 'tkc-heading'),
				(isSelected || filled(a.duration)) && field('步骤用时', a.duration, duration => set({ duration }), 'tkc-time','用时（选填）')),
			description(props, '说明这个步骤…'),
			h('div', inner),
			!hasImage && isSelected && add('添加步骤图片', () => insertBlock(createBlock('core/image'), 0, clientId)));
	}
	registerBlockType('tenkinoko/step', {
		icon:icon('steps'), edit:Step,
		save({ attributes:a }) {
			return h('li', useBlockProps.save({ className:'tkc-step' }),
				h('div', { className:'tkc-head' },
					filled(a.heading) && h('strong', null, a.heading),
					filled(a.duration) && h('span', { className:'tkc-time' }, a.duration)),
				savedDescription(a.description), h(wp.blockEditor.InnerBlocks.Content));
		}
	});

	// A native disclosure keeps keyboard behaviour, nested blocks and the
	// default-open setting even when this plugin is removed.
	wp.domReady(() => registerBlockVariation('core/details', {
		name:'tenkinoko-faq', title:'折叠问答', category:'tenkinoko-creator', icon:icon('faq'),
		description:'填写问题，读者点开即可阅读回答。复制区块可继续添加问题。',
		keywords:['常见问题','回答','展开','FAQ'], scope:['inserter'],
		attributes:{ className:'tkc-faq', placeholder:'输入问题…' },
		isActive:attrs => str(attrs.className).split(/\s+/).includes('tkc-faq'),
		innerBlocks:[['core/paragraph', { placeholder:'写下回答，或输入 / 插入其他区块…' }]]
	}));

	const sides = { before:'之前', after:'之后' };
	const label = (a, key) => str(a[key + 'Label']).trim() || sides[key];
	const position = a => Number.isInteger(a.position) ? Math.max(0, Math.min(100, a.position)) : 50;
	const dimension = value => Number.isSafeInteger(value) && value > 0 ? value : undefined;
	const validImage = image => dimension(image?.id) && /^(https?:\/\/|\/(?!\/))[^\s\\]+$/i.test(str(image.url));
	function sideFigure(a, key) {
		const image = a[key];
		if (!validImage(image)) return null;
		return h('figure', { key, className:'tkc-' + key },
			h('img', { src:image.url, alt:str(image.alt), className:'wp-image-' + image.id,
				width:dimension(image.width), height:dimension(image.height) }),
			h('figcaption', null, label(a, key)));
	}
	function imagePicker(a, set, key) {
		const image = a[key], ready = validImage(image);
		const onSelect = media => {
			if (!validImage(media) || media.type !== 'image') return;
			const { id, url, width, height, alt } = media;
			set({ [key]:{ id, url, width:dimension(width), height:dimension(height), alt:str(alt) } });
		};
		return h('div', { className:'tkc-picker', key },
			h(MediaUploadCheck, { fallback:h('span', null, '需要媒体库权限') },
				h(MediaUpload, { allowedTypes:['image'], value:image?.id, onSelect,
					render:({open}) => h(Button, { variant:ready ? 'tertiary' : 'secondary', onClick:open, icon:icon('photo') },
						(ready ? '替换' : '选择') + sides[key] + '图') })),
			ready && h(Button, { icon:icon('remove'), label:'移除' + sides[key] + '图', showTooltip:true, onClick:() => set({ [key]:undefined }) }));
	}
	function Compare({ attributes:a, setAttributes:set, isSelected }) {
		const keys = Object.keys(sides), ready = keys.every(key => validImage(a[key]));
		const shown = position(a);
		const start = wp.element.useRef(shown);
		const textProps = { __next40pxDefaultSize:true, __nextHasNoMarginBottom:true };
		return h(Fragment, null,
			h(InspectorControls, null,
				h(PanelBody, { title:'对比设置' },
					h(RangeControl, { ...textProps, label:'初始分界位置（%）', min:0, max:100, value:shown,
						onChange:position => set({ position }), allowReset:true, resetFallbackValue:50,
						help:'拖动预览也可设定初始位置。画幅以之前图为准，之后图居中裁切。' }),
					keys.map(key => h('div', { key, className:'tkc-side-fields' },
						h(TextControl, { ...textProps, label:sides[key] + '图标签', maxLength:24,
							value:str(a[key + 'Label']), onChange:value => set({ [key + 'Label']:value }) }),
						validImage(a[key]) && h(TextControl, { ...textProps, label:sides[key] + '图替代文字',
							value:str(a[key].alt), onChange:alt => set({ [key]:{ ...a[key], alt } }) }))))),
			h('div', useBlockProps({ className:'tkc-compare-editor' }),
				ready ? h('div', { className:'tkc-compare tkc-sliding', style:{ '--tkc-split':shown + '%' } },
					keys.map(key => sideFigure(a, key)),
					h('span', { className:'tkc-divider', 'aria-hidden':true }),
					h('input', { type:'range', className:'tkc-scrub', min:0, max:100, value:shown,
						'aria-label':'初始分界位置', 'aria-valuetext':'左图显示 ' + shown + '%',
						onPointerDown:() => { start.current = shown; },
						onPointerCancel:() => set({ position:start.current }),
						onChange:event => set({ position:event.target.valueAsNumber }) }))
					: h('div', { className:'tkc-empty-pair' },
						keys.map(key => sideFigure(a, key) || h('span', { key }, sides[key]))),
				(isSelected || !ready) && h('div', { className:'tkc-pickers' },
					imagePicker(a, set, 'before'),
					ready && h(Button, { icon:icon('swap'), label:'交换两张图片', showTooltip:true,
						onClick:() => set({ before:a.after, after:a.before }) }),
					imagePicker(a, set, 'after'))));
	}
	registerBlockType('tenkinoko/compare', {
		icon:icon('compare'), edit:Compare,
		save({ attributes:a }) {
			const props = useBlockProps.save({ className:'tkc-compare', 'data-tkc-position':position(a) });
			const figures = Object.keys(sides).map(key => sideFigure(a, key)).filter(Boolean);
			return figures.length ? h('div', props, figures) : null;
		}
	});

	// core/media-text has no native image caption. A two-column preset keeps
	// captions, alt text, cropping, column movers and mobile stacking in core.
	wp.domReady(() => registerBlockVariation('core/columns', {
		name:'tenkinoko-pair', title:'图文对照', category:'tenkinoko-creator', icon:icon('pair'),
		description:'并排放置图片与文字。移动列即可左右互换，手机上自动堆叠。',
		keywords:['图片','文字','对照'], scope:['inserter'],
		attributes:{ className:'tkc-pair', verticalAlignment:'center', isStackedOnMobile:true },
		isActive:attrs => str(attrs.className).split(/\s+/).includes('tkc-pair'),
		innerBlocks:[
			['core/column', { verticalAlignment:'center' }, [['core/image', { sizeSlug:'large', linkDestination:'none' }]]],
			['core/column', { verticalAlignment:'center' }, [['core/heading', { placeholder:'小标题' }], ['core/paragraph', { placeholder:'输入与图片对应的文字…' }]]]
		]
	}));
})();
