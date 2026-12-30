(() => {
	const config = window.tenkinokoWeather;
	const root = document.documentElement;
	const stage = document.querySelector('.sky-stage');
	const backdrop = stage?.querySelector('.sky-backdrop');
	const layer = document.querySelector('.sky-stage .weather, .tk-news-sky, .tk-post-sky');
	if (!config?.scene || !layer || (config.scenes && !backdrop)) return;

	const button = stage?.querySelector('.weather-switch');
	const reset = stage?.querySelector('.weather-auto');
	const status = stage?.querySelector('.weather-status');
	const modes = Object.keys(config.labels);
	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	const life = new AbortController();
	const options = {signal: life.signal};
	let active = config.masthead ? root.dataset.masthead : config.mode;
	let wanted = active;
	let wantedHoliday = config.holiday;
	let pending = null;
	let particles = null;
	let particlesLoading = false;
	let snowStyle, snowRequest;
	let decorationSource, decoration;
	let running = '';
	let particleFade = null;
	let enterTimer = 0;
	let ready = false;
	let startup = null;
	let suspended = false;
	let base = config.base;
	let committedChoice = config.choice;
	let failedMode = '';
	const {canBlend, crossfade, blendTint, finishFade} = config;

	function nextMode() {
		const index = (modes.indexOf(wanted) + 1) % modes.length;
		return modes[index] === failedMode ? modes[(index + 1) % modes.length] : modes[index];
	}

	function controls() {
		if (config.holiday || !config.labels[active]) {
			if (button) {
				button.hidden = reset.hidden = true;
				button.removeAttribute('aria-busy');
			}
			if (status) status.textContent = '';
			return;
		}
		if (button) {
			button.hidden = false;
			const label = button.querySelector('span');
			const waiting = wanted !== active;
			if (label.textContent !== config.labels[active]) label.textContent = config.labels[active];
			const message = waiting && status ? status.dataset.loading + config.labels[wanted] : '';
			if (status && status.textContent !== message) status.textContent = message;
			if (waiting) button.setAttribute('aria-busy', 'true');
			else button.removeAttribute('aria-busy');
			button.setAttribute('aria-label', '当前' + config.labels[active] + (message ? '，' + message : '') + '，切换至' + config.labels[nextMode()]);
			if (reset.textContent !== config.resetText) reset.textContent = config.resetText;
			reset.hidden = !config.choice;
		}
	}

	function particleConfig() {
		const event = config.paintedHoliday;
		if (!event?.weather || !config.effects) return config;
		const effect = event.weather === 'rainy' ? 'rain' : event.weather;
		if (!config.effects[effect]) return config;
		const effects = {...config.effects, [effect]:{...config.effects[effect], count:event.count}};
		const style = event.art.snowStyle === snowRequest && !root.hasAttribute('data-holiday-upload') ? snowStyle : null;
		return {...config, effects, snowStyle:style};
	}

	function particleMode() {
		if (suspended || document.hidden || reduced.matches) return '';
		const holiday = config.paintedHoliday;
		// Page-specific opt-ins apply only to ordinary mastheads. Festive
		// headers keep their own still artwork and optional one-time intro.
		if (config.masthead && holiday) return '';
		if (holiday && !holiday.weather) return holiday.art.stars ? 'stars' : holiday.art.packets ? 'packets' : '';
		// The renderer and saved rain controls retain their original parameter key.
		const effect = active === 'rainy' ? 'rain' : active;
		if (config.intensity > 0 && particleConfig().effects?.[effect]?.count > 0) return effect;
		return '';
	}

	function cancelParticleFade() {
		if (!particleFade) return;
		particleFade.onfinish = null;
		particleFade.cancel();
		particleFade = null;
	}

	// All effects share the canvas, visibility checks and frame scheduler.
	function precipitation() {
		let mode = particleMode();
		clearTimeout(enterTimer);
		if (!ready) {
			if (!mode) startup?.abort();
			else if (config.particles && !startup) prepareParticles();
			return;
		}
		// Only load the ornament after the corresponding home has painted.
		// Discard late imports on a calendar change or while motion is paused.
		const source = (mode === 'packets' || mode === 'stars') && config.paintedHoliday.art[mode];
		if (source !== decorationSource) {
			decorationSource = source;
			decoration = null;
			if (source) import(source.url).then(module => {
				if (life.signal.aborted || decorationSource !== source || decoration) return;
				const create = module.createStars || module.createPackets;
				decoration = create(source, config.paintedHoliday.colors);
				precipitation();
			}).catch(() => { /* The weather layer can work without the ornament. */ });
		}
		// Only the stock holiday home provides a texture. Never delay the
		// standard renderer or apply a late import to a different scene.
		const url = mode === 'snowy' && config.paintedHoliday?.art.snowStyle;
		if (url && url !== snowRequest && !root.hasAttribute('data-holiday-upload')) {
			snowRequest = url;
			snowStyle = null;
			import(url).then(module => {
				if (life.signal.aborted || snowRequest !== url) return;
				snowStyle = module.createSnowStyle();
				if (config.paintedHoliday?.art.snowStyle === url && particleMode()) precipitation();
			}).catch(() => { /* Retain the built-in snow if the optional texture is unavailable. */ });
		}
		if (particles) {
			if (source && !decoration) mode = '';
			const canvas = layer.querySelector('canvas');
			const blend = config.fade && canBlend();
			// Retire the old effect at the scene boundary. Rain or snow must
			// never paint over Spring, nor envelopes over the returning sky.
			if (running && running !== mode && (running === 'packets' || running === 'stars' || (config.paintedHoliday && (config.masthead || !config.paintedHoliday.weather)))) {
				cancelParticleFade();
				particles.setMode('', config);
				running = '';
			}
			if (running && running !== mode && blend) {
				const opacity = particleFade ? Number(getComputedStyle(canvas).opacity) : 1;
				cancelParticleFade();
				particleFade = canvas.animate({opacity:[opacity, 0]}, {duration:160, fill:'forwards'});
				particleFade.onfinish = () => {
					particles.setMode('', config);
					running = '';
					precipitation();
				};
				return;
			}
			cancelParticleFade();
			if (mode && !running && blend) {
				const delay = 340 - config.fade.animation.currentTime;
				if (delay > 8) {
					enterTimer = setTimeout(precipitation, delay);
					return;
				}
			}
			particles.setMode(mode, particleConfig(), decoration);
			if (mode && !running && canBlend()) {
				particleFade = canvas.animate({opacity:[0, 1]}, {duration:540, easing:'ease-in-out'});
				particleFade.onfinish = () => { particleFade = null; };
			}
			running = mode;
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
		config.onPaint = mode => {
			active = mode;
			precipitation();
		};
	}

	function discardPending() {
		if (!pending) return;
		const image = pending;
		pending = null;
		if (!image.complete) image.removeAttribute('src');
	}

	async function decodePicture(image, mode, source) {
		let url = source;
		while (url) {
			image.src = url;
			try {
				await image.decode();
				return url !== source;
			} catch (error) {
				if (pending !== image) throw error;
				if (source !== config.homeSource(mode)) return false;
				url = config.alternate(mode, url);
				if (!url) throw error;
			}
		}
	}

	async function show(mode) {
		if (mode === wanted && pending && wantedHoliday === config.holiday) {
			controls();
			return;
		}
		discardPending();
		wanted = mode;
		wantedHoliday = config.holiday;
		controls();
		if (mode === active && config.paintedHoliday === wantedHoliday) {
			committedChoice = config.choice;
			return;
		}
		const image = new Image();
		pending = image;
		let fallback;
		try {
			if (config.fade) await config.settle();
			if (pending !== image) return;
			let source;
			do {
				source = config.homeSource(mode);
				fallback = await decodePicture(image, mode, source);
			} while (pending === image && source !== config.homeSource(mode));
		} catch {
			// Navigation can reject both decodes just before pagehide. Only roll
			// back a saved preference if this page is still painting that request.
			if (pending !== image) return;
			await new Promise(resolve => requestAnimationFrame(resolve));
			if (pending !== image || suspended) return;
			pending = null;
			wanted = active;
			failedMode = mode;
			if (wantedHoliday) return;
			if (config.choice === mode) config.choose(committedChoice || null);
			else if (mode !== base) show(base);
			controls();
			if (status && wanted === active) status.textContent = config.labels[mode] + status.dataset.failed;
			return;
		}
		if (pending !== image || suspended) return;
		pending = null;
		finishFade();
		const picture = config.picture(mode, image, fallback);
		config.paintHoliday?.(wantedHoliday);
		const previous = backdrop.querySelector('picture');
		previous.setAttribute('aria-hidden', 'true');
		backdrop.append(picture);
		const rainChanged = (active === 'rainy') !== (mode === 'rainy');
		const tint = rainChanged && canBlend() ? getComputedStyle(layer).backgroundColor : null;
		document.body.classList.toggle('is-raining', mode === 'rainy');
		if (canBlend() && previous.querySelector('img').naturalWidth) {
			crossfade(previous, picture, [0, 1]);
			if (tint && tint !== getComputedStyle(layer).backgroundColor) blendTint(layer, tint);
		} else previous.remove();
		active = mode;
		committedChoice = config.choice;
		failedMode = '';
		if (mode === config.base) base = mode;
		config.setSceneMode(mode);
		precipitation();
		controls();
	}

	button?.addEventListener('click', () => config.choose(nextMode()), options);
	reset?.addEventListener('click', () => {
		config.choose(null);
		button.focus({preventScroll: true});
	}, options);
	if (config.calendar?.rules?.some(rule => rule.art.snowStyle)) {
		// One of the two responsive backgrounds may be an administrator upload.
		matchMedia(config.phoneMedia).addEventListener('change', () => {
			if (config.paintedHoliday) precipitation();
		}, options);
	}
	reduced.addEventListener('change', precipitation, options);
	document.addEventListener('visibilitychange', precipitation, options);
	window.addEventListener('pagehide', e => {
		suspended = true;
		discardPending();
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
	if (!config.masthead) config.watch(show, life.signal);
	precipitation();

	const first = backdrop?.querySelector('img');
	// Also catch a failed responsive source change after a rotation.
	function imageError(image) {
		const picture = image.parentElement;
		if (!picture || picture.dataset.sky !== active || image.naturalWidth) return;
		image.setAttribute('aria-hidden', 'true');
		if (config.retry(active, image)) return;
		if (config.holiday || active !== wanted || (active === 'sunny' && base === 'sunny')) return;
		failedMode = active;
		committedChoice = '';
		if (active === base) base = 'sunny';
		if (config.choice) config.choose(null);
		if (wanted === active) show(base);
	}
	backdrop?.addEventListener('error', event => imageError(event.target), {capture:true, signal:life.signal});
	backdrop?.addEventListener('load', event => event.target.removeAttribute('aria-hidden'), {capture:true, signal:life.signal});
	if (first?.complete && !first.naturalWidth) imageError(first);

	// Interior artwork is already decoded by masthead.js before onPaint.
	// Give the home picture or eager cover a bounded head start, then yield a paint.
	function prepareParticles() {
		const controller = startup = new AbortController();
		const {signal} = controller;
		let frame, timer;
		signal.addEventListener('abort', () => {
			clearTimeout(timer);
			cancelAnimationFrame(frame);
			startup = null;
		}, {once:true});
		function paint() {
			if (signal.aborted || frame !== undefined) return;
			clearTimeout(timer);
			frame = requestAnimationFrame(() => {
				frame = requestAnimationFrame(() => {
					controller.abort();
					if (!particleMode() || life.signal.aborted) return;
					ready = true;
					precipitation();
				});
			});
		}
		function prepare() {
			const image = backdrop?.querySelector('picture:last-of-type img') ||
				(config.scene === 'post' && document.querySelector('img.wp-post-image[loading="eager"]'));
			if (!image) return paint();
			timer = setTimeout(paint, backdrop ? 700 : 250);
			if (image.decode) image.decode().then(paint, paint);
			else if (image.complete) paint();
			else {
				image.addEventListener('load', paint, {once:true, signal});
				image.addEventListener('error', paint, {once:true, signal});
			}
		}
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', prepare, {once:true, signal});
		else prepare();
	}
})();
