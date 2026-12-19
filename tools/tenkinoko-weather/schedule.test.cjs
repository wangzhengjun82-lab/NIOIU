// Run from the WordPress root with node --test tools/tenkinoko-weather/schedule.test.cjs
const test = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {runInNewContext} = require('node:vm');
const context = {window:{}};
runInNewContext(readFileSync('wp-content/themes/tenkinoko/assets/js/weather-schedule.js','utf8'), context);
const {clock, timeline} = context.window.tenkinokoSchedule;
const row = (start, end, weather) => ({start, end, weather});
const schedule = [row('06:07','16:00','sunny'), row('16:00','19:00','cloudy'), row('19:00','06:07','rainy')];
const config = {zone:'Asia/Shanghai', schedule, base:'sunny'};
const check = (read, iso, mode, until) => {
	const state = read(Date.parse(iso));
	assert.equal(state.weather, mode, iso);
	assert.equal(state.until, until && Date.parse(until), iso);
};

test('site minutes, exclusive endpoints and no wakeup at midnight', () => {
	const read = clock(config);
	check(read, '2026-12-18T11:00:00Z','rainy','2026-12-18T22:07:00Z');
	check(read, '2026-12-18T22:06:59.999Z','rainy','2026-12-18T22:07:00Z');
	check(read, '2026-12-18T22:07:00Z','sunny','2026-12-19T08:00:00Z');
	check(read, '2026-12-19T08:00:00Z','cloudy','2026-12-19T11:00:00Z');
});
test('WordPress fixed offsets and invalid configuration', () => {
	check(clock({...config,zone:'+05:45'}), '2026-12-18T10:15Z','cloudy','2026-12-18T13:15Z');
	check(clock({...config,zone:'-03:30'}), '2026-12-18T09:36Z','rainy','2026-12-18T09:37Z');
	assert.equal(clock({...config,zone:'Missing/Timezone'}),null);
	assert.equal(clock({...config,schedule:[...schedule,row('01:00','01:01','rainy')]}),null);
	for (const end of ['00:00', '2:10', '24:00', '23:60', '']) {
		assert.equal(timeline([row('00:00',end,'sunny')]).error,'time');
	}
});
test('gaps, retained snow, constant weather and adjacent matching periods', () => {
	const opts = {...config,zone:'UTC',schedule:[row('06:00','08:00','snowy'),row('09:00','11:00','sunny')]};
	check(clock(opts), '2026-12-18T06:00Z','sunny');
	check(clock({...opts,allowSnow:true}), '2026-12-18T06:00Z','snowy','2026-12-18T08:00Z');
	check(clock({...opts,allowSnow:true}), '2026-12-18T08:00Z','sunny','2026-12-19T06:00Z');
	check(clock({...opts,schedule:[]}), '2026-12-18T08:00Z','sunny');
});
test('New York spring gap and repeated fall hour', () => {
	const read = clock({...config,zone:'America/New_York',schedule:[row('01:30','02:30','cloudy')]});
	check(read, '2026-03-08T06:45Z','cloudy','2026-03-08T07:00Z');
	check(read, '2026-03-08T07:00Z','sunny','2026-03-09T05:30Z');
	check(read, '2026-11-01T05:45Z','cloudy','2026-11-01T06:00Z');
	check(read, '2026-11-01T06:00Z','sunny','2026-11-01T06:30Z');
	check(read, '2026-11-01T06:30Z','cloudy','2026-11-01T07:30Z');
});

test('cached site offsets cover both DST transitions, with Intl outside the cached years', () => {
	const times = ['2026-01-01T00:00Z','2026-03-08T07:00Z','2026-11-01T06:00Z','2027-01-01T00:00Z']
		.map(time=>Date.parse(time)/60000);
	const offsets = [-300,-240,-300].map((shift,i)=>[times[i],times[i+1],shift]);
	const options = {...config,zone:'America/New_York',schedule:[row('01:30','02:30','cloudy')]};
	const cached = clock({...options,offsets}), intl = clock(options);
	for (const boundary of times) {
		for (let delta=-180;delta<=180;delta++) {
			const now = (boundary+delta)*60000;
			assert.deepEqual(cached(now), intl(now));
		}
	}
});
