(() => {
	'use strict';
	const running = new Set();
	let wake;
	const pad = n => String(n).padStart(2, '0');
	function clock(ms) {
		const seconds = Math.ceil(ms / 1000);
		const hours = Math.floor(seconds / 3600);
		return (hours ? pad(hours) + ':' : '') + pad(Math.floor(seconds / 60) % 60) + ':' + pad(seconds % 60);
	}

	// A single wake-up for the next visible second across all running steps.
	// The deadline, not the number of callbacks, determines elapsed time.
	function tick() {
		clearTimeout(wake);
		if (document.hidden || !running.size) return;
		const now = Date.now();
		let next = Infinity;
		for (const timer of running) {
			const left = timer.deadline - now;
			if (!timer.host.isConnected) running.delete(timer);
			else if (left <= 0) timer.finish();
			else {
				const text = clock(left);
				if (timer.display.textContent !== text) timer.display.textContent = text;
				next = Math.min(next, (left - 1) % 1000 + 1);
			}
		}
		if (running.size) wake = setTimeout(tick, next);
	}

	function setup(host, duration) {
		const title = host.closest('.tkc-head')?.querySelector('strong')?.textContent || '当前步骤';
		const original = host.textContent;
		const action = document.createElement('button');
		const reset = document.createElement('button');
		action.type = reset.type = 'button';
		action.className = 'tkc-countdown';
		reset.className = 'tkc-reset';
		reset.textContent = '重置';
		reset.setAttribute('aria-label', '重置计时，' + title);
		const display = document.createElement('span');
		display.setAttribute('role', 'timer');
		const status = document.createElement('span');
		status.setAttribute('role', 'status');
		status.className = 'tkc-timer-status';
		action.append(display);
		let remaining = duration;
		function show(state, label, text) {
			host.dataset.state = state;
			reset.hidden = state === 'idle';
			action.title = label;
			action.setAttribute('aria-label', label + '，' + title + '，总时长' + original);
			display.textContent = text;
		}
		const timer = {
			host, display, deadline:0,
			finish() {
				running.delete(timer);
				remaining = duration;
				show('finished', '重新计时', '时间到');
				status.textContent = title + '，计时结束';
			}
		};
		action.addEventListener('click', () => {
			if (running.has(timer)) {
				remaining = timer.deadline - Date.now();
				if (remaining <= 0) timer.finish();
				else {
					running.delete(timer);
					show('paused', '继续计时', clock(remaining));
					status.textContent = title + '已暂停，剩余' + clock(remaining);
				}
			} else {
				timer.deadline = Date.now() + remaining;
				running.add(timer);
				show('running', '暂停计时', clock(remaining));
				status.textContent = title + '计时中';
			}
			tick();
		});
		reset.addEventListener('click', () => {
			running.delete(timer);
			remaining = duration;
			show('idle', '开始计时', original);
			status.textContent = title + '已重置为' + original;
			action.focus({ preventScroll:true });
			tick();
		});
		show('idle', '开始计时', original);
		host.classList.add('tkc-timer');
		host.replaceChildren(action, reset, status);
	}
	for (const host of document.querySelectorAll('.tkc-step .tkc-time[data-tkc-seconds]')) {
		const seconds = Number(host.dataset.tkcSeconds);
		if (Number.isInteger(seconds) && seconds > 0 && seconds <= 86400) setup(host, seconds * 1000);
	}
	document.addEventListener('visibilitychange', tick);
	window.addEventListener('pagehide', () => clearTimeout(wake));
	window.addEventListener('pageshow', tick);
})();
