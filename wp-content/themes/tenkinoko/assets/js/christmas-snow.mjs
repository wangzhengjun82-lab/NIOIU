// A texture for the built-in cream Christmas cover. Motion, density and
// scheduling stay in the existing weather renderer.
function iceAtlas() {
	const atlas = document.createElement('canvas');
	atlas.width = 128;
	atlas.height = 32;
	const ctx = atlas.getContext('2d', {willReadFrequently:true});
	for (let i = 0; i < 4; i++) {
		ctx.save();
		ctx.translate(i * 32 + 16, 16);
		const shade = ctx.createRadialGradient(0, -.5, 0, 0, 0, 15);
		if (i === 3) {
			// The nearest flakes are out of focus.
			shade.addColorStop(0, '#d4efff');
			shade.addColorStop(.27, '#94c1e2');
			shade.addColorStop(.55, 'rgba(120,170,209,.44)');
			shade.addColorStop(1, 'rgba(137,180,215,0)');
		} else {
			shade.addColorStop(0, '#a3c8e5');
			shade.addColorStop(.32, 'rgba(116,165,206,.74)');
			shade.addColorStop(.77, 'rgba(137,194,235,0)');
		}
		ctx.fillStyle = shade;
		ctx.fillRect(-16, -16, 32, 32);
		if (i !== 3) {
			ctx.rotate(.15 - i * .26);
			ctx.translate(-1, -1);
			const ice = ctx.createLinearGradient(-5, -8, 4, 6);
			ice.addColorStop(0, '#e3f3ff');
			ice.addColorStop(.34, '#bbdaf1');
			ice.addColorStop(.85, '#77aed7');
			ice.addColorStop(1, '#669dc8');
			ctx.fillStyle = ice;
			ctx.fill(new Path2D('M-9 0L-6-7 -2-7 1-9 7-6 8-2 6 3 6 6 1 9 -6 5Z'));
			ctx.fillStyle = '#f8fdff';
			ctx.fill(new Path2D('M-7-2L-5-7 -2-6 1-8 3-6 -3-4 -5 0Z'));
		}
		ctx.restore();
	}
	return atlas;
}

export function createSnowStyle() {
	const boxes = [];
	return {
		sprite:iceAtlas(),
		size:[1.18, 1.31, 1.39, 1.04],
		opacity:[1.19, 1.40, 1.53, 1.15],
		// Read layout only when the scene or viewport changes. Keep all
		// coordinates local to the canvas, including inside Studio's iframe.
		measure(layer) {
			const origin = layer.getBoundingClientRect();
			const stage = layer.closest('.sky-stage');
			boxes.length = 0;
			if (!stage) return;
			function add(rect) {
				if (!rect.width || !rect.height) return;
				boxes.push({
					left:rect.left - origin.left, right:rect.right - origin.left,
					top:rect.top - origin.top, bottom:rect.bottom - origin.top
				});
			}
			const title = stage.querySelector('.tk-quote-holiday');
			if (title) for (const rect of title.getClientRects()) add(rect);
			for (const el of stage.querySelectorAll('.sky-enter, .tk-site-bar a, .tk-site-bar summary, .tk-site-bar button')) {
				add(el.getBoundingClientRect());
			}
			// The handwritten greeting is part of the square, contained image.
			const art = stage.querySelector('picture:last-of-type .sky-image');
			if (!art) return;
			const rect = art.getBoundingClientRect();
			const side = Math.min(rect.width, rect.height);
			const x = rect.left + rect.width / 2;
			const y = rect.top + (rect.height - side) / 2;
			const offset = matchMedia('(max-width:600px) and (orientation:portrait)').matches ? .033 : .076;
			add(new DOMRect(x - side * .18, y + side * offset, side * .4, side * .08));
		},
		light(x, y) {
			let d = 36;
			for (const box of boxes) {
				d = Math.min(d, Math.max(box.left - x, x - box.right, box.top - y, y - box.bottom, 0));
				if (!d) break;
			}
			return .07 + .93 * (d / 36);
		}
	};
}
