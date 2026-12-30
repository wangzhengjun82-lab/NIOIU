// Homepage picture resources only.
(() => {
	const config = window.tenkinokoWeather;
	const initial = config.mode;
	const mobile = matchMedia(config.phoneMedia);
	const artwork = mode => config.holiday?.art || config.scenes[mode];
	config.homeSource = mode => artwork(mode)[mobile.matches ? 'phone' : 'desk'];
	config.preload(config.homeSource(initial));

	// Only fall back within this weather. A missing upload must not make
	// the other three scenes depend on the site's custom sunny image.
	config.alternate = (mode, failed) => {
		const scene = artwork(mode);
		if (config.holiday) {
			const key = mobile.matches ? 'phone' : 'desk';
			const other = mobile.matches ? 'desk' : 'phone';
			const urls = [...new Set([scene[key], scene.stock?.[key], config.scenes[mode]?.[key] || scene[other], scene.stock?.[other]].filter(Boolean))];
			const index = urls.indexOf(failed);
			return index < 0 ? null : urls[index + 1];
		}
		const stock = scene.stock || scene;
		const candidates = mobile.matches
			? [scene.phone, scene.desk !== stock.desk && scene.desk, stock.phone, stock.desk]
			: [scene.desk, stock.desk, stock.phone];
		const urls = [...new Set(candidates.filter(Boolean))];
		const index = urls.indexOf(failed);
		return index < 0 ? null : urls[index + 1];
	};

	config.retry = (mode, image) => {
		const source = image.parentElement.querySelector('source');
		const failed = image.currentSrc || (mobile.matches ? source.srcset : image.src);
		const url = config.alternate(mode, failed);
		if (!url) return false;
		if (mobile.matches) source.srcset = url;
		else image.src = url;
		return true;
	};

	// Attach responsive sources only to images that will actually be displayed.
	// A cancelled detached picture can otherwise retain a viewport listener.
	config.picture = (mode, img = new Image(), fallback = false) => {
		const scene = artwork(mode);
		const picture = document.createElement('picture');
		picture.dataset.sky = mode;
		img.className = 'sky-image';
		img.alt = scene.alt;
		img.width = 1920;
		img.height = 1080;
		if (!img.src) img.fetchPriority = 'high';
		const source = document.createElement('source');
		source.media = mobile.media;
		source.srcset = fallback && mobile.matches ? img.src : scene.phone;
		picture.append(source, img);
		// Keep the other art direction available even after an error and rotation.
		if ((!fallback || mobile.matches) && img.src !== scene.desk) img.src = scene.desk;
		return picture;
	};
	config.mount = layer => {
		document.body.classList.toggle('is-raining', initial === 'rainy');
		layer.replaceChildren(config.picture(initial));
	};
})();
