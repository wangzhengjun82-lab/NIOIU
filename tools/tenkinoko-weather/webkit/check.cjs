// One short run per invocation. No routes or changes to the site's HTTP cache.
const assert = require('node:assert/strict');
const http = require('node:http');
const { chromium, webkit } = require('playwright');

const [, , source = 'mini', engine = 'default', control = 'full'] = process.argv;
assert(['mini', 'site'].includes(source));
assert(['default', 'unforced', 'edge'].includes(engine));
assert(['full', 'no-transition', 'no-lock', 'no-gutter'].includes(control));
const mini = source === 'mini';
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
const log = (...values) => console.log(new Date().toISOString(), ...values);

// Three distinct documents. No WordPress, weather, images, canvas or history scripting.
function fixture(path) {
	const content = {
		'/': '<a href="/news">NEWS</a>',
		'/news': '<a href="/post">Article</a>',
		'/post': `<button id="open" onclick="document.querySelector('dialog').showModal()">Open</button>
			<dialog><form method="dialog"><button autofocus>Close</button></form></dialog>`,
	};
	return `<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">
		<style>
			@view-transition { navigation: auto }
			:root { view-transition-name: none }
			::view-transition-old(card) { display: none }
			::view-transition-group(card) { background: #ffa2; animation: fade .16s ease-out both }
			@keyframes fade { to { opacity: 0 } }
			body { min-height: 250vh }
			button, a { display: block; margin: 18px; padding: 12px; font: 24px sans-serif }
			html:has(dialog[open]) { overflow: hidden; scrollbar-gutter: stable }
			dialog { margin: 0; max-width: none; max-height: none; box-sizing: border-box; width: 100%; height: 100% }
			form { display: flex; justify-content: flex-end }
		</style>
		<main tabindex="-1">${content[path] || ''}</main>
		<script>
			if (location.pathname !== '/') document.querySelector('main').focus({preventScroll:true});
			document.querySelector('dialog')?.addEventListener('close', () => {
				document.getElementById('open').focus({preventScroll:true});
			});
			addEventListener('pageswap', ({viewTransition}) => {
				if (!viewTransition) return;
				const root = document.documentElement;
				root.style.viewTransitionName = 'card';
				viewTransition.finished.then(() => root.style.removeProperty('view-transition-name'));
			});
		</script>`;
}

function observe({ site, mini, control }) {
	if (!mini && !sessionStorage.tkTest) {
		localStorage.setItem('tenkinoko:weather:' + site, JSON.stringify({ value:'sunny', expires:Date.now()+86400000 }));
		sessionStorage.tkTest = '1';
	}
	const css = {
		'no-transition': '@view-transition { navigation: none }',
		'no-lock': 'html:has(dialog[open]) { overflow: visible !important }',
		'no-gutter': 'html:has(dialog[open]) { scrollbar-gutter: auto !important }',
	};
	if (css[control]) {
		addEventListener('DOMContentLoaded', () => {
			const style = document.createElement('style');
			style.textContent = css[control];
			document.head.append(style);
		});
	}
	for (const type of ['pageswap','pagereveal','pagehide','pageshow','submit','close']) {
		addEventListener(type, e => {
			const value = type === 'pageswap' || type === 'pagereveal' ? 'transition=' + !!e.viewTransition
				: 'persisted' in e ? 'persisted=' + e.persisted : '';
			console.log('[probe]', location.pathname, type, value);
		}, true);
	}
}

async function journey(browser, site) {
	const page = await browser.newPage({
		viewport: { width:390, height:844 }, deviceScaleFactor:3, isMobile:true, hasTouch:true
	});
	page.setDefaultTimeout(45000);
	page.on('crash', () => log('CRASH', page.url()));
	page.on('pageerror', error => log('pageerror', error.message));
	page.on('console', msg => {
		if (msg.text().startsWith('[probe]') || msg.type() === 'error') log(msg.text());
	});
	await page.addInitScript(observe, { site, mini, control });
	const home = mini ? 'a[href="/news"]' : '.weather-switch';
	const news = mini ? 'a[href="/post"]' : '.tk-news-sky';
	await page.goto(site, { waitUntil:'domcontentloaded' });
	await page.waitForSelector(home);
	await wait(mini ? 350 : 1150);
	if (!mini) {
		for (const mode of ['rainy','cloudy','snowy','sunny']) {
			await page.tap('.weather-switch');
			await page.waitForFunction(m => document.documentElement.dataset.weather === m, mode);
			await wait(1120);
			log(mode);
		}
	}
	await page.tap(mini ? home : '.sky-enter');
	await page.waitForSelector(news);
	await wait(450);
	await page.locator(mini ? news : '.tk-entry h2 a').first().tap();
	if (!mini) await page.waitForFunction(() => !!document.querySelector('.tk-enlarge img')?.naturalWidth);
	await page.tap(mini ? '#open' : '.tk-enlarge');
	await page.waitForSelector('dialog[open]');
	log('open', await page.evaluate(() => {
		const style = getComputedStyle(document.documentElement);
		return [style.overflow, style.scrollbarGutter];
	}));
	await page.tap('dialog button[autofocus]');
	// Separate a crash during native close from any failure of history navigation.
	await wait(350);
	assert(await page.evaluate(() => !document.querySelector('dialog').open &&
		!document.querySelector('.tk-viewer-canvas img[src], .tk-viewer-canvas[aria-busy]')));
	log('closed, starting history traversal');
	for (const selector of [news, home]) {
		if (engine === 'edge') await page.evaluate(() => history.back());
		else await page.goBack({ waitUntil:'commit' });
		await page.waitForSelector(selector);
		await wait(500);
		log('back', page.url());
	}
}

async function main() {
	let server, browser;
	try {
		let site = process.env.TK_SITE || 'http://localhost/wordpress/';
		if (mini) {
			server = http.createServer((req, res) => {
				res.writeHead(200, { 'Content-Type':'text/html; charset=utf-8' });
				res.end(fixture(req.url));
			});
			await new Promise((resolve, reject) => server.on('error', reject).listen(0, '127.0.0.1', resolve));
			site = 'http://127.0.0.1:' + server.address().port + '/';
		}
		browser = engine === 'edge'
			? await chromium.launch({ channel:'msedge', ignoreDefaultArgs:['--disable-back-forward-cache'] })
			: await webkit.launch(engine === 'unforced' ? { ignoreDefaultArgs:['--disable-accelerated-compositing'] } : {});
		log(source, engine, control, require('playwright/package.json').version, browser.version());
		await journey(browser, site);
		log('PASS');
	} finally {
		await browser?.close();
		server?.close();
	}
}
main().catch(error => {
	console.error(error.message);
	process.exitCode = 1;
});
