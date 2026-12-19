(() => {
	const config = window.tenkinokoWeather;
	const root = document.documentElement;
	const stage = document.querySelector('.sky-stage');
	const backdrop = stage?.querySelector('.sky-backdrop');
	const layer = document.querySelector('.sky-stage .weather, .tk-news-sky, .tk-post-sky');
	if (!config?.scene || !layer || (config.scenes && !backdrop)) return;

	const button = stage?.querySelector('.weather-switch');
	const reset = stage?.querySelector('.weather-auto');
	const credit = stage?.querySelector('.weather-credit');
	const modes = Object.keys(config.labels);
	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	const life = new AbortController();
	const options = {signal: life.signal};
	let active = config.masthead ? root.dataset.masthead : root.dataset.weather;
	let wanted = active;
	let pending = null;
	let fade = null;
	let particles = null;
	let particlesLoading = false;
	let ready = false;
	let suspended = false;
	let base = config.base;
	let committedChoice = config.choice;
	let failedMode = '';

	function nextMode() {
		const index = (modes.indexOf(wanted) + 1) % modes.length;
		return modes[index] === failedMode ? modes[(index + 1) % modes.length] : modes[index];
	}

	function controls() {
		if (button) {
			button.hidden = false;
			button.querySelector('span').textContent = config.labels[active];
			button.setAttribute('aria-label', '当前' + config.labels[active] + '，切换至' + config.labels[nextMode()]);
			reset.textContent = config.resetText;
			reset.hidden = !config.choice;
		}
		if (credit) credit.hidden = !!config.choice || active !== config.observed;
	}

	function particleMode() {
		// The renderer and saved rain controls retain their original parameter key.
		const effect = active === 'rainy' ? 'rain' : active;
		return ready && !suspended && !document.hidden && !reduced.matches &&
			config.intensity > 0 && config.effects?.[effect]?.count > 0 ? effect : '';
	}

	function precipitation() {
		const mode = particleMode();
		if (particles) {
			particles.setMode(mode, config);
		} else if (mode && config.particles && !particlesLoading) {
			particlesLoading = true;
			import(config.particles).then(module => {
				particlesLoading = false;
				if (life.signal.aborted || !particleMode()) return;
				particles = module.createPrecipitation(layer);
				precipitation();
			}).catch(() => { particlesLoading = false; });
		}
	}

	if (config.preview) {
		config.previewParticles = (effects, adaptive, intensity, quality) => {
			config.quality = quality;
			config.effects = effects;
			config.adaptive = adaptive;
			config.intensity = intensity;
			document.body.classList.toggle('tk-dry', !effects);
			precipitation();
		};
	}
	if (config.masthead) {
		// Adding nodes to the body makes WordPress rebind comment shortcuts.
		const previous = layer.querySelector('.tk-sky-fade');
		config.beforePaint = () => {
			finishFade();
			if (!previous || !config.motion || reduced.matches || document.hidden || !previous.animate) return;
			const bounds = layer.getBoundingClientRect();
			if (bounds.bottom <= 0 || bounds.top >= innerHeight) return;
			const style = config.scene === 'post'
				? getComputedStyle(layer.parentElement, '::before') : getComputedStyle(layer);
			previous.style.background = style.background;
			previous.hidden = false;
			crossfade(previous, previous, [1, 0]);
		};
		config.onPaint = mode => {
			active = mode;
			precipitation();
		};
	}

	function crossfade(old, target, opacity) {
		const animation = target.animate({opacity}, {duration:420, easing:'ease-in-out'});
		fade = {old, animation};
		animation.onfinish = finishFade;
	}

	function finishFade() {
		if (!fade) return;
		const {old, animation} = fade;
		fade = null;
		animation.onfinish = null;
		animation.cancel();
		if (config.masthead) {
			old.hidden = true;
			old.style.background = '';
		} else old.remove();
	}

	function discardPending() {
		if (!pending) return;
		const picture = pending;
		pending = null;
		picture.querySelector('img').removeAttribute('src');
		picture.querySelector('source').removeAttribute('srcset');
	}

	function stockSunny(picture) {
		const img = picture.querySelector('img');
		const [full, small] = config.stockSun;
		img.src = (img.currentSrc || img.src) === small ? full : small;
		picture.querySelector('source').removeAttribute('srcset');
	}

	async function decodePicture(picture) {
		const image = picture.querySelector('img');
		try {
			await image.decode();
		} catch (error) {
			if (pending !== picture || picture.dataset.sky !== 'sunny') throw error;
			stockSunny(picture);
			await image.decode();
		}
	}

	async function show(mode) {
		if (config.masthead) {
			config.showMasthead(mode);
			return;
		}
		if (mode === wanted && pending) {
			controls();
			return;
		}
		discardPending();
		wanted = mode;
		controls();
		if (mode === active) {
			committedChoice = config.choice;
			return;
		}
		const picture = config.picture(mode);
		pending = picture;
		try {
			await decodePicture(picture);
		} catch {
			if (pending !== picture) return;
			pending = null;
			wanted = active;
			failedMode = mode;
			if (config.choice === mode) config.choose(committedChoice || null);
			else if (mode !== base) show(base);
			controls();
			return;
		}
		if (pending !== picture || suspended) return;
		pending = null;
		finishFade();
		const previous = backdrop.querySelector('picture');
		previous.setAttribute('aria-hidden', 'true');
		backdrop.append(picture);
		active = mode;
		committedChoice = config.choice;
		failedMode = '';
		if (mode === config.base) base = mode;
		root.dataset.weather = mode;
		document.body.classList.toggle('is-raining', mode === 'rainy');
		precipitation();
		controls();
		if (config.motion && !reduced.matches && picture.animate) {
			crossfade(previous, picture, [0, 1]);
		} else {
			previous.remove();
		}
	}

	button?.addEventListener('click', () => config.choose(nextMode()), options);
	reset?.addEventListener('click', () => {
		config.choose(null);
		button.focus({preventScroll: true});
	}, options);
	reduced.addEventListener('change', () => {
		if (reduced.matches) finishFade();
		precipitation();
	}, options);
	document.addEventListener('visibilitychange', precipitation, options);
	window.addEventListener('pagehide', e => {
		suspended = true;
		discardPending();
		finishFade();
		precipitation();
		if (!e.persisted) {
			particles?.destroy();
			life.abort();
		}
	}, options);
	window.addEventListener('pageshow', e => {
		if (e.persisted) {
			suspended = false;
			precipitation();
		}
	}, options);
	config.watch(show, life.signal);
	precipitation();

	const first = backdrop?.querySelector('img');
	const firstMode = active;
	function initialError() {
		if (active !== firstMode || wanted !== firstMode) return;
		if (firstMode === 'sunny' && base === 'sunny') {
			stockSunny(backdrop.querySelector('picture'));
			return;
		}
		failedMode = firstMode;
		committedChoice = '';
		if (firstMode === base) base = 'sunny';
		if (config.choice) config.choose(null);
		else show(base);
	}
	if (first?.complete) {
		if (!first.naturalWidth) initialError();
	} else if (first) {
		first.addEventListener('error', initialError, {once: true});
		first.addEventListener('load', event => event.currentTarget.removeEventListener('error', initialError), {once: true});
	}

	// Give the first frame a paint before starting optional network work.
	async function loaded() {
		// An eager article cover can still be decoding after window.load. Let the
		// existing image finish before competing for the first paint with snow.
		if (config.scene === 'post' && !document.hidden && !reduced.matches &&
			['rainy', 'snowy'].includes(root.dataset.weather)) {
			const cover = document.querySelector('img.wp-post-image[loading="eager"]');
			if (cover?.complete && cover.naturalWidth) {
				try { await cover.decode(); } catch { /* Source changed while resizing. */ }
			}
		}
		if (life.signal.aborted) return;
		requestAnimationFrame(() => requestAnimationFrame(() => {
			const start = () => {
				if (life.signal.aborted) return;
				ready = true;
				precipitation();
			};
			if ('requestIdleCallback' in window) requestIdleCallback(start, {timeout: 1000});
			else setTimeout(start, 0);
		}));
	}
	if (config.particles) {
		if (document.readyState === 'complete') loaded();
		else window.addEventListener('load', loaded, {once: true, signal: life.signal});
	}
})();
