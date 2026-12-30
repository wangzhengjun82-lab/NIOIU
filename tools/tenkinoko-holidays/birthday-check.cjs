// Local fixture: public solar birthday 03-08, default cake and star settings,
// Christmas and Spring Festival enabled, manual weather allowed.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const paths = {home:'', news:'news/', post:process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/'};
const start = Date.parse('2027-03-08T00:00:00+08:00'), end = start + 86400000;
async function check(browser, scene) {
	const p = await browser.newPage({timezoneId:'America/Los_Angeles',viewport:{width:1280,height:800}});
	const errors = [];
	p.setDefaultTimeout(9500);
	p.on('pageerror', err => errors.push(err.message));
	await p.addInitScript(({site,start,end}) => {
		localStorage.setItem('tenkinoko:weather:' + site, JSON.stringify({value:'rainy',expires:end+86400000}));
		window.jump = (t,tick=false) => {
			const at = performance.now();
			Date.now = () => t + (tick ? performance.now() - at : 0);
			window.tenkinokoWeather?.refresh?.();
		};
		jump(start-30000);
		const draw = CanvasRenderingContext2D.prototype.drawImage;
		window.stars = 0;
		CanvasRenderingContext2D.prototype.drawImage = function(source,...args) {
			if (this.canvas.isConnected && source.width===192 && source.height===64) window.stars++;
			return draw.call(this,source,...args);
		};
	},{site,start,end});
	await p.goto(site+paths[scene]);
	const jump = (t,tick=false) => p.evaluate(([t,tick])=>jump(t,tick),[t,tick]);
	const state = mode => p.waitForFunction(({mode,scene})=>{
		const root = document.documentElement;
		const image = scene==='home' ? document.querySelector('picture:last-of-type img')?.currentSrc : root.style.getPropertyValue('--masthead-image');
		return image && (root.dataset.holiday || root.dataset.weather)===mode &&
			(mode!=='birthday' || !root.hasAttribute('data-weather')) && image.includes('/birthday/')===(mode==='birthday');
	},{mode,scene});
	const draws = () => p.evaluate(()=>window.stars);
	const resources = () => p.evaluate(()=>performance.getEntriesByType('resource').filter(e=>e.name.includes('birthday')).map(e=>e.name));
	const content = () => p.evaluate(()=>[document.querySelector('.tk-prose')?.innerText, document.querySelector('.tk-reading-cover img')?.currentSrc, localStorage.getItem(tenkinokoWeather.key)]);
	await state('rainy');
	const original = await content();
	assert.deepEqual(await resources(),[]);
	await jump(start-180,true);
	await state('birthday');
	await p.waitForTimeout(1100);
	assert.equal((await resources()).filter(url=>url.includes('birthday-stars')).length,scene==='home'?1:0);
	assert.equal((await draws())>0,scene==='home');
	assert.equal(await p.evaluate(()=>document.body.classList.contains('is-raining')),false);
	assert.deepEqual(await content(),original);
	if (scene==='home') {
		assert.equal(await p.locator('.sky-copy h1').innerText(),'此刻，\n生日快乐。');
		assert(!await p.locator('.weather-switch').isVisible());
		await p.emulateMedia({reducedMotion:'reduce'});
		await p.waitForFunction(()=>document.querySelector('.weather canvas')?.width<=1);
		const quiet = await draws();
		await p.waitForTimeout(260);
		assert.equal(await draws(),quiet);
		await p.emulateMedia({reducedMotion:'no-preference'});
		await p.waitForFunction(n=>window.stars>n,quiet);
	}
	await jump(end-180,true);
	await state('rainy');
	await p.waitForTimeout(1060);
	const stopped = await draws();
	await p.waitForTimeout(200);
	assert.equal(await draws(),stopped);
	assert.deepEqual(await content(),original);
	assert.equal(await p.locator('link[rel=stylesheet][href*="birthday.css"]').count(),0);
	assert.equal(await p.evaluate(()=>[...document.documentElement.style].some(k=>k.startsWith('--holiday-'))),false);
	for (const [time,expected] of [['2027-02-06','spring'],['2027-03-08','birthday'],['2026-12-25','christmas']]) {
		await jump(Date.parse(time+'T10:00:00+08:00'));
		await state(expected);
		await p.waitForTimeout(1100);
		assert.equal(await p.locator('canvas').count(),scene === 'home' ? 1 : 0);
	}
	await p.evaluate(t=>{ for(let i=0;i<10;i++) jump(t+(i%2)*86400000); },start);
	await state('rainy');
	await p.waitForTimeout(1100);
	assert.deepEqual(await content(),original);
	assert.equal(await p.locator('canvas').count(),scene === 'home' ? 1 : 0);
	assert.deepEqual(errors,[]);
	await p.close();
	console.log('PASS',scene,'Beijing birthday boundaries, stars isolated, weather, content and holiday transitions');
}
(async()=>{
	const browser=await chromium.launch({executablePath:process.env.TK_BROWSER});
	try { for(const scene in paths) await check(browser,scene); }
	finally { await browser.close(); }
})().catch(e=>{ console.error(e); process.exitCode=1; });
