// Shared by the editor's day strip and the front-end clock. Times are site wall minutes.
window.tenkinokoSchedule = (() => {
	const day = 1440;
	const minute = time => /^([01]\d|2[0-3]):[0-5]\d$/.test(time)
		? Number(time.slice(0, 2)) * 60 + Number(time.slice(3)) : NaN;
	const time = n => String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');

	function timeline(rows, snow, fallback) {
		const parts = [];
		for (const {start, end, weather} of rows) {
			const a = minute(start), b = minute(end);
			if (!Number.isFinite(a + b) || a === b) return {error:'time'};
			const mode = weather === 'snowy' && !snow ? fallback : weather;
			parts.push({start:a, end:a < b ? b : day, weather:mode});
			if (a > b && b) parts.push({start:0, end:b, weather:mode});
		}
		const spans = [];
		let cursor = 0;
		for (const part of parts.sort((a, b) => a.start - b.start)) {
			if (part.start < cursor) return {error:'overlap'};
			if (part.start > cursor) spans.push({start:cursor, end:part.start, weather:fallback, gap:true});
			spans.push(part);
			cursor = part.end;
		}
		if (cursor < day) spans.push({start:cursor, end:day, weather:fallback, gap:true});
		return {spans};
	}

	const wallMinute = (utc, shift) => ((utc + shift) % day + day) % day;

	function siteMinutes(zone, offsets) {
		// WordPress can store a fixed UTC offset instead of a named time zone.
		const offset = /^([+-])(\d\d):(\d\d)$/.exec(zone);
		if (offset) {
			const shift = (offset[1] === '-' ? -1 : 1) * (Number(offset[2]) * 60 + Number(offset[3]));
			return utc => wallMinute(utc, shift);
		}
		if (offsets?.length) {
			let fallback;
			return utc => {
				const span = offsets.find(([start, end]) => start <= utc && utc < end);
				if (span) return wallMinute(utc, span[2]);
				try { fallback ??= siteMinutes(zone); }
				catch { return NaN; }
				return fallback(utc);
			};
		}
		const format = new Intl.DateTimeFormat('en-GB', {
			timeZone:zone, hourCycle:'h23', hour:'2-digit', minute:'2-digit'
		});
		return utc => minute(format.format(utc * 60000));
	}

	function clock(config) {
		const {spans} = timeline(config.schedule, config.allowSnow, config.base);
		if (!spans) return null;
		let local;
		try { local = siteMinutes(config.zone, config.offsets); }
		catch { return null; } // Unknown zone in this browser. Use the configured fallback.
		return now => {
			const utc = Math.floor(now / 60000);
			const at = local(utc);
			const current = spans.find(s => s.start <= at && at < s.end);
			if (!current) return null;
			// Skip adjacent equal weather and the midnight seam.
			const different = s => s.weather !== current.weather;
			const next = spans.find(s => s.start > at && different(s)) || spans.find(different);
			if (!next) return {weather:current.weather};
			let delta = (next.start - at + day) % day;
			// A DST gap or fold intervenes. Wake at the offset transition itself,
			// then resolve the actual wall time, including a repeated hour.
			if (local(utc + delta) !== next.start) {
				let lo = 0;
				while (delta - lo > 1) {
					const mid = Math.floor((lo + delta) / 2);
					if (local(utc + mid) === (at + mid) % day) lo = mid;
					else delta = mid;
				}
			}
			return {weather:current.weather, until:(utc + delta) * 60000};
		};
	}
	return {timeline, clock, minute, time};
})();
