(() => {
	'use strict';
	const gcd = (a, b) => b ? gcd(b, a % b) : a;
	// Fractions with repeating decimals stay exact, even after many changes.
	function format([n, d], target, base) {
		const numerator = n * target;
		const denominator = d * base;
		const factor = gcd(numerator, denominator);
		const a = numerator / factor, b = denominator / factor;
		if (10000 % b === 0) return String(a / b);
		return (a >= b ? Math.floor(a / b) + ' ' : '') + (a % b) + '/' + b;
	}
	function button(text, label) {
		const el = document.createElement('button');
		el.type = 'button';
		el.textContent = text;
		el.setAttribute('aria-label', label);
		el.title = label;
		return el;
	}
	// A summary is free-form. Link only an adjacent, unambiguous serving field.
	function matchingFact(card, original) {
		const summary = card.previousElementSibling;
		if (!summary?.matches('dl.tkc-summary')) return null;
		const matches = Array.from(summary.querySelectorAll('.tkc-fact > dd')).filter(dd =>
			dd.previousElementSibling?.textContent.trim() === '份量' && dd.textContent === original);
		return matches.length === 1 ? matches[0] : null;
	}
	for (const badge of document.querySelectorAll('.tkc-serves[data-tkc-base]')) {
		const card = badge.closest('.tkc-ingredients');
		const base = Number(badge.dataset.tkcBase);
		if (!card || !Number.isInteger(base) || base < 1 || base > 999) continue;
		const rows = [];
		for (const el of card.querySelectorAll('.tkc-amount[data-tkc-ratios]')) {
			// Leave incomplete or filtered markup readable without breaking other lists.
			let parts;
			try { parts = JSON.parse(el.dataset.tkcRatios); } catch { continue; }
			if (!Array.isArray(parts) || !parts.length || parts.length > 2 ||
				!parts.every(pair => Array.isArray(pair) && pair.length === 2 &&
					pair.every(Number.isSafeInteger) && pair[0] >= 0 && pair[1] > 0)) continue;
			rows.push({ el, original:el.textContent, unit:el.dataset.tkcUnit, parts });
		}
		if (!rows.length) continue;
		const original = badge.textContent;
		const fact = matchingFact(card, original);
		const suffix = badge.dataset.tkcServingUnit;
		const less = button('−', '减少一份');
		const more = button('+', '增加一份');
		const reset = button('还原', '还原为' + original);
		reset.className = 'tkc-restore';
		const input = document.createElement('input');
		Object.assign(input, { type:'number', min:'1', max:'999', step:'1', value:String(base), inputMode:'numeric' });
		input.setAttribute('aria-label', '目标份量（' + suffix + '）');
		const label = document.createElement('label');
		label.append(input, suffix);
		const status = document.createElement('span');
		status.className = 'tkc-serving-status';
		status.setAttribute('role', 'status');
		let current = base;
		function update(value) {
			if (!Number.isInteger(value) || value < 1 || value > 999) return;
			current = value;
			if (input.valueAsNumber !== value) input.value = String(value);
			less.disabled = value === 1;
			more.disabled = value === 999;
			reset.disabled = value === base;
			if (fact) fact.textContent = value === base ? original : value + ' ' + suffix;
			for (const {el, original, unit, parts} of rows) {
				const amount = parts.map(ratio => format(ratio, value, base)).join('–');
				el.textContent = value === base ? original : ' ' + amount + (unit ? ' ' + unit : '');
			}
			status.textContent = value === base ? '已还原为' + original : '食材用量已换算为' + value + suffix;
		}
		input.addEventListener('input', () => update(input.valueAsNumber));
		const normalize = () => { input.value = String(current); };
		input.addEventListener('blur', normalize);
		input.addEventListener('keydown', event => {
			if (event.key === 'Enter') {
				event.preventDefault();
				normalize();
			}
		});
		less.addEventListener('click', () => update(current - 1));
		more.addEventListener('click', () => update(current + 1));
		reset.addEventListener('click', () => {
			update(base);
			input.focus({ preventScroll:true });
		});
		less.disabled = base === 1;
		more.disabled = base === 999;
		reset.disabled = true;
		badge.classList.add('tkc-scale');
		badge.setAttribute('role', 'group');
		badge.setAttribute('aria-label', '调整食材用量，原方' + original);
		badge.replaceChildren(less, label, more, reset, status);
	}
})();
