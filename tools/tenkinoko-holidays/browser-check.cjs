// Run against an isolated WordPress copy with the two Studio switches enabled
// and the default Christmas dates. No writes to WordPress. Uses the site's test post.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const pages = {home:'', news:'news/', post:process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/'};
const key = 'tenkinoko:weather:' + site;
const day = 86400000;
const start = Date.parse('2026-12-24T00:00:00+08:00');
const end = start + 2 * day;

async function check(browser, scene, manual) {
	const page = await browser.newPage({viewport:{width:1280,height:800},timezoneId:'America/Los_Angeles'});
	const errors = [];
	page.setDefaultTimeout(6500);
	page.on('pageerror', err => errors.push(err.message));
	const preference = JSON.stringify({value:manual, expires:end + day});
	await page.addInitScript(({key, preference, start}) => {
		localStorage.setItem(key, preference);
		// Observe the atlas actually drawn to the existing canvas, including
		// snow-to-snow changes where the weather name does not change.
		const draw = CanvasRenderingContext2D.prototype.drawImage;
		CanvasRenderingContext2D.prototype.drawImage = function(source, ...args) {
			if (this.canvas.isConnected && source.width === 128) window.snowAtlas = source;
			return draw.call(this, source, ...args);
		};
		// Hold for first-paint checks, then run across midnight with the actual timer.
		window.jump = (time, run) => {
			const epoch = performance.now();
			Date.now = () => time + (run ? performance.now() - epoch : 0);
			window.tenkinokoWeather?.refresh?.();
		};
		jump(start - 1);
	}, {key, preference, start});
	await page.goto(site + pages[scene]);
	const state = (holiday, weather) => page.waitForFunction(({holiday,weather,scene}) => {
		const root = document.documentElement;
		const image = scene === 'home' ? document.querySelector('picture:last-of-type img')?.currentSrc : root.style.getPropertyValue('--masthead-image');
		return image && image.includes('/holidays/') === holiday && root.dataset.weather === weather &&
			(root.dataset.holiday === 'christmas') === holiday && (scene === 'home' || root.dataset.masthead === weather);
	}, {holiday,weather,scene});
	const jump = (time, run = false) => page.evaluate(([t,r]) => window.jump(t,r), [time,run]);
	await state(false,manual);
	const initial = () => page.evaluate(() => ({
		quote:document.querySelector('.sky-copy h1')?.innerText,
		button:document.querySelector('.weather-switch')?.hidden,
		color:getComputedStyle(document.body).getPropertyValue('--tk-blue'),
		hero:getComputedStyle(document.querySelector('.sky-enter') || document.body).backgroundColor,
		article:document.querySelector('.tk-prose')?.innerText,
		cover:document.querySelector('.tk-reading-cover img')?.currentSrc,
		cards:document.querySelectorAll('.tk-entry').length,
		comments:document.querySelectorAll('.comment').length
	}));
	const ordinary = await initial();
	if (scene === 'home' && manual === 'snowy') {
		await page.waitForFunction(() => !!window.snowAtlas);
		await page.evaluate(() => { window.ordinaryAtlas = window.snowAtlas; });
	}
	assert.equal(await page.evaluate(() => performance.getEntriesByType('resource').some(e=>/christmas|holidays/.test(e.name))), false);
	await jump(start - 220,true);
	await state(true,'snowy');
	if (scene === 'home') await page.waitForFunction(()=>document.querySelector('canvas')?.width>1);
	await page.waitForTimeout(1050); // Allow the native crossfade and button transition to finish.
	for (const t of [start, start+12*3600000, end-1]) {
		await jump(t);
		await page.evaluate(() => tenkinokoWeather.choose('cloudy'));
		await state(true,'snowy');
	}
	assert.equal(await page.locator('canvas').count(),scene === 'home' ? 1 : 0);
	const snowRequests = () => page.evaluate(() => performance.getEntriesByType('resource').filter(e=>e.name.includes('christmas-snow.mjs')).length);
	assert.equal(await snowRequests(),scene==='home' ? 1 : 0);
	if (scene==='home' && manual==='snowy') {
		await page.waitForFunction(() => window.snowAtlas !== window.ordinaryAtlas);
	}
	assert.equal(await page.evaluate(k=>localStorage.getItem(k),key),preference);
	const festive = await initial();
	assert.notEqual(ordinary.color,festive.color);
	if (scene==='home') {
		assert.equal(festive.quote,'此刻，\n圣诞快乐。');
		assert.notEqual(ordinary.quote,festive.quote);
		assert.equal(festive.button,true);
		assert.notEqual(ordinary.hero,festive.hero);
		await page.evaluate(()=>{document.body.style.minHeight='300vh'});
	} else {
		// The NEWS paper color also changes when leaving the rainy palette.
		assert.deepEqual({...festive,color:ordinary.color,hero:ordinary.hero},ordinary);
	}
	await page.evaluate(()=>window.scrollTo({top:1200,behavior:'instant'}));
	if (scene === 'home') await page.waitForFunction(()=>document.querySelector('canvas').width<=1);
	await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
	if (scene === 'home') await page.waitForFunction(()=>document.querySelector('canvas').width>1);
	await page.emulateMedia({reducedMotion:'reduce'});
	if (scene === 'home') await page.waitForFunction(()=>document.querySelector('canvas').width<=1);
	await page.emulateMedia({reducedMotion:'no-preference'});
	if (scene === 'home') await page.waitForFunction(()=>document.querySelector('canvas').width>1);
	else assert.equal(await page.evaluate(()=>performance.getEntriesByType('resource').some(r=>r.name.includes('weather-particles'))),false);
	await jump(end-220,true);
	await state(false,manual);
	await page.waitForTimeout(1050);
	assert.deepEqual(await initial(),ordinary);
	if (scene==='home' && manual==='snowy') assert(await page.evaluate(() => window.snowAtlas === window.ordinaryAtlas));
	assert.equal(await page.locator('link[href*="christmas"]').count(),0);
	assert.equal(await page.evaluate(()=>document.documentElement.style.getPropertyValue('--holiday-gold')),'');
	for(let i=0;i<12;i++) await jump(i%2 ? end : start);
	await state(false,manual);
	await page.waitForTimeout(1200);
	assert.equal(await page.locator('canvas').count(),scene === 'home' ? 1 : 0);
	assert.equal(await page.evaluate(k=>localStorage.getItem(k),key),preference);
	assert.equal(await page.locator('link[href*="christmas"]').count(),0);
	assert.deepEqual(errors,[]);
	assert.equal(await snowRequests(),scene==='home' ? 1 : 0);
	if(scene==='home') {
		assert.equal(await page.locator('picture').count(),1);
		await page.locator('.weather-switch').click();
		await page.waitForFunction(m=>document.documentElement.dataset.weather!==m,manual);
	}
	await page.close();
	console.log('PASS',scene,manual,'Beijing start/end, retained content & preference, scroll, reduced motion, rapid changes');
}

(async()=>{
	const browser=await chromium.launch({executablePath:process.env.TK_BROWSER});
	try {
		for(const scene in pages) for(const manual of ['rainy','snowy']) await check(browser,scene,manual);
	} finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
