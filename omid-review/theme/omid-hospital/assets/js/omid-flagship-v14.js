(function () {
	'use strict';

	const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* 1. Full-Bleed Architectural Hero Slider (v15.0) */
	document.querySelectorAll('[data-v15-hero]').forEach(function (hero) {
		const slides = Array.from(hero.querySelectorAll('[data-v15-slide]'));
		const thumbs = Array.from(hero.querySelectorAll('[data-v15-thumb]'));
		const captionTitle = hero.querySelector('[data-v15-cap-title]');
		const captionSub = hero.querySelector('[data-v15-cap-sub]');
		const captionTag = hero.querySelector('[data-v15-cap-tag]');
		const counterEl = hero.querySelector('[data-v15-counter]');
		const bar = hero.querySelector('[data-v15-progress]');
		const prevBtn = hero.querySelector('[data-v15-prev]');
		const nextBtn = hero.querySelector('[data-v15-next]');

		if (!slides.length) return;

		const INTERVAL = 6500;
		let index = 0;
		let timer = null;
		let paused = false;
		let touchStartX = 0;

		const faNum = function (n) {
			return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[Number(d)]; });
		};

		function restartProgress() {
			if (!bar) return;
			bar.style.transition = 'none';
			bar.style.transform = 'scaleX(0)';
			void bar.offsetWidth;
			if (!paused && !reducedMotion) {
				bar.style.transition = 'transform ' + INTERVAL + 'ms linear';
				bar.style.transform = 'scaleX(1)';
			}
		}

		function show(nextIdx) {
			index = (nextIdx + slides.length) % slides.length;
			slides.forEach(function (el, i) {
				const active = i === index;
				el.classList.toggle('is-active', active);
				el.setAttribute('aria-hidden', active ? 'false' : 'true');
			});
			thumbs.forEach(function (btn, i) {
				const active = i === index;
				btn.classList.toggle('is-active', active);
				btn.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			const cur = slides[index];
			if (captionTitle && cur.dataset.title) captionTitle.textContent = cur.dataset.title;
			if (captionSub && cur.dataset.sub) captionSub.textContent = cur.dataset.sub;
			if (captionTag && cur.dataset.tag) captionTag.textContent = cur.dataset.tag;
			if (counterEl) counterEl.textContent = faNum(index + 1) + ' / ' + faNum(slides.length);
			restartProgress();
		}

		function start() {
			if (reducedMotion || slides.length < 2) return;
			clearInterval(timer);
			timer = setInterval(function () {
				if (!paused) show(index + 1);
			}, INTERVAL);
			restartProgress();
		}

		if (prevBtn) prevBtn.addEventListener('click', function () { show(index - 1); start(); });
		if (nextBtn) nextBtn.addEventListener('click', function () { show(index + 1); start(); });
		thumbs.forEach(function (btn) {
			btn.addEventListener('click', function () {
				const target = Number(btn.dataset.v15Thumb || 0);
				show(target);
				start();
			});
		});

		hero.addEventListener('mouseenter', function () {
			paused = true;
			if (bar) {
				bar.style.transition = 'none';
			}
		});
		hero.addEventListener('mouseleave', function () {
			paused = false;
			start();
		});
		hero.addEventListener('touchstart', function (e) {
			if (e.touches && e.touches[0]) touchStartX = e.touches[0].clientX;
		}, { passive: true });
		hero.addEventListener('touchend', function (e) {
			if (!e.changedTouches || !e.changedTouches[0]) return;
			const dx = e.changedTouches[0].clientX - touchStartX;
			if (Math.abs(dx) > 48) {
				show(dx > 0 ? index - 1 : index + 1);
				start();
			}
		}, { passive: true });

		show(0);
		start();
	});

	/* 2. RTL-Aware Horizontal Carousels (Departments & Doctors) */
	document.querySelectorAll('[data-v15-carousel]').forEach(function (wrap) {
		const track = wrap.querySelector('[data-v15-track]');
		const prev = wrap.querySelector('[data-v15-cprev]');
		const next = wrap.querySelector('[data-v15-cnext]');
		if (!track) return;

		function step(dir) {
			const card = track.firstElementChild;
			const dist = card ? Math.max(280, card.getBoundingClientRect().width + 18) : 340;
			track.scrollBy({ left: dir * dist, behavior: reducedMotion ? 'auto' : 'smooth' });
		}
		if (prev) prev.addEventListener('click', function () { step(1); });
		if (next) next.addEventListener('click', function () { step(-1); });
	});

	/* 3. Quick-Book Bar Forwarding to /nobat/ */
	const qbForm = document.getElementById('v15-quick-book');
	if (qbForm) {
		qbForm.addEventListener('submit', function (e) {
			e.preventDefault();
			const base = qbForm.getAttribute('action') || '/nobat/';
			const spec = (qbForm.querySelector('[name="spec"]') || {}).value || '';
			const dept = (qbForm.querySelector('[name="dept"]') || {}).value || '';
			const params = new URLSearchParams();
			if (spec) params.set('spec', spec);
			if (dept) params.set('dept', dept);
			window.location.href = base + (params.toString() ? '?' + params.toString() : '');
		});
	}
})();
