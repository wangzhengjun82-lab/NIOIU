// One decision for preloading, preference updates, time boundaries and observations.
(() => {
	const config = window.tenkinokoWeather;
	const root = document.documentElement;
	const week = 7 * 86400000;
	const valid = value => typeof value === 'string' && Object.hasOwn(config.labels, value);
	const normalize = value => value === 'sun' ? 'sunny' : value === 'rain' ? 'rainy' : value;
	const clock = config.schedule ? window.tenkinokoSchedule.clock(config) : null;
	const live = config.live;
	let storage = config.manual && !config.preview;
	let memory, timer, suspended = false;

	function write(value) {
		memory = value;
		if (!storage) return;
		try {
			if (value) localStorage.setItem(config.key, JSON.stringify(value));
			else localStorage.removeItem(config.key);
		} catch { storage = false; }
	}

	function preference(now) {
		if (!config.manual) return null;
		if (storage) {
			try {
				const raw = localStorage.getItem(config.key);
				if (raw === 'sun' || raw === 'rain') write({value:normalize(raw), expires:now + week});
				else {
					try { memory = raw ? JSON.parse(raw) : null; }
					catch { write(null); }
				}
			} catch { storage = false; }
		}
		if (!memory) return null;
		const value = normalize(memory.value);
		if (!valid(value) || !Number.isFinite(memory.expires) || memory.expires <= now) {
			write(null);
			return null;
		}
		if (value !== memory.value) write({value, expires:memory.expires});
		return memory;
	}

	function resolve() {
		const now = Date.now();
		config.holiday = config.holidayAt?.(now);
		if (config.holiday) {
			config.choice = config.observed = '';
			return {weather:config.holiday.weather, until:config.midnight};
		}
		const manual = preference(now);
		config.choice = manual?.value || '';
		config.observed = '';
		if (config.forced) return {weather:config.forced};
		if (manual) return {weather:manual.value, until:manual.expires};

		const current = live?.read();
		const actual = current?.weather;
		if (actual && (actual === 'snowy' ? config.smart : config.policy === 'live')) {
			config.observed = actual;
			return {weather:actual, until:current.expires, usesData:true};
		}
		const period = clock?.(now);
		const until = Math.min(period?.until ?? Infinity, current?.expires ?? Infinity);
		return {weather:period?.weather || config.base, until, query:live && !current, usesData:!!actual};
	}

	if (config.preview && valid(config.draft)) memory = {value:config.draft, expires:Date.now() + week};
	// A holiday can have its own scene without pretending to be a weather type.
	const sceneMode = state => state.weather ?? config.holiday.id;
	config.setSceneMode = mode => {
		config.mode = mode;
		if (valid(mode)) root.dataset.weather = mode;
		else delete root.dataset.weather;
	};
	const initial = sceneMode(resolve());
	config.paintHoliday?.(config.holiday);
	config.setSceneMode(initial);
	config.choose = value => {
		if (!config.manual || config.holiday) return;
		value = normalize(value);
		write(valid(value) ? {value, expires:Date.now() + week} : null);
		config.refresh();
	};

	config.watch = (paint, signal) => {
		let previous, choice, observed, holiday, credit;
		function refresh() {
			clearTimeout(timer);
			if (suspended || document.hidden || signal.aborted) {
				live?.cancel();
				return;
			}
			const state = resolve();
			// Smart snow also consults the observation when it keeps the regular scene.
			if (live && document.readyState !== 'loading') {
				credit ??= document.querySelector('.weather-credit');
				if (credit && credit.hidden === !!state.usesData) credit.hidden = !state.usesData;
			}
			if (state.query) live.query();
			else live?.cancel();
			const until = Math.min(state.until ?? Infinity, config.midnight ?? Infinity);
			if (Number.isFinite(until)) {
				timer = setTimeout(refresh, Math.max(1, Math.min(week, until - Date.now() + 1)));
			}
			const mode = sceneMode(state);
			if (previous === mode && choice === config.choice && observed === config.observed && holiday === config.holiday) return;
			holiday = config.holiday;
			previous = mode;
			choice = config.choice;
			observed = config.observed;
			paint(previous);
		}
		config.refresh = refresh;
		window.addEventListener('storage', e => {
			if (e.key === null || (storage && e.key === config.key) || e.key === live?.key) refresh();
		}, {signal});
		const hide = () => {
			suspended = true;
			clearTimeout(timer);
			live?.cancel();
			config.finishFade?.();
		};
		window.addEventListener('pagehide', hide, {signal});
		window.addEventListener('pageshow', e => {
			if (!e.persisted) return;
			suspended = false;
			previous = undefined;
			refresh();
		}, {signal});
		document.addEventListener('visibilitychange', () => {
			if (document.hidden) config.finishFade?.();
			refresh();
		}, {signal});
		signal.addEventListener('abort', hide, {once:true});
		refresh();
	};

	if (config.scene === 'light') {
		const life = new AbortController();
		config.watch(mode => {
			if (config.mode !== mode) config.setSceneMode(mode);
		}, life.signal);
		window.addEventListener('pagehide', e => { if (!e.persisted) life.abort(); }, {signal:life.signal});
		return;
	}
	config.preload = url => {
		const link = document.createElement('link');
		link.rel = 'preload';
		link.as = 'image';
		link.fetchPriority = 'high';
		link.href = url;
		document.head.append(link);
	};

	// A change of artwork needs only one short transition, even when the
	// page has no particle controller. Keep the same timing on all pages.
	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	config.canBlend = () => config.motion && !reduced.matches && !suspended && !document.hidden && !!root.animate;
	config.crossfade = (old, target, opacity) => {
		const animation = target.animate({opacity}, {duration:900, easing:'cubic-bezier(.4,0,.22,1)', fill:'both'});
		config.fade = {old, animation};
		animation.onfinish = config.finishFade;
	};
	config.blendTint = (element, backgroundColor = getComputedStyle(element).backgroundColor) => {
		config.fade.tint = element.animate([{backgroundColor, offset:0}], config.fade.animation.effect.getTiming());
	};
	// Finish a pending dissolve faster when the next picture is ready.
	config.settle = async () => {
		if (!config.fade) return;
		const {animation, tint} = config.fade;
		animation.updatePlaybackRate(4);
		tint?.updatePlaybackRate(4);
		try { await animation.finished; } catch { /* hidden or reduced motion */ }
	};
	config.finishFade = () => {
		if (!config.fade) return;
		const {old, animation, tint} = config.fade;
		config.fade = null;
		tint?.cancel();
		animation.onfinish = null;
		animation.cancel();
		if (config.masthead) {
			old.hidden = true;
			old.style.background = '';
		} else old.remove();
	};
	reduced.addEventListener('change', () => { if (reduced.matches) config.finishFade(); });
})();
