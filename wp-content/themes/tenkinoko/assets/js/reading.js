(() => {
	const reading = document.querySelector('.tk-interior [data-reading]');
	const body = reading?.querySelector('[data-reading-body]');
	const toc = reading?.querySelector('[data-toc]');
	if (!body || !toc) return;

	const headings = [...body.querySelectorAll('h2, h3, h4')].filter((heading) =>
		heading.textContent.trim() && !heading.closest('blockquote, details, .wp-block-cover, [hidden]')
	);
	if (headings.length < 3 || (headings.length < 5 && body.textContent.trim().length < 480)) return;

	const counts = new Map();
	document.querySelectorAll('[id]').forEach(({ id }) => counts.set(id, (counts.get(id) || 0) + 1));
	const list = toc.querySelector('ol');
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
	}

	if (!list.children.length) return;
	toc.hidden = false;
	const wide = window.matchMedia('(min-width: 1000px)');
	toc.open = wide.matches;
	wide.addEventListener('change', () => { toc.open = wide.matches; });

	const target = generated.find((heading) => '#' + encodeURIComponent(heading.id) === location.hash);
	target?.scrollIntoView();
})();
