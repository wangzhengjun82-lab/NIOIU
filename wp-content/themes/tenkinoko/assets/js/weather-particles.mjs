// Per-scene limits are ceilings, applied in addition to the editor's count.
const scenes = {
	home: {limit:300, pixels:1800000, rate:45, size:1, pace:1},
	news: {limit:108, pixels:580000, rate:26, size:.85, pace:.79},
	post: {limit:48, pixels:280000, rate:20, size:.76, pace:.65}
};

// Each cell contains its own halo. No shadows, filters or gradients in the draw loop.
function snowAtlas(lightSky) {
	const atlas = document.createElement('canvas');
	atlas.width = 128;
	atlas.height = 32;
	const ctx = atlas.getContext('2d');
	for (let i = 0; i < 4; i++) {
		ctx.save();
		ctx.translate(16 + 32 * i, 16);
		ctx.rotate(i * 1.1);
		const glow = ctx.createRadialGradient(-1, -1, 1, 0, 0, 15);
		glow.addColorStop(0, 'rgba(250,254,255,.96)');
		// A cool refracted rim keeps the flake visible against the pale post sky.
		glow.addColorStop(.5, lightSky ? 'rgba(94,142,183,.52)' : 'rgba(220,240,255,.42)');
		glow.addColorStop(1, lightSky ? 'rgba(94,142,183,0)' : 'rgba(176,216,255,0)');
		ctx.fillStyle = glow;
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
			if (i === 1) {
				ctx.strokeStyle = 'rgba(248,253,255,.8)';
				ctx.lineWidth = 2;
				ctx.beginPath();
				ctx.moveTo(-10, 2); ctx.lineTo(9, -2);
				ctx.moveTo(-3, -9); ctx.lineTo(3, 10);
				ctx.stroke();
			}
		}
		ctx.restore();
	}
	return atlas;
}

function rainAtlas(lightSky) {
	const atlas = document.createElement('canvas');
	atlas.width = 48;
	atlas.height = 64;
	const ctx = atlas.getContext('2d');
	for (let i = 0; i < 4; i++) {
		ctx.save();
		ctx.translate(6 + 12 * i, 0);
		// A trailing veil, a tapered silver core and a glint at the leading end.
		ctx.scale(1, 5);
		const halo = ctx.createRadialGradient(lightSky ? -2 : 0, 7, 0, 0, 7, 6);
		halo.addColorStop(0, lightSky ? 'rgba(51,100,145,.94)' : 'rgba(216,240,255,.72)');
		halo.addColorStop(1, lightSky ? 'rgba(51,100,145,0)' : 'rgba(184,221,255,0)');
		ctx.fillStyle = halo;
		ctx.fillRect(-6, 0, 12, 13);
		ctx.scale(1, .2);
		const trail = ctx.createLinearGradient(0, 0, 0, 64);
		trail.addColorStop(0, 'rgba(186,222,255,0)');
		trail.addColorStop(.48 + .05 * i, 'rgba(216,238,255,.74)');
		trail.addColorStop(.78 + .04 * i, '#f4fcff');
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

export function createPrecipitation(layer) {
	const canvas = layer.querySelector('canvas[data-weather-canvas]') || document.createElement('canvas');
	canvas.hidden = true;
	if (!canvas.parentNode) layer.append(canvas);
	const ctx = canvas.getContext('2d');
	const constrained = navigator.connection?.saveData || navigator.hardwareConcurrency <= 4 || navigator.deviceMemory <= 4;
	const pool = [];
	const textures = {};
	let sprite;
	let mode = '';
	let params, quality, adaptive, previewMobile, profile, strength;
	let low, baseInterval, interval, ratioCap;
	let speed, scale, opacity, wind;
	let width = 0;
	let height = 0;
	let count = 0;
	let seeded = 0;
	let ratio = 0;
	let frame = 0;
	let timer = 0;
	let last = 0;
	let visible = false;
	let budget = 1, budgetChanged = false;
	let lag = 0;
	let sampleStart = 0, samples = 0, slow = 0, stable = 0;

	function seed(i) {
		const p = pool[i] || (pool[i] = {});
		// Stagger the focal planes even for small counts. Soft foreground is rare.
		const depth = i % 11 === 6 ? 3 : (i + 1) % 3;
		const near = (depth + Math.random() * .8) / 3.8;
		p.depth = depth;
		p.x = Math.random() * width;
		p.y = Math.random() * height;
		p.phase = Math.random() * Math.PI * 2;
		p.rate = .65 + Math.random() * .75;
		p.alpha = depth === 3 ? .72 : .54 + near * .39 + Math.random() * .14;
		if (mode === 'rain') {
			p.speed = 215 + near * 600;
			p.size = p.speed * (.036 + Math.random() * .018);
			p.span = 2.5 + near * 3.8;
		} else {
			p.speed = 11 + near * 55;
			p.size = 4 + near * 10 + (depth === 3 ? 10 : 0);
			p.drift = 5 + near * 15;
		}
	}

	function applyBudget() {
		budgetChanged = false;
		const mobile = previewMobile ?? (width <= 600);
		const target = Math.min(300, params.count) * (mobile ? params.mobile / 100 : 1);
		// The Studio sample stands in for the selected viewport.
		const area = mobile ? 300000 : 1100000;
		const density = previewMobile === undefined && (adaptive || profile !== scenes.home)
			? Math.min(1, Math.sqrt(width * height / area)) : 1;
		const factor = low && adaptive ? .62 : 1;
		const limit = Math.min(profile.limit, low ? 120 : 300, target * density);
		count = Math.max(1, Math.round(limit * strength * factor * budget));
		interval = baseInterval * (2 - budget);
		while (seeded < count) seed(seeded++);

		const ceiling = Math.min(devicePixelRatio || 1, ratioCap, 2048 / Math.max(width, height),
			Math.sqrt(profile.pixels / (width * height)));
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

	function move(p, dx, dy) {
		p.y += dy;
		p.x += dx;
		if (p.y > height + 12) {
			p.y = -12;
			p.x = Math.random() * width;
		}
		if (p.x < -12) p.x = width + 12;
		else if (p.x > width + 12) p.x = -12;
	}

	// Attenuate moving highlights around the NEWS caption, the centred post
	// heading and the paper fade. Never put a full-size mask over the artwork.
	function light(p) {
		const x = p.x / width, y = p.y / height;
		const edge = clamp(y * 10) * clamp((1 - y) * 8);
		if (profile === scenes.home) return edge;
		if (profile === scenes.news) {
			const title = clamp((.48 - x) * 7) * clamp(2 - Math.abs(y - .54) * 7);
			return edge * (1 - .57 * title) * clamp((.96 - y) * 4);
		}
		const margin = clamp((Math.abs(x - .5) - .18) * 5);
		return edge * clamp((.92 - y) * 3) * (1 - (1 - margin) * clamp((y - .25) * 4));
	}

	function drawRain(dt, time, gust) {
		for (let plane = 0; plane < 3; plane++) {
			const slant = wind * (.68 + plane * .09 + gust * .09);
			// One shear per plane keeps the glint aligned with its fall vector.
			ctx.setTransform(ratio, 0, slant * ratio, ratio, 0, 0);
			for (let i = plane; i < count; i += 3) {
				const p = pool[i];
				const fall = p.speed * speed * dt;
				move(p, fall * slant, fall);
				const length = p.size * scale;
				const span = p.span * scale;
				const shimmer = .87 + .13 * Math.sin(time * p.rate * 3 + p.phase);
				ctx.globalAlpha = p.alpha * opacity * shimmer * light(p);
				ctx.drawImage(sprite, p.depth * 12, 0, 12, 64,
					p.x - p.y * slant - span / 2, p.y - length, span, length);
			}
		}
	}

	function drawSnow(dt, time, gust) {
		ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
		for (let i = 0; i < count; i++) {
			const p = pool[i];
			const phase = time * p.rate + p.phase;
			const sway = Math.sin(phase);
			const turn = Math.cos(phase * 1.73);
			const size = p.size * scale;
			const span = size * (.78 + .22 * turn);
			const drift = wind * (32 + p.drift) + p.drift * (sway + gust * .53);
			move(p, drift * dt * profile.pace, p.speed * speed * dt * (1 + .13 * turn));
			ctx.globalAlpha = p.alpha * opacity * (.84 + .16 * turn) * light(p);
			ctx.drawImage(sprite, p.depth * 32, 0, 32, 32, p.x - span / 2, p.y - size / 2, span, size);
		}
	}

	function draw() {
		frame = 0;
		const start = performance.now();
		if (budgetChanged) applyBudget();
		const elapsed = last ? start - last : 0;
		const dt = Math.min(elapsed / 1000, .09);
		last = start;
		// Wall time keeps the wind phase continuous over a document change.
		const time = Date.now() * .001;
		const gust = Math.sin(time * .51) * .7 + Math.sin(time * .93) * .3;
		ctx.resetTransform();
		ctx.clearRect(0, 0, canvas.width, canvas.height);
		if (mode === 'rain') drawRain(dt, time, gust);
		else drawSnow(dt, time, gust);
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
		const lightSky = profile === scenes.post;
		const key = lightSky ? mode + '-light' : mode;
		sprite = textures[key] ??= mode === 'rain' ? rainAtlas(lightSky) : snowAtlas(lightSky);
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
		setMode(next, config) {
			const settings = config?.effects?.[next];
			if (!ctx || !(settings?.count > 0) || config.intensity === 0) {
				if (!mode) return;
				stop();
				mode = '';
				canvas.hidden = true;
				width = height = seeded = count = 0;
				canvas.width = canvas.height = 1;
				return;
			}
			const scene = scenes[config.scene] || scenes.home;
			const restart = next !== mode || quality !== config.quality || adaptive !== config.adaptive || scene !== profile;
			if (next !== mode) seeded = 0;
			mode = next;
			profile = scene;
			params = settings;
			// Divide intensity between population and alpha, leaving enough
			// motion in low-density crops without exceeding the saved count.
			strength = Math.sqrt((config.intensity ?? 100) / 100);
			speed = params.speed / 100 * profile.pace;
			scale = params.scale / 100 * profile.size;
			opacity = params.opacity / 100 * strength;
			wind = params.wind / 100;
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
			baseInterval = 1000 / Math.min(profile.rate, low ? 20 : high ? 45 : 30);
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
			canvas.width = canvas.height = 1;
			canvas.remove();
			pool.length = 0;
		}
	};
}
