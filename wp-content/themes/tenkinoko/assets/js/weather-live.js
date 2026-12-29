// Only delivered for live weather or the optional snow check. No location in storage.
(() => {
	const config = window.tenkinokoWeather;
	if (!config.endpoint) return;
	const key = config.key + ':current';
	let cached, request, ready = false, storage = true;

	function read() {
		if (storage) {
			try { cached = JSON.parse(localStorage.getItem(key)); }
			catch { storage = false; }
		}
		if (Number.isFinite(cached?.expires) && cached.expires > Date.now() &&
			(cached.weather === null || (typeof cached.weather === 'string' && Object.hasOwn(config.labels, cached.weather)))) return cached;
		return null;
	}

	async function fetchCurrent(controller) {
		if (read() || controller.signal.aborted) return;
		const timeout = setTimeout(() => controller.abort(), 4500);
		let weather = null;
		try {
			const response = await fetch(config.endpoint, {
				method:'POST', mode:'same-origin', credentials:'omit', cache:'no-store',
				referrerPolicy:'no-referrer', signal:controller.signal
			});
			if (response.ok) {
				const data = await response.json();
				if (data.observed === true && typeof data.weather === 'string' && Object.hasOwn(config.labels, data.weather)) {
					weather = data.weather;
				}
			}
		} catch { /* Briefly cache failures so navigation cannot create a retry loop. */ }
		finally { clearTimeout(timeout); }
		if (request !== controller) return;
		cached = {weather, expires:Date.now() + (weather ? 600000 : 120000)};
		if (storage) {
			try { localStorage.setItem(key, JSON.stringify(cached)); }
			catch { storage = false; }
		}
	}

	async function query() {
		if (!ready || request || document.hidden) return;
		const controller = new AbortController();
		request = controller;
		// Recheck the shared cache after another tab has finished.
		const run = () => fetchCurrent(controller);
		if (navigator.locks) {
			try { await navigator.locks.request(key, {signal:controller.signal}, run); }
			catch { if (!controller.signal.aborted) await run(); }
		} else await run();
		if (request === controller) {
			request = null;
			config.refresh();
		}
	}

	function cancel() {
		request?.abort();
		request = null;
	}

	config.live = {key, read, query, cancel};
	// Colour-only pages can read observations from other tabs. Never start a lookup here.
	if (config.scene === 'light') return;
	function loaded() {
		requestAnimationFrame(() => {
			const start = () => { ready = true; config.refresh?.(); };
			if ('requestIdleCallback' in window) requestIdleCallback(start, {timeout:1000});
			else setTimeout(start, 0);
		});
	}
	if (document.readyState !== 'complete') window.addEventListener('load', loaded, {once:true});
	else loaded();
})();
