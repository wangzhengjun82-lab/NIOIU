(() => {
	const reading = document.querySelector('.tk-interior [data-reading]');
	const body = reading?.querySelector('[data-reading-body]');
	const toc = reading?.querySelector('[data-toc]');
	if (!body || !toc) return;

	const isPost = reading.closest('.single-post');
	const copy = isPost && reading.querySelector('.tk-post-tools [data-copy-post]');
	if (copy) {
		// Core's comment-reply observes added nodes. Change character data only
		// so each copy or gallery step doesn't register another submit shortcut.
		const status = copy.nextElementSibling.appendChild(document.createTextNode(''));
		let reset, sequence = 0;
		copy.hidden = false;
		copy.addEventListener('click', async () => {
			const attempt = ++sequence;
			clearTimeout(reset);
			status.data = '';
			try {
				await navigator.clipboard.writeText(copy.dataset.copyPost);
				if (attempt !== sequence) return;
				status.data = copy.dataset.copied;
				reset = setTimeout(() => { status.data = ''; }, 2200);
			} catch {
				if (attempt === sequence && !document.hidden) window.prompt(copy.dataset.manual, copy.dataset.copyPost);
			}
		});
	}

	// Copy only code, without the button label or a syntax highlighter's markup.
	if (isPost) {
		for (const code of body.querySelectorAll(':scope > :is(pre.wp-block-code, pre:not([class])) > code:only-child')) {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'tk-copy-code';
			const label = button.appendChild(document.createTextNode(body.dataset.copyCode));
			button.setAttribute('aria-live', 'polite');
			let timer, sequence = 0;
			button.addEventListener('click', async () => {
				const attempt = ++sequence;
				clearTimeout(timer);
				try {
					await navigator.clipboard.writeText(code.textContent);
					if (attempt !== sequence) return;
					label.data = body.dataset.copied;
				} catch {
					if (attempt !== sequence) return;
					label.data = body.dataset.copyFailed;
				}
				timer = setTimeout(() => { label.data = body.dataset.copyCode; }, 2600);
			});
			code.before(button);
		}
	}

	const chapters = [];
	const list = toc.querySelector('ol');
	const wide = window.matchMedia('(min-width: 1000px)');
	const headings = [...body.querySelectorAll('h2, h3, h4')].filter((heading) =>
		heading.textContent.trim() && !heading.closest('blockquote, details, .wp-block-cover, [hidden]')
	);
	if (headings.length >= 5 || (headings.length >= 3 && body.textContent.trim().length >= 480)) {
		buildIndex();
	}
	if (!isPost) return;
	toc.parentElement.removeAttribute('data-toc-space');

	const progress = document.querySelector('.tk-reading-progress');
	if (!progress && !chapters.length) return;
	const pages = body.querySelector(':scope > .tk-part-pages');
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	let active, start, end, threshold, lastScroll;
	let dirty = true;
	let pending = false;
	let previous = -1;

	function buildIndex() {
		const counts = new Map();
		document.querySelectorAll('[id]').forEach(({ id }) => counts.set(id, (counts.get(id) || 0) + 1));
		const baseLevel = Math.min(...headings.map((heading) => Number(heading.tagName[1])));
		const generated = [];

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
		toc.open = wide.matches;
		wide.addEventListener('change', () => { toc.open = wide.matches; });

		const target = generated.find((heading) => '#' + encodeURIComponent(heading.id) === location.hash);
		target?.scrollIntoView();

		if (!isPost) return;
		list.addEventListener('click', (event) => {
			if (!wide.matches && !event.defaultPrevented && event.target.closest('a') &&
				!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) toc.open = false;
		});
	}

	// All offsets are document coordinates. Scrolling alone never remeasures the article.
	function measure(y) {
		const bar = document.getElementById('wpadminbar');
		const inset = bar && getComputedStyle(bar).position === 'fixed' ? bar.offsetHeight : 0;
		const box = body.getBoundingClientRect();
		start = box.top + y - inset;
		end = (pages ? pages.getBoundingClientRect().top : box.bottom) + y - innerHeight;
		threshold = Math.min(150, innerHeight * .22);
		lastScroll = document.documentElement.scrollHeight - innerHeight - 1;
		for (const chapter of chapters) chapter.top = chapter.heading.getBoundingClientRect().top + y;
		if (progress) {
			progress.hidden = reduced.matches || end - start < 72;
			progress.style.top = inset + 'px';
		}
		dirty = false;
	}

	function update() {
		pending = false;
		const y = window.scrollY;
		if (dirty) measure(y);
		if (progress && !progress.hidden) {
			const value = y >= end - 1 ? 1 : Math.max(0, (y - start) / (end - start));
			if (value !== previous) {
				progress.style.transform = 'scaleX(' + value + ')';
				previous = value;
			}
		}
		if (!toc.open || !chapters.length) return;
		let low = 0, high = chapters.length;
		while (low + 1 < high) {
			const middle = (low + high) >> 1;
			if (chapters[middle].top <= y + threshold) low = middle;
			else high = middle;
		}
		let current = chapters[low].link;
		if (y > 0 && y >= lastScroll) {
			const target = chapters.find(({ link, top }) => link.hash === location.hash && top >= y);
			current = (target || chapters[chapters.length - 1]).link;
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

	function schedule() {
		if (!pending) requestAnimationFrame(update);
		pending = true;
	}
	function invalidate() {
		dirty = true;
		schedule();
	}
	if ('ResizeObserver' in window) {
		const observer = new ResizeObserver(invalidate);
		for (const element of [document.body, reading, body, toc, pages, document.getElementById('wpadminbar')]) {
			if (element) observer.observe(element);
		}
	}
	toc.addEventListener('toggle', invalidate);
	reduced.addEventListener('change', invalidate);
	window.addEventListener('scroll', () => {
		if (toc.open || (progress && !progress.hidden)) schedule();
	}, { passive: true });
	window.addEventListener('resize', invalidate);
	window.addEventListener('pageshow', invalidate);
	window.addEventListener('load', invalidate);
	document.fonts?.ready.then(invalidate);
	schedule();
})();

// Use a single native dialog. Linked images, interactive blocks and core lightboxes own their clicks.
(() => {
	const viewer = document.querySelector('.tk-viewer');
	if (!viewer?.showModal) return;

	const link = document.querySelector('.tk-enlarge');
	const body = viewer.hasAttribute('data-enlarge') && document.querySelector('[data-reading-body]');
	const canvas = viewer.querySelector('.tk-viewer-canvas');
	const zoom = viewer.querySelector('.tk-original');
	const previous = viewer.querySelector('[data-previous]');
	const next = viewer.querySelector('[data-next]');
	const caption = viewer.querySelector('.tk-viewer-caption')?.appendChild(document.createTextNode(''));
	const image = new Image();
	canvas.append(image);
	let opener, original, touch, group, index;
	let selection = 0;

	function setZoom(active) {
		zoom.setAttribute('aria-pressed', String(active));
		canvas.classList.toggle('is-original', active);
		if (active) canvas.focus({ preventScroll: true });
		else canvas.scrollTo(0, 0);
	}
	function updateZoom() {
		if (!viewer.open) return;
		zoom.hidden = image.naturalWidth <= canvas.clientWidth && image.naturalHeight <= canvas.clientHeight;
		if (zoom.hidden) setZoom(false);
	}
	function detachOriginal() {
		if (original) {
			original.onload = original.onerror = null;
			if (!original.complete) original.removeAttribute('src');
		}
		original = null;
		canvas.removeAttribute('aria-busy');
	}
	async function show(position) {
		const ticket = ++selection;
		index = (position + group.length) % group.length;
		const preview = group[index];
		detachOriginal();
		// A lazy gallery neighbour may not have started loading. Leave the last
		// good picture on screen and let a newer selection supersede this one.
		if (caption && !preview.naturalWidth) {
			canvas.setAttribute('aria-busy', 'true');
			caption.data = viewer.dataset.loading;
			preview.loading = 'eager';
			try {
				await preview.decode();
			} catch {
				if (ticket === selection && viewer.open) {
					canvas.removeAttribute('aria-busy');
					caption.data = viewer.dataset.failed;
				}
				return;
			}
			if (ticket !== selection || !viewer.open) return;
			canvas.removeAttribute('aria-busy');
		}
		setZoom(false);
		zoom.hidden = true;
		image.alt = preview.alt;
		image.src = preview.currentSrc || preview.src;
		if (caption) {
			previous.hidden = next.hidden = group.length < 2;
			const label = preview.closest('figure, .wp-caption')?.querySelector('figcaption, .wp-caption-text');
			const count = group.length > 1 ? (index + 1) + ' / ' + group.length : '';
			caption.data = [count, label?.textContent.trim()].filter(Boolean).join('　');
		}
		if (!viewer.open) viewer.showModal();
		// Keep the preview visible on slow or failed downloads. Only fetch the selected image.
		let url = link?.contains(preview) ? link.href : preview.dataset.fullUrl;
		if (!url && preview.srcset && !preview.closest('picture')) {
			let largest = 0;
			for (const match of preview.srcset.matchAll(/(\S+)\s+(\d+)w(?:,|$)/g)) {
				if (Number(match[2]) > largest) {
					largest = Number(match[2]);
					url = match[1];
				}
			}
		}
		if (url && url !== image.src) {
			canvas.setAttribute('aria-busy', 'true');
			original = new Image();
			original.onerror = detachOriginal;
			original.onload = () => {
				if (viewer.open && ticket === selection) image.src = original.src;
				detachOriginal();
			};
			original.src = url;
		}
	}
	function open(event, preview) {
		if (viewer.open || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
		if (!preview || !preview.naturalWidth) return;
		event.preventDefault();
		opener = event.currentTarget === link ? link : preview;
		const gallery = body && preview.closest('.wp-block-gallery, .gallery');
		group = gallery ? [...gallery.querySelectorAll('img[data-tk-zoom]')].filter(img => img.naturalWidth || img.src) : [preview];
		show(group.indexOf(preview));
		window.addEventListener('resize', updateZoom);
	}
	if (link) {
		link.setAttribute('aria-haspopup', 'dialog');
		link.addEventListener('click', event => open(event, link.querySelector('img')));
	}
	if (body) {
		const candidates = body.querySelectorAll('.wp-block-image img, .gallery-item img, .wp-caption img, .wp-block-post-featured-image img, :scope > img, :scope > p > img, :scope > figure > img');
		for (const img of candidates) {
			const owner = img.closest('a, button, [role], [onclick], [tabindex], [data-tk-no-zoom], [data-wp-interactive], .wp-lightbox-container, .wp-block-cover, .wp-block-media-text, .emoji, .wp-smiley');
			if (owner && body.contains(owner)) continue;
			if (img.closest('figure')?.querySelector('.lightbox-trigger') || parseInt(img.getAttribute('width'), 10) < 48) continue;
			img.dataset.tkZoom = '';
			img.tabIndex = 0;
			img.setAttribute('role', 'button');
			img.setAttribute('aria-haspopup', 'dialog');
			img.setAttribute('aria-label', [viewer.dataset.enlarge, img.alt].filter(Boolean).join(' '));
		}
		const activate = event => {
			if (event.target.matches('img[data-tk-zoom]')) open(event, event.target);
		};
		body.addEventListener('click', activate);
		body.addEventListener('keydown', event => {
			if (!event.repeat && (event.key === 'Enter' || event.key === ' ')) activate(event);
		});
		previous.addEventListener('click', () => show(index - 1));
		next.addEventListener('click', () => show(index + 1));
		viewer.addEventListener('keydown', event => {
			if (group.length < 2 || canvas.classList.contains('is-original') || event.altKey || event.ctrlKey || event.metaKey) return;
			if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
			event.preventDefault();
			show(index + (event.key === 'ArrowRight' ? 1 : -1));
		});
		// Leave two fingers, vertical scroll and native zoom alone.
		canvas.addEventListener('touchstart', event => {
			touch = event.touches.length === 1 && group.length > 1 && !canvas.classList.contains('is-original')
				&& !(window.visualViewport?.scale > 1) ? event.touches[0] : null;
		}, { passive: true });
		canvas.addEventListener('touchend', event => {
			if (!touch) return;
			const dx = event.changedTouches[0].clientX - touch.clientX;
			const dy = event.changedTouches[0].clientY - touch.clientY;
			touch = null;
			if (Math.abs(dx) > Math.max(48, Math.abs(dy) * 1.5)) show(index + (dx < 0 ? 1 : -1));
		});
		canvas.addEventListener('touchcancel', () => { touch = null; });
	}
	image.addEventListener('load', updateZoom);
	zoom.addEventListener('click', () => setZoom(!canvas.classList.contains('is-original')));
	canvas.addEventListener('click', () => {
		if (canvas.classList.contains('is-original')) setZoom(false);
		else viewer.close();
	});
	viewer.addEventListener('close', () => {
		if (viewer.open) return;
		selection++;
		window.removeEventListener('resize', updateZoom);
		detachOriginal();
		setZoom(false);
		zoom.hidden = true;
		image.removeAttribute('src');
		opener?.focus({ preventScroll: true });
		touch = group = opener = null;
	});
})();
