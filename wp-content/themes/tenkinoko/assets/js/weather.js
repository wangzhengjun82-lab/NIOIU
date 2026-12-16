(() => {
	const stage = document.body;
	const switcher = stage.querySelector('.sky-stage .weather-switch');
	const reset = stage.querySelector('.sky-stage .weather-auto');
	const layer = stage.querySelector('.sky-stage .weather');
	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	const morning = Number(stage.dataset.morning);
	const evening = Number(stage.dataset.evening);
	const key = stage.dataset.weatherKey;
	let timer;

	function populate() {
		if (!layer || stage.classList.contains('tk-dry') || reduced.matches || layer.childElementCount || !stage.classList.contains('is-raining')) return;
		const limit = Math.min(Math.ceil(innerWidth / 22), navigator.hardwareConcurrency <= 4 ? 16 : 48);
		for (let i = 0; i < limit; i++) {
			const drop = document.createElement('i');
			drop.style.left = Math.random() * 110 + '%';
			drop.style.opacity = .25 + Math.random() * .7;
			drop.style.animationDuration = .68 + Math.random() * .72 + 's';
			drop.style.animationDelay = -Math.random() * 2 + 's';
			layer.append(drop);
		}
	}

	function setWeather(raining) {
		stage.classList.toggle('is-raining', raining);
		if (!switcher) return;
		switcher.setAttribute('aria-pressed', String(raining));
		switcher.querySelector('span').textContent = raining ? '雨天' : '晴天';
		populate();
	}

	function syncClock() {
		clearTimeout(timer);
		const choice = stage.dataset.weatherChoice;
		if (reset) reset.hidden = !choice;
		if (choice) {
			setWeather(choice === 'rain');
			return;
		}

		const now = new Date();
		const hour = now.getHours();
		const raining = hour < morning || hour >= evening;
		setWeather(raining);

		// Schedule the next local boundary, including days when the UTC offset changes.
		const next = new Date(now);
		if (hour >= evening) next.setDate(next.getDate() + 1);
		next.setHours(raining ? morning : evening, 0, 0, 0);
		timer = setTimeout(syncClock, next - now);
	}

	function applyChoice(value) {
		if (value === 'sun' || value === 'rain') stage.dataset.weatherChoice = value;
		else delete stage.dataset.weatherChoice;
		syncClock();
	}

	function saveChoice(value) {
		applyChoice(value);
		if (stage.classList.contains('tk-preview')) return;
		try {
			if (value) localStorage.setItem(key, value);
			else localStorage.removeItem(key);
		} catch { /* Keep the choice on this page only. */ }
	}

	// Re-read the latest value when restoring a cached page or syncing tabs.
	function restoreChoice() {
		if (stage.classList.contains('tk-preview')) return syncClock();
		try {
			applyChoice(localStorage.getItem(key));
		} catch { syncClock(); }
	}

	restoreChoice();
	if (switcher) switcher.hidden = false;
	switcher?.addEventListener('click', () => {
		saveChoice(stage.classList.contains('is-raining') ? 'sun' : 'rain');
	});
	reset?.addEventListener('click', () => {
		saveChoice(null);
		switcher.focus({ preventScroll: true });
	});
	window.addEventListener('storage', event => {
		if (event.key === key || event.key === null) restoreChoice();
	});
	window.addEventListener('pageshow', event => {
		if (event.persisted) restoreChoice();
	});
	document.addEventListener('visibilitychange', () => {
		if (!document.hidden) syncClock();
	});
	// Recheck the device clock after a time or time zone change in another window.
	window.addEventListener('focus', syncClock);
	reduced.addEventListener('change', () => {
		if (reduced.matches) layer?.replaceChildren();
		else populate();
	});
})();
