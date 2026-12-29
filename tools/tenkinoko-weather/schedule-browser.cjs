// Local XAMPP integration test. CLI renders real WordPress templates with process-only
// option filters. No database settings are saved. Browser requests stay on localhost.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const base = 'http://localhost/wordpress/';
const pages = {home:'',news:'news/',post:process.env.TK_POST || '2026/12/14/layout-test-riverside-walk/',search:'?s=test',lost:'tk-404-acceptance/',archive:'?cat=1'};
const {execFileSync}=require('node:child_process');
const render=(url,settings)=>execFileSync(process.env.TK_PHP||'D:/xampp/php/php.exe',['-r',`define('WP_USE_THEMES',true);
[$path,$settings]=json_decode(stream_get_contents(STDIN),true);
$_SERVER['HTTP_HOST']='localhost';
$_SERVER['SERVER_NAME']='localhost';
$_SERVER['REQUEST_URI']='/wordpress/'.$path;
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['SERVER_PORT']=80;
$_SERVER['SCRIPT_NAME']='/wordpress/index.php';
$_SERVER['PHP_SELF']='/wordpress/index.php';
parse_str(parse_url($_SERVER['REQUEST_URI'],PHP_URL_QUERY)??'',$_GET); $_REQUEST=$_GET;
require 'wp-load.php';
add_filter('pre_option_tenkinoko_studio',static fn()=>['version'=>TENKINOKO_STUDIO_VERSION,'values'=>$settings]);
add_filter('redirect_canonical','__return_false');
add_filter('pre_option_timezone_string',static fn()=>'Asia/Shanghai');
if ( 'studio-fixture' === $path ) {
	// Render the administrator's navigation in this CLI process only.
	$admins=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);
	wp_set_current_user((int)$admins[0]);
	require_once get_template_directory().'/inc/studio-admin.php';
	tenkinoko_studio_assets();
	tenkinoko_studio_page();
	echo '<script>'.wp_scripts()->get_inline_script_data('tk-studio','before').'</script>';
	exit;
}
wp();
require ABSPATH.WPINC.'/template-loader.php';`],{input:JSON.stringify([url,settings]),encoding:'utf8',maxBuffer:4000000});
const timed = {weather_mode:'schedule'};
const smart = {...timed,weather_smart_snow:true};
const live = {weather_mode:'live',weather_default:'cloudy'};
const key = 'tenkinoko:weather:'+base;
const cache = new Map();
const artwork = /\/images\/(weather\/|search\/search-|interior\/(?:lost-|news-(?:sunlight|drizzle|overcast|snow)|post-(?:clouds|raindrops|overcast|snow)))/;

async function run(browser) {
	const page = await browser.newPage({viewport:{width:1280,height:800},timezoneId:'America/Los_Angeles',colorScheme:'light'});
	page.setDefaultTimeout(6000);
	let queries = 0, reply, settings;
	const errors = [];
	const resources = () => page.evaluate(()=>performance.getEntriesByType('resource').map(e=>e.name));
	page.on('pageerror',e=>errors.push(e.message));
	page.on('console',e=>{if(e.type()==='error') errors.push(e.text());});
	await page.addInitScript(() => {
		const fetch = window.fetch;
		window.fetch = (...args) => {
			if (String(args[0]).includes('tenkinoko/v1/weather') && document.readyState !== 'complete') {
				throw new Error('Query before load');
			}
			return fetch(...args);
		};
		const origin = performance.now();
		Date.now = () => Date.parse('2026-12-18T07:59:58.000Z') + performance.now() - origin;
	});
	await page.route('**/*',async route=>{
		const r = route.request();
		if (!r.url().startsWith(base)) return route.abort();
		if (r.url().includes('tenkinoko/v1/weather')) {
			assert.equal(r.method(),'POST');
			queries++;
			return route.fulfill({json:reply});
		}
		if (!r.isNavigationRequest()) return route.continue();
		const path = r.url().slice(base.length), id = JSON.stringify([path,settings]);
		if (!cache.has(id)) cache.set(id,render(path,settings));
		return route.fulfill({contentType:'text/html; charset=utf-8',body:cache.get(id)});
	});
	const visit = async (name,config) => {
		settings = config;
		await page.goto(base+pages[name]);
	};
	const scene = mode => page.waitForFunction(m=>{
		const d=document.documentElement.dataset;
		return d.weather === m && (!window.tenkinokoWeather?.masthead || d.masthead===m);
	},mode);
	const reset = () => page.evaluate(()=>localStorage.clear());
	const at = async iso => page.evaluate(iso=>{
		Date.now = () => Date.parse('2026-12-18T'+iso+'Z');
		document.dispatchEvent(new Event('visibilitychange'));
	},iso);
	const choose = mode => page.evaluate(m=>tenkinokoWeather.choose(m),mode);
	const cached = () => page.waitForFunction(k=>!!localStorage.getItem(k+':current'),key);
	const variable = (name='--tk-paper')=> page.evaluate(n=>getComputedStyle(document.body).getPropertyValue(n).trim(),name);

	await visit('home',timed);
	await scene('sunny');
	assert.equal((await resources()).filter(s=>artwork.test(s)).length,1);
	await scene('cloudy'); // No explicit refresh. This must run on the scheduled minute boundary.
	await at('11:00');
	await scene('rainy');
	await at('16:00');
	await scene('rainy');
	assert.equal(queries,0);
	assert.equal((await resources()).filter(s=>artwork.test(s)).length,3);
	assert.equal(await page.evaluate(async()=>{
		let n=0;
		const observer=new MutationObserver(m=>n+=m.length);
		observer.observe(document.documentElement,{attributes:true,attributeFilter:['data-weather']});
		for(let i=0;i<25;i++)tenkinokoWeather.refresh();
		await Promise.resolve();observer.disconnect();return n;
	}),0);
	await page.locator('.weather-switch').click();
	await scene('cloudy');
	await at('22:00');
	await scene('cloudy');
	await page.locator('.weather-auto').click();
	await scene('sunny');
	assert.equal(await page.evaluate(k=>localStorage.getItem(k),key),null);
	console.log('PASS automatic minute transition, midnight, visible refresh, no redundant DOM updates, restore automatic');

	const snowRows = {...timed,weather_default:'rainy', weather_schedule:[{start:'15:27',end:'16:14',weather:'snowy'}]};
	await visit('home',snowRows);
	await scene('rainy');
	await visit('home',{...snowRows,weather_schedule_snow:true});
	await scene('snowy');
	await at('08:14');
	await scene('rainy');
	await choose('cloudy');
	await visit('home',{...smart,weather_lock:'rainy'});
	await scene('rainy');
	assert.equal(await page.locator('.weather-switch').count(),0);
	await visit('news',{...smart,weather_lock:'rainy',weather_event:true});
	await scene('snowy');
	await visit('post',smart);
	await scene('cloudy');
	await page.waitForTimeout(350);
	assert.equal(queries,0);
	await visit('home',{weather_manual:false,weather_default:'rainy'});
	await scene('rainy');
	assert.equal(await page.locator('.weather-switch').count(),0);
	assert.equal(await page.evaluate(k=>JSON.parse(localStorage.getItem(k)).value,key),'cloudy');
	await reset();
	console.log('PASS scheduled snow gate, default, activity > lock > saved choice, no unnecessary requests');

	reply = {weather:'snowy',observed:true};
	for(const id of ['home','news','post','search','lost']) {
		await visit(id,smart);
		await scene('snowy');
		if (id==='home') await cached();
		else assert.equal((await resources()).filter(s=>artwork.test(s)).length, 1, id);
		if (['search','lost'].includes(id)) {
			assert.equal(await variable(),'#f5f8fd');
			assert.equal(await page.locator('canvas').count(),0);
			assert.equal((await resources()).filter(s=>/weather(-particles)?\.(m?js)/.test(s)).length,0);
			const light = await page.evaluate(()=>tenkinokoWeather);
			assert.equal(light.scene,id);
			assert(light.masthead);
			assert(!light.effects && !light.particles && !light.scenes);
		}
	}
	assert.equal(queries,1);
	await choose('rainy');
	await visit('home',smart);
	await scene('rainy');
	await page.locator('.weather-auto').click();
	await scene('snowy');
	assert.equal(queries,1);
	console.log('PASS shared actual snow across five templates, manual override, one matching static illustration without Canvas or particle engine');

	await reset();
	reply = {weather:'rainy',observed:true};
	await visit('news',smart);
	await cached();
	await at('07:30');
	await scene('sunny');
	await visit('post',live);
	await scene('rainy');
	assert.equal(queries,2);
	// A decoded scene change blends only the visible header. Test reduced motion too.
	for (const id of ['news','post']) {
		await visit(id,live);
		await scene('rainy');
		const layer = page.locator('.tk-sky-fade');
		const original = await layer.elementHandle();
		await choose('cloudy');
		await scene('cloudy');
		assert(await layer.evaluate(s=>s.style.backgroundImage.includes('url(')));
		await layer.waitFor({state:'hidden'});
		assert(await original.evaluate(s=>s.isConnected && !s.style.backgroundImage));
		await page.emulateMedia({reducedMotion:'reduce'});
		await choose(null);
		await scene('rainy');
		assert(await original.evaluate(s=>s.isConnected && s.hidden && !s.style.backgroundImage));
		await original.dispose();
		await page.emulateMedia({reducedMotion:'no-preference'});
	}
	assert.equal(queries,2);
	console.log('PASS decoded header changes, cleanup and reduced motion');
	await reset();
	reply = {weather:'snowy',observed:false};
	for (const id of ['news','home']) {
		await visit(id,live);
		await cached();
		await scene('cloudy');
	}
	assert.equal(queries,3);
	await reset();
	reply = {weather:'snowy',observed:true};
	await visit('home',live);
	await cached();
	await scene('cloudy');
	assert.equal(queries,4);
	console.log('PASS non-snow keeps schedule, live mode uses observation, negative cache, disabled snow ignores observation');

	await reset();
	await visit('archive',live);
	await scene('cloudy');
	assert.equal(await variable(),'#f3f5f6');
	assert.equal(await page.evaluate(()=>tenkinokoWeather.scene),'light');
	assert.equal((await resources()).filter(s=>artwork.test(s)).length,0);
	assert.equal(await page.locator('canvas').count(),0);
	await page.waitForTimeout(350);
	assert.equal(queries,4);
	await page.evaluate(k=>{
		localStorage.setItem(k+':current',JSON.stringify({weather:'rainy',expires:Date.now()+600000}));
		window.dispatchEvent(new StorageEvent('storage',{key:k+':current'}));
	},key);
	await scene('rainy');
	assert.equal(await variable(),'#eff5f8');
	await reset();
	console.log('PASS archive reuses cached weather without a lookup, weather image or canvas');

	for (const id of ['news','post','search','lost']) {
		await visit(id,{});
		await page.waitForFunction(()=>document.documentElement.style.getPropertyValue('--masthead-image'));
		assert.equal((await resources()).filter(s=>artwork.test(s)).length,1);
		assert.equal((await resources()).filter(s=>/weather(-particles)?\.(m?js)/.test(s)).length,0);
		for (const [mode,paper] of Object.entries({sunny:'#fafdfd',cloudy:'#f3f5f6',rainy:'#eff5f8',snowy:'#f5f8fd'})) {
			await choose(mode);
			await scene(mode);
			assert.equal(await variable('--weather-paper'),paper);
			assert.equal(await variable(),id==='post'?'#fffefa':paper);
		}
		await reset();
		assert.equal(await page.locator('canvas').count(),0);
		await visit(id,{weather_default:'snowy',color_paper:'#ffefd0',color_rule:'#104555'});
		await scene('snowy');
		assert.equal((await variable()).toLowerCase(),'#ffefd0');
		assert.equal((await variable('--tk-rule')).toLowerCase(),'#104555');
	}
	await page.emulateMedia({colorScheme:'dark'});
	await visit('search',{});
	const paper=await variable(),shore=await variable('--shore');
	await visit('search',{weather_default:'snowy'});
	await scene('snowy');
	assert.deepEqual([await variable(),await variable('--shore')],[paper,shore]);
	assert.deepEqual(errors,[]);
	console.log('PASS four automatic palettes, unchanged article paper, custom palette, dark preference and console');
}
// The narrow panel disables the preview iframe. Use the real schema and assets,
// leaving all editing in the draft. check.php covers nonce, permission and storage.
async function checkStudio(browser) {
	const p = await browser.newPage({viewport:{width:960,height:900}});
	const errors = [];
	p.on('pageerror',e=>errors.push(e.message));
	p.setDefaultTimeout(5000);
	const assets = 'wp-content/themes/tenkinoko/assets/';
	const body = '<!doctype html><meta charset="utf-8"><link href="wp-includes/css/dashicons.css" rel="stylesheet">' +
		'<link href="'+assets+'studio/studio.css" rel="stylesheet"><script src="wp-includes/js/dist/hooks.min.js"></script>' +
		'<script src="wp-includes/js/dist/i18n.min.js"></script><body>'+render('studio-fixture',{})+
		'<script src="'+assets+'js/weather-schedule.js"></script><script src="'+assets+'studio/avatars.js"></script><script src="'+assets+'studio/studio.js"></script>';
	await p.route('**/*',r=>{
		if (r.request().method() !== 'GET' || !r.request().url().startsWith(base)) return r.abort();
		if (r.request().url() === base+'studio-fixture') return r.fulfill({contentType:'text/html',body});
		return r.continue();
	});
	await p.goto(base+'studio-fixture');
	await p.locator('.ts-nav').getByText('天气设置').click();
	assert.equal(await p.locator('.ts-nav button').count(),10);
	assert.equal(await p.getByText('搜索页晴雨时段').count(),0);
	assert(!await p.locator('.ts-day-strip').isVisible());
	await p.locator('#ts-weather_mode').selectOption('schedule');
	assert.equal(await p.locator('.ts-period').count(),3);
	const save=p.getByRole('button',{name:'保存设置',exact:true});
	const times=p.locator('.ts-period input');
	assert.equal(await times.nth(1).inputValue(),'16:00');
	assert(await p.locator('.ts-period option[value=snowy]').first().isDisabled());
	await times.nth(1).fill('16:01');
	await times.nth(1).blur();
	assert(await p.locator('.ts-schedule-status.has-error').isVisible());
	assert(await save.isDisabled());
	await times.nth(2).fill('16:01');await times.nth(2).blur();
	assert.equal(await p.locator('.ts-schedule-status.has-error').count(),0);
	await p.locator('#ts-weather_schedule_snow').check();
	await p.locator('.ts-period select').nth(1).selectOption('snowy');
	assert.match(await p.locator('.ts-day-strip').getAttribute('aria-label'),/16:01 .*雪天/);
	await p.getByRole('button',{name:'添加时段'}).click();
	assert.equal(await p.locator('.ts-period').count(),4);
	await p.evaluate(()=>document.querySelector('.ts-day-strip').scrollIntoView({block:'center'}));
	await p.setViewportSize({width:390,height:844});
	assert(await p.locator('.ts-period').first().evaluate(e=>e.scrollWidth<=e.clientWidth));
	for (let i=4;i>0;i--)await p.locator('.ts-period button').last().click();
	await p.getByRole('button',{name:'添加时段'}).click();
	assert.equal(await p.locator('.ts-schedule-status.has-error').count(),0);
	p.once('dialog', d=>d.accept());
	await p.getByRole('button',{name:'恢复默认时段'}).click();
	assert.equal(await p.locator('.ts-period').count(),3);
	assert.equal(await times.nth(1).inputValue(),'16:00');
	assert.equal(await p.locator('.ts-day-strip span').count(),4);
	assert(await save.isEnabled());
	assert.deepEqual(errors,[]);
	console.log('PASS Studio editing: minute validation, snow, splitting, mobile width, remove all and reset');
}
async function checkTabs(browser) {
	const context = await browser.newContext();
	let requests = 0;
	await context.route('**/tenkinoko/v1/weather',async route=>{
		requests++;
		await new Promise(resolve=>setTimeout(resolve,400));
		await route.fulfill({json:{weather:'rainy',observed:true}});
	});
	const body = render('',{...live,particle_rain_count:0,particle_snowy_count:0});
	const tabs = await Promise.all([context.newPage(),context.newPage()]);
	await Promise.all(tabs.map(async p=>{
		p.setDefaultTimeout(6000);
		await p.route(base,route=>route.fulfill({contentType:'text/html',body}));
		await p.goto(base);
		await p.waitForFunction(()=>document.documentElement.dataset.weather==='rainy');
	}));
	assert.equal(requests,1);
	await tabs[0].evaluate(()=>tenkinokoWeather.choose('snowy'));
	for (const p of tabs) {
		await p.waitForFunction(()=>document.documentElement.dataset.weather==='snowy');
		await p.waitForTimeout(650);
		assert.equal(await p.locator('canvas').count(),0);
		assert(!await p.evaluate(()=>performance.getEntriesByType('resource').some(e=>e.name.includes('weather-particles'))));
	}
	await context.close();
	console.log('PASS two simultaneous tabs, one query, preference sync and zero-count rain and snow');
}

// Optional local profiling. Keep these measurements separate from network / LCP.
async function profileClock(browser) {
	for (const policy of ['fixed','schedule']) {
		const html = render('',{weather_mode:policy});
		const body = html.replace(/window\.tenkinokoWeather=[\s\S]*?(?=<\/script>)/,
			script=>"performance.mark('tk-before');"+script+"\nperformance.mark('tk-after');");
		const times = [];
		for (let i=0;i<7;i++) {
			const p = await browser.newPage({viewport:{width:390,height:844},deviceScaleFactor:2,isMobile:true});
			await p.addInitScript(()=>{ Date.now=()=>Date.parse(new Date().getUTCFullYear()+'-12-18T04:00:00Z'); });
			await p.route(base,route=>route.fulfill({contentType:'text/html',body}));
			await p.goto(base);
			times.push(await p.evaluate(()=>+performance.measure('init','tk-before','tk-after').duration.toFixed(2)));
			await p.close();
		}
		console.log('inline initialization (ms)',policy,times);
	}
}

(async()=>{
	const browser = await chromium.launch({executablePath:process.env.TK_BROWSER});
	try {
		if (process.env.TK_PROFILE_CLOCK === '1') await profileClock(browser);
		await checkStudio(browser);
		await run(browser);
		await checkTabs(browser);
	} finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
