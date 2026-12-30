// Edge control for an original still loading at close. Only the isolated page's link is changed.
const assert = require('node:assert/strict');
const http = require('node:http');
const { chromium } = require('playwright');

const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const post = process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/';

async function check(page, slow) {
	page.setDefaultTimeout(10000);
	await page.goto(new URL(post, site).href, {waitUntil:'domcontentloaded'});
	await page.waitForFunction(() => !!document.querySelector('.tk-enlarge img')?.naturalWidth);
	const cover = page.locator('.tk-enlarge');
	const original = await cover.evaluate((link, url) => {
		const full = link.href;
		link.href = url;
		return full;
	}, slow);
	const closed = () => page.waitForFunction(() => {
		const viewer = document.querySelector('.tk-viewer');
		return !viewer.open && !viewer.querySelector('[aria-busy], img[src], .is-original') &&
			document.activeElement === document.querySelector('.tk-enlarge');
	});

	const started = page.waitForRequest(slow);
	await cover.tap();
	await started;
	await page.waitForSelector('.tk-viewer-canvas[aria-busy] img[src]');
	const aborted = page.waitForEvent('requestfailed', {predicate: request => request.url() === slow, timeout:3000});
	await Promise.all([page.tap('dialog button[autofocus]'), aborted]);
	await closed();
	console.log('PASS slow original canceled, preview cleared and cover focus restored');

	await cover.evaluate((link, url) => { link.href = url; }, original);
	await cover.tap();
	await page.waitForFunction(url => {
		const image = document.querySelector('dialog[open] img');
		return image?.src === url && image.naturalWidth > 0;
	}, original);
	await page.tap('.tk-viewer .tk-original');
	assert(await page.locator('.tk-viewer-canvas.is-original').isVisible());
	await page.keyboard.press('Escape');
	await closed();
	console.log('PASS full image, original size, Escape and focus on reopen');
}

async function main() {
	// Keep one response pending without Playwright routing or cache changes.
	const server = http.createServer(() => {});
	let browser;
	try {
		await new Promise((resolve, reject) => server.on('error', reject).listen(0, '127.0.0.1', resolve));
		browser = await chromium.launch({channel:'msedge', ignoreDefaultArgs:['--disable-back-forward-cache']});
		const page = await browser.newPage({
			viewport:{width:390, height:844}, deviceScaleFactor:3, isMobile:true, hasTouch:true
		});
		await check(page, 'http://127.0.0.1:' + server.address().port + '/hold.png');
	} finally {
		await browser?.close();
		server.close();
		server.closeAllConnections();
	}
}
main().catch(error => { console.error(error); process.exitCode = 1; });
