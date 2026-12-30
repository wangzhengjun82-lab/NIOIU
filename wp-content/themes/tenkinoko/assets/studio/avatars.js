/* global tkStudio, ajaxurl, wp */
window.tenkinokoAvatarLibrary = ({root, el, button, icon, input, notice, fields, values, assign}) => {
	const {__, sprintf} = wp.i18n;
	const panel = el('div', 'ta-library');
	const choose = input('file', __('选择本地头像', 'tenkinoko'));
	choose.multiple = true;
	choose.accept = 'image/jpeg,image/png,image/webp,image/avif';
	choose.hidden = true;
	const drop = el('div', 'ta-drop');
	const info = el('div');
	info.append(el('strong', '', __('拖入图片或批量上传', 'tenkinoko')), el('p', '', __('JPG、PNG、WebP、AVIF · 每张最多 10 MB', 'tenkinoko')));
	const send = button(__('上传头像', 'tenkinoko'), () => select(), 'upload', 'ts-primary');
	drop.append(info, send);
	const counts = el('div', 'ta-counts'), wall = el('div', 'ta-wall'), feedback = el('p', 'ta-feedback');
	feedback.setAttribute('role','status');
	panel.append(choose, drop, feedback, counts, wall, el('p', 'ta-foot', __('头像库操作即时生效。更改默认头像或分配规则后，请保存设置。', 'tenkinoko')));
	const popup = el('dialog', 'ta-dialog');
	root.append(popup);
	const slots = ['avatar_default','avatar_owner','avatar_author'];
	let target, current = 1, busy = false, generation = 0, cleanup;
	function note(message = '', error = false) {
		feedback.textContent = message;
		feedback.classList.toggle('ta-error',error);
	}
	function modal(title) {
		const head = el('div','ta-head');
		head.append(el('h3','',title),button(__('关闭','tenkinoko'),()=>popup.close(),'no-alt','ts-plain',true));
		popup.replaceChildren(head);
		popup.setAttribute('aria-label',title);
		if (!popup.open) popup.showModal();
	}
	popup.addEventListener('cancel',e=>{if(busy)e.preventDefault();});
	popup.addEventListener('close',()=>{cleanup?.(); cleanup=null; popup.replaceChildren();});
	async function request(op, args={}) {
		const form = new FormData();
		for (const [key,val] of Object.entries({action:'tenkinoko_avatars',nonce:tkStudio.avatarNonce,op,...args})) form.set(key,val);
		const res = await fetch(ajaxurl,{method:'POST',body:form,credentials:'same-origin'});
		const result = await res.json();
		if (!result.success) throw Error(result.data || __('请重新登录后再试。','tenkinoko'));
		return result.data;
	}
	function image(item, size=72) {
		const img = el('img','ta-portrait');
		img.width=img.height=size;
		img.alt=item.name;
		img.decoding='async';
		img.loading='lazy';
		if(item.url) img.src=item.url;
		return img;
	}
	function paginate(box, data, visit) {
		if (data.pages < 2) return;
		const bar = el('div','ta-pages');
		const back=button(__('上一页','tenkinoko'),()=>visit(data.page-1),'arrow-left-alt2','',true);
		const next=button(__('下一页','tenkinoko'),()=>visit(data.page+1),'arrow-right-alt2','',true);
		back.disabled=data.page<=1;
		next.disabled=data.page>=data.pages;
		bar.append(back, el('span','',data.page+' / '+data.pages),next);
		box.append(bar);
	}
	function render(data) {
		current=data.page;
		counts.replaceChildren(el('strong','',sprintf(__('共 %d 张','tenkinoko'),data.total)),el('span','',sprintf(__('已启用 %d 张','tenkinoko'),data.active)));
		const grid = el('div','ta-grid');
		wall.replaceChildren(grid);
		if(!data.total) wall.append(el('p','ta-empty',__('暂时没有上传的头像，将使用内置默认头像。','tenkinoko')));
		for(const item of data.items) {
			const tile = el('div','ta-item');
			tile.dataset.id=item.id;
			const view=button(item.name,()=>details(item),'','ta-view');
			view.prepend(image(item));
			view.title=__('预览与管理','tenkinoko')+' · '+item.name;
			const menu=button(__('管理','tenkinoko')+' · '+item.name,()=>details(item),'ellipsis','ta-more',true);
			const toggle=button(item.enabled?__('已启用','tenkinoko'):__('已停用','tenkinoko'),()=>change(item,item.enabled?'disable':'enable'),'','ta-toggle');
			toggle.setAttribute('role','switch');
			toggle.setAttribute('aria-checked',item.enabled);
			toggle.setAttribute('aria-label',item.name+' · '+__('启用','tenkinoko'));
			if(item.slots.length) {
				toggle.disabled=true;
				toggle.title=__('请先更换默认或专属头像并保存设置。','tenkinoko');
			}
			tile.append(view,menu,toggle);
			if(item.slots.length) tile.append(el('span','ta-tag',fields[item.slots[0]].label.replace('本地头像','').replace('头像','')));
			grid.append(tile);
		}
		paginate(wall,data,p=>load(p));
	}
	async function load(page=1) {
		if(busy)return;
		const turn=++generation;
		try {
			let result;
			do {
				result=await request('list',{page});
				if(turn!==generation)return;
				if(result.preparing) note(__('正在保留原有评论和用户头像…','tenkinoko'));
			} while(result.preparing && panel.isConnected);
			if (!result.preparing) {render(result);note();}
		} catch(e){note(e.message,true);}
	}
	function lock(state) {
		busy=state;
		panel.inert=popup.inert=state;
		if(state)generation++;
	}
	async function change(item,op) {
		const used=slots.some(key=>values()[key]===item.id);
		if(op!=='enable' && (used||item.slots.length)) {
			const msg=__('请先在「分配与默认头像」中更换这张头像并保存设置。','tenkinoko');
			if(popup.open) popup.close();
			note(msg,true);return;
		}
		if(op==='delete' && !confirm(__('永久删除这张头像和对应的附件？此操作无法撤销。','tenkinoko')))return;
		lock(true);
		try {
			const data=await request(op,{id:item.id,page:current});
			popup.close();
			render(data);
			note(op==='delete'?__('头像已删除。','tenkinoko'):op==='enable'?__('已启用，可分配给新身份。','tenkinoko'):__('已停用。已有用户和匿名访客再次评论时仍使用这张头像。','tenkinoko'));
		} catch(e){popup.close();note(e.message,true);}
		finally{lock(false);}
	}
	function details(item) {
		modal(__('管理头像','tenkinoko'));
		const card=el('div','ta-detail');
		card.append(image(item,144),el('strong','',item.name));
		const refs=sprintf(__('%1$d 条评论 · %2$d 位用户 · %3$d 个匿名身份','tenkinoko'),item.comments,item.users,item.guests);
		card.append(el('p','',[refs,...item.slots.map(key=>fields[key].label)].join(' · ')));
		const used=!!(item.comments||item.users||item.guests||item.slots.length);
		if(used)card.append(el('p','',__('这张头像正在使用，不能删除。替换后保留历史头像。','tenkinoko')));
		if(item.slots.length)card.append(el('p','',__('请先更换默认或专属头像并保存设置，再停用原图。','tenkinoko')));
		const actions=el('div','ta-actions');
		const del=button(__('删除','tenkinoko'),()=>change(item,'delete'),'trash','ta-delete');
		del.disabled=used;
		const toggle=button(item.enabled?__('停用','tenkinoko'):__('启用','tenkinoko'),()=>change(item,item.enabled?'disable':'enable'));
		toggle.disabled=!!item.slots.length;
		actions.append(del,toggle,button(__('替换图片','tenkinoko'),()=>select(item),'update','ts-primary'));
		popup.append(card,actions);
	}
	async function pick(key,page=1) {
		modal(fields[key].label);
		const grid=el('div','ta-grid');
		popup.append(grid);
		try {
			const data=await request('list',{picker:1,page});
			if(!grid.isConnected)return;
			if(!data.items?.length)grid.replaceWith(el('p','',__('请先在头像库中上传或启用头像。','tenkinoko')));
			for(const item of data.items||[]) {
				const tile=button(item.name,()=>{assign(item,[key]);popup.close();},'','ta-view');
				tile.prepend(image(item));
				tile.setAttribute('aria-pressed',values()[key]===item.id);
				grid.append(tile);
			}
			paginate(popup,data,p=>pick(key,p));
		} catch(e){grid.replaceWith(el('p','ta-error',e.message));}
	}
	function select(item=null) {
		target=item;
		choose.multiple=!item;
		choose.value='';
		choose.click();
	}
	choose.onchange=()=>prepare([...choose.files],target);
	for(const type of ['dragover','dragleave','drop'])drop.addEventListener(type,e=>{
		e.preventDefault();
		drop.classList.toggle('ta-over',type==='dragover');
		if(type==='drop'&&!busy)prepare([...e.dataTransfer.files],null);
	});

	// Keep only crop coordinates in the queue. Decode originals one at a time.
	function prepare(files,old) {
		if(!files.length)return;
		if(files.length>24 || files.some(f=>!/^image\/(jpeg|png|webp|avif)$/.test(f.type)||!f.size||f.size>10*1024*1024)) {
			popup.close();
			note(__('一次最多选择 24 张 JPG、PNG、WebP 或 AVIF，每张不超过 10 MB。','tenkinoko'),true);return;
		}
		const queue=files.map(file=>({file,url:URL.createObjectURL(file),zoom:1,x:0,y:0}));
		cleanup=()=>{for(const row of queue)URL.revokeObjectURL(row.url);};
		modal(old?__('替换头像','tenkinoko'):__('裁切预览','tenkinoko'));
		const strip=el('div','ta-strip'), crop=el('div','ta-crop'), canvas=el('canvas'), slider=input('range',__('缩放','tenkinoko'));
		const message=el('p','ta-feedback'), status=el('p','ta-progress'), tools=el('div','ta-zoom'), actions=el('div','ta-actions');
		message.setAttribute('role','status');
		canvas.width=canvas.height=256;
		canvas.tabIndex=0;
		canvas.setAttribute('aria-label',__('拖动图片或使用方向键调整位置','tenkinoko'));
		crop.append(canvas);
		const ctx=canvas.getContext('2d');
		Object.assign(slider,{min:1,max:4,step:.01,value:1});
		let row, photo, drag, serial=0;
		const upload=button(old?__('确认替换','tenkinoko'):sprintf(__('上传 %d 张','tenkinoko'),files.length),commit,'upload','ts-primary');
		const reset=button(__('居中','tenkinoko'),()=>{row.x=row.y=0;row.zoom=1;slider.value=1;draw();},'image-rotate','ts-plain');
		tools.append(icon('minus'),slider,icon('plus-alt2'),reset);
		actions.append(button(__('取消','tenkinoko'),()=>popup.close()),upload);
		popup.append(strip,crop,tools,status,message,actions);
		const help=old ? (old.slots.length?__('新图片将加入设置草稿，保存后切换。原图保留在库中。','tenkinoko'):__('替换后原图会停用，已有引用不变。','tenkinoko')) : __('拖动调整位置，未调整的图片将自动居中裁切。','tenkinoko');
		status.textContent=help;
		for(const entry of queue) {
			const btn=button(entry.file.name,()=>show(entry),'','ta-mini',true);
			btn.append(image({url:entry.url,name:entry.file.name},42));
			entry.btn=btn;strip.append(btn);
		}
		strip.hidden=files.length===1;
		function draw() {
			if(!photo)return;
			const scale=256/Math.min(photo.naturalWidth,photo.naturalHeight)*row.zoom;
			const w=photo.naturalWidth*scale,h=photo.naturalHeight*scale;
			const bound=(offset,size)=>Math.max((256-size)/2,Math.min((size-256)/2,offset));
			row.x=bound(row.x,w);row.y=bound(row.y,h);
			ctx.clearRect(0,0,256,256);
			ctx.imageSmoothingQuality='high';
			ctx.drawImage(photo,(256-w)/2+row.x,(256-h)/2+row.y,w,h);
		}
		async function show(entry) {
			const seq=++serial;
			row=entry;photo=null;slider.value=row.zoom;
			message.textContent=row.file.name;
			message.classList.remove('ta-error');
			upload.disabled=true;
			for(const q of queue)q.btn.setAttribute('aria-pressed',q===row);
			const img=new Image();
			img.src=row.url;
			try {
				await img.decode();
				if(seq!==serial)return;
				if(img.naturalWidth*img.naturalHeight>40000000)throw Error();
				photo=img;draw();upload.disabled=false;
			} catch {
				if(seq!==serial)return;
				ctx.clearRect(0,0,256,256);
				message.classList.add('ta-error');
				message.textContent=__('图片无法解码或超过 4000 万像素。','tenkinoko');
				if(queue.length>1)upload.disabled=false;
			}
		}
		canvas.onpointerdown=e=>{canvas.setPointerCapture(e.pointerId);drag=[e.clientX,e.clientY];};
		canvas.onlostpointercapture=()=>{drag=null;};
		canvas.onpointermove=e=>{
			if(!drag)return;
			const unit=256/canvas.getBoundingClientRect().width;
			row.x+=(e.clientX-drag[0])*unit;row.y+=(e.clientY-drag[1])*unit;
			drag=[e.clientX,e.clientY];draw();
		};
		canvas.onkeydown=e=>{
			const delta={ArrowLeft:[-4,0],ArrowRight:[4,0],ArrowUp:[0,-4],ArrowDown:[0,4]}[e.key];
			if(delta){e.preventDefault();row.x+=delta[0];row.y+=delta[1];draw();}
		};
		slider.oninput=()=>{row.zoom=Number(slider.value);draw();};
		async function commit() {
			lock(true);
			const errors=[];
			let assigned=false;
			try {
				for(const [i,entry] of queue.entries()) {
					status.textContent=sprintf(__('正在上传 %1$d / %2$d','tenkinoko'),i+1,queue.length);
					try {
						await show(entry);
						if(!photo)throw Error(message.textContent);
						const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
						if(!blob) throw Error(__('无法裁切图片。','tenkinoko'));
						const portrait=new File([blob],entry.file.name.replace(/\.[^.]*$/,'')+'.png',{type:'image/png'});
						const result=await request(old?'replace':'upload',{portrait,id:old?.id||0});
						if(result.preparing)throw Error(__('正在整理历史记录，请稍后再试。','tenkinoko'));
						if(old) {
							const roles=slots.filter(key=>values()[key]===old.id);
							const item=result.items.find(it=>it.id===result.replacement);
							if(roles.length&&item){assign(item,roles);assigned=true;}
						}
					} catch(e){errors.push(entry.file.name+' · '+e.message);}
				}
				if(errors.length===queue.length) {
					status.textContent=help;
					message.textContent=errors.join(' / '); message.classList.add('ta-error');return;
				}
				popup.close();
				render(await request('list',{page:1}));
				const done=assigned?__('替换已加入草稿，请保存设置。','tenkinoko'):sprintf(__('已上传 %d 张。','tenkinoko'),queue.length-errors.length);
				note(done+errors.join(' / '),!!errors.length);
			} catch(e){note(e.message,true);}
			finally{lock(false);}
		}
		show(queue[0]);
	}
	return {panel,load,pick};
};
