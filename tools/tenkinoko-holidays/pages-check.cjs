// Use the same local fixture as birthday-check.cjs. No settings are written.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const dates = {christmas:'2026-12-24', spring:'2027-02-06', birthday:'2027-03-08', rainy:'2027-03-09'};
const paths = {search:'?s=' + encodeURIComponent('雨'), lost:'?p=2147483647'};

async function check(browser, scene, width) {
	const page = await browser.newPage({
		viewport:{width,height:width === 390 ? 844 : 900}, timezoneId:'America/Los_Angeles'
	});
	page.setDefaultTimeout(8500);
	const errors = [];
	page.on('pageerror', err => errors.push(err.message));
	await page.addInitScript(({site,dates}) => {
		localStorage.setItem('tenkinoko:weather:' + site, JSON.stringify({value:'rainy',expires:Date.parse('2027-03-10T12:00Z')}));
		window.jump = id => {
			Date.now = () => Date.parse(dates[id] + 'T00:00:00+08:00');
			window.tenkinokoWeather?.refresh?.();
		};
		jump('rainy');
	}, {site,dates});
	const response = await page.goto(site + paths[scene]);
	assert.equal(response.status(), scene === 'lost' ? 404 : 200);
	const query = page.locator(scene === 'lost' ? '.tk-lost input[name="s"]' : '#tk-search-keywords');
	await query.fill('保留搜索输入');
	for (const mode of ['rainy','christmas','spring','birthday','rainy','rapid']) {
		const target = mode === 'rapid' ? 'christmas' : mode;
		const image = target === 'rainy' ? scene + '-rainy' + (width === 390 ? '-small' : '')
			: 'holidays/' + target + '/' + scene + (width === 390 ? '-phone' : '');
		await page.evaluate(mode => {
			if (mode === 'rapid') ['christmas','spring','birthday','rainy','christmas'].forEach(window.jump);
			else window.jump(mode);
		},mode);
		await page.waitForFunction(({target,image}) => {
			const r = document.documentElement;
			const layers = document.querySelectorAll('link[rel=stylesheet][href*="christmas.css"], link[rel=stylesheet][href*="spring.css"], link[rel=stylesheet][href*="birthday.css"]');
			return (r.dataset.holiday || r.dataset.masthead) === target &&
				r.style.getPropertyValue('--masthead-image').includes(image + '.webp') &&
				layers.length === (target === 'rainy' ? 0 : 1);
		},{target,image});
		assert.equal(await query.inputValue(),'保留搜索输入');
		assert.equal(await page.locator('canvas').count(),0);
		assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
	}
	assert(!await page.evaluate(() => performance.getEntriesByType('resource').some(e=>
		/weather-particles|birthday-stars|spring-packets|christmas-snow|lights\.svg/.test(e.name))));
	if (scene === 'lost') {
		assert.equal(await page.locator('.tk-lost .tk-button').getAttribute('href'), site);
		assert.equal(await page.locator('.tk-lost-news').getAttribute('href'), site + 'news/');
	}
	await query.fill('雨');
	await Promise.all([page.waitForNavigation(),query.press('Enter')]);
	await page.locator('.tk-search-card').first().waitFor();
	assert.equal(await page.locator('#tk-search-keywords').inputValue(),'雨');
	await page.locator('#tk-search-keywords').fill('tk-no-match-2147483647');
	await Promise.all([page.waitForNavigation(),page.locator('#tk-search-keywords').press('Enter')]);
	await page.locator('.tk-search-empty').waitFor();
	await page.locator('.tk-search-actions [href="#tk-search-keywords"]').click();
	assert(await page.locator('#tk-search-keywords').evaluate(el => el === document.activeElement));
	assert.deepEqual(errors,[]);
	await page.close();
	console.log('PASS',scene,width,'Beijing midnight, rapid switching, no particles, draft, search and retry');
}

(async () => {
	const browser = await chromium.launch({executablePath:process.env.TK_BROWSER});
	try {
		for (const width of [1440,390]) for (const scene of Object.keys(paths)) await check(browser,scene,width);
	} finally { await browser.close(); }
})().catch(err => { console.error(err); process.exitCode = 1; });
