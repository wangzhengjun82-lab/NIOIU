(() => {
	const stage = document.querySelector('.sky-stage');
	const switcher = stage?.querySelector('.weather-switch');
	if (!switcher) return;
	const layer = stage.querySelector('.weather');
	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	function populate() {
		if (reduced.matches || layer.childElementCount || !stage.classList.contains('is-raining')) return;
		const limit = Math.min(76, Math.ceil(innerWidth / 17), navigator.hardwareConcurrency <= 4 ? 24 : 76);
		for (let i = 0; i < limit; i++) {
			const drop = document.createElement('i');
			drop.style.left = Math.random() * 110 + '%';
			drop.style.opacity = .25 + Math.random() * .7;
			drop.style.animationDuration = .68 + Math.random() * .72 + 's';
			drop.style.animationDelay = -Math.random() * 2 + 's';
			layer.append(drop);
		}
	}
	switcher.hidden = false;
	switcher.addEventListener('click', () => {
		const raining = stage.classList.toggle('is-raining');
		switcher.setAttribute('aria-pressed', String(raining));
		switcher.querySelector('span').textContent = raining ? '雨天' : '晴天';
		stage.querySelector('h1 b').textContent = raining ? '下雨了' : '天晴了';
		populate();
	});
	reduced.addEventListener('change', populate);
	if ('IntersectionObserver' in window) {
		new IntersectionObserver(([entry]) => layer.classList.toggle('offscreen', !entry.isIntersecting)).observe(stage);
	}
})();
