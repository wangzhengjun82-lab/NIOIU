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
		const manual = preference(now);
		config.choice = manual?.value || '';
		config.observed = '';
		if (config.forced) return {weather:config.forced};
		if (manual) return {weather:manual.value, until:manual.expires};

		const current = live?.read();
		const actual = current?.weather;
		if (actual && (actual === 'snowy' ? config.smart : config.policy === 'live')) {
			config.observed = actual;
			return {weather:actual, until:current.expires};
		}
		const period = clock?.(now);
		const until = Math.min(period?.until ?? Infinity, current?.expires ?? Infinity);
		return {weather:period?.weather || config.base, until, query:live && !current};
	}

	if (config.preview && valid(config.draft)) memory = {value:config.draft, expires:Date.now() + week};
	const initial = resolve().weather;
	root.dataset.weather = initial;
	config.choose = value => {
		if (!config.manual) return;
		value = normalize(value);
		write(valid(value) ? {value, expires:Date.now() + week} : null);
		config.refresh();
	};

	config.watch = (paint, signal) => {
		let previous, choice, observed;
		function refresh() {
			clearTimeout(timer);
			if (suspended || document.hidden || signal.aborted) {
				live?.cancel();
				return;
			}
			const state = resolve();
			if (state.query) live.query();
			else live?.cancel();
			if (Number.isFinite(state.until)) {
				timer = setTimeout(refresh, Math.max(1, Math.min(week, state.until - Date.now() + 1)));
			}
			if (previous === state.weather && choice === config.choice && observed === config.observed) return;
			previous = state.weather;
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
		};
		window.addEventListener('pagehide', hide, {signal});
		window.addEventListener('pageshow', e => {
			if (!e.persisted) return;
			suspended = false;
			previous = undefined;
			refresh();
		}, {signal});
		document.addEventListener('visibilitychange', refresh, {signal});
		signal.addEventListener('abort', hide, {once:true});
		refresh();
	};

	if (config.scene === 'light') {
		const life = new AbortController();
		config.watch(mode => {
			if (root.dataset.weather !== mode) root.dataset.weather = mode;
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
})();
