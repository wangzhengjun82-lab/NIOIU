(() => {
	const nav = document.querySelector('.tk-interior .tk-nav');
	const search = document.querySelector('.tk-interior .tk-site-search');
	const toggles = [];

	// Keep the article from cross-fading into a rooftop image that may still be decoding.
	const articleHome = document.querySelector('.single-post .tk-foot-return a[rel="home"]');
	if (articleHome) {
		window.addEventListener('pageswap', ({ activation, viewTransition }) => {
			if (activation?.entry?.url?.split('#')[0] === articleHome.href) viewTransition?.skipTransition();
		});
	}

	// Use WordPress permalinks for both regular links and browser history traversal.
	const destination = document.querySelector('.sky-stage .sky-enter, .blog .tk-foot-return a[rel="home"]');
	if (destination) {
		window.addEventListener('pageswap', ({ activation, viewTransition }) => {
			if (!viewTransition || activation?.entry?.url?.split('#')[0] !== destination.href.split('#')[0]) return;

			const root = document.documentElement;
			root.style.viewTransitionName = destination.relList.contains('home') ? 'tk-news' : 'tk-rooftop';
			viewTransition.finished.then(() => root.style.removeProperty('view-transition-name'));
		});

		// A cached page may already be visible before the first transition frame.
		window.addEventListener('pageshow', (event) => {
			if (!event.persisted) return;
			window.addEventListener('pagereveal', ({ viewTransition }) => {
				viewTransition?.types?.add('tk-restored');
			}, { once: true });
		});
	}

	function closeMenus(except) {
		for (const { button, menu } of toggles) {
			if (button !== except && !menu.contains(except)) {
				button.setAttribute('aria-expanded', 'false');
				menu.hidden = true;
			}
		}
	}

	nav?.querySelectorAll('.menu-item-has-children, .page_item_has_children').forEach((item, index) => {
		const link = item.querySelector(':scope > a');
		const menu = item.querySelector(':scope > ul');
		if (!link || !menu) return;

		menu.id ||= 'tk-nav-list-' + index;
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'tk-submenu-button';
		button.setAttribute('aria-label', nav.dataset.submenuLabel + ' · ' + link.textContent.trim());
		button.setAttribute('aria-controls', menu.id);
		button.setAttribute('aria-expanded', 'false');
		menu.hidden = true;
		link.after(button);
		toggles.push({ button, menu });

		button.addEventListener('click', () => {
			const open = menu.hidden;
			closeMenus(button);
			menu.hidden = !open;
			button.setAttribute('aria-expanded', String(open));
		});
	});

	nav?.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape') return;
		const active = [...toggles].reverse().find(({ button, menu }) => !menu.hidden && (button === event.target || menu.contains(event.target)));
		if (!active) return;
		event.preventDefault();
		active.button.click();
		active.button.focus();
	});
	nav?.addEventListener('focusout', (event) => {
		if (event.relatedTarget && !nav.contains(event.relatedTarget)) closeMenus(null);
	});

	search?.addEventListener('toggle', () => {
		if (search.open) search.querySelector('input[type="search"]')?.focus();
	});
	search?.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape' || !search.open) return;
		search.open = false;
		search.querySelector('summary').focus();
	});

	document.addEventListener('click', (event) => {
		if (!nav?.contains(event.target)) closeMenus(null);
		if (search && !search.contains(event.target)) search.open = false;
	});

	const pendingSearches = new Map();
	const progress = document.querySelector('.tk-site-head')?.dataset.searchProgress;
	window.addEventListener('submit', (event) => {
		const form = event.target;
		if (event.defaultPrevented || !progress || !form.matches('.tk-interior .site-search')) return;

		const button = form.querySelector('button[type="submit"]');
		if (!button || pendingSearches.has(form)) return;

		pendingSearches.set(form, [button, button.textContent]);
		form.setAttribute('aria-busy', 'true');
		button.disabled = true;
		button.textContent = progress;
	});
	window.addEventListener('pageshow', () => {
		for (const [form, [button, label]] of pendingSearches) {
			form.removeAttribute('aria-busy');
			button.disabled = false;
			button.textContent = label;
		}
		pendingSearches.clear();
	});
})();
