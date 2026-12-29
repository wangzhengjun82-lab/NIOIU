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
	if (main && !document.body.classList.contains('tk-preview') && !location.hash && document.referrer.startsWith(location.origin + '/') &&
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

	// On hybrid screens suppress the sticky :hover synthesized by a tap.
	if (matchMedia('(hover: hover) and (pointer: fine)').matches || matchMedia('(any-hover: hover)').matches) {
		const root = document.documentElement;
		const mouse = event => {
			if (event.pointerType !== 'mouse') return;
			root.classList.remove('tk-touch');
			document.removeEventListener('pointerover', mouse, true);
		};
		document.addEventListener('pointerdown', event => {
			if (event.pointerType !== 'touch' || root.classList.contains('tk-touch')) return;
			root.classList.add('tk-touch');
			document.addEventListener('pointerover', mouse, { capture: true, passive: true });
		}, { capture: true, passive: true });
	}

	const list = nav?.querySelector(':scope > ul');
	const summary = search?.querySelector('summary');
	const focus = element => element?.focus({ preventScroll: true });
	function display(item, open) {
		item.menu.hidden = !open;
		item.button.setAttribute('aria-expanded', String(open));
	}

	// Close descendants before their parent. The inline menu is never a disclosure.
	function closeMenus(except = null) {
		for (const item of toggles) {
			if (!item.button.hidden && !item.menu.hidden && item.button !== except && !item.menu.contains(except)) {
				display(item, false);
			}
		}
	}

	function disclose(menu, link, index) {
		menu.id ||= 'tk-nav-list-' + index;
		const button = document.createElement('button');
		button.type = 'button';
		button.setAttribute('aria-controls', menu.id);
		const item = { button, menu };
		if (link) {
			button.className = 'tk-submenu-button';
			button.setAttribute('aria-label', nav.dataset.submenuLabel + ' · ' + link.textContent.trim());
		} else {
			button.className = 'tk-menu-button';
			button.textContent = nav.dataset.menuLabel;
		}
		display(item, false);
		menu.before(button);
		if (link) toggles.unshift(item);
		else toggles.push(item);
		button.addEventListener('click', () => {
			const open = menu.hidden;
			closeMenus(button);
			display(item, open);
			// Keep top-level flyouts inside the viewport even at the right edge.
			if (open && link && menu.parentElement.parentElement === list && !nav.classList.contains('tk-compact')) {
				menu.style.removeProperty('--tk-offset');
				const bounds = menu.getBoundingClientRect();
				const shift = Math.max(12 - bounds.left, Math.min(0, document.documentElement.clientWidth - 12 - bounds.right));
				if (shift) menu.style.setProperty('--tk-offset', shift + 'px');
			}
		});
		return item;
	}

	// A flat menu can acquire its first button on resize, long after page load.
	const canFold = list && (list.children.length > 2 || list.textContent.trim().length > 16 || list.querySelector('li > ul'));
	if (canFold) {
		for (const menu of list.querySelectorAll('li > ul')) {
			const link = menu.parentElement.querySelector(':scope > a');
			if (link) disclose(menu, link, toggles.length);
		}
		// Preserve the original TOP / NEWS row. Only collapse menus that actually wrap.
		let compact, width;
		function fit(force = false) {
			const bar = nav.parentElement;
			if (!force && width === bar.clientWidth) return;
			width = bar.clientWidth;
			const active = document.activeElement;
			const inside = nav.contains(active);
			const wasOpen = compact && !compact.button.hidden && !list.hidden;
			nav.classList.remove('tk-compact');
			if (compact) compact.button.hidden = true;
			list.hidden = false;
			const wrap = list.offsetHeight > 56;
			if (wrap) {
				compact ||= disclose(list, null, 'main');
				compact.button.hidden = false;
				nav.classList.add('tk-compact');
				display(compact, !!wasOpen || list.contains(active));
			} else if (compact) {
				display(compact, true);
			}
			if (!inside && !wasOpen) closeMenus();
			if (inside && active.hidden) focus(list.querySelector('a'));
		}
		fit();
		if (window.ResizeObserver) new ResizeObserver(() => fit()).observe(nav.parentElement);
		else window.addEventListener('resize', () => fit());
		document.fonts?.ready.then(() => fit(true));

		nav.addEventListener('keydown', event => {
			if (event.key !== 'Escape' || event.isComposing) return;
			const active = toggles.find(({ button, menu }) => !button.hidden && !menu.hidden &&
				(button === event.target || menu.contains(event.target)));
			if (!active) return;
			event.preventDefault();
			closeMenus(active.button);
			display(active, false);
			focus(active.button);
		});
		nav.addEventListener('focusout', event => {
			if (event.relatedTarget && !nav.contains(event.relatedTarget)) closeMenus();
		});
	}

	// Keep the focus change in the activating gesture. The asynchronous
	// details toggle can miss the virtual keyboard and a quick Enter.
	summary?.addEventListener('click', event => {
		if (event.defaultPrevented || search.open) return;
		const field = search.querySelector('input[type="search"]');
		if (!field) return;
		event.preventDefault();
		search.open = true;
		focus(field);
	});
	search?.addEventListener('focusout', event => {
		if (event.relatedTarget && !search.contains(event.relatedTarget)) search.open = false;
	});
	search?.addEventListener('keydown', event => {
		if (event.key !== 'Escape' || event.isComposing || !search.open) return;
		event.preventDefault();
		search.open = false;
		focus(summary);
	});

	document.addEventListener('click', event => {
		if (toggles.length && (!nav.contains(event.target) ||
			(event.target.closest('a') && !event.ctrlKey && !event.metaKey && !event.shiftKey))) closeMenus();
		if (search?.open && !search.contains(event.target)) {
			search.open = false;
			if (document.activeElement === document.body) focus(summary);
		}
	});
	window.addEventListener('pagehide', () => {
		closeMenus();
		if (search?.open) search.open = false;
	});

	// Keep the browser's localized validation message available after its bubble closes.
	// Allocate feedback before comment-reply starts observing added nodes.
	let errorId = 0;
	for (const field of document.querySelectorAll('.tk-comment-form :is(textarea,input[type="text"],input[type="email"],input[type="url"]), .post-password-form input[type="password"]')) {
		const message = document.createElement('span');
		const text = message.appendChild(document.createTextNode(''));
		message.id = 'tk-field-error-' + ++errorId;
		message.className = 'tk-field-error';
		message.hidden = true;
		field.after(message);
		let description;
		function clear() {
			message.hidden = true;
			field.removeAttribute('aria-invalid');
			if (description) field.setAttribute('aria-describedby', description);
			else field.removeAttribute('aria-describedby');
			field.removeEventListener('input', refresh);
			field.form?.removeEventListener('reset', clear);
		}
		function refresh() {
			if (field.validity.valid) clear();
			else text.data = field.validationMessage;
		}
		field.addEventListener('invalid', event => {
			if (event.defaultPrevented || !field.validationMessage || field.getAttribute('aria-invalid') === 'true') return;
			description = field.getAttribute('aria-describedby');
			text.data = field.validationMessage;
			field.setAttribute('aria-describedby', [description, message.id].filter(Boolean).join(' '));
			field.setAttribute('aria-invalid', 'true');
			message.hidden = false;
			field.addEventListener('input', refresh);
			field.form?.addEventListener('reset', clear);
		});
	}

	const progress = document.querySelector('.tk-site-head')?.dataset.searchProgress;
	for (const form of document.querySelectorAll('.tk-interior .site-search')) {
		const button = form.querySelector('button[type="submit"]');
		if (!progress || !button) continue;
		const text = button.firstChild;
		if (text?.nodeType !== Node.TEXT_NODE) continue;
		const label = text.data;
		let pending;
		function reset() {
			if (!pending) return;
			clearTimeout(pending);
			pending = null;
			form.removeAttribute('aria-busy');
			button.removeAttribute('aria-disabled');
			button.style.removeProperty('inline-size');
			text.data = label;
			window.navigation?.removeEventListener('navigateerror', reset);
			window.removeEventListener('pagehide', reset);
		}
		form.addEventListener('submit', event => {
			if (event.defaultPrevented) return;
			if (pending) {
				event.preventDefault();
				return;
			}
			// Preserve focus and the field width while the browser navigates.
			button.style.inlineSize = button.getBoundingClientRect().width + 'px';
			button.setAttribute('aria-disabled', 'true');
			form.setAttribute('aria-busy', 'true');
			text.data = progress;
			pending = setTimeout(reset, 15000);
			window.navigation?.addEventListener('navigateerror', reset);
			window.addEventListener('pagehide', reset);
		});
	}
})();
