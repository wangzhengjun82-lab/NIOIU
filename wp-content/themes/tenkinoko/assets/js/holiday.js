// Runs before the existing weather preload. Only timezone-independent UTC arithmetic.
// The weather watcher owns the only wake-up timer, including the Beijing midnight.
(() => {
	const config = window.tenkinokoWeather;
	const root = document.documentElement;
	const {rules, years} = config.calendar;
	const offset = 8 * 3600000, day = 86400000;
	const sheets = new Map();
	// The profile date stays on the server. The active account may change in
	// another tab before the existing Beijing-midnight timer wakes.
	const birthday = rules.find(rule => rule.id === 'birthday');
	let personal = config.calendar.personal;
	let checking;
	let restorePrivate;
	// The renderer keeps the last decoded artwork until the next one loads.
	// Don't expose it while the returning tab's account is still unverified.
	function withholdBirthday() {
		if (restorePrivate || !personal?.active || config.paintedHoliday !== birthday) return;
		config.finishFade?.();
		const art = root.style.getPropertyValue('--masthead-image');
		const picture = document.querySelector('.sky-backdrop [data-sky="birthday"]');
		const canvas = document.querySelector('.sky-stage .weather canvas');
		if (picture) picture.hidden = true;
		if (canvas) canvas.hidden = true;
		root.style.removeProperty('--masthead-image');
		delete root.dataset.holiday;
		if (picture) root.dataset.weather = config.base;
		restorePrivate = verified => {
			if (canvas) canvas.hidden = false;
			if (!verified) return;
			if (picture) picture.hidden = false;
			if (art) root.style.setProperty('--masthead-image', art);
			delete root.dataset.weather;
			root.dataset.holiday = birthday.id;
		};
	}
	async function checkBirthday() {
		if (checking || document.hidden || !config.calendar.check) return;
		withholdBirthday();
		config.calendar.personal = null;
		const request = new AbortController();
		checking = request;
		let status = null;
		try {
			const response = await fetch(config.calendar.check, {
				cache:'no-store', credentials:'same-origin', signal:request.signal
			});
			const result = await response.json();
			if (request.signal.aborted) return;
			if (response.ok && result?.success && typeof result.data?.active === 'boolean' && Number.isInteger(result.data.day)) {
				status = result.data;
			}
			// WordPress returns 400 with body 0 after logout and omits data on opt-out.
			if ((response.status === 400 && result === 0) || (response.ok && result?.success && result.data == null)) {
				delete config.calendar.check;
			}
		} catch { /* An unverified private override must not survive a failed check. */ }
		if (request.signal.aborted) return;
		personal = config.calendar.personal = status;
		config.refresh?.();
		if (restorePrivate && config.holiday === birthday && navigator.onLine !== false) {
			restorePrivate(true);
			restorePrivate = null;
		}
		checking = null;
	}
	if (personal) {
		let away = document.hidden;
		const leave = () => {
			away = true;
			checking?.abort();
			checking = null;
		};
		const resume = () => {
			if (!away || document.hidden) return;
			away = false;
			checkBirthday();
		};
		window.addEventListener('blur', leave);
		window.addEventListener('focus', resume);
		document.addEventListener('visibilitychange', () => document.hidden ? leave() : resume());
		window.addEventListener('pagehide', leave);
		window.addEventListener('pageshow', event => { if (event.persisted) resume(); });
		window.addEventListener('online', checkBirthday);
	}
	const mobile = config.scene === 'home' && matchMedia(config.phoneMedia);
	function frameHome() {
		const image = config.paintedHoliday?.art;
		const key = mobile.matches ? 'phone' : 'desk';
		root.toggleAttribute('data-holiday-upload', !!image?.stock?.[key]);
	}
	if (mobile) mobile.addEventListener('change', frameHome);
	if (rules.some(rule => rule.intro)) {
		// A single entrance per document, never a second continuous animation.
		const reduced = matchMedia('(prefers-reduced-motion: reduce)');
		const enter = () => {
			const sky = document.querySelector('.tk-news-sky');
			if (!sky || !config.paintedHoliday?.intro || reduced.matches || document.hidden ||
				sky.getBoundingClientRect().bottom <= 0 || !window.IntersectionObserver) return;
			const life = new AbortController();
			const options = {signal:life.signal};
			const finish = () => {
				sky.classList.remove('tk-lights-enter');
				observer.disconnect();
				life.abort();
			};
			const observer = new IntersectionObserver(([entry]) => { if (!entry.isIntersecting) finish(); });
			observer.observe(sky);
			document.addEventListener('visibilitychange', finish, options);
			window.addEventListener('pagehide', finish, options);
			reduced.addEventListener('change', finish, options);
			sky.addEventListener('animationend', finish, options);
			sky.addEventListener('animationcancel', finish, options);
			sky.classList.add('tk-lights-enter');
			setTimeout(finish, 850);
		};
		document.addEventListener('DOMContentLoaded', enter, {once:true});
	}
	// Same packed HKO month lengths as inc/lunar.php. Do not repeat a festival
	// in a leap month, or guess dates beyond the published tables.
	function lunarDay(local) {
		if (!years) return null;
		let year = local.getUTCFullYear();
		if (year < 1901 || year > 2100) return null;
		for (let i = 0; i < 2 && year >= 1901; i++, year--) {
			const start = (year - 1901) * 5;
			const code = parseInt(years.slice(start, start + 5), 36);
			let days = Math.floor((local - Date.UTC(year, 0, 1)) / day) - (code >> 17);
			if (days < 0) continue;
			const leap = (code >> 13) & 15;
			for (let k = 0; k < (leap ? 13 : 12); k++) {
				const length = 29 + ((code >> k) & 1);
				if (days < length) {
					if (leap && k === leap) return null;
					const month = leap && k > leap ? k : k + 1;
					return String(month).padStart(2, '0') + '-' + String(days + 1).padStart(2, '0');
				}
				days -= length;
			}
		}
		return null;
	}
	function pruneSheets(next) {
		for (const [rule, link] of sheets) {
			if (rule === next || rule === config.paintedHoliday) continue;
			link.remove();
			sheets.delete(rule);
		}
	}
	config.holidayAt = now => {
		const local = new Date(now + offset);
		const today = Math.floor((now + offset) / day);
		// Keep the private artwork hidden until the network can supply a replacement.
		if (restorePrivate && navigator.onLine === false) {
			config.midnight = (today + 1) * day - offset;
			return config.holiday;
		}
		if (personal && personal.day !== today) checkBirthday();
		const mine = personal?.day === today && personal.active;
		const active = mine ? birthday : rules.find(({start, end, preview, lunar}) => {
			if (preview) return true;
			if (!start) return false;
			const date = lunar ? lunarDay(local) : local.toISOString().slice(5, 10);
			return date && (start <= end ? date >= start && date <= end : date >= start || date <= end);
		}) || null;
		config.midnight = active?.preview ? Infinity : (today + 1) * day - offset;
		pruneSheets(active);
		if (active && !sheets.has(active)) {
			const sheet = document.createElement('link');
			sheet.rel = 'stylesheet';
			sheet.href = active.css;
			sheet.setAttribute('blocking', 'render');
			sheets.set(active, sheet);
			document.head.append(sheet);
		}
		return active;
	};
	// Commit colors and particle settings with the decoded picture, including
	// transitions from an ordinary snowy day to the same weather on a holiday.
	config.paintHoliday = holiday => {
		if (restorePrivate) {
			restorePrivate(holiday === birthday);
			restorePrivate = null;
		}
		for (const name of Object.keys(config.paintedHoliday?.colors || {})) {
			root.style.removeProperty('--holiday-' + name);
		}
		config.paintedHoliday = holiday;
		pruneSheets(holiday);
		if (mobile) frameHome();
		if (holiday) root.dataset.holiday = holiday.id;
		else delete root.dataset.holiday;
		for (const [name, value] of Object.entries(holiday?.colors || {})) {
			root.style.setProperty('--holiday-' + name, value);
		}
	};
})();
