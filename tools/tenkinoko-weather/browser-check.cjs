// Local chromium acceptance test. Only the isolated context's storage and HTML are changed.
const assert = require('node:assert/strict');
const { chromium } = require('playwright-core');
const animates = id => id === 'home' || process.env.TK_INNER_PARTICLES === '1';
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const pages = {home:'', news:'news/', post:process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/'};

function monitor() {
	const stats = window.testStats = {callbacks:0, draws:0, pending:0, peak:0, timers:0, count:0, delay:0};
	const context = HTMLCanvasElement.prototype.getContext;
	stats.contexts = 0;
	HTMLCanvasElement.prototype.getContext = function(...args) {
		if (this.isConnected) stats.contexts++;
		return context.apply(this, args);
	};
	const frames = new Set(), timers = new Set();
	const raf = window.requestAnimationFrame, cancel = window.cancelAnimationFrame;
	const timeout = window.setTimeout, clear = window.clearTimeout;
	window.requestAnimationFrame = fn => {
		if (fn.name !== 'draw') return raf(fn);
		const id = raf(time => {
			frames.delete(id);
			stats.pending = frames.size;
			stats.callbacks++;
			fn(time);
		});
		frames.add(id);
		stats.pending = frames.size;
		stats.peak = Math.max(stats.peak, frames.size);
		return id;
	};
	window.cancelAnimationFrame = id => {
		frames.delete(id);
		stats.pending = frames.size;
		cancel(id);
	};
	window.setTimeout = (fn, delay, ...args) => {
		if (fn?.name !== 'queueFrame') return timeout(fn, delay, ...args);
		const id = timeout(() => {
			timers.delete(id);
			stats.timers = timers.size;
			fn();
		}, delay + stats.delay);
		timers.add(id);
		stats.timers = timers.size;
		return id;
	};
	window.clearTimeout = id => {
		timers.delete(id);
		stats.timers = timers.size;
		clear(id);
	};
	const ctx = CanvasRenderingContext2D.prototype;
	const wipe = ctx.clearRect, draw = ctx.drawImage;
	ctx.clearRect = function(...args) {
		if (this.canvas.isConnected) {
			stats.draws++;
			stats.count = 0;
		}
		return wipe.apply(this, args);
	};
	ctx.drawImage = function(...args) {
		if (this.canvas.isConnected) stats.count++;
		return draw.apply(this, args);
	};
}

async function run(browser) {
	const page = await browser.newPage({viewport:{width:1280, height:800}});
	const errors = [];
	page.on('pageerror', e => errors.push(e.message));
	page.setDefaultTimeout(8000);
	await page.addInitScript(monitor);
	const cdp = await page.context().newCDPSession(page);
	const stats = () => page.evaluate(() => ({...testStats, width:document.querySelector('canvas')?.width}));
	const running = async () => {
		const {draws} = await stats();
		await page.waitForFunction(n => testStats.draws > n+2, draws);
		assert.equal((await stats()).peak, 1);
		assert.equal(await page.locator('canvas').count(), 1);
	};
	const stopped = async () => {
		await page.waitForTimeout(180);
		const before = await stats();
		await page.waitForTimeout(650);
		const after = await stats();
		assert.equal(after.callbacks, before.callbacks);
		assert.equal(after.draws, before.draws);
		assert.equal(after.pending + after.timers, 0);
	};
	const scene = async (id, mode) => {
		await page.waitForFunction(([id, mode]) => {
			const d = document.documentElement.dataset;
			return window.tenkinokoWeather?.scene === id && d.weather === mode && (id === 'home' || d.masthead === mode);
		}, [id, mode]);
	};
	const choose = mode => page.evaluate(m => tenkinokoWeather.choose(m), mode);
	const goto = id => page.goto(site + pages[id]);
	const noModule = async () => {
		await page.waitForTimeout(450);
		// A post may reserve exactly one zero-sized element before comment-reply
		// starts observing body additions. It must have no drawing context.
		const reserved = await page.locator('.tk-post-sky > canvas[data-weather-canvas][hidden][width="0"][height="0"]').count();
		assert(reserved <= 1);
		assert.equal(await page.locator('canvas').count(), reserved);
		assert.equal((await stats()).contexts, 0);
		assert.equal((await stats()).draws, 0);
		assert.equal(await page.evaluate(() => performance.getEntriesByType('resource').filter(r => r.name.includes('weather-particles')).length), 0);
	};
	const wet = async id => {
		if (animates(id)) return running();
		await noModule();
		assert.equal(await page.locator('canvas').count(),0);
		assert.equal(await page.evaluate(()=>!!(tenkinokoWeather.particles || tenkinokoWeather.effects)),false);
	};
	await goto('home');
	const base = await page.evaluate(() => tenkinokoWeather.base);
	await choose(base); // A running schedule can differ from the site's default.
	for (const key of ['news','post']) {
		await goto(key);
		await scene(key, base);
	}
	for (const mode of ['sunny','cloudy']) {
		await choose(mode);
		for (const id in pages) {
			await goto(id);
			await scene(id, mode);
			await noModule();
		}
	}
	console.log('PASS fixed weather and static dry scenes');
	await goto('home');
	await page.locator('.weather-switch').click();
	await scene('home','snowy');
	await running();
	await page.locator('.sky-enter').click();
	await scene('news','snowy');
	await wet('news');
	await page.locator('.tk-entry h2 a').first().click();
	await scene('post','snowy');
	await wet('post');
	await page.goBack();
	await scene('news','snowy');
	await wet('news');
	console.log('PASS navigation, back and manual preference');

	for (const id in pages) {
		await goto(id);
		await wet(id);
		await choose('rainy');
		await scene(id,'rainy');
		await wet(id);
		if (id === 'home') await page.evaluate(() => {document.body.style.minHeight='300vh';});
		for (const width of [390, 1440]) {
			await page.setViewportSize({width, height:844});
			if (!animates(id)) {
				await page.evaluate(()=>scrollTo(0,innerHeight));
				await wet(id);
				await page.evaluate(()=>scrollTo(0,0));
				continue;
			}
			await running();
			const rect = await page.evaluate(() => {
				const canvas = document.querySelector('canvas');
				const bounds = canvas.getBoundingClientRect();
				const post = document.querySelector('.single-post .tk-site-head');
				const sky = post ? parseFloat(getComputedStyle(post, '::before').height) : canvas.parentElement.getBoundingClientRect().height;
				return {height:bounds.height, sky, bottom:bounds.bottom, width:bounds.width, pointer:getComputedStyle(canvas).pointerEvents};
			});
			assert.equal(rect.pointer, 'none');
			assert(Math.abs(rect.height - rect.sky) < 1 && rect.width <= width);
			await page.evaluate(y => scrollTo(0,y+1), rect.bottom);
			assert(await page.evaluate(() => document.querySelector('canvas').getBoundingClientRect().bottom <= 0));
			await stopped();
			assert.equal((await stats()).width, 1);
			await page.evaluate(() => scrollTo(0,0));
			await running();
		}
		await page.emulateMedia({reducedMotion:'reduce'});
		await stopped();
		await page.reload();
		await noModule();
		await page.emulateMedia({reducedMotion:'no-preference'});
		await wet(id);
		console.log('PASS bounds, offscreen and reduced motion', id);
	}

	await goto('home');
	await running();
	await page.waitForTimeout(1200);
	const full = await stats();
	await page.evaluate(() => {testStats.delay=85;});
	await page.waitForTimeout(3000);
	const reduced = await stats();
	assert(reduced.count < full.count && reduced.width < full.width);
	await page.evaluate(() => {testStats.delay=0;});
	console.log('PASS delayed frames reduce population and resolution', full, reduced);

	const memory = async () => {
		// A previous navigation can still have a detached document on the
		// first collection. Give the browser a turn to release those wrappers.
		await cdp.send('HeapProfiler.collectGarbage');
		await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
		await cdp.send('HeapProfiler.collectGarbage');
		const {usedSize} = await cdp.send('Runtime.getHeapUsage');
		return {usedSize, ...await cdp.send('Memory.getDOMCounters')};
	};
	const cycle = async () => {
		for (const mode of ['cloudy','snowy','sunny','rainy']) {
			await choose(mode);
			await scene('home',mode);
		}
		// Sample after the dissolve has released the old image, not mid-blend.
		await page.waitForFunction(() => document.querySelectorAll('.sky-backdrop picture').length === 1 &&
			document.querySelector('.sky-backdrop picture[data-sky="rainy"] img')?.naturalWidth > 0 &&
			document.querySelector('.weather canvas:not([hidden])')?.width > 1 &&
			document.querySelector('.weather canvas').getAnimations().length === 0);
	};
	await cycle();
	const before = await memory();
	for (let i=0; i<10; i++) await cycle();
	const after = await memory();
	await running();
	assert.equal(after.jsEventListeners, before.jsEventListeners);
	assert.equal(after.nodes, before.nodes);
	console.log('PASS 40 switches, single loop, heap and DOM', before, after);

	// Substitute only the inline WordPress settings to exercise deployments
	// that differ from this installation. No option or user writes.
	const live = require('node:fs').readFileSync('wp-content/themes/tenkinoko/assets/js/weather-live.js', 'utf8');
	let policy = 'fixed', requests = 0, disabled = '';
	await page.route('**/*', async route => {
		const request = route.request();
		if (request.url() === site+'test-weather') {
			requests++;
			return route.fulfill({json:{weather:'rainy', observed:true}});
		}
		if (!request.isNavigationRequest()) return route.continue();
		const response = await route.fetch();
		const original = await response.text();
		const body = original.replace(/window\.tenkinokoWeather=(\{[^\n]+\});/, (_, config) => {
			const data = JSON.parse(config);
			data.base = 'sunny';
			data.policy = policy;
			delete data.schedule;
			data.endpoint = policy === 'live' ? site + 'test-weather' : '';
			if (data.scene === disabled) data.intensity = 0;
			return 'window.tenkinokoWeather='+JSON.stringify(data)+';' + (data.endpoint && !original.includes('config.live =') ? live : '');
		});
		await route.fulfill({response, body});
	});
	for (disabled of Object.keys(pages)) {
		await goto(disabled);
		await scene(disabled,'rainy');
		await noModule();
	}
	console.log('PASS zero intensity on each scene');
	disabled = '';
	policy = 'live';
	await page.evaluate(() => localStorage.removeItem(tenkinokoWeather.key + ':current'));
	await choose(null);
	for (const id in pages) {
		await goto(id);
		await scene(id,'rainy');
		await wet(id);
	}
	assert.equal(requests,1);
	await page.goBack();
	await scene('news','rainy');
	await wet('news');
	assert.equal(requests,1);
	console.log('PASS automatic weather across three pages with one request');
	await page.goto(site + '?s=test');
	await noModule();
	assert.deepEqual(errors,[]);
}

// Playwright emulates focus for managed pages. Use a separate CDP context
// to let Chromium itself send visibilitychange when a second tab opens.
async function visibility(browser) {
	const c = await browser.newBrowserCDPSession();
	const {browserContextId} = await c.send('Target.createBrowserContext');
	const open = () => c.send('Target.createTarget', {url:'about:blank', browserContextId});
	const {targetId} = await open();
	const {sessionId} = await c.send('Target.attachToTarget', {targetId});
	const pending = new Map();
	let id = 0;
	c.on('Target.receivedMessageFromTarget', event => {
		const {id, error, result} = JSON.parse(event.message);
		const task = pending.get(id);
		if (!task) return;
		pending.delete(id);
		if (error) task.reject(error);
		else task.resolve(result);
	});
	const send = (method, params) => new Promise((resolve, reject) => {
		pending.set(++id, {resolve, reject});
		c.send('Target.sendMessageToTarget', {sessionId, message:JSON.stringify({id, method, params})}).catch(reject);
	});
	const wait = ms => new Promise(r => setTimeout(r, ms));
	const read = async () => (await send('Runtime.evaluate', {
		expression:'({hidden:document.hidden, ...window.testStats})', returnByValue:true
	})).result.value;
	await send('Page.enable');
	await send('Page.addScriptToEvaluateOnNewDocument', {
		source:'(' + monitor.toString() + ')();localStorage.setItem(' + JSON.stringify('tenkinoko:weather:' + site) + ', "rain");'
	});
	for (const [id,path] of Object.entries(pages)) {
		await send('Page.navigate', {url:site + path});
		await wait(1800);
		assert.equal((await read()).draws > 0, animates(id));
		const other = await open();
		await wait(250);
		const hidden = await read();
		assert(hidden.hidden);
		assert.equal(hidden.timers + hidden.pending, 0);
		await wait(650);
		assert.deepEqual(await read(), hidden);
		await c.send('Target.closeTarget', {targetId:other.targetId});
		await send('Page.bringToFront');
		await wait(500);
		assert.equal((await read()).draws > hidden.draws, animates(id));
	}
	await c.send('Target.disposeBrowserContext', {browserContextId});
	console.log('PASS background tabs cancel timers and frames, then resume');
}

(async () => {
	const browser = await chromium.launch({executablePath:process.env.TK_BROWSER});
	try { await run(browser); await visibility(browser); } finally { await browser.close(); }
})().catch(error => {console.error(error); process.exitCode=1;});
