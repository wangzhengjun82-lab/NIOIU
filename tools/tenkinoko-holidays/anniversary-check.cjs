// Local fixture with default art, a public birthday on 03-08, anniversary on
// 03-09, Spring Festival enabled and manual weather. No server writes.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const site = process.env.TK_SITE || 'http://localhost/wordpress/';
const midnight = date => Date.parse(date + 'T00:00:00+08:00');

async function check(browser, viewport) {
	const p = await browser.newPage({timezoneId:'America/Los_Angeles', viewport, reducedMotion:'reduce'});
	p.setDefaultTimeout(8500);
	const errors = [];
	p.on('pageerror', e => errors.push(e.message));
	await p.addInitScript(({site, start}) => {
		localStorage.setItem('tenkinoko:weather:' + site, JSON.stringify({value:'rainy', expires:start + 5 * 86400000}));
		window.jump = (time, tick) => {
			const clock = performance.now();
			Date.now = () => time + (tick ? performance.now() - clock : 0);
			window.tenkinokoWeather?.refresh?.();
		};
		jump(start);
	}, {site, start:midnight('2027-03-07')});
	await p.goto(site);
	const state = async mode => {
		await p.waitForFunction(mode => {
			const root = document.documentElement;
			const img = document.querySelector('picture:last-of-type img');
			return (root.dataset.holiday || root.dataset.weather) === mode &&
				img?.naturalWidth && img.currentSrc.includes(mode === 'rainy' ? '/weather/' : '/holidays/' + mode + '/');
		}, mode);
		const cake = mode === 'anniversary' || mode === 'birthday';
		assert.equal(await p.locator('link[rel=stylesheet][href*="birthday.css"]').count(), cake ? 1 : 0);
		if (cake) {
			const anniversary = mode === 'anniversary';
			assert.equal(await p.innerText('.sky-copy h1'), anniversary ? '此刻，\n周年快乐。' : '此刻，\n生日快乐。');
			assert.match(await p.locator('picture:last-of-type img').getAttribute('alt'), anniversary ? /Happy Anniversary/ : /Happy Birthday/);
		}
	};
	await state('rainy');
	assert.deepEqual(await p.evaluate(() => performance.getEntriesByType('resource').map(r => r.name).filter(url => /birthday|anniversary/.test(url))), []);
	for (const [date, expected] of [['2027-03-08','birthday'], ['2027-03-09','anniversary'], ['2027-03-10','rainy']]) {
		await p.evaluate(t => jump(t - 200, true), midnight(date));
		await state(expected);
	}
	assert.equal(await p.evaluate(() => [...document.documentElement.style].some(key => key.startsWith('--holiday-'))), false);
	for (const [date, expected] of [['2028-01-26','spring'], ['2028-02-09','spring'], ['2028-02-10',null], ['2028-03-08','birthday'], ['2028-03-09','anniversary'], ['2028-03-10',null]]) {
		await p.evaluate(t => jump(t), midnight(date));
		await p.waitForFunction(id => (document.documentElement.dataset.holiday || null) === id, expected);
	}
	assert.deepEqual(errors, []);
	await p.close();
	console.log('PASS', viewport.width, 'Beijing midnight, shared stylesheet, independent titles, weather restoration, 2028 recurrence');
}

(async () => {
	const browser = await chromium.launch({executablePath:process.env.TK_BROWSER});
	try {
		for (const viewport of [{width:1440,height:900}, {width:390,height:844}]) await check(browser, viewport);
	} finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });
