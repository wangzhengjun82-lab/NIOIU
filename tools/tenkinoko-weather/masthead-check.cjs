// Local Edge/Chromium regression. Use a post with a guest comment form and threaded replies.
// Only the isolated browser profile is changed. No comment is sent.
const {chromium} = require('playwright-core');
const particles = process.env.TK_INNER_PARTICLES === '1';
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const paths = {news:'news/', post:process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/'};
const key = 'tenkinoko:weather:' + site;

async function open(browser, scene, mode, blocked) {
	const storageState = {cookies:[], origins:[{origin:new URL(site).origin,
		localStorage:[{name:key,value:JSON.stringify({value:mode,expires:Date.now()+3600000})}]}]};
	const page = await browser.newPage({storageState, viewport:{width:1280,height:800}, reducedMotion:'no-preference'});
	page.setDefaultTimeout(6000);
	const errors = [];
	page.on('pageerror', e=>errors.push(e.message));
	await page.addInitScript(()=>{
		window.weatherDraws = 0;
		const clear = CanvasRenderingContext2D.prototype.clearRect;
		CanvasRenderingContext2D.prototype.clearRect = function(...args) {
			if (this.canvas.isConnected) weatherDraws++;
			return clear.apply(this,args);
		};
	});
	if (blocked) await page.route('**/*', blocked);
	await page.goto(site + paths[scene]);
	await painted(page,mode);
	return {page,errors};
}
const choose = (p,mode)=>p.evaluate(m=>tenkinokoWeather.choose(m),mode);
const painted = (p,mode)=>p.waitForFunction(m=>document.documentElement.dataset.masthead===m &&
	document.querySelector('.tk-sky-fade')?.hidden,mode).then(h=>h.dispose());
const draws = p=>p.evaluate(()=>weatherDraws);
async function checkLayer(p) {
	if (particles) return (await p.waitForFunction(n=>weatherDraws>n+2, await draws(p))).dispose();
	assert.equal(await draws(p),0);
	assert.equal(await p.locator('.tk-post-sky canvas,.tk-news-sky canvas').count(),0);
	assert.equal(await p.evaluate(()=>performance.getEntriesByType('resource').some(r=>/\/weather(?:-particles)?\.m?js\b/.test(r.name))),false);
}
const online = p=>p.evaluate(()=>window.dispatchEvent(new Event('online')));

async function comments(browser) {
	const {page,errors} = await open(browser,'post','sunny');
	const cdp = await page.context().newCDPSession(page);
	const {result:form} = await cdp.send('Runtime.evaluate',{expression:'document.querySelector("form.tk-comment-form")'});
	assert(form.objectId,'Use a post with comments open');
	await page.evaluate(()=>{
		const layer = document.querySelector('.tk-post-sky');
		window.addedLayers = 0;
		new MutationObserver(records=>{
			for(const r of records) addedLayers+=r.addedNodes.length;
		}).observe(layer,{childList:true,subtree:true});
	});
	const samples = [];
	async function sample(cycle) {
		await cdp.send('HeapProfiler.collectGarbage');
		const {nodes,jsEventListeners} = await cdp.send('Memory.getDOMCounters');
		const {listeners} = await cdp.send('DOMDebugger.getEventListeners',{objectId:form.objectId});
		const keydown = listeners.filter(l=>l.type==='keydown').length;
		const {usedSize} = await cdp.send('Runtime.getHeapUsage');
		samples.push({cycle,nodes,jsEventListeners,keydown,usedSize});
		assert.equal(keydown,1);
	}
	await sample(0);
	for (let i=1;i<=120;i++) {
		const mode = ['rainy','cloudy','snowy','sunny'][(i-1)%4];
		await choose(page,mode);
		await painted(page,mode);
		if (i===1 || i===3) await checkLayer(page);
		if (i%20===0) await sample(i);
	}
	assert.equal(await page.evaluate(()=>addedLayers),0);
	assert.equal(samples.at(-1).jsEventListeners,samples[1].jsEventListeners);
	assert.equal(samples.at(-1).nodes,samples[1].nodes);
	assert.equal(await page.locator('.tk-post-sky canvas').count(),Number(particles));
	// Trigger the shortcut from the textarea, without submitting anything.
	const activations = await page.evaluate(()=>{
		const form = document.querySelector('form.tk-comment-form');
		const submit = form.querySelector('[type="submit"]');
		let calls = 0;
		const original = submit.click;
		submit.click = ()=>calls++;
		try {
			form.querySelector('textarea').dispatchEvent(new KeyboardEvent('keydown',{ctrlKey:true,key:'Enter',keyCode:13,bubbles:true,cancelable:true}));
		} finally { submit.click = original; }
		return calls;
	});
	assert.equal(activations,1);
	assert.deepEqual(errors,[]);
	console.log('PASS post: 120 transitions, no new children, one shortcut activation', JSON.stringify(samples));
	await page.close();
}

async function failures(browser, scene) {
	const image = scene==='post' ? /post-clouds(-small)?\.webp/ : /news-sunlight(-small)?\.webp/;
	let attempts = 0, fail = true;
	const {page,errors} = await open(browser,scene,'snowy',route=>{
		if (!image.test(route.request().url())) return route.continue();
		attempts++;
		return fail ? route.abort() : route.continue();
	});
	await checkLayer(page);
	const outage = async ()=>{
		const count = attempts;
		await choose(page,'sunny');
		await page.waitForTimeout(500);
		assert.equal(attempts,count+2);
		assert.deepEqual(await page.evaluate(()=>[document.documentElement.dataset.weather,
			document.documentElement.dataset.masthead, tenkinokoWeather.choice]), ['sunny','snowy','sunny']);
		assert.equal(await page.locator('canvas:visible').count(),0);
		const n = await draws(page);
		await page.waitForTimeout(650);
		assert.equal(await draws(page),n);
	};
	// A failed recovery must not spin on subsequent refresh or online events.
	await outage();
	await online(page);
	await page.waitForTimeout(450);
	assert.equal(attempts,4);
	await page.evaluate(()=>{
		for(let i=0;i<6;i++) { tenkinokoWeather.refresh(); window.dispatchEvent(new Event('online')); }
	});
	await page.waitForTimeout(350);
	assert.equal(attempts,4);
	await choose(page,'snowy');
	await checkLayer(page);
	// An earlier failed selection must not win after the visitor changes their mind.
	await outage();
	await choose(page,'cloudy');
	await painted(page,'cloudy');
	await online(page);
	await page.waitForTimeout(400);
	assert.equal(attempts,6);
	await choose(page,'snowy');
	await painted(page,'snowy');
	await checkLayer(page);
	await outage();
	fail = false;
	await online(page);
	await painted(page,'sunny');
	assert.equal(attempts,9);
	assert.equal(await page.locator('canvas:visible').count(),0);
	await page.evaluate(()=>{
		for (const mode of ['rainy','sunny','snowy','cloudy','rainy']) tenkinokoWeather.choose(mode);
	});
	await painted(page,'rainy');
	await checkLayer(page);
	assert.equal(await page.locator('canvas').count(),Number(particles));
	assert.deepEqual(errors,[]);
	console.log('PASS '+scene+': double failure, draw suspension, retry bound, supersession, recovery and rapid changes');
	await page.close();
}

(async()=>{
	const browser = await chromium.launch({executablePath:process.env.TK_BROWSER});
	try {
		for (const scene of ['news','post']) await failures(browser,scene);
		await comments(browser);
	} finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1});
