// Offline data build, never used at request time. Give the directory of T1901e.txt ... T2100e.txt.
// Hong Kong Observatory: https://www.hko.gov.hk/en/gts/time/conversion.htm
// https://www.hko.gov.hk/en/gts/time/calendar/text/files/T2027e.txt
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const day = 86400000;
const years = [];
let cursor = Date.UTC(1901, 0, 1), month, start, current;
for (let y = 1901; y <= 2100; y++) {
	const raw = fs.readFileSync(path.join(process.argv[2], 'T' + y + 'e.txt'), 'latin1');
	for (const line of raw.split(/\r?\n/)) {
		const fields = line.match(/^\s*(\d{4})\/(\d+)\/(\d+)\s+(\d+)(\w*)/);
		if (!fields) continue;
		const [,year,m,d,num,label] = fields;
		assert.equal(Date.UTC(+year, m - 1, +d), cursor, line);
		if (label) {
			if (current) {
				const length = (cursor - start) / day;
				assert.ok(length === 29 || length === 30, line);
				current.lengths.push(length);
			}
			if (+num === month) {
				assert.ok(!current.leap, line);
				current.leap = month;
			} else {
				if (month) assert.equal(+num, month % 12 + 1, line);
				if (+num === 1) {
					current = {year:y, offset:(cursor - Date.UTC(y,0,1))/day, leap:0, lengths:[]};
					years.push(current);
				}
			}
			month = +num;
			start = cursor;
		} else if (current) assert.equal(+num, (cursor-start)/day+1, line);
		cursor += day;
	}
	assert.equal(cursor, Date.UTC(y+1,0,1), y+' incomplete');
}
assert.equal(years.length, 200);
// Only Dec 31 is in range for this final month. The last length bit is unused.
assert.equal(start, Date.UTC(2100,11,31));
current.lengths.push(29);
const codes = years.map(({year, offset, leap, lengths}, i) => {
	assert.equal(year, i + 1901);
	assert.equal(lengths.length, leap ? 13 : 12);
	const bits = lengths.reduce((n, length, k) => n | ((length - 29) << k), 0);
	return ((offset << 17) | (leap << 13) | bits).toString(36).padStart(5, '0');
});
console.log(codes.join('').match(/.{50}/g).join('\n'));
