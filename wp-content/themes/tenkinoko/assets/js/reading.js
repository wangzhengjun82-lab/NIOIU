// Keep WordPress's native submission and keyboard shortcuts, including threaded replies.
(() => {
	const form = document.querySelector('.tk-comment-form');
	const button = form?.querySelector('input[type="submit"]');
	const progress = form?.closest('.tk-comments')?.dataset.submitProgress;
	if (!button || !progress) return;

	const label = button.value;
	let pending;
	function reset() {
		if (!pending) return;
		clearTimeout(pending);
		pending = null;
		form.removeAttribute('aria-busy');
		button.removeAttribute('aria-disabled');
		button.value = label;
	}
	window.addEventListener('submit', event => {
		if (event.target !== form || event.defaultPrevented) return;
		if (pending) {
			event.preventDefault();
			return;
		}
		// Keep focus on the submitter. A cancelled navigation may never reach pageshow.
		form.setAttribute('aria-busy', 'true');
		button.setAttribute('aria-disabled', 'true');
		button.value = progress;
		pending = setTimeout(reset, 15000);
	});
	window.addEventListener('pageshow', reset);
	window.navigation?.addEventListener('navigateerror', reset);
})();

// Keep the draft in place when a guest needs to correct a field.
(() => {
	const form = document.querySelector('.tk-guest-form');
	if (!form) return;
	const { comment, author } = form.elements;
	comment.addEventListener('input', () => {
		const links = comment.value.match(/https?:\/\/(?:www\.)?|www\./gi);
		const error = comment.value.trim() ? '' : comment.dataset.emptyError;
		comment.setCustomValidity(links?.length > 1 ? comment.dataset.linkError : error);
	});
	author.addEventListener('input', () => {
		author.setCustomValidity(/https?:\/\/|www\./i.test(author.value) ? author.dataset.linkError : '');
	});
})();

(() => {
	const reading = document.querySelector('.tk-interior [data-reading]');
	const body = reading?.querySelector('[data-reading-body]');
	const toc = reading?.querySelector('[data-toc]');
	if (!body || !toc) return;

	const isPost = reading.closest('.single-post');
	const copy = isPost && reading.querySelector('.tk-post-tools [data-copy-post]');
	if (copy) {
		const status = copy.nextElementSibling;
		let reset;
		copy.hidden = false;
		copy.addEventListener('click', async () => {
			clearTimeout(reset);
			status.textContent = '';
			try {
				await navigator.clipboard.writeText(copy.dataset.copyPost);
				status.textContent = copy.dataset.copied;
				reset = setTimeout(() => { status.textContent = ''; }, 2200);
			} catch {
				window.prompt(copy.dataset.manual, copy.dataset.copyPost);
			}
		});
	}

	const headings = [...body.querySelectorAll('h2, h3, h4')].filter((heading) =>
		heading.textContent.trim() && !heading.closest('blockquote, details, .wp-block-cover, [hidden]')
	);
	if (headings.length < 3 || (headings.length < 5 && body.textContent.trim().length < 480)) return;

	const counts = new Map();
	document.querySelectorAll('[id]').forEach(({ id }) => counts.set(id, (counts.get(id) || 0) + 1));
	const list = toc.querySelector('ol');
	const baseLevel = Math.min(...headings.map((heading) => Number(heading.tagName[1])));
	const generated = [];
	const chapters = [];

	for (const [index, heading] of headings.entries()) {
		if (heading.id && counts.get(heading.id) > 1) continue;
		if (!heading.id) {
			let id = 'tk-section-' + (index + 1);
			while (counts.has(id)) id += '-';
			heading.id = id;
			generated.push(heading);
			counts.set(id, 1);
		}

		const item = document.createElement('li');
		const link = document.createElement('a');
		item.dataset.level = String(Number(heading.tagName[1]) - baseLevel);
		link.href = '#' + encodeURIComponent(heading.id);
		link.textContent = heading.textContent.trim();
		item.append(link);
		list.append(item);
		chapters.push({ heading, link });
	}

	if (!list.children.length) return;
	toc.hidden = false;
	const wide = window.matchMedia('(min-width: 1000px)');
	toc.open = wide.matches;
	wide.addEventListener('change', () => { toc.open = wide.matches; });

	const target = generated.find((heading) => '#' + encodeURIComponent(heading.id) === location.hash);
	target?.scrollIntoView();

	if (!isPost) return;
	list.addEventListener('click', (event) => {
		if (!wide.matches && event.target.closest('a') && !event.ctrlKey && !event.metaKey) toc.open = false;
	});

	let active;
	let pending = false;
	function updateChapter() {
		pending = false;
		if (!toc.open) return;
		const threshold = Math.min(150, window.innerHeight * 0.22);
		let current = chapters[0].link;
		for (const { heading, link } of chapters) {
			if (heading.getBoundingClientRect().top > threshold) break;
			current = link;
		}
		// Short final sections may never reach the top of the viewport.
		if (window.scrollY > 0 && window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 1) {
			const target = chapters.find(({ link, heading }) => link.hash === location.hash && heading.getBoundingClientRect().top >= 0);
			current = target ? target.link : chapters[chapters.length - 1].link;
		}
		if (active === current) return;
		active?.removeAttribute('aria-current');
		active = current;
		active.setAttribute('aria-current', 'location');
		const nav = list.parentElement;
		if (wide.matches && nav.scrollHeight > nav.clientHeight && !nav.matches(':focus-within')) {
			const delta = active.getBoundingClientRect().top - nav.getBoundingClientRect().top;
			if (delta < 0 || delta + active.offsetHeight > nav.clientHeight) nav.scrollTop += delta;
		}
	}

	function scheduleUpdate() {
		if (!pending) requestAnimationFrame(updateChapter);
		pending = true;
	}
	toc.addEventListener('toggle', scheduleUpdate);
	window.addEventListener('scroll', scheduleUpdate, { passive: true });
	window.addEventListener('resize', scheduleUpdate);
	window.addEventListener('load', scheduleUpdate);
	updateChapter();
})();

/* Load the full image only when requested. Native dialog handles Escape and focus. */
(() => {
	const link = document.querySelector('.tk-enlarge');
	const viewer = document.querySelector('.tk-viewer');
	const preview = link?.querySelector('img');
	if (!preview || !viewer?.showModal) return;

	const canvas = viewer.querySelector('.tk-viewer-canvas');
	const zoom = viewer.querySelector('.tk-original');
	const image = new Image();
	image.alt = preview.alt;
	canvas.append(image);
	link.setAttribute('aria-haspopup', 'dialog');

	function setZoom(active) {
		zoom.setAttribute('aria-pressed', String(active));
		canvas.classList.toggle('is-original', active);
		if (active) canvas.focus();
	}
	function updateZoom() {
		if (!viewer.open) return;
		zoom.hidden = image.naturalWidth <= canvas.clientWidth && image.naturalHeight <= canvas.clientHeight;
		if (zoom.hidden) setZoom(false);
	}
	image.addEventListener('load', updateZoom);
	zoom.addEventListener('click', () => setZoom(!canvas.classList.contains('is-original')));
	link.addEventListener('click', event => {
		if (event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
		event.preventDefault();
		image.src = preview.currentSrc || preview.src;
		viewer.showModal();
		window.addEventListener('resize', updateZoom);
		if (image.src !== link.href) {
			const original = new Image();
			original.onload = () => { if (viewer.open) image.src = original.src; };
			original.src = link.href;
		}
	});
	canvas.addEventListener('click', () => {
		if (canvas.classList.contains('is-original')) setZoom(false);
		else viewer.close();
	});
	viewer.addEventListener('close', () => {
		window.removeEventListener('resize', updateZoom);
		setZoom(false);
		zoom.hidden = true;
		image.removeAttribute('src');
	});
})();
