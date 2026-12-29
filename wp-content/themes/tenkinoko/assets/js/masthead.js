// Keep the last decoded artwork and palette together, even without particles.
(() => {
	const root = document.documentElement;
	const config = window.tenkinokoWeather;
	const {base, files, small} = config.masthead;
	const compact = matchMedia(small);
	const phone = config.calendar && matchMedia('(max-width: 720px)');
	const narrowView = () => config.holiday ? phone.matches : compact.matches;
	let displayed = '';
	let requested = '';
	let pending = null;
	let recovery = null;

	// Suppress the CSS-only fallback before the browser encounters the masthead.
	root.dataset.masthead = 'loading';

	function source(mode, narrow, holiday = config.holiday) {
		if (holiday) return holiday.art[narrow ? 'phone' : 'desk'];
		if (narrow && config.masthead.compact?.[mode]) return base + config.masthead.compact[mode] + '.webp';
		return base + files[mode] + (narrow ? '-small.webp' : '.webp');
	}
	// Start the matching artwork before blocking stylesheets and list thumbnails.
	config.preload(source(config.mode, narrowView()));

	function cancelRecovery() {
		recovery?.abort();
		recovery = null;
	}

	function beforePaint(mode) {
		config.finishFade();
		if (!config.canBlend()) return;
		// Reuse the existing span so WordPress does not rebind comment shortcuts.
		const previous = document.querySelector('.tk-news-sky > .tk-sky-fade, .tk-post-sky > .tk-sky-fade');
		if (!previous) return;
		const layer = previous.parentElement;
		const bounds = layer.getBoundingClientRect();
		if (bounds.bottom <= 0 || bounds.top >= innerHeight) return;
		const style = config.scene === 'post'
			? getComputedStyle(layer.parentElement, '::before') : getComputedStyle(layer);
		previous.style.background = style.background;
		previous.hidden = false;
		config.crossfade(previous, previous, [1, 0]);
		if (config.scene === 'news' && (root.dataset.masthead === 'rainy' || mode === 'rainy')) {
			config.blendTint(document.body);
		}
	}

	// One more pair of attempts after connectivity or visibility returns.
	// A newer target cancels these listeners as well as any pending decode.
	function awaitRecovery(mode, narrow) {
		recovery = new AbortController();
		const options = {signal:recovery.signal};
		const resume = () => {
			if (document.hidden || navigator.onLine === false) return;
			cancelRecovery();
			load(mode, narrow, false);
		};
		window.addEventListener('online', resume, options);
		document.addEventListener('visibilitychange', resume, options);
		window.addEventListener('pageshow', e => { if (e.persisted) resume(); }, options);
	}

	async function load(mode, narrow, allowRecovery = true) {
		const image = new Image();
		pending = image;
		if (!displayed) image.fetchPriority = 'high';
		const holiday = config.holiday;
		const stock = holiday?.art.stock?.[narrow ? 'phone' : 'desk'];
		const candidates = [source(mode, narrow), stock, source(mode, !narrow)];
		if (holiday && Object.hasOwn(files, mode)) candidates.push(source(mode, narrow, null));
		for (const url of new Set(candidates.filter(Boolean))) {
			image.src = url;
			try {
				await image.decode();
			} catch {
				if (pending !== image) return;
				continue;
			}
			if (pending !== image) return;
			if (displayed && config.fade) await config.settle();
			if (pending !== image) return;
			pending = null;
			if (displayed && (root.dataset.masthead !== mode || config.paintedHoliday !== holiday)) beforePaint(mode);
			displayed = image.src;
			config.paintHoliday?.(holiday);
			root.toggleAttribute('data-holiday-upload', !!stock && url === candidates[0]);
			document.body.classList.toggle('is-raining', mode === 'rainy');
			root.style.setProperty('--masthead-image', 'url("' + displayed + '")');
			root.dataset.masthead = mode;
			config.onPaint?.(mode);
			return;
		}
		pending = null;
		if (!displayed) {
			delete root.dataset.masthead;
			config.onPaint?.(mode);
		}
		else if (root.dataset.masthead !== mode) config.onPaint?.('');
		if (allowRecovery) awaitRecovery(mode, narrow);
	}

	config.showMasthead = mode => {
		if (!config.holiday && !Object.hasOwn(files, mode)) return;
		const narrow = narrowView();
		const url = source(mode, narrow);
		const key = (config.holiday?.id || '') + ':' + url;
		if (key === requested) return;
		requested = key;
		cancelRecovery();
		pending?.removeAttribute('src');
		pending = null;
		if (config.mode !== mode) {
			config.setSceneMode(mode);
			// Keep the last complete scene while the next image is in flight.
			if (root.dataset.masthead === mode) config.onPaint?.(mode);
		}
		if (!displayed) document.body.classList.toggle('is-raining', mode === 'rainy');
		if (url !== displayed || config.paintedHoliday !== config.holiday) load(mode, narrow);
	};

	const sync = () => config.showMasthead(config.mode);
	const life = new AbortController();
	config.mountInterior = () => config.watch(config.showMasthead, life.signal);
	compact.addEventListener('change', sync);
	phone?.addEventListener('change', sync);
	window.addEventListener('pagehide', event => {
		if (event.persisted) return;
		life.abort();
		compact.removeEventListener('change', sync);
		phone?.removeEventListener('change', sync);
		cancelRecovery();
		pending?.removeAttribute('src');
		pending = null;
	});
})();
