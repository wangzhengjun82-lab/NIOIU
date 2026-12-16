(() => {
	if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	const repeat = document.body.classList.contains('tk-replay');
	const observer = new IntersectionObserver(entries => {
		for (const {target, isIntersecting} of entries) {
			if (isIntersecting) {
				target.classList.add('tk-revealed');
				if (!repeat) observer.unobserve(target);
			} else if (repeat) {
				target.classList.remove('tk-revealed');
			}
		}
	});
	document.querySelectorAll('.tk-entry,.tk-search-card,.tk-prose > :is(p,figure,h2,h3,blockquote),.tk-lost,.tk-related').forEach(node => observer.observe(node));
})();
