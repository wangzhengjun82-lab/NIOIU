/* global wp */
(() => {
	'use strict';
	const { createElement: h, Fragment } = wp.element;
	const { registerBlockType, registerBlockVariation, createBlock } = wp.blocks;
	const { useBlockProps, useInnerBlocksProps, RichText, InspectorControls, BlockControls } = wp.blockEditor;
	const { Button, PanelBody, SelectControl, ToggleControl, ToolbarGroup, ToolbarButton } = wp.components;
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
		up: 'M5 15l7-7 7 7', down: 'M5 9l7 7 7-7', remove: 'M6 6l12 12M6 18L18 6'
	};
	function icon(key) {
		return h('svg', { viewBox:'0 0 24 24', width:24, height:24, fill:'none', 'aria-hidden':true },
			h('path', { d:art[key], fill:'none', stroke:'currentColor', strokeWidth:1.7, strokeLinecap:'round', strokeLinejoin:'round' }));
	}

	// Plain fields are always React text nodes in the saved HTML. Only Gutenberg
	// RichText owns inline markup. All media and alt text belong to core/image.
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
			h(IngredientList, props));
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
