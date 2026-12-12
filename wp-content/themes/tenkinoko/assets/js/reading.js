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
