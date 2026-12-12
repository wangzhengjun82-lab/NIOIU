(() => {
	const toggle = document.getElementById('tk-nav-toggle');
	const menu = document.getElementById('tk-menu');
	const content = document.querySelector('#wrapper > .main');
	if (!toggle || !menu || !content) return;

	const openLabel = toggle.getAttribute('aria-label');
	const mobile = window.matchMedia('(max-width: 900px)');

	function setOpen(open) {
		menu.classList.toggle('is-open', open);
		content.inert = open;
		toggle.setAttribute('aria-expanded', String(open));
		toggle.setAttribute('aria-label', open ? toggle.dataset.closeLabel : openLabel);
	}

	toggle.addEventListener('click', () => {
		const open = !menu.classList.contains('is-open');
		setOpen(open);
		if (open) {
			(menu.querySelector('a[href]') || toggle).focus();
		} else {
			toggle.focus();
		}
	});

	document.addEventListener('keydown', event => {
		if (!menu.classList.contains('is-open')) return;

		if (event.key === 'Escape') {
			event.preventDefault();
			setOpen(false);
			toggle.focus();
		} else if (event.key === 'Tab') {
			const links = Array.from(menu.querySelectorAll('a[href]')).filter(link => link.getClientRects().length);
			const last = links.pop() || toggle;
			if (event.shiftKey && document.activeElement === toggle) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				toggle.focus();
			}
		}
	});

	mobile.addEventListener('change', () => setOpen(false));
	window.addEventListener('pagehide', () => setOpen(false));
})();
