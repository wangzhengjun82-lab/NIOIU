// Three colours of the same rounded icing star as the cake. The shared
// particle renderer owns scheduling, scaling, pausing, and the visible canvas.
function starSheet() {
	const sheet = document.createElement('canvas');
	sheet.width = 192;
	sheet.height = 64;
	const pen = sheet.getContext('2d');
	const colors = ['#7ebbdc','#ff829b','#f7c75d'];
	for (const [slot,color] of colors.entries()) {
		pen.beginPath();
		pen.lineJoin = 'round';
		pen.lineWidth = 11;
		pen.fillStyle = pen.strokeStyle = color;
		for (let i = 0; i < 10; i++) {
			const r = i % 2 ? 12 : 25;
			const a = Math.PI * i / 5;
			pen.lineTo(slot * 64 + 32 + Math.sin(a) * r, 34 - Math.cos(a) * r);
		}
		pen.closePath();
		pen.fill();
		pen.stroke();
	}
	return sheet;
}

export function createStars({count, speed, scale, opacity}) {
	const sprite = starSheet();
	const stars = [], clear = [];
	let width, height, amount, sizeFactor;
	return {
		resize(layer, w, h, mobile, budget) {
			width = w;
			height = h;
			sizeFactor = scale / 100 * (mobile ? .83 : 1);
			amount = Math.max(1, Math.round(count * budget * Math.min(mobile ? .5 : 1, Math.sqrt(w*h/1100000))));
			const origin = layer.getBoundingClientRect();
			const stage = layer.closest('.sky-stage');
			clear.length = 0;
			function reserve(rect, x = 0, y = 0, right = 1, bottom = 1) {
				const l = rect.left - origin.left, t = rect.top - origin.top;
				if (rect.width && rect.height) clear.push([l+x*rect.width, t+y*rect.height, l+right*rect.width, t+bottom*rect.height]);
			}
			for (const el of stage.querySelectorAll('.tk-quote-birthday,.tk-quote-anniversary,.sky-enter,.tk-site-bar a,.tk-site-bar button,.tk-site-bar summary')) {
				for (const rect of el.getClientRects()) reserve(rect);
			}
			const art = stage.querySelector('picture:last-of-type .sky-image');
			if (art && !document.documentElement.hasAttribute('data-holiday-upload')) {
				const rect = art.getBoundingClientRect();
				if (document.documentElement.dataset.holiday === 'anniversary') reserve(rect, .624, .206, .828, .268);
				else reserve(rect, .645, .206, .81, .268);
				reserve(rect, .615, .35, .82, .6);
				reserve(rect, .565, .58, .969, .78);
			}
			while (stars.length < amount) {
				const i = stars.length, depth = Math.random();
				stars.push({
					x:(.08+i*.618034)%1, y:(.14+i*.414214)%1, phase:Math.random()*6,
					speed:17+depth*18, size:10+depth*10, opacity:.58+depth*.32
				});
			}
		},
		draw(ctx, dt, ratio) {
			const step = dt * speed / 100;
			for (let i = 0; i < amount; i++) {
				const star = stars[i];
				star.y += step * star.speed / height;
				star.phase += step * (.55 + i%5 * .09);
				if (star.y >= 1) {
					star.y -= 1;
					star.x = (star.x + .34 + Math.random()*.16)%1;
				}
				const x = 30 + star.x*(width-60) + 18*Math.sin(star.phase);
				const y = star.y * height, size = star.size * sizeFactor;
				let space = Math.min(x, width-x, y, height-y);
				for (const [left,top,right,bottom] of clear) {
					space = Math.min(space, Math.max(left-x, x-right, top-y, y-bottom));
				}
				if (space <= size) continue;
				const angle = star.phase * (i%2 ? .56 : -.48);
				const c = ratio*Math.cos(angle), s = ratio*Math.sin(angle);
				const span = size * (.8 + .2*Math.cos(star.phase*1.35));
				ctx.setTransform(c,s,-s,c,x*ratio,y*ratio);
				ctx.globalAlpha = star.opacity * opacity / 100 * Math.min(1,(space-size)/32);
				ctx.drawImage(sprite, (i%3)*64,0,64,64, -span/2,-size/2,span,size);
			}
			ctx.globalAlpha = 1;
		}
	};
}
