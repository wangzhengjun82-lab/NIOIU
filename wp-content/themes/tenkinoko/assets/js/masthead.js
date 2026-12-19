// Keep the last decoded artwork, palette and precipitation together.
(() => {
	const root = document.documentElement;
	const config = window.tenkinokoWeather;
	const {base, files, small} = config.masthead;
	const compact = matchMedia(small);
	let displayed = '';
	let requested = '';
	let pending = null;
	let recovery = null;

	// Suppress the CSS-only fallback before the browser encounters the masthead.
	root.dataset.masthead = 'loading';

	function source(mode, narrow) {
		return base + files[mode] + (narrow ? '-small.webp' : '.webp');
	}
	// Start the matching artwork before blocking stylesheets and list thumbnails.
	config.preload(source(root.dataset.weather, compact.matches));

	function cancelRecovery() {
		recovery?.abort();
		recovery = null;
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
		for (const size of [narrow, !narrow]) {
			image.src = source(mode, size);
			try {
				await image.decode();
			} catch {
				if (pending !== image) return;
				continue;
			}
			if (pending !== image) return;
			pending = null;
			if (displayed && root.dataset.masthead !== mode) config.beforePaint?.();
			displayed = image.src;
			document.body.classList.toggle('is-raining', mode === 'rainy');
			root.style.setProperty('--masthead-image', 'url("' + displayed + '")');
			root.dataset.masthead = mode;
			config.onPaint?.(mode);
			return;
		}
		pending = null;
		if (!displayed) delete root.dataset.masthead;
		if (allowRecovery) awaitRecovery(mode, narrow);
	}

	config.showMasthead = mode => {
		if (!Object.hasOwn(files, mode)) return;
		const url = source(mode, compact.matches);
		if (url === requested) return;
		requested = url;
		cancelRecovery();
		pending?.removeAttribute('src');
		pending = null;
		if (root.dataset.weather !== mode) {
			root.dataset.weather = mode;
			// Keep the decoded image but never animate a superseded scene.
			config.onPaint?.(root.dataset.masthead === mode ? mode : '');
		}
		if (!displayed) document.body.classList.toggle('is-raining', mode === 'rainy');
		if (url !== displayed) load(mode, compact.matches);
	};

	const sync = () => config.showMasthead(root.dataset.weather);
	config.mountInterior = sync;
	compact.addEventListener('change', sync);
	window.addEventListener('pagehide', event => {
		if (event.persisted) return;
		compact.removeEventListener('change', sync);
		cancelRecovery();
		pending?.removeAttribute('src');
		pending = null;
	});
})();
