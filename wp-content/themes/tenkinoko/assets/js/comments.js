// WordPress owns the tree, reply links, moderation and the final POST.
(() => {
	const section = document.querySelector('.tk-comments');
	if (!section) return;

	// The local sunrise reserves the image slot, including while offline.
	const avatar = '.tk-avatar img';
	function fallback(image) {
		const url = section.dataset.avatarFallback;
		if (!url || image.src === url || image.currentSrc === url) {
			image.hidden = true;
			return;
		}
		image.removeAttribute('srcset');
		image.src = url;
	}
	section.addEventListener('error', event => {
		if (event.target.matches?.(avatar)) fallback(event.target);
	}, true);
	for (const image of section.querySelectorAll(avatar)) {
		if (image.complete && !image.naturalWidth) fallback(image);
	}

	const form = section.querySelector('form.tk-comment-form');
	const field = form?.querySelector('textarea[name="comment"]');
	if (!field) return;
	const parent = form.querySelector('[name="comment_parent"]');
	const submit = form.querySelector('[type="submit"]');
	const status = form.querySelector('.tk-submit-status');
	const notice = status?.appendChild(document.createTextNode(''));
	const cancel = section.querySelector('#cancel-comment-reply-link');
	const heading = section.querySelector('#reply-title');
	const target = id => id && section.querySelector('.comment-reply-link[data-commentid="' + id + '"]');
	const parentId = () => Number(parent?.value) || 0;
	const notify = message => { if (notice) notice.data = message; };

	if (form.classList.contains('tk-guest-form')) {
		const name = form.elements.author;
		function validate() {
			const links = field.value.match(/https?:\/\/(?:www\.)?|www\./gi);
			const error = field.value.trim() ? '' : field.dataset.emptyError;
			field.setCustomValidity(links?.length > 1 ? field.dataset.linkError : error);
		}
		field.addEventListener('input', validate);
		name?.addEventListener('input', () => {
			name.setCustomValidity(/https?:\/\/|www\./i.test(name.value) ? name.dataset.linkError : '');
		});
	}

	let draft;
	if (section.dataset.draftKey) draft = setupDraft();

	// Core continues to move #respond and set both hidden IDs. The custom form
	// ID lets us bind Ctrl/Command+Enter once, even after repeated moves.
	if (form.id === 'tk-commentform' || !window.addComment) {
		form.addEventListener('keydown', event => {
			if (event.key !== 'Enter' || !(event.ctrlKey || event.metaKey) || event.isComposing ||
				event.defaultPrevented || !event.target.matches('input, textarea')) return;
			event.preventDefault();
			if (!event.repeat) submit?.click();
		});
	}
	let origin = target(parentId());
	section.addEventListener('click', event => {
		const link = event.target.closest('a');
		if (!link) return;
		// A direct ?replytocom= URL starts without core's temporary placeholder.
		// Keep its native link for no-JS navigation, but preserve edits on cancel.
		if (link === cancel && origin && !event.defaultPrevented && !event.ctrlKey &&
			!event.metaKey && !event.shiftKey && !event.altKey && !document.getElementById('wp-temp-form-div')) {
			event.preventDefault();
			parent.value = '0';
			cancel.style.display = 'none';
		}
		if (!event.defaultPrevented) return;
		if (link === cancel && !parentId()) {
			const original = heading?.querySelector('a[href^="#comment-"]');
			if (original) {
				original.hidden = true;
				heading.firstChild.data = section.dataset.title;
				const url = new URL(location.href);
				url.searchParams.delete('replytocom');
				history.replaceState(history.state, '', url);
			}
			origin?.focus();
			origin = null;
		} else if (link.matches('.comment-reply-link') && link.dataset.commentid === parent?.value) {
			origin = link;
			field.focus();
			// Moving the same focused form can leave its lower edge below the
			// keyboard. Check once after core reparents it, never while typing.
			if (matchMedia('(pointer: coarse)').matches) {
				requestAnimationFrame(() => {
					if (origin !== link || document.activeElement !== field) return;
					const view = window.visualViewport;
					if (view && view.scale !== 1) return;
					const box = field.getBoundingClientRect();
					const top = view?.offsetTop || 0;
					if (box.bottom > top + (view?.height || innerHeight) - 12 || box.top < top) {
						field.scrollIntoView({block:'nearest', inline:'nearest'});
					}
				});
			}
		} else {
			return;
		}
		draft?.change();
	});

	// Use a normal browser submission, with no automatic retries on timeout.
	let waiting;
	const label = submit?.value;
	function reset(uncertain = false) {
		if (!waiting) return;
		clearTimeout(waiting);
		waiting = null;
		form.removeAttribute('aria-busy');
		submit?.removeAttribute('aria-disabled');
		if (submit?.tagName === 'INPUT') submit.value = label;
		notify(uncertain ? section.dataset.uncertain : '');
	}
	window.addEventListener('submit', event => {
		if (event.target !== form || event.defaultPrevented) return;
		if (waiting) {
			event.preventDefault();
			return;
		}
		if (draft && !draft.send()) {
			event.preventDefault();
			return;
		}
		form.setAttribute('aria-busy', 'true');
		submit?.setAttribute('aria-disabled', 'true');
		if (submit?.tagName === 'INPUT') submit.value = section.dataset.submitProgress;
		notify(section.dataset.submitProgress);
		waiting = setTimeout(() => reset(true), 15000);
	});
	window.addEventListener('pageshow', () => reset());
	window.navigation?.addEventListener('navigateerror', () => reset(true));

	function setupDraft() {
		const bar = form.querySelector('.tk-draft');
		if (!bar) return;
		const key = 'tenkinoko:draft:' + section.dataset.draftKey;
		const restore = bar.querySelector('[data-restore]');
		const preview = bar.querySelector('details');
		const message = bar.querySelector('span').appendChild(document.createTextNode(''));
		const text = preview.querySelector('p').appendChild(document.createTextNode(''));
		const token = document.createElement('input');
		token.type = 'hidden';
		token.name = 'tk_attempt';
		form.appendChild(token);

		function read() {
			try {
				const item = JSON.parse(sessionStorage.getItem(key));
				if (typeof item?.body === 'string' && Number.isSafeInteger(item.parent)) return item;
			} catch { /* Session storage is optional. */ }
		}
		function store(item) {
			try {
				if (item) sessionStorage.setItem(key, JSON.stringify(item));
				else sessionStorage.removeItem(key);
				return true;
			} catch { return false; }
		}

		let saved = read();
		const url = new URL(location.href);
		const ack = url.searchParams.get('tk_ack');
		if (ack && ack === saved?.attempt) {
			store(null);
			saved = null;
			const posted = document.getElementById(location.hash.slice(1));
			if (posted && section.contains(posted) && posted.matches('.comment')) {
				const result = posted.querySelector(':scope > .comment-body');
				if (result && !result.querySelector('.comment-awaiting-moderation')) {
					const confirmation = document.createElement('p');
					confirmation.className = 'tk-submit-status';
					confirmation.setAttribute('role', 'status');
					result.prepend(confirmation);
					confirmation.textContent = section.dataset.posted;
				}
			}
			url.searchParams.delete('tk_ack');
			history.replaceState(history.state, '', url);
		}
		let timer, dirty = false;
		function showOffer() {
			if (!saved) return;
			const to = target(saved.parent);
			const missing = saved.parent && !to;
			const different = parentId() && parentId() !== saved.parent;
			message.data = missing ? bar.dataset.missing : to
				? bar.dataset.reply + ' · ' + to.dataset.replyto : bar.dataset.root;
			restore.hidden = !!(missing || different);
			restore.disabled = !!field.value;
			preview.hidden = !restore.hidden && !restore.disabled;
			text.data = preview.hidden ? '' : saved.body;
			bar.hidden = false;
		}
		function dismiss() {
			saved = null;
			bar.hidden = true;
			text.data = '';
			preview.open = false;
		}
		function save(attempt = '') {
			clearTimeout(timer);
			if (!dirty && !attempt) return;
			dirty = false;
			const body = field.value;
			return store(body.trim() ? { body, parent: parentId(), attempt } : null);
		}
		function change() {
			if (saved) {
				showOffer();
				return;
			}
			dirty = true;
			clearTimeout(timer);
			timer = setTimeout(save, 350);
		}
		showOffer();
		restore.addEventListener('click', () => {
			if (!saved || field.value || (parentId() && parentId() !== saved.parent)) return;
			if (saved.parent && !parentId()) {
				const link = target(saved.parent);
				if (!link || !window.addComment) return;
				link.click();
				if (parentId() !== saved.parent) return;
			}
			field.value = saved.body;
			dismiss();
			field.dispatchEvent(new Event('input', { bubbles: true }));
			field.focus();
		});
		bar.querySelector('[data-discard]').addEventListener('click', () => {
			if (!store(null)) return;
			dismiss();
			notify(bar.dataset.clear);
			field.focus();
			if (field.value) change();
		});
		field.addEventListener('input', () => {
			if (saved) dismiss();
			change();
		});
		window.addEventListener('pagehide', () => save());
		document.addEventListener('visibilitychange', () => {
			if (document.hidden) save();
		});
		window.addEventListener('pageshow', event => {
			if (event.persisted) {
				saved = read();
				if (!saved) dismiss();
			}
			if (!saved) return;
			// Browser form restoration may happen independently of sessionStorage.
			if (field.value === saved.body && parentId() === saved.parent) dismiss();
			else showOffer();
		});
		return {
			change,
			send() {
				if (saved && field.value === saved.body && parentId() !== saved.parent) {
					notify(bar.dataset.check);
					status?.focus();
					return false;
				}
				if (!window.crypto?.getRandomValues) {
					save();
					return true;
				}
				const bytes = crypto.getRandomValues(new Uint8Array(12));
				const id = Array.from(bytes, n => n.toString(16).padStart(2, '0')).join('');
				token.value = save(id) ? id : '';
				return true;
			}
		};
	}
})();
