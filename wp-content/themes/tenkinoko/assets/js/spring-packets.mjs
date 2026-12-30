// A tiny pair of folded red envelopes, painted once per active home scene.
// The weather renderer owns the only visible canvas and the frame clock.
function atlas({red, gold}) {
	const sheet = document.createElement('canvas');
	sheet.width = 128;
	sheet.height = 92;
	const pen = sheet.getContext('2d');
	for (let i = 0; i < 2; i++) {
		pen.save();
		pen.translate(i * 64 + 32, 0);
		pen.fillStyle = i ? red : '#d83428';
		pen.beginPath();
		pen.roundRect(-30, 2, 60, 88, 6);
		pen.fill();
		pen.clip();
		pen.fillStyle = '#6f142331';
		pen.beginPath();
		pen.moveTo(-30, 90);
		pen.lineTo(0, 58);
		pen.lineTo(30, 90);
		pen.fill();
		pen.fillStyle = i ? '#d9382b' : '#ed4d33';
		pen.beginPath();
		pen.moveTo(-32, 0);
		pen.lineTo(-32, 19);
		pen.quadraticCurveTo(0, 55, 32, 19);
		pen.lineTo(32, 0);
		pen.fill();
		pen.strokeStyle = gold;
		pen.lineWidth = 2.4;
		pen.stroke();
		pen.fillStyle = gold;
		pen.beginPath();
		pen.arc(0, 36, 11, 0, Math.PI * 2);
		pen.fill();
		pen.fillStyle = '#a32623';
		pen.fillRect(-3.5, 32.5, 7, 7);
		pen.restore();
	}
	return sheet;
}

export function createPackets({count:limit, speed, scale:zoom, opacity}, colors) {
	const sprite = atlas(colors);
	const pace = speed / 100;
	const boxes = [];
	const items = [];
	let width, height, count, scale;

	// Measure on layout changes only. Leave the lettering, faces, links and
	// button clear, including when a phone expands the original blank band.
	function measure(layer) {
		const stage = layer.closest('.sky-stage');
		const origin = layer.getBoundingClientRect();
		boxes.length = 0;
		function reserve({left, top, width:w, height:h}) {
			if (!w || !h) return;
			const x = left - origin.left, y = top - origin.top;
			boxes.push({x, y, right:x + w, bottom:y + h});
		}
		for (const el of stage.querySelectorAll('.tk-quote-spring, .sky-enter, .tk-site-bar a, .tk-site-bar summary, .tk-site-bar button')) {
			for (const rect of el.getClientRects()) reserve(rect);
		}
		if (document.documentElement.hasAttribute('data-holiday-upload')) return;
		const art = stage.querySelector('picture:last-of-type .sky-image');
		if (!art) return;
		const {right,bottom,width:w,height:h} = art.getBoundingClientRect();
		const span = Math.min(w, h * 16 / 9), rise = span * 9 / 16;
		reserve({left:right - span * .52, top:bottom - rise * .71, width:span * .44, height:rise * .34});
		reserve({left:right - span * .39, top:bottom - rise * .35, width:span * .23, height:rise * .29});
	}

	function light(x, y, size) {
		let space = Math.min(x, width - x, y, height - y);
		for (const box of boxes) {
			space = Math.min(space, Math.max(box.x - x, x - box.right, box.y - y, y - box.bottom));
			if (space < size) return 0;
		}
		return Math.max(0, Math.min(1, (space - size) / 36));
	}

	return {
		resize(layer, w, h, mobile, budget) {
			width = w;
			height = h;
			scale = mobile ? .8 : 1;
			const density = Math.min(mobile ? .5 : 1, Math.sqrt(w * h / 1100000));
			count = Math.max(1, Math.round(limit * density * budget));
			measure(layer);
			// A low-discrepancy layout spaces the first few envelopes apart even
			// when the quality budget or viewport changes during a fall.
			while (items.length < count) {
				const i = items.length;
				const depth = .5 + .5 * Math.random();
				items.push({
					x:(.13 + i * .618034) % 1, y:(.16 + i * .414214) % 1,
					phase:Math.random() * 2 * Math.PI, rate:1 + Math.random() * .65,
					speed:18 + depth * 28, size:8 + depth * 14, alpha:.26 + depth * .65
				});
			}
		},
		draw(ctx, dt, ratio) {
			for (let i = 0; i < count; i++) {
				const p = items[i];
				p.phase += dt * p.rate * pace;
				p.y += dt * p.speed * scale * pace / height;
				if (p.y > 1) {
					p.y -= 1;
					p.x = (p.x + .31 + Math.random() * .12) % 1;
				}
				const x = (width - 76) * p.x + 38 + 22 * scale * Math.sin(p.phase);
				const y = p.y * height;
				const size = p.size * scale * zoom / 100;
				const alpha = p.alpha * (opacity / 100) * light(x, y, size);
				if (!alpha) continue;
				const angle = .39 * Math.cos(p.phase) + .16 * Math.sin(p.phase * .57);
				const c = ratio * Math.cos(angle), s = ratio * Math.sin(angle);
				const w = size * (.9 + .1 * Math.sin(p.phase * 1.6));
				const h = size * 92 / 64;
				ctx.setTransform(c, s, -s, c, x * ratio, y * ratio);
				ctx.globalAlpha = alpha;
				ctx.drawImage(sprite, (i % 2) * 64, 0, 64, 92, -w / 2, -h / 2, w, h);
			}
			ctx.globalAlpha = 1;
		}
	};
}
