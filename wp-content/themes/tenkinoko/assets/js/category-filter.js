// A failed NEWS cover leaves a normal text entry. Account for cached failures
// before this footer script ran, and lazy images that can fail much later.
(() => {
	const list = document.querySelector('.tk-collection-news .tk-entries');
	if (!list) return;
	const removeCover = image => image.closest('.tk-news-image')?.remove();
	list.addEventListener('error', event => {
		if (event.target instanceof HTMLImageElement) removeCover(event.target);
	}, true);
	for (const image of list.querySelectorAll('.tk-news-image img')) {
		if (image.complete && !image.naturalWidth) removeCover(image);
	}
})();

(() => {
	const nav = document.querySelector('.tk-filters');
	if (!nav) return;

	const list = nav.querySelector('ul');
	const toggle = nav.querySelector('.tk-filter-toggle');
	const mobile = matchMedia('(max-width: 680px)');
	const toolbar = nav.parentElement;
	let overflow = [];
	let pinned;
	let originalNext;

	// Measure the browser's actual flex lines, including gaps and variable label widths.
	function extraRows() {
		const limit = mobile.matches ? 2 : 1;
		const items = Array.from(list.children);
		const tops = new Set();
		const start = items.findIndex(item => tops.add(item.offsetTop).size > limit);
		return start < 0 ? [] : items.slice(start);
	}

	function display(expanded) {
		nav.classList.toggle('is-expanded', expanded);
		toggle.setAttribute('aria-expanded', String(expanded));
		overflow.forEach(item => { item.hidden = !expanded; });
	}

	function layout() {
		const expanded = toggle.getAttribute('aria-expanded') === 'true';
		const focused = document.activeElement;
		if (pinned) {
			pinned.classList.remove('is-pinned');
			list.insertBefore(pinned, originalNext);
			pinned = null;
		}
		nav.classList.add('is-limited');
		nav.classList.remove('is-expanded');
		toggle.hidden = true;
		overflow.forEach(item => { item.hidden = false; });
		overflow = extraRows();
		if (!overflow.length && !Array.from(list.querySelectorAll('a')).some(a => a.scrollWidth > a.clientWidth)) {
			nav.classList.remove('is-limited');
			display(false);
			if (focused === toggle) list.querySelector('a')?.focus({ preventScroll: true });
			return;
		}

		toggle.hidden = false;
		overflow = extraRows();
		const current = list.querySelector('[aria-current]')?.parentElement;
		if (overflow.includes(current)) {
			// Keep the selected category beside “All” in both visual and keyboard order.
			pinned = current;
			pinned.classList.add('is-pinned');
			originalNext = current.nextElementSibling;
			list.insertBefore(current, list.children[1]);
			overflow = extraRows().filter(item => item !== current);
		}
		display(expanded || overflow.some(item => item.contains(focused)));
		if (nav.contains(focused)) focused.focus({ preventScroll: true });
	}

	toggle.addEventListener('click', event => {
		const opening = toggle.getAttribute('aria-expanded') !== 'true';
		if (!opening) toggle.focus({ preventScroll: true });
		display(opening);
		if (opening && event.detail === 0) overflow[0]?.querySelector('a')?.focus({ preventScroll: true });
	});
	nav.addEventListener('keydown', event => {
		if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
			display(false);
			toggle.focus();
		}
	});

	layout();
	mobile.addEventListener('change', layout);
	let width = toolbar.clientWidth;
	new ResizeObserver(() => {
		if (width !== toolbar.clientWidth) {
			width = toolbar.clientWidth;
			layout();
		}
	}).observe(toolbar);
})();
