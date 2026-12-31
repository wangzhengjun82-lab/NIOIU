(() => {
	'use strict';
	if (!window.CSS?.supports('clip-path', 'inset(0 50% 0 0)')) return;
	document.querySelectorAll('.tkc-compare[data-tkc-position]').forEach(root => {
		const images = root.querySelectorAll(':scope > figure > img');
		if (images.length !== 2 || root.classList.contains('tkc-sliding') ||
			Array.from(images).some(img => img.complete && !img.naturalWidth)) return;

		const labels = Array.from(root.querySelectorAll(':scope > figure > figcaption'), el => el.textContent.trim());
		const [left, right] = [labels[0] || '之前', labels[1] || '之后'];
		const divider = document.createElement('span');
		divider.className = 'tkc-divider';
		divider.setAttribute('aria-hidden', 'true');
		const range = document.createElement('input');
		range.type = 'range';
		range.className = 'tkc-scrub';
		range.autocomplete = 'off';
		range.setAttribute('aria-label', '图片对比，左侧' + left + '，右侧' + right);
		range.value = root.dataset.tkcPosition;
		function update() {
			const value = range.valueAsNumber;
			root.style.setProperty('--tkc-split', value + '%');
			range.setAttribute('aria-valuetext', left + ' ' + value + '%，' + right + ' ' + (100 - value) + '%');
		}
		// Touch ranges can emit input on first contact, before the browser
		// decides whether the gesture is a tap, a drag or a page scroll.
		let touch;
		range.addEventListener('pointerdown', event => {
			if (event.isPrimary && event.pointerType === 'touch') {
				touch = { x:event.clientX, y:event.clientY, value:range.value };
			}
		});
		range.addEventListener('pointermove', event => {
			if (!touch || !event.isPrimary) return;
			const dx = Math.abs(event.clientX - touch.x);
			if (dx > 6 && dx > Math.abs(event.clientY - touch.y)) touch.dragging = true;
		});
		range.addEventListener('pointercancel', () => {
			if (!touch) return;
			range.value = touch.value;
			touch = null;
			update();
		});
		range.addEventListener('pointerup', () => {
			if (!touch) return;
			touch = null;
			update();
		});
		range.addEventListener('input', () => {
			if (!touch || touch.dragging) update();
		});
		update();
		root.append(divider, range);
		root.classList.add('tkc-sliding');

		// A failed lazy load must never obscure the other photo.
		function fallback() {
			range.remove();
			divider.remove();
			root.classList.remove('tkc-sliding');
			root.style.removeProperty('--tkc-split');
		}
		images.forEach(image => image.addEventListener('error', fallback, { once:true }));
	});
})();
