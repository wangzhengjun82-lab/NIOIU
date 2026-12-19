(() => {
	const nav = document.querySelector('.tk-interior .tk-nav');
	const search = document.querySelector('.tk-interior .tk-site-search');
	const toggles = [];

	// A fresh document treats scripted focus as keyboard focus, even after a tap.
	const focusKey = 'tenkinoko:keyboard';
	window.addEventListener('pagehide', () => {
		try {
			sessionStorage.setItem(focusKey, document.activeElement?.matches(':focus-visible') ? '1' : '0');
		} catch { /* Storage is optional. */ }
	});

	// Keep direct visits, restored history, form focus and fragment targets native.
	const main = document.getElementById('content');
	if (main && !location.hash && document.referrer.startsWith(location.origin + '/') &&
		performance.getEntriesByType('navigation')[0]?.type === 'navigate' &&
		document.activeElement === document.body) {
		try {
			if (sessionStorage.getItem(focusKey) === '0') {
				main.classList.add('tk-pointer-entry');
				main.addEventListener('blur', () => main.classList.remove('tk-pointer-entry'), { once: true });
			}
		} catch { /* Leave the focus indicator visible. */ }
		main.focus({ preventScroll: true });
	}

	// Let a second navigation take over immediately, even during a cache restore.
	function skipTransition(transition) {
		if (!transition) return;
		// A second navigation can arrive before capture, or after the page was revealed.
		transition.ready.catch(error => {
			if (error.name !== 'AbortError' && error.name !== 'InvalidStateError') throw error;
		});
		transition.skipTransition();
	}
	window.navigation?.addEventListener('navigate', () => skipTransition(document.activeViewTransition));
	matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', event => {
		if (event.matches) skipTransition(document.activeViewTransition);
	});

	// Name only the departing view. The new document stays live and hit-testable.
	const articleHome = document.querySelector('.single-post .tk-foot-return a[rel="home"]');
	const destination = document.querySelector('.sky-stage .sky-enter, .blog .tk-foot-return a[rel="home"]');
	window.addEventListener('pageswap', ({ activation, viewTransition }) => {
		if (!viewTransition) return;
		const next = activation?.entry?.url?.split('#')[0];
		// Comment submissions can land on an unthemed WordPress error document.
		if ((articleHome && next === articleHome.href) || document.querySelector('.tk-comment-form[aria-busy="true"]')) {
			skipTransition(viewTransition);
			return;
		}

		const root = document.documentElement;
		let name = 'tk-page';
		if (destination && next === destination.href.split('#')[0]) {
			name = destination.relList.contains('home') ? 'tk-news' : 'tk-rooftop';
		}
		root.style.viewTransitionName = name;
		viewTransition.finished.then(() => root.style.removeProperty('view-transition-name'));
	});

	window.addEventListener('pageshow', (event) => {
		if (!event.persisted) return;
		document.documentElement.style.removeProperty('view-transition-name');
		if (destination) {
			window.addEventListener('pagereveal', ({ viewTransition }) => {
				viewTransition?.types?.add('tk-restored');
			}, { once: true });
		}
	});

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
