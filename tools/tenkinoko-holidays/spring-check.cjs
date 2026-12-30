// Run on a local copy with both holidays and weather selection enabled, default dates and quotes.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const pages = {home:'', news:'news/', post:process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/'};
const start = Date.parse('2027-02-06T00:00:00+08:00');
const end = start + 15 * 86400000;
const christmas = Date.parse('2026-12-24T00:00:00+08:00');
const key = 'tenkinoko:weather:' + site;

async function check(browser, scene, value) {
	const p = await browser.newPage({timezoneId:'America/Los_Angeles', viewport:{width:1280,height:800}});
	const errors = [];
	p.on('pageerror', e => errors.push(e.message));
	p.setDefaultTimeout(8000);
	const pref = JSON.stringify({value,expires:end + 86400000});
	await p.addInitScript(({key,pref,start}) => {
		localStorage.setItem(key, pref);
		const draw = CanvasRenderingContext2D.prototype.drawImage;
		window.packetDraws = 0;
		CanvasRenderingContext2D.prototype.drawImage = function(source, ...args) {
			if (this.canvas.isConnected && source.width === 128 && source.height === 92) window.packetDraws++;
			return draw.call(this, source, ...args);
		};
		window.jump = (target, run) => {
			const epoch = performance.now();
			Date.now = () => target + (run ? performance.now() - epoch : 0);
			window.tenkinokoWeather?.refresh?.();
		};
		jump(start - 30000);
	}, {key,pref,start});
	await p.goto(site + pages[scene]);
	const jump = (time,run=false) => p.evaluate(([t,r]) => jump(t,r), [time,run]);
	const state = (id, mode) => p.waitForFunction(({id,mode,scene}) => {
		const root = document.documentElement;
		const url = scene === 'home' ? document.querySelector('picture:last-of-type img')?.currentSrc : root.style.getPropertyValue('--masthead-image');
		return url && (root.dataset.holiday || '') === id && root.dataset.weather === mode &&
			(scene === 'home' || root.dataset.masthead === (mode ?? id)) &&
			(id ? url.includes('/holidays/' + id + '/') : !url.includes('/holidays/'));
	}, {id,mode,scene});
	const snapshot = () => p.evaluate(() => ({
		title:document.querySelector('.sky-copy h1')?.innerText,
		hidden:document.querySelector('.weather-switch')?.hidden,
		color:getComputedStyle(document.body).getPropertyValue('--tk-blue'),
		article:document.querySelector('.tk-prose')?.innerText,
		featured:document.querySelector('.tk-reading-cover img')?.currentSrc,
		comments:document.querySelectorAll('.comment').length,
		links:Array.from(document.querySelectorAll('.tk-entry a'), a=>a.href)
	}));
	await state('',value);
	const ordinary = await snapshot();
	assert.equal(await p.evaluate(() => performance.getEntriesByType('resource').some(e => /spring\.css|spring-packets|christmas|holidays\//.test(e.name))), false);
	await jump(start - 190,true); // Real timer, same cached HTML.
	await state('spring');
	await p.waitForTimeout(1080);
	assert.equal(await p.evaluate(()=>document.body.classList.contains('is-raining')),false);
	assert.equal(await p.evaluate(()=>Object.hasOwn(tenkinokoWeather.paintedHoliday,'weather')),false);
	assert.equal(await p.evaluate(k=>localStorage.getItem(k),key),pref);
	const live = () => p.locator('canvas').evaluateAll(list=>list.filter(el=>el.width>1).length);
	const packetRequests = () => p.evaluate(() => performance.getEntriesByType('resource').filter(e=>e.name.includes('spring-packets.mjs')).length);
	assert.equal(await live(),scene === 'home' ? 1 : 0);
	assert.equal(await packetRequests(),scene === 'home' ? 1 : 0);
	if (scene === 'home') {
		assert(await p.evaluate(()=>window.packetDraws>0));
		assert.equal((await snapshot()).title, '此刻，\n新年快乐。');
		assert((await snapshot()).hidden);
		await p.emulateMedia({reducedMotion:'reduce'});
		await p.waitForFunction(()=>document.querySelector('canvas')?.width<=1);
		assert.equal(await live(),0);
		await p.emulateMedia({reducedMotion:'no-preference'});
		await p.waitForFunction(()=>document.querySelector('canvas')?.width>1);
	}
	await jump(end - 1);
	await state('spring');
	await jump(end - 170,true);
	await state('',value);
	await p.waitForTimeout(1080);
	const stopped = await p.evaluate(()=>window.packetDraws);
	assert.equal(await live(),scene === 'home' && ['rainy','snowy'].includes(value) ? 1 : 0);
	assert.deepEqual(await snapshot(),ordinary);
	await p.emulateMedia({reducedMotion:'reduce'});
	await jump(christmas);
	await state('christmas','snowy');
	await jump(start);
	await state('spring');
	assert.equal(await p.locator('link[rel="stylesheet"][href*="christmas"]').count(),0);
	assert.equal(await p.evaluate(()=>document.documentElement.style.getPropertyValue('--holiday-pine')),'');
	assert.equal(await p.locator('.tk-lights-enter').count(),0);
	await p.evaluate(([x,s,e]) => {
		for (let i=0; i<6; i++) for (const t of [x,s,e]) window.jump(t);
	},[christmas,start,end]);
	await state('',value);
	await p.emulateMedia({reducedMotion:'no-preference'});
	await p.waitForTimeout(1050);
	assert.deepEqual(await snapshot(),ordinary);
	assert.equal(await p.evaluate(k=>localStorage.getItem(k),key),pref);
	assert.equal(await p.locator('link[rel="stylesheet"]:is([href*="spring.css"],[href*="christmas.css"])').count(),0);
	assert.equal(await p.evaluate(()=>[...document.documentElement.style].some(n=>n.startsWith('--holiday-'))),false);
	assert((await p.locator('canvas').count())<=1);
	assert.equal(await p.evaluate(()=>window.packetDraws),stopped);
	assert.equal(await packetRequests(),scene === 'home' ? 1 : 0);
	if (scene==='home') assert.equal(await p.locator('picture').count(),1);
	assert.deepEqual(errors,[]);
	await p.close();
	console.log('PASS',scene,value,'Beijing start/end, rapid changes, preserved preference, content and style');
}

(async()=>{
	const browser = await chromium.launch({executablePath:process.env.TK_BROWSER});
	try {
		for (const scene in pages) await check(browser,scene,'rainy');
		for (const mode of ['sunny','cloudy','snowy']) await check(browser,'home',mode);
	} finally { await browser.close(); }
})().catch(e=>{console.error(e); process.exitCode=1;});
