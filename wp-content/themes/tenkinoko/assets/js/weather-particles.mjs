// Per-scene limits are ceilings, applied in addition to the editor's count.
const scenes = {
	home: {limit:300, pixels:1500000, rate:45, size:1, pace:1},
	news: {limit:108, pixels:580000, rate:26, size:.85, pace:.79},
	post: {limit:48, pixels:280000, rate:20, size:.76, pace:.65}
};

// These tiny atlases are painted once and read on every frame. Prefer a
// software backing here to avoid cold gradient shader stalls on the first
// transition. The large, visible canvas keeps its default acceleration.
function snowAtlas(lightSky) {
	const atlas = document.createElement('canvas');
	atlas.width = 128;
	atlas.height = 32;
	const ctx = atlas.getContext('2d', {willReadFrequently:true});
	for (let i = 0; i < 4; i++) {
		ctx.save();
		ctx.translate(16 + 32 * i, 16);
		ctx.rotate(i * 1.1);
		const flake = ctx.createRadialGradient(0, 0, 1, 0, 0, 15);
		flake.addColorStop(0, '#f4faff');
		flake.addColorStop(.38, lightSky ? 'rgba(116,154,187,.56)' : 'rgba(227,241,251,.72)');
		flake.addColorStop(i === 3 ? 1 : .83, lightSky ? 'rgba(94,142,183,0)' : 'rgba(214,232,249,0)');
		ctx.fillStyle = flake;
		ctx.fillRect(-16, -16, 32, 32);
		// The occasional flake close to the lens is entirely out of focus.
		if (i !== 3) {
			ctx.fillStyle = '#f7fcff';
			ctx.beginPath();
			ctx.moveTo(-6, -2);
			ctx.lineTo(-1, -8 + i);
			ctx.lineTo(5, -4);
			ctx.lineTo(6 - i, 2);
			ctx.lineTo(0, 5);
			ctx.lineTo(-6, 3);
			ctx.fill();
		}
		ctx.restore();
	}
	return atlas;
}

function rainAtlas(lightSky) {
	const atlas = document.createElement('canvas');
	atlas.width = 48;
	atlas.height = 64;
	const ctx = atlas.getContext('2d', {willReadFrequently:true});
	for (let i = 0; i < 4; i++) {
		ctx.save();
		ctx.translate(6 + 12 * i, 0);
		// Keep the leading edge translucent even against dark storm clouds.
		ctx.scale(1, 5);
		const halo = ctx.createRadialGradient(lightSky ? -2 : 0, 7, 0, 0, 7, 6);
		halo.addColorStop(0, lightSky ? 'rgba(51,100,145,.94)' : 'rgba(184,218,241,.50)');
		halo.addColorStop(1, lightSky ? 'rgba(51,100,145,0)' : 'rgba(184,221,255,0)');
		ctx.fillStyle = halo;
		ctx.fillRect(-6, 0, 12, 13);
		ctx.scale(1, .2);
		const trail = ctx.createLinearGradient(0, 0, 0, 64);
		trail.addColorStop(0, 'rgba(186,222,255,0)');
		trail.addColorStop(.43 + .05 * i, 'rgba(201,228,245,.63)');
		trail.addColorStop(.77 + .03 * i, 'rgba(224,242,252,.92)');
		trail.addColorStop(1, 'rgba(209,230,246,0)');
		ctx.fillStyle = trail;
		if (i === 3) ctx.globalAlpha = .35;
		ctx.beginPath();
		ctx.moveTo(0, 0);
		ctx.quadraticCurveTo(3, 42, 1, 63);
		ctx.lineTo(-1, 63);
		ctx.quadraticCurveTo(-3, 42, 0, 0);
		ctx.fill();
		ctx.restore();
	}
	return atlas;
}

const clamp = value => Math.max(0, Math.min(1, value));
// Interleave distances so small crops still have depth. Only one soft near
// flake per group, with most of the movement in the two quieter planes.
const planes = [1, 0, 1, 0, 2, 0, 1, 0, 3, 1, 0, 1, 2, 0, 1, 0];

export function createPrecipitation(layer) {
	const canvas = layer.querySelector('canvas[data-weather-canvas]') || document.createElement('canvas');
	canvas.hidden = true;
	if (!canvas.parentNode) layer.append(canvas);
	const ctx = canvas.getContext('2d');
	const constrained = navigator.connection?.saveData || navigator.hardwareConcurrency <= 4 || navigator.deviceMemory <= 4;
	const pool = [];
	const textures = {};
	let sprite, snowStyle, decoration;
	let mode = '';
	let params, quality, adaptive, previewMobile, profile, strength, lightSky;
	let low, baseInterval, interval, ratioCap;
	let speed, scale, opacity, wind;
	let width = 0;
	let height = 0;
	let count = 0;
	let drawing = 0;
	let rebalancing = false;
	let seeded = 0;
	let ratio = 0;
	let frame = 0;
	let timer = 0;
	let last = 0;
	let time = 0;
	let visible = false;
	let budget = 1, budgetChanged = false;
	let lag = 0;
	let sampleStart = 0, samples = 0, slow = 0, stable = 0;

	function seed(i, initial) {
		const p = pool[i] || (pool[i] = {});
		const depth = planes[i % planes.length];
		const near = (Math.min(2, depth) + Math.random()) / 3;
		p.depth = depth;
		p.x = Math.random() * width;
		p.y = initial ? Math.random() * height : -Math.random() * 8;
		p.phase = Math.random() * Math.PI * 2;
		p.rate = .46 + Math.random() * .77;
		p.alpha = depth === 3 ? .59 : .44 + near * .46 + Math.random() * .10;
		if (mode === 'rain') {
			p.speed = 235 + near * 475;
			p.size = p.speed * (.047 + Math.random() * .017);
			p.span = 3 + near * 2.7;
		} else {
			p.speed = 10 + near * 46;
			p.size = 4.5 + near * 8 + (depth === 3 ? 6 : 0);
			p.drift = 3 + near * 11;
			p.response = .55 + Math.random() * .65;
		}
	}

	function applyBudget() {
		budgetChanged = false;
		// A rotated phone should retain the mobile density and pixel budget.
		const mobile = previewMobile ?? (width <= 600 || (width <= 960 && innerHeight <= 500));
		const target = params ? Math.min(300, params.count) * (mobile ? params.mobile / 100 : 1) : 0;
		// The Studio sample stands in for the selected viewport.
		const area = mobile ? 300000 : 1100000;
		const density = previewMobile === undefined && (adaptive || profile !== scenes.home)
			? Math.min(1, Math.sqrt(width * height / area)) : 1;
		const factor = low && adaptive ? .62 : 1;
		// Large snow settings otherwise crowd narrow crops and short headers.
		const snowLimit = adaptive && mode === 'snowy' && previewMobile === undefined
			? Math.sqrt(width * height) / 6 : 300;
		const limit = Math.min(profile.limit, low ? 120 : 300, snowLimit, target * density);
		const next = target ? Math.max(1, Math.round(limit * strength * factor * budget)) : 0;
		decoration?.resize(layer, width, height, mobile, factor * budget);
		if (next !== count) rebalancing = drawing > 0;
		count = next;
		interval = baseInterval * (2 - budget);
		while (seeded < count) seed(seeded++, true);
		for (let i = drawing; i < count; i++) pool[i].weight = drawing ? 0 : 1;
		drawing = Math.max(drawing, count);

		const pixels = mode === 'snowy' ? Math.min(profile.pixels, 1200000) : profile.pixels;
		const ceiling = Math.min(devicePixelRatio || 1, mobile ? Math.min(1.25, ratioCap) : ratioCap, 2048 / Math.max(width, height),
			Math.sqrt(pixels / (width * height)));
		// Coarse steps prevent repeated bitmap reallocations as quality recovers.
		const dpr = ceiling * (budget < .5 ? .65 : budget < .85 ? .82 : 1);
		const w = Math.max(1, Math.round(width * dpr));
		const h = Math.max(1, Math.round(height * dpr));
		if (canvas.width !== w) canvas.width = w;
		if (canvas.height !== h) canvas.height = h;
		ratio = dpr;
	}

	// Measure only scheduled work. Allow one display refresh for timer / rAF alignment.
	function adapt(start, elapsed, cost) {
		if (!sampleStart) sampleStart = start;
		// Under contention a long timer can wake much later than requested.
		// Account for that delay without trying to catch up with a burst of frames.
		if (elapsed) lag = Math.max(0, Math.min(interval * .55, lag + (elapsed - interval - 12) * .25));
		samples++;
		if (cost > Math.min(5, interval * .2) || elapsed > interval + Math.max(24, interval * .65)) slow++;
		if (start - sampleStart < 1200) return;
		const previous = budget;
		if (slow > samples * .25) {
			budget = Math.max(.25, budget - .2);
			stable = 0;
		} else {
			stable = slow <= samples * .05 ? stable + 1 : 0;
			if (stable >= 4) {
				budget = Math.min(1, budget + .05);
				stable = 0;
			}
		}
		// Resize before the next draw, never erase the frame just painted.
		budgetChanged = budget !== previous;
		sampleStart = start;
		samples = slow = 0;
	}

	function move(i, p, dx, dy) {
		p.y += dy;
		p.x += dx;
		// Resample only beyond the edge, never at a visible point in the sky.
		if (p.y > height) seed(i, false);
		else if (p.x < 0) p.x += width;
		else if (p.x > width) p.x -= width;
	}

	// Attenuate moving highlights around the NEWS caption, the centred post
	// heading and the paper fade. Never put a full-size mask over the artwork.
	function light(p) {
		const x = p.x / width, y = p.y / height;
		const edge = clamp(y * 10) * clamp((1 - y) * 8) * clamp(Math.min(p.x, width - p.x) / 26);
		if (profile === scenes.home) return edge;
		if (profile === scenes.news) {
			const title = clamp((.48 - x) * 7) * clamp(2 - Math.abs(y - .54) * 7);
			return edge * (1 - .57 * title) * clamp((.96 - y) * 4);
		}
		const margin = clamp((Math.abs(x - .5) - .18) * 5);
		return edge * clamp((.92 - y) * 3) * (1 - (1 - margin) * clamp((y - .25) * 4));
	}

	function drawRain(dt, gust) {
		const slant = wind * (.77 + gust * .08);
		ctx.setTransform(ratio, 0, slant * ratio, ratio, 0, 0);
		for (let i = 0; i < drawing; i++) {
			const p = pool[i];
			const fall = p.speed * speed * dt;
			move(i, p, fall * slant, fall);
			const length = p.size * scale;
			const span = p.span * scale;
			ctx.globalAlpha = p.weight * p.alpha * opacity * light(p);
			ctx.drawImage(sprite, p.depth * 12, 0, 12, 64,
				p.x - p.y * slant - span / 2, p.y - length, span, length);
		}
	}

	function drawSnow(dt, gust) {
		ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
		for (let i = 0; i < drawing; i++) {
			const p = pool[i];
			const phase = time * p.rate + p.phase;
			const sway = Math.sin(phase);
			const turn = Math.cos(phase * 1.61 + p.phase);
			const size = p.size * scale * (snowStyle ? snowStyle.size[p.depth] : 1);
			const span = size * (.88 + .12 * turn);
			const drift = wind * (31 + p.drift) + p.drift * (sway + gust * p.response);
			move(i, p, drift * dt * profile.pace, p.speed * speed * dt * (1 + .09 * turn));
			const alpha = p.weight * p.alpha * opacity * (.91 + .09 * turn) * light(p);
			ctx.globalAlpha = snowStyle ? Math.min(1, alpha * snowStyle.opacity[p.depth] * snowStyle.light(p.x, p.y)) : alpha;
			ctx.drawImage(sprite, p.depth * 32, 0, 32, 32, p.x - span / 2, p.y - size / 2, span, size);
		}
	}

	// Only visit the extra pass during a change of density or quality tier.
	function rebalance(dt) {
		rebalancing = false;
		for (let i = drawing - 1; i >= 0; i--) {
			const p = pool[i];
			if (i >= count) {
				p.weight = Math.max(0, p.weight - dt * 3);
				if (!p.weight && i === drawing - 1) drawing--;
				else rebalancing = true;
			} else if (p.weight < 1) {
				p.weight = Math.min(1, p.weight + dt * 2);
				rebalancing = true;
			}
		}
	}

	function draw() {
		frame = 0;
		const start = performance.now();
		if (budgetChanged) applyBudget();
		const elapsed = last ? start - last : 0;
		const dt = Math.min(elapsed / 1000, .09);
		last = start;
		if (rebalancing) rebalance(dt);
		time += dt;
		const breeze = Date.now() * .001;
		const gust = Math.sin(breeze * .37) * .66 + Math.sin(breeze * .83) * .34;
		ctx.resetTransform();
		ctx.clearRect(0, 0, canvas.width, canvas.height);
		if (mode === 'rain') drawRain(dt, gust);
		else if (mode === 'snowy') drawSnow(dt, gust);
		decoration?.draw(ctx, dt, ratio);
		const cost = performance.now() - start;
		if (adaptive) adapt(start, elapsed, cost);
		// Sleep between useful frames, including on 120/144 Hz displays.
		timer = setTimeout(queueFrame, Math.max(0, interval - 1 - cost - lag));
	}

	function queueFrame() {
		timer = 0;
		frame = requestAnimationFrame(draw);
	}

	function stop() {
		clearTimeout(timer);
		cancelAnimationFrame(frame);
		timer = frame = last = lag = 0;
		sampleStart = samples = slow = stable = 0;
	}

	function resize() {
		if (!mode || !visible || document.hidden) return stop();
		const w = layer.clientWidth;
		const h = layer.clientHeight;
		if (!w || !h) return stop();
		if (w !== width || h !== height) {
			// Keep positions through mobile address bar and orientation changes.
			for (let i = 0; i < seeded; i++) {
				pool[i].x *= w / width;
				pool[i].y *= h / height;
			}
			width = w;
			height = h;
		}
		if (!params) {
			sprite = null;
		} else if (snowStyle) {
			snowStyle.measure(layer);
			sprite = snowStyle.sprite;
		} else {
			const key = lightSky ? mode + '-light' : mode;
			sprite = textures[key] ??= mode === 'rain' ? rainAtlas(lightSky) : snowAtlas(lightSky);
		}
		applyBudget();
		if (!timer && !frame) frame = requestAnimationFrame(draw);
	}

	function visibility(next) {
		if (visible === next) return;
		visible = next;
		if (visible) resize();
		else {
			stop();
			// Release the backing store while reading, retaining the particle pool.
			canvas.width = canvas.height = 1;
		}
	}
	const intersection = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
		const entry = entries.at(-1);
		visibility(entry.isIntersecting && entry.intersectionRatio > 0);
	}, {threshold:[0, .00001]}) : null;
	function checkBounds() {
		const rect = layer.getBoundingClientRect();
		visibility(rect.bottom > 0 && rect.top < innerHeight && rect.width > 0);
	}
	if (intersection) intersection.observe(layer);
	else {
		checkBounds();
		window.addEventListener('scroll', checkBounds, {passive:true});
		window.addEventListener('resize', checkBounds);
	}
	const observer = 'ResizeObserver' in window ? new ResizeObserver(resize) : null;
	observer?.observe(layer);
	if (!observer) window.addEventListener('resize', resize);

	return {
		setMode(next, config, overlay = null) {
			const settings = config?.effects?.[next];
			const weather = settings?.count > 0 && config.intensity !== 0;
			if (!ctx || !(weather || overlay)) {
				if (!mode) return;
				stop();
				mode = '';
				snowStyle = null;
				decoration = null;
				canvas.hidden = true;
				width = height = seeded = count = drawing = 0;
				canvas.width = canvas.height = 1;
				return;
			}
			const scene = scenes[config.scene] || scenes.home;
			const lightBackground = scene === scenes.post || !!config.paintedHoliday && !document.documentElement.hasAttribute('data-holiday-upload');
			const style = next === 'snowy' ? config.snowStyle : null;
			const restart = next !== mode || quality !== config.quality || adaptive !== config.adaptive ||
				scene !== profile || lightSky !== lightBackground || style !== snowStyle || decoration !== overlay;
			decoration = overlay;
			snowStyle = style;
			lightSky = lightBackground;
			if (next !== mode) seeded = drawing = 0;
			mode = next;
			profile = scene;
			params = settings;
			// Divide intensity between population and alpha, leaving enough
			// motion in low-density crops without exceeding the saved count.
			strength = Math.sqrt((config.intensity ?? 100) / 100);
			if (params) {
				speed = params.speed / 100 * profile.pace;
				scale = params.scale / 100 * profile.size;
				opacity = params.opacity / 100 * strength;
				wind = params.wind / 100;
			}
			previewMobile = config.previewMobile;
			if (!restart) {
				if (visible && width && height) applyBudget();
				return;
			}
			stop();
			budget = 1;
			quality = config.quality;
			adaptive = config.adaptive;
			low = quality === 'eco' || (quality === 'auto' && constrained);
			const high = quality === 'high' && previewMobile === undefined;
			ratioCap = low ? .75 : high ? 1.5 : 1;
			baseInterval = 1000 / Math.min(profile.rate, low ? 20 : high && mode === 'rain' ? 45 : 30);
			canvas.hidden = false;
			resize();
		},
		destroy() {
			stop();
			intersection?.disconnect();
			observer?.disconnect();
			if (!intersection) {
				window.removeEventListener('scroll', checkBounds);
				window.removeEventListener('resize', checkBounds);
			}
			if (!observer) window.removeEventListener('resize', resize);
			mode = '';
			decoration = null;
			canvas.width = canvas.height = 1;
			canvas.remove();
			pool.length = 0;
		}
	};
}
