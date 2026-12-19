// Homepage picture resources only.
(() => {
	const config = window.tenkinokoWeather;
	const initial = document.documentElement.dataset.weather;
	const mobile = '(max-width:600px)';
	config.preload(config.scenes[initial][matchMedia(mobile).matches ? 'phone' : 'desk']);

	config.picture = (mode, first = false) => {
		const scene = config.scenes[mode];
		const picture = document.createElement('picture');
		picture.dataset.sky = mode;
		const source = document.createElement('source');
		source.media = mobile;
		source.srcset = scene.phone;
		const img = document.createElement('img');
		img.className = 'sky-image';
		img.alt = scene.alt;
		img.width = 1920;
		img.height = 1080;
		img.fetchPriority = first ? 'high' : 'auto';
		img.loading = 'eager';
		picture.append(source, img);
		img.src = scene.desk;
		return picture;
	};
	config.mount = layer => {
		document.body.classList.toggle('is-raining', initial === 'rainy');
		layer.replaceChildren(config.picture(initial, true));
	};
})();
