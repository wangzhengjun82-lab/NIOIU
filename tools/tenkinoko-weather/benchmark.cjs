// Optional local acceptance test. Run with Node, Playwright and a Chromium browser.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const pages = {home: '', news: 'news/', post: process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/'};
const scheduling = process.env.TK_SCHEDULE === '1';
const repeat = scheduling && process.env.TK_RECHECK === '1';
if (scheduling) Object.assign(pages, {search:'?s=test', lost:'?p=2147483647'});
const output = process.argv[2];
const screen = process.env.TK_SCREEN;
const round = n => +n.toFixed(3);
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

function instrument({site, mode}) {
	localStorage.setItem('tenkinoko:weather:' + site, JSON.stringify({value: mode, expires: Date.now() + 600000}));
	const stats = window.testStats = {lcp:0, cls:0, event:0, costs:[], frames:0};
	for (const type of ['largest-contentful-paint', 'layout-shift', 'event']) {
		new PerformanceObserver(list => {
			for (const entry of list.getEntries()) {
				if (type === 'largest-contentful-paint') stats.lcp = entry.startTime;
				if (type === 'layout-shift' && !entry.hadRecentInput) stats.cls += entry.value;
				if (type === 'event' && entry.interactionId) stats.event = Math.max(stats.event, entry.duration);
			}
		}).observe({type, buffered:true, durationThreshold:16});
	}
	const clear = CanvasRenderingContext2D.prototype.clearRect;
	CanvasRenderingContext2D.prototype.clearRect = function(...args) {
		if (this.canvas.isConnected) stats.frames++;
		return clear.apply(this, args);
	};
	const raf = requestAnimationFrame;
	window.requestAnimationFrame = fn => raf(time => {
		const frames = stats.frames;
		const start = performance.now();
		fn(time);
		if (frames !== stats.frames) stats.costs.push(performance.now() - start);
	});
}

async function steady(page, cdp, system) {
	const cpu = async () => (await system.send('SystemInfo.getProcessInfo')).processInfo;
	await cdp.send('HeapProfiler.collectGarbage');
	const heap = (await cdp.send('Runtime.getHeapUsage')).usedSize;
	const initial = await cpu();
	const start = performance.now();
	await page.evaluate(() => { testStats.costs.length = 0; });
	await wait(2400);
	const end = await cpu();
	const seconds = (performance.now() - start) / 1000;
	const load = type => round(100 * end.filter(p => p.type === type).reduce((sum, p) => {
		const old = initial.find(q => p.id === q.id);
		return old ? sum + p.cpuTime - old.cpuTime : sum;
	}, 0) / seconds);
	const costs = await page.evaluate(() => testStats.costs);
	const pixels = await page.evaluate(() => Array.from(document.querySelectorAll('canvas'), c => [c.width, c.height]));
	return {heap, pixels, renderer:load('renderer'), gpuProcess:load('GPU'), fps:round(costs.length / seconds),
		drawMs:costs.length ? round(costs.reduce((a,b) => a+b) / costs.length) : null};
}

async function scroll(page, cdp) {
	await page.evaluate(() => {
		const times = window.scrollFrames = [];
		requestAnimationFrame(function tick(t) {
			times.push(t);
			if (window.scrollFrames) requestAnimationFrame(tick);
		});
	});
	await cdp.send('Input.synthesizeScrollGesture', {x:160, y:620, yDistance:-720, speed:800, gestureSourceType:'mouse'});
	const result = await page.evaluate(() => {
		const times = window.scrollFrames;
		window.scrollFrames = null;
		const gaps = times.slice(1).map((t,i) => t-times[i]).sort((a,b) => a-b);
		return {y:scrollY, frames:gaps.length, p95:gaps[Math.floor(gaps.length*.95)], slow:gaps.filter(v => v > 34).length};
	});
	await wait(250);
	const frames = await page.evaluate(() => testStats.frames);
	await wait(600);
	result.offscreenDraws = await page.evaluate(() => testStats.frames) - frames;
	return result;
}

(async () => {
	assert(output, 'Specify a JSON output file');
	if (screen) fs.mkdirSync(screen, {recursive:true});
	const browser = await chromium.launch({executablePath: process.env.TK_BROWSER});
	try {
		const system = await browser.newBrowserCDPSession();
		const gpu = (await system.send('SystemInfo.getInfo')).gpu.auxAttributes.glRenderer;
		const report = {version:browser.version(), gpu, rows:[]};
		for (const device of scheduling ? ['desktop','mobile'] : ['desktop','mobile','slow']) {
			const mobile = device !== 'desktop';
			for (const mode of scheduling ? ['sun','snowy'] : ['snowy','rain']) {
				for (const [scene, path] of Object.entries(pages)) {
					const light = scene === 'search' || scene === 'lost';
					if (light && mode !== 'sun') continue;
					if (repeat && !(device === 'mobile' && mode === 'snowy' && scene !== 'news' ||
						device === 'desktop' && scene === 'search')) continue;
					for (let i = 0; i < (repeat ? 7 : device === 'slow' ? 1 : 3); i++) {
						const context = await browser.newContext({
							viewport:mobile ? {width:390,height:844} : {width:1440,height:900},
							deviceScaleFactor:mobile ? 2 : 1, isMobile:mobile, hasTouch:mobile
						});
						await context.addInitScript(instrument, {site, mode});
						const page = await context.newPage();
						const errors = [];
						page.on('pageerror', e => errors.push(e.message));
						const cdp = await context.newCDPSession(page);
						if (device === 'slow') await cdp.send('Emulation.setCPUThrottlingRate', {rate:4});
						await page.goto(site + path);
						if (!light) await page.waitForFunction(mode => {
							const data = document.documentElement.dataset;
							return [mode, mode === 'sun' ? 'sunny' : mode === 'rain' ? 'rainy' : mode].includes(data.masthead || data.weather);
						}, mode);
						await wait(i ? 550 : 1300);
						const row = {device, mode, scene, i};
						if (!i || (repeat && scene === 'home')) row.steady = await steady(page, cdp, system);
						Object.assign(row, await page.evaluate(() => ({
							lcp:testStats.lcp, cls:testStats.cls, bytes:[...performance.getEntriesByType('navigation'),
								...performance.getEntriesByType('resource')].reduce((sum,r) => sum + r.transferSize, 0)
						})));
						if (screen && !i) await page.screenshot({path:screen+'/'+device+'-'+scene+'-'+mode+'.png', scale:'css'});
						await page.locator(scene === 'home' ? '.weather-switch' : '.tk-site-search summary').click();
						await wait(220);
						row.event = await page.evaluate(() => testStats.event);
						if (!i && (scene === 'news' || scene === 'post')) {
							await page.keyboard.press('Escape');
							await wait(250);
							row.scroll = await scroll(page, cdp);
						}
						assert.deepEqual(errors, []);
						report.rows.push(row);
						console.log(JSON.stringify(row));
						fs.writeFileSync(output, JSON.stringify(report, null, 2)+'\n');
						await context.close();
					}
				}
			}
		}
	} finally {
		await browser.close();
	}
})().catch(e => { console.error(e); process.exitCode = 1; });
